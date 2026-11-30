<?php

// Exit if accessed directly
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
class Powerfolio_Portfolio {
    public function __construct() {
        add_action( 'init', array($this, 'register_portfolio_post_type'), 20 );
        add_action( 'init', array($this, 'create_portfolio_taxonomies'), 20 );
        add_action( 'init', array($this, 'register_portfolio_shortcodes'), 20 );
        add_action( 'enqueue_block_editor_assets', array($this, 'enqueue_scripts'), 20 );
        //Flush rewrite rules
        add_action( 'init', array(__CLASS__, 'flush_rewrite_rules_maybe'), 20 );
    }

    /*
     * Register Elemenfolio/Portfolio Post Type
     */
    public function register_portfolio_post_type() {
        $args = array();
        // Filters
        $portfolio_cpt_slug_rewrite = apply_filters( 'elpt_portfolio_cpt_slug_rewrite', 'portfolio' );
        $portfolio_cpt_has_archive = apply_filters( 'elpt_portfolio_cpt_has_archive', false );
        $portfolio_cpt_name = apply_filters( 'elpt_portfolio_cpt_name', __( 'Portfolio', 'portfolio-elementor' ) );
        // Portfolio Post Type
        $args['post-type-portfolio'] = array(
            'labels'              => array(
                'name'               => $portfolio_cpt_name,
                'singular_name'      => __( 'Item', 'portfolio-elementor' ),
                'add_new'            => __( 'Add New Item', 'portfolio-elementor' ),
                'add_new_item'       => __( 'Add New Item', 'portfolio-elementor' ),
                'edit_item'          => __( 'Edit Item', 'portfolio-elementor' ),
                'new_item'           => __( 'New Item', 'portfolio-elementor' ),
                'view_item'          => __( 'View Item', 'portfolio-elementor' ),
                'search_items'       => __( 'Search Through portfolio', 'portfolio-elementor' ),
                'not_found'          => __( 'No items found', 'portfolio-elementor' ),
                'not_found_in_trash' => __( 'No items found in Trash', 'portfolio-elementor' ),
                'parent_item_colon'  => __( 'Parent Item:', 'portfolio-elementor' ),
                'menu_name'          => $portfolio_cpt_name,
            ),
            'hierarchical'        => false,
            'description'         => __( 'Add a New Item', 'portfolio-elementor' ),
            'menu_icon'           => 'dashicons-images-alt',
            'public'              => true,
            'publicly_queryable'  => true,
            'exclude_from_search' => false,
            'has_archive'         => $portfolio_cpt_has_archive,
            'query_var'           => true,
            'rewrite'             => array(
                'slug' => $portfolio_cpt_slug_rewrite,
            ),
            'show_in_rest'        => true,
            'supports'            => array('title', 'editor', 'thumbnail'),
        );
        // Register post type: name, arguments
        register_post_type( 'elemenfolio', $args['post-type-portfolio'] );
    }

    /*
     * Register Taxonomies
     */
    public function create_portfolio_taxonomies() {
        // Config
        $elemenfoliocategory_slug_rewrite = apply_filters( 'elpt_elemenfoliocategory_slug_rewrite', 'portfoliocategory' );
        // Add new taxonomy, make it hierarchical (like categories)
        $labels = array(
            'name'              => _x( 'Portfolio Categories', 'taxonomy general name', 'portfolio-elementor' ),
            'singular_name'     => _x( 'Portfolio Category', 'taxonomy singular name', 'portfolio-elementor' ),
            'search_items'      => __( 'Search Portfolio Categories', 'portfolio-elementor' ),
            'all_items'         => __( 'All Portfolio Categories', 'portfolio-elementor' ),
            'parent_item'       => __( 'Parent Portfolio Category', 'portfolio-elementor' ),
            'parent_item_colon' => __( 'Parent Portfolio Category:', 'portfolio-elementor' ),
            'edit_item'         => __( 'Edit Portfolio Category', 'portfolio-elementor' ),
            'update_item'       => __( 'Update Portfolio Category', 'portfolio-elementor' ),
            'add_new_item'      => __( 'Add New Portfolio Category', 'portfolio-elementor' ),
            'new_item_name'     => __( 'New Portfolio Category', 'portfolio-elementor' ),
            'menu_name'         => __( 'Portfolio Categories', 'portfolio-elementor' ),
        );
        $args = array(
            'hierarchical'      => true,
            'labels'            => $labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => array(
                'slug' => $elemenfoliocategory_slug_rewrite,
            ),
            'show_in_rest'      => true,
        );
        register_taxonomy( 'elemenfoliocategory', array('elemenfolio'), $args );
    }

    /*
     * flush_rewrite_rules_maybe()
     */
    public static function flush_rewrite_rules_maybe() {
        if ( get_option( 'elpt_flush_rewrite_rules_flag' ) ) {
            flush_rewrite_rules();
            delete_option( 'elpt_flush_rewrite_rules_flag' );
        }
    }

    //Enable Elementor on portfolio post type
    //From https://wordpress.org/support/topic/option-to-enable-by-default-elementor-for-custom-post-type/
    public static function add_cpt_support_for_elementor() {
        $cpt_support = get_option( 'elementor_cpt_support' );
        //check if option DOESN'T exist in db
        if ( !$cpt_support ) {
            $cpt_support = ['page', 'post', 'elemenfolio'];
            //create array of our default supported post types
            update_option( 'elementor_cpt_support', $cpt_support );
            //write it to the database
        } else {
            if ( !in_array( 'elemenfolio', $cpt_support ) ) {
                $cpt_support[] = 'elemenfolio';
                //append to array
                update_option( 'elementor_cpt_support', $cpt_support );
                //update database
            }
        }
    }

    /*
     *  Enqueue scripts for shortcode
     */
    public static function enqueue_scripts() {
        $assets_dir = plugin_dir_url( __DIR__ );
        ////Isotope
        wp_enqueue_script(
            'jquery-isotope',
            $assets_dir . 'vendor/isotope/js/isotope.pkgd.js',
            array('jquery', 'imagesloaded'),
            '20151215',
            true
        );
        wp_enqueue_script(
            'jquery-packery',
            $assets_dir . 'vendor/isotope/js/packery-mode.pkgd.min.js',
            array('jquery', 'imagesloaded', 'jquery-isotope'),
            '20151215',
            true
        );
        //Image Lightbox
        if ( apply_filters( 'elpt-enable-simple-lightbox', true ) == true ) {
            wp_enqueue_script(
                'simple-lightbox-js',
                $assets_dir . 'vendor/simplelightbox/dist/simple-lightbox.min.js',
                array('jquery'),
                '2.14.2',
                true
            );
            wp_enqueue_style(
                'simple-lightbox-css',
                $assets_dir . 'vendor/simplelightbox/dist/simplelightbox.min.css',
                array(),
                '2.14.2'
            );
            wp_enqueue_script(
                'elpt-portfoliojs-lightbox',
                $assets_dir . 'assets/js/custom-portfolio-lightbox.js',
                array('jquery'),
                '3.2.10.17',
                true
            );
        }
        //Custom JS
        wp_enqueue_script(
            'elpt-portfoliojs',
            $assets_dir . 'assets/js/custom-portfolio.js',
            array('jquery'),
            '3.2.10.17',
            true
        );
        // Effects: tilt hover, entrance animation and reduced-motion handling (vanilla JS)
        wp_enqueue_script(
            'elpt-portfolio-effects',
            $assets_dir . 'assets/js/powerfolio-effects.js',
            array(),
            '3.2.10',
            true
        );
        //Custom CSS
        wp_enqueue_style(
            'elpt-portfolio-css',
            $assets_dir . 'assets/css/powerfolio_css.css',
            array(),
            '3.2.10.18'
        );
        // Allow addons to enqueue their scripts after PowerFolio scripts are loaded
        do_action( 'powerfolio_after_scripts_enqueued', $assets_dir );
    }

    /*
     * get_widget_settings()
     */
    public static function get_widget_settings( $settings, $widget = 'portfolio' ) {
        switch ( $widget ) {
            case 'portfolio':
                extract( shortcode_atts( array(
                    "postsperpage"            => '',
                    "pagination"              => '',
                    "pagination_postsperpage" => '',
                    "showfilter"              => '',
                    "taxonomy"                => '',
                    "type"                    => '',
                    "style"                   => '',
                    "columns"                 => '',
                    "columns_mobile"          => '',
                    "margin"                  => '',
                    "linkto"                  => '',
                    "hover"                   => '',
                    "zoom_effect"             => '',
                    "post_type"               => '',
                    "tax_text"                => '',
                    "showallbtn"              => '',
                    "hide_item_title"         => '',
                    "hide_item_category"      => '',
                    "taxonomy"                => '',
                    "grid_fixed_layout"       => '',
                    'element_id'              => '',
                    'item_icon'               => array(),
                    'pagination_type'         => '',
                    'load_more_text'          => '',
                    'showsearch'              => '',
                    'search_placeholder'      => '',
                    'schema'                  => 'yes',
                    'deeplink'                => 'no',
                    'protect'                 => 'no',
                    'protect_message'         => '',
                    'entrance'                => '',
                ), $settings ) );
                // Set Default Values
                if ( $type == "yes" ) {
                    $type = true;
                }
                if ( $post_type == '' ) {
                    $post_type = 'elemenfolio';
                }
                // Escape and validate the attributes
                $settings = array(
                    'postsperpage'            => esc_attr( $postsperpage ),
                    'pagination'              => esc_attr( $pagination ),
                    'pagination_postsperpage' => esc_attr( $pagination_postsperpage ),
                    'showfilter'              => esc_attr( $showfilter ),
                    'taxonomy'                => esc_attr( $taxonomy ),
                    'type'                    => esc_attr( $type ),
                    'style'                   => esc_attr( $style ),
                    'columns'                 => esc_attr( $columns ),
                    'columns_mobile'          => esc_attr( $columns_mobile ),
                    'margin'                  => esc_attr( $margin ),
                    'linkto'                  => esc_attr( $linkto ),
                    'hover'                   => esc_attr( $hover ),
                    'zoom_effect'             => esc_attr( $zoom_effect ),
                    'post_type'               => esc_attr( $post_type ),
                    'tax_text'                => esc_attr( $tax_text ),
                    'showallbtn'              => esc_attr( $showallbtn ),
                    'hide_item_title'         => esc_attr( $hide_item_title ),
                    'hide_item_category'      => esc_attr( $hide_item_category ),
                    'grid_fixed_layout'       => esc_attr( $grid_fixed_layout ),
                    'element_id'              => esc_attr( $element_id ),
                    'item_icon'               => $item_icon,
                    'pagination_type'         => $pagination_type,
                    'load_more_text'          => $load_more_text,
                    'show_search'             => $showsearch,
                    'search_placeholder'      => $search_placeholder,
                    'schema'                  => ( Powerfolio_Common_Settings::is_setting_enabled( $schema, true ) ? 'yes' : 'no' ),
                    'deeplink'                => ( Powerfolio_Common_Settings::is_setting_enabled( $deeplink, false ) ? 'yes' : 'no' ),
                    'protect'                 => ( Powerfolio_Common_Settings::is_setting_enabled( $protect, false ) ? 'yes' : 'no' ),
                    'protect_message'         => sanitize_text_field( $protect_message ),
                    'entrance_animation'      => Powerfolio_Common_Settings::sanitize_entrance_animation( $entrance ),
                );
                break;
            case 'image_gallery':
                $settings = $settings;
                $settings['taxonomy'] = '';
                $settings['post_type'] = '';
                $settings['type'] = '';
                $settings['hide_item_category'] = '';
                $settings['hide_item_title'] = '';
                $settings['postsperpage'] = 99;
                $settings['linkto'] = 'image';
                $settings['zoom_effect'] = '';
                $settings['columns_mobile'] = '';
                break;
            case 'portfolio_elementor':
                // Settings passed directly from Elementor widget (not via shortcode)
                // This allows complex data like item_icon array to pass through
                // Set defaults for missing keys
                $defaults = array(
                    'postsperpage'            => '',
                    'pagination'              => '',
                    'pagination_postsperpage' => '',
                    'showfilter'              => '',
                    'taxonomy'                => '',
                    'type'                    => '',
                    'style'                   => '',
                    'columns'                 => '',
                    'columns_mobile'          => '',
                    'margin'                  => '',
                    'linkto'                  => '',
                    'hover'                   => '',
                    'zoom_effect'             => '',
                    'post_type'               => 'elemenfolio',
                    'tax_text'                => '',
                    'showallbtn'              => '',
                    'hide_item_title'         => '',
                    'hide_item_category'      => '',
                    'grid_fixed_layout'       => '',
                    'element_id'              => '',
                    'item_icon'               => array(),
                    'pagination_type'         => '',
                    'load_more_text'          => '',
                    'show_search'             => '',
                    'search_placeholder'      => '',
                    'enable_schema'           => 'yes',
                    'entrance_animation'      => 'none',
                );
                // Merge with defaults
                $settings = array_merge( $defaults, $settings );
                // Apply escaping to scalar string values for security
                // Skip arrays like 'item_icon' and 'taxonomy' (when array)
                // DOTREX-16 keys are sanitized in normalize_grid_extras_settings() and
                // escaped on output (escaping them here too would double-encode).
                $skip_escape = array(
                    'item_icon',
                    'taxonomy',
                    'type',
                    'pagination_type',
                    'load_more_text',
                    'show_search',
                    'search_placeholder'
                );
                foreach ( $settings as $key => $value ) {
                    if ( is_string( $value ) && !in_array( $key, $skip_escape, true ) ) {
                        $settings[$key] = esc_attr( $value );
                    }
                }
                // Set default post type if empty
                if ( empty( $settings['post_type'] ) ) {
                    $settings['post_type'] = 'elemenfolio';
                }
                // Convert 'type' value (use loose comparison for consistency with 'portfolio' case)
                if ( $settings['type'] == 'yes' ) {
                    $settings['type'] = true;
                }
                break;
        }
        //Element ID
        if ( !array_key_exists( 'element_id', $settings ) || $settings['element_id'] == '' ) {
            $settings['element_id'] = Powerfolio_Common_Settings::generate_element_id();
        }
        return $settings;
    }

    /*
     * Get Items for grid/portfolio
     */
    public static function get_items_for_grid( $settings, $widget ) {
        $items = array();
        switch ( $widget ) {
            case 'portfolio':
                if ( !$settings['post_type'] || $settings['post_type'] == '' ) {
                    $settings['post_type'] = 'elemenfolio';
                }
                if ( $settings['type'] == true ) {
                    $args = array(
                        'post_type'        => $settings['post_type'],
                        'posts_per_page'   => $settings['postsperpage'],
                        'suppress_filters' => false,
                        'tax_query'        => array(
                            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
                            array(
                                'taxonomy' => 'elemenfoliocategory',
                                'field'    => 'term_id',
                                'terms'    => $settings['taxonomy'],
                            ),
                        ),
                    );
                } else {
                    $args = array(
                        'post_type'        => $settings['post_type'],
                        'posts_per_page'   => $settings['postsperpage'],
                        'suppress_filters' => false,
                    );
                }
                $items = (array) get_posts( $args );
                break;
            case 'image_gallery':
                $items = $settings['list'];
                break;
            case 'portfolio_elementor':
                // Same logic as 'portfolio' case - for Elementor widget direct calls
                if ( !$settings['post_type'] || $settings['post_type'] == '' ) {
                    $settings['post_type'] = 'elemenfolio';
                }
                if ( $settings['type'] == true ) {
                    $args = array(
                        'post_type'        => $settings['post_type'],
                        'posts_per_page'   => $settings['postsperpage'],
                        'suppress_filters' => false,
                        'tax_query'        => array(
                            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
                            array(
                                'taxonomy' => 'elemenfoliocategory',
                                'field'    => 'term_id',
                                'terms'    => $settings['taxonomy'],
                            ),
                        ),
                    );
                } else {
                    $args = array(
                        'post_type'        => $settings['post_type'],
                        'posts_per_page'   => $settings['postsperpage'],
                        'suppress_filters' => false,
                    );
                }
                $items = (array) get_posts( $args );
                break;
        }
        return (array) $items;
    }

    /*
     * Get Terms filter output
     */
    public static function get_grid_filter( $settings, $widget ) {
        if ( $settings['showfilter'] === 'no' || $settings['showfilter'] === false ) {
            return '';
        }
        $output = '';
        $output .= '<div class="elpt-portfolio-filter">';
        //All text filters and variables
        $settings['tax_text'] = apply_filters( 'elpt_tax_text', $settings['tax_text'] );
        $tax_text_filter = apply_filters( 'elpt_tax_text_filter', '*' );
        if ( $settings['tax_text'] == '' ) {
            $settings['tax_text'] = __( 'All', 'portfolio-elementor' );
        }
        if ( $settings['showallbtn'] !== 'no' ) {
            if ( $settings['type'] == true && is_array( $settings['taxonomy'] ) && count( $settings['taxonomy'] ) > 1 ) {
                $output .= '<button class="portfolio-filter-item item-active" data-filter="' . $tax_text_filter . '" style="background-color:' . ';">' . $settings['tax_text'] . '</button>';
            } else {
                if ( $settings['type'] !== true ) {
                    $output .= '<button class="portfolio-filter-item item-active" data-filter="' . $tax_text_filter . '" style="background-color:' . ';">' . $settings['tax_text'] . '</button>';
                }
            }
        }
        switch ( $widget ) {
            case 'portfolio':
                if ( $settings['post_type'] === 'elemenfolio' || $settings['post_type'] === '' ) {
                    $terms = get_terms( array(
                        'taxonomy'   => 'elemenfoliocategory',
                        'hide_empty' => false,
                    ) );
                    $terms = apply_filters( 'elpt_tax_terms_list', $terms );
                    foreach ( $terms as $term ) {
                        $thisterm = $term->name;
                        $thistermslug = $term->slug;
                        if ( $settings['type'] == true && is_array( $settings['taxonomy'] ) && in_array( $term->term_id, $settings['taxonomy'] ) && count( $settings['taxonomy'] ) > 1 ) {
                            $output .= '<button class="portfolio-filter-item" style="background-color:' . ';" data-filter=".elemenfoliocategory-' . esc_attr( $thistermslug ) . '">' . esc_html( $thisterm ) . '</button>';
                        } else {
                            if ( $settings['type'] != true ) {
                                $output .= '<button class="portfolio-filter-item" style="background-color:' . ';" data-filter=".elemenfoliocategory-' . esc_attr( $thistermslug ) . '">' . esc_html( $thisterm ) . '</button>';
                            }
                        }
                    }
                } else {
                    return;
                }
                break;
            // Image Gallery Widget
            case 'image_gallery':
                //Get all Tags
                $tag_list = array();
                foreach ( $settings['list'] as $item ) {
                    $tag_array = $str_arr = explode( ",", $item['list_filter_tag'] );
                    foreach ( $tag_array as $tag ) {
                        if ( !in_array( $tag, $tag_list ) ) {
                            $tag_list[] = $tag;
                        }
                    }
                }
                //Sort tags in alphabetical order
                sort( $tag_list );
                //Filter tag list
                $tag_list = apply_filters( 'elpt_gallery_terms_list', $tag_list );
                //List Tags
                foreach ( $tag_list as $item ) {
                    $item_slug = elpt_get_text_slug( $item );
                    $output .= '<button class="portfolio-filter-item" style="background-color:' . ';" data-filter=".elemenfoliocategory-' . esc_attr( $item_slug ) . '">' . $item . '</button>';
                }
                break;
            // Portfolio Elementor Widget (direct call, same as portfolio)
            case 'portfolio_elementor':
                if ( $settings['post_type'] === 'elemenfolio' || $settings['post_type'] === '' ) {
                    $terms = get_terms( array(
                        'taxonomy'   => 'elemenfoliocategory',
                        'hide_empty' => false,
                    ) );
                    $terms = apply_filters( 'elpt_tax_terms_list', $terms );
                    foreach ( $terms as $term ) {
                        $thisterm = $term->name;
                        $thistermslug = $term->slug;
                        if ( $settings['type'] == true && is_array( $settings['taxonomy'] ) && in_array( $term->term_id, $settings['taxonomy'] ) && count( $settings['taxonomy'] ) > 1 ) {
                            $output .= '<button class="portfolio-filter-item" style="background-color:' . ';" data-filter=".elemenfoliocategory-' . esc_attr( $thistermslug ) . '">' . esc_html( $thisterm ) . '</button>';
                        } else {
                            if ( $settings['type'] != true ) {
                                $output .= '<button class="portfolio-filter-item" style="background-color:' . ';" data-filter=".elemenfoliocategory-' . esc_attr( $thistermslug ) . '">' . esc_html( $thisterm ) . '</button>';
                            }
                        }
                    }
                } else {
                    return;
                }
                break;
        }
        $output .= '</div>';
        return (string) $output;
    }

    /*
     * get_columns_css_classes()
     */
    static function get_columns_css_classes( $settings ) {
        $portfoliocolumns = 'elpt-portfolio-columns-4';
        if ( $settings['columns'] == '2' ) {
            $portfoliocolumns = 'elpt-portfolio-columns-2';
        } else {
            if ( $settings['columns'] == '3' ) {
                $portfoliocolumns = 'elpt-portfolio-columns-3';
            } else {
                if ( $settings['columns'] == '5' ) {
                    $portfoliocolumns = 'elpt-portfolio-columns-5';
                } else {
                    if ( $settings['columns'] == '6' ) {
                        $portfoliocolumns = 'elpt-portfolio-columns-6';
                    }
                }
            }
        }
        return $portfoliocolumns;
    }

    /*
     * get_columns_class_for_mobile()
     */
    static function get_columns_class_for_mobile( $settings ) {
        $portfoliocolumns_mobile = '';
        if ( array_key_exists( 'columns_mobile', $settings ) ) {
            // Skip class generation for 'custom' - let responsive controls handle it
            if ( $settings['columns_mobile'] == 'custom' ) {
                $portfoliocolumns_mobile = '';
            } else {
                if ( $settings['columns_mobile'] == '1' ) {
                    $portfoliocolumns_mobile = 'elpt-portfolio-columns-mobile-1';
                } else {
                    if ( $settings['columns_mobile'] == '2' ) {
                        $portfoliocolumns_mobile = 'elpt-portfolio-columns-mobile-2';
                    } else {
                        if ( $settings['columns_mobile'] == '3' ) {
                            $portfoliocolumns_mobile = 'elpt-portfolio-columns-mobile-3';
                        }
                    }
                }
            }
        }
        return $portfoliocolumns_mobile;
    }

    /*
     * get_margin_css_class()
     */
    static function get_margin_css_class( $settings ) {
        $portfolio_margin_css_class = '';
        if ( $settings['margin'] === 'yes' || $settings['margin'] === true || $settings['margin'] === 'true' ) {
            $portfolio_margin_css_class = 'elpt-portfolio-margin';
        }
        return $portfolio_margin_css_class;
    }

    /*
     * get_portfolio_styles()
     */
    static function get_portfolio_styles( $settings ) {
        $styles = array();
        $styles['portfoliostyle'] = '';
        $styles['portfolio_isotope'] = 'elpt-portfolio-content-isotope';
        // Only the numbered pagination uses the -pro class (load more / infinite
        // scroll are handled per grid by custom-portfolio.js, see DOTREX-16).
        $numbered_pagination = self::uses_numbered_pagination( $settings );
        if ( $numbered_pagination ) {
            $styles['portfolio_isotope'] = 'elpt-portfolio-content-isotope-pro';
        }
        if ( $settings['style'] == 'masonry' ) {
            $styles['portfoliostyle'] = 'elpt-portfolio-style-masonry';
        } else {
            if ( $settings['style'] == 'specialgrid1' ) {
                $styles['portfoliostyle'] = 'elpt-portfolio-special-grid-1';
            } else {
                if ( $settings['style'] == 'specialgrid2' ) {
                    $styles['portfoliostyle'] = 'elpt-portfolio-special-grid-2';
                } else {
                    if ( $settings['style'] == 'specialgrid3' ) {
                        $styles['portfoliostyle'] = 'elpt-portfolio-special-grid-3';
                    } else {
                        if ( $settings['style'] == 'specialgrid4' ) {
                            $styles['portfoliostyle'] = 'elpt-portfolio-special-grid-4';
                        } else {
                            if ( $settings['style'] == 'specialgrid5' ) {
                                $styles['portfoliostyle'] = 'elpt-portfolio-special-grid-5';
                            } else {
                                if ( $settings['style'] == 'specialgrid6' ) {
                                    $styles['portfoliostyle'] = 'elpt-portfolio-special-grid-6';
                                } else {
                                    if ( $settings['style'] == 'specialgrid7' ) {
                                        $styles['portfoliostyle'] = 'elpt-portfolio-special-grid-7';
                                        // Uses fitRows instead of packery to prevent item climbing
                                        // Note: This grid has fixed height, so Additional Margin uses margin-bottom (see portfolio_widget.php)
                                        // Check if pagination is active - preserve the -pro class for pagination JS
                                        if ( $numbered_pagination ) {
                                            $styles['portfolio_isotope'] = 'elpt-portfolio-content-fitrows elpt-portfolio-content-isotope-pro';
                                        } else {
                                            $styles['portfolio_isotope'] = 'elpt-portfolio-content-fitrows';
                                        }
                                    } else {
                                        if ( $settings['style'] == 'purchasedgrid' ) {
                                            $styles['portfoliostyle'] = apply_filters( 'powerfolio_custom_style_class_filter', 'elpt-portfolio-purchased-grid' );
                                            $styles['portfolio_isotope'] = apply_filters( 'powerfolio_custom_isotope_class_filter', 'elpt-portfolio-content-isotope' );
                                            $styles['portfoliocolumns'] = apply_filters( 'powerfolio_custom_cols_class_filter', 'elpt-portfolio-columns-3' );
                                        } else {
                                            if ( $settings['style'] == 'grid_builder' ) {
                                                $styles['portfoliostyle'] = 'elpt-portfolio-grid-builder';
                                                // Add Fixed Layout class if enabled
                                                if ( isset( $settings['grid_fixed_layout'] ) && $settings['grid_fixed_layout'] == 'yes' ) {
                                                    $styles['portfoliostyle'] .= ' elpt-fixed-layout-mode';
                                                }
                                                // Check if pagination is active - preserve the -pro class for pagination JS
                                                if ( $numbered_pagination ) {
                                                    $styles['portfolio_isotope'] = 'elpt-portfolio-content-packery elpt-portfolio-content-isotope-pro';
                                                } else {
                                                    $styles['portfolio_isotope'] = 'elpt-portfolio-content-packery';
                                                }
                                            } else {
                                                $styles['portfoliostyle'] = 'elpt-portfolio-style-box';
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
        return $styles;
    }

    /*
     * get_portfolio_link_data()
     */
    public static function get_portfolio_link_data(
        $post,
        $settings,
        $widget,
        $portfolio_image
    ) {
        $portfolio_link_target = '';
        $portfolio_link_rel = '';
        $portfolio_link_class = '';
        $portfolio_link_follow = '';
        $portfolio_link = '';
        $rel_id = Powerfolio_Common_Settings::generate_element_id();
        if ( array_key_exists( 'element_id', $settings ) ) {
            $rel_id = $settings['element_id'];
        }
        if ( $widget == 'portfolio' || $widget == 'portfolio_elementor' ) {
            $portfolio_link = get_the_permalink( $post['ID'] );
        }
        // Determina qual é a configuração de link a ser usada:
        // 1. Prioriza a configuração individual da imagem ($post['linkto']) se disponível
        // 2. Usa a configuração global ($settings['linkto']) como fallback
        $link_type = '';
        if ( array_key_exists( 'linkto', $post ) && !empty( $post['linkto'] ) ) {
            // Usa a configuração específica da imagem
            $link_type = $post['linkto'];
        } else {
            if ( array_key_exists( 'linkto', $settings ) ) {
                // Usa a configuração global
                $link_type = $settings['linkto'];
            }
        }
        // Processa o link de acordo com o tipo
        if ( $link_type == 'image' ) {
            $portfolio_link = $portfolio_image;
            $portfolio_link_class = 'elpt-portfolio-lightbox';
            $portfolio_link_rel = 'rel=elpt-portfolio_' . $rel_id;
        } else {
            if ( $link_type == 'image_elementor' ) {
                $portfolio_link = $portfolio_image;
                $portfolio_link_class = 'elpt-portfolio-elementor-lightbox';
                $portfolio_link_rel = 'rel="elpt-portfolio_' . $rel_id . '"';
            } else {
                if ( $link_type == 'video' && array_key_exists( 'video_url', $post ) && !empty( $post['video_url'] ) ) {
                    // For YouTube and Vimeo videos
                    // Format the video URL for SimpleLightbox to process correctly
                    $video_url = $post['video_url'];
                    // Instead of using the URL directly as link, we'll link to the image
                    // and use data-attributes for the video
                    $portfolio_link = $portfolio_image;
                    // Link to image (for compatibility)
                    $portfolio_link_class = 'elpt-portfolio-video-lightbox';
                    $portfolio_link_rel = 'rel=elpt-portfolio_' . $rel_id;
                    // Add data attributes for video lightbox
                    $portfolio_link_data_video = 'data-video="' . esc_url( $video_url ) . '"';
                } else {
                    if ( $link_type == 'link' && array_key_exists( 'list_external_link', $post ) ) {
                        $portfolio_link = $post['list_external_link']['url'];
                        if ( $post['list_external_link']['is_external'] == true ) {
                            $portfolio_link_target = 'target="_blank"';
                        }
                        if ( $post['list_external_link']['nofollow'] == true ) {
                            $portfolio_link_follow = 'rel="nofollow"';
                        }
                    }
                }
            }
        }
        // Initialize the return array with default values
        $return_array = [
            'link'   => $portfolio_link,
            'target' => $portfolio_link_target,
            'rel'    => $portfolio_link_rel,
            'class'  => $portfolio_link_class,
            'follow' => $portfolio_link_follow,
        ];
        // Add data attributes for video if defined
        if ( isset( $portfolio_link_data_video ) ) {
            $return_array['portfolio_link_data_video'] = $portfolio_link_data_video;
        }
        return $return_array;
    }

    /*
     * get_portfolio_terms()
     */
    public static function get_portfolio_terms( $post, $widget ) {
        $term_names = [];
        if ( $widget == 'portfolio' || $widget == 'portfolio_elementor' ) {
            $terms = get_the_terms( $post['ID'], 'elemenfoliocategory' );
            if ( is_array( $terms ) || is_object( $terms ) ) {
                foreach ( $terms as $term ) {
                    $term_names[] = $term->name;
                }
            }
        } else {
            if ( $widget == 'image_gallery' ) {
                $tag_array = explode( ",", $post['list_filter_tag'] );
                foreach ( $tag_array as $tag ) {
                    $term_names[] = $tag;
                }
            }
        }
        return $term_names;
    }

    /*
     * get_single_item_data()
     */
    static function get_single_item_data( $post, $settings, $widget ) {
        $data = array();
        switch ( $widget ) {
            case 'portfolio':
                $data['post_id'] = $post['ID'];
                $data['post_title'] = get_the_title( $data['post_id'] );
                $data['portfolio_image'] = Powerfolio_Common_Settings::get_image_url( get_post_thumbnail_id( $data['post_id'] ) );
                if ( is_array( $data['portfolio_image'] ) ) {
                    $data['portfolio_image'] = $data['portfolio_image'][0];
                }
                $data['classes'] = get_post_class( $data['post_id'] );
                if ( $settings['post_type'] == 'elemenfolio' ) {
                    $terms = get_the_terms( $data['post_id'], 'elemenfoliocategory' );
                    if ( is_array( $terms ) ) {
                        foreach ( $terms as $term ) {
                            if ( !in_array( 'elemenfoliocategory-' . $term->slug, $data['classes'] ) ) {
                                $data['classes'][] = 'elemenfoliocategory-' . $term->slug;
                            }
                        }
                    }
                }
                $data['classes'] = join( ' ', $data['classes'] );
                break;
            case 'image_gallery':
                if ( array_key_exists( 'list_description', $post ) ) {
                    $data['list_description'] = $post['list_description'];
                }
                $data['post_title'] = $post['list_title'];
                $data['portfolio_image'] = $post['list_image']['url'];
                // Process hover image (backward compatible)
                $data['hover_image'] = '';
                if ( array_key_exists( 'list_hover_image', $post ) && !empty( $post['list_hover_image']['url'] ) ) {
                    $data['hover_image'] = $post['list_hover_image']['url'];
                }
                // Process item icon (per item for image gallery)
                if ( array_key_exists( 'list_icon', $post ) && !empty( $post['list_icon']['value'] ) ) {
                    $data['item_icon'] = $post['list_icon'];
                }
                $tag_array = explode( ",", $post['list_filter_tag'] );
                $data['classes'] = '';
                foreach ( $tag_array as $tag ) {
                    $data['classes'] .= ' elemenfoliocategory-' . elpt_get_text_slug( $tag );
                }
                break;
            case 'portfolio_elementor':
                // Same as 'portfolio' case - for Elementor widget direct calls
                $data['post_id'] = $post['ID'];
                $data['post_title'] = get_the_title( $data['post_id'] );
                $data['portfolio_image'] = Powerfolio_Common_Settings::get_image_url( get_post_thumbnail_id( $data['post_id'] ) );
                if ( is_array( $data['portfolio_image'] ) ) {
                    $data['portfolio_image'] = $data['portfolio_image'][0];
                }
                $data['classes'] = get_post_class( $data['post_id'] );
                if ( $settings['post_type'] == 'elemenfolio' ) {
                    $terms = get_the_terms( $data['post_id'], 'elemenfoliocategory' );
                    if ( is_array( $terms ) ) {
                        foreach ( $terms as $term ) {
                            if ( !in_array( 'elemenfoliocategory-' . $term->slug, $data['classes'] ) ) {
                                $data['classes'][] = 'elemenfoliocategory-' . $term->slug;
                            }
                        }
                    }
                }
                $data['classes'] = join( ' ', $data['classes'] );
                break;
        }
        // Process global item icon from settings (for portfolio widget)
        // This is set globally and applies to all items
        // Robust check to handle different icon structures from Elementor:
        // - Font Awesome: ['value' => 'fas fa-star', 'library' => 'fa-solid']
        // - SVG Upload: ['value' => ['url' => '...', 'id' => 123], 'library' => 'svg']
        // - Empty: [] or ['value' => '', 'library' => '']
        $icon_value = ( isset( $settings['item_icon'] ) ? $settings['item_icon'] : null );
        $has_valid_icon = false;
        if ( is_array( $icon_value ) && isset( $icon_value['value'] ) ) {
            // Font Awesome structure: value is a string
            if ( is_string( $icon_value['value'] ) && !empty( $icon_value['value'] ) ) {
                $has_valid_icon = true;
            } elseif ( is_array( $icon_value['value'] ) && !empty( $icon_value['value']['url'] ) ) {
                $has_valid_icon = true;
            }
        }
        if ( !isset( $data['item_icon'] ) && $has_valid_icon ) {
            $data['item_icon'] = $settings['item_icon'];
        }
        // Terms
        $data['term_names'] = self::get_portfolio_terms( $post, $widget );
        // Link Data
        $data['link_data'] = self::get_portfolio_link_data(
            $post,
            $settings,
            $widget,
            $data['portfolio_image']
        );
        // Image attachment data (alt, size, deep link id, schema)
        $data = array_merge( $data, self::get_item_image_data(
            $post,
            $settings,
            $widget,
            $data
        ) );
        $data['item_position'] = ( isset( $post['_elpt_position'] ) ? absint( $post['_elpt_position'] ) : 0 );
        // Watermark (PRO). Returns $data unchanged when the watermark is not active.
        if ( class_exists( 'Powerfolio_Watermark' ) ) {
            $data = Powerfolio_Watermark::filter_item_data( $data, $post, $widget );
        }
        return $data;
    }

    /**
     * Whether a grid was already rendered in this request (lazy load of the first row).
     *
     * @var bool
     */
    public static $first_grid_done = false;

    /**
     * Number of columns of a grid (3 when unknown).
     *
     * @param array $settings Grid settings.
     * @return int
     */
    public static function get_columns_count( $settings ) {
        foreach ( array('portfoliocolumns', 'columns', 'postcolumns') as $key ) {
            if ( isset( $settings[$key] ) && is_scalar( $settings[$key] ) && preg_match( '/(\\d+)/', (string) $settings[$key], $matches ) ) {
                $columns = absint( $matches[1] );
                if ( $columns >= 1 && $columns <= 12 ) {
                    return $columns;
                }
            }
        }
        return 3;
    }

    /**
     * Attachment based data for a grid item: alt text, intrinsic size,
     * deep link item id and schema description/caption.
     *
     * @param array  $post     Item (post as array or gallery list item).
     * @param array  $settings Grid settings.
     * @param string $widget   Widget type.
     * @param array  $data     Item data built so far.
     * @return array
     */
    public static function get_item_image_data(
        $post,
        $settings,
        $widget,
        $data
    ) {
        $attachment_id = 0;
        $description = '';
        if ( $widget == 'portfolio' || $widget == 'portfolio_elementor' ) {
            $attachment_id = absint( get_post_thumbnail_id( $data['post_id'] ) );
            $item_id = absint( $data['post_id'] );
            if ( !empty( $settings['enable_schema'] ) ) {
                $description = get_post_field( 'post_excerpt', $data['post_id'] );
            }
        } else {
            if ( isset( $post['list_image'] ) ) {
                $attachment_id = Powerfolio_Common_Settings::get_media_attachment_id( $post['list_image'] );
            }
            // Attachment ID for gallery items; position (n1, n2...) when the image is not in the media library.
            $item_id = $attachment_id;
            if ( !$item_id ) {
                $position = ( isset( $post['_elpt_position'] ) ? absint( $post['_elpt_position'] ) : 0 );
                $item_id = 'n' . $position;
            }
            if ( !empty( $data['list_description'] ) && is_string( $data['list_description'] ) ) {
                $description = $data['list_description'];
            }
        }
        $image_data = array(
            'attachment_id'      => $attachment_id,
            'deep_link_item_id'  => Powerfolio_Common_Settings::sanitize_deep_link_id( $item_id ),
            'image_alt'          => '',
            'image_width'        => 0,
            'image_height'       => 0,
            'schema_description' => ( is_string( $description ) ? trim( wp_strip_all_tags( $description ) ) : '' ),
            'schema_caption'     => '',
        );
        if ( $attachment_id ) {
            $alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
            if ( is_string( $alt ) ) {
                $image_data['image_alt'] = trim( wp_strip_all_tags( $alt ) );
            }
            if ( !empty( $settings['lazy_load'] ) ) {
                $src = wp_get_attachment_image_src( $attachment_id, 'full' );
                if ( is_array( $src ) && !empty( $src[1] ) && !empty( $src[2] ) ) {
                    $image_data['image_width'] = absint( $src[1] );
                    $image_data['image_height'] = absint( $src[2] );
                }
            }
            if ( !empty( $settings['enable_schema'] ) ) {
                $caption = wp_get_attachment_caption( $attachment_id );
                if ( is_string( $caption ) ) {
                    $image_data['schema_caption'] = trim( wp_strip_all_tags( $caption ) );
                }
            }
        }
        return $image_data;
    }

    /**
     * Resolve the pagination type for a grid (DOTREX-16).
     *
     * - Pagination off: ''.
     * - Empty/unknown type: 'numbers' (legacy behavior, unchanged).
     * - 'load_more' and 'infinite' are PRO; without PRO the type is ignored and
     *   the grid keeps the legacy behavior.
     *
     * @param array $settings Grid settings.
     * @return string '', 'numbers', 'load_more' or 'infinite'.
     */
    public static function get_pagination_type( $settings ) {
        if ( !isset( $settings['pagination'] ) || $settings['pagination'] != 'true' ) {
            return '';
        }
        // Legacy behavior (and the only one in the Free version): numbered pagination.
        $type = 'numbers';
        return $type;
    }

    /**
     * Whether the grid uses the legacy numbered pagination.
     *
     * @param array $settings Grid settings.
     * @return bool
     */
    public static function uses_numbered_pagination( $settings ) {
        return 'numbers' === self::get_pagination_type( $settings );
    }

    /**
     * Whether the grid uses the load more button or infinite scroll.
     *
     * @param array $settings Grid settings.
     * @return bool
     */
    public static function uses_load_more_pagination( $settings ) {
        return in_array( self::get_pagination_type( $settings ), array('load_more', 'infinite'), true );
    }

    /**
     * Whether the text search box is enabled (PRO).
     *
     * @param array $settings Grid settings.
     * @return bool
     */
    public static function is_search_enabled( $settings ) {
        if ( empty( $settings['show_search'] ) || !Powerfolio_Common_Settings::is_setting_enabled( $settings['show_search'] ) ) {
            return false;
        }
        $search_allowed = false;
        return $search_allowed;
    }

    /**
     * Normalize the load more / infinite scroll / search settings for every
     * widget type (shortcode, Elementor, Gutenberg, Image Gallery).
     *
     * @param array $settings Grid settings.
     * @return array
     */
    public static function normalize_grid_extras_settings( $settings ) {
        // Gutenberg / shortcode alias.
        if ( (!isset( $settings['show_search'] ) || '' === $settings['show_search']) && isset( $settings['showsearch'] ) ) {
            $settings['show_search'] = $settings['showsearch'];
        }
        $settings['pagination_type'] = ( isset( $settings['pagination_type'] ) ? Powerfolio_Common_Settings::sanitize_pagination_type( $settings['pagination_type'] ) : '' );
        $settings['load_more_text'] = ( isset( $settings['load_more_text'] ) ? Powerfolio_Common_Settings::sanitize_plain_text( $settings['load_more_text'] ) : '' );
        $settings['show_search'] = ( isset( $settings['show_search'] ) && Powerfolio_Common_Settings::is_setting_enabled( $settings['show_search'] ) ? 'yes' : '' );
        $settings['search_placeholder'] = ( isset( $settings['search_placeholder'] ) ? Powerfolio_Common_Settings::sanitize_plain_text( $settings['search_placeholder'] ) : '' );
        return $settings;
    }

    /**
     * Items revealed per step for load more / infinite scroll.
     *
     * @param array $settings Grid settings.
     * @return int
     */
    public static function get_load_more_step( $settings ) {
        $step = ( isset( $settings['pagination_postsperpage'] ) && is_numeric( $settings['pagination_postsperpage'] ) ? absint( $settings['pagination_postsperpage'] ) : 0 );
        return ( $step > 0 ? $step : 9 );
    }

    /**
     * Search box markup (rendered outside wp_kses_post, which strips <input>).
     *
     * @param array $settings Grid settings.
     * @return string
     */
    public static function get_search_html( $settings ) {
        $element_id = ( isset( $settings['element_id'] ) ? Powerfolio_Common_Settings::sanitize_element_id( $settings['element_id'] ) : '' );
        $input_id = 'elpt-search-' . (( '' !== $element_id ? $element_id : Powerfolio_Common_Settings::generate_element_id() ));
        $placeholder = ( !empty( $settings['search_placeholder'] ) ? $settings['search_placeholder'] : __( 'Search...', 'portfolio-elementor' ) );
        $output = '<div class="elpt-portfolio-search">';
        $output .= '<label class="elpt-screen-reader-text" for="' . esc_attr( $input_id ) . '">' . esc_html__( 'Search items', 'portfolio-elementor' ) . '</label>';
        $output .= '<input type="search" id="' . esc_attr( $input_id ) . '" class="elpt-portfolio-search-input" placeholder="' . esc_attr( $placeholder ) . '" autocomplete="off" />';
        $output .= '</div>';
        return $output;
    }

    /**
     * "No items found" live region used by the search.
     *
     * @return string
     */
    public static function get_search_no_results_html() {
        return '<div class="elpt-portfolio-no-results" role="status" aria-live="polite" data-message="' . esc_attr__( 'No items found', 'portfolio-elementor' ) . '"></div>';
    }

    /**
     * Load more button (also the fallback for infinite scroll).
     *
     * @param array  $settings        Grid settings.
     * @param string $pagination_type 'load_more' or 'infinite'.
     * @return string
     */
    public static function get_load_more_html( $settings, $pagination_type ) {
        $text = ( !empty( $settings['load_more_text'] ) ? $settings['load_more_text'] : __( 'Load more', 'portfolio-elementor' ) );
        $output = '<div class="elpt-load-more-wrapper" data-pagination-type="' . esc_attr( $pagination_type ) . '">';
        $output .= '<button type="button" class="elpt-load-more-button">' . esc_html( $text ) . '</button>';
        $output .= '</div>';
        return $output;
    }

    /*
     * Get settings for shortcode
     */
    public static function get_shortcode_settings( $settings, $widget ) {
        // Get widget settings
        $settings = self::get_widget_settings( $settings, $widget );
        // Load more / infinite scroll / search (DOTREX-16)
        $settings = self::normalize_grid_extras_settings( $settings );
        $settings['taxonomy'] = explode( ",", $settings['taxonomy'] );
        // Columns
        $settings['portfoliocolumns'] = self::get_columns_css_classes( $settings );
        // Columns Mobile
        $settings['portfoliocolumns_mobile'] = self::get_columns_class_for_mobile( $settings );
        // Margin
        $settings['portfoliomargin'] = self::get_margin_css_class( $settings );
        // Hover: PRO-only styles fall back to 'simple' without the PRO code
        if ( isset( $settings['hover'] ) ) {
            $settings['hover'] = Powerfolio_Common_Settings::get_render_hover_style( $settings['hover'] );
        }
        // Entrance animation (PRO). Whitelisted; empty class when disabled.
        $settings['entrance_class'] = Powerfolio_Common_Settings::get_entrance_animation_class( ( isset( $settings['entrance_animation'] ) ? $settings['entrance_animation'] : 'none' ) );
        // Styles
        $styles = self::get_portfolio_styles( $settings );
        $settings['portfoliostyle'] = $styles['portfoliostyle'];
        if ( !empty( $styles['portfolio_isotope'] ) ) {
            $settings['portfolio_isotope'] = $styles['portfolio_isotope'];
        }
        if ( !empty( $styles['portfoliocolumns'] ) ) {
            $settings['portfoliocolumns'] = $styles['portfoliocolumns'];
        }
        // Lazy load, schema, deep link and image protection
        $settings = self::get_feature_settings( $settings, $widget );
        return $settings;
    }

    /**
     * Grids rendered in the current request (used to build stable deep link ids).
     *
     * @var int
     */
    private static $grid_counter = 0;

    /**
     * Normalize the lazy load / schema / deep link / image protection settings.
     *
     * Accepts the Elementor and Gutenberg names (enable_schema, deep_link,
     * image_protection, image_protection_message) and the shortcode names
     * (schema, deeplink, protect, protect_message). Defaults keep the previous
     * behavior, except lazy load and schema which are on (Free).
     *
     * @param array  $settings Grid settings.
     * @param string $widget   Widget type.
     * @return array Settings with the normalized keys added.
     */
    public static function get_feature_settings( $settings, $widget = 'portfolio' ) {
        // Lazy load (Free, on by default)
        $settings['lazy_load'] = (bool) apply_filters(
            'powerfolio_lazy_load',
            true,
            $settings,
            $widget
        );
        // Schema.org markup (Free, on by default)
        $settings['enable_schema'] = Powerfolio_Common_Settings::is_setting_enabled( Powerfolio_Common_Settings::get_first_setting( $settings, array('enable_schema', 'schema') ), true );
        // PRO features (off by default)
        $deep_link = false;
        $image_protection = false;
        $image_protection_message = '';
        $settings['deep_link'] = $deep_link;
        $settings['image_protection'] = $image_protection;
        $settings['image_protection_message'] = $image_protection_message;
        // Stable grid id for deep links: Elementor widget id when available,
        // otherwise the position of the grid in the page (g1, g2, ...).
        self::$grid_counter++;
        $grid_uid = ( isset( $settings['grid_uid'] ) ? Powerfolio_Common_Settings::sanitize_deep_link_id( $settings['grid_uid'] ) : '' );
        if ( '' === $grid_uid ) {
            $grid_uid = 'g' . self::$grid_counter;
        }
        $settings['grid_uid'] = $grid_uid;
        return $settings;
    }

    /**
     * Attributes added to the grid wrapper for the PRO lightbox features.
     *
     * @param array $settings Normalized settings.
     * @return string HTML attributes (with a leading space) or empty string.
     */
    public static function get_grid_feature_attributes( $settings ) {
        $attributes = '';
        if ( !empty( $settings['deep_link'] ) && !empty( $settings['grid_uid'] ) ) {
            $attributes .= ' data-elpt-deeplink="' . esc_attr( $settings['grid_uid'] ) . '"';
        }
        if ( !empty( $settings['image_protection'] ) ) {
            $attributes .= ' data-elpt-protect="1"';
            if ( !empty( $settings['image_protection_message'] ) ) {
                $attributes .= ' data-elpt-protect-message="' . esc_attr( $settings['image_protection_message'] ) . '"';
            }
        }
        return $attributes;
    }

    /**
     * Build the schema.org ImageGallery data for the rendered items.
     *
     * @param array  $items    List of item data (from get_single_item_data()).
     * @param array  $settings Normalized settings.
     * @param string $widget   Widget type.
     * @return array Schema data (empty when there is nothing to describe).
     */
    public static function get_schema_data( $items, $settings, $widget ) {
        $media = array();
        foreach ( (array) $items as $item ) {
            if ( empty( $item['portfolio_image'] ) || !is_string( $item['portfolio_image'] ) ) {
                continue;
            }
            $name = ( isset( $item['post_title'] ) ? trim( wp_strip_all_tags( (string) $item['post_title'] ) ) : '' );
            $image = array(
                '@type'      => 'ImageObject',
                'contentUrl' => esc_url_raw( $item['portfolio_image'] ),
            );
            if ( '' !== $name ) {
                $image['name'] = $name;
            }
            if ( !empty( $item['schema_description'] ) ) {
                $image['description'] = $item['schema_description'];
            }
            $caption = ( !empty( $item['schema_caption'] ) ? $item['schema_caption'] : $name );
            if ( '' !== $caption ) {
                $image['caption'] = $caption;
            }
            $media[] = $image;
        }
        if ( empty( $media ) ) {
            return array();
        }
        $data = array(
            '@context'        => 'https://schema.org',
            '@type'           => 'ImageGallery',
            'associatedMedia' => $media,
        );
        return apply_filters(
            'powerfolio_schema_data',
            $data,
            $settings,
            $widget
        );
    }

    /**
     * wp_kses_post() for the grid markup, also keeping the img "decoding"
     * attribute (lazy load). Without it WordPress strips decoding="async" and
     * the core content filter adds its own loading/decoding attributes again.
     *
     * @param string $output Grid HTML.
     * @return string
     */
    public static function kses_grid_output( $output ) {
        add_filter(
            'wp_kses_allowed_html',
            array(__CLASS__, 'allow_img_decoding_attribute'),
            10,
            2
        );
        $output = wp_kses_post( $output );
        remove_filter( 'wp_kses_allowed_html', array(__CLASS__, 'allow_img_decoding_attribute'), 10 );
        return $output;
    }

    /**
     * Allow the img "decoding" attribute in the 'post' kses context.
     *
     * @param array  $tags    Allowed tags.
     * @param string $context Context name.
     * @return array
     */
    public static function allow_img_decoding_attribute( $tags, $context = '' ) {
        if ( 'post' === $context && isset( $tags['img'] ) && is_array( $tags['img'] ) ) {
            $tags['img']['decoding'] = true;
        }
        return $tags;
    }

    /**
     * JSON-LD script tag for the grid. Printed outside wp_kses_post() (which
     * would strip the script tag); the JSON is encoded with the HEX flags so
     * no value can close the script element.
     *
     * @param array $data Schema data.
     * @return string
     */
    public static function get_schema_markup( $data ) {
        if ( empty( $data ) || !is_array( $data ) ) {
            return '';
        }
        $json = wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
        if ( !is_string( $json ) || '' === $json ) {
            return '';
        }
        return '<script type="application/ld+json" class="powerfolio-schema">' . $json . '</script>';
    }

    /*
     * Get single item Output
     */
    static function get_single_item_output(
        $post,
        $settings,
        $widget,
        $data = null
    ) {
        // Get data for single item (callers may pass data already built)
        if ( !is_array( $data ) ) {
            $data = self::get_single_item_data( $post, $settings, $widget );
        }
        // Check if this hover style uses the "content-below" layout
        $hover_style = ( isset( $settings['hover'] ) ? $settings['hover'] : '' );
        $is_content_below = Powerfolio_Common_Settings::is_content_below_style( $hover_style );
        $output = '';
        // Add layout class to wrapper for content-below styles
        $wrapper_class = ( $is_content_below ? ' elpt-layout-content-below' : '' );
        $output .= '<div class="portfolio-item-wrapper ' . $data['classes'] . $wrapper_class . '">';
        // Check if additional data attributes for video exist
        $video_data_attr = '';
        if ( isset( $data['link_data']['portfolio_link_data_video'] ) ) {
            $video_data_attr = ' ' . $data['link_data']['portfolio_link_data_video'] . ' ';
        }
        // Sanitize title for lightbox to prevent XSS (SimpleLightbox vulnerability fix)
        $safe_title = wp_strip_all_tags( $data['post_title'] );
        $safe_title = esc_attr( $safe_title );
        // Add hover class if hover image exists
        $hover_class = ( !empty( $data['hover_image'] ) ? ' elpt-has-hover-image' : '' );
        // Background image of the link. In the masonry style the <img> is the
        // visible element, so with lazy load the background is applied by JS
        // after the image loads (an inline background would load every image
        // up front and defeat loading="lazy").
        $background_attr = ' style="background-image: url(' . esc_url( $data['portfolio_image'] ) . ')"';
        if ( !empty( $settings['lazy_load'] ) && self::is_image_visible_style( $settings ) ) {
            $background_attr = ' data-elpt-bg="' . esc_url( $data['portfolio_image'] ) . '"';
        }
        // Deep link item id (PRO)
        $deep_link_attr = self::get_item_deep_link_attribute( $data, $settings );
        $output .= '<a href="' . esc_url( $data['link_data']['link'] ) . '" class="portfolio-item ' . esc_attr( $data['link_data']['class'] ) . $hover_class . '" ' . esc_attr( $data['link_data']['rel'] ) . $background_attr . ' title="' . $safe_title . '" ' . $data['link_data']['target'] . ' ' . $data['link_data']['follow'] . $video_data_attr . $deep_link_attr . '">';
        // Alt: attachment alt text when available, title as fallback
        $safe_alt = ( !empty( $data['image_alt'] ) ? esc_attr( $data['image_alt'] ) : $safe_title );
        $output .= '<img src="' . esc_url( $data['portfolio_image'] ) . '" class="elpt-main-image" title="' . $safe_title . '" alt="' . $safe_alt . '"' . self::get_lazy_image_attributes( $data, $settings ) . '/>';
        // Add hover image if exists (backward compatible)
        if ( !empty( $data['hover_image'] ) ) {
            $output .= '<img src="' . esc_url( $data['hover_image'] ) . '" class="elpt-hover-image" title="' . $safe_title . '" alt="' . $safe_title . '" style="display: none;"/>';
        }
        // For standard layouts: info wrapper is INSIDE the link (overlay effect)
        if ( !$is_content_below ) {
            $output .= self::get_item_info_html( $data, $settings );
        }
        $output .= '</a>';
        // For content-below layouts: info wrapper is OUTSIDE the link (below image)
        if ( $is_content_below ) {
            $output .= self::get_item_info_html( $data, $settings );
        }
        $output .= '</div>';
        return $output;
    }

    /**
     * Whether the grid style shows the <img> itself (instead of the CSS background).
     *
     * @param array $settings Grid settings.
     * @return bool
     */
    public static function is_image_visible_style( $settings ) {
        $style = ( isset( $settings['portfoliostyle'] ) ? (string) $settings['portfoliostyle'] : '' );
        return false !== strpos( $style, 'elpt-portfolio-style-masonry' );
    }

    /**
     * loading/decoding/width/height attributes for a grid <img>.
     *
     * @param array $data     Item data.
     * @param array $settings Grid settings.
     * @return string Attributes with a leading space, or empty when lazy load is off.
     */
    public static function get_lazy_image_attributes( $data, $settings ) {
        if ( empty( $settings['lazy_load'] ) ) {
            return '';
        }
        // The first row of the first grid on the page is usually above the fold
        // (LCP image): load it eagerly.
        $eager = !self::$first_grid_done && !empty( $data['item_position'] ) && $data['item_position'] <= self::get_columns_count( $settings );
        $attributes = ( $eager ? ' decoding="async"' : ' loading="lazy" decoding="async"' );
        if ( !empty( $data['image_width'] ) && !empty( $data['image_height'] ) ) {
            $attributes .= ' width="' . absint( $data['image_width'] ) . '" height="' . absint( $data['image_height'] ) . '"';
        }
        return $attributes;
    }

    /**
     * data-elpt-item-id attribute for deep links (PRO, only when enabled).
     *
     * @param array $data     Item data.
     * @param array $settings Grid settings.
     * @return string
     */
    public static function get_item_deep_link_attribute( $data, $settings ) {
        if ( empty( $settings['deep_link'] ) || empty( $data['deep_link_item_id'] ) ) {
            return '';
        }
        return ' data-elpt-item-id="' . esc_attr( $data['deep_link_item_id'] ) . '"';
    }

    /**
     * Get the HTML for item info (title, description, categories).
     * Extracted to avoid code duplication between standard and content-below layouts.
     *
     * @param array $data Item data
     * @param array $settings Widget settings
     * @return string HTML output
     */
    private static function get_item_info_html( $data, $settings ) {
        $output = '';
        // Check if this is a content-below style (for different icon positioning)
        $hover_style = ( isset( $settings['hover'] ) ? $settings['hover'] : '' );
        $is_content_below = Powerfolio_Common_Settings::is_content_below_style( $hover_style );
        // Render icon HTML if exists
        $icon_html = '';
        if ( isset( $data['item_icon'] ) && !empty( $data['item_icon']['value'] ) ) {
            $icon_html = self::render_item_icon( $data['item_icon'] );
        }
        // For content-below layouts, prepare link wrapper so text/icon are clickable
        // This creates a secondary link with all the same attributes as the image link
        $link_open = '';
        $link_close = '';
        if ( $is_content_below && isset( $data['link_data']['link'] ) && !empty( $data['link_data']['link'] ) ) {
            // Build video data attribute if exists
            $video_attr = '';
            if ( isset( $data['link_data']['portfolio_link_data_video'] ) ) {
                $video_attr = ' ' . $data['link_data']['portfolio_link_data_video'];
            }
            // Build link with all necessary attributes for parity with image link
            // aria-hidden and tabindex=-1 to avoid duplicate link announcements for screen readers
            $link_open = sprintf(
                '<a href="%s" class="elpt-content-below-link %s" %s %s %s%s%s aria-hidden="true" tabindex="-1">',
                esc_url( $data['link_data']['link'] ),
                esc_attr( $data['link_data']['class'] ),
                $data['link_data']['rel'],
                $data['link_data']['target'],
                $data['link_data']['follow'],
                $video_attr,
                self::get_item_deep_link_attribute( $data, $settings )
            );
            $link_close = '</a>';
        }
        // Add modifier class when icon is present for CSS targeting
        $infos_class = ( !empty( $icon_html ) ? 'portfolio-item-infos has-icon' : 'portfolio-item-infos' );
        $output .= '<div class="portfolio-item-infos-wrapper" style="background-color:' . ';"><div class="' . $infos_class . '">';
        // Open link wrapper for content-below (makes text/icon clickable)
        $output .= $link_open;
        // For content-below layouts: icon and text content are siblings for flexbox layout
        if ( $is_content_below && !empty( $icon_html ) ) {
            // Icon wrapper
            $output .= '<div class="portfolio-item-icon-wrapper">' . $icon_html . '</div>';
            // Text content wrapper
            $output .= '<div class="portfolio-item-text-content">';
        } else {
            // For standard layouts: icon above title
            if ( !empty( $icon_html ) ) {
                $output .= '<div class="portfolio-item-icon-wrapper">' . $icon_html . '</div>';
            }
        }
        // Title
        if ( $settings['hide_item_title'] != 'yes' ) {
            $output .= '<div class="portfolio-item-title"><span class="portfolio-item-title-span">' . $data['post_title'] . '</span></div>';
        }
        // Description
        if ( array_key_exists( 'list_description', $data ) && $data['list_description'] != '' ) {
            $output .= '<div class="portfolio-item-desc">' . $data['list_description'] . '</div>';
        }
        // Categories / Tags
        if ( $settings['hide_item_category'] != 'yes' ) {
            $output .= '<div class="portfolio-item-category">';
            foreach ( $data['term_names'] as $term_name ) {
                $output .= '<span class="elpt-portfolio-cat">' . esc_html( $term_name ) . '</span>';
            }
            $output .= '</div>';
        }
        // Close text content wrapper for content-below layouts
        if ( $is_content_below && !empty( $icon_html ) ) {
            $output .= '</div>';
            // Close .portfolio-item-text-content
        }
        // Close link wrapper for content-below
        $output .= $link_close;
        $output .= '</div></div>';
        return $output;
    }

    /**
     * Render an Elementor icon control value.
     *
     * @param array $icon The icon control value array with 'value' and 'library' keys
     * @return string HTML output of the icon
     */
    private static function render_item_icon( $icon ) {
        if ( empty( $icon ) || empty( $icon['value'] ) ) {
            return '';
        }
        // Check if Elementor Icons_Manager is available
        if ( !class_exists( '\\Elementor\\Icons_Manager' ) ) {
            return '';
        }
        // Use output buffering to capture the icon HTML
        ob_start();
        \Elementor\Icons_Manager::render_icon( $icon, [
            'aria-hidden' => 'true',
            'class'       => 'powerfolio-item-icon',
        ] );
        return ob_get_clean();
    }

    /*
     * Create shortcode and returns the output
     */
    public static function get_portfolio_shortcode_output(
        $settings,
        $content = null,
        $shortcode = null,
        $widget = "portfolio"
    ) {
        // enqueue scripts for shortcode
        if ( !is_null( $shortcode ) ) {
            self::enqueue_scripts();
        }
        // Get settings
        $settings = self::get_shortcode_settings( $settings, $widget );
        if ( self::uses_numbered_pagination( $settings ) ) {
            $data_to_send = array(
                'itemsPerPageDefault' => $settings['pagination_postsperpage'],
            );
            $data_to_send = json_encode( $data_to_send );
            wp_add_inline_script( 'elpt-portfoliojs', 'const gridSettings = ' . $data_to_send, 'before' );
        }
        // Get widget items
        $portfolio_items = self::get_items_for_grid( $settings, $widget );
        // Workarounds
        // To-do: Fix missing array keys error
        if ( !array_key_exists( 'zoom_effect', $settings ) ) {
            $settings['zoom_effect'] = '';
        }
        if ( !array_key_exists( 'portfolio_isotope', $settings ) ) {
            $settings['portfolio_isotope'] = '';
        }
        $entrance_class = ( !empty( $settings['entrance_class'] ) ? ' ' . esc_attr( $settings['entrance_class'] ) : '' );
        if ( count( $portfolio_items ) ) {
            $output = '';
            $pagination_type = self::get_pagination_type( $settings );
            $search_enabled = self::is_search_enabled( $settings );
            $wrapper_open = '<div class="elpt-portfolio ' . $settings['element_id'] . '"' . self::get_grid_feature_attributes( $settings ) . '>';
            //Filter
            $output .= self::get_grid_filter( $settings, $widget );
            // Items per page for pagination, delivered as a data attribute so it
            // works in every context (shortcode + Elementor) and per container.
            $pagination_attr = '';
            if ( 'numbers' === $pagination_type && !empty( $settings['pagination_postsperpage'] ) ) {
                $pagination_attr = ' data-items-per-page="' . esc_attr( $settings['pagination_postsperpage'] ) . '"';
            } else {
                if ( 'load_more' === $pagination_type || 'infinite' === $pagination_type ) {
                    $pagination_attr = ' data-pagination-type="' . esc_attr( $pagination_type ) . '" data-items-per-page="' . esc_attr( self::get_load_more_step( $settings ) ) . '"';
                }
            }
            $output .= '<div class="elpt-portfolio-content ' . $settings['portfolio_isotope'] . ' ' . $settings['portfoliostyle'] . ' ' . $settings['zoom_effect'] . ' ' . $settings['hover'] . ' ' . $settings['portfoliocolumns'] . ' ' . $settings['portfoliocolumns_mobile'] . ' ' . $settings['portfoliomargin'] . $entrance_class . '"' . $pagination_attr . '>';
            $schema_items = array();
            $position = 0;
            // One query for all the gallery attachments instead of a few per item.
            if ( 'image_gallery' === $widget ) {
                $attachment_ids = array();
                foreach ( $portfolio_items as $gallery_item ) {
                    $gallery_item = (array) $gallery_item;
                    if ( isset( $gallery_item['list_image']['id'] ) && is_numeric( $gallery_item['list_image']['id'] ) ) {
                        $attachment_ids[] = absint( $gallery_item['list_image']['id'] );
                    }
                }
                $attachment_ids = array_values( array_filter( array_unique( $attachment_ids ) ) );
                if ( $attachment_ids && function_exists( '_prime_post_caches' ) ) {
                    _prime_post_caches( $attachment_ids, false, true );
                }
            }
            foreach ( $portfolio_items as $post ) {
                $post = (array) $post;
                $position++;
                $post['_elpt_position'] = $position;
                $item_data = self::get_single_item_data( $post, $settings, $widget );
                if ( !empty( $settings['enable_schema'] ) ) {
                    $schema_items[] = $item_data;
                }
                $output .= self::get_single_item_output(
                    $post,
                    $settings,
                    $widget,
                    $item_data
                );
            }
            self::$first_grid_done = true;
            $output .= '</div>';
            // Load more button / infinite scroll fallback (DOTREX-16)
            $load_more_output = '';
            if ( 'load_more' === $pagination_type || 'infinite' === $pagination_type ) {
                $load_more_output = self::get_load_more_html( $settings, $pagination_type );
            }
            // Schema.org JSON-LD (added after wp_kses_post, which strips <script>)
            $schema_markup = '';
            // Not in feeds: readers would show the JSON as text.
            if ( !empty( $settings['enable_schema'] ) && !(function_exists( 'is_feed' ) && is_feed()) ) {
                $schema_markup = self::get_schema_markup( self::get_schema_data( $schema_items, $settings, $widget ) );
            }
            if ( !$search_enabled ) {
                // Default path: identical markup to previous versions when the new options are off.
                return self::kses_grid_output( $wrapper_open . $output . $load_more_output . '</div>' ) . $schema_markup;
            }
            // Search enabled: wp_kses_post() strips <input>, so the (escaped) search
            // markup is added outside of it.
            return self::kses_grid_output( $wrapper_open ) . self::get_search_html( $settings ) . self::kses_grid_output( $output ) . self::get_search_no_results_html() . self::kses_grid_output( $load_more_output ) . '</div>' . $schema_markup;
        } else {
            // No portfolio items found - display helpful message
            $empty_message = apply_filters( 'powerfolio_empty_message', __( 'No items found for the selected post type in this portfolio widget.', 'portfolio-elementor' ) );
            $output = '<div class="elpt-portfolio-empty-message" style="padding: 20px; text-align: center; color: #666;">';
            $output .= '<p>' . esc_html( $empty_message ) . '</p>';
            $output .= '</div>';
            return wp_kses_post( $output );
        }
    }

    //Register the shortcode shortcode
    public function register_portfolio_shortcodes() {
        add_shortcode( "powerfolio", array(__CLASS__, 'get_portfolio_shortcode_output') );
        add_shortcode( "elemenfolio", array(__CLASS__, 'get_portfolio_shortcode_output') );
    }

}

// Start Powerfolio_Portfolio
add_action( 'init', function () {
    new Powerfolio_Portfolio();
} );