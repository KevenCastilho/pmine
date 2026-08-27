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
		<iframe src="http://localhost:8123/?worldname=world&mapname=surface&zoom=7&x=598&y=64&z=877&nogui=true&fullscreen=true&showworldborder=true&showspawn=true" style="width: 100%; height: 93vh; border: none;"></iframe>
		<?php include 'footer.php'; ?>
	</main>

	<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
	<script src="<?= PUBLIC_URL ?>/assets/js/utils.js"></script>
</body>

</html>