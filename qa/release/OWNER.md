# OWNER ACTION REQUIRED

Use the same candidate on both endpoints. Record each run in [the register](ACCEPTANCE.md). These steps require physical hardware, hosting/account access or the owner's release decision.

### O1 · Confirm hosting permission and configuration — blocks public deployment

Ask InfinityFree support whether a classroom site that briefly polls same-origin PHP for SDP/ICE, then shares encrypted files and chat exclusively over WebRTC, is permitted. Save the written answer. In Metered, confirm the credential-scoped key is active and has remaining quota. Keep the key private in deployment records. If hosting permission is declined, stop public deployment. If the relay credential is invalid, correct the installed configuration and repeat the normal-mode checks. [Provider guidance](https://forum.infinityfree.com/t/what-can-i-do-with-my-hosting-account/49316/1)

### O2 · Identify the QA deployment — blocks testing this candidate

Use a permitted separate HTTPS **domain root** with its own database and isolated configuration. The app addresses `/sessions` at the domain root. Follow the [upload procedure](../../docs/DEPLOYMENT.md). Compare the full SHA in `/release.json` with the package and the first 12 characters shown in Diagnostics. Export a report and compare its full `release.commit`. A mismatch means refresh and correct the upload before continuing.

Prepare a second permitted QA origin/database for STUN-only tests. Install the same package, putting its unmodified empty `turn-config.example.js` at `htdocs/js/turn-config.js`. On the normal QA origin install the existing credential-scoped configuration. Verify the diagnostic TURN outcome is disabled on the former and available on the latter. Keep the live origin intact.

### O3 · Transfer and verify in both directions — blocks release

1. On Windows create fixtures with PowerShell in a new test directory. These commands create a 32 KiB and a 10 MiB file. Preserve the originals and hashes. Copy both to iPhone Files through an independent channel such as iCloud Drive before the reversed run.

   ```powershell
   $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
   foreach ($size in 32768,10485760) {
     $data = [byte[]]::new($size)
     $rng.GetBytes($data)
     [IO.File]::WriteAllBytes((Join-Path $PWD "original-$size.bin"), $data)
   }
   $rng.Dispose()
   Get-FileHash original-*.bin -Algorithm SHA256
   ```

2. In T01 (see register) turn cellular data off on iPhone and use the same ordinary Wi-Fi. Windows Chrome chooses **Send a file**. iPhone Safari joins the code. On both, confirm the build, change names and exchange a message. Note the selected candidate types at both ends.
3. Queue the small and large files. Accept each on Safari. Save both downloads to a **separate** folder in Files. Copy the received files back independently (e.g. iCloud Drive), then run `Get-FileHash -Algorithm SHA256 -LiteralPath 'path-to-received-file'` on Windows. Compare with the two original digests. Keep the filenames, sizes and SHA values in private test notes. A matching independently calculated digest is required.
4. Keep both tabs awake for at least five minutes. Send another message and file. Check the hash again. Export both reports before starting a new pairing. Repeat T03 with Safari sending the original fixtures and Chrome receiving into a separate downloads folder. For any mismatch preserve the reports, exclude the transfer from passes and stop promotion.

### O4 · Confirm direct and fallback paths — blocks connectivity sign-off

Run T02 with the same devices on ordinary Wi-Fi in the isolated STUN-only copy. Repeat O3, capturing both selected routes and the downloaded hash. A selected pair on both ends without a relay candidate plus a matching external hash is direct-transfer evidence. Failed checks do not identify a particular router or firewall. If it fails, repeat on the extended T04/T05 networks when available, changing only the network.

On the normal QA origin perform T07 with Windows on Wi-Fi and iPhone on cellular. If the pair is direct, record it as direct. To confirm automatic fallback repeat on a network previously observed to require relay, with the normal configuration and no policy override. Require a selected relay candidate and a matching download. Save both reports and any failures. A network that selects direct cannot verify relay fallback. Escalate a failed direct objective for an explicit release decision.

### O5 · Exercise negative and native mobile flows — blocks release

Use Chrome and iPhone Safari on normal QA. Offer the small file and decline it. Both devices must settle and offer another file successfully. Offer a 50 MiB file (add 52428800 to the fixture loop). Cancel while progress is moving. Expect no partial download.

After a verified download interrupt the network briefly during a larger transfer, then restore it while the workspace says Reconnecting. Record the actual native transition and whether the transfer continued. Repeat with networking disabled until the app reports terminal loss, allowing the browser time to detect the interruption plus up to 30 seconds of application recovery. Expect a visible home notice, access to earlier verified downloads and no partial success. Pair again and resend. Separately close the peer tab and deliberately end a session through Settings. Record the closure reason. Briefly background/foreground Safari and repeat a message and download. Export reports from surviving tabs.

For T08, display the sender QR on Windows. Open **Receive a file → Scan QR code** in iPhone Safari, allow the camera for that site, and scan the display. Confirm it joins the correct peer, then exchange a message and verified file. Repeat with camera permission denied and use manual entry. Check portrait/landscape, the native keyboard, long text, zoom and VoiceOver labels. Save a screenshot or note for each failure without publishing active codes. If the site returns a hosting verification page, open it normally and record the outcome. Avoid changing global privacy settings.

### O6 · Authorize promotion and verify deployment — blocks public release

Record the results, both reports and digests. Treat T04–T06 as extended compatibility when that hardware is unavailable. Review any unresolved direct or relay objective explicitly. The original candidate entered master via PRs #18 and #19. Record the exact build chosen for any subsequent promotion and use its matched package after owner sign-off. Verify the hosted full SHA, public assets, pairing, route and a small verified download. If the SHA or smoke test fails, restore the previous matched package using the deployment guide and keep the gate open.
