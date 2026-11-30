<?php

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

//Activate PRO version
if ( !function_exists( 'elpt_activate' ) ) {
    //Flush rewrite rules after plugin activation
    function elpt_activate()
    {
        // Create an instance of the portfolio class to register CPTs
        $portfolio = new Powerfolio_Portfolio();
        
        // Register the custom post types and taxonomies immediately
        $portfolio->register_portfolio_post_type();
        $portfolio->create_portfolio_taxonomies();
        
        // Add Elementor support for the custom post type
        Powerfolio_Portfolio::add_cpt_support_for_elementor();
        
        // Flush rewrite rules to regenerate permalinks
        flush_rewrite_rules();
        
        // Set flag for future flushes if needed
        if ( !get_option( 'elpt_flush_rewrite_rules_flag' ) ) {
            add_option( 'elpt_flush_rewrite_rules_flag', true );
        }
    }  
}

//Turn text into a slug
if ( !function_exists( 'elpt_get_text_slug' ) ) {
	function elpt_get_text_slug($text) {
		// strip out all whitespace
		$text = preg_replace('/\s+/', '_', $text);
		// convert the string to all lowercase
		$text = strtolower($text);

		return $text;
	}
}
//Pricing page: one-line link to the standalone Powerfolio Pro plan, above the Freemius pricing table.
if ( !function_exists( 'powerfolio_pricing_standalone_pro_line' ) ) {
	function powerfolio_pricing_standalone_pro_line( $html ) {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'elementor_portfolio-pricing' !== $page ) {
			return $html;
		}
		if ( !function_exists( 'pe_fs' ) || pe_fs()->can_use_premium_code() ) {
			return $html;
		}

		$line = '<p class="powerfolio-pricing-standalone-pro" style="text-align:center;font-size:14px;margin:16px 0 0;">'
			. esc_html__( 'Only need Powerfolio Pro?', 'portfolio-elementor' ) . ' '
			. '<a href="' . esc_url( Powerfolio_Common_Settings::get_pro_checkout_url( 'pricing-standalone-pro', false ) ) . '" target="_blank" rel="noopener">'
			. esc_html__( 'Get it for $39/year', 'portfolio-elementor' )
			. '</a></p>';

		return $line . $html;
	}
}
// Freemius removes admin_notices on its own pages, so hook into its pricing template instead.
if ( function_exists( 'pe_fs' ) && is_object( pe_fs() ) && method_exists( pe_fs(), 'add_filter' ) ) {
	pe_fs()->add_filter( 'templates/pricing.php', 'powerfolio_pricing_standalone_pro_line' );
}
