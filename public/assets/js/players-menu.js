// ===== PLAYERS MENU (isolado) =====
(function () {
	let EFFECTS_LIST = null; // cache da lista de efeitos (mods + vanilla)

	function fetchEffectsList() {
		return new Promise((resolve) => {
			if (Array.isArray(EFFECTS_LIST)) return resolve(EFFECTS_LIST);
			$.getJSON(BASE_URL + '/app/sse/effects.php')
				.done((res) => {
					EFFECTS_LIST = Array.isArray(res.effects) ? res.effects : [];
					resolve(EFFECTS_LIST);
				})
				.fail(() => {
					EFFECTS_LIST = [];
					resolve(EFFECTS_LIST);
				});
		});
	}

	function sendCommand(cmd, onSuccess) {
		$.ajax({
			url: BASE_URL + '/app/sse/command.php',
			method: 'POST',
			data: { command: cmd },
			success: function (output) {
				if (typeof appendLogLine === 'function') appendLogLine('[Painel] ' + output);
				if (onSuccess) onSuccess(output);
			},
			error: function () {
				if (typeof appendLogLine === 'function') appendLogLine('[Painel] Erro ao enviar comando.');
			}
		});
	}

	function buildTeleportPlayerItems(container, currentPlayer, onlineNames) {
		container.innerHTML = '';
		onlineNames
			.filter(n => n && n !== currentPlayer)
			.forEach(n => {
				const a = document.createElement('a');
				a.className = 'list-group-item list-group-item-action';
				a.href = '#';
				a.dataset.action = 'tp_player';
				a.dataset.player = currentPlayer;
				a.dataset.target = n;
				a.innerHTML = `<i class="fa-solid fa-user"></i> ${n}`;
				container.appendChild(a);
			});
		if (!container.children.length) {
			container.innerHTML = `<div class="menu-empty">Sem outros jogadores online</div>`;
		}
	}

	function buildEffectAddItems(container, player) {
		container.innerHTML = '<div class="menu-empty">Carregando efeitos…</div>';
		fetchEffectsList().then(list => {
			container.innerHTML = '';
			if (!list.length) {
				container.innerHTML = '<div class="menu-empty">Nenhum efeito listado</div>';
				return;
			}
			list.forEach(effect => {
				const a = document.createElement('a');
				a.className = 'list-group-item list-group-item-action';
				a.href = '#';
				a.dataset.action = 'effect_add';
				a.dataset.player = player;
				a.dataset.effect = effect;
				a.innerHTML = `<i class="fa-solid fa-wand-magic-sparkles"></i> ${effect}`;
				container.appendChild(a);
			});
		});
	}

	function buildEffectRemoveItems(container, player, effects) {
		container.innerHTML = '';
		effects.forEach(effect => {
			const a = document.createElement('a');
			a.className = 'list-group-item list-group-item-action';
			a.href = '#';
			a.dataset.action = 'effect_remove';
			a.dataset.player = player;
			a.dataset.effect = effect;
			a.innerHTML = `<i class="fa-solid fa-circle-xmark"></i> ${effect}`;
			container.appendChild(a);
		});
		if (!container.children.length) {
			container.innerHTML = `<div class="menu-empty">Sem efeitos ativos</div>`;
		}
	}

	function handleActionClick(e) {
		const el = e.target.closest('.list-group-item');
		if (!el) return;

		const action = el.dataset.action;
		const player = el.dataset.player;
		if (!action || !player) return;

		e.preventDefault();
		const menu = el.closest('.dropdown-menu');

		switch (action) {
			// Vida
			case 'revive':
				sendCommand(`effect give ${player} minecraft:instant_health 1 255 true`);
				break;
			case 'kill':
				sendCommand(`kill ${player}`);
				break;

			// TP
			case 'tp_spawn':
				sendCommand(`tp ${player} ~ ~ ~`);
				break;
			case 'tp_bed':
				sendCommand(`tell ${player} Teleporte para cama não configurado`);
				break;
			case 'tp_player': {
				const target = el.dataset.target;
				if (target) sendCommand(`tp ${player} ${target}`);
				break;
			}

			// Efeitos
			case 'effect_add': {
				const effect = el.dataset.effect;
				if (effect) sendCommand(`effect give ${player} ${effect} 60 0 true`);
				break;
			}
			case 'effect_remove': {
				const effect = el.dataset.effect;
				if (effect) sendCommand(`effect clear ${player} ${effect}`, () => {
					// Otimista: remove da lista imediatamente
					el.remove();
					const container = menu.querySelector(`#submenu-effect-remove-${CSS.escape(player)}-list`);
					if (container && !container.children.length) {
						container.innerHTML = '<div class="menu-empty">Sem efeitos ativos</div>';
					}
				});
				break;
			}

			// Gamemode
			case 'gm_survival':
				sendCommand(`gamemode survival ${player}`);
				break;
			case 'gm_adventure':
				sendCommand(`gamemode adventure ${player}`);
				break;
			case 'gm_spectator':
				sendCommand(`gamemode spectator ${player}`);
				break;
			case 'gm_creative':
				sendCommand(`gamemode creative ${player}`);
				break;

			// Operador (otimista)
			case 'promote':
				sendCommand(`op ${player}`, () => {
					const add = menu.querySelector('[data-action="promote"]');
					const rem = menu.querySelector('[data-action="demote"]');
					if (add) add.style.display = 'none';
					if (rem) rem.style.display = '';
				});
				break;
			case 'demote':
				sendCommand(`deop ${player}`, () => {
					const add = menu.querySelector('[data-action="promote"]');
					const rem = menu.querySelector('[data-action="demote"]');
					if (add) add.style.display = '';
					if (rem) rem.style.display = 'none';
				});
				break;

			// Kick
			case 'kick':
				sendCommand(`kick ${player} Motivo: violação de regras`);
				break;

			// Ban/Unban (otimista para visibilidade)
			case 'ban_temp':
				sendCommand(`ban ${player} Ban temporário`);
				break;
			case 'ban_ip':
				sendCommand(`ban-ip ${player} Ban por IP`);
				break;
			case 'unban':
				sendCommand(`pardon ${player}`, () => {
					const unban = menu.querySelector('[data-action="unban"]');
					const unbanIp = menu.querySelector('[data-action="unban_ip"]');
					if (unban) unban.style.display = 'none';
					if (unbanIp) unbanIp.style.display = 'none';
				});
				break;
			case 'unban_ip':
				// Placeholder (precisa do IP); apenas feedback visual
				sendCommand(`tell ${player} Desbanir IP requer IP mapeado`, () => {
					const unbanIp = menu.querySelector('[data-action="unban_ip"]');
					if (unbanIp) unbanIp.style.display = 'none';
				});
				break;

			// Whitelist (otimista)
			case 'whitelist_add':
				sendCommand(`whitelist add ${player}`, () => {
					const add = menu.querySelector('[data-action="whitelist_add"]');
					const rem = menu.querySelector('[data-action="whitelist_remove"]');
					if (add) add.style.display = 'none';
					if (rem) rem.style.display = '';
				});
				break;
			case 'whitelist_remove':
				sendCommand(`whitelist remove ${player}`, () => {
					const add = menu.querySelector('[data-action="whitelist_add"]');
					const rem = menu.querySelector('[data-action="whitelist_remove"]');
					if (add) add.style.display = '';
					if (rem) rem.style.display = 'none';
				});
				break;

			// Blacklist (otimista)
			case 'blacklist_add':
				$.ajax({
					url: BASE_URL + '/app/sse/blacklist.php',
					method: 'POST',
					data: { action: 'add', player },
					success: () => {
						const add = menu.querySelector('[data-action="blacklist_add"]');
						const rem = menu.querySelector('[data-action="blacklist_remove"]');
						if (add) add.style.display = 'none';
						if (rem) rem.style.display = '';
					}
				});
				break;
			case 'blacklist_remove':
				$.ajax({
					url: BASE_URL + '/app/sse/blacklist.php',
					method: 'POST',
					data: { action: 'remove', player },
					success: () => {
						const add = menu.querySelector('[data-action="blacklist_add"]');
						const rem = menu.querySelector('[data-action="blacklist_remove"]');
						if (add) add.style.display = '';
						if (rem) rem.style.display = 'none';
					}
				});
				break;

			default:
				console.warn('Ação não tratada:', action);
		}
	}

	function initRow(row, ctx) {
		const dropdownMenu = row.querySelector('.player-menu .dropdown-menu');
		if (dropdownMenu) {
			dropdownMenu.addEventListener('click', handleActionClick);
		}

		// Popular TP Jogador
		const tpPlayersList = row.querySelector(`#submenu-tp-players-${CSS.escape(ctx.player)}-list`);
		if (tpPlayersList) buildTeleportPlayerItems(tpPlayersList, ctx.player, ctx.onlineNames || []);

		// Efeitos: Adicionar (dinâmico) e Remover (estado atual)
		const effAddList = row.querySelector(`#submenu-effect-add-${CSS.escape(ctx.player)}-list`);
		if (effAddList) buildEffectAddItems(effAddList, ctx.player);

		const effRemoveList = row.querySelector(`#submenu-effect-remove-${CSS.escape(ctx.player)}-list`);
		if (effRemoveList) buildEffectRemoveItems(effRemoveList, ctx.player, ctx.effects || []);
	}

	function updateTeleportList(row, ctx) {
		const tpPlayersList = row.querySelector(`#submenu-tp-players-${CSS.escape(ctx.player)}-list`);
		if (tpPlayersList) buildTeleportPlayerItems(tpPlayersList, ctx.player, ctx.onlineNames || []);
	}

	window.PlayersMenu = {
		initRow,
		updateTeleportList,
		buildEffectAddItems, // exposto caso queira chamar manualmente
	};
})();