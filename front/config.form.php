<?php

global $CFG_GLPI;
include '../../../inc/includes.php';
Session::checkLoginUser();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Plugin::isPluginActive('multismtp')) {
    http_response_code(403);
    exit;
}
$id = filter_var($_POST['entities_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
$entity = new Entity();
if ($id === false || $id === null || !$entity->getFromDB($id) || !MultiSMTPConfig::canView($entity)) {
    http_response_code(403);
    exit;
}
$action = $_POST['action'] ?? '';
if (!in_array($action, ['save','test','password','logging'], true)) {
    http_response_code(400);
    exit;
}
if (($action === 'save' && !MultiSMTPConfig::canManage($entity))
    || ($action === 'password' && !MultiSMTPConfig::canRotatePassword($entity))
    || ($action === 'test' && !MultiSMTPConfig::canTest($entity))
    || ($action === 'logging' && ($id !== 0 || !MultiSMTPConfig::canGrant()))) {
    http_response_code(403);
    exit;
}
try {
    if (($_POST['action'] ?? '') === 'save') {
        MultiSMTPConfig::save($id, $_POST);
        MultiSMTPLogger::audit((int) Session::getLoginUserID(), $id, 'config_updated');
        Session::addMessageAfterRedirect(__('MultiSMTP: settings saved', 'multismtp'));
    } elseif ($action === 'password') {
        MultiSMTPConfig::rotatePassword($entity, $_POST['password'] ?? null);
        MultiSMTPLogger::audit((int) Session::getLoginUserID(), $id, 'password_changed');
        Session::addMessageAfterRedirect(__('MultiSMTP: settings saved', 'multismtp'));
    } elseif ($action === 'logging') {
        MultiSMTPLogger::setLevel($_POST['log_level'] ?? null);
        MultiSMTPLogger::audit((int) Session::getLoginUserID(), $id, 'logging_updated');
        Session::addMessageAfterRedirect(__('MultiSMTP: settings saved', 'multismtp'));
    } elseif ($action === 'test') {
        if (!is_string($_POST['test_to'] ?? null)) {
            throw new RuntimeException('Invalid test recipient');
        }
        $to = trim((string) ($_POST['test_to'] ?? ''));
        if (!GLPIMailer::validateAddress($to)) {
            throw new RuntimeException('Invalid test recipient');
        }
        $from = Entity::getUsedConfig('from_email', $id, 'from_email', '');
        if (!is_string($from) || !GLPIMailer::validateAddress($from)) {
            $from = Entity::getUsedConfig('admin_email', $id, 'admin_email', '');
        }
        if (!is_string($from) || !GLPIMailer::validateAddress($from)) {
            $from = $CFG_GLPI['admin_email'] ?? '';
        }
        if (!is_string($from) || !GLPIMailer::validateAddress($from)) {
            throw new RuntimeException('Configure GLPI administrator email first');
        }
        $mail = (new \Symfony\Component\Mime\Email())->from($from)->to($to)->subject('MultiSMTP test')->text('MultiSMTP test: entity ' . $id);
        if (!empty($CFG_GLPI['smtp_sender'])) {
            $mail->sender($CFG_GLPI['smtp_sender']);
        }
        (new MultiSMTPRoutingTransport())->deliver($id, $mail, true);
        Session::addMessageAfterRedirect(__('MultiSMTP: test sent', 'multismtp'));
    }
} catch (Throwable $e) {
    Session::addMessageAfterRedirect(__('MultiSMTP: operation failed; check settings and mail server', 'multismtp'), false, ERROR);
}
Html::redirect($CFG_GLPI['root_doc'] . '/front/entity.form.php?id=' . $id);
