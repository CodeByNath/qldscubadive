/*
 * The QSD side of WEX Studio's connection points: template and Foundation
 * colour storage, the website's settings, and the two template-picture events. Runs before the WEX entry
 * script, after window.QSDStudioConfig and globalThis.wexStudioHostOptions.
 * Every failure rejects, so the Studio keeps the user's changes on screen.
 * The picture library is a plain native dialog with no dimensions or styles:
 * presentation in Studio belongs to WEX.
 */
(() => {
  const config = window.QSDStudioConfig;
  if (!config) return;

  const request = async (path, method = 'GET', body) => {
    const headers = { 'X-WP-Nonce': config.nonce };
    const isForm = body instanceof FormData;
    if (body !== undefined && !isForm) headers['Content-Type'] = 'application/json';
    const response = await fetch(config.apiRoot + path, {
      method,
      headers,
      credentials: 'same-origin',
      cache: 'no-store',
      body: body === undefined || isForm ? body : JSON.stringify(body),
    });
    const result = await response.json().catch(() => null);
    if (!response.ok || result === null) throw new Error((result && result.message) || 'QSD could not complete the request.');
    return result;
  };

  /* A newer Studio publishes the record's exact text with its website version;
     without one the record is sent as before. The Studio sends versions only when
     website() is offered (WEX ADR 0051), which QSD does only while the website
     draws with this same Studio release (`WebsiteRelease::matches()`). */
  const published = (record, made, version) =>
    made === undefined ? record : { record: made.record, version: JSON.stringify(made[version]) };

  const website = (kind) =>
    config.website === true ? { website: async () => (await request('website'))[kind] } : {};

  /* Where a Header or a Footer is shown (WEX ADR 0053). */
  const conditions = {
    list: () => request('conditions'),
    save: (record) => request(`conditions/${encodeURIComponent(record.template)}`, 'PUT', record),
    places: () => request('places'),
    search: (type, words) => request('places/search', 'POST', { type, words }),
  };

  /* What the website can show: menus while its CSS has them (WEX ADR 0055), and 'scroll'
     while an administrator's approval stands (WEX ADR 0057). The Studio reads this list
     at each Publish, so `studio-connections.js` changes it in place, without a reload.
     The server refuses the Publish whatever is in it. */
  const websiteDraws = ['menus', 'scroll'].filter((name) => config[name] === true);

  const at = (id) => `templates/${encodeURIComponent(id)}`;
  globalThis.wexStudioHostOptions = {
    ...globalThis.wexStudioHostOptions,
    templateAdapter: {
      load: (id) => request(at(id)),
      save: (template) => request(at(template.id), 'PUT', template),
      publish: (template, made) => request(`${at(template.id)}/publish`, 'PUT', published(template, made, 'part')),
      list: () => request('templates'),
      remove: (id) => request(at(id), 'DELETE'),
      overview: () => request('overview'),
      conditions,
      ...website('templates'),
      ...(config.website === true ? { websiteDraws } : {}),
    },
    foundationProfileAdapter: {
      load: () => request('foundation-profile'),
      save: (profile) => request('foundation-profile', 'PUT', profile),
      publish: (profile, made) => request('foundation-profile/publish', 'PUT', published(profile, made, 'foundation')),
      ...website('foundation'),
    },
    /* What the website shows of WordPress (WEX ADR 0065). The server says what is
       stored and who may change it; an older Studio does not look at this. */
    websiteSettingsAdapter: {
      load: () => request('website/settings'),
      save: (id, value, revision) => request(`website/settings/${encodeURIComponent(id)}`, 'PUT', { value, revision }),
    },
  };

  const PUBLIC_NOTICE =
    'Uploaded pictures are public: anyone with the address can open them, even before the template is published.';

  const upload = (file) => {
    const form = new FormData();
    form.append('file', file);
    return request('media', 'POST', form);
  };

  /** Stores a file and hands it to WEX; choose() returns false when WEX refuses it. */
  const uploadAndChoose = async (file, choose) => {
    if (!window.confirm(`${PUBLIC_NOTICE} Upload this picture?`)) return false;
    try {
      const picture = await upload(file);
      if (choose({ src: picture.src, alt: '' }) === false) throw new Error('The Studio refused that picture.');
      return true;
    } catch (error) {
      window.alert(`The picture was not saved. ${error.message}`);
      return false;
    }
  };

  const make = (tag, properties = {}) => Object.assign(document.createElement(tag), properties);

  const openLibrary = async (choose) => {
    let pictures;
    try {
      pictures = await request('media');
    } catch (error) {
      window.alert(`The picture library could not be opened. ${error.message}`);
      return;
    }
    const dialog = make('dialog');
    dialog.setAttribute('aria-label', 'Picture library');
    const close = () => { dialog.close(); dialog.remove(); };
    const file = make('input', { type: 'file', accept: 'image/jpeg,image/png,image/gif,image/webp' });
    const label = make('label', { textContent: 'Upload a picture ' });
    label.append(file);
    file.addEventListener('change', async () => {
      if (file.files[0] && (await uploadAndChoose(file.files[0], choose))) close();
    });
    const list = make('ul');
    pictures.forEach((picture, index) => {
      const button = make('button', { type: 'button' });
      button.append(make('img', { src: picture.src, alt: `Picture ${index + 1}`, loading: 'lazy' }));
      button.addEventListener('click', () => {
        if (choose({ src: picture.src, alt: '' }) === false) window.alert('The Studio refused that picture.');
        else close();
      });
      const item = make('li');
      item.append(button);
      list.append(item);
    });
    const cancel = make('button', { type: 'button', textContent: 'Cancel' });
    cancel.addEventListener('click', close);
    dialog.addEventListener('cancel', close);
    dialog.append(make('p', { textContent: PUBLIC_NOTICE }), label, pictures.length ? list : make('p', { textContent: 'No pictures uploaded yet.' }), cancel);
    document.body.append(dialog);
    dialog.showModal();
  };

  // Only template pictures carry choose(); the service editor's events are left alone.
  document.addEventListener('wex:admin-media-pick', (event) => {
    const choose = event.detail && event.detail.choose;
    if (!choose) return;
    event.preventDefault();
    openLibrary(choose);
  });

  document.addEventListener('wex:admin-media-files', (event) => {
    const { choose, files } = event.detail || {};
    if (!choose || !files || !files[0]) return;
    uploadAndChoose(files[0], choose);
  });
})();
