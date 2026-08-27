<?php
require_once __DIR__ . '/../../app/config.php';

session_start();
if (!isset($_SESSION['uid'])) {
	http_response_code(403);
	header('Content-Type: application/json');
	echo json_encode(["status" => "error", "message" => "Não autorizado"]);
	exit;
}

header('Content-Type: application/json');

$action  = $_POST['action'] ?? '';
$pathRel = $_POST['path'] ?? '';
$content = $_POST['content'] ?? '';

$configDir = $BASE_PATH . DIRECTORY_SEPARATOR . 'config';
$supported = ['toml', 'cfg', 'xml', 'json', 'properties', 'yaml', 'yml', 'json5', 'js', 'txt', 'conf', 'omniconf'];

if ($pathRel === '') {
	echo json_encode(["status" => "error", "message" => "Caminho não informado"]);
	exit;
}

// impede traversal: normaliza caminho
$fullPath = realpath($configDir . DIRECTORY_SEPARATOR . $pathRel);
if ($fullPath === false || strpos($fullPath, realpath($configDir)) !== 0) {
	echo json_encode(["status" => "error", "message" => "Caminho inválido"]);
	exit;
}

// checa extensão suportada
$ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
if (!in_array($ext, $supported, true)) {
	echo json_encode(["status" => "error", "message" => "Extensão não suportada"]);
	exit;
}

if ($action === 'load') {
	if (!file_exists($fullPath)) {
		echo json_encode(["status" => "error", "message" => "Arquivo não encontrado"]);
		exit;
	}
	$data = file_get_contents($fullPath);
	echo json_encode([
		"status" => "ok",
		"content" => $data,
		"ext" => $ext,
		"path" => $pathRel
	]);
	exit;
}

if ($action === 'save') {
	if (file_put_contents($fullPath, $content) !== false) {
		echo json_encode(["status" => "ok", "message" => "Configuração salva com sucesso"]);
	} else {
		echo json_encode(["status" => "error", "message" => "Erro ao salvar configuração"]);
	}
	exit;
}

echo json_encode(["status" => "error", "message" => "Ação inválida"]);
