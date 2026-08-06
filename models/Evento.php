<?php
// models/Evento.php
require_once __DIR__ . '/../config/db.php';

class Evento {
    private $conn;
    private $table = 'eventos';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Obtiene todos los eventos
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
            
            if (!empty($filtros['categoria'])) {
                $where[] = "categoria = :categoria";
                $params[':categoria'] = $filtros['categoria'];
            }
            
            if (!empty($filtros['estado'])) {
                $where[] = "estado = :estado";
                $params[':estado'] = $filtros['estado'];
            }
            
            if (!empty($where)) {
                $sql .= " WHERE " . implode(" AND ", $where);
            }
            
            $sql .= " ORDER BY fecha_evento DESC";
            
            $stmt = $this->conn->prepare($sql);
            
            foreach ($params as $key => &$val) {
                $stmt->bindParam($key, $val);
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error en getAll eventos: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtiene eventos próximos (fecha actual o posterior)
     */
    public function getProximos($limite = 10) {
        try {
            $fecha_actual = date('Y-m-d');
            $query = "SELECT * FROM " . $this->table . " 
                      WHERE fecha_evento >= :fecha_actual AND estado = 'activo'
                      ORDER BY fecha_evento ASC
                      LIMIT :limite";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':fecha_actual', $fecha_actual);
            $stmt->bindParam(':limite', $limite, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en getProximos: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtiene eventos pasados
     */
    public function getPasados($limite = 10) {
        try {
            $fecha_actual = date('Y-m-d');
            $query = "SELECT * FROM " . $this->table . " 
                      WHERE fecha_evento < :fecha_actual AND estado = 'activo'
                      ORDER BY fecha_evento DESC
                      LIMIT :limite";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':fecha_actual', $fecha_actual);
            $stmt->bindParam(':limite', $limite, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en getPasados: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtiene eventos por ciudad
     */
    public function getByCiudad($ciudad) {
        try {
            $query = "SELECT * FROM " . $this->table . " 
                      WHERE ciudad LIKE :ciudad AND estado = 'activo'
                      ORDER BY fecha_evento DESC";
            
            $stmt = $this->conn->prepare($query);
            $ciudad_param = '%' . $ciudad . '%';
            $stmt->bindParam(':ciudad', $ciudad_param);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en getByCiudad: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtiene eventos por categoría
     */
    public function getByCategoria($categoria) {
        try {
            $query = "SELECT * FROM " . $this->table . " 
                      WHERE categoria = :categoria AND estado = 'activo'
                      ORDER BY fecha_evento DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':categoria', $categoria);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en getByCategoria: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtiene eventos destacados (próximos y con capacidad)
     */
    public function getDestacados($limite = 5) {
        try {
            $fecha_actual = date('Y-m-d');
            $query = "SELECT * FROM " . $this->table . " 
                      WHERE fecha_evento >= :fecha_actual AND estado = 'activo'
                      ORDER BY fecha_evento ASC
                      LIMIT :limite";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':fecha_actual', $fecha_actual);
            $stmt->bindParam(':limite', $limite, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en getDestacados: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Busca eventos por término
     */
    public function buscar($termino) {
        try {
            $query = "SELECT * FROM " . $this->table . " 
                      WHERE (titulo LIKE :termino OR descripcion LIKE :termino OR ubicacion LIKE :termino)
                      AND estado = 'activo'
                      ORDER BY fecha_evento DESC";
            
            $stmt = $this->conn->prepare($query);
            $termino_param = '%' . $termino . '%';
            $stmt->bindParam(':termino', $termino_param);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en buscar: " . $e->getMessage());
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
            error_log("Error en getById evento: " . $e->getMessage());
            return null;
        }
    }

    public function create($data) {
        try {
            if (empty($data['titulo']) || empty($data['ciudad']) || empty($data['ubicacion']) || empty($data['descripcion'])) {
                return false;
            }
            
            $query = "INSERT INTO " . $this->table . " 
                      (titulo, ciudad, ubicacion, fecha_evento, fecha_fin, hora_inicio, hora_fin, 
                       descripcion, organizador, telefono, email, sitio_web, costo, capacidad, 
                       categoria, artistas, patrocinadores, imagen, estado, creado_en) 
                      VALUES 
                      (:titulo, :ciudad, :ubicacion, :fecha_evento, :fecha_fin, :hora_inicio, :hora_fin,
                       :descripcion, :organizador, :telefono, :email, :sitio_web, :costo, :capacidad,
                       :categoria, :artistas, :patrocinadores, :imagen, :estado, NOW())";
            
            $stmt = $this->conn->prepare($query);
            
            $data = array_merge([
                'fecha_evento' => null,
                'fecha_fin' => null,
                'hora_inicio' => '',
                'hora_fin' => '',
                'organizador' => '',
                'telefono' => '',
                'email' => '',
                'sitio_web' => '',
                'costo' => 0,
                'capacidad' => 0,
                'categoria' => '',
                'artistas' => '',
                'patrocinadores' => '',
                'imagen' => 'evento_default.jpg',
                'estado' => 'activo'
            ], $data);
            
            $costo = floatval($data['costo']);
            $capacidad = intval($data['capacidad']);
            
            $stmt->bindParam(':titulo', $data['titulo']);
            $stmt->bindParam(':ciudad', $data['ciudad']);
            $stmt->bindParam(':ubicacion', $data['ubicacion']);
            $stmt->bindParam(':fecha_evento', $data['fecha_evento']);
            $stmt->bindParam(':fecha_fin', $data['fecha_fin']);
            $stmt->bindParam(':hora_inicio', $data['hora_inicio']);
            $stmt->bindParam(':hora_fin', $data['hora_fin']);
            $stmt->bindParam(':descripcion', $data['descripcion']);
            $stmt->bindParam(':organizador', $data['organizador']);
            $stmt->bindParam(':telefono', $data['telefono']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':sitio_web', $data['sitio_web']);
            $stmt->bindParam(':costo', $costo);
            $stmt->bindParam(':capacidad', $capacidad, PDO::PARAM_INT);
            $stmt->bindParam(':categoria', $data['categoria']);
            $stmt->bindParam(':artistas', $data['artistas']);
            $stmt->bindParam(':patrocinadores', $data['patrocinadores']);
            $stmt->bindParam(':imagen', $data['imagen']);
            $stmt->bindParam(':estado', $data['estado']);
            
            if ($stmt->execute()) {
                return $this->conn->lastInsertId();
            }
            return false;
            
        } catch (Exception $e) {
            error_log("Error creating evento: " . $e->getMessage());
            return false;
        }
    }

    public function update($id, $data) {
        try {
            $query = "UPDATE " . $this->table . " 
                      SET titulo = :titulo,
                          ciudad = :ciudad,
                          ubicacion = :ubicacion,
                          fecha_evento = :fecha_evento,
                          fecha_fin = :fecha_fin,
                          hora_inicio = :hora_inicio,
                          hora_fin = :hora_fin,
                          descripcion = :descripcion,
                          organizador = :organizador,
                          telefono = :telefono,
                          email = :email,
                          sitio_web = :sitio_web,
                          costo = :costo,
                          capacidad = :capacidad,
                          categoria = :categoria,
                          artistas = :artistas,
                          patrocinadores = :patrocinadores,
                          estado = :estado";
            
            if (isset($data['imagen']) && !empty($data['imagen'])) {
                $query .= ", imagen = :imagen";
            }
            
            $query .= " WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            
            $costo = floatval($data['costo'] ?? 0);
            $capacidad = intval($data['capacidad'] ?? 0);
            
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':titulo', $data['titulo']);
            $stmt->bindParam(':ciudad', $data['ciudad']);
            $stmt->bindParam(':ubicacion', $data['ubicacion']);
            $stmt->bindParam(':fecha_evento', $data['fecha_evento']);
            $stmt->bindParam(':fecha_fin', $data['fecha_fin']);
            $stmt->bindParam(':hora_inicio', $data['hora_inicio']);
            $stmt->bindParam(':hora_fin', $data['hora_fin']);
            $stmt->bindParam(':descripcion', $data['descripcion']);
            $stmt->bindParam(':organizador', $data['organizador']);
            $stmt->bindParam(':telefono', $data['telefono']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':sitio_web', $data['sitio_web']);
            $stmt->bindParam(':costo', $costo);
            $stmt->bindParam(':capacidad', $capacidad, PDO::PARAM_INT);
            $stmt->bindParam(':categoria', $data['categoria']);
            $stmt->bindParam(':artistas', $data['artistas']);
            $stmt->bindParam(':patrocinadores', $data['patrocinadores']);
            $stmt->bindParam(':estado', $data['estado']);
            
            if (isset($data['imagen']) && !empty($data['imagen'])) {
                $stmt->bindParam(':imagen', $data['imagen']);
            }
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Error updating evento: " . $e->getMessage());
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
            error_log("Error deleting evento: " . $e->getMessage());
            return false;
        }
    }
}
?>