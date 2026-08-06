<?php
// models/Resena.php
require_once __DIR__ . '/../config/db.php';

class Resena {
    private $conn;
    private $table = 'resenas';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Obtiene todas las reseñas
     */
    public function getAll($filtros = []) {
        try {
            $sql = "SELECT r.*, 
                    u.nombre as nombre_usuario,
                    u.email as email_usuario
                    FROM " . $this->table . " r
                    LEFT JOIN usuarios u ON r.usuario_id = u.id";
            
            $where = [];
            $params = [];
            
            if (!empty($filtros['tipo'])) {
                $where[] = "r.tipo = :tipo";
                $params[':tipo'] = $filtros['tipo'];
            }
            
            if (!empty($filtros['usuario_id'])) {
                $where[] = "r.usuario_id = :usuario_id";
                $params[':usuario_id'] = $filtros['usuario_id'];
            }
            
            if (!empty($filtros['referencia_id'])) {
                $where[] = "r.referencia_id = :referencia_id";
                $params[':referencia_id'] = $filtros['referencia_id'];
            }
            
            if (isset($filtros['aprobada'])) {
                $where[] = "r.aprobada = :aprobada";
                $params[':aprobada'] = $filtros['aprobada'] ? 1 : 0;
            }
            
            if (!empty($where)) {
                $sql .= " WHERE " . implode(" AND ", $where);
            }
            
            $sql .= " ORDER BY r.fecha DESC";
            
            $stmt = $this->conn->prepare($sql);
            
            foreach ($params as $key => &$val) {
                $stmt->bindParam($key, $val);
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error en getAll resenas: " . $e->getMessage());
            return [];
        }
    }

    public function getById($id) {
        try {
            $query = "SELECT r.*, u.nombre as nombre_usuario, u.email as email_usuario
                      FROM " . $this->table . " r
                      LEFT JOIN usuarios u ON r.usuario_id = u.id
                      WHERE r.id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en getById resena: " . $e->getMessage());
            return null;
        }
    }

    public function getByUsuario($usuario_id, $filtros = []) {
        $filtros['usuario_id'] = $usuario_id;
        return $this->getAll($filtros);
    }

    public function getByReferencia($tipo, $referencia_id, $solo_aprobadas = true) {
        $filtros = [
            'tipo' => $tipo,
            'referencia_id' => $referencia_id
        ];
        
        if ($solo_aprobadas) {
            $filtros['aprobada'] = true;
        }
        
        return $this->getAll($filtros);
    }

    public function create($data) {
        try {
            if ($this->usuarioYaReseno($data['usuario_id'], $data['tipo'], $data['referencia_id'])) {
                return ['success' => false, 'error' => 'Ya has reseñado este item'];
            }
            
            if ($data['calificacion'] < 1 || $data['calificacion'] > 5) {
                return ['success' => false, 'error' => 'Calificación inválida'];
            }
            
            $query = "INSERT INTO " . $this->table . " 
                      (usuario_id, tipo, referencia_id, calificacion, comentario, aprobada, fecha) 
                      VALUES (:usuario_id, :tipo, :referencia_id, :calificacion, :comentario, 1, NOW())";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(':usuario_id', $data['usuario_id']);
            $stmt->bindParam(':tipo', $data['tipo']);
            $stmt->bindParam(':referencia_id', $data['referencia_id']);
            $stmt->bindParam(':calificacion', $data['calificacion']);
            $stmt->bindParam(':comentario', $data['comentario']);
            
            if ($stmt->execute()) {
                return ['success' => true, 'id' => $this->conn->lastInsertId()];
            }
            
            return ['success' => false, 'error' => 'Error al crear'];
            
        } catch (PDOException $e) {
            error_log("Error creating review: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error de base de datos'];
        }
    }

    public function update($id, $data) {
        try {
            if (isset($data['calificacion']) && ($data['calificacion'] < 1 || $data['calificacion'] > 5)) {
                return ['success' => false, 'error' => 'Calificación inválida'];
            }
            
            $query = "UPDATE " . $this->table . " 
                      SET calificacion = :calificacion, 
                          comentario = :comentario,
                          fecha_actualizacion = NOW()
                      WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':calificacion', $data['calificacion']);
            $stmt->bindParam(':comentario', $data['comentario']);
            
            if ($stmt->execute()) {
                return ['success' => true];
            }
            
            return ['success' => false, 'error' => 'Error al actualizar'];
            
        } catch (PDOException $e) {
            error_log("Error updating review: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error de base de datos'];
        }
    }

    public function delete($id) {
        try {
            $query = "DELETE FROM " . $this->table . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                return ['success' => true];
            }
            
            return ['success' => false, 'error' => 'Error al eliminar'];
            
        } catch (PDOException $e) {
            error_log("Error deleting review: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error de base de datos'];
        }
    }

    public function usuarioYaReseno($usuario_id, $tipo, $referencia_id) {
        try {
            $query = "SELECT COUNT(*) as total FROM " . $this->table . " 
                      WHERE usuario_id = :usuario_id 
                      AND tipo = :tipo 
                      AND referencia_id = :referencia_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->bindParam(':tipo', $tipo);
            $stmt->bindParam(':referencia_id', $referencia_id);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'] > 0;
        } catch (PDOException $e) {
            error_log("Error checking if user reviewed: " . $e->getMessage());
            return false;
        }
    }
}
?>