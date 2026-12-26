<?php

declare(strict_types=1);
/**
 * This file represents an example of the code that themes would use to register
 * the required plugins.
 *
 * It is expected that theme authors would copy and paste this code into their
 * functions.php file, and amend to suit.
 *
 * @see http://tgmpluginactivation.com/configuration/ for detailed documentation.
 *
 * @version    2.6.1 for plugin Uamswp
 *
 * @author     Thomas Griffin, Gary Jones, Juliette Reinders Folmer
 * @copyright  Copyright (c) 2011, Thomas Griffin
 * @license    http://opensource.org/licenses/gpl-2.0.php GPL v2 or later
 *
 * @link       https://github.com/TGMPA/TGM-Plugin-Activation
 */

/**
 * Include the TGM_Plugin_Activation class.
 *
 * Depending on your implementation, you may want to change the include call:
 *
 * Parent Theme:
 * require_once get_template_directory() . '/path/to/class-tgm-plugin-activation.php';
 *
 * Child Theme:
 * require_once get_stylesheet_directory() . '/path/to/class-tgm-plugin-activation.php';
 *
 * Plugin:
 * require_once dirname( __FILE__ ) . '/path/to/class-tgm-plugin-activation.php';
 */
require_once __DIR__.'/tgm/class-tgm-plugin-activation.php';

add_action('tgmpa_register', 'uamswp_logo_register_required_plugins');
add_filter('tgmpa_plugin_action_links', 'uamswp_logo_remove_manual_plugin_links', 10, 2);
add_filter('tgmpa_network_admin_plugin_action_links', 'uamswp_logo_remove_manual_plugin_links', 10, 2);
add_filter('plugins_api', 'uamswp_logo_manual_plugin_information', 20, 3);
add_filter('tgmpa_table_data_item', 'uamswp_logo_label_manual_plugin_source');
add_action('admin_init', 'uamswp_logo_drop_manual_plugins_from_bulk_actions');

/**
 * The required plugins that no download source exists for, by slug.
 *
 * ACF PRO is commercial and Mask Field is not on wordpress.org, so an
 * administrator installs both by hand.
 *
 * @return array<string, string>
 */
function uamswp_logo_manual_plugins(): array
{
    return [
        'advanced-custom-fields-pro' => 'Advanced Custom Fields PRO',
        'acf-maskfield' => 'Advanced Custom Fields: Mask Field',
    ];
}

/**
 * Say in the Source column that those plugins are installed by hand.
 *
 * @param  array<string, mixed>  $item  The row's table data.
 * @return array<string, mixed>
 */
function uamswp_logo_label_manual_plugin_source(array $item): array
{
    $slug = $item['slug'] ?? null;

    if (is_string($slug) && array_key_exists($slug, uamswp_logo_manual_plugins())) {
        $item['source'] = esc_html__('Installed by hand', 'uamswp');
    }

    return $item;
}

/**
 * Leave those plugins out of a bulk install or update.
 *
 * The installer would skip them, having no package, and still report that all
 * installations completed.
 */
function uamswp_logo_drop_manual_plugins_from_bulk_actions(): void
{
    $selected = $_POST['plugin'] ?? null;

    if (($_GET['page'] ?? null) !== 'tgmpa-install-plugins' || ! is_array($selected)) {
        return;
    }

    // WordPress reads `action` alone, so the bottom dropdown decides nothing.
    if (! in_array($_POST['action'] ?? null, ['tgmpa-bulk-install', 'tgmpa-bulk-update'], true)) {
        return;
    }

    $kept = array_values(array_filter(
        $selected,
        static fn (mixed $slug): bool => ! is_string($slug) || ! array_key_exists($slug, uamswp_logo_manual_plugins()),
    ));

    // An empty list reads as "nothing was selected"; a blank entry, which no
    // plugin matches, reads as "nothing is available".
    $_POST['plugin'] = $kept === [] ? [''] : $kept;
}

/**
 * Remove the install and update links, which cannot work, from those plugins.
 *
 * @param  array<string, string>  $links  The row's action links, keyed by action.
 * @param  string  $slug  The row's plugin slug.
 * @return array<string, string>
 */
function uamswp_logo_remove_manual_plugin_links(array $links, string $slug): array
{
    if (array_key_exists($slug, uamswp_logo_manual_plugins())) {
        unset($links['install'], $links['update']);
    }

    return $links;
}

/**
 * Answer the installer's wordpress.org lookup for those plugins.
 *
 * TGM Plugin Activation asks wordpress.org about any plugin with no `source`
 * and ends the request when the answer is an error, which it is for a plugin
 * that is not listed there (an update check, for one). The answer here has no
 * download link. It applies
 * only on the Install Plugins screen, and only when nothing else has answered.
 *
 * @param  mixed  $result  The answer so far, `false` when there is none.
 * @param  mixed  $action  The Plugins API action.
 * @param  mixed  $args  The Plugins API arguments.
 */
function uamswp_logo_manual_plugin_information(mixed $result, mixed $action, mixed $args): mixed
{
    // Leave every other screen, action and earlier answer alone.
    if ($result !== false || $action !== 'plugin_information' || ($_GET['page'] ?? null) !== 'tgmpa-install-plugins') {
        return $result;
    }

    $slug = is_object($args) ? ($args->slug ?? null) : null;

    $name = is_string($slug) ? (uamswp_logo_manual_plugins()[$slug] ?? null) : null;

    if ($name === null) {
        return $result;
    }

    return (object) ['name' => $name, 'slug' => $slug];
}

/**
 * Register the required plugins for this theme.
 *
 * In this example, we register five plugins:
 * - one included with the TGMPA library
 * - two from an external source, one from an arbitrary source, one from a GitHub repository
 * - two from the .org repo, where one demonstrates the use of the `is_callable` argument
 *
 * The variables passed to the `tgmpa()` function should be:
 * - an array of plugin arrays;
 * - optionally a configuration array.
 * If you are not changing anything in the configuration array, you can remove the array and remove the
 * variable from the function call: `tgmpa( $plugins );`.
 * In that case, the TGMPA default settings will be used.
 *
 * This function is hooked into `tgmpa_register`, which is fired on the WP `init` action on priority 10.
 */
function uamswp_logo_register_required_plugins(): void
{
    /*
     * Array of plugin arrays. Required keys are name and slug.
     * If the source is NOT from the .org repo, then source is also required.
     */
    $plugins = [

        // This is an example of how to include a plugin from an arbitrary external source in your theme.
        // array(
        // 	'name'         => 'TGM New Media Plugin', // The plugin name.
        // 	'slug'         => 'tgm-new-media-plugin', // The plugin slug (typically the folder name).
        // 	'source'       => 'https://s3.amazonaws.com/tgm/tgm-new-media-plugin.zip', // The plugin source.
        // 	'required'     => true, // If false, the plugin is only 'recommended' instead of required.
        // 	'external_url' => 'https://github.com/thomasgriffin/New-Media-Image-Uploader', // If set, overrides default API URL and points to an external URL.
        // ),

        // This is an example of how to include a plugin from a GitHub repository in your theme.
        // This presumes that the plugin code is based in the root of the GitHub repository
        // and not in a subdirectory ('/src') of the repository.
        // array(
        // 	'name'      => 'Adminbar Link Comments to Pending',
        // 	'slug'      => 'adminbar-link-comments-to-pending',
        // 	'source'    => 'https://github.com/jrfnl/WP-adminbar-comments-to-pending/archive/master.zip',
        // ),

        // This is an example of how to include a plugin from the WordPress Plugin Repository.
        // array(
        // 	'name'      => 'Meta Box',
        // 	'slug'      => 'meta-box',
        // 	'required'  => true,
        // ),

        // ACF
        [
            'name' => 'Advanced Custom Fields PRO', // The plugin name.
            'slug' => 'advanced-custom-fields-pro', // The plugin slug (typically the folder name).
            'required' => true, // If false, the plugin is only 'recommended' instead of required.
            'external_url' => 'https://www.advancedcustomfields.com/pro/', // Where to get it: installed by hand.
        ],
        [
            'name' => 'Advanced Custom Fields: Mask Field', // The plugin name.
            'slug' => 'acf-maskfield', // The plugin slug (typically the folder name).
            'required' => true, // If false, the plugin is only 'recommended' instead of required.
            'external_url' => 'https://github.com/UAMS-Web/UAMSWP-ACF-Maskfield', // Where to get it: installed by hand.
        ],

        [
            'name' => 'Advanced Custom Fields: Extended',
            'slug' => 'acf-extended',
            'required' => true,
        ],

    ];

    /*
     * Array of configuration settings. Amend each line as needed.
     *
     * TGMPA will start providing localized text strings soon. If you already have translations of our standard
     * strings available, please help us make TGMPA even better by giving us access to these translations or by
     * sending in a pull-request with .po file(s) with the translations.
     *
     * Only uncomment the strings in the config array if you want to customize the strings.
     */
    $config = [
        'id' => 'uamswp',                 // Unique ID for hashing notices for multiple instances of TGMPA.
        'default_path' => '',                      // Default absolute path to bundled plugins.
        'menu' => 'tgmpa-install-plugins', // Menu slug.
        'parent_slug' => 'plugins.php',            // Parent menu slug.
        'capability' => 'manage_options',    // Capability needed to view plugin install page, should be a capability associated with the parent menu used.
        'has_notices' => true,                    // Show admin notices or not.
        'dismissable' => true,                    // If false, a user cannot dismiss the nag message.
        'dismiss_msg' => '',                      // If 'dismissable' is false, this message will be output at top of nag.
        'is_automatic' => false,                   // Automatically activate plugins after installation or not.
        // Message to output right before the plugins table.
        'message' => '<p>'.__('This screen cannot install or update Advanced Custom Fields PRO or Advanced Custom Fields: Mask Field. Get <a href="https://www.advancedcustomfields.com/pro/">ACF PRO</a> and <a href="https://github.com/UAMS-Web/UAMSWP-ACF-Maskfield">Mask Field</a> (in a folder named acf-maskfield) and install them by hand, then activate them on the Plugins screen. ACF PRO updates there; update Mask Field by replacing its folder.', 'uamswp').'</p>',

        /*
        'strings'      => array(
            'page_title'                      => __( 'Install Required Plugins', 'uamswp' ),
            'menu_title'                      => __( 'Install Plugins', 'uamswp' ),
            /* translators: %s: plugin name. * /
            'installing'                      => __( 'Installing Plugin: %s', 'uamswp' ),
            /* translators: %s: plugin name. * /
            'updating'                        => __( 'Updating Plugin: %s', 'uamswp' ),
            'oops'                            => __( 'Something went wrong with the plugin API.', 'uamswp' ),
            'notice_can_install_required'     => _n_noop(
                /* translators: 1: plugin name(s). * /
                'This theme requires the following plugin: %1$s.',
                'This theme requires the following plugins: %1$s.',
                'uamswp'
            ),
            'notice_can_install_recommended'  => _n_noop(
                /* translators: 1: plugin name(s). * /
                'This theme recommends the following plugin: %1$s.',
                'This theme recommends the following plugins: %1$s.',
                'uamswp'
            ),
            'notice_ask_to_update'            => _n_noop(
                /* translators: 1: plugin name(s). * /
                'The following plugin needs to be updated to its latest version to ensure maximum compatibility with this theme: %1$s.',
                'The following plugins need to be updated to their latest version to ensure maximum compatibility with this theme: %1$s.',
                'uamswp'
            ),
            'notice_ask_to_update_maybe'      => _n_noop(
                /* translators: 1: plugin name(s). * /
                'There is an update available for: %1$s.',
                'There are updates available for the following plugins: %1$s.',
                'uamswp'
            ),
            'notice_can_activate_required'    => _n_noop(
                /* translators: 1: plugin name(s). * /
                'The following required plugin is currently inactive: %1$s.',
                'The following required plugins are currently inactive: %1$s.',
                'uamswp'
            ),
            'notice_can_activate_recommended' => _n_noop(
                /* translators: 1: plugin name(s). * /
                'The following recommended plugin is currently inactive: %1$s.',
                'The following recommended plugins are currently inactive: %1$s.',
                'uamswp'
            ),
            'install_link'                    => _n_noop(
                'Begin installing plugin',
                'Begin installing plugins',
                'uamswp'
            ),
            'update_link' 					  => _n_noop(
                'Begin updating plugin',
                'Begin updating plugins',
                'uamswp'
            ),
            'activate_link'                   => _n_noop(
                'Begin activating plugin',
                'Begin activating plugins',
                'uamswp'
            ),
            'return'                          => __( 'Return to Required Plugins Installer', 'uamswp' ),
            'plugin_activated'                => __( 'Plugin activated successfully.', 'uamswp' ),
            'activated_successfully'          => __( 'The following plugin was activated successfully:', 'uamswp' ),
            /* translators: 1: plugin name. * /
            'plugin_already_active'           => __( 'No action taken. Plugin %1$s was already active.', 'uamswp' ),
            /* translators: 1: plugin name. * /
            'plugin_needs_higher_version'     => __( 'Plugin not activated. A higher version of %s is needed for this theme. Please update the plugin.', 'uamswp' ),
            /* translators: 1: dashboard link. * /
            'complete'                        => __( 'All plugins installed and activated successfully. %1$s', 'uamswp' ),
            'dismiss'                         => __( 'Dismiss this notice', 'uamswp' ),
            'notice_cannot_install_activate'  => __( 'There are one or more required or recommended plugins to install, update or activate.', 'uamswp' ),
            'contact_admin'                   => __( 'Please contact the administrator of this site for help.', 'uamswp' ),

            'nag_type'                        => '', // Determines admin notice type - can only be one of the typical WP notice classes, such as 'updated', 'update-nag', 'notice-warning', 'notice-info' or 'error'. Some of which may not work as expected in older WP versions.
        ),
        */
    ];

    tgmpa($plugins, $config);
}
