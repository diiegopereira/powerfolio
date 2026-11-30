<?php
/**
 * Llamly cross-sell inside the Powerfolio admin.
 *
 * - Dismissible card on the Powerfolio panel.
 * - Notice after install/update, only on Powerfolio screens, once per version.
 * - "Build with AI" submenu (Llamly Pro page with a demo video).
 * - Install/Activate button that uses the native WordPress install flow
 *   (nothing is installed without a click).
 *
 * @package PowerFolio
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Powerfolio_Llamly_Promo' ) ) {

	class Powerfolio_Llamly_Promo {

		const SLUG           = 'llamly';
		const BASENAME       = 'llamly/llamly.php';
		const WPORG_URL      = 'https://wordpress.org/plugins/llamly/?utm_source=powerfolio&utm_medium=plugin&utm_campaign=crosssell&utm_content=llamly-wporg';
		const MENU_PARENT    = 'elementor_portfolio';
		const MENU_SLUG      = 'powerfolio-build-with-ai';
		const VIDEO_URL      = 'https://www.youtube-nocookie.com/embed/4n19zteNrhk';
		const CARD_META      = 'powerfolio_llamly_card_dismissed';
		const NOTICE_META    = 'powerfolio_llamly_notice_dismissed_version';
		const WIDE_META      = 'powerfolio_llamly_notice_wide_dismissed';
		const NONCE_ACTION   = 'powerfolio_llamly_dismiss';
		const AJAX_ACTION    = 'powerfolio_llamly_dismiss';

		const STATE_ACTIVE   = 'active';
		const STATE_ACTIVATE = 'activate';
		const STATE_INSTALL  = 'install';
		const STATE_LINK     = 'link';

		/**
		 * Whether the button assets are needed on the current request.
		 *
		 * @var bool
		 */
		protected static $needs_assets = false;

		/**
		 * Cached Powerfolio version.
		 *
		 * @var string|null
		 */
		protected static $plugin_version = null;

		/**
		 * Hook everything (admin only).
		 */
		public static function init() {
			add_action( 'admin_menu', array( __CLASS__, 'register_submenu' ), 11 );
			add_action( 'admin_notices', array( __CLASS__, 'render_notice' ) );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_assets' ) );
			add_action( 'admin_footer', array( __CLASS__, 'print_footer' ) );
			add_action( 'wp_ajax_' . self::AJAX_ACTION, array( __CLASS__, 'ajax_dismiss' ) );
		}

		/* ---------------------------------------------------------------------
		 * State
		 * ------------------------------------------------------------------ */

		/**
		 * Load wp-admin/includes/plugin.php when needed.
		 */
		protected static function load_plugin_functions() {
			if ( ! function_exists( 'is_plugin_active' ) || ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
		}

		/**
		 * Is Llamly active on this site (or network)?
		 *
		 * @return bool
		 */
		public static function is_llamly_active() {
			self::load_plugin_functions();
			if ( is_plugin_active( self::BASENAME ) ) {
				return true;
			}
			return function_exists( 'is_plugin_active_for_network' ) && is_multisite() && is_plugin_active_for_network( self::BASENAME );
		}

		/**
		 * Is Llamly installed (active or not)?
		 *
		 * @return bool
		 */
		public static function is_llamly_installed() {
			if ( defined( 'WP_PLUGIN_DIR' ) && file_exists( WP_PLUGIN_DIR . '/' . self::BASENAME ) ) {
				return true;
			}
			self::load_plugin_functions();
			$plugins = get_plugins();
			return is_array( $plugins ) && isset( $plugins[ self::BASENAME ] );
		}

		/**
		 * Can the current site install plugins at all?
		 *
		 * @return bool
		 */
		protected static function file_mods_allowed() {
			if ( function_exists( 'wp_is_file_mod_allowed' ) ) {
				return (bool) wp_is_file_mod_allowed( 'powerfolio_llamly_install' );
			}
			return ! ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS );
		}

		/**
		 * Button state for the current user.
		 *
		 * @return string One of the STATE_* constants.
		 */
		public static function get_button_state() {
			if ( self::is_llamly_active() ) {
				return self::STATE_ACTIVE;
			}
			if ( self::is_llamly_installed() ) {
				return current_user_can( 'activate_plugins' ) ? self::STATE_ACTIVATE : self::STATE_LINK;
			}
			if ( current_user_can( 'install_plugins' ) && self::file_mods_allowed() ) {
				return self::STATE_INSTALL;
			}
			return self::STATE_LINK;
		}

		/**
		 * Native activation URL (nonce "activate-plugin_llamly/llamly.php").
		 *
		 * @return string
		 */
		public static function get_activate_url() {
			$url = self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( self::BASENAME ) );
			return wp_nonce_url( $url, 'activate-plugin_' . self::BASENAME );
		}

		/**
		 * Current Powerfolio version, read from the main plugin header.
		 *
		 * @return string
		 */
		public static function get_plugin_version() {
			if ( null === self::$plugin_version ) {
				$data                 = get_file_data( dirname( __DIR__ ) . '/portfolio-elementor.php', array( 'Version' => 'Version' ) );
				self::$plugin_version = ! empty( $data['Version'] ) ? (string) $data['Version'] : '';
			}
			return self::$plugin_version;
		}

		/* ---------------------------------------------------------------------
		 * (e) Install / Activate button
		 * ------------------------------------------------------------------ */

		/**
		 * Install/Activate button HTML for the current user.
		 *
		 * - Llamly active: empty string.
		 * - Installed and inactive + activate_plugins: "Activate Llamly" (native nonce link).
		 * - Not installed + install_plugins: "Install Llamly Free" (wp.updates on click).
		 * - Otherwise: link to the WordPress.org page.
		 *
		 * @return string
		 */
		public static function render_install_button() {
			$state = self::get_button_state();

			switch ( $state ) {
				case self::STATE_ACTIVE:
					return '';

				case self::STATE_ACTIVATE:
					return '<a class="button button-primary powerfolio-llamly-activate" href="' . esc_url( self::get_activate_url() ) . '">'
						. esc_html__( 'Activate Llamly', 'portfolio-elementor' )
						. '</a>';

				case self::STATE_INSTALL:
					self::$needs_assets = true;
					return '<span class="powerfolio-llamly-button-wrap">'
						. '<button type="button" class="button button-primary powerfolio-llamly-install" data-slug="' . esc_attr( self::SLUG ) . '" data-label="' . esc_attr__( 'Install Llamly Free', 'portfolio-elementor' ) . '">'
						. esc_html__( 'Install Llamly Free', 'portfolio-elementor' )
						. '</button>'
						. '<span class="powerfolio-llamly-install-status" role="status" aria-live="polite"></span>'
						. '</span>';

				default:
					return '<a class="button button-primary powerfolio-llamly-wporg" href="' . esc_url( self::WPORG_URL ) . '" target="_blank" rel="noopener">'
						. esc_html__( 'Install Llamly Free', 'portfolio-elementor' )
						. '</a>';
			}
		}

		/* ---------------------------------------------------------------------
		 * (a) Panel card
		 * ------------------------------------------------------------------ */

		/**
		 * Has the current user dismissed the panel card?
		 *
		 * @return bool
		 */
		public static function is_card_dismissed() {
			return (bool) get_user_meta( get_current_user_id(), self::CARD_META, true );
		}

		/**
		 * Panel card HTML ('' when dismissed).
		 *
		 * @return string
		 */
		public static function get_panel_card_html() {
			self::$needs_assets = true;

			$main_file = dirname( __DIR__ ) . '/portfolio-elementor.php';
			$arrow     = '<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="18" height="18"><path d="M5 12h14M12 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

			$html  = '<style>'
				. '.pf-lc{position:relative;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,340px);gap:32px;align-items:center;padding:24px;margin-bottom:15px;background:#fff;border:1px solid #c3c4c7;border-radius:8px;box-sizing:border-box;}'
				. '.pf-lc-main{display:flex;gap:24px;align-items:center;}'
				. '.pf-lc-llama{flex:0 0 175px;width:175px;height:auto;}'
				. '.pf-lc-eyebrow{margin:0 0 6px;font-size:12px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:#646970;}'
				. '.pf-lc h2.pf-lc-title{margin:0 0 12px;padding:0;font-size:22px;line-height:1.3;}'
				. '.pf-lc-desc{margin:0 0 12px;font-size:14px;color:#3c434a;}'
				. '.pf-lc-list{margin:0 0 18px;padding:0;list-style:none;}'
				. '.pf-lc-list li{position:relative;margin:0 0 6px;padding-left:26px;font-size:14px;line-height:1.5;}'
				. '.pf-lc-list li .dashicons{position:absolute;left:0;top:1px;color:#00a32a;}'
				. '.pf-lc .pf-lc-pro-btn{display:inline-flex;align-items:center;gap:10px;min-height:46px;padding:0 24px;background:#2EE6A6;border-color:#2EE6A6;color:#06352A;font-size:16px;font-weight:600;border-radius:8px;}'
				. '.pf-lc .pf-lc-pro-btn:hover,.pf-lc .pf-lc-pro-btn:focus{background:#5CF0BD;border-color:#5CF0BD;color:#06352A;}'
				. '.pf-lc .pf-lc-pro-btn:focus{box-shadow:0 0 0 2px #fff,0 0 0 4px #06352A;outline:2px solid transparent;}'
				. '.pf-lc-bonus{display:flex;align-items:center;flex-wrap:wrap;gap:8px;margin:10px 0 0;font-size:14px;font-weight:600;color:#3c434a;}'
				. '.pf-lc-badge{display:inline-block;padding:2px 8px;border-radius:999px;background:#FFE8A3;color:#6B4A00;font-size:11px;font-weight:700;line-height:1.6;letter-spacing:.04em;text-transform:uppercase;}'
				. '.pf-lc-free{display:flex;align-items:center;flex-wrap:wrap;gap:10px;margin:16px 0 0;padding-top:14px;border-top:1px solid #f0f0f1;font-size:13px;color:#646970;}'
				. '.pf-lc-free .button-primary{background:#fff;color:#2271b1;border-color:#2271b1;}.pf-lc-free .button-primary:hover,.pf-lc-free .button-primary:focus{background:#f0f6fc;color:#135e96;border-color:#135e96;}.pf-lc-video{position:relative;display:block;width:100%;padding:0;border:0;border-radius:8px;overflow:hidden;background:#000;cursor:pointer;aspect-ratio:16/9;}'
				. '.pf-lc-video img{display:block;width:100%;height:100%;object-fit:cover;transition:opacity .15s ease;}'
				. '.pf-lc-video:hover img{opacity:.85;}'
				. '.pf-lc-play{position:absolute;top:50%;left:50%;width:68px;height:68px;margin:-34px 0 0 -34px;border-radius:50%;background:rgba(0,0,0,.65);display:flex;align-items:center;justify-content:center;}'
				. '.pf-lc-play:before{content:"";margin-left:6px;border-style:solid;border-width:13px 0 13px 22px;border-color:transparent transparent transparent #fff;}'
				. '.pf-lc-video:focus{outline:2px solid #2271b1;outline-offset:2px;}'
				. '.pf-lc-modal{position:fixed;inset:0;z-index:100000;display:none;align-items:center;justify-content:center;padding:24px;background:rgba(0,0,0,.8);}'
				. '.pf-lc-modal.is-open{display:flex;}'
				. '.pf-lc-modal-box{position:relative;width:100%;max-width:1100px;aspect-ratio:16/9;background:#000;}'
				. '.pf-lc-modal-box iframe{position:absolute;inset:0;width:100%;height:100%;border:0;}'
				. '.pf-lc-modal-close{position:absolute;top:-40px;right:0;padding:4px 8px;border:0;background:none;color:#fff;font-size:28px;line-height:1;cursor:pointer;}'
				. '@media screen and (max-width:960px){.pf-lc{grid-template-columns:minmax(0,1fr);padding:20px 16px;}.pf-lc-llama{flex-basis:90px;width:90px;}}'
				. '</style>';

			$html .= '<div class="powerfolio-llamly-card pf-lc" data-type="card">';
			$html .= '<div class="pf-lc-main">';
			$html .= '<img class="powerfolio-llamly-card-llama pf-lc-llama" src="' . esc_url( self::get_hero_llama_url() ) . '" alt="" width="96" height="139" />';
			$html .= '<div>';
			$html .= '<p class="pf-lc-eyebrow">' . esc_html__( 'New from the Powerfolio team: Llamly AI', 'portfolio-elementor' ) . '</p>';
			$html .= '<h2 class="pf-lc-title">' . esc_html__( 'AI can now build entire sites and pages in Elementor', 'portfolio-elementor' ) . '</h2>';
			$html .= '<ul class="pf-lc-list">';
			foreach ( self::get_bullets() as $bullet ) {
				$html .= '<li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>' . esc_html( $bullet ) . '</li>';
			}
			$html .= '</ul>';
			$html .= '<p style="margin:0;"><a class="button pf-lc-pro-btn powerfolio-llamly-pro-link" href="' . esc_url( Powerfolio_Common_Settings::get_llamly_pro_url( 'panel-card' ) ) . '" target="_blank" rel="noopener">'
				. esc_html__( 'Get Llamly AI PRO', 'portfolio-elementor' ) . $arrow . '</a></p>';
			$html .= '<p class="pf-lc-bonus">' . esc_html__( 'And get Powerfolio PRO for free', 'portfolio-elementor' ) . ' <span class="pf-lc-badge">' . esc_html__( 'Limited time', 'portfolio-elementor' ) . '</span></p>';
			$html .= '</div>';
			$html .= '</div>';
			$html .= '<button type="button" class="pf-lc-video" data-video="' . esc_url( self::VIDEO_URL . '?autoplay=1&rel=0' ) . '" aria-label="' . esc_attr__( 'Play the Llamly demo video', 'portfolio-elementor' ) . '">'
				. '<img src="' . esc_url( plugins_url( 'assets/img/llamly-video-thumb.jpg', $main_file ) ) . '" alt="" width="640" height="360" loading="lazy" />'
				. '<span class="pf-lc-play" aria-hidden="true"></span>'
				. '</button>';
			$html .= '</div>';
			$html .= '<div class="pf-lc-modal" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Llamly demo', 'portfolio-elementor' ) . '">'
				. '<div class="pf-lc-modal-box"><button type="button" class="pf-lc-modal-close" aria-label="' . esc_attr__( 'Close', 'portfolio-elementor' ) . '">&times;</button></div>'
				. '</div>';

			return $html;
		}

		/**
		 * Llamly Pro bullets shared by the panel card and the Build with AI page.
		 *
		 * @return string[]
		 */
		public static function get_bullets() {
			return array(
				__( 'Build from scratch, or turn an image or link into a page.', 'portfolio-elementor' ),
				__( 'Manage your whole site from your AI, with undo and history.', 'portfolio-elementor' ),
				__( 'Use your existing AI subscription. No API keys needed.', 'portfolio-elementor' ),
			);
		}

		/**
		 * Echo the panel card (called from includes/panel.php).
		 */
		public static function render_panel_card() {
			echo self::get_panel_card_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while building.
		}

		/* ---------------------------------------------------------------------
		 * (b) Notice after install/update
		 * ------------------------------------------------------------------ */

		/**
		 * Is the given screen a Powerfolio screen?
		 *
		 * Panel and its submenus (including the Freemius ones), the portfolio
		 * list/edit screens and the portfolio category taxonomy.
		 *
		 * @param WP_Screen|object|null $screen Screen object.
		 * @return bool
		 */
		public static function is_powerfolio_screen( $screen ) {
			if ( ! is_object( $screen ) ) {
				return false;
			}

			$id = isset( $screen->id ) ? (string) $screen->id : '';

			if ( 'toplevel_page_' . self::MENU_PARENT === $id ) {
				return true;
			}
			if ( false !== strpos( $id, '_page_' . self::MENU_PARENT ) || false !== strpos( $id, '_page_' . self::MENU_SLUG ) ) {
				return true;
			}
			if ( isset( $screen->post_type ) && 'elemenfolio' === $screen->post_type ) {
				return true;
			}
			if ( isset( $screen->taxonomy ) && 'elemenfoliocategory' === $screen->taxonomy ) {
				return true;
			}

			return false;
		}

		/**
		 * Dashboard or Plugins screen (outside Powerfolio)?
		 *
		 * @param WP_Screen|object|null $screen Screen object.
		 * @return bool
		 */
		public static function is_wide_screen( $screen ) {
			return is_object( $screen ) && isset( $screen->id ) && in_array( (string) $screen->id, array( 'dashboard', 'plugins' ), true );
		}

		/**
		 * Should the notice be shown to the current user?
		 *
		 * Powerfolio screens: once per plugin version. Dashboard and Plugins:
		 * until the user dismisses it once, then never again.
		 *
		 * @param WP_Screen|object|null $screen Screen object.
		 * @return bool
		 */
		public static function should_show_notice( $screen ) {
			$wide = self::is_wide_screen( $screen );
			if ( ! $wide && ! self::is_powerfolio_screen( $screen ) ) {
				return false;
			}
			if ( $wide && get_user_meta( get_current_user_id(), self::WIDE_META, true ) ) {
				return false;
			}
			// The panel already shows the Llamly card; keep the notice off there.
			if ( isset( $screen->id ) && 'toplevel_page_' . self::MENU_PARENT === (string) $screen->id ) {
				return false;
			}
			if ( ! current_user_can( 'install_plugins' ) && ! current_user_can( 'activate_plugins' ) ) {
				return false;
			}
			$version = self::get_plugin_version();
			if ( ! $wide && '' !== $version && get_user_meta( get_current_user_id(), self::NOTICE_META, true ) === $version ) {
				return false;
			}
			return self::STATE_ACTIVE !== self::get_button_state();
		}

		/**
		 * Notice HTML.
		 *
		 * @return string
		 */
		public static function get_notice_html() {
			self::$needs_assets = true;

			$html  = '<style>'
				. '.powerfolio-llamly-notice.pf-ln{display:flex;align-items:center;gap:16px;padding:12px 40px 12px 14px;border-left-color:#2EE6A6;}'
				. '.pf-ln-llama{flex:0 0 auto;width:60px;height:auto;}'
				. '.pf-ln-body{flex:1 1 auto;min-width:0;}'
				. '.powerfolio-llamly-notice.pf-ln p{margin:0;padding:0;}'
				. '.pf-ln-title{display:flex;align-items:center;flex-wrap:wrap;gap:8px;font-size:14px;font-weight:600;color:#1d2327;}'
				. '.pf-ln-new{padding:1px 7px;border-radius:999px;background:#d7fbee;color:#06352A;font-size:10px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;}'
				. '.powerfolio-llamly-notice.pf-ln .pf-ln-text{margin:3px 0 8px;font-size:13px;color:#3c434a;}'
				. '.pf-ln-feats{display:flex;flex-wrap:wrap;gap:6px 18px;margin:0;padding:0;list-style:none;}'
				. '.pf-ln-feats li{display:flex;align-items:center;gap:5px;margin:0;font-size:12px;color:#50575e;}'
				. '.pf-ln-feats .dashicons{width:16px;height:16px;font-size:16px;color:#0a9e6e;}'
				. '.powerfolio-llamly-notice.pf-ln .pf-ln-actions{display:flex;flex-wrap:wrap;align-items:center;gap:10px;flex:0 0 auto;}'
				. '.pf-ln .button-primary{display:inline-flex;align-items:center;min-height:36px;padding:0 16px;background:#2EE6A6;border-color:#2EE6A6;color:#06352A;font-weight:600;border-radius:6px;}'
				. '.pf-ln .button-primary:hover,.pf-ln .button-primary:focus{background:#5CF0BD;border-color:#5CF0BD;color:#06352A;}'
				. '.pf-ln .powerfolio-llamly-dismiss{background:none;border:0;box-shadow:none;color:#646970;text-decoration:underline;padding:0 4px;min-height:0;}'
				. '.pf-ln .powerfolio-llamly-dismiss:hover{color:#1d2327;background:none;}'
				. '@media (max-width:782px){.powerfolio-llamly-notice.pf-ln{flex-wrap:wrap;}.pf-ln-llama{width:44px;}}'
				. '</style>';
			$html .= '<div class="notice notice-info is-dismissible powerfolio-llamly-notice pf-ln" data-type="notice">';
			$html .= '<img class="pf-ln-llama" src="' . esc_url( plugins_url( 'assets/img/llamly-point.png', dirname( __DIR__ ) . '/portfolio-elementor.php' ) ) . '" alt="" width="60" height="86" />';
			$html .= '<div class="pf-ln-body">';
			$html .= '<p class="pf-ln-title">' . esc_html__( 'Meet Llamly AI, from the Powerfolio team', 'portfolio-elementor' ) . ' <span class="pf-ln-new">' . esc_html__( 'New', 'portfolio-elementor' ) . '</span></p>';
			$html .= '<p class="pf-ln-text">' . esc_html__( 'Connect WordPress to Claude, ChatGPT or Cursor safely, with one-click undo.', 'portfolio-elementor' ) . '</p>';
			$html .= '<ul class="pf-ln-feats">'
				. '<li><span class="dashicons dashicons-format-chat" aria-hidden="true"></span>' . esc_html__( 'Works with the AI you already use', 'portfolio-elementor' ) . '</li>'
				. '<li><span class="dashicons dashicons-list-view" aria-hidden="true"></span>' . esc_html__( 'Every change is logged', 'portfolio-elementor' ) . '</li>'
				. '<li><span class="dashicons dashicons-undo" aria-hidden="true"></span>' . esc_html__( 'One-click undo', 'portfolio-elementor' ) . '</li>'
				. '</ul>';
			$html .= '</div>';
			$html .= '<p class="pf-ln-actions">';
			$html .= self::render_install_button();
			$html .= '<button type="button" class="button powerfolio-llamly-dismiss" data-type="notice">' . esc_html__( 'Dismiss', 'portfolio-elementor' ) . '</button>';
			$html .= '</p>';
			$html .= '</div>';

			return $html;
		}

		/**
		 * admin_notices callback.
		 */
		public static function render_notice() {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( ! self::should_show_notice( $screen ) ) {
				return;
			}
			echo self::get_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while building.
		}

		/* ---------------------------------------------------------------------
		 * (h) "Build with AI" submenu
		 * ------------------------------------------------------------------ */

		/**
		 * Menu title: "Build with AI" plus a small "New" badge (native WP markup).
		 *
		 * @return string
		 */
		public static function get_menu_title() {
			return esc_html__( 'Build with AI', 'portfolio-elementor' )
				. ' <span class="update-plugins count-1 powerfolio-llamly-new"><span class="plugin-count">'
				. esc_html__( 'New', 'portfolio-elementor' )
				. '</span></span>';
		}

		/**
		 * Register the "Build with AI" submenu under Powerfolio.
		 *
		 * Priority 11: after the Powerfolio menu (10) and before the Freemius
		 * items, which are added with the lowest priority.
		 *
		 * @return string|false Hook suffix.
		 */
		public static function register_submenu() {
			return add_submenu_page(
				self::MENU_PARENT,
				__( 'Build with AI', 'portfolio-elementor' ),
				self::get_menu_title(),
				'edit_posts',
				self::MENU_SLUG,
				array( __CLASS__, 'render_build_with_ai_page' )
			);
		}

		/**
		 * "Build with AI" page HTML.
		 *
		 * @return string
		 */
		public static function get_build_with_ai_html() {
			self::$needs_assets = true;

			$bullets = self::get_bullets();

			$html  = '<style>'
				. '.powerfolio-build-with-ai .pf-bwai-hero{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.15fr);grid-template-rows:auto auto 1fr;grid-template-areas:"head video" "sub video" "text video";gap:16px 48px;align-items:start;max-width:1400px;margin-top:16px;padding:32px;background:#fff;border:1px solid #c3c4c7;border-radius:8px;box-sizing:border-box;}'
				. '.powerfolio-build-with-ai .pf-bwai-art{position:relative;flex:none;width:120px;aspect-ratio:1;margin:0 0 0 -13px;}'
				. '.powerfolio-build-with-ai .pf-bwai-art:before{content:"";position:absolute;inset:6%;border-radius:50%;background:radial-gradient(closest-side,rgba(46,230,166,.22),transparent 72%);filter:blur(8px);}'
				. '.powerfolio-build-with-ai .pf-bwai-fig{position:relative;width:78%;margin:11% auto 0;}'
				. '.powerfolio-build-with-ai .pf-bwai-disc{position:absolute;left:.25%;top:6.33%;width:99.5%;aspect-ratio:1;border-radius:50%;overflow:hidden;background-position:0 0;background-size:cover;background-repeat:no-repeat;box-shadow:0 0 0 1px rgba(255,255,255,.10),0 12px 32px rgba(0,0,0,.35);}'
				. '.powerfolio-build-with-ai .pf-bwai-disc:after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(20,25,32,.62),rgba(20,25,32,.82));}'
				. '.powerfolio-build-with-ai .pf-bwai-llama{position:relative;display:block;width:100%;height:auto;}'
				. '.powerfolio-build-with-ai .pf-bwai-head{grid-area:head;display:flex;align-items:center;gap:20px;}'
				. '.powerfolio-build-with-ai .pf-bwai-text{grid-area:text;}'
				. '.powerfolio-build-with-ai .pf-bwai-video{grid-area:video;align-self:center;}'
				. '.powerfolio-build-with-ai h1.pf-bwai-title{margin:0;padding:0;font-size:36px;line-height:1.2;font-weight:700;}'
				. '.powerfolio-build-with-ai h1.pf-bwai-title span{display:block;}'
				. '.powerfolio-build-with-ai .pf-bwai-sub{grid-area:sub;margin:0;font-size:16px;line-height:1.55;color:#3c434a;}'
				. '.powerfolio-build-with-ai .pf-bwai-list{margin:0 0 18px;padding:0;list-style:none;}'
				. '.powerfolio-build-with-ai .pf-bwai-list li{position:relative;margin:0 0 8px;padding-left:28px;font-size:15px;line-height:1.5;}'
				. '.powerfolio-build-with-ai .pf-bwai-list li .dashicons{position:absolute;left:0;top:1px;color:#00a32a;}'
				. '.powerfolio-build-with-ai .pf-bwai-closing{margin:0 0 8px;font-size:18px;font-weight:700;}'
				. '.powerfolio-build-with-ai .pf-bwai-works{margin:0 0 20px;font-size:13px;color:#646970;}'
				. '.powerfolio-build-with-ai .pf-bwai-cta{margin:0;}.powerfolio-build-with-ai .pf-bwai-bonus{display:flex;align-items:center;flex-wrap:wrap;gap:8px;margin:10px 0 0;font-size:14px;font-weight:600;color:#3c434a;}.powerfolio-build-with-ai .pf-bwai-badge{display:inline-block;padding:2px 8px;border-radius:999px;background:#FFE8A3;color:#6B4A00;font-size:11px;font-weight:700;line-height:1.6;letter-spacing:.04em;text-transform:uppercase;}'
				. '.powerfolio-build-with-ai .pf-bwai-pro-btn{display:inline-flex;align-items:center;gap:10px;background:#2EE6A6;border-color:#2EE6A6;color:#06352A;font-size:17px;font-weight:600;min-height:54px;padding:0 32px;border-radius:8px;}'
				. '.powerfolio-build-with-ai .pf-bwai-pro-btn:hover,.powerfolio-build-with-ai .pf-bwai-pro-btn:focus{background:#5CF0BD;border-color:#5CF0BD;color:#06352A;}'
				. '.powerfolio-build-with-ai .pf-bwai-pro-btn:focus{box-shadow:0 0 0 2px #fff,0 0 0 4px #06352A;outline:2px solid transparent;}'
				. '.powerfolio-build-with-ai .pf-bwai-pro-btn svg{flex:none;transition:transform .15s ease;}'
				. '.powerfolio-build-with-ai .pf-bwai-pro-btn:hover svg{transform:translateX(3px);}'
				. '.powerfolio-build-with-ai .pf-bwai-video{position:relative;width:100%;max-width:720px;padding-top:56.25%;border-radius:8px;overflow:hidden;background:#000;}'
				. '.powerfolio-build-with-ai .pf-bwai-video iframe{position:absolute;top:0;left:0;width:100%;height:100%;border:0;}'
				. '@media screen and (max-width:782px){.powerfolio-build-with-ai .pf-bwai-hero{grid-template-columns:minmax(0,1fr);grid-template-rows:auto;grid-template-areas:"head" "sub" "text" "video";padding:20px;gap:16px;}.powerfolio-build-with-ai .pf-bwai-text{margin-top:4px;}.powerfolio-build-with-ai h1.pf-bwai-title{font-size:26px;}.powerfolio-build-with-ai .pf-bwai-art{width:90px;}.powerfolio-build-with-ai .pf-bwai-head{gap:12px;}}'
				. '</style>';
			$html .= '<div class="wrap powerfolio-build-with-ai">';
			// Admin notices are moved here (before the hero) instead of after the H1.
			$html .= '<hr class="wp-header-end" />';
			$html .= '<div class="pf-bwai-hero">';
			$html .= '<div class="pf-bwai-head">';
			$main_file = dirname( __DIR__ ) . '/portfolio-elementor.php';
			// Same layers as the llamly.com/free hero: glow, round wp-admin disc with a dark overlay, llama cutout on top.
			$html .= '<div class="pf-bwai-art" aria-hidden="true"><div class="pf-bwai-fig">'
				. '<span class="pf-bwai-disc" style="background-image:url(' . esc_url( plugins_url( 'assets/img/llamly-hero-wpadmin.jpg', $main_file ) ) . ');"></span>'
				. '<img class="pf-bwai-llama" src="' . esc_url( plugins_url( 'assets/img/llamly-free-hero-llama.png', $main_file ) ) . '" alt="" width="120" height="133" />'
				. '</div></div>';
			$html .= '<h1 class="pf-bwai-title">' . esc_html__( 'AI can now build entire sites and pages in Elementor', 'portfolio-elementor' ) . '</h1>';
			$html .= '</div>';
			$html .= '<p class="pf-bwai-sub">' . esc_html__( 'Ask your AI for a complete page, and Llamly AI Pro builds it in Elementor from scratch. Every section stays fully editable, widget by widget.', 'portfolio-elementor' ) . '</p>';
			$html .= '<div class="pf-bwai-text">';
			$html .= '<ul class="pf-bwai-list">';
			foreach ( $bullets as $bullet ) {
				$html .= '<li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>' . esc_html( $bullet ) . '</li>';
			}
			$html .= '</ul>';
			$html .= '<p class="pf-bwai-closing">' . esc_html__( 'Days of work, now done in minutes.', 'portfolio-elementor' ) . '</p>';
			$html .= '<p class="pf-bwai-works">' . esc_html__( 'Works with Claude, ChatGPT, Codex, Gemini, Cursor and OpenCode.', 'portfolio-elementor' ) . '</p>';
			$html .= '<p class="pf-bwai-cta"><a class="button button-hero pf-bwai-pro-btn powerfolio-llamly-pro-link" href="' . esc_url( Powerfolio_Common_Settings::get_llamly_pro_url( 'build-with-ai' ) ) . '" target="_blank" rel="noopener">'
				. esc_html__( 'Get Llamly AI PRO', 'portfolio-elementor' )
				. '<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="18" height="18"><path d="M5 12h14M12 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>'
				. '</a></p>';
			$html .= '<p class="pf-bwai-bonus">' . esc_html__( 'And get Powerfolio PRO for free', 'portfolio-elementor' ) . ' <span class="pf-bwai-badge">' . esc_html__( 'Limited time', 'portfolio-elementor' ) . '</span></p>';
			$html .= '</div>';
			$html .= '<div class="pf-bwai-video">';
			$html .= '<iframe src="' . esc_url( self::VIDEO_URL ) . '" title="' . esc_attr__( 'Llamly demo', 'portfolio-elementor' ) . '" loading="lazy" allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>';
			$html .= '</div>';
			$html .= '</div>';
			$html .= '</div>';

			return $html;
		}

		/**
		 * Submenu page callback.
		 */
		public static function render_build_with_ai_page() {
			echo self::get_build_with_ai_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while building.
		}

		/* ---------------------------------------------------------------------
		 * Assets and AJAX
		 * ------------------------------------------------------------------ */

		/**
		 * Local copy of the Llamly icon (no external image in the admin).
		 *
		 * @return string
		 */
		public static function get_icon_url() {
			return plugins_url( 'assets/img/llamly-icon.png', dirname( __DIR__ ) . '/portfolio-elementor.php' );
		}

		/**
		 * Local copy of the llama from the llamly.com hero (no hotlink).
		 *
		 * @return string
		 */
		public static function get_hero_llama_url() {
			return plugins_url( 'assets/img/llamly-hero-llama.png', dirname( __DIR__ ) . '/portfolio-elementor.php' );
		}

		/**
		 * Enqueue wp.updates on Powerfolio screens (needed by the Install button).
		 */
		public static function maybe_enqueue_assets() {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( ! self::is_powerfolio_screen( $screen ) && ! self::should_show_notice( $screen ) ) {
				return;
			}
			if ( current_user_can( 'install_plugins' ) ) {
				wp_enqueue_script( 'updates' );
			}
			wp_enqueue_script( 'jquery' );
		}

		/**
		 * Print the JS (and the filesystem credentials modal) when a CTA was rendered.
		 */
		public static function print_footer() {
			if ( ! self::$needs_assets ) {
				return;
			}

			if ( current_user_can( 'install_plugins' ) && function_exists( 'wp_print_request_filesystem_credentials_modal' ) ) {
				wp_print_request_filesystem_credentials_modal();
			}

			$data = array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'action'      => self::AJAX_ACTION,
				'nonce'       => wp_create_nonce( self::NONCE_ACTION ),
				'slug'        => self::SLUG,
				'wporgUrl'    => self::WPORG_URL,
				'pluginsUrl'  => self_admin_url( 'plugins.php' ),
				'activate'    => __( 'Activate Llamly', 'portfolio-elementor' ),
				'installing'  => __( 'Installing...', 'portfolio-elementor' ),
				'installFail' => __( 'Installation failed.', 'portfolio-elementor' ),
				'wporgText'   => __( 'Get Llamly on WordPress.org', 'portfolio-elementor' ),
			);
			?>
			<script>
			( function ( $, cfg ) {
				if ( ! $ ) { return; }

				function dismiss( type ) {
					$.post( cfg.ajaxUrl, { action: cfg.action, type: type, _ajax_nonce: cfg.nonce } );
				}

				$( document ).on( 'click', '.powerfolio-llamly-dismiss', function ( e ) {
					e.preventDefault();
					var type = $( this ).data( 'type' );
					var $box = 'card' === type ? $( this ).closest( '.powerfolio-llamly-card' ) : $( this ).closest( '.powerfolio-llamly-notice' );
					dismiss( type );
					$box.fadeTo( 100, 0, function () { $box.slideUp( 100, function () { $box.remove(); } ); } );
				} );

				// Native X of the dismissible notice (handled by common.js) also stores the dismissal.
				function closeVideo() {
					var $m = $( '.pf-lc-modal' );
					$m.removeClass( 'is-open' ).find( 'iframe' ).remove();
					$( '.pf-lc-video' ).trigger( 'focus' );
				}
				$( document ).on( 'click', '.pf-lc-video', function ( e ) {
					e.preventDefault();
					var $m = $( '.pf-lc-modal' );
					$m.find( 'iframe' ).remove();
					$( '<iframe allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>' )
						.attr( 'src', $( this ).attr( 'data-video' ) )
						.attr( 'title', $m.attr( 'aria-label' ) )
						.appendTo( $m.find( '.pf-lc-modal-box' ) );
					$m.addClass( 'is-open' );
					$m.find( '.pf-lc-modal-close' ).trigger( 'focus' );
				} );
				$( document ).on( 'click', '.pf-lc-modal-close', closeVideo );
				$( document ).on( 'click', '.pf-lc-modal', function ( e ) {
					if ( e.target === this ) { closeVideo(); }
				} );
				$( document ).on( 'keydown', function ( e ) {
					if ( 'Escape' === e.key && $( '.pf-lc-modal' ).hasClass( 'is-open' ) ) { closeVideo(); }
				} );
				$( document ).on( 'click', '.powerfolio-llamly-notice .notice-dismiss', function () {
					dismiss( 'notice' );
				} );

				$( document ).on( 'click', '.powerfolio-llamly-install', function ( e ) {
					e.preventDefault();
					var $btn = $( this );
					var $wrap = $btn.closest( '.powerfolio-llamly-button-wrap' );
					var $status = $wrap.find( '.powerfolio-llamly-install-status' );

					if ( ! window.wp || ! wp.updates || $btn.prop( 'disabled' ) ) {
						window.open( cfg.wporgUrl, '_blank', 'noopener' );
						return;
					}

					$btn.prop( 'disabled', true ).addClass( 'updating-message' ).text( cfg.installing );
					$status.text( '' );

					wp.updates.installPlugin( {
						slug: cfg.slug,
						success: function ( response ) {
							var url = ( response && response.activateUrl ) ? response.activateUrl : cfg.pluginsUrl;
							// Every Llamly button on the page becomes "Activate Llamly".
							$( '.powerfolio-llamly-button-wrap' ).each( function () {
								$( this ).replaceWith(
									$( '<a class="button button-primary powerfolio-llamly-activate"></a>' ).attr( 'href', url ).text( cfg.activate )
								);
							} );
						},
						error: function ( response ) {
							var msg = ( response && response.errorMessage ) ? response.errorMessage : cfg.installFail;
							$btn.prop( 'disabled', false ).removeClass( 'updating-message' ).text( $btn.attr( 'data-label' ) );
							$status.empty().append(
								$( '<span style="margin-left:8px;color:#b32d2e;"></span>' ).text( msg + ' ' ),
								$( '<a target="_blank" rel="noopener"></a>' ).attr( 'href', cfg.wporgUrl ).text( cfg.wporgText )
							);
						}
					} );
				} );

			} )( window.jQuery, <?php echo wp_json_encode( $data ); ?> );
			</script>
			<?php
		}

		/**
		 * AJAX: dismiss the card (forever) or the notice (for the current version).
		 */
		public static function ajax_dismiss() {
			check_ajax_referer( self::NONCE_ACTION );

			$type    = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
			$user_id = get_current_user_id();

			if ( 'card' === $type ) {
				if ( ! current_user_can( 'edit_posts' ) ) {
					wp_send_json_error( null, 403 );
				}
				update_user_meta( $user_id, self::CARD_META, 1 );
				wp_send_json_success();
			}

			if ( 'notice' === $type ) {
				if ( ! current_user_can( 'install_plugins' ) && ! current_user_can( 'activate_plugins' ) ) {
					wp_send_json_error( null, 403 );
				}
				update_user_meta( $user_id, self::NOTICE_META, self::get_plugin_version() );
				update_user_meta( $user_id, self::WIDE_META, 1 );
				wp_send_json_success();
			}

			wp_send_json_error( null, 400 );
		}
	}
}
