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

    public static function smtpCode(Throwable $error): ?int
    {
        for ($current = $error; $current !== null; $current = $current->getPrevious()) {
            if (!$current instanceof \Symfony\Component\Mailer\Exception\TransportExceptionInterface) {
                continue;
            }
            $code = (int) $current->getCode();
            if ($code >= 400 && $code <= 599) {
                return $code;
            }
            if (preg_match('/but got code "([45][0-9]{2})"/i', $current->getMessage(), $matches)) {
                return (int) $matches[1];
            }
        }
        return null;
    }

    public static function enhancedCode(Throwable $error): ?string
    {
        $code = self::smtpCode($error);
        if ($code === null) {
            return null;
        }
        for ($current = $error; $current !== null; $current = $current->getPrevious()) {
            if ($current instanceof \Symfony\Component\Mailer\Exception\TransportExceptionInterface
                && preg_match('/\b' . $code . '[ -]([45]\.[0-9]{1,3}\.[0-9]{1,3})\b/', $current->getMessage(), $matches)
                && $matches[1][0] === (string) intdiv($code, 100)) {
                return $matches[1];
            }
        }
        return null;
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
        if (str_contains($message, 'authenticat') || in_array(self::smtpCode($error), [530, 534, 535, 538], true)) {
            return 'authentication';
        }
        if (str_contains($message, 'connection') || str_contains($message, 'connect to')) {
            return 'connection';
        }
        if (str_contains($message, 'entity header')) {
            return 'entity_header';
        }
        $code = self::smtpCode($error);
        if ($code !== null) {
            $enhanced = self::enhancedCode($error);
            if ($enhanced === '5.1.1') {
                return 'recipient_unknown';
            }
            if ($enhanced === '5.1.7' || $enhanced === '5.1.8') {
                return 'sender_address_invalid';
            }
            if ($enhanced !== null && preg_match('/^[45]\.7\./', $enhanced)) {
                return 'policy_rejection';
            }
            return match ($code) {
                421 => 'service_unavailable',
                450, 451, 452 => 'temporary_rejection',
                550, 551, 552, 553, 554 => 'message_rejected',
                default => $code < 500 ? 'smtp_temporary_failure' : 'smtp_permanent_failure',
            };
        }
        return $error instanceof \Symfony\Component\Mailer\Exception\TransportExceptionInterface ? 'smtp_transport' : 'internal';
    }

    private static function write(string $severity, string $event, array $connection = []): void
    {
        try {
            $level = self::level();
            if ($level === 'off' || ($severity === 'INFO' && $level !== 'verbose')) {
                return;
            }
            if ($level === 'verbose' && isset($connection['host'], $connection['port'], $connection['security'])
                && preg_match('/^[a-zA-Z0-9][a-zA-Z0-9.-]{0,252}$/D', (string) $connection['host'])
                && (int) $connection['port'] >= 1 && (int) $connection['port'] <= 65535
                && in_array($connection['security'], ['ssl', 'starttls', 'none'], true)) {
                $event .= sprintf(' host=%s port=%d security=%s', $connection['host'], $connection['port'], $connection['security']);
            }
            Toolbox::logInFile('multismtp', '[' . $severity . '] ' . $event . "\n");
        } catch (Throwable $ignored) {
            // Logging must not cause duplicate delivery or prevent mail submission.
        }
    }

    public static function delivery(int $entity, string $profile, bool $test, float $started, ?Throwable $error = null, array $connection = []): void
    {
        $event = sprintf('entity=%d profile=%s operation=%s result=%s duration_ms=%d', $entity, $profile, $test ? 'test' : 'mail', $error === null ? 'submitted' : 'failed', (int) round((microtime(true) - $started) * 1000));
        if ($error !== null) {
            $event .= ' reason=' . self::reason($error);
            $code = self::smtpCode($error);
            if ($code !== null) {
                $event .= ' smtp_code=' . $code;
            }
            $enhanced = self::enhancedCode($error);
            if ($enhanced !== null) {
                $event .= ' smtp_enhanced=' . $enhanced;
            }
        }
        self::write($error === null ? 'INFO' : 'ERROR', $event, $connection);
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
