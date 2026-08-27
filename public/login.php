<?php
// Página de login do painel
require_once __DIR__ . '/../app/config.php';
session_start();

// Se já estiver logado, redireciona
if (isset($_SESSION['uid'])) {
	header('Location: panel/index.php');
	exit;
}
?>
<!doctype html>
<html lang="pt-br">

<head>
	<meta charset="utf-8">
	<title>Login - Painel Minecraft</title>
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/base.css">
</head>

<body class="d-flex align-items-center justify-content-center" style="min-height:100vh;">

	<div class="card shadow-lg" style="max-width: 400px; width:100%;">
		<div class="card-header text-center bg-success text-white">
			<i class="fa fa-cubes me-2"></i>Painel Minecraft
		</div>
		<div class="card-body">
			<form id="loginForm">
				<div class="mb-3">
					<label class="form-label">Usuário</label>
					<input type="text" name="username" class="form-control" required autocomplete="username">
				</div>
				<div class="mb-3">
					<label class="form-label">Senha</label>
					<input type="password" name="password" class="form-control" required autocomplete="current-password">
				</div>
				<button type="submit" class="btn btn-success w-100">
					<i class="fa fa-sign-in-alt me-2"></i> Entrar
				</button>
			</form>
			<div id="error" class="text-danger mt-3"></div>
			<div class="mt-3 text-center">
				<a href="<?= PUBLIC_URL ?>/recover.php" class="text-decoration-none">Esqueceu a senha?</a>
			</div>
		</div>
	</div>

	<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
	<script>
		$('#loginForm').on('submit', function(e) {
			e.preventDefault();
			const data = {
				action: 'login',
				username: $('input[name="username"]').val(),
				password: $('input[name="password"]').val()
			};
			$.post('<?= BASE_URL ?>/app/auth.php', data)
				.done(res => {
					if (res.ok) {
						window.location.href = res.redirect;
					} else {
						$('#error').text(res.error || 'Erro ao autenticar');
					}
				})
				.fail(() => $('#error').text('Falha na comunicação com o servidor'));
		});
	</script>
</body>

</html>