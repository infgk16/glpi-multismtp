<?php
class PluginMultismtpConfig extends CommonGLPI {
    public static function getTypeName($nb=0) { return 'MultiSMTP'; }
    public function getTabNameForItem(CommonGLPI $item,$withtemplate=0) {
        return $item instanceof Entity && MultiSMTPConfig::canView($item) ? 'SMTP' : '';
    }
    public static function displayTabContentForItem(CommonGLPI $item,$tabnum=1,$withtemplate=0) {
        global $CFG_GLPI;
        if (!$item instanceof Entity || !MultiSMTPConfig::canView($item)) { return false; }
        $editable=MultiSMTPConfig::canManage($item);
        $id=(int)$item->getID(); $r=MultiSMTPConfig::read($id);
        $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $effective=MultiSMTPConfig::resolve($id);
        $source=$effective['mode']==='global' ? __('Global GLPI settings','multismtp') : (string)(new Entity())->getTypeName(1).' #'.$effective['entities_id'];
        $url=$CFG_GLPI['root_doc'].'/plugins/multismtp/front/config.form.php';
        echo '<div class="card p-3"><h3>MultiSMTP</h3><form method="post" action="'.$e($url).'">';
        echo '<input type="hidden" name="entities_id" value="'.$id.'"><input type="hidden" name="_glpi_csrf_token" value="'.$e(Session::getNewCSRFToken()).'">';
        $select=static function($name,$label,$values,$current) use($e) {
            echo '<div class="mb-2"><label for="msmtp-'.$e($name).'">'.$e($label).'</label><select id="msmtp-'.$e($name).'" class="form-select" name="'.$e($name).'">';
            foreach($values as $v=>$l) { echo '<option value="'.$e($v).'"'.($v===$current?' selected':'').'>'.$e($l).'</option>'; }
            echo '</select></div>';
        };
        $input=static function($name,$label,$value,$type='text') use($e) {
            echo '<div class="mb-2"><label for="msmtp-'.$e($name).'">'.$e($label).'</label><input id="msmtp-'.$e($name).'" class="form-control" name="'.$e($name).'" type="'.$e($type).'" value="'.$e($value).'" autocomplete="off"></div>';
        };
        if (!$editable) { echo '<fieldset disabled>'; }
        echo '<p class="text-muted">'.$e(__('Effective SMTP profile','multismtp')).': '.$e($source).'</p>';
        $select('mode',__('Mode','multismtp'),['inherit'=>__('Inherit','multismtp'),'global'=>__('Global GLPI settings','multismtp'),'custom'=>__('Custom SMTP','multismtp')],$r['mode']);
        $input('host',__('SMTP host','multismtp'),$r['host']);
        $input('port',__('Port','multismtp'),$r['port'],'number');
        $select('security',__('Encryption','multismtp'),['none'=>__('None (test only)','multismtp'),'starttls'=>'STARTTLS','ssl'=>'SSL/TLS'],$r['security']);
        $input('username',__('Username (empty = no authentication)','multismtp'),$r['username']);
        if ($editable) {
        $input('password',__('Password (empty = keep saved)','multismtp'),'','password');
        echo '<label class="d-block"><input type="checkbox" name="clear_password" value="1"> '.$e(__('Clear saved password','multismtp')).'</label>';
        }
        echo '<p class="text-muted">'.$e(__('TLS certificate verification is mandatory.','multismtp')).'</p>';
        $input('envelope_sender',__('Envelope sender (optional)','multismtp'),$r['envelope_sender']);
        if (!$editable) { echo '</fieldset></form></div>'; return true; }
        echo '<button class="btn btn-primary" name="action" value="save">'.$e(__('Save','multismtp')).'</button><hr>';
        $input('test_to',__('Test recipient','multismtp'),'','email');
        echo '<button class="btn btn-secondary" name="action" value="test">'.$e(__('Test saved settings','multismtp')).'</button></form></div>';
        return true;
    }
}
