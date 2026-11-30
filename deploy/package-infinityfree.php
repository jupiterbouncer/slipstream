<?php
declare(strict_types=1);

// Generate a fresh upload directory. Never merge into a previous release that
// might contain private credentials or files from an older deployment.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
chdir($root);
$commit = trim((string)shell_exec('git rev-parse --verify HEAD'));
if (!preg_match('/^[a-f0-9]{40}$/D', $commit)) throw new RuntimeException('A Git checkout is required.');
$target = $root . '/build/infinityfree/' . substr($commit, 0, 12) . '-' . bin2hex(random_bytes(3)) . '/htdocs';
$prefix = 'assets/' . $commit . '/';
$assets = [
    '.htaccess', 'index.html', 'slipstream-favicon.svg', 'css/style.css',
    'js/scanner.js', 'js/vendor/jsQR.js', 'js/vendor/jsQR.LICENSE.txt', 'js/vendor/qrcode.LICENSE.txt',
    'js/file-requests.js',
    'js/file-queue.js', 'js/file-viewer.js', 'js/share-text.js',
    'js/session.js', 'js/application-messages.js',
    'js/turn.js',
    'js/api.js', 'js/webrtc.js', 'js/transfer-protocol.js', 'js/file-sender.js',
    'js/file-receiver.js', 'js/app.js', 'js/ui-motion.js', 'js/vendor/qrcode.min.js',
    'api/db.php', 'api/sessions.php', 'config/.htaccess', 'config/config.php',
];
// Read the committed blobs, including on a checkout with unrelated local edits.
function committed(string $sha, string $path): string {
    $data = shell_exec('git cat-file blob ' . escapeshellarg($sha . ':' . $path));
    if ($data === null || $data === false) throw new RuntimeException('Missing committed asset: ' . $path);
    return $data;
}
function putAsset(string $file, string $data): void {
    $dir = dirname($file);
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException('Cannot create package directory.');
    if (file_put_contents($file, $data) !== strlen($data)) throw new RuntimeException('Cannot write ' . $file);
}
$index = committed($commit, 'index.html');
$pattern = '~(<script id="release-info" type="application/json">)([^<]+)(</script>)~';
if (!preg_match($pattern, $index, $match)) throw new RuntimeException('Missing release metadata.');
$release = json_decode($match[2], true, 512, JSON_THROW_ON_ERROR);
$release['commit'] = $commit;
// Use the commit time as the reproducible build timestamp.
$release['buildDate'] = gmdate('Y-m-d\TH:i:s\Z', (int)shell_exec('git show -s --format=%ct ' . $commit));
$json = json_encode($release, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$index = str_replace($match[0], $match[1] . $json . $match[3], $index);
foreach ($assets as $asset) {
    if ($asset === 'index.html') continue;
    $dest = $asset;
    if (preg_match('~^(js/|css/|slipstream-favicon)~', $asset)) {
        $dest = $prefix . $asset;
        $index = str_replace('="' . $asset . '"', '="' . $dest . '"', $index);
    }
    putAsset($target . '/' . $dest, committed($commit, $asset));
}
putAsset($target . '/release.json', $json . PHP_EOL);
putAsset($target . '/index.html', $index);
// The empty public TURN template is for first installs only, outside the upload tree.
putAsset(dirname($target) . '/turn-config.example.js', committed($commit, 'js/turn-config.js'));
echo $target, PHP_EOL;
