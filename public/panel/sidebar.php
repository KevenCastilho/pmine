<?php
// Pega o arquivo atual da URL
$current = basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Função para marcar ativo
function active($file) {
	global $current;
	return $current === $file ? 'active' : '';
}
?>
<script>
	document.addEventListener('DOMContentLoaded', function() {
		const btn = document.getElementById('toggleSidebar');
		const sb = document.getElementById('sidebar');
		if (btn && sb) {
			btn.addEventListener('click', function() {
				sb.classList.toggle('collapsed');
			});
		}
	});
</script>
<aside class="sidebar" id="sidebar">
	<div class="brand">
		<i class="fa fa-cubes fa-lg brand-icon"></i>
		<span class="brand-text">Meu Projeto</span>
		<button class="btn btn-sm btn-secondary ms-auto" id="toggleSidebar" style="padding-left: 5px;">
			<i class="fa fa-bars"></i>
			<!-- Ícone do projeto reaproveitado quando colapsado -->
			<i class="fa fa-cubes fa-lg project-icon d-none"></i>
		</button>
	</div>
	<nav class="menu">
		<a href="<?= PUBLIC_URL ?>/panel/index.php" class="<?= active('index.php') ?>"><i class="fa fa-terminal"></i><span class="text">Console</span></a>
		<a href="<?= PUBLIC_URL ?>/panel/worlds.php" class="<?= active('worlds.php') ?>"><i class="fa fa-globe"></i><span class="text">Mundos</span></a>
		<a href="<?= PUBLIC_URL ?>/panel/map.php" class="<?= active('map.php') ?>"><i class="fa fa-map"></i><span class="text">Mapa</span></a>
		<a href="<?= PUBLIC_URL ?>/panel/accounts.php" class="<?= active('accounts.php') ?>"><i class="fa fa-users"></i><span class="text">Contas</span></a>
		<a href="<?= PUBLIC_URL ?>/panel/mods.php" class="<?= active('mods.php') ?>"><i class="fa fa-puzzle-piece"></i><span class="text">Mods</span></a>
		<a href="<?= PUBLIC_URL ?>/panel/tools.php" class="<?= active('tools.php') ?>"><i class="fa fa-tools"></i><span class="text">Ferramentas</span></a>
		<a href="<?= PUBLIC_URL ?>/panel/audit.php" class="<?= active('audit.php') ?>"><i class="fa fa-clipboard-list"></i><span class="text">Auditoria</span></a>
		<a href="<?= PUBLIC_URL ?>/panel/cfg.php" class="<?= active('cfg.php') ?>"><i class="fa fa-cog"></i><span class="text">Configurações</span></a>
	</nav>
</aside>