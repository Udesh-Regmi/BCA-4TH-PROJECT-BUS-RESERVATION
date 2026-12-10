<?php
require_once __DIR__ . '/../algorithm/SeatReservationLock.php';

class Reservation {
    private $conn;
    private $table = "reservations";

    public $id;
    public $user_id;
    public $bus_id;
    public $seat_number;
    public $booking_date;
    public $passenger_name;
    public $passenger_phone;
    public $total_amount;
    public $status;
    public $payment_method;
    public $transaction_id;
    public $seat_lock_key;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create($busId, $userId, $seatNumber, $bookingDate, $passengerName, $passengerPhone, $totalAmount, $transactionId = null, $paymentMethod = 'esewa') {
        error_log("Reservation::create called with params:");
        error_log("  busId: {$busId}");
        error_log("  userId: {$userId}");
        error_log("  seatNumber: {$seatNumber}");
        error_log("  bookingDate: {$bookingDate}");
        error_log("  passengerName: {$passengerName}");
        error_log("  passengerPhone: {$passengerPhone}");
        error_log("  totalAmount: {$totalAmount}");
        error_log("  transactionId: {$transactionId}");
        error_log("  paymentMethod: {$paymentMethod}");

        $query = "INSERT INTO " . $this->table . "
                  (user_id, bus_id, seat_number, booking_date, passenger_name,
                   passenger_phone, total_amount, status, payment_method, transaction_id, seat_lock_key)
                  VALUES (:user_id, :bus_id, :seat_number, :booking_date, :passenger_name,
                          :passenger_phone, :total_amount, :status, :payment_method, :transaction_id, :seat_lock_key)";

        try {
            $stmt = $this->conn->prepare($query);
            $status = 'confirmed';
            $seatLockKey = $this->buildSeatLockKey($busId, $bookingDate, $seatNumber);

            $stmt->bindParam(":user_id", $userId);
            $stmt->bindParam(":bus_id", $busId);
            $stmt->bindParam(":seat_number", $seatNumber);
            $stmt->bindParam(":booking_date", $bookingDate);
            $stmt->bindParam(":passenger_name", $passengerName);
            $stmt->bindParam(":passenger_phone", $passengerPhone);
            $stmt->bindParam(":total_amount", $totalAmount);
            $stmt->bindParam(":status", $status);
            $stmt->bindParam(":payment_method", $paymentMethod);
            $stmt->bindParam(":transaction_id", $transactionId);
            $stmt->bindParam(":seat_lock_key", $seatLockKey);

            if ($stmt->execute()) {
                $lastId = $this->conn->lastInsertId();
                error_log("Reservation created successfully with ID: {$lastId}");
                return $lastId;
            } else {
                error_log("Reservation execute() returned false");
                error_log("Error info: " . print_r($stmt->errorInfo(), true));
                return false;
            }
        } catch (PDOException $e) {
            error_log("Reservation creation PDO error: " . $e->getMessage());
            error_log("SQL State: " . $e->getCode());
            return false;
        }
    }

    public function createMultiple($busId, $userId, $seatNumbers, $bookingDate, $passengerName, $passengerPhone, $pricePerSeat, $transactionId = null, $paymentMethod = 'cash') {
        error_log("Reservation::createMultiple called");
        error_log("  Seats: " . implode(',', $seatNumbers));

        try {
            $this->conn->beginTransaction();

            $createdIds = [];
            foreach ($seatNumbers as $seatNumber) {
                $query = "INSERT INTO " . $this->table . "
                          (user_id, bus_id, seat_number, booking_date, passenger_name,
                           passenger_phone, total_amount, status, payment_method, transaction_id, seat_lock_key)
                          VALUES (:user_id, :bus_id, :seat_number, :booking_date, :passenger_name,
                                  :passenger_phone, :total_amount, :status, :payment_method, :transaction_id, :seat_lock_key)";

                $stmt = $this->conn->prepare($query);
                $status = 'confirmed';
                $seatLockKey = $this->buildSeatLockKey($busId, $bookingDate, $seatNumber);

                $stmt->bindParam(":user_id", $userId);
                $stmt->bindParam(":bus_id", $busId);
                $stmt->bindParam(":seat_number", $seatNumber);
                $stmt->bindParam(":booking_date", $bookingDate);
                $stmt->bindParam(":passenger_name", $passengerName);
                $stmt->bindParam(":passenger_phone", $passengerPhone);
                $stmt->bindParam(":total_amount", $pricePerSeat);
                $stmt->bindParam(":status", $status);
                $stmt->bindParam(":payment_method", $paymentMethod);
                $stmt->bindParam(":transaction_id", $transactionId);
                $stmt->bindParam(":seat_lock_key", $seatLockKey);

                if (!$stmt->execute()) {
                    throw new Exception("Failed to insert seat {$seatNumber}");
                }

                $createdIds[] = $this->conn->lastInsertId();
            }

            $this->conn->commit();
            error_log("Multiple reservations created successfully: " . implode(',', $createdIds));
            return $createdIds;

        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("Multiple reservation creation error: " . $e->getMessage());
            return false;
        }
    }

    public function createFromArray($data) {
        $query = "INSERT INTO " . $this->table . "
                  (user_id, bus_id, seat_number, booking_date, passenger_name,
                   passenger_phone, total_amount, status, payment_method, transaction_id, seat_lock_key)
                  VALUES (:user_id, :bus_id, :seat_number, :booking_date, :passenger_name,
                          :passenger_phone, :total_amount, :status, :payment_method, :transaction_id, :seat_lock_key)";

        $stmt = $this->conn->prepare($query);

        $paymentMethod = $data['payment_method'] ?? 'esewa';
        $transactionId = $data['transaction_id'] ?? null;
        $seatLockKey = $this->activeSeatLockKey(
            $data['status'],
            $data['bus_id'],
            $data['booking_date'],
            $data['seat_number']
        );

        $stmt->bindParam(":user_id", $data['user_id']);
        $stmt->bindParam(":bus_id", $data['bus_id']);
        $stmt->bindParam(":seat_number", $data['seat_number']);
        $stmt->bindParam(":booking_date", $data['booking_date']);
        $stmt->bindParam(":passenger_name", $data['passenger_name']);
        $stmt->bindParam(":passenger_phone", $data['passenger_phone']);
        $stmt->bindParam(":total_amount", $data['total_amount']);
        $stmt->bindParam(":status", $data['status']);
        $stmt->bindParam(":payment_method", $paymentMethod);
        $stmt->bindParam(":transaction_id", $transactionId);
        $stmt->bindValue(":seat_lock_key", $seatLockKey, $seatLockKey === null ? PDO::PARAM_NULL : PDO::PARAM_STR);

        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Reservation creation error: " . $e->getMessage());
            return false;
        }
    }

    public function getAll($search = '') {
        $query = "SELECT r.*,
                         u.name as user_name, u.email,
                         b.bus_name, b.bus_number, b.route_from, b.route_to
                  FROM " . $this->table . " r
                  INNER JOIN users u ON r.user_id = u.id
                  INNER JOIN buses b ON r.bus_id = b.id";

        $hasSearch = !empty($search);
        if ($hasSearch) {
            $query .= " WHERE b.bus_name LIKE :search
                        OR b.bus_number LIKE :search
                        OR u.name LIKE :search
                        OR u.email LIKE :search
                        OR b.route_from LIKE :search
                        OR b.route_to LIKE :search
                        OR r.status LIKE :search
                        OR CAST(r.seat_number AS CHAR) LIKE :search
                        OR CAST(r.booking_date AS CHAR) LIKE :search";
        }

        $query .= " ORDER BY r.created_at DESC";

        $stmt = $this->conn->prepare($query);
        if ($hasSearch) {
            $searchTerm = "%{$search}%";
            $stmt->bindParam(":search", $searchTerm);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByUserId($userId) {
        $query = "SELECT r.*,
                         b.bus_name, b.bus_number, b.route_from, b.route_to,
                         b.departure_time, b.arrival_time
                  FROM " . $this->table . " r
                  INNER JOIN buses b ON r.bus_id = b.id
                  WHERE r.user_id = :user_id
                  ORDER BY r.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $userId);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $query = "SELECT r.*,
                         u.name as user_name, u.email, u.phone as user_phone,
                         b.bus_name, b.bus_number, b.route_from, b.route_to,
                         b.departure_time, b.arrival_time, b.price, b.total_seats
                  FROM " . $this->table . " r
                  INNER JOIN users u ON r.user_id = u.id
                  INNER JOIN buses b ON r.bus_id = b.id
                  WHERE r.id = :id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getByTransactionId($transactionId) {
        $query = "SELECT r.*,
                         u.name as user_name, u.email,
                         b.bus_name, b.bus_number, b.route_from, b.route_to
                  FROM " . $this->table . " r
                  INNER JOIN users u ON r.user_id = u.id
                  INNER JOIN buses b ON r.bus_id = b.id
                  WHERE r.transaction_id = :transaction_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":transaction_id", $transactionId);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getAllByTransactionId($transactionId) {
        $query = "SELECT r.*,
                         u.name as user_name, u.email,
                         b.bus_name, b.bus_number, b.route_from, b.route_to
                  FROM " . $this->table . " r
                  INNER JOIN users u ON r.user_id = u.id
                  INNER JOIN buses b ON r.bus_id = b.id
                  WHERE r.transaction_id = :transaction_id
                  ORDER BY r.seat_number ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":transaction_id", $transactionId);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateStatus($id, $status) {
        $query = "UPDATE " . $this->table . "
                  SET status = :status,
                      seat_lock_key = CASE
                          WHEN :status_key = 'cancelled' THEN NULL
                          ELSE CONCAT(bus_id, '|', DATE_FORMAT(booking_date, '%Y-%m-%d'), '|', seat_number)
                      END,
                      updated_at = CURRENT_TIMESTAMP
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->bindParam(":status_key", $status);
        $stmt->bindParam(":id", $id);

        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Reservation status update error: " . $e->getMessage());
            return false;
        }
    }

    public function updateStatusByTransactionId($transactionId, $status) {
        $query = "UPDATE " . $this->table . "
                  SET status = :status,
                      seat_lock_key = CASE
                          WHEN :status_key = 'cancelled' THEN NULL
                          ELSE CONCAT(bus_id, '|', DATE_FORMAT(booking_date, '%Y-%m-%d'), '|', seat_number)
                      END,
                      updated_at = CURRENT_TIMESTAMP
                  WHERE transaction_id = :transaction_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->bindParam(":status_key", $status);
        $stmt->bindParam(":transaction_id", $transactionId);

        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Reservation status update error: " . $e->getMessage());
            return false;
        }
    }

    public function updatePaymentDetails($id, $transactionId, $paymentMethod = 'esewa') {
        $query = "UPDATE " . $this->table . "
                  SET transaction_id = :transaction_id,
                      payment_method = :payment_method,
                      updated_at = CURRENT_TIMESTAMP
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":transaction_id", $transactionId);
        $stmt->bindParam(":payment_method", $paymentMethod);
        $stmt->bindParam(":id", $id);

        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Payment details update error: " . $e->getMessage());
            return false;
        }
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);

        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Reservation deletion error: " . $e->getMessage());
            return false;
        }
    }

    public function getReservedSeats($busId, $date) {
        $query = "SELECT seat_number
                  FROM " . $this->table . "
                  WHERE bus_id = :bus_id
                  AND booking_date = :date
                  AND status != 'cancelled'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":bus_id", $busId);
        $stmt->bindParam(":date", $date);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function isSeatAvailable($busId, $seatNumber, $date) {
        $query = "SELECT COUNT(*) as count
                  FROM " . $this->table . "
                  WHERE bus_id = :bus_id
                  AND seat_number = :seat_number
                  AND booking_date = :date
                  AND status != 'cancelled'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":bus_id", $busId);
        $stmt->bindParam(":seat_number", $seatNumber);
        $stmt->bindParam(":date", $date);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['count'] == 0;
    }

    public function isSeatAvailableForUpdate($reservationId, $busId, $seatNumber, $date) {
        $query = "SELECT COUNT(*) as count
                  FROM " . $this->table . "
                  WHERE bus_id = :bus_id
                  AND seat_number = :seat_number
                  AND booking_date = :date
                  AND status != 'cancelled'
                  AND id != :reservation_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":bus_id", $busId);
        $stmt->bindParam(":seat_number", $seatNumber);
        $stmt->bindParam(":date", $date);
        $stmt->bindParam(":reservation_id", $reservationId);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['count'] == 0;
    }

    public function canUserEditWithinHours($reservationCreatedAt, $hours = 4) {
        if (empty($reservationCreatedAt)) {
            return false;
        }

        $createdTimestamp = strtotime($reservationCreatedAt);
        if ($createdTimestamp === false) {
            return false;
        }

        $deadlineTimestamp = strtotime("+{$hours} hours", $createdTimestamp);
        return time() <= $deadlineTimestamp;
    }

    public function updateReservationDetails($id, $bookingDate, $seatNumber, $passengerName, $passengerPhone) {
        $query = "UPDATE " . $this->table . "
                  SET booking_date = :booking_date,
                      seat_number = :seat_number,
                      passenger_name = :passenger_name,
                      passenger_phone = :passenger_phone,
                      seat_lock_key = CASE
                          WHEN status = 'cancelled' THEN NULL
                          ELSE CONCAT(bus_id, '|', DATE_FORMAT(:booking_date_key, '%Y-%m-%d'), '|', :seat_number_key)
                      END,
                      updated_at = CURRENT_TIMESTAMP
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":booking_date", $bookingDate);
        $stmt->bindParam(":seat_number", $seatNumber);
        $stmt->bindParam(":passenger_name", $passengerName);
        $stmt->bindParam(":passenger_phone", $passengerPhone);
        $stmt->bindParam(":booking_date_key", $bookingDate);
        $stmt->bindParam(":seat_number_key", $seatNumber);
        $stmt->bindParam(":id", $id);

        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Reservation update error: " . $e->getMessage());
            return false;
        }
    }

    public function areSeatsAvailable($busId, $seatNumbers, $date) {
        $reservedSeats = $this->getReservedSeats($busId, $date);

        foreach ($seatNumbers as $seat) {
            if (in_array((int)$seat, array_map('intval', $reservedSeats), true)) {
                return false;
            }
        }

        return true;
    }

    public function getByStatus($status) {
        $query = "SELECT r.*,
                         u.name as user_name, u.email,
                         b.bus_name, b.bus_number, b.route_from, b.route_to
                  FROM " . $this->table . " r
                  INNER JOIN users u ON r.user_id = u.id
                  INNER JOIN buses b ON r.bus_id = b.id
                  WHERE r.status = :status
                  ORDER BY r.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByBusId($busId) {
        $query = "SELECT r.*,
                         u.name as user_name, u.email
                  FROM " . $this->table . " r
                  INNER JOIN users u ON r.user_id = u.id
                  WHERE r.bus_id = :bus_id
                  ORDER BY r.booking_date DESC, r.seat_number ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":bus_id", $busId);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTotalCount() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    public function getCountByStatus($status) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table . " WHERE status = :status";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    public function getTotalRevenue() {
        $query = "SELECT SUM(total_amount) as revenue
                  FROM " . $this->table . "
                  WHERE status = 'confirmed'";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['revenue'] ?? 0;
    }

    public function getRecent($limit = 5) {
        $query = "SELECT r.*,
                         u.name as user_name,
                         b.bus_name, b.route_from, b.route_to
                  FROM " . $this->table . " r
                  INNER JOIN users u ON r.user_id = u.id
                  INNER JOIN buses b ON r.bus_id = b.id
                  ORDER BY r.created_at DESC
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Atomically create multiple reservations for the same bus/date.
     * Uses SeatReservationLock (named locks) + DB transaction + row lock on bus.
     *
     * @return int[]|false inserted reservation IDs
     */
    public function createMultipleAtomic($busId, $userId, $seatNumbers, $bookingDate, $passengerName, $passengerPhone, $pricePerSeat, $transactionId = null, $paymentMethod = 'cash') {
        $lock = new SeatReservationLock($this->conn);
        $seats = $this->normalizeSeatNumbers($seatNumbers);

        try {
            $lock->acquireSeats((int) $busId, $bookingDate, $seats);
            $this->conn->beginTransaction();

            // Lock the bus row to serialize seat-count updates for this bus.
            $busStmt = $this->conn->prepare("SELECT id, total_seats, available_seats, status FROM buses WHERE id = :id FOR UPDATE");
            $busStmt->bindValue(':id', (int) $busId, PDO::PARAM_INT);
            $busStmt->execute();
            $busRow = $busStmt->fetch(PDO::FETCH_ASSOC);
            if (!$busRow) {
                throw new RuntimeException('Bus not found.');
            }
            if (($busRow['status'] ?? '') !== 'active') {
                throw new RuntimeException('Bus is not active.');
            }
            $totalSeats = (int) $busRow['total_seats'];
            foreach ($seats as $seatNumber) {
                if ($seatNumber < 1 || $seatNumber > $totalSeats) {
                    throw new RuntimeException('Invalid seat number selected.');
                }
            }
            if ((int) $busRow['available_seats'] < count($seats)) {
                throw new RuntimeException('Not enough available seats on this bus.');
            }

            // Re-check availability inside the transaction under lock.
            if (!$this->areSeatsAvailable($busId, $seats, $bookingDate)) {
                throw new RuntimeException('One or more seats already reserved.');
            }

            $createdIds = [];
            $query = "INSERT INTO " . $this->table . "
                      (user_id, bus_id, seat_number, booking_date, passenger_name,
                       passenger_phone, total_amount, status, payment_method, transaction_id, seat_lock_key)
                      VALUES (:user_id, :bus_id, :seat_number, :booking_date, :passenger_name,
                              :passenger_phone, :total_amount, :status, :payment_method, :transaction_id, :seat_lock_key)";
            $stmt = $this->conn->prepare($query);
            $status = 'confirmed';

            foreach ($seats as $seatNumber) {
                $stmt->bindValue(":user_id", (int) $userId, PDO::PARAM_INT);
                $stmt->bindValue(":bus_id", (int) $busId, PDO::PARAM_INT);
                $stmt->bindValue(":seat_number", (int) $seatNumber, PDO::PARAM_INT);
                $stmt->bindValue(":booking_date", $bookingDate);
                $stmt->bindValue(":passenger_name", $passengerName);
                $stmt->bindValue(":passenger_phone", $passengerPhone);
                $stmt->bindValue(":total_amount", $pricePerSeat);
                $stmt->bindValue(":status", $status);
                $stmt->bindValue(":payment_method", $paymentMethod);
                $stmt->bindValue(":transaction_id", $transactionId);
                $stmt->bindValue(":seat_lock_key", $this->buildSeatLockKey($busId, $bookingDate, $seatNumber));

                try {
                    $executed = $stmt->execute();
                } catch (PDOException $e) {
                    $driverCode = (int) ($e->errorInfo[1] ?? 0);
                    if ($driverCode === 1062) {
                        throw new RuntimeException('Seat ' . (int) $seatNumber . ' was just booked by someone else.');
                    }
                    throw $e;
                }

                if (!$executed) {
                    $err = $stmt->errorInfo();
                    // Unique constraint violation => seat taken (race safety net).
                    if (($err[1] ?? null) == 1062) {
                        throw new RuntimeException('Seat ' . (int) $seatNumber . ' was just booked by someone else.');
                    }
                    throw new RuntimeException('Failed to reserve seat ' . (int) $seatNumber . '.');
                }
                $createdIds[] = (int) $this->conn->lastInsertId();
            }

            $this->conn->commit();
            $lock->releaseAll();

            // Recalculate from source-of-truth reservations to stay correct
            // whether or not DB triggers are present (avoids double-decrement).
            $this->recalculateBusAvailableSeats((int) $busId);
            return $createdIds;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            $lock->releaseAll();
            error_log("Reservation::createMultipleAtomic failed: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Atomically create a single reservation.
     * @return int|false inserted reservation ID
     */
    public function createSingleAtomic($busId, $userId, $seatNumber, $bookingDate, $passengerName, $passengerPhone, $totalAmount, $transactionId = null, $paymentMethod = 'cash') {
        $ids = $this->createMultipleAtomic(
            $busId,
            $userId,
            [(int) $seatNumber],
            $bookingDate,
            $passengerName,
            $passengerPhone,
            $totalAmount,
            $transactionId,
            $paymentMethod
        );
        if (is_array($ids) && !empty($ids)) {
            return (int) $ids[0];
        }
        return false;
    }

    private function buildSeatLockKey($busId, $bookingDate, $seatNumber): string {
        $date = trim((string) $bookingDate);
        $timestamp = strtotime($date);
        if ($timestamp !== false) {
            $date = date('Y-m-d', $timestamp);
        }

        return (int) $busId . '|' . substr($date, 0, 10) . '|' . (int) $seatNumber;
    }

    private function activeSeatLockKey($status, $busId, $bookingDate, $seatNumber) {
        return $status === 'cancelled' ? null : $this->buildSeatLockKey($busId, $bookingDate, $seatNumber);
    }

    private function normalizeSeatNumbers($seatNumbers) {
        $seats = is_array($seatNumbers) ? $seatNumbers : explode(',', (string) $seatNumbers);
        $clean = [];
        foreach ($seats as $seat) {
            $n = (int) trim((string) $seat);
            if ($n > 0) {
                $clean[$n] = $n;
            }
        }
        $out = array_values($clean);
        sort($out, SORT_NUMERIC);
        return $out;
    }

    private function recalculateBusAvailableSeats(int $busId): void {
        $sql = "UPDATE buses b
                SET available_seats = GREATEST(
                    0,
                    b.total_seats - (
                        SELECT COUNT(*) FROM reservations r
                        WHERE r.bus_id = b.id AND r.status = 'confirmed'
                    )
                )
                WHERE b.id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $busId, PDO::PARAM_INT);
        $stmt->execute();
    }
}
?>
