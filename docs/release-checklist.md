# MultiSMTP 1.0.0 — release and catalog checklist

Baseline: 0.9.5. The maintainer reports successful multi-day use on a real GLPI installation. The transport, controllers, schema and permissions are unchanged in 1.0.0.

## Before opening the repository

- [x] GPL-3.0-or-later license and bilingual documentation.
- [x] Catalog XML with 1.0.0 entry, GLPI ~11.0.0, logo and versioned download URL.
- [ ] Verify 1.0.0 GitHub Actions: PHP lint, isolated tests, coding standards and archive packaging.
- [ ] Review entire Git history, releases, issues and Actions logs for sensitive information; the initial Git author metadata includes an internal hostname. Consider a clean public repository or sanitized history if needed.
- [ ] Confirm intended GLPI patch version and repeat native CSRF, cross-entity, inherited-credential and permissions tests.
- [ ] Repeat live SMTP TLS certificate failure, STARTTLS downgrade/reconnect, mixed-entity queue, retry and lifecycle tests on a disposable GLPI instance.
- [ ] Test fresh install and upgrade in both plugins and marketplace directories.
- [ ] Add anonymized real screenshots of entity and profile tabs to the repository and XML if available.
- [ ] Merge the reviewed release into main; confirm main contains the 1.0.0 XML and logo.

## Publish from GitHub

Keep the repository private until the owner authorizes public access. After the above checks, create tag v1.0.0 on the reviewed main commit (not the older main baseline). The Release archive workflow builds and validates the package then publishes a GitHub Release with `glpi-multismtp-1.0.0.tar.gz` and `SHA256SUMS`. Do not replace these with GitHub's automatic source archives.

Once public, verify the following URLs without authentication:

- https://raw.githubusercontent.com/infgk16/glpi-multismtp/main/multismtp.xml
- https://raw.githubusercontent.com/infgk16/glpi-multismtp/main/images/logo.png
- https://github.com/infgk16/glpi-multismtp/releases/download/v1.0.0/glpi-multismtp-1.0.0.tar.gz

Submit the raw XML URL in the GLPI plugin catalog: https://plugins.glpi-project.org/. Registration and Teclib review are required. After catalog approval, request on-premise Marketplace review at glpi@teclib.com. See https://glpi-developer-documentation.readthedocs.io/en/latest/plugins/tutorial.html#publishing-your-plugin.

No Marketplace approval or exhaustive security audit is claimed.
