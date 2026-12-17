<?php

if (PHP_SAPI !== 'cli') {
    exit;
}
const READ = 1;
const UPDATE = 2;
class Profile
{
    public static function getSuperAdminProfilesId(): array
    {
        return ['7',8,9,10];
    }
}
class ProfileRight
{
    public static array $rights = [7 => ['config' => 2],8 => ['config' => 2,'plugin_multismtp_config' => 0],9 => ['config' => 0],10 => ['config' => 2,'plugin_multismtp_config' => 1],11 => ['config' => 2,'plugin_multismtp_config' => 1],12 => ['config' => 0]];
    public static function getProfileRights($id, $names)
    {
        return array_intersect_key(self::$rights[$id], array_flip($names));
    }
    public static function cleanAllPossibleRights() {}
}
class FakeDB
{
    public function request($q)
    {
        return array_map(fn($id) => ['id' => $id], array_keys(ProfileRight::$rights));
    }
    public function insert($t, $r)
    {
        if (isset(ProfileRight::$rights[$r['profiles_id']][$r['name']])) {
            return false;
        } ProfileRight::$rights[$r['profiles_id']][$r['name']] = $r['rights'];
        return true;
    }
    public function update($t, $r, $w)
    {
        ProfileRight::$rights[$w['profiles_id']][$w['name']] = $r['rights'];
        return true;
    }
}
$DB = new FakeDB();
require __DIR__ . '/../hook.php';
if (!plugin_multismtp_init_profile_rights() || !plugin_multismtp_init_profile_rights()) {
    throw new RuntimeException('Initialization failed');
}
foreach ([7 => 3,8 => 3,9 => 0,10 => 1,11 => 1,12 => 0] as $id => $expected) {
    if (ProfileRight::$rights[$id]['plugin_multismtp_config'] !== $expected) {
        throw new RuntimeException('Wrong grant for ' . $id);
    }
    echo 'PASS default grant for profile ' . $id . PHP_EOL;
}
