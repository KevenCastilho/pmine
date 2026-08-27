<?php
require_once __DIR__ . '/../config.php';

set_time_limit(0);
ignore_user_abort(false);

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');

// Ajuste conforme seu servidor RCON
$host = '127.0.0.1';
$port = 25575;
$password = '1q2w3e4r5t6y';

// --- RCON ---
function rconPacket($socket, $id, $type, $body) {
	$data = pack("VV", $id, $type) . $body . "\x00\x00";
	$length = strlen($data);
	fwrite($socket, pack("V", $length) . $data);

	$sizeData = fread($socket, 4);
	if (strlen($sizeData) < 4) return false;
	$size = unpack("V", $sizeData)[1];
	$payload = fread($socket, $size);
	return substr($payload, 8, -2);
}

// --- Util ---
function readJson($path) {
	if (!is_file($path)) return [];
	$raw = @file_get_contents($path);
	if ($raw === false) return [];
	$json = @json_decode($raw, true);
	return is_array($json) ? $json : [];
}

function mapGamemode($id) {
	switch ((int)$id) {
		case 0:
			return 'SURVIVAL';
		case 1:
			return 'CREATIVE';
		case 2:
			return 'ADVENTURE';
		case 3:
			return 'SPECTATOR';
		default:
			return null;
	}
}

// Diretório do servidor
$serverDir = rtrim($BASE_PATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'server';

// Arquivos padrão
$opsFile        = $serverDir . '/ops.json';
$whitelistFile  = $serverDir . '/whitelist.json';
$bannedPlayers  = $serverDir . '/banned-players.json';
$bannedIps      = $serverDir . '/banned-ips.json';
// Custom
$blacklistFile  = $serverDir . '/blacklist.json';

// Carrega listas
$opsList            = readJson($opsFile);
$wlList             = readJson($whitelistFile);
$bannedPlayersList  = readJson($bannedPlayers);
$bannedIpsList      = readJson($bannedIps);
$blackList          = readJson($blacklistFile);

// Índices normalizados (lowercase)
$opsNames   = array_map(fn($o) => strtolower($o['name'] ?? ''), $opsList);
$opsUuids   = array_map(fn($o) => strtolower($o['uuid'] ?? ''), $opsList);
$wlNames    = array_map(fn($o) => strtolower($o['name'] ?? ''), $wlList);
$wlUuids    = array_map(fn($o) => strtolower($o['uuid'] ?? ''), $wlList);
$banNames   = array_map(fn($o) => strtolower($o['name'] ?? ''), $bannedPlayersList);
$blackNames = array_map(fn($o) => strtolower($o['name'] ?? ''), $blackList);

// Armazena tempo de entrada
$onlinePlayers = [];

while (true) {
	if (connection_aborted()) break;

	$players = [];
	$count = 0;
	$max = 0;

	$socket = @fsockopen($host, $port, $errno, $errstr, 2);
	if ($socket) {
		stream_set_timeout($socket, 2);

		$auth = rconPacket($socket, 1, 3, $password);
		if ($auth !== false) {
			$response = rconPacket($socket, 2, 2, "list");
			if (preg_match('/There are (\d+) of a max of (\d+) players online: ?(.*)$/', $response, $matches)) {
				$count = (int)$matches[1];
				$max   = (int)$matches[2];
				$names = array_map('trim', explode(',', $matches[3]));

				$now = time();
				foreach ($names as $n) {
					if ($n === '') continue;

					if (!isset($onlinePlayers[$n])) {
						$onlinePlayers[$n] = $now;
					}
					$elapsed = $now - $onlinePlayers[$n];
					$minutes = floor($elapsed / 60);
					$hours   = floor($minutes / 60);
					$minutes = $minutes % 60;
					$timeOnline = $hours > 0 ? "{$hours}h {$minutes}min" : "{$minutes}min";

					// Nome normalizado
					$nameLc = strtolower($n);

					// Flags por nome (se quiser por UUID, ajuste aqui)
					$isOp          = in_array($nameLc, $opsNames, true);
					$isWhitelisted = in_array($nameLc, $wlNames, true);
					$isBanned      = in_array($nameLc, $banNames, true);
					$isBlacklisted = in_array($nameLc, $blackNames, true);

					// Gamemode atual
					$gmText = null;
					$gmResp = rconPacket($socket, 3, 2, "data get entity {$n} playerGameType");
					if (is_string($gmResp) && preg_match('/:\s*(\d+)/', $gmResp, $gmMatch)) {
						$gmText = mapGamemode($gmMatch[1]);
					}

					// Efeitos atuais
					$effResp = rconPacket($socket, 4, 2, "effect list {$n}");
					$effects = [];
					if (is_string($effResp)) {
						if (preg_match('/following effects:\s*(.+)$/i', $effResp, $em)) {
							$listStr = trim($em[1]);
							if ($listStr !== 'none' && $listStr !== '') {
								$effects = array_map(function ($item) {
									$item = trim($item);
									$name = preg_replace('/\s*\(.*\)$/', '', $item);
									return $name;
								}, explode(',', $listStr));
							}
						}
					}

					$players[] = [
						'nickname'      => $n,
						'timeOnline'    => $timeOnline,
						'isOp'          => $isOp,
						'isWhitelisted' => $isWhitelisted,
						'isBanned'      => $isBanned,
						'isBlacklisted' => $isBlacklisted,
						'gamemode'      => $gmText,
						'effects'       => $effects
					];
				}

				// Remove quem saiu
				foreach (array_keys($onlinePlayers) as $n) {
					if (!in_array($n, $names, true)) {
						unset($onlinePlayers[$n]);
					}
				}
			}
		}
		fclose($socket);
	}

	$payload = [
		'count'   => $count,
		'max'     => $max,
		'players' => $players
	];

	echo "data: " . json_encode($payload) . "\n\n";
	@ob_flush();
	flush();
	sleep(5);
}
exit;