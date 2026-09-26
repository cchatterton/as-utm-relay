# AS UTM Relay

Author: AlphaSys  
Version: 0.1.1<br>
Status: MVP

## Purpose

AS UTM Relay maintains a first-party JSON cookie containing a visitor's UTM touchpoints over time. It can progressively capture UTM parameters from visited query strings and expose the parsed relay payload to front-end JavaScript.

## Key Features

- Captures `utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content`, and `utm_id` from page query strings.
- Stores a compact JSON timeline in the `as_utm_relay` cookie.
- Exposes the parsed payload as `window.ASUR_UTM_RELAY`.
- Supports query-string commands for resetting or hydrating from Independent Analytics.
- Includes a GitHub release updater with a plugin-row "Check for updates" link.

## Query String Commands

- Reset relay cookie: `?asur_reset=1`
- Hydrate from current Independent Analytics session: `?asur_from_ia=1`
- Alternate command form: `?as_utm_relay=reset` or `?as_utm_relay=ia`

## Folder Structure

```text
as-utm-relay/
├── as-utm-relay.php
├── functions/
│   ├── admin.php
│   ├── assets.php
│   ├── helpers.php
│   ├── rest.php
│   ├── setup.php
│   └── updater.php
├── scripts/
│   └── as-utm-relay.js
├── styles/
│   └── as-utm-relay.css
└── templates/
    └── .gitkeep
```

## Important Notes

- The cookie is intentionally readable by JavaScript.
- The relay stores up to 20 compact touchpoints and trims older entries if the cookie approaches browser size limits.
- Independent Analytics hydration requires Independent Analytics to be active and able to resolve the current visitor/session.
- No custom database tables are created.

## Future Considerations

- Optional admin diagnostics for the current cookie payload.
- Optional shortcode or REST endpoint for controlled server-side rendering.

## Controller integration — 0.1.1

Remove independent GitHub update checks and delegate updates to AlphaSys Update Controller. Keep Beta readiness and existing feature settings, package identity and domain restrictions. Previous standalone GitHub update instructions are superseded.
