<?php
require_once __DIR__ . '/../config/db.php';

class Emergencia {
    private $conn;
    private $table = 'emergencias';

    public const CATEGORIAS = [
        'hospital'  => ['label'=>'Hospital',   'color'=>'#e74c3c','bg'=>'#fde8e8'],
        'policia'   => ['label'=>'Policía',    'color'=>'#3498db','bg'=>'#e3f0fd'],
        'bomberos'  => ['label'=>'Bomberos',   'color'=>'#e67e22','bg'=>'#fef3e0'],
        'turismo'   => ['label'=>'Turismo',    'color'=>'#27AE60','bg'=>'#e8f5ee'],
        'farmacia'  => ['label'=>'Farmacia',   'color'=>'#8e44ad','bg'=>'#f0e8f8'],
        'def_civil' => ['label'=>'Def. Civil', 'color'=>'#856404','bg'=>'#fef3cd'],
    ];

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function getAll() {
        try {
            $stmt = $this->conn->query("SELECT * FROM {$this->table} ORDER BY categoria, nombre");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) { return []; }
    }

    public function create($data) {
        try {
            $stmt = $this->conn->prepare("INSERT INTO {$this->table} (categoria,nombre,direccion,telefono,latitud,longitud,notas,estado,creado_por) VALUES (:cat,:nom,:dir,:tel,:lat,:lon,:notas,:estado,:por)");
            $stmt->execute([
                ':cat'   => $data['categoria'],
                ':nom'   => $data['nombre'],
                ':dir'   => $data['direccion'] ?? null,
                ':tel'   => $data['telefono']  ?? null,
                ':lat'   => $data['latitud']   ?? null,
                ':lon'   => $data['longitud']  ?? null,
                ':notas' => $data['notas']     ?? null,
                ':estado'=> $data['estado']    ?? 'activo',
                ':por'   => $data['creado_por']?? null,
            ]);
            return ['success'=>true, 'id'=>$this->conn->lastInsertId()];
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
