<?php
require_once __DIR__ . '/../app/config.php';
session_start();

// Se não estiver logado, volta para login
if (!isset($_SESSION['uid'])) {
	header('Location: /public/login.php');
	exit;
}
?>
<!doctype html>
<html lang="pt-br">

<head>
	<meta charset="utf-8">
	<title>Logout - Painel Minecraft</title>
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
	<link rel="stylesheet" href="/public/assets/css/base.css">
</head>

<body class="d-flex align-items-center justify-content-center" style="min-height:100vh;">

	<div class="card shadow-lg" style="max-width: 400px; width:100%;">
		<div class="card-header text-center bg-success text-white">
			<i class="fa fa-sign-out-alt me-2"></i> Logout
		</div>
		<div class="card-body text-center">
			<p>Deseja realmente sair do painel?</p>
			<button id="logoutBtn" class="btn btn-danger w-100">
				<i class="fa fa-door-open me-2"></i> Sair
			</button>
			<div class="mt-3">
				<a href="/public/panel/index.php" class="btn btn-secondary w-100">
					<i class="fa fa-arrow-left me-2"></i> Voltar ao painel
				</a>
			</div>
		</div>
	</div>

	<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
	<script>
		$('#logoutBtn').on('click', function() {
			$.post('/app/auth.php', {
					action: 'logout'
				})
				.done(res => {
					if (res.ok) {
						window.location.href = res.redirect;
					} else {
						alert(res.error || 'Erro ao sair');
					}
				})
				.fail(() => alert('Falha na comunicação com o servidor'));
		});
	</script>
</body>

</html>