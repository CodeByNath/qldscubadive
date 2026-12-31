// The Connections dialog QSD adds to /studio/: when it opens by itself, what it
// shows and sends, and that the Studio's list of what the website can draw
// follows the server's answer in place.

import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { Window } from 'happy-dom';

const read = (name) => readFileSync(new URL(`../app/modules/studio-host/js/${name}.js`, import.meta.url), 'utf8');
const source = `${read('studio-host-adapters')}\n${read('studio-connections')}`;
const settle = async () => { for (let i = 0; i < 6; i++) await new Promise((resolve) => setTimeout(resolve, 0)); };

const scroll = (status, more = {}) => ({
  id: 'scroll', name: 'Moving Header', about: { Provider: 'WEX', 'If you approve': '<b>Pages</b> load it.' }, status, reason: null, decision: null, offer: 'offer-1', ...more,
});
const answer = (connections, mayDecide = true) => ({ mayDecide, connections });

/** The Studio's document with both scripts, as `StudioAssetGateway` writes them. */
const studio = async (state, settings = {}) => {
  const window = new Window();
  const { document } = window;
  document.body.innerHTML = '<div id="qsd-studio-host"><input id="editing" value="unsaved words"></div>';
  const calls = [];
  const replies = [];
  const fetch = async (url, options) => {
    calls.push({ url, ...options });
    const { ok = true, body } = replies.shift() ?? { body: state };
    return { ok, json: async () => body };
  };
  const alerts = [];
  window.alert = (message) => alerts.push(message);
  window.QSDStudioConfig = { apiRoot: 'https://qsd.test/wp-json/qsd/v1/studio/', nonce: 'n1', website: true, menus: true, scroll: false, ...settings };
  const scope = {};
  new Function('window', 'document', 'fetch', 'FormData', 'globalThis', source)(window, document, fetch, window.FormData, scope);
  // WEX takes the adapter once, when it starts, and reads the list at each Publish.
  const adapter = scope.wexStudioHostOptions.templateAdapter;
  await settle();
  const dialog = () => document.querySelector('dialog');
  const press = async (words) => {
    const button = [...document.querySelectorAll('button')].filter((each) => each.textContent === words).at(-1);
    assert.ok(button, `there is a button “${words}”`);
    button.click();
    await settle();
  };
  return { window, document, calls, replies, alerts, adapter, dialog, press };
};
const words = (dialog) => [...dialog.querySelectorAll('button')].map((button) => button.textContent);

{
  const { document, calls, replies, adapter, dialog, press, window } = await studio(answer([scroll('ask')]));
  assert.ok(dialog().open, 'an administrator is asked while nothing was decided');
  assert.equal(document.querySelectorAll('dialog').length, 1);
  assert.equal(dialog().getAttribute('aria-labelledby'), dialog().querySelector('h1').id, 'the dialog has a name');
  assert.deepEqual([...dialog().querySelectorAll('dd')].map((each) => each.textContent), ['WEX', '<b>Pages</b> load it.'], 'texts stay texts');
  assert.equal(document.querySelector('dialog [style], dialog [class], dialog [width], dialog [height]'), null, 'no styles or dimensions');
  assert.equal(document.querySelector('#qsd-studio-host').children.length, 1, 'nothing is put into what WEX draws');
  assert.deepEqual(words(dialog()), ['Approve', 'Not now', 'Close']);
  assert.deepEqual(adapter.websiteDraws, ['menus'], 'asking approves nothing');

  const list = adapter.websiteDraws;
  replies.push({ body: answer([scroll('active', { offer: 'offer-2', decision: { is: 'approved', by: 'Ana', at: '2026-12-31T00:00:00+00:00' } })]) });
  await press('Approve');
  const sent = calls.at(-1);
  assert.deepEqual([sent.method, sent.url.split('/studio/')[1], sent.headers['X-WP-Nonce'], JSON.parse(sent.body)], ['PUT', 'connections/scroll', 'n1', { decision: 'approved', offer: 'offer-1' }]);
  assert.ok(adapter.websiteDraws === list && list.join() === 'menus,scroll', 'the Studio can publish it at once, with the same list');
  assert.equal(document.querySelector('#editing').value, 'unsaved words', 'nothing being edited is touched');
  assert.match(dialog().textContent, /Approved by Ana/);
  assert.deepEqual(words(dialog()), ['Stop using it', 'Close']);

  replies.push({ body: answer([scroll('declined', { offer: 'offer-3', decision: { is: 'declined', by: null, at: '2026-12-31T00:00:00+00:00' } })]) });
  await press('Stop using it');
  assert.deepEqual(JSON.parse(calls.at(-1).body), { decision: 'declined', offer: 'offer-2' });
  assert.deepEqual(list, ['menus'], 'and no longer once it is stopped');
  await press('Close');
  assert.equal(dialog(), null);
  await window.happyDOM.close();
}
{
  const { calls, replies, adapter, dialog, press, window } = await studio(answer([scroll('ask')]));
  replies.push({ ok: false, body: { message: 'This was changed.' } }, { body: answer([scroll('active')]) });
  await press('Not now');
  assert.match(dialog().textContent, /This was changed\./, 'a refusal is shown');
  assert.deepEqual([calls.at(-1).method, adapter.websiteDraws], ['GET', ['menus', 'scroll']], 'with what is true now');
  replies.push({ ok: false, body: { message: 'No answer.' } }, { ok: false, body: null });
  await press('Stop using it');
  assert.ok([...dialog().querySelectorAll('section button')].every((button) => button.disabled) && adapter.websiteDraws.includes('scroll'), 'when that is not known nothing is assumed');
  await window.happyDOM.close();
}
for (const status of ['declined', 'active', 'waiting', 'unavailable']) {
  const { dialog, press, window } = await studio(answer([scroll(status, { reason: status === 'unavailable' ? 'QSD has to be updated.' : null })]), { scroll: status === 'active' });
  assert.equal(dialog(), null, `${status}: nobody is disturbed`);
  await press('Connections');
  assert.deepEqual(words(dialog()), [...{ declined: ['Approve'], active: ['Stop using it'], waiting: ['Stop using it'], unavailable: [] }[status], 'Close'], `${status}: it can be looked at later`);
  if (status === 'unavailable') assert.match(dialog().textContent, /QSD has to be updated/);
  await window.happyDOM.close();
}
{
  const { dialog, press, window } = await studio(answer([scroll('ask')], false));
  assert.equal(dialog(), null, 'who cannot decide is not asked');
  await press('Connections');
  assert.deepEqual(words(dialog()), ['Close']);
  assert.match(dialog().textContent, /Only an administrator/);
  await window.happyDOM.close();
}
{
  const { adapter, window } = await studio(answer([scroll('active')]), { website: false });
  assert.equal(adapter.websiteDraws, undefined, 'without website() nothing is offered, approved or not');
  await window.happyDOM.close();
}
{
  const { replies, alerts, adapter, press, window } = await studio({}, { scroll: true });
  assert.deepEqual(adapter.websiteDraws, ['menus', 'scroll'], 'an answer that cannot be read leaves the Studio as it was');
  replies.push({ ok: false, body: { message: 'The stored approval is damaged.' } });
  await press('Connections');
  assert.match(alerts[0], /damaged/);
  await window.happyDOM.close();
}
console.log('Studio connections contract passed.');
