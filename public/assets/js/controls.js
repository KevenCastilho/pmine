// ===== CONTROLS =====

// Atualiza estado dos botões com base em running:true/false
function atualizarBotoesDireto(running) {
	if (running) {
		$('#btnStart').prop('disabled', true);
		$('#btnStop').prop('disabled', false);
		$('#btnReload').prop('disabled', false);

		// Inicia módulos só se ainda não estiverem rodando
		if (!window.termES) iniciarTerminal();
		if (!window.metricsLoopActive) iniciarMetrics();
		if (!window.plES) iniciarPlayers();
	} else {
		$('#btnStart').prop('disabled', false);
		$('#btnStop').prop('disabled', true);
		$('#btnReload').prop('disabled', true);

		// Fecha conexões/loops se servidor OFF
		if (window.termES) { stopTerminal(); }
		if (window.plES) { stopPlayers(); }
		window.metricsLoopActive = false;
	}
}

// Envia ação para o servidor (start/stop/reload)
function enviarAcao(acao) {
	const btnMap = {
		start: '#btnStart',
		stop: '#btnStop',
		reload: '#btnReload'
	};
	const btn = btnMap[acao];

	if ($(btn).prop('disabled')) {
		appendLogLine("[Painel] Ação '" + acao + "' ignorada (botão desativado).");
		return;
	}

	$.post(BASE_URL + '/app/sse/server_control.php', { action: acao }, function (resp) {
		appendLogLine("[Painel] " + acao + " enviado. Status: " + resp.status);

		if (typeof resp.running !== "undefined") {
			atualizarBotoesDireto(resp.running);
			appendLogLine("[Painel] Estado atualizado: servidor " + (resp.running ? "ON" : "OFF") + " (" + resp.lastCheck + ")");
		}
	}).fail(function () {
		appendLogLine("[Painel] Erro ao enviar " + acao + ".");
	});
}

// Inicializa controles
$(document).ready(function () {
	$('#btnStart').on('click', () => enviarAcao('start'));
	$('#btnStop').on('click', () => enviarAcao('stop'));
	$('#btnReload').on('click', () => enviarAcao('reload'));

	// Estado inicial: consulta server_status.php uma vez
	$.get(BASE_URL + '/app/sse/server_status.php', function (data) {
		atualizarBotoesDireto(data.running);
		appendLogLine("[Painel] Estado inicial: servidor " + (data.running ? "ON" : "OFF") + " (" + data.lastCheck + ")");
	}).fail(function () {
		appendLogLine("[Painel] Erro ao verificar estado inicial do servidor.");
	});
});