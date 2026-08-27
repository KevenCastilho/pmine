// ===== PLAYERS =====
function iniciarPlayers() {
	if (window.plES) return;

	console.log('[players.js] iniciarPlayers bootstrap v3');

	let es;
	try {
		es = new EventSource(BASE_URL + '/app/sse/players.php');
	} catch (err) {
		console.error('[players.js] falha ao criar EventSource:', err);
		showLoading('#playersList', `
      <div class="loading-spinner text-center">
        <div class="spinner-border text-danger spinner-sm" role="status"></div>
        <span class="ms-2">Erro ao conectar ao stream de jogadores.</span>
      </div>
    `);
		return;
	}

	window.plES = es;
	const rowsIndex = new Map();

	es.onmessage = (e) => {
		try {
			const data = JSON.parse(e.data);
			const loading = document.getElementById('playersLoading');
			if (loading) loading.remove();

			const list = document.getElementById('playersList');
			if (!list) return;

			// Header
			let header = list.querySelector('.players-header');
			if (!header) {
				header = document.createElement('div');
				header.className = 'players-header fw-bold mb-2';
				list.prepend(header);
			}
			header.textContent = `${data.count}/${data.max} jogadores online`;

			const onlineNames = (data.players || []).map(p => p.nickname);
			// 🔥 Patch: atualiza array global para o terminal.js
			window.onlinePlayers = onlineNames;

			const existingRows = new Set();

			(data.players || []).forEach(p => {
				const rowId = `player-row-${p.nickname}`;
				let row = document.getElementById(rowId);

				if (!row) {
					row = document.createElement('div');
					row.id = rowId;
					row.className = 'player-row d-flex align-items-center justify-content-between';

					// Menu organizado
					const menuHtml = `
            <div class="player-menu dropdown" data-player="${p.nickname}">
              <button class="btn btn-sm btn-outline-secondary" type="button"
                      data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                <i class="fa-solid fa-gear"></i>
              </button>
              <div class="dropdown-menu shadow p-2">
                <div class="menu-group-title">Jogo</div>
                <div class="list-group">

                  <a class="list-group-item list-group-item-action" data-bs-toggle="collapse" href="#submenu-vida-${p.nickname}">
                    <i class="fa-solid fa-heart-pulse"></i> Vida
                  </a>
                  <div class="collapse ms-3" id="submenu-vida-${p.nickname}">
                    <a class="list-group-item list-group-item-action" href="#" data-action="revive" data-player="${p.nickname}">
                      <i class="fa-solid fa-arrows-rotate"></i> Reviver
                    </a>
                    <a class="list-group-item list-group-item-action" href="#" data-action="kill" data-player="${p.nickname}">
                      <i class="fa-solid fa-skull"></i> Matar
                    </a>
                  </div>

                  <a class="list-group-item list-group-item-action" data-bs-toggle="collapse" href="#submenu-tp-${p.nickname}">
                    <i class="fa-solid fa-location-arrow"></i> Teleportar
                  </a>
                  <div class="collapse ms-3" id="submenu-tp-${p.nickname}">
                    <a class="list-group-item list-group-item-action" href="#" data-action="tp_spawn" data-player="${p.nickname}">
                      <i class="fa-solid fa-house-flag"></i> Spawn
                    </a>
                    <a class="list-group-item list-group-item-action" href="#" data-action="tp_bed" data-player="${p.nickname}">
                      <i class="fa-solid fa-bed"></i> Cama
                    </a>
                    <a class="list-group-item list-group-item-action" data-bs-toggle="collapse" href="#submenu-tp-players-${p.nickname}">
                      <i class="fa-solid fa-users"></i> Jogador
                    </a>
                    <div class="collapse ms-3" id="submenu-tp-players-${p.nickname}">
                      <div class="list-group" id="submenu-tp-players-${p.nickname}-list"></div>
                    </div>
                  </div>

                  <a class="list-group-item list-group-item-action" data-bs-toggle="collapse" href="#submenu-effects-${p.nickname}">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Efeitos
                  </a>
                  <div class="collapse ms-3" id="submenu-effects-${p.nickname}">
                    <a class="list-group-item list-group-item-action" data-bs-toggle="collapse" href="#submenu-effect-add-${p.nickname}">
                      <i class="fa-solid fa-plus"></i> Adicionar
                    </a>
                    <div class="collapse ms-3" id="submenu-effect-add-${p.nickname}">
                      <div class="list-group ms-2" id="submenu-effect-add-${p.nickname}-list"></div>
                    </div>

                    <a class="list-group-item list-group-item-action" data-bs-toggle="collapse" href="#submenu-effect-remove-${p.nickname}">
                      <i class="fa-solid fa-minus"></i> Remover
                    </a>
                    <div class="collapse ms-3" id="submenu-effect-remove-${p.nickname}">
                      <div class="list-group ms-2" id="submenu-effect-remove-${p.nickname}-list"></div>
                    </div>
                  </div>

                  <a class="list-group-item list-group-item-action" data-bs-toggle="collapse" href="#submenu-gm-${p.nickname}">
                    <i class="fa-solid fa-gamepad"></i> Modo de Jogo
                  </a>
                  <div class="collapse ms-3" id="submenu-gm-${p.nickname}">
                    <a class="list-group-item list-group-item-action ${p.gamemode === 'SURVIVAL' ? 'active' : ''}" href="#" data-action="gm_survival" data-player="${p.nickname}">
                      <i class="fa-solid fa-person-hiking"></i> Sobrevivência
                    </a>
                    <a class="list-group-item list-group-item-action ${p.gamemode === 'ADVENTURE' ? 'active' : ''}" href="#" data-action="gm_adventure" data-player="${p.nickname}">
                      <i class="fa-solid fa-map"></i> Aventura
                    </a>
                    <a class="list-group-item list-group-item-action ${p.gamemode === 'SPECTATOR' ? 'active' : ''}" href="#" data-action="gm_spectator" data-player="${p.nickname}">
                      <i class="fa-solid fa-eye"></i> Espectador
                    </a>
                    <a class="list-group-item list-group-item-action ${p.gamemode === 'CREATIVE' ? 'active' : ''}" href="#" data-action="gm_creative" data-player="${p.nickname}">
                      <i class="fa-solid fa-cubes"></i> Criativo
                    </a>
                  </div>
                </div>

                <div class="menu-group-title mt-2">Conta</div>
                <div class="list-group">
                  <a class="list-group-item list-group-item-action" data-bs-toggle="collapse" href="#submenu-op-${p.nickname}">
                    <i class="fa-solid fa-user-shield"></i> Operador
                  </a>
                  <div class="collapse ms-3" id="submenu-op-${p.nickname}">
                    <a class="list-group-item list-group-item-action" href="#" data-action="promote" data-player="${p.nickname}" style="${p.isOp ? 'display:none' : ''}">
                      <i class="fa-solid fa-user-plus"></i> Adicionar OP
                    </a>
                    <a class="list-group-item list-group-item-action" href="#" data-action="demote" data-player="${p.nickname}" style="${p.isOp ? '' : 'display:none'}">
                      <i class="fa-solid fa-user-slash"></i> Remover OP
                    </a>
                  </div>

                  <a class="list-group-item list-group-item-action" href="#" data-action="kick" data-player="${p.nickname}">
                    <i class="fa-solid fa-person-running"></i> Kickar
                  </a>

                  <a class="list-group-item list-group-item-action" data-bs-toggle="collapse" href="#submenu-ban-${p.nickname}">
                    <i class="fa-solid fa-hammer"></i> Banir/Desbanir
                  </a>
                  <div class="collapse ms-3" id="submenu-ban-${p.nickname}">
                    <a class="list-group-item list-group-item-action" href="#" data-action="ban_temp" data-player="${p.nickname}">
                      <i class="fa-solid fa-clock"></i> Temporário
                    </a>
                    <a class="list-group-item list-group-item-action" href="#" data-action="ban_ip" data-player="${p.nickname}">
                      <i class="fa-solid fa-wifi"></i> Banir IP
                    </a>
                    <a class="list-group-item list-group-item-action" href="#" data-action="unban" data-player="${p.nickname}" style="${p.isBanned ? '' : 'display:none'}">
                      <i class="fa-solid fa-unlock"></i> Desbanir
                    </a>
                    <a class="list-group-item list-group-item-action" href="#" data-action="unban_ip" data-player="${p.nickname}" style="${p.isBanned ? '' : 'display:none'}">
                      <i class="fa-solid fa-unlock-keyhole"></i> Desbanir IP
                    </a>
                  </div>

                  <a class="list-group-item list-group-item-action" href="#" data-action="whitelist_add" data-player="${p.nickname}" style="${p.isWhitelisted ? 'display:none' : ''}">
                    <i class="fa-solid fa-user-plus"></i> Adicionar Whitelist
                  </a>
                  <a class="list-group-item list-group-item-action" href="#" data-action="whitelist_remove" data-player="${p.nickname}" style="${p.isWhitelisted ? '' : 'display:none'}">
                    <i class="fa-solid fa-user-minus"></i> Remover Whitelist
                  </a>

                  <a class="list-group-item list-group-item-action" href="#" data-action="blacklist_add" data-player="${p.nickname}" style="${p.isBlacklisted ? 'display:none' : ''}">
                    <i class="fa-solid fa-ban"></i> Adicionar Blacklist
                  </a>
                  <a class="list-group-item list-group-item-action" href="#" data-action="blacklist_remove" data-player="${p.nickname}" style="${p.isBlacklisted ? '' : 'display:none'}">
                    <i class="fa-solid fa-ban"></i> Remover Blacklist
                  </a>
                </div>
              </div>
            </div>
          `;

					row.innerHTML = `
            <div class="d-flex align-items-center gap-2">
              ${menuHtml}
              <img class="player-face rounded" src="https://minotar.net/helm/${p.nickname}/24" alt="">
              <span class="m-1">${p.nickname}</span>
            </div>
            <span class="text-muted small player-time">[ ${p.timeOnline || ''} ]</span>
          `;
					list.appendChild(row);

					window.PlayersMenu && window.PlayersMenu.initRow(row, {
						player: p.nickname,
						onlineNames,
						effects: p.effects || []
					});
				} else {
					const timeEl = row.querySelector('.player-time');
					if (timeEl) timeEl.textContent = p.timeOnline || '';

					const menu = row.querySelector('.dropdown-menu');
					if (menu) {
						// Gamemode: limpa e aplica
						['survival', 'adventure', 'spectator', 'creative'].forEach(gm => {
							const a = menu.querySelector(`[data-action="gm_${gm}"]`);
							if (a) a.classList.remove('active');
						});
						const gmCurrent = (p.gamemode || '').toLowerCase();
						const gmEl = gmCurrent ? menu.querySelector(`[data-action="gm_${gmCurrent}"]`) : null;
						if (gmEl) gmEl.classList.add('active');

						// OP
						const promote = menu.querySelector('[data-action="promote"]');
						const demote = menu.querySelector('[data-action="demote"]');
						if (promote) promote.style.display = p.isOp ? 'none' : '';
						if (demote) demote.style.display = p.isOp ? '' : 'none';

						// Whitelist
						const wlAdd = menu.querySelector('[data-action="whitelist_add"]');
						const wlRem = menu.querySelector('[data-action="whitelist_remove"]');
						if (wlAdd) wlAdd.style.display = p.isWhitelisted ? 'none' : '';
						if (wlRem) wlRem.style.display = p.isWhitelisted ? '' : 'none';

						// Blacklist
						const blAdd = menu.querySelector('[data-action="blacklist_add"]');
						const blRem = menu.querySelector('[data-action="blacklist_remove"]');
						if (blAdd) blAdd.style.display = p.isBlacklisted ? 'none' : '';
						if (blRem) blRem.style.display = p.isBlacklisted ? '' : 'none';

						// Ban
						const unban = menu.querySelector('[data-action="unban"]');
						const unbanIp = menu.querySelector('[data-action="unban_ip"]');
						if (unban) unban.style.display = p.isBanned ? '' : 'none';
						if (unbanIp) unbanIp.style.display = p.isBanned ? '' : 'none';
					}

					// TP Jogador
					window.PlayersMenu && window.PlayersMenu.updateTeleportList(row, {
						player: p.nickname,
						onlineNames
					});

					// Efeitos remover (estado atual)
					const effRemoveList = row.querySelector(`#submenu-effect-remove-${CSS.escape(p.nickname)}-list`);
					if (effRemoveList) {
						effRemoveList.innerHTML = '';
						(p.effects || []).forEach(effect => {
							const a = document.createElement('a');
							a.className = 'list-group-item list-group-item-action';
							a.href = '#';
							a.dataset.action = 'effect_remove';
							a.dataset.player = p.nickname;
							a.dataset.effect = effect;
							a.innerHTML = `<i class="fa-solid fa-circle-xmark"></i> ${effect}`;
							effRemoveList.appendChild(a);
						});
						if (!effRemoveList.children.length) {
							effRemoveList.innerHTML = '<div class="menu-empty">Sem efeitos ativos</div>';
						}
					}
				}

				rowsIndex.set(p.nickname, row);
				existingRows.add(p.nickname);
			});

			// Remove quem saiu
			Array.from(list.querySelectorAll('.player-row')).forEach(r => {
				const nick = r.id.replace('player-row-', '');
				if (!existingRows.has(nick)) {
					r.remove();
					rowsIndex.delete(nick);
				}
			});

			// Vazio
			const emptyMsgId = 'players-empty-msg';
			let emptyMsg = document.getElementById(emptyMsgId);
			if ((data.players || []).length === 0) {
				if (!emptyMsg) {
					emptyMsg = document.createElement('div');
					emptyMsg.id = emptyMsgId;
					emptyMsg.className = 'text-muted';
					emptyMsg.textContent = 'Nenhum jogador conectado';
					list.appendChild(emptyMsg);
				}
			} else {
				if (emptyMsg) emptyMsg.remove();
			}

		} catch (err) {
			console.error('[players.js] falha ao processar mensagem:', err);
		}
	};

	es.onerror = (e) => {
		console.warn('[players.js] SSE erro', e);
		showLoading('#playersList', `
      <div class="loading-spinner text-center">
        <div class="spinner-border text-danger spinner-sm" role="status"></div>
        <span class="ms-2">Conexão perdida, tentando reconectar...</span>
      </div>
    `);
	};
}

function stopPlayers() {
	if (window.plES) {
		try { window.plES.close(); } catch (_) { }
		window.plES = null;
	}
	showLoading('#playersList', `
    <div id="playersLoading" class="loading-spinner text-center">
      <div class="spinner-border text-success spinner-sm" role="status"></div>
      <span class="ms-2">Aguardando servidor iniciar…</span>
    </div>
  `);
}

window.iniciarPlayers = iniciarPlayers;
window.stopPlayers = stopPlayers;