<?php
require_once "conexao.php";
session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['usuario_id'])) { http_response_code(401); echo json_encode(['ok'=>false,'msg'=>'Sessão expirada.']); exit; }

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID inválido.']); exit; }

try {
    $stmt = $pdo->prepare(
        "SELECT o.*, c.nome AS cliente_nome, s.nome AS servico_nome,
                u.nome AS responsavel_nome
         FROM CAD_OS o
         INNER JOIN CAD_CLI c     ON c.id_cliente = o.id_cliente
         INNER JOIN CAD_SERVICO s ON s.id_tipo_servico = o.id_tipo_servico
         LEFT  JOIN CAD_USER u    ON u.id_usuario = o.id_responsavel
         WHERE o.id_os = :id LIMIT 1"
    );
    $stmt->execute([':id'=>$id]);
    $os = $stmt->fetch();
    if (!$os) { http_response_code(404); echo json_encode(['ok'=>false,'msg'=>'OS não encontrada.']); exit; }

    $h = $pdo->prepare(
        "SELECT h.*, u.nome AS usuario_nome
         FROM HISTORICO_STATUS_OS h
         LEFT JOIN CAD_USER u ON u.id_usuario = h.id_usuario
         WHERE h.id_os = :id ORDER BY h.data_alteracao DESC"
    );
    $h->execute([':id'=>$id]);
    $historico = $h->fetchAll();

    $o = $pdo->prepare(
        "SELECT d.*, u.nome AS usuario_nome
         FROM DETALHE_OS d
         LEFT JOIN CAD_USER u ON u.id_usuario = d.id_usuario
         WHERE d.id_os = :id AND d.excluido = 0
         ORDER BY d.data_registro DESC"
    );
    $o->execute([':id'=>$id]);
    $observacoes = $o->fetchAll();

    echo json_encode(['ok'=>true, 'os'=>$os, 'historico'=>$historico, 'observacoes'=>$observacoes]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok'=>false,'msg'=>'Erro interno.']);
}