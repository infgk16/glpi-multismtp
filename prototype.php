<?php

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\RawMessage;
use Symfony\Component\Mime\Email;

function plugin_multismtp_tag(CommonDBTM $item): void
{
    if (!is_array($item->input)) {
        return;
    }
    if (($item->input['mode'] ?? '') !== 'mailing') {
        return;
    }
    $headers = $item->input['headers'] ?? [];
    if (!is_array($headers)) {
        $headers = importArrayFromDB($headers);
    }
    if (!is_array($headers)) {
        $headers = [];
    }
    foreach (array_keys($headers) as $key) {
        if (strcasecmp((string) $key, 'X-MultiSMTP-Entity-ID') === 0) {
            unset($headers[$key]);
        }
    }
    $headers['X-MultiSMTP-Entity-ID'] = (string) ($item->input['entities_id'] ?? 0);
    $item->input['headers'] = $headers;
}

// Symfony 6.4 has no mandatory STARTTLS option. Guard each SMTP session.
final class MultiSMTPRequiredTlsTransport extends \Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport
{
    private bool $startAccepted = false;
    private bool $encrypted = false;
    public function executeCommand(string $command, array $codes): string
    {
        if (str_starts_with($command, 'HELO ')) {
            $this->startAccepted = $this->encrypted = false;
            $response = parent::executeCommand($command, $codes);
            if (!$this->encrypted) {
                throw new TransportException('MultiSMTP: mandatory STARTTLS unavailable');
            }
            return $response;
        }
        if (!$this->encrypted && preg_match('/^(AUTH|MAIL|RCPT|DATA)\b/i', $command)) {
            throw new TransportException('MultiSMTP: refusing SMTP command before mandatory STARTTLS');
        }
        $response = parent::executeCommand($command, $codes);
        if ($command === "STARTTLS\r\n") {
            $this->startAccepted = true;
        }
        // Symfony 6.4 performs and checks the TLS handshake before the second EHLO.
        if ($this->startAccepted && str_starts_with($command, 'EHLO ')) {
            $this->encrypted = true;
        }
        return $response;
    }
}

final class MultiSMTPRoutingTransport implements TransportInterface
{
    private array $pool = [];
    public function __toString(): string
    {
        return 'multismtp';
    }
    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        if (!$message instanceof Email) {
            throw new TransportException('MultiSMTP: expected Email');
        }
        $headers = $message->getHeaders();
        $header = $headers->get('X-MultiSMTP-Entity-ID');
        if (!$header || !ctype_digit($header->getBodyAsString())) {
            $error = new TransportException('MultiSMTP: missing or invalid entity header; tag existing queue first');
            MultiSMTPLogger::invalidHeader($error);
            throw $error;
        }
        $id = (int) $header->getBodyAsString();
        $headers->remove('X-MultiSMTP-Entity-ID');
        return $this->deliver($id, $message);
    }
    public function deliver(int $id, Email $message, bool $test = false): ?SentMessage
    {
        $started = microtime(true);
        $profile = 'unresolved';
        $key = null;
        $connection = [];
        try {
            $row = MultiSMTPConfig::resolve($id);
            $key = $row['mode'] === 'global' ? 'global' : 'entity:' . $row['entities_id'];
            $profile = $row['mode'] === 'global' ? 'global' : ((int) $row['entities_id'] === $id ? 'custom' : 'inherited:' . (int) $row['entities_id']);
            if ($row['mode'] === 'custom') {
                $connection = array_intersect_key($row, array_flip(['host', 'port', 'security']));
            }
            $result = $this->sendProfile($key, $row, $message);
        } catch (\Throwable $e) {
            if ($key !== null) {
                unset($this->pool[$key]);
            }
            MultiSMTPLogger::delivery($id, $profile, $test, $started, $e, $connection);
            throw $e;
        }
        MultiSMTPLogger::delivery($id, $profile, $test, $started, null, $connection);
        return $result;
    }
    private function sendProfile(string $key, array $row, Email $message): ?SentMessage
    {
        global $CFG_GLPI;
        if (!isset($this->pool[$key])) {
            if ($row['mode'] === 'global') {
                $transport = Transport::fromDsn(GLPIMailer::buildDsn(true));
                if ((int) $CFG_GLPI['smtp_mode'] === MAIL_SMTPOAUTH && $transport instanceof \Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport) {
                    $transport->setAuthenticators([new \Symfony\Component\Mailer\Transport\Smtp\Auth\XOAuth2Authenticator()]);
                }
            } else {
                if ($row['security'] === 'starttls' && !method_exists(\Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport::class, 'setRequireTls')) {
                    $transport = new MultiSMTPRequiredTlsTransport($row['host'], (int) $row['port'], false);
                } else {
                    $transport = new \Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport($row['host'], (int) $row['port'], $row['security'] === 'ssl');
                }
                if (method_exists($transport, 'setAutoTls')) {
                    $transport->setAutoTls($row['security'] === 'starttls');
                } elseif ($row['security'] === 'none') {
                    // Legacy Symfony: use basic SMTP to prevent opportunistic STARTTLS.
                    if ($row['username'] !== '') {
                        throw new TransportException('MultiSMTP: SMTP authentication requires TLS');
                    }
                    $stream = new \Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream();
                    $stream->setHost($row['host']);
                    $stream->setPort((int) $row['port']);
                    $stream->disableTls();
                    $transport = new \Symfony\Component\Mailer\Transport\Smtp\SmtpTransport($stream);
                }
                if ($row['security'] === 'starttls' && method_exists($transport, 'setRequireTls')) {
                    $transport->setRequireTls(true);
                }
                $transport->getStream()->setStreamOptions(['ssl' => ['verify_peer' => true,'verify_peer_name' => true,'crypto_method' => STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT]]);
                if ($row['username'] !== '') {
                    $password = (new GLPIKey())->decrypt($row['password']);
                    if ($password === null || $password === '' || $password === $row['password']) {
                        throw new TransportException('MultiSMTP: unable to decrypt SMTP password');
                    }
                    $transport->setUsername($row['username']);
                    $transport->setPassword($password);
                }
            }
            if (method_exists($transport, 'getStream')) {
                $transport->getStream()->setTimeout(10);
            }
            $this->pool[$key] = $transport;
        }
        if ($row['mode'] === 'custom') {
            $message->getHeaders()->remove('Sender');
            $envelope = Envelope::create($message);
            if ($row['envelope_sender'] !== '') {
                $envelope = new Envelope(new \Symfony\Component\Mime\Address($row['envelope_sender']), $envelope->getRecipients());
            }
        }
        return $this->pool[$key]->send($message, $envelope ?? null);
    }
}
final class MultiSMTPRoutingMailer extends GLPIMailer
{
    private ?GLPIMailer $current = null;
    private TransportInterface $routing;
    public function __construct(TransportInterface $routing)
    {
        $this->routing = $routing;
        parent::__construct($routing);
    }
    public function getEmail(): Email
    {
        $this->current = new GLPIMailer($this->routing);
        return $this->current->getEmail();
    }
    public function send()
    {
        return $this->current->send();
    }
    public function getError(): ?string
    {
        return $this->current?->getError();
    }
    public function getDebug(): ?string
    {
        return $this->current?->getDebug();
    }
}
function plugin_multismtp_boot(): void
{
    NotificationEventMailing::setMailer(new MultiSMTPRoutingMailer(new MultiSMTPRoutingTransport()));
}
