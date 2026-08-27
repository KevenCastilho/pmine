<?php
require_once __DIR__ . '/../../app/config.php';

session_start();
if (!isset($_SESSION['uid'])) {
	header('Location: ' . BASE_URL . '/public/login.php');
	exit;
}

$serverDir = $BASE_PATH . DIRECTORY_SEPARATOR;
$modsDir   = $serverDir . 'mods';

function cleanModName($filename) {
	// remove extensão .jar
	$name = preg_replace('/\.jar$/i', '', $filename);

	// quebra em tokens por "-" ou "_"
	$parts = preg_split('/[-_]/', $name);

	// pega o primeiro token que não seja versão/forge/fabric/mc
	foreach ($parts as $part) {
		if (preg_match('/^(forge|fabric|mc|v?\d+\.\d+)/i', $part)) {
			continue; // ignora tokens de versão
		}

		// --- SEGUNDO TRATAMENTO ---
		// troca underlines por espaços
		$clean = str_replace('_', ' ', $part);

		// adiciona espaço antes de letras maiúsculas (exceto no início)
		$clean = preg_replace('/(?<!^)([A-Z])/', ' $1', $clean);

		return trim($clean);
	}

	// fallback: retorna nome original sem .jar
	return $name;
}

$modsList = [];
if (is_dir($modsDir)) {
	foreach (glob($modsDir . '/*.jar*') as $modFile) {
		$modsList[] = [
			'name' => cleanModName(basename($modFile)),
			'file' => basename($modFile),
			'size' => round(filesize($modFile) / 1024 / 1024, 2) . ' MB',
			'date' => date("d/m/Y H:i", filemtime($modFile))
		];
	}
}
?>
<!doctype html>
<html lang="pt-br">

<head>
	<meta charset="utf-8">
	<title>Mods - Minecraft</title>

	<!-- Bootstrap 5 CSS -->
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
	<!-- FontAwesome -->
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">

	<!-- Seus estilos -->
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/base.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/sidebar.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/ui.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/players.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/players-menu.css">

	<!-- jQuery (uma única vez) -->
	<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
	<!-- Bootstrap Bundle -->
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>

	<!-- Monaco loader -->
	<script src="https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.44.0/min/vs/loader.min.js"></script>
	<script>
		require.config({
			paths: {
				'vs': 'https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.44.0/min/vs'
			}
		});
	</script>

	<!-- Seus scripts -->
	<script src="<?= PUBLIC_URL ?>/assets/js/utils.js"></script>
	<script src="<?= PUBLIC_URL ?>/assets/js/players-menu.js"></script>
</head>

<body>
	<?php include 'sidebar.php'; ?>
	<main class="content">
		<?php include 'header.php'; ?>

		<div class="content-body p-4">
			<h3 class="mb-4">Mods Instalados</h3>
			<?php if (empty($modsList)): ?>
				<p class="text-muted">Nenhum mod encontrado na pasta <code>/mods</code>.</p>
			<?php else: ?>
				<table class="table table-striped table-success rounded">
					<thead>
						<tr>
							<th style="background-color: #2e6b2e !important">Ações</th>
							<th style="background-color: #2e6b2e !important">Nome do Mod</th>
							<th style="background-color: #2e6b2e !important">Arquivo</th>
							<th style="background-color: #2e6b2e !important">Tamanho</th>
							<th style="background-color: #2e6b2e !important">Última modificação</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($modsList as $mod): ?>
							<tr>
								<td>
									<div class="d-flex align-items-center gap-3">
										<!-- Switch ON/OFF -->
										<div class="form-check form-switch">
											<input class="form-check-input mod-switch" type="checkbox"
												data-file="<?= htmlspecialchars($mod['file']) ?>"
												<?= str_ends_with($mod['file'], '.bkp') ? '' : 'checked' ?>>
										</div>

										<!-- Lixeira vermelha -->
										<i class="fas fa-trash text-danger delete-mod"
											style="cursor:pointer"
											title="Excluir mod"
											data-file="<?= htmlspecialchars($mod['file']) ?>"></i>

										<!-- Ícone de edição -->
										<i class="fas fa-edit text-warning edit-mod"
											style="cursor:pointer"
											title="Editar configuração"
											data-mod="<?= htmlspecialchars($mod['name']) ?>"></i>

										<!-- Ícone de link externo -->
										<a href="https://www.curseforge.com/minecraft/search?page=1&pageSize=20&sortBy=relevancy&class=mc-mods&search=<?= urlencode($mod['name']) ?>"
											target="_blank"
											title="Abrir página do mod">
											<i class="fas fa-external-link-alt text-primary"></i>
										</a>
									</div>
								</td>
								<td><?= htmlspecialchars($mod['name']) ?></td>
								<td class="text-muted small"><?= htmlspecialchars($mod['file']) ?></td>
								<td><?= htmlspecialchars($mod['size']) ?></td>
								<td><?= htmlspecialchars($mod['date']) ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>

		<?php include 'footer.php'; ?>
	</main>

	<!-- Modal escolher arquivo de config -->
	<div class="modal fade" id="chooseConfigModal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Escolher arquivo de configuração</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<div class="modal-body">
					<ul class="list-group" id="configList"></ul>
				</div>
			</div>
		</div>
	</div>

	<!-- Modal de edição (Monaco) -->
	<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-xl modal-dialog-scrollable">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Editar Configuração</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<div class="modal-body" style="height:600px">
					<div id="editor" style="width:100%;height:100%;border:1px solid #ccc"></div>
				</div>
				<div class="modal-footer">
					<span id="currentPath" class="text-muted me-auto"></span>
					<button class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
					<button class="btn btn-success" id="saveConfig">Salvar</button>
				</div>
			</div>
		</div>
	</div>

	<script src="<?= PUBLIC_URL ?>/assets/js/utils.js"></script>
	<script src="<?= PUBLIC_URL ?>/assets/js/players-menu.js"></script>
	<script src="<?= PUBLIC_URL ?>/assets/js/mods.js"></script>
</body>

</html>