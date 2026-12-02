# Slipstream protocol

A pairing has one host (file sender) and one joiner (file receiver). HTTP carries signaling. Once open, a single reliable, ordered WebRTC channel named `slipstream-transfer` carries JSON strings and raw file bytes. The two JSON envelopes have separate validators. [HTTP client](../js/api.js) · [PHP routes](../api/sessions.php) · [Channel dispatcher](../js/webrtc.js)

## HTTP signaling

All paths start at the origin root. In this table `C` stands for the pairing code. JSON responses use UTF-8. A 204 has an empty body and the client maps it to `null`. Clients POST JSON when supplying a body.

| Method and path | Request | Success |
|---|---|---|
| POST `/sessions` | No parameters. The browser sends no body. | 201 `{code,expiresAt}` |
| GET `/sessions/C` | Code in path | 200 `{code,expiresAt,createdAt}` with UTC ISO timestamps |
| POST `/sessions/C/offer` | `{"offer":{"type":"offer","sdp":"…"}}` | 200 `{"status":"ok"}`. Replaces the stored offer. |
| GET `/sessions/C/offer` | None | 204 pending, otherwise 200 `{offer:{type,sdp}}` |
| POST `/sessions/C/answer` | `{"answer":{"type":"answer","sdp":"…"}}` | 200 `{"status":"ok"}`. First answer wins. Retrying identical stored JSON succeeds. A competing answer gets 409. |
| GET `/sessions/C/answer` | None | 204 pending, otherwise 200 `{answer:{type,sdp}}` |
| POST `/sessions/C/ice-candidates` | `{role,candidate}` where role is the contributor | 200 `{"status":"ok"}`. Atomically appends one filtered object to that role's array. |
| GET `/sessions/C/ice-candidates?role=joiner&after=2` | Required requested role (`host` or `joiner`). Optional zero-based count already consumed. | 200 `{role,candidates:[…]}` in database append order. Offset 2 starts at the third entry. Empty list at/past the end. |
| POST `/sessions/C/delete` | Content-Type `application/json`, empty object `{}` and no query parameters | 204 even if the code has already gone. Code format is checked. |

Both SDP POSTs also accept the inner description directly. `type` must match the resource and `sdp` must be a nonempty string up to 60,000 bytes. The ICE object requires a `candidate` string up to 4,096 bytes, including the empty end marker. Optional `sdpMid` and `usernameFragment` are nullable strings up to 256 bytes each. `sdpMLineIndex`, if non-null, must be an integer. Other candidate properties are discarded. The GET cursor is cast to an integer when numeric. Missing, nonnumeric or negative offsets return the full array.

**Errors.** A malformed POST body, invalid code format, invalid field or malformed delete gets 400. Explicit `Sec-Fetch-Site: cross-site` gets 403. Missing/expired active sessions and unknown resources return 404. Unsupported methods return 405. Rate limits return 429. Database connection or uncaught service exceptions return structured 500 errors. Responses include `Cache-Control: no-store` and `nosniff`. The client also recognizes unexpected HTML, including an `aes.js` browser challenge. App code handles 410 defensively although this backend emits 404 for expiry. [Route dispatch and validation](../api/sessions.php) · [Api.request](../js/api.js)

**Code generation and storage.** `generatePairingCode` reads one PHP `random_bytes` byte per character and indexes `23456789ABCDEFGHJKLMNPQRSTUVWXYZ` with `ord(byte) % 32`. Six characters by default give 32⁶ possibilities. It checks for an existing primary key and tries up to ten codes before throwing. The subsequent INSERT is separate. A simultaneous duplicate insert has no retry. PHP normalizes case and checks `/^[A-Z0-9]{4,10}$/`. Manual join and the QR scanner accept `/^[A-Z2-9]{6}$/` after uppercasing, including I and O which PHP never generates. A format-valid code may still be absent or expired. [PHP generator](../api/sessions.php) · [handleJoinSubmit](../js/app.js) · [scannedJoinCode](../js/scanner.js)

| InnoDB table | Columns and indexes |
|---|---|
| `sessions` | `code VARCHAR(10) PRIMARY KEY`, nullable `offer_sdp` and `answer_sdp` TEXT containing JSON descriptions, nullable `host_ice_candidates` and `joiner_ice_candidates` JSON, required `created_at` and `expires_at` DATETIME, `idx_expires_at(expires_at)` |
| `rate_limits` | `ip_hash VARCHAR(64) PRIMARY KEY`, `failed_attempts INT NOT NULL DEFAULT 1`, `last_attempt_at DATETIME NOT NULL`, `idx_last_attempt(last_attempt_at)` |

Connections and timestamps use UTC. Native PDO prepared statements bind request data. The only dynamic candidate column comes from a two-value role mapping. Active reads require `expires_at > NOW()`. Before dispatch, `runLazyCleanup` deletes rows with `expires_at < NOW()` and rate records older than 15 minutes. Deletion can lag indefinitely on an idle installation. Host reset and either connected peer's reset request deletion. An unsuccessful joiner leaves the host's row available. [Local schema](../database/schema.sql) · [Hosting schema](../database/infinityfree.sql) · [PDO and limits](../api/db.php) · [resetApp](../js/app.js)

**Two counters per address.** Both use `REMOTE_ADDR` (loopback fallback). Lookup keys hash the IP plus a fixed suffix with SHA-256. Missing/expired active lookups increment the counter and update its time. Format failures do not increment it. At ten recorded misses subsequent active lookups are blocked until more than 60 seconds since the last counted miss. Successful GET of the session clears the lookup counter. Creation separately hashes `create:` plus the IP, permits ten creations per 60-second fixed window by default and returns 429 above the limit. It resets at elapsed time ≥ the window. Both limits are configurable. These identifiers can correlate requests from one address. No PHP login session or application cookie participates. [isRateLimited, recordFailedAttempt, allowSessionCreation](../api/db.php) · [Defaults](../config/config.php)

## Negotiation and polling

The host creates the channel with `ordered:true`, creates/sets its local offer and posts it on its immediate first poll. The joiner installs `ondatachannel` and starts a delayed poll for the offer. After setting the remote offer it creates/sets its answer and POSTs it. The host sets that answer remotely. Each side queues local candidate objects, POSTs them FIFO and removes an entry only after success. Remote application waits for a remote description. The host reads `role=joiner`, the joiner reads `role=host`. [SlipstreamPeer.initHost, initJoiner, startPolling, pollCandidates](../js/webrtc.js)

A single async loop schedules the next iteration after the last finishes. The default delay is 2,500 ms. A TypeError, InvalidStateError, 408 or 5xx backs off to `min(30000, interval × 2^consecutiveFailures)` ms. Success resets the failure count. The fifth consecutive failure or first terminal error ends setup, or retires signaling if the channel already opened. Candidate writes can still drain after a transient read error. Pending SDP is retried without regenerating an already negotiated description.

Incoming candidates are keyed by candidate string, mid, media index and username fragment. An InvalidStateError defers an entry up to three total applications. Later candidates can still be applied. The cursor stays at the first gap, replays are deduplicated, and the empty end marker waits behind the gap. Permanent/exhausted rejections are recorded and skipped. The channel opening starts a ten-second grace period. After that a successful poll may stop when local gathering is complete, outgoing writes drained and remote end applied. At 30 seconds after open outstanding signaling is aborted regardless. Native ICE and channel traffic continue. [Connection lifecycle and route evidence](ARCHITECTURE.md)

## File transfer

Every control is a JSON string with `protocol:"slipstream"`, numeric `version:1`, `type` and `transferId` (case-insensitive UUID v4 syntax). The sender uses `crypto.randomUUID()` per file. Binary messages have **zero application header bytes**. Each contains exactly the next file slice. There is no application sequence number, integer byte order, padding or per-chunk transfer ID. Ordering and message boundaries come from the single channel. A Promise chain also preserves ordering across asynchronous Blob conversions. SCTP/DTLS/network framing is additional to the 16,384-byte application payload. [TransferProtocol](../js/transfer-protocol.js) · [Sender](../js/file-sender.js) · [Receiver](../js/file-receiver.js) · [handleIncomingData](../js/webrtc.js)

| Type | Direction | Fields beyond envelope and effect |
|---|---|---|
| `file-offer` | Host → joiner | `file:{name,size,mimeType,lastModified,chunkSize,totalChunks,hash:{algorithm,value}}`. Sent after whole-file hashing. Opens a consent prompt only after validation. |
| `file-accept` | Joiner → host | No extra fields. Receiver enters `ready`. Host starts sending. |
| `file-reject` | Joiner → host | `reason` is `user-declined`, `file-too-large`, `unsupported-file`, `receiver-busy` or `invalid-metadata`. Unsupported preview format alone does not trigger rejection. |
| `file-start` | Host → joiner | No extra fields. Receiver must be ready before accepting bytes. |
| `file-progress` | Joiner → host | `bytesReceived,totalBytes`. Host checks safe-integer count, monotonicity, upper bound of bytes sent and exact total. |
| `file-complete` | Host → joiner | `bytesSent,chunksSent,sha256` after all slices are queued. Empty files also follow this path. |
| `file-complete-ack` | Joiner → host | `status:"verified",bytesReceived,sha256` after receiver recomputes digest. Host accepts only in `awaiting-verification` with matching size and hash. |
| `file-cancel` | Either → peer | `cancelledBy:"sender"` or `"receiver"` matching the remote role, `reason:"user-cancelled"` or `"timeout"`. |
| `file-cancel-ack` | Peer → initiator | Echoes `cancelledBy`. Local cancellation settles immediately. Crossed valid cancels for the last cancelled ID can still be acknowledged. |
| `file-error` | Either → peer | `code,message`. Peer fails its active transfer without echoing the error. The remote message is bounded to 200 code units on receipt. |

**Metadata.** `name` is a nonblank string of at most 255 UTF-16 code units, `mimeType` a nonempty string up to 255 (sender fallback `application/octet-stream`), `lastModified` a safe integer (sender fallback zero). Size is a nonnegative safe integer with a separate inclusive engine limit of 104,857,600 bytes. `chunkSize` must equal 16,384 and `totalChunks` must equal `Math.ceil(size / 16384)`. SHA-256 is 64 lowercase hex digits. A receiver ignores repeated offer IDs, rejects busy/malformed/oversized offers, and keeps only one active file. The UI permits downloads of verified arbitrary formats. [validMetadata](../js/transfer-protocol.js) · [offer](../js/file-receiver.js)

**Data and memory.** After `file-start`, the sender checks `bufferedAmount > 1048576` before reading each slice. Equality still permits one send. Once paused it waits for `bufferedamountlow` and rechecks until ≤262,144 bytes, or until interrupted. It restores the previous low threshold on finish. The receiver expects `min(chunkSize, remainingBytes)` for every ArrayBuffer. It updates local progress on each chunk and sends a report on final bytes, ≥250 ms since the last report, **or** ≥1% of file size since the last report. The empty file reports 0/0 during verification. UI painting is throttled separately. [sendChunks, waitForBuffer](../js/file-sender.js) · [handleBinaryChunk](../js/file-receiver.js) · [handleTransferProgress](../js/app.js)

**Completion and failures.** Both count and byte totals must agree. The receiver compares completion digest to offer digest, constructs a Blob, clears its chunk list, hashes the entire Blob via Web Crypto and checks the result against the offer. It sends the ACK before exposing the download. Sender success requires receipt of that ACK. Mismatch, malformed size or premature bytes during an active transfer fail the engine (`HASH_MISMATCH`, `SIZE_MISMATCH`, `INVALID_CHUNK_SIZE`, `UNEXPECTED_BINARY`). Bytes arriving with no active transfer are ignored. Bad IDs and stale controls are ignored. Unsupported versions can receive `UNSUPPORTED_VERSION`. Unexpected active controls can fail with `INVALID_MESSAGE`. Application code never requests a missing chunk again.

The default timeout is 60 seconds for a decision at the sender, inactivity during accepted transmission and the final ACK. Receiver starts its watchdog on acceptance. Actual byte progress renews the active watchdog. Initial sender hashing has no dedicated timer. Cancelling while hashing suppresses the offer, while a later cancel sends a control if possible. Closure and terminal cleanup clear timers and chunk references and abort buffer waits. A fresh offer starts from byte zero. Whole-file `arrayBuffer()` for hashing and retained verified Blobs still require memory. The 100 MiB cap applies per file. [SlipstreamTransfer.watchProgress, finish, cancel](../js/transfer-protocol.js)

## Application messages

On the same channel the v1 envelope uses `protocol:"slipstream-app"` and numeric `version:1`. Inbound serialized strings are limited to 65,536 UTF-16 code units for this envelope, **after** JSON parsing. The local role implies the other role. Invalid types, versions, directions or fields are ignored on receipt. `AppMessages.send` returns false on validation failure, closed channel or send error. The examples are complete wire shapes with illustrative values. [Validator](../js/application-messages.js) · [Dispatcher](../js/webrtc.js) · [Workspace receipt](../js/app.js)

| Type and direction | Example | Validation and effect |
|---|---|---|
| `device-name`, either | `{"protocol":"slipstream-app","version":1,"type":"device-name","name":"Study laptop"}` | Already normalized, nonempty, ≤32 UTF-16 units. Normalizer strips Unicode category C, trims, slices to 32, trims again. Sent at open and on save. Updates peer labels. |
| `share-text`, either | `{"protocol":"slipstream-app","version":1,"type":"share-text","text":"https://example.org/notes"}` | Nonblank, ≤8,192 UTF-16 units and ≤8,192 UTF-8 bytes. Literal text, with a link action only for a whole whitespace-free parseable HTTP(S) URL. |
| `file-request`, joiner → host | `{"protocol":"slipstream-app","version":1,"type":"file-request","requestId":"5dbb9c82-c741-4a57-98a8-047da47695a9"}` | UUID v4. One pending request per endpoint. Duplicate ID ignored. A different request while busy gets declined. |
| `file-request-result`, host → joiner | `{"protocol":"slipstream-app","version":1,"type":"file-request-result","requestId":"5dbb9c82-c741-4a57-98a8-047da47695a9","decision":"approved"}` | UUID v4 and `approved` or `declined`. Only a matching pending request resolves. Each side expires its pending request after 60 s. |

Approval requires a host-selected file within the guardrail. Picker cancellation or oversize declines the request. Approval queues the file and starts the queue if it was empty. The joiner still accepts the subsequent offer. A request grants no remote directory or file access. [FileRequests](../js/file-requests.js) · [requestPicker handlers](../js/app.js)

**Legacy and session events.** Unversioned `{"type":"text","message":"Hello"}` with no protocol and a string message still renders through the legacy receiver. This path lacks the v1 text and envelope size checks. Malformed JSON and unrelated strings are discarded by the peer dispatcher. Current compose uses `share-text`. Connection, request and transfer activity is recorded locally with `SharingSession.record/transfer`. No `session-event` or end-session application message exists. Closing the RTC channel signals departure. [handleIncomingData](../js/webrtc.js) · [Text UI](../js/share-text.js) · [SharingSession](../js/session.js)
