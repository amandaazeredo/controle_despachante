<?php
require_once "conexao.php";
session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['usuario_id'])) { http_response_code(401); echo json_encode(['ok'=>false,'msg'=>'Sessão expirada.']); exit; }

try {
    $stmt = $pdo->query(
        "SELECT status, COUNT(*) AS total
         FROM CAD_OS WHERE excluido=0 GROUP BY status"
    );
    $mapa = [];
    foreach ($stmt->fetchAll() as $r) { $