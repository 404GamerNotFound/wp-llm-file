<?php
/**
 * Plugin Name:       WP LLM File
 * Plugin URI:        https://wordpress.org/plugins/wp-llm-file/
 * Description:       Exposes /llms.txt (and language variants) with structured site information for LLMs.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            WP LLM File
 * Author URI:        https://wordpress.org/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-llm-file
 * Domain Path:       /languages
 *
 * @package WPLLMFile
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class WP_LLM_File_Plugin {
	const OPTION_KEY = 'wp_llm_file_settings';
	const QUERY_VAR  = 'wp_llm_file';

	/**
	 * List of widely used language codes supported by endpoint label translations.
	 *
	 * @var array<string, string>
	 */
	private $supported_languages = array(
		'en' => 'English',
		'es' => 'Español',
		'fr' => 'Français',
		'de' => 'Deutsch',
		'pt' => 'Português',
		'ru' => 'Русский',
		'ar' => 'العربية',
		'zh' => '中文',
		'ja' => '日本語',
		'hi' => 'हिन्दी',
		'bn' => 'বাংলা',
		'id' => 'Bahasa Indonesia',
	);

	/**
	 * Bootstrap hooks.
	 */
	public function __construct() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'register_rewrite_rules' ) );
		add_filter( 'query_vars', array( $this, 'register_query_vars' ) );
		add_action( 'template_redirect', array( $this, 'maybe_render_llms_txt' ) );

		add_action( 'admin_menu', array( $this, 'register_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Load plugin translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'wp-llm-file', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}

	/**
	 * Register rewrite rules for llms.txt endpoints.
	 */
	public function register_rewrite_rules() {
		add_rewrite_rule( '^llms\.txt$', 'index.php?' . self::QUERY_VAR . '=1', 'top' );
		add_rewrite_rule( '^llms-([a-z]{2})\.txt$', 'index.php?' . self::QUERY_VAR . '=1&llms_lang=$matches[1]', 'top' );
	}

	/**
	 * Register public query vars.
	 *
	 * @param array<int, string> $vars Query vars.
	 * @return array<int, string>
	 */
	public function register_query_vars( $vars ) {
		$vars[] = self::QUERY_VAR;
		$vars[] = 'llms_lang';
		return $vars;
	}

	/**
	 * Render llms.txt if route is requested.
	 */
	public function maybe_render_llms_txt() {
		if ( '1' !== get_query_var( self::QUERY_VAR ) ) {
			return;
		}

		$settings = $this->get_settings();
		$lang     = $this->resolve_language();
		$content  = $this->is_canonical_standard_request()
			? $this->build_standard_llms_content( $settings )
			: $this->build_llms_content( $settings, $lang );

		nocache_headers();
		header( 'Content-Type: text/plain; charset=' . get_bloginfo( 'charset' ) );
		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Check whether the request is the canonical /llms.txt endpoint without language override.
	 *
	 * @return bool
	 */
	private function is_canonical_standard_request() {
		$route_lang = (string) get_query_var( 'llms_lang' );
		$has_lang   = isset( $_GET['lang'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return '' === $route_lang && ! $has_lang;
	}

	/**
	 * Register options screen.
	 */
	public function register_settings_page() {
		add_options_page(
			__( 'LLM File', 'wp-llm-file' ),
			__( 'LLM File', 'wp-llm-file' ),
			'manage_options',
			'wp-llm-file',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register plugin settings.
	 */
	public function register_settings() {
		register_setting(
			'wp_llm_file_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => $this->default_settings(),
			)
		);

		add_settings_section(
			'wp_llm_file_main_section',
			__( 'LLM file options', 'wp-llm-file' ),
			'__return_false',
			'wp-llm-file'
		);

		add_settings_field(
			'intro_text',
			__( 'Intro text', 'wp-llm-file' ),
			array( $this, 'render_intro_field' ),
			'wp-llm-file',
			'wp_llm_file_main_section'
		);

		add_settings_field(
			'include_pages',
			__( 'Include pages', 'wp-llm-file' ),
			array( $this, 'render_include_pages_field' ),
			'wp-llm-file',
			'wp_llm_file_main_section'
		);

		add_settings_field(
			'include_posts',
			__( 'Include posts', 'wp-llm-file' ),
			array( $this, 'render_include_posts_field' ),
			'wp-llm-file',
			'wp_llm_file_main_section'
		);

		add_settings_field(
			'max_items',
			__( 'Max entries per type', 'wp-llm-file' ),
			array( $this, 'render_max_items_field' ),
			'wp-llm-file',
			'wp_llm_file_main_section'
		);

		add_settings_field(
			'default_lang',
			__( 'Default language', 'wp-llm-file' ),
			array( $this, 'render_default_lang_field' ),
			'wp-llm-file',
			'wp_llm_file_main_section'
		);
	}

	/**
	 * Sanitize options.
	 *
	 * @param mixed $raw Raw input.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $raw ) {
		$defaults = $this->default_settings();
		$raw      = is_array( $raw ) ? $raw : array();

		return array(
			'intro_text'     => isset( $raw['intro_text'] ) ? sanitize_textarea_field( (string) $raw['intro_text'] ) : $defaults['intro_text'],
			'include_pages'  => ! empty( $raw['include_pages'] ),
			'include_posts'  => ! empty( $raw['include_posts'] ),
			'max_items'      => isset( $raw['max_items'] ) ? max( 1, min( 50, (int) $raw['max_items'] ) ) : $defaults['max_items'],
			'default_lang'   => isset( $raw['default_lang'] ) ? $this->normalize_language( (string) $raw['default_lang'] ) : $defaults['default_lang'],
		);
	}

	/**
	 * Render admin page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'LLM File Settings', 'wp-llm-file' ); ?></h1>
			<p><?php esc_html_e( 'Endpoints: /llms.txt and /llms-{lang}.txt (example: /llms-de.txt).', 'wp-llm-file' ); ?></p>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'wp_llm_file_settings_group' );
				do_settings_sections( 'wp-llm-file' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render intro text field.
	 */
	public function render_intro_field() {
		$settings = $this->get_settings();
		?>
		<textarea name="<?php echo esc_attr( self::OPTION_KEY ); ?>[intro_text]" rows="4" cols="50" class="large-text"><?php echo esc_textarea( $settings['intro_text'] ); ?></textarea>
		<p class="description"><?php esc_html_e( 'Optional custom intro line shown near the top of the generated file.', 'wp-llm-file' ); ?></p>
		<?php
	}

	/**
	 * Render include pages field.
	 */
	public function render_include_pages_field() {
		$settings = $this->get_settings();
		?>
		<label>
			<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[include_pages]" value="1" <?php checked( ! empty( $settings['include_pages'] ) ); ?> />
			<?php esc_html_e( 'Add published pages to llms.txt', 'wp-llm-file' ); ?>
		</label>
		<?php
	}

	/**
	 * Render include posts field.
	 */
	public function render_include_posts_field() {
		$settings = $this->get_settings();
		?>
		<label>
			<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[include_posts]" value="1" <?php checked( ! empty( $settings['include_posts'] ) ); ?> />
			<?php esc_html_e( 'Add published posts to llms.txt', 'wp-llm-file' ); ?>
		</label>
		<?php
	}

	/**
	 * Render max items field.
	 */
	public function render_max_items_field() {
		$settings = $this->get_settings();
		?>
		<input type="number" min="1" max="50" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[max_items]" value="<?php echo esc_attr( (string) $settings['max_items'] ); ?>" />
		<?php
	}

	/**
	 * Render default language field.
	 */
	public function render_default_lang_field() {
		$settings = $this->get_settings();
		?>
		<select name="<?php echo esc_attr( self::OPTION_KEY ); ?>[default_lang]">
			<?php foreach ( $this->supported_languages as $code => $label ) : ?>
				<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $settings['default_lang'], $code ); ?>>
					<?php echo esc_html( $label . ' (' . $code . ')' ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Resolve endpoint language from route/query/default locale.
	 *
	 * @return string
	 */
	private function resolve_language() {
		$lang_from_route = get_query_var( 'llms_lang' );
		$lang_from_query = isset( $_GET['lang'] ) ? wp_unslash( $_GET['lang'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$settings        = $this->get_settings();
		$candidates      = array( $lang_from_route, $lang_from_query, $settings['default_lang'], determine_locale(), get_locale() );

		foreach ( $candidates as $candidate ) {
			$normalized = $this->normalize_language( (string) $candidate );
			if ( $normalized ) {
				return $normalized;
			}
		}

		return 'en';
	}

	/**
	 * Normalize language to a supported 2-letter code.
	 *
	 * @param string $language Language code.
	 * @return string
	 */
	private function normalize_language( $language ) {
		$language = strtolower( trim( $language ) );
		if ( '' === $language ) {
			return '';
		}

		$short = substr( str_replace( '-', '_', $language ), 0, 2 );
		return isset( $this->supported_languages[ $short ] ) ? $short : '';
	}

	/**
	 * Build llms.txt content.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param string               $lang     Active language.
	 * @return string
	 */
	private function build_llms_content( $settings, $lang ) {
		$labels = $this->labels_for( $lang );
		$lines  = array();

		$lines[] = '# ' . wp_strip_all_tags( get_bloginfo( 'name' ) );
		$lines[] = '';
		$lines[] = $labels['language_header'] . ': ' . $this->supported_languages[ $lang ] . ' (' . $lang . ')';
		$lines[] = $labels['available_languages'];

		foreach ( $this->supported_languages as $code => $name ) {
			$lines[] = '- ' . $name . ': ' . home_url( '/llms-' . $code . '.txt' );
		}

		if ( ! empty( $settings['intro_text'] ) ) {
			$lines[] = '';
			$lines[] = $settings['intro_text'];
		} else {
			$lines[] = '';
			$lines[] = $labels['default_intro'];
		}

		$lines[] = '';
		$lines[] = '## ' . $labels['site_metadata'];
		$lines[] = '- ' . $labels['url'] . ': ' . home_url( '/' );
		$lines[] = '- ' . $labels['description'] . ': ' . wp_strip_all_tags( (string) get_bloginfo( 'description' ) );
		$lines[] = '- ' . $labels['language'] . ': ' . get_bloginfo( 'language' );
		$lines[] = '- ' . $labels['timezone'] . ': ' . wp_timezone_string();

		$max_items = (int) $settings['max_items'];
		if ( ! empty( $settings['include_pages'] ) ) {
			$lines = array_merge( $lines, $this->build_content_section( $labels['pages'], 'page', $max_items, $labels['none_found'] ) );
		}

		if ( ! empty( $settings['include_posts'] ) ) {
			$lines = array_merge( $lines, $this->build_content_section( $labels['posts'], 'post', $max_items, $labels['none_found'] ) );
		}

		$lines[] = '';
		$lines[] = $labels['generated'] . ': ' . gmdate( 'c' );

		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Build canonical llms.txt in a standard markdown structure.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string
	 */
	private function build_standard_llms_content( $settings ) {
		$site_name        = wp_strip_all_tags( get_bloginfo( 'name' ) );
		$site_description = wp_strip_all_tags( (string) get_bloginfo( 'description' ) );
		$max_items        = (int) $settings['max_items'];
		$lines            = array();

		$lines[] = '# ' . $site_name;
		$lines[] = '> ' . ( $site_description ? $site_description : 'Website context for language models.' );
		$lines[] = '';
		$lines[] = '## Canonical';
		$lines[] = '- [Homepage](' . home_url( '/' ) . ')';
		$lines[] = '- [Sitemap](' . home_url( '/wp-sitemap.xml' ) . ')';
		$lines[] = '- [RSS Feed](' . get_feed_link() . ')';
		$lines[] = '';
		$lines[] = '## Languages';

		foreach ( $this->supported_languages as $code => $name ) {
			$lines[] = '- [' . $name . ' llms.txt](' . home_url( '/llms-' . $code . '.txt' ) . ')';
		}

		$lines[] = '';
		$lines[] = '## Content';

		if ( ! empty( $settings['include_pages'] ) ) {
			$lines = array_merge( $lines, $this->build_standard_link_section( 'Pages', 'page', $max_items ) );
		}

		if ( ! empty( $settings['include_posts'] ) ) {
			$lines = array_merge( $lines, $this->build_standard_link_section( 'Posts', 'post', $max_items ) );
		}

		$lines[] = '';
		$lines[] = '## Meta';
		$lines[] = '- Language: ' . get_bloginfo( 'language' );
		$lines[] = '- Timezone: ' . wp_timezone_string();
		$lines[] = '- Generated: ' . gmdate( 'c' );

		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Build link list section for canonical llms.txt format.
	 *
	 * @param string $title Section title.
	 * @param string $post_type Post type.
	 * @param int    $limit Max items.
	 * @return array<int, string>
	 */
	private function build_standard_link_section( $title, $post_type, $limit ) {
		$lines = array( '### ' . $title );
		$query = new WP_Query(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);

		if ( ! $query->have_posts() ) {
			$lines[] = '- No entries found.';
			$lines[] = '';
			return $lines;
		}

		while ( $query->have_posts() ) {
			$query->the_post();
			$post_id   = get_the_ID();
			$title_txt = wp_strip_all_tags( (string) get_the_title( $post_id ) );
			$permalink = get_permalink( $post_id );
			$excerpt   = wp_strip_all_tags( (string) get_the_excerpt( $post_id ) );
			$line      = '- [' . $title_txt . '](' . $permalink . ')';

			if ( '' !== $excerpt ) {
				$line .= ': ' . $excerpt;
			}

			$lines[] = $line;
		}

		wp_reset_postdata();
		$lines[] = '';
		return $lines;
	}

	/**
	 * Build a section of page/post entries.
	 *
	 * @param string $title      Section title.
	 * @param string $post_type  Post type.
	 * @param int    $limit      Items limit.
	 * @param string $empty_text Empty state text.
	 * @return array<int, string>
	 */
	private function build_content_section( $title, $post_type, $limit, $empty_text ) {
		$lines   = array( '', '## ' . $title );
		$query   = new WP_Query(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);

		if ( ! $query->have_posts() ) {
			$lines[] = '- ' . $empty_text;
			return $lines;
		}

		while ( $query->have_posts() ) {
			$query->the_post();
			$post_id   = get_the_ID();
			$title_txt = wp_strip_all_tags( (string) get_the_title( $post_id ) );
			$permalink = get_permalink( $post_id );
			$excerpt   = wp_strip_all_tags( (string) get_the_excerpt( $post_id ) );
			$line      = '- ' . $title_txt . ' | ' . $permalink;

			if ( '' !== $excerpt ) {
				$line .= ' | ' . $excerpt;
			}

			$lines[] = $line;
		}

		wp_reset_postdata();
		return $lines;
	}

	/**
	 * Get translated labels for supported languages.
	 *
	 * @param string $lang Language key.
	 * @return array<string, string>
	 */
	private function labels_for( $lang ) {
		$labels = array(
			'en' => array(
				'language_header'     => 'Language',
				'available_languages' => '## Available Language Endpoints',
				'default_intro'       => 'This llms.txt file provides concise website context for language models.',
				'site_metadata'       => 'Site Metadata',
				'url'                 => 'URL',
				'description'         => 'Description',
				'language'            => 'Language',
				'timezone'            => 'Timezone',
				'pages'               => 'Pages',
				'posts'               => 'Posts',
				'none_found'          => 'No entries found.',
				'generated'           => 'Generated',
			),
			'de' => array(
				'language_header'     => 'Sprache',
				'available_languages' => '## Verfügbare Sprachendpunkte',
				'default_intro'       => 'Diese llms.txt-Datei bietet kompakten Website-Kontext für Sprachmodelle.',
				'site_metadata'       => 'Website-Metadaten',
				'url'                 => 'URL',
				'description'         => 'Beschreibung',
				'language'            => 'Sprache',
				'timezone'            => 'Zeitzone',
				'pages'               => 'Seiten',
				'posts'               => 'Beiträge',
				'none_found'          => 'Keine Einträge gefunden.',
				'generated'           => 'Generiert',
			),
			'es' => array(
				'language_header'     => 'Idioma',
				'available_languages' => '## Endpoints de idioma disponibles',
				'default_intro'       => 'Este archivo llms.txt ofrece contexto conciso del sitio para modelos de lenguaje.',
				'site_metadata'       => 'Metadatos del sitio',
				'url'                 => 'URL',
				'description'         => 'Descripción',
				'language'            => 'Idioma',
				'timezone'            => 'Zona horaria',
				'pages'               => 'Páginas',
				'posts'               => 'Entradas',
				'none_found'          => 'No se encontraron entradas.',
				'generated'           => 'Generado',
			),
			'fr' => array(
				'language_header'     => 'Langue',
				'available_languages' => '## Points de terminaison linguistiques disponibles',
				'default_intro'       => 'Ce fichier llms.txt fournit un contexte concis du site pour les modèles de langage.',
				'site_metadata'       => 'Métadonnées du site',
				'url'                 => 'URL',
				'description'         => 'Description',
				'language'            => 'Langue',
				'timezone'            => 'Fuseau horaire',
				'pages'               => 'Pages',
				'posts'               => 'Articles',
				'none_found'          => 'Aucune entrée trouvée.',
				'generated'           => 'Généré',
			),
			'pt' => array(
				'language_header'     => 'Idioma',
				'available_languages' => '## Endpoints de idioma disponíveis',
				'default_intro'       => 'Este arquivo llms.txt fornece contexto conciso do site para modelos de linguagem.',
				'site_metadata'       => 'Metadados do site',
				'url'                 => 'URL',
				'description'         => 'Descrição',
				'language'            => 'Idioma',
				'timezone'            => 'Fuso horário',
				'pages'               => 'Páginas',
				'posts'               => 'Posts',
				'none_found'          => 'Nenhuma entrada encontrada.',
				'generated'           => 'Gerado em',
			),
		);

		return isset( $labels[ $lang ] ) ? $labels[ $lang ] : $labels['en'];
	}

	/**
	 * Get default settings.
	 *
	 * @return array<string, mixed>
	 */
	private function default_settings() {
		return array(
			'intro_text'    => '',
			'include_pages' => true,
			'include_posts' => true,
			'max_items'     => 20,
			'default_lang'  => 'en',
		);
	}

	/**
	 * Get merged settings.
	 *
	 * @return array<string, mixed>
	 */
	private function get_settings() {
		$saved = get_option( self::OPTION_KEY, array() );
		$saved = is_array( $saved ) ? $saved : array();

		return wp_parse_args( $saved, $this->default_settings() );
	}
}

/**
 * Activation callback.
 */
function wp_llm_file_activate() {
	$plugin = new WP_LLM_File_Plugin();
	$plugin->register_rewrite_rules();
	flush_rewrite_rules();
}

/**
 * Deactivation callback.
 */
function wp_llm_file_deactivate() {
	flush_rewrite_rules();
}

register_activation_hook( __FILE__, 'wp_llm_file_activate' );
register_deactivation_hook( __FILE__, 'wp_llm_file_deactivate' );

new WP_LLM_File_Plugin();
