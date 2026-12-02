(() => {
  const $ = window.jQuery;
  if (typeof $?.fn?.select2 !== 'function') return;

  const pickers = $('select[data-searchable-select]');
  pickers.each((_, select) => {
    const picker = $(select).select2({ width: '100%', language: 'id' });
    const control = picker.next('.select2-container').find('[role="combobox"]');
    const label = select.labels[0]?.querySelector('span[id]');
    if (label) {
      control.attr('aria-labelledby', label.id + ' ' + control.attr('aria-labelledby'));
    }
    if (select.required) control.attr('aria-required', 'true');

    // A wrapping label otherwise forwards Select2's click to the native select.
    for (const label of select.labels) {
      label.addEventListener('click', event => {
        if (event.defaultPrevented || event.target.closest('a, button, input, select, textarea')) return;
        event.preventDefault();
        if (!control[0].contains(event.target)) picker.select2('open');
      });
    }

    picker.on('select2:open', () => {
      const search = document.querySelector('.select2-container--open .select2-search__field');
      if (search) search.placeholder = select.dataset.searchableSelect;
    });

    // Keep the existing native change listeners for contact, custom fields, and filters.
    picker.on('select2:select', () => {
      select.dispatchEvent(new Event('change', { bubbles: true }));
    });
  });

  // Refresh the displayed choice after the existing filter code restores its value.
  window.addEventListener('pageshow', () => pickers.trigger('change.select2'));
})();
