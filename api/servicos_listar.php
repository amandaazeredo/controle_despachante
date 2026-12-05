<?php
require_once "conexao.php";
session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['usuario_id'])) { http_response_code(401); echo json_encode(['ok'=>false,'msg'=>'Sessão expirada.']); exit; }

$busca = trim($_GET['q'] ?? '');
$ativos = ($_GET['ativos'] ?? '') === '1';

try {
    $sql = "SELECT id_tipo_servico, nome, descricao, ativo, data_cadastro
            FROM CAD_SERVICO WHERE 1=1";
    $p = [];
    if ($busca !== '') { $sql .= " AND (nome LIKE :q OR descricao LIKE :q)"; $p[':q'] = "%$busca%"; }
    if ($ativos)       { $sql .= " AND ativo = 1"; }
    $sql .= " ORDER BY nome ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($p);
    echo json_encode(['ok'=>true, 'servicos'=>$stmt->fetchAll()]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok'=>false,'msg'=>'Erro ao listar serviços.']);
}