<?php
require_once "conexao.php";
session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['usuario_id'])) { http_response_code(401); echo json_encode(['ok'=>false,'msg'=>'Sessão expirada.']); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok'=>false,'msg'=>'Método não permitido.']); exit; }

$idCliente  = filter_input(INPUT_POST, 'id_cliente',       FILTER_VALIDATE_INT);
$idServico  = filter_input(INPUT_POST, 'id_tipo_servico',  FILTER_VALIDATE_INT);
$idRespon   = filter_input(INPUT_POST, 'id_responsavel',   FILTER_VALIDATE_INT);
$dataSol    = trim($_POST['data_solicitacao'] ?? '');
$prazo      = trim($_POST['prazo_previsto'] ?? '');
$status     = trim($_POST['status'] ?? 'pendente');
$valor      = trim($_POST['valor_cobrado'] ?? '');
$obs        = trim($_POST['observacoes'] ?? '');

$validos = ['pendente','em_andamento','aguardando','concluido','cancelado','paralisado','futuro'];

if (!$idCliente || !$idServico) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'Cliente e tipo de serviço são obrigatórios.']); exit; }
if ($dataSol === '')            { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'Data de solicitação é obrigatória.']); exit; }
if (!in_array($status, $validos, true)) $status = 'pendente';

try {
    // Valida FKs
    $v = $pdo->prepare("SELECT 1 FROM CAD_CLI WHERE id_cliente=:c AND ativo=1");
    $v->execute([':c'=>$idCliente]);
    if (!$v->fetchColumn()) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'Cliente inválido ou inativo.']); exit; }

    $v = $pdo->prepare("SELECT 1 FROM CAD_SERVICO WHERE id_tipo_servico=:s AND ativo=1");
    $v->execute([':s'=>$idServico]);
    if (!$v->fetchColumn()) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'Tipo de serviço inválido ou inativo.']); exit; }

    if ($idRespon) {
        $v = $pdo->prepare("SELECT 1 FROM CAD_USER WHERE id_usuario=:u AND ativo=1");
        $v->execute([':u'=>$idRespon]);
        if (!$v->fetchColumn()) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'Responsável inválido.']); exit; }
    }

    $pdo->beginTransaction();

    // Gera numero_os sequencial por ano (com lock na tabela para evitar corrida)
    $ano = date('Y');
    $stmt = $pdo->prepare(
        "SELECT numero_os FROM CAD_OS
         WHERE numero_os LIKE :pref ORDER BY id_os DESC LIMIT 1 FOR UPDATE"
    );
    $stmt->execute([':pref'=>"OS-$ano-%"]);
    $ultimo = $stmt->fetchColumn();
    $seq = $ultimo ? ((int)substr($ultimo, -4)) + 1 : 1;
    $numeroOs = sprintf("OS-%s-%04d", $ano, $seq);

    $dataSolFmt = date('Y-m-d H:i:s', strtotime($dataSol));
    $prazoFmt   = $prazo !== '' ? date('Y-m-d', strtotime($prazo)) : null;
    $valorNum   = $valor !== '' ? (float)str_replace(',', '.', $valor) : null;

    $ins = $pdo->prepare(
        "INSERT INTO CAD_OS
         (numero_os, id_cliente, id_tipo_servico, id_responsavel,
          data_solicitacao, prazo_previsto, status, valor_cobrado, observacoes)
         VALUES (:num, :cli, :ser, :resp, :ds, :pr, :st, :val, :obs)"
    );
    $ins->execute([
        ':num'=>$numeroOs, ':cli'=>$idCliente, ':ser'=>$idServico,
        ':resp'=>$idRespon ?: null,
        ':ds'=>$dataSolFmt, ':pr'=>$prazoFmt,
        ':st'=>$status, ':val'=>$valorNum, ':obs'=>$obs !== '' ? $obs : null
    ]);
    $idOs = (int)$pdo->lastInsertId();

    // Primeiro registro no histórico
    $hist = $pdo->prepare(
        "INSERT INTO HISTORICO_STATUS_OS
         (id_os, status_anterior, status_novo, id_usuario, observacao)
         VALUES (:id, NULL, :sn, :u, :o)"
    );
    $hist->execute([
        ':id'=>$idOs, ':sn'=>$status,
        ':u'=>(int)$_SESSION['usuario_id'],
        ':o'=>'OS criada com status inicial: '.$status
    ]);

    $pdo->commit();

    echo json_encode([
        'ok'=>true, 'msg'=>'OS criada com sucesso.',
        'id_os'=>$idOs, 'numero_os'=>$numeroOs
    ]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok'=>false,'msg'=>'Erro ao criar OS.']);
}