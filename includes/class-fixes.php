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

    /**
     * @return array<string, array{done: string, confirm: string}>
     */
    public static function definitions(): array
    {
        return [
            self::PERMALINKS => [
                'done' => __('Os links permanentes agora usam o nome do post.', 'plugnrank'),
                'confirm' => __('Mudar os links permanentes para Nome do post? Os endereços atuais dos posts vão mudar.', 'plugnrank'),
            ],
            self::POSTS_PAGE => [
                'done' => __('A página Blog foi definida como página de posts.', 'plugnrank'),
                'confirm' => __('Criar (ou reutilizar) a página Blog e usá-la como página de posts?', 'plugnrank'),
            ],
            self::SEARCH_VISIBILITY => [
                'done' => __('O blog agora está visível para mecanismos de busca.', 'plugnrank'),
                'confirm' => __('Permitir que mecanismos de busca indexem o blog?', 'plugnrank'),
            ],
        ];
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

        if (! array_key_exists($fix, self::definitions())) {
            wp_die(esc_html__('Correção desconhecida.', 'plugnrank'), '', [
                'response' => 400,
            ]);
        }

        if ($fix === self::PERMALINKS) {
            $this->usePostNamePermalinks();
        } elseif ($fix === self::POSTS_PAGE) {
            $this->assignPostsPage();
        } elseif ($fix === self::SEARCH_VISIBILITY) {
            update_option('blog_public', '1');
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
