# Release checklist (0.9.0)

Baseline: tested 0.5.0. Do not merge until the remaining checks are complete.

- [ ] Verify native CSRF rejection for both POST controllers on GLPI 11.0.6 and the latest supported 11.x.
- [ ] Test cross-entity access by forged POST, read-only profiles, and profile-right escalation.
- [ ] Review delegated SMTP access: arbitrary outbound connections, inherited credentials, and test mail abuse.
- [ ] Verify STARTTLS downgrade protection across reconnects and failed handshakes using real SMTP sessions.
- [ ] Verify mixed queue isolation, attachments, retries, and same-host distinct accounts.
- [ ] Detect conflicting mailer overrides or document unsupported combinations.
- [ ] Test plugin suspension and upgrade with queue workers stopped; lifecycle guards are not atomic.
- [ ] Test clean installation in plugins and marketplace directories.
- [ ] Narrow supported GLPI versions to verified releases.
- [ ] Prepare catalog XML, public release archive and screenshots.
- [ ] Review logs and repository for secrets before making it public.

No Marketplace approval is claimed. Production rollout requires backup, maintenance window, and a rollback plan.
