<?php

final class MultiSMTPLogger
{
    public const LEVELS = ['off', 'errors', 'verbose'];
    private const CONTEXT = 'plugin:multismtp';

    public static function level(): string
    {
        $level = Config::getConfigurationValue(self::CONTEXT, 'log_level');
        return in_array($level, self::LEVELS, true) ? $level : 'errors';
    }

    public static function setLevel($level): void
    {
        if (!in_array($level, self::LEVELS, true)) {
            throw new RuntimeException('Invalid log level');
        }
        Config::setConfigurationValues(self::CONTEXT, ['log_level' => $level]);
        if (self::level() !== $level) {
            throw new RuntimeException('Unable to save log level');
        }
    }

    public static function reason(Throwable $error): string
    {
        // Never log raw remote replies or exception messages.
        $message = strtolower($error->getMessage());
        if (str_contains($message, 'unable to decrypt smtp password')) {
            return 'credential_decryption';
        }
        if (str_contains($message, 'starttls') || str_contains($message, 'certificate') || str_contains($message, 'crypto')) {
            return 'tls';
        }
        if (str_contains($message, 'timed out') || str_contains($message, 'timeout')) {
            return 'timeout';
        }
        if (str_contains($message, 'authenticat') || in_array((int) $error->getCode(), [530, 534, 535, 538], true)) {
            return 'authentication';
        }
        if (str_contains($message, 'connection') || str_contains($message, 'connect to')) {
            return 'connection';
        }
        if (str_contains($message, 'entity header')) {
            return 'entity_header';
        }
        return $error instanceof \Symfony\Component\Mailer\Exception\TransportExceptionInterface ? 'smtp_transport' : 'internal';
    }

    private static function write(string $severity, string $event): void
    {
        try {
            $level = self::level();
            if ($level === 'off' || ($severity === 'INFO' && $level !== 'verbose')) {
                return;
            }
            Toolbox::logInFile('multismtp', '[' . $severity . '] ' . $event . "\n");
        } catch (Throwable $ignored) {
            // Logging must not cause duplicate delivery or prevent mail submission.
        }
    }

    public static function delivery(int $entity, string $profile, bool $test, float $started, ?Throwable $error = null): void
    {
        $event = sprintf('entity=%d profile=%s operation=%s result=%s duration_ms=%d', $entity, $profile, $test ? 'test' : 'mail', $error === null ? 'submitted' : 'failed', (int) round((microtime(true) - $started) * 1000));
        if ($error !== null) {
            $event .= ' reason=' . self::reason($error);
        }
        self::write($error === null ? 'INFO' : 'ERROR', $event);
    }

    public static function audit(int $user, int $entity, string $action): void
    {
        if (in_array($action, ['config_updated', 'password_changed', 'logging_updated'], true)) {
            self::write('AUDIT', sprintf('user=%d entity=%d action=%s', $user, $entity, $action));
        }
    }

    public static function invalidHeader(Throwable $error): void
    {
        self::write('ERROR', 'operation=mail result=failed reason=' . self::reason($error));
    }
}
