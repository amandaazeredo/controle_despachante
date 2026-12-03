<?php
require_once "conexao.php";
session_start();
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Sessão expirada.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método não permitido.']);
    exit;
}

$nome        = trim($_POST['nome'] ?? '');
$telefone    = trim($_POST['telefone'] ?? '');
$email       = trim($_POST['email'] ?? '');
$observacoes = trim($_POST['observacoes'] ?? '');

if ($nome === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'O nome/razão social é obrigatório.']);
    exit;
}
if (mb_strlen($nome) > 150) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Nome muito longo (máx. 150).']);
    exit;
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'E-mail inválido.']);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "INSERT INTO CAD_CLI (nome, telefone, email, observacoes, ativo)
         VALUES (:nome, :telefone, :email, :observacoes, 1)"
    );
    $stmt->execute([
        ':nome'        => $nome,
        ':telefone'    => $telefone !== '' ? $telefone : null,
        ':email'       => $email !== '' ? $email : null,
        ':observacoes' => $observacoes !== '' ? $observacoes : null,
    ]);

    echo json_encode([
        'ok' => true,
        'msg' => 'Cliente cadastrado com sucesso.',
        'id_cliente' => (int)$pdo->lastInsertId(),
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Erro ao cadastrar cliente.']);
}