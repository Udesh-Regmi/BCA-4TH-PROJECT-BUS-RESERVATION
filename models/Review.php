<?php
class Review {
    private $conn;
    private $table = 'bus_reviews';

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create($data) {
        $sql = "INSERT INTO {$this->table} (reservation_id, user_id, bus_id, rating, review_text, journey_date)
                VALUES (:reservation_id, :user_id, :bus_id, :rating, :review_text, :journey_date)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':reservation_id', (int)$data['reservation_id'], PDO::PARAM_INT);
        $stmt->bindValue(':user_id', (int)$data['user_id'], PDO::PARAM_INT);
        $stmt->bindValue(':bus_id', (int)$data['bus_id'], PDO::PARAM_INT);
        $stmt->bindValue(':rating', max(1, min(5, (int)$data['rating'])), PDO::PARAM_INT);
        $stmt->bindValue(':review_text', $data['review_text']);
        $stmt->bindValue(':journey_date', $data['journey_date'] ?: null);
        return $stmt->execute();
    }

    public function getByReservationAndUser($reservationId, $userId) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE reservation_id = :rid AND user_id = :uid LIMIT 1");
        $stmt->bindValue(':rid', (int)$reservationId, PDO::PARAM_INT);
        $stmt->bindValue(':uid', (int)$userId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getByBusId($busId, $limit = 10) {
        $stmt = $this->conn->prepare("SELECT r.*, u.name as user_name FROM {$this->table} r JOIN users u ON r.user_id=u.id WHERE r.bus_id=:bus_id ORDER BY r.created_at DESC LIMIT :lim");
        $stmt->bindValue(':bus_id', (int)$busId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAverageForBus($busId) {
        $stmt = $this->conn->prepare("SELECT AVG(rating) avg_rating, COUNT(*) cnt FROM {$this->table} WHERE bus_id=:bus_id");
        $stmt->bindValue(':bus_id', (int)$busId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['avg_rating' => null, 'cnt' => 0];
    }
}
