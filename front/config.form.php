<?php
global $CFG_GLPI;
include '../../../inc/includes.php';
Session::checkLoginUser();
if ($_SERVER['REQUEST_METHOD']!=='POST' || !Plugin::isPluginActive('multismtp')) { http_response_code(403); exit; }
$id=filter_var($_POST['entities_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
$entity=new Entity();
if ($id===false || $id===null || !$entity->getFromDB($id) || !MultiSMTPConfig::canManage($entity)) { http_response_code(403); exit; }
if (!in_array($_POST['action'] ?? '', ['save','test'], true)) { http_response_code(400); exit; }
try {
    if (($_POST['action']??'')==='save') { MultiSMTPConfig::save($id,$_POST); Session::addMessageAfterRedirect(__('MultiSMTP: settings saved','multismtp')); }
    elseif (($_POST['action']??'')==='test') {
        $to=trim((string)($_POST['test_to']??''));
        if (!GLPIMailer::validateAddress($to)) { throw new RuntimeException('Invalid test recipient'); }
        $from=Entity::getUsedConfig('from_email',$id,'from_email','');
        if (!is_string($from) || !GLPIMailer::validateAddress($from)) { $from=Entity::getUsedConfig('admin_email',$id,'admin_email',''); }
        if (!is_string($from) || !GLPIMailer::validateAddress($from)) { $from=$CFG_GLPI['admin_email']??''; }
        if (!is_string($from) || !GLPIMailer::validateAddress($from)) { throw new RuntimeException('Configure GLPI administrator email first'); }
        $mail=(new \Symfony\Component\Mime\Email())->from($from)->to($to)->subject('MultiSMTP test')->text('MultiSMTP test: entity '.$id);
        if (!empty($CFG_GLPI['smtp_sender'])) { $mail->sender($CFG_GLPI['smtp_sender']); }
        (new MultiSMTPRoutingTransport())->deliver($id,$mail);
        Session::addMessageAfterRedirect(__('MultiSMTP: test sent','multismtp'));
    }
} catch (Throwable $e) { Session::addMessageAfterRedirect(__('MultiSMTP: operation failed; check settings and mail server','multismtp'),false,ERROR); }
Html::redirect($CFG_GLPI['root_doc'].'/front/entity.form.php?id='.$id);
