<?php
// command.php — endpoint para enviar comandos ao servidor Minecraft via RCON

// Configurações do RCON
$host = "127.0.0.1";   // IP do servidor Minecraft
$port = 25575;         // Porta RCON (defina no server.properties)
$password = "1q2w3e4r5t6y"; // Senha RCON (defina no server.properties)

// Função para enviar comando via RCON
function rconCommand($host, $port, $password, $command) {
	$socket = @fsockopen($host, $port, $errno, $errstr, 2);
	if (!$socket) {
		return "Erro: não foi possível conectar ao RCON ($errstr)";
	}

	// Função auxiliar para enviar pacotes
	$sendPacket = function ($id, $type, $body) use ($socket) {
		$data = pack("VV", $id, $type) . $body . "\x00";
		$data = pack("V", strlen($data)) . $data;
		fwrite($socket, $data);

		$sizeData = fread($socket, 4);
		if (strlen($sizeData) < 4) return false;
		$size = unpack("V", $sizeData)[1];
		$payload = fread($socket, $size);
		return substr($payload, 8, -2); // remove header e terminador
	};

	// Autenticação
	$auth = $sendPacket(1, 3, $password);
	if ($auth === false) {
		fclose($socket);
		return "Erro: autenticação RCON falhou.";
	}

	// Envia comando
	$response = $sendPacket(2, 2, $command);
	fclose($socket);

	return $response ?: "Comando executado sem resposta.";
}

// ===== Entrada =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$cmd = trim($_POST['command'] ?? '');
	if ($cmd === '') {
		echo "Nenhum comando enviado.";
		exit;
	}

	echo rconCommand($host, $port, $password, $cmd);
} else {
	echo "Método inválido.";
}
