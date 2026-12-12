<?php

function plugin_version_multismtp(): array
{
    return ['name' => 'MultiSMTP', 'version' => '0.9.4', 'author' => 'infgk16', 'license' => 'GPLv3+', 'homepage' => 'https://github.com/infgk16/glpi-multismtp', 'requirements' => ['glpi' => ['min' => '11.0.0','max' => '11.99.99']]];
}
function plugin_init_multismtp(): void
{
    global $PLUGIN_HOOKS;
    $PLUGIN_HOOKS['csrf_compliant']['multismtp'] = true;
    $PLUGIN_HOOKS['add_javascript']['multismtp'] = ['js/config.js'];
    require_once __DIR__ . '/config.php';
    require_once __DIR__ . '/logger.php';
    require_once __DIR__ . '/prototype.php';
    require_once __DIR__ . '/tab.php';
    require_once __DIR__ . '/profile.php';
    Plugin::registerClass(PluginMultismtpProfile::class, ['addtabon' => [Profile::class]]);
    Plugin::registerClass(PluginMultismtpConfig::class, ['addtabon' => [Entity::class]]);
    $PLUGIN_HOOKS['pre_item_add']['multismtp'] = [QueuedNotification::class => 'plugin_multismtp_tag'];
    $PLUGIN_HOOKS['post_init']['multismtp'] = 'plugin_multismtp_boot';
    $PLUGIN_HOOKS[\Glpi\Plugin\Hooks::SECURED_FIELDS]['multismtp'] = [MultiSMTPConfig::TABLE . '.password'];
}
function plugin_multismtp_check_prerequisites(): bool
{
    return method_exists(NotificationEventMailing::class, 'setMailer');
}
function plugin_multismtp_check_config($verbose = false): bool
{
    return true;
}
