<?php
require_once __DIR__ . '/../../app/config.php';
session_start();
if (!isset($_SESSION['uid'])) {
	header('Location: ' . BASE_URL . '/public/login.php');
	exit;
}
?>
<!doctype html>
<html lang="pt-br">

<head>
	<meta charset="utf-8">
	<title>Painel - Minecraft</title>
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
	<!-- CSS modularizado -->
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/base.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/sidebar.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/ui.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/terminal.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/players.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/players-menu.css">
</head>

<body>
	<?php include 'sidebar.php'; ?>
	<main class="content">
		<?php include 'header.php'; ?>

		<div class="content-body">
			<section class="metrics p-3 px-0">
				<div class="row g-3">
					<div class="col-md-2">
						<div class="card p-3 metric-card ram"><strong>RAM:</strong> <span id="ramText">—</span></div>
					</div>
					<div class="col-md-2">
						<div class="card p-3 metric-card cpu"><strong>CPU:</strong> <span id="cpuText">—</span></div>
					</div>
					<div class="col-md-2">
						<div class="card p-3 metric-card disk"><strong>Disco:</strong> <span id="diskText">—</span></div>
					</div>
					<div class="col-md-3">
						<div class="card p-3">
							<section class="controls px-3 pb-2 mt-2 d-flex justify-content-between">
								<button id="btnStart" class="btn btn-success btn-sm"><i class="fa fa-play"></i> Start</button>
								<button id="btnStop" class="btn btn-danger btn-sm"><i class="fa fa-stop"></i> Stop</button>
								<button id="btnReload" class="btn btn-warning btn-sm"><i class="fa fa-sync-alt"></i> Reload</button>
							</section>
						</div>
					</div>
			</section>

			<section class="terminal-container">
				<aside class="players p-2 border rounded border-success">
					<h6 class="text-uppercase text-muted">Jogadores</h6>
					<div id="playersList" class="d-flex flex-column gap-2">
						<div id="playersLoading" class="loading-spinner text-center">
							<div class="spinner-border text-success spinner-sm" role="status"></div>
							<span class="ms-2">Carregando jogadores...</span>
						</div>
					</div>
				</aside>

				<div class="terminal-wrapper d-flex flex-column flex-grow-1">
					<div class="terminal flex-grow-1" id="terminal">
						<div id="terminalLoading" class="loading-spinner">
							<div class="spinner-border text-success spinner-sm" role="status"></div>
							<span class="ms-2">Carregando histórico...</span>
						</div>

						<!-- Input dentro do terminal -->
						<form id="terminalForm" class="terminal-input d-flex mt-2 position-relative" autocomplete="off">
							<span class="text-muted me-2">></span>
							<div class="input-wrapper w-100">
								<div class="ghost-layer"><span id="ghostText"></span></div>
								<input type="text" id="commandInput" class="form-control form-control-sm" placeholder="Digite um comando...">
								<div class="autocomplete-box"></div>
							</div>
						</form>
					</div>
				</div>
			</section>

		</div>
		<?php include 'footer.php'; ?>
	</main>

	<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
	<script src="<?= PUBLIC_URL ?>/assets/js/utils.js"></script>
	<script src="<?= PUBLIC_URL ?>/assets/js/terminal.js"></script>
	<script src="<?= PUBLIC_URL ?>/assets/js/metrics.js"></script>
	<script src="<?= PUBLIC_URL ?>/assets/js/players.js"></script>
	<script src="<?= PUBLIC_URL ?>/assets/js/controls.js"></script>
	<script src="<?= PUBLIC_URL ?>/assets/js/players-menu.js"></script>

	<script>
		let termES = null;
		let plES = null;
		let metricsChart = null;

		// Não inicializa nada no load.
		// O controls.js já consulta server_status.php e chama iniciarTerminal(),
		// iniciarMetrics() e iniciarPlayers() somente se running === true.

		$(window).on('beforeunload', function() {
			if (termES) termES.close();
			if (plES) plES.close();
		});
	</script>
</body>

</html>