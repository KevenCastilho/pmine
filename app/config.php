<?php

/**
 * Configurações globais do painel Minecraft
 */

// Timezone e charset
date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

// Configurações gerais
$CONFIG['debug_mode'] = true; // ativa logs de debug em métricas se true

// Detecta automaticamente a pasta do projeto
// Descobrir URLs corretamente (funciona em subpastas)
$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

// Raiz do projeto (remove /public e qualquer coisa depois dele)
$BASE_URL = preg_replace('#/public(/.*)?$#', '', $scriptDir);
// Raiz pública (aponta exatamente para /public da sua app)
$PUBLIC_URL = $BASE_URL . '/public';

define('BASE_URL', $BASE_URL);     // Ex.: /pmine
define('PUBLIC_URL', $PUBLIC_URL); // Ex.: /pmine/public
// Configuração do banco de dados
define('DB_HOST', 'localhost');
define('DB_NAME', 'kevenc_pmine');
define('DB_USER', 'kevenc_projetos');
define('DB_PASS', 'V@mp!r310'); // ajuste conforme seu WAMP

// Função de conexão MySQLi
function db() {
	static $conn;
	if (!$conn) {
		$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
		if ($conn->connect_error) {
			die('Erro de conexão MySQLi: ' . $conn->connect_error);
		}
		$conn->set_charset('utf8mb4');
	}
	return $conn;
}

// =========================
// SISTEMA DE PATHs FLEXÍVEL
// =========================

// Se quiser forçar um path específico, declare aqui.
// Exemplo: "C:/wamp64/www/pmine/app/"
$CUSTOM_BASE_PATH = 'J:\\Servidores\\MINECRAFT 1.20.1 FORGE\\'; // vazio = auto detectar

// Detecta automaticamente se não foi definido
$BASE_PATH = $CUSTOM_BASE_PATH !== '' ? rtrim($CUSTOM_BASE_PATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
	: __DIR__ . DIRECTORY_SEPARATOR;

// -------------------------
// PATHS DO PROJETO
// -------------------------

// Paths do servidor Minecraft
$PATHS = [
	'server'       => $BASE_PATH,
	'backups'      => $BASE_PATH . 'backups' . DIRECTORY_SEPARATOR,
	'logs'         => $BASE_PATH . 'logs' . DIRECTORY_SEPARATOR,
	'configs'      => $BASE_PATH . 'configs' . DIRECTORY_SEPARATOR,
	'mods'         => $BASE_PATH . 'mods' . DIRECTORY_SEPARATOR,
	'datapacks'    => $BASE_PATH . 'datapacks' . DIRECTORY_SEPARATOR,
	'worlds'       => $BASE_PATH . 'worlds' . DIRECTORY_SEPARATOR,
	'start_script' => $BASE_PATH . 'start.bat',
	'forge_args'   => $BASE_PATH . 'forge_args.txt',
];

// Paths do projeto web
$WEB_BASE_PATH = __DIR__ . DIRECTORY_SEPARATOR; // raiz do app (onde está o config.php)
$WEB_PATHS = [
	'public'  => $WEB_BASE_PATH . '../public' . DIRECTORY_SEPARATOR,
	'libs'    => $WEB_BASE_PATH . 'libs' . DIRECTORY_SEPARATOR,
	'assets'  => $WEB_BASE_PATH . '../public/assets' . DIRECTORY_SEPARATOR,
	'views'   => $WEB_BASE_PATH . 'views' . DIRECTORY_SEPARATOR,
];

// Modo debug (true = mostra erros, false = silencioso)
define('DEBUG', true);
if (DEBUG) {
	ini_set('display_errors', 1);
	error_reporting(E_ALL);
} else {
	ini_set('display_errors', 0);
}

function debug($var, $idPrefix = 'debug', $depth = 0) {
	static $counter = 0;
	$counter++;

	// Gera ID único para colapsáveis
	$uid = $idPrefix . '-' . $counter;

	// Padding visual
	$pad = str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $depth);

	if (is_array($var)) {
		echo "$pad<span class='text-primary'>Array(" . count($var) . ")</span><br>";
		foreach ($var as $key => $value) {
			$childId = $uid . '-key-' . md5($key);
			echo "$pad<div class='mb-1'>";
			echo "<button class='btn btn-sm btn-outline-secondary' type='button' data-bs-toggle='collapse' data-bs-target='#$childId' aria-expanded='false' aria-controls='$childId'>[$key]</button>";
			echo "<div class='collapse ms-3 mt-1' id='$childId'>";
			debug($value, $childId, $depth + 1);
			echo "</div></div>";
		}
	} elseif (is_object($var)) {
		$class = get_class($var);
		echo "$pad<span class='text-success'>Object($class)</span><br>";
		foreach (get_object_vars($var) as $prop => $value) {
			$childId = $uid . '-prop-' . md5($prop);
			echo "$pad<div class='mb-1'>";
			echo "<button class='btn btn-sm btn-outline-info' type='button' data-bs-toggle='collapse' data-bs-target='#$childId' aria-expanded='false' aria-controls='$childId'>->$prop</button>";
			echo "<div class='collapse ms-3 mt-1' id='$childId'>";
			debug($value, $childId, $depth + 1);
			echo "</div></div>";
		}
	} elseif (is_string($var)) {
		echo "$pad<span class='text-warning'>\"" . htmlspecialchars($var) . "\"</span><br>";
	} elseif (is_bool($var)) {
		echo "$pad<span class='text-danger'>" . ($var ? 'true' : 'false') . "</span><br>";
	} elseif (is_null($var)) {
		echo "$pad<span class='text-muted'>null</span><br>";
	} else {
		echo "$pad<span class='text-dark'>" . htmlspecialchars(var_export($var, true)) . "</span><br>";
	}
}