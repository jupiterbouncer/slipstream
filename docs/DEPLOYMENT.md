# Deployment and rollback

The project address is [Slipstream](https://slipstream.gt.tc). The application expects a domain root and same-origin `/sessions`. A package, a hosted frontend and an installed backend each need their own identity check. On 30 November the physical reports identified package `a511df62a34d06bef3a2f268d1be3c5fd75fdfee`. See the [release register](../qa/release/ACCEPTANCE.md) for the scope of that evidence.

## Database and web server

1. Use PHP with PDO MySQL, MySQL-compatible JSON functions, and Apache with the packaged rewrite rules for hosting. Local development uses PHP's built-in server with [router.php](../router.php). A static HTML preview cannot serve the signaling API.
2. For local development, import [schema.sql](../database/schema.sql), which creates/selects `slipstream`. On the host, select the account's existing database in phpMyAdmin and import [infinityfree.sql](../database/infinityfree.sql). Check both table definitions against the [protocol schema](PROTOCOL.md#http-signaling). `CREATE TABLE IF NOT EXISTS` will preserve an older, possibly incompatible definition.
3. Set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` or copy the [example](../config/config.example.php) to a private `config/config.local.php`. The loader applies private overrides recursively over environment/default DB values and accepts legacy `config/local.php` if the preferred file is absent. Obtain the DB hostname, database, user and password from the account panel. The default connection uses utf8mb4. Store private backups outside the web root. [Loader](../config/config.php)
4. On the permitted hosted origin use HTTPS. Upload the [root rules](../.htaccess) and [config deny rules](../config/.htaccess) and verify denied access before installing the private override. Do not upload a repository checkout. The owner tracks hosting permission and relay quota in the [owner checklist](../qa/release/OWNER.md).

## TURN configuration

The public installation file is `htdocs/js/turn-config.js`. On first install, copy `turn-config.example.js` from beside the generated htdocs directory to that path. For a STUN-only QA installation leave both fields empty. For normal relay-capable operation set `window.SLIPSTREAM_TURN_CONFIG.domain` to the bare Metered hostname and `apiKey` to the **credential-scoped** API key. Any browser visitor can read and reuse the installed key. Keep account-wide secrets out of the frontend. Check scope, remaining quota and rotation in the provider account. [Template](../js/turn-config.js) · [Provider credential API](https://www.metered.ca/docs/turn-rest-api/get-credential/)

`SlipstreamTurn.load` accepts a single subdomain of `metered.live`. It GETs `https://<domain>/api/v1/turn/credentials?apiKey=…` with credentials omitted, no cache, no redirect and no referrer. A four-second deadline covers headers and JSON. The validator checks schemes, transport, ports, response bounds and credentials for TURN entries. It accepts configured UDP/TCP/TLS URLs and requires at least one TURN URL in a successful response. Failure or disabled config retains STUN-only operation. ICE selection uses `all`. Check Diagnostics for discovery outcome and **selected** candidate types. [TURN implementation](../js/turn.js) · [Peer configuration](../js/webrtc.js)

## Build and identify the package

From the intended committed revision at the repository root, run the following commands. The checker can take the full expected commit as an additional argument when validating an earlier build.

```sh
php deploy/package-infinityfree.php
node qa/check-package.mjs "<printed htdocs path>"
```

The builder reads an allowlist of committed Git blobs from HEAD. It creates a fresh `build/infinityfree/<12-char-SHA>-<random suffix>/htdocs`. Root HTML and `release.json` contain version, full commit, UTC Git commit timestamp and diagnostic schema. Browser assets including the lazy QR decoder and vendor licenses live under `assets/<full-SHA>/`. The installation-owned TURN file is the exception. PHP routes and config loader stay at fixed paths. The template remains outside htdocs. Source `index.html` uses null commit/date until packaging. A documentation-only commit also changes a freshly generated package's identifier. Retain the tested package when reproducing historical results. [Builder](../deploy/package-infinityfree.php) · [Independent checker](../qa/check-package.mjs)

## Upload, verification and rollback

1. After owner authorization, back up the existing document root, database, installed TURN file and private DB override privately. Record the old release manifest or its absence. Use separate QA origins/databases for normal and STUN-only runs.
2. Enable hidden files in the upload tool. Upload the new immutable asset directory first, followed by the packaged PHP modules, loader and access rules. Preserve installed overrides and the previous assets. Upload `release.json`, then `index.html` last.
3. In a normal browser compare the hosted manifest's full SHA with the package, Diagnostics' first 12 characters and exported `release.commit`. Verify Network requests for CSS, app and lazy QR use that SHA. Confirm protected paths are denied and the API returns JSON or an expected 204. Pair, inspect the route and independently verify a small saved download. A public asset match alone cannot attest private backend configuration.
4. To roll back, restore matching backend, rules, manifest and HTML from the backup, HTML last. For a pre-versioned backup also restore its frontend and remove the new manifest if the backup had none. Preserve the private DB and TURN installation settings. Verify the restored identity, then pair and check a download again.

If signaling returns HTML, open the site normally and check same-origin routing and any hosting browser verification. Slipstream does not implement a PHP session or set a verification cookie itself. If lookup works but RTC fails, inspect TURN availability, selected candidates, responses to checks and recovery reason. The local PHP router cannot validate production Apache directives. [Hosting browser guidance](https://forum.infinityfree.com/t/why-isnt-api-access-working-on-my-website/115198) · [Acceptance procedure](../qa/release/OWNER.md) · [Local package tests](TESTING.md)
