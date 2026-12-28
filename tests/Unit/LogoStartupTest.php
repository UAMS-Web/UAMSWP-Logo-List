<?php

declare(strict_types=1);

namespace UamswpLogoList\Tests\Unit;

use Brain\Monkey\Filters;
use Mockery;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

use function Brain\Monkey\Functions\expect;
use function Brain\Monkey\Functions\when;
use function Brain\Monkey\setUp;
use function Brain\Monkey\tearDown;
use function UAMS\Logo_List\bootstrap;

/**
 * Pin file-load behavior without leaking plugin constants between tests.
 *
 * @command  vendor/bin/pest tests/Unit/LogoStartupTest.php
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class LogoStartupTest extends TestCase
{
    /**
     * Start a clean WordPress function boundary for each isolated process.
     */
    protected function setUp(): void
    {
        parent::setUp();
        setUp();
    }

    /**
     * Verify boundary expectations before releasing the isolated process.
     */
    protected function tearDown(): void
    {
        try {
            $this->addToAssertionCount(Mockery::getContainer()->mockery_getExpectationCount());
            tearDown();
        } finally {
            parent::tearDown();
        }
    }

    /**
     * Keep direct access from executing any WordPress-dependent initialization.
     */
    public function test_direct_access_exits_before_wordpress_initialization(): void
    {
        // Keep Composer's mutation override but omit the WordPress test bootstrap.
        $root = dirname(__DIR__, 2);
        $code = 'require '.var_export($root.'/vendor/autoload.php', true).';'
            .'require '.var_export($root.'/uamswp-logo-list.php', true).';'
            .'echo "Initialization continued";';
        $process = new Process([PHP_BINARY, '-r', $code], timeout: 15);
        $process->run();

        // A fatal error is not equivalent to the deliberate, silent early exit.
        self::assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        self::assertSame('', $process->getOutput());
        self::assertSame('', $process->getErrorOutput());
    }

    /**
     * Load metadata and registrations from the real root, then dispatch startup.
     */
    public function test_loading_the_root_initializes_metadata_dependencies_and_the_loader(): void
    {
        // Provide only TGMPA's parent class, not a fake implementation of TGMPA.
        require __DIR__.'/../Support/WordPressListTable.php';
        $root = dirname(__DIR__, 2);
        when('plugin_dir_path')->justReturn($root.'/');
        when('plugin_dir_url')->justReturn('https://example.test/logo-list/');
        expect('get_file_data')->once()->with(realpath($root.'/uamswp-logo-list.php'), ['version' => 'Version'])
            ->andReturn(['version' => '7.3.9']);

        // Include the actual entry point, including its dependency configuration.
        require $root.'/uamswp-logo-list.php';
        self::assertSame($root.'/', UAMS_LOGO_PATH);
        self::assertSame('https://example.test/logo-list/', UAMS_LOGO_ROOT_URL);
        self::assertSame('7.3.9', UAMS_LOGO_VERSION);
        self::assertSame(10, has_action('tgmpa_register', 'uamswp_logo_register_required_plugins'));
        self::assertSame(10, has_action('plugins_loaded', 'UAMS\\Logo_List\\bootstrap'));

        // Exercise the registered loader; real hook dispatch is integration-tested.
        bootstrap();
        self::assertSame(0, has_action('init', 'logo_list_items_cpt'));
        self::assertSame(0, has_action('init', 'create_logo_list_category'));
        self::assertSame(0, has_action('init', 'create_logo_list_label_tag'));
        self::assertSame(10, has_action('init', 'uamswp_logo_list_role_caps'));
        self::assertSame(10, has_action('admin_menu', 'remove_logo_taxonomy_meta'));
        self::assertSame(10, has_action('wp_enqueue_scripts', 'logo_script_register'));
        self::assertSame(10, has_filter('acf/settings/load_json', 'uamswp_logo_json_load_point'));
        self::assertSame(10, has_filter('acf/fields/wysiwyg/toolbars', 'uamswp_logo_toolbars'));
        self::assertSame(10, has_action('acf/init', 'uams_logo_register_blocks'));
    }

    /**
     * Keep the complete first-party dependency configuration in the population.
     */
    public function test_required_plugins_supply_the_complete_tgmpa_configuration(): void
    {
        // Keep TGMPA outside the mutation population while observing its boundary.
        require __DIR__.'/../Support/WordPressListTable.php';
        $root = dirname(__DIR__, 2);
        expect('tgmpa')->once()->with([
            [
                'name' => 'Advanced Custom Fields PRO',
                'slug' => 'advanced-custom-fields-pro',
                'required' => true,
                'external_url' => 'https://www.advancedcustomfields.com/pro/',
            ],
            [
                'name' => 'Advanced Custom Fields: Mask Field',
                'slug' => 'acf-maskfield',
                'required' => true,
                'external_url' => 'https://github.com/UAMS-Web/UAMSWP-ACF-Maskfield',
            ],
            [
                'name' => 'Advanced Custom Fields: Extended',
                'slug' => 'acf-extended',
                'required' => true,
            ],
        ], [
            'id' => 'uamswp',
            'default_path' => '',
            'menu' => 'tgmpa-install-plugins',
            'parent_slug' => 'plugins.php',
            'capability' => 'manage_options',
            'has_notices' => true,
            'dismissable' => true,
            'dismiss_msg' => '',
            'is_automatic' => false,
            'message' => '<p>This screen cannot install or update Advanced Custom Fields PRO or Advanced Custom Fields: Mask Field. Get <a href="https://www.advancedcustomfields.com/pro/">ACF PRO</a> and <a href="https://github.com/UAMS-Web/UAMSWP-ACF-Maskfield">Mask Field</a> (in a folder named acf-maskfield) and install them by hand, then activate them on the Plugins screen. ACF PRO updates there; update Mask Field by replacing its folder.</p>',
        ]);
        when('__')->returnArg();

        // Run the configuration callback without installing any declared package.
        require $root.'/required-plugins.php';
        self::assertSame(10, has_action('tgmpa_register', 'uamswp_logo_register_required_plugins'));
        uamswp_logo_register_required_plugins();
    }

    /**
     * Offer no install or update link for a plugin that has no download source.
     */
    public function test_hand_installed_plugins_have_no_install_or_update_link(): void
    {
        $this->loadRequiredPlugins();
        self::assertSame(10, has_filter('tgmpa_plugin_action_links', 'uamswp_logo_remove_manual_plugin_links'));
        self::assertSame(10, has_filter('tgmpa_network_admin_plugin_action_links', 'uamswp_logo_remove_manual_plugin_links'));
        $links = ['install' => 'i', 'update' => 'u', 'activate' => 'a'];

        foreach (['advanced-custom-fields-pro', 'acf-maskfield'] as $slug) {
            self::assertSame(['activate' => 'a'], uamswp_logo_remove_manual_plugin_links($links, $slug));
        }

        self::assertSame($links, uamswp_logo_remove_manual_plugin_links($links, 'acf-extended'));
    }

    /**
     * Answer the installer's lookup only on its screen, and only when unanswered.
     */
    public function test_hand_installed_plugins_answer_the_installer_lookup(): void
    {
        $this->loadRequiredPlugins();
        self::assertSame(20, has_filter('plugins_api', 'uamswp_logo_manual_plugin_information'));
        $args = (object) ['slug' => 'acf-maskfield'];
        $_GET['page'] = 'tgmpa-install-plugins';

        foreach (['advanced-custom-fields-pro', 'acf-maskfield'] as $slug) {
            $answer = uamswp_logo_manual_plugin_information(false, 'plugin_information', (object) ['slug' => $slug]);
            self::assertSame($slug, $answer->slug);
            self::assertSame(uamswp_logo_manual_plugins()[$slug], $answer->name);
        }

        $earlier = (object) ['download_link' => 'https://example.test/plugin.zip'];
        self::assertSame($earlier, uamswp_logo_manual_plugin_information($earlier, 'plugin_information', $args));
        self::assertFalse(uamswp_logo_manual_plugin_information(false, 'query_plugins', $args));
        self::assertFalse(uamswp_logo_manual_plugin_information(false, 'plugin_information', (object) ['slug' => 'acf-extended']));
        self::assertFalse(uamswp_logo_manual_plugin_information(false, 'plugin_information', (object) []));
        self::assertFalse(uamswp_logo_manual_plugin_information(false, 'plugin_information', ['slug' => 'acf-maskfield']));

        $_GET['page'] = 'plugins';
        self::assertFalse(uamswp_logo_manual_plugin_information(false, 'plugin_information', $args));
        unset($_GET['page']);
        self::assertFalse(uamswp_logo_manual_plugin_information(false, 'plugin_information', $args));
    }

    /**
     * Pin how many arguments WordPress passes to each filter.
     */
    public function test_filters_register_with_the_arguments_they_read(): void
    {
        $links = 'uamswp_logo_remove_manual_plugin_links';
        Filters\expectAdded('tgmpa_plugin_action_links')->once()->with($links, 10, 2);
        Filters\expectAdded('tgmpa_network_admin_plugin_action_links')->once()->with($links, 10, 2);
        Filters\expectAdded('plugins_api')->once()->with('uamswp_logo_manual_plugin_information', 20, 3);

        $this->loadRequiredPlugins();
    }

    /**
     * Label the Source column for those plugins and no other row.
     */
    public function test_hand_installed_plugins_are_labeled_in_the_source_column(): void
    {
        $this->loadRequiredPlugins();
        self::assertSame(10, has_filter('tgmpa_table_data_item', 'uamswp_logo_label_manual_plugin_source'));
        when('esc_html__')->returnArg();

        foreach (['advanced-custom-fields-pro', 'acf-maskfield'] as $slug) {
            $item = uamswp_logo_label_manual_plugin_source(['slug' => $slug, 'source' => 'WordPress Repository']);
            self::assertSame(['slug' => $slug, 'source' => 'Installed by hand'], $item);
        }

        $other = ['slug' => 'acf-extended', 'source' => 'WordPress Repository'];
        self::assertSame($other, uamswp_logo_label_manual_plugin_source($other));
        self::assertSame(['source' => 'x'], uamswp_logo_label_manual_plugin_source(['source' => 'x']));
    }

    /**
     * Drop hand-installed plugins from bulk installs and updates only.
     */
    public function test_hand_installed_plugins_leave_bulk_installs_and_updates(): void
    {
        $this->loadRequiredPlugins();
        self::assertSame(10, has_action('admin_init', 'uamswp_logo_drop_manual_plugins_from_bulk_actions'));
        $all = ['advanced-custom-fields-pro', 'acf-extended', 'acf-maskfield'];
        $run = function (string $page, array $post) use ($all): mixed {
            $_GET['page'] = $page;
            $_POST = $post + ['plugin' => $all];
            uamswp_logo_drop_manual_plugins_from_bulk_actions();

            return $_POST['plugin'];
        };

        self::assertSame(['acf-extended'], $run('tgmpa-install-plugins', ['action' => 'tgmpa-bulk-install']));
        self::assertSame(['acf-extended'], $run('tgmpa-install-plugins', ['action' => 'tgmpa-bulk-update']));
        self::assertSame($all, $run('tgmpa-install-plugins', ['action' => 'tgmpa-bulk-activate', 'action2' => 'tgmpa-bulk-install']));
        self::assertSame($all, $run('tgmpa-install-plugins', ['action' => 'tgmpa-bulk-activate']));
        self::assertSame($all, $run('tgmpa-install-plugins', []));
        self::assertSame($all, $run('plugins', ['action' => 'tgmpa-bulk-install']));
        self::assertSame('acf-maskfield', $run('tgmpa-install-plugins', ['action' => 'tgmpa-bulk-install', 'plugin' => 'acf-maskfield']));
        self::assertSame([''], $run('tgmpa-install-plugins', ['action' => 'tgmpa-bulk-install', 'plugin' => ['acf-maskfield']]));

        $_POST = ['action' => 'tgmpa-bulk-install'];
        uamswp_logo_drop_manual_plugins_from_bulk_actions();
        self::assertArrayNotHasKey('plugin', $_POST);
    }

    /**
     * Load the dependency configuration with only TGMPA's parent class supplied.
     */
    private function loadRequiredPlugins(): void
    {
        require __DIR__.'/../Support/WordPressListTable.php';
        require dirname(__DIR__, 2).'/required-plugins.php';
    }
}
