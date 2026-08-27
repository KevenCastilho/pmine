<?php
require_once __DIR__ . '/../../app/config.php';
session_start();
if (!isset($_SESSION['uid'])) {
	header('Location: ' . BASE_URL . '/public/login.php');
	exit;
}

// Consulta dados reais do usuário
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$stmt = $conn->prepare("SELECT username, email, avatar_url FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['uid']);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();
$stmt->close();
$conn->close();
?>
<!doctype html>
<html lang="pt-br">

<head>
	<meta charset="utf-8">
	<title>Editar Perfil - Minecraft</title>
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/base.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/sidebar.css">
	<link rel="stylesheet" href="<?= PUBLIC_URL ?>/assets/css/ui.css">
</head>

<body>
	<?php include 'sidebar.php'; ?>
	<main class="content">
		<?php include 'header.php'; ?>

		<div class="content-body p-4">
			<h3 class="mb-4">Editar Perfil</h3>

			<form id="formEditarPerfil" enctype="multipart/form-data">
				<div class="row g-4">
					<div class="col-md-6">
						<label for="username" class="form-label">Nome de usuário</label>
						<input type="text" class="form-control" id="username" name="username"
							value="<?= htmlspecialchars($usuario['username']) ?>">
					</div>

					<div class="col-md-6">
						<label for="email" class="form-label">Email</label>
						<input type="email" class="form-control" id="email" name="email"
							value="<?= htmlspecialchars($usuario['email']) ?>">
					</div>

					<div class="col-md-6">
						<label for="senha" class="form-label">Nova Senha</label>
						<input type="password" class="form-control" id="senha" name="senha" placeholder="••••••••">
					</div>

					<div class="col-md-6">
						<label for="avatar" class="form-label">Avatar</label>
						<input type="file" class="form-control" id="avatar" name="avatar" accept="image/*">
						<img src="<?= PUBLIC_URL . $usuario['avatar_url'] ?: (PUBLIC_URL . '/assets/images/default.png') ?>"
							alt="Avatar atual" class="mt-2 rounded-circle"
							style="width:64px;height:64px;object-fit:cover;">
					</div>
				</div>

				<div class="mt-4">
					<button type="submit" class="btn btn-success"><i class="fa fa-save"></i> Salvar Alterações</button>
					<a href="index.php" class="btn btn-secondary ms-2">Cancelar</a>
				</div>
			</form>
		</div>

		<?php include 'footer.php'; ?>
	</main>

	<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
	<script src="<?= PUBLIC_URL ?>/assets/js/profile.js"></script>
</body>

</html>