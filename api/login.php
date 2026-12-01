<?php
require_once "conexao.php";

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método não permitido.']);
    exit;
}

$login = trim($_POST['usuario'] ?? '');
$senha = $_POST['senha'] ?? '';

if ($login === '' || $senha === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Preencha usuário e senha.']);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT id_usuario, nome, login, senha_hash, email, ativo
         FROM CAD_USER
         WHERE login = :login
         LIMIT 1"
    );
    $stmt->execute([':login' => $login]);
    $user = $stmt->fetch();

    // Mensagem genérica para não revelar se o usuário existe
    if (!$user || !password_verify($senha, $user['senha_hash'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'msg' => 'Usuário ou senha inválidos.']);
        exit;
    }

    if ((int)$user['ativo'] !== 1) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'msg' => 'Usuário inativo.']);
        exit;
    }

    // Login OK — regenera o ID da sessão para evitar fixation
    session_regenerate_id(true);
    $_SESSION['usuario_id']   = (int)$user['id_usuario'];
    $_SESSION['usuario_nome'] = $user['nome'];
    $_SESSION['usuario_login']= $user['login'];
    $_SESSION['logado_em']    = time();

    echo json_encode([
        'ok'    => true,
        'nome'  => $user['nome'],
        'login' => $user['login'],
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Erro interno.']);
}