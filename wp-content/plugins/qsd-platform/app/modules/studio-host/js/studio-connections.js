/*
 * Connections: what the Studio's releases may do on this website, for an
 * administrator to approve or not. QSD's own dialog in QSD's own document, outside
 * what WEX draws. Like the picture library it is a plain native dialog: add no
 * styles or dimensions here. It opens by itself while
 * something was never decided; the Connections button under the Studio opens it at any time.
 * Runs after studio-host-adapters.js. The server decides what is approved; this
 * sends only yes or no and which offer was shown.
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
        const about = Object.entries(one.about);
        if (about.length) section.append(make('dl', {}, ...about.flatMap(([name, text]) => [make('dt', { textContent: name }), make('dd', { textContent: text })])));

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
        const next = await request(`connections/${encodeURIComponent(one.id)}`, 'PUT', { decision, offer: one.offer });
        apply(next);
        show(next);
        message.textContent = decision === 'approved' ? 'Approved. You can go on in the Studio; nothing has to be loaded again.' : 'Saved. It is not used.';
      } catch (error) {
        message.textContent = error.message;
        // Shows what is true now, or leaves the buttons off when that cannot be known.
        try {
          const now = await request('connections');
          apply(now);
          show(now);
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

  const review = make('button', { type: 'button', textContent: 'Connections' });
  review.addEventListener('click', async () => {
    try {
      const state = await request('connections');
      apply(state);
      open(state);
    } catch (error) {
      window.alert(`Connections could not be opened. ${error.message}`);
    }
  });
  document.body.append(review);

  // A failure here is no reason to disturb: the button says what is wrong.
  request('connections').then((state) => {
    apply(state);
    if (state.mayDecide && state.connections.some(({ status }) => status === 'ask')) open(state);
  }, () => {});
})();
