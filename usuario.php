<?php
// Usuario.php
require_once 'conexion.php';

class Usuario {
    private $db;
    private $conn;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->conn = $this->db->getConnection();
    }
    
    public function autenticar($username, $password) {
        try {
            $stmt = $this->conn->prepare("
                SELECT u.*, p.* 
                FROM usuarios u 
                LEFT JOIN perfiles_usuario p ON u.id = p.usuario_id 
                WHERE u.username = ? AND u.activo = 1
            ");
            $stmt->execute([$username]);
            $usuario = $stmt->fetch();
            
            if ($usuario && password_verify($password, $usuario['password'])) {
                // Actualizar último acceso
                $this->actualizarUltimoAcceso($usuario['id']);
                
                // Remover password del array por seguridad
                unset($usuario['password']);
                return $usuario;
            }
            
            return false;
        } catch (PDOException $e) {
            error_log("Error en autenticación: " . $e->getMessage());
            return false;
        }
    }
    
    public function autenticarSimple($username, $password) {
        // Para compatibilidad con el sistema anterior (contraseñas sin hash)
        try {
            $stmt = $this->conn->prepare("
                SELECT * FROM usuarios 
                WHERE username = ? AND activo = 1
            ");
            $stmt->execute([$username]);
            $usuario = $stmt->fetch();
            
            if ($usuario && $usuario['password'] === $password) {
                // Actualizar a password hasheado
                $this->actualizarPasswordHash($usuario['id'], $password);
                
                // Actualizar último acceso
                $this->actualizarUltimoAcceso($usuario['id']);
                
                unset($usuario['password']);
                return $usuario;
            }
            
            return false;
        } catch (PDOException $e) {
            error_log("Error en autenticación simple: " . $e->getMessage());
            return false;
        }
    }
    
    public function crearUsuario($datos) {
        try {
            $this->conn->beginTransaction();
            
            // Hashear contraseña
            $password_hash = password_hash($datos['password'], PASSWORD_DEFAULT);
            
            // Insertar usuario
            $stmt = $this->conn->prepare("
                INSERT INTO usuarios (username, password, nombre_completo, email, rol) 
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $datos['username'],
                $password_hash,
                $datos['nombre_completo'],
                $datos['email'] ?? '',
                $datos['rol'] ?? 'usuario'
            ]);
            
            $usuario_id = $this->conn->lastInsertId();
            
            // Crear perfil
            $stmt = $this->conn->prepare("
                INSERT INTO perfiles_usuario (usuario_id, telefono, direccion, ciudad, pais) 
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $usuario_id,
                $datos['telefono'] ?? '',
                $datos['direccion'] ?? '',
                $datos['ciudad'] ?? 'Girardot',
                $datos['pais'] ?? 'Colombia'
            ]);
            
            $this->conn->commit();
            return $usuario_id;
            
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("Error al crear usuario: " . $e->getMessage());
            return false;
        }
    }
    
    public function usuarioExiste($username, $email = null) {
        try {
            $sql = "SELECT id FROM usuarios WHERE username = ?";
            $params = [$username];
            
            if ($email) {
                $sql .= " OR email = ?";
                $params[] = $email;
            }
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetch() !== false;
        } catch (PDOException $e) {
            error_log("Error al verificar usuario: " . $e->getMessage());
            return false;
        }
    }
    
    public function obtenerUsuario($id) {
        try {
            $stmt = $this->conn->prepare("
                SELECT u.*, p.* 
                FROM usuarios u 
                LEFT JOIN perfiles_usuario p ON u.id = p.usuario_id 
                WHERE u.id = ?
            ");
            $stmt->execute([$id]);
            $usuario = $stmt->fetch();
            
            if ($usuario) {
                unset($usuario['password']);
            }
            
            return $usuario;
        } catch (PDOException $e) {
            error_log("Error al obtener usuario: " . $e->getMessage());
            return false;
        }
    }
    
    public function actualizarPerfil($usuario_id, $datos) {
        try {
            // Actualizar datos básicos
            if (isset($datos['email']) || isset($datos['nombre_completo'])) {
                $sql = "UPDATE usuarios SET ";
                $params = [];
                $updates = [];
                
                if (isset($datos['email'])) {
                    $updates[] = "email = ?";
                    $params[] = $datos['email'];
                }
                
                if (isset($datos['nombre_completo'])) {
                    $updates[] = "nombre_completo = ?";
                    $params[] = $datos['nombre_completo'];
                }
                
                $sql .= implode(", ", $updates) . " WHERE id = ?";
                $params[] = $usuario_id;
                
                $stmt = $this->conn->prepare($sql);
                $stmt->execute($params);
            }
            
            // Actualizar o crear perfil
            $stmt = $this->conn->prepare("SELECT id FROM perfiles_usuario WHERE usuario_id = ?");
            $stmt->execute([$usuario_id]);
            
            $perfilExiste = $stmt->fetch();
            
            $camposPerfil = ['telefono', 'direccion', 'ciudad', 'pais', 'fecha_nacimiento', 'genero', 'preferencias_viaje'];
            $datosPerfil = array_intersect_key($datos, array_flip($camposPerfil));
            
            if (!empty($datosPerfil)) {
                if ($perfilExiste) {
                    $this->actualizarPerfilExistente($usuario_id, $datosPerfil);
                } else {
                    $this->crearPerfilUsuario($usuario_id, $datosPerfil);
                }
            }
            
            return true;
            
        } catch (PDOException $e) {
            error_log("Error al actualizar perfil: " . $e->getMessage());
            return false;
        }
    }
    
    private function actualizarPerfilExistente($usuario_id, $datos) {
        $sql = "UPDATE perfiles_usuario SET ";
        $params = [];
        $updates = [];
        
        foreach ($datos as $campo => $valor) {
            $updates[] = "$campo = ?";
            $params[] = $valor;
        }
        
        $sql .= implode(", ", $updates) . " WHERE usuario_id = ?";
        $params[] = $usuario_id;
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
    }
    
    private function crearPerfilUsuario($usuario_id, $datos) {
        $campos = ['usuario_id'];
        $values = ['?'];
        $params = [$usuario_id];
        
        foreach ($datos as $campo => $valor) {
            $campos[] = $campo;
            $values[] = '?';
            $params[] = $valor;
        }
        
        $sql = "INSERT INTO perfiles_usuario (" . implode(", ", $campos) . ") 
                VALUES (" . implode(", ", $values) . ")";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
    }
    
    private function actualizarUltimoAcceso($usuario_id) {
        $stmt = $this->conn->prepare("
            UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?
        ");
        $stmt->execute([$usuario_id]);
    }
    
    private function actualizarPasswordHash($usuario_id, $password) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare("
            UPDATE usuarios SET password = ? WHERE id = ?
        ");
        $stmt->execute([$password_hash, $usuario_id]);
    }
    
    public function listarUsuarios($rol = null, $limite = 100) {
        try {
            $sql = "SELECT u.id, u.username, u.nombre_completo, u.email, u.rol, 
                           u.fecha_registro, u.ultimo_acceso, u.activo,
                           p.ciudad, p.telefono
                    FROM usuarios u
                    LEFT JOIN perfiles_usuario p ON u.id = p.usuario_id";
            
            $params = [];
            if ($rol) {
                $sql .= " WHERE u.rol = ?";
                $params[] = $rol;
            }
            
            $sql .= " ORDER BY u.fecha_registro DESC LIMIT ?";
            $params[] = $limite;
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error al listar usuarios: " . $e->getMessage());
            return [];
        }
    }
    
    public function cambiarPassword($usuario_id, $password_actual, $password_nuevo) {
        try {
            // Verificar password actual
            $stmt = $this->conn->prepare("SELECT password FROM usuarios WHERE id = ?");
            $stmt->execute([$usuario_id]);
            $usuario = $stmt->fetch();
            
            if ($usuario && password_verify($password_actual, $usuario['password'])) {
                $password_hash = password_hash($password_nuevo, PASSWORD_DEFAULT);
                $stmt = $this->conn->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
                $stmt->execute([$password_hash, $usuario_id]);
                return true;
            }
            
            return false;
        } catch (PDOException $e) {
            error_log("Error al cambiar password: " . $e->getMessage());
            return false;
        }
    }
}
?>