<?php
// models/RecuperacionPassword.php
require_once __DIR__ . '/../config/db.php';

class RecuperacionPassword {
    private $conn;
    private $table = 'recuperacion_password';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function crearToken($usuario_id, $token, $expiracion) {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            
            $query = "INSERT INTO " . $this->table . " 
                      (usuario_id, token, expiracion, ip_solicitud, user_agent, usado) 
                      VALUES (:usuario_id, :token, :expiracion, :ip_solicitud, :user_agent, 0)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->bindParam(':token', $token);
            $stmt->bindParam(':expiracion', $expiracion);
            $stmt->bindParam(':ip_solicitud', $ip);
            $stmt->bindParam(':user_agent', $user_agent);
            
            if ($stmt->execute()) {
                return ['success' => true];
            }
            return ['success' => false];
            
        } catch (PDOException $e) {
            error_log("Error creating token: " . $e->getMessage());
            return ['success' => false];
        }
    }

    public function verificarToken($token) {
        try {
            $query = "SELECT r.*, u.email, u.nombre
                      FROM " . $this->table . " r
                      JOIN usuarios u ON r.usuario_id = u.id
                      WHERE r.token = :token 
                      AND r.usado = 0 
                      AND r.expiracion > NOW()";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':token', $token);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error verifying token: " . $e->getMessage());
            return false;
        }
    }

    public function marcarComoUsado($token) {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            
            $query = "UPDATE " . $this->table . " 
                      SET usado = 1, 
                          fecha_uso = NOW(),
                          ip_uso = :ip_uso
                      WHERE token = :token";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':token', $token);
            $stmt->bindParam(':ip_uso', $ip);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error marking token as used: " . $e->getMessage());
            return false;
        }
    }

    public function limpiarExpirados() {
        try {
            $query = "DELETE FROM " . $this->table . " WHERE expiracion < NOW()";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("Error cleaning expired tokens: " . $e->getMessage());
            return 0;
        }
    }
}
?>