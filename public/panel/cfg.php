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

	<!-- Bootstrap & FontAwesome -->
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">

	<!-- CSS Modular -->
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/base.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/sidebar.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/ui.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/terminal.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/players.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/players-menu.css">

	<!-- CSS exclusivo da página (antes inline; agora isolado) -->
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/cfg.css">
</head>

<body>
	<?php include 'sidebar.php'; ?>

	<main class="content">
		<?php include 'header.php'; ?>

		<!-- Menu lateral -->
		<div class="row">
			<div class="col-2">
				<div class="menu-container p-3">
					<div id="fileTree" class="list-group">
						<div class="text-center p-5">
							<div class="spinner-border text-primary" role="status">
								<span class="visually-hidden">Carregando...</span>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="col-10">
				<!-- Área do editor -->
				<div class="editor-container" id="editorArea">
					<div class="alert alert-info" role="alert">
						Selecione um arquivo de configuração no menu à esquerda para editá-lo.
					</div>
				</div>
			</div>
		</div>

		<div id="toastContainer"></div>

		<?php include 'footer.php'; ?>
	</main>

	<!-- JS Básico -->
	<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
	<script src="<?= PUBLIC_URL ?>/assets/js/utils.js"></script>

	<!-- JS da página -->
	<script src="<?= PUBLIC_URL ?>/assets/js/cfg.js"></script>
</body>

</html>