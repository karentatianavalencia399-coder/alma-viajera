<?php
// models/Permiso.php
require_once __DIR__ . '/../config/db.php';

class Permiso {
    private $conn;
    private $table = 'usuario_permisos';

    public const LISTA = [
        'hoteles'     => 'Gestión de hoteles',
        'sitios'      => 'Gestión de sitios',
        'eventos'     => 'Gestión de eventos',
        'transportes' => 'Gestión de transportes',
        'resenas'     => 'Moderación de reseñas',
        'logs'        => 'Ver logs del sistema',
    ];

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /** Obtiene los permisos de un usuario como array de claves */
    public function getByUsuario($usuario_id) {
        try {
            $stmt = $this->conn->prepare(
                "SELECT permiso FROM {$this->table} WHERE usuario_id = :uid"
            );
            $stmt->bindParam(':uid', $usuario_id);
            $stmt->execute();
            return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'permiso');
        } catch (PDOException $e) {
            error_log("Error getByUsuario permisos: " . $e->getMessage());
            return [];
        }
    }

    /** Reemplaza todos los permisos de un usuario */
    public function sync($usuario_id, array $permisos) {
        try {
            $this->conn->beginTransaction();

            // Borrar permisos actuales
            $del = $this->conn->prepare("DELETE FROM {$this->table} WHERE usuario_id = :uid");
            $del->bindParam(':uid', $usuario_id);
            $del->execute();

            // Insertar nuevos
            if (!empty($permisos)) {
                $ins = $this->conn->prepare(
                    "INSERT INTO {$this->table} (usuario_id, permiso) VALUES (:uid, :permiso)"
                );
                foreach ($permisos as $p) {
                    if (array_key_exists($p, self::LISTA)) {
                        $ins->bindParam(':uid', $usuario_id);
                        $ins->bindParam(':permiso', $p);
                        $ins->execute();
                    }
                }
            }

            $this->conn->commit();
            return ['success' => true];
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("Error sync permisos: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
?>
