# Architecture and lifecycle

Slipstream lets two people share files and messages while both browsers are open. The service introduces the peers. Each browser handles consent, file bytes, verification and download locally. A sender who wants to receive a file starts another session with the roles reversed.

```mermaid
flowchart LR
    H[Host browser] <-->|HTTPS signaling| P[PHP sessions API]
    J[Joiner browser] <-->|HTTPS signaling| P
    P <--> DB[(MySQL)]
    H <-->|selected direct path| J
    H <-->|encrypted data| T[Optional TURN relay]
    T <-->|encrypted data| J
```

The lower paths are alternatives for the same channel. Both browsers use STUN during ICE gathering and can fetch optional TURN configuration before constructing the peer. Pair creation and transfer controls follow the [protocol](PROTOCOL.md).

## Responsibilities and state

| Component | What to trace |
|---|---|
| [HTML](../index.html), [CSS](../css/style.css), [motion](../js/ui-motion.js) | Five screen sections (home, pairing, join, connected, failed), native dialogs and Files/Messages/Activity panels. CSS handles safe-area insets, short landscape and narrow viewports, reduced motion and visible focus. A MutationObserver turns terminal transfer states into local status toasts. |
| [App controller](../js/app.js) | `showScreen` focuses the active heading. `selectView` maintains selected tab, roving tab stop, visible panel and unread markers. Arrow keys, Home and End navigate. `beginSession` initializes names, file requests, host queue and counters on channel open. Settings exposes rename and End session. |
| [HTTP client](../js/api.js), [PHP](../api/sessions.php), [database helpers](../api/db.php) | Introduce devices through a temporary code, exchange SDP and trickled ICE candidates, enforce expiry and counters. One pair per code. No file upload or server chat endpoint. |
| [Peer manager](../js/webrtc.js), [TURN discovery](../js/turn.js) | `SlipstreamPeer` owns one peer connection, channel, poller, recovery timer, input dispatch and route diagnostics. `SlipstreamTurn.load` obtains optional provider servers before connection setup. |
| [Transfer base](../js/transfer-protocol.js), [sender](../js/file-sender.js), [receiver](../js/file-receiver.js) | Per-file state, envelope validation, digesting, consent, buffered sending, length checks, verification and acknowledgment. Only one role-specific engine is instantiated per endpoint. |
| [Queue](../js/file-queue.js), [requests](../js/file-requests.js), [viewer](../js/file-viewer.js) | Host picks/drops files and can remove pending items or clear the queue. FIFO waits for each terminal outcome. Decline/cancel skip one, failure leaves remaining items for manual continuation. Receiver can request a host-selected file. Preview accepts a local selected File or a verified received Blob. |
| [Application message validator](../js/application-messages.js), [composer](../js/share-text.js), [session](../js/session.js) | Either peer can share multiline text or an explicit link, even between offers. Enter sends, Shift+Enter inserts a line. Clipboard denial gives a manual fallback. The app records activities in tab memory and counts verified files/bytes once per transfer stage. Clearing Activity removes the list and preserves totals. |
| [Scanner](../js/scanner.js), [encoder](../js/vendor/qrcode.min.js), [decoder](../js/vendor/jsQR.js) | Host draws the join URL locally. The receiver requests camera permission on demand. It lazy-loads jsQR, samples a centered square and extracts a same-origin code. Dismissal, page hide and tab hiding stop tracks. Manual entry remains available. |

Default names are Sender and Receiver. Saving a valid nickname sends it to the peer and updates name labels, including earlier messages. Messages and file requests mark off-screen tabs unread. New-message controls preserve the reader's place. Updates use local status regions, labels, focus management and text as well as color. Native iOS keyboard and assistive technology checks remain open. [Workspace screenshot](../qa/release/after/mobile/messages.png) · [Device evidence](TESTING.md)

## Connection lifecycle

1. `startHostFlow` creates a row and displays a code and QR. `handleJoinSubmit` validates a manual, linked or scanned code. `pairingAttempt` guards late async completions. Regeneration waits for deletion of the old code. Backing out of a pending join does not retire someone else's code.
2. `SlipstreamPeer.start` begins with `iceTransportPolicy:"all"` and Google `stun:stun.l.google.com:19302` and `stun:stun1.l.google.com:19302`. Empty TURN settings skip retrieval. Valid settings fetch ICE servers from Metered. Invalid configuration, timeout, bad response or fetch error leaves the two STUN entries. If the browser rejects the combined configuration, construction is retried once with STUN alone. Both candidate types may be available together. The browser chooses the working pair.
3. Host creates `slipstream-transfer` with `ordered:true`. Both retransmission limits are unset, so the channel uses reliable delivery. Joiner receives the channel through `ondatachannel`. Offer, answer and candidate polling continue through ICE connection until `onopen`, then for a bounded final candidate exchange. There is no explicit overall connection-establishment or per-signaling-fetch timeout. Pair expiry, failed polls, transport failures and user cancellation are separate exit paths.
4. A native `disconnected` state on either transport starts one 30-second window, keeps the current channel/transfer state and displays Reconnecting. Message sending is gated during recovery. Healthy ICE/peer state cancels that timer. Native `failed`, data-channel close/error or grace expiry terminates the attempt. No ICE restart, renegotiation generation or byte-offset resume is implemented. Retry creates a fresh pairing.
5. `close` samples stats, retains the final snapshot, aborts TURN discovery and signaling, detaches callbacks, closes the channel/peer, and clears candidate collections. `handleChannelClose` shows the retry screen for a setup failure or a home notice for an ended connected session. `endSession` confirms when a transfer is active. `resetApp` destroys engines, clears chat/names/queue, moves verified rows to the home screen and requests signaling cleanup. A tab crash can leave rows for lazy expiry. [Peer lifecycle](../js/webrtc.js) · [UI lifecycle](../js/app.js)

## Reading route evidence

`logCandidatePairs` follows `transport.selectedCandidatePairId` in `getStats()`, then the local and remote candidate IDs. Without a selected stats pair it tries `pc.sctp.transport.iceTransport.getSelectedCandidatePair()`. Either selected end of type relay means **relayed**. Host/host means **direct, local**. Two known endpoints with srflx/prflx and no relay yield **direct, NAT-traversed**. Insufficient evidence yields **unknown**. Gathered, posted, applied, nominated and selected are distinct observations. A 701 gathering event can coexist with a working selected pair.

Diagnostics exports release identity, the latest attempt snapshot and bounded events. Stats sampling is triggered by events, polls or opening Diagnostics. Pair changes can refresh the result after opening. Time to open, check responses, RTT, interruptions and terminal transfer summaries help distinguish discovery, connectivity and application completion. It exports candidate types/families and opaque transfer IDs, omitting raw addresses, SDP, names, message/file contents and provider keys from normal reports. The endpoint's last observation can be stale. Compare both endpoints and independently hash saved files when recording acceptance. [Diagnostics implementation](../js/webrtc.js) · [Export and route display](../js/app.js)

## Security, privacy and resource limits

| Question | Implemented boundary |
|---|---|
| Who can read the bytes in transit? | The two WebRTC endpoints use browser-managed DTLS. A selected TURN service forwards encrypted traffic and observes metadata and volume. Production signaling should use HTTPS. |
| What does a verified file mean? | A receiver computed the SHA-256 of its assembled bytes and compared it to the sender's digest. This detects content mismatch. The peer supplies the digest and the name. Neither establishes the identity of a person. |
| Who can act on a session? | The code is a temporary shared secret. There is no account, separate host token or authenticated mapping of roles to people. First-answer arbitration prevents competing different answers from replacing the winner. Per-file acceptance gates the application's receiver. |
| What can the signaling host see? | Code, SDP (including network/transport metadata), candidate lists, UTC timestamps and hashed rate counters. DB retention is request-driven. Hosting logs and browser verification cookies have their own policies. Slipstream itself does not set cookies or use PHP sessions, persistent browser storage or server-side file storage. |
| How is input handled? | PDO binds data. Roles select allowlisted columns. UI constructs text nodes, assigns filenames via `textContent` and gives the browser a `download` name. There is no custom filename path sanitizer. Whole HTTP(S) links open with `noopener noreferrer`. Source/text previews render as text, including markup. |
| What stays on a device? | Receiver accumulates chunks in memory. Whole-file hashing allocates an ArrayBuffer. Download uses an octet-stream object URL. Remove revokes it. Session end preserves verified files in the current tab. Reload/close releases document URLs. A user-saved disk copy persists under browser/OS control. No explicit total cap across retained files or queue entries. |
| What can be previewed? | A 12-byte signature probe recognizes JPEG, PNG, GIF87a/GIF89a, RIFF/WEBP and PDF. Other files with text MIME or recognized source extension render up to 32 KiB as literal text unless the sample contains NUL. PDF uses the browser's object viewer. Unsupported files remain downloadable. Preview URLs are revoked on replacement or close. |

Sources for these boundaries are the [validator and digest](../js/transfer-protocol.js), [receiver](../js/file-receiver.js), [preview dialog](../js/file-viewer.js), [download lifecycle](../js/app.js), [message rendering](../js/share-text.js), [API](../api/sessions.php) and [TURN loader](../js/turn.js).
