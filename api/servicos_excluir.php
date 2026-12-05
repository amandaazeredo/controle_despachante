<?php
require_once "conexao.php";
session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['usuario_id'])) { http_response_code(401); echo json_encode(['ok'=>false,'msg'=>'Sessão expirada.']); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok'=>false,'msg'=>'Método não permitido.']); exit; }

$id = filter_input(INPUT_POST, 'id_tipo_servico', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID inválido.']); exit; }

try {
    $stmt = $pdo->prepare("DELETE FROM CAD_SERVICO WHERE id_tipo_servico=:id");
    $stmt->execute([':id'=>$id]);
    if ($stmt->rowCount()===0) { http_response_code(404); echo json_encode(['ok'=>false,'msg'=>'Serviço não encontrado.']); exit; }
    echo json_encode(['ok'=>true,'msg'=>'Serviço excluído.']);
} catch (PDOException $e) {
    if ($e->getCode()==='23000') {
        http_response_code(409);
        echo json_encode(['ok'=>false,'msg'=>'Não é possível excluir: há ordens de serviço vinculadas.']);
        exit;
    }
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok'=>false,'msg'=>'Erro ao excluir.']);
}