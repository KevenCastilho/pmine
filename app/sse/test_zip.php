<?php
require_once __DIR__ . '/../config.php';
require_once $WEB_PATHS['libs'] . '/pclzip/pclzip.lib.php';

$worldPath = 'J:\\Servidores\\MINECRAFT 1.20.1 FORGE\\world\\'; // ajuste para o nome real da pasta
$tempDir   = '/temp';

if (!is_dir($tempDir)) {
	mkdir($tempDir, 0777, true);
}

$files = [];
$iterator = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator($worldPath, RecursiveDirectoryIterator::SKIP_DOTS)
);
foreach ($iterator as $file) {
	if ($file->isFile()) {
		$files[] = $file->getPathname();
	}
}

file_put_contents($tempDir . '/debug_files.txt', print_r($files, true));

echo "Foram encontrados " . count($files) . " arquivos.";
