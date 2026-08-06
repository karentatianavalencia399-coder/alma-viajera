<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

$tipo = $_GET['tipo'] ?? 'hotel';
$id   = (int)($_GET['id'] ?? 0);

if (!$id) { echo json_encode([]); exit; }

$db   = new Database();
$conn = $db->getConnection();

$stmt = $conn->prepare("
    SELECT r.calificacion, r.comentario, r.fecha,
           u.nombre as nombre_usuario
    FROM resenas r
    LEFT JOIN usuarios u ON r.usuario_id = u.id
    WHERE r.tipo = :tipo AND r.referencia_id = :id AND r.aprobada = 1
    ORDER BY r.fecha DESC
    LIMIT 20
");
$stmt->execute([':tipo'=>$tipo, ':id'=>$id]);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);
