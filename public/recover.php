<?php
require_once __DIR__ . '/../app/config.php';
session_start();

// Se já estiver logado, redireciona
if (isset($_SESSION['uid'])) {
	header('Location: /public/panel/index.php');
	exit;
}
?>
<!doctype html>
<html lang="pt-br">

<head>
	<meta charset="utf-8">
	<title>Recuperar Conta - Painel Minecraft</title>
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/base.css">
</head>

<body class="d-flex align-items-center justify-content-center" style="min-height:100vh;">

	<div class="card shadow-lg" style="max-width: 400px; width:100%;">
		<div class="card-header text-center bg-success text-white">
			<i class="fa fa-key me-2"></i> Recuperar Conta
		</div>
		<div class="card-body">
			<form id="recoverForm">
				<div class="mb-3">
					<label class="form-label">Email cadastrado</label>
					<input type="email" name="email" class="form-control" required autocomplete="email">
				</div>
				<button type="submit" class="btn btn-success w-100">
					<i class="fa fa-paper-plane me-2"></i> Enviar instruções
				</button>
			</form>
			<div id="msg" class="mt-3"></div>
			<div class="mt-3 text-center">
				<a href="/public/login.php" class="text-decoration-none">Voltar ao login</a>
			</div>
		</div>
	</div>

	<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
	<script>
		const BASE_URL = "<?= BASE_URL ?>";
		const PUBLIC_URL = "<?= PUBLIC_URL ?>";
		$('#recoverForm').on('submit', function(e) {
			e.preventDefault();
			const data = {
				action: 'recover',
				email: $('input[name="email"]').val()
			};
			$.post(BASE_URL + '/app/auth.php', data)
				.done(res => {
					if (res.ok) {
						$('#msg').html('<div class="alert alert-success">Verifique seu email para redefinir a senha.</div>');
					} else {
						$('#msg').html('<div class="alert alert-danger">' + (res.error || 'Erro ao processar') + '</div>');
					}
				})
				.fail(() => $('#msg').html('<div class="alert alert-danger">Falha na comunicação com o servidor</div>'));
		});
	</script>
</body>

</html>