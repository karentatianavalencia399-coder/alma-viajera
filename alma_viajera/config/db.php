<?php
// config/db.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

class Database {
    private $host = 'localhost';
    private $db_name = 'alma_viajera';
    private $username = 'root'; // Cambia si usas otro usuario
    private $password = '151825'; // Cambia si tu contraseña es otra
    private $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            return $this->conn;
        } catch(PDOException $e) {
            die("ERROR DE CONEXIÓN: " . $e->getMessage() . "<br>
                 Verifica: <br>
                 - Host: {$this->host}<br>
                 - Base de datos: {$this->db_name}<br>
                 - Usuario: {$this->username}<br>
                 - Contraseña: {$this->password}");
        }
    }
}
?>