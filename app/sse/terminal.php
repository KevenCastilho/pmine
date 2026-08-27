<?php
require_once __DIR__ . '/../config.php';
//session_start();
//if (!isset($_SESSION['uid'])) {
//	http_response_code(401);
//	exit;
//}

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');

// Arquivo de log do Forge
$logFile = $PATHS['logs'] . 'latest.log';

// Começa do fim do arquivo (não envia histórico)
$pos = file_exists($logFile) ? filesize($logFile) : 0;

while (true) {
	clearstatcache();

	if (!file_exists($logFile)) {
		echo "data: [Aguardando log...]\n\n";
		@ob_flush();
		flush();
		sleep(1);
		continue;
	}

	$size = filesize($logFile);

	// Se o arquivo foi rotacionado, volta ao início
	if ($size < $pos) {
		$pos = 0;
	}

	if ($size > $pos) {
		$fh = fopen($logFile, 'rb');
		if ($fh) {
			fseek($fh, $pos);
			while (!feof($fh)) {
				$line = fgets($fh);
				if ($line === false) break;
				echo "data: " . rtrim($line) . "\n\n";
			}
			$pos = ftell($fh);
			fclose($fh);
		}
		@ob_flush();
		flush();
	} else {
		// Heartbeat para manter conexão viva
		echo "data:\n\n";
		@ob_flush();
		flush();
		usleep(300000); // 0.3s
	}
}
