# Phase 2 QA traceability

This is the historical QA-P2-PLAN-001 case index. The test IDs remain available for the [execution report](TEST_EXECUTION_REPORT.md). For current commands, results and device requirements use [Testing](../docs/TESTING.md). [File protocol](../docs/PROTOCOL.md#file-transfer)

| Historical case | Condition | Current evidence to consult |
|---|---|---|
| TC-CHUNK-01–05 | Empty, one byte, 16,383 B, 16,384 B, 16,385 B | [Transfer engine suite](transfer.test.cjs) checks payload, counts, verification and ACK. |
| TC-CHUNK-06 | Two complete chunks | [32 KiB fixture](fixtures/test_32768b.bin) and [checksum list](fixtures/sha256sums.txt). |
| TC-PERF-01–03 | 10 MiB, inclusive 100 MiB limit and oversize rejection | [Engine suite](transfer.test.cjs) and [packaged large-file checks](browser-recovery.mjs). Actual heap usage is device-specific. |
| TC-FLOW-01–03 | Decline, sender cancel, receiver cancel | [Engine suite](transfer.test.cjs) also exercises cancellation during buffer waits. |
| TC-DROP-01–02 | Channel close, signaling expiry | [Transfer](transfer.test.cjs) and [mock connectivity](connectivity.test.cjs) tests. Native network loss remains a physical gate. |
| TC-HASH-01 | Corrupted payload | [Transfer suite](transfer.test.cjs) checks failed verification and absence of a download or ACK. |
| TC-SEC-01–02 | Untrusted display text and out-of-state binary | [Workspace assertions](browser-sharing.mjs) check literal rendering, [transfer tests](transfer.test.cjs) check premature binary. The app uses a browser download attribute and does not implement a custom filename sanitizer. |

The [fixture manifest](fixtures/manifest.json) describes the ten committed files. The [CLI generator](generate-test-files.php) can write a separate output directory. The [browser generator/verifier](test-generator.html) supports manual comparisons. Large browser test files are generated on demand by the harness. A case in this index is a test condition, not a device acceptance result.
