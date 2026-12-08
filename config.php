<?php

final class MultiSMTPConfig
{
    public const TABLE = 'glpi_plugin_multismtp_configs';
    public const RIGHT = 'plugin_multismtp_config';
    public const ROTATE_PASSWORD = 256;
    public static function canTest(Entity $entity): bool
    {
        return self::canView($entity);
    }
    public static function canRotatePassword(Entity $entity): bool
    {
        return self::canView($entity)
            && $entity->can($entity->getID(), UPDATE)
            && (Session::haveRight(self::RIGHT, UPDATE) || Session::haveRight(self::RIGHT, self::ROTATE_PASSWORD));
    }
    public static function hasOwnAuthenticatedProfile(array $row): bool
    {
        return isset($row['id']) && $row['mode'] === 'custom'
            && $row['username'] !== '' && in_array($row['security'], ['ssl','starttls'], true);
    }
    public static function rotatePassword(Entity $entity, $password): void
    {
        global $DB;
        if (!self::canRotatePassword($entity) || !is_string($password) || $password === '') {
            throw new RuntimeException('Invalid password change');
        }
        $id = (int) $entity->getID();
        $row = self::read($id);
        if (!self::hasOwnAuthenticatedProfile($row)) {
            throw new RuntimeException('No local authenticated SMTP profile');
        }
        $encrypted = (new GLPIKey())->encrypt($password);
        if (!is_string($encrypted) || $encrypted === '' || $encrypted === $password) {
            throw new RuntimeException('Unable to encrypt SMTP password');
        }
        // Only update the password on the existing local profile; never use POST connection settings.
        if (!$DB->update(self::TABLE, ['password' => $encrypted], [
            'id' => $row['id'],'entities_id' => $id,'mode' => 'custom',
            'host' => $row['host'],'port' => $row['port'],'security' => $row['security'],'username' => $row['username'],
        ])) {
            throw new RuntimeException('Unable to save SMTP password');
        }
    }
    public static function canView(Entity $entity): bool
    {
        return Session::haveRight(self::RIGHT, READ)
            && Session::haveAccessToEntity((int) $entity->getID())
            && $entity->can($entity->getID(), READ);
    }
    public static function canManage(Entity $entity): bool
    {
        return self::canView($entity)
            && Session::haveRight(self::RIGHT, UPDATE)
            && $entity->can($entity->getID(), UPDATE);
    }
    public static function canGrant(): bool
    {
        return Session::haveRight('profile', UPDATE)
            && Session::haveRight('config', UPDATE)
            && Session::haveAccessToEntity(0);
    }
    public static function read(int $id): array
    {
        global $DB;
        $defaults = ['entities_id' => $id,'mode' => 'inherit','host' => '','port' => 587,'security' => 'starttls','username' => '','password' => '','verify_peer' => 1,'envelope_sender' => ''];
        foreach ($DB->request(['FROM' => self::TABLE,'WHERE' => ['entities_id' => $id]]) as $row) {
            return $row + $defaults;
        }
        return $defaults;
    }
    public static function resolve(int $id): array
    {
        $seen = [];
        while (true) {
            if (isset($seen[$id])) {
                throw new RuntimeException('MultiSMTP: entity inheritance loop');
            }
            $seen[$id] = true;
            $entity = new Entity();
            if (!$entity->getFromDB($id)) {
                throw new RuntimeException('MultiSMTP: unknown entity');
            }
            $row = self::read($id);
            if ($row['mode'] === 'custom' || $row['mode'] === 'global') {
                return $row;
            }
            if ($row['mode'] !== 'inherit') {
                throw new RuntimeException('MultiSMTP: invalid mode');
            }
            if ($id === 0) {
                $row['mode'] = 'global';
                return $row;
            }
            $id = (int) $entity->fields['entities_id'];
        }
    }
    public static function credentialsChanged(array $old, string $host, int $port, string $security, string $username): bool
    {
        return $old['host'] !== $host || (int) $old['port'] !== $port || $old['security'] !== $security || $old['username'] !== $username;
    }
    public static function save(int $id, array $post): void
    {
        global $DB;
        // Reject malformed form fields rather than coercing arrays to strings.
        foreach (['mode','host','port','security','username','password','envelope_sender','clear_password'] as $field) {
            if (isset($post[$field]) && !is_string($post[$field]) && !is_int($post[$field])) {
                throw new RuntimeException('Invalid SMTP configuration field');
            }
        }
        $old = self::read($id);
        $mode = (string) ($post['mode'] ?? '');
        if (!in_array($mode, ['inherit','global','custom'], true)) {
            throw new RuntimeException('Invalid mode');
        }
        $row = ['entities_id' => $id,'mode' => $mode];
        if ($mode === 'custom') {
            $host = trim((string) ($post['host'] ?? ''));
            $port = filter_var($post['port'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1,'max_range' => 65535]]);
            $security = (string) ($post['security'] ?? '');
            $username = trim((string) ($post['username'] ?? ''));
            $sender = trim((string) ($post['envelope_sender'] ?? ''));
            if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9.-]{0,252}$/D', $host) || !$port || !in_array($security, ['none','starttls','ssl'], true)) {
                throw new RuntimeException('Invalid SMTP host, port or security');
            }
            if (strlen($username) > 255 || ($sender !== '' && !GLPIMailer::validateAddress($sender))) {
                throw new RuntimeException('Invalid username or envelope sender');
            }
            // Never reuse a saved secret against a changed SMTP endpoint or identity.
            if ($username !== '' && (string) ($post['password'] ?? '') === '' && self::credentialsChanged($old, $host, (int) $port, $security, $username)) {
                throw new RuntimeException('Re-enter the SMTP password after changing connection settings');
            }
            $password = (string) $old['password'];
            if (!empty($post['clear_password'])) {
                $password = '';
            }
            if ((string) ($post['password'] ?? '') !== '') {
                $password = (new GLPIKey())->encrypt((string) $post['password']);
                if ($password === '') {
                    throw new RuntimeException('Unable to encrypt SMTP password');
                }
            }
            if ($username === '') {
                $password = '';
            }
            if ($username !== '' && $password === '') {
                throw new RuntimeException('SMTP password required');
            }
            if ($username !== '' && $security === 'none') {
                throw new RuntimeException('SMTP authentication requires TLS');
            }
            $row += ['host' => $host,'port' => $port,'security' => $security,'username' => $username,'password' => $password,'verify_peer' => 1,'envelope_sender' => $sender];
        }
        if (isset($old['id'])) {
            $ok = $DB->update(self::TABLE, $row, ['id' => $old['id']]);
        } else {
            $ok = $DB->insert(self::TABLE, $row + ['password' => '']);
        }
        if (!$ok) {
            throw new RuntimeException('Unable to save SMTP configuration');
        }
    }
}
