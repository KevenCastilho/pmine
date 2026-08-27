<?php
require_once __DIR__ . '/../config.php';

/* ============================================================
   PARSE FUNCTIONS
   ============================================================ */

function parseProperties(string $content): array {
	$lines = explode("\n", $content);
	$config = [];

	foreach ($lines as $line) {
		$lineTrim = trim($line);
		if ($lineTrim === '' || str_starts_with($lineTrim, '#')) continue;

		if (strpos($line, '=') !== false) {
			[$key, $value] = explode('=', $line, 2);
			$config[trim($key)] = trim($value);
		}
	}

	return $config;
}

/* JSON / JSON5 */
function parseJson(string $content): ?array {
	$content = preg_replace('/\/\/.*|\/\*[\s\S]*?\*\//', '', $content);
	$content = preg_replace('/,\s*([\]}])/m', '$1', $content);
	return json_decode($content, true);
}

/* TOML simples */
function parseToml(string $content): array {
	$lines = explode("\n", $content);
	$config = [];

	foreach ($lines as $line) {
		$lineTrim = trim($line);
		if ($lineTrim === '' || $lineTrim[0] === '#' || $lineTrim[0] === '[') continue;

		if (strpos($line, '=') !== false) {
			[$key, $value] = explode('=', $line, 2);
			$config[trim($key)] = trim($value, " \t\n\r\0\x0B\"");
		}
	}

	return $config;
}

function buildJsonTree(array $data, string $prefix = '', int $level = 0): string {
	$html = '<ul class="list-group">';

	foreach ($data as $key => $value) {
		$id = md5($prefix . $key . $level);

		// Caminho completo da chave
		$path = ($prefix === '') ? $key : "$prefix.$key";
		$safePath = htmlspecialchars($path);

		// Nó é objeto/array → pode ser expandido
		if (is_array($value)) {
			$html .= '
                <li class="list-group-item">
                    <div class="d-flex justify-content-between align-items-center">
                        <span>
                            <button class="btn btn-sm btn-outline-secondary toggle-node" data-target="node-' . $id . '">+</button>
                            <strong>' . htmlspecialchars($key) . '</strong>
                            <span class="text-muted small">(objeto)</span>
                        </span>
                    </div>
                    <div id="node-' . $id . '" class="ms-3 mt-2 d-none">
                        ' . buildJsonTree($value, $path, $level + 1) . ' 
                    </div>
                </li>
            ';
		}

		// Nó terminal → campo editável
		else {
			$editableValue = htmlspecialchars(json_encode($value, JSON_UNESCAPED_SLASHES));

			$html .= '
                <li class="list-group-item">
                    <label class="fw-bold">' . htmlspecialchars($key) . '</label>
                    <input
                        class="form-control json-edit"
                        data-path="' . $safePath . '"
                        value=' . $editableValue . '
                    >
                </li>
            ';
		}
	}

	$html .= '</ul>';
	return $html;
}

/* ============================================================
   HELPERS
   ============================================================ */

function isFlatConfig(array $config): bool {
	foreach ($config as $value) {
		if (is_array($value)) return false;
	}
	return true;
}

/**
 * Heurística simples: detecta se conteúdo textual tem maioria de linhas com key=value.
 * Usado para tratar .txt, .cfg, .conf que na prática são properties.
 */
function looksLikeProperties(string $content): bool {
	$lines = preg_split("/\r\n|\n|\r/", $content);
	$total = 0;
	$matches = 0;
	foreach ($lines as $line) {
		$line = trim($line);
		if ($line === '' || str_starts_with($line, '#')) continue;
		$total++;
		if (strpos($line, '=') !== false) $matches++;
	}
	if ($total === 0) return false;
	return ($matches / $total) >= 0.6; // 60% das linhas com key=value → properties
}

/* ============================================================
   FORM BUILDER (agora aceita comentários)
   ============================================================ */

function generateFormHtml(string $filePath, array $config, array $comments = []): string {
	$html = '<form id="configForm" data-path="' . htmlspecialchars($filePath) . '">';
	$html .= '<h4 class="mb-1">Editando: ' . htmlspecialchars(basename($filePath)) . '</h4>';
	$html .= '<p class="text-muted small mb-3">' . htmlspecialchars($filePath) . '</p>';

	// Mostrar comentários (referência ao usuário)
	if (!empty($comments)) {
		$html .= '<div class="mb-3">';
		foreach ($comments as $c) {
			$cTrim = rtrim($c, "\r\n");
			if (trim($cTrim) === '') {
				$html .= '<div class="small text-muted mb-1">&nbsp;</div>';
			} else {
				$html .= '<div class="small text-muted fst-italic mb-1">' . htmlspecialchars($cTrim) . '</div>';
			}
		}
		$html .= '<hr>';
		$html .= '</div>';
	} else {
		$html .= '<hr>';
	}

	foreach ($config as $key => $value) {
		$label = htmlspecialchars($key);
		$name = htmlspecialchars($key);
		$id = 'input-' . md5($filePath . '::' . $key); // mais seguro para evitar colisões
		$lower = strtolower(trim((string)$value));

		// heurísticas de tipo
		if (is_numeric($value) && ctype_digit((string)$value)) {
			$type = 'number';
		} elseif (in_array($lower, ['true', 'false'], true)) {
			$type = 'switch';
		} elseif (in_array($key, ['difficulty', 'gamemode', 'gameMode', 'mode'])) {
			$type = 'select';
			$options = ['peaceful', 'easy', 'normal', 'hard'];
		} else {
			$type = 'text';
		}

		$html .= '<div class="mb-3">';

		if ($type === 'switch') {
			$checked = ($lower === 'true') ? 'checked' : '';
			$html .= '<div class="form-check form-switch">';
			$html .= '<input class="form-check-input" type="checkbox" id="' . $id . '" name="' . $name . '" value="true" ' . $checked . '>';
			$html .= '<label class="form-check-label" for="' . $id . '">' . $label . '</label>';
			$html .= '</div>';
		} elseif ($type === 'select') {
			$html .= '<label for="' . $id . '" class="form-label">' . $label . '</label>';
			$html .= '<select class="form-select" id="' . $id . '" name="' . $name . '">';
			foreach ($options as $op) {
				$selected = (strtolower($op) === $lower) ? 'selected' : '';
				$html .= '<option value="' . htmlspecialchars($op) . '" ' . $selected . '>' . ucfirst($op) . '</option>';
			}
			// campo custom rápido
			$html .= '<option value="_custom_">-- custom --</option>';
			$html .= '</select>';
			// input de custom (invisível por padrão; frontend pode mostrar quando opção _custom_ escolhida)
			$html .= '<input type="text" class="form-control mt-2 d-none custom-input" data-for="' . $id . '" placeholder="Valor custom..." />';
		} else {
			$html .= '<label for="' . $id . '" class="form-label">' . $label . '</label>';
			$html .= '<input type="' . $type . '" class="form-control" id="' . $id . '" name="' . $name . '" value="' . htmlspecialchars((string)$value) . '">';
		}

		$html .= '</div>';
	}

	$html .= '<div class="d-flex gap-2">';
	$html .= '<button type="submit" class="btn btn-primary">Salvar Alterações</button>';
	$html .= '<button type="button" class="btn btn-secondary" id="downloadBackup">Fazer Backup</button>';
	$html .= '</div>';

	$html .= '</form>';

	// JS auxiliar mínimo para comportamentos de select/custom (pequeno e seguro)
	$html .= '<script>
        (function(){
            const form = document.getElementById("configForm");
            if(!form) return;
            form.querySelectorAll("select").forEach(s => {
                s.addEventListener("change", function(){
                    const custom = this.querySelector("option[value=\'_custom_\']");
                    const linked = form.querySelector(".custom-input[data-for=\'" + this.id + "\']");
                    if(!linked) return;
                    if(this.value === "_custom_"){
                        linked.classList.remove("d-none");
                        linked.focus();
                    } else {
                        linked.classList.add("d-none");
                    }
                });
            });
            // download backup button -> trigger fetch to create a local copy (frontend handles)
            const backupBtn = document.getElementById("downloadBackup");
            if(backupBtn){
                backupBtn.addEventListener("click", function(){
                    fetch("' . (PUBLIC_URL ?? '') . '/api/backup.php?path=" + encodeURIComponent(form.dataset.path))
                        .then(r => r.json()).then(resp => {
                            if(resp && resp.success){
                                alert("Backup criado: " + (resp.file ?? "ok"));
                            } else {
                                alert("Falha ao criar backup");
                            }
                        }).catch(()=> alert("Erro ao comunicar com o servidor"));
                });
            }
        })();
    </script>';

	return $html;
}

/* ============================================================
   MAIN LOGIC
   ============================================================ */

$action = $_REQUEST['action'] ?? 'load';
$relativePath = $_REQUEST['path'] ?? '';

if (str_contains($relativePath, '..')) {
	die('<div class="alert alert-danger">Caminho inválido.</div>');
}

$fullPath = rtrim($BASE_PATH, '/') . '/' . ltrim($relativePath, '/');

/* LOAD */
if ($action === 'load') {

	if (!is_file($fullPath)) {
		die('<div class="alert alert-danger">Arquivo não encontrado.</div>');
	}

	$content = file_get_contents($fullPath);
	$ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

	/* ARQUIVO VAZIO -> mostrar textarea com indicação */
	if (trim($content) === '') {
		echo '<h4>Editando (arquivo vazio)</h4>';
		echo '<textarea id="rawEditor" class="form-control bg-dark text-light" rows="20">ARQUIVO VAZIO</textarea>';
		echo '<div class="mt-2"><button class="btn btn-primary" id="saveRaw">Salvar</button></div>';
		exit;
	}

	// comentários coletados para exibir no form
	$comments = [];

	/* ----------------- properties (inclui heurística para .txt, .cfg etc) ----------------- */
	if ($ext === 'properties' || in_array($ext, ['txt', 'cfg', 'conf', 'ini']) || looksLikeProperties($content)) {
		$lines = preg_split("/\r\n|\n|\r/", $content);
		$config = [];
		foreach ($lines as $line) {
			$trim = trim($line);
			if ($trim === '') {
				$comments[] = $line;
				continue;
			}
			if (str_starts_with($trim, '#')) {
				$comments[] = $line;
				continue;
			}
			if (strpos($line, '=') !== false) {
				[$key, $value] = explode('=', $line, 2);
				$config[trim($key)] = trim($value);
			} else {
				// linha sem igual: manter em comments para referência
				$comments[] = $line;
			}
		}

		// se não conseguimos extrair nada, fallback para RAW
		if (empty($config)) {
			echo '<h4>Editando (modo bruto)</h4>';
			echo '<textarea id="rawEditor" class="form-control bg-dark text-light" rows="20">' . htmlspecialchars($content) . '</textarea>';
			echo '<div class="mt-2"><button class="btn btn-primary" id="saveRaw">Salvar</button></div>';
			exit;
		}

		echo generateFormHtml($relativePath, $config, $comments);
		exit;
	}

	/* ----------------- JSON / JSON5 ----------------- */
	if ($ext === 'json' || $ext === 'json5') {
		$config = parseJson($content);

		if (!is_array($config)) {
			// JSON inválido → RAW
			echo '<h4>Editando (JSON inválido — modo bruto)</h4>';
			echo '<textarea id="rawEditor" class="form-control bg-dark text-light" rows="20">'
				. htmlspecialchars($content) .
				'</textarea>';
			echo '<button class="btn btn-primary mt-3" id="saveRaw">Salvar</button>';
			exit;
		}

		// MODO TREE PARA JSON (NOVO!)
		echo '
        <h4>Editando (estrutura JSON)</h4>
        <p class="text-muted">' . $relativePath . '</p>
        <div id="jsonTree">
            ' . buildJsonTree($config) . '
        </div>

        <button class="btn btn-primary mt-3" id="saveJsonTree">Salvar Alterações</button>

        <script>
            // abre/fecha nós
            document.querySelectorAll(".toggle-node").forEach(btn => {
                btn.addEventListener("click", e => {
                    const target = document.getElementById(btn.dataset.target);
                    const open = target.classList.toggle("d-none");
                    btn.textContent = open ? "+" : "-";
                });
            });

            // coleta da árvore
            function reconstructJson() {
                const inputs = document.querySelectorAll(".json-edit");
                let root = {};

                inputs.forEach(inp => {
                    const path = inp.dataset.path.split(".");
                    let ref = root;

                    for (let i = 0; i < path.length - 1; i++) {
                        if (!ref[path[i]]) ref[path[i]] = {};
                        ref = ref[path[i]];
                    }

                    let value = inp.value.trim();
                    try { value = JSON.parse(value); }
                    catch(e) {}

                    ref[path[path.length - 1]] = value;
                });

                return root;
            }

            document.querySelector("#saveJsonTree").addEventListener("click", () => {
                const data = reconstructJson();

                fetch("' . $PUBLIC_URL . '/api/cfg.php", {
                    method: "POST",
                    headers: {"Content-Type": "application/x-www-form-urlencoded"},
                    body: "action=save&path=' . urlencode($relativePath) . '&rawContent=" + 
                           encodeURIComponent(JSON.stringify(data, null, 4))
                })
                .then(r => r.json())
                .then(resp => alert(resp.message))
                .catch(() => alert("Erro ao salvar JSON"));
            });
        </script>
    ';

		exit;
	}

	/* ----------------- TOML ----------------- */
	if ($ext === 'toml') {
		$lines = preg_split("/\r\n|\n|\r/", $content);
		$config = [];
		foreach ($lines as $line) {
			$trim = trim($line);
			if ($trim === '' || str_starts_with($trim, '#') || str_starts_with($trim, '[')) {
				$comments[] = $line;
				continue;
			}
			if (strpos($line, '=') !== false) {
				[$key, $value] = explode('=', $line, 2);
				$config[trim($key)] = trim($value, " \t\n\r\0\x0B\"");
			} else {
				$comments[] = $line;
			}
		}

		if (empty($config)) {
			echo '<h4>Editando (modo bruto)</h4>';
			echo '<textarea id="rawEditor" class="form-control bg-dark text-light" rows="20">' . htmlspecialchars($content) . '</textarea>';
			echo '<div class="mt-2"><button class="btn btn-primary" id="saveRaw">Salvar</button></div>';
			exit;
		}

		echo generateFormHtml($relativePath, $config, $comments);
		exit;
	}

	/* ----------------- DEFAULT: RAW ----------------- */
	echo '<h4>Editando (modo bruto)</h4>';
	echo '<textarea id="rawEditor" class="form-control bg-dark text-light" rows="20">' . htmlspecialchars($content) . '</textarea>';
	echo '<div class="mt-2"><button class="btn btn-primary" id="saveRaw">Salvar</button></div>';
	exit;
}

/* SAVE */
if ($action === 'save') {

	header('Content-Type: application/json');

	if (!is_file($fullPath)) {
		echo json_encode(['success' => false, 'message' => 'Arquivo não encontrado para salvar.']);
		exit;
	}

	$ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
	$newContent = '';

	/* properties */
	if ($ext === 'properties' || in_array($ext, ['txt', 'cfg', 'conf', 'ini']) || looksLikeProperties(file_get_contents($fullPath))) {

		$original = file_get_contents($fullPath);
		$lines = preg_split("/\r\n|\n|\r/", $original);

		$newConfig = $_POST;
		unset($newConfig['action'], $newConfig['path'], $newConfig['rawContent']);

		$newLines = [];

		foreach ($lines as $line) {
			$trim = trim($line);

			if ($trim === '' || str_starts_with($trim, '#')) {
				$newLines[] = $line;
				continue;
			}

			if (strpos($trim, '=') !== false) {
				[$key] = explode('=', $trim, 2);
				$key = trim($key);

				if (array_key_exists($key, $newConfig)) {
					$newLines[] = "$key=" . $newConfig[$key];
					unset($newConfig[$key]);
				} else {
					$newLines[] = $line;
				}
			} else {
				$newLines[] = $line;
			}
		}

		if (!empty($newConfig)) {
			$newLines[] = '';
			$newLines[] = '# Novas configurações adicionadas via painel';
			foreach ($newConfig as $k => $v) {
				$newLines[] = "$k=$v";
			}
		}

		$newContent = implode("\n", $newLines);
	}

	/* JSON */ elseif ($ext === 'json' || $ext === 'json5') {

		if (isset($_POST['rawContent'])) {
			$newContent = $_POST['rawContent'];
		} else {
			$config = parseJson(file_get_contents($fullPath));
			unset($_POST['action'], $_POST['path']);

			if (!is_array($config)) {
				echo json_encode(['success' => false, 'message' => 'JSON original inválido. Use modo bruto.']);
				exit;
			}

			foreach ($_POST as $key => $value) {
				if (isset($config[$key]) && is_bool($config[$key])) {
					$config[$key] = ($value === 'true');
				} elseif (is_numeric($value)) {
					$config[$key] = $value + 0;
				} else {
					$config[$key] = $value;
				}
			}

			$newContent = json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
		}
	}

	/* TOML */ elseif ($ext === 'toml') {

		$original = file_get_contents($fullPath);
		$lines = preg_split("/\r\n|\n|\r/", $original);
		$post = $_POST;
		unset($post['action'], $post['path'], $post['rawContent']);

		$newLines = [];

		foreach ($lines as $line) {
			$trim = trim($line);

			if ($trim === '' || $trim[0] === '#' || $trim[0] === '[') {
				$newLines[] = $line;
				continue;
			}

			if (strpos($trim, '=') !== false) {
				[$key] = explode('=', $trim, 2);
				$key = trim($key);

				if (isset($post[$key])) {
					$val = $post[$key];

					if (!is_numeric($val) && !in_array(strtolower($val), ['true', 'false'], true)) {
						$val = '"' . $val . '"';
					}

					$newLines[] = "$key = $val";
					unset($post[$key]);
				} else {
					$newLines[] = $line;
				}
			} else {
				$newLines[] = $line;
			}
		}

		$newContent = implode("\n", $newLines);
	} else {
		// fallback: se o frontend enviou rawContent, usa; senão rejeita
		if (isset($_POST['rawContent'])) {
			$newContent = $_POST['rawContent'];
		} else {
			echo json_encode(['success' => false, 'message' => "Tipo não suportado: .$ext"]);
			exit;
		}
	}

	$ok = file_put_contents($fullPath, $newContent);

	echo json_encode([
		'success' => $ok !== false,
		'message' => $ok ? 'Arquivo salvo com sucesso!' : 'Erro ao salvar arquivo.'
	]);

	exit;
}
