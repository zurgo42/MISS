<?php
declare(strict_types=1);

/** Angemeldetes Mitglied (Zeile aus svmembers) oder Weiterleitung zur Anmeldung. */
function md_require_login(): array
{
    md_require_schema();
    $id = $_SESSION[MD_DEMO_MODE ? 'md_member_id' : MD_SESSION_KEY] ?? null;
    $m = $id ? md_one('SELECT * FROM svmembers WHERE member_id = ?', [(int)$id]) : null;
    if (!$m) {
        header('Location: ' . (MD_DEMO_MODE || !defined('MD_LOGIN_URL') || MD_LOGIN_URL === '' ? md_url('login.php') : MD_LOGIN_URL));
        exit;
    }
    return $m;
}

function md_is_admin(array $m): bool
{
    return !empty($m['is_admin']);
}

/** Vorstand/GF-Rolle, Admins und alle mit Recht "Mitglieder ansehen" zählen für die Sichtbarkeitsstufe "Vorstand/Verwaltung". */
function md_is_privileged(array $m): bool
{
    return md_is_admin($m) || md_can($m, 'members', 'view');
}

function md_csrf_token(): string
{
    if (empty($_SESSION['md_csrf'])) $_SESSION['md_csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['md_csrf'];
}

function md_csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(md_csrf_token()) . '">';
}

/** System-Passwort (config.php: MD_SYSTEM_PASSWORD). Schützt Änderungen in der Verwaltung; in der Demo sind sie ohne Passwort nie möglich. */
function md_syspw_ok(): bool
{
    return !empty($_SESSION['md_syspw_at']) && time() - (int)$_SESSION['md_syspw_at'] <= 1800;
}

/** Braucht diese Admin-Seite (Skriptname) das System-Passwort? Demo: jede Admin-Seite; sonst nur Administration, Import, Demo-Reset. */
function md_syspw_needed(): bool
{
    $path = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if (strpos($path, '/admin/') === false) return false;
    if (defined('MD_DEMO_MODE') && MD_DEMO_MODE) return true;
    if (!defined('MD_SYSTEM_PASSWORD') || MD_SYSTEM_PASSWORD === '') return false;
    return in_array(basename($path), ['settings.php', 'import.php', 'demo_reset.php'], true);
}

/** Leiste für Seiten, die ohne Passwort nur ansehen lassen. */
function md_syspw_bar(): string
{
    if (!md_syspw_needed() || md_syspw_ok()) return '';
    $h = '<div class="flash warn"><strong>🔒 Nur Ansicht.</strong> Zum Ändern bitte das System-Passwort eingeben (danach 30 Minuten ohne erneute Eingabe).';
    $h .= md_syspw_form() . '</div>';
    return $h;
}

function md_syspw_form(): string
{
    if (!defined('MD_SYSTEM_PASSWORD') || MD_SYSTEM_PASSWORD === '') return '<br>Es ist kein System-Passwort eingerichtet (MD_SYSTEM_PASSWORD in der config.php).';
    return '<form method="post" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">' . md_csrf_field() . '<input type="hidden" name="syspw_unlock" value="1">'
        . '<input type="password" name="syspw" placeholder="System-Passwort" autocomplete="off" required style="flex:1;min-width:200px;"><button>🔓 Freischalten</button></form>';
}

function md_csrf_check(): void
{
    // Freischalten per System-Passwort (gilt für alle Admin-Seiten)
    if (isset($_POST['syspw_unlock']) && hash_equals($_SESSION['md_csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        if (defined('MD_SYSTEM_PASSWORD') && MD_SYSTEM_PASSWORD !== '' && hash_equals((string)MD_SYSTEM_PASSWORD, (string)($_POST['syspw'] ?? ''))) {
            $_SESSION['md_syspw_at'] = time();
            md_flash('Freigeschaltet für 30 Minuten.', 'ok');
        } else {
            md_flash('System-Passwort falsch.', 'err');
        }
        header('Location: ' . (string)($_SERVER['REQUEST_URI'] ?? ''));
        exit;
    }
    if (!hash_equals($_SESSION['md_csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Ungültiges Formular (CSRF). Bitte Seite neu laden.');
    }
    if (md_syspw_needed() && !md_syspw_ok()) {
        http_response_code(403);
        exit('<!DOCTYPE html><meta charset="utf-8"><body style="font-family:sans-serif;max-width:560px;margin:40px auto;"><h2>🔒 Änderung nicht möglich</h2><p>Für Änderungen in der Verwaltung ist das System-Passwort nötig. Es wurde nichts gespeichert.</p>'
            . md_syspw_form() . '<p><a href="javascript:history.back()">Zurück</a></p></body>');
    }
}

/**
 * Ziel-Mitglied einer Aktion: das eigene, oder ein fremdes (?member=ID) mit dem Recht "Mitglieder" (ansehen bzw. bearbeiten, je nach $need).
 * Ohne Zustimmung zu den Nutzungsbedingungen gibt es nur die eigenen Daten.
 * Gibt [Zielmitglied, Weg 'self'|'admin'] zurück.
 */
function md_target_member(array $actor, $requested, string $need = 'view'): array
{
    $target = (int)$requested ?: (int)$actor['member_id'];
    if ($target === (int)$actor['member_id']) return [$actor, 'self'];
    if (!md_consent_ok((int)$actor['member_id']) || !md_can($actor, 'members', $need)) {
        http_response_code(403);
        exit('Keine Berechtigung für dieses Mitglied.');
    }
    $m = md_one('SELECT * FROM svmembers WHERE member_id = ?', [$target]);
    if (!$m) {
        http_response_code(404);
        exit('Mitglied nicht gefunden.');
    }
    return [$m, 'admin'];
}
