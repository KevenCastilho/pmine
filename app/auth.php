<?php

/**
 * Autenticação do painel Minecraft
 * - Login via AJAX
 * - Logout via AJAX
 */

require_once __DIR__ . '/config.php';
session_start();
header('Content-Type: application/json');

$action = $_POST['action'] ?? null;

if ($action === 'login') {
	$username = trim($_POST['username'] ?? '');
	$password = $_POST['password'] ?? '';

	if ($username === '' || $password === '') {
		http_response_code(400);
		echo json_encode(['ok' => false, 'error' => 'Usuário e senha são obrigatórios']);
		exit;
	}

	$conn = db();
	$stmt = $conn->prepare("SELECT id, password_hash, avatar_url, role FROM users WHERE username = ?");
	$stmt->bind_param("s", $username);
	$stmt->execute();
	$result = $stmt->get_result();
	$user = $result->fetch_assoc();

	if (!$user || !password_verify($password, $user['password_hash'])) {
		http_response_code(401);
		echo json_encode(['ok' => false, 'error' => 'Usuário ou senha incorretos']);
		exit;
	}

	// Login bem-sucedido
	session_regenerate_id(true);
	$_SESSION['uid'] = $user['id'];
	$_SESSION['username'] = $username;
	$_SESSION['role'] = $user['role'];
	$_SESSION['avatar_url'] = $user['avatar_url'] ?? '/public/assets/images/default.png';
	$_SESSION['csrf'] = bin2hex(random_bytes(32));

	echo json_encode(['ok' => true, 'redirect' => 'panel/index.php']);
	exit;
}

if ($action === 'recover') {
	$email = trim($_POST['email'] ?? '');
	if ($email === '') {
		http_response_code(400);
		echo json_encode(['ok' => false, 'error' => 'Email é obrigatório']);
		exit;
	}

	$conn = db();
	$stmt = $conn->prepare("SELECT id, username FROM users WHERE email = ?");
	$stmt->bind_param("s", $email);
	$stmt->execute();
	$result = $stmt->get_result();
	$user = $result->fetch_assoc();

	if (!$user) {
		http_response_code(404);
		echo json_encode(['ok' => false, 'error' => 'Email não encontrado']);
		exit;
	}

	// Fluxo simples: apenas confirma que existe
	echo json_encode(['ok' => true, 'message' => 'Conta localizada. Contate o administrador para redefinir sua senha.']);
	exit;
}

if ($action === 'logout') {
	$_SESSION = [];
	if (ini_get('session.use_cookies')) {
		$params = session_get_cookie_params();
		setcookie(
			session_name(),
			'',
			time() - 42000,
			$params['path'],
			$params['domain'],
			$params['secure'],
			$params['httponly']
		);
	}
	session_destroy();
	echo json_encode(['ok' => true, 'redirect' => '/public/login.php']);
	exit;
}

// Se ação inválida
http_response_code(404);
echo json_encode(['ok' => false, 'error' => 'Ação inválida']);
