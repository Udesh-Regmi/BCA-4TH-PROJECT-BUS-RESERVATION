<?php
/**
 * BusRecommendation
 *
 * From-scratch content-based + popularity hybrid recommendation engine.
 *
 * Algorithm (no external ML libs):
 *  1. Build a user preference profile from past reservations (route frequency,
 *     preferred departure hour bucket, price tolerance, bus-name affinity).
 *  2. Score each candidate bus with a weighted linear model:
 *       score = w_route * routeScore
 *             + w_time  * timeScore
 *             + w_price * priceScore
 *             + w_pop   * popularityScore
 *             + w_name  * nameAffinityScore
 *  3. Apply a diversity penalty to avoid recommending near-duplicate routes only.
 *  4. Return top-N ranked buses with an explanation payload.
 *
 * All computation is deterministic and implemented here (no DB stored procedures).
 */
class BusRecommendation
{
    /** @var PDO */
    private $conn;

    /** Weight configuration (sums to 1.0) */
    private $weights = [
        'route'      => 0.30,
        'time'       => 0.10,
        'price'      => 0.10,
        'pop'        => 0.15,
        'name'       => 0.10,
        'place'      => 0.25, // location/attractions/stops affinity
    ];

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    /**
     * Recommend buses for a user.
     *
     * @param int $userId
     * @param int $limit
     * @return array<int, array<string, mixed>> recommended buses with score & reasons
     */
    public function recommendForUser(int $userId, int $limit = 5): array
    {
        $limit = max(1, min(20, $limit));
        $history = $this->getUserHistory($userId);
        $candidates = $this->getCandidateBuses();
        $popularity = $this->getPopularityMap();

        if (empty($candidates)) {
            return [];
        }

        // Cold-start: no history -> return popular active buses.
        if (empty($history)) {
            return $this->coldStart($candidates, $popularity, $limit);
        }

        $profile = $this->buildUserProfile($history);
        $bookedBusIds = $this->bookedBusIds($history);

        $scored = [];
        foreach ($candidates as $bus) {
            $busId = (int) $bus['id'];
            $scoreParts = $this->scoreBus($bus, $profile, $popularity);
            $total = $this->combineScore($scoreParts);

            // Small novelty boost for buses the user hasn't booked before.
            $novelty = in_array($busId, $bookedBusIds, true) ? 0.0 : 0.05;
            $total = min(1.0, $total + $novelty);

            $scored[] = [
                'bus' => $bus,
                'score' => round($total, 6),
                'parts' => $scoreParts,
                'reasons' => $this->buildReasons($bus, $profile, $scoreParts, in_array($busId, $bookedBusIds, true)),
            ];
        }

        // Sort by score desc, then by popularity desc, then by id for stability.
        usort($scored, function ($a, $b) {
            if ($a['score'] !== $b['score']) {
                return $a['score'] < $b['score'] ? 1 : -1;
            }
            $pa = $a['parts']['pop'];
            $pb = $b['parts']['pop'];
            if ($pa !== $pb) {
                return $pa < $pb ? 1 : -1;
            }
            return ((int) $a['bus']['id']) <=> ((int) $b['bus']['id']);
        });

        // Diversity re-ranking: penalize same route appearing consecutively beyond 2.
        $ranked = $this->applyDiversity($scored, $limit);

        // Format output.
        $out = [];
        foreach ($ranked as $item) {
            $bus = $item['bus'];
            $out[] = [
                'id' => (int) $bus['id'],
                'bus_name' => $bus['bus_name'],
                'bus_number' => $bus['bus_number'],
                'route_from' => $bus['route_from'],
                'route_to' => $bus['route_to'],
                'departure_time' => $bus['departure_time'],
                'arrival_time' => $bus['arrival_time'],
                'price' => (float) $bus['price'],
                'available_seats' => (int) $bus['available_seats'],
                'image_string' => $bus['image_string'],
                'status' => $bus['status'],
                'recommendation_score' => $item['score'],
                'reasons' => $item['reasons'],
            ];
        }
        return $out;
    }

    /**
     * Fetch user reservation history with bus details.
     */
    private function getUserHistory(int $userId): array
    {
        $sql = "SELECT r.bus_id, r.booking_date, r.total_amount, r.status, r.created_at,
                       b.bus_name, b.route_from, b.route_to, b.departure_time, b.price
                FROM reservations r
                INNER JOIN buses b ON r.bus_id = b.id
                WHERE r.user_id = :uid AND r.status != 'cancelled'
                ORDER BY r.created_at DESC
                LIMIT 100";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Candidate buses: active buses with seats.
     */
    private function getCandidateBuses(): array
    {
        $sql = "SELECT id, bus_number, bus_name, route_from, route_to,
                       departure_time, arrival_time, total_seats, available_seats,
                       price, status, image_string,
                       description, company_name, bus_model, route_stops, break_stops, journey_attractions
                FROM buses
                WHERE status = 'active'
                ORDER BY id ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Popularity map: bus_id => normalized booking count (0..1).
     */
    private function getPopularityMap(): array
    {
        $sql = "SELECT bus_id, COUNT(*) AS cnt
                FROM reservations
                WHERE status != 'cancelled'
                GROUP BY bus_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $max = 0;
        $map = [];
        foreach ($rows as $r) {
            $cnt = (int) $r['cnt'];
            $map[(int) $r['bus_id']] = $cnt;
            if ($cnt > $max) {
                $max = $cnt;
            }
        }
        if ($max <= 0) {
            return $map;
        }
        foreach ($map as $k => $v) {
            $map[$k] = $v / $max; // normalize 0..1
        }
        return $map;
    }

    /**
     * Build a preference profile from history.
     */
    private function buildUserProfile(array $history): array
    {
        $routeCounts = [];
        $hourBuckets = []; // 0=night(0-5),1=morning(6-11),2=afternoon(12-17),3=evening(18-23)
        $prices = [];
        $nameTokens = [];
        $total = count($history);

        $placeTokens = [];
        foreach ($history as $h) {
            $routeKey = $this->routeKey($h['route_from'] ?? '', $h['route_to'] ?? '');
            $routeCounts[$routeKey] = ($routeCounts[$routeKey] ?? 0) + 1;

            $hour = $this->extractHour($h['departure_time'] ?? '00:00:00');
            $bucket = $this->hourBucket($hour);
            $hourBuckets[$bucket] = ($hourBuckets[$bucket] ?? 0) + 1;

            $prices[] = (float) ($h['price'] ?? $h['total_amount'] ?? 0);

            foreach ($this->tokenize((string) ($h['bus_name'] ?? '')) as $tok) {
                $nameTokens[$tok] = ($nameTokens[$tok] ?? 0) + 1;
            }
            // Learn place/route interest from previously traveled routes
            foreach ($this->tokenize((string)($h['route_from'] ?? '') . ' ' . (string)($h['route_to'] ?? '')) as $tok) {
                $placeTokens[$tok] = ($placeTokens[$tok] ?? 0) + 1;
            }
        }

        // Normalize route preferences
        $routePref = [];
        foreach ($routeCounts as $k => $v) {
            $routePref[$k] = $v / $total;
        }

        // Favorite hour bucket
        arsort($hourBuckets);
        $favBucket = empty($hourBuckets) ? 1 : (int) array_key_first($hourBuckets);

        // Price stats (mean & stddev)
        $avgPrice = empty($prices) ? 0.0 : array_sum($prices) / count($prices);
        $variance = 0.0;
        foreach ($prices as $p) {
            $variance += ($p - $avgPrice) * ($p - $avgPrice);
        }
        $variance = empty($prices) ? 0.0 : $variance / count($prices);
        $stdPrice = sqrt($variance);
        if ($stdPrice < 1.0) {
            $stdPrice = max(1.0, $avgPrice * 0.2); // minimum tolerance band
        }

        // Normalize name token affinity
        $maxTok = empty($nameTokens) ? 1 : max($nameTokens);
        $nameAffinity = [];
        foreach ($nameTokens as $t => $v) {
            $nameAffinity[$t] = $v / $maxTok;
        }

        // Normalize place affinity
        $maxPlace = empty($placeTokens) ? 1 : max($placeTokens);
        $placeAffinity = [];
        foreach ($placeTokens as $t => $v) {
            $placeAffinity[$t] = $v / $maxPlace;
        }

        return [
            'routePref' => $routePref,
            'favBucket' => $favBucket,
            'avgPrice' => $avgPrice,
            'stdPrice' => $stdPrice,
            'nameAffinity' => $nameAffinity,
            'placeAffinity' => $placeAffinity,
            'totalHistory' => $total,
        ];
    }

    private function scoreBus(array $bus, array $profile, array $popularity): array
    {
        $routeKey = $this->routeKey($bus['route_from'], $bus['route_to']);

        // Route score: exact match gets preference weight; partial (same origin OR dest) gets partial.
        $routeScore = 0.0;
        if (isset($profile['routePref'][$routeKey])) {
            $routeScore = min(1.0, $profile['routePref'][$routeKey] * 1.5); // boost exact
        } else {
            // Partial match: same from or same to
            $partial = 0.0;
            foreach ($profile['routePref'] as $rk => $weight) {
                [$rf, $rt] = explode('||', $rk);
                $bf = $this->norm($bus['route_from']);
                $bt = $this->norm($bus['route_to']);
                if ($rf === $bf || $rt === $bt) {
                    $partial = max($partial, 0.4 * $weight);
                }
            }
            $routeScore = min(1.0, $partial);
        }

        // Time score: how close departure is to user's preferred bucket
        $busBucket = $this->hourBucket($this->extractHour($bus['departure_time']));
        $bucketDist = abs($busBucket - (int) $profile['favBucket']);
        // distance 0->1.0, 1->0.6, 2->0.3, 3->0.1
        $timeScore = [0 => 1.0, 1 => 0.6, 2 => 0.3, 3 => 0.1][$bucketDist] ?? 0.1;

        // Price score: gaussian-like closeness to user's average price
        $price = (float) $bus['price'];
        $diff = abs($price - $profile['avgPrice']);
        $priceScore = exp(-($diff * $diff) / (2 * $profile['stdPrice'] * $profile['stdPrice']));

        // Popularity score
        $popScore = (float) ($popularity[(int) $bus['id']] ?? 0.0);

        // Name affinity: token overlap
        $nameScore = 0.0;
        $busTokens = $this->tokenize((string) $bus['bus_name']);
        if (!empty($busTokens) && !empty($profile['nameAffinity'])) {
            $sum = 0.0;
            $matched = 0;
            foreach ($busTokens as $t) {
                if (isset($profile['nameAffinity'][$t])) {
                    $sum += $profile['nameAffinity'][$t];
                    $matched++;
                }
            }
            if ($matched > 0) {
                $nameScore = min(1.0, $sum / count($busTokens));
            }
        }

        // Place/journey affinity: match user's past route places with bus route/stops/attractions.
        $placeScore = 0.0;
        $placeHaystack = implode(' ', [
            (string)($bus['route_from'] ?? ''),
            (string)($bus['route_to'] ?? ''),
            (string)($bus['route_stops'] ?? ''),
            (string)($bus['break_stops'] ?? ''),
            (string)($bus['journey_attractions'] ?? ''),
            (string)($bus['description'] ?? ''),
        ]);
        $placeTokens = $this->tokenize($placeHaystack);
        if (!empty($placeTokens) && !empty($profile['placeAffinity'])) {
            $sum = 0.0; $matched = 0;
            foreach ($placeTokens as $t) {
                if (isset($profile['placeAffinity'][$t])) { $sum += $profile['placeAffinity'][$t]; $matched++; }
            }
            if ($matched > 0) {
                // blend coverage and strength
                $coverage = $matched / max(1, min(count($placeTokens), 12));
                $strength = $sum / max(1, $matched);
                $placeScore = min(1.0, (0.6 * $coverage) + (0.4 * $strength));
            }
        } else {
            // Mild heuristic: scenic/attraction-rich routes get small baseline when no history
            $placeScore = (!empty($bus['journey_attractions']) || !empty($bus['route_stops'])) ? 0.15 : 0.0;
        }

        return [
            'route' => $routeScore,
            'time' => $timeScore,
            'price' => $priceScore,
            'pop' => $popScore,
            'name' => $nameScore,
            'place' => $placeScore,
        ];
    }

    private function combineScore(array $parts): float
    {
        $s = 0.0;
        foreach ($this->weights as $k => $w) {
            $s += $w * (float) ($parts[$k] ?? 0.0);
        }
        return max(0.0, min(1.0, $s));
    }

    private function buildReasons(array $bus, array $profile, array $parts, bool $bookedBefore): array
    {
        $reasons = [];
        $routeKey = $this->routeKey($bus['route_from'], $bus['route_to']);

        if (($parts['route'] ?? 0) >= 0.5) {
            $reasons[] = 'Matches your frequent route';
        } elseif (($parts['route'] ?? 0) > 0.0) {
            $reasons[] = 'Similar to routes you travel';
        }

        if (($parts['time'] ?? 0) >= 0.9) {
            $reasons[] = 'Departs at your preferred time';
        }

        if (($parts['price'] ?? 0) >= 0.7) {
            $reasons[] = 'Fits your usual budget';
        }

        if (($parts['pop'] ?? 0) >= 0.6) {
            $reasons[] = 'Popular with other travelers';
        }

        if (($parts['name'] ?? 0) >= 0.4) {
            $reasons[] = 'Similar to buses you booked before';
        }

        if (($parts['place'] ?? 0) >= 0.35) {
            $reasons[] = 'Matches places you like on the journey';
        }

        if (!$bookedBefore && empty($reasons)) {
            $reasons[] = 'New option you may like';
        }

        if (empty($reasons)) {
            $reasons[] = 'Recommended for you';
        }

        return array_values(array_unique($reasons));
    }

    /**
     * Diversity re-ranking: limit same route domination in top-N.
     */
    private function applyDiversity(array $scored, int $limit): array
    {
        $result = [];
        $routeCount = [];
        $deferred = [];

        foreach ($scored as $item) {
            if (count($result) >= $limit) {
                break;
            }
            $rk = $this->routeKey($item['bus']['route_from'], $item['bus']['route_to']);
            $count = $routeCount[$rk] ?? 0;
            if ($count >= 2) {
                $deferred[] = $item;
                continue;
            }
            $result[] = $item;
            $routeCount[$rk] = $count + 1;
        }

        // Fill remaining slots from deferred
        foreach ($deferred as $item) {
            if (count($result) >= $limit) {
                break;
            }
            $result[] = $item;
        }

        // If still short (shouldn't happen), pad from original
        if (count($result) < $limit) {
            foreach ($scored as $item) {
                if (count($result) >= $limit) {
                    break;
                }
                $found = false;
                foreach ($result as $r) {
                    if ((int) $r['bus']['id'] === (int) $item['bus']['id']) {
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $result[] = $item;
                }
            }
        }

        return $result;
    }

    /**
     * Cold start: rank by popularity, then price closeness to median.
     */
    private function coldStart(array $candidates, array $popularity, int $limit): array
    {
        $prices = array_map(function ($b) { return (float) $b['price']; }, $candidates);
        sort($prices);
        $median = $this->median($prices);

        $scored = [];
        foreach ($candidates as $bus) {
            $pop = (float) ($popularity[(int) $bus['id']] ?? 0.0);
            $priceScore = 1.0 / (1.0 + (abs((float) $bus['price'] - $median) / max(1.0, $median)));
            $score = 0.7 * $pop + 0.3 * $priceScore;
            $scored[] = [
                'bus' => $bus,
                'score' => round($score, 6),
                'parts' => ['pop' => $pop, 'route' => 0, 'time' => 0, 'price' => $priceScore, 'name' => 0],
                'reasons' => $pop >= 0.5 ? ['Popular with travelers'] : ['Suggested for new users'],
            ];
        }

        usort($scored, function ($a, $b) {
            if ($a['score'] === $b['score']) {
                return ((int) $a['bus']['id']) <=> ((int) $b['bus']['id']);
            }
            return $a['score'] < $b['score'] ? 1 : -1;
        });

        $out = [];
        foreach (array_slice($scored, 0, $limit) as $item) {
            $bus = $item['bus'];
            $out[] = [
                'id' => (int) $bus['id'],
                'bus_name' => $bus['bus_name'],
                'bus_number' => $bus['bus_number'],
                'route_from' => $bus['route_from'],
                'route_to' => $bus['route_to'],
                'departure_time' => $bus['departure_time'],
                'arrival_time' => $bus['arrival_time'],
                'price' => (float) $bus['price'],
                'available_seats' => (int) $bus['available_seats'],
                'image_string' => $bus['image_string'],
                'status' => $bus['status'],
                'recommendation_score' => $item['score'],
                'reasons' => $item['reasons'],
            ];
        }
        return $out;
    }

    /* ---------------- helpers ---------------- */

    private function routeKey(string $from, string $to): string
    {
        return $this->norm($from) . '||' . $this->norm($to);
    }

    private function norm(string $s): string
    {
        $s = strtolower(trim($s));
        $s = preg_replace('/\s+/', ' ', $s);
        return $s ?? '';
    }

    private function extractHour(string $time): int
    {
        $parts = explode(':', $time);
        $h = (int) ($parts[0] ?? 0);
        if ($h < 0) $h = 0;
        if ($h > 23) $h = 23;
        return $h;
    }

    private function hourBucket(int $hour): int
    {
        if ($hour >= 0 && $hour <= 5) return 0;   // night
        if ($hour >= 6 && $hour <= 11) return 1;  // morning
        if ($hour >= 12 && $hour <= 17) return 2; // afternoon
        return 3; // evening
    }

    private function tokenize(string $s): array
    {
        $s = strtolower($s);
        $s = preg_replace('/[^a-z0-9]+/', ' ', $s);
        $parts = preg_split('/\s+/', trim($s ?? ''));
        $tokens = [];
        foreach ($parts as $p) {
            if ($p !== '' && strlen($p) >= 2) {
                $tokens[$p] = $p;
            }
        }
        return array_values($tokens);
    }

    private function bookedBusIds(array $history): array
    {
        $ids = [];
        foreach ($history as $h) {
            $ids[(int) $h['bus_id']] = (int) $h['bus_id'];
        }
        return array_values($ids);
    }

    private function median(array $sorted): float
    {
        $n = count($sorted);
        if ($n === 0) return 0.0;
        $mid = intdiv($n, 2);
        if ($n % 2 === 1) {
            return (float) $sorted[$mid];
        }
        return ((float) $sorted[$mid - 1] + (float) $sorted[$mid]) / 2.0;
    }
}
