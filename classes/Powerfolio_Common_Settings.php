<?php

// Exit if accessed directly
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Portfolio: Customization Options
 *
 */
class Powerfolio_Common_Settings {
    public function __construct() {
    }

    public static function get_yes_no_options() {
        return [
            'yes' => __( 'Yes', 'portfolio-elementor' ),
            'no'  => __( 'No', 'portfolio-elementor' ),
        ];
    }

    public static function get_column_options() {
        $column_array = array(
            '2' => __( 'Two Columns', 'portfolio-elementor' ),
            '3' => __( 'Three Columns', 'portfolio-elementor' ),
            '4' => __( 'Four Columns', 'portfolio-elementor' ),
            '5' => __( 'Five Columns', 'portfolio-elementor' ),
            '6' => __( 'Six Columns', 'portfolio-elementor' ),
        );
        return $column_array;
    }

    public static function get_column_mobile_options() {
        $column_mobile_array = array(
            'custom' => __( 'Custom (Grid Builder)', 'portfolio-elementor' ),
            '1'      => __( 'One Column', 'portfolio-elementor' ),
            '2'      => __( 'Two Columns', 'portfolio-elementor' ),
            '3'      => __( 'Three Columns', 'portfolio-elementor' ),
        );
        return $column_mobile_array;
    }

    public static function get_grid_options() {
        $grid_options = array(
            'masonry'       => __( 'Masonry', 'portfolio-elementor' ),
            'box'           => __( 'Boxes', 'portfolio-elementor' ),
            'purchasedgrid' => __( 'Customized Grid Service', 'portfolio-elementor' ),
        );
        return $grid_options;
    }

    public static function get_hover_options() {
        $grid_options = array();
        $grid_options = array(
            'simple'  => __( 'Style 0: Simple', 'portfolio-elementor' ),
            'hover1'  => __( 'Style 1: From Bottom', 'portfolio-elementor' ),
            'hover2'  => __( 'Style 2: From Top', 'portfolio-elementor' ),
            'hover16' => __( 'Style 16: Content Visible 2', 'portfolio-elementor' ),
            'hover17' => __( 'Style 17: Content Visible 1', 'portfolio-elementor' ),
        );
        return $grid_options;
    }

    public static function get_lightbox_options( $source = '' ) {
        $options = array(
            'image'   => __( 'Image (with the Powerfolio lightbox)', 'portfolio-elementor' ),
            'project' => __( 'Project Details Page', 'portfolio-elementor' ),
        );
        if ( $source == 'elementor' ) {
            $options['image_elementor'] = __( 'Image (with Elementor default lightbox)', 'portfolio-elementor' );
        }
        return $options;
    }

    public static function get_post_types( $args = array() ) {
        if ( empty( $args ) ) {
            $args = array(
                'public' => true,
            );
        }
        return get_post_types( $args );
    }

    public static function get_portfolio_taxonomy_terms() {
        $terms = get_terms( array(
            'taxonomy'   => 'elemenfoliocategory',
            'fields'     => 'id=>name',
            'hide_empty' => false,
        ) );
        return $terms;
    }

    public static function generate_element_id( $key = 'elpt_powerfolio' ) {
        return $key . '_' . wp_rand( 0, 99999 );
    }

    /**
     * Pro feature list shared by the upgrade box and the pricing page.
     *
     * @param string $source Where the list is shown ('elementor' adds the Grid Builder).
     * @return string[]
     */
    public static function get_pro_features( $source = '' ) {
        return array(
            __( '12 ready-made grid templates and 15 full portfolio pages', 'portfolio-elementor' ),
            __( 'Infinite scroll, numbered pagination and search', 'portfolio-elementor' ),
            __( 'More hover effects and entrance animations', 'portfolio-elementor' ),
            ( 'elementor' === $source ? __( 'Build your own layouts with Grid Builder and Special Grids', 'portfolio-elementor' ) : __( 'Build your own layouts with Special Grids', 'portfolio-elementor' ) ),
            __( 'Image protection', 'portfolio-elementor' )
        );
    }

    public static function get_upgrade_message( $source = '' ) {
        $raw = '';
        $raw .= '<div style="border: 1px solid #d5d8dc; padding: 10px; background: #eee; border-radius: 6px; color: #1e1e1e;">';
        $mascot_url = plugins_url( 'assets/img/powerfolio-mascot.png', dirname( __DIR__ ) . '/portfolio-elementor.php' );
        $raw .= '<div style="display: flex; align-items: flex-end; justify-content: space-between; gap: 8px; margin: -4px 0 12px; border-bottom: 1px solid #d5d8dc;">';
        $raw .= '<h3 style="font-weight: bold; font-size: 22px; line-height: 26px; margin: 0 0 12px; text-transform: uppercase; color: #1e1e1e;">' . __( 'ENABLE ALL FEATURES', 'portfolio-elementor' ) . '</h3>';
        $raw .= '<img class="powerfolio-upgrade-mascot" src="' . esc_url( $mascot_url ) . '" alt="" width="86" height="80" style="flex: 0 0 auto; display: block; width: 86px; height: 80px;" />';
        $raw .= '</div>';
        $raw .= '<p style="margin-bottom: 10px; font-size: 12px; line-height: 22px; color: #1e1e1e;">' . __( 'Upgrade your plugin to PRO version and unlock all features!', 'portfolio-elementor' ) . '</p>';
        $arrow_svg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex:0 0 auto;"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
        $raw .= '<a href="' . pe_fs()->get_upgrade_url() . '" style="background: #ea0e59; color: #fff; font-weight: bold; padding: 5px 10px; border-radius: 3px; display: inline-flex; align-items: center; gap: 6px; font-size: 14px; text-transform: uppercase; text-decoration: none;">' . __( 'Click here to Upgrade', 'portfolio-elementor' ) . $arrow_svg . '</a>';
        $features = self::get_pro_features( $source );
        $raw .= '<ul style="margin: 10px 0 0; padding: 0; list-style: none; font-size: 12px; line-height: 18px; color: #1e1e1e;">';
        foreach ( $features as $feature ) {
            $raw .= '<li style="position: relative; margin: 0 0 4px; padding-left: 16px;"><span aria-hidden="true" style="position: absolute; left: 0; top: 0; color: #00a32a; font-weight: bold;">&#10003;</span>' . esc_html( $feature ) . '</li>';
        }
        $raw .= '<li style="margin: 0; padding-left: 16px; font-style: italic;">' . esc_html__( 'and much more!', 'portfolio-elementor' ) . '</li>';
        $raw .= '</ul>';
        $raw .= '<hr style="margin: 12px 0 0; border: 0; border-top: 1px solid #d5d8dc;">';
        $raw .= self::get_llamly_upgrade_line( $source );
        $raw .= '</div>';
        return $raw;
    }

    /**
     * Llamly Pro URL with the cross-sell UTM parameters.
     *
     * @param string $utm_content Surface that shows the link (e.g. panel-card, elementor-widget).
     * @return string
     */
    public static function get_llamly_pro_url( $utm_content ) {
        return 'https://llamly.com/?utm_source=powerfolio&utm_medium=plugin&utm_campaign=crosssell&utm_content=' . rawurlencode( (string) $utm_content );
    }

    /**
     * Attachment ID of an Elementor/Gutenberg media field, only when it really
     * is the image of the field URL (a copied or replaced item can keep the ID
     * of another attachment). 0 when unknown or when it does not match.
     *
     * @param mixed $media Media field array (id, url).
     * @return int
     */
    public static function get_media_attachment_id( $media ) {
        if ( !is_array( $media ) || !isset( $media['id'] ) || !is_numeric( $media['id'] ) ) {
            return 0;
        }
        $attachment_id = absint( $media['id'] );
        if ( !$attachment_id ) {
            return 0;
        }
        // No URL saved: nothing to compare with, keep the ID (previous behavior).
        if ( empty( $media['url'] ) || !is_string( $media['url'] ) ) {
            return $attachment_id;
        }
        $attachment_url = wp_get_attachment_url( $attachment_id );
        if ( !is_string( $attachment_url ) || '' === $attachment_url ) {
            return 0;
        }
        return ( self::get_media_file_key( $attachment_url ) === self::get_media_file_key( $media['url'] ) ? $attachment_id : 0 );
    }

    /**
     * File name of an upload URL without the size suffix (-300x200) and
     * without -scaled, so the full, scaled and resized URLs of the same image
     * match even behind a CDN or after a domain change.
     *
     * @param string $url Image URL.
     * @return string
     */
    public static function get_media_file_key( $url ) {
        $path = wp_parse_url( $url, PHP_URL_PATH );
        $name = strtolower( wp_basename( ( is_string( $path ) ? $path : (string) $url ) ) );
        return (string) preg_replace( '/(-\\d+x\\d+|-scaled)+(\\.[a-z0-9]+)$/', '$2', $name );
    }

    /**
     * UTM query args for links that leave the plugin.
     *
     * @param string $campaign    'upgrade', 'review' or 'crosssell'.
     * @param string $utm_content Position of the link (eg 'elementor-portfolio-grid').
     * @return array
     */
    public static function get_utm_args( $campaign, $utm_content ) {
        return array(
            'utm_source'   => 'powerfolio',
            'utm_medium'   => 'plugin',
            'utm_campaign' => rawurlencode( (string) $campaign ),
            'utm_content'  => rawurlencode( (string) $utm_content ),
        );
    }

    /**
     * Freemius checkout URL of the Powerfolio Pro plan, with UTM.
     *
     * Not for the pe_fs()->get_upgrade_url() buttons, which open the pricing
     * page inside wp-admin.
     *
     * @param string $utm_content Position of the link.
     * @param bool   $dialog      true: checkout in dialog mode (legacy widget links).
     * @return string
     */
    public static function get_pro_checkout_url( $utm_content, $dialog = true ) {
        $base = ( $dialog ? 'https://checkout.freemius.com/mode/dialog/plugin/7226/plan/12571/' : 'https://checkout.freemius.com/plugin/7226/plan/12571/' );
        return add_query_arg( self::get_utm_args( 'upgrade', $utm_content ), $base );
    }

    /**
     * WordPress.org review form of PowerFolio, with UTM.
     *
     * @param string $utm_content Position of the link.
     * @return string
     */
    public static function get_review_url( $utm_content ) {
        return add_query_arg( self::get_utm_args( 'review', $utm_content ), 'https://wordpress.org/support/plugin/portfolio-elementor/reviews/' ) . '#new-post';
    }

    /**
     * Discreet Llamly Pro line shown inside the ENABLE ALL FEATURES box.
     *
     * @param string $source 'elementor', 'shortcode' or '' (Gutenberg).
     * @return string
     */
    public static function get_llamly_upgrade_line( $source = '' ) {
        if ( 'elementor' === $source ) {
            $question = __( 'Want to build entire Elementor pages by just asking AI?', 'portfolio-elementor' );
            $utm_content = 'elementor-widget';
        } else {
            $question = __( 'Want to build entire pages by just asking AI?', 'portfolio-elementor' );
            $utm_content = ( 'shortcode' === $source ? 'shortcode-generator' : 'gutenberg-block' );
        }
        return '<p class="powerfolio-llamly-upgrade-line" style="margin: 12px 0 0; font-size: 12px; line-height: 18px; color: #1e1e1e;">' . esc_html( $question ) . '</p>' . '<p style="margin: 8px 0 0;"><a class="powerfolio-llamly-upgrade-button" href="' . esc_url( self::get_llamly_pro_url( $utm_content ) ) . '" target="_blank" rel="noopener" style="display: inline-block; padding: 3px 10px; font-size: 12px; line-height: 18px; color: #fff; background: #0132A8; border: 1px solid #0132A8; border-radius: 3px; text-decoration: none;">' . esc_html__( 'Check Llamly AI Pro', 'portfolio-elementor' ) . '</a></p>';
    }

    /**
     * Get hover styles that use "content-below" layout structure.
     * These styles render the info wrapper OUTSIDE the link element,
     * allowing the description to appear below the image without overlay.
     *
     * @return array List of hover style keys that use content-below layout
     */
    public static function get_content_below_hover_styles() {
        return array('hover22');
    }

    /**
     * Check if a hover style uses the content-below layout structure.
     *
     * @param string $hover_style The hover style key (e.g., 'hover22', 'simple')
     * @return bool True if the style uses content-below layout
     */
    public static function is_content_below_style( $hover_style ) {
        return in_array( $hover_style, self::get_content_below_hover_styles(), true );
    }

    /**
     * Hover styles added in 3.3 that are only rendered for PRO users.
     * Older hover styles keep their historic (ungated) render behavior.
     *
     * @return array List of hover style keys.
     */
    public static function get_pro_only_hover_styles() {
        return array('hover23', 'hover24', 'hover25');
    }

    /**
     * Returns the hover style that should be rendered.
     * PRO-only hover styles fall back to 'simple' when the PRO code is not available.
     *
     * @param string    $hover  Hover style key.
     * @param bool|null $is_pro Force the PRO state (tests). Null = detect with Freemius.
     * @return string
     */
    public static function get_render_hover_style( $hover, $is_pro = null ) {
        if ( !is_string( $hover ) || !in_array( $hover, self::get_pro_only_hover_styles(), true ) ) {
            return $hover;
        }
        if ( null === $is_pro ) {
            $is_pro = false;
        }
        return ( $is_pro ? $hover : 'simple' );
    }

    /**
     * Allowed values for the entrance animation setting.
     *
     * @return array
     */
    public static function get_entrance_animation_values() {
        return array(
            'none',
            'fade',
            'fade_up',
            'zoom'
        );
    }

    /**
     * Labels for the entrance animation setting (Elementor / Gutenberg controls).
     *
     * @return array
     */
    public static function get_entrance_animation_options() {
        return array(
            'none'    => __( 'None', 'portfolio-elementor' ),
            'fade'    => __( 'Fade', 'portfolio-elementor' ),
            'fade_up' => __( 'Fade Up', 'portfolio-elementor' ),
            'zoom'    => __( 'Zoom', 'portfolio-elementor' ),
        );
    }

    /**
     * Sanitizes the entrance animation value (whitelist). Non-PRO always returns 'none'.
     *
     * @param mixed     $value  Raw value.
     * @param bool|null $is_pro Force the PRO state (tests). Null = detect with Freemius.
     * @return string
     */
    public static function sanitize_entrance_animation( $value, $is_pro = null ) {
        if ( !is_string( $value ) || '' === $value || 'none' === $value ) {
            return 'none';
        }
        if ( null === $is_pro ) {
            $is_pro = false;
        }
        if ( !$is_pro ) {
            return 'none';
        }
        $value = strtolower( trim( $value ) );
        return ( in_array( $value, self::get_entrance_animation_values(), true ) ? $value : 'none' );
    }

    /**
     * CSS classes for the grid container that enable the entrance animation.
     *
     * @param mixed     $value  Raw value.
     * @param bool|null $is_pro Force the PRO state (tests). Null = detect with Freemius.
     * @return string Empty string when disabled.
     */
    public static function get_entrance_animation_class( $value, $is_pro = null ) {
        $value = self::sanitize_entrance_animation( $value, $is_pro );
        if ( 'none' === $value ) {
            return '';
        }
        return 'elpt-entrance elpt-entrance-' . str_replace( '_', '-', $value );
    }

    /*
     * get_image_url_for_gallery
     */
    public static function get_image_url( $img_identifier, $img_size = "" ) {
        $image_url = '';
        // Check if $img_identifier is an image ID
        if ( is_numeric( $img_identifier ) ) {
            $image_url = wp_get_attachment_url( $img_identifier );
        } else {
            if ( filter_var( $img_identifier, FILTER_VALIDATE_URL ) ) {
                $image_url = $img_identifier;
            }
        }
        // Apply filter to the image URL if needed
        return apply_filters(
            'powerfolio_filter_image_url',
            $image_url,
            $img_identifier,
            $img_size
        );
    }

    /**
     * Sanitize a CSS color value.
     * Accepts hex colors (3, 4, 6, or 8 digits), rgb(), rgba(), hsl(), hsla(), 
     * CSS named colors, and special values like 'transparent' and 'inherit'.
     *
     * @param string $color The color value to sanitize.
     * @param string $default Default value if sanitization fails.
     * @return string Sanitized color or default value.
     */
    public static function sanitize_css_color( $color, $default = '' ) {
        if ( empty( $color ) || !is_string( $color ) ) {
            return $default;
        }
        $color = trim( $color );
        // Check for hex color (3, 4, 6, or 8 digits)
        if ( preg_match( '/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{4}|[A-Fa-f0-9]{6}|[A-Fa-f0-9]{8})$/', $color ) ) {
            return $color;
        }
        // Check for rgb() or rgba() - allow integers 0-255 and percentages
        if ( preg_match( '/^rgba?\\(\\s*(\\d{1,3}%?\\s*,\\s*){2}\\d{1,3}%?\\s*(,\\s*(0|1|0?\\.\\d+))?\\s*\\)$/i', $color ) ) {
            return $color;
        }
        // Check for hsl() or hsla()
        if ( preg_match( '/^hsla?\\(\\s*\\d{1,3}\\s*,\\s*\\d{1,3}%\\s*,\\s*\\d{1,3}%\\s*(,\\s*(0|1|0?\\.\\d+))?\\s*\\)$/i', $color ) ) {
            return $color;
        }
        // CSS named colors allowlist (common colors)
        $named_colors = array(
            'transparent',
            'inherit',
            'initial',
            'unset',
            'currentcolor',
            'aliceblue',
            'antiquewhite',
            'aqua',
            'aquamarine',
            'azure',
            'beige',
            'bisque',
            'black',
            'blanchedalmond',
            'blue',
            'blueviolet',
            'brown',
            'burlywood',
            'cadetblue',
            'chartreuse',
            'chocolate',
            'coral',
            'cornflowerblue',
            'cornsilk',
            'crimson',
            'cyan',
            'darkblue',
            'darkcyan',
            'darkgoldenrod',
            'darkgray',
            'darkgrey',
            'darkgreen',
            'darkkhaki',
            'darkmagenta',
            'darkolivegreen',
            'darkorange',
            'darkorchid',
            'darkred',
            'darksalmon',
            'darkseagreen',
            'darkslateblue',
            'darkslategray',
            'darkslategrey',
            'darkturquoise',
            'darkviolet',
            'deeppink',
            'deepskyblue',
            'dimgray',
            'dimgrey',
            'dodgerblue',
            'firebrick',
            'floralwhite',
            'forestgreen',
            'fuchsia',
            'gainsboro',
            'ghostwhite',
            'gold',
            'goldenrod',
            'gray',
            'grey',
            'green',
            'greenyellow',
            'honeydew',
            'hotpink',
            'indianred',
            'indigo',
            'ivory',
            'khaki',
            'lavender',
            'lavenderblush',
            'lawngreen',
            'lemonchiffon',
            'lightblue',
            'lightcoral',
            'lightcyan',
            'lightgoldenrodyellow',
            'lightgray',
            'lightgrey',
            'lightgreen',
            'lightpink',
            'lightsalmon',
            'lightseagreen',
            'lightskyblue',
            'lightslategray',
            'lightslategrey',
            'lightsteelblue',
            'lightyellow',
            'lime',
            'limegreen',
            'linen',
            'magenta',
            'maroon',
            'mediumaquamarine',
            'mediumblue',
            'mediumorchid',
            'mediumpurple',
            'mediumseagreen',
            'mediumslateblue',
            'mediumspringgreen',
            'mediumturquoise',
            'mediumvioletred',
            'midnightblue',
            'mintcream',
            'mistyrose',
            'moccasin',
            'navajowhite',
            'navy',
            'oldlace',
            'olive',
            'olivedrab',
            'orange',
            'orangered',
            'orchid',
            'palegoldenrod',
            'palegreen',
            'paleturquoise',
            'palevioletred',
            'papayawhip',
            'peachpuff',
            'peru',
            'pink',
            'plum',
            'powderblue',
            'purple',
            'rebeccapurple',
            'red',
            'rosybrown',
            'royalblue',
            'saddlebrown',
            'salmon',
            'sandybrown',
            'seagreen',
            'seashell',
            'sienna',
            'silver',
            'skyblue',
            'slateblue',
            'slategray',
            'slategrey',
            'snow',
            'springgreen',
            'steelblue',
            'tan',
            'teal',
            'thistle',
            'tomato',
            'turquoise',
            'violet',
            'wheat',
            'white',
            'whitesmoke',
            'yellow',
            'yellowgreen'
        );
        if ( in_array( strtolower( $color ), $named_colors, true ) ) {
            return strtolower( $color );
        }
        return $default;
    }

    /**
     * Sanitize CSS text-transform property value.
     *
     * @param string $value The text-transform value to sanitize.
     * @param string $default Default value if sanitization fails.
     * @return string Sanitized value or default.
     */
    public static function sanitize_css_text_transform( $value, $default = '' ) {
        if ( empty( $value ) || !is_string( $value ) ) {
            return $default;
        }
        $allowed = array(
            'none',
            'capitalize',
            'uppercase',
            'lowercase',
            'full-width',
            'full-size-kana',
            'inherit',
            'initial',
            'revert',
            'revert-layer',
            'unset'
        );
        $value = strtolower( trim( $value ) );
        if ( in_array( $value, $allowed, true ) ) {
            return $value;
        }
        return $default;
    }

    /**
     * Sanitize CSS text-align property value.
     *
     * @param string $value The text-align value to sanitize.
     * @param string $default Default value if sanitization fails.
     * @return string Sanitized value or default.
     */
    public static function sanitize_css_text_align( $value, $default = '' ) {
        if ( empty( $value ) || !is_string( $value ) ) {
            return $default;
        }
        $allowed = array(
            'left',
            'right',
            'center',
            'justify',
            'start',
            'end',
            'inherit',
            'initial',
            'revert',
            'revert-layer',
            'unset'
        );
        $value = strtolower( trim( $value ) );
        if ( in_array( $value, $allowed, true ) ) {
            return $value;
        }
        return $default;
    }

    /**
     * Sanitize an element ID or CSS class name.
     * Only allows alphanumeric characters, underscores, and hyphens.
     *
     * @param string $id The element ID to sanitize.
     * @param string $default Default value if sanitization fails.
     * @return string Sanitized ID or default.
     */
    public static function sanitize_element_id( $id, $default = '' ) {
        if ( empty( $id ) || !is_string( $id ) ) {
            return $default;
        }
        // Only allow alphanumeric, underscore, and hyphen
        $sanitized = preg_replace( '/[^a-zA-Z0-9_-]/', '', $id );
        // Must start with a letter or underscore (valid CSS identifier)
        if ( empty( $sanitized ) || !preg_match( '/^[a-zA-Z_]/', $sanitized ) ) {
            return $default;
        }
        return $sanitized;
    }

    /**
     * Sanitize a numeric value for CSS (integers only).
     * Returns the integer value or default if not numeric.
     *
     * @param mixed $value The value to sanitize.
     * @param int $default Default value if sanitization fails.
     * @param int $min Minimum allowed value (optional).
     * @param int $max Maximum allowed value (optional).
     * @return int Sanitized integer value.
     */
    public static function sanitize_css_number(
        $value,
        $default = 0,
        $min = null,
        $max = null
    ) {
        if ( !is_numeric( $value ) ) {
            return $default;
        }
        $number = intval( $value );
        if ( $min !== null && $number < $min ) {
            return $default;
        }
        if ( $max !== null && $number > $max ) {
            return $default;
        }
        return $number;
    }

    /**
     * Pagination types available in the editors (Elementor / Gutenberg).
     *
     * Free: none (the control is shown as a locked PRO notice).
     * PRO: numbers (legacy default), load_more and infinite.
     *
     * @return array value => label
     */
    public static function get_pagination_type_options() {
        $options = array();
        return $options;
    }

    /**
     * Compact "locked PRO feature" notice for the editors (Elementor RAW_HTML / Gutenberg RawHTML).
     *
     * @param string $feature Feature name (already translated).
     * @return string
     */
    public static function get_pro_feature_notice( $feature ) {
        $raw = '<div class="elpt-pro-feature-notice" style="border: 1px solid #d5d8dc; padding: 8px 10px; background: #eee; border-radius: 6px; color: #1e1e1e; font-size: 12px; line-height: 20px;">';
        $raw .= '<strong style="color: #1e1e1e;">&#128274; ' . esc_html( $feature ) . '</strong><br>';
        $raw .= esc_html__( 'Available in the PRO version.', 'portfolio-elementor' ) . ' ';
        $raw .= '<a href="' . esc_url( pe_fs()->get_upgrade_url() ) . '" style="color: #ea0e59; font-weight: bold;">' . esc_html__( 'Upgrade', 'portfolio-elementor' ) . '</a>';
        $raw .= '</div>';
        return $raw;
    }

    /**
     * Whitelist a pagination type value.
     *
     * @param mixed $value Raw value.
     * @return string 'numbers', 'load_more', 'infinite' or '' when invalid/empty.
     */
    public static function sanitize_pagination_type( $value ) {
        if ( !is_string( $value ) ) {
            return '';
        }
        $value = strtolower( trim( $value ) );
        return ( in_array( $value, array('numbers', 'load_more', 'infinite'), true ) ? $value : '' );
    }

    /**
     * Sanitize a short plain-text setting (button label, placeholder).
     * Output must still be escaped where it is printed.
     *
     * @param mixed $value Raw value.
     * @return string
     */
    public static function sanitize_plain_text( $value ) {
        if ( !is_scalar( $value ) ) {
            return '';
        }
        $value = (string) $value;
        if ( function_exists( 'sanitize_text_field' ) ) {
            return sanitize_text_field( $value );
        }
        return trim( wp_strip_all_tags( $value ) );
    }

    /**
     * Read a yes/no style setting coming from Elementor (switcher: 'yes' / ''),
     * Gutenberg (boolean) or a shortcode attribute ('yes', 'no', 'true', 'false', '1', '0').
     *
     * A missing value (null) falls back to $default. Anything that is not an
     * explicit "on" value is treated as off (whitelist).
     *
     * @param mixed $value   Raw setting value.
     * @param bool  $default Value used when the setting is missing.
     * @return bool
     */
    public static function is_setting_enabled( $value, $default = false ) {
        if ( null === $value ) {
            return (bool) $default;
        }
        if ( is_bool( $value ) ) {
            return $value;
        }
        if ( is_int( $value ) ) {
            return 1 === $value;
        }
        if ( !is_string( $value ) ) {
            return false;
        }
        return in_array( strtolower( trim( $value ) ), array(
            'yes',
            'true',
            '1',
            'on'
        ), true );
    }

    /**
     * Return the first setting that exists among several aliases
     * (e.g. Elementor/Gutenberg 'deep_link' and shortcode 'deeplink').
     *
     * @param array $settings Settings array.
     * @param array $keys     Keys to look for, in order of priority.
     * @return mixed|null Value or null when none of the keys exist.
     */
    public static function get_first_setting( $settings, $keys ) {
        if ( !is_array( $settings ) ) {
            return null;
        }
        foreach ( (array) $keys as $key ) {
            if ( array_key_exists( $key, $settings ) && null !== $settings[$key] ) {
                return $settings[$key];
            }
        }
        return null;
    }

    /**
     * loading/decoding attributes for grid images outside the main portfolio
     * grid (post grid, product grid). No width/height there: those images use
     * the theme thumbnail size and are hidden by CSS in the built-in styles.
     * Can be turned off with the 'powerfolio_lazy_load' filter.
     *
     * @param array  $settings Widget settings (passed to the filter).
     * @param string $context  Widget type (passed to the filter).
     * @return string Attributes with a leading space, or empty string.
     */
    public static function get_basic_lazy_image_attributes( $settings = array(), $context = '' ) {
        if ( !apply_filters(
            'powerfolio_lazy_load',
            true,
            $settings,
            $context
        ) ) {
            return '';
        }
        return ' loading="lazy" decoding="async"';
    }

    /**
     * Register the "SEO & Lightbox" controls section (schema, deep link,
     * image protection) in a Powerfolio Elementor widget.
     *
     * @param \Elementor\Widget_Base $widget Widget instance.
     */
    public static function register_elementor_seo_lightbox_controls( $widget ) {
        $widget->start_controls_section( 'section_seo_lightbox', [
            'label' => __( 'SEO & Lightbox', 'portfolio-elementor' ),
            'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
        ] );
        $widget->add_control( 'enable_schema', [
            'label'        => __( 'Schema.org markup (SEO)', 'portfolio-elementor' ),
            'description'  => __( 'Adds ImageGallery structured data (JSON-LD) for the images of this grid.', 'portfolio-elementor' ),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'label_on'     => __( 'On', 'portfolio-elementor' ),
            'label_off'    => __( 'Off', 'portfolio-elementor' ),
            'return_value' => 'yes',
            'default'      => 'yes',
        ] );
        $widget->add_control( 'upgrade_note_seo_lightbox', [
            'label' => '',
            'type'  => \Elementor\Controls_Manager::RAW_HTML,
            'raw'   => self::get_upgrade_message( 'elementor' ),
        ] );
        $widget->end_controls_section();
    }

    /**
     * Sanitize the grid identifier used in deep link hashes (#pf-<grid>-<item>).
     * Only letters and digits are kept so the hash is easy to parse in JS.
     *
     * @param mixed $value Raw grid id.
     * @return string Sanitized id (may be empty).
     */
    public static function sanitize_deep_link_id( $value ) {
        if ( !is_scalar( $value ) ) {
            return '';
        }
        return substr( preg_replace( '/[^A-Za-z0-9]/', '', (string) $value ), 0, 40 );
    }

}
