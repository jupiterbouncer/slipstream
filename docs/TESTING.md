# Testing and release evidence

**Local engineering checks and physical release acceptance have different scopes.** On 2 December 2026 the packaged application at `238c8cb5401e4461e3b57fdfc8fec0f3b27b891e` passed the default-configuration Chrome suite through a 100 MiB saved download. Candidate `a511df62a34d06bef3a2f268d1be3c5fd75fdfee` has earlier physical relay evidence. The detailed [device register and screenshots](../qa/release/ACCEPTANCE.md) and [owner procedure](../qa/release/OWNER.md) identify the outstanding gates.

## Reproduce the checks

From the checkout root, use Node 22+ and PHP with PDO MySQL. The first command requires no server or external npm packages.

```sh
node --test qa/*.test.cjs
php deploy/package-infinityfree.php
node qa/check-package.mjs "<printed htdocs path>" "<expected full commit>"
```

Copy the packaged htdocs into a separate temporary test folder. In that copy create `js/` and copy the package's sibling `turn-config.example.js` to `js/turn-config.js`. Set local DB environment variables to a disposable loopback MySQL instance with [the local schema](../database/schema.sql) imported. Use the current repository router to serve the **test copy** on port 8137. Wait until its `/release.json` returns the expected SHA. With that server running, use another terminal at the checkout root for the Node commands.

```sh
php -S 127.0.0.1:8137 -t "<temporary htdocs>" router.php
```

```sh
node qa/api-pairing.mjs
node qa/browser-recovery.mjs --large-files
node qa/browser-recovery.mjs --stun-only
node qa/browser-recovery.mjs --soak
```

The browser harness uses installed Chrome, or `CHROME_BIN`, two temporary profiles and loopback-only signaling. Run suites sequentially and allow the creation-limit window to clear between runs. Optional `SLIPSTREAM_SCREENSHOTS` writes synthetic review images to a chosen directory. `--large-files` creates deterministic 10, 50 and 100 MiB files. `--soak` adds five idle minutes. `--stun-only` overrides optional TURN settings inside the test profiles and asserts selected-pair stats. The default empty local config also uses STUN only, without those extra assertions. [Browser entry point](../qa/browser-recovery.mjs) · [Sharing workflows](../qa/browser-sharing.mjs)

## 2 December audit runs

Windows, Node 24.13.0, PHP 8.2.33 with PDO MySQL, MySQL 8.0.46 and Chrome 158.0.8127.37. Both Chrome profiles ran on one computer. Files, downloads and the database were disposable.

| Layer | Result and limits of the observation |
|---|---|
| Unit / in-memory transfer | **64/64 passed across all six Node test files**, including the mocked connectivity cases in the next row. Byte-for-byte checks at zero, boundaries and through 100 MiB, consent, cancellation, corruption, invalid ACK, queue cleanup, request role/ID matching, text/name limits, preview provenance, terminal state and inactivity. [Transfers](../qa/transfer.test.cjs) · [Requests](../qa/requests.test.cjs) · [Session](../qa/session.test.cjs) · [Viewer](../qa/file-viewer.test.cjs) |
| Mock connectivity | Included in the 64. Simulated provider/RTC/HTTP responses, discovery timeout, constructor fallback, candidate retries, cursor deduplication, direct/relay classification, post-open grace and recovery. These tests make no real TURN allocation. [Connectivity](../qa/connectivity.test.cjs) · [Poller](../qa/signaling-poll.test.cjs) |
| PHP/MySQL integration | **Passed.** One local session, two different answer submissions, one 200 and one 409, identical retry accepted and winning SDP preserved. Local PHP server behavior establishes the API result. Production Apache/DB concurrency is a separate environment. [API test](../qa/api-pairing.mjs) |
| Package and fixtures | **Passed.** 28 files verified for both the physical candidate and audited application package. Ten committed fixture sizes and hashes checked against manifest/checksum list, plus regenerated fixture digests and portable paths. Seven first-party PHP files passed syntax checks. [Package checker](../qa/check-package.mjs) · [Fixture manifest](../qa/fixtures/manifest.json) |
| Real Chrome, default installation settings | **Passed** `--large-files`. Compared 1,048,577 B and 10/50/100 MiB saved downloads to originals, checked sender ACKs for the large files, and exercised conversation, names, requests, previews, per-file consent, eight viewport widths, synthetic QR, manual join, simulated recovery/expiry and retained files. |
| Real Chrome, combined STUN-only / soak / large-files | Both endpoints selected **succeeded host/host** after the 1,048,577 B verified download. After **300 idle seconds** the sampled pair still succeeded with zero recorded interruptions. The 10 MiB download passed. **The overall run failed** at the harness's 45-second wait for 50 MiB verification. No transfer error or final hash was captured for that file in this run. |
| STUN-only / large-files retry | **Failed before the first offer** at the one-shot `checkDirectPeers` assertion. The joiner's selected-pair state sampled as `in-progress` when the assertion required `succeeded`. This sample does not establish ultimate route failure. |
| Standalone STUN-only retry | **Passed.** Both peers reported succeeded host/host before the offer and after the independently verified 1,048,577 B download. The suite completed sharing, synthetic QR and recovery checks. |
| Physical or live acceptance this audit | No new physical run. An external read of the live manifest did not yield a usable build ID. Current production backend, installed TURN config and exact deployed SHA remain unverified. |

The default browser run produced these SHA-256 digests for the files it actually saved.

| File size | SHA-256 |
|---|---|
| 1,048,577 B | `5769f52bc3eef28afa39c6fc68cadb7d0bd69812ae3a3d71452f519ec3c7aa56` |
| 10 MiB | `44f9296993796e201208c6c245b9515d36b62c87d0be4459ff347bfa054cd527` |
| 50 MiB | `3a7aef326b898081e6fb7b9599db2618b4f5e5301b64078f0f4e1f5382f634b9` |
| 100 MiB | `85a38859acdd54fd3381d9f1e0d4c8ad8158f2c66c0a496d1756585056ebed76` |

## Historical physical and live evidence

| Context | What the record establishes | Still needed |
|---|---|---|
| Phase 5, iPhone Safari on cellular and HP Brave on school Wi-Fi | One host report selected succeeded srflx/srflx while relay candidates were available. The channel opened. | Other endpoint and a verified file outcome/download for a physical direct run on the submitted build. |
| Candidate, Brave laptop → Safari phone, ordinary hostel Wi-Fi | Owner-confirmed QR join. Two reports with the same transfer ID, complementary srflx/relay types, 180,688 verified bytes and sender ACK. | Independent on-disk hash, larger fixture, browser versions as required by the matrix. |
| Candidate, Safari phone → Brave laptop, same Wi-Fi, new session | Laptop report selected relay/srflx and verified 133,870 bytes. | Phone sender ACK evidence and independent saved-file hash. |
| Earlier live frontend inspection | Normal Chrome previously retrieved 18 public assets matching then-staging content. That observation predates candidate diagnostics. | Hosted manifest, matching frontend identity, owner-confirmed backend/config and a verified live smoke download for the release submitted. |

Physical QR on Brave/Safari is established for the named candidate. T08 separately calls for a Chrome-displayed code, native Safari flow and permission-denied fallback. T01–T03, T07 and T08 cover the minimum register gates. Record both endpoint reports, roles, build, time, actual selected pair, fixture size and both external digests. Capture five to ten minutes of repeated transfers, native interruption and terminal cleanup. The browser UI simulations, a same-host direct transfer and older “18/18” phase claims cannot fill those rows. [Device register](../qa/release/ACCEPTANCE.md) · [Owner procedure](../qa/release/OWNER.md)

The [Phase 2 integration report](../qa/PHASE2_INTEGRATION.md) retains concrete local browser fixture hashes. The [Phase 2/3 execution report](../qa/TEST_EXECUTION_REPORT.md) is an attributed historical record, including claims without repository artifacts. [Phase 5](../qa/phase5/README.md) preserves before/after images, candidate-drain and answer-retry regressions. The release screenshots use synthetic content and document UI states only.
