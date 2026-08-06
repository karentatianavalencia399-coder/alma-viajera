<?php
// models/Transporte.php
require_once __DIR__ . '/../config/db.php';

class Transporte {
    private $conn;
    private $table = 'transportes';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Obtiene todos los transportes
     */
    public function getAll($filtros = []) {
        try {
            $sql = "SELECT * FROM " . $this->table;
            
            $where = [];
            $params = [];
            
            if (!empty($filtros['tipo'])) {
                $where[] = "tipo = :tipo";
                $params[':tipo'] = $filtros['tipo'];
            }
            
            if (!empty($filtros['estado'])) {
                $where[] = "estado = :estado";
                $params[':estado'] = $filtros['estado'];
            }
            
            if (!empty($where)) {
                $sql .= " WHERE " . implode(" AND ", $where);
            }
            
            $sql .= " ORDER BY id DESC";
            
            $stmt = $this->conn->prepare($sql);
            
            foreach ($params as $key => &$val) {
                $stmt->bindParam($key, $val);
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error en getAll transportes: " . $e->getMessage());
            return [];
        }
    }

    public function getById($id) {
        try {
            $query = "SELECT * FROM " . $this->table . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en getById transporte: " . $e->getMessage());
            return null;
        }
    }

    public function create($data) {
        try {
            if (empty($data['tipo']) || empty($data['empresa'])) {
                return false;
            }
            
            $query = "INSERT INTO " . $this->table . " 
                      (tipo, empresa, telefono, email, sitio_web, descripcion, precio_aproximado, 
                       origen, destino, duracion, frecuencia, capacidad, servicios, horario_salida, 
                       horario_llegada, estado, creado_en) 
                      VALUES 
                      (:tipo, :empresa, :telefono, :email, :sitio_web, :descripcion, :precio_aproximado,
                       :origen, :destino, :duracion, :frecuencia, :capacidad, :servicios, :horario_salida,
                       :horario_llegada, :estado, NOW())";
            
            $stmt = $this->conn->prepare($query);
            
            $data = array_merge([
                'telefono' => '',
                'email' => '',
                'sitio_web' => '',
                'descripcion' => '',
                'precio_aproximado' => 0,
                'origen' => '',
                'destino' => '',
                'duracion' => '',
                'frecuencia' => '',
                'capacidad' => 0,
                'servicios' => '',
                'horario_salida' => '',
                'horario_llegada' => '',
                'estado' => 'activo'
            ], $data);
            
            $precio_aproximado = floatval($data['precio_aproximado']);
            $capacidad = intval($data['capacidad']);
            
            $stmt->bindParam(':tipo', $data['tipo']);
            $stmt->bindParam(':empresa', $data['empresa']);
            $stmt->bindParam(':telefono', $data['telefono']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':sitio_web', $data['sitio_web']);
            $stmt->bindParam(':descripcion', $data['descripcion']);
            $stmt->bindParam(':precio_aproximado', $precio_aproximado);
            $stmt->bindParam(':origen', $data['origen']);
            $stmt->bindParam(':destino', $data['destino']);
            $stmt->bindParam(':duracion', $data['duracion']);
            $stmt->bindParam(':frecuencia', $data['frecuencia']);
            $stmt->bindParam(':capacidad', $capacidad, PDO::PARAM_INT);
            $stmt->bindParam(':servicios', $data['servicios']);
            $stmt->bindParam(':horario_salida', $data['horario_salida']);
            $stmt->bindParam(':horario_llegada', $data['horario_llegada']);
            $stmt->bindParam(':estado', $data['estado']);
            
            if ($stmt->execute()) {
                return $this->conn->lastInsertId();
            }
            return false;
            
        } catch (Exception $e) {
            error_log("Error creating transporte: " . $e->getMessage());
            return false;
        }
    }

    public function update($id, $data) {
        try {
            $query = "UPDATE " . $this->table . " 
                      SET tipo = :tipo,
                          empresa = :empresa,
                          telefono = :telefono,
                          email = :email,
                          sitio_web = :sitio_web,
                          descripcion = :descripcion,
                          precio_aproximado = :precio_aproximado,
                          origen = :origen,
                          destino = :destino,
                          duracion = :duracion,
                          frecuencia = :frecuencia,
                          capacidad = :capacidad,
                          servicios = :servicios,
                          horario_salida = :horario_salida,
                          horario_llegada = :horario_llegada,
                          estado = :estado
                      WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            
            $precio_aproximado = floatval($data['precio_aproximado'] ?? 0);
            $capacidad = intval($data['capacidad'] ?? 0);
            
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':tipo', $data['tipo']);
            $stmt->bindParam(':empresa', $data['empresa']);
            $stmt->bindParam(':telefono', $data['telefono']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':sitio_web', $data['sitio_web']);
            $stmt->bindParam(':descripcion', $data['descripcion']);
            $stmt->bindParam(':precio_aproximado', $precio_aproximado);
            $stmt->bindParam(':origen', $data['origen']);
            $stmt->bindParam(':destino', $data['destino']);
            $stmt->bindParam(':duracion', $data['duracion']);
            $stmt->bindParam(':frecuencia', $data['frecuencia']);
            $stmt->bindParam(':capacidad', $capacidad, PDO::PARAM_INT);
            $stmt->bindParam(':servicios', $data['servicios']);
            $stmt->bindParam(':horario_salida', $data['horario_salida']);
            $stmt->bindParam(':horario_llegada', $data['horario_llegada']);
            $stmt->bindParam(':estado', $data['estado']);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Error updating transporte: " . $e->getMessage());
            return false;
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
            error_log("Error deleting transporte: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error de base de datos'];
        }
    }
}
?>