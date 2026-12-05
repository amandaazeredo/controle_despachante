<?php
require_once "conexao.php";
session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['usuario_id'])) { http_response_code(401); echo json_encode(['ok'=>false,'msg'=>'Sessão expirada.']); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok'=>false,'msg'=>'Método não permitido.']); exit; }

$id      = filter_input(INPUT_POST, 'id_os', FILTER_VALIDATE_INT);
$novo    = trim($_POST['status'] ?? '');
$motivo  = trim($_POST['observacao'] ?? '');
$validos = ['pendente','em_andamento','aguardando','concluido','cancelado','paralisado','futuro'];

if (!$id)                     { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID inválido.']); exit; }
if (!in_array($novo,$validos)){ http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'Status inválido.']); exit; }

try {
    $pdo->beginTransaction();
    $cur = $pdo->prepare("SELECT status FROM CAD_OS WHERE id_os=:id AND excluido=0 FOR UPDATE");
    $cur->execute([':id'=>$id]);
    $statusAtual = $cur->fetchColumn();
    if ($statusAtual === false) { $pdo->rollBack(); http_response_code(404); echo json_encode(['ok'=>false,'msg'=>'OS não encontrada.']); exit; }
    if ($statusAtual === $novo) { $pdo->rollBack(); echo json_encode(['ok'=>true,'msg'=>'Status já era este.']); exit; }

    $upd = $pdo->prepare(
        "UPDATE CAD_OS
         SET status=:st,
             data_conclusao = CASE WHEN :st2='concluido' THEN NOW() ELSE data_conclusao END
         WHERE id_os=:id"
    );
    $upd->execute([':st'=>$novo, ':st2'=>$novo, ':id'=>$id]);

    $hist = $pdo->prepare(
        "INSERT INTO HISTORICO_STATUS_OS
         (id_os, status_anterior, status_novo, id_usuario, observacao)
         VALUES (:id, :sa, :sn, :u, :o)"
    );
    $hist->execute([
        ':id'=>$id, ':sa'=>$statusAtual, ':sn'=>$novo,
        ':u'=>(int)$_SESSION['usuario_id'],
        ':o'=>$motivo !== '' ? $motivo : null
    ]);

    $pdo->commit();
    echo json_encode(['ok'=>true,'msg'=>'Status alterado para '.$novo.'.']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok'=>false,'msg'=>'Erro ao alterar status.']);
}