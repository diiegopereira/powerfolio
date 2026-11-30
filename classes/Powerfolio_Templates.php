<?php

/**
 * PowerFolio Templates (DOTREX-23): ready-made grids for Gutenberg, Elementor and shortcode.
 *
 * - "Templates" submenu with a card grid (tab "Grids").
 * - Gutenberg: block patterns in the "PowerFolio" category.
 * - Elementor: "Add to Elementor library" creates a section template (My Templates).
 * - Shortcode: "Copy shortcode".
 * - "Insert in a new page": draft page with the block, opened in the editor.
 *
 * Free registers/imports only the Free templates. PRO templates show as locked
 * cards with an upgrade button; their settings live in a __premium_only file.
 *
 * @package PowerFolio
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
if ( !class_exists( 'Powerfolio_Templates' ) ) {
    class Powerfolio_Templates {
        const PAGE_SLUG = 'powerfolio-templates';

        const PATTERN_CATEGORY = 'powerfolio';

        const META_KEY = '_powerfolio_template_slug';

        const ACTION_NEW_PAGE = 'powerfolio_template_new_page';

        const ACTION_ELEMENTOR = 'powerfolio_template_elementor';

        const CAPABILITY = 'edit_pages';

        /** Surfaces a template can be used in. */
        const SURFACES = array('gutenberg', 'elementor', 'shortcode');

        /** Elementor widget name of the portfolio grid. */
        const ELEMENTOR_WIDGET = 'elpug';

        /** Block name of the portfolio grid. */
        const BLOCK_NAME = 'powerfolio/portfolio-block';

        /** @var string */
        private static $page_hook = '';

        /** @var array|null Catalog cache, keyed by PRO state. */
        private static $catalog = array();

        public static function init() {
            add_action( 'init', array(__CLASS__, 'register_patterns'), 20 );
            add_action( 'admin_menu', array(__CLASS__, 'register_page'), 20 );
            add_action( 'admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets') );
            add_action( 'admin_post_' . self::ACTION_NEW_PAGE, array(__CLASS__, 'handle_new_page') );
            add_action( 'admin_post_' . self::ACTION_ELEMENTOR, array(__CLASS__, 'handle_elementor') );
        }

        public static function is_pro() {
            $is_pro = false;
            return $is_pro;
        }

        /* ------------------------------------------------------------------ */
        /* Catalog                                                              */
        /* ------------------------------------------------------------------ */
        /**
         * Canonical template setting => type and the key used by each surface.
         * null = the surface has no equivalent (the setting is skipped there).
         *
         * @return array
         */
        public static function get_settings_map() {
            return array(
                'style'                    => array(
                    'type'      => 'string',
                    'block'     => 'style',
                    'elementor' => 'style',
                    'shortcode' => 'style',
                ),
                'columns'                  => array(
                    'type'      => 'string',
                    'block'     => 'columns',
                    'elementor' => 'columns',
                    'shortcode' => 'columns',
                ),
                'margin'                   => array(
                    'type'      => 'bool',
                    'block'     => 'margin',
                    'elementor' => 'margin',
                    'shortcode' => 'margin',
                ),
                'hover'                    => array(
                    'type'      => 'string',
                    'block'     => 'hover',
                    'elementor' => 'hover',
                    'shortcode' => 'hover',
                ),
                'linkto'                   => array(
                    'type'      => 'string',
                    'block'     => 'linkto',
                    'elementor' => 'linkto',
                    'shortcode' => 'linkto',
                ),
                'postsperpage'             => array(
                    'type'      => 'int',
                    'block'     => 'postsperpage',
                    'elementor' => 'postsperpage',
                    'shortcode' => 'postsperpage',
                ),
                'showfilter'               => array(
                    'type'      => 'bool',
                    'block'     => 'showfilter',
                    'elementor' => 'showfilter',
                    'shortcode' => 'showfilter',
                ),
                'showallbtn'               => array(
                    'type'      => 'bool',
                    'block'     => 'showallbtn',
                    'elementor' => 'showallbtn',
                    'shortcode' => 'showallbtn',
                ),
                'tax_text'                 => array(
                    'type'      => 'string',
                    'block'     => 'tax_text',
                    'elementor' => 'tax_text',
                    'shortcode' => 'tax_text',
                ),
                'entrance_animation'       => array(
                    'type'      => 'string',
                    'block'     => 'entrance_animation',
                    'elementor' => 'entrance_animation',
                    'shortcode' => 'entrance',
                ),
                'pagination'               => array(
                    'type'      => 'bool',
                    'block'     => 'pagination',
                    'elementor' => 'pagination',
                    'shortcode' => 'pagination',
                ),
                'pagination_type'          => array(
                    'type'      => 'string',
                    'block'     => 'pagination_type',
                    'elementor' => 'pagination_type',
                    'shortcode' => 'pagination_type',
                ),
                'pagination_postsperpage'  => array(
                    'type'      => 'int',
                    'block'     => 'pagination_postsperpage',
                    'elementor' => 'pagination_postsperpage',
                    'shortcode' => 'pagination_postsperpage',
                ),
                'load_more_text'           => array(
                    'type'      => 'string',
                    'block'     => 'load_more_text',
                    'elementor' => 'load_more_text',
                    'shortcode' => 'load_more_text',
                ),
                'showsearch'               => array(
                    'type'      => 'bool',
                    'block'     => 'showsearch',
                    'elementor' => 'show_search',
                    'shortcode' => 'showsearch',
                ),
                'search_placeholder'       => array(
                    'type'      => 'string',
                    'block'     => 'search_placeholder',
                    'elementor' => 'search_placeholder',
                    'shortcode' => 'search_placeholder',
                ),
                'deep_link'                => array(
                    'type'      => 'bool',
                    'block'     => 'deep_link',
                    'elementor' => 'deep_link',
                    'shortcode' => 'deeplink',
                ),
                'image_protection'         => array(
                    'type'      => 'bool',
                    'block'     => 'image_protection',
                    'elementor' => 'image_protection',
                    'shortcode' => 'protect',
                ),
                'image_protection_message' => array(
                    'type'      => 'string',
                    'block'     => 'image_protection_message',
                    'elementor' => 'image_protection_message',
                    'shortcode' => 'protect_message',
                ),
            );
        }

        /**
         * Value of a boolean setting for each surface (Elementor switchers and
         * shortcode attributes don't share the same "on"/"off" values).
         *
         * @param string $surface elementor|shortcode.
         * @param string $key     Canonical key.
         * @param bool   $value   Value.
         * @return string
         */
        public static function get_bool_value( $surface, $key, $value ) {
            if ( 'pagination' === $key ) {
                return ( $value ? 'true' : '' );
            }
            if ( 'elementor' === $surface && in_array( $key, array('margin', 'deep_link', 'image_protection'), true ) ) {
                // Elementor switchers: return_value 'yes', '' when off.
                return ( $value ? 'yes' : '' );
            }
            return ( $value ? 'yes' : 'no' );
        }

        /**
         * Raw template definitions (Free file + PRO settings when available).
         *
         * @param bool $is_pro PRO state.
         * @return array
         */
        public static function get_raw_definitions( $is_pro ) {
            $definitions = (include dirname( __DIR__ ) . '/templates/grids.php');
            if ( !is_array( $definitions ) ) {
                return array();
            }
            $pro_settings = array();
            if ( $is_pro ) {
                $pro_file = dirname( __DIR__ ) . '/templates/grids__premium_only.php';
                if ( file_exists( $pro_file ) ) {
                    $loaded = (include $pro_file);
                    if ( is_array( $loaded ) ) {
                        $pro_settings = $loaded;
                    }
                }
            }
            foreach ( $definitions as $index => $definition ) {
                if ( isset( $definition['tier'], $definition['slug'] ) && 'pro' === $definition['tier'] ) {
                    // Never trust settings written in the Free file for a PRO template.
                    unset($definitions[$index]['settings']);
                    if ( isset( $pro_settings[$definition['slug']] ) ) {
                        $definitions[$index]['settings'] = $pro_settings[$definition['slug']];
                    }
                }
            }
            return $definitions;
        }

        /**
         * Normalized catalog. Each item: slug, name, description, tier, widget,
         * surfaces, settings, thumbnail, available (usable with the current plan).
         *
         * @param bool|null $is_pro Force the PRO state (tests). Null = Freemius.
         * @return array Keyed by slug.
         */
        public static function get_catalog( $is_pro = null ) {
            if ( null === $is_pro ) {
                $is_pro = self::is_pro();
            }
            $cache_key = ( $is_pro ? 'pro' : 'free' );
            if ( isset( self::$catalog[$cache_key] ) ) {
                return self::$catalog[$cache_key];
            }
            $catalog = array();
            foreach ( self::get_raw_definitions( $is_pro ) as $definition ) {
                $item = self::normalize_definition( $definition );
                if ( null === $item || isset( $catalog[$item['slug']] ) ) {
                    continue;
                }
                $item['available'] = ('free' === $item['tier'] || $is_pro) && !empty( $item['settings'] );
                if ( !$item['available'] ) {
                    // Locked cards never expose settings.
                    $item['settings'] = array();
                }
                $catalog[$item['slug']] = $item;
            }
            self::$catalog[$cache_key] = $catalog;
            return $catalog;
        }

        /**
         * Clear the catalog cache (tests).
         */
        public static function reset_cache() {
            self::$catalog = array();
        }

        /**
         * Validate one definition. Unknown setting keys are dropped.
         *
         * @param mixed $definition Raw definition.
         * @return array|null
         */
        public static function normalize_definition( $definition ) {
            if ( !is_array( $definition ) || empty( $definition['slug'] ) || !is_string( $definition['slug'] ) ) {
                return null;
            }
            $slug = sanitize_key( $definition['slug'] );
            if ( '' === $slug || $slug !== $definition['slug'] ) {
                return null;
            }
            $tier = ( isset( $definition['tier'] ) && 'pro' === $definition['tier'] ? 'pro' : 'free' );
            $surfaces = self::SURFACES;
            if ( isset( $definition['surfaces'] ) && is_array( $definition['surfaces'] ) ) {
                $surfaces = array_values( array_intersect( self::SURFACES, $definition['surfaces'] ) );
            }
            $settings = array();
            if ( isset( $definition['settings'] ) && is_array( $definition['settings'] ) ) {
                $settings = self::sanitize_settings( $definition['settings'] );
            }
            return array(
                'slug'        => $slug,
                'name'        => ( isset( $definition['name'] ) ? (string) $definition['name'] : $slug ),
                'description' => ( isset( $definition['description'] ) ? (string) $definition['description'] : '' ),
                'tier'        => $tier,
                'type'        => 'grid',
                'widget'      => 'portfolio',
                'surfaces'    => $surfaces,
                'settings'    => $settings,
                'thumbnail'   => 'templates/thumbs/' . $slug . '.webp',
            );
        }

        /**
         * Keep only known keys, cast values to their type.
         *
         * @param array $settings Raw settings.
         * @return array
         */
        public static function sanitize_settings( $settings ) {
            $map = self::get_settings_map();
            $clean = array();
            foreach ( $settings as $key => $value ) {
                if ( 'elementor_extra' === $key ) {
                    $extra = self::sanitize_elementor_extra( $value );
                    if ( !empty( $extra ) ) {
                        $clean['elementor_extra'] = $extra;
                    }
                    continue;
                }
                if ( !isset( $map[$key] ) ) {
                    continue;
                }
                switch ( $map[$key]['type'] ) {
                    case 'bool':
                        $clean[$key] = (bool) $value;
                        break;
                    case 'int':
                        $clean[$key] = absint( $value );
                        break;
                    default:
                        $clean[$key] = Powerfolio_Gutenberg::sanitize_shortcode_text( $value );
                }
            }
            return $clean;
        }

        /**
         * Elementor-only settings (Grid Builder items): item_N, item_height_N,
         * item_N_popover_toggle. Anything else is dropped.
         *
         * @param mixed $extra Raw value.
         * @return array
         */
        public static function sanitize_elementor_extra( $extra ) {
            $clean = array();
            if ( !is_array( $extra ) ) {
                return $clean;
            }
            foreach ( $extra as $key => $value ) {
                if ( !is_string( $key ) ) {
                    continue;
                }
                if ( preg_match( '/^item_\\d{1,2}_popover_toggle$/', $key ) ) {
                    $clean[$key] = ( $value ? 'yes' : '' );
                } elseif ( preg_match( '/^item_(height_)?\\d{1,2}$/', $key ) && is_array( $value ) && isset( $value['size'] ) ) {
                    $unit = ( isset( $value['unit'] ) && in_array( $value['unit'], array('%', 'px'), true ) ? $value['unit'] : 'px' );
                    $clean[$key] = array(
                        'unit' => $unit,
                        'size' => absint( $value['size'] ),
                    );
                }
            }
            return $clean;
        }

        /**
         * One template, or null when unknown.
         *
         * @param string    $slug   Template slug.
         * @param bool|null $is_pro PRO state.
         * @return array|null
         */
        public static function get_template( $slug, $is_pro = null ) {
            $catalog = self::get_catalog( $is_pro );
            $slug = ( is_string( $slug ) ? sanitize_key( $slug ) : '' );
            return ( isset( $catalog[$slug] ) ? $catalog[$slug] : null );
        }

        /**
         * Templates usable with the current plan.
         *
         * @param bool|null $is_pro PRO state.
         * @return array
         */
        public static function get_available_templates( $is_pro = null ) {
            return array_filter( self::get_catalog( $is_pro ), function ( $template ) {
                return !empty( $template['available'] );
            } );
        }

        /**
         * @param array  $template Template.
         * @param string $surface  gutenberg|elementor|shortcode.
         * @return bool
         */
        public static function supports( $template, $surface ) {
            return !empty( $template['available'] ) && in_array( $surface, $template['surfaces'], true );
        }

        /* ------------------------------------------------------------------ */
        /* Mappers                                                              */
        /* ------------------------------------------------------------------ */
        /**
         * Gutenberg block attributes.
         *
         * @param array $settings Canonical settings.
         * @return array
         */
        public static function map_to_block_attributes( $settings ) {
            $map = self::get_settings_map();
            $attributes = array();
            foreach ( $settings as $key => $value ) {
                if ( !isset( $map[$key] ) || null === $map[$key]['block'] ) {
                    continue;
                }
                $attributes[$map[$key]['block']] = $value;
            }
            return $attributes;
        }

        /**
         * Serialized block (what a pattern or a new page contains).
         *
         * @param array $template Template.
         * @return string
         */
        public static function get_block_markup( $template ) {
            $attributes = self::map_to_block_attributes( $template['settings'] );
            $json = wp_json_encode( $attributes, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP );
            $hover = ( isset( $attributes['hover'] ) ? (string) $attributes['hover'] : 'hover1' );
            // Inner markup must match the block's save() (src/portfolio-block/save.js),
            // otherwise the editor reports "This block contains unexpected content".
            // The front end ignores it (dynamic block, render_callback).
            return '<!-- wp:' . self::BLOCK_NAME . ' ' . $json . " -->\n" . '<div class="wp-block-powerfolio-portfolio-block"><p>[powerfolio hover="' . esc_html( $hover ) . '"]</p></div>' . "\n" . '<!-- /wp:' . self::BLOCK_NAME . ' -->';
        }

        /**
         * Elementor widget settings.
         *
         * @param array $settings Canonical settings.
         * @return array
         */
        public static function map_to_elementor_settings( $settings ) {
            $map = self::get_settings_map();
            $result = array();
            foreach ( $settings as $key => $value ) {
                if ( !isset( $map[$key] ) || null === $map[$key]['elementor'] ) {
                    continue;
                }
                if ( 'bool' === $map[$key]['type'] ) {
                    $value = self::get_bool_value( 'elementor', $key, $value );
                }
                $result[$map[$key]['elementor']] = $value;
            }
            if ( !empty( $settings['elementor_extra'] ) ) {
                $result = array_merge( $result, $settings['elementor_extra'] );
            }
            return $result;
        }

        /**
         * [powerfolio] shortcode.
         *
         * @param array $settings Canonical settings.
         * @return string
         */
        public static function map_to_shortcode( $settings ) {
            $map = self::get_settings_map();
            $atts = '';
            foreach ( $settings as $key => $value ) {
                if ( !isset( $map[$key] ) || null === $map[$key]['shortcode'] ) {
                    continue;
                }
                if ( 'bool' === $map[$key]['type'] ) {
                    $value = self::get_bool_value( 'shortcode', $key, $value );
                    if ( '' === $value ) {
                        continue;
                    }
                }
                $atts .= ' ' . $map[$key]['shortcode'] . '="' . Powerfolio_Gutenberg::sanitize_shortcode_text( (string) $value ) . '"';
            }
            return '[powerfolio' . $atts . ']';
        }

        /**
         * Elementor elements (section > column > widget) for a template.
         *
         * @param array $template Template.
         * @return array
         */
        public static function build_elementor_elements( $template ) {
            $seed = $template['slug'];
            return array(array(
                'id'       => self::elementor_id( $seed . '-section' ),
                'elType'   => 'section',
                'settings' => array(),
                'isInner'  => false,
                'elements' => array(array(
                    'id'       => self::elementor_id( $seed . '-column' ),
                    'elType'   => 'column',
                    'settings' => array(
                        '_column_size' => 100,
                    ),
                    'isInner'  => false,
                    'elements' => array(array(
                        'id'         => self::elementor_id( $seed . '-widget' ),
                        'elType'     => 'widget',
                        'widgetType' => self::ELEMENTOR_WIDGET,
                        'settings'   => self::map_to_elementor_settings( $template['settings'] ),
                        'elements'   => array(),
                        'isInner'    => false,
                    )),
                )),
            ));
        }

        /**
         * 7-char hex id, like the ones Elementor generates.
         *
         * @param string $seed Seed.
         * @return string
         */
        private static function elementor_id( $seed ) {
            return substr( md5( 'powerfolio-' . $seed ), 0, 7 );
        }

        /* ------------------------------------------------------------------ */
        /* Gutenberg patterns                                                   */
        /* ------------------------------------------------------------------ */
        public static function register_patterns() {
            if ( !function_exists( 'register_block_pattern' ) ) {
                return;
            }
            if ( function_exists( 'register_block_pattern_category' ) ) {
                register_block_pattern_category( self::PATTERN_CATEGORY, array(
                    'label' => __( 'PowerFolio', 'portfolio-elementor' ),
                ) );
            }
            foreach ( self::get_available_templates() as $template ) {
                if ( !self::supports( $template, 'gutenberg' ) ) {
                    continue;
                }
                register_block_pattern( 'powerfolio/' . $template['slug'], array(
                    'title'         => sprintf( 
                        /* translators: %s: template name */
                        __( 'PowerFolio: %s', 'portfolio-elementor' ),
                        $template['name']
                     ),
                    'description'   => $template['description'],
                    'categories'    => array(self::PATTERN_CATEGORY),
                    'keywords'      => array(
                        'portfolio',
                        'gallery',
                        'grid',
                        'powerfolio'
                    ),
                    'blockTypes'    => array(self::BLOCK_NAME),
                    'viewportWidth' => 1200,
                    'content'       => self::get_block_markup( $template ),
                ) );
            }
        }

        /* ------------------------------------------------------------------ */
        /* Admin screen                                                         */
        /* ------------------------------------------------------------------ */
        public static function register_page() {
            self::$page_hook = add_submenu_page(
                'elementor_portfolio',
                __( 'PowerFolio Templates', 'portfolio-elementor' ),
                __( 'Templates', 'portfolio-elementor' ),
                self::CAPABILITY,
                self::PAGE_SLUG,
                array(__CLASS__, 'render_page')
            );
        }

        public static function enqueue_assets( $hook ) {
            if ( empty( self::$page_hook ) || $hook !== self::$page_hook ) {
                return;
            }
            $base = plugin_dir_url( __DIR__ ) . 'templates/assets/';
            $dir = dirname( __DIR__ ) . '/templates/assets/';
            wp_enqueue_style(
                'powerfolio-templates',
                $base . 'templates-admin.css',
                array(),
                (string) filemtime( $dir . 'templates-admin.css' )
            );
            wp_enqueue_script(
                'powerfolio-templates',
                $base . 'templates-admin.js',
                array(),
                (string) filemtime( $dir . 'templates-admin.js' ),
                true
            );
            wp_localize_script( 'powerfolio-templates', 'powerfolioTemplates', array(
                'copied'     => __( 'Copied!', 'portfolio-elementor' ),
                'copyFailed' => __( 'Press Ctrl+C to copy', 'portfolio-elementor' ),
            ) );
        }

        public static function is_elementor_active() {
            return did_action( 'elementor/loaded' ) && class_exists( '\\Elementor\\Plugin' );
        }

        /**
         * @return bool True when there is at least one portfolio item.
         */
        public static function has_projects() {
            $counts = wp_count_posts( 'elemenfolio' );
            return is_object( $counts ) && (int) $counts->publish > 0;
        }

        /**
         * Tabs of the Templates screen. The full page templates add their own tab.
         *
         * @return array slug => label
         */
        public static function get_tabs() {
            $tabs = apply_filters( 'powerfolio_templates_tabs', array(
                'grids' => __( 'Grids', 'portfolio-elementor' ),
            ) );
            return ( is_array( $tabs ) && !empty( $tabs ) ? $tabs : array(
                'grids' => __( 'Grids', 'portfolio-elementor' ),
            ) );
        }

        /**
         * Existing Elementor library template created from a PowerFolio template.
         *
         * @param string $slug Template slug.
         * @return int Post ID or 0.
         */
        public static function get_elementor_template_id( $slug ) {
            $posts = get_posts( array(
                'post_type'      => 'elementor_library',
                'post_status'    => array(
                    'publish',
                    'draft',
                    'private',
                    'pending',
                    'future'
                ),
                'meta_key'       => self::META_KEY,
                'meta_value'     => $slug,
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'no_found_rows'  => true,
            ) );
            return ( !empty( $posts ) ? (int) $posts[0] : 0 );
        }

        /**
         * URL of the Templates screen with an optional message.
         *
         * @param array $args Query args.
         * @return string
         */
        public static function get_page_url( $args = array() ) {
            return add_query_arg( array_merge( array(
                'page' => self::PAGE_SLUG,
            ), $args ), admin_url( 'admin.php' ) );
        }

        public static function render_page() {
            if ( !current_user_can( self::CAPABILITY ) ) {
                wp_die( esc_html__( 'You do not have permission to access this page.', 'portfolio-elementor' ) );
            }
            $is_pro = self::is_pro();
            $catalog = self::get_catalog( $is_pro );
            $elementor = self::is_elementor_active();
            $tabs = self::get_tabs();
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
            $tab = ( isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'grids' );
            if ( !isset( $tabs[$tab] ) ) {
                $tab = 'grids';
            }
            ?>
			<div class="wrap powerfolio-templates">
				<h1><?php 
            esc_html_e( 'PowerFolio Templates', 'portfolio-elementor' );
            ?></h1>
				<?php 
            if ( 'grids' === $tab ) {
                ?>
				<p class="powerfolio-templates__intro"><?php 
                esc_html_e( 'Pick a ready-made grid and insert it in one click: as a Gutenberg pattern, as an Elementor template or as a shortcode.', 'portfolio-elementor' );
                ?></p>

				<?php 
            }
            ?>

				<?php 
            self::render_notice();
            ?>

				<?php 
            if ( 'grids' === $tab && !self::has_projects() ) {
                ?>
					<div class="notice notice-warning inline powerfolio-templates__no-projects">
						<p>
							<?php 
                esc_html_e( 'You have no portfolio projects yet. The grids show your projects, so add a few first.', 'portfolio-elementor' );
                ?>
							<a class="button button-secondary" href="<?php 
                echo esc_url( admin_url( 'post-new.php?post_type=elemenfolio' ) );
                ?>"><?php 
                esc_html_e( 'Add a project', 'portfolio-elementor' );
                ?></a>
						</p>
					</div>
				<?php 
            }
            ?>

				<nav class="nav-tab-wrapper">
					<?php 
            foreach ( $tabs as $tab_slug => $tab_label ) {
                ?>
						<a href="<?php 
                echo esc_url( self::get_page_url( array(
                    'tab' => $tab_slug,
                ) ) );
                ?>" class="nav-tab<?php 
                echo ( $tab_slug === $tab ? ' nav-tab-active' : '' );
                ?>"><?php 
                echo esc_html( $tab_label );
                ?></a>
					<?php 
            }
            ?>
				</nav>

				<?php 
            if ( 'grids' !== $tab ) {
                do_action( 'powerfolio_templates_render_tab', $tab );
                echo '</div>';
                return;
            }
            ?>

				<div class="powerfolio-templates__filters" role="group" aria-label="<?php 
            esc_attr_e( 'Filter templates', 'portfolio-elementor' );
            ?>">
					<button type="button" class="button is-active" data-pf-filter="all" aria-pressed="true"><?php 
            esc_html_e( 'All', 'portfolio-elementor' );
            ?></button>
					<button type="button" class="button" data-pf-filter="free" aria-pressed="false"><?php 
            esc_html_e( 'Free', 'portfolio-elementor' );
            ?></button>
					<button type="button" class="button" data-pf-filter="pro" aria-pressed="false"><?php 
            esc_html_e( 'PRO', 'portfolio-elementor' );
            ?></button>
				</div>

				<div class="powerfolio-templates__grid">
					<?php 
            foreach ( $catalog as $template ) {
                self::render_card( $template, $elementor );
            }
            ?>
				</div>
			</div>
			<?php 
        }

        /**
         * One template card.
         *
         * @param array $template  Template.
         * @param bool  $elementor Elementor is active.
         */
        public static function render_card( $template, $elementor ) {
            $locked = empty( $template['available'] );
            $thumb = plugin_dir_url( __DIR__ ) . $template['thumbnail'];
            ?>
			<div class="powerfolio-template-card<?php 
            echo ( $locked ? ' is-locked' : '' );
            ?>" data-tier="<?php 
            echo esc_attr( $template['tier'] );
            ?>" data-slug="<?php 
            echo esc_attr( $template['slug'] );
            ?>">
				<div class="powerfolio-template-card__thumb">
					<img src="<?php 
            echo esc_url( $thumb );
            ?>" alt="<?php 
            echo esc_attr( $template['name'] );
            ?>" loading="lazy" width="400" height="300" />
					<?php 
            if ( $locked ) {
                ?>
						<span class="powerfolio-template-card__lock dashicons dashicons-lock" aria-hidden="true"></span>
					<?php 
            }
            ?>
				</div>
				<div class="powerfolio-template-card__body">
					<h2 class="powerfolio-template-card__title">
						<?php 
            echo esc_html( $template['name'] );
            ?>
						<span class="powerfolio-template-card__badge is-<?php 
            echo esc_attr( $template['tier'] );
            ?>"><?php 
            echo ( 'pro' === $template['tier'] ? esc_html__( 'PRO', 'portfolio-elementor' ) : esc_html__( 'Free', 'portfolio-elementor' ) );
            ?></span>
					</h2>
					<p class="powerfolio-template-card__desc"><?php 
            echo esc_html( $template['description'] );
            ?></p>

					<div class="powerfolio-template-card__actions">
						<?php 
            if ( $locked ) {
                ?>
							<a class="button button-primary powerfolio-template-card__upgrade" href="<?php 
                echo esc_url( pe_fs()->get_upgrade_url() );
                ?>"><?php 
                esc_html_e( 'Upgrade to Pro', 'portfolio-elementor' );
                ?></a>
						<?php 
            } else {
                ?>
							<?php 
                if ( self::supports( $template, 'gutenberg' ) ) {
                    ?>
								<form method="post" action="<?php 
                    echo esc_url( admin_url( 'admin-post.php' ) );
                    ?>">
									<input type="hidden" name="action" value="<?php 
                    echo esc_attr( self::ACTION_NEW_PAGE );
                    ?>" />
									<input type="hidden" name="template" value="<?php 
                    echo esc_attr( $template['slug'] );
                    ?>" />
									<?php 
                    wp_nonce_field( self::ACTION_NEW_PAGE . '_' . $template['slug'] );
                    ?>
									<button type="submit" class="button button-primary"><?php 
                    esc_html_e( 'Insert in a new page', 'portfolio-elementor' );
                    ?></button>
								</form>
							<?php 
                }
                ?>

							<?php 
                if ( $elementor && self::supports( $template, 'elementor' ) ) {
                    ?>
								<?php 
                    $library_id = self::get_elementor_template_id( $template['slug'] );
                    ?>
								<?php 
                    if ( $library_id ) {
                        ?>
									<a class="button" href="<?php 
                        echo esc_url( admin_url( 'edit.php?post_type=elementor_library&tabs_group=library&elementor_library_type=section' ) );
                        ?>"><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php 
                        esc_html_e( 'In Elementor library', 'portfolio-elementor' );
                        ?></a>
								<?php 
                    } else {
                        ?>
									<form method="post" action="<?php 
                        echo esc_url( admin_url( 'admin-post.php' ) );
                        ?>">
										<input type="hidden" name="action" value="<?php 
                        echo esc_attr( self::ACTION_ELEMENTOR );
                        ?>" />
										<input type="hidden" name="template" value="<?php 
                        echo esc_attr( $template['slug'] );
                        ?>" />
										<?php 
                        wp_nonce_field( self::ACTION_ELEMENTOR . '_' . $template['slug'] );
                        ?>
										<button type="submit" class="button"><?php 
                        esc_html_e( 'Add to Elementor library', 'portfolio-elementor' );
                        ?></button>
									</form>
								<?php 
                    }
                    ?>
							<?php 
                }
                ?>

							<?php 
                if ( self::supports( $template, 'shortcode' ) ) {
                    ?>
								<?php 
                    $shortcode = self::map_to_shortcode( $template['settings'] );
                    ?>
								<div class="powerfolio-template-card__shortcode">
									<input type="text" readonly value="<?php 
                    echo esc_attr( $shortcode );
                    ?>" aria-label="<?php 
                    esc_attr_e( 'Shortcode', 'portfolio-elementor' );
                    ?>" />
									<button type="button" class="button button-link powerfolio-template-card__copy" data-pf-copy><?php 
                    esc_html_e( 'Copy shortcode', 'portfolio-elementor' );
                    ?></button>
								</div>
							<?php 
                }
                ?>
						<?php 
            }
            ?>
					</div>
				</div>
			</div>
			<?php 
        }

        /**
         * Result message after an action (redirect with pf_tpl_msg).
         */
        public static function render_notice() {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only, whitelisted values.
            $code = ( isset( $_GET['pf_tpl_msg'] ) ? sanitize_key( wp_unslash( $_GET['pf_tpl_msg'] ) ) : '' );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $id = ( isset( $_GET['pf_tpl_id'] ) ? absint( $_GET['pf_tpl_id'] ) : 0 );
            $messages = array(
                'elementor_added'  => array('success', __( 'Template added to your Elementor library. In the Elementor editor, open "Add Template" > "My Templates" to insert it.', 'portfolio-elementor' )),
                'elementor_exists' => array('info', __( 'This template is already in your Elementor library.', 'portfolio-elementor' )),
                'error'            => array('error', __( 'The template could not be created. Please try again.', 'portfolio-elementor' )),
            );
            if ( !isset( $messages[$code] ) ) {
                return;
            }
            printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s', esc_attr( $messages[$code][0] ), esc_html( $messages[$code][1] ) );
            if ( $id && 'error' !== $code && current_user_can( 'edit_post', $id ) ) {
                printf( ' <a href="%1$s">%2$s</a>', esc_url( admin_url( 'edit.php?post_type=elementor_library&tabs_group=library&elementor_library_type=section' ) ), esc_html__( 'View library', 'portfolio-elementor' ) );
            }
            echo '</p></div>';
        }

        /* ------------------------------------------------------------------ */
        /* Actions                                                              */
        /* ------------------------------------------------------------------ */
        /**
         * Checks shared by the actions: capability, template, nonce.
         *
         * @param string $action  Action name.
         * @param string $surface Surface the action needs.
         * @return array Template (dies on failure).
         */
        public static function validate_request( $action, $surface ) {
            if ( !current_user_can( self::CAPABILITY ) ) {
                wp_die( esc_html__( 'You do not have permission to do this.', 'portfolio-elementor' ), '', array(
                    'response' => 403,
                ) );
            }
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified right below with the slug.
            $slug = ( isset( $_POST['template'] ) ? sanitize_key( wp_unslash( $_POST['template'] ) ) : '' );
            check_admin_referer( $action . '_' . $slug );
            $template = self::get_template( $slug );
            if ( null === $template || !self::supports( $template, $surface ) ) {
                wp_die( esc_html__( 'This template is not available.', 'portfolio-elementor' ), '', array(
                    'response' => 403,
                ) );
            }
            return $template;
        }

        public static function handle_new_page() {
            $template = self::validate_request( self::ACTION_NEW_PAGE, 'gutenberg' );
            $post_id = self::create_page( $template );
            if ( !$post_id ) {
                wp_safe_redirect( self::get_page_url( array(
                    'pf_tpl_msg' => 'error',
                ) ) );
                exit;
            }
            wp_safe_redirect( admin_url( 'post.php?post=' . $post_id . '&action=edit' ) );
            exit;
        }

        /**
         * Draft page with the template block.
         *
         * @param array $template Template.
         * @return int Post ID or 0.
         */
        public static function create_page( $template ) {
            $post_id = wp_insert_post( array(
                'post_type'    => 'page',
                'post_status'  => 'draft',
                'post_title'   => $template['name'],
                'post_content' => self::get_block_markup( $template ),
            ), true );
            if ( is_wp_error( $post_id ) || !$post_id ) {
                return 0;
            }
            update_post_meta( $post_id, self::META_KEY, $template['slug'] );
            return (int) $post_id;
        }

        public static function handle_elementor() {
            $template = self::validate_request( self::ACTION_ELEMENTOR, 'elementor' );
            if ( !self::is_elementor_active() ) {
                wp_die( esc_html__( 'Elementor is not active.', 'portfolio-elementor' ), '', array(
                    'response' => 400,
                ) );
            }
            $result = self::add_to_elementor_library( $template );
            wp_safe_redirect( self::get_page_url( array(
                'pf_tpl_msg' => $result['status'],
                'pf_tpl_id'  => $result['id'],
            ) ) );
            exit;
        }

        /**
         * Create the Elementor section template, once per PowerFolio template.
         *
         * @param array $template Template.
         * @return array { status: elementor_added|elementor_exists|error, id: int }
         */
        public static function add_to_elementor_library( $template ) {
            $existing = self::get_elementor_template_id( $template['slug'] );
            if ( $existing ) {
                return array(
                    'status' => 'elementor_exists',
                    'id'     => $existing,
                );
            }
            $elements = self::build_elementor_elements( $template );
            $title = sprintf( 
                /* translators: %s: template name */
                __( 'PowerFolio: %s', 'portfolio-elementor' ),
                $template['name']
             );
            $id = 0;
            // Preferred: Elementor's own API (creates the document, type meta and term).
            if ( class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->templates_manager ) ) {
                $source = \Elementor\Plugin::$instance->templates_manager->get_source( 'local' );
                if ( $source && method_exists( $source, 'save_item' ) ) {
                    $saved = $source->save_item( array(
                        'title'         => $title,
                        'type'          => 'section',
                        'content'       => $elements,
                        'page_settings' => array(),
                    ) );
                    if ( !is_wp_error( $saved ) && $saved ) {
                        $id = (int) $saved;
                    }
                }
            }
            // Fallback: the same post and meta Elementor writes.
            if ( !$id ) {
                $id = self::insert_elementor_library_post( $title, $elements );
            }
            if ( !$id ) {
                return array(
                    'status' => 'error',
                    'id'     => 0,
                );
            }
            update_post_meta( $id, self::META_KEY, $template['slug'] );
            return array(
                'status' => 'elementor_added',
                'id'     => $id,
            );
        }

        /**
         * @param string $title    Title.
         * @param array  $elements Elementor elements.
         * @return int Post ID or 0.
         */
        public static function insert_elementor_library_post( $title, $elements ) {
            $id = wp_insert_post( array(
                'post_type'   => 'elementor_library',
                'post_status' => 'publish',
                'post_title'  => $title,
            ), true );
            if ( is_wp_error( $id ) || !$id ) {
                return 0;
            }
            update_post_meta( $id, '_elementor_edit_mode', 'builder' );
            update_post_meta( $id, '_elementor_template_type', 'section' );
            update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $elements ) ) );
            if ( defined( 'ELEMENTOR_VERSION' ) ) {
                update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
            }
            wp_set_object_terms( $id, 'section', 'elementor_library_type' );
            return (int) $id;
        }

    }

}