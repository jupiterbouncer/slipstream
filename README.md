# Slipstream

Pair two browsers, exchange messages and share files up to **100 MiB each**. The receiving person accepts each file. Their browser verifies its SHA-256 before offering a download. The sender shows success after receiving the verification acknowledgment.

## How sharing works

1. Choose **Send a file** on one device. On the other, choose **Receive a file** and enter the code or scan the QR. A pairing code lasts ten minutes.
2. Use **Files** to offer one file or a queue, request a file, decline, cancel, preview or download. Each queued file uses the same single-file transfer engine. Start a new session with reversed roles to send files in the other direction.
3. Use **Messages** for text and links and **Activity** for session history. Settings lets you change your display name, export diagnostics or end the session. Previously verified downloads stay in the current tab after disconnection.

The browsers carry messages and file bytes on a DTLS-encrypted WebRTC data channel. PHP/MySQL temporarily exchanges signaling metadata. Google STUN supports address discovery. When configured, Metered provides automatic encrypted relay fallback. A person who knows a live code can participate in signaling. Share codes privately. Keep the tab open while sharing.

## Run locally

Use PHP with PDO MySQL, MySQL and a current browser. Import `database/schema.sql` into a local development database. Copy `config/config.example.php` to `config/config.local.php` and enter local credentials, or set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASS`. From the repository root run:

```sh
php -S 127.0.0.1:8000 router.php
```

Open `http://localhost:8000` in two browser profiles. Camera and hashing require a secure context. Use HTTPS on a separate device. For local protocol/ICE regressions use Node 22 or newer and run `node --test qa/*.test.cjs`.

## Release and verification

| Area | Evidence |
| --- | --- |
| Implemented | Code/QR pairing, real-time chat and nicknames, per-file consent, progress, SHA-256 and acknowledgment, queue, verified previews/downloads, bounded recovery and route diagnostics. |
| Automated verification | Mocked protocol and ICE tests, PHP/MySQL pairing checks and real Chrome-to-Chrome transfers against the upload package. See the register for the tested build and results. |
| Physical verification | Historical direct and relayed connections are recorded separately. RC sign-off requires paired endpoint reports and an independently verified download. |

The [release acceptance register](qa/release/ACCEPTANCE.md) tracks the release gate, screenshots, test matrix and owner actions. The [deployment guide](INFINITYFREE_DEPLOYMENT.md) describes packaging, identifying a live commit and rollback. See [TURN setup](TURN_SETUP.md), the [file protocol](PHASE2_PROTOCOL.md) and [application messages](APPLICATION_MESSAGES.md) for implementation details.
