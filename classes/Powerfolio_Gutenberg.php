<?php

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Powerfolio_Gutenberg {

    public function __construct() {
        add_action( 'init', array( $this, 'create_block_my_first_block_block_init' ) );
        add_filter( 'register_block_type_args', array( $this, 'portfolio_elementor_update_block_registration' ), 10, 2 );
        add_action( 'enqueue_block_editor_assets', array( $this, 'powerfolio_enqueue_block_editor_assets' ) );
        // Styles for the iframed editor canvas (WordPress 6.3+ / always iframed since 7.0).
        add_action( 'enqueue_block_assets', array( __CLASS__, 'enqueue_editor_canvas_styles' ) );

        add_action('rest_api_init', array($this, 'register_rest_routes'));
    }

    /**
     * The block previews are server-side rendered inside the editor iframe,
     * which does not receive the styles enqueued on enqueue_block_editor_assets.
     * Admin only: the front end keeps loading the styles with the grid output.
     */
    public static function enqueue_editor_canvas_styles() {
        if ( ! is_admin() ) {
            return;
        }

        $assets_dir = plugin_dir_url( __DIR__ );

        wp_enqueue_style( 'elpt-portfolio-css', $assets_dir . 'assets/css/powerfolio_css.css', array(), '3.2.10.18' );
        if ( apply_filters( 'elpt-enable-simple-lightbox', true ) == true ) {
            wp_enqueue_style( 'simple-lightbox-css', $assets_dir . 'vendor/simplelightbox/dist/simplelightbox.min.css', array(), '2.14.2' );
        }
    }

    public static function pv_validation() {      
       return pe_fs()->can_use_premium_code__premium_only();       
    }

    public static function create_block_my_first_block_block_init() {
        register_block_type( __DIR__ . '/../build/portfolio-block');
        register_block_type( __DIR__ . '/../build/image-gallery-block');
    }

    public static function portfolio_elementor_update_block_registration($args, $block_type) {
        if ('powerfolio/portfolio-block' === $block_type) {
            $args['render_callback'] = 'Powerfolio_Gutenberg::portfolio_block_render';
        }
        else if  ('powerfolio/image-gallery-block' === $block_type) {
            $args['render_callback'] = 'Powerfolio_Gutenberg::image_gallery_block_render';
        }

        return $args;
    }

    // Portfolio Block
    public static function image_gallery_block_render($attributes) {

        $attributes['element_id'] = Powerfolio_Common_Settings::generate_element_id();

        // Load more / infinite scroll / search (DOTREX-16): block attributes are
        // booleans, the grid expects the Elementor-style values.
        // PRO only: in the Free version the gallery block keeps the legacy output (no pagination).
        if ( self::pv_validation() ) {
            $attributes['pagination'] = ! empty( $attributes['pagination'] ) ? 'true' : '';
            $attributes['show_search'] = ! empty( $attributes['showsearch'] ) ? 'yes' : '';
        } else {
            unset( $attributes['pagination'], $attributes['pagination_type'], $attributes['pagination_postsperpage'], $attributes['load_more_text'], $attributes['search_placeholder'] );
        }
        unset( $attributes['showsearch'] );
        
        $css = self::generate_css_for_block($attributes, $attributes['element_id']); 
        
        return Powerfolio_Image_Gallery::get_image_gallery_template_for_gutenberg($attributes, $css);
    }
    

    // Portfolio Block
    public static function portfolio_block_render($attributes) {

        $element_id = Powerfolio_Common_Settings::generate_element_id();

        $hover = isset($attributes['hover']) ? $attributes['hover'] : 'hover1';
        $columns = isset($attributes['columns']) ? $attributes['columns'] : '3';
        $postsperpage = isset($attributes['postsperpage']) ? $attributes['postsperpage'] : '12';
        $type = isset($attributes['type']) ? $attributes['type'] : false;
        $showfilter = ! empty( $attributes['showfilter'] ) ? 'true' : 'false';
        $showallbtn = ! empty( $attributes['showallbtn'] ) ? 'true' : 'false';
        $tax_text = isset($attributes['tax_text']) ? $attributes['tax_text'] : '';
        $style = isset($attributes['style']) ? $attributes['style'] : 'box';
        $margin = ! empty( $attributes['margin'] ) ? 'true' : 'false';
        $linkto = isset($attributes['linkto']) ? $attributes['linkto'] : 'lightbox';
        $post_type = isset($attributes['post_type']) ? $attributes['post_type'] : 'elemenfolio';
        $taxonomy = isset($attributes['taxonomy']) ? $attributes['taxonomy'] : array();
        $schema = Powerfolio_Common_Settings::is_setting_enabled( isset($attributes['enable_schema']) ? $attributes['enable_schema'] : null, true ) ? 'yes' : 'no';
        $deeplink = Powerfolio_Common_Settings::is_setting_enabled( isset($attributes['deep_link']) ? $attributes['deep_link'] : null, false ) ? 'yes' : 'no';
        $protect = Powerfolio_Common_Settings::is_setting_enabled( isset($attributes['image_protection']) ? $attributes['image_protection'] : null, false ) ? 'yes' : 'no';
        $protect_message = isset($attributes['image_protection_message']) && is_string($attributes['image_protection_message']) ? $attributes['image_protection_message'] : '';
        // Shortcode attribute values can't contain brackets or quotes
        $protect_message = str_replace( array( '[', ']', '"' ), '', sanitize_text_field( $protect_message ) );
        $entrance = Powerfolio_Common_Settings::sanitize_entrance_animation( isset( $attributes['entrance_animation'] ) ? $attributes['entrance_animation'] : 'none' );

        // Generate the CSS
        $css = self::generate_css_for_block($attributes, $element_id);

        // Process taxonomy terms
        if ( is_array( $taxonomy ) ) {
            foreach ( $taxonomy as $key => $term_slug ) {
                $term = get_term_by('slug', $term_slug, 'elemenfoliocategory');
                if ( $term && ! is_wp_error( $term ) ) {
                    $taxonomy[$key] = $term->term_id;
                } else {
                    unset( $taxonomy[$key] );
                }
            }
            $taxonomy = implode(",", $taxonomy);
        } else {
            $taxonomy = '';
        }

        // Build shortcode with properly escaped attributes to prevent injection
        $shortcode = sprintf(
            '[powerfolio element_id="%s" hover="%s" columns="%s" postsperpage="%s" type="%s" showfilter="%s" showallbtn="%s" tax_text="%s" style="%s" margin="%s" linkto="%s" post_type="%s" taxonomy="%s" schema="%s" deeplink="%s" protect="%s" protect_message="%s" entrance="%s"]',
            esc_attr( Powerfolio_Common_Settings::sanitize_element_id( $element_id ) ),
            esc_attr( $hover ),
            esc_attr( $columns ),
            esc_attr( intval( $postsperpage ) ),
            esc_attr( $type ),
            esc_attr( $showfilter ),
            esc_attr( $showallbtn ),
            esc_attr( $tax_text ),
            esc_attr( $style ),
            esc_attr( $margin ),
            esc_attr( $linkto ),
            esc_attr( $post_type ),
            esc_attr( $taxonomy ),
            esc_attr( $schema ),
            esc_attr( $deeplink ),
            esc_attr( $protect ),
            esc_attr( $protect_message ),
            esc_attr( $entrance )
        );

        // Load more / infinite scroll / search (DOTREX-16). Only appended when
        // enabled, so existing blocks keep generating the same shortcode.
        $shortcode = rtrim( $shortcode, ']' ) . self::get_grid_extras_shortcode_atts( $attributes ) . ']';

        return $css . do_shortcode( $shortcode );

    }

    /**
     * Shortcode attributes for pagination type / load more / search (DOTREX-16).
     *
     * @param array $attributes Block attributes.
     * @return string Attributes string with a leading space, or ''.
     */
    public static function get_grid_extras_shortcode_atts( $attributes ) {
        $atts = '';

        // PRO only: Free blocks keep generating the legacy shortcode.
        if ( ! self::pv_validation() ) {
            return $atts;
        }

        if ( ! empty( $attributes['pagination'] ) ) {
            $type     = isset( $attributes['pagination_type'] ) ? Powerfolio_Common_Settings::sanitize_pagination_type( $attributes['pagination_type'] ) : '';
            $per_page = isset( $attributes['pagination_postsperpage'] ) ? absint( $attributes['pagination_postsperpage'] ) : 0;

            $atts .= ' pagination="true"';
            $atts .= ' pagination_type="' . esc_attr( '' !== $type ? $type : 'load_more' ) . '"';
            $atts .= ' pagination_postsperpage="' . esc_attr( $per_page > 0 ? $per_page : 9 ) . '"';

            if ( ! empty( $attributes['load_more_text'] ) ) {
                $atts .= ' load_more_text="' . esc_attr( self::sanitize_shortcode_text( $attributes['load_more_text'] ) ) . '"';
            }
        }

        if ( ! empty( $attributes['showsearch'] ) ) {
            $atts .= ' showsearch="yes"';

            if ( ! empty( $attributes['search_placeholder'] ) ) {
                $atts .= ' search_placeholder="' . esc_attr( self::sanitize_shortcode_text( $attributes['search_placeholder'] ) ) . '"';
            }
        }

        return $atts;
    }

    /**
     * Plain text safe to embed in a shortcode attribute: no tags, quotes or brackets
     * (they would break the shortcode parser), so no entity encoding is needed.
     *
     * @param mixed $value Raw value.
     * @return string
     */
    public static function sanitize_shortcode_text( $value ) {
        $value = Powerfolio_Common_Settings::sanitize_plain_text( $value );

        return trim( str_replace( array( '"', "'", '[', ']', '&', '<', '>' ), '', $value ) );
    }

    public static function generate_css_for_block($attributes, $element_id) {
        
        $css = '';

        // Sanitize element ID to prevent CSS injection via class name
        $safe_element_id = Powerfolio_Common_Settings::sanitize_element_id( $element_id );
        if ( empty( $safe_element_id ) ) {
            return $css;
        }

        $css .= '<style>';

            // BG Color
            if (!empty($attributes['bgColor'])) {
                $bg_color = Powerfolio_Common_Settings::sanitize_css_color( $attributes['bgColor'] );
                if ( ! empty( $bg_color ) ) {
                    $css .= '.' . $safe_element_id . ' .portfolio-item-infos-wrapper { background-color: ' . $bg_color . ' !important; }';
                }
            }

            // Margin Size
            if (!empty($attributes['margin_size'])) {
                $margin_size = Powerfolio_Common_Settings::sanitize_css_number( $attributes['margin_size'], 0, 0, 500 );
                if ( $margin_size > 0 ) {
                    $css .= '.' . $safe_element_id . ' .elpt-portfolio-content .portfolio-item-wrapper {';
                        $css .= 'padding-right: calc(5px + ' . $margin_size . 'px);';
                        $css .= 'padding-left: calc(5px + ' . $margin_size . 'px);';
                        $css .= 'padding-bottom: calc((5px + ' . $margin_size . 'px) * 2);';
                    $css .= '}';
                }
            }

            // Box Height
            $style = isset( $attributes['style'] ) ? $attributes['style'] : '';
            if (!empty($attributes['box_height']) && in_array( $style, array( 'box', 'specialgrid5', 'specialgrid6' ), true ) ) {
                $box_height = Powerfolio_Common_Settings::sanitize_css_number( $attributes['box_height'], 0, 0, 2000 );
                if ( $box_height > 0 ) {
                    $css .= '.' . $safe_element_id . ' .elpt-portfolio-content.elpt-portfolio-style-box .portfolio-item,';
                    $css .= '.' . $safe_element_id . ' .elpt-portfolio-content.elpt-portfolio-special-grid-5 .portfolio-item-wrapper,';
                    $css .= '.' . $safe_element_id . ' .elpt-portfolio-content.elpt-portfolio-special-grid-5 .portfolio-item,';
                    $css .= '.' . $safe_element_id . ' .elpt-portfolio-content.elpt-portfolio-special-grid-6 .portfolio-item-wrapper,';
                    $css .= '.' . $safe_element_id . ' .elpt-portfolio-content.elpt-portfolio-special-grid-6 .portfolio-item {';
                        $css .= 'height: ' . $box_height . 'px;';
                    $css .= '}';
                }
            }

            // Text Transform
            if (!empty($attributes['text_transform'])) {
                $text_transform = Powerfolio_Common_Settings::sanitize_css_text_transform( $attributes['text_transform'] );
                if ( ! empty( $text_transform ) ) {
                    $css .= '.' . $safe_element_id . ' .portfolio-item-infos-wrapper { text-transform: ' . $text_transform . '; }';
                }
            }

            // Text Align
            if (!empty($attributes['text_align'])) {
                $text_align = Powerfolio_Common_Settings::sanitize_css_text_align( $attributes['text_align'] );
                if ( ! empty( $text_align ) ) {
                    $css .= '.' . $safe_element_id . ' .elpt-portfolio-content .portfolio-item-infos-wrapper { text-align: ' . $text_align . '; }';
                }
            }

            // Border Radius
            if (isset($attributes['borderRadius'])) {
                $border_radius = Powerfolio_Common_Settings::sanitize_css_number( $attributes['borderRadius'], 0, 0, 100 );
                $css .= '.' . $safe_element_id . ' .elpt-portfolio-content .portfolio-item { border-radius: ' . $border_radius . '%; }';
            }

            // Border Size and Color
            if (!empty($attributes['border_size'])) {
                $border_size = Powerfolio_Common_Settings::sanitize_css_number( $attributes['border_size'], 0, 0, 100 );
                $border_color = isset( $attributes['item_bordercolor'] ) ? Powerfolio_Common_Settings::sanitize_css_color( $attributes['item_bordercolor'] ) : '';
                if ( $border_size > 0 ) {
                    $css .= '.' . $safe_element_id . ' .elpt-portfolio-content .portfolio-item { border: ' . $border_size . 'px solid' . ( $border_color ? ' ' . $border_color : '' ) . '; }';
                }
            }

            // Border Color (standalone)
            if (!empty($attributes['item_bordercolor'])) {
                $border_color = Powerfolio_Common_Settings::sanitize_css_color( $attributes['item_bordercolor'] );
                if ( ! empty( $border_color ) ) {
                    $css .= '.' . $safe_element_id . ' .elpt-portfolio-content .portfolio-item { border-color: ' . $border_color . ' !important; }';
                }
            }

            // Filter: Background color
            if (!empty($attributes['filter_bgcolor'])) {
                $filter_bgcolor = Powerfolio_Common_Settings::sanitize_css_color( $attributes['filter_bgcolor'] );
                if ( ! empty( $filter_bgcolor ) ) {
                    $css .= '.' . $safe_element_id . ' .elpt-portfolio-filter .portfolio-filter-item, .' . $safe_element_id . ' .elpt-load-more-button { background-color: ' . $filter_bgcolor . '; }';
                }
            }

            // Filter: Background color (active item)
            if (!empty($attributes['filter_bgcolor_active'])) {
                $filter_bgcolor_active = Powerfolio_Common_Settings::sanitize_css_color( $attributes['filter_bgcolor_active'] );
                if ( ! empty( $filter_bgcolor_active ) ) {
                    $css .= '.' . $safe_element_id . ' .elpt-portfolio-filter .portfolio-filter-item.item-active { background-color: ' . $filter_bgcolor_active . '; }';
                }
            }

            // Filter: Text Transform
            if (!empty($attributes['filter_text_transform'])) {
                $filter_text_transform = Powerfolio_Common_Settings::sanitize_css_text_transform( $attributes['filter_text_transform'] );
                if ( ! empty( $filter_text_transform ) ) {
                    $css .= '.' . $safe_element_id . ' .elpt-portfolio-filter .portfolio-filter-item, .' . $safe_element_id . ' .elpt-load-more-button { text-transform: ' . $filter_text_transform . '; }';
                }
            }

            // Filter: Border Radius
            if (!empty($attributes['filter_border_radius'])) {
                $filter_border_radius = Powerfolio_Common_Settings::sanitize_css_number( $attributes['filter_border_radius'], 0, 0, 100 );
                if ( $filter_border_radius > 0 ) {
                    $css .= '.' . $safe_element_id . ' .elpt-portfolio-filter .portfolio-filter-item, .' . $safe_element_id . ' .elpt-load-more-button { border-radius: ' . $filter_border_radius . '%; }';
                }
            }

        $css .= '</style>';


        return $css;
    }

    public static function powerfolio_enqueue_block_editor_assets() {

        // Enqueue general scripts for editor
        Powerfolio_Portfolio::enqueue_scripts();
        // Custom JS for Gutenberg editor screen
		wp_enqueue_script( 'elpt-portfoliojs-gutenberg', plugin_dir_url( __DIR__ ).'assets/js/custom-portfolio-gutenberg.js', array('jquery'), '1', true );
    

        // Enqueue your block script
    wp_enqueue_script(
        'portfolio-block-js',
        plugins_url( '../build/portfolio-block/index.js', __FILE__ ),
        array( 'wp-blocks', 'wp-element', 'wp-editor' ),
        filemtime( plugin_dir_path( __FILE__ ) . '../build/portfolio-block/index.js' ),
        true
    );

    // Set script translations for portfolio block
    wp_set_script_translations( 'portfolio-block-js', 'portfolio-elementor', plugin_dir_path( __DIR__ ) . 'languages' );
    
        // Localize your block script
        $hover_options = Powerfolio_Common_Settings::get_hover_options();
        $column_options = Powerfolio_Common_Settings::get_column_options();
        $column_mobile_options = Powerfolio_Common_Settings::get_column_mobile_options();
        $style_options = Powerfolio_Common_Settings::get_grid_options();
        $link_to_options = Powerfolio_Common_Settings::get_lightbox_options();
    
        wp_localize_script(
            'portfolio-block-js',
            'powerfolioBlockData',
            array(
                'hoverOptions' => $hover_options,
                'columnOptions' => $column_options,
                'columnMobileOptions' => $column_mobile_options,
                'styleOptions' => $style_options,
                'linkToOptions' => $link_to_options,
                'paginationTypeOptions' => Powerfolio_Common_Settings::get_pagination_type_options(),
                'paginationProNotice' => Powerfolio_Common_Settings::get_pro_feature_notice( __( 'Pagination (numbers, load more button and infinite scroll)', 'portfolio-elementor' ) ),
                'entranceOptions' => Powerfolio_Common_Settings::get_entrance_animation_options(),
                'isProVersion' => Powerfolio_Gutenberg::pv_validation(),
                'upgradeMessage' => Powerfolio_Common_Settings::get_upgrade_message(),
            )
        );
    }

    public function register_rest_routes() {

        register_rest_route('powerfolio/v1', '/get-post-types', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_post_types_callback'),
            'permission_callback' => '__return_true', // Add this line
        ));

        register_rest_route("powerfolio/v1", "/get-portfolio-taxonomy-terms", array(
            "methods" => "GET",
            "callback" => array($this, "get_portfolio_taxonomy_terms"),
            "permission_callback" => function () {
              return current_user_can("edit_posts");
            },
        ));

    }

    public function get_post_types_callback() {
        $post_types = Powerfolio_Common_Settings::get_post_types();        

        $response = [];
    
        // convert to array
        foreach ($post_types as $key => $post_type) {

            $response[] = [
                'name' => $key,
                'label' => $post_type,
            ];            
        }
    
        return new WP_REST_Response($response, 200);
    }  
    
    public function get_portfolio_taxonomy_terms() {
        $terms = Powerfolio_Common_Settings::get_portfolio_taxonomy_terms();
    
        $response = [];
    
        // Convert terms to an array with 'name' and 'label' keys
        foreach ($terms as $term_slug) {
            $term = get_term_by('slug', $term_slug, 'elemenfoliocategory');
            $response[] = [
                'name' => $term->slug,
                'label' => $term->slug,
            ];
        }
    
        return new WP_REST_Response($response, 200);
    }

}

// Instantiate the class
new Powerfolio_Gutenberg();