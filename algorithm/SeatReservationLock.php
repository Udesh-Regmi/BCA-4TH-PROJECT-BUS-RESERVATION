<?php
/**
 * SeatReservationLock
 *
 * From-scratch application lock for preventing dual reservation of the same seat.
 * Uses MySQL named locks (GET_LOCK/RELEASE_LOCK) as the atomic primitive and
 * implements a deterministic lock-key strategy + bounded retry/backoff algorithm.
 *
 * Lock key granularity: bus_id + booking_date + seat_number (one seat = one lock).
 * For multi-seat bookings, keys are sorted and acquired in order to avoid deadlocks.
 */
class SeatReservationLock
{
    /** @var PDO */
    private $conn;

    /** @var int lock wait timeout per attempt (seconds) */
    private $lockTimeout;

    /** @var int max acquisition attempts */
    private $maxAttempts;

    /** @var int base backoff in microseconds */
    private $baseBackoffUs;

    /** @var string[] currently held lock names */
    private $heldLocks = [];

    /** @var bool true when the server rejects named-lock SQL */
    private $disabled = false;

    public function __construct(PDO $conn, int $lockTimeout = 5, int $maxAttempts = 3, int $baseBackoffUs = 100000)
    {
        $this->conn = $conn;
        $this->lockTimeout = max(1, $lockTimeout);
        $this->maxAttempts = max(1, $maxAttempts);
        $this->baseBackoffUs = max(10000, $baseBackoffUs);
    }

    /**
     * Build a deterministic lock name for a seat.
     * MySQL GET_LOCK names are limited to 64 chars; we use a stable hash prefix.
     */
    public function buildLockName(int $busId, string $bookingDate, int $seatNumber): string
    {
        $normalizedDate = date('Ymd', strtotime($bookingDate));
        $raw = 'seat|' . $busId . '|' . $normalizedDate . '|' . $seatNumber;
        // Keep human-readable prefix + hash for uniqueness within 64 chars.
        return 'obr_' . substr(hash('sha256', $raw), 0, 56);
    }

    /**
     * Acquire locks for one or more seats.
     *
     * @param int $busId
     * @param string $bookingDate
     * @param int[] $seatNumbers
     * @return bool true if all locks acquired
     * @throws RuntimeException when a lock cannot be acquired
     */
    public function acquireSeats(int $busId, string $bookingDate, array $seatNumbers): bool
    {
        $seats = $this->normalizeSeats($seatNumbers);
        if (empty($seats)) {
            throw new InvalidArgumentException('No seats provided for locking.');
        }

        // Sort to ensure global acquisition order -> deadlock-free.
        sort($seats, SORT_NUMERIC);
        $lockNames = [];
        foreach ($seats as $seat) {
            $lockNames[] = $this->buildLockName($busId, $bookingDate, (int) $seat);
        }

        $acquired = [];
        foreach ($lockNames as $lockName) {
            if ($this->disabled) {
                // Shared hosts may disable GET_LOCK. Fall back to the database
                // transaction + unique seat_lock_key guard in the model.
                $this->releaseNames($acquired);
                $this->heldLocks = [];
                return true;
            }

            $locked = $this->acquireSingleWithRetry($lockName);
            if ($this->disabled) {
                // Named locks are unavailable; release partial acquisitions and
                // let the transaction + unique key protect the booking.
                $this->releaseNames($acquired);
                $this->heldLocks = [];
                return true;
            }
            if (!$locked) {
                // Roll back any partial acquisitions.
                $this->releaseNames($acquired);
                throw new RuntimeException('Unable to acquire seat lock. Another booking is in progress. Please try again.');
            }
            $acquired[] = $lockName;
            $this->heldLocks[] = $lockName;
        }

        return true;
    }

    /**
     * Release all locks held by this instance.
     */
    public function releaseAll(): void
    {
        if (empty($this->heldLocks)) {
            return;
        }
        $this->releaseNames($this->heldLocks);
        $this->heldLocks = [];
    }

    /**
     * Acquire a single named lock with bounded retry + exponential backoff.
     */
    private function acquireSingleWithRetry(string $lockName): bool
    {
        $attempt = 0;
        while ($attempt < $this->maxAttempts) {
            if ($this->disabled) {
                return true;
            }

            $attempt++;
            $result = $this->tryGetLock($lockName, $this->lockTimeout);
            if ($this->disabled) {
                return true;
            }
            if ($result === true) {
                return true;
            }

            // result === false means timeout/not acquired; null means error.
            if ($attempt < $this->maxAttempts) {
                $this->backoff($attempt);
            }
        }
        return false;
    }

    /**
     * Exponential backoff with small deterministic jitter based on lock name.
     * attempt is 1-based.
     */
    private function backoff(int $attempt): void
    {
        $exp = $this->baseBackoffUs * (1 << max(0, $attempt - 1)); // 100ms, 200ms, 400ms...
        $cap = 1000000; // 1s cap
        $delay = min($exp, $cap);

        // Deterministic jitter (0-20%) derived from attempt to avoid thundering herd
        // without using random state that breaks reproducibility.
        $jitter = (int) (($delay * (($attempt * 17) % 21)) / 100);
        usleep($delay + $jitter);
    }

    /**
     * Try to obtain a MySQL named lock.
     * Returns true on success, false on timeout, null on SQL error.
     */
    private function tryGetLock(string $lockName, int $timeout): ?bool
    {
        try {
            $stmt = $this->conn->prepare('SELECT GET_LOCK(:lock_name, :timeout) AS lock_result');
            $stmt->bindValue(':lock_name', $lockName, PDO::PARAM_STR);
            $stmt->bindValue(':timeout', $timeout, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            // Some shared hosts disable GET_LOCK/RELEASE_LOCK. Degrade to the
            // transactional unique-key guard instead of failing every booking.
            $this->disabled = true;
            error_log('SeatReservationLock named locks unavailable: ' . $e->getMessage());
            return null;
        }

        if (!$row) {
            return null;
        }
        $val = $row['lock_result'];
        if ($val === null) {
            return null; // error (e.g. killed)
        }
        return ((int) $val) === 1 ? true : false;
    }

    /**
     * Release a list of named locks.
     */
    private function releaseNames(array $lockNames): void
    {
        // Release in reverse acquisition order.
        $reversed = array_reverse(array_values($lockNames));
        foreach ($reversed as $lockName) {
            try {
                $stmt = $this->conn->prepare('SELECT RELEASE_LOCK(:lock_name)');
                $stmt->bindValue(':lock_name', $lockName, PDO::PARAM_STR);
                $stmt->execute();
            } catch (Throwable $e) {
                // Best-effort release; lock will also be released when connection closes.
                error_log('SeatReservationLock release failed for ' . $lockName . ': ' . $e->getMessage());
            }
        }
    }

    /**
     * Normalize and validate seat numbers.
     *
     * @param mixed $seatNumbers
     * @return int[]
     */
    private function normalizeSeats($seatNumbers): array
    {
        if (!is_array($seatNumbers)) {
            return [];
        }
        $clean = [];
        foreach ($seatNumbers as $seat) {
            $n = (int) $seat;
            if ($n > 0) {
                $clean[$n] = $n; // dedupe
            }
        }
        return array_values($clean);
    }

    public function __destruct()
    {
        // Safety net: always release on object destruction.
        $this->releaseAll();
    }
}
