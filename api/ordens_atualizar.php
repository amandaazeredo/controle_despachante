<?php
require_once "conexao.php";
session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['usuario_id'])) { http_response_code(401); echo json_encode(['ok'=>false,'msg'=>'Sessão expirada.']); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok'=>false,'msg'=>'Método não permitido.']); exit; }

$id        = filter_input(INPUT_POST, 'id_os', FILTER_VALIDATE_INT);
$idCliente = filter_input(INPUT_POST, 'id_cliente', FILTER_VALIDATE_INT);
$idServico = filter_input(INPUT_POST, 'id_tipo_servico', FILTER_VALIDATE_INT);
$idRespon  = filter_input(INPUT_POST, 'id_responsavel', FILTER_VALIDATE_INT);
$dataSol   = trim($_POST['data_solicitacao'] ?? '');
$prazo     = trim($_POST['prazo_previsto'] ?? '');
$valor     = trim($_POST['valor_cobrado'] ?? '');
$obs       = trim($_POST['observacoes'] ?? '');
$motivo    = trim($_POST['motivo_cancelamento'] ?? '');
$status    = trim($_POST['status'] ?? '');
$statusValidos = ['pendente','em_andamento','aguardando','concluido','cancelado','paralisado','futuro'];

if (!$id)         { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID inválido.']); exit; }
if (!$idCliente || !$idServico) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'Cliente e tipo de serviço são obrigatórios.']); exit; }
if ($dataSol === '')            { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'Data de solicitação é obrigatória.']); exit; }

try {
    $pdo->beginTransaction();

    // Carrega status atual
    $cur = $pdo->prepare("SELECT status FROM CAD_OS WHERE id_os=:id AND excluido=0 FOR UPDATE");
    $cur->execute([':id'=>$id]);
    $statusAtual = $cur->fetchColumn();
    if ($statusAtual === false) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['ok'=>false,'msg'=>'OS não encontrada.']);
        exit;
    }

    $novoStatus = ($status !== '' && in_array($status, $statusValidos, true)) ? $status : $statusAtual;
    $dataConc   = ($novoStatus === 'concluido') ? date('Y-m-d H:i:s') : null;

    $stmt = $pdo->prepare(
        "UPDATE CAD_OS
         SET id_cliente=:cli, id_tipo_servico=:ser, id_responsavel=:resp,
             data_solicitacao=:ds, prazo_previsto=:pr,
             status=:st, valor_cobrado=:val, observacoes=:obs,
             motivo_cancelamento=:mot,
             data_conclusao = CASE WHEN :st2 = 'concluido' AND data_conclusao IS NULL
                                   THEN :dc ELSE data_conclusao END
         WHERE id_os=:id AND excluido=0"
    );
    $stmt->execute([
        ':cli'=>$idCliente, ':ser'=>$idServico,
        ':resp'=>$idRespon ?: null,
        ':ds'=>date('Y-m-d H:i:s', strtotime($dataSol)),
        ':pr'=>$prazo !== '' ? date('Y-m-d', strtotime($prazo)) : null,
        ':st'=>$novoStatus,
        ':val'=>$valor !== '' ? (float)str_replace(',', '.', $valor) : null,
        ':obs'=>$obs !== '' ? $obs : null,
        ':mot'=>$motivo !== '' ? $motivo : null,
        ':st2'=>$novoStatus, ':dc'=>$dataConc,
        ':id'=>$id
    ]);

    // Se status mudou, registra histórico
    if ($novoStatus !== $statusAtual) {
        $hist = $pdo->prepare(
            "INSERT INTO HISTORICO_STATUS_OS
             (id_os, status_anterior, status_novo, id_usuario, observacao)
             VALUES (:id, :sa, :sn, :u, :o)"
        );
        $hist->execute([
            ':id'=>$id, ':sa'=>$statusAtual, ':sn'=>$novoStatus,
            ':u'=>(int)$_SESSION['usuario_id'],
            ':o'=>'Alteração via edição de OS.'
        ]);
    }

    $pdo->commit();
    echo json_encode(['ok'=>true,'msg'=>'OS atualizada.']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok'=>false,'msg'=>'Erro ao atualizar OS.']);
}