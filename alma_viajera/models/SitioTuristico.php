<?php
// models/SitioTuristico.php
require_once __DIR__ . '/../config/db.php';

class SitioTuristico {

    private $conn;
    private $table = 'sitios_turisticos';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /* ===============================
       OBTENER TODOS LOS SITIOS
    ===============================*/
    public function getAll($filtros = []) {

        try {

            $sql = "SELECT * FROM " . $this->table;
            $where = [];
            $params = [];

            if (!empty($filtros['ciudad'])) {
                $where[] = "ciudad LIKE :ciudad";
                $params[':ciudad'] = '%' . $filtros['ciudad'] . '%';
            }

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

            echo "ERROR getAll: " . $e->getMessage();
            return [];

        }

    }

    /* ===============================
       OBTENER POR ID
    ===============================*/
    public function getById($id) {

        try {

            $query = "SELECT * FROM " . $this->table . " WHERE id = :id";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();

            return $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {

            echo "ERROR getById: " . $e->getMessage();
            return null;

        }

    }

    /* ===============================
       CREAR SITIO TURISTICO
    ===============================*/
    public function create($data) {

        try {

            if (empty($data['nombre']) || empty($data['ciudad']) || empty($data['descripcion'])) {
                echo "Faltan datos obligatorios";
                return false;
            }

            $query = "INSERT INTO " . $this->table . "
            (nombre, ciudad, descripcion, horario, costo_entrada, telefono, email,
            sitio_web, tipo, duracion_visita, mejor_epoca, accesibilidad, servicios,
            imagen, estado, creado_en)

            VALUES
            (:nombre, :ciudad, :descripcion, :horario, :costo_entrada, :telefono, :email,
            :sitio_web, :tipo, :duracion_visita, :mejor_epoca, :accesibilidad, :servicios,
            :imagen, :estado, NOW())";

            $stmt = $this->conn->prepare($query);

            $data = array_merge([

                'horario' => '',
                'costo_entrada' => 0,
                'telefono' => '',
                'email' => '',
                'sitio_web' => '',
                'tipo' => '',
                'duracion_visita' => '',
                'mejor_epoca' => '',
                'accesibilidad' => '',
                'servicios' => '',
                'imagen' => 'sitio_default.jpg',
                'estado' => 'activo'

            ], $data);

            $costo = floatval($data['costo_entrada']);

            $stmt->bindParam(':nombre', $data['nombre']);
            $stmt->bindParam(':ciudad', $data['ciudad']);
            $stmt->bindParam(':descripcion', $data['descripcion']);
            $stmt->bindParam(':horario', $data['horario']);
            $stmt->bindParam(':costo_entrada', $costo);
            $stmt->bindParam(':telefono', $data['telefono']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':sitio_web', $data['sitio_web']);
            $stmt->bindParam(':tipo', $data['tipo']);
            $stmt->bindParam(':duracion_visita', $data['duracion_visita']);
            $stmt->bindParam(':mejor_epoca', $data['mejor_epoca']);
            $stmt->bindParam(':accesibilidad', $data['accesibilidad']);
            $stmt->bindParam(':servicios', $data['servicios']);
            $stmt->bindParam(':imagen', $data['imagen']);
            $stmt->bindParam(':estado', $data['estado']);

            if ($stmt->execute()) {
                return $this->conn->lastInsertId();
            }

            return false;

        } catch (PDOException $e) {

            echo "ERROR CREATE: " . $e->getMessage();
            exit;

        }

    }

    /* ===============================
       ACTUALIZAR
    ===============================*/
    public function update($id, $data) {

        try {

            $query = "UPDATE " . $this->table . "

            SET nombre = :nombre,
                ciudad = :ciudad,
                descripcion = :descripcion,
                horario = :horario,
                costo_entrada = :costo_entrada,
                telefono = :telefono,
                email = :email,
                sitio_web = :sitio_web,
                tipo = :tipo,
                duracion_visita = :duracion_visita,
                mejor_epoca = :mejor_epoca,
                accesibilidad = :accesibilidad,
                servicios = :servicios,
                estado = :estado

            WHERE id = :id";

            $stmt = $this->conn->prepare($query);

            $costo = floatval($data['costo_entrada'] ?? 0);

            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':nombre', $data['nombre']);
            $stmt->bindParam(':ciudad', $data['ciudad']);
            $stmt->bindParam(':descripcion', $data['descripcion']);
            $stmt->bindParam(':horario', $data['horario']);
            $stmt->bindParam(':costo_entrada', $costo);
            $stmt->bindParam(':telefono', $data['telefono']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':sitio_web', $data['sitio_web']);
            $stmt->bindParam(':tipo', $data['tipo']);
            $stmt->bindParam(':duracion_visita', $data['duracion_visita']);
            $stmt->bindParam(':mejor_epoca', $data['mejor_epoca']);
            $stmt->bindParam(':accesibilidad', $data['accesibilidad']);
            $stmt->bindParam(':servicios', $data['servicios']);
            $stmt->bindParam(':estado', $data['estado']);

            return $stmt->execute();

        } catch (PDOException $e) {

            echo "ERROR UPDATE: " . $e->getMessage();
            return false;

        }

    }

    /* ===============================
       ELIMINAR
    ===============================*/
    public function delete($id) {

        try {

            $query = "DELETE FROM " . $this->table . " WHERE id = :id";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);

            return $stmt->execute();

        } catch (PDOException $e) {

            echo "ERROR DELETE: " . $e->getMessage();
            return false;

        }

    }

}
?>
