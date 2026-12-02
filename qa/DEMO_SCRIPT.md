# CS341 demonstration · five to seven minutes

Use two devices on an authorized HTTPS origin. Prepare a small file and its independent SHA-256 beforehand. The repository's [16,385-byte fixture](fixtures/test_16385b.bin) crosses a chunk boundary. The [fixture checksums](fixtures/sha256sums.txt) and [browser verifier](test-generator.html) support the demonstration.

1. **Introduce the pair.** Choose Send a file. Show the temporary code and QR. On the second device scan from Receive a file or enter the code manually. Explain that PHP generated the code and that MySQL holds signaling metadata. In Diagnostics, identify the build and report the actual selected route. If unknown, say so.
2. **Show the workspace.** Rename a device in Settings, exchange a short message, then show Activity. The receiver can request a file. The host chooses the actual file and the receiver still decides whether to accept its offer.
3. **Trace a transfer.** Queue the fixture on the host. Point out its metadata in the offer before accepting. Its two payloads are 16,384 bytes and one byte. Progress on the host comes from receiver reports. For a small file the interface may move straight to completion.
4. **Demonstrate the result.** The receiver verifies SHA-256 and sends a completion ACK. Save the verified download and compare its independently computed hash. End the session and show that the verified file remains available in the receiving tab. A saved disk copy has its own lifetime.

For questions about thresholds, route evidence or interrupted transfers, use the [viva guide](../docs/VIVA_REFERENCE.md). Log any device run intended for sign-off in the [acceptance register](release/ACCEPTANCE.md).
