<?php
require_once __DIR__ . '/../config.php';
//session_start();
//if (!isset($_SESSION['uid'])) {
//	http_response_code(401);
//	exit;
//}

@ini_set('output_buffering', 'off');
@ini_set('zlib.output_compression', false);
while (ob_get_level() > 0) ob_end_flush();
flush();

header('Content-Type: text/plain; charset=utf-8');

$logFile = $PATHS['logs'] . 'latest.log';

if (file_exists($logFile)) {
	$lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	$lastLines = array_slice($lines, -600); // pega só as últimas 600
	echo implode("\n", $lastLines);
} else {
	echo "[Aguardando log...]";
}

exit;