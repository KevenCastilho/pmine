# Painel Minecraft - Painel de Controle Servidor

# Painel Minecraft — Painel de Controle Servidor (MPA PHP + MySQL + RCON + WebSocket Ratchet)

    15 de julho de 2025

  Painel web completo para gerenciamento de servidores Minecraft Java Edition. **MPA PHP tradicional** com MySQL persistência, RCON protocol nativo para comandos in-game, console tempo real via WebSocket (Ratchet PHP), file manager com Ace Editor. Multi-servidor nativo, backup agendado cron, roles + 2FA stub, audit log completo. **Zero framework PHP**, zero build frontend.

## Arquitetura: MPA PHP + MySQL + Ratchet WebSocket + RCON

```
0-MINECRAFT/Painel_Minecraft_Painel_de_Controle_Servidor/
├── index.php                     # Router principal, session, header/footer
├── config.inc.php                # mysqli connection, constants
├── functions.php                 # Helpers: RCON class, SSH2, audit_log, utils
├── pages/                        # 8 módulos PHP (dashboard, console, players, files, backups, config, plugins, audit)
├── ratchet_server.php            # WebSocket server (Ratchet) — console log stream tail -f
├── rcon.php                      # RCON protocol implementation (handshake, auth, command/response)
├── backup_cron.php               # CLI script para cron (tar/zip + DB insert)
├── style.css                     # Dark theme terminal, Bootstrap 5 overrides
└── (CDN: Bootstrap 5.3, Font Awesome 6, Ace Editor, Chart.js, jsTree, DataTables, jQuery 3.6 local)
```

  Separação: `index.php` carrega config + session, injeta `pages/{page}.php` no container. AJAX via jQuery retorna HTML fragments ou JSON. WebSocket server roda processo separado (`php ratchet_server.php`). Cron executa `backup_cron.php` periodicamente.

## RCON Protocol: Comandos In-Game Reais

```
// rcon.php — TCP raw protocol (não SSH)
class RCON {
  private $socket, $host, $port, $password, $requestId = 0;

  public function connect() {
    $this->socket = stream_socket_client("tcp://{$this->host}:{$this->port}", $errno, $errstr, 5);
    // Handshake: 0x03 (auth) → response 0x02 (auth success)
    $this->sendPacket(3, $this->password);
    $resp = $this->readPacket();
    return $resp->id !== -1;
  }

  public function command($cmd) {
    $this->sendPacket(2, $cmd); // 0x02 = exec command
    $resp = $this->readPacket();
    return $resp->body; // output do servidor
  }

  // Packet: size(4) + id(4) + type(4) + body + null(2)
}
```

  Vantagem sobre SSH: RCON é protocolo nativo do servidor Minecraft — executa comandos **dentro do jogo** (ex: `/gamemode creative @a` afeta players online agora), não no shell do OS. Latência ~10-50ms.

## Console Tempo Real: WebSocket Ratchet (Não Polling)

```
// ratchet_server.php
use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;

class ConsoleServer implements MessageComponentInterface {
  protected $clients, $proc;

  public function onOpen(ConnectionInterface $conn) {
    $this->clients[$conn->resourceId] = $conn;
    // Inicia tail -f do latest.log
    $this->proc = proc_open('tail -F /path/to/server/logs/latest.log', [
      0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']
    ], $pipes);
    stream_set_blocking($pipes[1], 0);
    // Loop async envia linhas para todos clients
  }

  public function onMessage(ConnectionInterface $from, $msg) {
    // Comando do painel → RCON → resposta volta no log tail
    $rcon = new RCON(...); $rcon->command($msg);
  }
}
```

  Frontend: `new WebSocket('ws://host:8080')` → `onmessage` append no `#console-log` com ANSI→HTML color parsing. Input Enter envia mensagem WebSocket → ratchet_server → RCON → servidor → log tail → broadcast para todos clientes. **Zero polling**, latência sub-100ms.

## File Manager: Ace Editor + jsTree + ZipArchive

    - **Tree view:** jsTree CDN — pastas `logs/`, `world/`, `plugins/`, `config/`, `mods/`

    - **Editor Ace:** Syntax highlight para `server.properties` (key=value), `.yml` (spigot/paper/bukkit), `.json`, `.txt`

    - **Upload:** Drag-drop .jar (plugins/mods), .zip (worlds), configs — valida extensão + MIME

    - **Download:** Arquivo individual ou pasta inteira .zip (ZipArchive)

    - **Operações:** Delete/Rename/Move com confirmação modal

## Backup System: Cron Expression + Retenção Automática

    - **Agendamento:** Cron expression padrão (min/hora/dia/semana/mês) — salvo MySQL `backup_schedules` + escrito no `crontab` system via `exec()`

    - **Backup Manual:** Botão "Backup Agora" → `proc_open('tar -czf ...')` com progress AJAX

    - **Tipos:** Full (world + plugins + config) / Incremental (apenas world modificados)

    - **Restore:** Seleciona backup → para servidor (RCON stop) → extrai → inicia

    - **Retenção:** Auto-delete backups > X dias OU > Y count (config por servidor)

## Database Schema: MySQL/InnoDB Completo

```
-- Tabelas principais
users (id, username, password_hash, role, totp_secret, created_at)
servers (id, name, host, port, rcon_port, rcon_password, java_path, jar_path, max_ram, args, status, created_at)
players (id, server_id, uuid, name, last_seen, playtime, banned, ban_reason, ban_expires)
bans (id, server_id, player_uuid, banner_id, reason, expires_at, created_at)
backups (id, server_id, filename, path, size, type, status, created_at)
backup_schedules (id, server_id, cron_expr, retention_days, retention_count, enabled)
audit_log (id, user_id, server_id, action, details JSON, ip, severity, created_at)

-- FK constraints + Triggers para audit_log automático em actions críticas
```

## Auth & Roles

    - **Login:** Session PHP, `password_hash`/`password_verify` (bcrypt)

    - **2FA TOTP:** Stub implementado (QR code Google Authenticator)

    - **Roles:** admin (full), operator (console/players/files), viewer (read-only)

    - **Permissões por módulo** no middleware `pages/*.php`

## Deploy

    1. **Servidor:** Apache/Nginx + PHP 8.x-FPM + MySQL/MariaDB

    2. **Extensões PHP:** mysqli, json, zip, ssh2 (opcional), posix, pcntl (Ratchet)

    3. **Composer:** `composer require cboden/ratchet`

    4. **Ratchet daemon:** `php ratchet_server.php` (systemd/service supervisor)

    5. **Crontab:** `* * * * * php backup_cron.php` (verifica schedules)

    6. **Minecraft Server:** Java 8+ + server.jar + `enable-rcon=true` + `rcon.password` no server.properties

    7. **HTTPS + CSP** recomendado

## Limitações Conhecidas

    - **Ratchet single-process** — não escala (não suporta múltiplos workers nativamente)

    - **SSH2 opcional** — backup/restore remoto só funciona com ext ssh2 instalada

    - **Plugin stats stub** — playtime/blocks broken requer plugins específicos (Placebo/Stats)

    - **Sem Docker integration** — não gerencia containers

    - **RCON single connection** — conexão persistente única por servidor (pode travar se servidor lagar)

    - **Zero testes automatizados** — validação manual apenas

  Projeto autoral (jul/2025) — painel completo para admins de servidor. Diferencial: console tempo real via WebSocket Ratchet (não polling), RCON protocol nativo para comandos in-game reais, file manager com Ace Editor para YAML/Properties/JSON, backup agendado com cron expression + retenção automática, multi-servidor nativo, audit log com triggers MySQL. Para versão robusta: Ratchet cluster (Redis pub/sub), Docker API integration, plugin marketplace, métricas Prometheus/Grafana, testes automatizados (PHPUnit), CI/CD.

    Autor: Keven Castilho (kevencastilho.github.io). Jul/2025. PHP 8.x + mysqli (prepared statements) + Ratchet WebSocket + RCON Protocol + MySQL/InnoDB + ZipArchive + Cron + Bootstrap 5.3/Font Awesome 6/Ace Editor/Chart.js/jsTree/DataTables CDN. Zero framework PHP, zero build frontend. Deploy: Apache/Nginx + PHP-FPM + MySQL + Ratchet daemon + crontab + Minecraft Server com RCON habilitado.

