# Changelog

## 0.9.7 — First public release

- Package the maintainer-tested 0.9.5 baseline; no SMTP transport, database schema or permissions changes.
- Target GLPI 11.0.x; narrow the version constraint to this maintained release series.
- Prepare bilingual catalog metadata, logo, installation and publication documentation.
- Build validated versioned archives with compiled translations and SHA-256 checksums; publish assets on matching version tags.
- GLPI Marketplace approval is not yet granted; reserve 1.0.0 for wider validation.

## 0.9.5 — Test release

- Fix SMTP mode switching in dynamically loaded entity tabs: native CSS controls visibility without depending on JavaScript events.
- Keep local fields enabled for editable profiles so switching to custom mode cannot leave them disabled; the server ignores local connection values in other modes.

## 0.9.4 — Test release

- Log SMTP response and enhanced status codes without raw server replies.
- Classify SMTP rejections; include custom SMTP host, port and encryption only in detailed logging.

## 0.9.3 — Test release

- Add global logging levels: off, errors and audit (default), detailed.
- Log SMTP submission outcome, duration, effective profile and sanitized failure categories.
- Audit successful entity configuration and password changes without logging secrets.

## 0.9.2 — Test release

- Default to native GLPI SMTP for entities without a saved profile; inheritance is explicit.
- Preserve all saved profiles, including explicit inheritance.
- Hide and disable local SMTP fields outside custom mode; preserve saved credentials.
- Add native mail icons to entity and profile tabs.

## 0.9.1 — Test release

- Four SMTP permission levels; read access permits test mail using saved settings.
- Separate password rotation permission, limited to local authenticated SMTP profiles and native entity update rights.
- Preserve existing permission masks and database schema.
- Extend access tests and translations.

## 0.9.0 — Test release

- Render entity and profile forms using GLPI Twig templates.
- Reject malformed SMTP configuration inputs.
- Add release archive workflow, SHA256 checksums and draft catalog metadata.
- Document unsupported mailer combinations and remaining integration checks.
- No database schema changes. Not yet approved for production or Marketplace.

## 0.5.0

- Retag pending notifications on activation.
- Refuse normal deactivation and uninstall while mail is pending.
- Require fresh credentials when SMTP endpoint or identity changes.
- Rename routing classes; add isolated lifecycle tests.
- Document remaining lifecycle bypasses.

## 0.4.2
- Seed default SMTP read/update for GLPI super-admin profiles with configuration update permission independently of the installing session.
- Repair zero rights for these profiles on install/update; preserve other existing grants.

## 0.4.1
- Dedicated profile permissions (read/update), scoped to entities.
- Global administrators can delegate SMTP management; existing grants preserved on upgrade.
- Read-only UI and server-side write/test checks.


## 0.4.0 — Development release
- Restrict SMTP configuration and test sending to configuration administrators with root and target entity access and entity update permission.
- Use GLPI gettext domain `multismtp`; provide English and Russian catalogs.
- Display effective SMTP profile; associate form labels with fields.
- Reject unknown controller actions.
- Add license, security policy, CI and isolated access tests.
- Preserve 0.3.0 SMTP transport and database schema.

## 0.3.0
- Mandatory STARTTLS guard for Symfony Mailer 6.4, TLS certificate validation, separate SMTP envelope sender.

## 0.2.3
- Individual entity SMTP profiles and compatibility fixes for Symfony 6.4.
