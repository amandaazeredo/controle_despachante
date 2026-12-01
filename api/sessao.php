<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!empty($_SESSION['usuario_id'])) {
    echo json_encode([
        'logado' => true,
        'nome'   => $_SESSION['usuario_nome']  ?? '',
        'login'  => $_SESSION['usuario_login'] ?? '',
    ]);
} else {
    http_response_code(401);
    echo json_encode(['logado' => false]);
}