<?php
// models/Usuario.php
require_once __DIR__ . '/../config/db.php';

class Usuario {
    private $conn;
    private $table = 'usuarios';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Obtiene todos los usuarios
     */
    public function getAll($filtros = []) {
        try {
            $sql = "SELECT id, nombre, email, telefono, direccion, fecha_nacimiento, genero,
                           fecha_registro, ultimo_acceso, rol, estado, email_verificado 
                    FROM " . $this->table;
            
            $where = [];
            $params = [];
            
            if (!empty($filtros['rol'])) {
                $where[] = "rol = :rol";
                $params[':rol'] = $filtros['rol'];
            }
            
            if (!empty($filtros['estado'])) {
                $where[] = "estado = :estado";
                $params[':estado'] = $filtros['estado'];
            }
            
            if (!empty($filtros['busqueda'])) {
                $where[] = "(nombre LIKE :busqueda OR email LIKE :busqueda)";
                $params[':busqueda'] = '%' . $filtros['busqueda'] . '%';
            }
            
            if (!empty($where)) {
                $sql .= " WHERE " . implode(" AND ", $where);
            }
            
            $orden = $filtros['orden'] ?? 'fecha_registro';
            $direccion = $filtros['direccion'] ?? 'DESC';
            $sql .= " ORDER BY " . $orden . " " . $direccion;
            
            $stmt = $this->conn->prepare($sql);
            
            foreach ($params as $key => &$val) {
                $stmt->bindParam($key, $val);
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error en getAll usuarios: " . $e->getMessage());
            return [];
        }
    }

    public function login($username, $password) {
        try {
            $query = "SELECT * FROM " . $this->table . " 
                      WHERE (email = :username OR nombre = :username) 
                      AND estado = 'activo'";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($password, $usuario['password']) || $usuario['password'] === $password) {
                    // Si la contraseña no está encriptada aún, encriptarla ahora
                    if ($usuario['password'] === $password) {
                        $hashed = password_hash($password, PASSWORD_BCRYPT);
                        $upd = $this->conn->prepare("UPDATE " . $this->table . " SET password = :p WHERE id = :id");
                        $upd->bindParam(':p', $hashed);
                        $upd->bindParam(':id', $usuario['id']);
                        $upd->execute();
                    }
                    $this->actualizarUltimoAcceso($usuario['id']);
                    
                    return [
                        'success' => true,
                        'usuario' => $usuario
                    ];
                }
            }
            
            return [
                'success' => false,
                'message' => 'Usuario o contraseña incorrectos'
            ];
        } catch (PDOException $e) {
            error_log("Error en login: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error en la base de datos'
            ];
        }
    }

    private function actualizarUltimoAcceso($id) {
        try {
            $query = "UPDATE " . $this->table . " SET ultimo_acceso = NOW() WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error actualizando último acceso: " . $e->getMessage());
            return false;
        }
    }

    public function create($data) {
        try {
            if (empty($data['nombre']) || empty($data['email']) || empty($data['password'])) {
                return ['success' => false, 'error' => 'Faltan datos obligatorios'];
            }
            
            if ($this->existeEmail($data['email'])) {
                return ['success' => false, 'error' => 'El email ya está registrado'];
            }
            
            $query = "INSERT INTO " . $this->table . " 
                      (nombre, email, password, telefono, direccion, fecha_nacimiento, genero, 
                       rol, estado, email_verificado, fecha_registro) 
                      VALUES 
                      (:nombre, :email, :password, :telefono, :direccion, :fecha_nacimiento, :genero,
                       :rol, :estado, :email_verificado, NOW())";
            
            $stmt = $this->conn->prepare($query);
            
            $data = array_merge([
                'telefono' => null,
                'direccion' => null,
                'fecha_nacimiento' => null,
                'genero' => null,
                'rol' => 'usuario',
                'estado' => 'activo',
                'email_verificado' => 0
            ], $data);
            
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);

            $stmt->bindParam(':nombre', $data['nombre']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':password', $data['password']);
            $stmt->bindParam(':telefono', $data['telefono']);
            $stmt->bindParam(':direccion', $data['direccion']);
            $stmt->bindParam(':fecha_nacimiento', $data['fecha_nacimiento']);
            $stmt->bindParam(':genero', $data['genero']);
            $stmt->bindParam(':rol', $data['rol']);
            $stmt->bindParam(':estado', $data['estado']);
            $stmt->bindParam(':email_verificado', $data['email_verificado']);
            
            if ($stmt->execute()) {
                return ['success' => true, 'id' => $this->conn->lastInsertId()];
            }
            
            return ['success' => false, 'error' => 'Error al crear el usuario'];
            
        } catch (Exception $e) {
            error_log("Error creating user: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error al crear el usuario'];
        }
    }

    public function getById($id) {
        try {
            $query = "SELECT id, nombre, email, telefono, direccion, fecha_nacimiento, genero,
                           fecha_registro, ultimo_acceso, rol, estado, email_verificado 
                      FROM " . $this->table . " 
                      WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting user by ID: " . $e->getMessage());
            return null;
        }
    }

    public function getByEmail($email) {
        try {
            $query = "SELECT * FROM " . $this->table . " WHERE email = :email";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting user by email: " . $e->getMessage());
            return null;
        }
    }

    public function update($id, $data) {
        try {
            if (isset($data['email']) && $this->existeEmail($data['email'], $id)) {
                return ['success' => false, 'error' => 'El email ya está registrado'];
            }
            
            $query = "UPDATE " . $this->table . " 
                      SET nombre = :nombre, 
                          email = :email, 
                          telefono = :telefono,
                          direccion = :direccion,
                          fecha_nacimiento = :fecha_nacimiento,
                          genero = :genero,
                          rol = :rol,
                          estado = :estado,
                          email_verificado = :email_verificado
                      WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            
            $data = array_merge([
                'telefono' => null,
                'direccion' => null,
                'fecha_nacimiento' => null,
                'genero' => null,
                'rol' => 'usuario',
                'estado' => 'activo',
                'email_verificado' => 0
            ], $data);
            
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':nombre', $data['nombre']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':telefono', $data['telefono']);
            $stmt->bindParam(':direccion', $data['direccion']);
            $stmt->bindParam(':fecha_nacimiento', $data['fecha_nacimiento']);
            $stmt->bindParam(':genero', $data['genero']);
            $stmt->bindParam(':rol', $data['rol']);
            $stmt->bindParam(':estado', $data['estado']);
            $stmt->bindParam(':email_verificado', $data['email_verificado']);
            
            if ($stmt->execute()) {
                return ['success' => true];
            }
            
            return ['success' => false, 'error' => 'Error al actualizar'];
            
        } catch (PDOException $e) {
            error_log("Error updating user: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error de base de datos'];
        }
    }

    public function delete($id) {
        try {
            if ($this->isLastAdmin($id)) {
                return ['success' => false, 'error' => 'No se puede eliminar el último administrador'];
            }
            
            $query = "DELETE FROM " . $this->table . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                return ['success' => true];
            }
            
            return ['success' => false, 'error' => 'Error al eliminar'];
            
        } catch (PDOException $e) {
            error_log("Error deleting user: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error de base de datos'];
        }
    }

    private function isLastAdmin($id) {
        try {
            $user = $this->getById($id);
            if (!$user || $user['rol'] !== 'admin') {
                return false;
            }
            
            $query = "SELECT COUNT(*) as total FROM " . $this->table . " WHERE rol = 'admin' AND estado = 'activo'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result['total'] <= 1;
        } catch (PDOException $e) {
            error_log("Error checking last admin: " . $e->getMessage());
            return true;
        }
    }

    public function existeEmail($email, $excluir_id = null) {
        try {
            $query = "SELECT id FROM " . $this->table . " WHERE email = :email";
            if ($excluir_id) {
                $query .= " AND id != :excluir_id";
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            if ($excluir_id) {
                $stmt->bindParam(':excluir_id', $excluir_id);
            }
            $stmt->execute();
            
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error checking email: " . $e->getMessage());
            return true;
        }
    }

    public function updatePassword($id, $new_password) {
        try {
            if (strlen($new_password) < 6) {
                return ['success' => false, 'error' => 'La contraseña debe tener al menos 6 caracteres'];
            }
            
            $new_password = password_hash($new_password, PASSWORD_BCRYPT);

            $query = "UPDATE " . $this->table . " SET password = :password WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':password', $new_password);
            
            if ($stmt->execute()) {
                return ['success' => true];
            }
            
            return ['success' => false, 'error' => 'Error al actualizar'];
            
        } catch (PDOException $e) {
            error_log("Error updating password: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error de base de datos'];
        }
    }

    public function getTotalUsuarios() {
        try {
            $query = "SELECT COUNT(*) as total FROM " . $this->table;
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'] ?? 0;
        } catch (PDOException $e) {
            error_log("Error getting total users: " . $e->getMessage());
            return 0;
        }
    }
}
?>