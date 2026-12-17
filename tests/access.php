<?php

if (PHP_SAPI !== 'cli') {
    exit;
}
const READ = 1;
const UPDATE = 2;
class Entity
{
    public function __construct(private int $id, private int $rights = 3) {}
    public function getID(): int
    {
        return $this->id;
    }
    public function can($id, $right): bool
    {
        return ($this->rights & $right) === $right;
    }
}
class Session
{
    public static array $rights = ['plugin_multismtp_config' => 3,'config' => 2,'profile' => 2];
    public static array $entities = [0,1];
    public static function haveRight($name, $right): bool
    {
        return ((self::$rights[$name] ?? 0) & $right) === $right;
    }
    public static function haveAccessToEntity($id): bool
    {
        return in_array($id, self::$entities, true);
    }
}
require __DIR__ . '/../config.php';
function check(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException($label);
    } echo "PASS $label\n";
}
check(MultiSMTPConfig::canManage(new Entity(1)), 'global admin');
check(MultiSMTPConfig::canGrant(), 'global rights administration');
check(!MultiSMTPConfig::canView(new Entity(2)), 'foreign entity read denied');
check(!MultiSMTPConfig::canManage(new Entity(2)), 'foreign entity write denied');
check(!MultiSMTPConfig::canManage(new Entity(1, READ)), 'entity update denied');
Session::$entities = [1];
Session::$rights['config'] = 0;
check(MultiSMTPConfig::canManage(new Entity(1)), 'delegated administrator without root or config right');
check(!MultiSMTPConfig::canGrant(), 'delegated administrator cannot grant rights');
Session::$rights['plugin_multismtp_config'] = READ;
check(MultiSMTPConfig::canView(new Entity(1)), 'read only view');
check(!MultiSMTPConfig::canManage(new Entity(1)), 'read only write denied');
check(MultiSMTPConfig::canTest(new Entity(1, READ)), 'read only test allowed');
check(!MultiSMTPConfig::canRotatePassword(new Entity(1)), 'read only rotation denied');
check(!MultiSMTPConfig::canTest(new Entity(2)), 'foreign entity test denied');
Session::$rights['plugin_multismtp_config'] = READ | MultiSMTPConfig::ROTATE_PASSWORD;
check(MultiSMTPConfig::canRotatePassword(new Entity(1)), 'rotation grant');
check(!MultiSMTPConfig::canManage(new Entity(1)), 'rotation cannot change configuration');
check(!MultiSMTPConfig::canRotatePassword(new Entity(2)), 'foreign entity rotation denied');
check(!MultiSMTPConfig::canRotatePassword(new Entity(1, READ)), 'native entity update required for rotation');
check(MultiSMTPConfig::canTest(new Entity(1)), 'rotation test allowed');
check(!MultiSMTPConfig::hasOwnAuthenticatedProfile(['id' => 1,'mode' => 'inherit','username' => 'user','security' => 'ssl']), 'inherited profile cannot rotate');
check(!MultiSMTPConfig::hasOwnAuthenticatedProfile(['id' => 1,'mode' => 'global','username' => 'user','security' => 'ssl']), 'global profile cannot rotate');
check(!MultiSMTPConfig::hasOwnAuthenticatedProfile(['id' => 1,'mode' => 'custom','username' => '','security' => 'ssl']), 'unauthenticated profile cannot rotate');
check(MultiSMTPConfig::hasOwnAuthenticatedProfile(['id' => 1,'mode' => 'custom','username' => 'user','security' => 'ssl']), 'local authenticated profile can rotate');
Session::$rights['plugin_multismtp_config'] = UPDATE;
check(!MultiSMTPConfig::canManage(new Entity(1)), 'update without read denied');
Session::$rights['plugin_multismtp_config'] = 0;
check(!MultiSMTPConfig::canView(new Entity(1)), 'no rights denied');
