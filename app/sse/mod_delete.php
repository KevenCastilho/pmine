<?php
// mod_delete.php — exclui mods da pasta /mods

require_once __DIR__ . '/../../app/config.php';

$modsDir = $BASE_PATH . DIRECTORY_SEPARATOR . 'mods';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$file = trim($_POST['file'] ?? '');

	if ($file === '') {
		echo "Erro: nenhum arquivo informado.";
		exit;
	}

	$filePath = $modsDir . DIRECTORY_SEPARATOR . $file;

	if (!file_exists($filePath)) {
		echo "Erro: arquivo não encontrado.";
		exit;
	}

	if (unlink($filePath)) {
		echo "Mod excluído: " . basename($filePath);
	} else {
		echo "Erro ao excluir mod.";
	}
} else {
	echo "Método inválido.";
}
