// ===== MÉTRICAS =====
async function iniciarMetrics() {
	window.metricsLoopActive = true;

	async function fetchMetrics() {
		if (!window.metricsLoopActive) return;
		try {
			const res = await fetch(BASE_URL + '/app/sse/metrics.php');
			const metrics = await res.json();
			$('#metricsLoading').remove();

			// Atualiza textos
			$('#ramText').text(`${metrics.ram.usedGB}GB/${metrics.ram.maxGB}GB`);
			$('#cpuText').text(`${metrics.cpu.speedGHz}GHz (${metrics.cpu.percent}%)`);
			$('#diskText').text(`${metrics.disk.percent}% (${metrics.disk.usedFormatted}/${metrics.disk.totalFormatted})`);

			// Se quiser mostrar barras de progresso (opcional)
			const ramPercent = metrics.ram.maxGB > 0 ? ((metrics.ram.usedGB / metrics.ram.maxGB) * 100).toFixed(2) : 0;
			const cpuPercent = metrics.cpu.percent;
			const diskPercent = metrics.disk.percent;

			$('#ramBar').css('width', ramPercent + '%').attr('aria-valuenow', ramPercent);
			$('#cpuBar').css('width', cpuPercent + '%').attr('aria-valuenow', cpuPercent);
			$('#diskBar').css('width', diskPercent + '%').attr('aria-valuenow', diskPercent);

		} catch (err) {
			showLoading('#metricsLoading', '<span class="text-danger">Erro ao obter métricas</span>');
		} finally {
			if (window.metricsLoopActive) setTimeout(fetchMetrics, 2000);
		}
	}

	fetchMetrics();
}

function stopMetrics() {
	window.metricsLoopActive = false;
	showLoading('#metricsLoading', '<span class="text-muted">Aguardando servidor iniciar…</span>');
}