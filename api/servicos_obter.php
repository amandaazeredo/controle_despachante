<?php
require_once "conexao.php";
session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['usuario_id'])) { http_response_code(401); echo json_encode(['ok'=>false,'msg'=>'Sessão expirada.']); exit; }

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID inválido.']); exit; }

try {
    $stmt = $pdo->prepare("SELECT * FROM CAD_SERVICO WHERE id_tipo_servico = :id");
    $stmt->execute([':id'=>$id]);
    $s = $stmt->fetch();
    if (!$s) { http_response_code(404); echo json_encode(['ok'=>false,'msg'=>'Serviço não encontrado.']); exit; }
    echo json_encode(['ok'=>true,'servico'=>$s]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok'=>false,'msg'=>'Erro interno.']);
}