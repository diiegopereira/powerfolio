<?php
/**
 * PowerFolio Templates (DOTREX-24): full portfolio pages.
 *
 * Adds the "Full pages" tab to the Templates screen (Powerfolio_Templates).
 * Each page is a list of sections (templates/pages.php) rendered as:
 * - Gutenberg: core blocks + the PowerFolio block, no theme-specific blocks.
 * - Elementor: Elementor Free widgets + the PowerFolio widget (no Elementor Pro).
 *
 * Import creates a draft page and opens it in the chosen editor. Demo images
 * and (optionally) demo projects are created once and marked with
 * _powerfolio_demo = 1, so "Remove demo content" deletes only them.
 *
 * Free imports only the Free pages. PRO pages show as locked cards; their
 * content and images live in __premium_only files/folders.
 *
 * @package PowerFolio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Powerfolio_Templates_Pages' ) ) {

	class Powerfolio_Templates_Pages {

		const TAB            = 'pages';
		const ACTION_IMPORT  = 'powerfolio_template_import_page';
		const ACTION_REMOVE  = 'powerfolio_template_remove_demo';
		const DEMO_META      = '_powerfolio_demo';
		const DEMO_FILE_META = '_powerfolio_demo_file';
		const PAGE_META      = '_powerfolio_page_template';
		const CAPABILITY     = 'edit_pages';
		const REMOVE_CAP     = 'manage_options';
		const TAXONOMY       = 'elemenfoliocategory';
		const POST_TYPE      = 'elemenfolio';

		/** Section types a page can use. */
		const SECTION_TYPES = array( 'hero', 'about', 'grid', 'services', 'stats', 'testimonial', 'cta' );

		/** Grid used when a page points to a grid that is not available. */
		const FALLBACK_GRID = 'classic-boxes';

		/** Anchor of the grid section (hero buttons point to it). */
		const WORK_ANCHOR = 'work';

		/** Contact link of the call-to-action buttons (the user edits it). */
		const CONTACT_URL = 'mailto:hello@example.com';

		/**
		 * Elementor colors, written explicitly (not the kit's Global Colors) so an
		 * imported page looks like its thumbnail on any kit: near-black text,
		 * black buttons with white text (contrast 18.9:1).
		 */
		const INK         = '#111111';
		const INK_SOFT    = '#444444';
		const BUTTON_BG   = '#111111';
		const BUTTON_TEXT = '#FFFFFF';

		/** Page templates without the page title, used when the active theme has one. */
		const NO_TITLE_TEMPLATES = array( 'page-no-title' );

		/** Light neutral background that works on light and dark themes. */
		const TINT = 'rgba(128,128,128,0.08)';

		/** @var array Catalog cache, keyed by PRO state. */
		private static $catalog = array();

		/** @var array Image list cache, keyed by PRO state. */
		private static $images = array();

		public static function init() {
			add_filter( 'powerfolio_templates_tabs', array( __CLASS__, 'add_tab' ) );
			add_action( 'powerfolio_templates_render_tab', array( __CLASS__, 'render_tab' ) );
			add_action( 'admin_post_' . self::ACTION_IMPORT, array( __CLASS__, 'handle_import' ) );
			add_action( 'admin_post_' . self::ACTION_REMOVE, array( __CLASS__, 'handle_remove_demo' ) );
			add_filter( 'elementor/document/wrapper_attributes', array( __CLASS__, 'elementor_wrapper_attributes' ), 10, 2 );
		}

		/**
		 * Block themes constrain the post content to the content width. Pages
		 * imported from a template with Elementor render inside the theme's
		 * template there, so their Elementor wrapper gets "alignfull" (core CSS
		 * makes it full width). Only pages created by this feature are touched.
		 *
		 * @param array  $attributes Wrapper attributes.
		 * @param object $document   Elementor document.
		 * @return array
		 */
		public static function elementor_wrapper_attributes( $attributes, $document = null ) {
			if ( ! is_array( $attributes ) || ! is_object( $document ) || ! method_exists( $document, 'get_main_id' ) ) {
				return $attributes;
			}
			if ( ! function_exists( 'wp_is_block_theme' ) || ! wp_is_block_theme() ) {
				return $attributes;
			}
			$post_id = (int) $document->get_main_id();
			if ( ! $post_id || '' === (string) get_post_meta( $post_id, self::PAGE_META, true ) ) {
				return $attributes;
			}
			if ( in_array( get_post_meta( $post_id, '_wp_page_template', true ), array( 'elementor_header_footer', 'elementor_canvas' ), true ) ) {
				return $attributes;
			}
			$class = isset( $attributes['class'] ) ? (string) $attributes['class'] : '';
			if ( false === strpos( ' ' . $class . ' ', ' alignfull ' ) ) {
				$attributes['class'] = trim( $class . ' alignfull' );
			}
			return $attributes;
		}

		/**
		 * @param array $tabs Tabs of the Templates screen.
		 * @return array
		 */
		public static function add_tab( $tabs ) {
			if ( ! is_array( $tabs ) ) {
				$tabs = array();
			}
			$tabs[ self::TAB ] = __( 'Full pages', 'portfolio-elementor' );
			return $tabs;
		}

		/* ------------------------------------------------------------------ */
		/* Catalog                                                              */
		/* ------------------------------------------------------------------ */

		/**
		 * @return string Plugin root, with trailing slash.
		 */
		private static function root() {
			return dirname( __DIR__ ) . '/';
		}

		/**
		 * PRO data (page sections + images), or an empty set in Free.
		 *
		 * @param bool $is_pro PRO state.
		 * @return array { pages: array, images: array }
		 */
		public static function get_pro_data( $is_pro ) {
			$data = array(
				'pages'  => array(),
				'images' => array(),
			);

			if ( ! $is_pro ) {
				return $data;
			}

			$file = self::root() . 'templates/pages__premium_only.php';
			if ( file_exists( $file ) ) {
				$loaded = include $file;
				if ( is_array( $loaded ) ) {
					foreach ( array( 'pages', 'images' ) as $key ) {
						if ( isset( $loaded[ $key ] ) && is_array( $loaded[ $key ] ) ) {
							$data[ $key ] = $loaded[ $key ];
						}
					}
				}
			}

			return $data;
		}

		/**
		 * Free demo content: images and projects.
		 *
		 * @return array { images: array, projects: array }
		 */
		public static function get_demo_content() {
			$content = include self::root() . 'templates/demo-content.php';
			if ( ! is_array( $content ) ) {
				$content = array();
			}
			return array(
				'images'   => isset( $content['images'] ) && is_array( $content['images'] ) ? $content['images'] : array(),
				'projects' => isset( $content['projects'] ) && is_array( $content['projects'] ) ? $content['projects'] : array(),
			);
		}

		/**
		 * Demo images usable with the current plan. key => { file, alt }.
		 * Only files inside templates/ are accepted.
		 *
		 * @param bool|null $is_pro PRO state.
		 * @return array
		 */
		public static function get_images( $is_pro = null ) {
			if ( null === $is_pro ) {
				$is_pro = Powerfolio_Templates::is_pro();
			}
			$cache_key = $is_pro ? 'pro' : 'free';
			if ( isset( self::$images[ $cache_key ] ) ) {
				return self::$images[ $cache_key ];
			}

			$demo   = self::get_demo_content();
			$pro    = self::get_pro_data( $is_pro );
			$images = array();

			foreach ( array_merge( $demo['images'], $pro['images'] ) as $key => $image ) {
				if ( ! is_string( $key ) || sanitize_key( $key ) !== $key || ! is_array( $image ) || empty( $image['file'] ) ) {
					continue;
				}
				$file = (string) $image['file'];
				if ( ! preg_match( '#^templates/demo(__premium_only)?/[a-z0-9\-]+\.webp$#', $file ) ) {
					continue;
				}
				$images[ $key ] = array(
					'file' => $file,
					'alt'  => isset( $image['alt'] ) ? (string) $image['alt'] : '',
				);
			}

			self::$images[ $cache_key ] = $images;

			return $images;
		}

		/**
		 * Raw page definitions with the PRO sections merged when available.
		 *
		 * @param bool $is_pro PRO state.
		 * @return array
		 */
		public static function get_raw_definitions( $is_pro ) {
			$definitions = include self::root() . 'templates/pages.php';
			if ( ! is_array( $definitions ) ) {
				return array();
			}

			$pro = self::get_pro_data( $is_pro );

			foreach ( $definitions as $index => $definition ) {
				if ( isset( $definition['tier'], $definition['slug'] ) && 'pro' === $definition['tier'] ) {
					// Never trust sections written in the Free file for a PRO page.
					unset( $definitions[ $index ]['sections'] );
					if ( isset( $pro['pages'][ $definition['slug'] ] ) ) {
						$definitions[ $index ]['sections'] = $pro['pages'][ $definition['slug'] ];
					}
				}
			}

			return $definitions;
		}

		/**
		 * Normalized catalog keyed by slug. Each item: slug, name, niche,
		 * description, tier, type, sections, thumbnail, preview, available.
		 *
		 * @param bool|null $is_pro PRO state. Null = Freemius.
		 * @return array
		 */
		public static function get_catalog( $is_pro = null ) {
			if ( null === $is_pro ) {
				$is_pro = Powerfolio_Templates::is_pro();
			}
			$cache_key = $is_pro ? 'pro' : 'free';
			if ( isset( self::$catalog[ $cache_key ] ) ) {
				return self::$catalog[ $cache_key ];
			}

			$images  = self::get_images( $is_pro );
			$catalog = array();

			foreach ( self::get_raw_definitions( $is_pro ) as $definition ) {
				$item = self::normalize_definition( $definition, $images, $is_pro );
				if ( null === $item || isset( $catalog[ $item['slug'] ] ) ) {
					continue;
				}

				$item['available'] = ( 'free' === $item['tier'] || $is_pro ) && ! empty( $item['sections'] );
				if ( ! $item['available'] ) {
					$item['sections'] = array();
				}

				$catalog[ $item['slug'] ] = $item;
			}

			self::$catalog[ $cache_key ] = $catalog;

			return $catalog;
		}

		public static function reset_cache() {
			self::$catalog = array();
			self::$images  = array();
		}

		/**
		 * @param mixed $definition Raw definition.
		 * @param array $images     Available images.
		 * @param bool  $is_pro     PRO state.
		 * @return array|null
		 */
		public static function normalize_definition( $definition, $images, $is_pro ) {
			if ( ! is_array( $definition ) || empty( $definition['slug'] ) || ! is_string( $definition['slug'] ) ) {
				return null;
			}

			$slug = sanitize_key( $definition['slug'] );
			if ( '' === $slug || $slug !== $definition['slug'] ) {
				return null;
			}

			$tier = ( isset( $definition['tier'] ) && 'pro' === $definition['tier'] ) ? 'pro' : 'free';

			$sections = array();
			if ( isset( $definition['sections'] ) && is_array( $definition['sections'] ) ) {
				foreach ( $definition['sections'] as $section ) {
					$clean = self::sanitize_section( $section, $images, $is_pro );
					if ( null !== $clean ) {
						$sections[] = $clean;
					}
				}
			}

			$preview_dir = 'pro' === $tier ? 'templates/previews__premium_only/' : 'templates/previews/';

			return array(
				'slug'        => $slug,
				'name'        => isset( $definition['name'] ) ? (string) $definition['name'] : $slug,
				'niche'       => isset( $definition['niche'] ) ? (string) $definition['niche'] : '',
				'description' => isset( $definition['description'] ) ? (string) $definition['description'] : '',
				'tier'        => $tier,
				'type'        => 'page',
				'sections'    => $sections,
				'thumbnail'   => 'templates/thumbs/pages/' . $slug . '.webp',
				'preview'     => $preview_dir . $slug . '.webp',
			);
		}

		/**
		 * Keep only known section types and fields. Unknown images are dropped,
		 * an unavailable grid falls back to a Free grid.
		 *
		 * @param mixed $section Raw section.
		 * @param array $images  Available images.
		 * @param bool  $is_pro  PRO state.
		 * @return array|null
		 */
		public static function sanitize_section( $section, $images, $is_pro ) {
			if ( ! is_array( $section ) || empty( $section['type'] ) || ! in_array( $section['type'], self::SECTION_TYPES, true ) ) {
				return null;
			}

			$clean = array( 'type' => $section['type'] );

			foreach ( array( 'eyebrow', 'title', 'text', 'button', 'quote', 'name', 'role' ) as $field ) {
				if ( isset( $section[ $field ] ) && is_scalar( $section[ $field ] ) ) {
					$clean[ $field ] = sanitize_text_field( (string) $section[ $field ] );
				}
			}

			switch ( $section['type'] ) {
				case 'hero':
					$clean['variant'] = ( isset( $section['variant'] ) && in_array( $section['variant'], array( 'cover', 'split', 'minimal' ), true ) ) ? $section['variant'] : 'minimal';
					break;
				case 'about':
					$clean['variant'] = ( isset( $section['variant'] ) && 'image-right' === $section['variant'] ) ? 'image-right' : 'image-left';
					break;
				case 'grid':
					$grid          = isset( $section['grid'] ) && is_string( $section['grid'] ) ? sanitize_key( $section['grid'] ) : '';
					$template      = Powerfolio_Templates::get_template( $grid, $is_pro );
					$clean['grid'] = ( $template && self::grid_supports_pages( $template ) ) ? $grid : self::FALLBACK_GRID;
					break;
				case 'services':
				case 'stats':
					$clean['items'] = array();
					if ( isset( $section['items'] ) && is_array( $section['items'] ) ) {
						foreach ( array_slice( $section['items'], 0, 4 ) as $item ) {
							if ( ! is_array( $item ) ) {
								continue;
							}
							$clean['items'][] = array(
								'title' => isset( $item['title'] ) ? sanitize_text_field( (string) $item['title'] ) : ( isset( $item['value'] ) ? sanitize_text_field( (string) $item['value'] ) : '' ),
								'text'  => isset( $item['text'] ) ? sanitize_text_field( (string) $item['text'] ) : ( isset( $item['label'] ) ? sanitize_text_field( (string) $item['label'] ) : '' ),
							);
						}
					}
					if ( empty( $clean['items'] ) ) {
						return null;
					}
					break;
			}

			if ( in_array( $section['type'], array( 'hero', 'about' ), true ) ) {
				$image = isset( $section['image'] ) && is_string( $section['image'] ) ? $section['image'] : '';
				if ( isset( $images[ $image ] ) && ( 'about' === $section['type'] || 'minimal' !== $clean['variant'] ) ) {
					$clean['image'] = $image;
				} elseif ( 'hero' === $section['type'] ) {
					$clean['variant'] = 'minimal';
				} else {
					return null;
				}
			}

			return $clean;
		}

		/**
		 * A grid used inside a page must work in both editors.
		 *
		 * @param array $template Grid template.
		 * @return bool
		 */
		public static function grid_supports_pages( $template ) {
			return Powerfolio_Templates::supports( $template, 'gutenberg' ) && Powerfolio_Templates::supports( $template, 'elementor' );
		}

		/**
		 * @param string    $slug   Page slug.
		 * @param bool|null $is_pro PRO state.
		 * @return array|null
		 */
		public static function get_page( $slug, $is_pro = null ) {
			$catalog = self::get_catalog( $is_pro );
			$slug    = is_string( $slug ) ? sanitize_key( $slug ) : '';
			return isset( $catalog[ $slug ] ) ? $catalog[ $slug ] : null;
		}

		/**
		 * Image keys a page uses.
		 *
		 * @param array $page Page.
		 * @return array
		 */
		public static function get_page_image_keys( $page ) {
			$keys = array();
			foreach ( $page['sections'] as $section ) {
				if ( ! empty( $section['image'] ) ) {
					$keys[] = $section['image'];
				}
			}
			return array_values( array_unique( $keys ) );
		}

		/**
		 * Image data for the builders when nothing was imported (plugin URLs).
		 *
		 * @param array $page Page.
		 * @return array key => { id, url, alt }
		 */
		public static function get_plugin_image_map( $page ) {
			$images = self::get_images();
			$map    = array();
			foreach ( self::get_page_image_keys( $page ) as $key ) {
				if ( isset( $images[ $key ] ) ) {
					$map[ $key ] = array(
						'id'  => 0,
						'url' => plugin_dir_url( __DIR__ ) . $images[ $key ]['file'],
						'alt' => $images[ $key ]['alt'],
					);
				}
			}
			return $map;
		}

		/* ------------------------------------------------------------------ */
		/* Gutenberg                                                            */
		/* ------------------------------------------------------------------ */

		/**
		 * Block comment + markup.
		 *
		 * @param string $name  Block name without "core/".
		 * @param array  $attrs Attributes.
		 * @param string $html  Inner HTML (already escaped).
		 * @return string
		 */
		private static function block( $name, $attrs, $html ) {
			$json = empty( $attrs ) ? '' : ' ' . wp_json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP );
			return '<!-- wp:' . $name . $json . " -->\n" . $html . "\n<!-- /wp:" . $name . " -->\n";
		}

		/**
		 * @param array $padding top/right/bottom/left preset slugs (spacing).
		 * @return array { attr: array, css: string }
		 */
		private static function padding( $padding ) {
			$attr = array();
			$css  = array();
			foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
				if ( isset( $padding[ $side ] ) ) {
					$attr[ $side ] = 'var:preset|spacing|' . $padding[ $side ];
					$css[]         = 'padding-' . $side . ':var(--wp--preset--spacing--' . $padding[ $side ] . ')';
				}
			}
			return array(
				'attr' => $attr,
				'css'  => implode( ';', $css ),
			);
		}

		/**
		 * Full-width section group with a constrained content width.
		 *
		 * @param string $inner  Inner blocks.
		 * @param array  $args   tint (bool), anchor (string), padding (array).
		 * @return string
		 */
		public static function gb_section( $inner, $args = array() ) {
			$padding = self::padding( isset( $args['padding'] ) ? $args['padding'] : array( 'top' => '70', 'right' => '40', 'bottom' => '70', 'left' => '40' ) );
			$attrs   = array();
			$classes = array( 'wp-block-group', 'alignfull' );
			$styles  = array();

			if ( ! empty( $args['anchor'] ) ) {
				$attrs['anchor'] = $args['anchor'];
			}
			$attrs['align'] = 'full';
			$attrs['style'] = array( 'spacing' => array( 'padding' => $padding['attr'] ) );
			if ( ! empty( $args['tint'] ) ) {
				$attrs['style']['color'] = array( 'background' => self::TINT );
				$classes[]               = 'has-background';
				$styles[]                = 'background-color:' . self::TINT;
			}
			$styles[]        = $padding['css'];
			$attrs['layout'] = array(
				'type'        => 'constrained',
				'contentSize' => '1140px',
			);

			$id = ! empty( $args['anchor'] ) ? ' id="' . esc_attr( $args['anchor'] ) . '"' : '';

			return self::block( 'group', $attrs, '<div' . $id . ' class="' . implode( ' ', $classes ) . '" style="' . implode( ';', $styles ) . '">' . "\n" . $inner . '</div>' );
		}

		/**
		 * @param string $text  Text.
		 * @param int    $level 1-6.
		 * @param string $align '' or center.
		 * @return string
		 */
		public static function gb_heading( $text, $level = 2, $align = '' ) {
			$attrs   = array();
			$classes = array( 'wp-block-heading' );
			if ( $align ) {
				$attrs['textAlign'] = $align;
				$classes[]          = 'has-text-align-' . $align;
			}
			if ( 2 !== $level ) {
				$attrs['level'] = $level;
			}
			return self::block( 'heading', $attrs, '<h' . $level . ' class="' . implode( ' ', $classes ) . '">' . esc_html( $text ) . '</h' . $level . '>' );
		}

		/**
		 * @param string $text Text.
		 * @param array  $args align, size (preset slug), eyebrow (bool), bold (bool).
		 * @return string
		 */
		public static function gb_paragraph( $text, $args = array() ) {
			$attrs   = array();
			$classes = array();
			$styles  = array();

			if ( ! empty( $args['align'] ) ) {
				$attrs['align'] = $args['align'];
				$classes[]      = 'has-text-align-' . $args['align'];
			}
			$typography = array();
			if ( ! empty( $args['bold'] ) ) {
				$typography['fontWeight'] = '700';
				$styles[]                 = 'font-weight:700';
			}
			if ( ! empty( $args['eyebrow'] ) ) {
				$typography['letterSpacing'] = '0.12em';
				$typography['textTransform'] = 'uppercase';
				$styles[]                    = 'letter-spacing:0.12em';
				$styles[]                    = 'text-transform:uppercase';
				$args['size']                = 'small';
			}
			if ( ! empty( $typography ) ) {
				$attrs['style'] = array( 'typography' => $typography );
			}
			if ( ! empty( $args['size'] ) ) {
				$attrs['fontSize'] = $args['size'];
				$classes[]         = 'has-' . $args['size'] . '-font-size';
			}

			$class = empty( $classes ) ? '' : ' class="' . implode( ' ', $classes ) . '"';
			$style = empty( $styles ) ? '' : ' style="' . implode( ';', $styles ) . '"';

			return self::block( 'paragraph', $attrs, '<p' . $class . $style . '>' . esc_html( $text ) . '</p>' );
		}

		/**
		 * @param string $label   Label.
		 * @param string $url     URL.
		 * @param string $justify left|center.
		 * @return string
		 */
		public static function gb_button( $label, $url, $justify = 'left' ) {
			$attrs = 'center' === $justify ? array( 'layout' => array( 'type' => 'flex', 'justifyContent' => 'center' ) ) : array();
			$link  = self::block( 'button', array(), '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></div>' );
			return self::block( 'buttons', $attrs, '<div class="wp-block-buttons">' . $link . '</div>' );
		}

		/**
		 * @param array  $image  { id, url, alt }.
		 * @param string $ratio  Aspect ratio (e.g. 4/5).
		 * @return string
		 */
		public static function gb_image( $image, $ratio = '4/5' ) {
			$attrs = array();
			if ( ! empty( $image['id'] ) ) {
				$attrs['id'] = (int) $image['id'];
			}
			$attrs['aspectRatio']     = $ratio;
			$attrs['scale']           = 'cover';
			$attrs['sizeSlug']        = 'large';
			$attrs['linkDestination'] = 'none';

			$class = ! empty( $image['id'] ) ? ' class="wp-image-' . (int) $image['id'] . '"' : '';

			return self::block( 'image', $attrs, '<figure class="wp-block-image size-large"><img src="' . esc_url( $image['url'] ) . '" alt="' . esc_attr( $image['alt'] ) . '"' . $class . ' style="aspect-ratio:' . esc_attr( $ratio ) . ';object-fit:cover"/></figure>' );
		}

		/**
		 * @param array $columns Inner markup per column.
		 * @param array $widths  Optional width per column (e.g. 50%).
		 * @return string
		 */
		public static function gb_columns( $columns, $widths = array() ) {
			$html = '';
			foreach ( array_values( $columns ) as $index => $inner ) {
				$attrs = array( 'verticalAlignment' => 'center' );
				$style = '';
				if ( ! empty( $widths[ $index ] ) ) {
					$attrs['width'] = $widths[ $index ];
					$style          = ' style="flex-basis:' . esc_attr( $widths[ $index ] ) . '"';
				}
				$html .= self::block( 'column', $attrs, '<div class="wp-block-column is-vertically-aligned-center"' . $style . '>' . $inner . '</div>' );
			}
			return self::block( 'columns', array( 'verticalAlignment' => 'center' ), '<div class="wp-block-columns are-vertically-aligned-center">' . $html . '</div>' );
		}

		/**
		 * Gutenberg markup of a page.
		 *
		 * @param array $page       Page (catalog item).
		 * @param array $images     key => { id, url, alt }.
		 * @param int   $hero_level Heading level of the hero title: 1, or 2 when
		 *                          the theme already prints the page title as H1.
		 * @return string
		 */
		public static function get_block_markup( $page, $images, $hero_level = 1 ) {
			$html = '';
			foreach ( $page['sections'] as $section ) {
				$html .= self::gb_render_section( $section, $images, $hero_level );
			}
			return $html;
		}

		/**
		 * @param array $section    Section.
		 * @param array $images     Images.
		 * @param int   $hero_level Hero heading level.
		 * @return string
		 */
		public static function gb_render_section( $section, $images, $hero_level = 1 ) {
			$s     = array_merge( array( 'eyebrow' => '', 'title' => '', 'text' => '', 'button' => '' ), $section );
			$image = ( ! empty( $s['image'] ) && isset( $images[ $s['image'] ] ) ) ? $images[ $s['image'] ] : null;
			$work  = '#' . self::WORK_ANCHOR;

			switch ( $s['type'] ) {
				case 'hero':
					if ( 'cover' === $s['variant'] && $image ) {
						$inner = self::gb_text_stack( $s, $hero_level, 'center', $work );
						return self::gb_cover( $image, $inner );
					}
					if ( 'split' === $s['variant'] && $image ) {
						$inner = self::gb_columns( array( self::gb_text_stack( $s, $hero_level, '', $work ), self::gb_image( $image, '4/5' ) ), array( '55%', '45%' ) );
						return self::gb_section( $inner, array( 'padding' => array( 'top' => '80', 'right' => '40', 'bottom' => '80', 'left' => '40' ) ) );
					}
					return self::gb_section( self::gb_text_stack( $s, $hero_level, '', $work ), array( 'padding' => array( 'top' => '80', 'right' => '40', 'bottom' => '80', 'left' => '40' ) ) );

				case 'about':
					$text    = self::gb_text_stack( $s, 2, '', '' );
					$picture = $image ? self::gb_image( $image, '4/5' ) : '';
					$columns = 'image-right' === $s['variant'] ? array( $text, $picture ) : array( $picture, $text );
					return self::gb_section( self::gb_columns( $columns ), array( 'tint' => true ) );

				case 'grid':
					$grid  = Powerfolio_Templates::get_template( $s['grid'] );
					$inner = self::gb_heading( $s['title'], 2, 'center' );
					if ( '' !== $s['text'] ) {
						$inner .= self::gb_paragraph( $s['text'], array( 'align' => 'center' ) );
					}
					if ( $grid ) {
						$inner .= Powerfolio_Templates::get_block_markup( $grid ) . "\n";
					}
					return self::gb_section( $inner, array( 'anchor' => self::WORK_ANCHOR ) );

				case 'services':
					$columns = array();
					foreach ( $s['items'] as $item ) {
						$columns[] = self::gb_heading( $item['title'], 3 ) . self::gb_paragraph( $item['text'] );
					}
					return self::gb_section( self::gb_heading( $s['title'], 2, 'center' ) . self::gb_columns( $columns ) );

				case 'stats':
					$columns = array();
					foreach ( $s['items'] as $item ) {
						$columns[] = self::gb_paragraph( $item['title'], array( 'align' => 'center', 'size' => 'x-large', 'bold' => true ) ) . self::gb_paragraph( $item['text'], array( 'align' => 'center' ) );
					}
					return self::gb_section( self::gb_columns( $columns ), array( 'padding' => array( 'top' => '50', 'right' => '40', 'bottom' => '50', 'left' => '40' ) ) );

				case 'testimonial':
					$inner = self::gb_paragraph( '“' . ( isset( $s['quote'] ) ? $s['quote'] : '' ) . '”', array( 'align' => 'center', 'size' => 'x-large' ) )
						. self::gb_paragraph( trim( ( isset( $s['name'] ) ? $s['name'] : '' ) . ( ! empty( $s['role'] ) ? ', ' . $s['role'] : '' ) ), array( 'align' => 'center', 'eyebrow' => true ) );
					return self::gb_section( $inner );

				case 'cta':
					$inner = self::gb_heading( $s['title'], 2, 'center' );
					if ( '' !== $s['text'] ) {
						$inner .= self::gb_paragraph( $s['text'], array( 'align' => 'center' ) );
					}
					$inner .= self::gb_button( $s['button'], self::CONTACT_URL, 'center' );
					return self::gb_section( $inner, array( 'tint' => true ) );
			}

			return '';
		}

		/**
		 * Eyebrow, heading, text and button.
		 *
		 * @param array  $s      Section.
		 * @param int    $level  Heading level.
		 * @param string $align  '' or center.
		 * @param string $url    Button URL ('' = no button).
		 * @return string
		 */
		private static function gb_text_stack( $s, $level, $align, $url ) {
			$p    = $align ? array( 'align' => $align ) : array();
			$html = '';
			if ( '' !== $s['eyebrow'] ) {
				$html .= self::gb_paragraph( $s['eyebrow'], array_merge( $p, array( 'eyebrow' => true ) ) );
			}
			$html .= self::gb_heading( $s['title'], $level, $align );
			if ( '' !== $s['text'] ) {
				$html .= self::gb_paragraph( $s['text'], array_merge( $p, '' !== $url ? array( 'size' => 'large' ) : array() ) );
			}
			if ( $url && '' !== $s['button'] ) {
				$html .= self::gb_button( $s['button'], $url, $align ? $align : 'left' );
			}
			return $html;
		}

		/**
		 * Full-width cover with a dark overlay.
		 *
		 * @param array  $image { id, url, alt }.
		 * @param string $inner Inner blocks.
		 * @return string
		 */
		public static function gb_cover( $image, $inner ) {
			$padding = self::padding( array( 'top' => '80', 'right' => '40', 'bottom' => '80', 'left' => '40' ) );
			$attrs   = array( 'url' => $image['url'] );
			if ( ! empty( $image['id'] ) ) {
				$attrs['id'] = (int) $image['id'];
			}
			$attrs['dimRatio']           = 50;
			$attrs['customOverlayColor'] = '#111111';
			$attrs['isUserOverlayColor'] = true;
			$attrs['minHeight']          = 640;
			$attrs['minHeightUnit']      = 'px';
			$attrs['align']              = 'full';
			$attrs['style']              = array( 'spacing' => array( 'padding' => $padding['attr'] ) );
			$attrs['layout']             = array(
				'type'        => 'constrained',
				'contentSize' => '820px',
			);

			$img_class = 'wp-block-cover__image-background' . ( ! empty( $image['id'] ) ? ' wp-image-' . (int) $image['id'] : '' );

			$html = '<div class="wp-block-cover alignfull" style="' . $padding['css'] . ';min-height:640px">'
				. '<img class="' . $img_class . '" alt="" src="' . esc_url( $image['url'] ) . '" data-object-fit="cover"/>'
				. '<span aria-hidden="true" class="wp-block-cover__background has-background-dim" style="background-color:#111111"></span>'
				. '<div class="wp-block-cover__inner-container">' . "\n" . $inner . '</div></div>';

			return self::block( 'cover', $attrs, $html );
		}

		/* ------------------------------------------------------------------ */
		/* Elementor                                                            */
		/* ------------------------------------------------------------------ */

		/**
		 * @param string $seed Seed.
		 * @return string 7-char hex id.
		 */
		private static function el_id( $seed ) {
			return substr( md5( 'powerfolio-page-' . $seed ), 0, 7 );
		}

		/**
		 * @param string $seed     Seed.
		 * @param string $type     Widget type.
		 * @param array  $settings Settings.
		 * @return array
		 */
		private static function el_widget( $seed, $type, $settings ) {
			return array(
				'id'         => self::el_id( $seed ),
				'elType'     => 'widget',
				'widgetType' => $type,
				'isInner'    => false,
				'settings'   => $settings,
				'elements'   => array(),
			);
		}

		/**
		 * @param string $seed    Seed.
		 * @param array  $columns Widgets per column.
		 * @param array  $args    tint, anchor, padding (px), settings (extra), inner.
		 * @return array
		 */
		private static function el_section( $seed, $columns, $args = array() ) {
			$pad      = isset( $args['padding'] ) ? (string) $args['padding'] : '96';
			$settings = array(
				'content_width'    => array( 'unit' => 'px', 'size' => 1140 ),
				'gap'              => 'extended',
				'content_position' => 'middle',
				'padding'          => array( 'unit' => 'px', 'top' => $pad, 'right' => '24', 'bottom' => $pad, 'left' => '24', 'isLinked' => false ),
				'padding_mobile'   => array( 'unit' => 'px', 'top' => (string) min( 64, (int) $pad ), 'right' => '20', 'bottom' => (string) min( 64, (int) $pad ), 'left' => '20', 'isLinked' => false ),
			);
			if ( ! empty( $args['tint'] ) ) {
				$settings['background_background'] = 'classic';
				$settings['background_color']      = self::TINT;
			}
			if ( ! empty( $args['anchor'] ) ) {
				$settings['_element_id'] = $args['anchor'];
			}
			if ( ! empty( $args['settings'] ) ) {
				$settings = array_merge( $settings, $args['settings'] );
			}

			$count    = max( 1, count( $columns ) );
			$size     = 3 === $count ? 33 : (int) floor( 100 / $count );
			$elements = array();
			foreach ( array_values( $columns ) as $index => $widgets ) {
				$elements[] = array(
					'id'       => self::el_id( $seed . '-col-' . $index ),
					'elType'   => 'column',
					'isInner'  => false,
					'settings' => array( '_column_size' => $size, '_inline_size' => null ),
					'elements' => $widgets,
				);
			}
			$settings['structure'] = $count . '0';

			return array(
				'id'       => self::el_id( $seed ),
				'elType'   => 'section',
				'isInner'  => false,
				'settings' => $settings,
				'elements' => $elements,
			);
		}

		/**
		 * @param string $seed  Seed.
		 * @param string $text  Text.
		 * @param string $tag   h1-h6.
		 * @param string $align left|center.
		 * @param array  $extra Extra settings.
		 * @return array
		 */
		private static function el_heading( $seed, $text, $tag, $align = 'left', $extra = array() ) {
			return self::el_widget(
				$seed,
				'heading',
				array_merge(
					array(
						'title'       => $text,
						'header_size' => $tag,
						'align'       => $align,
						'title_color' => self::INK,
						'__globals__' => array( 'title_color' => '' ),
					),
					$extra
				)
			);
		}

		/**
		 * @param string $seed  Seed.
		 * @param string $text  Plain text.
		 * @param string $align left|center.
		 * @param array  $extra Extra settings.
		 * @return array
		 */
		private static function el_text( $seed, $text, $align = 'left', $extra = array() ) {
			return self::el_widget(
				$seed,
				'text-editor',
				array_merge(
					array(
						'editor'      => '<p>' . esc_html( $text ) . '</p>',
						'align'       => $align,
						'text_color'  => self::INK,
						'__globals__' => array( 'text_color' => '' ),
					),
					$extra
				)
			);
		}

		/**
		 * Small uppercase label.
		 */
		private static function el_eyebrow( $seed, $text, $align = 'left', $color = '' ) {
			$extra = array(
				'typography_typography'     => 'custom',
				'typography_font_size'      => array( 'unit' => 'px', 'size' => 13 ),
				'typography_text_transform' => 'uppercase',
				'typography_letter_spacing' => array( 'unit' => 'px', 'size' => 2 ),
			);
			if ( $color ) {
				$extra['text_color']  = $color;
				$extra['__globals__'] = array( 'text_color' => '' );
			}
			return self::el_text( $seed, $text, $align, $extra );
		}

		private static function el_button( $seed, $label, $url, $align = 'left' ) {
			return self::el_widget(
				$seed,
				'button',
				array(
					'text'                          => $label,
					'link'                          => array( 'url' => $url, 'is_external' => '', 'nofollow' => '' ),
					'align'                         => $align,
					'size'                          => 'md',
					'button_text_color'             => self::BUTTON_TEXT,
					'background_color'              => self::BUTTON_BG,
					'button_background_background'  => 'classic',
					'button_background_color'       => self::BUTTON_BG,
					'hover_color'                   => self::BUTTON_TEXT,
					'button_background_hover_color' => '#333333',
					'__globals__'                   => array(
						'button_text_color'       => '',
						'background_color'        => '',
						'button_background_color' => '',
					),
				)
			);
		}

		private static function el_image( $seed, $image, $height = 560 ) {
			return self::el_widget(
				$seed,
				'image',
				array(
					'image'             => array( 'url' => $image['url'], 'id' => (int) $image['id'], 'alt' => $image['alt'], 'source' => 'library' ),
					'image_size'        => 'large',
					'width'             => array( 'unit' => '%', 'size' => 100 ),
					'height'            => array( 'unit' => 'px', 'size' => $height ),
					'height_mobile'     => array( 'unit' => 'px', 'size' => 380 ),
					'object-fit'        => 'cover',
				)
			);
		}

		/**
		 * Eyebrow, heading, text, button widgets.
		 */
		private static function el_text_stack( $seed, $s, $tag, $align, $url, $light = false, $hero = false ) {
			$widgets = array();
			$color   = $light ? '#FFFFFF' : '';
			if ( '' !== $s['eyebrow'] ) {
				$widgets[] = self::el_eyebrow( $seed . '-eyebrow', $s['eyebrow'], $align, $color );
			}
			$heading = array();
			if ( $hero ) {
				$heading = array(
					'typography_typography'          => 'custom',
					'typography_font_size'           => array( 'unit' => 'px', 'size' => 54 ),
					'typography_font_size_tablet'    => array( 'unit' => 'px', 'size' => 44 ),
					'typography_font_size_mobile'    => array( 'unit' => 'px', 'size' => 34 ),
					'typography_font_weight'         => '600',
					'typography_line_height'         => array( 'unit' => 'em', 'size' => 1.1 ),
				);
			}
			if ( $light ) {
				$heading['title_color'] = '#FFFFFF';
				$heading['__globals__'] = array( 'title_color' => '' );
			}
			$widgets[] = self::el_heading( $seed . '-title', $s['title'], $tag, $align, $heading );
			if ( '' !== $s['text'] ) {
				$text = $hero ? array(
					'typography_typography' => 'custom',
					'typography_font_size'  => array( 'unit' => 'px', 'size' => 19 ),
				) : array();
				if ( $light ) {
					$text['text_color']  = '#FFFFFF';
					$text['__globals__'] = array( 'text_color' => '' );
				}
				$widgets[] = self::el_text( $seed . '-text', $s['text'], $align, $text );
			}
			if ( $url && '' !== $s['button'] ) {
				$widgets[] = self::el_button( $seed . '-button', $s['button'], $url, $align );
			}
			return $widgets;
		}

		/**
		 * Elementor elements (sections) of a page.
		 *
		 * @param array $page       Page.
		 * @param array $images     key => { id, url, alt }.
		 * @param int   $hero_level Hero heading level (1 or 2).
		 * @return array
		 */
		public static function build_elementor_elements( $page, $images, $hero_level = 1 ) {
			$elements = array();
			foreach ( $page['sections'] as $index => $section ) {
				$element = self::el_render_section( $page['slug'] . '-' . $index, $section, $images, $hero_level );
				if ( $element ) {
					$elements[] = $element;
				}
			}
			return $elements;
		}

		/**
		 * @param string $seed       Seed.
		 * @param array  $section    Section.
		 * @param array  $images     Images.
		 * @param int    $hero_level Hero heading level (1 or 2).
		 * @return array|null
		 */
		public static function el_render_section( $seed, $section, $images, $hero_level = 1 ) {
			$hero_tag = 2 === (int) $hero_level ? 'h2' : 'h1';
			$s        = array_merge( array( 'eyebrow' => '', 'title' => '', 'text' => '', 'button' => '' ), $section );
			$image = ( ! empty( $s['image'] ) && isset( $images[ $s['image'] ] ) ) ? $images[ $s['image'] ] : null;
			$work  = '#' . self::WORK_ANCHOR;

			switch ( $s['type'] ) {
				case 'hero':
					if ( 'cover' === $s['variant'] && $image ) {
						return self::el_section(
							$seed,
							array( self::el_text_stack( $seed, $s, $hero_tag, 'center', $work, true, true ) ),
							array(
								'padding'  => '120',
								'settings' => array(
									'layout'                        => 'full_width',
									'height'                        => 'min-height',
									'custom_height'                 => array( 'unit' => 'px', 'size' => 640 ),
									'custom_height_mobile'          => array( 'unit' => 'px', 'size' => 520 ),
									'content_width'                 => array( 'unit' => 'px', 'size' => 820 ),
									'background_background'         => 'classic',
									'background_image'              => array( 'url' => $image['url'], 'id' => (int) $image['id'], 'source' => 'library' ),
									'background_position'           => 'center center',
									'background_size'               => 'cover',
									'background_overlay_background' => 'classic',
									'background_overlay_color'      => '#111111',
									'background_overlay_opacity'    => array( 'unit' => 'px', 'size' => 0.5 ),
								),
							)
						);
					}
					if ( 'split' === $s['variant'] && $image ) {
						return self::el_section( $seed, array( self::el_text_stack( $seed, $s, $hero_tag, 'left', $work, false, true ), array( self::el_image( $seed . '-image', $image, 600 ) ) ), array( 'padding' => '110' ) );
					}
					return self::el_section( $seed, array( self::el_text_stack( $seed, $s, $hero_tag, 'left', $work, false, true ) ), array( 'padding' => '130' ) );

				case 'about':
					$text    = self::el_text_stack( $seed, $s, 'h2', 'left', '' );
					$picture = $image ? array( self::el_image( $seed . '-image', $image ) ) : array();
					$columns = 'image-right' === $s['variant'] ? array( $text, $picture ) : array( $picture, $text );
					return self::el_section( $seed, $columns, array( 'tint' => true ) );

				case 'grid':
					$grid    = Powerfolio_Templates::get_template( $s['grid'] );
					$widgets = array( self::el_heading( $seed . '-title', $s['title'], 'h2', 'center' ) );
					if ( '' !== $s['text'] ) {
						$widgets[] = self::el_text( $seed . '-text', $s['text'], 'center' );
					}
					if ( $grid ) {
						$widgets[] = self::el_widget( $seed . '-grid', Powerfolio_Templates::ELEMENTOR_WIDGET, Powerfolio_Templates::map_to_elementor_settings( $grid['settings'] ) );
					}
					return self::el_section( $seed, array( $widgets ), array( 'anchor' => self::WORK_ANCHOR ) );

				case 'services':
					$title   = self::el_section( $seed . '-head', array( array( self::el_heading( $seed . '-title', $s['title'], 'h2', 'center' ) ) ), array( 'padding' => '0' ) );
					$columns = array();
					foreach ( $s['items'] as $i => $item ) {
						$columns[] = array(
							self::el_heading( $seed . '-item-' . $i, $item['title'], 'h3' ),
							self::el_text( $seed . '-item-text-' . $i, $item['text'] ),
						);
					}
					$section                = self::el_section( $seed, $columns );
					$section['elements']    = self::el_prepend_inner( $seed, $title, $section['elements'] );
					$section['settings']['structure'] = '10';
					return $section;

				case 'stats':
					$columns = array();
					foreach ( $s['items'] as $i => $item ) {
						$columns[] = array(
							self::el_heading(
								$seed . '-value-' . $i,
								$item['title'],
								'p',
								'center',
								array(
									'typography_typography'  => 'custom',
									'typography_font_size'   => array( 'unit' => 'px', 'size' => 40 ),
									'typography_font_weight' => '700',
								)
							),
							self::el_text( $seed . '-label-' . $i, $item['text'], 'center' ),
						);
					}
					return self::el_section( $seed, $columns, array( 'padding' => '64' ) );

				case 'testimonial':
					return self::el_section(
						$seed,
						array(
							array(
								self::el_widget(
									$seed . '-quote',
									'testimonial',
									array(
										'testimonial_content'   => isset( $s['quote'] ) ? $s['quote'] : '',
										'testimonial_name'      => isset( $s['name'] ) ? $s['name'] : '',
										'testimonial_job'       => isset( $s['role'] ) ? $s['role'] : '',
										'testimonial_image'     => array( 'url' => '', 'id' => '' ),
										'testimonial_alignment' => 'center',
										'content_content_color' => self::INK,
										'name_text_color'       => self::INK,
										'job_text_color'        => self::INK_SOFT,
										'__globals__'           => array(
											'content_content_color' => '',
											'name_text_color'       => '',
											'job_text_color'        => '',
										),
										'content_typography_typography' => 'custom',
										'content_typography_font_size'  => array( 'unit' => 'px', 'size' => 26 ),
									)
								),
							),
						),
						array( 'settings' => array( 'content_width' => array( 'unit' => 'px', 'size' => 820 ) ) )
					);

				case 'cta':
					$widgets = array( self::el_heading( $seed . '-title', $s['title'], 'h2', 'center' ) );
					if ( '' !== $s['text'] ) {
						$widgets[] = self::el_text( $seed . '-text', $s['text'], 'center' );
					}
					$widgets[] = self::el_button( $seed . '-button', $s['button'], self::CONTACT_URL, 'center' );
					return self::el_section( $seed, array( $widgets ), array( 'tint' => true ) );
			}

			return null;
		}

		/**
		 * Services: a one-column section holding the title and an inner
		 * section with the item columns (Elementor sections nest one level).
		 *
		 * @param string $seed    Seed.
		 * @param array  $title   Title section.
		 * @param array  $columns Item columns.
		 * @return array Columns of the outer section.
		 */
		private static function el_prepend_inner( $seed, $title, $columns ) {
			$inner = array(
				'id'       => self::el_id( $seed . '-inner' ),
				'elType'   => 'section',
				'isInner'  => true,
				'settings' => array(
					'structure' => count( $columns ) . '0',
					'gap'       => 'extended',
					'margin'    => array( 'unit' => 'px', 'top' => '24', 'right' => 0, 'bottom' => '0', 'left' => 0, 'isLinked' => false ),
				),
				'elements' => array(),
			);
			foreach ( $columns as $column ) {
				$column['isInner']   = true;
				$inner['elements'][] = $column;
			}

			$widgets = $title['elements'][0]['elements'];

			return array(
				array(
					'id'       => self::el_id( $seed . '-outer-col' ),
					'elType'   => 'column',
					'isInner'  => false,
					'settings' => array( '_column_size' => 100, '_inline_size' => null ),
					'elements' => array_merge( $widgets, array( $inner ) ),
				),
			);
		}

		/* ------------------------------------------------------------------ */
		/* Demo content                                                         */
		/* ------------------------------------------------------------------ */

		/**
		 * Attachment already imported for a demo image.
		 *
		 * @param string $key Image key.
		 * @return int
		 */
		public static function find_demo_attachment( $key ) {
			$posts = get_posts(
				array(
					'post_type'        => 'attachment',
					'post_status'      => 'inherit',
					'meta_key'         => self::DEMO_FILE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'       => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
					'posts_per_page'   => 1,
					'fields'           => 'ids',
					'no_found_rows'    => true,
				)
			);
			return ! empty( $posts ) ? (int) $posts[0] : 0;
		}

		/**
		 * Copy a demo image from the plugin to the media library, once.
		 *
		 * @param string $key Image key.
		 * @return int Attachment ID or 0.
		 */
		public static function import_image( $key ) {
			$images = self::get_images();
			if ( ! isset( $images[ $key ] ) ) {
				return 0;
			}

			$existing = self::find_demo_attachment( $key );
			if ( $existing ) {
				return $existing;
			}

			$source = self::root() . $images[ $key ]['file'];
			if ( ! file_exists( $source ) ) {
				return 0;
			}

			if ( ! function_exists( 'media_handle_sideload' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				require_once ABSPATH . 'wp-admin/includes/media.php';
				require_once ABSPATH . 'wp-admin/includes/image.php';
			}

			// media_handle_sideload() moves the file: work on a copy.
			$tmp = wp_tempnam( $key . '.webp' );
			if ( ! $tmp || ! copy( $source, $tmp ) ) {
				return 0;
			}

			$id = media_handle_sideload(
				array(
					'name'     => 'powerfolio-demo-' . $key . '.webp',
					'tmp_name' => $tmp,
				),
				0,
				$images[ $key ]['alt']
			);

			if ( is_wp_error( $id ) || ! $id ) {
				if ( file_exists( $tmp ) ) {
					wp_delete_file( $tmp );
				}
				return 0;
			}

			update_post_meta( $id, self::DEMO_META, 1 );
			update_post_meta( $id, self::DEMO_FILE_META, $key );
			update_post_meta( $id, '_wp_attachment_image_alt', $images[ $key ]['alt'] );

			return (int) $id;
		}

		/**
		 * Import the images of a page. Falls back to the plugin URL when an
		 * image cannot be imported, so the page never ends up empty.
		 *
		 * @param array $page Page.
		 * @return array key => { id, url, alt }
		 */
		public static function import_page_images( $page ) {
			$map = self::get_plugin_image_map( $page );
			foreach ( array_keys( $map ) as $key ) {
				$id = self::import_image( $key );
				if ( $id ) {
					$url = wp_get_attachment_image_url( $id, 'large' );
					if ( $url ) {
						$map[ $key ]['id']  = $id;
						$map[ $key ]['url'] = $url;
					}
				}
			}
			return $map;
		}

		/**
		 * @return bool True when there is no portfolio project (any status but trash).
		 */
		public static function portfolio_is_empty() {
			$counts = wp_count_posts( self::POST_TYPE );
			if ( ! is_object( $counts ) ) {
				return true;
			}
			foreach ( get_object_vars( $counts ) as $status => $count ) {
				if ( 'trash' !== $status && 'auto-draft' !== $status && (int) $count > 0 ) {
					return false;
				}
			}
			return true;
		}

		/**
		 * Term for a demo category. Terms created here are marked as demo,
		 * existing terms are reused and never marked.
		 *
		 * @param string $name Category name.
		 * @return int Term ID or 0.
		 */
		public static function get_demo_term( $name ) {
			$existing = term_exists( $name, self::TAXONOMY );
			if ( $existing ) {
				return (int) ( is_array( $existing ) ? $existing['term_id'] : $existing );
			}
			$term = wp_insert_term( $name, self::TAXONOMY );
			if ( is_wp_error( $term ) || empty( $term['term_id'] ) ) {
				return 0;
			}
			update_term_meta( (int) $term['term_id'], self::DEMO_META, 1 );
			return (int) $term['term_id'];
		}

		/**
		 * Create the demo projects when the portfolio is empty.
		 *
		 * @return int Number of projects created.
		 */
		public static function create_demo_projects() {
			if ( ! self::portfolio_is_empty() ) {
				return 0;
			}

			$demo    = self::get_demo_content();
			$created = 0;
			$index   = 0;

			foreach ( $demo['projects'] as $project ) {
				if ( ! is_array( $project ) || empty( $project['title'] ) ) {
					continue;
				}

				// One hour apart, in the past. post_date is site-local time: a GMT value
				// would be "in the future" on sites west of UTC and get scheduled.
				$date_gmt = gmdate( 'Y-m-d H:i:s', time() - ( $index++ ) * 3600 );

				$post_id = wp_insert_post(
					array(
						'post_type'     => self::POST_TYPE,
						'post_status'   => 'publish',
						'post_title'    => sanitize_text_field( $project['title'] ),
						'post_content'  => esc_html__( 'Demo project created by PowerFolio Templates. Replace it with your own work.', 'portfolio-elementor' ),
						'post_date'     => get_date_from_gmt( $date_gmt ),
						'post_date_gmt' => $date_gmt,
					),
					true
				);

				if ( is_wp_error( $post_id ) || ! $post_id ) {
					continue;
				}

				update_post_meta( $post_id, self::DEMO_META, 1 );

				if ( ! empty( $project['category'] ) ) {
					$term_id = self::get_demo_term( sanitize_text_field( $project['category'] ) );
					if ( $term_id ) {
						wp_set_object_terms( $post_id, array( $term_id ), self::TAXONOMY );
					}
				}

				if ( ! empty( $project['image'] ) ) {
					$attachment = self::import_image( $project['image'] );
					if ( $attachment ) {
						set_post_thumbnail( $post_id, $attachment );
					}
				}

				++$created;
			}

			return $created;
		}

		/**
		 * IDs of the demo content.
		 *
		 * @return array { projects: int[], attachments: int[], terms: int[] }
		 */
		public static function get_demo_ids() {
			$query = array(
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'meta_key'         => self::DEMO_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'       => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			);

			$projects    = get_posts( array_merge( $query, array( 'post_type' => self::POST_TYPE, 'post_status' => 'any' ) ) );
			$attachments = get_posts( array_merge( $query, array( 'post_type' => 'attachment', 'post_status' => 'inherit' ) ) );
			$terms       = get_terms(
				array(
					'taxonomy'   => self::TAXONOMY,
					'hide_empty' => false,
					'fields'     => 'ids',
					'meta_key'   => self::DEMO_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			);

			return array(
				'projects'    => array_map( 'intval', is_array( $projects ) ? $projects : array() ),
				'attachments' => array_map( 'intval', is_array( $attachments ) ? $attachments : array() ),
				'terms'       => array_map( 'intval', ( is_array( $terms ) ? $terms : array() ) ),
			);
		}

		/**
		 * Delete only the demo content. A demo category still used by a
		 * project of the user is kept.
		 *
		 * @return array Counts { projects, attachments, terms }.
		 */
		public static function remove_demo_content() {
			$ids     = self::get_demo_ids();
			$removed = array(
				'projects'    => 0,
				'attachments' => 0,
				'terms'       => 0,
			);

			foreach ( $ids['projects'] as $id ) {
				if ( 1 === (int) get_post_meta( $id, self::DEMO_META, true ) && self::POST_TYPE === get_post_type( $id ) && wp_trash_post( $id ) ) {
					++$removed['projects'];
				}
			}

			foreach ( $ids['attachments'] as $id ) {
				if ( 1 === (int) get_post_meta( $id, self::DEMO_META, true ) && wp_delete_attachment( $id, true ) ) {
					++$removed['attachments'];
				}
			}

			foreach ( $ids['terms'] as $id ) {
				if ( 1 !== (int) get_term_meta( $id, self::DEMO_META, true ) ) {
					continue;
				}
				$term = get_term( $id, self::TAXONOMY );
				if ( ! $term || is_wp_error( $term ) || (int) $term->count > 0 ) {
					continue;
				}
				if ( true === wp_delete_term( $id, self::TAXONOMY ) ) {
					++$removed['terms'];
				}
			}

			return $removed;
		}

		/* ------------------------------------------------------------------ */
		/* Import                                                               */
		/* ------------------------------------------------------------------ */

		/**
		 * Editor to use: the requested one when allowed, else Elementor when
		 * active, else Gutenberg.
		 *
		 * @param string $requested Requested editor.
		 * @param bool   $elementor Elementor is active.
		 * @return string elementor|gutenberg
		 */
		public static function resolve_editor( $requested, $elementor ) {
			if ( ! $elementor ) {
				return 'gutenberg';
			}
			return 'gutenberg' === $requested ? 'gutenberg' : 'elementor';
		}

		/**
		 * Page template of the active theme that hides the page title
		 * (page-no-title in Twenty Twenty-Five), or '' when there is none.
		 *
		 * @return string
		 */
		public static function get_no_title_template() {
			if ( ! function_exists( 'wp_get_theme' ) ) {
				return '';
			}
			$theme = wp_get_theme();
			if ( ! is_object( $theme ) || ! method_exists( $theme, 'get_page_templates' ) ) {
				return '';
			}
			$available = $theme->get_page_templates( null, 'page' );
			if ( ! is_array( $available ) ) {
				return '';
			}
			$candidates = apply_filters( 'powerfolio_templates_no_title_page_templates', self::NO_TITLE_TEMPLATES );
			foreach ( (array) $candidates as $slug ) {
				if ( is_string( $slug ) && isset( $available[ $slug ] ) ) {
					return $slug;
				}
			}
			return '';
		}

		/**
		 * Page template and hero heading level for an import.
		 *
		 * Block themes (Gutenberg and Elementor alike): the theme's no-title
		 * template when it has one, hero H1; otherwise the default template
		 * (the theme prints the title as H1) and hero H2. Elementor Full Width
		 * is not used on block themes: it falls back to WordPress' legacy
		 * header and footer instead of the theme's.
		 * Classic themes: Elementor uses Elementor Full Width (no page title),
		 * hero H1; Gutenberg follows the block theme rule.
		 *
		 * @param string $editor elementor|gutenberg.
		 * @return array { template: string, hero_level: int }
		 */
		public static function get_page_layout( $editor ) {
			$block_theme = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
			if ( 'elementor' === $editor && ! $block_theme ) {
				return array(
					'template'   => 'elementor_header_footer',
					'hero_level' => 1,
				);
			}
			$template = self::get_no_title_template();
			return array(
				'template'   => $template,
				'hero_level' => '' === $template ? 2 : 1,
			);
		}

		/**
		 * Create the draft page.
		 *
		 * @param array  $page   Page.
		 * @param string $editor elementor|gutenberg.
		 * @param array  $images key => { id, url, alt }.
		 * @return int Post ID or 0.
		 */
		public static function create_page( $page, $editor, $images ) {
			$layout = self::get_page_layout( $editor );
			$post   = array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => $page['name'],
				'post_content' => 'gutenberg' === $editor ? self::get_block_markup( $page, $images, $layout['hero_level'] ) : '',
			);

			$post_id = wp_insert_post( $post, true );
			if ( is_wp_error( $post_id ) || ! $post_id ) {
				return 0;
			}

			update_post_meta( $post_id, self::PAGE_META, $page['slug'] );
			if ( '' !== $layout['template'] ) {
				update_post_meta( $post_id, '_wp_page_template', $layout['template'] );
			}

			if ( 'elementor' === $editor ) {
				update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
				update_post_meta( $post_id, '_elementor_template_type', 'wp-page' );
				if ( defined( 'ELEMENTOR_VERSION' ) ) {
					update_post_meta( $post_id, '_elementor_version', ELEMENTOR_VERSION );
				}
				update_post_meta( $post_id, '_elementor_data', wp_slash( wp_json_encode( self::build_elementor_elements( $page, $images, $layout['hero_level'] ) ) ) );
			}

			return (int) $post_id;
		}

		/**
		 * @param string $editor  elementor|gutenberg.
		 * @param int    $post_id Page.
		 * @return string
		 */
		public static function get_editor_url( $editor, $post_id ) {
			return admin_url( 'post.php?post=' . (int) $post_id . '&action=' . ( 'elementor' === $editor ? 'elementor' : 'edit' ) );
		}

		/**
		 * Capability, nonce and page checks of the import action.
		 *
		 * @return array Page (dies on failure).
		 */
		public static function validate_import_request() {
			if ( ! current_user_can( self::CAPABILITY ) || ! current_user_can( 'upload_files' ) ) {
				wp_die( esc_html__( 'You do not have permission to do this.', 'portfolio-elementor' ), '', array( 'response' => 403 ) );
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified right below with the slug.
			$slug = isset( $_POST['template'] ) ? sanitize_key( wp_unslash( $_POST['template'] ) ) : '';

			check_admin_referer( self::ACTION_IMPORT . '_' . $slug );

			$page = self::get_page( $slug );
			if ( null === $page || empty( $page['available'] ) ) {
				wp_die( esc_html__( 'This template is not available.', 'portfolio-elementor' ), '', array( 'response' => 403 ) );
			}

			return $page;
		}

		/**
		 * Run an import (no redirect). Used by the action and the tests.
		 *
		 * @param array  $page      Page.
		 * @param string $requested Requested editor.
		 * @param bool   $demo      Import demo projects if the portfolio is empty.
		 * @return array { post_id, editor, projects }
		 */
		public static function import( $page, $requested, $demo ) {
			$editor   = self::resolve_editor( $requested, Powerfolio_Templates::is_elementor_active() );
			$projects = 0;
			if ( $demo && current_user_can( 'publish_posts' ) ) {
				$projects = self::create_demo_projects();
			}
			$images  = self::import_page_images( $page );
			$post_id = self::create_page( $page, $editor, $images );

			return array(
				'post_id'  => $post_id,
				'editor'   => $editor,
				'projects' => $projects,
			);
		}

		public static function handle_import() {
			$page = self::validate_import_request();

			// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in validate_import_request().
			$editor = isset( $_POST['editor'] ) ? sanitize_key( wp_unslash( $_POST['editor'] ) ) : '';
			$demo   = ! empty( $_POST['demo_projects'] );
			// phpcs:enable

			$result = self::import( $page, $editor, $demo );

			if ( ! $result['post_id'] ) {
				wp_safe_redirect( Powerfolio_Templates::get_page_url( array( 'tab' => self::TAB, 'pf_tpl_msg' => 'error' ) ) );
				exit;
			}

			wp_safe_redirect( self::get_editor_url( $result['editor'], $result['post_id'] ) );
			exit;
		}

		public static function handle_remove_demo() {
			if ( ! current_user_can( self::REMOVE_CAP ) ) {
				wp_die( esc_html__( 'You do not have permission to do this.', 'portfolio-elementor' ), '', array( 'response' => 403 ) );
			}

			check_admin_referer( self::ACTION_REMOVE );

			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
			if ( empty( $_POST['confirm'] ) ) {
				wp_safe_redirect( Powerfolio_Templates::get_page_url( array( 'tab' => self::TAB ) ) );
				exit;
			}

			$removed = self::remove_demo_content();

			wp_safe_redirect(
				Powerfolio_Templates::get_page_url(
					array(
						'tab'        => self::TAB,
						'pf_tpl_msg' => 'demo_removed',
						'pf_tpl_n'   => $removed['projects'] + $removed['attachments'] + $removed['terms'],
					)
				)
			);
			exit;
		}

		/* ------------------------------------------------------------------ */
		/* Admin tab                                                            */
		/* ------------------------------------------------------------------ */

		/**
		 * @param string $tab Current tab.
		 */
		public static function render_tab( $tab ) {
			if ( self::TAB !== $tab || ! current_user_can( self::CAPABILITY ) ) {
				return;
			}

			$catalog   = self::get_catalog();
			$elementor = Powerfolio_Templates::is_elementor_active();
			?>
			<p class="powerfolio-templates__intro"><?php esc_html_e( 'Complete portfolio pages: hero, about, PowerFolio grid, services, testimonial and contact. Import one and it opens as a draft in your editor, ready to edit.', 'portfolio-elementor' ); ?></p>

			<?php self::render_notice(); ?>
			<?php self::render_demo_box(); ?>

			<div class="powerfolio-templates__filters" role="group" aria-label="<?php esc_attr_e( 'Filter templates', 'portfolio-elementor' ); ?>">
				<button type="button" class="button is-active" data-pf-filter="all" aria-pressed="true"><?php esc_html_e( 'All', 'portfolio-elementor' ); ?></button>
				<button type="button" class="button" data-pf-filter="free" aria-pressed="false"><?php esc_html_e( 'Free', 'portfolio-elementor' ); ?></button>
				<button type="button" class="button" data-pf-filter="pro" aria-pressed="false"><?php esc_html_e( 'PRO', 'portfolio-elementor' ); ?></button>
			</div>

			<div class="powerfolio-templates__grid">
				<?php
				foreach ( $catalog as $page ) {
					self::render_card( $page, $elementor );
				}
				?>
			</div>

			<dialog class="powerfolio-page-preview" data-pf-preview-dialog aria-label="<?php esc_attr_e( 'Template preview', 'portfolio-elementor' ); ?>">
				<div class="powerfolio-page-preview__bar">
					<strong data-pf-preview-title></strong>
					<button type="button" class="button" data-pf-preview-close><?php esc_html_e( 'Close', 'portfolio-elementor' ); ?></button>
				</div>
				<div class="powerfolio-page-preview__body"><img alt="" data-pf-preview-image /></div>
			</dialog>
			<?php
		}

		/**
		 * One page card.
		 *
		 * @param array $page      Page.
		 * @param bool  $elementor Elementor is active.
		 */
		public static function render_card( $page, $elementor ) {
			$locked = empty( $page['available'] );
			$base   = plugin_dir_url( __DIR__ );
			$form   = 'powerfolio-import-' . $page['slug'];
			?>
			<div class="powerfolio-template-card powerfolio-page-card<?php echo $locked ? ' is-locked' : ''; ?>" data-tier="<?php echo esc_attr( $page['tier'] ); ?>" data-slug="<?php echo esc_attr( $page['slug'] ); ?>">
				<div class="powerfolio-template-card__thumb">
					<img src="<?php echo esc_url( $base . $page['thumbnail'] ); ?>" alt="<?php echo esc_attr( $page['name'] ); ?>" loading="lazy" width="400" height="300" />
					<?php if ( $locked ) : ?>
						<span class="powerfolio-template-card__lock dashicons dashicons-lock" aria-hidden="true"></span>
					<?php else : ?>
						<button type="button" class="powerfolio-page-card__zoom" data-pf-preview="<?php echo esc_url( $base . $page['preview'] ); ?>" data-pf-preview-name="<?php echo esc_attr( $page['name'] ); ?>"><span class="dashicons dashicons-visibility" aria-hidden="true"></span> <?php esc_html_e( 'Preview', 'portfolio-elementor' ); ?></button>
					<?php endif; ?>
				</div>
				<div class="powerfolio-template-card__body">
					<h2 class="powerfolio-template-card__title">
						<?php echo esc_html( $page['name'] ); ?>
						<span class="powerfolio-template-card__badge is-<?php echo esc_attr( $page['tier'] ); ?>"><?php echo 'pro' === $page['tier'] ? esc_html__( 'PRO', 'portfolio-elementor' ) : esc_html__( 'Free', 'portfolio-elementor' ); ?></span>
					</h2>
					<?php if ( '' !== $page['niche'] ) : ?>
						<p class="powerfolio-page-card__niche"><?php echo esc_html( $page['niche'] ); ?></p>
					<?php endif; ?>
					<p class="powerfolio-template-card__desc"><?php echo esc_html( $page['description'] ); ?></p>

					<div class="powerfolio-template-card__actions">
						<?php if ( $locked ) : ?>
							<a class="button button-primary powerfolio-template-card__upgrade" href="<?php echo esc_url( pe_fs()->get_upgrade_url() ); ?>"><?php esc_html_e( 'Upgrade to Pro', 'portfolio-elementor' ); ?></a>
						<?php elseif ( current_user_can( 'upload_files' ) ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="powerfolio-page-card__form" id="<?php echo esc_attr( $form ); ?>">
								<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION_IMPORT ); ?>" />
								<input type="hidden" name="template" value="<?php echo esc_attr( $page['slug'] ); ?>" />
								<?php wp_nonce_field( self::ACTION_IMPORT . '_' . $page['slug'] ); ?>
								<?php if ( $elementor ) : ?>
									<fieldset class="powerfolio-page-card__editor">
										<legend class="screen-reader-text"><?php esc_html_e( 'Editor', 'portfolio-elementor' ); ?></legend>
										<label><input type="radio" name="editor" value="elementor" checked /> <?php esc_html_e( 'Elementor', 'portfolio-elementor' ); ?></label>
										<label><input type="radio" name="editor" value="gutenberg" /> <?php esc_html_e( 'Block editor', 'portfolio-elementor' ); ?></label>
									</fieldset>
								<?php else : ?>
									<input type="hidden" name="editor" value="gutenberg" />
								<?php endif; ?>
								<label class="powerfolio-page-card__demo"><input type="checkbox" name="demo_projects" value="1" checked /> <?php esc_html_e( 'Import demo projects if the portfolio is empty', 'portfolio-elementor' ); ?></label>
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Import', 'portfolio-elementor' ); ?></button>
							</form>
						<?php endif; ?>
					</div>
				</div>
			</div>
			<?php
		}

		/**
		 * "Remove demo content" box, shown when demo content exists.
		 */
		public static function render_demo_box() {
			if ( ! current_user_can( self::REMOVE_CAP ) ) {
				return;
			}
			$ids = self::get_demo_ids();
			if ( empty( $ids['projects'] ) && empty( $ids['attachments'] ) && empty( $ids['terms'] ) ) {
				return;
			}
			?>
			<div class="powerfolio-templates__demo notice notice-info inline">
				<p>
					<?php
					printf(
						/* translators: 1: number of demo projects, 2: number of demo images, 3: number of demo categories */
						esc_html__( 'Demo content on this site: %1$d projects, %2$d images and %3$d categories.', 'portfolio-elementor' ),
						count( $ids['projects'] ),
						count( $ids['attachments'] ),
						count( $ids['terms'] )
					);
					?>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-pf-confirm="<?php esc_attr_e( 'Remove the demo projects, images and categories created by PowerFolio Templates? Pages you imported are kept, but their demo images will be removed. Demo projects go to the trash; images and categories are deleted permanently.', 'portfolio-elementor' ); ?>">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION_REMOVE ); ?>" />
					<input type="hidden" name="confirm" value="" data-pf-confirm-field />
					<?php wp_nonce_field( self::ACTION_REMOVE ); ?>
					<button type="submit" class="button button-link-delete"><?php esc_html_e( 'Remove demo content', 'portfolio-elementor' ); ?></button>
				</form>
			</div>
			<?php
		}

		public static function render_notice() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only, whitelisted values.
			$code = isset( $_GET['pf_tpl_msg'] ) ? sanitize_key( wp_unslash( $_GET['pf_tpl_msg'] ) ) : '';
			if ( 'demo_removed' === $code ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$count = isset( $_GET['pf_tpl_n'] ) ? absint( $_GET['pf_tpl_n'] ) : 0;
				printf(
					'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
					esc_html(
						sprintf(
							/* translators: %d: number of items removed */
							_n( 'Demo content removed (%d item).', 'Demo content removed (%d items).', $count, 'portfolio-elementor' ),
							$count
						)
					)
				);
			}
		}
	}
}
