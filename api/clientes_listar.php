<?php
require_once "conexao.php";
session_start();
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Sessão expirada.']);
    exit;
}

$busca = trim($_GET['q'] ?? '');

try {
    if ($busca !== '') {
        $stmt = $pdo->prepare(
            "SELECT id_cliente, nome, telefone, email, observacoes, ativo,
                    data_cadastro, data_atualizacao
             FROM CAD_CLI
             WHERE nome LIKE :q OR telefone LIKE :q OR email LIKE :q
             ORDER BY nome ASC"
        );
        $stmt->execute([':q' => '%' . $busca . '%']);
    } else {
        $stmt = $pdo->query(
            "SELECT id_cliente, nome, telefone, email, observacoes, ativo,
                    data_cadastro, data_atualizacao
             FROM CAD_CLI
             ORDER BY nome ASC"
        );
    }

    $clientes = $stmt->fetchAll();
    echo json_encode(['ok' => true, 'clientes' => $clientes]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Erro ao listar clientes.']);
}