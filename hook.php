<?php

function plugin_multismtp_install(): bool
{
    global $DB;
    $ok = (bool) $DB->doQuery("CREATE TABLE IF NOT EXISTS `glpi_plugin_multismtp_configs` (
      `id` int unsigned NOT NULL AUTO_INCREMENT, `entities_id` int unsigned NOT NULL,
      `mode` varchar(16) NOT NULL DEFAULT 'global', `host` varchar(255) NOT NULL DEFAULT '',
      `port` int unsigned NOT NULL DEFAULT 587, `security` varchar(16) NOT NULL DEFAULT 'starttls',
      `username` varchar(255) NOT NULL DEFAULT '', `password` text NOT NULL,
      `verify_peer` tinyint NOT NULL DEFAULT 1, `envelope_sender` varchar(255) NOT NULL DEFAULT '',
      PRIMARY KEY (`id`), UNIQUE KEY (`entities_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    if (!$ok) {
        return false;
    }
    return plugin_multismtp_retag_queue() && plugin_multismtp_init_profile_rights();
}

function plugin_multismtp_retag_queue(): bool
{
    global $DB;
    foreach ($DB->request(['FROM' => 'glpi_queuednotifications','WHERE' => ['mode' => 'mailing','is_deleted' => 0,'sent_time' => null]]) as $row) {
        $headers = importArrayFromDB($row['headers']);
        if (!is_array($headers)) {
            $headers = [];
        }
        foreach (array_keys($headers) as $key) {
            if (strcasecmp((string) $key, 'X-MultiSMTP-Entity-ID') === 0) {
                unset($headers[$key]);
            }
        }
        $headers['X-MultiSMTP-Entity-ID'] = (string) $row['entities_id'];
        if (!$DB->update('glpi_queuednotifications', ['headers' => exportArrayToDB($headers)], ['id' => $row['id']])) {
            return false;
        }
    }
    return true;
}

function plugin_multismtp_init_profile_rights(): bool
{
    global $DB;
    $right = 'plugin_multismtp_config';
    $admins = array_map('intval', Profile::getSuperAdminProfilesId());
    foreach ($DB->request(['FROM' => 'glpi_profiles']) as $profile) {
        $pid = (int) $profile['id'];
        $existing = ProfileRight::getProfileRights($pid, [$right, 'config']);
        // GLPI defines super-admins by profile UPDATE; additionally require config UPDATE.
        $admin = in_array($pid, $admins, true)
            && (((int) ($existing['config'] ?? 0) & UPDATE) === UPDATE);
        $grant = $admin ? (READ | UPDATE) : 0;
        if (!array_key_exists($right, $existing)) {
            if (!$DB->insert('glpi_profilerights', ['profiles_id' => $pid, 'name' => $right, 'rights' => $grant])) {
                return false;
            }
        } elseif ($admin && (int) $existing[$right] === 0) {
            // Repair the missing default grant from 0.4.1 on install/update.
            if (!$DB->update('glpi_profilerights', ['rights' => $grant], ['profiles_id' => $pid, 'name' => $right])) {
                return false;
            }
        }
    }
    ProfileRight::cleanAllPossibleRights();
    return true;
}
function plugin_multismtp_uninstall(): bool
{
    global $DB;
    if (plugin_multismtp_has_pending_mail()) {
        return false;
    }
    if (!ProfileRight::deleteProfileRights(['plugin_multismtp_config'])) {
        return false;
    }
    if (!$DB->doQuery('DROP TABLE IF EXISTS `glpi_plugin_multismtp_configs`')) {
        return false;
    }
    Config::deleteConfigurationValues('plugin:multismtp', ['log_level']);
    return true;
}

function plugin_multismtp_has_pending_mail(): bool
{
    global $DB;
    foreach ($DB->request(['FROM' => 'glpi_queuednotifications','WHERE' => ['mode' => 'mailing','is_deleted' => 0,'sent_time' => null],'LIMIT' => 1]) as $row) {
        return true;
    }
    return false;
}
function plugin_multismtp_activate(): void
{
    if (!plugin_multismtp_retag_queue()) {
        throw new RuntimeException('MultiSMTP: queue tagging failed');
    }
}
function plugin_multismtp_deactivate(): void
{
    // GLPI 11 ignores the hook return value. Abort before the state update.
    if (plugin_multismtp_has_pending_mail()) {
        throw new RuntimeException('MultiSMTP: drain pending email notifications before deactivation');
    }
}
