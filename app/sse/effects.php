<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$serverDir   = rtrim($BASE_PATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'server';
$effectsFile = $serverDir . '/effects.json';

// Vanilla fallback
$vanilla = [
	'minecraft:speed',
	'minecraft:slowness',
	'minecraft:haste',
	'minecraft:mining_fatigue',
	'minecraft:strength',
	'minecraft:instant_health',
	'minecraft:instant_damage',
	'minecraft:jump_boost',
	'minecraft:nausea',
	'minecraft:regeneration',
	'minecraft:resistance',
	'minecraft:fire_resistance',
	'minecraft:water_breathing',
	'minecraft:invisibility',
	'minecraft:blindness',
	'minecraft:night_vision',
	'minecraft:hunger',
	'minecraft:weakness',
	'minecraft:poison',
	'minecraft:withering',
	'minecraft:health_boost',
	'minecraft:absorption',
	'minecraft:saturation',
	'minecraft:glowing',
	'minecraft:levitation',
	'minecraft:luck',
	'minecraft:unluck',
	'minecraft:slow_falling',
	'minecraft:conduit_power',
	'minecraft:dolphins_grace',
	'minecraft:bad_omen',
	'minecraft:hero_of_the_village'
];

$custom = [];
if (is_file($effectsFile)) {
	$raw = @file_get_contents($effectsFile);
	if ($raw !== false) {
		$json = @json_decode($raw, true);
		if (is_array($json)) $custom = $json;
	}
}

$merged = array_values(array_unique(array_merge($vanilla, $custom)));
echo json_encode(['ok' => true, 'effects' => $merged], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
