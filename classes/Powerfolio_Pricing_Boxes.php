<?php
/**
 * Pricing page: what the bundle includes (Llamly Pro + Powerfolio Pro) and social proof,
 * shown above the Freemius pricing table.
 *
 * @package Powerfolio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Powerfolio_Pricing_Boxes' ) ) {

	class Powerfolio_Pricing_Boxes {

		const PAGE = 'elementor_portfolio-pricing';

		/**
		 * Hook into the Freemius pricing template and icon.
		 */
		public static function init() {
			if ( ! function_exists( 'pe_fs' ) || ! is_object( pe_fs() ) || ! method_exists( pe_fs(), 'add_filter' ) ) {
				return;
			}
			// Priority 5: runs before the standalone Pro line (10), which then sits above the boxes.
			pe_fs()->add_filter( 'templates/pricing.php', array( __CLASS__, 'filter_pricing_template' ), 5 );
			pe_fs()->add_filter( 'plugin_icon', array( __CLASS__, 'filter_plugin_icon' ) );
		}

		/**
		 * Local path of the plugin icon used by the Freemius screens.
		 *
		 * @return string
		 */
		public static function filter_plugin_icon() {
			return dirname( __DIR__ ) . '/assets/img/powerfolio-icon-256.png';
		}

		/**
		 * Whether the current request is the pricing page.
		 *
		 * @return bool
		 */
		public static function is_pricing_page() {
			$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return self::PAGE === $page;
		}

		/**
		 * Prepend the boxes to the pricing template output.
		 *
		 * @param string $html Pricing template HTML.
		 * @return string
		 */
		public static function filter_pricing_template( $html ) {
			if ( ! self::is_pricing_page() ) {
				return $html;
			}
			if ( ! function_exists( 'pe_fs' ) || pe_fs()->can_use_premium_code() ) {
				return $html;
			}
			return self::get_html() . $html;
		}

		/**
		 * Reviews shown on the pricing page (from the WordPress.org reviews registered on Freemius product 7226).
		 *
		 * @return array[]
		 */
		public static function get_reviews() {
			return array(
				array(
					'name'  => 'Thais B.',
					'title' => __( 'Best portfolio plugin for Elementor', 'portfolio-elementor' ),
					'text'  => __( 'This is the best portfolio plugin for Elementor I found. It has several nice features for free, and some awesome features on the PRO version.', 'portfolio-elementor' ),
				),
				array(
					'name'  => 'cjgp1',
					'title' => __( 'Good free alternative to Elementor Pro portfolios', 'portfolio-elementor' ),
					'text'  => __( 'I arrived at this plugin because of a tutorial on how to make portfolios for free in Elementor. It worked perfectly. Keep up the good work!', 'portfolio-elementor' ),
				),
			);
		}

		/**
		 * Render a bullet list.
		 *
		 * @param string[] $items Items.
		 * @return string
		 */
		private static function list_html( $items ) {
			$html = '<ul class="pf-pb-list">';
			foreach ( $items as $item ) {
				$html .= '<li><span class="pf-pb-check" aria-hidden="true">&#10003;</span>' . esc_html( $item ) . '</li>';
			}
			return $html . '</ul>';
		}

		/**
		 * Full block HTML.
		 *
		 * @return string
		 */
		public static function get_html() {
			$base       = dirname( __DIR__ ) . '/portfolio-elementor.php';
			$llama_url  = plugins_url( 'assets/img/llamly-hero-llama.png', $base );
			$mascot_url = plugins_url( 'assets/img/powerfolio-mascot.png', $base );

			$llamly_bullets = class_exists( 'Powerfolio_Llamly_Promo' ) ? Powerfolio_Llamly_Promo::get_bullets() : array();
			$pro_features   = class_exists( 'Powerfolio_Common_Settings' ) ? Powerfolio_Common_Settings::get_pro_features( 'elementor' ) : array();

			$html  = '<div class="pf-pb">';
			$html .= '<style>'
				. '#wpbody .pf-pb{max-width:1040px;margin:24px auto 8px;padding:0 16px;color:#1e1e1e;box-sizing:border-box;text-align:left;font-size:13px;line-height:19px}'
				. '#wpbody .pf-pb *{box-sizing:border-box}#wpbody .pf-pb h2,#wpbody .pf-pb h3,#wpbody .pf-pb ul,#wpbody .pf-pb li,#wpbody .pf-pb p,#wpbody .pf-pb blockquote,#wpbody .pf-pb figure{text-align:left;color:#1e1e1e}#wpbody .pf-pb .pf-pb-head h2,#wpbody .pf-pb .pf-pb-head p,#wpbody .pf-pb .pf-pb-rating{text-align:center}#wpbody .pf-pb p,#wpbody .pf-pb blockquote{font-size:inherit}'
				. '#wpbody .pf-pb-head{text-align:center;margin:0 0 20px}#wpbody .pf-pb .pf-pb-box > div{text-align:left}'
				. '#wpbody .pf-pb h2.pf-pb-title{font-size:28px;line-height:34px;font-weight:800;margin:0 0 6px;color:#1e1e1e}'
				. '#wpbody .pf-pb p.pf-pb-sub{font-size:15px;margin:0;color:#50575e}'
				. '#wpbody .pf-pb-grid{display:grid;grid-template-columns:1fr auto 1fr;gap:16px;align-items:stretch}'
				. '#wpbody .pf-pb-plus{align-self:center;width:40px;height:40px;border-radius:50%;background:#1e1e1e;display:flex;align-items:center;justify-content:center}#wpbody .pf-pb-plus svg{display:block;width:16px;height:16px}'
				. '#wpbody .pf-pb-box{background:#fff;border:1px solid #d5d8dc;border-top:4px solid #0132A8;border-radius:6px;padding:20px;display:flex;gap:16px;align-items:flex-start;position:relative}#wpbody .pf-pb-mascot{flex:0 0 auto;width:84px;height:84px;border-radius:50%;overflow:hidden;background:#fde7ef;display:flex;align-items:center;justify-content:center;padding:8px}#wpbody .pf-pb-mascot-llamly{background:#e6ecfb}#wpbody .pf-pb .pf-pb-mascot img{width:100%;height:100%;object-fit:contain}#wpbody .pf-pb img.pf-pb-flip{transform:scaleX(-1)}#wpbody .pf-pb-mascot-pf{padding:0;align-items:flex-end}#wpbody .pf-pb .pf-pb-mascot-pf img{width:82%;height:auto;object-fit:initial}#wpbody .pf-pb p.pf-pb-limited{text-align:center;margin:0 0 10px}#wpbody .pf-pb-limited span{display:inline-block;padding:5px 12px;border-radius:999px;background:#fff3cd;color:#8a5a00;border:1px solid #f0c36d;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}#wpbody #fs_pricing_app .fs-plugin-title-and-logo .fs-plugin-logo{display:none !important}#wpbody .pf-pb p.pf-pb-value{position:absolute;top:16px;right:18px;margin:0;font-size:20px;line-height:22px;font-weight:800;color:#1e1e1e;text-align:right}#wpbody .pf-pb p.pf-pb-value span{display:block;font-size:11px;font-weight:600;color:#646970;letter-spacing:.02em}#wpbody .pf-pb-box h3.pf-pb-name,#wpbody .pf-pb-box p.pf-pb-eyebrow{padding-right:90px}#wpbody .pf-pb-stack{margin:20px 0 0;padding:18px 24px;border:2px dashed #0E9F8B;border-radius:10px;background:#f0fbf9;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}#wpbody .pf-pb p.pf-pb-stack-calc{margin:0;font-size:15px;color:#3c434a}#wpbody .pf-pb-stack-calc strong{color:#1e1e1e}#wpbody .pf-pb-stack-calc s{color:#8c8f94;font-weight:700}#wpbody .pf-pb p.pf-pb-stack-deal{margin:0;font-size:16px;font-weight:600;color:#1e1e1e;display:flex;align-items:center;gap:10px}#wpbody .pf-pb-stack-deal strong{font-size:30px;line-height:32px;font-weight:800;color:#0B8473}#wpbody .pf-pb-stack-deal small{font-size:13px;line-height:16px;font-weight:600;color:#50575e}#wpbody .pf-pb-save{display:inline-block;padding:4px 10px;border-radius:999px;background:#fff3cd;border:1px solid #f0c36d;color:#8a5a00;font-size:12px;font-weight:800;letter-spacing:.04em;text-transform:uppercase}#wpbody .pf-pb p.pf-pb-stack-note{flex-basis:100%;margin:0;font-size:12px;color:#646970}'
				. '#wpbody .pf-pb-box.pf-pb-pf{border-top-color:#ea0e59}'
				. '#wpbody .pf-pb-box img{flex:0 0 auto;display:block;height:auto}'
				. '#wpbody .pf-pb p.pf-pb-eyebrow{font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#0132A8;margin:0 0 4px}'
				. '#wpbody .pf-pb-pf #wpbody .pf-pb p.pf-pb-eyebrow{color:#ea0e59}'
				. '#wpbody .pf-pb h3.pf-pb-name{font-size:20px;line-height:26px;font-weight:800;margin:0 0 4px;color:#1e1e1e}'
				. '#wpbody .pf-pb p.pf-pb-tag{font-size:13px;line-height:19px;margin:0 0 10px;color:#50575e}'
				. '#wpbody .pf-pb ul.pf-pb-list{margin:0;padding:0;list-style:none;font-size:13px;line-height:19px}'
				. '#wpbody .pf-pb ul.pf-pb-list li{position:relative;margin:0 0 6px;padding-left:20px}'
				. '#wpbody .pf-pb-check{position:absolute;left:0;top:0;color:#00a32a;font-weight:700}'
				. '#wpbody .pf-pb-proof{margin:24px 0 0;text-align:center}#wpbody .pf-pb-in-app{margin:32px auto 8px}.pf-pb-social.pf-pb-in-app{margin:40px auto 8px}#wpbody .pf-pb-in-app .powerfolio-pricing-standalone-pro{margin:20px 0 0 !important}'
				. '#wpbody .pf-pb p.pf-pb-rating{font-size:14px;margin:0 0 14px;color:#1e1e1e}'
				. '#wpbody .pf-pb-stars{color:#f0b400;font-size:18px;letter-spacing:2px;vertical-align:-2px;margin-right:6px}'
				. '#wpbody .pf-pb-reviews{display:grid;grid-template-columns:1fr 1fr;gap:16px;text-align:left}'
				. '#wpbody .pf-pb-review{background:#fff;border:1px solid #d5d8dc;border-radius:6px;padding:16px;margin:0}'
				. '#wpbody .pf-pb p.pf-pb-review-title{font-weight:700;font-size:14px;margin:0 0 6px;color:#1e1e1e}'
				. '#wpbody .pf-pb blockquote.pf-pb-review-text{font-size:13px;line-height:20px;margin:0 0 10px;color:#3c434a}'
				. '#wpbody .pf-pb-review-by{display:flex;align-items:center;gap:8px;font-size:12px;color:#50575e}'
				. '#wpbody .pf-pb-avatar{width:28px;height:28px;border-radius:50%;background:#0132A8;color:#fff;font-weight:700;font-size:13px;line-height:28px;text-align:center;text-transform:uppercase}'
				. '@media (max-width:960px){#wpbody .pf-pb-grid{grid-template-columns:1fr}#wpbody .pf-pb-plus{justify-self:center}#wpbody .pf-pb-reviews{grid-template-columns:1fr}}'
				. '#wpbody #fs_pricing_app .fs-section--packages{margin-top:8px}#wpbody #fs_pricing_app ul.fs-packages{gap:20px;background:transparent;border:0;box-shadow:none}#wpbody #fs_pricing_app li.fs-package{background:#fff;border:1px solid #dcdcde !important;border-radius:12px;overflow:hidden;box-shadow:0 6px 20px rgba(16,24,40,.07);transition:transform .15s ease,box-shadow .15s ease}#wpbody #fs_pricing_app li.fs-package:hover{transform:translateY(-3px);box-shadow:0 12px 28px rgba(16,24,40,.12)}#wpbody #fs_pricing_app .fs-plan-title{background:#2c3338 !important;border:0 !important;padding:16px 10px !important;letter-spacing:.06em}#wpbody #fs_pricing_app .fs-plan-title,#wpbody #fs_pricing_app .fs-plan-title strong{color:#fff !important}#wpbody #fs_pricing_app .fs-selected-pricing-amount{color:#1e1e1e}#wpbody #fs_pricing_app .fs-plan-support strong{color:#2c3338}#wpbody #fs_pricing_app .fs-upgrade-button{background:#0E9F8B !important;border:0 !important;color:#fff !important;border-radius:8px !important;font-weight:700;box-shadow:0 6px 16px rgba(14,159,139,.30);transition:background .15s ease,transform .15s ease}#wpbody #fs_pricing_app .fs-upgrade-button{display:inline-flex !important;align-items:center;justify-content:center;gap:8px}#wpbody #fs_pricing_app .fs-upgrade-button::after{content:"";width:16px;height:16px;background:currentColor;-webkit-mask:url(\'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 16 16%22%3E%3Cpath d=%22M2 8h11M9 3.5 13.5 8 9 12.5%22 fill=%22none%22 stroke=%22%23000%22 stroke-width=%222.2%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22/%3E%3C/svg%3E\') center/contain no-repeat;mask:url(\'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 16 16%22%3E%3Cpath d=%22M2 8h11M9 3.5 13.5 8 9 12.5%22 fill=%22none%22 stroke=%22%23000%22 stroke-width=%222.2%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22/%3E%3C/svg%3E\') center/contain no-repeat;transition:transform .15s ease}#wpbody #fs_pricing_app .fs-upgrade-button:hover::after{transform:translateX(3px)}#wpbody #fs_pricing_app .fs-upgrade-button:hover,#wpbody #fs_pricing_app .fs-upgrade-button:focus{background:#0B8473 !important;color:#fff !important;transform:translateY(-1px)}#wpbody #fs_pricing_app .fs-plan-features .fs-icon,#wpbody #fs_pricing_app .fs-plan-features .fs-icon svg{color:#0E9F8B !important}#wpbody #fs_pricing_app .fs-plan-features li{font-size:14px}'
				. '</style>';

			$html .= '<div class="pf-pb-head">';
			$html .= '<p class="pf-pb-limited"><span>&#9201; ' . esc_html__( 'Limited-time offer', 'portfolio-elementor' ) . '</span></p>';
			$html .= '<h2 class="pf-pb-title">' . esc_html__( 'Two Pro plugins for the price of one.', 'portfolio-elementor' ) . '</h2>';
			$html .= '<p class="pf-pb-sub">' . esc_html__( 'Powerfolio Pro and Llamly AI Pro for $59/year. Bought separately, $98.', 'portfolio-elementor' ) . '</p>';
			$html .= '</div>';

			$html .= '<div class="pf-pb-grid">';

			$html .= '<div class="pf-pb-box pf-pb-pf">';
			$html .= '<span class="pf-pb-mascot pf-pb-mascot-pf"><img src="' . esc_url( $mascot_url ) . '" class="pf-pb-flip" alt="" width="86" height="80" /></span>';
			$html .= '<p class="pf-pb-value">$39<span>' . esc_html__( 'sold alone, per year', 'portfolio-elementor' ) . '</span></p>';
			$html .= '<div>';
			$html .= '<p class="pf-pb-eyebrow">' . esc_html__( 'The plugin you already use', 'portfolio-elementor' ) . '</p>';
			$html .= '<h3 class="pf-pb-name">Powerfolio Pro</h3>';
			$html .= '<p class="pf-pb-tag">' . esc_html__( 'The portfolio and gallery features missing from Free.', 'portfolio-elementor' ) . '</p>';
			$html .= self::list_html( $pro_features );
			$html .= '</div></div>';

			$html .= '<div class="pf-pb-plus" aria-hidden="true"><svg viewBox="0 0 16 16"><path d="M8 1v14M1 8h14" stroke="#fff" stroke-width="2.6" stroke-linecap="round"/></svg></div>';

			$html .= '<div class="pf-pb-box pf-pb-llamly">';
			$html .= '<span class="pf-pb-mascot pf-pb-mascot-llamly"><img src="' . esc_url( $llama_url ) . '" alt="" width="64" height="92" /></span>';
			$html .= '<p class="pf-pb-value">$59<span>' . esc_html__( 'sold alone, per year', 'portfolio-elementor' ) . '</span></p>';
			$html .= '<div>';
			$html .= '<p class="pf-pb-eyebrow">' . esc_html__( 'New from the Powerfolio team', 'portfolio-elementor' ) . '</p>';
			$html .= '<h3 class="pf-pb-name">Llamly AI Pro</h3>';
			$html .= '<p class="pf-pb-tag">' . esc_html__( 'Connect Claude, ChatGPT or Cursor to WordPress. Your AI builds pages and whole sites in Elementor.', 'portfolio-elementor' ) . '</p>';
			$html .= self::list_html( $llamly_bullets );
			$html .= '</div></div>';


			$html .= '</div>';

			$html .= '<div class="pf-pb-stack">';
			$html .= '<p class="pf-pb-stack-calc">' . esc_html__( 'Bought separately:', 'portfolio-elementor' ) . ' <strong>Powerfolio Pro $39</strong> + <strong>Llamly AI Pro $59</strong> = <s>$98/year</s></p>';
			$html .= '<p class="pf-pb-stack-deal">' . esc_html__( 'Get both for', 'portfolio-elementor' ) . ' <strong>$4.92</strong><small>/' . esc_html__( 'mo', 'portfolio-elementor' ) . '</small> <span class="pf-pb-save">' . esc_html__( 'Save $39 per year', 'portfolio-elementor' ) . '</span></p>';
			$html .= '<p class="pf-pb-stack-note">' . esc_html__( 'Prices for 1 site, $59 billed yearly. Even cheaper per site on plans with more sites. Powerfolio Pro comes free with the bundle.', 'portfolio-elementor' ) . '</p>';
			$html .= '</div>';

			$html .= '</div>';

			$html .= '<div class="pf-pb pf-pb-social">';
			$html .= '<div class="pf-pb-proof">';
			$html .= '<p class="pf-pb-rating"><span class="pf-pb-stars" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</span>'
				. esc_html__( 'Powerfolio on WordPress.org: rated 4.5/5', 'portfolio-elementor' )
				. ' &middot; '
				. esc_html__( '10,000+ active installations', 'portfolio-elementor' )
				. '</p>';
			$html .= '<div class="pf-pb-reviews">';
			foreach ( self::get_reviews() as $review ) {
				$html .= '<figure class="pf-pb-review">';
				$html .= '<p class="pf-pb-review-title"><span class="pf-pb-stars" aria-hidden="true" style="font-size:14px;">&#9733;&#9733;&#9733;&#9733;&#9733;</span>' . esc_html( $review['title'] ) . '</p>';
				$html .= '<blockquote class="pf-pb-review-text" style="margin:0 0 10px;">&ldquo;' . esc_html( $review['text'] ) . '&rdquo;</blockquote>';
				$html .= '<figcaption class="pf-pb-review-by"><span class="pf-pb-avatar" aria-hidden="true">' . esc_html( mb_substr( $review['name'], 0, 1 ) ) . '</span>'
					. esc_html( $review['name'] ) . ', ' . esc_html__( 'WordPress.org review', 'portfolio-elementor' ) . '</figcaption>';
				$html .= '</figure>';
			}
			$html .= '</div></div>';

			$html .= '</div>';

			// The Freemius table is rendered client-side: move the boxes (and the standalone Pro line)
			// right below its header once it exists. Hidden until moved; shown in place if it never appears.
			$html .= '<script>(function(){'
				. 'var pfTitle=' . wp_json_encode( __( 'Upgrade to Powerfolio Pro + Llamly AI Pro', 'portfolio-elementor' ) ) . ';'
				. 'function fixTitle(){var t=document.querySelector("#fs_pricing_app .fs-plugin-title-and-logo h1 strong")||document.querySelector("#fs_pricing_app .fs-plugin-title-and-logo h1");if(t&&t.textContent!==pfTitle){t.textContent=pfTitle;}}'
				. 'new MutationObserver(fixTitle).observe(document.body,{childList:true,subtree:true,characterData:true});'
				. 'var box=document.querySelector(".pf-pb:not(.pf-pb-social)");var social=document.querySelector(".pf-pb-social");if(!box){return;}'
				. 'box.style.display="none";if(social){social.style.display="none";}'
				. 'function show(){box.style.display="";if(social){social.style.display="";}}'
				. 'function place(){var h=document.querySelector("#fs_pricing_app .fs-app-header");var pk=document.querySelector("#fs_pricing_app .fs-section--packages");if(!h||!pk){return false;}'
				. 'h.parentNode.insertBefore(box,h.nextSibling);'
				. 'var line=document.querySelector(".powerfolio-pricing-standalone-pro");if(line){box.appendChild(line);}'
				. 'if(social){pk.parentNode.insertBefore(social,pk.nextSibling);social.classList.add("pf-pb-in-app");}'
				. 'box.classList.add("pf-pb-in-app");show();return true;}'
				. 'if(place()){return;}'
				. 'var mo=new MutationObserver(function(){if(place()){mo.disconnect();}});'
				. 'mo.observe(document.body,{childList:true,subtree:true});'
				. 'setTimeout(function(){mo.disconnect();show();},10000);'
				. '})();</script>';

			return $html;
		}
	}
}
