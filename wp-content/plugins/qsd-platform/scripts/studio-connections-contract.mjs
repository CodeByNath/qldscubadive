// Connections on /studio/: the adapter for a Studio with a screen of its own, and
// for one without, QSD's dialog: when it opens by itself, what it shows and sends.
// In both the Studio's list of what the website can draw follows the server's
// answer in place.

import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { Window } from 'happy-dom';

const read = (name) => readFileSync(new URL(`../app/modules/studio-host/js/${name}.js`, import.meta.url), 'utf8');
const source = `${read('studio-host-adapters')}\n${read('studio-connections')}`;
const settle = async () => { for (let i = 0; i < 6; i++) await new Promise((resolve) => setTimeout(resolve, 0)); };

const about = { provider: 'WEX', purpose: 'Moves.', resources: 'A script.', runs: 'On pages.', permissions: 'None.', ifApproved: '<b>Pages</b> load it.', ifDeclined: 'It stands still.' };
const scroll = (status, more = {}) => ({
  id: 'scroll', name: 'Moving Header', about: { ...about }, status, reason: null, decision: null, offer: 'offer-1', ...more,
});
const answer = (connections, mayDecide = true) => ({ mayDecide, connections });

/**
 * The Studio's document with both scripts, as `StudioAssetGateway` writes them, and
 * then WEX's start: `ready` is a Studio with a screen of its own, null one that has
 * not started.
 */
const studio = async (state, settings = {}, { ready = false, start = 'mounted' } = {}) => {
  const window = new Window();
  const { document } = window;
  await settle(); // The load event of the empty document; a test sends the page's own.
  document.body.innerHTML = '<div id="qsd-studio-host"><input id="editing" value="unsaved words"></div>';
  const mount = document.querySelector('#qsd-studio-host');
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
  const connections = scope.wexStudioHostOptions.connectionAdapter;
  await settle();
  assert.deepEqual([calls.length, document.querySelectorAll('body > button, dialog').length], [0, 0], 'nothing is asked or shown before WEX has started');
  if (ready) mount.dataset.wexStudioConnections = 'ready';
  if (start) mount.dataset.wexStudioHost = start;
  await settle();
  const dialog = () => document.querySelector('dialog');
  const press = async (words) => {
    const button = [...document.querySelectorAll('button')].filter((each) => each.textContent === words).at(-1);
    assert.ok(button, `there is a button “${words}”`);
    button.click();
    await settle();
  };
  return { window, document, mount, calls, replies, alerts, adapter, connections, dialog, press };
};
const words = (dialog) => [...dialog.querySelectorAll('button')].map((button) => button.textContent);

{
  const { document, calls, replies, adapter, dialog, press, window } = await studio(answer([scroll('ask')]));
  assert.ok(dialog().open, 'an administrator is asked while nothing was decided');
  assert.equal(document.querySelectorAll('dialog').length, 1);
  assert.equal(dialog().getAttribute('aria-labelledby'), dialog().querySelector('h1').id, 'the dialog has a name');
  assert.deepEqual([...dialog().querySelectorAll('dd')].map((each) => each.textContent), Object.values(about), 'texts stay texts');
  assert.deepEqual([...dialog().querySelectorAll('dt')].map((each) => each.textContent), ['Provider', 'What it is for', 'What it uses', 'Where it runs', 'Data and permissions', 'If you approve', 'If you do not'], 'under QSD\'s headings');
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
{
  // A part of the release that QSD does not know has no words.
  const { dialog, press, window } = await studio(answer([scroll('active'), { id: null, name: 'x.js', about: null, status: 'unavailable', reason: 'QSD has to be updated.', decision: null, offer: null }]));
  await press('Connections');
  assert.equal(dialog().querySelectorAll('dl').length, 1);
  assert.match(dialog().textContent, /x\.js/);
  await window.happyDOM.close();
}

// A Studio with a screen of its own.
{
  const { document, calls, replies, adapter, connections, window } = await studio(answer([scroll('ask')]), {}, { ready: true });
  window.dispatchEvent(new window.Event('load'));
  await settle();
  assert.deepEqual([calls.length, document.querySelectorAll('body > button, dialog').length], [0, 0], 'QSD has no dialog, no button and asks nothing');
  const list = adapter.websiteDraws;
  const first = answer([scroll('ask')]);
  replies.push({ body: first });
  assert.equal(await connections.load(), first, 'load() is the server\'s answer');
  assert.deepEqual([calls.at(-1).method, calls.at(-1).url.split('/studio/')[1], calls.at(-1).headers['X-WP-Nonce'], calls.at(-1).body, list.join()], ['GET', 'connections', 'n1', undefined, 'menus'], 'and approves nothing');

  replies.push({ body: answer([scroll('active')]) });
  let seen;
  await connections.decide('scroll', 'approved', 'offer-1').then(() => { seen = list.join(); });
  assert.deepEqual([calls.at(-1).method, calls.at(-1).url.split('/studio/')[1], JSON.parse(calls.at(-1).body)], ['PUT', 'connections/scroll', { decision: 'approved', offer: 'offer-1' }]);
  assert.ok(seen === 'menus,scroll' && adapter.websiteDraws === list, 'the same list has it before decide() resolves');

  replies.push({ ok: false, body: { message: 'This was changed since you opened it.' } });
  await assert.rejects(connections.decide('scroll', 'declined', 'offer-1'), (error) => error.constructor.name === 'Error' && error.message === 'This was changed since you opened it.', 'a refusal has the server\'s sentence');
  assert.equal(list.join(), 'menus,scroll', 'and changes nothing');
  replies.push({ body: answer([scroll('declined')]) });
  await connections.load();
  assert.equal(list.join(), 'menus', 'load() follows a decision made elsewhere');
  assert.equal(document.querySelector('#editing').value, 'unsaved words');
  await window.happyDOM.close();
}
{
  const { replies, adapter, connections, window } = await studio(answer([]), {}, { ready: true });
  let late;
  replies.push({ body: new Promise((resolve) => { late = () => resolve(answer([scroll('ask')])); }) }, { body: answer([scroll('active')]) });
  const earlier = connections.load();
  await connections.decide('scroll', 'approved', 'offer-1');
  late();
  await earlier;
  assert.deepEqual(adapter.websiteDraws, ['menus', 'scroll'], 'a late answer to an earlier question does not undo a newer one');
  await window.happyDOM.close();
}

// Without that screen it is as before, and whoever has neither is never left without.
for (const [label, options] of [['an adapter WEX could not use', {}], ['a Studio that could not start', { ready: true, start: 'mount-error' }]]) {
  const { document, dialog, window } = await studio(answer([scroll('ask')]), {}, options);
  window.dispatchEvent(new window.Event('load'));
  await settle();
  assert.ok(dialog().open && document.querySelectorAll('dialog').length === 1 && document.querySelectorAll('body > button').length === 1, `${label}: QSD's dialog, once`);
  await window.happyDOM.close();
}
{
  const { document, mount, dialog, window } = await studio(answer([scroll('ask')]), {}, { start: null });
  assert.equal(dialog(), null);
  window.dispatchEvent(new window.Event('load'));
  await settle();
  assert.ok(dialog().open, 'a Studio that never arrived: QSD\'s dialog once the page has loaded');
  mount.dataset.wexStudioHost = 'mounted';
  await settle();
  assert.deepEqual([document.querySelectorAll('dialog').length, document.querySelectorAll('body > button').length], [1, 1], 'and not a second time');
  await window.happyDOM.close();
}
console.log('Studio connections contract passed.');
