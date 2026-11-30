<?php
/**
 * Instagram as an image source for the Image Gallery (PRO).
 *
 * Uses the "Instagram API with Instagram Login" (Business / Creator accounts):
 * https://developers.facebook.com/docs/instagram-platform/instagram-api-with-instagram-login/
 *
 * The site owner pastes a long-lived access token generated in their own Meta app.
 * The token is stored server side only (never printed back in full, never sent to the front end).
 *
 * @package PowerFolio
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Powerfolio_Instagram {

	const OPTION          = 'powerfolio_instagram';
	const STATUS_OPTION   = 'powerfolio_instagram_status';
	const SETTINGS_GROUP  = 'powerfolio_instagram';
	const PAGE_SLUG       = 'powerfolio-instagram';
	const PARENT_SLUG     = 'elementor_portfolio';
	const CRON_HOOK       = 'powerfolio_instagram_refresh_token';
	const AJAX_TEST       = 'powerfolio_instagram_test';
	const SHORTCODE       = 'powerfolio_gallery';
	const API_HOST        = 'graph.instagram.com';
	const API_BASE        = 'https://graph.instagram.com';
	const MEDIA_FIELDS    = 'id,caption,media_type,media_url,thumbnail_url,permalink,timestamp';
	const TRANSIENT_PREFIX = 'powerfolio_ig_';

	const DEFAULT_CACHE_MINUTES = 60;
	const MIN_CACHE_MINUTES     = 15;
	const MAX_CACHE_MINUTES     = 1440;
	const DEFAULT_LIMIT         = 12;
	const MIN_LIMIT             = 1;
	const MAX_LIMIT             = 50;
	const ERROR_CACHE_SECONDS   = 300;
	const TOKEN_LIFETIME        = 5184000; // 60 days, as documented by Meta.
	const REFRESH_WINDOW        = 1296000; // Refresh when less than 15 days are left.
	const MIN_TOKEN_AGE         = 86400;   // Meta only refreshes tokens at least 24h old.
	const CAPTION_LENGTH        = 80;

	/**
	 * Hook everything. Nothing runs on the Free version.
	 */
	public static function init() {
		// Always registered so the tag never prints as raw text; it outputs nothing on Free.
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );

		if ( ! static::is_pro() ) {
			// Free version: the feature does not run, but a scheduled refresh left by a downgrade is removed.
			add_action( 'init', array( __CLASS__, 'unschedule_refresh' ) );
			return;
		}

		add_action( 'admin_menu', array( __CLASS__, 'register_admin_page' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_init', array( __CLASS__, 'add_privacy_policy_content' ) );
		add_action( 'admin_notices', array( __CLASS__, 'admin_notices' ) );
		add_action( 'wp_ajax_' . self::AJAX_TEST, array( __CLASS__, 'ajax_test_connection' ) );
		// Admin only: avoids an extra (non autoloaded) option query on every front-end view.
		add_action( 'admin_init', array( __CLASS__, 'maybe_schedule_refresh' ) );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'maybe_schedule_refresh' ) );
		add_action( 'add_option_' . self::OPTION, array( __CLASS__, 'maybe_schedule_refresh' ) );
		add_action( self::CRON_HOOK, array( __CLASS__, 'maybe_refresh_token' ) );
		add_filter( 'cron_schedules', array( __CLASS__, 'add_weekly_schedule' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue_block_editor_data' ), 20 );
	}

	/**
	 * PRO gate (same check used by the rest of the plugin).
	 *
	 * @return bool
	 */
	public static function is_pro() {
		return function_exists( 'pe_fs' ) && pe_fs()->can_use_premium_code__premium_only();
	}

	/* -----------------------------------------------------------------
	 * Settings storage
	 * -------------------------------------------------------------- */

	/**
	 * Default stored settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'token'          => '',
			'token_saved_at' => 0,
			'expires_at'     => 0,
			'cache_minutes'  => self::DEFAULT_CACHE_MINUTES,
		);
	}

	/**
	 * Stored settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return array_merge( self::get_defaults(), array_intersect_key( $stored, self::get_defaults() ) );
	}

	/**
	 * Whether a token is saved.
	 *
	 * @return bool
	 */
	public static function has_token() {
		$settings = self::get_settings();
		return '' !== $settings['token'];
	}

	/**
	 * Masked token for display: only the last 4 characters.
	 *
	 * @param string $token Token.
	 * @return string
	 */
	public static function mask_token( $token ) {
		$token = (string) $token;
		if ( '' === $token ) {
			return '';
		}
		$last4 = strlen( $token ) > 4 ? substr( $token, -4 ) : '';
		return str_repeat( '•', 8 ) . $last4;
	}

	/**
	 * Clamp cache minutes to the allowed range.
	 *
	 * @param mixed $minutes Value.
	 * @return int
	 */
	public static function sanitize_cache_minutes( $minutes ) {
		$minutes = absint( $minutes );
		if ( 0 === $minutes ) {
			$minutes = self::DEFAULT_CACHE_MINUTES;
		}
		return max( self::MIN_CACHE_MINUTES, min( self::MAX_CACHE_MINUTES, $minutes ) );
	}

	/**
	 * Clamp the number of posts to the allowed range.
	 *
	 * @param mixed $limit Value.
	 * @return int
	 */
	public static function sanitize_limit( $limit ) {
		$limit = absint( $limit );
		if ( 0 === $limit ) {
			$limit = self::DEFAULT_LIMIT;
		}
		return max( self::MIN_LIMIT, min( self::MAX_LIMIT, $limit ) );
	}

	/**
	 * Whitelist for the link behavior.
	 *
	 * @param mixed $link Value.
	 * @return string lightbox|instagram
	 */
	public static function sanitize_link_mode( $link ) {
		return ( 'instagram' === $link ) ? 'instagram' : 'lightbox';
	}

	/**
	 * Whitelist for the gallery source.
	 *
	 * @param mixed $source Value.
	 * @return string media|instagram
	 */
	public static function sanitize_source( $source ) {
		return ( 'instagram' === $source ) ? 'instagram' : 'media';
	}

	/**
	 * Clean a token typed by the user (tokens are URL safe strings, no spaces).
	 *
	 * @param mixed $token Raw token.
	 * @return string
	 */
	public static function sanitize_token( $token ) {
		if ( ! is_string( $token ) ) {
			return '';
		}
		$token = sanitize_text_field( $token );
		return (string) preg_replace( '/[^A-Za-z0-9_\-\.\|]/', '', $token );
	}

	/**
	 * register_setting() sanitize callback.
	 *
	 * The form sends "token_new" (blank = keep the current token), "remove_token" and "cache_minutes".
	 * Internal saves (token refresh) send the stored shape and are only normalized.
	 *
	 * @param mixed $input Input.
	 * @return array
	 */
	public static function sanitize_settings( $input ) {
		$input   = is_array( $input ) ? $input : array();
		$current = self::get_settings();

		$is_form = array_key_exists( 'token_new', $input ) || array_key_exists( 'remove_token', $input );

		if ( ! $is_form ) {
			$out = array_merge( self::get_defaults(), array_intersect_key( $input, self::get_defaults() ) );
			$out['token']          = self::sanitize_token( $out['token'] );
			$out['token_saved_at'] = absint( $out['token_saved_at'] );
			$out['expires_at']     = absint( $out['expires_at'] );
			$out['cache_minutes']  = self::sanitize_cache_minutes( $out['cache_minutes'] );
			return $out;
		}

		$out = $current;
		$out['cache_minutes'] = self::sanitize_cache_minutes( isset( $input['cache_minutes'] ) ? $input['cache_minutes'] : $current['cache_minutes'] );

		if ( ! empty( $input['remove_token'] ) ) {
			$out['token']          = '';
			$out['token_saved_at'] = 0;
			$out['expires_at']     = 0;
			self::clear_status();
		}

		$new_token = self::sanitize_token( isset( $input['token_new'] ) ? $input['token_new'] : '' );
		if ( '' !== $new_token && $new_token !== $current['token'] ) {
			$now                   = time();
			$out['token']          = $new_token;
			$out['token_saved_at'] = $now;
			// Dashboard tokens are long-lived (60 days). The real date is updated on the first refresh.
			$out['expires_at']     = $now + self::TOKEN_LIFETIME;
			self::clear_status();
		}

		return $out;
	}

	/**
	 * Save settings from internal code (bypasses the form logic).
	 *
	 * @param array $settings Full settings.
	 */
	protected static function save_settings( $settings ) {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, $settings, '', 'no' );
		} else {
			update_option( self::OPTION, $settings, false );
		}
		self::ensure_no_autoload();
	}

	/**
	 * Status (last API / refresh error), autoload off.
	 *
	 * @return array
	 */
	public static function get_status() {
		$status = get_option( self::STATUS_OPTION, array() );
		return is_array( $status ) ? $status : array();
	}

	/**
	 * Record an error for the admin notice.
	 *
	 * @param string $context fetch|refresh.
	 * @param string $message Message.
	 */
	protected static function set_status_error( $context, $message ) {
		$status = array(
			'context' => sanitize_key( $context ),
			'message' => sanitize_text_field( $message ),
			'time'    => time(),
		);
		if ( false === get_option( self::STATUS_OPTION, false ) ) {
			add_option( self::STATUS_OPTION, $status, '', 'no' );
		} else {
			update_option( self::STATUS_OPTION, $status, false );
		}
	}

	/**
	 * Clear the stored error.
	 */
	protected static function clear_status() {
		if ( false !== get_option( self::STATUS_OPTION, false ) ) {
			delete_option( self::STATUS_OPTION );
		}
	}

	/* -----------------------------------------------------------------
	 * HTTP
	 * -------------------------------------------------------------- */

	/**
	 * GET request to graph.instagram.com only.
	 *
	 * @param string $path  Path (e.g. "/me/media").
	 * @param array  $query Query args.
	 * @return array|WP_Error Decoded JSON body.
	 */
	public static function api_get( $path, $query ) {
		$url = add_query_arg( array_map( 'rawurlencode', $query ), self::API_BASE . '/' . ltrim( $path, '/' ) );

		if ( self::API_HOST !== wp_parse_url( $url, PHP_URL_HOST ) ) {
			return new WP_Error( 'powerfolio_instagram_host', __( 'Invalid Instagram API host.', 'portfolio-elementor' ) );
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout'            => 10,
				'redirection'        => 0,
				'reject_unsafe_urls' => true,
			)
		);

		if ( is_wp_error( $response ) ) {
			// Transport errors can echo the request URL, which carries the token.
			return new WP_Error( 'powerfolio_instagram_http', self::strip_token_from_text( $response->get_error_message() ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( is_array( $body ) && isset( $body['error'] ) ) {
			$message = isset( $body['error']['message'] ) ? (string) $body['error']['message'] : __( 'Unknown Instagram API error.', 'portfolio-elementor' );
			return new WP_Error( 'powerfolio_instagram_api', self::strip_token_from_text( $message ), array( 'status' => $code ) );
		}

		if ( $code < 200 || $code >= 300 || ! is_array( $body ) ) {
			/* translators: %d: HTTP status code */
			return new WP_Error( 'powerfolio_instagram_http', sprintf( __( 'Unexpected response from the Instagram API (HTTP %d).', 'portfolio-elementor' ), $code ), array( 'status' => $code ) );
		}

		return $body;
	}

	/**
	 * Make sure a token never leaks through an error message.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	protected static function strip_token_from_text( $text ) {
		$settings = self::get_settings();
		if ( '' !== $settings['token'] ) {
			$text = str_replace( $settings['token'], '[token]', $text );
		}
		return $text;
	}

	/* -----------------------------------------------------------------
	 * Media
	 * -------------------------------------------------------------- */

	/**
	 * Transient key for a request (changes when the token or the cache time changes).
	 *
	 * @param int $limit Limit.
	 * @return string
	 */
	public static function get_cache_key( $limit ) {
		$settings = self::get_settings();
		return self::TRANSIENT_PREFIX . md5( $settings['token'] . '|' . $settings['cache_minutes'] . '|' . (int) $limit );
	}

	/**
	 * Recent media, normalized and cached.
	 *
	 * @param int $limit Number of posts (1-50).
	 * @return array|WP_Error List of normalized items.
	 */
	public static function get_media( $limit ) {
		if ( ! static::is_pro() ) {
			return new WP_Error( 'powerfolio_instagram_pro', __( 'Instagram source is a PRO feature.', 'portfolio-elementor' ) );
		}

		$settings = self::get_settings();
		if ( '' === $settings['token'] ) {
			return new WP_Error( 'powerfolio_instagram_no_token', __( 'No Instagram access token saved. Go to PowerFolio > Instagram.', 'portfolio-elementor' ) );
		}

		$limit = self::sanitize_limit( $limit );
		$key   = self::get_cache_key( $limit );

		$cached = get_transient( $key );
		if ( is_array( $cached ) && isset( $cached['items'] ) ) {
			if ( ! empty( $cached['error'] ) ) {
				return new WP_Error( 'powerfolio_instagram_api', $cached['error'] );
			}
			return $cached['items'];
		}

		$body = self::api_get(
			'/me/media',
			array(
				'fields'       => self::MEDIA_FIELDS,
				'limit'        => $limit,
				'access_token' => $settings['token'],
			)
		);

		if ( is_wp_error( $body ) ) {
			// Short negative cache so a broken token does not hit the API on every page view.
			set_transient( $key, array( 'items' => array(), 'error' => $body->get_error_message() ), self::ERROR_CACHE_SECONDS );
			self::set_status_error( 'fetch', $body->get_error_message() );
			return $body;
		}

		$items = self::parse_media( isset( $body['data'] ) ? $body['data'] : array() );
		$items = array_slice( $items, 0, $limit );

		// media_url is a signed URL that expires: never cache longer than configured.
		set_transient( $key, array( 'items' => $items, 'error' => '' ), $settings['cache_minutes'] * MINUTE_IN_SECONDS );

		$status = self::get_status();
		if ( ! empty( $status ) && 'fetch' === ( isset( $status['context'] ) ? $status['context'] : '' ) ) {
			self::clear_status();
		}

		return $items;
	}

	/**
	 * Normalize the API "data" list.
	 *
	 * IMAGE and CAROUSEL_ALBUM use media_url (the album cover is the first image).
	 * VIDEO uses thumbnail_url and always opens the post on Instagram.
	 *
	 * @param mixed $data API data.
	 * @return array
	 */
	public static function parse_media( $data ) {
		$items = array();
		if ( ! is_array( $data ) ) {
			return $items;
		}

		foreach ( $data as $media ) {
			if ( ! is_array( $media ) || empty( $media['id'] ) || empty( $media['media_type'] ) ) {
				continue;
			}

			$type  = strtoupper( (string) $media['media_type'] );
			$image = '';

			if ( 'IMAGE' === $type || 'CAROUSEL_ALBUM' === $type ) {
				$image = isset( $media['media_url'] ) ? $media['media_url'] : '';
			} elseif ( 'VIDEO' === $type ) {
				$image = isset( $media['thumbnail_url'] ) ? $media['thumbnail_url'] : '';
			} else {
				continue;
			}

			$image     = self::sanitize_remote_url( $image );
			$permalink = self::sanitize_remote_url( isset( $media['permalink'] ) ? $media['permalink'] : '' );

			if ( '' === $image ) {
				continue;
			}

			$items[] = array(
				'id'         => preg_replace( '/[^0-9A-Za-z_]/', '', (string) $media['id'] ),
				'media_type' => $type,
				'image'      => $image,
				'permalink'  => $permalink,
				'caption'    => self::truncate_caption( isset( $media['caption'] ) ? $media['caption'] : '' ),
				'timestamp'  => isset( $media['timestamp'] ) ? sanitize_text_field( (string) $media['timestamp'] ) : '',
			);
		}

		return $items;
	}

	/**
	 * Only http(s) URLs are accepted.
	 *
	 * @param mixed $url URL.
	 * @return string
	 */
	protected static function sanitize_remote_url( $url ) {
		if ( ! is_string( $url ) || '' === $url ) {
			return '';
		}
		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return '';
		}
		return esc_url_raw( $url, array( 'http', 'https' ) );
	}

	/**
	 * Caption as plain text, single line, truncated.
	 *
	 * @param mixed $caption Caption.
	 * @return string
	 */
	public static function truncate_caption( $caption ) {
		if ( ! is_string( $caption ) ) {
			return '';
		}
		$caption = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $caption ) ) );
		$length  = function_exists( 'mb_strlen' ) ? mb_strlen( $caption, 'UTF-8' ) : strlen( $caption );
		if ( $length > self::CAPTION_LENGTH ) {
			$caption = function_exists( 'mb_substr' ) ? mb_substr( $caption, 0, self::CAPTION_LENGTH, 'UTF-8' ) : substr( $caption, 0, self::CAPTION_LENGTH );
			$caption = rtrim( $caption ) . '…';
		}
		return $caption;
	}

	/* -----------------------------------------------------------------
	 * Gallery output
	 * -------------------------------------------------------------- */

	/**
	 * Whether these gallery settings ask for the Instagram source (and PRO is active).
	 * Free version always keeps the current media gallery.
	 *
	 * @param array $settings Gallery settings.
	 * @return bool
	 */
	public static function is_instagram_source( $settings ) {
		return is_array( $settings )
			&& isset( $settings['source'] )
			&& 'instagram' === $settings['source']
			&& static::is_pro();
	}

	/**
	 * Build the image gallery "list" from normalized Instagram items.
	 *
	 * @param array  $items     Normalized items.
	 * @param string $link_mode lightbox|instagram.
	 * @return array
	 */
	public static function build_gallery_list( $items, $link_mode ) {
		$link_mode = self::sanitize_link_mode( $link_mode );
		$list      = array();

		foreach ( $items as $item ) {
			$title    = esc_html( $item['caption'] );
			$is_video = ( 'VIDEO' === $item['media_type'] );
			$open_ig  = ( 'instagram' === $link_mode || $is_video ) && '' !== $item['permalink'];

			$list[] = array(
				'list_title'         => $title,
				'list_filter_tag'    => '',
				'list_description'   => '',
				'list_image'         => array(
					'id'     => '',
					'url'    => $item['image'],
					'alt'    => $title,
					'size'   => '',
					'source' => 'instagram',
				),
				'linkto'             => $open_ig ? 'link' : 'image',
				'list_external_link' => array(
					'url'               => $open_ig ? $item['permalink'] : '',
					'is_external'       => 1,
					'nofollow'          => 1,
					'custom_attributes' => '',
				),
			);
		}

		return $list;
	}

	/**
	 * Render the Image Gallery with Instagram items, reusing the gallery template.
	 *
	 * Errors: visitors get nothing, editors get a notice.
	 *
	 * @param array       $settings  Gallery settings.
	 * @param string|null $shortcode Shortcode tag (enqueues scripts) or null.
	 * @return string
	 */
	public static function render_gallery( $settings, $shortcode = null ) {
		$limit = self::sanitize_limit( isset( $settings['instagram_limit'] ) ? $settings['instagram_limit'] : self::DEFAULT_LIMIT );
		$link  = self::sanitize_link_mode( isset( $settings['instagram_link'] ) ? $settings['instagram_link'] : 'lightbox' );

		$items = self::get_media( $limit );

		if ( is_wp_error( $items ) ) {
			return self::editor_notice( $items->get_error_message() );
		}

		if ( empty( $items ) ) {
			return self::editor_notice( __( 'No Instagram posts found for this account.', 'portfolio-elementor' ) );
		}

		$settings['list']       = self::build_gallery_list( $items, $link );
		$settings['showfilter'] = 'no'; // Instagram posts have no tags to filter by.

		return Powerfolio_Portfolio::get_portfolio_shortcode_output( $settings, null, $shortcode, 'image_gallery' );
	}

	/**
	 * Notice shown only in editing contexts (Elementor editor, block editor preview, admin).
	 *
	 * @param string $message Message.
	 * @return string
	 */
	public static function editor_notice( $message ) {
		if ( ! static::is_editor_context() ) {
			return '';
		}
		return '<div class="elpt-instagram-notice" style="padding:12px 16px;border:1px solid #d63638;border-left-width:4px;background:#fff;color:#1e1e1e;font-size:13px;">'
			. '<strong>' . esc_html__( 'PowerFolio Instagram:', 'portfolio-elementor' ) . '</strong> '
			. esc_html( $message )
			. '</div>';
	}

	/**
	 * Whether the current request is an editing context for a user who can edit.
	 *
	 * @return bool
	 */
	public static function is_editor_context() {
		if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'edit_posts' ) ) {
			return false;
		}
		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return true;
		}
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->preview ) && \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			return true;
		}
		return false;
	}

	/**
	 * [powerfolio_gallery source="instagram"] shortcode.
	 *
	 * Only the Instagram source is available in the shortcode (the media library gallery
	 * is built in Elementor or Gutenberg). Free version outputs nothing.
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'source'          => 'media',
				'instagram_limit' => self::DEFAULT_LIMIT,
				'instagram_link'  => 'lightbox',
				'style'           => 'box',
				'columns'         => '3',
				'margin'          => 'yes',
				'hover'           => 'hover1',
				'zoom_effect'     => '',
				'hide_item_title' => 'no',
			),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE
		);

		$settings = array(
			'source'          => self::sanitize_source( $atts['source'] ),
			'instagram_limit' => self::sanitize_limit( $atts['instagram_limit'] ),
			'instagram_link'  => self::sanitize_link_mode( $atts['instagram_link'] ),
			'style'           => array_key_exists( $atts['style'], Powerfolio_Common_Settings::get_grid_options() ) ? $atts['style'] : 'box',
			'columns'         => in_array( (string) $atts['columns'], array( '2', '3', '4', '5', '6' ), true ) ? (string) $atts['columns'] : '3',
			'margin'          => ( 'no' === $atts['margin'] ) ? 'no' : 'yes',
			'hover'           => array_key_exists( $atts['hover'], Powerfolio_Common_Settings::get_hover_options() ) ? $atts['hover'] : 'hover1',
			'zoom_effect'     => ( 'yes' === $atts['zoom_effect'] ) ? 'elpt-zoom-effect' : '',
			'hide_item_title' => ( 'yes' === $atts['hide_item_title'] ) ? 'yes' : 'no',
			'showfilter'      => 'no',
			'showallbtn'      => 'no',
			'tax_text'        => '',
			'pagination'      => '',
			'element_id'      => '',
			'list'            => array(),
		);

		if ( ! self::is_instagram_source( $settings ) ) {
			return '';
		}

		return self::render_gallery( $settings, self::SHORTCODE );
	}

	/* -----------------------------------------------------------------
	 * Elementor controls
	 * -------------------------------------------------------------- */

	/**
	 * Add the "Source" controls to the Image Gallery widget (called after the "list" control).
	 *
	 * @param \Elementor\Widget_Base $widget Widget.
	 */
	public static function register_elementor_controls( $widget ) {
		if ( ! method_exists( $widget, 'start_injection' ) || ! method_exists( $widget, 'update_control' ) ) {
			return; // Very old Elementor: keep the widget exactly as before.
		}

		$widget->start_injection(
			array(
				'type' => 'control',
				'at'   => 'before',
				'of'   => 'list',
			)
		);

		if ( static::is_pro() ) {
			$widget->add_control(
				'source',
				array(
					'label'   => __( 'Images source', 'portfolio-elementor' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => 'media',
					'options' => array(
						'media'     => __( 'Media library', 'portfolio-elementor' ),
						'instagram' => __( 'Instagram', 'portfolio-elementor' ),
					),
				)
			);

			$widget->add_control(
				'instagram_limit',
				array(
					'label'     => __( 'Instagram: number of posts', 'portfolio-elementor' ),
					'type'      => \Elementor\Controls_Manager::NUMBER,
					'default'   => self::DEFAULT_LIMIT,
					'min'       => self::MIN_LIMIT,
					'max'       => self::MAX_LIMIT,
					'step'      => 1,
					'condition' => array( 'source' => 'instagram' ),
				)
			);

			$widget->add_control(
				'instagram_link',
				array(
					'label'     => __( 'Instagram: image links to', 'portfolio-elementor' ),
					'type'      => \Elementor\Controls_Manager::SELECT,
					'default'   => 'lightbox',
					'options'   => array(
						'lightbox'  => __( 'Image (with lightbox)', 'portfolio-elementor' ),
						'instagram' => __( 'Post on Instagram (new tab)', 'portfolio-elementor' ),
					),
					'condition' => array( 'source' => 'instagram' ),
				)
			);

			$widget->add_control(
				'instagram_note',
				array(
					'type'            => \Elementor\Controls_Manager::RAW_HTML,
					'raw'             => self::get_setup_hint_html(),
					'content_classes' => 'elementor-descriptor',
					'condition'       => array( 'source' => 'instagram' ),
				)
			);
		} else {
			$widget->add_control(
				'instagram_pro_note',
				array(
					'label'           => '',
					'type'            => \Elementor\Controls_Manager::RAW_HTML,
					'raw'             => '<p style="margin-bottom:6px;"><strong>' . esc_html__( 'Instagram as images source', 'portfolio-elementor' ) . '</strong> 🔒 ' . esc_html__( '(PRO)', 'portfolio-elementor' ) . '</p>'
						. '<p>' . esc_html__( 'Show your latest Instagram posts in this gallery. Available in the PRO version.', 'portfolio-elementor' ) . '</p>',
					'content_classes' => 'elementor-descriptor',
				)
			);
		}

		$widget->end_injection();

		if ( static::is_pro() ) {
			// The manual items are not used when the source is Instagram.
			$widget->update_control( 'list', array( 'condition' => array( 'source!' => 'instagram' ) ) );
		}
	}

	/**
	 * Small hint with the settings link (for editors).
	 *
	 * @return string
	 */
	protected static function get_setup_hint_html() {
		$url = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
		if ( self::has_token() ) {
			$text = __( 'Posts come from the account connected in PowerFolio > Instagram.', 'portfolio-elementor' );
		} else {
			$text = __( 'No Instagram account connected yet. Add your access token in PowerFolio > Instagram.', 'portfolio-elementor' );
		}
		return esc_html( $text ) . ' <a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open settings', 'portfolio-elementor' ) . '</a>';
	}

	/**
	 * Data for the block editor (no token, only state).
	 */
	public static function enqueue_block_editor_data() {
		if ( ! wp_script_is( 'portfolio-block-js', 'registered' ) && ! wp_script_is( 'portfolio-block-js', 'enqueued' ) ) {
			return;
		}
		wp_localize_script(
			'portfolio-block-js',
			'powerfolioInstagramData',
			array(
				'connected'   => self::has_token(),
				'settingsUrl' => admin_url( 'admin.php?page=' . self::PAGE_SLUG ),
			)
		);
	}

	/* -----------------------------------------------------------------
	 * Admin
	 * -------------------------------------------------------------- */

	/**
	 * Submenu under PowerFolio.
	 */
	public static function register_admin_page() {
		add_submenu_page(
			self::PARENT_SLUG,
			__( 'Instagram', 'portfolio-elementor' ),
			__( 'Instagram', 'portfolio-elementor' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_admin_page' )
		);
	}

	/**
	 * Register the option. Created with autoload off.
	 */
	public static function register_settings() {
		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
				'show_in_rest'      => false,
			)
		);

		if ( false === get_option( self::OPTION, false ) && current_user_can( 'manage_options' ) ) {
			add_option( self::OPTION, self::get_defaults(), '', 'no' );
		}
	}

	/**
	 * Keep the option (it holds the token) out of the autoloaded options, even if it was
	 * created some other way. WordPress 6.4+.
	 */
	protected static function ensure_no_autoload() {
		if ( function_exists( 'wp_set_option_autoload' ) && false !== get_option( self::OPTION, false ) ) {
			wp_set_option_autoload( self::OPTION, false );
		}
	}

	/**
	 * Settings page.
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		self::ensure_no_autoload();

		$settings = self::get_settings();
		$status   = self::get_status();
		$has      = '' !== $settings['token'];
		$name     = self::OPTION;
		?>
		<div class="wrap powerfolio-instagram-settings">
			<h1><?php esc_html_e( 'PowerFolio: Instagram', 'portfolio-elementor' ); ?></h1>
			<p><?php esc_html_e( 'Show your latest Instagram posts in the Image Gallery (Elementor widget, Gutenberg block or the [powerfolio_gallery source="instagram"] shortcode).', 'portfolio-elementor' ); ?></p>

			<?php if ( ! empty( $status['message'] ) ) : ?>
				<div class="notice notice-error inline"><p><strong><?php esc_html_e( 'Last error:', 'portfolio-elementor' ); ?></strong> <?php echo esc_html( $status['message'] ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="options.php" autocomplete="off">
				<?php settings_fields( self::SETTINGS_GROUP ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="powerfolio-ig-token"><?php esc_html_e( 'Access token', 'portfolio-elementor' ); ?></label></th>
						<td>
							<?php if ( $has ) : ?>
								<p><code class="powerfolio-ig-token-mask"><?php echo esc_html( self::mask_token( $settings['token'] ) ); ?></code>
								<?php if ( $settings['expires_at'] ) : ?>
									&nbsp;<span class="description">
									<?php
									/* translators: %s: date */
									echo esc_html( sprintf( __( 'Expires around %s (renewed automatically every week).', 'portfolio-elementor' ), date_i18n( get_option( 'date_format' ), (int) $settings['expires_at'] + (int) ( (float) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) ) ) );
									?>
									</span>
								<?php endif; ?>
								</p>
							<?php endif; ?>
							<input type="password" id="powerfolio-ig-token" name="<?php echo esc_attr( $name ); ?>[token_new]" value="" class="regular-text" autocomplete="new-password" spellcheck="false" placeholder="<?php echo esc_attr( $has ? __( 'Paste a new token to replace the current one', 'portfolio-elementor' ) : __( 'Paste your long-lived access token', 'portfolio-elementor' ) ); ?>" />
							<?php if ( $has ) : ?>
								<p><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[remove_token]" value="1" /> <?php esc_html_e( 'Remove the saved token', 'portfolio-elementor' ); ?></label></p>
							<?php else : ?>
								<input type="hidden" name="<?php echo esc_attr( $name ); ?>[remove_token]" value="" />
							<?php endif; ?>
							<p class="description"><?php esc_html_e( 'The token is stored only on this site and is never shown again in full.', 'portfolio-elementor' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="powerfolio-ig-cache"><?php esc_html_e( 'Cache (minutes)', 'portfolio-elementor' ); ?></label></th>
						<td>
							<input type="number" id="powerfolio-ig-cache" name="<?php echo esc_attr( $name ); ?>[cache_minutes]" value="<?php echo esc_attr( $settings['cache_minutes'] ); ?>" min="<?php echo esc_attr( self::MIN_CACHE_MINUTES ); ?>" max="<?php echo esc_attr( self::MAX_CACHE_MINUTES ); ?>" step="1" class="small-text" />
							<p class="description">
							<?php
							/* translators: 1: default minutes, 2: minimum minutes */
							echo esc_html( sprintf( __( 'How long the posts are kept before asking Instagram again. Default %1$d, minimum %2$d.', 'portfolio-elementor' ), self::DEFAULT_CACHE_MINUTES, self::MIN_CACHE_MINUTES ) );
							?>
							</p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<h2><?php esc_html_e( 'Test connection', 'portfolio-elementor' ); ?></h2>
			<p>
				<button type="button" class="button" id="powerfolio-ig-test" <?php disabled( ! $has ); ?>><?php esc_html_e( 'Test connection', 'portfolio-elementor' ); ?></button>
				<span id="powerfolio-ig-test-result" aria-live="polite" style="margin-left:8px;"></span>
			</p>

			<h2><?php esc_html_e( 'How to get your access token', 'portfolio-elementor' ); ?></h2>
			<ol>
				<li><?php esc_html_e( 'Your Instagram account must be a Business or Creator (professional) account.', 'portfolio-elementor' ); ?></li>
				<li><?php esc_html_e( 'In Meta for Developers, create an app of the "Business" type and add the Instagram product.', 'portfolio-elementor' ); ?></li>
				<li><?php esc_html_e( 'In the app dashboard, open Instagram > API setup with Instagram business login.', 'portfolio-elementor' ); ?></li>
				<li><?php esc_html_e( 'Add your Instagram account, click "Generate token" next to it and log in to Instagram.', 'portfolio-elementor' ); ?></li>
				<li><?php esc_html_e( 'Copy the token (it is long-lived, valid for 60 days), paste it above and save. PowerFolio renews it automatically.', 'portfolio-elementor' ); ?></li>
			</ol>
			<p><a href="https://developers.facebook.com/docs/instagram-platform/instagram-api-with-instagram-login/get-started" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Meta documentation: Instagram API with Instagram Login', 'portfolio-elementor' ); ?></a></p>
		</div>
		<script>
		( function () {
			var btn = document.getElementById( 'powerfolio-ig-test' );
			var out = document.getElementById( 'powerfolio-ig-test-result' );
			if ( ! btn || ! out ) { return; }
			btn.addEventListener( 'click', function () {
				out.textContent = <?php echo wp_json_encode( __( 'Testing…', 'portfolio-elementor' ) ); ?>;
				out.style.color = '';
				var body = new URLSearchParams();
				body.append( 'action', <?php echo wp_json_encode( self::AJAX_TEST ); ?> );
				body.append( '_ajax_nonce', <?php echo wp_json_encode( wp_create_nonce( self::AJAX_TEST ) ); ?> );
				fetch( <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, { method: 'POST', credentials: 'same-origin', body: body } )
					.then( function ( r ) { return r.json(); } )
					.then( function ( res ) {
						var msg = res && res.data && res.data.message ? res.data.message : '';
						out.textContent = msg;
						out.style.color = res && res.success ? '#008a20' : '#d63638';
					} )
					.catch( function () {
						out.textContent = <?php echo wp_json_encode( __( 'Request failed.', 'portfolio-elementor' ) ); ?>;
						out.style.color = '#d63638';
					} );
			} );
		} )();
		</script>
		<?php
	}

	/**
	 * AJAX: test the saved token, return username and account type.
	 */
	public static function ajax_test_connection() {
		check_ajax_referer( self::AJAX_TEST );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'portfolio-elementor' ) ), 403 );
		}

		$result = self::test_connection();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				/* translators: 1: username, 2: account type */
				'message'      => sprintf( __( 'Connected as @%1$s (%2$s account).', 'portfolio-elementor' ), $result['username'], $result['account_type'] ),
				'username'     => $result['username'],
				'account_type' => $result['account_type'],
			)
		);
	}

	/**
	 * Call /me with the saved token.
	 *
	 * @return array|WP_Error username + account_type.
	 */
	public static function test_connection() {
		$settings = self::get_settings();
		if ( '' === $settings['token'] ) {
			return new WP_Error( 'powerfolio_instagram_no_token', __( 'No Instagram access token saved.', 'portfolio-elementor' ) );
		}

		$body = self::api_get(
			'/me',
			array(
				'fields'       => 'user_id,username,account_type',
				'access_token' => $settings['token'],
			)
		);

		if ( is_wp_error( $body ) ) {
			self::set_status_error( 'fetch', $body->get_error_message() );
			return $body;
		}

		// Some responses wrap the user in "data".
		if ( isset( $body['data'][0] ) && is_array( $body['data'][0] ) ) {
			$body = $body['data'][0];
		}

		if ( empty( $body['username'] ) ) {
			return new WP_Error( 'powerfolio_instagram_me', __( 'Unexpected response from the Instagram API.', 'portfolio-elementor' ) );
		}

		self::clear_status();

		return array(
			'username'     => sanitize_text_field( (string) $body['username'] ),
			'account_type' => isset( $body['account_type'] ) ? sanitize_text_field( (string) $body['account_type'] ) : __( 'unknown', 'portfolio-elementor' ),
		);
	}

	/**
	 * Admin-only notice when the token failed or expired.
	 */
	public static function admin_notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && false !== strpos( (string) $screen->id, self::PAGE_SLUG ) ) {
			return; // The settings page shows the error itself.
		}

		$settings = self::get_settings();
		$status   = self::get_status();
		$message  = '';

		if ( '' !== $settings['token'] && $settings['expires_at'] && $settings['expires_at'] < time() ) {
			$message = __( 'Your Instagram access token has expired. Generate a new one and save it.', 'portfolio-elementor' );
		} elseif ( '' !== $settings['token'] && ! empty( $status['message'] ) ) {
			$message = $status['message'];
		}

		if ( '' === $message ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
			esc_html__( 'PowerFolio Instagram:', 'portfolio-elementor' ),
			esc_html( $message ),
			esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ),
			esc_html__( 'Check the settings', 'portfolio-elementor' )
		);
	}

	/**
	 * Privacy policy suggestion.
	 */
	public static function add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$content = '<p class="privacy-policy-tutorial">' . esc_html__( 'Suggested text if you use the PowerFolio Instagram gallery:', 'portfolio-elementor' ) . '</p>'
			. '<p>' . esc_html__( 'This site shows images from our Instagram account. These images are loaded from the servers of Meta Platforms (Instagram content delivery network). When you view a page with this gallery, your browser connects to Meta servers, which may receive your IP address and browser information. See the Instagram Data Policy: https://privacycenter.instagram.com/policy', 'portfolio-elementor' ) . '</p>';

		wp_add_privacy_policy_content( 'PowerFolio (Instagram)', wp_kses_post( $content ) );
	}

	/* -----------------------------------------------------------------
	 * Token refresh (wp-cron, weekly)
	 * -------------------------------------------------------------- */

	/**
	 * "weekly" schedule for WordPress < 5.4 (core has it since 5.4).
	 *
	 * @param array $schedules Cron schedules.
	 * @return array
	 */
	public static function add_weekly_schedule( $schedules ) {
		if ( is_array( $schedules ) && ! isset( $schedules['weekly'] ) ) {
			$schedules['weekly'] = array(
				'interval' => WEEK_IN_SECONDS,
				'display'  => __( 'Once Weekly', 'portfolio-elementor' ),
			);
		}
		return $schedules;
	}

	/**
	 * Schedule the weekly refresh while a token exists.
	 */
	public static function maybe_schedule_refresh() {
		$scheduled = wp_next_scheduled( self::CRON_HOOK );
		if ( self::has_token() ) {
			if ( ! $scheduled ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', self::CRON_HOOK );
			}
		} elseif ( $scheduled ) {
			wp_clear_scheduled_hook( self::CRON_HOOK );
		}
	}

	/**
	 * Remove the scheduled refresh.
	 */
	public static function unschedule_refresh() {
		if ( wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_clear_scheduled_hook( self::CRON_HOOK );
		}
	}

	/**
	 * Whether the token should be refreshed now.
	 *
	 * @param array    $settings Settings.
	 * @param int|null $now      Timestamp.
	 * @return bool
	 */
	public static function needs_refresh( $settings, $now = null ) {
		$now = null === $now ? time() : (int) $now;
		if ( empty( $settings['token'] ) ) {
			return false;
		}
		if ( ! empty( $settings['token_saved_at'] ) && ( $now - (int) $settings['token_saved_at'] ) < self::MIN_TOKEN_AGE ) {
			return false;
		}
		$expires_at = (int) $settings['expires_at'];
		return 0 === $expires_at || ( $expires_at - $now ) < self::REFRESH_WINDOW;
	}

	/**
	 * Cron callback: refresh the long-lived token when it is close to expiring.
	 *
	 * @param bool $force Refresh even if it is not close to expiring.
	 * @return bool|WP_Error True when refreshed, false when not needed.
	 */
	public static function maybe_refresh_token( $force = false ) {
		if ( ! static::is_pro() ) {
			return false;
		}

		$settings = self::get_settings();
		if ( '' === $settings['token'] || ( ! $force && ! self::needs_refresh( $settings ) ) ) {
			return false;
		}

		$body = self::api_get(
			'/refresh_access_token',
			array(
				'grant_type'   => 'ig_refresh_token',
				'access_token' => $settings['token'],
			)
		);

		if ( ! is_wp_error( $body ) && empty( $body['access_token'] ) ) {
			$body = new WP_Error( 'powerfolio_instagram_refresh', __( 'The Instagram API did not return a new token.', 'portfolio-elementor' ) );
		}

		if ( is_wp_error( $body ) ) {
			/* translators: %s: error message */
			self::set_status_error( 'refresh', sprintf( __( 'Could not renew the access token: %s', 'portfolio-elementor' ), $body->get_error_message() ) );
			return $body;
		}

		$now                        = time();
		$settings['token']          = self::sanitize_token( $body['access_token'] );
		$settings['token_saved_at'] = $now;
		$settings['expires_at']     = $now + ( ! empty( $body['expires_in'] ) ? absint( $body['expires_in'] ) : self::TOKEN_LIFETIME );

		self::save_settings( $settings );
		self::clear_status();

		return true;
	}
}
