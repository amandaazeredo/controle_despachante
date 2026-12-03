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

$id          = filter_input(INPUT_POST, 'id_cliente', FILTER_VALIDATE_INT);
$nome        = trim($_POST['nome'] ?? '');
$telefone    = trim($_POST['telefone'] ?? '');
$email       = trim($_POST['email'] ?? '');
$observacoes = trim($_POST['observacoes'] ?? '');
$ativo       = isset($_POST['ativo']) ? (int)$_POST['ativo'] : 1;

if (!$id || $id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'ID inválido.']);
    exit;
}
if ($nome === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'O nome/razão social é obrigatório.']);
    exit;
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'E-mail inválido.']);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "UPDATE CAD_CLI
         SET nome = :nome,
             telefone = :telefone,
             email = :email,
             observacoes = :observacoes,
             ativo = :ativo
         WHERE id_cliente = :id"
    );
    $stmt->execute([
        ':nome'        => $nome,
        ':telefone'    => $telefone !== '' ? $telefone : null,
        ':email'       => $email !== '' ? $email : null,
        ':observacoes' => $observacoes !== '' ? $observacoes : null,
        ':ativo'       => $ativo === 1 ? 1 : 0,
        ':id'          => $id,
    ]);

    if ($stmt->rowCount() === 0) {
        // Pode ser que nada mudou ou o ID não existe; verifica existência
        $check = $pdo->prepare("SELECT 1 FROM CAD_CLI WHERE id_cliente = :id");
        $check->execute([':id' => $id]);
        if (!$check->fetchColumn()) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => 'Cliente não encontrado.']);
            exit;
        }
    }

    echo json_encode(['ok' => true, 'msg' => 'Cliente atualizado com sucesso.']);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Erro ao atualizar cliente.']);
}