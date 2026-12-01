<?php

declare(strict_types=1);

namespace PlugnRank;

if (! defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/class-options.php';
require_once __DIR__ . '/class-check-result.php';
require_once __DIR__ . '/class-api-result.php';
require_once __DIR__ . '/class-api-client.php';
require_once __DIR__ . '/class-diagnostics.php';
require_once __DIR__ . '/class-fixes.php';
require_once __DIR__ . '/class-admin-page.php';

final class Plugin
{
    public static function boot(): void
    {
        $adminPage = new AdminPage(new Diagnostics(new ApiClient));
        $fixes = new Fixes;

        add_action('admin_menu', [$adminPage, 'registerMenu']);
        add_action('admin_notices', [$adminPage, 'renderNotice']);
        add_action('admin_enqueue_scripts', [$adminPage, 'enqueueStyles']);
        $saveKeyAction = AdminPage::SAVE_KEY_ACTION;
        $refreshAction = AdminPage::REFRESH_ACTION;
        $fixAction = Fixes::ACTION;

        add_action("admin_post_{$saveKeyAction}", [$adminPage, 'handleSaveKey']);
        add_action("admin_post_{$refreshAction}", [$adminPage, 'handleRefresh']);
        add_action("admin_post_{$fixAction}", [$fixes, 'handle']);
    }
}
