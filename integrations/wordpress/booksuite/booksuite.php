<?php
/**
 * Plugin Name:       BookSuite
 * Plugin URI:        https://booksuite.co.uk/integrations
 * Description:       Show your BookSuite table booking form, room booking, takeaway ordering, holiday lets and chat on your WordPress site, with a block or the [booksuite] shortcode.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            BookSuite
 * Author URI:        https://booksuite.co.uk
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       booksuite
 */

if (! defined('ABSPATH')) {
    exit;
}

define('BOOKSUITE_VERSION', '1.0.0');

/** Where BookSuite runs. Change it with the booksuite_app_url filter (for a test site). */
function booksuite_app_url()
{
    return untrailingslashit((string) apply_filters('booksuite_app_url', 'https://booksuite.net'));
}

/** What can be shown: key => [label, kind]. kind: div (an inline form) or button (a button that opens a pop-up). */
function booksuite_kinds()
{
    return array(
        'tables'       => array(__('Table booking form', 'booksuite'), 'div', 'data-booksuite'),
        'button'       => array(__('“Book a table” button', 'booksuite'), 'button', 'data-booksuite-button'),
        'rooms'        => array(__('Room booking form', 'booksuite'), 'div', 'data-booksuite-stay'),
        'rooms-button' => array(__('“Book a room” button', 'booksuite'), 'button', 'data-booksuite-stay-button'),
        'order'        => array(__('Takeaway and collection ordering', 'booksuite'), 'div', 'data-booksuite-order'),
        'properties'   => array(__('Holiday lets: places to stay', 'booksuite'), 'div', 'data-booksuite-properties'),
        'search'       => array(__('Holiday lets: search box', 'booksuite'), 'div', 'data-booksuite-search'),
        'chat'         => array(__('Chat bubble', 'booksuite'), 'div', 'data-booksuite-chat'),
    );
}

function booksuite_clean_venue($v)
{
    return substr(preg_replace('/[^a-z0-9-]/', '', strtolower(trim((string) $v))), 0, 80);
}

/** The HTML for one widget. $a: show, venue, label. */
function booksuite_render($a)
{
    $kinds = booksuite_kinds();
    $show = isset($a['show']) && isset($kinds[$a['show']]) ? $a['show'] : 'tables';
    $venue = booksuite_clean_venue(! empty($a['venue']) ? $a['venue'] : get_option('booksuite_venue', ''));
    if ($venue === '') {
        return current_user_can('manage_options')
            ? '<p class="booksuite-missing" style="padding:12px 14px;border:1px dashed #c3c4c7;border-radius:8px">' . esc_html__('BookSuite: add your venue code in Settings › BookSuite to show your booking form here.', 'booksuite') . '</p>'
            : '';
    }
    wp_enqueue_script('booksuite-widget', booksuite_app_url() . '/widget.js', array(), BOOKSUITE_VERSION, true);
    list(, $kind, $attr) = $kinds[$show];
    if ($kind === 'button') {
        $label = ! empty($a['label']) ? $a['label'] : ($show === 'button' ? __('Book a table', 'booksuite') : __('Book a room', 'booksuite'));
        $href = booksuite_app_url() . '/r/' . rawurlencode($venue) . ($show === 'rooms-button' ? '/stay' : '');
        return '<a class="booksuite-button wp-element-button" href="' . esc_url($href) . '" ' . $attr . '="' . esc_attr($venue) . '">' . esc_html($label) . '</a>';
    }
    return '<div class="booksuite-widget" ' . $attr . '="' . esc_attr($venue) . '"></div>';
}

/* [booksuite show="tables" venue="your-venue" label="Book now"] */
add_shortcode('booksuite', function ($atts) {
    return booksuite_render(shortcode_atts(array('show' => 'tables', 'venue' => '', 'label' => ''), $atts, 'booksuite'));
});

/* The block: drawn by the same code as the shortcode. */
add_action('init', function () {
    wp_register_script('booksuite-block', plugins_url('block/index.js', __FILE__), array('wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n'), BOOKSUITE_VERSION, true);
    $kinds = array();
    foreach (booksuite_kinds() as $k => $v) {
        $kinds[] = array('value' => $k, 'label' => $v[0]);
    }
    wp_localize_script('booksuite-block', 'booksuiteBlock', array('kinds' => $kinds, 'venue' => booksuite_clean_venue(get_option('booksuite_venue', '')), 'settings' => admin_url('options-general.php?page=booksuite')));
    register_block_type(__DIR__ . '/block', array('editor_script' => 'booksuite-block', 'render_callback' => 'booksuite_render'));
});

/* Settings › BookSuite */
add_action('admin_init', function () {
    register_setting('booksuite', 'booksuite_venue', array('type' => 'string', 'sanitize_callback' => 'booksuite_clean_venue', 'default' => ''));
});
add_action('admin_menu', function () {
    add_options_page('BookSuite', 'BookSuite', 'manage_options', 'booksuite', 'booksuite_settings_page');
});
add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    array_unshift($links, '<a href="' . esc_url(admin_url('options-general.php?page=booksuite')) . '">' . esc_html__('Settings', 'booksuite') . '</a>');
    return $links;
});

function booksuite_settings_page()
{
    if (! current_user_can('manage_options')) {
        return;
    }
    $venue = get_option('booksuite_venue', '');
    ?>
    <div class="wrap">
      <h1><?php esc_html_e('BookSuite', 'booksuite'); ?></h1>
      <p><?php esc_html_e('Connect this site to your BookSuite account, then add the BookSuite booking block to any page, or use the [booksuite] shortcode.', 'booksuite'); ?></p>
      <form method="post" action="options.php">
        <?php settings_fields('booksuite'); ?>
        <table class="form-table" role="presentation">
          <tr>
            <th scope="row"><label for="booksuite_venue"><?php esc_html_e('Venue code', 'booksuite'); ?></label></th>
            <td>
              <input name="booksuite_venue" id="booksuite_venue" type="text" class="regular-text" value="<?php echo esc_attr($venue); ?>" placeholder="your-venue">
              <p class="description"><?php esc_html_e('In BookSuite, go to Settings › Website widget. Your venue code is shown there, and it’s the last part of your booking page link.', 'booksuite'); ?></p>
            </td>
          </tr>
        </table>
        <?php submit_button(); ?>
      </form>
      <?php if ($venue) : ?>
        <h2><?php esc_html_e('Shortcodes', 'booksuite'); ?></h2>
        <table class="widefat striped" style="max-width:760px">
          <tbody>
          <?php foreach (booksuite_kinds() as $k => $v) : ?>
            <tr><td><?php echo esc_html($v[0]); ?></td><td><code>[booksuite show="<?php echo esc_html($k); ?>"]</code></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <p class="description"><?php esc_html_e('Buttons take a label too, for example [booksuite show="button" label="Reserve"]. Add venue="another-venue" to show a different venue.', 'booksuite'); ?></p>
        <p><a class="button" href="<?php echo esc_url(booksuite_app_url() . '/r/' . rawurlencode($venue)); ?>" target="_blank" rel="noopener"><?php esc_html_e('Open your booking page', 'booksuite'); ?></a></p>
      <?php endif; ?>
    </div>
    <?php
}
