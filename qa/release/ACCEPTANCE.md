# Slipstream release acceptance

**Engineering candidate** `a511df62a34d06bef3a2f268d1be3c5fd75fdfee` · **Version** 1.0.0-rc.1 · **Diagnostic schema** 2. The package reads committed files. This register describes the named candidate. The submission audit’s help-text revision has a different package identifier. See the [audit](../../docs/SUBMISSION_AUDIT.md) for that distinction. To reproduce this exact release from a later checkout, create a detached worktree at the full SHA above, then run the packager there. The full SHA in the generated release.json is authoritative.

## Repository reconciliation

On 30 November 2026, master was `454f589306357b15a0211742423a1ee83ef01fbe`, staging was `4f890ee88035e7526b620f8c349dd8ed9d0e2bbc`, and their merge base was `1c4a9e1cdb99f0c588de3a64b05033a3de7eceae`. The only master-only commit was the merge of PR #16. Its tree matched the common ancestor. Staging's two Phase 5 commits and PR #17 merge changed WebRTC, the mobile workspace and QA. No PRs were open at the initial check. The temporary release branch began at staging and merged master's history without conflicts or changes to its tree. Neither permanent branch was overwritten.

## Engineering validation

Windows, PHP 8.2.33 with PDO MySQL, disposable MySQL 8.0.46, Node 24.13.0 and Chrome 158.0.8127.37. The database listened only on loopback. Chrome used separate profiles. The local normal configuration used the empty credential template.

| Check | Status | Evidence |
| --- | --- | --- |
| Baseline | PASS | All 58 existing unit tests passed. The packaged baseline passed the two-profile STUN-only, sharing, QR and recovery suite. |
| Unit and protocol | PASS | 64 tests. Deterministic files of 0, 1, 16,383, 16,384, 16,385 bytes, 1 MiB, over 3 MiB, 10, 50 and 100 MiB. The real file engines used an in-memory ordered channel. Compared Blob bytes and independently calculated SHA-256. |
| Transfer failure and cleanup | PASS | Corrupt bytes, malformed chunks/counts, wrong/missing ACK, decline, cancellation, backpressure, terminal close, repeated offers and queue cleanup. A never-draining open channel failed the new test before the fix. Accepted transfers now measure inactivity, allowing ongoing progress beyond a single timeout. |
| Competing joins | PASS | The old backend accepted two different answers to one code. The packaged candidate accepts one answer, rejects a competing answer with 409 and accepts a retry of the winner. A failed join attempt leaves the host code usable. |
| ICE and recovery regression | PASS | Candidate retries, cursor handling, post-open drain/deadline, selected direct/relay stats, pre-open failures, bounded temporary recovery and permanent closure. No new ICE restart or candidate priority change was justified. |
| Packaged frontend/backend | PASS | Built twice and obtained 28 byte-identical deployed files. Compared the files and build metadata against Git. All HTML application asset references use immutable commit paths except the installation-owned TURN config. Lazy QR decoder and licenses are included. No credentials, database override, QA or router in htdocs. |
| Local selected direct route and download | PASS | Two real Chrome peers, STUN-only in disposable test profiles, policy all. After download both reported a succeeded host/host pair, 7 responses and two gathered, posted and applied candidates each. Compared a downloaded 1,048,577-byte fixture with its original. SHA-256 `5769f52bc3eef28afa39c6fc68cadb7d0bd69812ae3a3d71452f519ec3c7aa56`. |
| Large browser downloads | PASS | With TURN disabled, the packaged Chrome peers transferred 10, 50 and 100 MiB in one session. Each on-disk download matched the independent original SHA-256, and the sender received its verified ACK. The 100 MiB SHA-256 was `85a38859acdd54fd3381d9f1e0d4c8ad8158f2c66c0a496d1756585056ebed76`. |
| Five-minute packaged session | PASS | Normal local configuration, open Chrome session. After 300 idle seconds the selected host/host pair succeeded with zero recorded interruptions. Subsequent verified transfers, QR and recovery checks passed. |
| Workspace and visual QA | PASS | Populated chat, literal markup, multiline text and links, names, empty Send, reading older messages, clipboard fallback, activity, requests, previews, queue, retained downloads, keyboard focus, reduced motion and QR camera simulation. Tested accessible names through Chrome’s accessibility tree and checked 200% root text sizing. Eight widths from 320 to 1280 px including 414, plus 844×390 landscape and a 390×385 shortened viewport. |
| Live source inspection | PASS | Normal Chrome reached the live site. After line-ending normalization, all 18 compared public homepage/stylesheet/application-script responses matched staging; five differed from master and eight from the then-current RC frontend source. Installed TURN config was excluded. The hosted page has no release marker. Public assets cannot establish private configuration, backend identity or the exact deployed commit. |
| Candidate frontend identity and physical smoke transfer | PASS | Owner saw the expected Diagnostics label. All three endpoint exports contain the full candidate SHA. Reports (5) and (6) agree on the same completed transfer. The exports do not attest the backend source or an on-disk download hash. |
| Chrome-displayed QR on native Safari, network loss, iOS keyboard and suspension | PENDING PHYSICAL TEST | The owner confirmed Brave/Safari QR on hostel Wi-Fi. The Chrome/Safari T08 procedure, denied-camera path, native interruption, iOS keyboard and suspension still need physical evidence. |
| Automatic TURN fallback on this candidate | PASS | Both endpoints in reports (5) and (6) recorded available TURN and selected a succeeded relay path. The receiver verified the file and the sender received its acknowledgment. |

### Security and deployment review

The API uses prepared SQL, role-allowlisted candidate columns, expiry checks, rate-limited creations and failed lookups, and lazy cleanup. The browser inserts user text as text nodes and restricts clickable message links to HTTP(S). Each transfer requires consent, bounded size, digest verification and a valid acknowledgment before sender success. Diagnostic transfers use an allowlist of fields, a 50-result limit and opaque transfer IDs. The packaging allowlist excludes local configuration. The installed Metered credential-scoped key is browser-visible and can consume quota. Never install an account-wide secret. Pairing codes act as short-lived shared secrets; they do not authenticate a person's identity.

The hosted frontend worked in normal Chrome. A command-line TLS client could not retrieve it. That difference alone cannot establish the cause of an earlier Safari prompt. The client handles unexpected HTML from the signaling service; a native Safari challenge or permission issue needs its actual response and device observation.

### Physical evidence supplied before RC acceptance

**Connection 7, Phase 5, 30 November.** Owner identified the devices as iPhone Safari on mobile data and HP Brave on school Wi-Fi. The host selected a nominated, succeeded **srflx ↔ srflx** pair while relay candidates were available. It received 47 responses to 47 outbound requests and answered all 50 incoming checks. Selected RTT was 202 ms. The channel opened in 11.370 s with zero recorded interruptions over a 134 s attempt. Eight local submissions were acknowledged, six remote candidates applied with zero application failures, and the post-open cutoff had zero pending rows. Nine 701 gathering events coexisted with successful direct transport. This confirms direct connectivity on these two networks. Only one endpoint report was supplied. Phase 5 has no file outcome fields, and no independent download hash was supplied.

**Earlier sessions.** Owner reported a direct two-laptop connection on a third-device hotspot, successful Safari/laptop sharing through Metered, and a separate relay interruption. Phase 4 report (4) selected relay/srflx after unanswered direct checks. These observations neither identify a specific network restriction nor establish the result on a new release. Raw device reports and secrets are excluded from the repository.

### Candidate physical transfers on 30 November 2026

Both devices used the same ordinary hostel Wi-Fi. The owner confirmed Windows Brave on the HP laptop, Safari on the iPhone and a successful QR-code join.

| Direction | Endpoint evidence | Result |
| --- | --- | --- |
| Laptop → phone | Reports (5) and (6) have the same transfer ID. Selected pairs were srflx/relay and relay/srflx respectively. | PASS for application verification and sender acknowledgment. Both recorded exactly 180,688 bytes. |
| Phone → laptop | Report (7) is a second session. The laptop selected relay/srflx. | PASS for receiver verification of 133,870 bytes. The phone sender report is unavailable, so its receipt of the acknowledgment is unconfirmed. |

All three snapshots identified the candidate and recorded zero interruptions. Both sessions used TURN. The owner recognized the received file. Slipstream verified the received bytes in both directions; an independent SHA-256 comparison of the saved downloads remains outstanding. The earlier Phase 5 direct connection used a different build and different networks.

## Physical-device matrix

For each transfer use 32 KiB and 10 MiB fixtures, both endpoint reports, selected types, both hashes, browser versions, roles and elapsed time. Record actual routes even when unexpected. [Step-by-step owner instructions](OWNER.md)

| ID | Sender → receiver | Network | Mode | Candidate result |
| --- | --- | --- | --- | --- |
| T01 | Windows Chrome → iPhone Safari | Same ordinary Wi-Fi | Normal | PENDING PHYSICAL TEST |
| T02 | Windows Chrome → iPhone Safari | Same ordinary Wi-Fi | STUN-only QA copy | PENDING PHYSICAL TEST |
| T03 | iPhone Safari → Windows Chrome | Same ordinary Wi-Fi | Normal | PENDING PHYSICAL TEST |
| T04 | Chrome laptop A → Chrome laptop B | Same ordinary Wi-Fi | STUN-only QA copy | PENDING PHYSICAL TEST |
| T05 | Chrome laptop A → Chrome laptop B | Both on third-device hotspot | STUN-only QA copy | PENDING PHYSICAL TEST |
| T06 | Windows Brave → iPhone Safari | Same ordinary Wi-Fi | Normal | PASS for QR pairing, automatic relay, receiver verification and sender acknowledgment. Larger fixture and independent download hash remain pending. |
| T07 | Windows Chrome on Wi-Fi → iPhone Safari on cellular | Different networks | Normal | PENDING PHYSICAL TEST |
| T08 | Windows Chrome displays code → iPhone Safari scans | Same ordinary Wi-Fi | Native camera, normal | PENDING PHYSICAL TEST |

**Minimum gate.** T01–T03, T07 and T08 together must cover both file directions, a large independently verified download, five to ten minutes with repeated transfers, interruption/failure cleanup, native QR, a physical direct attempt and a separately verified automatically selected relay where required. Record the verified live SHA. T04–T06 extend device/browser coverage. A documented failure of ordinary-network direct transfer leaves that objective open until the owner explicitly assesses the network limitation.

## Visual review

Baseline screenshots showed an oversized Copy row inside every bubble, repeating participant names, a boxed conversation inside the workspace and a stacked textarea/action bar. The RC gives names and time separate positions, groups consecutive messages, fits short bubbles to the text, moves the secondary action outside the bubble and integrates Paste, input and Send in one row. The message list preserves the reader's place and offers a new-message control. The 44 px circular rail, persistent coral ring, keyboard focus, reduced-motion handling and route-aware security strip remain in the layout.

| State | Mobile | Desktop |
| --- | --- | --- |
| home | [Before](before/mobile/home.png) · [After](after/mobile/home.png) | [Before](before/desktop/home.png) · [After](after/desktop/home.png) |
| pairing | [Before](before/mobile/pairing.png) · [After](after/mobile/pairing.png) | [Before](before/desktop/pairing.png) · [After](after/desktop/pairing.png) |
| join | [Before](before/mobile/join.png) · [After](after/mobile/join.png) | [Before](before/desktop/join.png) · [After](after/desktop/join.png) |
| files | [Before](before/mobile/files.png) · [After](after/mobile/files.png) | [Before](before/desktop/files.png) · [After](after/desktop/files.png) |
| messages | [Before](before/mobile/messages.png) · [After](after/mobile/messages.png) | [Before](before/desktop/messages.png) · [After](after/desktop/messages.png) |
| activity | [Before](before/mobile/activity.png) · [After](after/mobile/activity.png) | [Before](before/desktop/activity.png) · [After](after/desktop/activity.png) |
| settings | [Before](before/mobile/settings.png) · [After](after/mobile/settings.png) | [Before](before/desktop/settings.png) · [After](after/desktop/settings.png) |
| offer | [Before](before/mobile/offer.png) · [After](after/mobile/offer.png) | [Before](before/desktop/offer.png) · [After](after/desktop/offer.png) |
| transfer | [Before](before/mobile/transfer.png) · [After](after/mobile/transfer.png) | [Before](before/desktop/transfer.png) · [After](after/desktop/transfer.png) |
| name-saved | [Before](before/mobile/name-saved.png) · [After](after/mobile/name-saved.png) | [Before](before/desktop/name-saved.png) · [After](after/desktop/name-saved.png) |
| disconnected | [Before](before/mobile/disconnected.png) · [After](after/mobile/disconnected.png) | [Before](before/desktop/disconnected.png) · [After](after/desktop/disconnected.png) |

Additional mobile views: [Conversation](after/mobile/conversation.png) · [Long display name](after/mobile/long-name.png) · [Simulated keyboard height](after/mobile/keyboard.png) · [Recovery](after/mobile/recovering.png) · [Scanner](after/mobile/scanner.png). Screens use synthetic content and expired test codes.

## Decision

**READY FOR PHYSICAL ACCEPTANCE.** The candidate has demonstrated physical relayed transfers in both directions. The remaining physical gates include independent download hashes, a direct-route test, the Chrome/Safari T08 QR procedure, a larger transfer and recovery over an extended session. Provider permission and the hosted release manifest check also remain open. For each test append date, build, device/browser, sender, mode, selected types at both ends, file sizes, hashes, duration, status and a private evidence reference. Accepted statuses are PASS, FAIL, PENDING PHYSICAL TEST, BLOCKED and NOT APPLICABLE.
