# Slipstream

Slipstream is a CS341 web application for handing a file to someone who is online with you. Both browsers participate in the transfer. The receiving person accepts each file and can download it after SHA-256 verification. PHP and MySQL introduce the browsers without storing a copy of the file. [Live application](https://slipstream.gt.tc)

1. Choose **Send a file**. The other person can enter the temporary code, open the join link or scan the QR with **Receive a file**.
2. Use **Files** to queue files up to **100 MiB each**, accept or decline offers, request a file, preview supported formats and save verified downloads.
3. Use **Messages** for text and links in either direction, **Activity** for session events, and **Settings** for a temporary display name and diagnostics.

![Files workspace on the release candidate](qa/release/after/desktop/files.png)

The frontend uses HTML, CSS and event-driven JavaScript. A same-origin PHP/MySQL API exchanges SDP and ICE candidates. The browsers send data over one ordered, DTLS-encrypted WebRTC channel. ICE may select a direct route or a configured TURN relay. A pairing supports two devices. Files go from host to joiner, one at a time. Start a fresh pairing to reverse file direction or resend after a permanent loss. Keep both tabs open. The short code gives access to signaling and does not verify a person's identity.

## Run locally

Use PHP with PDO MySQL, a MySQL-compatible database with JSON functions and a browser with WebRTC and Web Crypto. Import [the local schema](database/schema.sql). Copy [the configuration template](config/config.example.php) to `config/config.local.php` and enter local database settings, or set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASS`. Run from the repository root.

```sh
php -S 127.0.0.1:8000 router.php
```

Open `http://127.0.0.1:8000` in two browser profiles. Use a permitted HTTPS origin for separate devices. The checked-in TURN settings are empty. Run `node --test qa/*.test.cjs` with Node 22+ for the local protocol and connectivity regressions.

## Submission documents

| To find | Read |
|---|---|
| Pairing and file walkthroughs, constants and viva questions | [Viva reference](docs/VIVA_REFERENCE.md) |
| Components, session lifecycle, route selection and security | [Architecture](docs/ARCHITECTURE.md) |
| HTTP routes, binary transfer and application message contracts | [Protocol](docs/PROTOCOL.md) |
| Hosting, TURN, package identity and rollback | [Deployment](docs/DEPLOYMENT.md) |
| Reproducible tests and physical acceptance gates | [Testing](docs/TESTING.md) · [Acceptance register](qa/release/ACCEPTANCE.md) |
| Milestones, documentation inventory and open findings | [Changelog](CHANGELOG.md) · [Submission audit](docs/SUBMISSION_AUDIT.md) |

The candidate has physical evidence of relayed transfers in both directions across two sessions. Independent saved-download hashes, physical direct-transfer evidence for the candidate and final hosted build verification remain open. [Owner procedure](qa/release/OWNER.md)
