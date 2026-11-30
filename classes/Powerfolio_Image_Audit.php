<?php

/**
 * Image Audit (PRO): lists the images used by PowerFolio that have no alt text
 * and lets the admin fill the alt text inline. In the free version the menu item
 * shows an upgrade notice and no image is listed.
 *
 * Scope: featured images of the portfolio post type. Image Gallery widget
 * images are not listed (their IDs live inside the Elementor data).
 *
 * @package PowerFolio
 */
// Exit if accessed directly
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
if ( !class_exists( 'Powerfolio_Image_Audit' ) ) {
    class Powerfolio_Image_Audit {
        const PAGE_SLUG = 'powerfolio-image-audit';

        const AJAX_ACTION = 'powerfolio_image_audit_save_alt';

        const NONCE = 'powerfolio_image_audit';

        const PER_PAGE = 50;

        /**
         * Admin page hook suffix.
         *
         * @var string
         */
        private static $page_hook = '';

        /**
         * PRO check. Keeps the literal Freemius pattern so the PRO block is
         * stripped from the free build.
         *
         * @return bool
         */
        public static function is_pro() {
            $is_pro = false;
            return $is_pro;
        }

        public static function init() {
            add_action( 'admin_menu', array(__CLASS__, 'register_page'), 20 );
            add_action( 'admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets') );
            add_action( 'wp_ajax_' . self::AJAX_ACTION, array(__CLASS__, 'ajax_save_alt') );
            // Logged-out requests get an explicit 403 JSON instead of the core "0" response.
            add_action( 'wp_ajax_nopriv_' . self::AJAX_ACTION, array(__CLASS__, 'ajax_deny') );
        }

        /**
         * Submenu under the PowerFolio menu (slug from includes/panel.php).
         */
        public static function register_page() {
            self::$page_hook = add_submenu_page(
                'elementor_portfolio',
                __( 'Image Audit', 'portfolio-elementor' ),
                __( 'Image Audit', 'portfolio-elementor' ),
                'manage_options',
                self::PAGE_SLUG,
                array(__CLASS__, 'render_page')
            );
        }

        public static function enqueue_assets( $hook ) {
            if ( empty( self::$page_hook ) || $hook !== self::$page_hook || !self::is_pro() ) {
                return;
            }
            wp_enqueue_script(
                'powerfolio-image-audit',
                plugin_dir_url( __DIR__ ) . 'assets/js/powerfolio-image-audit.js',
                array(),
                '3.2.10',
                true
            );
            wp_localize_script( 'powerfolio-image-audit', 'powerfolioImageAudit', array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'action'  => self::AJAX_ACTION,
                'nonce'   => wp_create_nonce( self::NONCE ),
                'i18n'    => array(
                    'saving' => __( 'Saving...', 'portfolio-elementor' ),
                    'saved'  => __( 'Saved', 'portfolio-elementor' ),
                    'error'  => __( 'Could not save the alt text.', 'portfolio-elementor' ),
                    'empty'  => __( 'Type the alt text first.', 'portfolio-elementor' ),
                ),
            ) );
        }

        /**
         * Post types whose featured images are audited.
         *
         * @return array
         */
        public static function get_post_types() {
            $post_types = apply_filters( 'powerfolio_image_audit_post_types', array('elemenfolio') );
            $post_types = array_filter( array_map( 'sanitize_key', (array) $post_types ) );
            return ( empty( $post_types ) ? array('elemenfolio') : array_values( $post_types ) );
        }

        /**
         * Shared FROM/WHERE SQL for the list and the count queries.
         *
         * @param array $post_types Sanitized post types.
         * @return string SQL with %s placeholders, one per post type.
         */
        private static function get_base_sql( $post_types ) {
            global $wpdb;
            $placeholders = implode( ', ', array_fill( 0, count( $post_types ), '%s' ) );
            return "FROM {$wpdb->postmeta} thumb\n\t\t\t\tINNER JOIN {$wpdb->posts} item ON item.ID = thumb.post_id\n\t\t\t\tINNER JOIN {$wpdb->posts} att ON att.ID = CAST( thumb.meta_value AS UNSIGNED ) AND att.post_type = 'attachment'\n\t\t\t\tLEFT JOIN {$wpdb->postmeta} alt ON alt.post_id = att.ID AND alt.meta_key = '_wp_attachment_image_alt'\n\t\t\t\tWHERE thumb.meta_key = '_thumbnail_id'\n\t\t\t\tAND item.post_type IN ( {$placeholders} )\n\t\t\t\tAND item.post_status NOT IN ( 'trash', 'auto-draft', 'inherit' )\n\t\t\t\tAND ( alt.meta_value IS NULL OR TRIM( alt.meta_value ) = '' )";
        }

        /**
         * Images without alt text (read-only query).
         *
         * @param int $page 1-based page.
         * @return array { items: array, total: int }
         */
        public static function get_images_without_alt( $page = 1 ) {
            global $wpdb;
            $post_types = self::get_post_types();
            $base_sql = self::get_base_sql( $post_types );
            $page = max( 1, absint( $page ) );
            $offset = ($page - 1) * self::PER_PAGE;
            // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- $base_sql only contains table names and placeholders.
            $total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT( DISTINCT att.ID ) {$base_sql}", $post_types ) );
            $rows = $wpdb->get_results( $wpdb->prepare( "SELECT att.ID AS attachment_id, GROUP_CONCAT( DISTINCT item.ID ORDER BY item.ID ) AS post_ids {$base_sql}\n\t\t\t\t\tGROUP BY att.ID\n\t\t\t\t\tORDER BY att.ID DESC\n\t\t\t\t\tLIMIT %d OFFSET %d", array_merge( $post_types, array(self::PER_PAGE, $offset) ) ) );
            // phpcs:enable
            $items = array();
            foreach ( (array) $rows as $row ) {
                $items[] = array(
                    'attachment_id' => absint( $row->attachment_id ),
                    'post_ids'      => array_filter( array_map( 'absint', explode( ',', (string) $row->post_ids ) ) ),
                );
            }
            return array(
                'items' => $items,
                'total' => $total,
            );
        }

        public static function render_page() {
            if ( !current_user_can( 'manage_options' ) ) {
                wp_die( esc_html__( 'You do not have permission to access this page.', 'portfolio-elementor' ), 403 );
            }
            if ( !self::is_pro() ) {
                self::render_upgrade_notice();
                return;
            }
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only pagination parameter.
            $page = ( isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1 );
            $result = self::get_images_without_alt( $page );
            $pages = (int) ceil( $result['total'] / self::PER_PAGE );
            ?>
			<div class="wrap powerfolio-image-audit">
				<h1><?php 
            esc_html_e( 'Image Audit', 'portfolio-elementor' );
            ?></h1>
				<p>
					<?php 
            esc_html_e( 'Images used by PowerFolio projects (featured images) that have no alt text. Alt text helps screen reader users and SEO.', 'portfolio-elementor' );
            ?>
					<br />
					<em><?php 
            esc_html_e( 'Images added directly to the Image Gallery widget are not listed here.', 'portfolio-elementor' );
            ?></em>
				</p>
				<p class="powerfolio-image-audit-count">
					<?php 
            echo esc_html( sprintf( 
                /* translators: %d: number of images without alt text */
                _n(
                    '%d image without alt text.',
                    '%d images without alt text.',
                    $result['total'],
                    'portfolio-elementor'
                ),
                $result['total']
             ) );
            ?>
				</p>

				<?php 
            if ( empty( $result['items'] ) ) {
                ?>
					<p><strong><?php 
                esc_html_e( 'All PowerFolio images have alt text.', 'portfolio-elementor' );
                ?></strong></p>
				<?php 
            } else {
                ?>
					<table class="widefat striped">
						<thead>
							<tr>
								<th style="width:90px;"><?php 
                esc_html_e( 'Image', 'portfolio-elementor' );
                ?></th>
								<th><?php 
                esc_html_e( 'File', 'portfolio-elementor' );
                ?></th>
								<th><?php 
                esc_html_e( 'Used in', 'portfolio-elementor' );
                ?></th>
								<th style="width:40%;"><?php 
                esc_html_e( 'Alt text', 'portfolio-elementor' );
                ?></th>
							</tr>
						</thead>
						<tbody>
						<?php 
                foreach ( $result['items'] as $item ) {
                    ?>
							<?php 
                    $attachment_id = $item['attachment_id'];
                    $file = get_attached_file( $attachment_id );
                    $file_name = ( $file ? wp_basename( $file ) : get_the_title( $attachment_id ) );
                    $edit_link = get_edit_post_link( $attachment_id );
                    $input_id = 'powerfolio-alt-' . $attachment_id;
                    ?>
							<tr data-attachment-id="<?php 
                    echo esc_attr( $attachment_id );
                    ?>">
								<td><?php 
                    echo wp_get_attachment_image( $attachment_id, array(80, 80) );
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-generated markup.
                    ?></td>
								<td>
									<strong><?php 
                    echo esc_html( $file_name );
                    ?></strong>
									<?php 
                    if ( $edit_link ) {
                        ?>
										<br /><a href="<?php 
                        echo esc_url( $edit_link );
                        ?>"><?php 
                        esc_html_e( 'Edit', 'portfolio-elementor' );
                        ?></a>
									<?php 
                    }
                    ?>
								</td>
								<td>
									<?php 
                    $links = array();
                    foreach ( $item['post_ids'] as $post_id ) {
                        $post_link = get_edit_post_link( $post_id );
                        $title = get_the_title( $post_id );
                        $title = ( '' === $title ? '#' . $post_id : $title );
                        $links[] = ( $post_link ? '<a href="' . esc_url( $post_link ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) );
                    }
                    echo wp_kses_post( implode( ', ', $links ) );
                    ?>
								</td>
								<td>
									<label class="screen-reader-text" for="<?php 
                    echo esc_attr( $input_id );
                    ?>"><?php 
                    esc_html_e( 'Alt text', 'portfolio-elementor' );
                    ?></label>
									<input type="text" class="regular-text powerfolio-alt-input" id="<?php 
                    echo esc_attr( $input_id );
                    ?>" value="" />
									<button type="button" class="button powerfolio-alt-save"><?php 
                    esc_html_e( 'Save', 'portfolio-elementor' );
                    ?></button>
									<span class="powerfolio-alt-status" aria-live="polite"></span>
								</td>
							</tr>
						<?php 
                }
                ?>
						</tbody>
					</table>

					<?php 
                if ( $pages > 1 ) {
                    ?>
						<div class="tablenav"><div class="tablenav-pages">
							<?php 
                    echo wp_kses_post( paginate_links( array(
                        'base'    => add_query_arg( 'paged', '%#%' ),
                        'format'  => '',
                        'current' => $page,
                        'total'   => $pages,
                    ) ) );
                    ?>
						</div></div>
					<?php 
                }
                ?>
				<?php 
            }
            ?>
			</div>
			<?php 
        }

        /**
         * Free version: PRO notice with upgrade link, no image is listed.
         */
        public static function render_upgrade_notice() {
            ?>
			<div class="wrap powerfolio-image-audit powerfolio-image-audit-locked">
				<h1><?php 
            esc_html_e( 'Image Audit', 'portfolio-elementor' );
            ?> <span style="font-size:12px;background:#ea0e59;color:#fff;padding:2px 8px;border-radius:3px;vertical-align:middle;">PRO</span></h1>
				<div class="notice notice-info inline">
					<p><strong><?php 
            esc_html_e( 'Image Audit is a PRO feature.', 'portfolio-elementor' );
            ?></strong></p>
					<p><?php 
            esc_html_e( 'Find the PowerFolio images without alt text and fix them in one screen. Alt text helps screen reader users and SEO.', 'portfolio-elementor' );
            ?></p>
					<p><a class="button button-primary" href="<?php 
            echo esc_url( pe_fs()->get_upgrade_url() );
            ?>"><?php 
            esc_html_e( 'Upgrade to PRO', 'portfolio-elementor' );
            ?></a></p>
				</div>
			</div>
			<?php 
        }

        /**
         * AJAX (logged out): always denied.
         */
        public static function ajax_deny() {
            wp_send_json_error( array(
                'message' => __( 'You do not have permission to do this.', 'portfolio-elementor' ),
            ), 403 );
        }

        /**
         * AJAX: save the alt text of one attachment.
         */
        public static function ajax_save_alt() {
            if ( !self::is_pro() ) {
                wp_send_json_error( array(
                    'message' => __( 'Image Audit is a PRO feature.', 'portfolio-elementor' ),
                ), 403 );
            }
            if ( !check_ajax_referer( self::NONCE, 'nonce', false ) ) {
                wp_send_json_error( array(
                    'message' => __( 'Invalid request.', 'portfolio-elementor' ),
                ), 403 );
            }
            $attachment_id = ( isset( $_POST['attachment_id'] ) ? absint( wp_unslash( $_POST['attachment_id'] ) ) : 0 );
            if ( !current_user_can( 'upload_files' ) || !$attachment_id || !current_user_can( 'edit_post', $attachment_id ) ) {
                wp_send_json_error( array(
                    'message' => __( 'You do not have permission to do this.', 'portfolio-elementor' ),
                ), 403 );
            }
            if ( 'attachment' !== get_post_type( $attachment_id ) ) {
                wp_send_json_error( array(
                    'message' => __( 'Invalid image.', 'portfolio-elementor' ),
                ), 400 );
            }
            $alt = ( isset( $_POST['alt'] ) ? sanitize_text_field( wp_unslash( $_POST['alt'] ) ) : '' );
            if ( '' === trim( $alt ) ) {
                wp_send_json_error( array(
                    'message' => __( 'The alt text is empty.', 'portfolio-elementor' ),
                ), 400 );
            }
            update_post_meta( $attachment_id, '_wp_attachment_image_alt', wp_slash( $alt ) );
            wp_send_json_success( array(
                'attachment_id' => $attachment_id,
                'alt'           => $alt,
            ) );
        }

    }

    Powerfolio_Image_Audit::init();
}