// Exercise the documented pairing API against the disposable local database.
import assert from 'node:assert/strict';
const sessions = 'http://127.0.0.1:8137/sessions';
const create = await fetch(sessions, { method: 'POST' });
assert.equal(create.status, 201);
const { code } = await create.json();
const post = (resource, body) => fetch(sessions + '/' + code + '/' + resource, {
  method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body),
});
try {
  const answers = ['first test SDP', 'second test SDP'].map(sdp => ({ type: 'answer', sdp }));
  const results = await Promise.all(answers.map(answer => post('answer', { answer })));
  assert.deepEqual(results.map(r => r.status).sort(), [200, 409]);
  const winner = answers[results.findIndex(r => r.ok)];
  assert.equal((await post('answer', { answer: winner })).status, 200);
  assert.deepEqual((await (await fetch(sessions + '/' + code + '/answer')).json()).answer, winner);
  console.log('Concurrent joins preserve the first answer and allow an identical retry.');
} finally { await post('delete', {}); }
