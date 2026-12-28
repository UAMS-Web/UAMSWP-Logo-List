<?php

declare(strict_types=1);

namespace UamswpLogoList\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

use function Brain\Monkey\setUp;
use function Brain\Monkey\tearDown;

/**
 * Pin the success string TGMPA's bulk skin hands to WordPress.
 *
 * `Bulk_Upgrader_Skin::after()` formats it with the plugin title and nothing
 * else, so a second placeholder ends the result page in an ArgumentCountError.
 *
 * @command  vendor/bin/pest tests/Unit/TgmpaBulkSkinTest.php
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class TgmpaBulkSkinTest extends TestCase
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
            tearDown();
        } finally {
            parent::tearDown();
        }
    }

    /**
     * Name each branch of the skin's strings by what it is for.
     *
     * @return array<string, array{string, bool, string}>
     */
    public static function bulkActions(): array
    {
        return [
            'install' => ['install', false, 'ACF Extended installed successfully.'],
            'install and activate' => ['install', true, 'ACF Extended installed and activated successfully.'],
            'update' => ['update', false, 'ACF Extended updated successfully.'],
        ];
    }

    /**
     * Format the string the way WordPress does, with the title alone.
     */
    #[DataProvider('bulkActions')]
    public function test_the_success_string_takes_the_plugin_title_alone(string $type, bool $automatic, string $expected): void
    {
        // Supply WordPress' parent classes, then load the real TGMPA skin over them.
        require __DIR__.'/../Support/WordPressListTable.php';
        require __DIR__.'/../Support/WordPressBulkUpgrader.php';
        Functions\stubTranslationFunctions();
        Functions\stubEscapeFunctions();
        Functions\when('wp_parse_args')->alias(static fn (array $args, array $defaults): array => array_merge($defaults, $args));
        require dirname(__DIR__, 2).'/tgm/class-tgm-plugin-activation.php';

        $GLOBALS['tgmpa'] = new class
        {
            public string $menu = 'tgmpa-install-plugins';

            public bool $is_automatic = false;

            public static self $instance;

            public static function get_instance(): self
            {
                return self::$instance;
            }
        };
        $GLOBALS['tgmpa']::$instance = $GLOBALS['tgmpa'];
        $GLOBALS['tgmpa']->is_automatic = $automatic;
        $_GET['page'] = 'tgmpa-install-plugins';
        tgmpa_load_bulk_installer();

        $skin = new \TGMPA_Bulk_Installer_Skin(['install_type' => $type, 'names' => ['ACF Extended']]);
        $skin->upgrader = (object) ['strings' => []];
        $skin->add_strings();

        self::assertSame($expected, sprintf($skin->upgrader->strings['skin_update_successful'], 'ACF Extended'));
    }
}
