// ===== TERMINAL =====
let autoScroll = true;
const term = document.getElementById('terminal');
const form = document.getElementById('terminalForm');
const input = document.getElementById('commandInput');
const ghostSpan = document.getElementById('ghostText');
const suggestionBox = document.querySelector('.autocomplete-box');

function isNearBottom(el, threshold = 40) {
	return el.scrollHeight - el.scrollTop - el.clientHeight < threshold;
}
if (term) {
	term.addEventListener('scroll', () => {
		autoScroll = isNearBottom(term);
	});
}

function classifyLevel(line) {
	const m = line.match(/\b(INFO|WARN|ERROR|FATAL|DEBUG|TRACE|OFF|ALL|Painel)\]/i);
	if (!m) return '';
	switch (m[1].toUpperCase()) {
		case 'INFO': return 'info';
		case 'WARN': return 'warn';
		case 'ERROR': return 'error';
		case 'FATAL': return 'fatal';
		case 'DEBUG': return 'debug';
		case 'TRACE': return 'trace';
		case 'PAINEL': return 'panel';
		default: return '';
	}
}

function appendLogLine(line) {
	if (!line || !line.trim()) return;
	const el = document.createElement('div');
	el.className = 'line ' + classifyLevel(line);
	el.textContent = line;

	if (form && term) {
		term.insertBefore(el, form);
		const lines = term.querySelectorAll('.line');
		if (lines.length > 600) {
			for (let i = 0; i < lines.length - 600; i++) {
				term.removeChild(lines[i]);
			}
		}
		if (autoScroll) term.scrollTop = term.scrollHeight;
	}
}

async function iniciarTerminal() {
	if (window.termES) return;
	try {
		const res = await fetch(BASE_URL + '/app/sse/terminal_init.php');
		const data = await res.text();
		$('#terminalLoading').remove();
		data.split('\n').forEach(line => appendLogLine(line));
	} catch (err) {
		showLoading('#terminalLoading', '<span class="text-danger">Erro ao carregar histórico</span>');
	}

	let es;
	try {
		es = new EventSource(BASE_URL + '/app/sse/terminal.php');
	} catch (err) {
		console.error('[terminal.js] falha ao criar EventSource:', err);
		showLoading('#terminalLoading', '<span class="text-danger">Erro ao conectar ao terminal</span>');
		return;
	}

	window.termES = es;
	es.onopen = () => {
		$('#terminalLoading').remove();
		appendLogLine('[Painel] Conectado ao stream de logs.');
	};
	es.onerror = () => {
		showLoading('#terminalLoading', '<span class="text-danger">Conexão perdida, tentando reconectar...</span>');
	};
	es.onmessage = (e) => {
		$('#terminalLoading').remove();
		appendLogLine(e.data);
	};
}

function stopTerminal() {
	if (window.termES) {
		try { window.termES.close(); } catch (_) { }
		window.termES = null;
		appendLogLine('[Painel] Stream de logs encerrado (servidor OFF).');
	}
	showLoading('#terminalLoading', '<span class="text-muted">Aguardando servidor iniciar…</span>');
}

// ===== AUTOCOMPLETE =====
const COMMANDS = [
	'/help', '/say', '/kill', '/teleport', '/gamemode', '/effect',
	'/whitelist', '/ban', '/op', '/deop'
];
const VALUES = {
	'/gamemode': ['survival', 'creative', 'adventure', 'spectator'],
	'/effect': ['speed', 'strength', 'regeneration', 'invisibility', 'jump_boost']
};
window.onlinePlayers = window.onlinePlayers || [];

// Definição de slots por comando
const COMMAND_SYNTAX = {
	'/kill': ['player'],
	'/teleport': ['player', 'player|coords'],
	'/ban': ['player', 'string'],
	'/op': ['player'],
	'/deop': ['player'],
	'/gamemode': ['mode', 'player'],
	'/effect': ['effect', 'player']
};

let suggestionIndex = -1;
let currentSuggestions = [];
let ghostText = '';

function buildSuggestions(typed) {
	if (!typed.startsWith('/')) return [];
	const parts = typed.trim().split(/\s+/);
	const cmd = parts[0];
	const args = parts.slice(1);

	if (!COMMAND_SYNTAX[cmd]) {
		if (parts.length === 1) {
			return COMMANDS.filter(c => c.startsWith(cmd));
		}
		return [];
	}

	const slotIndex = args.length - 1;
	const slotType = COMMAND_SYNTAX[cmd][slotIndex];
	if (!slotType) return [];

	const currentArg = args[slotIndex] || '';

	if (slotType.includes('player')) {
		return window.onlinePlayers.filter(n =>
			currentArg === '' ? true : n.toLowerCase().startsWith(currentArg.toLowerCase())
		);
	}
	if (slotType === 'mode') {
		return VALUES['/gamemode'].filter(v =>
			currentArg === '' ? true : v.toLowerCase().startsWith(currentArg.toLowerCase())
		);
	}
	if (slotType === 'effect') {
		return VALUES['/effect'].filter(v =>
			currentArg === '' ? true : v.toLowerCase().startsWith(currentArg.toLowerCase())
		);
	}
	return [];
}

function updateGhost(typed, suggestions) {
	ghostSpan.textContent = '';
	ghostText = '';
	if (!suggestions.length) return;

	const first = suggestions[0];
	const parts = typed.trim().split(/\s+/);

	if (parts.length === 1) {
		if (first.startsWith(typed)) {
			ghostSpan.textContent = first;
			ghostText = first;
		}
		return;
	}

	const cmd = parts[0];
	const args = parts.slice(1);
	const slotIndex = args.length - 1;
	const currentArg = args[slotIndex] || '';

	if (first.toLowerCase().startsWith(currentArg.toLowerCase())) {
		const completedFull = `${cmd} ${args.slice(0, slotIndex).join(' ')} ${first}`.trim();
		ghostSpan.textContent = completedFull;
		ghostText = completedFull;
	}
}

function renderSuggestions(suggestions) {
	suggestionBox.innerHTML = '';
	currentSuggestions = suggestions.slice(0, 50);
	suggestionIndex = -1;
	currentSuggestions.forEach((text) => {
		const item = document.createElement('div');
		item.className = 'suggestion';
		item.textContent = text;
		item.onclick = () => applySuggestionClick(text);
		suggestionBox.appendChild(item);
	});

	console.log('Sugestões renderizadas:', currentSuggestions);
	console.log('Box:', suggestionBox.innerHTML);
}

function applySuggestionClick(text) {
	const typed = input.value;
	const parts = typed.trim().split(/\s+/);
	if (parts.length === 1) {
		input.value = text + ' ';
	} else {
		const cmd = parts[0];
		const args = parts.slice(1);
		args[args.length - 1] = text;
		input.value = `${cmd} ${args.join(' ')} `;
	}
	clearSuggestions();
	input.focus();
}

function clearSuggestions() {
	suggestionBox.innerHTML = '';
	ghostSpan.textContent = '';
	ghostText = '';
	suggestionIndex = -1;
}

function highlightSuggestion() {
	const items = suggestionBox.querySelectorAll('.suggestion');
	items.forEach((el, i) => el.classList.toggle('active', i === suggestionIndex));
}

function applySuggestionKeyboard() {
	if (suggestionIndex >= 0 && currentSuggestions[suggestionIndex]) {
		const text = currentSuggestions[suggestionIndex];
		applySuggestionClick(text);
		return;
	}
	if (ghostText) {
		input.value = ghostText + ' ';
		clearSuggestions();
		input.focus();
	}
}

input.addEventListener('input', () => {
	const typed = input.value;
	const suggestions = buildSuggestions(typed);
	renderSuggestions(suggestions);
	updateGhost(typed, suggestions);
});

input.addEventListener('keydown', (e) => {
	const hasSuggestions = currentSuggestions.length > 0 || !!ghostText;
	if (e.key === 'Tab' && hasSuggestions) {
		e.preventDefault();
		applySuggestionKeyboard();
		return;
	}
	if (e.key === 'ArrowDown' && currentSuggestions.length > 0) {
		e.preventDefault();
		suggestionIndex = (suggestionIndex + 1) % currentSuggestions.length;
		highlightSuggestion();
	} else if (e.key === 'ArrowUp' && currentSuggestions.length > 0) {
		e.preventDefault();
		suggestionIndex = (suggestionIndex - 1 + currentSuggestions.length) % currentSuggestions.length;
		highlightSuggestion();
	}
});

document.addEventListener('click', (e) => {
	if (!suggestionBox.contains(e.target) && e.target !== input) {
		clearSuggestions();
	}
});
input.addEventListener('blur', () => {
	setTimeout(() => clearSuggestions(), 150);
});

// ===== Envio de comandos =====
$(document).ready(function () {
	if (!form) return;
	$('#terminalForm').on('submit', function (e) {
		e.preventDefault();
		const cmd = (input?.value || '').trim();
		if (!cmd) return;
		appendLogLine('> ' + cmd);
		$.ajax({
			url: BASE_URL + '/app/sse/command.php',
			method: 'POST',
			data: { command: cmd },
			success: function (output) {
				appendLogLine(output);
			},
			error: function () {
				appendLogLine('[Painel] Erro ao enviar comando.');
			}
		});
		if (input) input.value = '';
		clearSuggestions();
	});
});

// ===== Expor funções globais =====
window.iniciarTerminal = iniciarTerminal;
window.stopTerminal = stopTerminal;
window.appendLogLine = appendLogLine;