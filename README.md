# MultiSMTP for GLPI

[Русская документация](README.ru.md)

![MultiSMTP logo](images/logo.png)

Entity-specific SMTP profiles with native GLPI notification queue and templates.
Created and maintained by **infgk16**. Developed with assistance from OpenAI ChatGPT.
License: GPL-3.0-or-later. First public release: **0.9.7** (pre-1.0). Target: GLPI 11.0.x (Symfony Mailer 6.4 integration); other GLPI branches are not supported. The maintainer reports several days of successful real-system use of the 0.9.5 baseline. Version 0.9.7 retains that SMTP implementation; the changes are release metadata, documentation and packaging. Feedback from other GLPI installations and wider compatibility/security checks will inform the 1.0.0 release.

## Installation

Download the versioned `glpi-multismtp-0.9.7.tar.gz` from [Releases](https://github.com/infgk16/glpi-multismtp/releases) rather than GitHub's automatically generated source archive. Verify `SHA256SUMS`, extract into GLPI's `plugins/` directory so that `plugins/multismtp/setup.php` exists, then install and enable via Setup > Plugins. Grant permissions under Administration > Profiles > MultiSMTP; configure SMTP under Administration > Entities > SMTP. Set From and Reply-To in the entity's GLPI notification settings. Send a test message using saved settings before enabling normal queue processing. No separate daemon or GLPI core patch is required.

## SMTP modes
Entities without a saved profile use global GLPI settings. Select inheritance explicitly to use the parent profile, or custom SMTP to configure local settings. Existing saved profiles are preserved. Previously unconfigured entities that implicitly inherited a custom parent now use global SMTP; explicitly select inheritance if desired. Connection fields appear only in custom mode in modern browsers supporting CSS :has(); older browsers may show them in all modes. The server ignores local connection values outside custom mode. Test mail uses saved settings.

## Logging
Root entity > SMTP: global logging level, restricted to global configuration administrators. Default: errors and audit. Detailed adds successful SMTP submissions and duration; off disables the plugin log. See files/_log/multismtp.log (or configured GLPI log directory). SMTP failures include numeric SMTP and enhanced status codes when available. Detailed logging includes validated custom SMTP host, port and encryption. Error categories are intentionally sanitized; no raw SMTP replies, addresses or credentials are recorded by this logger. Native GLPI logging is unchanged. For a Git checkout, compile updated translations with `msgfmt locales/ru_RU.po -o locales/ru_RU.mo` (and similarly for en_GB); release packages contain compiled translations.

## Upgrade
Pause queue processing and notification creation (maintenance window), back up database and plugin directory, disable plugin, replace directory, install/update and enable. Do not uninstall during upgrade: uninstall deletes all SMTP profiles and passwords. Verify configuration before resuming mail. Existing active queue entries are tagged during installation/update.

## Security
Custom TLS profiles require certificate verification and TLS 1.2 or newer. Plain SMTP is for test environments without authentication only. STARTTLS on Symfony 6.4 uses a command guard that denies authentication or message delivery without successful TLS negotiation. No automatic fallback on SMTP errors. Global mode uses native GLPI transport and its settings. Configure From and Reply-To in entity notification settings. Envelope sender is separate from the visible From header. Custom OAuth is not implemented.

## Limitations
This release has not yet been approved for the GLPI Marketplace. The normal GLPI activate hook retags existing pending mail; normal deactivation and uninstall refuse a nonempty pending mail queue. Pause notification creation and workers before lifecycle operations: the check is not atomic. GLPI-wide plugin suspension, upgrades, manual file removal and other bypasses can still send queued mail through the global transport and expose the internal entity header. Do not suspend plugins while mail is pending. Do not use with other plugins overriding NotificationEventMailing::setMailer(); automatic conflict detection is not implemented. The integration uses GLPI setMailer and must be retested after GLPI updates. SMTP rights are assigned in Administration > Profiles > MultiSMTP; grant update only to trusted users. Four access levels: none, read/test, read/test/password rotation, full access. Password rotation requires native entity update rights and a local authenticated SMTP profile. Tests use saved configuration, including inherited profiles. Grant read/test only to trusted staff; it permits outbound test mail. Changing host, port, security or username requires re-entering the password for authenticated profiles. Uninstall deletes SMTP profiles and rights. English/Russian gettext catalogs are included. Marketplace installation and full security review remain pending.

## Tests
`php tests/tls-guard.php` runs six simulated SMTP command guard checks, not a real SMTP session. Run `php tests/access.php` for eleven isolated authorization checks. Run `php tests/install-rights.php` for default rights checks and PHP lint on all files. These isolated checks do not replace integration tests. Repeat live TLS certificate rejection, STARTTLS downgrade, mixed queue, inheritance, permissions/CSRF, lifecycle and Marketplace installation tests on the intended GLPI patch release.

On install/update, GLPI super-admin profiles with configuration update permission receive read/update if their MultiSMTP right is missing or zero. Existing nonzero rights and other profiles are preserved. Entity checks remain in force.

Run `php tests/lifecycle.php` for isolated queue lifecycle and credential-change checks.
