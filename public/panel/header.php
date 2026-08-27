<?php
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<script>
	const BASE_URL = "<?= BASE_URL ?>";
	const PUBLIC_URL = "<?= PUBLIC_URL ?>";
</script>
<nav class="navbar navbar-dark bg-dark">
	<div class="container-fluid">
		<span class="navbar-brand mb-0 h1">Painel Minecraft</span>
		<div class="d-flex align-items-center gap-3">
			<div class="dropdown">
				<a class="d-flex align-items-center text-decoration-none text-light dropdown-toggle" href="#" id="userDropdown" data-bs-toggle="dropdown">
					<img src="<?php echo PUBLIC_URL . htmlspecialchars($_SESSION['avatar_url'] ?? '/public/assets/images/default.png'); ?>" class="avatar me-2" alt="">
					<span><?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?></span>
				</a>
				<ul class="dropdown-menu dropdown-menu-end">
					<li><a class="dropdown-item" href="<?= PUBLIC_URL ?>/panel/profile.php">Editar perfil</a></li>
					<li>
						<hr class="dropdown-divider">
					</li>
					<li><a class="dropdown-item" href="<?= PUBLIC_URL ?>/logout.php">Deslogar</a></li>
				</ul>
			</div>
		</div>
	</div>
</nav>