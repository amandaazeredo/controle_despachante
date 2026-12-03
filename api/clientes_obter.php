<?php
require_once "conexao.php";
session_start();
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Sessão expirada.']);
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'ID inválido.']);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT id_cliente, nome, telefone, email, observacoes, ativo,
                data_cadastro, data_atualizacao
         FROM CAD_CLI WHERE id_cliente = :id LIMIT 1"
    );
    $stmt->execute([':id' => $id]);
    $cli = $stmt->fetch();

    if (!$cli) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'msg' => 'Cliente não encontrado.']);
        exit;
    }

    echo json_encode(['ok' => true, 'cliente' => $cli]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Erro ao buscar cliente.']);
}