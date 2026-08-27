<?php
require_once __DIR__ . '/../config.php';
// ----------------------------------------------------------------
// Lógica de Identificação de Pastas e Arquivos
// ----------------------------------------------------------------

// Pastas específicas a serem listadas
$TARGET_FOLDERS = [
	'config',
	'dynmap',
	'world' . DIRECTORY_SEPARATOR . 'serverconfig',
];

// Extensões de arquivos a serem listadas
$TARGET_EXTENSIONS = [
	'properties',
	'json',
	'txt',
	'toml',
	'cfg',
	'xml',
	'yaml',
	'yml',
	'json5',
	'js',
	'conf',
	'omniconf',
];

/**
 * Função recursiva para construir a árvore de arquivos e pastas.
 * @param string $currentPath O caminho atual a ser escaneado, relativo ao SERVER_BASE_PATH.
 * @param int $level O nível de profundidade atual.
 * @return string O HTML do menu.
 */
function buildFileTree($currentPath, $level = 0) {
	global $TARGET_FOLDERS, $TARGET_EXTENSIONS, $BASE_PATH;
	$html = '';
	$fullPath = $BASE_PATH . $currentPath;

	// Escaneia o diretório
	$items = @scandir($fullPath);
	if ($items === false) {
		return ''; // Não conseguiu ler o diretório
	}

	// Filtra . e ..
	$items = array_diff($items, array('.', '..'));

	// Separa pastas e arquivos
	$folders = [];
	$files = [];
	foreach ($items as $item) {
		$itemPath = $currentPath . $item;
		$fullItemPath = $fullPath . $item;

		if (is_dir($fullItemPath)) {
			// Verifica se a pasta está na lista de pastas alvo (ou se é um subdiretório de uma pasta alvo)
			$isTargetFolder = false;
			foreach ($TARGET_FOLDERS as $target) {
				if (strpos($itemPath, $target) === 0) {
					$isTargetFolder = true;
					break;
				}
			}
			// Se for a raiz, ou se for uma pasta alvo, ou se for um subdiretório de uma pasta alvo
			if ($isTargetFolder) {
				$folders[] = $item;
			}
		} else {
			// Verifica se a extensão do arquivo está na lista de extensões alvo
			$ext = pathinfo($item, PATHINFO_EXTENSION);
			if (in_array($ext, $TARGET_EXTENSIONS)) {
				$files[] = $item;
			}
		}
	}

	// Ordena pastas e arquivos
	sort($folders);
	sort($files);

	// Constrói o HTML das pastas
	foreach ($folders as $folder) {
		$folderPath = $currentPath . $folder . DIRECTORY_SEPARATOR;
		$collapseId = 'collapse-' . md5($folderPath);
		$subTree = buildFileTree($folderPath, $level + 1);

		// Se a pasta não tiver sub-itens (pastas ou arquivos), não a lista
		if (empty($subTree) && $level > 0) {
			continue;
		}

		$html .= '<a href="#" class="list-group-item list-group-item-action folder-item border" data-bs-toggle="collapse" data-bs-target="#' . $collapseId . '" data-path="' . htmlspecialchars($folderPath) . '" style="padding-left: ' . (15 + $level * 15) . 'px;">';
		$html .= '<i class="fa fa-folder folder-icon me-2"></i> ' . htmlspecialchars($folder) . '</a>';
		$html .= '<div class="collapse" id="' . $collapseId . '">';
		$html .= $subTree;
		$html .= '</div>';
	}

	// Constrói o HTML dos arquivos
	foreach ($files as $file) {
		$filePath = $currentPath . $file;
		$html .= '<a href="#" class="list-group-item list-group-item-action file-item border" data-path="' . htmlspecialchars($filePath) . '" style="padding-left: ' . (15 + $level * 15) . 'px;">';
		$html .= '<i class="fa fa-file-alt file-icon me-2"></i> ' . htmlspecialchars($file) . '</a>';
	}

	return $html;
}

// ----------------------------------------------------------------
// Execução
// ----------------------------------------------------------------

// O menu principal deve listar os itens na raiz do servidor
echo buildFileTree('', 0);
