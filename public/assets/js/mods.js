$(function () {

	// ============================================================
	// 🔄 TOGGLE MOD (Ativar/Inativar)
	// ============================================================
	$(document).on('change', '.mod-switch', function () {
		const file = $(this).data('file');
		const active = $(this).is(':checked');

		$.post(BASE_URL + '/app/sse/mod_toggle.php', { file, active }, function (res) {
			showToast(res.message || res, res.status || 'info');
			location.reload();
		}, 'json').fail(() => showToast('Erro ao alternar mod.', 'error'));
	});

	// ============================================================
	// 🗑️ EXCLUIR MOD
	// ============================================================
	$(document).on('click', '.delete-mod', function () {
		if (!confirm("Tem certeza que deseja excluir este mod?")) return;

		const file = $(this).data('file');

		$.post(BASE_URL + '/app/sse/mod_delete.php', { file }, function (res) {
			showToast(res.message || res, res.status || 'info');
			location.reload();
		}, 'json').fail(() => showToast('Erro ao excluir mod.', 'error'));
	});

	// ============================================================
	// ✏️ EDITOR MONACO (Configurações de Mods)
	// ============================================================
	let editorInstance = null;
	let currentPath = null;

	// Instâncias dos modais Bootstrap
	const chooseConfigModal = new bootstrap.Modal(document.getElementById('chooseConfigModal'));
	const editModal = new bootstrap.Modal(document.getElementById('editModal'));

	// Clique no lápis → buscar configs do mod
	$(document).on('click', '.edit-mod', function () {
		const mod = $(this).data('mod');

		$.post(BASE_URL + '/app/sse/mod_config_lookup.php', { mod }, function (res) {
			if (res.status !== 'ok') {
				showToast(res.message, 'error');
				return;
			}

			const items = res.items;
			if (items.length === 1) {
				openEditor(items[0].path, items[0].ext);
			} else {
				const list = $('#configList').empty();
				items.forEach(it => {
					const li = $(`
            <li class="list-group-item d-flex justify-content-between align-items-center" style="cursor:pointer">
              <span>
                <strong>${it.name}</strong>
                <small class="text-muted"> — ${it.dir ? it.dir : '.'}</small>
              </span>
              <span class="badge bg-secondary">${it.ext.toUpperCase()}</span>
            </li>
          `);
					li.on('click', function () {
						chooseConfigModal.hide();
						openEditor(it.path, it.ext);
					});
					list.append(li);
				});
				chooseConfigModal.show();
			}
		}, 'json').fail(() => showToast('Erro ao buscar configs do mod.', 'error'));
	});

	// Abre editor Monaco com arquivo selecionado
	function openEditor(path, ext) {
		currentPath = path;

		$.post(BASE_URL + '/app/sse/mod_edit.php', { action: 'load', path: currentPath }, function (res) {
			if (res.status !== 'ok') {
				showToast(res.message, 'error');
				return;
			}

			$('#currentPath').text('/config/' + currentPath);
			editModal.show();

			require(['vs/editor/editor.main'], function () {
				if (editorInstance) editorInstance.dispose();

				editorInstance = monaco.editor.create(document.getElementById('editor'), {
					value: res.content,
					language: detectLanguage(res.ext, res.content),
					theme: 'vs-dark',
					automaticLayout: true
				});
			});
		}, 'json').fail(() => showToast('Erro ao carregar arquivo de configuração.', 'error'));
	}

	// Salvar alterações no arquivo
	$('#saveConfig').on('click', function () {
		const content = editorInstance ? editorInstance.getValue() : '';

		$.post(BASE_URL + '/app/sse/mod_edit.php', { action: 'save', path: currentPath, content }, function (res) {
			showToast(res.message, res.status);
			if (res.status === 'ok') editModal.hide();
		}, 'json').fail(() => showToast('Erro ao salvar configuração.', 'error'));
	});

	// ============================================================
	// 🌐 DETECTAR LINGUAGEM (Monaco)
	// ============================================================
	function detectLanguage(ext, content = "") {
		switch (ext.toLowerCase()) {
			case 'json':
			case 'json5':
				return 'json';
			case 'yaml':
			case 'yml':
				return 'yaml';
			case 'xml':
				return 'xml';
			case 'js':
				return 'javascript';
			case 'toml':
			case 'cfg':
			case 'properties':
				return 'ini';
			case 'txt':
				if (/^\s*\w+\s*=\s*.+$/m.test(content)) return 'ini';
				if (/^\s*\{.*\}\s*$/s.test(content)) return 'json';
				if (/^\s*<\?xml/.test(content)) return 'xml';
				if (/^\s*\w+:\s*.+$/m.test(content)) return 'yaml';
				return 'plaintext';
			default:
				return 'plaintext';
		}
	}

}); // fim do $(function)