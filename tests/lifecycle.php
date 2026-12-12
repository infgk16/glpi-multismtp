<?php

if (PHP_SAPI !== 'cli') {
    exit;
}
function importArrayFromDB($s)
{
    return json_decode($s ?: '{}', true);
}
function exportArrayToDB($a)
{
    return json_encode($a);
}
class QueueDB
{
    public array $rows = [];
    public bool $fail = false;
    public function request($q)
    {
        return $this->rows;
    }
    public function update($t, $r, $w)
    {
        if ($this->fail) {
            return false;
        } foreach ($this->rows as &$row) {
            if ($row['id'] === $w['id']) {
                $row = array_replace($row, $r);
            }
        } return true;
    }
}
$DB = new QueueDB();
require __DIR__ . '/../hook.php';
require __DIR__ . '/../config.php';
function check(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException($label);
    } echo "PASS $label\n";
}
function blocked(callable $fn): bool
{
    try {
        $fn();
        return false;
    } catch (RuntimeException $e) {
        return true;
    }
}
check(!plugin_multismtp_has_pending_mail(), 'empty queue');
plugin_multismtp_deactivate();
$DB->rows = [['id' => 1,'entities_id' => 2,'headers' => '{"X-Other":"preserve","x-multismtp-entity-id":"99"}'],['id' => 2,'entities_id' => 1,'headers' => '']];
check(blocked(fn() => plugin_multismtp_deactivate()), 'pending queue blocks deactivation');
check(!plugin_multismtp_uninstall(), 'pending queue blocks uninstall');
plugin_multismtp_activate();
check(importArrayFromDB($DB->rows[0]['headers']) === ['X-Other' => 'preserve','X-MultiSMTP-Entity-ID' => '2'], 'retag preserves other headers and replaces stale tag');
check(importArrayFromDB($DB->rows[1]['headers']) === ['X-MultiSMTP-Entity-ID' => '1'], 'retag unmarked mail');
$DB->fail = true;
check(blocked(fn() => plugin_multismtp_activate()), 'failed tagging aborts activation');
$old = ['host' => 'smtp.example.test','port' => 465,'security' => 'ssl','username' => 'user'];
check(!MultiSMTPConfig::credentialsChanged($old, 'smtp.example.test', 465, 'ssl', 'user'), 'unchanged credentials');
check(MultiSMTPConfig::credentialsChanged($old, 'other.example.test', 465, 'ssl', 'user'), 'host change');
check(MultiSMTPConfig::credentialsChanged($old, 'smtp.example.test', 587, 'ssl', 'user'), 'port change');
check(MultiSMTPConfig::credentialsChanged($old, 'smtp.example.test', 465, 'starttls', 'user'), 'security change');
check(MultiSMTPConfig::credentialsChanged($old, 'smtp.example.test', 465, 'ssl', 'other'), 'username change');

$DB->rows = [];
check(MultiSMTPConfig::read(123)['mode'] === 'global', 'unconfigured entity uses global SMTP');
$DB->rows = [['id' => 1,'entities_id' => 123,'mode' => 'inherit']];
check(MultiSMTPConfig::read(123)['mode'] === 'inherit', 'explicit inheritance preserved');
$DB->rows = [['id' => 1,'entities_id' => 123,'mode' => 'custom']];
check(MultiSMTPConfig::read(123)['mode'] === 'custom', 'explicit custom mode preserved');
