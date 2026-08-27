<?php
require_once __DIR__ . '/../../app/config.php';

session_start();
if (!isset($_SESSION['uid'])) {
	header('Location: ' . BASE_URL . '/public/login.php');
	exit;
}

$serverDir = $BASE_PATH . DIRECTORY_SEPARATOR;
$playersByWorld = [];

// Descobre mundos (pastas que têm playerdata)
foreach (glob($serverDir . '*', GLOB_ONLYDIR) as $worldPath) {
	$worldName = basename($worldPath);
	$playerDataDir = $worldPath . DIRECTORY_SEPARATOR . 'playerdata';
	if (is_dir($playerDataDir)) {
		$playersByWorld[$worldName] = [];
	}
}
?>
<!doctype html>
<html lang="pt-br">

<head>
	<meta charset="utf-8">
	<title>Contas - Minecraft</title>
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/base.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/sidebar.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/ui.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/players.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/players-menu.css">
</head>

<body>
	<?php include 'sidebar.php'; ?>
	<main class="content">
		<?php include 'header.php'; ?>

		<div class="content-body p-4">
			<h3 class="mb-4">Gerenciar Contas de Jogadores</h3>
			<?php if (empty($playersByWorld)): ?>
				<p class="text-muted">Nenhum mundo com jogadores encontrado.</p>
			<?php else: ?>
				<?php foreach ($playersByWorld as $world => $dummy): ?>
					<?php $worldId = preg_replace('/[^a-zA-Z0-9_-]/', '_', $world); ?>

					<div class="d-flex justify-content-between align-items-center mb-2">
						<h5 class="mb-0 text-light"><?= htmlspecialchars($world) ?></h5>
						<button class="btn btn-sm btn-outline-light" type="button" data-bs-toggle="collapse" data-bs-target="#filters-<?= str_replace(' ', '_', $world) ?>" aria-expanded="false" aria-controls="filters-<?= str_replace(' ', '_', $world) ?>">
							Filtros
						</button>
					</div>

					<div class="mb-3 collapse" id="filters-<?= str_replace(' ', '_', $world) ?>">
						<div class="filters bg-dark rounded p-3" data-world="<?= $world ?>">
							<!-- Filtros refinados por mundo -->
							<div class="filters mb-3 bg-dark rounded p-3" data-world="<?= $world ?>">
								<div class="row g-3 align-items-end">

									<!-- Nickname -->
									<div class="col-md-2">
										<label class="form-label">Nickname</label>
										<input type="text" class="form-control filter-nickname" placeholder="Buscar jogador...">
									</div>

									<!-- Primeiro login -->
									<div class="col-md-3">
										<label class="form-label">Primeiro login</label>
										<div class="row g-2">
											<div class="col-5">
												<input type="date" class="form-control filter-first-date">
											</div>
											<div class="col-4">
												<input type="time" class="form-control filter-first-time">
											</div>
										</div>
									</div>

									<!-- Última vez online -->
									<div class="col-md-3">
										<label class="form-label">Última vez online</label>
										<div class="row g-2">
											<div class="col-5">
												<input type="date" class="form-control filter-last-date">
											</div>
											<div class="col-4">
												<input type="time" class="form-control filter-last-time">
											</div>
										</div>
									</div>

									<!-- Status + botão -->
									<div class="col-md-4">
										<label class="form-label">Status</label>

										<div class="d-flex justify-content-between align-items-center">

											<!-- Switches -->
											<div class="d-flex gap-4 align-items-center flex-nowrap">

												<div class="form-check form-switch mb-0">
													<input class="form-check-input filter-banned" type="checkbox">
													<label class="form-check-label">Banido</label>
												</div>

												<div class="form-check form-switch mb-0">
													<input class="form-check-input filter-whitelist" type="checkbox">
													<label class="form-check-label">Whitelist</label>
												</div>

												<div class="form-check form-switch mb-0">
													<input class="form-check-input filter-blacklist" type="checkbox">
													<label class="form-check-label">Blacklist</label>
												</div>
											</div>

											<button class="btn btn-outline-secondary btn-sm reset-filters">
												Limpar filtros
											</button>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>

					<table class="table table-striped table-success rounded">
						<thead>
							<tr>
								<th style="background-color: #2e6b2e !important">Nickname</th>
								<th style="background-color: #2e6b2e !important">UUID</th>
								<th style="background-color: #2e6b2e !important">Primeiro login</th>
								<th style="background-color: #2e6b2e !important">Última vez online</th>
								<th style="background-color: #2e6b2e !important">Ações</th>
							</tr>
						</thead>
						<tbody id="players-table-<?= $worldId ?>" data-world="<?= htmlspecialchars($world) ?>">
							<!-- preenchido via AJAX -->
						</tbody>
					</table>
					<div class="d-flex justify-content-between align-items-center mb-3" id="pagination-<?= $worldId ?>">
						<!-- paginação via AJAX -->
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>

		<?php include 'footer.php'; ?>
	</main>

	<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
	<script src="<?= PUBLIC_URL ?>/assets/js/utils.js"></script>
	<script src="<?= PUBLIC_URL ?>/assets/js/players-menu.js"></script>
	<script src="<?= PUBLIC_URL ?>/assets/js/accounts.js"></script>
</body>

</html>