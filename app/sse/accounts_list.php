<?php
require_once __DIR__ . '/../../app/config.php';
header('Content-Type: application/json');

$world  = isset($_GET['world']) ? trim($_GET['world']) : '';
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 20;

$serverDir     = $BASE_PATH . DIRECTORY_SEPARATOR;
$playerDataDir = $serverDir . $world . DIRECTORY_SEPARATOR . 'playerdata';

if ($world === '' || !is_dir($playerDataDir)) {
    echo json_encode([
        'htmlRows'       => '<tr><td colspan="5" class="text-muted">Mundo inválido ou sem playerdata.</td></tr>',
        'paginationHtml' => ''
    ]);
    exit;
}

// Carrega usercache.json (compartilhado entre mundos)
$userCachePath = $serverDir . 'usercache.json';
$userCache = [];
if (file_exists($userCachePath)) {
    $entries = json_decode(file_get_contents($userCachePath), true);
    if (is_array($entries)) {
        foreach ($entries as $entry) {
            $userCache[$entry['uuid']] = $entry['name'];
        }
    }
}

// Carrega estado dos jogadores (global)
$ops = $whitelist = $banned = [];
foreach (['ops.json' => &$ops, 'whitelist.json' => &$whitelist, 'banned-players.json' => &$banned] as $file => &$arr) {
    $path = $serverDir . $file;
    if (file_exists($path)) {
        $data = json_decode(file_get_contents($path), true);
        foreach ($data as $entry) {
            if (isset($entry['uuid'])) {
                $arr[$entry['uuid']] = true;
            }
        }
    }
}

// Helper de datas por mundo
function playerDates($dir, $uuid) {
    $filePath = $dir . DIRECTORY_SEPARATOR . $uuid . '.dat';
    if (file_exists($filePath)) {
        $ctime = filectime($filePath);
        $mtime = filemtime($filePath);
        return [
            'firstLogin' => date("d/m/Y H:i", $ctime),
            'lastOnline' => date("d/m/Y H:i", $mtime),
        ];
    }
    return ['firstLogin' => '-', 'lastOnline' => '-'];
}

// Filtros (valores vazios "" desativam o filtro)
$nicknameFilter   = $_GET['nickname']   ?? '';
$bannedFilter     = $_GET['banned']     ?? '';      // '', 'yes', 'no'
$whitelistFilter  = $_GET['whitelist']  ?? '';      // '', 'yes', 'no'
$blacklistFilter  = $_GET['blacklist']  ?? '';      // '', 'yes', 'no'

// Novo formato: date + time
$first_date = $_GET['first_date'] ?? '';
$first_time = $_GET['first_time'] ?? '';
$last_date  = $_GET['last_date']  ?? '';
$last_time  = $_GET['last_time']  ?? '';

// Lista de jogadores que existem neste mundo (tem .dat) + aplicação de filtros
$playersInWorld = [];
foreach ($userCache as $uuid => $nickname) {
    $filePath = $playerDataDir . DIRECTORY_SEPARATOR . $uuid . '.dat';
    if (!file_exists($filePath)) continue;

    $dates         = playerDates($playerDataDir, $uuid);
    $isOp          = isset($ops[$uuid]);
    $isWhitelisted = isset($whitelist[$uuid]);
    $isBanned      = isset($banned[$uuid]);

    $ctime = filectime($filePath);
    $mtime = filemtime($filePath);

    // Filtro: nickname
    if ($nicknameFilter !== '' && stripos($nickname, $nicknameFilter) === false) continue;

    // Filtro: banidos
    if ($bannedFilter === 'yes' && !$isBanned) continue;
    if ($bannedFilter === 'no'  &&  $isBanned) continue;

    // Filtro: whitelist
    if ($whitelistFilter === 'yes' && !$isWhitelisted) continue;
    if ($whitelistFilter === 'no'  &&  $isWhitelisted) continue;

    // Filtro: blacklist (exemplo: considerar blacklist = não OP)
    if ($blacklistFilter === 'yes' && $isOp) continue;
    if ($blacklistFilter === 'no'  && !$isOp) continue;

    // Filtros de data/hora
    if ($first_date !== '' && date('Y-m-d', $ctime) !== $first_date) continue;
    if ($first_time !== '' && date('H:i', $ctime) !== $first_time) continue;

    if ($last_date  !== '' && date('Y-m-d', $mtime) !== $last_date) continue;
    if ($last_time  !== '' && date('H:i', $mtime) !== $last_time) continue;

    $playersInWorld[$uuid] = [
        'nickname'      => $nickname,
        'dates'         => $dates,
        'isOp'          => $isOp,
        'isWhitelisted' => $isWhitelisted,
        'isBanned'      => $isBanned
    ];
}

// Paginação baseada nos jogadores filtrados do mundo
$total        = count($playersInWorld);
$totalPages   = max(1, (int)ceil($total / $perPage));
$page         = min($page, $totalPages);
$offset       = ($page - 1) * $perPage;
$playersSlice = array_slice($playersInWorld, $offset, $perPage, true);

// Monta linhas HTML
$rows = '';
foreach ($playersSlice as $uuid => $info) {
    $nickname      = $info['nickname'];
    $dates         = $info['dates'];
    $isOp          = $info['isOp'];
    $isWhitelisted = $info['isWhitelisted'];
    $isBanned      = $info['isBanned'];

    $rows .= '<tr>';
    $rows .= '<td>' . htmlspecialchars($nickname) . '</td>';
    $rows .= '<td><span class="uuid-tooltip" data-uuid="' . htmlspecialchars($uuid) . '" data-nickname="' . htmlspecialchars($nickname) . '" data-bs-toggle="tooltip" title="Consultando Mojang...">' . htmlspecialchars($uuid) . '</span></td>';
    $rows .= '<td>' . htmlspecialchars($dates['firstLogin']) . '</td>';
    $rows .= '<td>' . htmlspecialchars($dates['lastOnline']) . '</td>';
    $rows .= '<td>';

    // Agrupa e espaça os botões
    $rows .= '<div class="btn-group flex-wrap" role="group">';

    if (!$isWhitelisted) {
        $rows .= '<button class="btn btn-sm btn-success me-2 mb-2 action" data-cmd="whitelist add ' . $uuid . '"><i class="fas fa-user-plus"></i> Whitelist</button>';
    }

    if (!$isBanned) {
        $rows .= '<button class="btn btn-sm btn-warning me-2 mb-2 action" data-cmd="ban ' . $uuid . '"><i class="fas fa-ban"></i> Banir</button>';
        $rows .= '<button class="btn btn-sm btn-danger me-2 mb-2 action" data-cmd="ban-ip ' . $uuid . '"><i class="fas fa-network-wired"></i> Banir IP</button>';
    } else {
        $rows .= '<button class="btn btn-sm btn-dark me-2 mb-2 action" data-cmd="pardon ' . $uuid . '"><i class="fas fa-undo"></i> Desbanir</button>';
    }

    if (!$isOp) {
        $rows .= '<button class="btn btn-sm btn-info me-2 mb-2 action" data-cmd="op ' . $uuid . '"><i class="fas fa-star"></i> Dar OP</button>';
    } else {
        $rows .= '<button class="btn btn-sm btn-secondary me-2 mb-2 action" data-cmd="deop ' . $uuid . '"><i class="fas fa-user-slash"></i> Remover OP</button>';
    }

    $rows .= '</div>';
    $rows .= '</td>';
    $rows .= '</tr>';
}

// Paginação Bootstrap
$pagination  = '<div class="btn-group" role="group" aria-label="Paginação">';
$pagination .= '<button class="btn btn-sm btn-success page-btn" data-world="' . htmlspecialchars($world) . '" data-page="' . ($page - 1) . '" ' . ($page <= 1 ? 'disabled' : '') . '><i class="fas fa-chevron-left"></i> Anterior</button>';
$pagination .= '<span class="btn btn-sm btn-success disabled">Página ' . $page . ' de ' . $totalPages . '</span>';
$pagination .= '<button class="btn btn-sm btn-success page-btn" data-world="' . htmlspecialchars($world) . '" data-page="' . ($page + 1) . '" ' . ($page >= $totalPages ? 'disabled' : '') . '>Próxima <i class="fas fa-chevron-right"></i></button>';
$pagination .= '</div>';

echo json_encode([
	'htmlRows'       => $rows !== '' ? $rows : '<tr><td colspan="5" class="text-muted">Nenhum jogador neste mundo.</td></tr>',
	'paginationHtml' => $pagination
]);