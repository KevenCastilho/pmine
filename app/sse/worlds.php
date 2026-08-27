<?php
require_once __DIR__ . '/../config.php';
//require_once $WEB_PATHS['libs'] . '/pclzip/pclzip.lib.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'GET') {
	$action = $_REQUEST['action'] ?? null;
	$world  = $_REQUEST['world'] ?? null;

	$response = [
		'status'  => 'error',
		'message' => 'Ação inválida',
		'data'    => null
	];

	try {
		switch ($action) {
			case 'delete_world':
				header('Content-Type: application/json');

				if ($world) {
					$worldPath = $PATHS['worlds'] . $world;

					if (deleteFolder($worldPath)) {
						$response = [
							'status'  => 'success',
							'message' => "Mundo '$world' excluído com sucesso",
							'data'    => ['world' => $world]
						];
					} else {
						$response = [
							'status'  => 'error',
							'message' => "Falha ao excluir o mundo '$world'",
							'data'    => ['world' => $world]
						];
					}
				} else {
					$response = [
						'status'  => 'error',
						'message' => 'Nenhum mundo informado'
					];
				}

				echo json_encode($response);
				exit;

			case 'backup_world':
				if ($world) {
					$worldPath = $PATHS['server'] . $world;
					$backupBaseDir = $PATHS['server'] . 'backups';

					$result = backupWorld($worldPath, $backupBaseDir);

					header('Content-Type: application/json');
					echo json_encode($result);
					exit;
				}
				break;

			case 'upload_datapack':
				if ($world && isset($_FILES['file'])) {
					$file = $_FILES['file'];
					if ($file['size'] <= 5 * 1024 * 1024 && strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) === 'zip') {
						$target = $PATHS['worlds'] . $world . '/datapacks/' . basename($file['name']);
						if (move_uploaded_file($file['tmp_name'], $target)) {
							$response = [
								'status'  => 'success',
								'message' => "Datapack enviado para '$world'",
								'data'    => ['world' => $world, 'file' => basename($file['name'])]
							];
						} else {
							$response['message'] = "Erro ao mover arquivo";
						}
					} else {
						$response['message'] = "Arquivo inválido (somente ZIP até 5MB)";
					}
				}
				echo json_encode($response);
				exit;

			case 'download_world':
				if ($world) {
					$tempDir = $WEB_PATHS['public'] . 'temp';
					if (!is_dir($tempDir)) {
						mkdir($tempDir, 0777, true);
					}

					$zipPath   = $tempDir . DIRECTORY_SEPARATOR . basename($world) . '_download_' . date('Ymd_His') . '.zip';
					$worldPath = $PATHS['server'] . $world;

					$zipPathPs   = str_replace('\\', '/', $zipPath);
					$worldPathPs = str_replace('\\', '/', $worldPath);

					// Comando PowerShell com aspas duplas escapadas
					$cmd = 'powershell -Command "Compress-Archive -Path \"' . $worldPathPs . '/*\" -DestinationPath \"' . $zipPathPs . '\" -Force"';

					// Log para debug
					file_put_contents($tempDir . '/debug_cmd.txt', $cmd);

					exec($cmd, $output, $return_var);

					if ($return_var !== 0 || !file_exists($zipPath)) {
						http_response_code(500);
						echo "Falha ao gerar ZIP via PowerShell";
						exit;
					}

					// Garante que não tem nada no buffer
					if (ob_get_level()) {
						ob_end_clean();
					}

					// Envia o arquivo para download
					header('Content-Type: application/zip');
					header('Content-Disposition: attachment; filename="' . basename($zipPath) . '"');
					header('Content-Length: ' . filesize($zipPath));
					readfile($zipPath);
					flush(); // garante que o buffer foi enviado

					// Remove o zip temporário só depois de enviar
					unlink($zipPath);
					exit;
				}
				break;

			case 'list_backups':
				header('Content-Type: application/json');

				if ($world) {
					$backupDir = $PATHS['server'] . 'backups' . DIRECTORY_SEPARATOR . 'bkp_' . $world;

					if (!is_dir($backupDir)) {
						echo json_encode([
							'status' => 'success',
							'message' => 'Nenhum backup encontrado',
							'data' => []
						]);
						exit;
					}

					$backups = [];
					foreach (glob($backupDir . '/*.zip') as $file) {
						$backups[] = [
							'world' => $world,
							'name'  => basename($file),
							'date'  => formatDatePtBR(filemtime($file)),
							'size'  => round(filesize($file) / (1024 * 1024), 2) . ' MB'
						];
					}

					echo json_encode([
						'status' => 'success',
						'data'   => $backups
					]);
				} else {
					echo json_encode([
						'status' => 'error',
						'message' => 'Mundo não informado'
					]);
				}
				exit;

			case 'download_backup':
				if ($world && isset($_GET['file'])) {
					$file = basename($_GET['file']);
					$backupDir = $PATHS['server'] . 'backups' . DIRECTORY_SEPARATOR . 'bkp_' . $world;
					$filePath = $backupDir . DIRECTORY_SEPARATOR . $file;

					if (file_exists($filePath)) {
						if (ob_get_level()) ob_end_clean();
						header('Content-Type: application/zip');
						header('Content-Disposition: attachment; filename="' . $file . '"');
						header('Content-Length: ' . filesize($filePath));
						readfile($filePath);
						flush();
						exit;
					} else {
						http_response_code(404);
						echo "Backup não encontrado";
						exit;
					}
				}
				break;

			case 'delete_backup':
				header('Content-Type: application/json');

				if ($world && isset($_POST['file'])) {
					$file = basename($_POST['file']);
					$backupDir = $WEB_PATHS['public'] . 'backups' . DIRECTORY_SEPARATOR . 'bkp_' . $world;
					$filePath = $backupDir . DIRECTORY_SEPARATOR . $file;

					if (file_exists($filePath)) {
						if (unlink($filePath)) {
							echo json_encode([
								'status'  => 'success',
								'message' => "Backup '$file' excluído com sucesso",
								'data'    => ['world' => $world, 'file' => $file]
							]);
						} else {
							echo json_encode([
								'status'  => 'error',
								'message' => "Falha ao excluir backup '$file'"
							]);
						}
					} else {
						echo json_encode([
							'status'  => 'error',
							'message' => "Backup '$file' não encontrado"
						]);
					}
				} else {
					echo json_encode([
						'status'  => 'error',
						'message' => 'Mundo ou arquivo não informado'
					]);
				}
				exit;
		}
	} catch (Throwable $e) {
		$response = [
			'status'  => 'error',
			'message' => "Exceção: " . $e->getMessage(),
			'data'    => null
		];
		echo json_encode($response);
		exit;
	}
}

// Funções auxiliares

function formatDatePtBR($timestamp) {
	$meses = [
		1 => 'jan',
		2 => 'fev',
		3 => 'mar',
		4 => 'abr',
		5 => 'mai',
		6 => 'jun',
		7 => 'jul',
		8 => 'ago',
		9 => 'set',
		10 => 'out',
		11 => 'nov',
		12 => 'dez'
	];

	$dia   = date('d', $timestamp);
	$mes   = $meses[(int)date('n', $timestamp)];
	$ano   = date('Y', $timestamp);
	$hora  = date('H', $timestamp);
	$min   = date('i', $timestamp);

	return sprintf('%s-%s-%s %s:%s', $dia, $mes, $ano, $hora, $min);
}

function deleteFolder($folder) {
	if (!is_dir($folder)) return;
	$files = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator($folder, RecursiveDirectoryIterator::SKIP_DOTS),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ($files as $file) {
		$file->isDir() ? rmdir($file->getRealPath()) : unlink($file->getRealPath());
	}
	rmdir($folder);
}

function backupWorld($worldPath, $backupBaseDir) {
	if (!is_dir($worldPath)) {
		return ['status' => 'error', 'message' => 'Diretório do mundo não encontrado'];
	}

	$worldName = basename($worldPath);

	// Pasta de backup específica para o mundo
	$backupDir = rtrim($backupBaseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'bkp_' . $worldName;
	if (!is_dir($backupDir)) {
		mkdir($backupDir, 0777, true);
	}

	// Nome do arquivo com data formatada em pt-BR
	$dateStr  = formatDatePtBR(time());
	// Corrige caracteres inválidos para nome de arquivo
	$dateSafe = str_replace([':', ' '], ['-', '_'], $dateStr);

	$fileName = sprintf('%s_%s.zip', $worldName, $dateSafe);
	$zipPath  = $backupDir . DIRECTORY_SEPARATOR . $fileName;

	// Normaliza paths para PowerShell
	$zipPathPs   = str_replace('\\', '/', $zipPath);
	$worldPathPs = str_replace('\\', '/', $worldPath);

	// Comando PowerShell
	$cmd = 'powershell -Command "Compress-Archive -Path \"' . $worldPathPs . '/*\" -DestinationPath \"' . $zipPathPs . '\" -Force"';
	exec($cmd, $output, $return_var);

	if ($return_var !== 0 || !file_exists($zipPath)) {
		return ['status' => 'error', 'message' => 'Falha ao gerar backup via PowerShell'];
	}

	return [
		'status'  => 'success',
		'message' => 'Backup gerado: ' . basename($zipPath),
		'data'    => [
			'world' => $worldName,
			'file'  => basename($zipPath),
			'date'  => formatDatePtBR(filemtime($zipPath)),
			'size'  => round(filesize($zipPath) / (1024 * 1024), 2) . ' MB'
		]
	];
}

function downloadWorld($worldPath, $tempDir) {
	if (!is_dir($worldPath)) return false;

	// Cria a pasta temp se não existir
	if (!is_dir($tempDir)) {
		if (!mkdir($tempDir, 0777, true)) {
			return false;
		}
	}

	// Confirma que a pasta existe
	if (!is_dir($tempDir)) return false;

	$zipPath = $tempDir . DIRECTORY_SEPARATOR . basename($worldPath) . '_download_' . date('Ymd_His') . '.zip';
	$zip = new ZipArchive();
	if ($zip->open($zipPath, ZipArchive::CREATE) !== TRUE) {
		return false;
	}

	$files = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator($worldPath, RecursiveDirectoryIterator::SKIP_DOTS)
	);
	foreach ($files as $file) {
		if (!$file->isDir()) {
			$filePath = $file->getRealPath();
			$relativePath = substr($filePath, strlen($worldPath) + 1);
			$zip->addFile($filePath, $relativePath);
		}
	}
	$zip->close();

	return $zipPath;
}

function createZip($worldPath, $zipPath) {
	$zip = new ZipArchive();
	if ($zip->open($zipPath, ZipArchive::CREATE) !== TRUE) return false;

	$files = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator($worldPath, RecursiveDirectoryIterator::SKIP_DOTS)
	);
	foreach ($files as $file) {
		if (!$file->isDir()) {
			$filePath = $file->getRealPath();
			$relativePath = substr($filePath, strlen($worldPath) + 1);
			$zip->addFile($filePath, $relativePath);
		}
	}
	$zip->close();
	return $zipPath;
}
exit;