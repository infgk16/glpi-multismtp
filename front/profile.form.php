<?php

global $CFG_GLPI;
include '../../../inc/includes.php';
Session::checkLoginUser();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Plugin::isPluginActive('multismtp') || !MultiSMTPConfig::canGrant()) {
    http_response_code(403);
    exit;
}
$id = filter_var($_POST['profiles_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$mask = filter_var($_POST['rights'] ?? null, FILTER_VALIDATE_INT);
$profile = new Profile();
if (!$id || !$profile->getFromDB($id) || !$profile->can($id, UPDATE)) {
    http_response_code(403);
    exit;
}
if (!in_array($mask, [0,READ,READ | MultiSMTPConfig::ROTATE_PASSWORD,READ | UPDATE], true)) {
    http_response_code(400);
    exit;
}
ProfileRight::updateProfileRights($id, [MultiSMTPConfig::RIGHT => $mask]);
Session::addMessageAfterRedirect(__('MultiSMTP: settings saved', 'multismtp'));
Html::redirect($CFG_GLPI['root_doc'] . '/front/profile.form.php?id=' . $id);
