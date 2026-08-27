<?php
header('Content-Type: application/json');

$uuid = $_POST['uuid'] ?? '';
$nickname = $_POST['nickname'] ?? '';

if ($uuid === '') {
	echo json_encode(["status" => "error", "message" => "UUID não informado"]);
	exit;
}

function httpGet($url, $timeout = 6) {
	global $CONFIG; // se o CONFIG estiver definido fora

	// Usa seu sistema de debug
	$debugMode = (isset($_GET['debug']) && $_GET['debug'] == '1') || (!empty($CONFIG['debug_mode']) && $CONFIG['debug_mode'] === true);

	$ch = curl_init($url);
	curl_setopt_array($ch, [
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_CONNECTTIMEOUT => $timeout,
		CURLOPT_TIMEOUT => $timeout,
		CURLOPT_FOLLOWLOCATION => true,
		CURLOPT_USERAGENT => 'MinecraftPanel/1.0 (+server lookup)',
		CURLOPT_HEADER => true,
	]);

	// Se debug ON, desliga SSL; caso contrário, mantém seguro
	if ($debugMode) {
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
	} else {
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
	}

	$response = curl_exec($ch);
	if ($response === false) {
		$err = curl_error($ch);
		curl_close($ch);
		return ["status" => 0, "body" => "", "error" => $err];
	}

	$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
	$body = substr($response, $headerSize);
	curl_close($ch);

	return ["status" => $status, "body" => $body];
}

// Step 1: consulta por UUID (sem hífens)
$uuidClean = str_replace('-', '', $uuid);
$respUuid = httpGet("https://sessionserver.mojang.com/session/minecraft/profile/" . $uuidClean);

if ($respUuid['status'] === 200 && trim($respUuid['body']) !== '') {
	$data = json_decode($respUuid['body'], true);
	if (isset($data['name'])) {
		echo json_encode(["status" => "ok", "name" => $data['name'], "source" => "mojang"]);
		exit;
	}
} elseif ($respUuid['status'] === 429) {
	echo json_encode(["status" => "error", "message" => "Limite de consultas atingido na Mojang (tente mais tarde)"]);
	exit;
} elseif ($respUuid['status'] === 0) {
	echo json_encode(["status" => "error", "message" => "Falha de rede na consulta Mojang"]);
	exit;
}
// 204/404 seguem para step 2

// Step 2: consulta pelo nickname (se fornecido)
if ($nickname !== '') {
	$respNick = httpGet("https://api.mojang.com/users/profiles/minecraft/" . rawurlencode($nickname));

	if ($respNick['status'] === 200 && trim($respNick['body']) !== '') {
		$dataNick = json_decode($respNick['body'], true);
		if (!empty($dataNick['name'])) {
			echo json_encode([
				"status" => "ok",
				"name" => $dataNick['name'],
				"source" => "nickname",
				"message" => "Nick existe, UUID não corresponde"
			]);
			exit;
		}
	} elseif ($respNick['status'] === 204) {
		echo json_encode(["status" => "error", "message" => "Nick não encontrado na Mojang"]);
		exit;
	} elseif ($respNick['status'] === 429) {
		echo json_encode(["status" => "error", "message" => "Limite de consultas por nick atingido (tente mais tarde)"]);
		exit;
	} elseif ($respNick['status'] === 0) {
		echo json_encode(["status" => "error", "message" => "Falha de rede na consulta por nick"]);
		exit;
	}
}

// Sem match
echo json_encode(["status" => "error", "message" => "Conta inválida"]);
