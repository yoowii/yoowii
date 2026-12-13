(() => {
  'use strict';
  const config = document.getElementById('yoowii-cms-publication');
  if (!config) return;

  function submit(operation, locales) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = operation === 'publish' ? config.dataset.publishUrl : config.dataset.unpublishUrl;
    function field(name, value) {
      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = name;
      input.value = value;
      form.appendChild(input);
    }
    field('_token', operation === 'publish' ? config.dataset.publishToken : config.dataset.unpublishToken);
    field('channel', config.dataset.channel);
    locales.forEach((locale) => field('locales[]', locale));
    document.body.appendChild(form);
    form.submit();
  }

  document.addEventListener('click', (event) => {
    const target = event.target.closest('#confirmPublishBtn');
    if (!target) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    const locales = Array.from(document.querySelectorAll('.locale-checkbox:checked:not(:disabled)'), (item) => item.value);
    if (locales.length === 0) {
      const builder = document.querySelector('[data-builder-configuration]');
      window.alert(builder ? builder.dataset.selectLocaleMessage : 'Sélectionnez une langue.');
      return;
    }
    submit('publish', locales);
  }, true);

  document.addEventListener('DOMContentLoaded', () => {
    const allowed = JSON.parse(config.dataset.allowedLocales);
    document.querySelectorAll('.locale-checkbox').forEach((input) => {
      if (!allowed.includes(input.value)) { input.checked = false; input.disabled = true; }
    });
    const trigger = document.querySelector('[data-bs-target="#publishModal"]');
    if (!trigger) return;
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-sm btn-outline-secondary';
    button.textContent = config.dataset.unpublishLabel;
    button.addEventListener('click', () => {
      if (allowed.length === 0) {
        const builder = document.querySelector('[data-builder-configuration]');
        window.alert(builder ? builder.dataset.selectLocaleMessage : 'Sélectionnez une langue.');
        return;
      }
      const locale = allowed.includes(config.dataset.locale) ? config.dataset.locale : allowed[0];
      if (window.confirm(config.dataset.unpublishConfirm)) submit('unpublish', [locale]);
    });
    trigger.insertAdjacentElement('afterend', button);
  });
})();
