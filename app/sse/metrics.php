<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$debugMode = (isset($_GET['debug']) && $_GET['debug'] == '1') || ($CONFIG['debug_mode'] === true);

function runPS($cmd) {
	$psPath = "C:\\Windows\\System32\\WindowsPowerShell\\v1.0\\powershell.exe";
	return trim(shell_exec("$psPath -Command \"$cmd\""));
}

// ===== PROCESSO JAVA =====
$procRaw = runPS('Get-CimInstance Win32_Process | Where ExecutablePath -like "*Adoptium*" | Select ProcessId,WorkingSetSize,ExecutablePath,CommandLine | ConvertTo-Json -Compress');
$procData = json_decode($procRaw, true);

if (isset($procData[0])) {
	$selected = null;
	foreach ($procData as $proc) {
		if (strpos($proc['CommandLine'], 'win_args.txt') !== false || strpos($proc['CommandLine'], 'user_jvm_args.txt') !== false) {
			$selected = $proc;
			break;
		}
	}
	$procData = $selected;
}

$ramGB = 0;
$cpuPercent = 0;
$pid = null;
$cpuTime = 0;

if ($procData && isset($procData['ProcessId'])) {
	$pid = $procData['ProcessId'];
	$ramGB = round($procData['WorkingSetSize'] / 1024 / 1024 / 1024, 2);

	$cpuRaw = runPS("Get-Process -Id $pid | Select-Object CPU | ConvertTo-Json -Compress");
	$cpuData = json_decode($cpuRaw, true);
	$cpuTime = isset($cpuData['CPU']) ? (float)$cpuData['CPU'] : 0;

	$tmpFile = __DIR__ . '/cpu_last.txt';
	$lastCpu = 0;
	$lastTime = 0;
	if (file_exists($tmpFile)) {
		[$lastCpu, $lastTime] = explode(',', file_get_contents($tmpFile));
	}
	$currentTime = microtime(true);
	file_put_contents($tmpFile, $cpuTime . ',' . $currentTime);

	$cores = (int)runPS('(Get-CimInstance Win32_ComputerSystem).NumberOfLogicalProcessors');
	if ($lastCpu > 0) {
		$deltaCpu = $cpuTime - $lastCpu;
		$deltaTime = $currentTime - $lastTime;
		$cpuPercent = $deltaTime > 0 ? round(($deltaCpu / ($deltaTime * $cores)) * 100, 2) : 0;
	}
}

// ===== DISCO =====
$folderDataFile = "C:/wamp64/www/pmine/folder_size.txt";

$diskData = [
	'usedGB' => null,
	'totalGB' => null,
	'usedFormatted' => null,
	'totalFormatted' => null,
	'percent' => null
];

$folderData = null; // garante que a variável existe

function formatSize($valueGB) {
	if ($valueGB >= 1024) {
		return number_format($valueGB / 1024, 2) . "TB";
	} else {
		return number_format($valueGB, 2) . "GB";
	}
}

if (file_exists($folderDataFile)) {
	$lines = file($folderDataFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	if (count($lines) >= 2) {
		// Normaliza vírgula para ponto antes de converter
		$usedGB = (float)str_replace(',', '.', $lines[0]);
		$totalGB = (float)str_replace(',', '.', $lines[1]);

		$diskData['usedGB'] = $usedGB;
		$diskData['totalGB'] = $totalGB;
		$diskData['usedFormatted'] = formatSize($usedGB);
		$diskData['totalFormatted'] = formatSize($totalGB);
		$diskData['percent'] = $totalGB > 0 ? round(($usedGB / $totalGB) * 100, 2) : null;

		$folderData = $diskData; // reaproveita para debug
	}
}

// ===== RAM ARGS =====
$ramMaxGB = null;
$ramMinGB = null;
$userArgsFile = "J:/Servidores/MINECRAFT 1.20.1 FORGE/user_jvm_args.txt";

if (file_exists($userArgsFile)) {
	$lines = file($userArgsFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	foreach ($lines as $line) {
		$line = trim($line);
		if (str_starts_with($line, '#')) continue;

		if ($ramMaxGB === null && preg_match('/-Xmx(\d+)([GM])/i', $line, $matches)) {
			$value = (int)$matches[1];
			$unit = strtoupper($matches[2]);
			$ramMaxGB = $unit === 'G' ? $value : round($value / 1024, 2);
		}

		if ($ramMinGB === null && preg_match('/-Xms(\d+)([GM])/i', $line, $matches)) {
			$value = (int)$matches[1];
			$unit = strtoupper($matches[2]);
			$ramMinGB = $unit === 'G' ? $value : round($value / 1024, 2);
		}
	}
}

// ===== CPU CLOCK =====
$cpuSpeedMHz = (int)runPS('(Get-CimInstance Win32_Processor).MaxClockSpeed');
$cpuSpeedGHz = $cpuSpeedMHz > 0 ? round($cpuSpeedMHz / 1000, 2) : null;

$currentPerfRaw = runPS('(Get-Counter "\Processor Information(*)\% Processor Performance").CounterSamples | Select-Object -ExpandProperty CookedValue | Measure-Object -Average | Select -ExpandProperty Average');
$currentPerf = (float)$currentPerfRaw;
$currentGHz = ($cpuSpeedGHz && $currentPerf > 0) ? round(($currentPerf / 100) * $cpuSpeedGHz, 2) : $cpuSpeedGHz;

$response = [
	'ram'  => ['usedGB' => $ramGB, 'minGB' => $ramMinGB, 'maxGB' => $ramMaxGB],
	'cpu'  => ['percent' => $cpuPercent, 'speedGHz' => $cpuSpeedGHz, 'currentGHz' => $currentGHz],
	'disk' => $diskData
];

if ($debugMode) {
	$response['debug'] = [
		'procRaw' => $procRaw,
		'procData' => $procData,
		'pid' => $pid,
		'cpuTime' => $cpuTime,
		'cpuPercentCalc' => $cpuPercent,
		'ramArgs' => ['minGB' => $ramMinGB, 'maxGB' => $ramMaxGB],
		'cpuSpeedMHz' => $cpuSpeedMHz,
		'cpuSpeedGHz' => $cpuSpeedGHz,
		'currentPerf' => $currentPerf,
		'currentGHz' => $currentGHz,
		'diskFile' => $folderDataFile,
		'diskFileExists' => file_exists($folderDataFile),
		'folderData' => $folderData
	];
}

echo json_encode($response, JSON_PRETTY_PRINT);
flush();
exit;
