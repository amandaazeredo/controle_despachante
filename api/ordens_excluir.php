<?php
require_once "conexao.php";
session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['usuario_id'])) { http_response_code(401); echo json_encode(['ok'=>false,'msg'=>'Sessão expirada.']); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok'=>false,'msg'=>'Método não permitido.']); exit; }

$id = filter_input(INPUT_POST, 'id_os', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID inválido.']); exit; }

try {
    $stmt = $pdo->prepare(
        "UPDATE CAD_OS SET excluido=1, data_exclusao=NOW(), excluido_por=:u
         WHERE id_os=:id AND excluido=0"
    );
    $stmt->execute([':u'=>(int)$_SESSION['usuario_id'], ':id'=>$id]);
    if ($stmt->rowCount()===0) { http_response_code(404); echo json_encode(['ok'=>false,'msg'=>'OS não encontrada ou já excluída.']); exit; }
    echo json_encode(['ok'=>true,'msg'=>'OS excluída (registro lógico).']);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok'=>false,'msg'=>'Erro ao excluir.']);
}