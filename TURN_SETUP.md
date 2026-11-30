# Optional TURN connectivity

Slipstream uses the existing Google STUN servers and `iceTransportPolicy: "all"`.
When configured, Metered/Open Relay adds relay candidates alongside direct candidates.
ICE selects the working route. Production never forces relay-only transport.

## Configure your account

1. Open the [Open Relay signup](https://www.metered.ca/tools/openrelay/) and select its free offering. Verify the quota and payment requirements in your account before activating credentials. This implementation provisions no resources or billing.
2. Copy your Metered domain, such as `your-app.metered.live`.
3. On the TURN credential row, choose **Get credential → Show API Key**. Use that credential-scoped key. The account-wide Secret Key belongs exclusively on a backend and must never enter these files.
4. Edit `js/turn-config.js` in the deployed frontend as follows.

```js
window.SLIPSTREAM_TURN_CONFIG = {
  domain: 'your-app.metered.live',
  apiKey: 'YOUR_CREDENTIAL_SCOPED_TURN_API_KEY'
};
```

The InfinityFree path is `htdocs/js/turn-config.js`. Use a bare hostname, with no scheme or path. Both values default to empty and keep direct/STUN pairing available. Keep real values out of commits. The configuration is public and browser users can inspect and reuse the credential, potentially consuming its relay quota. Rotate or revoke it through Metered when necessary.

The frontend calls `https://<domain>/api/v1/turn/credentials?apiKey=...` and validates the returned ICE servers. It uses the supplied UDP, TCP and TLS URLs and credentials without inventing endpoints. The request and JSON body share a four-second deadline. Network, HTTP, malformed-response, timeout and browser configuration failures fall back to the original STUN configuration. Leaving pairing aborts discovery. URLs and credentials are excluded from application diagnostic reports.

[Metered credential API](https://www.metered.ca/docs/turn-rest-api/get-credential/) · [Key scopes](https://www.metered.ca/docs/turn-rest-api/)

## Hosting and quota

The generated package preserves the installed relay configuration and private database override. For a fresh installation the empty public TURN template sits beside the upload directory. Confirm your account quota and credential scope before physical relay testing. [Deployment and rollback](INFINITYFREE_DEPLOYMENT.md)

Relayed files and messages use internet bandwidth and pass through a third-party server as DTLS-encrypted traffic. The provider can observe connection metadata and volume. PHP/MySQL continues to hold temporary signaling information. SHA-256 verification and completion acknowledgments run in the browsers for both transport paths.

## Diagnostics

Open **Diagnostics** during or after a pairing attempt, then download the connection report before refreshing or retrying. It records TURN discovery outcome, successful and rejected candidate applications, candidate types and connectivity-check counts.

`snapshot.selectedRoute` reports `direct`, `relayed`, or `unknown`, plus local and remote candidate types when available. Selection comes from the transport's `selectedCandidatePairId`, with an ICE-transport API fallback for browsers exposing that interface. A nominated or successful unselected pair never proves relay use. `unknown` means the browser has not exposed a selected pair. Reports describe the last observed route and retain the final snapshot after closure.

Rejected candidates stay distinct from applied candidates. `InvalidStateError` is retried through bounded signaling backoff, up to three applications per candidate. A permanent failure or exhausted retry is recorded and skipped so later candidates can still connect. Successful application means the browser accepted the candidate. Responses to connectivity checks and a selected pair provide evidence that traffic can pass.

The `stability2` export identifies local, NAT-traversed and relayed selected paths. A relay at either end counts as relayed. Candidate families (IPv4, IPv6 or mDNS) appear when the browser exposes them. Check both devices' reports for application errors, pair priorities, check responses, bytes, recovery duration and closure reason. An unavailable final sample is identified explicitly. Unanswered checks alone cannot distinguish Wi-Fi client isolation, multicast filtering, routing, browser privacy or packet loss.

After opening the channel, both peers continue at the existing polling cadence. After ten seconds a successful poll can stop polling once the local browser has finished gathering, outbound writes have been acknowledged and the remote end-of-candidates marker has been applied. A thirty-second ceiling covers missing end markers or stalled signaling. Reports record the stop reason, queued rows at cutoff and candidates gathered afterward. Established transfers continue across signaling shutdown.

## Connection recovery

Either ICE or peer disconnection starts one 30-second recovery window. Slipstream keeps the same data channel, transfer and backpressure state, and displays **Reconnecting…**. Recovery clears the deadline when the reported transport states are healthy. Native failure, channel closure or expiry ends the attempt. Retry starts fresh pairing. The previous Windows report showed the application closing a relayed connection ten seconds after disconnection, without a native failure. Thirty seconds allows a full ICE consent-expiry interval and fits within the normal 60-second transfer response deadline. Browser consent checks and TURN refresh are managed by the browser, with their own clocks. Suspending a browser can also delay JavaScript timers. [RFC 7675 §5.1](https://www.rfc-editor.org/rfc/rfc7675#section-5.1)

ICE restart would require a generation identifier, updated offers and answers, generation-specific candidate cursors, a restart initiator and signaling that survives session expiry. The existing database holds one temporary offer, answer and candidate list per role. Recovery uses the current ICE generation. A permanent loss requires a fresh session and a new transfer for incomplete files.

## Automated verification

```sh
node --test qa/*.test.cjs
node qa/browser-recovery.mjs
node qa/browser-recovery.mjs http://127.0.0.1:8137 --soak
```

The browser command requires Chrome and a disposable local PHP/MySQL deployment at `http://127.0.0.1:8137`. The optional soak run records the selected pair before and after five idle minutes between sharing operations. Unit tests use mocked provider responses and RTC statistics for direct/relay selection, request/body timeouts, cancellation, rejection and reconnection. Physical networks and live TURN require separate acceptance.

## Physical-device acceptance and evidence

See the [release matrix](qa/release/ACCEPTANCE.md) and [owner procedure](qa/release/OWNER.md) for isolated STUN-only and normal tests. The Phase 5 host report supplied on 30 November selected a direct srflx/srflx route across iPhone Safari on cellular and HP Brave on school Wi-Fi. TURN candidates were available. Prior reports include both a relayed drop and a successful relay session. Results are per session and build.

## Reading a connection report

Versioned packages export build, release, snapshot and entries. The snapshot contains the role, openedAt, timeToOpenMs, current or final selected route, a bounded interruption history and final reason on closure. The last 50 terminal transfer summaries contain opaque IDs, direction, expected and received (sender-confirmed) bytes, duration, status, application-level verification and acknowledgment. An external hash comparison is recorded separately. The endpoint report omits file and message contents, filenames, raw SDP, addresses and credentials.

`candidateExchange` counts local POST attempts (including retries), acknowledgments, remote signaling rows received (including duplicates stored by the server), and candidate types. `applied` counts successful browser applications, `applyFailures` counts failed calls, and `rejected` counts distinct candidates permanently skipped. A deferred candidate retains its cursor and bounded retries while later candidates can be tried in the same poll. An end-of-candidates marker waits for unresolved earlier candidates.

`checks` timestamps a browser statistics sample and reports failed/observed pair counts. When the transport identifies its selected pair, the report includes available check and consent counters, RTT in seconds, state and byte counts. `lastKnownSelection` timestamps the latest known route even if a subsequent sample lacks a selected pair. Opening Diagnostics requests a sample without adding network polling. Browsers can omit fields.

`gatheringErrors` groups events by code, service, transport parameter, configured server slot (one-based) and browser message category. Counts and first/last timestamps survive event-log rotation. Up to 32 groups are retained. The configuration slot identifies a server entry without exposing its address; some entries contain multiple URLs. An unmatched URL has a null slot. Code 701 indicates an ICE server could not be reached from any local host candidate for that gathering operation. Other servers or routes can still work. Correlate the error times with open, selected-pair and recovery evidence; neither the old logs nor an error count identifies a faulty router or TURN allocation. [WebRTC gathering errors](https://www.w3.org/TR/webrtc/#rtcpeerconnectioniceerrorevent)

See the [deployment guide](INFINITYFREE_DEPLOYMENT.md) for package identification and rollback.
