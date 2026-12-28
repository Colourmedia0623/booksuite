/* BookSuite booking block: options in the sidebar, a placeholder in the editor; the page shows the live widget. */
(function (wp, cfg) {
  var el = wp.element.createElement, __ = wp.i18n.__;
  var be = wp.blockEditor, c = wp.components;
  wp.blocks.registerBlockType('booksuite/booking', {
    edit: function (props) {
      var a = props.attributes, set = props.setAttributes;
      var kind = cfg.kinds.filter(function (k) { return k.value === a.show; })[0] || cfg.kinds[0];
      var venue = a.venue || cfg.venue;
      var isButton = a.show === 'button' || a.show === 'rooms-button';
      return el('div', be.useBlockProps(),
        el(be.InspectorControls, null,
          el(c.PanelBody, { title: __('BookSuite', 'booksuite') },
            el(c.SelectControl, { label: __('Show', 'booksuite'), value: a.show, options: cfg.kinds, onChange: function (v) { set({ show: v }); } }),
            isButton ? el(c.TextControl, { label: __('Button text', 'booksuite'), value: a.label, onChange: function (v) { set({ label: v }); } }) : null,
            el(c.TextControl, { label: __('Venue code (optional)', 'booksuite'), help: __('Leave empty to use the one in Settings › BookSuite.', 'booksuite'), value: a.venue, onChange: function (v) { set({ venue: v }); } })
          )
        ),
        el(c.Placeholder, { icon: 'calendar-alt', label: __('BookSuite booking', 'booksuite'), instructions: venue ? kind.label + ' · ' + venue : '' },
          venue ? el('p', { style: { margin: 0 } }, __('Your live booking widget appears here on the published page.', 'booksuite'))
                : el('a', { href: cfg.settings }, __('Add your venue code in Settings › BookSuite', 'booksuite'))
        )
      );
    },
    save: function () { return null; }
  });
})(window.wp, window.booksuiteBlock);
