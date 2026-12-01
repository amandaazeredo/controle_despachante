<?php
require_once "conexao.php";
session_start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método não permitido.']);
    exit;
}

$token   = trim($_POST['token'] ?? '');
$nova    = $_POST['nova_senha'] ?? '';
$confirm = $_POST['confirmar_senha'] ?? '';

if ($token === '' || $nova === '' || $confirm === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Preencha todos os campos.']);
    exit;
}

if ($nova !== $confirm) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'As senhas não coincidem.']);
    exit;
}

if (strlen($nova) < 6) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'A senha deve ter pelo menos 6 caracteres.']);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT r.id_recuperacao, r.id_usuario
         FROM CAD_RECUPERACAO_SENHA r
         WHERE r.token = :token AND r.usado = 0 AND r.expiracao > NOW()
         LIMIT 1"
    );
    $stmt->execute([':token' => $token]);
    $reg = $stmt->fetch();

    if (!$reg) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'msg' => 'Token inválido ou expirado.']);
        exit;
    }

    $hash = password_hash($nova, PASSWORD_DEFAULT);

    $pdo->beginTransaction();

    $pdo->prepare(
        "UPDATE CAD_USER SET senha_hash = :hash, data_atualizacao = NOW() WHERE id_usuario = :id"
    )->execute([':hash' => $hash, ':id' => $reg['id_usuario']]);

    $pdo->prepare(
        "UPDATE CAD_RECUPERACAO_SENHA SET usado = 1 WHERE id_recuperacao = :id"
    )->execute([':id' => $reg['id_recuperacao']]);

    $pdo->commit();

    echo json_encode(['ok' => true, 'msg' => 'Senha redefinida com sucesso!']);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Erro interno.']);
}