<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once "conexao.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método não permitido.']);
    exit;
}

$email = trim($_POST['email'] ?? '');
$email = filter_var($email, FILTER_SANITIZE_EMAIL);

$msgGenerica = 'Se o e-mail estiver cadastrado, você receberá instruções para redefinir a senha.';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'E-mail inválido.']);
    exit;
}

try {
    // Busca  user
    $stmt = $pdo->prepare(
        "SELECT id_usuario, nome, email FROM CAD_USER WHERE email = :email AND ativo = 1 LIMIT 1"
    );
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['ok' => true, 'msg' => $msgGenerica]);
        exit;
    }

    $pdo->prepare(
        "UPDATE CAD_RECUPERACAO_SENHA SET usado = 1 WHERE id_usuario = :id AND usado = 0"
    )->execute([':id' => $user['id_usuario']]);

    // Gera token seguro
    $token  = bin2hex(random_bytes(32));
    $expira = date('Y-m-d H:i:s', strtotime('+2 hours'));

    $pdo->prepare(
        "INSERT INTO CAD_RECUPERACAO_SENHA (id_usuario, token, expiracao, usado)
         VALUES (:id, :token, :expira, 0)"
    )->execute([
        ':id'     => $user['id_usuario'],
        ':token'  => $token,
        ':expira' => $expira,
    ]);

    $scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $baseUrl  = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname(dirname($_SERVER['PHP_SELF'])), '/\\');
    $resetUrl = $baseUrl . '/redefinir_senha.html?token=' . urlencode($token);

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'ocultado';
                $mail->SMTPAuth   = true;
        $mail->Username   = 'ocultado';
                $mail->Password   = 'ocultado';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                $mail->Port       = 465;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom('no-reply@seudominio.com.br', 'Controle Despachante');
        $mail->addAddress($user['email'], $user['nome']);
        $mail->isHTML(true);
        $mail->Subject = 'Redefinição de Senha - Controle Despachante';
        $mail->Body = "
            <h2>Olá, {$user['nome']}</h2>
            <p>Recebemos uma solicitação para redefinir sua senha.</p>
            <p><a href='{$resetUrl}' style='background:#fff;color:#000;padding:12px 24px;text-decoration:none;border-radius:6px;font-weight:bold;'>Redefinir minha senha</a></p>
            <p>Este link expira em <strong>2 horas</strong>.</p>
            <p>Se você não solicitou isso, ignore este e-mail.</p>
        ";
        $mail->AltBody = "Acesse o link para redefinir sua senha: {$resetUrl} (expira em 2 horas)";

        $mail->send();
    } catch (Exception $e) {
        error_log('Erro PHPMailer: ' . $mail->ErrorInfo);

    }

    echo json_encode(['ok' => true, 'msg' => $msgGenerica]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Erro interno.']);
}