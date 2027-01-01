// The script QSD adds to /studio/ for WEX: what it puts on wexStudioHostOptions,
// what it requests, and how it treats the two template-picture events.

import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { Window } from 'happy-dom';

const source = readFileSync(new URL('../app/modules/studio-host/js/studio-host-adapters.js', import.meta.url), 'utf8');
const window = new Window();
const { document, CustomEvent, FormData } = window;

const calls = [];
const alerts = [];
let reply = { ok: true, body: {} };
const fetch = async (url, options) => {
  calls.push({ url, ...options });
  const current = reply;
  return { ok: current.ok, json: async () => current.body };
};
window.alert = (message) => alerts.push(message);
const confirms = [];
let consent = true;
window.confirm = (message) => { confirms.push(message); return consent; };
window.QSDStudioConfig = { apiRoot: 'https://qsd.test/wp-json/qsd/v1/studio/', nonce: 'n1' };
const binding = { source: 'profile.logo', target: 'imageUrl' };
const scope = { wexStudioHostOptions: { logoImageBinding: binding } };
new Function('window', 'document', 'fetch', 'FormData', 'globalThis', source)(window, document, fetch, FormData, scope);

const { templateAdapter, foundationProfileAdapter, logoImageBinding } = scope.wexStudioHostOptions;
assert.equal(logoImageBinding, binding, 'the logo binding is preserved');

const template = { id: 'header', roots: [{ settings: {} }] };
reply = { ok: true, body: { persisted: true, revision: 1 } };
assert.deepEqual(await templateAdapter.save(template), { persisted: true, revision: 1 });
await templateAdapter.publish(template);
await templateAdapter.load('header');
await templateAdapter.list();
await templateAdapter.remove('header');
await foundationProfileAdapter.load();
await foundationProfileAdapter.save({ colours: {} });
await foundationProfileAdapter.publish({ colours: {} });
assert.deepEqual(calls.map((c) => `${c.method} ${c.url.split('/studio/')[1]}`), [
  'PUT templates/header', 'PUT templates/header/publish', 'GET templates/header', 'GET templates',
  'DELETE templates/header', 'GET foundation-profile', 'PUT foundation-profile', 'PUT foundation-profile/publish',
]);
assert.ok(calls.every((c) => c.headers['X-WP-Nonce'] === 'n1'), 'every request carries the nonce');
assert.equal(calls[0].body, JSON.stringify(template));
assert.equal(calls[1].body, JSON.stringify(template), 'a Publish without a website version is sent as before');

// A newer Studio adds the record's exact text and its website version.
const record = '{ "id": "header", "name": "Récif \\"a\\" 🤿" }';
await templateAdapter.publish(template, { record, part: { schema: 'wex-website-part@1' } });
await foundationProfileAdapter.publish({ colours: {} }, { record, foundation: { schema: 'wex-website-foundation@1' } });
assert.deepEqual(calls.slice(-2).map((c) => JSON.parse(c.body)), [
  { record, version: '{"schema":"wex-website-part@1"}' }, { record, version: '{"schema":"wex-website-foundation@1"}' },
], 'both are sent as texts');
assert.ok(!('website' in templateAdapter) && !('website' in foundationProfileAdapter), 'website() is not offered unless the host says so');

// Offered only when the website draws with this Studio's release; both answers are exactly WEX's shapes.
const offered = {};
window.QSDStudioConfig.website = true;
new Function('window', 'document', 'fetch', 'FormData', 'globalThis', source)(window, new Window().document, fetch, FormData, offered);
window.QSDStudioConfig.website = false;
const { templateAdapter: templates, foundationProfileAdapter: foundation } = offered.wexStudioHostOptions;
const state = { templates: [{ id: 'header', contract: 'wex-website-part@1' }], foundation: { contract: 'wex-website-foundation@1' }, page: {}, release: 'r' };
reply = { ok: true, body: state };
assert.deepEqual(await templates.website(), state.templates);
assert.deepEqual(await foundation.website(), state.foundation);
assert.deepEqual([calls.at(-1).method, calls.at(-1).url], ['GET', 'https://qsd.test/wp-json/qsd/v1/studio/website']);
reply = { ok: true, body: { ...state, templates: [], foundation: null } };
assert.deepEqual([await templates.website(), await foundation.website()], [[], null], 'nothing published for the website yet');
reply = { ok: false, body: { message: 'No.' } };
await assert.rejects(templates.website(), /No\./, 'a failed answer is never read as nothing published');

// Menus are offered only when the host says that the website's CSS has them, and never without website().
const drawsWith = (settings) => {
  const made = {};
  const view = { QSDStudioConfig: { ...window.QSDStudioConfig, ...settings } };
  new Function('window', 'document', 'fetch', 'FormData', 'globalThis', source)(view, new Window().document, fetch, FormData, made);
  return made.wexStudioHostOptions.templateAdapter.websiteDraws;
};
assert.deepEqual(drawsWith({ website: true, menus: true }), ['menus']);
assert.deepEqual(drawsWith({ website: true, menus: true, scroll: true }), ['menus', 'scroll']);
for (const settings of [{}, { menus: false, scroll: 'yes' }]) assert.deepEqual(drawsWith({ website: true, ...settings }), []);
assert.equal(drawsWith({ website: false, menus: true, scroll: true }), undefined, 'and nothing without website()');

// Display Conditions and the overview are always offered, whole.
assert.deepEqual(Object.keys(templateAdapter.conditions).sort(), ['list', 'places', 'save', 'search']);
const placed = { schema: 'wex-template-conditions@1', template: 'header', conditions: [{ use: 'include', where: 'site' }] };
reply = { ok: true, body: [placed] };
calls.length = 0;
assert.deepEqual(await templateAdapter.conditions.list(), [placed]);
await templateAdapter.conditions.save(placed);
await templateAdapter.conditions.places();
await templateAdapter.conditions.search('page', 'dive & "a"');
await templateAdapter.overview();
assert.deepEqual(calls.map((c) => `${c.method} ${c.url.split('/studio/')[1]}`), ['GET conditions', 'PUT conditions/header', 'GET places', 'POST places/search', 'GET overview']);
assert.deepEqual([calls[1].body, calls[3].body], [JSON.stringify(placed), JSON.stringify({ type: 'page', words: 'dive & "a"' })]);
assert.ok(calls.every((c) => c.headers['X-WP-Nonce'] === 'n1'));

// The website's settings: registering them asks and stores nothing.
const { websiteSettingsAdapter } = scope.wexStudioHostOptions;
const settings = { platform: 'WordPress', mayChange: true, revision: '0', settings: [{ id: 'admin-bar', value: true, reason: null }] };
assert.ok(!calls.some(({ url }) => url.includes('settings')));
reply = { ok: true, body: settings };
calls.length = 0;
assert.deepEqual(await websiteSettingsAdapter.load(), settings);
assert.deepEqual(await websiteSettingsAdapter.save('admin-bar', false, '0'), settings, 'save() is the server\'s answer, not what was asked');
assert.deepEqual(calls.map((c) => [c.method, c.url.split('/studio/')[1], c.headers['X-WP-Nonce'], c.body]), [
  ['GET', 'website/settings', 'n1', undefined], ['PUT', 'website/settings/admin-bar', 'n1', '{"value":false,"revision":"0"}'],
]);
reply = { ok: false, body: { code: 'qsd_not_administrator', message: 'Only an administrator of this website can change this.' } };
await assert.rejects(websiteSettingsAdapter.save('admin-bar', false, '0'), { name: 'Error', message: 'Only an administrator of this website can change this.' });

reply = { ok: false, body: { message: 'Refused.' } };
await assert.rejects(templateAdapter.conditions.save(placed), /Refused/);
await assert.rejects(templateAdapter.save(template), /Refused/);
await assert.rejects(foundationProfileAdapter.publish({}), /Refused/);
reply = { ok: true, body: null };
await assert.rejects(templateAdapter.load('header'), 'an unreadable answer rejects');

const settle = () => new Promise((resolve) => setTimeout(resolve, 0));
const fire = (name, detail) => {
  const event = new CustomEvent(name, { bubbles: true, cancelable: true, detail });
  document.body.dispatchEvent(event);
  return event;
};
const chosen = [];
const choose = (picture) => { chosen.push(picture); return true; };

calls.length = 0;
assert.equal(fire('wex:admin-media-pick', { field: 'x' }).defaultPrevented, false, 'events without choose are ignored');
fire('wex:admin-media-files', { field: 'x', files: [new window.File(['a'], 'a.png')] });
await settle();
assert.equal(calls.length, 0);

reply = { ok: true, body: { src: 'https://qsd.test/uploads/qsd-studio/a.png' } };
fire('wex:admin-media-files', { files: [new window.File(['a'], 'a.png')], choose });
await settle(); await settle();
assert.deepEqual(chosen, [{ src: 'https://qsd.test/uploads/qsd-studio/a.png', alt: '' }]);
assert.equal(calls[0].method, 'POST');
assert.equal(calls[0].headers['Content-Type'], undefined, 'the browser sets the upload boundary');

assert.match(confirms[0], /public/, 'the user is told before the upload');
consent = false;
calls.length = 0;
fire('wex:admin-media-files', { files: [new window.File(['a'], 'a.png')], choose });
await settle(); await settle();
assert.equal(calls.length, 0, 'nothing is uploaded without consent');
assert.equal(chosen.length, 1);
consent = true;

const refused = () => false;
fire('wex:admin-media-files', { files: [new window.File(['a'], 'a.png')], choose: refused });
await settle(); await settle();
assert.match(alerts.at(-1), /refused/, 'a refusal by the Studio is reported');

reply = { ok: false, body: { message: 'Too large.' } };
fire('wex:admin-media-files', { files: [new window.File(['a'], 'a.png')], choose });
await settle(); await settle();
assert.equal(chosen.length, 1, 'a failed upload chooses nothing');
assert.match(alerts.at(-1), /Too large/);

reply = { ok: true, body: [{ src: 'https://qsd.test/uploads/qsd-studio/b.png' }] };
assert.equal(fire('wex:admin-media-pick', { choose }).defaultPrevented, true);
await settle(); await settle();
const dialog = document.querySelector('dialog');
assert.ok(dialog.querySelector('input[type=file]'), 'the library also offers upload');
assert.equal(dialog.querySelector('[style], [width], [height]'), null, 'no styles or dimensions');
assert.match(dialog.textContent, /public/);
dialog.querySelector('li button').click();
assert.equal(chosen.at(-1).src, 'https://qsd.test/uploads/qsd-studio/b.png');
assert.equal(document.querySelector('dialog'), null, 'choosing closes the library');

await window.happyDOM.close();
console.log('Studio host adapter contract passed.');
