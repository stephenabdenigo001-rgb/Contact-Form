<?php
class Database {
    private $host = "localhost";
    private $db_name = "mydb5";
    private $username = "root";
    private $password = "admin";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host={$this->host};dbname={$this->db_name}",
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e){
            die("DB Error: " . $e->getMessage());
        }
        return $this->conn;
    }
}