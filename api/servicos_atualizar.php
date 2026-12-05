<?php
require_once "conexao.php";
session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['usuario_id'])) { http_response_code(401); echo json_encode(['ok'=>false,'msg'=>'Sessão expirada.']); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok'=>false,'msg'=>'Método não permitido.']); exit; }

$id    = filter_input(INPUT_POST, 'id_tipo_servico', FILTER_VALIDATE_INT);
$nome  = trim($_POST['nome'] ?? '');
$desc  = trim($_POST['descricao'] ?? '');
$ativo = isset($_POST['ativo']) ? (int)$_POST['ativo'] : 1;

if (!$id) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID inválido.']); exit; }
if ($nome === '') { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'Nome é obrigatório.']); exit; }

try {
    $stmt = $pdo->prepare("UPDATE CAD_SERVICO SET nome=:n, descricao=:d, ativo=:a WHERE id_tipo_servico=:id");
    $stmt->execute([':n'=>$nome, ':d'=>$desc !== '' ? $desc : null, ':a'=>$ativo===1?1:0, ':id'=>$id]);
    $chk = $pdo->prepare("SELECT 1 FROM CAD_SERVICO WHERE id_tipo_servico=:id");
    $chk->execute([':id'=>$id]);
    if (!$chk->fetchColumn()) { http_response_code(404); echo json_encode(['ok'=>false,'msg'=>'Serviço não encontrado.']); exit; }
    echo json_encode(['ok'=>true,'msg'=>'Serviço atualizado.']);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok'=>false,'msg'=>'Erro ao atualizar.']);
}