<?php
require_once __DIR__ . '/../../app/config.php';
require_once $WEB_PATHS['libs'] . '/kNBT/nbt.php';

session_start();
if (!isset($_SESSION['uid'])) {
	header('Location: ' . BASE_URL . '/public/login.php');
	exit;
}

// Diretório base do servidor
$serverDir = $BASE_PATH . DIRECTORY_SEPARATOR;

// Função para calcular tamanho da pasta
function folderSize($dir) {
	$size = 0;
	foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $file) {
		$size += $file->getSize();
	}
	return $size;
}

// Função para contar datapacks (pastas + .zip)
function countDatapacks($datapacksDir) {
	if (!is_dir($datapacksDir)) return 0;
	$count = 0;
	foreach (new DirectoryIterator($datapacksDir) as $item) {
		if ($item->isDot()) continue;

		// Pasta com pack.mcmeta
		if ($item->isDir()) {
			if (file_exists($item->getPathname() . '/pack.mcmeta')) {
				$count++;
			}
			continue;
		}

		// Arquivo .zip
		if ($item->isFile() && strtolower($item->getExtension()) === 'zip') {
			$count++;
		}
	}
	return $count;
}

// Lista de mundos (pastas que possuem playerdata)
$worlds = [];
foreach (scandir($serverDir) as $dir) {
	if ($dir === '.' || $dir === '..') continue;
	$playerDataDir = $serverDir . $dir . DIRECTORY_SEPARATOR . 'playerdata';
	if (is_dir($playerDataDir)) {
		$worlds[] = $dir;
	}
}
?>
<!doctype html>
<html lang="pt-br">

<head>
	<meta charset="utf-8">
	<title>Painel - Mundos</title>
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
	<!-- CSS modularizado -->
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/base.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/sidebar.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/ui.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/players.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/players-menu.css">

	<style>
		/* Correção da cor do <code> dentro dos cards */
		.card code {
			color: #dc3545;
			/* vermelho Bootstrap */
		}
	</style>
</head>

<body>
	<?php include 'sidebar.php'; ?>
	<main class="content">
		<?php include 'header.php'; ?>

		<div class="content-body">
			<section class="p-3">
				<h2 class="mb-4">Gerenciar Mundos</h2>

				<!-- Barra de busca -->
				<div class="input-group mb-3">
					<span class="input-group-text"><i class="fa fa-search"></i></span>
					<input type="text" id="searchWorld" class="form-control" placeholder="Buscar mundo...">
				</div>

				<?php if (empty($worlds)): ?>
					<div class="alert alert-warning">Nenhum mundo encontrado no servidor.</div>
				<?php else: ?>
					<div class="row g-3" id="worldsList">
						<?php foreach ($worlds as $world): ?>
							<?php
							$worldPath = $serverDir . $world;
							$playerDataDir = $worldPath . '/playerdata';

							// Datas
							$creationDate = date("d/m/Y H:i", filectime($worldPath));
							$lastModified = date("d/m/Y H:i", filemtime($worldPath));

							// Tipo do mundo e seed via NBT (usando tagToArray)
							$worldType = 'Desconhecido';
							$seed = '—';
							$levelDat = $worldPath . '/level.dat';
							if (file_exists($levelDat)) {
								try {
									$nbt = new NBT_Service();
									$root = $nbt->loadFile($levelDat);
									$data = NBT_Utils::tagToArray($root);

									$seed = $data['Data']['WorldGenSettings']['seed'] ?? '—';
									$genType = $data['Data']['WorldGenSettings']['dimensions']['minecraft:overworld']['generator']['type'] ?? null;
									//debug($data['Data']['WorldGenSettings']['dimensions']);
									//var_dump($data['Data']['WorldGenSettings']['dimensions']);

									switch ($genType) {
										case 'minecraft:noise':
											$worldType = 'Padrão';
											break;
										case 'minecraft:flat':
											$worldType = 'Plano';
											break;
										case 'minecraft:debug':
											$worldType = 'Debug';
											break;
										case 'minecraft:amplified':
											$worldType = 'Amplificado';
											break;
										case null:
											$worldType = 'Desconhecido';
											break;
										default:
											$worldType = $genType; // mostra o valor original se for mod/custom
											break;
									}
								} catch (Exception $e) {
									$seed = 'Erro ao ler';
									$worldType = 'Erro ao ler';
								}
							}

							// Tamanho da pasta
							$sizeBytes = folderSize($worldPath);
							$sizeMB = round($sizeBytes / (1024 * 1024), 2);

							// Quantidade de datapacks
							$datapacksDir   = $worldPath . '/datapacks';
							$datapacksCount = countDatapacks($datapacksDir);
							?>
							<div class="col-md-4">
								<div class="card bg-dark text-light h-100">
									<div class="card-header d-flex justify-content-between align-items-center">
										<span class="fw-bold">
											<i class="fa fa-globe me-2"></i><?= htmlspecialchars($world) ?>
										</span>
										<div class="d-flex gap-2">
											<code class="p-1 border border-secondary rounded"><?= htmlspecialchars($world) ?>/playerdata</code>
										</div>
									</div>
									<div class="card-body">
										<table class="table table-dark table-sm m-0 p-0">
											<tbody>
												<tr>
													<td><i class="fa fa-calendar-plus"></i></td>
													<td>Data de criação</td>
													<td><?= $creationDate ?></td>
												</tr>
												<tr>
													<td><i class="fa fa-calendar-check"></i></td>
													<td>Última modificação</td>
													<td><?= $lastModified ?></td>
												</tr>
												<tr>
													<td><i class="fa fa-globe"></i></td>
													<td>Tipo do mundo</td>
													<td><?= $worldType ?></td>
												</tr>
												<tr>
													<td><i class="fa fa-seedling"></i></td>
													<td>Seed</td>
													<td><?= $seed ?></td>
												</tr>
												<tr>
													<td><i class="fa fa-users"></i></td>
													<td>Jogadores</td>
													<td><?= count(glob($playerDataDir . '/*.dat')) ?></td>
												</tr>
												<tr>
													<td><i class="fa fa-layer-group"></i></td>
													<td>Datapacks</td>
													<td><?= $datapacksCount ?></td>
												</tr>
												<tr>
													<td><i class="fa fa-hdd"></i></td>
													<td>Tamanho da pasta</td>
													<td><?= $sizeMB ?> MB</td>
												</tr>
											</tbody>
										</table>
										<!-- Progress bar colada no card -->
										<div class="progress mt-3" style="height: 18px; display:none;">
											<div class="progress-bar bg-info progress-bar-striped progress-bar-animated"
												role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
												0%
											</div>
										</div>
									</div>
									<div class="card-footer d-flex justify-content-end gap-2">
										<button class="btn btn-sm btn-danger delete-world-btn" data-world="<?= htmlspecialchars($world) ?>">
											<i class="fa fa-trash me-1"></i> Excluir
										</button>
										<button class="btn btn-sm btn-primary datapack-btn" data-bs-toggle="modal" data-bs-target="#datapackModal" data-world="<?= htmlspecialchars($world) ?>">
											<i class="fa fa-plus"></i> Datapack
										</button>
										<button class="btn btn-sm btn-warning backup-world-btn" data-world="<?= htmlspecialchars($world) ?>">
											<i class="fa fa-archive me-1"></i> Backup
										</button>
										<button class="btn btn-sm btn-success download-world-btn" data-world="<?= htmlspecialchars($world) ?>">
											<i class="fa fa-download me-1"></i> Baixar
										</button>
									</div>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</section>
		</div>

		<?php include 'footer.php'; ?>
	</main>

	<!-- Modal para estatísticas -->
	<div class="modal fade" id="statsModal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-lg modal-dialog-centered">
			<div class="modal-content bg-dark text-light">
				<div class="modal-header">
					<h5 class="modal-title">Estatísticas do Mundo</h5>
					<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
				</div>
				<div class="modal-body">
					<div class="text-center text-muted">Carregando estatísticas...</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Modal para upload de datapacks -->
	<div class="modal fade" id="datapackModal" tabindex="-1" aria-labelledby="datapackModalLabel" aria-hidden="true">
		<div class="modal-dialog modal-lg">
			<div class="modal-content bg-dark text-light">
				<div class="modal-header">
					<h5 class="modal-title" id="datapackModalLabel">Enviar Datapacks</h5>
					<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
				</div>
				<div class="modal-body">
					<div id="dropZone" class="border border-light rounded p-4 text-center" style="cursor:pointer;">
						<p class="mb-0">Arraste arquivos ZIP aqui ou clique para selecionar</p>
						<input type="file" id="fileInput" multiple accept=".zip" hidden>
					</div>
					<div id="uploadList" class="mt-4"></div>
				</div>
			</div>
		</div>
	</div>

	<!-- Modal de Backups -->
	<div class="modal fade" id="backupModal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-xl modal-dialog-centered">
			<div class="modal-content bg-dark text-light">
				<div class="modal-header">
					<h5 class="modal-title d-flex align-items-center">
						<i class="fa fa-archive me-2"></i>
						<span id="backupWorldName">Mundo</span>
					</h5>
					<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
				</div>
				<div class="modal-body">
					<!-- Filtro -->
					<div class="row mb-3">
						<div class="col-6">
							<label for="filterDate" class="form-label">Data</label>
							<input type="date" id="filterDate" class="form-control">
						</div>
						<div class="col-6">
							<label for="filterTime" class="form-label">Hora/Minuto</label>
							<input type="time" id="filterTime" class="form-control">
						</div>
					</div>

					<!-- Listagem de backups -->
					<div class="table-responsive">
						<table class="table table-dark table-striped align-middle" id="backupList">
							<thead>
								<tr>
									<th>Nome</th>
									<th>Data</th>
									<th>Tamanho</th>
									<th>Ações</th>
								</tr>
							</thead>
							<tbody>
								<!-- preenchido via jQuery -->
							</tbody>
						</table>
					</div>
				</div>
				<div class="modal-footer">
					<button id="createBackupBtn" class="btn btn-primary">
						<i class="fa fa-plus me-1"></i> Criar novo backup
					</button>
				</div>
			</div>
		</div>
	</div>

	<!-- Toasts -->
	<div id="toastContainer" style="position: absolute;right: 10px;top: 46vw;"></div>

	<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
	<script src="<?= PUBLIC_URL ?>/assets/js/utils.js"></script>
	<script src="<?= PUBLIC_URL ?>/assets/js/worlds.js"></script>
</body>

</html>