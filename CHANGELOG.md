# Changelog

All notable changes to AS UTM Relay are recorded here.

## 0.1.1 - 2026-09-26

- Align WordPress 7.0 / PHP 7.4 metadata, GPL/readme packaging and project-authored CSS units with current Codex standards.
- Remove independent GitHub update checks and delegate updates to AlphaSys Update Controller. Keep Beta readiness and existing feature settings, package identity and domain restrictions.
- Standardise update headers and controller-aware Install/Activate/Check links.

## 0.1.0 - 2026-07-20

- Added progressive UTM query-string capture into a first-party JSON cookie.
- Added query-string commands to reset the relay cookie or hydrate it from the current Independent Analytics session.
- Added front-end JavaScript exposure through `window.ASUR_UTM_RELAY`.
- Added GitHub release updater support.
