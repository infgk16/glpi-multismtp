# Security policy

This project is maintained by infgk16. Security reports for the 0.9.7 public release are welcome; the development branch is not a supported release. Report suspected security issues privately via GitHub private vulnerability reporting if enabled; otherwise request a private contact channel from the maintainer without disclosing exploit details publicly. Never include SMTP passwords, GLPI keys or real notification content.

SMTP configuration permits outbound network access from GLPI. Grant SMTP access only to trusted profiles; read/test permits outbound test mail using saved profiles, including inherited profiles. Password rotation requires native entity update and a local authenticated profile. Full update permits arbitrary SMTP endpoints. Restrict SMTP egress at the network layer. TLS certificate validation is mandatory for custom TLS profiles. Plain SMTP is intended for isolated test systems only. Protect database backups and GLPI encryption keys.
