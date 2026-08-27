$(document).ready(function () {

	// =====================================================================
	// 1 — Carregar árvore de arquivos
	// =====================================================================

	$.get(BASE_URL + '/app/sse/file_tree.php', function (data) {
		$('#fileTree').html(data);
	}).fail(function () {
		$('#fileTree').html('<div class="alert alert-danger">Erro ao carregar a árvore de arquivos.</div>');
	});


	// =====================================================================
	// 2 — Interação do menu (delegada)
	// =====================================================================

	$('#fileTree').on('click', '.list-group-item', function (e) {
		e.preventDefault();

		const $item = $(this);
		const isFolder = $item.hasClass('folder-item');
		const isFile = $item.hasClass('file-item');
		const path = $item.data('path');

		// Gerencia seleção
		$('#fileTree .list-group-item').removeClass('active');
		$item.addClass('active');

		// ------------------------------------------------------------
		// Pastas (collapse)
		// ------------------------------------------------------------
		if (isFolder) {
			const target = $item.data('bs-target');
			const $collapse = $(target);

			// Toggle de collapse
			$collapse.collapse('toggle');
		}

		// ------------------------------------------------------------
		// Arquivos (abre editor)
		// ------------------------------------------------------------
		if (isFile) {
			// Atualiza ícones
			$('#fileTree .file-icon')
				.removeClass('fa-file-code')
				.addClass('fa-file-alt');

			$item.find('.file-icon')
				.removeClass('fa-file-alt')
				.addClass('fa-file-code');

			// Marca todos os pais como ativos
			$item.parents('.collapse').each(function () {
				const parentId = $(this).attr('id');
				$(`[data-bs-target="#${parentId}"]`).addClass('active');
			});

			// Carrega editor
			$('#editorArea').html(`
				<div class="text-center p-5">
					<div class="spinner-border text-primary" role="status"></div>
				</div>
			`);

			$.get(BASE_URL + '/app/sse/file_editor.php', {
				action: 'load',
				path: path
			}, function (data) {
				$('#editorArea').html(data);
			}).fail(function () {
				$('#editorArea').html('<div class="alert alert-danger">Erro ao carregar o editor.</div>');
			});
		}
	});


	// =====================================================================
	// 3 — Hover (delegado)
	// =====================================================================

	$('#fileTree')
		.on('mouseenter', '.list-group-item', function () {
			if (!$(this).hasClass('active')) {
				$(this).addClass('bg-secondary');
			}
		})
		.on('mouseleave', '.list-group-item', function () {
			if (!$(this).hasClass('active')) {
				$(this).removeClass('bg-secondary');
			}
		});


	// =====================================================================
	// 4 — Formulário de salvamento (delegado)
	// =====================================================================

	$('#editorArea').on('submit', '#configForm', function (e) {
		e.preventDefault();

		const $form = $(this);
		const filePath = $form.data('path');

		const formData = $form.serializeArray();
		formData.push({ name: 'action', value: 'save' });
		formData.push({ name: 'path', value: filePath });

		$.ajax({
			url: BASE_URL + '/app/sse/file_editor.php',
			method: 'POST',
			data: formData,
			dataType: 'json',
			beforeSend: function () {
				$form.find('button[type="submit"]')
					.prop('disabled', true)
					.text('Salvando...');
			},
			success: function (response) {
				showToast(response.message, response.success ? 'success' : 'error');
			},
			error: function () {
				showToast('Erro ao salvar o arquivo.', 'error');
			},
			complete: function () {
				$form.find('button[type="submit"]')
					.prop('disabled', false)
					.text('Salvar Alterações');
			}
		});
	});


	// =====================================================================
	// 5 — Controle dos ícones ao abrir/fechar collapse
	// =====================================================================

	$(document).on('show.bs.collapse', '.collapse', function () {
		const id = $(this).attr('id');
		$(`[data-bs-target="#${id}"] .folder-icon`)
			.removeClass('fa-folder')
			.addClass('fa-folder-open');
	});

	$(document).on('hide.bs.collapse', '.collapse', function () {
		const id = $(this).attr('id');
		$(`[data-bs-target="#${id}"] .folder-icon`)
			.removeClass('fa-folder-open')
			.addClass('fa-folder');
	});
	(function () {
		// Seletores: ajusta conforme seu HTML
		const row = document.querySelector('.row');
		if (!row) return;

		// encontra a primeira coluna (sidebar) e a segunda (editor)
		// assumimos estrutura: <div class="row"> <div class="col-?">sidebar</div> <div class="col-?">editor</div> </div>
		const cols = row.querySelectorAll(':scope > div[class*="col-"]');
		if (!cols || cols.length < 2) return;

		const sidebarCol = cols[0];
		const mainCol = cols[1];
		const tree = document.getElementById('fileTree');
		if (!tree) return;

		let currentSidebar = [...sidebarCol.classList].find(c => c.startsWith('col-') && c.split('-').length === 2);
		if (!currentSidebar) {
			// fallback
			currentSidebar = 'col-2';
			sidebarCol.classList.add(currentSidebar);
		}
		let currentCol = parseInt(currentSidebar.split('-')[1], 10);

		const minCol = 2;
		const maxCol = 6;

		// helper: remove any col-N classes
		function setCol(el, n) {
			// remove existing col-* (simple filter)
			el.classList.forEach(c => {
				if (/^col-\d+$/.test(c)) el.classList.remove(c);
			});
			el.classList.add('col-' + n);
		}

		function adjustSidebar() {
			// Measures consider content width vs column width
			const contentWidth = tree.scrollWidth; // largura necessária sem quebra
			const containerWidth = sidebarCol.clientWidth; // largura atual disponível

			// expandar
			if (contentWidth > containerWidth - 16 && currentCol < maxCol) {
				const next = currentCol + 1;
				const nextMain = 12 - next;
				setCol(sidebarCol, next);
				setCol(mainCol, nextMain);
				currentCol = next;
				return;
			}

			// encolher
			if (contentWidth < containerWidth - 80 && currentCol > minCol) {
				const next = currentCol - 1;
				const nextMain = 12 - next;
				setCol(sidebarCol, next);
				setCol(mainCol, nextMain);
				currentCol = next;
				return;
			}
		}

		// observar alterações na árvore e cliques que mudam conteúdo
		const observer = new MutationObserver(() => {
			// pequeno debounce
			requestAnimationFrame(adjustSidebar);
		});
		observer.observe(tree, { childList: true, subtree: true, attributes: true, characterData: true });

		// quando houver clique (expande/colapsa) — rodar depois do toggle
		tree.addEventListener('click', () => setTimeout(() => requestAnimationFrame(adjustSidebar), 60));

		// ajustar ao redimensionar janela
		window.addEventListener('resize', () => {
			// recalcula a partir de largura atual do conteúdo
			requestAnimationFrame(adjustSidebar);
		});

		// inicial
		requestAnimationFrame(adjustSidebar);

	})();

});
