<?php

declare(strict_types=1);

namespace PlugnRank;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * @see Tests\AdminPageTest
 */
final class AdminPage
{
    public const SLUG = 'plugnrank';

    public const SAVE_KEY_ACTION = 'plugnrank_save_key';

    public const REFRESH_ACTION = 'plugnrank_refresh';

    private const NOTICE_SCREENS = ['dashboard', 'plugins'];

    private Diagnostics $diagnostics;

    public function __construct(Diagnostics $diagnostics)
    {
        $this->diagnostics = $diagnostics;
    }

    public function registerMenu(): void
    {
        add_menu_page(
            __('PlugnRank', 'plugnrank'),
            __('PlugnRank', 'plugnrank'),
            'manage_options',
            self::SLUG,
            [$this, 'render'],
            'dashicons-chart-line'
        );
    }

    public function enqueueStyles(string $hookSuffix): void
    {
        $slug = self::SLUG;

        if ($hookSuffix !== "toplevel_page_{$slug}") {
            return;
        }

        wp_enqueue_style('plugnrank-admin', plugins_url('assets/admin.css', PLUGIN_FILE), [], VERSION);
    }

    public function handleSaveKey(): void
    {
        $this->authorize();
        check_admin_referer(self::SAVE_KEY_ACTION);

        $siteKey = isset($_POST['plugnrank_site_key']) && is_string($_POST['plugnrank_site_key'])
            ? sanitize_text_field(wp_unslash($_POST['plugnrank_site_key']))
            : '';

        update_option(ApiClient::KEY_OPTION, $siteKey, false);
        Diagnostics::forget();

        $this->redirectToPage([
            'plugnrank_saved' => '1',
        ]);
    }

    public function handleRefresh(): void
    {
        $this->authorize();
        check_admin_referer(self::REFRESH_ACTION);

        Diagnostics::forget();

        $this->redirectToPage();
    }

    public function renderNotice(): void
    {
        $screen = get_current_screen();

        if ($screen === null || ! in_array($screen->id, self::NOTICE_SCREENS, true) || ! current_user_can('manage_options')) {
            return;
        }

        if (ApiClient::siteKey() === '') {
            $this->printNoticeWithDetailsLink('warning', __('Cole a chave do PlugnRank para verificar se o blog está pronto para receber os artigos.', 'plugnrank'));

            return;
        }

        if (Diagnostics::lastVerdict() === Diagnostics::DISCONNECTED) {
            $this->printNoticeWithDetailsLink('error', __('O PlugnRank encontrou problemas que impedem a publicação dos artigos.', 'plugnrank'));
        }
    }

    public function render(): void
    {
        $this->authorize();

        $results = $this->diagnostics->run();
        $verdict = Diagnostics::verdict($results);
        $failed = array_merge($this->withSeverity($results, CheckResult::ERROR), $this->withSeverity($results, CheckResult::WARNING));
        $passed = $this->withSeverity($results, CheckResult::OK);
        ?>
        <div class="wrap plugnrank">
            <h1><?php esc_html_e('PlugnRank', 'plugnrank'); ?></h1>

            <?php $this->renderFeedback(); ?>

            <div class="plugnrank-verdict plugnrank-verdict--<?php echo esc_attr($verdict); ?>">
                <h2><?php echo esc_html($this->verdictTitle($verdict)); ?></h2>
                <p><?php echo esc_html($this->verdictDescription($verdict, count($failed))); ?></p>
                <a class="button" href="<?php echo esc_url(wp_nonce_url(add_query_arg('action', self::REFRESH_ACTION, admin_url('admin-post.php')), self::REFRESH_ACTION)); ?>">
                    <?php esc_html_e('Verificar novamente', 'plugnrank'); ?>
                </a>
            </div>

            <?php foreach ($failed as $result) { ?>
                <?php $this->renderIssue($result); ?>
            <?php } ?>

            <?php if ($passed !== []) { ?>
                <details class="plugnrank-passed">
                    <summary>
                        <?php
                        /* translators: %d: number of checks that passed. */
                        echo esc_html(sprintf(_n('%d item está certo', '%d itens estão certos', count($passed), 'plugnrank'), count($passed)));
                ?>
                    </summary>
                    <ul>
                        <?php foreach ($passed as $result) { ?>
                            <li>
                                <span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
                                <?php echo esc_html($result->title); ?>
                                <?php if ($result->explanation !== '') { ?>
                                    <span class="description"><?php echo esc_html($result->explanation); ?></span>
                                <?php } ?>
                            </li>
                        <?php } ?>
                    </ul>
                </details>
            <?php } ?>

            <div class="plugnrank-card">
                <h2><?php esc_html_e('Chave do PlugnRank', 'plugnrank'); ?></h2>
                <p><?php esc_html_e('Gere a chave no PlugnRank, na aba Geral do site, linha Plugin do WordPress. A chave só permite que este plugin leia o status da conexão. Ela não altera nada no PlugnRank.', 'plugnrank'); ?></p>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="<?php echo esc_attr(self::SAVE_KEY_ACTION); ?>">
                    <?php wp_nonce_field(self::SAVE_KEY_ACTION); ?>
                    <label class="screen-reader-text" for="plugnrank-site-key"><?php esc_html_e('Chave do PlugnRank', 'plugnrank'); ?></label>
                    <input
                        id="plugnrank-site-key"
                        class="regular-text code"
                        type="password"
                        name="plugnrank_site_key"
                        value="<?php echo esc_attr(ApiClient::siteKey()); ?>"
                        autocomplete="off"
                        placeholder="pnr_..."
                    >
                    <?php submit_button(__('Salvar chave', 'plugnrank'), 'primary', 'submit', false); ?>
                </form>
            </div>
        </div>
        <?php
    }

    /**
     * @param  list<CheckResult>  $results
     * @return list<CheckResult>
     */
    private function withSeverity(array $results, string $severity): array
    {
        return array_values(array_filter($results, static fn (CheckResult $result): bool => $result->severity === $severity));
    }

    private function renderIssue(CheckResult $result): void
    {
        ?>
        <div class="plugnrank-issue plugnrank-issue--<?php echo esc_attr($result->severity); ?>">
            <h3>
                <span class="plugnrank-badge"><?php echo esc_html($result->severity === CheckResult::ERROR ? __('Erro', 'plugnrank') : __('Aviso', 'plugnrank')); ?></span>
                <?php echo esc_html($result->title); ?>
            </h3>
            <p><?php echo esc_html($result->explanation); ?></p>

            <?php if ($result->steps !== []) { ?>
                <p><strong><?php esc_html_e('Como corrigir:', 'plugnrank'); ?></strong></p>
                <ol>
                    <?php foreach ($result->steps as $step) { ?>
                        <li><?php echo esc_html($step); ?></li>
                    <?php } ?>
                </ol>
            <?php } ?>

            <div class="plugnrank-actions">
                <?php if ($result->fixAction !== null) { ?>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return window.confirm(<?php echo esc_attr((string) wp_json_encode($this->fixConfirmation($result->fixAction), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)); ?>);">
                        <input type="hidden" name="action" value="<?php echo esc_attr(Fixes::ACTION); ?>">
                        <input type="hidden" name="fix" value="<?php echo esc_attr($result->fixAction); ?>">
                        <?php wp_nonce_field(Fixes::nonceAction($result->fixAction)); ?>
                        <?php submit_button(__('Corrigir automaticamente', 'plugnrank'), 'primary', 'submit', false); ?>
                    </form>
                <?php } ?>

                <?php if ($result->adminUrl !== null) { ?>
                    <a class="button" href="<?php echo esc_url($result->adminUrl); ?>"><?php esc_html_e('Abrir configuração', 'plugnrank'); ?></a>
                <?php } ?>
            </div>
        </div>
        <?php
    }

    private function renderFeedback(): void
    {
        $fixMessages = [
            Fixes::PERMALINKS => __('Os links permanentes agora usam o nome do post.', 'plugnrank'),
            Fixes::POSTS_PAGE => __('A página Blog foi definida como página de posts.', 'plugnrank'),
            Fixes::SEARCH_VISIBILITY => __('O blog agora está visível para mecanismos de busca.', 'plugnrank'),
        ];
        $fixed = isset($_GET['plugnrank_fixed']) && is_string($_GET['plugnrank_fixed']) ? sanitize_key(wp_unslash($_GET['plugnrank_fixed'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag set by our own redirect after a nonce-checked action.

        if (isset($fixMessages[$fixed])) {
            $this->printNotice('success', $fixMessages[$fixed]);
        }

        if (isset($_GET['plugnrank_saved'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag set by our own redirect after a nonce-checked action.
            $this->printNotice('success', __('Chave salva.', 'plugnrank'));
        }
    }

    private function fixConfirmation(string $fix): string
    {
        $confirmations = [
            Fixes::PERMALINKS => __('Mudar os links permanentes para Nome do post? Os endereços atuais dos posts vão mudar.', 'plugnrank'),
            Fixes::POSTS_PAGE => __('Criar (ou reutilizar) a página Blog e usá-la como página de posts?', 'plugnrank'),
            Fixes::SEARCH_VISIBILITY => __('Permitir que mecanismos de busca indexem o blog?', 'plugnrank'),
        ];

        return $confirmations[$fix] ?? '';
    }

    private function verdictTitle(string $verdict): string
    {
        if ($verdict === Diagnostics::CONNECTED) {
            return __('Conectado ao PlugnRank', 'plugnrank');
        }

        if ($verdict === Diagnostics::CONNECTED_WITH_WARNINGS) {
            return __('Conectado, com avisos', 'plugnrank');
        }

        return __('Não conectado', 'plugnrank');
    }

    private function verdictDescription(string $verdict, int $issueCount): string
    {
        if ($verdict === Diagnostics::CONNECTED) {
            return __('Está tudo certo para o PlugnRank publicar neste blog.', 'plugnrank');
        }

        return sprintf(
            /* translators: %d: number of problems found. */
            _n('Encontramos %d item para corrigir. Siga os passos abaixo.', 'Encontramos %d itens para corrigir. Siga os passos abaixo.', $issueCount, 'plugnrank'),
            $issueCount
        );
    }

    private function printNotice(string $type, string $message): void
    {
        printf(
            '<div class="notice notice-%1$s"><p>%2$s</p></div>',
            esc_attr($type),
            esc_html($message)
        );
    }

    private function printNoticeWithDetailsLink(string $type, string $message): void
    {
        printf(
            '<div class="notice notice-%1$s is-dismissible"><p><strong>%2$s</strong> %3$s <a href="%4$s">%5$s</a></p></div>',
            esc_attr($type),
            esc_html__('PlugnRank:', 'plugnrank'),
            esc_html($message),
            esc_url(add_query_arg('page', self::SLUG, admin_url('admin.php'))),
            esc_html__('Ver detalhes', 'plugnrank')
        );
    }

    private function authorize(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('Você não tem permissão para acessar esta página.', 'plugnrank'), '', [
                'response' => 403,
            ]);
        }
    }

    /**
     * @param  array<string, string>  $arguments
     */
    private function redirectToPage(array $arguments = []): void
    {
        wp_safe_redirect(add_query_arg(array_merge([
            'page' => self::SLUG,
        ], $arguments), admin_url('admin.php')));
        exit;
    }
}
