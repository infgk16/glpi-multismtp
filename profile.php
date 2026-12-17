<?php

use Glpi\Application\View\TemplateRenderer;

class PluginMultismtpProfile extends CommonGLPI
{
    public static function getTypeName($nb = 0)
    {
        return 'MultiSMTP';
    }
    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        return $item instanceof Profile && $item->getID() > 0 && MultiSMTPConfig::canGrant() && $item->can($item->getID(), UPDATE) ? self::createTabEntry('MultiSMTP', icon: 'ti ti-mail') : '';
    }
    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0)
    {
        global $CFG_GLPI;
        if (!$item instanceof Profile || $item->getID() <= 0 || !MultiSMTPConfig::canGrant() || !$item->can($item->getID(), UPDATE)) {
            return false;
        }
        $id = (int) $item->getID();
        $rights = ProfileRight::getProfileRights($id, [MultiSMTPConfig::RIGHT]);
        TemplateRenderer::getInstance()->display('@multismtp/profile.html.twig', [
            'url' => $CFG_GLPI['root_doc'] . '/plugins/multismtp/front/profile.form.php',
            'profile_id' => $id,
            'csrf' => Session::getNewCSRFToken(),
            'rights' => (int) ($rights[MultiSMTPConfig::RIGHT] ?? 0),
            'options' => [0 => __('No access', 'multismtp'),READ => __('Read and test', 'multismtp'),READ | MultiSMTPConfig::ROTATE_PASSWORD => __('Read, test and change password', 'multismtp'),READ | UPDATE => __('Full access', 'multismtp')],
        ]);
        return true;
    }
}
