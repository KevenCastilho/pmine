<?php
// mod_toggle.php — ativa/desativa mods renomeando arquivos

require_once __DIR__ . '/../../app/config.php';

$modsDir = $BASE_PATH . DIRECTORY_SEPARATOR . 'mods';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$file = trim($_POST['file'] ?? '');
	$active = ($_POST['active'] ?? '') === 'true';

	if ($file === '') {
		echo "Erro: nenhum arquivo informado.";
		exit;
	}

	$filePath = $modsDir . DIRECTORY_SEPARATOR . $file;

	// Se ativo = true, remove .bkp
	if ($active) {
		if (str_ends_with($file, '.bkp')) {
			$newPath = substr($filePath, 0, -4); // remove ".bkp"
			if (rename($filePath, $newPath)) {
				echo "Mod ativado: " . basename($newPath);
			} else {
				echo "Erro ao ativar mod.";
			}
		} else {
			echo "Mod já está ativo.";
		}
	} else {
		// Se ativo = false, adiciona .bkp
		if (!str_ends_with($file, '.bkp')) {
			$newPath = $filePath . '.bkp';
			if (rename($filePath, $newPath)) {
				echo "Mod desativado: " . basename($newPath);
			} else {
				echo "Erro ao desativar mod.";
			}
		} else {
			echo "Mod já está inativo.";
		}
	}
} else {
	echo "Método inválido.";
}
