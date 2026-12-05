<?php
require_once "conexao.php";
session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['usuario_id'])) { http_response_code(401); echo json_encode(['ok'=>false,'msg'=>'Sessão expirada.']); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok'=>false,'msg'=>'Método não permitido.']); exit; }

$nome = trim($_POST['nome'] ?? '');
$desc = trim($_POST['descricao'] ?? '');

if ($nome === '') { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'Nome é obrigatório.']); exit; }
if (mb_strlen($nome) > 100) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'Nome muito longo.']); exit; }

try {
    $stmt = $pdo->prepare("INSERT INTO CAD_SERVICO (nome, descricao, ativo) VALUES (:n,:d,1)");
    $stmt->execute([':n'=>$nome, ':d'=>$desc !== '' ? $desc : null]);
    echo json_encode(['ok'=>true,'msg'=>'Serviço cadastrado.', 'id_tipo_servico'=>(int)$pdo->lastInsertId()]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok'=>false,'msg'=>'Erro ao cadastrar.']);
}