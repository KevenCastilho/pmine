$(function () {
	let currentWorld = null;

	// ============================================================
	// 🔄 BACKUPS
	// ============================================================

	// Abre modal de backups e carrega lista
	$(document).on('click', '.backup-world-btn', function () {
		currentWorld = $(this).data('world');
		$('#backupWorldName').text(currentWorld);
		$('#backupList tbody').empty();

		$.get(BASE_URL + '/app/sse/worlds.php', { action: 'list_backups', world: currentWorld }, function (resp) {
			if (resp.status === 'success') {
				renderBackupList(resp.data);
			} else {
				showToast(resp.message, 'error');
			}
		}, 'json');

		$('#backupModal').modal('show');
	});

	// Renderiza lista de backups na tabela
	function renderBackupList(backups) {
		const $tbody = $('#backupList tbody').empty();
		backups.forEach(b => {
			$tbody.append(`
        <tr data-date="${b.date}">
          <td>${b.name}</td>
          <td>${b.date}</td>
          <td>${b.size}</td>
          <td>
            <button class="btn btn-sm btn-success download-backup-btn" data-file="${b.name}" data-world="${b.world}">
              <i class="fa fa-download"></i>
            </button>
            <button class="btn btn-sm btn-danger delete-backup-btn" data-file="${b.name}" data-world="${b.world}">
              <i class="fa fa-trash"></i>
            </button>
          </td>
        </tr>
      `);
		});
	}

	// Filtro simples por data digitada
	$('#backupFilter').on('input', function () {
		const filterVal = $(this).val();
		$('#backupList tbody tr').each(function () {
			const rowDate = $(this).data('date');
			$(this).toggle(!filterVal || rowDate.startsWith(filterVal));
		});
	});

	// Cria novo backup
	$('#createBackupBtn').on('click', function () {
		$.post(BASE_URL + '/app/sse/worlds.php', { action: 'backup_world', world: currentWorld }, function (resp) {
			showToast(resp.message, resp.status);
			if (resp.status === 'success') {
				$.get(BASE_URL + '/app/sse/worlds.php', { action: 'list_backups', world: currentWorld }, function (resp) {
					if (resp.status === 'success') renderBackupList(resp.data);
				}, 'json');
			}
		}, 'json').fail(() => showToast('Erro ao criar backup.', 'error'));
	});

	// Download de backup
	$(document).on('click', '.download-backup-btn', function () {
		const world = $(this).data('world');
		const file = $(this).data('file');
		window.location = `${BASE_URL}/app/sse/worlds.php?action=download_backup&world=${encodeURIComponent(world)}&file=${encodeURIComponent(file)}`;
	});

	// Exclusão de backup
	$(document).on('click', '.delete-backup-btn', function () {
		const world = $(this).data('world');
		const file = $(this).data('file');
		if (confirm(`Excluir backup "${file}"?`)) {
			$.post(BASE_URL + '/app/sse/worlds.php', { action: 'delete_backup', world, file }, function (resp) {
				showToast(resp.message, resp.status);
				if (resp.status === 'success') {
					$(`#backupList tbody tr:has(td:contains('${file}'))`).remove();
				}
			}, 'json').fail(() => showToast('Erro ao excluir backup.', 'error'));
		}
	});

	// ============================================================
	// 🔍 BUSCA DE MUNDOS
	// ============================================================

	$('#searchWorld').on('input', function () {
		const term = $(this).val().toLowerCase();
		$('#worldsList .card').each(function () {
			const name = $(this).find('.card-header span').text().toLowerCase();
			$(this).parent().toggle(name.includes(term));
		});
	});

	// ============================================================
	// ⬇️ DOWNLOAD DE MUNDO
	// ============================================================

	$('.download-world-btn').on('click', function () {
		const world = $(this).data('world');
		const card = $(this).closest('.card');
		const progressBar = card.find('.progress');
		const progressFill = progressBar.find('.progress-bar');

		showToast(`Gerando ZIP do mundo "${world}" para download...`, 'info');

		const xhr = new XMLHttpRequest();
		xhr.open('GET', `${BASE_URL}/app/sse/worlds.php?action=download_world&world=${encodeURIComponent(world)}`, true);
		xhr.responseType = 'blob';

		progressBar.show();

		xhr.onprogress = function (event) {
			if (event.lengthComputable) {
				const percent = Math.round((event.loaded / event.total) * 100);
				progressFill.css('width', percent + '%').attr('aria-valuenow', percent).text(percent + '%');
			}
		};

		xhr.onload = function () {
			if (xhr.status === 200) {
				showToast(`Download concluído para "${world}"`, 'success');
				const blob = xhr.response;
				const link = document.createElement('a');
				link.href = window.URL.createObjectURL(blob);
				link.download = world + '.zip';
				link.click();
			} else {
				showToast(`Falha ao baixar o mundo "${world}"`, 'error');
			}
			progressBar.hide();
			progressFill.css('width', '0%').text('0%');
		};

		xhr.onerror = function () {
			showToast(`Erro de rede durante o download do mundo "${world}"`, 'error');
			progressBar.hide();
			progressFill.css('width', '0%').text('0%');
		};

		xhr.send();
	});

	// ============================================================
	// ➕ UPLOAD DE DATAPACKS
	// ============================================================

	$('.datapack-btn').on('click', function () {
		currentWorld = $(this).data('world');
		$('#datapackModalLabel').text(`Enviar Datapacks para "${currentWorld}"`);
		$('#uploadList').empty();
	});

	$('#datapackModal').on('hidden.bs.modal', function () {
		currentWorld = null;
		$('#datapackModalLabel').text('Enviar Datapacks');
		$('#uploadList').empty();
	});

	const $dropZone = $('#dropZone');
	const $fileInput = $('#fileInput');
	const $uploadList = $('#uploadList');

	// Eventos drag & drop
	$dropZone.on('click', () => $fileInput.trigger('click'));
	$dropZone.on('dragover', e => { e.preventDefault(); $dropZone.addClass('bg-secondary'); });
	$dropZone.on('dragleave', () => $dropZone.removeClass('bg-secondary'));
	$dropZone.on('drop', e => { e.preventDefault(); $dropZone.removeClass('bg-secondary'); handleFiles(e.originalEvent.dataTransfer.files); });
	$fileInput.on('change', function () { handleFiles(this.files); });

	// Processa arquivos enviados
	function handleFiles(files) {
		$.each(files, function (_, file) {
			if (file.size > 5 * 1024 * 1024 || !file.name.endsWith('.zip')) {
				showToast('Arquivo inválido (ZIP até 5MB)', 'warning');
				return;
			}

			const fileId = 'file-' + Math.random().toString(36).substr(2, 9);
			$uploadList.append(`
        <div class="mb-3">
          <div><i class="fa fa-file-archive text-warning me-2"></i>${file.name}</div>
          <div class="progress mt-1">
            <div class="progress-bar" id="${fileId}" role="progressbar" style="width:0%"></div>
          </div>
        </div>
      `);

			const formData = new FormData();
			formData.append('action', 'upload_datapack');
			formData.append('world', currentWorld);
			formData.append('file', file);

			$.ajax({
				url: BASE_URL + '/app/sse/worlds.php',
				type: 'POST',
				data: formData,
				processData: false,
				contentType: false,
				xhr: function () {
					let xhr = $.ajaxSettings.xhr();
					if (xhr.upload) {
						xhr.upload.addEventListener('progress', function (e) {
							if (e.lengthComputable) {
								let percent = (e.loaded / e.total) * 100;
								$('#' + fileId).css('width', percent + '%');
							}
						}, false);
					}
					return xhr;
				},
				success: function (resp) {
					if (resp.status === 'success') {
						$('#' + fileId).addClass('bg-success');
						showToast(resp.message, 'success');
					} else {
						$('#' + fileId).addClass('bg-danger');
						showToast(resp.message, 'error');
					}
				},
				error: function () {
					$('#' + fileId).addClass('bg-danger');
					showToast('Erro no upload do datapack.', 'error');
				}
			});
		});
	}

	// ============================================================
	// 🗑️ EXCLUSÃO DE MUNDOS
	// ============================================================

	$('.delete-world-btn').on('click', function () {
		const world = $(this).data('world');
		if (confirm(`Tem certeza que deseja excluir o mundo "${world}"?`)) {
			$.post(BASE_URL + '/app/sse/worlds.php', { action: 'delete_world', world }, function (resp) {
				showToast(resp.message, resp.status);
				if (resp.status === 'success') {
					location.reload(); // recarrega lista após exclusão
				}
			}, 'json').fail(() => showToast('Erro ao excluir mundo.', 'error'));
		}
	});

	// ============================================================
	// 🎯 FILTRO DE BACKUPS (DATA + HORA)
	// ============================================================

	function applyBackupFilters() {
		const dateVal = $('#filterDate').val(); // formato YYYY-MM-DD
		const timeVal = $('#filterTime').val(); // formato HH:MM

		$('#backupList tbody tr').each(function () {
			const rowDate = String($(this).data('date')); // ex: "09-dez-2025 05:37"
			let match = true;

			if (dateVal) {
				const [year, month, day] = dateVal.split('-');
				const meses = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
				const mesStr = meses[parseInt(month, 10) - 1];
				const datePattern = `${day.padStart(2, '0')}-${mesStr}-${year}`;
				if (!rowDate.includes(datePattern)) match = false;
			}

			if (timeVal && !rowDate.includes(timeVal)) {
				match = false;
			}

			$(this).toggle(match);
		});
	}

	// Dispara filtro ao alterar qualquer campo
	$('#filterDate, #filterTime').on('input change', applyBackupFilters);

}); // fim do $(function)