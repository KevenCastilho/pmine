<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
$player = trim($_POST['player'] ?? '');

if ($player === '' || !in_array($action, ['add', 'remove'], true)) {
	http_response_code(400);
	echo json_encode(['ok' => false, 'error' => 'Parâmetros inválidos']);
	exit;
}

$serverDir = rtrim($BASE_PATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'server';
$blacklistFile = $serverDir . '/blacklist.json';

function readJson($path) {
	if (!is_file($path)) return [];
	$raw = @file_get_contents($path);
	if ($raw === false) return [];
	$json = @json_decode($raw, true);
	return is_array($json) ? $json : [];
}

$list = readJson($blacklistFile);

if (!is_array($list)) $list = [];
if ($action === 'add') {
	// Evita duplicatas
	$exists = false;
	foreach ($list as $item) {
		if (($item['name'] ?? '') === $player || ($item['uuid'] ?? '') === $player) {
			$exists = true;
			break;
		}
	}
	if (!$exists) {
		$list[] = ['name' => $player, 'created_at' => date('Y-m-d H:i:s')];
	}
} else {
	// remove
	$list = array_values(array_filter($list, function ($item) use ($player) {
		return ($item['name'] ?? '') !== $player && ($item['uuid'] ?? '') !== $player;
	}));
}

@file_put_contents($blacklistFile, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

echo json_encode(['ok' => true, 'action' => $action, 'player' => $player]);
