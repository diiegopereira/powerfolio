<?php

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PowerFolio abilities for the WordPress Abilities API (WordPress 6.9+).
 *
 * Exposes the portfolio to AI agents (for example through the MCP Adapter):
 * read portfolio items and categories, read the plugin settings, build a valid
 * [powerfolio] shortcode and create new portfolio items as drafts.
 *
 * On WordPress versions without the Abilities API nothing is registered.
 */
class Powerfolio_Abilities {

	const CATEGORY  = 'powerfolio';
	const POST_TYPE = 'elemenfolio';
	const TAXONOMY  = 'elemenfoliocategory';

	/**
	 * Attributes of the [powerfolio] shortcode accepted by build-shortcode, in output order.
	 * `element_id` and `item_icon` are intentionally left out.
	 */
	const SHORTCODE_ATTRIBUTES = array(
		'postsperpage',
		'pagination',
		'pagination_postsperpage',
		'showfilter',
		'taxonomy',
		'type',
		'style',
		'columns',
		'columns_mobile',
		'margin',
		'linkto',
		'hover',
		'zoom_effect',
		'post_type',
		'tax_text',
		'showallbtn',
		'hide_item_title',
		'hide_item_category',
		'grid_fixed_layout',
	);

	const YES_NO_ATTRIBUTES = array(
		'showfilter',
		'type',
		'margin',
		'showallbtn',
		'hide_item_title',
		'hide_item_category',
		'grid_fixed_layout',
	);

	public function __construct() {
		if ( ! function_exists( 'wp_register_ability' ) || ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}

		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
	}

	/*
	* Category
	*/
	public static function register_category() {
		wp_register_ability_category(
			self::CATEGORY,
			array(
				'label'       => __( 'PowerFolio', 'portfolio-elementor' ),
				'description' => __( 'Read and create PowerFolio portfolio items, categories, settings and gallery shortcodes.', 'portfolio-elementor' ),
			)
		);
	}

	/*
	* Abilities
	*/
	public static function register_abilities() {
		$readonly = array(
			'readonly'    => true,
			'destructive' => false,
			'idempotent'  => true,
		);

		wp_register_ability(
			'powerfolio/list-items',
			array(
				'label'               => __( 'List portfolio items', 'portfolio-elementor' ),
				'description'         => __( 'Lists PowerFolio portfolio items (post type "elemenfolio"), newest first. Filter by category slug, search text and status, with pagination. Use it to find item IDs before calling powerfolio/get-item. Users who cannot edit other users\' posts only see their own items when asking for a status other than "publish".', 'portfolio-elementor' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'category' => array(
							'type'        => 'string',
							'description' => __( 'Portfolio category slug. Only items in this category are returned.', 'portfolio-elementor' ),
						),
						'search'   => array(
							'type'        => 'string',
							'description' => __( 'Search text matched against title and content.', 'portfolio-elementor' ),
						),
						'status'   => array(
							'type'        => 'string',
							'enum'        => array( 'publish', 'draft', 'pending', 'private', 'any' ),
							'default'     => 'publish',
							'description' => __( 'Post status. "any" returns every status except trash.', 'portfolio-elementor' ),
						),
						'page'     => array(
							'type'    => 'integer',
							'minimum' => 1,
							'default' => 1,
						),
						'per_page' => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 50,
							'default' => 20,
						),
					),
					'additionalProperties' => false,
					'default'              => array(),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'items'       => array(
							'type'  => 'array',
							'items' => self::get_item_schema( false ),
						),
						'total'       => array( 'type' => 'integer' ),
						'total_pages' => array( 'type' => 'integer' ),
					),
					'required'   => array( 'items', 'total', 'total_pages' ),
				),
				'execute_callback'    => array( __CLASS__, 'execute_list_items' ),
				'permission_callback' => array( __CLASS__, 'can_edit_posts' ),
				'meta'                => array(
					'annotations'  => $readonly,
					'show_in_rest' => true,
				),
			)
		);

		wp_register_ability(
			'powerfolio/get-item',
			array(
				'label'               => __( 'Get portfolio item', 'portfolio-elementor' ),
				'description'         => __( 'Returns one PowerFolio portfolio item by ID: title, raw content, excerpt, dates, featured image, categories and links. Use powerfolio/list-items first to find the ID.', 'portfolio-elementor' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'id' => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'description' => __( 'Portfolio item ID.', 'portfolio-elementor' ),
						),
					),
					'required'             => array( 'id' ),
					'additionalProperties' => false,
				),
				'output_schema'       => self::get_item_schema( true ),
				'execute_callback'    => array( __CLASS__, 'execute_get_item' ),
				'permission_callback' => array( __CLASS__, 'can_edit_item' ),
				'meta'                => array(
					'annotations'  => $readonly,
					'show_in_rest' => true,
				),
			)
		);

		wp_register_ability(
			'powerfolio/list-categories',
			array(
				'label'               => __( 'List portfolio categories', 'portfolio-elementor' ),
				'description'         => __( 'Lists the PowerFolio portfolio categories (taxonomy "elemenfoliocategory") with their item count. Use the IDs in the "taxonomy" attribute of powerfolio/build-shortcode, or the IDs/slugs in powerfolio/create-item.', 'portfolio-elementor' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'hide_empty' => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'Hide categories without published items.', 'portfolio-elementor' ),
						),
					),
					'additionalProperties' => false,
					'default'              => array(),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'categories' => array(
							'type'  => 'array',
							'items' => array(
								'type'       => 'object',
								'properties' => array(
									'id'     => array( 'type' => 'integer' ),
									'slug'   => array( 'type' => 'string' ),
									'name'   => array( 'type' => 'string' ),
									'count'  => array( 'type' => 'integer' ),
									'parent' => array( 'type' => 'integer' ),
								),
								'required'   => array( 'id', 'slug', 'name', 'count', 'parent' ),
							),
						),
					),
					'required'   => array( 'categories' ),
				),
				'execute_callback'    => array( __CLASS__, 'execute_list_categories' ),
				'permission_callback' => array( __CLASS__, 'can_edit_posts' ),
				'meta'                => array(
					'annotations'  => $readonly,
					'show_in_rest' => true,
				),
			)
		);

		$option_map_schema = array(
			'type'                 => 'object',
			'additionalProperties' => array( 'type' => 'string' ),
		);

		wp_register_ability(
			'powerfolio/get-settings',
			array(
				'label'               => __( 'Get PowerFolio settings', 'portfolio-elementor' ),
				'description'         => __( 'Returns the PowerFolio plan (free or pro), the color scheme and the grid styles, hover styles and column options available on the active plan, plus the shortcode tags and block name. Read it before building a gallery so you only use options the site supports.', 'portfolio-elementor' ),
				'category'            => self::CATEGORY,
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'plan'           => array(
							'type' => 'string',
							'enum' => array( 'free', 'pro' ),
						),
						'color_scheme'   => array( 'type' => 'string' ),
						'grid_styles'    => $option_map_schema,
						'hover_styles'   => $option_map_schema,
						'columns'        => $option_map_schema,
						'columns_mobile' => $option_map_schema,
						'shortcode_tags' => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
						'block_name'     => array( 'type' => 'string' ),
					),
					'required'   => array( 'plan', 'color_scheme', 'grid_styles', 'hover_styles', 'columns', 'columns_mobile', 'shortcode_tags', 'block_name' ),
				),
				'execute_callback'    => array( __CLASS__, 'execute_get_settings' ),
				'permission_callback' => array( __CLASS__, 'can_manage_options' ),
				'meta'                => array(
					'annotations'  => $readonly,
					'show_in_rest' => true,
				),
			)
		);

		wp_register_ability(
			'powerfolio/build-shortcode',
			array(
				'label'               => __( 'Build portfolio shortcode', 'portfolio-elementor' ),
				'description'         => __( 'Builds a valid [powerfolio] shortcode for a portfolio grid from the given options. It saves nothing: paste the returned shortcode into a page or post. Options that are invalid or have no effect are left out and explained in "warnings". Grid and hover styles are limited to the active plan (see powerfolio/get-settings).', 'portfolio-elementor' ),
				'category'            => self::CATEGORY,
				'input_schema'        => self::get_build_shortcode_input_schema(),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'shortcode'  => array( 'type' => 'string' ),
						'attributes' => array(
							'type'                 => 'object',
							'additionalProperties' => array( 'type' => 'string' ),
						),
						'warnings'   => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
					),
					'required'   => array( 'shortcode', 'attributes', 'warnings' ),
				),
				'execute_callback'    => array( __CLASS__, 'execute_build_shortcode' ),
				'permission_callback' => array( __CLASS__, 'can_edit_posts' ),
				'meta'                => array(
					'annotations'  => $readonly,
					'show_in_rest' => true,
				),
			)
		);

		wp_register_ability(
			'powerfolio/create-item',
			array(
				'label'               => __( 'Create portfolio item (draft)', 'portfolio-elementor' ),
				'description'         => __( 'Creates a new PowerFolio portfolio item, always as a draft, with title, content, excerpt, featured image and categories. The featured image must be an existing image in the Media Library and the categories must already exist (use powerfolio/list-categories). Nothing is created if any input is invalid. Returns the edit and preview links so a person can review and publish it.', 'portfolio-elementor' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'title'             => array(
							'type'      => 'string',
							'minLength' => 1,
							'maxLength' => 200,
						),
						'content'           => array(
							'type'        => 'string',
							'description' => __( 'Item content (HTML allowed in posts is kept).', 'portfolio-elementor' ),
						),
						'excerpt'           => array( 'type' => 'string' ),
						'featured_image_id' => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'description' => __( 'Attachment ID of an existing image.', 'portfolio-elementor' ),
						),
						'category_ids'      => array(
							'type'  => 'array',
							'items' => array(
								'type'    => 'integer',
								'minimum' => 1,
							),
						),
						'category_slugs'    => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
					),
					'required'             => array( 'title' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'id'           => array( 'type' => 'integer' ),
						'status'       => array(
							'type' => 'string',
							'enum' => array( 'draft' ),
						),
						'edit_link'    => array( 'type' => array( 'string', 'null' ) ),
						'preview_link' => array( 'type' => array( 'string', 'null' ) ),
					),
					'required'   => array( 'id', 'status', 'edit_link', 'preview_link' ),
				),
				'execute_callback'    => array( __CLASS__, 'execute_create_item' ),
				'permission_callback' => array( __CLASS__, 'can_edit_posts' ),
				'meta'                => array(
					'annotations'  => array(
						'readonly'    => false,
						'destructive' => false,
						'idempotent'  => false,
					),
					'show_in_rest' => true,
				),
			)
		);
	}

	/*
	* Permission callbacks
	*/
	public static function can_edit_posts() {
		return current_user_can( 'edit_posts' );
	}

	public static function can_manage_options() {
		return current_user_can( 'manage_options' );
	}

	public static function can_edit_item( $input = null ) {
		$id = is_array( $input ) && isset( $input['id'] ) ? absint( $input['id'] ) : 0;

		if ( ! current_user_can( 'edit_posts' ) ) {
			return false;
		}

		// Missing or non-portfolio IDs pass here so execute can return powerfolio_item_not_found.
		$post = $id ? get_post( $id ) : null;
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return true;
		}

		return current_user_can( 'edit_post', $id );
	}

	/*
	* Execute: list-items
	*/
	public static function execute_list_items( $input = null ) {
		$input    = is_array( $input ) ? $input : array();
		$status   = isset( $input['status'] ) ? $input['status'] : 'publish';
		$page     = isset( $input['page'] ) ? max( 1, (int) $input['page'] ) : 1;
		$per_page = isset( $input['per_page'] ) ? min( 50, max( 1, (int) $input['per_page'] ) ) : 20;

		$args = array(
			'post_type'           => self::POST_TYPE,
			'post_status'         => $status,
			'posts_per_page'      => $per_page,
			'paged'               => $page,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
			'perm'                => 'readable',
		);

		// Users without edit_others_posts only see their own non-public items.
		$post_type_object = get_post_type_object( self::POST_TYPE );
		$edit_others_cap  = $post_type_object ? $post_type_object->cap->edit_others_posts : 'edit_others_posts';
		if ( 'publish' !== $status && ! current_user_can( $edit_others_cap ) ) {
			$args['author'] = get_current_user_id();
		}

		if ( ! empty( $input['search'] ) ) {
			$args['s'] = sanitize_text_field( $input['search'] );
		}

		if ( ! empty( $input['category'] ) ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => self::TAXONOMY,
					'field'    => 'slug',
					'terms'    => sanitize_title( $input['category'] ),
				),
			);
		}

		$query = new WP_Query( $args );
		$items = array();

		foreach ( $query->posts as $post ) {
			$items[] = self::prepare_item( $post, false );
		}

		return array(
			'items'       => $items,
			'total'       => (int) $query->found_posts,
			'total_pages' => (int) $query->max_num_pages,
		);
	}

	/*
	* Execute: get-item
	*/
	public static function execute_get_item( $input = null ) {
		$id   = is_array( $input ) && isset( $input['id'] ) ? absint( $input['id'] ) : 0;
		$post = $id ? get_post( $id ) : null;

		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return new WP_Error(
				'powerfolio_item_not_found',
				__( 'Portfolio item not found.', 'portfolio-elementor' ),
				array( 'status' => 404 )
			);
		}

		return self::prepare_item( $post, true );
	}

	/*
	* Execute: list-categories
	*/
	public static function execute_list_categories( $input = null ) {
		$input      = is_array( $input ) ? $input : array();
		// GET requests deliver booleans as strings ("false"), so sanitize instead of casting.
		$hide_empty = isset( $input['hide_empty'] ) ? rest_sanitize_boolean( $input['hide_empty'] ) : false;

		$terms = get_terms(
			array(
				'taxonomy'   => self::TAXONOMY,
				'hide_empty' => $hide_empty,
			)
		);

		if ( is_wp_error( $terms ) ) {
			return $terms;
		}

		$categories = array();
		foreach ( $terms as $term ) {
			$categories[] = array(
				'id'     => (int) $term->term_id,
				'slug'   => (string) $term->slug,
				'name'   => (string) $term->name,
				'count'  => (int) $term->count,
				'parent' => (int) $term->parent,
			);
		}

		return array( 'categories' => $categories );
	}

	/*
	* Execute: get-settings
	*/
	public static function execute_get_settings() {
		$is_pro = function_exists( 'pe_fs' ) && pe_fs()->can_use_premium_code__premium_only();

		return array(
			'plan'           => $is_pro ? 'pro' : 'free',
			'color_scheme'   => (string) get_option( 'elpt_color', '' ),
			'grid_styles'    => self::stringify_option_map( Powerfolio_Common_Settings::get_grid_options() ),
			'hover_styles'   => self::stringify_option_map( Powerfolio_Common_Settings::get_hover_options() ),
			'columns'        => self::stringify_option_map( Powerfolio_Common_Settings::get_column_options() ),
			'columns_mobile' => self::stringify_option_map( Powerfolio_Common_Settings::get_column_mobile_options() ),
			'shortcode_tags' => array( 'powerfolio', 'elemenfolio' ),
			'block_name'     => 'powerfolio/portfolio-block',
		);
	}

	/*
	* Execute: build-shortcode
	*/
	public static function execute_build_shortcode( $input = null ) {
		$atts     = is_array( $input ) ? $input : array();
		$warnings = array();

		// Checks that need WordPress data; the rest is done by build_shortcode().
		if ( isset( $atts['post_type'] ) && '' !== $atts['post_type'] && ! post_type_exists( (string) $atts['post_type'] ) ) {
			/* translators: %s: post type name. */
			$warnings[] = sprintf( __( 'post_type "%s" does not exist and was ignored.', 'portfolio-elementor' ), (string) $atts['post_type'] );
			unset( $atts['post_type'] );
		}

		if ( ! empty( $atts['taxonomy'] ) && is_array( $atts['taxonomy'] ) ) {
			$valid_ids = array();
			foreach ( $atts['taxonomy'] as $term_id ) {
				$term = get_term( (int) $term_id, self::TAXONOMY );
				if ( $term instanceof WP_Term ) {
					$valid_ids[] = (int) $term->term_id;
				} else {
					/* translators: %d: category ID. */
					$warnings[] = sprintf( __( 'Category ID %d does not exist and was ignored.', 'portfolio-elementor' ), (int) $term_id );
				}
			}
			$atts['taxonomy'] = $valid_ids;
		}

		$result             = self::build_shortcode(
			$atts,
			Powerfolio_Common_Settings::get_grid_options(),
			Powerfolio_Common_Settings::get_hover_options()
		);
		$result['warnings'] = array_values( array_merge( $warnings, $result['warnings'] ) );
		// Keep "attributes" a JSON object even when empty.
		$result['attributes'] = (object) $result['attributes'];

		return $result;
	}

	/**
	 * Builds a [powerfolio] shortcode from a list of attributes. Pure function (no database access).
	 *
	 * Invalid values do not raise errors: they are left out and reported in `warnings`.
	 * Empty values are left out silently.
	 *
	 * @param array $atts       Attributes keyed by shortcode attribute name.
	 * @param array $grid_opts  Allowed grid styles (id => label) for the active plan.
	 * @param array $hover_opts Allowed hover styles (id => label) for the active plan.
	 * @return array { shortcode: string, attributes: array<string,string>, warnings: string[] }
	 */
	public static function build_shortcode( array $atts, array $grid_opts, array $hover_opts ) {
		$used     = array();
		$warnings = array();

		$enums = array(
			'style'          => array_map( 'strval', array_keys( $grid_opts ) ),
			'hover'          => array_map( 'strval', array_keys( $hover_opts ) ),
			'columns'        => array( '2', '3', '4', '5', '6' ),
			'columns_mobile' => array( 'custom', '1', '2', '3' ),
			'linkto'         => array( 'image', 'project' ),
		);

		foreach ( $atts as $key => $value ) {
			if ( ! in_array( $key, self::SHORTCODE_ATTRIBUTES, true ) ) {
				$warnings[] = sprintf( 'Unknown attribute "%s" was ignored.', $key );
				continue;
			}

			if ( null === $value || ( is_string( $value ) && '' === trim( $value ) ) || ( is_array( $value ) && empty( $value ) ) ) {
				continue;
			}

			$normalized = null;

			if ( in_array( $key, self::YES_NO_ATTRIBUTES, true ) ) {
				$normalized = self::normalize_yes_no( $value );
			} elseif ( isset( $enums[ $key ] ) ) {
				$candidate  = is_scalar( $value ) ? strtolower( trim( (string) $value ) ) : null;
				$normalized = ( null !== $candidate && in_array( $candidate, $enums[ $key ], true ) ) ? $candidate : null;
			} else {
				switch ( $key ) {
					case 'pagination':
						$flag       = self::normalize_yes_no( $value );
						$normalized = null === $flag ? null : ( 'yes' === $flag ? 'true' : 'false' );
						break;

					case 'zoom_effect':
						$flag = self::normalize_yes_no( $value );
						if ( 'no' === $flag ) {
							continue 2; // Off is the same as leaving it out.
						}
						$normalized = 'yes' === $flag ? 'zoom_effect' : null;
						break;

					case 'postsperpage':
						$number     = self::normalize_int( $value );
						$normalized = ( null !== $number && ( -1 === $number || $number >= 1 ) ) ? (string) $number : null;
						break;

					case 'pagination_postsperpage':
						$number     = self::normalize_int( $value );
						$normalized = ( null !== $number && $number >= 1 ) ? (string) $number : null;
						break;

					case 'taxonomy':
						$ids = is_array( $value ) ? $value : explode( ',', (string) $value );
						$ids = array_map( 'trim', array_map( 'strval', $ids ) );
						$ok  = ! empty( $ids );
						foreach ( $ids as $id ) {
							if ( ! ctype_digit( $id ) || (int) $id < 1 ) {
								$ok = false;
								break;
							}
						}
						$normalized = $ok ? implode( ',', array_map( 'intval', $ids ) ) : null;
						break;

					case 'post_type':
						$candidate  = is_scalar( $value ) ? (string) $value : '';
						$normalized = preg_match( '/^[a-z0-9_-]{1,20}$/', $candidate ) ? $candidate : null;
						break;

					case 'tax_text':
						$text       = is_scalar( $value ) ? trim( (string) $value ) : '';
						$clean      = trim( str_replace( array( '[', ']' ), '', $text ) );
						$normalized = '' === $clean ? null : $clean;
						if ( null !== $normalized && $clean !== $text ) {
							$warnings[] = 'Square brackets were removed from tax_text.';
						}
						break;
				}
			}

			if ( null === $normalized ) {
				$warnings[] = sprintf(
					'Invalid value for "%s" was ignored: %s',
					$key,
					is_scalar( $value ) ? (string) $value : gettype( $value )
				);
				continue;
			}

			$used[ $key ] = $normalized;
		}

		// Combinations that the grid would ignore.
		if ( isset( $used['taxonomy'] ) && ! isset( $used['type'] ) ) {
			$used['type'] = 'yes';
			$warnings[]   = 'type was set to "yes" so the grid shows only the selected categories.';
		} elseif ( isset( $used['taxonomy'] ) && 'no' === $used['type'] ) {
			unset( $used['taxonomy'] );
			$warnings[] = 'taxonomy was ignored because type is "no" (all categories are shown).';
		} elseif ( ! isset( $used['taxonomy'] ) && isset( $used['type'] ) && 'yes' === $used['type'] ) {
			unset( $used['type'] );
			$warnings[] = 'type "yes" was ignored because no category IDs were given in taxonomy.';
		}

		if ( isset( $used['pagination_postsperpage'] ) && ( ! isset( $used['pagination'] ) || 'true' !== $used['pagination'] ) ) {
			unset( $used['pagination_postsperpage'] );
			$warnings[] = 'pagination_postsperpage was ignored because pagination is not enabled.';
		}

		if ( isset( $used['grid_fixed_layout'] ) && ( ! isset( $used['style'] ) || 'grid_builder' !== $used['style'] ) ) {
			unset( $used['grid_fixed_layout'] );
			$warnings[] = 'grid_fixed_layout was ignored because it only works with style "grid_builder".';
		}

		// Keep a stable attribute order.
		$ordered = array();
		foreach ( self::SHORTCODE_ATTRIBUTES as $key ) {
			if ( isset( $used[ $key ] ) ) {
				$ordered[ $key ] = $used[ $key ];
			}
		}

		$shortcode = '[powerfolio';
		foreach ( $ordered as $key => $value ) {
			$shortcode .= ' ' . $key . '="' . esc_attr( $value ) . '"';
		}
		$shortcode .= ']';

		return array(
			'shortcode'  => $shortcode,
			'attributes' => $ordered,
			'warnings'   => $warnings,
		);
	}

	/*
	* Execute: create-item
	*/
	public static function execute_create_item( $input = null ) {
		$input = is_array( $input ) ? $input : array();

		$title = isset( $input['title'] ) ? sanitize_text_field( $input['title'] ) : '';
		if ( '' === $title ) {
			return new WP_Error( 'powerfolio_invalid_title', __( 'The title is empty after sanitization.', 'portfolio-elementor' ), array( 'status' => 400 ) );
		}

		// Featured image.
		$image_id = isset( $input['featured_image_id'] ) ? absint( $input['featured_image_id'] ) : 0;
		if ( $image_id ) {
			$attachment = get_post( $image_id );
			if ( ! $attachment || 'attachment' !== $attachment->post_type || ! wp_attachment_is_image( $image_id ) ) {
				return new WP_Error(
					'powerfolio_invalid_image',
					/* translators: %d: attachment ID. */
					sprintf( __( 'Attachment %d does not exist or is not an image.', 'portfolio-elementor' ), $image_id ),
					array( 'status' => 400 )
				);
			}
		}

		// Categories: must already exist.
		$term_ids = array();
		$missing  = array();

		if ( ! empty( $input['category_ids'] ) && is_array( $input['category_ids'] ) ) {
			foreach ( $input['category_ids'] as $term_id ) {
				$term = get_term( (int) $term_id, self::TAXONOMY );
				if ( $term instanceof WP_Term ) {
					$term_ids[] = (int) $term->term_id;
				} else {
					$missing[] = (string) (int) $term_id;
				}
			}
		}

		if ( ! empty( $input['category_slugs'] ) && is_array( $input['category_slugs'] ) ) {
			foreach ( $input['category_slugs'] as $slug ) {
				$term = get_term_by( 'slug', sanitize_title( (string) $slug ), self::TAXONOMY );
				if ( $term instanceof WP_Term ) {
					$term_ids[] = (int) $term->term_id;
				} else {
					$missing[] = sanitize_text_field( (string) $slug );
				}
			}
		}

		if ( ! empty( $missing ) ) {
			return new WP_Error(
				'powerfolio_invalid_category',
				/* translators: %s: comma-separated list of category IDs or slugs. */
				sprintf( __( 'These portfolio categories do not exist: %s. Use powerfolio/list-categories to see the available ones.', 'portfolio-elementor' ), implode( ', ', $missing ) ),
				array( 'status' => 400 )
			);
		}

		$term_ids = array_values( array_unique( $term_ids ) );

		if ( ! empty( $term_ids ) ) {
			$taxonomy = get_taxonomy( self::TAXONOMY );
			if ( ! $taxonomy || ! current_user_can( $taxonomy->cap->assign_terms ) ) {
				return new WP_Error( 'powerfolio_cannot_assign_category', __( 'You are not allowed to assign portfolio categories.', 'portfolio-elementor' ), array( 'status' => 403 ) );
			}
		}

		$postarr = array(
			'post_type'    => self::POST_TYPE,
			'post_status'  => 'draft',
			'post_author'  => get_current_user_id(),
			'post_title'   => $title,
			'post_content' => isset( $input['content'] ) ? wp_kses_post( $input['content'] ) : '',
			'post_excerpt' => isset( $input['excerpt'] ) ? sanitize_textarea_field( $input['excerpt'] ) : '',
		);

		if ( $image_id ) {
			$postarr['_thumbnail_id'] = $image_id;
		}

		if ( ! empty( $term_ids ) ) {
			$postarr['tax_input'] = array( self::TAXONOMY => $term_ids );
		}

		$post_id = wp_insert_post( wp_slash( $postarr ), true );

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		$edit_link    = get_edit_post_link( $post_id, 'raw' );
		$preview_link = get_preview_post_link( $post_id );

		return array(
			'id'           => (int) $post_id,
			'status'       => 'draft',
			'edit_link'    => $edit_link ? (string) $edit_link : null,
			'preview_link' => $preview_link ? (string) $preview_link : null,
		);
	}

	/*
	* Helpers
	*/
	private static function prepare_item( $post, $full ) {
		$thumbnail_url = get_the_post_thumbnail_url( $post, 'large' );
		$edit_link     = get_edit_post_link( $post->ID, 'raw' );
		$permalink     = get_permalink( $post );

		$categories = array();
		$terms      = get_the_terms( $post, self::TAXONOMY );
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$categories[] = array(
					'id'   => (int) $term->term_id,
					'slug' => (string) $term->slug,
					'name' => (string) $term->name,
				);
			}
		}

		$item = array(
			'id'            => (int) $post->ID,
			'title'         => (string) $post->post_title,
			'status'        => (string) $post->post_status,
			'permalink'     => $permalink ? (string) $permalink : '',
			'edit_link'     => $edit_link ? (string) $edit_link : null,
			'thumbnail_url' => $thumbnail_url ? (string) $thumbnail_url : null,
			'categories'    => $categories,
		);

		if ( $full ) {
			$thumbnail_id = (int) get_post_thumbnail_id( $post );
			// Local post date in ISO 8601 (DATE_ATOM), compatible with WordPress 5.0.
			$date         = get_post_time( DATE_ATOM, false, $post );
			$modified     = get_post_modified_time( DATE_ATOM, false, $post );

			$item['content']      = (string) $post->post_content;
			$item['excerpt']      = (string) $post->post_excerpt;
			$item['date']         = is_string( $date ) ? $date : '';
			$item['modified']     = is_string( $modified ) ? $modified : '';
			$item['thumbnail_id'] = $thumbnail_id ? $thumbnail_id : null;
		}

		return $item;
	}

	private static function get_item_schema( $full ) {
		$properties = array(
			'id'            => array( 'type' => 'integer' ),
			'title'         => array( 'type' => 'string' ),
			'status'        => array( 'type' => 'string' ),
			'permalink'     => array( 'type' => 'string' ),
			'edit_link'     => array( 'type' => array( 'string', 'null' ) ),
			'thumbnail_url' => array( 'type' => array( 'string', 'null' ) ),
			'categories'    => array(
				'type'  => 'array',
				'items' => array(
					'type'       => 'object',
					'properties' => array(
						'id'   => array( 'type' => 'integer' ),
						'slug' => array( 'type' => 'string' ),
						'name' => array( 'type' => 'string' ),
					),
				),
			),
		);
		$required   = array_keys( $properties );

		if ( $full ) {
			$properties['content']      = array( 'type' => 'string' );
			$properties['excerpt']      = array( 'type' => 'string' );
			$properties['date']         = array( 'type' => 'string' );
			$properties['modified']     = array( 'type' => 'string' );
			$properties['thumbnail_id'] = array( 'type' => array( 'integer', 'null' ) );
			$required                   = array_keys( $properties );
		}

		return array(
			'type'       => 'object',
			'properties' => $properties,
			'required'   => $required,
		);
	}

	private static function get_build_shortcode_input_schema() {
		$yes_no = array(
			'type' => 'string',
			'enum' => array( 'yes', 'no' ),
		);

		return array(
			'type'                 => 'object',
			'properties'           => array(
				'postsperpage'            => array(
					'type'        => 'integer',
					'minimum'     => -1,
					'description' => __( 'Number of items to show. -1 shows all.', 'portfolio-elementor' ),
				),
				'pagination'              => array(
					'type'        => 'boolean',
					'description' => __( 'Split the grid into pages.', 'portfolio-elementor' ),
				),
				'pagination_postsperpage' => array(
					'type'        => 'integer',
					'minimum'     => 1,
					'description' => __( 'Items per page when pagination is true.', 'portfolio-elementor' ),
				),
				'showfilter'              => array_merge( $yes_no, array( 'description' => __( 'Show the category filter above the grid.', 'portfolio-elementor' ) ) ),
				'taxonomy'                => array(
					'type'        => 'array',
					'items'       => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
					'description' => __( 'Portfolio category IDs to show (see powerfolio/list-categories). Sets type to "yes".', 'portfolio-elementor' ),
				),
				'type'                    => array_merge( $yes_no, array( 'description' => __( '"yes" shows only the categories in taxonomy.', 'portfolio-elementor' ) ) ),
				'style'                   => array(
					'type'        => 'string',
					'enum'        => array_map( 'strval', array_keys( Powerfolio_Common_Settings::get_grid_options() ) ),
					'description' => __( 'Grid style available on the active plan.', 'portfolio-elementor' ),
				),
				'columns'                 => array(
					'type' => 'string',
					'enum' => array( '2', '3', '4', '5', '6' ),
				),
				'columns_mobile'          => array(
					'type' => 'string',
					'enum' => array( 'custom', '1', '2', '3' ),
				),
				'margin'                  => array_merge( $yes_no, array( 'description' => __( 'Add space between items.', 'portfolio-elementor' ) ) ),
				'linkto'                  => array(
					'type'        => 'string',
					'enum'        => array( 'image', 'project' ),
					'description' => __( '"image" opens the image in a lightbox; "project" opens the item page.', 'portfolio-elementor' ),
				),
				'hover'                   => array(
					'type'        => 'string',
					'enum'        => array_map( 'strval', array_keys( Powerfolio_Common_Settings::get_hover_options() ) ),
					'description' => __( 'Hover style available on the active plan.', 'portfolio-elementor' ),
				),
				'zoom_effect'             => array(
					'type'        => 'boolean',
					'description' => __( 'Zoom the image on hover.', 'portfolio-elementor' ),
				),
				'post_type'               => array(
					'type'        => 'string',
					'description' => __( 'Post type to show. Default is the portfolio post type (elemenfolio).', 'portfolio-elementor' ),
				),
				'tax_text'                => array(
					'type'        => 'string',
					'maxLength'   => 100,
					'description' => __( 'Text of the "All" filter button.', 'portfolio-elementor' ),
				),
				'showallbtn'              => array_merge( $yes_no, array( 'description' => __( 'Show the "All" filter button.', 'portfolio-elementor' ) ) ),
				'hide_item_title'         => $yes_no,
				'hide_item_category'      => $yes_no,
				'grid_fixed_layout'       => array_merge( $yes_no, array( 'description' => __( 'Fixed layout, only for style "grid_builder".', 'portfolio-elementor' ) ) ),
			),
			'additionalProperties' => false,
			'default'              => array(),
		);
	}

	private static function stringify_option_map( $options ) {
		$map = array();
		foreach ( (array) $options as $key => $label ) {
			$map[ (string) $key ] = (string) $label;
		}

		return (object) $map;
	}

	private static function normalize_yes_no( $value ) {
		if ( is_bool( $value ) ) {
			return $value ? 'yes' : 'no';
		}
		if ( ! is_scalar( $value ) ) {
			return null;
		}

		$value = strtolower( trim( (string) $value ) );
		if ( in_array( $value, array( 'yes', 'true', '1' ), true ) ) {
			return 'yes';
		}
		if ( in_array( $value, array( 'no', 'false', '0' ), true ) ) {
			return 'no';
		}

		return null;
	}

	private static function normalize_int( $value ) {
		if ( is_int( $value ) ) {
			return $value;
		}
		if ( is_string( $value ) && preg_match( '/^-?\d+$/', trim( $value ) ) ) {
			return (int) trim( $value );
		}

		return null;
	}
}

new Powerfolio_Abilities();
