<?php

declare(strict_types=1);

namespace PlugnRank;

if (! defined('ABSPATH')) {
    exit;
}

use WP_Post;
use WP_Rewrite;

/**
 * @see Tests\FixesTest
 */
final class Fixes
{
    public const ACTION = 'plugnrank_fix';

    public const PERMALINKS = 'permalinks';

    public const POSTS_PAGE = 'posts_page';

    public const SEARCH_VISIBILITY = 'search_visibility';

    private const POSTS_PAGE_SLUG = 'blog';

    public static function nonceAction(string $fix): string
    {
        $action = self::ACTION;

        return "{$action}_{$fix}";
    }

    public function handle(): void
    {
        $fix = isset($_POST['fix']) && is_string($_POST['fix']) ? sanitize_key(wp_unslash($_POST['fix'])) : '';

        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('Você não tem permissão para alterar estas configurações.', 'plugnrank'), '', [
                'response' => 403,
            ]);
        }

        check_admin_referer(self::nonceAction($fix));

        if ($fix === self::PERMALINKS) {
            $this->usePostNamePermalinks();
        } elseif ($fix === self::POSTS_PAGE) {
            $this->assignPostsPage();
        } elseif ($fix === self::SEARCH_VISIBILITY) {
            update_option('blog_public', '1');
        } else {
            wp_die(esc_html__('Correção desconhecida.', 'plugnrank'), '', [
                'response' => 400,
            ]);
        }

        Diagnostics::forget();

        wp_safe_redirect(add_query_arg([
            'page' => AdminPage::SLUG,
            'plugnrank_fixed' => $fix,
        ], admin_url('admin.php')));
        exit;
    }

    private function usePostNamePermalinks(): void
    {
        global $wp_rewrite;

        if (! $wp_rewrite instanceof WP_Rewrite) {
            return;
        }

        $wp_rewrite->set_permalink_structure('/%postname%/');
        flush_rewrite_rules();
    }

    private function assignPostsPage(): void
    {
        $existingPage = get_page_by_path(self::POSTS_PAGE_SLUG);
        $frontPageId = Options::integer('page_on_front');

        $postsPageId = $existingPage instanceof WP_Post && $existingPage->post_status === 'publish' && $existingPage->ID !== $frontPageId
            ? $existingPage->ID
            : wp_insert_post([
                'post_type' => 'page',
                'post_status' => 'publish',
                'post_title' => __('Blog', 'plugnrank'),
                'post_name' => self::POSTS_PAGE_SLUG,
            ], true);

        if (is_wp_error($postsPageId)) {
            wp_die(esc_html($postsPageId->get_error_message()));
        }

        update_option('page_for_posts', $postsPageId);
    }
}
