<?php
require_once __DIR__ . '/../config.php';
session_start();

if (!isset($_SESSION['uid'])) {
	http_response_code(401);
	echo json_encode(['error' => 'Não autorizado']);
	exit;
}

$uid = (int)$_SESSION['uid'];
$conn = db();

$username = trim($_POST['username'] ?? '');
$email    = trim($_POST['email'] ?? '');
$senha    = trim($_POST['senha'] ?? '');

$avatarPath = null;
if (!empty($_FILES['avatar']['name'])) {
	$ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
	$allowed = ['png', 'jpg', 'jpeg', 'webp', 'gif'];
	if (!in_array($ext, $allowed)) {
		http_response_code(400);
		echo json_encode(['error' => 'Formato inválido']);
		exit;
	}

	$fileName = 'avatar_' . $uid . '.' . $ext;

	// Caminho físico real
	$targetFileFs = __DIR__ . '/../../public/assets/images/' . $fileName;
	// Caminho público que será salvo no banco
	$avatarPath   = '/assets/images/' . $fileName;

	if (!is_dir(dirname($targetFileFs))) {
		mkdir(dirname($targetFileFs), 0777, true);
	}

	move_uploaded_file($_FILES['avatar']['tmp_name'], $targetFileFs);
}

$sql    = "UPDATE users SET username = ?, email = ?, updated_at = NOW()";
$params = [$username, $email];
$types  = "ss";

if ($senha !== '') {
	$sql     .= ", password_hash = ?";
	$params[] = password_hash($senha, PASSWORD_DEFAULT);
	$types   .= "s";
}

if ($avatarPath) {
	$sql     .= ", avatar_url = ?";
	$params[] = $avatarPath;
	$types   .= "s";
}

$sql    .= " WHERE id = ?";
$params[] = $uid;
$types   .= "i";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);

if ($stmt->execute()) {
	// Atualiza sessão
	if ($username !== '') $_SESSION['username'] = $username;
	if ($email !== '') $_SESSION['email'] = $email;
	if ($avatarPath) $_SESSION['avatar_url'] = $avatarPath;

	echo json_encode([
		'success'    => true,
		'username'   => $_SESSION['username'] ?? '',
		'email'      => $_SESSION['email'] ?? '',
		'avatar_url' => $_SESSION['avatar_url'] ?? (PUBLIC_URL . '/assets/images/default.png')
	]);
} else {
	http_response_code(500);
	echo json_encode(['error' => 'Erro ao atualizar perfil']);
}

$stmt->close();
exit;
