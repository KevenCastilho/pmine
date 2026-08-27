<?php
require_once __DIR__ . '/../config.php';
//session_start();
//if (!isset($_SESSION['uid'])) {
//	http_response_code(401);
//	exit;
//}

header('Content-Type: application/json');

// Função simples: tenta abrir conexão TCP na porta RCON
function isServerRunning($host, $port) {
	$socket = @fsockopen($host, $port, $errno, $errstr, 2);
	if ($socket) {
		fclose($socket);
		return true;
	}
	return false;
}

// Configurações RCON
$host = "127.0.0.1";
$port = 25575;

echo json_encode([
	'running' => isServerRunning($host, $port),
	'lastCheck' => date('Y-m-d H:i:s')
]);
exit;
