<?php

declare(strict_types=1);

namespace PlugnRank;

if (! defined('ABSPATH')) {
    exit;
}

use WP_Application_Passwords;
use WP_User;

/**
 * @see Tests\DiagnosticsTest
 */
final class Diagnostics
{
    public const PLUGNRANK_APP_ID = 'd6870d74-f85c-5fbd-a263-d4eb63fb2a10';

    public const VERDICT_OPTION = 'plugnrank_last_verdict';

    public const CONNECTED = 'connected';

    public const CONNECTED_WITH_WARNINGS = 'connected_with_warnings';

    public const DISCONNECTED = 'disconnected';

    private ApiClient $apiClient;

    public function __construct(ApiClient $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    public static function forget(): void
    {
        delete_transient(ApiClient::STATUS_CACHE_KEY);
    }

    public static function lastVerdict(): string
    {
        return Options::string(self::VERDICT_OPTION);
    }

    /**
     * @param  list<CheckResult>  $results
     */
    public static function verdict(array $results): string
    {
        $severities = array_map(static fn (CheckResult $result): string => $result->severity, $results);

        if (in_array(CheckResult::ERROR, $severities, true)) {
            return self::DISCONNECTED;
        }

        if (in_array(CheckResult::WARNING, $severities, true)) {
            return self::CONNECTED_WITH_WARNINGS;
        }

        return self::CONNECTED;
    }

    /**
     * @return list<CheckResult>
     */
    public function run(bool $refresh = false): array
    {
        $status = $this->apiClient->fetchStatus($refresh);
        $results = array_merge($this->plugnRankChecks($status), $this->wordPressChecks($status));

        update_option(self::VERDICT_OPTION, self::verdict($results), false);

        return $results;
    }

    /**
     * @return list<CheckResult>
     */
    private function plugnRankChecks(ApiResult $status): array
    {
        if ($status->state() === ApiResult::MISSING_KEY) {
            return [$this->missingKeyCheck()];
        }

        if (! $status->isConnected()) {
            return [$this->apiFailureCheck($status)];
        }

        $results = [
            CheckResult::passed(
                'api',
                /* translators: %s: site name on PlugnRank. */
                sprintf(__('Plugin ligado ao site "%s" no PlugnRank', 'plugnrank'), $status->siteName())
            ),
        ];

        $connection = $status->connection();

        if ($connection === null) {
            $results[] = CheckResult::error(
                'connection_exists',
                __('O WordPress ainda não foi conectado no PlugnRank', 'plugnrank'),
                __('Sem essa conexão o PlugnRank não consegue publicar artigos neste blog.', 'plugnrank'),
                [
                    __('No PlugnRank, abra o site e vá na aba Geral.', 'plugnrank'),
                    __('Em Integração CMS, clique em Conectar WordPress e informe o endereço deste blog.', 'plugnrank'),
                    __('Faça login no WordPress quando for pedido e aprove a conexão.', 'plugnrank'),
                ]
            );

            return $results;
        }

        $results[] = $this->connectionUrlCheck($connection['base_url']);
        $results[] = $this->connectionValidationCheck($connection);

        $publishFailure = $this->publishFailureCheck($status);

        if ($publishFailure instanceof CheckResult) {
            $results[] = $publishFailure;
        }

        $seoPluginCheck = $this->seoPluginCheck($status);

        if ($seoPluginCheck instanceof CheckResult) {
            $results[] = $seoPluginCheck;
        }

        return $results;
    }

    /**
     * @return list<CheckResult>
     */
    private function wordPressChecks(ApiResult $status): array
    {
        $connection = $status->connection();
        $connectionUsername = $connection === null ? null : $connection['username'];

        $results = [
            $this->httpsCheck(),
            $this->applicationPasswordsCheck(),
            $this->plugnRankApplicationPasswordCheck($connectionUsername),
        ];

        $connectionUser = $this->findUser($connectionUsername);

        if ($connectionUser instanceof WP_User) {
            $results[] = $this->publisherCapabilitiesCheck($connectionUser);
        }

        return array_merge($results, [
            $this->restApiCheck(),
            $this->permalinksCheck(),
            $this->postsPageCheck(),
            $this->searchVisibilityCheck(),
        ]);
    }

    private function missingKeyCheck(): CheckResult
    {
        return CheckResult::error(
            'plugin_key',
            __('Falta a chave do PlugnRank', 'plugnrank'),
            __('O plugin precisa da chave do site para consultar o status da conexão no PlugnRank. A chave só permite leitura.', 'plugnrank'),
            [
                __('Crie o site no PlugnRank, se ainda não existir.', 'plugnrank'),
                __('No PlugnRank, abra o site, vá na aba Geral e clique em Gerar chave na linha Plugin do WordPress.', 'plugnrank'),
                __('Se a linha Plugin do WordPress não aparecer, peça ao suporte do PlugnRank para liberar o plugin para o site.', 'plugnrank'),
                __('Copie a chave, cole no campo abaixo e clique em Salvar chave.', 'plugnrank'),
            ]
        );
    }

    private function apiFailureCheck(ApiResult $status): CheckResult
    {
        $state = $status->state();

        if ($state === ApiResult::INVALID_KEY) {
            return CheckResult::error(
                'api',
                __('A chave do PlugnRank não é válida', 'plugnrank'),
                __('O PlugnRank recusou a chave salva. Ela pode ter sido gerada de novo ou o site pode ter sido excluído.', 'plugnrank'),
                [
                    __('No PlugnRank, abra o site, vá na aba Geral e clique em Gerar nova chave.', 'plugnrank'),
                    __('Cole a nova chave no campo abaixo e salve.', 'plugnrank'),
                ]
            );
        }

        if ($state === ApiResult::NOT_ENABLED) {
            return CheckResult::error(
                'api',
                __('O plugin ainda não está liberado para este site no PlugnRank', 'plugnrank'),
                __('A chave é válida, mas o PlugnRank ainda não liberou o plugin do WordPress para este site.', 'plugnrank'),
                [
                    __('Fale com o suporte do PlugnRank e peça a liberação do plugin do WordPress para este site.', 'plugnrank'),
                    __('Depois, clique em Verificar novamente.', 'plugnrank'),
                ]
            );
        }

        if ($state === ApiResult::UNREACHABLE) {
            return CheckResult::error(
                'api',
                __('Não foi possível falar com o PlugnRank', 'plugnrank'),
                $this->withTechnicalDetail(
                    __('O servidor deste WordPress não conseguiu acessar o PlugnRank. A hospedagem ou um firewall pode estar bloqueando conexões de saída.', 'plugnrank'),
                    $status->errorMessage()
                ),
                [
                    __('Clique em Verificar novamente em alguns minutos.', 'plugnrank'),
                    __('Se continuar, peça à hospedagem para liberar conexões HTTPS de saída para app.plugnrank.com.', 'plugnrank'),
                ]
            );
        }

        return CheckResult::error(
            'api',
            __('O PlugnRank respondeu de forma inesperada', 'plugnrank'),
            __('A resposta do PlugnRank não pôde ser lida. Pode ser uma instabilidade temporária ou um proxy alterando a resposta.', 'plugnrank'),
            [
                __('Clique em Verificar novamente em alguns minutos.', 'plugnrank'),
                __('Se continuar, fale com o suporte do PlugnRank.', 'plugnrank'),
            ]
        );
    }

    private function withTechnicalDetail(string $explanation, ?string $detail): string
    {
        if ($detail === null) {
            return $explanation;
        }

        /* translators: %s: technical error message from the connection to PlugnRank. */
        $technicalDetail = sprintf(__('Detalhe técnico: %s', 'plugnrank'), $detail);

        return $explanation . ' ' . $technicalDetail;
    }

    private function connectionUrlCheck(string $connectionUrl): CheckResult
    {
        $siteUrl = home_url();

        if ($this->origin($connectionUrl) === $this->origin($siteUrl)) {
            return CheckResult::passed('connection_url', __('O PlugnRank usa o endereço deste blog', 'plugnrank'));
        }

        return CheckResult::error(
            'connection_url',
            __('O PlugnRank está conectado a outro endereço', 'plugnrank'),
            sprintf(
                /* translators: 1: address saved on PlugnRank, 2: this site's address. */
                __('O PlugnRank publica em %1$s, mas este blog está em %2$s. Diferenças de www, http ou https também contam.', 'plugnrank'),
                $connectionUrl,
                $siteUrl
            ),
            [
                __('No PlugnRank, abra o site e vá na aba Geral.', 'plugnrank'),
                /* translators: %s: this site's address. */
                sprintf(__('Clique em Reconectar WordPress e use o endereço %s.', 'plugnrank'), $siteUrl),
            ]
        );
    }

    /**
     * @param  array{base_url: string, username: string|null, is_active: bool, last_validated_at: string|null, last_validation_error: string|null}  $connection
     */
    private function connectionValidationCheck(array $connection): CheckResult
    {
        $reconnectSteps = [
            __('Corrija os outros erros desta lista.', 'plugnrank'),
            __('No PlugnRank, abra o site, vá na aba Geral e clique em Reconectar WordPress.', 'plugnrank'),
        ];

        if ($connection['last_validation_error'] !== null) {
            return CheckResult::error(
                'connection_validation',
                __('O PlugnRank não conseguiu validar a conexão', 'plugnrank'),
                $connection['last_validation_error'],
                $reconnectSteps
            );
        }

        if (! $connection['is_active']) {
            return CheckResult::error(
                'connection_validation',
                __('A conexão com o WordPress está desativada no PlugnRank', 'plugnrank'),
                __('O PlugnRank só publica por uma conexão ativa, então nenhum artigo será publicado neste blog.', 'plugnrank'),
                $reconnectSteps
            );
        }

        if ($connection['last_validated_at'] === null) {
            return CheckResult::warning(
                'connection_validation',
                __('A conexão ainda não foi validada pelo PlugnRank', 'plugnrank'),
                __('O PlugnRank ainda não confirmou que consegue publicar neste blog.', 'plugnrank'),
                $reconnectSteps
            );
        }

        return CheckResult::passed(
            'connection_validation',
            __('Conexão validada pelo PlugnRank', 'plugnrank'),
            /* translators: %s: date and time of the last validation. */
            sprintf(__('Última validação em %s.', 'plugnrank'), $this->formatDate((int) strtotime($connection['last_validated_at'])))
        );
    }

    private function publishFailureCheck(ApiResult $status): ?CheckResult
    {
        $latestAttempt = $status->latestPublishAttempt();

        if ($latestAttempt === null || $latestAttempt['status'] !== 'failed') {
            return null;
        }

        return CheckResult::warning(
            'recent_publish_failures',
            __('A última publicação falhou', 'plugnrank'),
            $latestAttempt['message'] ?? __('O PlugnRank não informou o motivo da falha.', 'plugnrank'),
            $this->publishFailureSteps($latestAttempt['failure_code'])
        );
    }

    /**
     * @return list<string>
     */
    private function publishFailureSteps(?string $failureCode): array
    {
        $retry = __('Depois, tente publicar de novo pelo PlugnRank.', 'plugnrank');

        $stepsByFailureCode = [
            'authentication_failed' => [
                __('Veja se a senha de aplicativo do PlugnRank ainda existe em Usuários > Perfil > Senhas de aplicativo.', 'plugnrank'),
                __('Se ela existe, o servidor pode estar removendo o cabeçalho Authorization. Peça à hospedagem para repassá-lo ao PHP (no Apache: SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1 no .htaccess).', 'plugnrank'),
                __('No PlugnRank, clique em Reconectar WordPress na aba Geral.', 'plugnrank'),
            ],
            'invalid_publish_path' => [
                __('Corrija os erros de links permanentes e da API REST desta lista.', 'plugnrank'),
                $retry,
            ],
            'invalid_response' => [
                __('Corrija os erros de links permanentes e da API REST desta lista.', 'plugnrank'),
                $retry,
            ],
            'payload_invalid' => [
                __('O WordPress recusou os dados do artigo. Veja se algum plugin altera ou valida posts enviados pela API REST.', 'plugnrank'),
                $retry,
            ],
            'missing_connection' => [
                __('No PlugnRank, abra o site, vá na aba Geral e clique em Reconectar WordPress.', 'plugnrank'),
                $retry,
            ],
            'connection_failed' => [
                __('Um firewall ou plugin de segurança pode estar bloqueando o PlugnRank. Libere os acessos à API REST (/wp-json/).', 'plugnrank'),
                $retry,
            ],
            'rate_limited' => [
                __('Um plugin de segurança ou a hospedagem limitou o número de requisições. Aumente o limite para a API REST (/wp-json/).', 'plugnrank'),
                $retry,
            ],
            'request_rejected' => [
                __('O WordPress ou um firewall recusou o artigo. Veja se algum plugin de segurança bloqueia publicações pela API REST.', 'plugnrank'),
                $retry,
            ],
        ];

        if ($failureCode === null || ! isset($stepsByFailureCode[$failureCode])) {
            return [
                __('Corrija os outros itens desta lista.', 'plugnrank'),
                $retry,
            ];
        }

        return $stepsByFailureCode[$failureCode];
    }

    private function seoPluginCheck(ApiResult $status): ?CheckResult
    {
        $seoPlugins = [
            'yoast' => [
                'name' => 'Yoast SEO',
                'constant' => 'WPSEO_VERSION',
            ],
            'rank_math' => [
                'name' => 'Rank Math',
                'constant' => 'RANK_MATH_VERSION',
            ],
        ];
        $seoPlugin = $seoPlugins[$status->seoTargetPlugin()] ?? null;

        if (! $status->seoMetadataEnabled() || $seoPlugin === null) {
            return null;
        }

        if (defined($seoPlugin['constant'])) {
            /* translators: %s: SEO plugin name. */
            return CheckResult::passed('seo_plugin', sprintf(__('%s está ativo', 'plugnrank'), $seoPlugin['name']));
        }

        return CheckResult::warning(
            'seo_plugin',
            /* translators: %s: SEO plugin name. */
            sprintf(__('%s não está ativo', 'plugnrank'), $seoPlugin['name']),
            /* translators: %s: SEO plugin name. */
            sprintf(__('O PlugnRank está configurado para enviar título, descrição e palavra-chave para o %s, mas ele não está ativo neste blog.', 'plugnrank'), $seoPlugin['name']),
            [
                /* translators: %s: SEO plugin name. */
                sprintf(__('Instale e ative o %s em Plugins.', 'plugnrank'), $seoPlugin['name']),
                __('Ou, no PlugnRank, mude o plugin de SEO na aba Conteúdo e SEO.', 'plugnrank'),
            ],
            admin_url('plugins.php')
        );
    }

    private function httpsCheck(): CheckResult
    {
        if (wp_parse_url(home_url(), PHP_URL_SCHEME) === 'https') {
            return CheckResult::passed('https', __('O blog usa HTTPS', 'plugnrank'));
        }

        return CheckResult::warning(
            'https',
            __('O blog não usa HTTPS', 'plugnrank'),
            __('Sem HTTPS o WordPress desativa as senhas de aplicativo que o PlugnRank usa para publicar, e o Google penaliza o site.', 'plugnrank'),
            [
                __('Ative um certificado SSL no painel da hospedagem (a maioria oferece Let\'s Encrypt grátis).', 'plugnrank'),
                __('Em Configurações > Geral, troque http:// por https:// nos dois endereços.', 'plugnrank'),
            ],
            admin_url('options-general.php')
        );
    }

    private function applicationPasswordsCheck(): CheckResult
    {
        if (wp_is_application_passwords_available()) {
            return CheckResult::passed('application_passwords', __('Senhas de aplicativo estão ativas', 'plugnrank'));
        }

        return CheckResult::error(
            'application_passwords',
            __('As senhas de aplicativo estão desativadas', 'plugnrank'),
            __('O PlugnRank se conecta ao WordPress com uma senha de aplicativo. Elas ficam desativadas sem HTTPS ou quando um plugin de segurança as bloqueia.', 'plugnrank'),
            [
                __('Ative o HTTPS no blog.', 'plugnrank'),
                __('Em plugins de segurança (Wordfence, iThemes, All In One WP Security), procure a opção de desativar senhas de aplicativo e desligue-a.', 'plugnrank'),
            ],
            admin_url('plugins.php')
        );
    }

    private function plugnRankApplicationPasswordCheck(?string $connectionUsername): CheckResult
    {
        $reconnectSteps = [
            __('No PlugnRank, abra o site, vá na aba Geral e clique em Reconectar WordPress.', 'plugnrank'),
            __('Aprove a conexão no WordPress com um usuário Administrador ou Editor.', 'plugnrank'),
        ];

        if ($connectionUsername !== null && ! $this->findUser($connectionUsername) instanceof WP_User) {
            return CheckResult::error(
                'plugnrank_app_password',
                __('O usuário usado pelo PlugnRank não existe', 'plugnrank'),
                /* translators: %s: WordPress username. */
                sprintf(__('O PlugnRank publica com o usuário "%s", que não existe mais neste WordPress.', 'plugnrank'), $connectionUsername),
                $reconnectSteps
            );
        }

        $applicationPassword = $this->findPlugnRankApplicationPassword($connectionUsername);

        if ($applicationPassword === null) {
            return CheckResult::error(
                'plugnrank_app_password',
                __('Nenhuma senha de aplicativo do PlugnRank encontrada', 'plugnrank'),
                __('A senha de aplicativo criada ao conectar o PlugnRank foi apagada ou nunca foi aprovada.', 'plugnrank'),
                $reconnectSteps
            );
        }

        $lastUsed = $applicationPassword['last_used'] === null
            ? __('Ainda não foi usada.', 'plugnrank')
            /* translators: %s: date and time. */
            : sprintf(__('Usada pela última vez em %s.', 'plugnrank'), $this->formatDate($applicationPassword['last_used']));

        return CheckResult::passed(
            'plugnrank_app_password',
            /* translators: %s: WordPress username. */
            sprintf(__('Senha de aplicativo do PlugnRank encontrada no usuário "%s"', 'plugnrank'), $applicationPassword['user_login']),
            $lastUsed
        );
    }

    private function publisherCapabilitiesCheck(WP_User $user): CheckResult
    {
        if (user_can($user, 'publish_posts') && user_can($user, 'upload_files')) {
            /* translators: %s: WordPress username. */
            return CheckResult::passed('publisher_capabilities', sprintf(__('O usuário "%s" pode publicar artigos e imagens', 'plugnrank'), $user->user_login));
        }

        return CheckResult::error(
            'publisher_capabilities',
            /* translators: %s: WordPress username. */
            sprintf(__('O usuário "%s" não pode publicar', 'plugnrank'), $user->user_login),
            __('O PlugnRank publica artigos e envia imagens com esse usuário, então ele precisa poder publicar posts e enviar arquivos.', 'plugnrank'),
            [
                __('Em Usuários, edite esse usuário e mude a função para Editor ou Administrador.', 'plugnrank'),
            ],
            admin_url('users.php')
        );
    }

    private function restApiCheck(): CheckResult
    {
        $response = wp_remote_get(rest_url(), [
            'timeout' => 10,
        ]);

        if (is_wp_error($response)) {
            return CheckResult::warning(
                'rest_api',
                __('Não foi possível testar a API REST', 'plugnrank'),
                __('O WordPress não conseguiu acessar o próprio endereço. Algumas hospedagens bloqueiam esse teste, então isso não confirma um problema.', 'plugnrank'),
                [
                    /* translators: %s: REST API address. */
                    sprintf(__('Abra %s no navegador. Deve aparecer um texto em JSON, não uma página do site.', 'plugnrank'), rest_url()),
                ]
            );
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ((int) wp_remote_retrieve_response_code($response) === 200 && is_array($body)) {
            return CheckResult::passed('rest_api', __('A API REST responde', 'plugnrank'));
        }

        return CheckResult::error(
            'rest_api',
            __('A API REST não está respondendo', 'plugnrank'),
            __('O PlugnRank publica pela API REST do WordPress (/wp-json/). Ela está bloqueada ou devolvendo uma página do site.', 'plugnrank'),
            [
                __('Em Configurações > Links permanentes, clique em Salvar alterações para recriar as regras de endereço.', 'plugnrank'),
                __('Desative plugins que bloqueiam a API REST (por exemplo "Disable REST API") ou libere o PlugnRank neles.', 'plugnrank'),
            ],
            admin_url('options-permalink.php')
        );
    }

    private function permalinksCheck(): CheckResult
    {
        $permalinkStructure = Options::string('permalink_structure');

        if ($permalinkStructure === '') {
            return CheckResult::error(
                'permalinks_plain',
                __('Os links permanentes estão no modo Simples', 'plugnrank'),
                __('Com endereços como ?p=123 a API REST fica em um endereço que o PlugnRank não usa, e os artigos ficam com links ruins para SEO.', 'plugnrank'),
                [
                    __('Em Configurações > Links permanentes, escolha Nome do post e salve.', 'plugnrank'),
                ],
                admin_url('options-permalink.php'),
                Fixes::PERMALINKS
            );
        }

        if (strpos($permalinkStructure, '%postname%') === false) {
            return CheckResult::warning(
                'permalinks_seo',
                __('Os links dos artigos não usam o título', 'plugnrank'),
                sprintf(
                    /* translators: %s: current permalink structure. */
                    __('A estrutura atual (%s) gera endereços com números, que não dizem nada ao Google nem ao leitor. Use o nome do post, como /como-escolher-um-medico/.', 'plugnrank'),
                    $permalinkStructure
                ),
                [
                    __('Em Configurações > Links permanentes, escolha Nome do post e salve.', 'plugnrank'),
                    __('Os endereços antigos mudam. O WordPress redireciona a maioria deles, mas confira links importantes.', 'plugnrank'),
                ],
                admin_url('options-permalink.php'),
                Fixes::PERMALINKS
            );
        }

        return CheckResult::passed('permalinks', __('Os links dos artigos usam o título', 'plugnrank'));
    }

    private function postsPageCheck(): CheckResult
    {
        if (get_option('show_on_front') !== 'page' || Options::integer('page_for_posts') !== 0) {
            return CheckResult::passed('posts_page', __('O blog tem uma página com a lista de artigos', 'plugnrank'));
        }

        return CheckResult::warning(
            'posts_page',
            __('O blog não tem página com a lista de artigos', 'plugnrank'),
            __('A página inicial é uma página fixa e nenhuma página foi escolhida para listar os posts. Os artigos publicados pelo PlugnRank ficam sem uma página de blog para os leitores e o Google encontrarem.', 'plugnrank'),
            [
                __('Crie uma página chamada Blog, sem conteúdo.', 'plugnrank'),
                __('Em Configurações > Leitura, escolha essa página em "Página de posts" e salve.', 'plugnrank'),
            ],
            admin_url('options-reading.php'),
            Fixes::POSTS_PAGE
        );
    }

    private function searchVisibilityCheck(): CheckResult
    {
        if (Options::string('blog_public') !== '0') {
            return CheckResult::passed('search_visibility', __('O blog está visível para mecanismos de busca', 'plugnrank'));
        }

        return CheckResult::warning(
            'search_visibility',
            __('O blog pede para não aparecer no Google', 'plugnrank'),
            __('A opção "Evitar que mecanismos de busca indexem este site" está marcada, então os artigos não vão trazer visitas.', 'plugnrank'),
            [
                __('Em Configurações > Leitura, desmarque "Evitar que mecanismos de busca indexem este site" e salve.', 'plugnrank'),
            ],
            admin_url('options-reading.php'),
            Fixes::SEARCH_VISIBILITY
        );
    }

    private function findUser(?string $username): ?WP_User
    {
        if ($username === null || $username === '') {
            return null;
        }

        $user = get_user_by('login', $username);

        if (! $user instanceof WP_User) {
            $user = get_user_by('email', $username);
        }

        return $user instanceof WP_User ? $user : null;
    }

    /**
     * Looks in the connection user, or in every user who can publish when PlugnRank did not say which user it uses.
     *
     * @return array{user_login: string, last_used: int|null}|null
     */
    private function findPlugnRankApplicationPassword(?string $connectionUsername): ?array
    {
        $connectionUser = $this->findUser($connectionUsername);
        $users = $connectionUser instanceof WP_User
            ? [$connectionUser]
            : array_filter(get_users([
                'capability' => 'publish_posts',
            ]), static fn ($user): bool => $user instanceof WP_User);

        foreach ($users as $user) {
            foreach (WP_Application_Passwords::get_user_application_passwords($user->ID) as $applicationPassword) {
                if ($applicationPassword['app_id'] === self::PLUGNRANK_APP_ID) {
                    return [
                        'user_login' => $user->user_login,
                        'last_used' => $applicationPassword['last_used'] === null ? null : (int) $applicationPassword['last_used'],
                    ];
                }
            }
        }

        return null;
    }

    private function origin(string $url): string
    {
        $scheme = strtolower((string) wp_parse_url($url, PHP_URL_SCHEME));
        $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
        $port = wp_parse_url($url, PHP_URL_PORT);
        $portSuffix = is_int($port) ? ":{$port}" : '';

        return "{$scheme}://{$host}{$portSuffix}";
    }

    private function formatDate(int $timestamp): string
    {
        $dateFormat = Options::string('date_format');
        $timeFormat = Options::string('time_format');

        return (string) wp_date("{$dateFormat} {$timeFormat}", $timestamp);
    }
}
