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

class Config
{
    public static $level = null;
    public static function getConfigurationValue($context, $name)
    {
        return self::$level;
    }
    public static function setConfigurationValues($context, $values): void
    {
        self::$level = $values['log_level'];
    }
}
class Toolbox
{
    public static array $logs = [];
    public static function logInFile($file, $message): void
    {
        self::$logs[] = $message;
    }
}
require __DIR__ . '/../logger.php';
check(MultiSMTPLogger::level() === 'errors', 'default log level');
MultiSMTPLogger::delivery(1, 'global', false, microtime(true));
check(Toolbox::$logs === [], 'errors level suppresses successful mail');
MultiSMTPLogger::delivery(1, 'global', false, microtime(true), new RuntimeException('Authentication failed example.invalid confidential-marker'));
check(count(Toolbox::$logs) === 1 && str_contains(Toolbox::$logs[0], 'reason=authentication') && !str_contains(Toolbox::$logs[0], 'confidential-marker') && !str_contains(Toolbox::$logs[0], 'example.invalid'), 'safe error category only');
MultiSMTPLogger::audit(2, 1, 'password_changed');
check(count(Toolbox::$logs) === 2, 'audit at errors level');
MultiSMTPLogger::setLevel('off');
MultiSMTPLogger::audit(2, 1, 'config_updated');
check(count(Toolbox::$logs) === 2, 'off suppresses audit');
MultiSMTPLogger::setLevel('verbose');
MultiSMTPLogger::delivery(1, 'inherited:2', true, microtime(true));
check(count(Toolbox::$logs) === 3 && str_contains(Toolbox::$logs[2], 'operation=test'), 'verbose test result');
check(blocked(fn() => MultiSMTPLogger::setLevel('invalid')), 'invalid log level rejected');

eval('namespace Symfony\Component\Mailer\Exception; interface TransportExceptionInterface extends \Throwable {} class TestTransportException extends \RuntimeException implements TransportExceptionInterface {}');
$error = new \Symfony\Component\Mailer\Exception\TestTransportException('Expected response code "250" but got code "550", with message "550 5.1.1 private-marker".', 550);
check(MultiSMTPLogger::smtpCode($error) === 550, 'SMTP response code');
check(MultiSMTPLogger::enhancedCode($error) === '5.1.1', 'enhanced SMTP response code');
check(MultiSMTPLogger::reason($error) === 'recipient_unknown', 'specific enhanced code category');
check(MultiSMTPLogger::reason(new \Symfony\Component\Mailer\Exception\TestTransportException('Rejected', 550)) === 'message_rejected', 'ambiguous rejection category');
$connection = ['host' => 'smtp.example.test', 'port' => 465, 'security' => 'ssl'];
MultiSMTPLogger::setLevel('errors');
MultiSMTPLogger::delivery(31, 'custom', true, microtime(true), $error, $connection);
$line = end(Toolbox::$logs);
check(str_contains($line, 'smtp_code=550') && str_contains($line, 'smtp_enhanced=5.1.1') && !str_contains($line, 'private-marker') && !str_contains($line, 'host='), 'errors log safe numeric codes only');
MultiSMTPLogger::setLevel('verbose');
MultiSMTPLogger::delivery(31, 'custom', true, microtime(true), $error, $connection);
check(str_contains(end(Toolbox::$logs), 'host=smtp.example.test port=465 security=ssl'), 'verbose connection metadata');
check(MultiSMTPLogger::smtpCode(new RuntimeException('internal', 550)) === null, 'non SMTP exception code ignored');
