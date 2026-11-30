// Check the deployable directory independently of the PHP asset list.
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFileSync, readdirSync } from 'node:fs';
import path from 'node:path';

const root = process.argv[2];
assert.ok(root, 'Pass the generated htdocs path');
const read = name => readFileSync(path.join(root, name), 'utf8');
const release = JSON.parse(read('release.json'));
const html = read('index.html');
assert.deepEqual(JSON.parse(html.match(/id="release-info" type="application\/json">([^<]+)/)[1]), release);
const git = args => execFileSync('git', args, { encoding: 'utf8' });
const expected = process.argv[3] || 'HEAD';
assert.equal(release.commit, git(['rev-parse', '--verify', expected + '^{commit}']).trim());
assert.equal(Date.parse(release.buildDate), Number(git(['show', '-s', '--format=%ct', release.commit])) * 1000);
const prefix = 'assets/' + release.commit + '/';
const installed = readdirSync(root, {recursive:true,withFileTypes:true})
  .filter(e => e.isFile()).map(e => path.relative(root, path.join(e.parentPath,e.name)).split(path.sep).join('/'));
for (const [, url] of html.matchAll(/(?:src|href)="([^"]+\.(?:js|css|svg))"/g)) {
  if (url === 'js/turn-config.js') continue;
  assert.ok(url.startsWith(prefix) && installed.includes(url), url);
}
assert.ok(installed.includes(prefix + 'js/vendor/jsQR.js'));
for (const file of installed.filter(f => !['index.html','release.json'].includes(f))) {
  const source = file.startsWith(prefix) ? file.slice(prefix.length) : file;
  assert.ok(file.startsWith(prefix) || ['.htaccess','config/.htaccess','config/config.php','api/db.php','api/sessions.php'].includes(file));
  assert.equal(read(file).replace(/\r\n/g,'\n'), git(['show', release.commit + ':' + source]).replace(/\r\n/g,'\n'), source);
}
assert.ok(!installed.includes('js/turn-config.js') && !installed.includes('config/config.local.php'));
console.log(release.commit, installed.length, 'packaged files verified');
