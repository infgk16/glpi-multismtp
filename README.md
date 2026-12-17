# MultiSMTP for GLPI

[Русская документация](README.ru.md) · [Download](https://github.com/infgk16/glpi-multismtp/releases/latest) · [Changelog](CHANGELOG.md)

![MultiSMTP logo](images/logo.png)

**Send GLPI notifications through different SMTP servers and email accounts for each entity.**

MultiSMTP extends the native GLPI email notification system with per-entity outgoing SMTP configuration. It is designed for managed service providers (MSPs), IT outsourcing companies and multi-entity organizations that share one GLPI installation but need separate outgoing mail accounts.

[![GLPI 11.0.x](https://img.shields.io/badge/GLPI-11.0.x-blue)](https://github.com/glpi-project/glpi) [![Release](https://img.shields.io/github/v/release/infgk16/glpi-multismtp)](https://github.com/infgk16/glpi-multismtp/releases/latest) [![License GPL-3.0-or-later](https://img.shields.io/badge/license-GPL--3.0--or--later-blue)](LICENSE)

## Why MultiSMTP?

A shared GLPI installation normally uses one global outgoing mail transport. MultiSMTP lets each entity use its own SMTP server and credentials while keeping GLPI's notification templates, native queue, retries and notification settings.

For example, an IT service provider supporting several customers can route their notifications through their respective mail systems instead of using a single shared SMTP account.

| Entity in GLPI | SMTP mode | Outgoing account (example) |
| --- | --- | --- |
| Customer A | Individual | support@customer-a.example |
| Customer B | Individual | helpdesk@customer-b.example |
| Customer B / Branch | Inherit | Customer B's SMTP profile |
| Internal IT | Global | GLPI's configured mail account |

The plugin changes **outgoing email transport**, not inbound mail receivers, ticket creation, notification recipients or templates. Set the visible From and Reply-To in the corresponding GLPI entity notification settings in accordance with the SMTP provider's policy.

## Key features

- Individual SMTP host, port, security and authentication per entity.
- Three modes: global GLPI settings, explicit parent inheritance, individual SMTP.
- Native GLPI email notification queue and existing notification templates.
- TLS (implicit TLS or STARTTLS) with certificate verification and encrypted SMTP password storage using the GLPI encryption key.
- Delegated permissions: read and test, password rotation, or full SMTP management.
- Test email using saved settings; configurable delivery and audit logging.
- English and Russian interfaces.
- No modification of GLPI core and no separate SMTP relay or daemon required.

## Screenshots

### Individual SMTP settings

![Entity SMTP configuration](images/entity-smtp.webp)

Example configuration with demonstration credentials. The selected Custom SMTP mode has not yet been saved, so the effective profile still shows the global GLPI settings.

### Profile permissions

![MultiSMTP profile permissions](images/profile-rights.webp)

## Compatibility

| Component | Support |
| --- | --- |
| GLPI | 11.0.x |
| Mailer | Native GLPI integration (Symfony Mailer 6.4) |
| SMTP authentication | Username/password over TLS; custom OAuth is not implemented |
| License | GPL-3.0-or-later |

Version **0.9.7** is the first public release (pre-1.0), based on the 0.9.5 implementation successfully used on the maintainer's real GLPI installation. Wider deployment and compatibility/security feedback will inform 1.0.0. Marketplace approval and exhaustive integration/security testing are still pending.

## Installation

1. Download the versioned installation archive and checksum from [Releases](https://github.com/infgk16/glpi-multismtp/releases/latest). Do not use GitHub's automatically generated source archives.
2. Verify the SHA-256 checksum. On Linux with GNU coreutils, for 0.9.7:

   ```bash
   sha256sum -c SHA256SUMS
   ```

   On FreeBSD, run `sha256 glpi-multismtp-0.9.7.tar.gz` and compare the resulting digest with `SHA256SUMS`.

3. Extract the archive into the GLPI `plugins/` directory (replace the example path with your installation path):

   ```bash
   tar -xzf glpi-multismtp-0.9.7.tar.gz -C /path/to/glpi/plugins/
   ```

   Confirm that `plugins/multismtp/setup.php` exists and that ownership and permissions match your GLPI installation.
4. In GLPI, open **Setup > Plugins**, install and enable MultiSMTP.
5. Under **Administration > Profiles > MultiSMTP**, grant appropriate access to trusted administrators.
6. Under **Administration > Entities > SMTP**, select the required mode, configure the SMTP connection if needed, save and send a test message.
7. Verify real notifications for the relevant entities before relying on the plugin in production.

## Configuration

### SMTP modes

| Mode | Behavior |
| --- | --- |
| Global GLPI settings | Use the native global GLPI mail transport. This is the default for entities without a saved profile. |
| Inherit | Explicitly use the effective settings of the parent entity. |
| Individual | Use the local entity's configured SMTP server and credentials. |

Existing saved profiles are preserved. Previously unconfigured entities that implicitly inherited a custom parent now use global SMTP; explicitly select inheritance to retain that behavior. Connection fields appear only in individual mode in browsers supporting CSS `:has()`; older browsers may show them in all modes. The server ignores local connection values outside individual mode. Tests use saved settings.

### Permissions

Assign access under **Administration > Profiles > MultiSMTP**:

| Access | Allowed actions |
| --- | --- |
| None | No access |
| Read / test | View settings and send a test message |
| Read / test / password rotation | Also rotate the password of a local authenticated SMTP profile |
| Full | Manage SMTP settings |

Native GLPI entity rights still apply; password rotation and configuration changes require native entity update rights. Grant all access only to trusted staff: even read/test allows outbound test mail using saved settings, including inherited profiles. Only trusted global administrators can assign MultiSMTP rights. On install/update, GLPI super-admin profiles with configuration update permission receive read/update if their MultiSMTP right is missing or zero; existing nonzero rights and other profiles are preserved.

### Logging

Configure the global logging level at **Root entity > SMTP** (global configuration administrators only):

- **Off:** disables the plugin log.
- **Errors and audit (default):** failed SMTP submissions and audit records of configuration changes.
- **Detailed:** also logs successful SMTP submissions, duration and validated custom SMTP host, port and encryption.

Logs are stored in `files/_log/multismtp.log` (or the configured GLPI log directory). Failures include SMTP and enhanced status codes when available. The plugin logger deliberately excludes raw SMTP replies, email addresses and credentials; native GLPI logging is unchanged. Detailed logs can contain infrastructure hostnames, so restrict access to them.

## Upgrade and uninstall

**Do not uninstall the plugin during an upgrade:** uninstalling deletes all SMTP profiles, passwords and plugin rights.

1. Schedule a maintenance window, pause notification creation and queue workers, and drain pending email.
2. Back up the GLPI database and the plugin directory.
3. Disable MultiSMTP, replace its directory with the new release, run the plugin update and enable it.
4. Verify configuration and routing before resuming mail.

Existing pending email is tagged during installation/update and normal activation. Normal deactivation and uninstall refuse a nonempty pending email queue. The check is not atomic; stop notification creation and workers first. If notifications accumulated while the plugin was disabled, ensure the queue retagging mechanism completes before resuming delivery.

## Security and known limitations

- Individual TLS profiles require certificate verification and TLS 1.2 or newer. Plain SMTP is intended for isolated test environments without authentication only.
- On Symfony 6.4, the STARTTLS command guard denies authentication or message delivery without successful TLS negotiation. No automatic fallback occurs on SMTP errors. Global mode uses the native GLPI transport and its settings.
- Changing host, port, security or username requires re-entering the password of authenticated profiles. Restrict SMTP egress at the network layer, and protect database backups and GLPI encryption keys.
- Configure From and Reply-To in GLPI entity notification settings. The SMTP envelope sender is separate from the visible From header. Custom OAuth is not implemented.
- GLPI-wide plugin suspension, upgrades, manual file removal and other bypasses can still send queued mail through the global transport and expose the internal entity header. Do not suspend plugins while mail is pending.
- Do not use MultiSMTP with other plugins overriding `NotificationEventMailing::setMailer()`. Automatic conflict detection is not implemented. Retest the integration after GLPI updates.
- Installation through the GLPI Marketplace has not yet been independently verified or approved. Test the intended GLPI patch release before deploying.

## Support and development

Report issues through [GitHub Issues](https://github.com/infgk16/glpi-multismtp/issues). Include your GLPI/PHP version, plugin version, SMTP mode and sanitized error details. Never include passwords, encryption keys or real notification content. Report security issues privately as described in [SECURITY.md](SECURITY.md).

For a Git checkout, compile the translations:

```bash
msgfmt locales/en_GB.po -o locales/en_GB.mo
msgfmt locales/ru_RU.po -o locales/ru_RU.mo
```

Release packages already contain compiled translations.

Isolated checks (not a substitute for live GLPI/SMTP integration tests):

```bash
php tests/tls-guard.php
php tests/access.php
php tests/install-rights.php
php tests/lifecycle.php
find . -name '*.php' -print0 | xargs -0 -n1 php -l
```

Repeat live certificate rejection, STARTTLS downgrade/reconnect, mixed-entity queue, inheritance, permissions/CSRF, lifecycle and Marketplace installation tests on the intended GLPI patch release.

## License and author

GPL-3.0-or-later. Created and maintained by **infgk16**, developed with assistance from OpenAI ChatGPT.
