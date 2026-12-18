<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Metode request tidak diizinkan.']);
    exit;
}

$a = isset($_POST['a']) ? (int) $_POST['a'] : 0;
$b = isset($_POST['b']) ? (int) $_POST['b'] : 0;

if ($a <= 0 || $b <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Parameter captcha tidak valid.']);
    exit;
}

$answer = $a + $b;
$token = bin2hex(random_bytes(16));

$_SESSION['captcha_answer'] = $answer;
$_SESSION['captcha_token'] = $token;
$_SESSION['captcha_time'] = time();

echo json_encode(['status' => 'success', 'token' => $token]);
exit;