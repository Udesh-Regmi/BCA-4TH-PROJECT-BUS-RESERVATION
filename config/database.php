<?php
class Database {
    private $conn;

    private function env(string $key, $default = null) {
        $value = getenv($key);
        if ($value === false || $value === '') {
            return $default;
        }
        return $value;
    }

    public function getConnection() {
        $dbName = $this->env('DB_NAME', 'bus_reservation');
        $username = $this->env('DB_USER', '');
        $password = $this->env('DB_PASS', '');
        $host = $this->env('DB_HOST', '127.0.0.1');
        $port = $this->env('DB_PORT', '3306');
        $socket = $this->env('DB_SOCKET', '/opt/lampp/var/mysql/mysql.sock');
        $charset = $this->env('DB_CHARSET', 'utf8mb4');

        try {
            if ($socket && file_exists($socket)) {
                $dsn = "mysql:unix_socket={$socket};dbname={$dbName};charset={$charset}";
            } else {
                $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset={$charset}";
            }

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            $this->conn = new PDO($dsn, $username, $password, $options);
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            http_response_code(500);
            die('A database connection error occurred. Please try again later.');
        }

        return $this->conn;
    }
}