# Submission audit · 2 December 2026

**Assessment.** The repository is suitable for source review and viva preparation. Local engineering evidence includes verified downloads at the 100 MiB limit. Final physical-device and hosted release acceptance is **open**. The [viva reference](VIVA_REFERENCE.md) contains the two walkthroughs, [authoritative constants table](VIVA_REFERENCE.md#technical-constants) and 50 answered questions. [Results and limitations](TESTING.md) · [Physical acceptance register](../qa/release/ACCEPTANCE.md)

## What was audited

| Identity | Meaning |
|---|---|
| `aa27b420893f9ee4f0ab0554d00a4bd45632a7fb` | Starting clean checkout on the existing local `fix/release-readiness` branch. Its tree also matches the observed remote master `11605c41bccb8160a495348564d24341ba717e30`, which includes the previous release-readiness work through PRs #18 and #19. The remote head listing no longer advertised the release-readiness branch. |
| `238c8cb5401e4461e3b57fdfc8fec0f3b27b891e` | Audited application and locally browser-tested package, including the help-text and source-comment corrections. `1.0.0-rc.1`, diagnostic schema 2. The later fixture-path and documentation changes do not modify shipped application sources. |
| `a511df62a34d06bef3a2f268d1be3c5fd75fdfee` | Earlier packaged engineering candidate named by the owner’s physical device reports. Its recorded identity is preserved. Later QA scripts and help copy have their own revision history. |
| Hosted deployment | The public manifest did not supply a verifiable SHA to this audit. Endpoint reports establish the tested frontend identifier. The installed backend/config and the currently public release still need owner verification. |

## Markdown disposition

All **14 original Markdown files** were reviewed, including nested QA directories. The original build prompt stays byte-for-byte intact. No academic report, fixture or screenshot was deleted. Four old entry paths remain short pointers so prior course and release references still resolve.

| Original document | Purpose, accuracy and disposition |
|---|---|
| [README](../README.md) | Retained entry point. Updated setup, two-peer scope, live link, screenshot and guide index. |
| [PHASE2_PROTOCOL](../PHASE2_PROTOCOL.md) | Earlier design contract mixed present behavior with build tasks and acceptance criteria. Consolidated the verified wire details into [Protocol](PROTOCOL.md). Historical references keep this filename. |
| [APPLICATION_MESSAGES](../APPLICATION_MESSAGES.md) | Valid v1 contract duplicated dispatcher details. Consolidated it with file and signaling contracts, including legacy limits and local Activity handling. |
| [INFINITYFREE_DEPLOYMENT](../INFINITYFREE_DEPLOYMENT.md) | Hosting, account-specific examples, package rules and rollback overlapped TURN setup. Consolidated in [Deployment](DEPLOYMENT.md), using account-panel instructions in place of installation identifiers. |
| [TURN_SETUP](../TURN_SETUP.md) | Split operational setup into Deployment and route interpretation into [Architecture](ARCHITECTURE.md). Retired the old diagnostic label in favor of release metadata/schema. |
| [SLIPSTREAM_ASSISTANT_PROMPT](../SLIPSTREAM_ASSISTANT_PROMPT.md) | Original academic build brief and historical scope. Its exclusions, planned features and phase exit criteria are historical requirements. |
| [qa/DEMO_SCRIPT](../qa/DEMO_SCRIPT.md) | Retained presentation deliverable. Replaced the early direct-only demo, “6-digit” wording, memory guarantee and immediate-disconnect claims with a repeatable current walkthrough. |
| [qa/PHASE2_INTEGRATION](../qa/PHASE2_INTEGRATION.md) | Archived in place. Unique integration repairs, two-tab browser circumstances and three fixture digests. Removed obsolete prospective Docker instructions. |
| [qa/TEST_PLAN](../qa/TEST_PLAN.md) | Retained source case IDs for the execution report. Consolidated outdated pass criteria/checkmarks into current evidence references. |
| [qa/TEST_EXECUTION_REPORT](../qa/TEST_EXECUTION_REPORT.md) | Archived in place. Preserved author-reported Phase 2 and Phase 3 outcomes, repaired machine-local links and labelled uncorroborated metrics and obsolete code excerpts. |
| [qa/graphics/README](../qa/graphics/README.md) | Retained the Phase 2 visual asset catalogue, repaired relative references and replaced duplicate direct-only Mermaid with a link to current architecture. |
| [qa/phase5/README](../qa/phase5/README.md) | Archived in place. Reproduction details, candidate-drain/answer bugs, historic direct and relay observations, before/after screenshot pairs. Updated the test instructions link. |
| [qa/release/ACCEPTANCE](../qa/release/ACCEPTANCE.md) | Retained as the dated candidate evidence register. Clarified confirmed Brave/Safari QR versus the pending Chrome/Safari T08 flow and kept older live inspection separate. |
| [qa/release/OWNER](../qa/release/OWNER.md) | Retained as the actionable device/hosting procedure, aligned deployment link and promotion wording with the repository's merge history. |

New primary documents are [Architecture](ARCHITECTURE.md), [Protocol](PROTOCOL.md), [Deployment](DEPLOYMENT.md), [Testing](TESTING.md), [Viva reference](VIVA_REFERENCE.md) and [Changelog](../CHANGELOG.md). This audit records provenance and unresolved findings. The full superseded text remains available in Git at the starting SHA.

## Reconciled claims

| Earlier claim or ambiguity | Source-grounded conclusion |
|---|---|
| Local, direct-only; TURN outside scope | Two Google STUN servers by default, optional validated Metered discovery, browser-selected direct or relayed ICE pair. TURN forwards encrypted traffic. [Peer](../js/webrtc.js) · [TURN](../js/turn.js) |
| One simple transfer screen; messaging excluded; Phase 1 test controls | Files, Messages and Activity tabs, Settings, per-file consent, requests, sequential queue, previews, nicknames and local session statistics are implemented. Legacy text receipt remains. Current UI sends versioned text. No dedicated Phase 1 test-message form. [HTML](../index.html) · [Controller](../js/app.js) · [App messages](../js/application-messages.js) |
| “Bidirectional files,” concurrent queue, automatic resume | Either physical device can be sender in a fresh pairing. Only the host sends files in a given session. One active engine per role. Both peers can send text. Temporary recovery retains the same channel. Permanent loss requires re-pairing and a fresh offer. [Queue](../js/file-queue.js) · [Recovery](../js/webrtc.js) |
| Six digits; validator describes generated alphabet | PHP generates six symbols from a 32-symbol alphabet using cryptographic random bytes. Six-character browser and 4–10-character API validators are both broader. [Constants](VIVA_REFERENCE.md#technical-constants) |
| 100 MB, 16 KB, binary headers, progress equals success | 100 MiB inclusive, 16 KiB raw slices, zero application header bytes. Progress reflects receiver byte counts. Terminal success requires a matching verified ACK at the sender. [Transfer contract](PROTOCOL.md#file-transfer) |
| Immediate purge or zero server storage | Expiry denies active lookups. Explicit deletion and later request-driven cleanup remove rows. Signaling metadata and hashed rate counters exist on the server. [PHP](../api/sessions.php) · [Persistence](../api/db.php) |
| Whole-file memory stays flat; reset discards every file | Hashing reads whole buffers, receiver assembles a Blob, and previously verified downloads remain in tab memory until removal or document teardown. [Receiver](../js/file-receiver.js) · [Downloads](../js/app.js) |
| Named peers are authenticated; digest encrypts data | Nicknames are session labels, the code permits signaling, browser DTLS encrypts traffic and the digest checks contents against the offered hash. [Architecture](ARCHITECTURE.md#security-privacy-and-resource-limits) |
| Application PHP session/cookie or unconditional privacy guarantee | No `session_start`, app cookie or login in the runtime. Hosting verification is external. The page requests Google Fonts; gathering can contact STUN and the configured TURN provider. These services may observe connection metadata. [HTML](../index.html) · [HTTP client](../js/api.js) |
| Planned/unsupported features | No automatic nearby discovery, multiparty negotiation, folder/zipping workflow, background syncing, OS push/sound controls or resumable transfers. The original brief lists aspirations; no new delivery dates or roadmap are inferred. [Historical brief](../SLIPSTREAM_ASSISTANT_PROMPT.md) · [Workspace](../js/app.js) |
| “All physical tests passed” | Historical direct channel, physical relayed transfers, simulated browser faults, real loopback downloads and live manifest verification have distinct evidence requirements. [Testing](TESTING.md) |

## Source and housekeeping checks

The module-by-module [architecture source map](ARCHITECTURE.md#responsibilities-and-state) covers HTML/CSS, controller, HTTP client, WebRTC, TURN, QR dependencies, transfer engines, queue, previews, requests, messages, session and presentation. The [protocol](PROTOCOL.md) identifies specific PHP routes, schemas, persistence and validators. The [deployment guide](DEPLOYMENT.md) identifies the config loader/template, server routing, access rules and packaging allowlist. The [test inventory](TESTING.md) maps all six Node suites, API harness, browser harness and package checker to their scope.

- Validated all 21 resulting Markdown files and 383 relative link/image occurrences, including 13 heading references. All resolved. Replaced machine-specific Windows file URLs with repository-relative paths. Preserved the original academic brief and before/after screenshots.
- Repaired XML-invalid HTML entity references in all three archived SVGs, parsed them as standalone XML and corrected misleading memory/flow annotations. The [graphics catalogue](../qa/graphics/README.md) keeps their phase context.
- Changed the fixture generator and existing manifest to use paths relative to the manifest. Verified the ten original fixture digests and regenerated all ten to a temporary directory. Fixture bytes and expected hashes were preserved.
- Reviewed tracked paths, common private-key/token signatures, public TURN template, DB loader, ignores and package contents. No installed secret or private configuration was identified in the reviewed tracked tree/package. This check covers the submitted tree, not every historical blob or the hosting account. Generated upload directories remain ignored. Existing local packages may be rollback evidence and were left in place. Temporary QA services used loopback and independent data.
- Checked both local package manifests, release metadata, assets and committed sources. Building later documentation commits produces a new manifest SHA even if executable behavior is identical. The checked-in app displays its development identity outside a package.

## Open implementation and verification findings

| Finding | Evidence and consequence |
|---|---|
| Configuration and browser contract can diverge | PHP allows configuration of code length and TTL. Join/scan require exactly six symbols and pairing/help still display a static ten-minute lifetime. The checked-in defaults agree. Nondefault lengths/lifetimes are not end-to-end supported. [Loader](../config/config.php) · [Form](../index.html) · [Scanner](../js/scanner.js) |
| A rare code allocation race can return 500 | `generatePairingCode` checks availability before the separate INSERT. The primary key prevents duplicates, but the duplicate-key insert itself is not retried. Identified by inspection; no collision observed in the test runs. [Routes](../api/sessions.php) |
| Setup can wait on a stalled ordinary signaling request | Pre-open polling awaits each fetch. A fetch that never settles cannot advance the retry counter or observe server expiry. There is no explicit per-fetch or overall setup deadline. User cancellation closes the peer and aborts poll requests; the initial create/lookup calls have no AbortSignal. [Peer](../js/webrtc.js) · [API](../js/api.js) |
| Legacy text bypasses modern length checks | The unversioned text branch accepts a string without the v1 UTF-8/envelope bounds. The current composer uses v1. Identified by source inspection. [Dispatcher](../js/webrtc.js) · [Validator](../js/application-messages.js) |
| Browser timing failures remain recorded | One combined soak/large-file run exceeded the test's 45 s verification wait. A separate attempt sampled an in-progress selected pair. The default large-file run and a standalone STUN-only run subsequently passed. The failures do not establish data corruption or identify a root cause for the 50 MiB timeout. [Run outcomes](TESTING.md#2-december-audit-runs) |
| Device and hosting evidence is incomplete | Physical relay is established for the named candidate. Current-build physical direct transfer, external physical download hashes, sustained native recovery, hosted build identity and provider approval remain open. [Register](../qa/release/ACCEPTANCE.md) |

## OWNER ACTION REQUIRED

1. Choose the build to submit. Confirm permitted hosting use, identify the installed backend and compare the hosted manifest, both endpoint reports and package SHA. Confirm credential scope and quota privately.
2. Complete the outstanding minimum physical matrix on that build, including independent saved-download hashes, physical direct and relay evidence, both file directions, native QR/denial, interruption and a sustained session. Record any failed objective for an explicit release decision. [Owner procedure](../qa/release/OWNER.md)
3. Decide whether and how to publish these local commits and authorize any deployment. The previous remote release-readiness branch was absent when checked. This audit did not create a branch, push, merge or deploy.
