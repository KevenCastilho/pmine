<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

// Função RCON (igual ao command.php)
function rconCommand($host, $port, $password, $command) {
	$socket = @fsockopen($host, $port, $errno, $errstr, 2);
	if (!$socket) return false;

	$sendPacket = function ($id, $type, $body) use ($socket) {
		$data = pack("VV", $id, $type) . $body . "\x00";
		$data = pack("V", strlen($data)) . $data;
		fwrite($socket, $data);

		$sizeData = fread($socket, 4);
		if (strlen($sizeData) < 4) return false;
		$size = unpack("V", $sizeData)[1];
		$payload = fread($socket, $size);
		return substr($payload, 8, -2);
	};

	$auth = $sendPacket(1, 3, $password);
	if ($auth === false) {
		fclose($socket);
		return false;
	}

	$response = $sendPacket(2, 2, $command);
	fclose($socket);

	return $response ?: true;
}

// Função simples para checar se o servidor está rodando (porta RCON)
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
$password = "1q2w3e4r5t6y";

// Ação recebida
$action   = $_POST['action'] ?? '';
$response = null;
$status   = null;
$running  = null;

switch ($action) {
	case 'start':
		// Executa start.bat (Windows)
		$script = $PATHS['start_script'];
		// Remove /B para não forçar background invisível
		pclose(popen("start " . escapeshellarg($script), "r"));
		$status  = 'starting';
		$running = null; // ainda não sabemos, está em boot

		// Log para confirmar que o start foi disparado
		file_put_contents(
			__DIR__ . '/../logs/start.log',
			"[" . date('Y-m-d H:i:s') . "] Start acionado\n",
			FILE_APPEND
		);
		break;

	case 'stop':
		$response = rconCommand($host, $port, $password, "stop");
		$status   = 'stopping';
		$running  = isServerRunning($host, $port);
		break;

	case 'reload':
		$response = rconCommand($host, $port, $password, "reload");
		$status   = 'reloading';
		$running  = isServerRunning($host, $port);
		break;

	default:
		http_response_code(400);
		echo json_encode(['error' => 'Ação inválida']);
		exit;
}

// Retorna status atualizado
echo json_encode([
	'status'    => $status,
	'response'  => $response,
	'running'   => $running,
	'lastCheck' => date('Y-m-d H:i:s')
]);
exit;
