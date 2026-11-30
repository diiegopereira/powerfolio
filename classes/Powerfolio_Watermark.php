<?php

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Watermark (PRO).
 *
 * Creates watermarked copies of the images displayed by PowerFolio outputs
 * (portfolio grid, image gallery and carousel). The original file in the
 * media library is never modified: copies live in
 * uploads/powerfolio-watermark/ and are generated on demand.
 *
 * When the feature is disabled, the site runs the Free version, or no image
 * engine is available, every public helper returns the original URL/data
 * untouched, so the HTML output stays exactly the same.
 */
class Powerfolio_Watermark {

	const OPTION       = 'powerfolio_watermark';
	const PAGE_SLUG    = 'powerfolio_watermark';
	const PARENT_SLUG  = 'elementor_portfolio';
	const CACHE_DIR    = 'powerfolio-watermark';
	const TEXT_MAX_LEN = 100;

	/**
	 * Per-request memo of generated URLs.
	 *
	 * @var array
	 */
	private static $url_memo = array();

	/**
	 * Seconds already spent generating copies in this request (front end).
	 *
	 * @var float
	 */
	private static $generation_time = 0.0;

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_powerfolio_watermark_clear_cache', array( __CLASS__, 'handle_clear_cache' ) );
		add_action( 'admin_post_powerfolio_watermark_preview', array( __CLASS__, 'handle_preview' ) );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Settings
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Is the PRO code allowed to run?
	 *
	 * @return bool
	 */
	public static function is_pro() {
		return function_exists( 'pe_fs' ) && pe_fs()->can_use_premium_code__premium_only();
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'enabled'  => false,
			'type'     => 'text',
			'text'     => '',
			'image_id' => 0,
			'position' => 'bottom-right',
			'opacity'  => 50,
			'size'     => 20,
			'apply_to' => 'full',
		);
	}

	/**
	 * Allowed positions (key => label).
	 *
	 * @return array
	 */
	public static function get_positions() {
		return array(
			'top-left'      => __( 'Top left', 'portfolio-elementor' ),
			'top-center'    => __( 'Top center', 'portfolio-elementor' ),
			'top-right'     => __( 'Top right', 'portfolio-elementor' ),
			'center-left'   => __( 'Center left', 'portfolio-elementor' ),
			'center'        => __( 'Center', 'portfolio-elementor' ),
			'center-right'  => __( 'Center right', 'portfolio-elementor' ),
			'bottom-left'   => __( 'Bottom left', 'portfolio-elementor' ),
			'bottom-center' => __( 'Bottom center', 'portfolio-elementor' ),
			'bottom-right'  => __( 'Bottom right', 'portfolio-elementor' ),
			'tile'          => __( 'Tile (repeated diagonally)', 'portfolio-elementor' ),
		);
	}

	/**
	 * Sanitize the settings array (register_setting sanitize_callback).
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize_settings( $input ) {
		$defaults = self::get_defaults();
		$input    = is_array( $input ) ? $input : array();
		$clean    = array();

		$clean['enabled'] = ! empty( $input['enabled'] ) && '0' !== (string) $input['enabled'];

		$type          = isset( $input['type'] ) ? (string) $input['type'] : $defaults['type'];
		$clean['type'] = in_array( $type, array( 'text', 'image' ), true ) ? $type : $defaults['type'];

		$text          = isset( $input['text'] ) && is_scalar( $input['text'] ) ? sanitize_text_field( (string) $input['text'] ) : '';
		$clean['text'] = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, self::TEXT_MAX_LEN ) : substr( $text, 0, self::TEXT_MAX_LEN );

		$image_id = isset( $input['image_id'] ) && is_scalar( $input['image_id'] ) ? absint( $input['image_id'] ) : 0;
		if ( $image_id && ! wp_attachment_is_image( $image_id ) ) {
			$image_id = 0;
		}
		$clean['image_id'] = $image_id;

		$position          = isset( $input['position'] ) ? (string) $input['position'] : $defaults['position'];
		$clean['position'] = array_key_exists( $position, self::get_positions() ) ? $position : $defaults['position'];

		$clean['opacity'] = self::clamp_int( isset( $input['opacity'] ) ? $input['opacity'] : $defaults['opacity'], 10, 100, $defaults['opacity'] );
		$clean['size']    = self::clamp_int( isset( $input['size'] ) ? $input['size'] : $defaults['size'], 5, 50, $defaults['size'] );

		$apply_to          = isset( $input['apply_to'] ) ? (string) $input['apply_to'] : $defaults['apply_to'];
		$clean['apply_to'] = in_array( $apply_to, array( 'full', 'all' ), true ) ? $apply_to : $defaults['apply_to'];

		return $clean;
	}

	/**
	 * Clamp a numeric value to an integer range.
	 */
	private static function clamp_int( $value, $min, $max, $default ) {
		if ( ! is_numeric( $value ) ) {
			return $default;
		}
		return max( $min, min( $max, (int) round( (float) $value ) ) );
	}

	/**
	 * Saved settings merged with defaults (always sanitized).
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved = get_option( self::OPTION, array() );
		return self::sanitize_settings( wp_parse_args( is_array( $saved ) ? $saved : array(), self::get_defaults() ) );
	}

	/**
	 * Does the settings array describe a usable mark (text or image)?
	 *
	 * @param array $settings Sanitized settings.
	 * @return bool
	 */
	public static function has_mark( $settings ) {
		if ( 'image' === $settings['type'] ) {
			return ! empty( $settings['image_id'] );
		}
		return '' !== trim( (string) $settings['text'] );
	}

	/**
	 * Available image engine: 'imagick', 'gd' or '' (none).
	 *
	 * @return string
	 */
	public static function get_engine() {
		$engine = '';
		if ( extension_loaded( 'imagick' ) && class_exists( 'Imagick' ) ) {
			$engine = 'imagick';
		} elseif ( function_exists( 'imagecreatetruecolor' ) ) {
			$engine = 'gd';
		}
		return (string) apply_filters( 'powerfolio_watermark_engine', $engine );
	}

	/**
	 * Is the watermark active for the front end?
	 *
	 * @param array|null $settings Optional settings.
	 * @return bool
	 */
	public static function is_active( $settings = null ) {
		if ( ! self::is_pro() ) {
			return false;
		}
		$settings = null === $settings ? self::get_settings() : $settings;
		return ! empty( $settings['enabled'] ) && self::has_mark( $settings ) && '' !== self::get_engine();
	}

	/*
	 * ---------------------------------------------------------------------
	 * URL helpers (front end)
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Cache file name for one attachment/size/settings combination.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $size          Image size.
	 * @param array  $settings      Sanitized settings.
	 * @param int    $mtime         Original file mtime.
	 * @param string $ext           File extension.
	 * @param int    $mark_mtime    Watermark image mtime (image type only).
	 * @return string
	 */
	public static function get_cache_filename( $attachment_id, $size, $settings, $mtime, $ext, $mark_mtime = 0 ) {
		$hash_data = array(
			'type'       => $settings['type'],
			'text'       => 'text' === $settings['type'] ? $settings['text'] : '',
			'image_id'   => 'image' === $settings['type'] ? (int) $settings['image_id'] : 0,
			'mark_mtime' => 'image' === $settings['type'] ? (int) $mark_mtime : 0,
			'position'   => $settings['position'],
			'opacity'    => (int) $settings['opacity'],
			'size'       => (int) $settings['size'],
			'mtime'      => (int) $mtime,
			'v'          => 1,
		);
		$hash      = substr( md5( wp_json_encode( $hash_data ) ), 0, 12 );
		$size      = preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $size ) );
		$size      = '' === $size ? 'full' : $size;
		$ext       = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $ext ) );

		return absint( $attachment_id ) . '-' . $size . '-' . $hash . '.' . $ext;
	}

	/**
	 * Return the URL of a watermarked copy of the attachment, or the original
	 * URL when the watermark is not active or anything fails.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $size          Image size ('full' or a registered size).
	 * @param string $original_url  URL to return on any failure.
	 * @return string
	 */
	public static function get_url( $attachment_id, $size, $original_url ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id || ! is_string( $original_url ) || '' === $original_url ) {
			return $original_url;
		}

		$settings = self::get_settings();
		if ( ! self::is_active( $settings ) ) {
			return $original_url;
		}

		$size     = ( '' === (string) $size ) ? 'full' : (string) $size;
		$memo_key = $attachment_id . '|' . $size;
		if ( isset( self::$url_memo[ $memo_key ] ) ) {
			return false === self::$url_memo[ $memo_key ] ? $original_url : self::$url_memo[ $memo_key ];
		}

		$url                         = self::build_url( $attachment_id, $size, $settings );
		self::$url_memo[ $memo_key ] = $url;

		return false === $url ? $original_url : $url;
	}

	/**
	 * Generate (or reuse) the cached copy and return its URL, or false.
	 */
	private static function build_url( $attachment_id, $size, $settings ) {
		$source = self::get_source_file( $attachment_id, $size );
		if ( ! $source ) {
			return false;
		}

		$ext = strtolower( pathinfo( $source, PATHINFO_EXTENSION ) );
		if ( ! in_array( $ext, array( 'jpg', 'jpeg', 'png', 'webp' ), true ) ) {
			return false;
		}

		$mark_mtime = 0;
		if ( 'image' === $settings['type'] ) {
			$mark_file = get_attached_file( $settings['image_id'] );
			if ( ! $mark_file || ! is_readable( $mark_file ) ) {
				return false;
			}
			$mark_mtime = (int) filemtime( $mark_file );
		}

		$dir = self::get_cache_dir();
		if ( ! $dir ) {
			return false;
		}

		$filename = self::get_cache_filename( $attachment_id, $size, $settings, (int) filemtime( $source ), $ext, $mark_mtime );
		$dest     = trailingslashit( $dir['path'] ) . $filename;

		if ( ! file_exists( $dest ) ) {
			/*
			 * Time budget per request: a large grid seen for the first time
			 * generates its copies over a few page views instead of timing out.
			 * The images over the budget keep their original URL until then.
			 */
			$budget = (float) apply_filters( 'powerfolio_watermark_generation_budget', 8.0 );
			if ( self::$generation_time > 0 && self::$generation_time >= $budget ) {
				return false;
			}
			if ( ! wp_mkdir_p( $dir['path'] ) ) {
				return false;
			}
			$started   = microtime( true );
			$generated = self::generate( $source, $dest, $settings );
			self::$generation_time += microtime( true ) - $started;
			if ( ! $generated ) {
				return false;
			}
		}

		return trailingslashit( $dir['url'] ) . $filename;
	}

	/**
	 * Path of the source file for an attachment size.
	 *
	 * @return string|false
	 */
	private static function get_source_file( $attachment_id, $size ) {
		if ( ! wp_attachment_is_image( $attachment_id ) ) {
			return false;
		}

		$file = get_attached_file( $attachment_id );
		if ( ! $file ) {
			return false;
		}

		if ( 'full' !== $size ) {
			$intermediate = image_get_intermediate_size( $attachment_id, $size );
			if ( is_array( $intermediate ) && ! empty( $intermediate['file'] ) ) {
				$file = trailingslashit( dirname( $file ) ) . basename( $intermediate['file'] );
			}
		}

		return ( is_file( $file ) && is_readable( $file ) ) ? $file : false;
	}

	/**
	 * Cache directory path and URL.
	 *
	 * @return array|false
	 */
	public static function get_cache_dir() {
		$uploads = wp_upload_dir( null, false );
		if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
			return false;
		}
		return array(
			'path' => trailingslashit( $uploads['basedir'] ) . self::CACHE_DIR,
			'url'  => trailingslashit( $uploads['baseurl'] ) . self::CACHE_DIR,
		);
	}

	/**
	 * Apply the watermark to a portfolio/gallery item data array.
	 * Called by Powerfolio_Portfolio::get_single_item_data().
	 *
	 * - The link is replaced only when it points to the item image (lightbox).
	 * - With apply_to = all, grid images (main and hover) are also replaced.
	 *
	 * @param array  $data   Item data.
	 * @param array  $post   Item source (post array or gallery list item).
	 * @param string $widget Widget type.
	 * @return array
	 */
	public static function filter_item_data( $data, $post, $widget ) {
		if ( ! is_array( $data ) || ! self::is_active() ) {
			return $data;
		}

		$attachment_id = 0;
		$hover_id      = 0;
		if ( 'portfolio' === $widget || 'portfolio_elementor' === $widget ) {
			$attachment_id = isset( $data['post_id'] ) ? (int) get_post_thumbnail_id( $data['post_id'] ) : 0;
		} elseif ( 'image_gallery' === $widget && is_array( $post ) ) {
			if ( isset( $post['list_image'] ) ) {
				$attachment_id = Powerfolio_Common_Settings::get_media_attachment_id( $post['list_image'] );
			}
			if ( isset( $post['list_hover_image'] ) ) {
				$hover_id = Powerfolio_Common_Settings::get_media_attachment_id( $post['list_hover_image'] );
			}
		}

		if ( ! $attachment_id ) {
			return $data;
		}

		$image = isset( $data['portfolio_image'] ) ? $data['portfolio_image'] : '';

		if ( '' !== $image && isset( $data['link_data']['link'] ) && $data['link_data']['link'] === $image ) {
			$data['link_data']['link'] = self::get_url( $attachment_id, 'full', $image );
		}

		$settings = self::get_settings();
		if ( 'all' === $settings['apply_to'] ) {
			if ( '' !== $image ) {
				$data['portfolio_image'] = self::get_url( $attachment_id, 'full', $image );
			}
			if ( $hover_id && ! empty( $data['hover_image'] ) ) {
				$data['hover_image'] = self::get_url( $hover_id, 'full', $data['hover_image'] );
			}
		}

		return $data;
	}

	/**
	 * Apply the watermark to the carousel image and link.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $image_url     Grid image URL.
	 * @param string $link_url      Link URL.
	 * @return array [ image_url, link_url ]
	 */
	public static function filter_carousel_urls( $attachment_id, $image_url, $link_url ) {
		if ( ! self::is_active() || ! is_string( $image_url ) || '' === $image_url ) {
			return array( $image_url, $link_url );
		}

		$watermarked = self::get_url( $attachment_id, 'full', $image_url );

		if ( $link_url === $image_url ) {
			$link_url = $watermarked;
		}

		$settings = self::get_settings();
		if ( 'all' === $settings['apply_to'] ) {
			$image_url = $watermarked;
		}

		return array( $image_url, $link_url );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Image generation
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Generate a watermarked copy of $source into $dest.
	 * Tries Imagick first and falls back to GD.
	 *
	 * @param string $source   Source file path.
	 * @param string $dest     Destination file path.
	 * @param array  $settings Sanitized settings.
	 * @return bool
	 */
	public static function generate( $source, $dest, $settings ) {
		if ( function_exists( 'wp_raise_memory_limit' ) ) {
			wp_raise_memory_limit( 'image' );
		}

		$ext = strtolower( pathinfo( $source, PATHINFO_EXTENSION ) );
		$tmp = $dest . '.' . uniqid( 'tmp', false ) . '.' . $ext;

		$engine = self::get_engine();
		$ok     = false;

		try {
			if ( 'imagick' === $engine ) {
				$ok = self::generate_imagick( $source, $tmp, $settings );
			}
			if ( ! $ok && function_exists( 'imagecreatetruecolor' ) && '' !== $engine ) {
				$ok = self::generate_gd( $source, $tmp, $settings );
			}
		} catch ( Throwable $e ) {
			$ok = false;
		}

		if ( ! $ok || ! file_exists( $tmp ) || 0 === (int) filesize( $tmp ) ) {
			if ( file_exists( $tmp ) ) {
				wp_delete_file( $tmp );
			}
			return false;
		}

		// Atomic replace: concurrent requests never see a half-written file.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
		if ( ! @rename( $tmp, $dest ) ) {
			wp_delete_file( $tmp );
			return file_exists( $dest );
		}

		return true;
	}

	/**
	 * Width (px) of the mark for an image of the given width.
	 */
	private static function mark_width( $image_width, $settings ) {
		return max( 1, (int) round( $image_width * $settings['size'] / 100 ) );
	}

	/**
	 * Top-left coordinates for each placement of the mark.
	 *
	 * @return array List of [x, y].
	 */
	public static function get_placements( $img_w, $img_h, $mark_w, $mark_h, $position ) {
		if ( 'tile' === $position ) {
			$step_x = max( 1, (int) round( $mark_w * 1.6 ) );
			$step_y = max( 1, (int) round( $mark_h * 1.6 ) );
			$points = array();
			$row    = 0;
			for ( $y = -$mark_h; $y < $img_h; $y += $step_y ) {
				$offset = ( $row % 2 ) ? (int) round( $step_x / 2 ) : 0;
				for ( $x = -$mark_w + $offset; $x < $img_w; $x += $step_x ) {
					$points[] = array( $x, $y );
				}
				$row++;
			}
			return $points;
		}

		$margin = (int) round( min( $img_w, $img_h ) * 0.03 );
		$parts  = explode( '-', $position );
		if ( 'center' === $position ) {
			$parts = array( 'center', 'center' );
		}
		list( $vertical, $horizontal ) = array_pad( $parts, 2, 'center' );

		switch ( $horizontal ) {
			case 'left':
				$x = $margin;
				break;
			case 'right':
				$x = $img_w - $mark_w - $margin;
				break;
			default:
				$x = (int) round( ( $img_w - $mark_w ) / 2 );
		}
		switch ( $vertical ) {
			case 'top':
				$y = $margin;
				break;
			case 'bottom':
				$y = $img_h - $mark_h - $margin;
				break;
			default:
				$y = (int) round( ( $img_h - $mark_h ) / 2 );
		}

		return array( array( (int) $x, (int) $y ) );
	}

	/**
	 * JPEG/WebP output quality.
	 */
	private static function get_quality() {
		return max( 60, min( 100, (int) apply_filters( 'powerfolio_watermark_quality', 90 ) ) );
	}

	/**
	 * Optional TTF font for text marks (filterable). Empty when none.
	 */
	private static function get_font_file() {
		$font = (string) apply_filters( 'powerfolio_watermark_font_file', '' );
		return ( '' !== $font && is_readable( $font ) ) ? $font : '';
	}

	/**
	 * Imagick implementation.
	 */
	private static function generate_imagick( $source, $dest, $settings ) {
		try {
			$image = new Imagick( $source );
			$image->setIteratorIndex( 0 );
			$img_w = $image->getImageWidth();
			$img_h = $image->getImageHeight();
			if ( $img_w < 1 || $img_h < 1 ) {
				return false;
			}

			$mark_w = self::mark_width( $img_w, $settings );

			if ( 'image' === $settings['type'] ) {
				$mark_file = get_attached_file( $settings['image_id'] );
				if ( ! $mark_file || ! is_readable( $mark_file ) ) {
					return false;
				}
				$mark = new Imagick( $mark_file );
				$mark->setIteratorIndex( 0 );
				$mark->setImageAlphaChannel( Imagick::ALPHACHANNEL_SET );
			} else {
				$mark = self::imagick_text_mark( $settings['text'], $mark_w );
			}

			// Scale to the target width (keep ratio, never taller than the image).
			$scale  = $mark_w / max( 1, $mark->getImageWidth() );
			$mark_h = max( 1, (int) round( $mark->getImageHeight() * $scale ) );
			if ( $mark_h > $img_h * 0.9 ) {
				$mark_h = max( 1, (int) round( $img_h * 0.9 ) );
				$mark_w = max( 1, (int) round( $mark->getImageWidth() * $mark_h / max( 1, $mark->getImageHeight() ) ) );
			}
			$mark->resizeImage( $mark_w, $mark_h, Imagick::FILTER_LANCZOS, 1 );

			if ( 'tile' === $settings['position'] ) {
				$mark->rotateImage( new ImagickPixel( 'transparent' ), -30 );
			}

			if ( $settings['opacity'] < 100 ) {
				$mark->evaluateImage( Imagick::EVALUATE_MULTIPLY, $settings['opacity'] / 100, Imagick::CHANNEL_ALPHA );
			}

			$placements = self::get_placements( $img_w, $img_h, $mark->getImageWidth(), $mark->getImageHeight(), $settings['position'] );
			foreach ( $placements as $point ) {
				$image->compositeImage( $mark, Imagick::COMPOSITE_OVER, $point[0], $point[1] );
			}

			$format = strtolower( $image->getImageFormat() );
			if ( in_array( $format, array( 'jpeg', 'jpg', 'webp' ), true ) ) {
				$image->setImageCompressionQuality( self::get_quality() );
			}

			$ok = $image->writeImage( $dest );
			$mark->clear();
			$image->clear();

			return (bool) $ok;
		} catch ( Throwable $e ) {
			return false;
		}
	}

	/**
	 * Build a transparent Imagick canvas with the text mark.
	 */
	private static function imagick_text_mark( $text, $target_width ) {
		$draw = new ImagickDraw();
		$font = self::get_font_file();
		if ( '' !== $font ) {
			$draw->setFont( $font );
		}
		$draw->setFillColor( new ImagickPixel( '#ffffff' ) );
		$draw->setStrokeColor( new ImagickPixel( 'rgba(0,0,0,0.55)' ) );
		$draw->setTextAntialias( true );

		// Measure at a base size and scale to the target width.
		$probe = new Imagick();
		$probe->newImage( 10, 10, new ImagickPixel( 'transparent' ) );
		$draw->setFontSize( 100 );
		$metrics   = $probe->queryFontMetrics( $draw, $text );
		$font_size = max( 6, 100 * max( 1, $target_width ) / max( 1, $metrics['textWidth'] ) );

		$draw->setFontSize( $font_size );
		$draw->setStrokeWidth( max( 1, $font_size / 28 ) );
		$metrics = $probe->queryFontMetrics( $draw, $text );
		$probe->clear();

		$pad  = (int) ceil( $font_size / 10 );
		$mark = new Imagick();
		$mark->newImage(
			(int) ceil( $metrics['textWidth'] ) + 2 * $pad,
			(int) ceil( $metrics['textHeight'] ) + 2 * $pad,
			new ImagickPixel( 'transparent' )
		);
		$mark->setImageFormat( 'png' );
		$mark->annotateImage( $draw, $pad, $pad + $metrics['ascender'], 0, $text );
		$mark->trimImage( 0 );
		$mark->setImagePage( 0, 0, 0, 0 );

		return $mark;
	}

	/**
	 * GD implementation.
	 */
	private static function generate_gd( $source, $dest, $settings ) {
		$ext   = strtolower( pathinfo( $source, PATHINFO_EXTENSION ) );
		$image = self::gd_load( $source );
		if ( ! $image ) {
			return false;
		}

		$img_w  = imagesx( $image );
		$img_h  = imagesy( $image );
		$mark_w = self::mark_width( $img_w, $settings );

		if ( 'image' === $settings['type'] ) {
			$mark_file = get_attached_file( $settings['image_id'] );
			$mark_src  = ( $mark_file && is_readable( $mark_file ) ) ? self::gd_load( $mark_file ) : false;
		} else {
			$mark_src = self::gd_text_mark( $settings['text'] );
		}
		if ( ! $mark_src ) {
			imagedestroy( $image );
			return false;
		}

		$src_w  = imagesx( $mark_src );
		$src_h  = imagesy( $mark_src );
		$mark_h = max( 1, (int) round( $src_h * $mark_w / max( 1, $src_w ) ) );
		if ( $mark_h > $img_h * 0.9 ) {
			$mark_h = max( 1, (int) round( $img_h * 0.9 ) );
			$mark_w = max( 1, (int) round( $src_w * $mark_h / max( 1, $src_h ) ) );
		}

		$mark = self::gd_transparent_canvas( $mark_w, $mark_h );
		imagecopyresampled( $mark, $mark_src, 0, 0, 0, 0, $mark_w, $mark_h, $src_w, $src_h );
		imagedestroy( $mark_src );

		if ( 'tile' === $settings['position'] ) {
			$transparent = imagecolorallocatealpha( $mark, 0, 0, 0, 127 );
			$rotated     = imagerotate( $mark, 30, $transparent );
			if ( $rotated ) {
				imagedestroy( $mark );
				$mark = $rotated;
				imagealphablending( $mark, false );
				imagesavealpha( $mark, true );
			}
		}

		if ( $settings['opacity'] < 100 ) {
			self::gd_apply_opacity( $mark, $settings['opacity'] );
		}

		imagealphablending( $image, true );
		$placements = self::get_placements( $img_w, $img_h, imagesx( $mark ), imagesy( $mark ), $settings['position'] );
		foreach ( $placements as $point ) {
			imagecopy( $image, $mark, $point[0], $point[1], 0, 0, imagesx( $mark ), imagesy( $mark ) );
		}
		imagedestroy( $mark );

		switch ( $ext ) {
			case 'png':
				imagesavealpha( $image, true );
				$ok = imagepng( $image, $dest, 6 );
				break;
			case 'webp':
				$ok = function_exists( 'imagewebp' ) ? imagewebp( $image, $dest, self::get_quality() ) : false;
				break;
			default:
				$ok = imagejpeg( $image, $dest, self::get_quality() );
		}
		imagedestroy( $image );

		return (bool) $ok;
	}

	/**
	 * Load an image file with GD.
	 *
	 * @return resource|GdImage|false
	 */
	private static function gd_load( $file ) {
		$info = @getimagesize( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! $info ) {
			return false;
		}
		switch ( $info[2] ) {
			case IMAGETYPE_JPEG:
				$image = @imagecreatefromjpeg( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				break;
			case IMAGETYPE_PNG:
				$image = @imagecreatefrompng( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				break;
			case IMAGETYPE_GIF:
				$image = @imagecreatefromgif( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				break;
			default:
				$image = ( defined( 'IMAGETYPE_WEBP' ) && IMAGETYPE_WEBP === $info[2] && function_exists( 'imagecreatefromwebp' ) )
					? @imagecreatefromwebp( $file ) // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
					: false;
		}
		if ( ! $image ) {
			return false;
		}
		if ( ! imageistruecolor( $image ) ) {
			imagepalettetotruecolor( $image );
		}
		imagealphablending( $image, true );
		imagesavealpha( $image, true );
		return $image;
	}

	/**
	 * Transparent true-color canvas.
	 */
	private static function gd_transparent_canvas( $w, $h ) {
		$canvas = imagecreatetruecolor( max( 1, $w ), max( 1, $h ) );
		imagealphablending( $canvas, false );
		imagesavealpha( $canvas, true );
		imagefill( $canvas, 0, 0, imagecolorallocatealpha( $canvas, 0, 0, 0, 127 ) );
		return $canvas;
	}

	/**
	 * Text mark with GD: TTF when a font is provided, else the built-in font.
	 */
	private static function gd_text_mark( $text ) {
		$font = self::get_font_file();

		if ( '' !== $font && function_exists( 'imagettfbbox' ) ) {
			$font_size = 64;
			$box       = imagettfbbox( $font_size, 0, $font, $text );
			if ( $box ) {
				$pad    = 8;
				$w      = abs( $box[2] - $box[0] ) + 2 * $pad;
				$h      = abs( $box[7] - $box[1] ) + 2 * $pad;
				$canvas = self::gd_transparent_canvas( $w, $h );
				imagealphablending( $canvas, true );
				$shadow = imagecolorallocatealpha( $canvas, 0, 0, 0, 60 );
				$white  = imagecolorallocatealpha( $canvas, 255, 255, 255, 0 );
				imagettftext( $canvas, $font_size, 0, $pad + 2 - $box[0], $pad + 2 - $box[7], $shadow, $font, $text );
				imagettftext( $canvas, $font_size, 0, $pad - $box[0], $pad - $box[7], $white, $font, $text );
				imagealphablending( $canvas, false );
				return $canvas;
			}
		}

		// Built-in GD font (ISO-8859-2 only). It is drawn small and scaled up.
		$text = self::to_gd_builtin_charset( $text );
		$font_id = 5;
		$w       = imagefontwidth( $font_id ) * strlen( $text ) + 2;
		$h       = imagefontheight( $font_id ) + 2;
		$canvas  = self::gd_transparent_canvas( $w, $h );
		imagealphablending( $canvas, true );
		$shadow = imagecolorallocatealpha( $canvas, 0, 0, 0, 50 );
		$white  = imagecolorallocatealpha( $canvas, 255, 255, 255, 0 );
		imagestring( $canvas, $font_id, 1, 1, $text, $shadow );
		imagestring( $canvas, $font_id, 0, 0, $text, $white );
		imagealphablending( $canvas, false );
		return $canvas;
	}

	/**
	 * Convert UTF-8 text to the charset of the GD built-in fonts (ISO-8859-2).
	 * Symbols missing in that charset are spelled out; other unknown
	 * characters are transliterated or replaced with "?".
	 *
	 * @param string $text UTF-8 text.
	 * @return string
	 */
	public static function to_gd_builtin_charset( $text ) {
		$text = strtr(
			(string) $text,
			array(
				'©' => '(c)',
				'®' => '(R)',
				'™' => '(TM)',
			)
		);
		if ( function_exists( 'iconv' ) ) {
			$converted = @iconv( 'UTF-8', 'ISO-8859-2//TRANSLIT', $text ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( false !== $converted ) {
				return $converted;
			}
		}
		return function_exists( 'mb_convert_encoding' ) ? mb_convert_encoding( $text, 'ISO-8859-2', 'UTF-8' ) : $text;
	}

	/**
	 * Multiply the alpha of every pixel by the opacity (GD).
	 */
	private static function gd_apply_opacity( $image, $opacity ) {
		$w      = imagesx( $image );
		$h      = imagesy( $image );
		$factor = $opacity / 100;
		imagealphablending( $image, false );
		for ( $x = 0; $x < $w; $x++ ) {
			for ( $y = 0; $y < $h; $y++ ) {
				$rgba  = imagecolorat( $image, $x, $y );
				$alpha = ( $rgba >> 24 ) & 0x7F;
				if ( 127 === $alpha ) {
					continue;
				}
				$new_alpha = 127 - (int) round( ( 127 - $alpha ) * $factor );
				$color     = imagecolorallocatealpha( $image, ( $rgba >> 16 ) & 0xFF, ( $rgba >> 8 ) & 0xFF, $rgba & 0xFF, $new_alpha );
				imagesetpixel( $image, $x, $y, $color );
			}
		}
		imagesavealpha( $image, true );
	}

	/**
	 * Delete every cached copy.
	 *
	 * @return int Number of files deleted.
	 */
	public static function clear_cache() {
		$dir = self::get_cache_dir();
		if ( ! $dir || ! is_dir( $dir['path'] ) ) {
			return 0;
		}
		$count = 0;
		$files = glob( trailingslashit( $dir['path'] ) . '*' );
		foreach ( (array) $files as $file ) {
			if ( is_file( $file ) ) {
				wp_delete_file( $file );
				$count++;
			}
		}
		@rmdir( $dir['path'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		self::$url_memo = array();
		return $count;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Admin
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Submenu under the PowerFolio menu.
	 */
	public static function add_menu() {
		add_submenu_page(
			self::PARENT_SLUG,
			__( 'Watermark', 'portfolio-elementor' ),
			__( 'Watermark', 'portfolio-elementor' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * register_setting (PRO only).
	 */
	public static function register_settings() {
		if ( ! self::is_pro() ) {
			return;
		}
		register_setting(
			self::OPTION,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
			)
		);
	}

	/**
	 * Media uploader + small inline script on the settings page.
	 */
	public static function enqueue_admin_assets( $hook ) {
		if ( false === strpos( (string) $hook, self::PAGE_SLUG ) || ! self::is_pro() ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'jquery' );
		$js = <<<'JS'
jQuery(function ($) {
	var frame;
	function toggleType() {
		var type = $('input[name="powerfolio_watermark[type]"]:checked').val();
		$('.pfwm-row-text').toggle(type === 'text');
		$('.pfwm-row-image').toggle(type === 'image');
	}
	$(document).on('change', 'input[name="powerfolio_watermark[type]"]', toggleType);
	toggleType();
	$('#pfwm-select-image').on('click', function (e) {
		e.preventDefault();
		if (!frame) {
			frame = wp.media({ title: $(this).data('title'), library: { type: 'image' }, multiple: false });
			frame.on('select', function () {
				var att = frame.state().get('selection').first().toJSON();
				var url = (att.sizes && att.sizes.thumbnail) ? att.sizes.thumbnail.url : att.url;
				$('#pfwm-image-id').val(att.id);
				$('#pfwm-image-preview').attr('src', url).show();
				$('#pfwm-remove-image').show();
			});
		}
		frame.open();
	});
	$('#pfwm-remove-image').on('click', function (e) {
		e.preventDefault();
		$('#pfwm-image-id').val('0');
		$('#pfwm-image-preview').attr('src', '').hide();
		$(this).hide();
	});
	$('input[type="range"][data-pfwm-output]').on('input', function () {
		$('#' + $(this).data('pfwm-output')).text($(this).val() + '%');
	});
});
JS;
		wp_add_inline_script( 'jquery', $js );
	}

	/**
	 * Settings page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		echo '<div class="wrap powerfolio-watermark">';
		echo '<h1>' . esc_html__( 'Watermark', 'portfolio-elementor' ) . '</h1>';

		if ( ! self::is_pro() ) {
			echo '<div style="padding: 15px; border: 1px solid #ccc; border-radius: 6px; background: #fff; max-width: 720px;">';
			echo '<p><strong>' . esc_html__( 'This is a PRO feature.', 'portfolio-elementor' ) . '</strong> ';
			echo esc_html__( 'Add a text or logo watermark to the large images opened by your portfolio grids and galleries. The original files in the media library are never changed.', 'portfolio-elementor' ) . '</p>';
			echo '<a href="' . esc_url( pe_fs()->get_upgrade_url() ) . '" style="background: #ea0e59; color: #fff; font-weight: bold; padding: 5px 10px; border-radius: 3px; display: inline-block; font-size: 14px; text-transform: uppercase; text-decoration: none;">' . esc_html__( 'Click here to Upgrade', 'portfolio-elementor' ) . '</a>';
			echo '</div></div>';
			return;
		}

		$settings = self::get_settings();
		$engine   = self::get_engine();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only flag set by our own redirect.
		if ( isset( $_GET['pfwm_cleared'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$count = absint( wp_unslash( $_GET['pfwm_cleared'] ) );
			/* translators: %d: number of deleted files. */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( 'Watermark cache cleared (%d files deleted).', 'portfolio-elementor' ), $count ) ) . '</p></div>';
		}

		if ( '' === $engine ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Your server has neither Imagick nor GD. The watermark cannot be generated and images are shown without it.', 'portfolio-elementor' ) . '</p></div>';
		}

		settings_errors();

		$name = self::OPTION;
		?>
		<p><?php esc_html_e( 'Adds a watermark to the images displayed by PowerFolio grids, galleries and carousels. The original files in the media library are never changed: watermarked copies are created on demand.', 'portfolio-elementor' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( self::OPTION ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable watermark', 'portfolio-elementor' ); ?></th>
					<td>
						<input type="hidden" name="<?php echo esc_attr( $name ); ?>[enabled]" value="0" />
						<label><input type="checkbox" id="pfwm-enabled" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( $settings['enabled'] ); ?> /> <?php esc_html_e( 'Apply the watermark on the front end', 'portfolio-elementor' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Type', 'portfolio-elementor' ); ?></th>
					<td>
						<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[type]" value="text" <?php checked( $settings['type'], 'text' ); ?> /> <?php esc_html_e( 'Text', 'portfolio-elementor' ); ?></label>
						&nbsp;&nbsp;
						<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[type]" value="image" <?php checked( $settings['type'], 'image' ); ?> /> <?php esc_html_e( 'Image (logo)', 'portfolio-elementor' ); ?></label>
					</td>
				</tr>
				<tr class="pfwm-row-text">
					<th scope="row"><label for="pfwm-text"><?php esc_html_e( 'Text', 'portfolio-elementor' ); ?></label></th>
					<td><input type="text" class="regular-text" id="pfwm-text" name="<?php echo esc_attr( $name ); ?>[text]" value="<?php echo esc_attr( $settings['text'] ); ?>" maxlength="<?php echo esc_attr( self::TEXT_MAX_LEN ); ?>" placeholder="<?php esc_attr_e( '© Your Name', 'portfolio-elementor' ); ?>" /></td>
				</tr>
				<tr class="pfwm-row-image">
					<th scope="row"><?php esc_html_e( 'Image', 'portfolio-elementor' ); ?></th>
					<td>
						<?php $thumb = $settings['image_id'] ? wp_get_attachment_image_url( $settings['image_id'], 'thumbnail' ) : ''; ?>
						<img id="pfwm-image-preview" src="<?php echo esc_url( (string) $thumb ); ?>" alt="" style="max-width: 150px; height: auto; display: <?php echo $thumb ? 'block' : 'none'; ?>; margin-bottom: 8px; background: #ddd;" />
						<input type="hidden" id="pfwm-image-id" name="<?php echo esc_attr( $name ); ?>[image_id]" value="<?php echo esc_attr( $settings['image_id'] ); ?>" />
						<button type="button" class="button" id="pfwm-select-image" data-title="<?php esc_attr_e( 'Select watermark image', 'portfolio-elementor' ); ?>"><?php esc_html_e( 'Select image', 'portfolio-elementor' ); ?></button>
						<button type="button" class="button-link" id="pfwm-remove-image" style="<?php echo $thumb ? '' : 'display: none;'; ?>"><?php esc_html_e( 'Remove', 'portfolio-elementor' ); ?></button>
						<p class="description"><?php esc_html_e( 'A PNG with transparent background works best.', 'portfolio-elementor' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pfwm-position"><?php esc_html_e( 'Position', 'portfolio-elementor' ); ?></label></th>
					<td>
						<select id="pfwm-position" name="<?php echo esc_attr( $name ); ?>[position]">
							<?php foreach ( self::get_positions() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $settings['position'], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pfwm-opacity"><?php esc_html_e( 'Opacity', 'portfolio-elementor' ); ?></label></th>
					<td><input type="range" id="pfwm-opacity" min="10" max="100" step="5" data-pfwm-output="pfwm-opacity-value" name="<?php echo esc_attr( $name ); ?>[opacity]" value="<?php echo esc_attr( $settings['opacity'] ); ?>" /> <span id="pfwm-opacity-value"><?php echo esc_html( $settings['opacity'] ); ?>%</span></td>
				</tr>
				<tr>
					<th scope="row"><label for="pfwm-size"><?php esc_html_e( 'Size', 'portfolio-elementor' ); ?></label></th>
					<td>
						<input type="range" id="pfwm-size" min="5" max="50" step="1" data-pfwm-output="pfwm-size-value" name="<?php echo esc_attr( $name ); ?>[size]" value="<?php echo esc_attr( $settings['size'] ); ?>" /> <span id="pfwm-size-value"><?php echo esc_html( $settings['size'] ); ?>%</span>
						<p class="description"><?php esc_html_e( 'Width of the watermark, as a percentage of the image width.', 'portfolio-elementor' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Apply to', 'portfolio-elementor' ); ?></th>
					<td>
						<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[apply_to]" value="full" <?php checked( $settings['apply_to'], 'full' ); ?> /> <?php esc_html_e( 'Large image only (lightbox / image link)', 'portfolio-elementor' ); ?></label><br />
						<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[apply_to]" value="all" <?php checked( $settings['apply_to'], 'all' ); ?> /> <?php esc_html_e( 'Large image and grid images', 'portfolio-elementor' ); ?></label>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2><?php esc_html_e( 'Preview', 'portfolio-elementor' ); ?></h2>
		<?php
		if ( self::has_mark( $settings ) && '' !== $engine ) {
			$preview_url = add_query_arg(
				array(
					'action'   => 'powerfolio_watermark_preview',
					'_wpnonce' => wp_create_nonce( 'powerfolio_watermark_preview' ),
					'v'        => substr( md5( wp_json_encode( $settings ) ), 0, 8 ),
				),
				admin_url( 'admin-post.php' )
			);
			echo '<p class="description">' . esc_html__( 'Saved settings applied to a sample photo.', 'portfolio-elementor' ) . '</p>';
			echo '<img id="pfwm-preview" src="' . esc_url( $preview_url ) . '" alt="' . esc_attr__( 'Watermark preview', 'portfolio-elementor' ) . '" style="max-width: 640px; width: 100%; height: auto; border: 1px solid #ccc; background: #f0f0f0;" />';
		} else {
			echo '<p class="description">' . esc_html__( 'Set a text or an image and save to see the preview.', 'portfolio-elementor' ) . '</p>';
		}
		?>

		<h2><?php esc_html_e( 'Cache', 'portfolio-elementor' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="powerfolio_watermark_clear_cache" />
			<?php wp_nonce_field( 'powerfolio_watermark_clear_cache' ); ?>
			<p class="description"><?php esc_html_e( 'Watermarked copies are stored in uploads/powerfolio-watermark. New settings create new copies automatically; clear the cache to delete the old ones.', 'portfolio-elementor' ); ?></p>
			<?php submit_button( __( 'Clear watermark cache', 'portfolio-elementor' ), 'secondary', 'pfwm-clear-cache', false ); ?>
		</form>
		</div>
		<?php
	}

	/**
	 * admin-post: clear the cache.
	 */
	public static function handle_clear_cache() {
		if ( ! self::is_pro() || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'portfolio-elementor' ), 403 );
		}
		check_admin_referer( 'powerfolio_watermark_clear_cache' );

		$count = self::clear_cache();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'         => self::PAGE_SLUG,
					'pfwm_cleared' => $count,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Bundled sample photo used by the settings preview.
	 *
	 * Lake Mountain Landscape, by Bonnie Moreland, CC0 1.0:
	 * https://commons.wikimedia.org/wiki/File:Lake_Mountain_Landscape.jpg
	 *
	 * @return string|false Absolute path, or false if the file is missing.
	 */
	public static function get_preview_sample_file() {
		$file = dirname( __DIR__ ) . '/assets/images/watermark-sample.jpg';
		return is_readable( $file ) ? $file : false;
	}

	/**
	 * admin-post: stream a preview of the saved settings on a sample image.
	 */
	public static function handle_preview() {
		if ( ! self::is_pro() || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'portfolio-elementor' ), 403 );
		}
		check_admin_referer( 'powerfolio_watermark_preview' );

		$settings            = self::get_settings();
		$settings['enabled'] = true;

		$source = self::get_preview_sample_file();
		if ( ! $source || ! self::has_mark( $settings ) ) {
			status_header( 404 );
			exit;
		}

		$ext  = strtolower( pathinfo( $source, PATHINFO_EXTENSION ) );
		$tmp = wp_tempnam( 'powerfolio-watermark-preview.' . $ext );
		if ( ! is_string( $tmp ) || '' === $tmp || ! wp_is_writable( dirname( $tmp ) ) ) {
			status_header( 500 );
			exit;
		}
		$dest = $tmp . '.' . $ext;

		if ( ! self::generate( $source, $dest, $settings ) ) {
			wp_delete_file( $tmp );
			status_header( 500 );
			exit;
		}

		$mime = array(
			'jpg'  => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'png'  => 'image/png',
			'webp' => 'image/webp',
		);
		nocache_headers();
		header( 'Content-Type: ' . ( isset( $mime[ $ext ] ) ? $mime[ $ext ] : 'application/octet-stream' ) );
		header( 'Content-Length: ' . filesize( $dest ) );
		readfile( $dest ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		wp_delete_file( $dest );
		wp_delete_file( $tmp );
		exit;
	}
}

if ( function_exists( 'add_action' ) ) {
	Powerfolio_Watermark::init();
}
