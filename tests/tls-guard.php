<?php

// Isolated guard test using a simulated Symfony SMTP command flow, not a network test.

namespace Symfony\Component\Mailer\Exception { class TransportException extends \RuntimeException {} }

namespace Symfony\Component\Mailer\Transport { interface TransportInterface extends \Stringable
{
    public function send(\Symfony\Component\Mime\RawMessage $message, ?\Symfony\Component\Mailer\Envelope $envelope = null): ?\Symfony\Component\Mailer\SentMessage;
} }

namespace Symfony\Component\Mailer\Transport\Smtp {
    class EsmtpTransport
    {
        public bool $offer = true;
        public bool $handshake = true;
        public bool $auth = true;
        public array $wire = [];
        public function executeCommand(string $command, array $codes): string
        {
            if (str_starts_with($command, 'HELO ')) {
                $this->executeCommand("EHLO test\r\n", [250]);
                if ($this->offer) {
                    $this->executeCommand("STARTTLS\r\n", [220]);
                    if (!$this->handshake) {
                        throw new \RuntimeException('handshake failed');
                    }
                    $this->executeCommand("EHLO test\r\n", [250]);
                }
                if ($this->auth) {
                    $this->executeCommand("AUTH PLAIN secret\r\n", [235]);
                }
                return '250';
            }
            $this->wire[] = $command;
            return '250';
        }
    }
}

namespace {
    if (PHP_SAPI !== "cli") {
        exit;
    }
    class GLPIMailer {}
    require __DIR__ . '/../prototype.php';
    function check(bool $ok, string $label): void
    {
        if (!$ok) {
            throw new \RuntimeException($label);
        } echo "PASS $label\n";
    }
    function blocked(callable $fn): bool
    {
        try {
            $fn();
            return false;
        } catch (\RuntimeException $e) {
            return true;
        }
    }
    $t = new MultiSMTPRequiredTlsTransport();
    $t->executeCommand("HELO test\r\n", [250]);
    $t->executeCommand("MAIL FROM:<a@test>\r\n", [250]);
    check(count($t->wire) === 5, 'successful TLS permits AUTH and MAIL');
    $t->offer = false;
    $t->wire = [];
    check(blocked(fn() => $t->executeCommand("HELO test\r\n", [250])), 'reconnect without STARTTLS blocked');
    check(count($t->wire) === 1, 'no AUTH on plaintext connection');
    check(blocked(fn() => $t->executeCommand("MAIL FROM:<a@test>\r\n", [250])), 'plaintext MAIL blocked');
    $t->auth = false;
    check(blocked(fn() => $t->executeCommand("HELO test\r\n", [250])), 'no-auth server without TLS blocked');
    $t->offer = true;
    $t->handshake = false;
    check(blocked(fn() => $t->executeCommand("HELO test\r\n", [250])), 'failed handshake blocked');
}
