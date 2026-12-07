(() => {
  const form = document.querySelector('#s404-form');
  const preview = document.querySelector('#s404-preview');
  if (!form || !preview) {
    return;
  }

  const { __ } = wp.i18n;
  const page = preview.querySelector('.s404-page');
  const number = page.querySelector('.s404-code-number');
  const defaults = JSON.parse(form.dataset.defaults);
  const fields = Object.fromEntries(
    Array.from(form.querySelectorAll('[data-s404-field]'), (field) => [field.dataset.s404Field, field])
  );
  const layouts = ['centered', 'split', 'minimal'];
  const mediaKeys = ['logo_id', 'background_id'];
  const colorKeys = ['background', 'background_end', 'card_background', 'accent'];
  const toggleKeys = ['enabled', 'home_button'];
  const numberKeys = ['radius', 'logo_height', 'overlay'];
  const portableKeys = Object.keys(fields).filter((key) => !mediaKeys.includes(key));
  const animationValues = Array.from(fields.animation.options, (option) => option.value);
  const modeButtons = document.querySelectorAll('[data-s404-mode]');
  const tabList = form.querySelector('[role="tablist"]');
  const tabs = Array.from(tabList.querySelectorAll('[role="tab"]'));
  const panels = tabs.map((tab) => document.getElementById(tab.getAttribute('aria-controls')));
  const presets = Array.from(form.querySelectorAll('[data-s404-preset]'), (button) => ({
    button,
    values: JSON.parse(button.dataset.s404Preset),
  }));
  const transferStatus = document.querySelector('#s404-transfer-status');
  const saveStatus = document.querySelector('#s404-save-status');
  const originalValues = new URLSearchParams(new FormData(form)).toString();

  function activateTab(index) {
    tabs.forEach((tab, current) => {
      const active = current === index;
      tab.setAttribute('aria-selected', String(active));
      tab.tabIndex = active ? 0 : -1;
      panels[current].hidden = !active;
    });
  }

  function updateEditorState() {
    const layout = readField('layout');
    const hasPanel = layout !== 'minimal' || !!readField('background_end') || !!Number(fields.background_id.value);
    const hasLogo = !!(fields.logo_id.dataset.url || form.dataset.siteLogo);
    fields.button.closest('.s404-field').hidden = !fields.home_button.checked;
    fields.logo_height.closest('.s404-field').hidden = !hasLogo;
    fields.logo_height.readOnly = !hasLogo;
    fields.overlay.closest('.s404-field').hidden = !fields.background_id.dataset.url;
    fields.card_background.hidden = !hasPanel;

    for (const { button, values } of presets) {
      const selected = Object.entries(values).every(([key, value]) => (
        key === 'background_id' ? Number(fields[key].value) === value : readField(key) === value
      ));
      button.setAttribute('aria-pressed', String(selected));
    }

    const changed = new URLSearchParams(new FormData(form)).toString() !== originalValues;
    saveStatus.textContent = changed ? __('Unsaved changes', 'sutil-404') : '';
  }

  function normalizeColor(value) {
    const color = value.trim().toLowerCase();
    if (!/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/.test(color)) {
      return null;
    }
    const expanded = color.length <= 5 ? '#' + [...color.slice(1)].map((digit) => digit.repeat(2)).join('') : color;
    return expanded.length === 9 && expanded.endsWith('ff') ? expanded.slice(0, 7) : expanded;
  }

  function composite(color, background = '#ffffff') {
    if (color.length === 7) {
      return color;
    }

    const opacity = Number.parseInt(color.slice(7), 16) / 255;
    const channels = [1, 3, 5].map((offset) => {
      const front = Number.parseInt(color.slice(offset, offset + 2), 16);
      const back = Number.parseInt(background.slice(offset, offset + 2), 16);
      return Math.round(front * opacity + back * (1 - opacity)).toString(16).padStart(2, '0');
    });
    return '#' + channels.join('');
  }

  function foreground(color, background) {
    color = composite(color, background);
    const channels = color.slice(1).match(/.{2}/g).map((channel) => {
      const value = Number.parseInt(channel, 16) / 255;
      return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
    });
    const luminance = 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
    return luminance >= Math.sqrt(0.0525) - 0.05 ? '#000000' : '#ffffff';
  }

  function readColor(field) {
    if (field.querySelector('[data-s404-gradient]')?.checked === false) {
      return '';
    }

    const color = field.querySelector('[data-s404-color]').value;
    const opacity = Number(field.querySelector('[data-s404-opacity]').value);
    const alpha = Math.round(opacity * 255 / 100).toString(16).padStart(2, '0');
    return alpha === 'ff' ? color : color + alpha;
  }

  function setColor(field, value) {
    const gradient = field.querySelector('[data-s404-gradient]');
    if (gradient) {
      gradient.checked = value !== '';
    }
    field.querySelector('[data-s404-color]').value = value.slice(0, 7) || '#ffffff';
    const alpha = value.length === 9 ? Number.parseInt(value.slice(7), 16) : 255;
    field.querySelector('[data-s404-opacity]').value = Math.round(alpha * 1000 / 255) / 10;
  }

  function readField(key) {
    const field = fields[key];
    if (toggleKeys.includes(key)) {
      return field.checked;
    }
    if (numberKeys.includes(key)) {
      const value = Math.round(Number(field.value));
      const max = field.max === '' ? Infinity : Number(field.max);
      return field.value === '' || !Number.isSafeInteger(value)
        ? defaults[key]
        : Math.min(max, Math.max(Number(field.min), value));
    }
    if (colorKeys.includes(key)) {
      return readColor(field);
    }
    const value = field.value.trim().replace(/\s+/g, ' ');
    return key === 'footer' ? value : value || defaults[key];
  }

  function setImage(img, url) {
    img.hidden = !url;
    if (url && img.getAttribute('src') !== url) {
      img.src = url;
    } else if (!url) {
      img.removeAttribute('src');
    }
  }

  function updatePreview() {
    const layout = readField('layout');
    page.classList.remove(...layouts.map((name) => 's404-page--' + name));
    page.classList.add('s404-page--' + layout);

    number.dataset.s404Animation = fields.animation.value;

    const background = readField('background');
    const gradient = readField('background_end');
    const accent = readField('accent');
    const surface = layout === 'minimal' && !gradient && !Number(fields.background_id.value)
      ? '#00000000'
      : readField('card_background');
    const panelColor = composite(surface, composite(background));
    const style = page.style;
    style.setProperty('--s404-background', background);
    style.setProperty('--s404-background-end', gradient || background);
    style.setProperty('--s404-surface', surface);
    style.setProperty('--s404-foreground', foreground(panelColor));
    style.setProperty('--s404-accent', accent);
    style.setProperty('--s404-button-text', foreground(accent, panelColor));
    style.setProperty('--s404-overlay', readField('overlay') / 100);
    style.setProperty('--s404-radius', readField('radius') + 'px');
    style.setProperty('--s404-logo-height', readField('logo_height') + 'px');

    setImage(page.querySelector('.s404-logo'), fields.logo_id.dataset.url || form.dataset.siteLogo);
    setImage(page.querySelector('.s404-background-image'), fields.background_id.dataset.url);
    for (const node of page.querySelectorAll('[data-s404-text]')) {
      node.textContent = readField(node.dataset.s404Text);
    }

    page.querySelector('.s404-footer').hidden = !readField('footer');
    page.querySelector('.s404-button').hidden = !readField('home_button');
    document.querySelector('#s404-preview-disabled').hidden = readField('enabled');
    document.querySelector('#s404-overlay-value').textContent = readField('overlay') + '%';
    for (const key of colorKeys) {
      const field = fields[key];
      field.querySelector('output').value = field.querySelector('[data-s404-opacity]').value + '%';
    }
    updateEditorState();
  }

  function updateMedia(key, id, url) {
    const field = fields[key];
    const picker = field.closest('[data-s404-media]');
    field.value = id;
    field.dataset.url = url;
    picker.querySelector('[data-s404-clear]').hidden = !id;
    setImage(picker.querySelector('.s404-media-thumb'), url);
  }

  function applyFields(values) {
    for (const [key, value] of Object.entries(values)) {
      if (mediaKeys.includes(key)) {
        updateMedia(key, 0, '');
      } else if (colorKeys.includes(key)) {
        setColor(fields[key], value);
      } else if (toggleKeys.includes(key)) {
        fields[key].checked = value;
      } else {
        fields[key].value = value;
      }
    }
    updatePreview();
  }

  function importOptions(payload) {
    if (payload?.plugin !== 'sutil-404' || payload.version !== 1 || !payload.settings ||
      typeof payload.settings !== 'object' || Array.isArray(payload.settings)) {
      throw new Error('Invalid format');
    }

    const settings = {};
    for (const key of portableKeys) {
      if (!Object.prototype.hasOwnProperty.call(payload.settings, key)) {
        if (key === 'animation') {
          settings[key] = defaults[key];
          continue;
        }
        throw new Error('Missing field');
      }
      const value = payload.settings[key];
      if (toggleKeys.includes(key)) {
        if (typeof value !== 'boolean') {
          throw new Error('Invalid toggle');
        }
      } else if (numberKeys.includes(key)) {
        const field = fields[key];
        const valid = Number.isSafeInteger(value) && value >= Number(field.min) &&
          (field.max === '' || value <= Number(field.max));
        if (!valid) {
          throw new Error('Invalid number');
        }
      } else if (typeof value !== 'string' || (key === 'layout' && !layouts.includes(value)) ||
          (key === 'animation' && !animationValues.includes(value))) {
        throw new Error('Invalid text');
      } else if (colorKeys.includes(key)) {
        const color = key === 'background_end' && value === '' ? '' : normalizeColor(value);
        if (color === null) {
          throw new Error('Invalid color');
        }
        settings[key] = color;
        continue;
      }
      settings[key] = value;
    }
    return settings;
  }

  form.addEventListener('input', updatePreview);
  form.addEventListener('invalid', (event) => {
    const panel = event.target.closest('[role="tabpanel"]');
    if (panel) {
      activateTab(panels.indexOf(panel));
      const group = event.target.closest('details');
      if (group) {
        group.open = true;
      }
    }
  }, true);
  for (const { button, values } of presets) {
    button.addEventListener('click', () => applyFields(values));
  }
  tabs.forEach((tab, index) => {
    panels[index].setAttribute('role', 'tabpanel');
    panels[index].setAttribute('aria-labelledby', tab.id);
    panels[index].tabIndex = 0;
    tab.addEventListener('click', () => activateTab(index));
    tab.addEventListener('keydown', (event) => {
      const next = {
        ArrowLeft: (index + tabs.length - 1) % tabs.length,
        ArrowRight: (index + 1) % tabs.length,
        Home: 0,
        End: tabs.length - 1,
      }[event.key];
      if (next !== undefined) {
        event.preventDefault();
        activateTab(next);
        tabs[next].focus();
      }
    });
  });
  activateTab(0);
  tabList.hidden = false;
  updateEditorState();
  for (const button of modeButtons) {
    button.addEventListener('click', () => {
      preview.classList.toggle('s404-mobile', button.dataset.s404Mode === 'mobile');
      for (const mode of modeButtons) {
        mode.setAttribute('aria-pressed', String(mode === button));
      }
    });
  }
  for (const picker of form.querySelectorAll('[data-s404-media]')) {
    const key = picker.dataset.s404Media;
    let frame;
    picker.querySelector('[data-s404-pick]').addEventListener('click', () => {
      if (!frame) {
        frame = wp.media({
          title: __('Choose image', 'sutil-404'),
          button: { text: __('Use image', 'sutil-404') },
          library: { type: 'image' },
          multiple: false,
        });
        frame.on('select', () => {
          const image = frame.state().get('selection').first().toJSON();
          updateMedia(key, image.id, image.url);
          updatePreview();
        });
      }
      frame.open();
    });
    picker.querySelector('[data-s404-clear]').addEventListener('click', () => {
      updateMedia(key, 0, '');
      updatePreview();
    });
  }

  document.querySelector('#s404-export').addEventListener('click', () => {
    const settings = Object.fromEntries(portableKeys.map((key) => [key, readField(key)]));
    const payload = JSON.stringify({ plugin: 'sutil-404', version: 1, settings }, null, 2);
    const url = URL.createObjectURL(new Blob([payload], { type: 'application/json' }));
    const link = document.createElement('a');
    link.href = url;
    link.download = 'sutil-404.json';
    link.click();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
  });

  const importFile = document.querySelector('#s404-import-file');
  document.querySelector('#s404-import').addEventListener('click', () => importFile.click());
  importFile.addEventListener('change', async () => {
    const file = importFile.files[0];
    if (!file) {
      return;
    }
    importFile.value = '';
    try {
      if (file.size > 1024 * 1024) {
        throw new Error('File too large');
      }
      applyFields(importOptions(JSON.parse(await file.text())));
      transferStatus.textContent = __('Settings loaded into the preview. Save changes to apply them.', 'sutil-404');
    } catch {
      transferStatus.textContent = __('Choose a JSON file exported by Sutil 404.', 'sutil-404');
    }
  });
})();
