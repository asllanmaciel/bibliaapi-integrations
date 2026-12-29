<?php
/**
 * Plugin Name: BIBLIAAPI
 * Plugin URI: https://bibliaapi.com.br
 * Description: Exibe versiculos, capitulos e buscas da BIBLIAAPI em sites WordPress por shortcodes.
 * Version: 0.1.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: BIBLIAAPI
 * Author URI: https://bibliaapi.com.br
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: bibliaapi
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Bibliaapi_Plugin
{
    private const VERSION = '0.1.1';
    private const OPTION_NAME = 'bibliaapi_options';
    private const HEARTBEAT_TRANSIENT = 'bibliaapi_heartbeat_sent_at';

    /**
     * @var Bibliaapi_Plugin|null
     */
    private static $instance = null;

    public static function boot(): void
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
    }

    private function __construct()
    {
        add_action('admin_menu', [$this, 'admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('init', [$this, 'maybe_send_usage_heartbeat']);
        add_action('wp_enqueue_scripts', [$this, 'register_assets']);

        add_shortcode('bibliaapi_versiculo', [$this, 'shortcode_verse']);
        add_shortcode('bibliaapi_capitulo', [$this, 'shortcode_chapter']);
        add_shortcode('bibliaapi_busca', [$this, 'shortcode_search']);
        add_shortcode('bibliaapi_apoio', [$this, 'shortcode_support']);
    }

    public function admin_menu(): void
    {
        add_options_page(
            'BIBLIAAPI',
            'BIBLIAAPI',
            'manage_options',
            'bibliaapi',
            [$this, 'render_settings_page']
        );
    }

    public function register_settings(): void
    {
        register_setting('bibliaapi', self::OPTION_NAME, [
            'sanitize_callback' => [$this, 'sanitize_options'],
        ]);

        add_settings_section(
            'bibliaapi_main',
            'Conexao com a API',
            static function (): void {
                echo '<p>Configure a base da API, a chave de acesso e o cache usado pelos shortcodes.</p>';
            },
            'bibliaapi'
        );

        add_settings_field('base_url', 'Base URL', [$this, 'field_base_url'], 'bibliaapi', 'bibliaapi_main');
        add_settings_field('api_key', 'Chave de API', [$this, 'field_api_key'], 'bibliaapi', 'bibliaapi_main');
        add_settings_field('default_version', 'Versao padrao', [$this, 'field_default_version'], 'bibliaapi', 'bibliaapi_main');
        add_settings_field('cache_ttl', 'Cache em segundos', [$this, 'field_cache_ttl'], 'bibliaapi', 'bibliaapi_main');
        add_settings_field('donation_url', 'URL de apoio', [$this, 'field_donation_url'], 'bibliaapi', 'bibliaapi_main');
    }

    /**
     * @return array<string, mixed>
     */
    public function sanitize_options($input): array
    {
        $input = is_array($input) ? $input : [];
        $old = $this->options();
        $base_url = isset($input['base_url']) ? esc_url_raw(trim((string) wp_unslash($input['base_url']))) : $old['base_url'];
        $api_key = isset($input['api_key']) ? sanitize_text_field(wp_unslash($input['api_key'])) : '';

        if (! empty($input['clear_api_key'])) {
            $api_key = '';
        } elseif ($api_key === '') {
            $api_key = $old['api_key'];
        }

        return [
            'base_url' => $base_url ?: 'https://bibliaapi.com.br',
            'api_key' => $api_key,
            'default_version' => $this->clean_token($input['default_version'] ?? $old['default_version'], 'ACF'),
            'cache_ttl' => max(60, min(86400, absint($input['cache_ttl'] ?? $old['cache_ttl']))),
            'donation_url' => isset($input['donation_url'])
                ? esc_url_raw(trim((string) wp_unslash($input['donation_url'])))
                : (string) $old['donation_url'],
        ];
    }

    public function render_settings_page(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }

        ?>
        <div class="wrap">
            <h1>BIBLIAAPI</h1>
            <p>Use os shortcodes abaixo para publicar conteudo biblico no seu site.</p>
            <form method="post" action="options.php">
                <?php
                settings_fields('bibliaapi');
                do_settings_sections('bibliaapi');
                submit_button('Salvar configuracoes');
                ?>
            </form>

            <h2>Shortcodes</h2>
            <pre>[bibliaapi_versiculo livro="jo" capitulo="3" versiculo="16"]</pre>
            <pre>[bibliaapi_capitulo livro="sl" capitulo="23"]</pre>
            <pre>[bibliaapi_busca q="amor" limite="5"]</pre>
            <pre>[bibliaapi_apoio texto="Apoiar este projeto"]</pre>
        </div>
        <?php
    }

    public function field_base_url(): void
    {
        $options = $this->options();

        printf(
            '<input type="url" class="regular-text" name="%1$s[base_url]" value="%2$s" placeholder="https://bibliaapi.com.br">',
            esc_attr(self::OPTION_NAME),
            esc_attr($options['base_url'])
        );
    }

    public function field_api_key(): void
    {
        $options = $this->options();
        $placeholder = $options['api_key'] === '' ? 'Cole sua chave BIBLIAAPI' : 'Chave configurada; deixe vazio para manter';

        printf(
            '<input type="password" class="regular-text" name="%1$s[api_key]" value="" placeholder="%2$s" autocomplete="off">',
            esc_attr(self::OPTION_NAME),
            esc_attr($placeholder)
        );

        if ($options['api_key'] !== '') {
            printf(
                '<label style="display:block;margin-top:8px;"><input type="checkbox" name="%1$s[clear_api_key]" value="1"> Remover chave salva</label>',
                esc_attr(self::OPTION_NAME)
            );
        }
    }

    public function field_default_version(): void
    {
        $options = $this->options();

        printf(
            '<input type="text" class="regular-text" name="%1$s[default_version]" value="%2$s" placeholder="ACF">',
            esc_attr(self::OPTION_NAME),
            esc_attr($options['default_version'])
        );
    }

    public function field_cache_ttl(): void
    {
        $options = $this->options();

        printf(
            '<input type="number" min="60" max="86400" step="60" name="%1$s[cache_ttl]" value="%2$s">',
            esc_attr(self::OPTION_NAME),
            esc_attr((string) $options['cache_ttl'])
        );
    }

    public function field_donation_url(): void
    {
        $options = $this->options();

        printf(
            '<input type="url" class="regular-text" name="%1$s[donation_url]" value="%2$s" placeholder="https://bibliaapi.com.br/apoiar"><p class="description">Link usado no shortcode [bibliaapi_apoio].</p>',
            esc_attr(self::OPTION_NAME),
            esc_attr((string) $options['donation_url'])
        );
    }

    public function register_assets(): void
    {
        wp_register_style(
            'bibliaapi',
            plugins_url('assets/css/bibliaapi.css', __FILE__),
            [],
            self::VERSION
        );
    }

    /**
     * @param array<string, mixed>|string $atts
     */
    public function shortcode_verse($atts): string
    {
        wp_enqueue_style('bibliaapi');
        $atts = is_array($atts) ? $atts : [];

        $atts = shortcode_atts([
            'versao' => $this->options()['default_version'],
            'livro' => 'jo',
            'capitulo' => 3,
            'versiculo' => 16,
            'referencia' => 'true',
        ], $atts, 'bibliaapi_versiculo');

        $version = $this->clean_token($atts['versao'], $this->options()['default_version']);
        $book = $this->clean_token($atts['livro'], 'jo');
        $chapter = max(1, absint($atts['capitulo']));
        $verse = max(1, absint($atts['versiculo']));
        $response = $this->api_get("api/v2/versions/{$version}/books/{$book}/chapters/{$chapter}/verses/{$verse}");

        if (is_wp_error($response)) {
            return $this->render_error($response);
        }

        $data = $response['data'] ?? [];
        $reference = (string) ($data['reference'] ?? "{$book} {$chapter}:{$verse}");
        $text = (string) ($data['text'] ?? '');
        $show_reference = filter_var($atts['referencia'], FILTER_VALIDATE_BOOLEAN);

        if ($text === '') {
            return $this->render_error(new WP_Error('bibliaapi_empty', 'Versiculo nao encontrado.'));
        }

        ob_start();
        ?>
        <aside class="bibliaapi-widget bibliaapi-widget-verse">
            <?php if ($show_reference) : ?>
                <strong class="bibliaapi-reference"><?php echo esc_html($reference); ?></strong>
            <?php endif; ?>
            <p><?php echo esc_html($text); ?></p>
            <?php echo $this->powered_by(); ?>
        </aside>
        <?php

        return (string) ob_get_clean();
    }

    /**
     * @param array<string, mixed>|string $atts
     */
    public function shortcode_chapter($atts): string
    {
        wp_enqueue_style('bibliaapi');
        $atts = is_array($atts) ? $atts : [];

        $atts = shortcode_atts([
            'versao' => $this->options()['default_version'],
            'livro' => 'jo',
            'capitulo' => 3,
            'limite' => 0,
        ], $atts, 'bibliaapi_capitulo');

        $version = $this->clean_token($atts['versao'], $this->options()['default_version']);
        $book = $this->clean_token($atts['livro'], 'jo');
        $chapter = max(1, absint($atts['capitulo']));
        $limit = max(0, absint($atts['limite']));
        $response = $this->api_get("api/v2/versions/{$version}/books/{$book}/chapters/{$chapter}");

        if (is_wp_error($response)) {
            return $this->render_error($response);
        }

        $data = $response['data'] ?? [];
        $verses = is_array($data['verses'] ?? null) ? $data['verses'] : [];

        if ($limit > 0) {
            $verses = array_slice($verses, 0, $limit);
        }

        if ($verses === []) {
            return $this->render_error(new WP_Error('bibliaapi_empty', 'Capitulo nao encontrado.'));
        }

        ob_start();
        ?>
        <section class="bibliaapi-widget bibliaapi-widget-chapter">
            <header>
                <span><?php echo esc_html((string) ($data['version'] ?? $version)); ?></span>
                <strong><?php echo esc_html((string) ($data['reference'] ?? "{$book} {$chapter}")); ?></strong>
            </header>
            <?php foreach ($verses as $verse) : ?>
                <p>
                    <sup><?php echo esc_html((string) ($verse['number'] ?? '')); ?></sup>
                    <?php echo esc_html((string) ($verse['text'] ?? '')); ?>
                </p>
            <?php endforeach; ?>
            <?php echo $this->powered_by(); ?>
        </section>
        <?php

        return (string) ob_get_clean();
    }

    /**
     * @param array<string, mixed>|string $atts
     */
    public function shortcode_search($atts): string
    {
        wp_enqueue_style('bibliaapi');
        $atts = is_array($atts) ? $atts : [];

        $atts = shortcode_atts([
            'versao' => $this->options()['default_version'],
            'q' => '',
            'limite' => 5,
        ], $atts, 'bibliaapi_busca');

        $query = sanitize_text_field((string) $atts['q']);
        if (strlen($query) < 2) {
            return $this->render_error(new WP_Error('bibliaapi_query', 'Informe uma busca com pelo menos 2 caracteres.'));
        }

        $version = $this->clean_token($atts['versao'], $this->options()['default_version']);
        $limit = max(1, min(20, absint($atts['limite'])));
        $response = $this->api_get("api/v2/versions/{$version}/search", [
            'q' => $query,
            'limit' => $limit,
        ]);

        if (is_wp_error($response)) {
            return $this->render_error($response);
        }

        $results = $response['data']['results'] ?? [];
        if (! is_array($results) || $results === []) {
            return $this->render_error(new WP_Error('bibliaapi_empty', 'Nenhum resultado encontrado.'));
        }

        ob_start();
        ?>
        <section class="bibliaapi-widget bibliaapi-widget-search">
            <header>
                <span>Busca</span>
                <strong><?php echo esc_html($query); ?></strong>
            </header>
            <?php foreach ($results as $result) : ?>
                <article>
                    <strong><?php echo esc_html((string) ($result['reference'] ?? 'Referencia')); ?></strong>
                    <p><?php echo esc_html((string) ($result['text'] ?? '')); ?></p>
                </article>
            <?php endforeach; ?>
            <?php echo $this->powered_by(); ?>
        </section>
        <?php

        return (string) ob_get_clean();
    }

    /**
     * @param array<string, mixed>|string $atts
     */
    public function shortcode_support($atts): string
    {
        wp_enqueue_style('bibliaapi');
        $atts = is_array($atts) ? $atts : [];
        $atts = shortcode_atts([
            'texto' => 'Apoiar este projeto',
        ], $atts, 'bibliaapi_apoio');

        $url = esc_url((string) $this->options()['donation_url']);
        if ($url === '') {
            return $this->render_error(new WP_Error('bibliaapi_donation_url', 'Configure a URL de apoio nas opcoes do plugin.'));
        }

        ob_start();
        ?>
        <div class="bibliaapi-widget bibliaapi-widget-support">
            <a class="bibliaapi-support-button" href="<?php echo $url; ?>" target="_blank" rel="noopener">
                <?php echo esc_html((string) $atts['texto']); ?>
            </a>
            <?php echo $this->powered_by(); ?>
        </div>
        <?php

        return (string) ob_get_clean();
    }

    /**
     * @param array<string, string|int> $query
     * @return array<string, mixed>|WP_Error
     */
    private function api_get(string $path, array $query = [])
    {
        $options = $this->options();
        $base_url = untrailingslashit($options['base_url']);
        $url = $base_url.'/'.ltrim($path, '/');

        if ($query !== []) {
            $url = add_query_arg($query, $url);
        }

        $cache_key = 'bibliaapi_'.md5($url.'|'.substr((string) $options['api_key'], -8));
        $cached = get_transient($cache_key);
        if ($cached !== false) {
            return $cached;
        }

        $headers = ['Accept' => 'application/json'];
        if ($options['api_key'] !== '') {
            $headers['X-API-Key'] = $options['api_key'];
        }

        $response = wp_remote_get(esc_url_raw($url), [
            'timeout' => 8,
            'headers' => $headers,
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        $body = (string) wp_remote_retrieve_body($response);
        $json = json_decode($body, true);

        if ($status >= 400) {
            $message = is_array($json) ? (string) ($json['error']['message'] ?? 'Erro ao consultar a BIBLIAAPI.') : 'Erro ao consultar a BIBLIAAPI.';

            return new WP_Error('bibliaapi_http', $message, ['status' => $status]);
        }

        if (! is_array($json)) {
            return new WP_Error('bibliaapi_json', 'Resposta invalida da BIBLIAAPI.');
        }

        set_transient($cache_key, $json, (int) $options['cache_ttl']);

        return $json;
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        $defaults = [
            'base_url' => 'https://bibliaapi.com.br',
            'api_key' => '',
            'default_version' => 'ACF',
            'cache_ttl' => 3600,
            'donation_url' => 'https://bibliaapi.com.br/apoiar',
        ];

        $options = get_option(self::OPTION_NAME, []);

        return wp_parse_args(is_array($options) ? $options : [], $defaults);
    }

    public function maybe_send_usage_heartbeat(): void
    {
        $last = get_transient(self::HEARTBEAT_TRANSIENT);
        if (is_numeric($last) && ((int) $last) > (time() - DAY_IN_SECONDS)) {
            return;
        }

        $options = $this->options();
        $baseUrl = untrailingslashit((string) ($options['base_url'] ?? 'https://bibliaapi.com.br'));
        if ($baseUrl === '') {
            return;
        }

        $payload = [
            'site_url' => home_url('/'),
            'plugin_version' => self::VERSION,
            'has_api_key' => ((string) ($options['api_key'] ?? '')) !== '',
            'wp_version' => get_bloginfo('version'),
        ];

        wp_remote_post($baseUrl.'/api/v2/wordpress/heartbeat', [
            'timeout' => 4,
            'blocking' => false,
            'headers' => ['Content-Type' => 'application/json'],
            'body' => wp_json_encode($payload),
        ]);

        set_transient(self::HEARTBEAT_TRANSIENT, (string) time(), DAY_IN_SECONDS);
    }

    /**
     * @param mixed $value
     */
    private function clean_token($value, string $fallback): string
    {
        $token = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $value);

        return $token === '' ? $fallback : $token;
    }

    private function render_error(WP_Error $error): string
    {
        $message = current_user_can('manage_options')
            ? $error->get_error_message()
            : 'Conteudo biblico indisponivel no momento.';

        return '<div class="bibliaapi-widget bibliaapi-error">'.esc_html($message).'</div>';
    }

    private function powered_by(): string
    {
        return '<small class="bibliaapi-powered">Conteudo via <a href="https://bibliaapi.com.br" rel="nofollow noopener">BIBLIAAPI</a></small>';
    }
}

Bibliaapi_Plugin::boot();
