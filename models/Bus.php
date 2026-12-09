<?php
class Bus {
    private $conn;
    private $table = "buses";

    public $id;
    public $bus_number;
    public $bus_name;
    public $route_from;
    public $route_to;
    public $departure_time;
    public $arrival_time;
    public $total_seats;
    public $available_seats;
    public $price;
    public $status;
    public $image_string;
    public $description;
    public $bus_model;
    public $bus_made_year;
    public $company_name;
    public $driver_name;
    public $driver_contact;
    public $conductor_name;
    public $conductor_contact;
    public $route_stops;
    public $break_stops;
    public $journey_attractions;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Create new bus
     */
   private $lastError = '';

public function getLastError() {
    return $this->lastError;
}

public function create($data) {
    $query = "INSERT INTO " . $this->table . " 
              (bus_number, bus_name, route_from, route_to, departure_time, arrival_time, 
               total_seats, available_seats, price, status, image_string,
               description, bus_model, bus_made_year, company_name, driver_name, driver_contact,
               conductor_name, conductor_contact, route_stops, break_stops, journey_attractions) 
              VALUES (:bus_number, :bus_name, :route_from, :route_to, :departure_time, 
                      :arrival_time, :total_seats, :available_seats, :price, :status, :image_string,
                      :description, :bus_model, :bus_made_year, :company_name, :driver_name, :driver_contact,
                      :conductor_name, :conductor_contact, :route_stops, :break_stops, :journey_attractions)";
    
    try {
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":bus_number", $data['bus_number']);
        $stmt->bindParam(":bus_name", $data['bus_name']);
        $stmt->bindParam(":route_from", $data['route_from']);
        $stmt->bindParam(":route_to", $data['route_to']);
        $stmt->bindParam(":departure_time", $data['departure_time']);
        $stmt->bindParam(":arrival_time", $data['arrival_time']);
        $stmt->bindParam(":total_seats", $data['total_seats']);
        $stmt->bindParam(":available_seats", $data['available_seats']);
        $stmt->bindParam(":price", $data['price']);
        $stmt->bindParam(":status", $data['status']);
        $stmt->bindParam(':image_string', $data['image_string']);
        $stmt->bindValue(':description', $data['description'] ?? null);
        $stmt->bindValue(':bus_model', $data['bus_model'] ?? null);
        $stmt->bindValue(':bus_made_year', $data['bus_made_year'] !== '' ? $data['bus_made_year'] : null, PDO::PARAM_INT);
        $stmt->bindValue(':company_name', $data['company_name'] ?? null);
        $stmt->bindValue(':driver_name', $data['driver_name'] ?? null);
        $stmt->bindValue(':driver_contact', $data['driver_contact'] ?? null);
        $stmt->bindValue(':conductor_name', $data['conductor_name'] ?? null);
        $stmt->bindValue(':conductor_contact', $data['conductor_contact'] ?? null);
        $stmt->bindValue(':route_stops', $data['route_stops'] ?? null);
        $stmt->bindValue(':break_stops', $data['break_stops'] ?? null);
        $stmt->bindValue(':journey_attractions', $data['journey_attractions'] ?? null);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        } else {
            $errorInfo = $stmt->errorInfo();
            $this->lastError = "SQL Error: " . $errorInfo[2];
            return false;
        }
    } catch (PDOException $e) {
        $this->lastError = $e->getMessage();
        return false;
    }
}
    /**
     * Get all buses
     */
    public function getAll($status = null) {
        $query = "SELECT * FROM " . $this->table;
        
        if ($status) {
            $query .= " WHERE status = :status";
        }
        
        $query .= " ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        
        if ($status) {
            $stmt->bindParam(":status", $status);
        }
        
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get bus by ID
     */
    public function getById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id = :id LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get bus by bus number
     */
    public function getByBusNumber($busNumber) {
        $query = "SELECT * FROM " . $this->table . " WHERE bus_number = :bus_number LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":bus_number", $busNumber);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Search buses by route
     */
    public function search($from, $to, $date = null) {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE route_from LIKE :from 
                  AND route_to LIKE :to 
                  AND status = 'active'";
        
        $stmt = $this->conn->prepare($query);
        
        $from = "%{$from}%";
        $to = "%{$to}%";
        
        $stmt->bindParam(":from", $from);
        $stmt->bindParam(":to", $to);
        
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update bus
     */
    public function update($id, $data) {
        $query = "UPDATE " . $this->table . " 
                  SET bus_number = :bus_number, 
                      bus_name = :bus_name, 
                      route_from = :route_from, 
                      route_to = :route_to, 
                      departure_time = :departure_time, 
                      arrival_time = :arrival_time, 
                      total_seats = :total_seats, 
                      available_seats = :available_seats, 
                      price = :price, 
                      status = :status,
                      image_string = :image_string,
                      description = :description,
                      bus_model = :bus_model,
                      bus_made_year = :bus_made_year,
                      company_name = :company_name,
                      driver_name = :driver_name,
                      driver_contact = :driver_contact,
                      conductor_name = :conductor_name,
                      conductor_contact = :conductor_contact,
                      route_stops = :route_stops,
                      break_stops = :break_stops,
                      journey_attractions = :journey_attractions,
                      updated_at = CURRENT_TIMESTAMP 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":bus_number", $data['bus_number']);
        $stmt->bindParam(":bus_name", $data['bus_name']);
        $stmt->bindParam(":route_from", $data['route_from']);
        $stmt->bindParam(":route_to", $data['route_to']);
        $stmt->bindParam(":departure_time", $data['departure_time']);
        $stmt->bindParam(":arrival_time", $data['arrival_time']);
        $stmt->bindParam(":total_seats", $data['total_seats']);
        $stmt->bindParam(":available_seats", $data['available_seats']);
        $stmt->bindParam(":price", $data['price']);
        $stmt->bindParam(":status", $data['status']);
        $stmt->bindValue(":image_string", $data['image_string'] ?? null);
        $stmt->bindValue(":description", $data['description'] ?? null);
        $stmt->bindValue(":bus_model", $data['bus_model'] ?? null);
        $stmt->bindValue(":bus_made_year", ($data['bus_made_year'] !== '' && $data['bus_made_year'] !== null) ? (int)$data['bus_made_year'] : null, PDO::PARAM_INT);
        $stmt->bindValue(":company_name", $data['company_name'] ?? null);
        $stmt->bindValue(":driver_name", $data['driver_name'] ?? null);
        $stmt->bindValue(":driver_contact", $data['driver_contact'] ?? null);
        $stmt->bindValue(":conductor_name", $data['conductor_name'] ?? null);
        $stmt->bindValue(":conductor_contact", $data['conductor_contact'] ?? null);
        $stmt->bindValue(":route_stops", $data['route_stops'] ?? null);
        $stmt->bindValue(":break_stops", $data['break_stops'] ?? null);
        $stmt->bindValue(":journey_attractions", $data['journey_attractions'] ?? null);
        $stmt->bindParam(":id", $id);
        
        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Bus update error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete bus
     */
    public function delete($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        
        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Bus deletion error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update available seats (decrement). Kept for backward compatibility.
     */
    public function updateSeats($busId, $seats) {
        $query = "UPDATE " . $this->table . " 
                  SET available_seats = GREATEST(0, available_seats - :seats) 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":seats", $seats);
        $stmt->bindParam(":id", $busId);
        
        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Seat update error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Restore available seats (when booking is cancelled). Kept for backward compatibility.
     */
    public function restoreSeats($busId, $seats) {
        $query = "UPDATE " . $this->table . " 
                  SET available_seats = LEAST(total_seats, available_seats + :seats) 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":seats", $seats);
        $stmt->bindParam(":id", $busId);
        
        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Seat restore error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Recalculate available seats from actual confirmed reservations.
     * Use this to avoid drift/double-count when triggers and app code both run.
     */
    public function recalculateAvailableSeats($busId) {
        $query = "UPDATE " . $this->table . " b
                  SET available_seats = GREATEST(
                      0,
                      b.total_seats - (
                          SELECT COUNT(*) FROM reservations r
                          WHERE r.bus_id = b.id AND r.status = 'confirmed'
                      )
                  )
                  WHERE b.id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $busId);
        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Seat recalc error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get buses by route
     */
    public function getByRoute($from, $to) {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE route_from = :from 
                  AND route_to = :to 
                  AND status = 'active'
                  ORDER BY departure_time ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":from", $from);
        $stmt->bindParam(":to", $to);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get total bus count
     */
    public function getTotalCount() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table;
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    /**
     * Get active bus count
     */
    public function getActiveCount() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table . " WHERE status = 'active'";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    /**
     * Check if bus number exists
     */
    public function busNumberExists($busNumber, $excludeId = null) {
        $query = "SELECT id FROM " . $this->table . " WHERE bus_number = :bus_number";
        
        if ($excludeId) {
            $query .= " AND id != :id";
        }
        
        $query .= " LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":bus_number", $busNumber);
        
        if ($excludeId) {
            $stmt->bindParam(":id", $excludeId);
        }
        
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }
}
?>