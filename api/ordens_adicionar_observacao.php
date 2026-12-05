<?php
require_once "conexao.php";
session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['usuario_id'])) { http_response_code(401); echo json_encode(['ok'=>false,'msg'=>'Sessão expirada.']); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok'=>false,'msg'=>'Método não permitido.']); exit; }

$id  = filter_input(INPUT_POST, 'id_os', FILTER_VALIDATE_INT);
$txt = trim($_POST['observacao'] ?? '');

if (!$id)       { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID inválido.']); exit; }
if ($txt === ''){ http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'Observação vazia.']); exit; }

try {
    $v = $pdo->prepare("SELECT 1 FROM CAD_OS WHERE id_os=:id AND excluido=0");
    $v->execute([':id'=>$id]);
    if (!$v->fetchColumn()) { http_response_code(404); echo json_encode(['ok'=>false,'msg'=>'OS não encontrada.']); exit; }

    $ins = $pdo->prepare(
        "INSERT INTO DETALHE_OS (id_os, id_usuario, observacao) VALUES (:id,:u,:o)"
    );
    $ins->execute([':id'=>$id, ':u'=>(int)$_SESSION['usuario_id'], ':o'=>$txt]);
    echo json_encode(['ok'=>true,'msg'=>'Observação registrada.', 'id_observacao'=>(int)$pdo->lastInsertId()]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok'=>false,'msg'=>'Erro ao registrar.']);
}