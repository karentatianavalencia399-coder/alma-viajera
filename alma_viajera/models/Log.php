<?php
// models/Log.php
require_once __DIR__ . '/../config/db.php';

class Log {
    private $conn;
    private $table = 'logs';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getAll($filtros = []) {
        try {
            $sql = "SELECT l.*, u.nombre as usuario_nombre 
                    FROM " . $this->table . " l
                    LEFT JOIN usuarios u ON l.usuario_id = u.id
                    ORDER BY l.fecha DESC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en getAll logs: " . $e->getMessage());
            return [];
        }
    }

    public function create($usuario_id, $accion, $detalles = null) {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            
            $query = "INSERT INTO " . $this->table . " 
                      (usuario_id, accion, detalles, ip, user_agent, fecha) 
                      VALUES (:usuario_id, :accion, :detalles, :ip, :user_agent, NOW())";
            
            $stmt = $this->conn->prepare($query);
            
            $detalles_json = is_array($detalles) ? json_encode($detalles) : $detalles;
            
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->bindParam(':accion', $accion);
            $stmt->bindParam(':detalles', $detalles_json);
            $stmt->bindParam(':ip', $ip);
            $stmt->bindParam(':user_agent', $user_agent);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Error creating log: " . $e->getMessage());
            return false;
        }
    }
}
?>