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

$modName = trim($_POST['mod'] ?? '');
if ($modName === '') {
	echo json_encode(["status" => "error", "message" => "Mod não informado"]);
	exit;
}

$configDir = $BASE_PATH . DIRECTORY_SEPARATOR . 'config';
$supported = ['toml', 'cfg', 'xml', 'json', 'properties', 'yaml', 'yml', 'json5', 'js', 'txt', 'conf', 'omniconf'];

/**
 * Normaliza string para comparação
 */
function normalize($s) {
	$s = strtolower($s);
	$s = preg_replace('/[^a-z0-9]+/', '', $s);
	return $s;
}

/**
 * Gera possíveis aliases para mods conhecidos
 */
function modAliases($mod) {
	$aliases = [
		'cfm' => ['cfm', 'furniture', 'mrcrayfish'],
		'balm' => ['balm'],
		'berezka' => ['berezka', 'berezkaapi'],
		'farmersdelight' => ['farmersdelight', 'fd'],
		'farmingforblockheads' => ['farmingforblockheads', 'ffb'],
		'mekanism' => ['mekanism'],
		'sereneseasons' => ['sereneseasons', 'seasons'],
		'waystones' => ['waystones'],
		'rats' => ['rats'],
		'moonlight' => ['moonlight'],
		'mowziesmobs' => ['mowziesmobs', 'mowzie'],
		'alexsmobs' => ['alexsmobs'],
		'appleskin' => ['appleskin'],
		'aquaculture' => ['aquaculture'],
		'collective' => ['collective'],
		'cyclic' => ['cyclic'],
		'dimdoors' => ['dimdoors'],
		'enigmaticlegacy' => ['enigmaticlegacy'],
		'explorerscompass' => ['explorerscompass'],
		'naturescompass' => ['naturescompass'],
		'supplementaries' => ['supplementaries'],
		'tconstruct' => ['tconstruct', 'tinkersconstruct'],
		'terrablender' => ['terrablender'],
		'tomsstorage' => ['tomsstorage'],
		'treeharvester' => ['treeharvester'],
		'vampirism' => ['vampirism'],
		'voidscape' => ['voidscape'],
		'wildlands' => ['wildlands'],
		'zombieawareness' => ['zombieawareness'],
	];
	$modNorm = normalize($mod);
	return $aliases[$modNorm] ?? [$modNorm];
}

$needle = normalize($modName);
$aliases = modAliases($modName);

$candidates = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($configDir, FilesystemIterator::SKIP_DOTS));

foreach ($it as $fileInfo) {
	if (!$fileInfo->isFile()) continue;
	$ext = strtolower($fileInfo->getExtension());
	if (!in_array($ext, $supported, true)) continue;

	$relPath = substr($fileInfo->getPathname(), strlen($configDir) + 1);
	$fileNorm = normalize($fileInfo->getBasename());
	$dirNorm  = normalize(basename($fileInfo->getPath()));

	$score = 0;
	// match direto
	if (strpos($fileNorm, $needle) !== false) $score += 3;
	if (strpos($dirNorm,  $needle) !== false) $score += 2;

	// match por alias
	foreach ($aliases as $alias) {
		if (strpos($fileNorm, $alias) !== false) $score += 3;
		if (strpos($dirNorm,  $alias) !== false) $score += 2;
	}

	if ($score > 0) {
		$candidates[] = [
			"path" => $relPath,
			"name" => $fileInfo->getBasename(),
			"dir"  => str_replace('\\', '/', dirname($relPath)),
			"ext"  => $ext,
			"score" => $score
		];
	}
}

// fallback: se nada encontrado, lista todos os arquivos suportados
if (empty($candidates)) {
	$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($configDir, FilesystemIterator::SKIP_DOTS));
	foreach ($it as $fileInfo) {
		if (!$fileInfo->isFile()) continue;
		$ext = strtolower($fileInfo->getExtension());
		if (!in_array($ext, $supported, true)) continue;
		$relPath = substr($fileInfo->getPathname(), strlen($configDir) + 1);
		$candidates[] = [
			"path" => $relPath,
			"name" => $fileInfo->getBasename(),
			"dir"  => str_replace('\\', '/', dirname($relPath)),
			"ext"  => $ext,
			"score" => 0
		];
	}
}

usort($candidates, fn($a, $b) => $b['score'] <=> $a['score']);

if (empty($candidates)) {
	echo json_encode(["status" => "error", "message" => "Nenhuma configuração encontrada"]);
	exit;
}

echo json_encode(["status" => "ok", "items" => $candidates]);
