<?php

use Glpi\Application\View\TemplateRenderer;

class PluginMultismtpConfig extends CommonGLPI
{
    public static function getTypeName($nb = 0)
    {
        return 'MultiSMTP';
    }
    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        return $item instanceof Entity && MultiSMTPConfig::canView($item) ? self::createTabEntry('SMTP', icon: 'ti ti-mail') : '';
    }
    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0)
    {
        global $CFG_GLPI;
        if (!$item instanceof Entity || !MultiSMTPConfig::canView($item)) {
            return false;
        }
        $id = (int) $item->getID();
        $r = MultiSMTPConfig::read($id);
        $effective = MultiSMTPConfig::resolve($id);
        $source = $effective['mode'] === 'global' ? __('Global GLPI settings', 'multismtp') : (string) (new Entity())->getTypeName(1) . ' #' . $effective['entities_id'];
        $fields = [
            ['name' => 'mode','label' => __('Mode', 'multismtp'),'value' => $r['mode'],'options' => ['global' => __('Global GLPI settings', 'multismtp'),'inherit' => __('Inherit', 'multismtp'),'custom' => __('Custom SMTP', 'multismtp')]],
            ['name' => 'host','label' => __('SMTP host', 'multismtp'),'value' => $r['host'],'type' => 'text'],
            ['name' => 'port','label' => __('Port', 'multismtp'),'value' => $r['port'],'type' => 'number'],
            ['name' => 'security','label' => __('Encryption', 'multismtp'),'value' => $r['security'],'options' => ['none' => __('None (test only)', 'multismtp'),'starttls' => 'STARTTLS','ssl' => 'SSL/TLS']],
            ['name' => 'username','label' => __('Username (empty = no authentication)', 'multismtp'),'value' => $r['username'],'type' => 'text'],
            ['name' => 'envelope_sender','label' => __('Envelope sender (optional)', 'multismtp'),'value' => $r['envelope_sender'],'type' => 'text'],
        ];
        $manageLogging = $id === 0 && MultiSMTPConfig::canGrant();
        TemplateRenderer::getInstance()->display('@multismtp/config.html.twig', [
            'url' => $CFG_GLPI['root_doc'] . '/plugins/multismtp/front/config.form.php',
            'entity_id' => $id,
            'editable' => MultiSMTPConfig::canManage($item),
            'rotate' => MultiSMTPConfig::canRotatePassword($item) && MultiSMTPConfig::hasOwnAuthenticatedProfile($r),
            'testable' => MultiSMTPConfig::canTest($item),
            'csrf' => Session::getNewCSRFToken(),
            'source' => $source,
            'manage_logging' => $manageLogging,
            'log_level' => $manageLogging ? MultiSMTPLogger::level() : null,
            'fields' => $fields,
        ]);
        return true;
    }
}
