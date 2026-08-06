<?php
// models/Hotel.
require_once __DIR__ . '/../config/db.php';

class Hotel {
    private $conn;
    private $table = 'hoteles';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Obtiene todos los hoteles
     */
    public function getAll($filtros = []) {
        try {
            $sql = "SELECT * FROM " . $this->table;
            
            $where = [];
            $params = [];
            
            if (!empty($filtros['ciudad'])) {
                $where[] = "ciudad LIKE :ciudad";
                $params[':ciudad'] = '%' . $filtros['ciudad'] . '%';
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
            error_log("Error en getAll hoteles: " . $e->getMessage());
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
            error_log("Error en getById hotel: " . $e->getMessage());
            return null;
        }
    }

    public function create($data) {
        try {
            if (empty($data['nombre']) || empty($data['ciudad']) || empty($data['direccion'])) {
                return false;
            }
            
            $query = "INSERT INTO " . $this->table . " 
                      (nombre, ciudad, direccion, descripcion, precio_noche, telefono, email, 
                       sitio_web, categoria, habitaciones, servicios, horario_checkin, 
                       horario_checkout, imagen, estado, fecha_creacion) 
                      VALUES 
                      (:nombre, :ciudad, :direccion, :descripcion, :precio_noche, :telefono, :email,
                       :sitio_web, :categoria, :habitaciones, :servicios, :horario_checkin,
                       :horario_checkout, :imagen, :estado, NOW())";
            
            $stmt = $this->conn->prepare($query);
            
            $data = array_merge([
                'descripcion' => '',
                'precio_noche' => 0,
                'telefono' => '',
                'email' => '',
                'sitio_web' => '',
                'categoria' => '',
                'habitaciones' => 0,
                'servicios' => '',
                'horario_checkin' => '15:00',
                'horario_checkout' => '12:00',
                'imagen' => 'hotel_default.jpg',
                'estado' => 'activo'
            ], $data);
            
            $precio_noche = floatval($data['precio_noche']);
            $habitaciones = intval($data['habitaciones']);
            
            $stmt->bindParam(':nombre', $data['nombre']);
            $stmt->bindParam(':ciudad', $data['ciudad']);
            $stmt->bindParam(':direccion', $data['direccion']);
            $stmt->bindParam(':descripcion', $data['descripcion']);
            $stmt->bindParam(':precio_noche', $precio_noche);
            $stmt->bindParam(':telefono', $data['telefono']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':sitio_web', $data['sitio_web']);
            $stmt->bindParam(':categoria', $data['categoria']);
            $stmt->bindParam(':habitaciones', $habitaciones, PDO::PARAM_INT);
            $stmt->bindParam(':servicios', $data['servicios']);
            $stmt->bindParam(':horario_checkin', $data['horario_checkin']);
            $stmt->bindParam(':horario_checkout', $data['horario_checkout']);
            $stmt->bindParam(':imagen', $data['imagen']);
            $stmt->bindParam(':estado', $data['estado']);
            
            if ($stmt->execute()) {
                return $this->conn->lastInsertId();
            }
            return false;
            
        } catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
    exit;
        }
    }

    public function update($id, $data) {
        try {
            $query = "UPDATE " . $this->table . " 
                      SET nombre = :nombre,
                          ciudad = :ciudad,
                          direccion = :direccion,
                          descripcion = :descripcion,
                          precio_noche = :precio_noche,
                          telefono = :telefono,
                          email = :email,
                          sitio_web = :sitio_web,
                          categoria = :categoria,
                          habitaciones = :habitaciones,
                          servicios = :servicios,
                          horario_checkin = :horario_checkin,
                          horario_checkout = :horario_checkout,
                          estado = :estado";
            
            if (isset($data['imagen']) && !empty($data['imagen'])) {
                $query .= ", imagen = :imagen";
            }
            
            $query .= " WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            
            $precio_noche = floatval($data['precio_noche'] ?? 0);
            $habitaciones = intval($data['habitaciones'] ?? 0);
            
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':nombre', $data['nombre']);
            $stmt->bindParam(':ciudad', $data['ciudad']);
            $stmt->bindParam(':direccion', $data['direccion']);
            $stmt->bindParam(':descripcion', $data['descripcion']);
            $stmt->bindParam(':precio_noche', $precio_noche);
            $stmt->bindParam(':telefono', $data['telefono']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':sitio_web', $data['sitio_web']);
            $stmt->bindParam(':categoria', $data['categoria']);
            $stmt->bindParam(':habitaciones', $habitaciones, PDO::PARAM_INT);
            $stmt->bindParam(':servicios', $data['servicios']);
            $stmt->bindParam(':horario_checkin', $data['horario_checkin']);
            $stmt->bindParam(':horario_checkout', $data['horario_checkout']);
            $stmt->bindParam(':estado', $data['estado']);
            
            if (isset($data['imagen']) && !empty($data['imagen'])) {
                $stmt->bindParam(':imagen', $data['imagen']);
            }
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Error updating hotel: " . $e->getMessage());
            return false;
        }
    }

    public function delete($id) {
        try {
            $query = "DELETE FROM " . $this->table . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error deleting hotel: " . $e->getMessage());
            return false;
        }
    }
}
?>