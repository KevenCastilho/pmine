
// Executa comandos
$(document).on('click', '.action', function () {
	const cmd = $(this).data('cmd');
	$.post(BASE_URL + '/app/sse/command.php', {
		command: cmd
	}, function (res) {
		alert(res);
	});
});

// Interpreta switches como Sim/Não
$(document).on('change', '.form-check-input', function () {
	if (!this.checked) $(this).val('');
	else $(this).val('yes');
});

// Tooltips + Mojang lookup
function initTooltips(scope) {
	const $scope = scope ? $(scope) : $(document);
	$scope.find('[data-bs-toggle="tooltip"]').each(function () {
		new bootstrap.Tooltip(this);
	});

	$scope.find('.uuid-tooltip').off('mouseenter').on('mouseenter', function () {
		const el = $(this);
		const uuid = el.data('uuid');
		const nickname = el.data('nickname');

		if (el.data('mojang-checked')) return;

		$.post(BASE_URL + '/app/sse/mojang_lookup.php', {
			uuid,
			nickname
		}, function (res) {
			let title;
			if (res.status === 'ok') {
				title = res.source === 'mojang' ?
					res.name + " (Mojang)" :
					res.source === 'nickname' ?
						res.name + " (Nick existe, UUID falso)" :
						res.name;
			} else {
				title = res.message || "Conta inválida";
			}

			el.attr('title', title);
			let tooltip = bootstrap.Tooltip.getInstance(el[0]);
			if (!tooltip) tooltip = new bootstrap.Tooltip(el[0]);
			tooltip.setContent({
				'.tooltip-inner': title
			});
			el.data('mojang-checked', true);
		}, 'json');
	});
}

// Coleta filtros compactos
function collectFilters($filters) {
	return {
		nickname: $filters.find('.filter-nickname').val() || '',
		first_date: $filters.find('.filter-first-date').val() || '',
		first_time: $filters.find('.filter-first-time').val() || '',
		last_date: $filters.find('.filter-last-date').val() || '',
		last_time: $filters.find('.filter-last-time').val() || '',
		banned: $filters.find('.filter-banned').val() || '',
		whitelist: $filters.find('.filter-whitelist').val() || '',
		blacklist: $filters.find('.filter-blacklist').val() || ''
	};
}

// Carrega página via AJAX por mundo (mantém filtros)
function loadWorldPage(world, page, filters = {}) {
	$.get(BASE_URL + '/app/sse/accounts_list.php', {
		world,
		page,
		...filters
	}, function (resp) {
		const worldId = world.replace(/[^a-zA-Z0-9_-]/g, '_');
		$('#players-table-' + worldId).html(resp.htmlRows);
		$('#pagination-' + worldId).html(resp.paginationHtml);
		initTooltips('#players-table-' + worldId);
	}, 'json');
}

// Debounce para não spammar requisições enquanto digita
function debounce(fn, delay = 250) {
	let t;
	return function (...args) {
		clearTimeout(t);
		t = setTimeout(() => fn.apply(this, args), delay);
	};
}

const applyFiltersDebounced = debounce(function ($filters) {
	const world = $filters.data('world');
	const filters = collectFilters($filters);
	loadWorldPage(world, 1, filters);
}, 250);

// Inicializa todos os mundos na página 1
$(function () {
	$('[id^="players-table-"]').each(function () {
		const world = $(this).data('world'); // nome real da pasta
		const $filters = $('.filters[data-world="' + world + '"]');
		const filters = collectFilters($filters);
		loadWorldPage(world, 1, filters);
	});

	// Reatividade dos filtros: input/select
	$(document).on('input change', '.filters input, .filters select', function () {
		const $filters = $(this).closest('.filters');
		applyFiltersDebounced($filters);
	});

	// Limpar filtros
	$(document).on('click', '.reset-filters', function () {
		const $filters = $(this).closest('.filters');
		$filters.find('input').val('');
		$filters.find('select').val('');
		const world = $filters.data('world');
		const filters = collectFilters($filters);
		loadWorldPage(world, 1, filters);
	});

	// Paginação por mundo mantém filtros ativos
	$(document).on('click', '.page-btn', function () {
		const world = $(this).data('world');
		const page = $(this).data('page');
		const $filters = $('.filters[data-world="' + world + '"]');
		const filters = collectFilters($filters);
		loadWorldPage(world, page, filters);
	});
});