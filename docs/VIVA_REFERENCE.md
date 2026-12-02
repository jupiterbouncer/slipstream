# Slipstream viva reference

**Audited implementation** `238c8cb5401e4461e3b57fdfc8fec0f3b27b891e`, version `1.0.0-rc.1`, diagnostic schema 2. The starting checkout was `aa27b420893f9ee4f0ab0554d00a4bd45632a7fb`. Physical reports name engineering candidate `a511df62a34d06bef3a2f268d1be3c5fd75fdfee`. Release manifests identify the commit used to package a particular build. The source checkout shows “Development copy.” [Build code](../deploy/package-infinityfree.php) · [Evidence register](../qa/release/ACCEPTANCE.md)

## Opening answer

Two people want to share a file without leaving an uploaded copy on an application server. Slipstream pairs two online browsers, asks the receiver to accept each file, then verifies the bytes before making a download available. PHP and MySQL exchange connection details. A WebRTC channel carries the files, names, requests and conversation. A TURN provider can relay encrypted traffic. The project has no offline delivery, automatic peer discovery, group room or persistent cloud file store. Large files are constrained by whole-file hashing in browser memory.

For a five-person practice round, one member can trace the code and database, one the browser connection, one the sender, one the receiver and workspace, and one the tests and release evidence. Rotate roles so everyone can explain where the byte stream travels and what constitutes success.

## Walkthrough 1 · From homepage to open channel

1. `DOMContentLoaded` binds **Send a file** to `startHostFlow`. It calls `Api.createSession`. PHP applies creation limits, generates a code, inserts a row with a UTC expiry and returns HTTP 201. The browser shows the code and locally encodes `pairingLink()` (current origin and pathname plus `?join=CODE`). Copy code/link, cancel and new-code actions are available. A stale async create result is deleted. [UI controller](../js/app.js) · [Signaling routes](../api/sessions.php)
2. The joiner chooses **Receive a file** or opens the join URL. The camera path uses a secure context, permission, rear-facing preference and a locally loaded decoder. `scannedJoinCode` extracts a single same-origin, same-app-path join parameter, treating `/index.html` and `/` equivalently. It passes the code to the ordinary submit handler. Manual entry trims and uppercases. `Api.getSession` verifies active status. A valid lookup alone does not reserve the second seat. [Scanner](../js/scanner.js) · [HTTP client](../js/api.js)
3. Each calls `SlipstreamPeer.start`. `SlipstreamTurn.load` optionally fetches validated provider ICE servers. Host `initHost` creates the ordered channel, creates an SDP offer and sets its local description. Joiner `initJoiner` installs `ondatachannel`. Polls exchange the host offer, joiner answer and candidates. The server protects the first answer with a conditional update. [Peer manager](../js/webrtc.js) · [TURN loader](../js/turn.js)
4. The browsers run ICE connectivity checks and select a route. DTLS protects the peer transport. SCTP provides the data channel. `setupDataChannel.onopen` calls `beginSession` and `initializeTransferEngines`, sends the default device name, opens Files and begins bounded post-open signaling. `getStats` can subsequently identify the selected pair. After deletion or expiry of signaling a healthy channel can keep sharing. [Peer](../js/webrtc.js) · [Workspace](../js/app.js)

## Walkthrough 2 · Follow a 16,385-byte file

```mermaid
sequenceDiagram
    participant H as Host / sender
    participant J as Joiner / receiver
    H->>H: Hash original file and generate transfer ID
    H->>J: file-offer (nested metadata and SHA-256)
    J->>H: file-accept after consent
    H->>J: file-start
    H->>J: Raw 16384 bytes
    H->>J: Raw 1 byte
    J-->>H: file-progress (confirmed bytes)
    H->>J: file-complete (16385 bytes, 2 chunks, hash)
    J->>J: Check counts, assemble Blob, recompute SHA-256
    J->>H: file-complete-ack (verified, size, digest)
    J->>J: Enable verified download
```

Progress can interleave with sending. There is no wait for a progress ACK between slices. `FileQueue.run` shifts the next file and awaits `startFileSend → SlipstreamFileSender.start`. The sender goes through `hashing → awaiting-acceptance → sending → awaiting-verification → completed`. `prepareOffer` computes the digest and sends the offer. `sendChunks` reads each Blob slice only after any buffer wait. `file-complete` tells the receiver what the sender queued. [Queue](../js/file-queue.js) · [Sender](../js/file-sender.js)

`SlipstreamFileReceiver.offer` checks the ID, metadata and size before showing a decision. Receiver states are `awaiting-decision → ready → receiving → verifying → completed`. `handleBinaryChunk` checks each expected length. `verify` checks counts, hashes and sends the ACK. `setupDownloadButton` attaches the verified Blob to a user-initiated download. Only `SlipstreamFileSender.control` can turn the matching ACK into sender success. A lost ACK can therefore produce different outcomes at the two ends. Failed, rejected and cancelled offers have separate terminal states. [Receiver](../js/file-receiver.js) · [Shared cleanup](../js/transfer-protocol.js) · [Download UI](../js/app.js)

## Technical constants

Values are source defaults or fixed wire/UI values. Private deployed overrides are unknown. Times are JavaScript scheduling thresholds and can be delayed by browser suspension. In this table `Peer` means `SlipstreamPeer` in `js/webrtc.js`.

| Parameter | Exact implemented value | Unit | Source file / symbol | Purpose |
|---|---|---|---|---|
| Code length | 6 default, browser fixed at 6 | characters | `config/config.php session.code_length`, `js/app.js handleJoinSubmit` | Pairing |
| Generated alphabet | `23456789ABCDEFGHJKLMNPQRSTUVWXYZ` (32) | symbols | `api/sessions.php generatePairingCode` | Random byte modulo 32 per position |
| Browser accepted alphabet | `^[A-Z2-9]{6}$` after uppercase | regex | `js/app.js handleJoinSubmit`, `js/scanner.js scannedJoinCode` | Manual/link/scan validation |
| API accepted alphabet | `^[A-Z0-9]{4,10}$` after trim/uppercase | regex | `api/sessions.php` code guard | Address a session |
| Collision budget | 10 candidate generations | attempts | `api/sessions.php generatePairingCode` | Check uniqueness before INSERT |
| Pairing lifetime | 10 default (600 s) | minutes | `config/config.php expiry_minutes` | Bounds signaling lookup |
| Failed lookup limit | 10, window 60 by default | attempts, seconds | `api/db.php isRateLimited`, `config/config.php rate_limit` | Measured from last counted failure |
| Creation limit | 10 fallback, window 60 default | creations, seconds | `api/db.php allowSessionCreation` | Separate fixed window per IP |
| Lazy cleanup | Sessions older than expiry, counters older than 15 | minutes for counters | `api/db.php runLazyCleanup` | On signaling requests |
| SDP / ICE field caps | 60,000 SDP / 4,096 candidate / 256 mid or username fragment | bytes | `api/sessions.php` SDP and ICE routes | PHP string validation |
| Poll interval | 2,500 default, minimum 1,000 | ms | `js/webrtc.js SIGNALING_POLL_MS`, `Peer.constructor` | After prior poll finishes |
| Poll failure budget | Stop on 5th consecutive transient failure (up to 4 subsequent tries) | failures | `Peer.startPolling` | Bound setup retries |
| Poll backoff | `min(30000, interval × 2^failures)`, normally 5,000/10,000/20,000/30,000 after failures | ms | `Peer.startPolling` | Schedule next attempt |
| Remote candidate retries | 3 total applications for InvalidStateError (2 retries) | attempts | `Peer.pollCandidates` | Bound retries per candidate |
| Setup / ordinary fetch timeout | No explicit overall setup or individual signaling fetch deadline | — | `Peer.startPolling`, `js/api.js request` | Expiry is checked on server requests |
| Post-open grace / ceiling | 10,000 / 30,000 from open | ms | `js/webrtc.js POST_OPEN_TRICKLE_MS, MAX_POST_OPEN_MS` | Drain/retire signaling |
| Disconnection window | 30,000 | ms | `js/webrtc.js DISCONNECT_RECOVERY_MS` | Preserve existing connection during interruption |
| Google STUN | 2 servers, port 19302 each | servers / port | `Peer.constructor rtcConfig` | `stun.l.google.com` and `stun1.l.google.com` |
| TURN settings / timeout | Empty domain and key by default / 4,000 | ms for deadline | `js/turn-config.js`, `js/turn.js timeoutMs` | Optional provider discovery including body |
| TURN validation | ≤32 entries, 1–16 URLs per entry, ≤512 units/URL, username ≤1,024, credential ≤4,096, config key ≤2,048 | counts / UTF-16 units | `js/turn.js validateServers, load` | Validate provider response/config |
| Channel reliability | `ordered:true`, retransmission count and packet lifetime unset | browser configuration | `Peer.initHost` | Reliable ordered messages |
| Maximum file | 104,857,600 (100 MiB) inclusive | bytes | `js/transfer-protocol.js TransferProtocol.maxFileSize` | Per-file cap in UI and engines |
| Chunk payload | 16,384 (16 KiB), last ≤16,384 | bytes | `TransferProtocol.chunkSize` in `js/transfer-protocol.js` | Raw file slice |
| Chunk count | `ceil(size / 16384)`, 0–6,400 at supported sizes | messages | `js/file-sender.js prepareOffer` | Verify final count |
| Application binary header / sequence | 0 bytes, no application sequence or endian fields | bytes | `js/file-sender.js sendChunks` | One ordered stream |
| Filename / MIME cap | 255 each | UTF-16 units | `TransferProtocol.validMetadata` | Bound offer fields |
| Transfer ID / hash | UUID v4 / 64 lowercase hex digits (256 bits) | identifiers | `TransferProtocol.validId, digest` | Correlate controls and compare content |
| High water | Pause above 1,048,576, equality permits sending | bytes queued | `js/file-sender.js sendChunks` | Backpressure entry |
| Low water | 262,144, resume at or below | bytes queued | `js/file-sender.js prepareOffer, waitForBuffer, finish` | Low event threshold, restored on finish |
| Progress report | Final bytes OR ≥250 ms OR ≥1% of file since last report | ms / bytes | `js/file-receiver.js handleBinaryChunk` | Confirm receiver progress |
| UI progress repaint | Normally ≥100 ms apart, final count bypasses throttle | ms | `js/app.js handleTransferProgress` | Limit rendering |
| File transfer deadlines | 60,000 default for offer/ACK and accepted inactivity, initial sender hash untimed | ms | `js/transfer-protocol.js SlipstreamTransfer`, `js/file-sender.js prepareOffer, sendChunks` | Bound stalls |
| Application retransmission of chunks | 0 | retries | `js/file-sender.js sendChunks` | Reliability provided by SCTP |
| Request expiry / outstanding | 60,000 / 1 per endpoint | ms / request | `js/file-requests.js FileRequests.begin` | Pending request lifetime |
| Versioned app envelope | 65,536 maximum incoming serialized length | UTF-16 units | `Peer.handleIncomingData` | Bound v1 application controls |
| Text payload | ≤8,192 UTF-8 bytes AND ≤8,192 UTF-16 units, nonblank | bytes / units | `js/application-messages.js AppMessages.valid` | Text and link messages |
| Nickname | 32 | UTF-16 units | `AppMessages.nickname, valid` in `js/application-messages.js` | Normalize and validate |
| Previews | Read 12 signature bytes, text sample ≤32,768 bytes, no distinct image/PDF size cap | bytes | `js/file-viewer.js readPreview` | Format recognition and text truncation |
| Speed estimate | Update after ≥0.5 elapsed | seconds | `js/app.js handleTransferProgress` | Estimate bytes/s and ETA separately from progress ACKs |
| QR output | Width=height clamped 160–200, black on white, correction M | CSS pixels / level | `js/app.js startHostFlow` | Render join URL locally |
| QR capture | Centered square ≤600 per edge, 150 between scan attempts, `dontInvert` | pixels / ms | `js/scanner.js setupScanner` | Camera decoding |
| Diagnostics retention | 200 events, 50 transfer summaries, 32 gathering-error groups, 20 recent interruptions | entries per attempt | `Peer.log, recordTransfer, recordGatheringError, finishRecovery` | Bounded report memory |
| Display timing | 1,000 session/diagnostic refresh, 3,200 toast, 2,400 name feedback, 2,000 temporary clipboard feedback | ms | `js/app.js beginSession` and handlers, `js/ui-motion.js showToast`, `js/share-text.js notice` | Local feedback |
| Conversation layout | Group successive same-author messages <120,000 ms apart, follow threshold <48 px, composer grows to 112 px | ms / CSS pixels | `js/share-text.js setupTextSharing` | Readability and scroll position |

## Networking and CS341 concepts

A NAT maps private endpoints onto external addresses and ports. STUN can reveal an external mapping (server-reflexive candidate). ICE gathers local, reflexive and optionally relayed candidates, checks combinations and selects a working pair. TURN supplies a forwarding address when a relay is available. SDP describes the proposed transport, including information the browsers use to establish it. PHP only conveys descriptions and candidates. Browsers implement checks, selection, DTLS encryption, SCTP ordering and retransmission. Slipstream implements signaling, channel configuration, backpressure and the application-level consent/verification exchange. [ICE specification](https://www.rfc-editor.org/rfc/rfc8445.html) · [WebRTC data channels](https://www.rfc-editor.org/rfc/rfc8831.html) · [Peer code](../js/webrtc.js)

| Course concept | Concrete example to explain at the exam |
|---|---|
| HTML and CSS | Named buttons, native dialogs, labelled tab panels, media queries, focus-visible outlines, safe areas and reduced-motion styling. [HTML](../index.html) · [Styles](../css/style.css) |
| DOM and events | `selectView` updates `hidden`, `aria-selected` and focus. Click, key, channel-open, message and buffer-low events drive the workspace. [Controller](../js/app.js) |
| Promises and async execution | `FileQueue.run` awaits the terminal result before shifting again. `receiveQueue.then` serializes incoming data even across asynchronous Blob conversion. [Queue](../js/file-queue.js) · [Peer](../js/webrtc.js) |
| HTTP, JSON and REST-style resources | `fetch` POSTs a session, GET polls SDP and POSTs ICE. Pending descriptions return 204. Cleanup uses a POST action endpoint. [Client](../js/api.js) · [PHP dispatcher](../api/sessions.php) |
| MySQL and prepared statements | A primary key identifies a temporary pair. The PHP process binds values through PDO. Conditional SQL arbitrates competing answers. [Persistence](../api/db.php) · [Schema](../database/schema.sql) |
| Client/server and peer-to-peer | Both browsers depend on the server for introductions. After opening, each consent decision, byte and message crosses the RTC channel. [Architecture](ARCHITECTURE.md) |
| Browser security and permissions | Camera capture requires permission and a secure context. Clipboard access may fail. SHA-256 uses Web Crypto. Filename and chat rendering use text nodes. [Scanner](../js/scanner.js) · [Composer](../js/share-text.js) · [Digest](../js/transfer-protocol.js) |

## Engineering decisions

**Documented decisions.** Temporary codes, PHP/MySQL polling and browser data channels come from the course design. They allow pairing on a conventional PHP host while leaving file transport to peers. The historical protocol chose fixed raw binary slices, buffer thresholds, whole-file hashing and a receiver ACK. The integration report records the concrete failure that justified the ACK and the single ordered dispatcher. Later connectivity and release evidence records why TURN, bounded post-open exchange, the recovery grace period and progress-based timeouts were added. [Original brief, historical](../SLIPSTREAM_ASSISTANT_PROMPT.md) · [Integration record](../qa/PHASE2_INTEGRATION.md) · [Phase 5 evidence](../qa/phase5/README.md) · [Release register](../qa/release/ACCEPTANCE.md)

**Retrospective interpretation.** Local Blob downloads let the recipient decide when to save a verified file without a hosted file store. A one-file-at-a-time queue makes raw chunks unambiguous and gives each offer its own consent decision. The lower buffer threshold allows draining before another burst. These are consequences of the implementation. The repository establishes neither optimal threshold values nor a universal mobile memory guarantee.

## Testing and debugging at the viva

Start with the build and endpoint roles. Identify whether the failure occurred during lookup, SDP exchange, ICE checks, channel opening, transfer verification or saving to disk. Match the two reports' transfer IDs, sizes, checks and selected candidate types. A successful HTTP response, an accepted ICE candidate, an open channel, a verified receiver Blob, a sender ACK and a matching saved-download hash each establish a different stage.

The Node suite uses real transfer engines with mock channels and mocked connectivity. The loopback suite uses real Chrome peers and on-disk downloads, with simulated faults/camera. Physical Brave/Safari reports on candidate `a511df62a34d` confirm two relay sessions. The laptop sender received its ACK in one session. Only the receiver report survives in the reverse direction. A Phase 5 report selected srflx/srflx across mobile data and school Wi-Fi but contains no file outcome. Independent physical download hashes, an RC physical direct transfer and native interruption checks remain open. [Test results](TESTING.md) · [Owner matrix](../qa/release/ACCEPTANCE.md)

## Practice questions and answers

Use the last column to open the exact file and search for the named symbol. For the multiple-choice questions, explain why the chosen condition matters.

| # | Question | Answer | Source / symbol |
|---|---|---|---|
| 1 | **MC.** Who generates the code: PHP, the QR library or the host RTC peer? | PHP. The host browser receives the code and renders the join URL. | [sessions.php](../api/sessions.php) `generatePairingCode` |
| 2 | **MC.** Is the default code six digits, six symbols from 32, or a UUID? | Six symbols from 32. A UUID identifies a file transfer or request. | [sessions.php](../api/sessions.php) `generatePairingCode` |
| 3 | Can the join form accept O? Can the generator emit it? | The form accepts A–Z including O. The generator omits O, I, 0 and 1. | [app.js](../js/app.js) `handleJoinSubmit` · [sessions.php](../api/sessions.php) `generatePairingCode` |
| 4 | Why is byte modulo alphabet length unbiased here? | Each of 32 indices has exactly eight representatives among the 256 byte values. | [sessions.php](../api/sessions.php) `generatePairingCode` |
| 5 | What if a generated code is occupied? | Up to ten candidate draws and uniqueness checks. The table primary key still arbitrates concurrent inserts. | [sessions.php](../api/sessions.php) `generatePairingCode` |
| 6 | Does an expired code end a healthy opened channel? | The next active lookup fails. Browser data exchange can continue independently. | [sessions.php](../api/sessions.php) `getActiveSession` · [webrtc.js](../js/webrtc.js) `startPolling` |
| 7 | What if two phones answer? | First stored answer wins, an identical retry succeeds, a different answer gets 409. | [sessions.php](../api/sessions.php) answer UPDATE |
| 8 | Why does a failed join leave the host's code usable? | Reset deletes only for a host or an established sharing session. | [app.js](../js/app.js) `resetApp` |
| 9 | Does the scanner navigate to a decoded web address? | It extracts one valid join code from a same-origin matching application path and invokes the join flow. | [scanner.js](../js/scanner.js) `scannedJoinCode` |
| 10 | How is a second host code issued? | Disable controls, close old peer, await successful deletion, then create a new session. | [app.js](../js/app.js) `regenerateCode` |
| 11 | **MC.** While waiting for SDP does GET return 202, 204 or 404? | 204 for a valid session with no description yet. Missing/expired sessions get 404. | [sessions.php](../api/sessions.php) `sendNoContent` |
| 12 | Which role does a host request in an ICE GET? | `joiner`. The query names the contributor. | [webrtc.js](../js/webrtc.js) `startHostPolling` |
| 13 | How do concurrent ICE POSTs avoid losing rows? | SQL appends JSON in one UPDATE on the allowlisted role column. | [sessions.php](../api/sessions.php) ICE POST |
| 14 | How do SQL injection mitigations apply to a column name? | The code selects one of two fixed column names. Values use bound parameters and native prepares. | [sessions.php](../api/sessions.php) ICE route · [db.php](../api/db.php) `getDbConnection` |
| 15 | What happens after three consecutive transient poll failures? | Default next delay is 20 seconds. A successful pass resets the counter. Five consecutive failures stop the loop. | [webrtc.js](../js/webrtc.js) `startPolling` |
| 16 | How do two people on the same public IP affect limits? | They can share a creation or lookup counter. A valid GET of the session clears the lookup counter. | [db.php](../api/db.php) `allowSessionCreation, clearRateLimit` |
| 17 | Why might the API client show a web-page error? | It expected JSON but got HTML. A browser challenge or bad rewrite can cause this. Inspect response type and resource without publishing the join code. | [api.js](../js/api.js) `request` |
| 18 | What if optional TURN discovery stalls? | After 4 s the request is aborted. Peer setup proceeds with the two Google STUN entries. | [turn.js](../js/turn.js) `load` · [webrtc.js](../js/webrtc.js) `start` |
| 19 | **MC.** Which proves relay selection: a relay candidate gathered, accepted or on the selected pair? | A relay on either end of the selected pair. | [webrtc.js](../js/webrtc.js) `logCandidatePairs` |
| 20 | Does successful `addIceCandidate` prove the address is reachable? | It proves the browser accepted the entry. Check responses and the transport-selected pair establish more. | [webrtc.js](../js/webrtc.js) `pollCandidates, logCandidatePairs` |
| 21 | What if an early candidate temporarily fails but later candidates work? | Keep the cursor at the gap, try later entries, deduplicate replays and defer the end marker. | [webrtc.js](../js/webrtc.js) `pollCandidates` |
| 22 | When can both peers stop polling? | After open, at a successful drained poll after the 10 s grace period with local gathering complete and remote end applied, or at the 30 s ceiling. Terminal signaling errors can end it earlier. | [webrtc.js](../js/webrtc.js) `setupDataChannel, startPolling` |
| 23 | What recovers during a short network interruption? | The existing peer and channel may recover within 30 s. Native failure ends the attempt sooner. No ICE restart is initiated. | [webrtc.js](../js/webrtc.js) `checkConnection` |
| 24 | Which layer implements retransmissions? | Browser SCTP for this reliable, ordered channel. JavaScript sends each file slice once. | [webrtc.js](../js/webrtc.js) `initHost` · [sender](../js/file-sender.js) `sendChunks` |
| 25 | How are transport confidentiality, integrity and identity different? | DTLS protects the transport. The application compares SHA-256 digests for file integrity. The code holder and a display name provide no independent personal identity check. | [architecture](ARCHITECTURE.md) · [transfer-protocol.js](../js/transfer-protocol.js) `digest` |
| 26 | How many chunks for 0 B, 16,385 B and 100 MiB? | 0, 2 and 6,400. The final slice can be shorter. | [sender](../js/file-sender.js) `prepareOffer, sendChunks` |
| 27 | How many payload bytes remain after a binary chunk header? | Up to 16,384. Slipstream adds zero header bytes. | [sender](../js/file-sender.js) `sendChunks` |
| 28 | Why can unlabelled chunks share a channel with chat? | Text frames parse as JSON, binary frames go to the one active receiver. A Promise chain preserves arrival order through Blob conversion. | [webrtc.js](../js/webrtc.js) `setupDataChannel, handleIncomingData` |
| 29 | **MC.** At exactly 1,048,576 queued bytes, pause or continue? | Continue. The high-water test is strictly greater. A paused sender resumes at or below 262,144. | [sender](../js/file-sender.js) `sendChunks, waitForBuffer` |
| 30 | What progress does the sender display? | Receiver-reported bytes, bounded by bytes already sent. Reports occur on end, elapsed time or byte delta. | [sender](../js/file-sender.js) `control` · [receiver](../js/file-receiver.js) `handleBinaryChunk` |
| 31 | What happens if a one-byte final slice arrives early? | When a full chunk is expected its length fails validation. An active receiver reports INVALID_CHUNK_SIZE and releases partial data. | [receiver](../js/file-receiver.js) `handleBinaryChunk` |
| 32 | What distinguishes missing data from equal-length corruption? | Counts/total bytes fail with SIZE_MISMATCH. Equal-sized data can pass counts and then fail the SHA-256 comparison with HASH_MISMATCH. | [receiver](../js/file-receiver.js) `verify` |
| 33 | When does the sender mark success? | In awaiting-verification, on matching transfer ID, verified status, byte count and digest. | [sender](../js/file-sender.js) `control` |
| 34 | Could verification succeed while sender success remains unknown? | Yes. A receiver report proves local verification. A sender report or equivalent observation is needed to confirm receipt of the ACK. | [receiver](../js/file-receiver.js) `verify` · [register](../qa/release/ACCEPTANCE.md) |
| 35 | Can a transfer take over a minute? | Yes. Active byte progress renews the inactivity watchdog. The offer decision and final ACK have separate waits. | [transfer-protocol.js](../js/transfer-protocol.js) `watchProgress` |
| 36 | What does cancelling while hashing send? | No cancel control because the offer has not been sent. A late digest result is discarded. | [transfer-protocol.js](../js/transfer-protocol.js) `cancel` · [sender](../js/file-sender.js) `prepareOffer` |
| 37 | What happens to the queue on decline versus failure? | Decline/cancel advances to the next pending file. Failure stops the loop for review. Clearing pending leaves the active engine alone. | [file-queue.js](../js/file-queue.js) `run, clear` |
| 38 | Can a file request read the host's filesystem? | No. The host opens a picker and chooses a file. Its transfer still requires the joiner's acceptance. | [app.js](../js/app.js) `requestPicker.onchange` · [file-requests.js](../js/file-requests.js) `respond` |
| 39 | What if the file request response is late? | The pending ID has expired or changed. The stale result is ignored. | [file-requests.js](../js/file-requests.js) `begin, receive` |
| 40 | Why can fewer than 8,192 visible characters exceed the text limit? | UTF-8 may need several bytes per character. Both encoded byte length and JS string length are checked. | [application-messages.js](../js/application-messages.js) `AppMessages.valid` |
| 41 | How does a received HTML snippet appear? | As literal text. Only a whole valid HTTP(S) URL creates a link. | [share-text.js](../js/share-text.js) `append` · [application-messages.js](../js/application-messages.js) `link` |
| 42 | Which messages create Activity entries? | The UI records local observations such as a share, connection or transfer state. There is no Activity wire type. | [app.js](../js/app.js) `recordActivity, trackTransfer` · [session.js](../js/session.js) `record` |
| 43 | How does the preview handle an SVG or HTML source file? | Recognized text/source is shown as literal text up to 32 KiB. Binary image/PDF detection uses signatures. | [file-viewer.js](../js/file-viewer.js) `readPreview, createPreviewDialog` |
| 44 | Why can verified files outlive the connection? | Reset moves verified download rows to the home screen in the same document. Removing one revokes its object URL. | [app.js](../js/app.js) `setupDownloadButton, resetApp` |
| 45 | What limits memory, and what can still grow? | Per-file cap and backpressure bound file size and outgoing buffering. Hashing uses whole-file buffers. Retained files, queue, messages and activity can accumulate. | [protocol base](../js/transfer-protocol.js) `digest` · [app.js](../js/app.js) `setupDownloadButton` |
| 46 | How does keyboard navigation switch workspaces? | Arrow Up/Down wraps the tab selection. Home/End jump to first/last. The active panel is shown, tab focus and ARIA state updated. | [app.js](../js/app.js) `selectView` |
| 47 | What proves that a package was built from a specific source? | Compare full SHA in release.json, embedded release info, commit-named assets and committed blobs. An owner must separately identify the hosted installation. | [packager](../deploy/package-infinityfree.php) `committed` · [checker](../qa/check-package.mjs) |
| 48 | What evidence supports a physical direct file transfer? | A selected non-relay route, transfer outcome and matching independently calculated download hash on separate devices for the identified build. The earlier srflx/srflx report established a connection only. | [acceptance matrix](../qa/release/ACCEPTANCE.md) · [webrtc.js](../js/webrtc.js) `snapshot` |
| 49 | Does a headless browser test establish that the iPhone camera works? | A synthetic camera tests decoding and workflow. Owner-confirmed Brave/Safari QR on hostel Wi-Fi is separate evidence. The Chrome/Safari T08 procedure remains open. | [browser harness](../qa/browser-recovery.mjs) · [physical register](../qa/release/ACCEPTANCE.md) |
| 50 | What would happen if an ordinary API fetch hung before connection? | The poll awaits it. There is no specific setup/fetch deadline. Closing the peer aborts poll requests. This is a reliability limitation to distinguish from the four-second TURN timeout. | [api.js](../js/api.js) `request` · [webrtc.js](../js/webrtc.js) `startPolling, stopPolling` |
