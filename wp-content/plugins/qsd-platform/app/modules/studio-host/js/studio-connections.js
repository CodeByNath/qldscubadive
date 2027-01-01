/*
 * Connections: what the Studio's releases may do on this website, for an
 * administrator to approve or not. The server decides what is approved; this
 * sends only yes or no and which offer was shown. Runs after studio-host-adapters.js.
 *
 * A Studio with a screen for it (WEX ADR 0064) uses `connectionAdapter`. For one
 * without, QSD has its own dialog in its own document, outside what WEX draws. Like
 * the picture library it is a plain native dialog: add no styles or dimensions here.
 * It opens by itself while something was never decided; the Connections button under
 * the Studio opens it at any time. Only one of the two is ever there.
 */
(() => {
  const config = window.QSDStudioConfig;
  const options = globalThis.wexStudioHostOptions;
  if (!config || !options) return;

  const draws = options.templateAdapter.websiteDraws;

  const request = async (path, method = 'GET', body) => {
    const response = await fetch(`${config.apiRoot}${path}`, {
      method,
      headers: { 'X-WP-Nonce': config.nonce, ...(body ? { 'Content-Type': 'application/json' } : {}) },
      credentials: 'same-origin',
      cache: 'no-store',
      body: body && JSON.stringify(body),
    });
    const result = await response.json().catch(() => null);
    if (!response.ok || !Array.isArray(result && result.connections)) throw new Error((result && result.message) || 'QSD could not complete the request.');
    return result;
  };

  const make = (tag, properties = {}, ...children) => {
    const made = Object.assign(document.createElement(tag), properties);
    made.append(...children);
    return made;
  };

  /** The Studio goes on with this list as it is: nothing is loaded again and nothing being edited is touched. */
  const apply = ({ connections }) => {
    if (!draws) return;
    const active = connections.some(({ id, status }) => id === 'scroll' && status === 'active');
    const at = draws.indexOf('scroll');
    if (active && at < 0) draws.push('scroll');
    if (!active && at >= 0) draws.splice(at, 1);
  };

  /** Asks and applies the answer, unless something asked later was already answered: that is newer. */
  let asked = 0;
  let applied = 0;
  const ask = async (...what) => {
    const turn = ++asked;
    const state = await request(...what);
    if (turn > applied) {
      applied = turn;
      apply(state);
    }
    return state;
  };
  const load = () => ask('connections');
  const send = (id, decision, offer) => ask(`connections/${encodeURIComponent(id)}`, 'PUT', { decision, offer });

  options.connectionAdapter = { load, decide: send };

  /** QSD's headings for what the server says under these names. */
  const ABOUT = {
    provider: 'Provider',
    purpose: 'What it is for',
    resources: 'What it uses',
    runs: 'Where it runs',
    permissions: 'Data and permissions',
    ifApproved: 'If you approve',
    ifDeclined: 'If you do not',
  };

  const STATUS = {
    active: 'Approved and in use.',
    ask: 'Not approved yet.',
    declined: 'Not approved. You can approve it at any time.',
    waiting: 'Approved, but not in use now.',
    unavailable: 'Not available.',
  };

  const decided = ({ is, by, at }) =>
    `${is === 'approved' ? 'Approved' : 'Declined'} by ${by || 'a user who is no longer here'}, ${new Date(at).toLocaleString()}.`;

  let opened = null;

  const open = (state) => {
    if (opened) return;
    const opener = document.activeElement;
    const dialog = make('dialog');
    const title = make('h1', { id: 'qsd-connections-title', textContent: 'Connections' });
    const list = make('div');
    const message = make('p');
    message.setAttribute('role', 'status');
    dialog.setAttribute('aria-labelledby', title.id);

    const show = ({ mayDecide, connections }) => {
      list.replaceChildren(...connections.map((one) => {
        const section = make('section', {}, make('h2', { textContent: one.name }), make('p', { textContent: STATUS[one.status] || one.status }));
        if (one.reason) section.append(make('p', { textContent: one.reason }));
        if (one.decision) section.append(make('p', { textContent: decided(one.decision) }));
        if (one.about) section.append(make('dl', {}, ...Object.entries(ABOUT).flatMap(([name, title]) => [make('dt', { textContent: title }), make('dd', { textContent: one.about[name] })])));

        const choices = { ask: ['approved', 'declined'], declined: ['approved'], active: ['declined'], waiting: ['declined'] }[one.status] || [];
        if (choices.length && !mayDecide) section.append(make('p', { textContent: 'Only an administrator of this website can decide this.' }));
        if (mayDecide) {
          for (const decision of choices) {
            const words = decision === 'approved' ? 'Approve' : one.status === 'ask' ? 'Not now' : 'Stop using it';
            const button = make('button', { type: 'button', textContent: words });
            button.setAttribute('aria-label', `${words}: ${one.name}`);
            button.addEventListener('click', () => decide(one, decision));
            section.append(button, ' ');
          }
        }
        return section;
      }));
      if (!connections.length) list.replaceChildren(make('p', { textContent: 'There is nothing to approve.' }));
    };

    const decide = async (one, decision) => {
      for (const button of list.querySelectorAll('button')) button.disabled = true;
      message.textContent = 'Saving…';
      try {
        show(await send(one.id, decision, one.offer));
        message.textContent = decision === 'approved' ? 'Approved. You can go on in the Studio; nothing has to be loaded again.' : 'Saved. It is not used.';
      } catch (error) {
        message.textContent = error.message;
        // Shows what is true now, or leaves the buttons off when that cannot be known.
        try {
          show(await load());
        } catch { /* The message above says what went wrong. */ }
      }
      close.focus();
    };

    const close = make('button', { type: 'button', textContent: 'Close' });
    close.addEventListener('click', () => dialog.close());
    // Also after Escape, which decides nothing.
    dialog.addEventListener('close', () => {
      dialog.remove();
      opened = null;
      if (opener && opener.isConnected) opener.focus();
    });
    dialog.append(title, make('p', { textContent: 'What releases of this Studio may do on this website.' }), list, message, close);
    show(state);
    opened = dialog;
    document.body.append(dialog);
    dialog.showModal();
  };

  const offerDialog = () => {
    const review = make('button', { type: 'button', textContent: 'Connections' });
    review.addEventListener('click', async () => {
      try {
        open(await load());
      } catch (error) {
        window.alert(`Connections could not be opened. ${error.message}`);
      }
    });
    document.body.append(review);

    // A failure here is no reason to disturb: the button says what is wrong.
    load().then((state) => {
      if (state.mayDecide && state.connections.some(({ status }) => status === 'ask')) open(state);
    }, () => {});
  };

  /* WEX says on the mount how its start ended, and before that whether it took the
     adapter. Until then nothing is shown, so that nobody is asked twice. When the
     page has loaded and WEX has said nothing, its script did not arrive. */
  const mount = document.getElementById('qsd-studio-host');
  const started = () => Boolean(mount && mount.dataset.wexStudioHost);
  let isSettled = false;
  const settle = () => {
    if (isSettled) return;
    isSettled = true;
    watcher.disconnect();
    const hasScreen = started() && mount.dataset.wexStudioHost === 'mounted' && mount.dataset.wexStudioConnections === 'ready';
    if (!hasScreen) offerDialog();
  };
  const watcher = new window.MutationObserver(() => { if (started()) settle(); });
  if (mount) watcher.observe(mount, { attributes: true, attributeFilter: ['data-wex-studio-host'] });
  if (started()) settle();
  else window.addEventListener('load', settle, { once: true });
})();
