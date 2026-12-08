<?php
class PluginMultismtpProfile extends CommonGLPI {
    public static function getTypeName($nb=0) { return 'MultiSMTP'; }
    public function getTabNameForItem(CommonGLPI $item,$withtemplate=0) {
        return $item instanceof Profile && $item->getID()>0 && MultiSMTPConfig::canGrant() && $item->can($item->getID(),UPDATE) ? 'MultiSMTP' : '';
    }
    public static function displayTabContentForItem(CommonGLPI $item,$tabnum=1,$withtemplate=0) {
        global $CFG_GLPI;
        if (!$item instanceof Profile || $item->getID()<=0 || !MultiSMTPConfig::canGrant() || !$item->can($item->getID(),UPDATE)) { return false; }
        $id=(int)$item->getID();
        $rights=ProfileRight::getProfileRights($id,[MultiSMTPConfig::RIGHT]);
        $value=(int)($rights[MultiSMTPConfig::RIGHT]??0);
        $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        echo '<div class="card p-3"><h3>MultiSMTP</h3><form method="post" action="'.$e($CFG_GLPI['root_doc'].'/plugins/multismtp/front/profile.form.php').'">';
        echo '<input type="hidden" name="profiles_id" value="'.$id.'"><input type="hidden" name="_glpi_csrf_token" value="'.$e(Session::getNewCSRFToken()).'">';
        echo '<label for="multismtp-right">'.$e(__('SMTP settings','multismtp')).'</label><select class="form-select" id="multismtp-right" name="rights">';
        foreach ([0=>__('No access','multismtp'),READ=>__('Read only','multismtp'),READ|UPDATE=>__('Read and update','multismtp')] as $mask=>$label) {
            echo '<option value="'.$mask.'"'.($mask===$value?' selected':'').'>'.$e($label).'</option>';
        }
        echo '</select><p class="text-muted">'.$e(__('Grant update only to trusted users: SMTP settings permit outbound network connections.','multismtp')).'</p><button class="btn btn-primary" type="submit">'.$e(__('Save','multismtp')).'</button></form></div>';
        return true;
    }
}
