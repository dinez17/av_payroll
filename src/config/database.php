<?php

class Database {
    private $host = '172.16.224.202';
    private $db_name = 'avthar_payroll_new';
    private $username = 'av_payroll';
    private $password = 'Avthar@2020#A';
    private $port = 3306;
    private $conn;

    public function connect() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                'mysql:host=' . $this->host . ';port=' . $this->port . ';dbname=' . $this->db_name,
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            echo 'Connection Error: ' . $e->getMessage();
            exit;
        }

        return $this->conn;
    }
}

?>
