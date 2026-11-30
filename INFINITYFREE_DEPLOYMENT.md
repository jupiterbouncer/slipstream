# Slipstream on InfinityFree

The selected CS341 staging address is `https://slipstream.gt.tc`. The PHP API and static frontend share this origin. MySQL stores temporary pairing codes, SDP, ICE and hashed rate-limit counters. Chat, file offers, file names, hashes and file bytes travel on the ordered WebRTC data channel. The application needs PHP with PDO MySQL, Apache URL rewriting and a MySQL-compatible database with JSON functions. There is no server-side file upload.

## Confirm the hosting terms first

InfinityFree restricts file-sharing services and server-hosted chat scripts. Its administrator permits a website’s own JavaScript to call PHP on the same hostname. Slipstream’s PHP handles only short-lived signaling, but the published terms do not explicitly exempt a peer-to-peer file-sharing site. Ask InfinityFree whether this particular classroom use is permitted before uploading or inviting users. Describe the direct file and chat channel and the temporary signaling polls. A successful technical test does not establish permission. [Terms of Service](https://www.infinityfree.com/terms/) · [Permitted uses](https://forum.infinityfree.com/t/what-can-i-do-with-my-hosting-account/49316/1) · [Same-origin method restrictions](https://forum.infinityfree.com/t/making-a-post-request-internally/110058)

## Database and private configuration

1. In the free account’s **MySQL Databases**, select the existing `if0_43492248_slipstream` database. Confirm host `sql113.infinityfree.com`, port `3306` and the **MySQL username** displayed for this account. Copy the database password privately from the hosting account settings. The FTP login is a separate setting.
2. Open **phpMyAdmin** from the panel, select that database in the left column, choose **Import**, select `database/infinityfree.sql` and click **Import**. Verify the `sessions` and `rate_limits` tables, their primary keys, and the indexes `idx_expires_at` and `idx_last_attempt`. The import creates missing tables and preserves existing rows. An existing table with an older definition needs a schema comparison before use. The original `database/schema.sql` remains the local bootstrap script.
3. Make a private copy of `config/config.example.php` named `config/config.local.php`. Set `db.host` and `db.dbname` to the values above, `db.port` to the confirmed port, and `db.user` and `db.pass` to the **actual** MySQL values. Keep `utf8mb4`. Both supported private override filenames are Git-ignored. Private overrides take precedence over environment variables. Use separate files for local and hosted credentials.
4. The free host restricts uploads outside the domain’s document root. Keep the hosted override in `htdocs/config/config.local.php`, protected by the root rewrite and `config/.htaccess`. Upload and verify the protection **before** uploading the private file. Keep credential backups outside the site. If any password previously shown in a project example was used for a real account, rotate it there and update the private override. [Document-root restrictions](https://forum.infinityfree.com/t/config-php-file-disappears-when-i-upload/91536/2)

## Build and upload

From the candidate checkout with Git and PHP CLI, run:

```sh
php deploy/package-infinityfree.php
node qa/check-package.mjs "<printed htdocs path>"
```

When checking a previously built candidate from a later checkout, pass its full expected SHA as the second argument to check-package.mjs. The builder reads committed blobs from HEAD. The printed folder contains a complete upload: root HTML, release.json, both access-control files, PHP configuration loader, both API modules, and a commit-named assets directory containing CSS, favicon, all browser modules, QR encoder/decoder and licenses. The embedded version, full commit, reproducible UTC build date (commit time) and diagnostic schema also appear in exported reports. Rebuilding the same commit produces the same deliverable contents in a fresh folder.

1. Confirm permitted use as above. Choose a quiet period. Privately back up the current document root and database. Record the current release.json, or record that the old deployment has no such identifier. Preserve the installed `js/turn-config.js` and `config/config.local.php` (or legacy `config/local.php`).
2. In the domain's File Manager enable hidden files. Upload the **contents** of the generated htdocs into the matching domain root. Send the new `assets/<full SHA>/` directory first, then the PHP modules, config loader and .htaccess files. Upload release.json, then **index.html last**. Keep the previous asset directory for open sessions and rollback. The package omits the installed relay and database overrides, tests, Git history, SQL and local router.
3. On a first installation only, copy the sibling `turn-config.example.js` into the hosted `htdocs/js/turn-config.js`; create the js directory if needed. Configure the credential-scoped key on the normal origin. The empty template is appropriate for an isolated STUN-only origin. Configure the private database override as above. An update uses the existing two installed configurations.
4. Open the HTTPS site normally in a new tab and allow the normal browser challenge. Open Diagnostics from Help or Settings. Compare its short SHA, the exported report's full commit, and the public `/release.json` to the built package. In the Network panel verify the stylesheet, scanner decoder (open scanner), QR encoder and controller are loaded from `assets/<same SHA>/`. Ensure the API returns JSON or the expected 204 and config files return 403. Run a verified small transfer. If the provider serves HTML in place of JSON, first establish a normal browser session and verify the document root/rewrite rules.
5. For rollback restore the previous public backend, access rules, release.json and index.html from the same backup, HTML last. For a pre-versioned deployment restore its matching frontend too and remove the new release.json if none existed. Preserve the private DB and installed TURN configurations. Confirm the original identifier or backed-up assets, pair again, and verify a small download.

## Local packaged checks

Run the unit suite with Node 22+ and import database/schema.sql into a disposable local MySQL instance. Copy the printed htdocs to a temporary test folder. Put the empty sibling TURN template at js/turn-config.js there. Supply local-only DB environment variables or a private config override. Keep the actual upload directory free of those local changes. Run these from the checkout in separate terminals:

```sh
php -S 127.0.0.1:8137 -t "<temporary htdocs>" router.php
node qa/api-pairing.mjs
node qa/browser-recovery.mjs --stun-only --large-files
node qa/browser-recovery.mjs --soak
```

Use a fresh database or allow the rate-limit window to clear between repeated suites. The PHP development server does not exercise Apache's access directives. Verify those through the authorized hosting account. [Physical test procedure](qa/release/OWNER.md)

## Resource limits, security and troubleshooting

- A normal poll waits 2.5 seconds **after the previous asynchronous poll finishes**. Set `SIGNALING_POLL_MS` in `js/webrtc.js` to adjust the deployment default. Transient failures double the delay up to 30 seconds and polling stops after five consecutive failures. A terminal response such as an expired code or rate limit stops the loop immediately. A closed peer cancels pending polls. An open channel allows the bounded post-open candidate exchange described in TURN_SETUP.md. A chosen interval provides no guarantee about host limits. Check the account’s PHP/CPU, hits and database usage during actual pairing.
- Session expiry is enforced on reads. Records are also deleted on explicit exit or lazily on later requests. Abrupt tab closure can leave a row until the next cleanup. Free hosting disables cron and automated background requests. [Provider cron policy](https://forum.infinityfree.com/t/cron-job-feature-is-now-disabled/80495/)
- A short pairing code is a temporary shared secret. Anyone who knows it can signal or clean up the session. Rate limits reduce guessing and creation bursts, but users behind one shared address may reach the same limit. A code alone does not authenticate a person. Share it privately.
- An HTML response or 403 from a hosted API client can be the provider’s browser challenge. Reopen the site normally. Keep the frontend and API on the same origin. External REST clients, webhooks and automated monitoring are unsuitable for this hosted acceptance test. [Provider browser-security guidance](https://forum.infinityfree.com/t/why-isnt-api-access-working-on-my-website/115198)
- If `/sessions` returns your homepage, verify the chosen document root and the root `.htaccess`. If the site returns 500/502, check the upload and supported directives. The package uses rewrite rules, denies, and `Options -Indexes`. It avoids custom Apache header directives. Keep the configuration denies in place. [Provider discussion of restricted directives](https://forum.infinityfree.com/t/does-we-have-any-new-rules-or-changes-towards-htaccess-file/120917)
- For a database error, check the named database in phpMyAdmin, the exact panel username and host, PDO MySQL, permissions and the private override. Keep diagnostics private. The free host’s database is intended for hosted PHP and the panel’s phpMyAdmin.
- A successful session lookup establishes signaling. Guest Wi-Fi isolation, restrictive NATs, VPNs or firewalls can prevent direct WebRTC connections. Optional Metered/Open Relay configuration adds an encrypted relay path. Follow [TURN_SETUP.md](TURN_SETUP.md) for the public credential configuration, free quota and acceptance tests. The free hosting and relay services have availability and usage limits.
