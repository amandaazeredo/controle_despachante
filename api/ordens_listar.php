<?php
require_once "conexao.php";
session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['usuario_id'])) { http_response_code(401); echo json_encode(['ok'=>false,'msg'=>'Sessão expirada.']); exit; }

$status   = trim($_GET['status'] ?? '');
$q        = trim($_GET['q'] ?? '');
$cliId    = filter_input(INPUT_GET, 'cliente_id', FILTER_VALIDATE_INT);
$backlog  = ($_GET['backlog'] ?? '') === '1';
$excluidas= ($_GET['somente_excluidas'] ?? '') === '1';

$validos = ['pendente','em_andamento','aguardando','concluido','cancelado','paralisado','futuro'];

try {
    $sql = "SELECT o.id_os, o.numero_os, o.id_cliente, c.nome AS cliente_nome,
                   o.id_tipo_servico, s.nome AS servico_nome,
                   o.id_responsavel, u.nome AS responsavel_nome,
                   o.data_solicitacao, o.prazo_previsto, o.data_conclusao,
                   o.status, o.valor_cobrado, o.observacoes,
                   o.data_cadastro, o.data_atualizacao, o.excluido
            FROM CAD_OS o
            INNER JOIN CAD_CLI c       ON c.id_cliente = o.id_cliente
            INNER JOIN CAD_SERVICO s   ON s.id_tipo_servico = o.id_tipo_servico
            LEFT  JOIN CAD_USER u      ON u.id_usuario = o.id_responsavel
            WHERE 1=1";
    $p = [];

    if ($excluidas) {
        $sql .= " AND o.excluido = 1";
    } else {
        $sql .= " AND o.excluido = 0";
    }
    if ($status !== '' && in_array($status, $validos, true)) {
        $sql .= " AND o.status = :st"; $p[':st'] = $status;
    }
    if ($backlog) {
        $sql .= " AND o.status IN ('cancelado','paralisado','futuro')";
    }
    if ($cliId) { $sql .= " AND o.id_cliente = :cli"; $p[':cli'] = $cliId; }
    if ($q !== '') {
        $sql .= " AND (o.numero_os LIKE :q OR c.nome LIKE :q OR s.nome LIKE :q)";
        $p[':q'] = "%$q%";
    }
    $sql .= " ORDER BY o.data_solicitacao DESC, o.id_os DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($p);
    echo json_encode(['ok'=>true, 'ordens'=>$stmt->fetchAll()]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok'=>false,'msg'=>'Erro ao listar ordens.']);
}