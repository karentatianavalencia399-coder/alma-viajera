<?php
// models/Configuracion.php
require_once __DIR__ . '/../config/db.php';

class Configuracion {
    private $conn;
    private $table = 'configuracion';
    private $cache = null;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getAll() {
        try {
            if ($this->cache !== null) {
                return $this->cache;
            }
            
            $query = "SELECT * FROM " . $this->table;
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            $config = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $config[$row['clave']] = $row['valor'];
            }
            
            // Valores por defecto
            $defaults = [
                'nombre_sistema' => 'Alma Viajera',
                'email_contacto' => 'admin@almaviajera.com',
                'telefono_contacto' => '+57 123 456 7890',
                'color_principal' => '#0d6efd',
                'limite_usuarios' => '100',
                'mantenimiento' => 'false',
                'notificaciones_email' => 'true'
            ];
            
            foreach ($defaults as $key => $value) {
                if (!isset($config[$key])) {
                    $config[$key] = $value;
                }
            }
            
            $this->cache = $config;
            return $config;
            
        } catch (PDOException $e) {
            error_log("Error en getAll configuracion: " . $e->getMessage());
            return [];
        }
    }

    public function get($clave, $default = null) {
        try {
            $query = "SELECT valor FROM " . $this->table . " WHERE clave = :clave";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':clave', $clave);
            $stmt->execute();
            
            if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                return $row['valor'];
            }
            
            return $default;
            
        } catch (PDOException $e) {
            error_log("Error en get config: " . $e->getMessage());
            return $default;
        }
    }

    public function set($clave, $valor) {
        try {
            $query = "SELECT id FROM " . $this->table . " WHERE clave = :clave";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':clave', $clave);
            $stmt->execute();
            
            if ($stmt->fetch()) {
                $query = "UPDATE " . $this->table . " SET valor = :valor, actualizado_en = NOW() WHERE clave = :clave";
            } else {
                $query = "INSERT INTO " . $this->table . " (clave, valor, tipo, grupo) VALUES (:clave, :valor, 'string', 'general')";
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':clave', $clave);
            $stmt->bindParam(':valor', $valor);
            
            $result = $stmt->execute();
            
            if ($result) {
                $this->cache = null;
            }
            
            return $result;
            
        } catch (PDOException $e) {
            error_log("Error setting config $clave: " . $e->getMessage());
            return false;
        }
    }

    public function updateMultiple($data) {
        try {
            $this->conn->beginTransaction();
            
            foreach ($data as $clave => $valor) {
                $this->set($clave, $valor);
            }
            
            $this->conn->commit();
            $this->cache = null;
            return true;
            
        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("Error updating multiple config: " . $e->getMessage());
            return false;
        }
    }
}
?>