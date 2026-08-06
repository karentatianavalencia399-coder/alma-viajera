<?php
require_once __DIR__ . '/../config/db.php';

class Emprendimiento {
    private $conn;
    private $table = 'emprendimientos';

    public const CATEGORIAS = [
        'artesanias'  => ['label'=>'Artesanías',    'color'=>'#e67e22','bg'=>'linear-gradient(135deg,#5c3a1a,#8b5e1a)','icon'=>'🏺','emoji'=>'🏺'],
        'gastronomia' => ['label'=>'Gastronomía',   'color'=>'#27AE60','bg'=>'linear-gradient(135deg,#1a3a5c,#0e2a4a)','icon'=>'☕','emoji'=>'☕'],
        'eco_turismo' => ['label'=>'Eco-turismo',   'color'=>'#8e44ad','bg'=>'linear-gradient(135deg,#3a1a5c,#1a0a3a)','icon'=>'🌿','emoji'=>'🌿'],
        'cultural'    => ['label'=>'Cultural',      'color'=>'#2980b9','bg'=>'linear-gradient(135deg,#1a2a5c,#0a1a3a)','icon'=>'🎭','emoji'=>'🎭'],
        'tecnologia'  => ['label'=>'Tecnología',    'color'=>'#16a085','bg'=>'linear-gradient(135deg,#0a3a3a,#052a2a)','icon'=>'💻','emoji'=>'💻'],
        'servicios'   => ['label'=>'Servicios',     'color'=>'#c0392b','bg'=>'linear-gradient(135deg,#4a0a0a,#3a0505)','icon'=>'🛠','emoji'=>'🛠'],
        'moda'        => ['label'=>'Moda',          'color'=>'#e91e8c','bg'=>'linear-gradient(135deg,#5c0a3a,#3a0525)','icon'=>'👗','emoji'=>'👗'],
        'agricultura' => ['label'=>'Agricultura',   'color'=>'#F5A623','bg'=>'linear-gradient(135deg,#3a2a0a,#2a1a05)','icon'=>'🌾','emoji'=>'🌾'],
    ];

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function getAll($filtros = []) {
        try {
            $where = ["estado='activo'"];
            $params = [];
            if (!empty($filtros['categoria'])) { $where[] = "categoria=:cat"; $params[':cat'] = $filtros['categoria']; }
            if (!empty($filtros['q'])) { $where[] = "(nombre LIKE :q OR descripcion LIKE :q OR ciudad LIKE :q)"; $params[':q'] = '%'.$filtros['q'].'%'; }
            $sql = "SELECT * FROM {$this->table} WHERE ".implode(' AND ',$where)." ORDER BY mejor_valorado DESC, nombre ASC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) { return []; }
    }

    public function getById($id) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id=:id");
            $stmt->execute([':id'=>$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(PDOException $e) { return null; }
    }

    public function create($data) {
        try {
            $stmt = $this->conn->prepare("INSERT INTO {$this->table} (nombre,categoria,ciudad,direccion,descripcion,telefono,email,sitio_web,imagen,precio_desde,estado) VALUES (:n,:c,:ci,:d,:desc,:t,:e,:sw,:img,:p,:est)");
            $stmt->execute([':n'=>$data['nombre'],':c'=>$data['categoria'],':ci'=>$data['ciudad']??'Girardot',':d'=>$data['direccion']??null,':desc'=>$data['descripcion']??null,':t'=>$data['telefono']??null,':e'=>$data['email']??null,':sw'=>$data['sitio_web']??null,':img'=>$data['imagen']??null,':p'=>$data['precio_desde']??0,':est'=>$data['estado']??'activo']);
            return ['success'=>true,'id'=>$this->conn->lastInsertId()];
        } catch(PDOException $e) { return ['success'=>false,'error'=>$e->getMessage()]; }
    }

    public function delete($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id=:id");
            $stmt->execute([':id'=>$id]);
            return ['success'=>true];
        } catch(PDOException $e) { return ['success'=>false]; }
    }
}
?>
