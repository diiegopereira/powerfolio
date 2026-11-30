<?php
/**
 * PowerFolio Templates: ready-made portfolio grids.
 *
 * Free templates carry their settings here. PRO templates only carry what the
 * Templates screen needs to show them (name, description, thumbnail); their
 * settings live in grids__premium_only.php, which is not shipped in the Free zip.
 *
 * Settings use the canonical keys of Powerfolio_Templates::get_settings_map().
 *
 * @package PowerFolio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(

	/* ------------------------------------------------------------------ */
	/* Free                                                                 */
	/* ------------------------------------------------------------------ */

	array(
		'slug'        => 'classic-boxes',
		'name'        => __( 'Classic Boxes', 'portfolio-elementor' ),
		'description' => __( 'Three columns of same-size boxes, category filter and the info sliding in from the bottom.', 'portfolio-elementor' ),
		'tier'        => 'free',
		'widget'      => 'portfolio',
		'settings'    => array(
			'style'        => 'box',
			'columns'      => '3',
			'margin'       => true,
			'hover'        => 'hover1',
			'linkto'       => 'project',
			'postsperpage' => 12,
			'showfilter'   => true,
			'showallbtn'   => true,
			'tax_text'     => 'All',
		),
	),

	array(
		'slug'        => 'soft-masonry',
		'name'        => __( 'Soft Masonry', 'portfolio-elementor' ),
		'description' => __( 'Masonry in three columns that keeps the image proportions, with a soft hover from the top.', 'portfolio-elementor' ),
		'tier'        => 'free',
		'widget'      => 'portfolio',
		'settings'    => array(
			'style'        => 'masonry',
			'columns'      => '3',
			'margin'       => true,
			'hover'        => 'hover2',
			'linkto'       => 'project',
			'postsperpage' => 12,
			'showfilter'   => true,
			'showallbtn'   => true,
			'tax_text'     => 'All',
		),
	),

	array(
		'slug'        => 'seamless-gallery',
		'name'        => __( 'Seamless Gallery', 'portfolio-elementor' ),
		'description' => __( 'Four columns without gaps, like a photo wall. Clicking an item opens the lightbox.', 'portfolio-elementor' ),
		'tier'        => 'free',
		'widget'      => 'portfolio',
		'settings'    => array(
			'style'        => 'box',
			'columns'      => '4',
			'margin'       => false,
			'hover'        => 'simple',
			'linkto'       => 'image',
			'postsperpage' => 12,
			'showfilter'   => true,
			'showallbtn'   => true,
			'tax_text'     => 'All',
		),
	),

	array(
		'slug'        => 'two-column-showcase',
		'name'        => __( 'Two-Column Showcase', 'portfolio-elementor' ),
		'description' => __( 'Big images in two columns with the title always visible. Good for case studies.', 'portfolio-elementor' ),
		'tier'        => 'free',
		'widget'      => 'portfolio',
		'settings'    => array(
			'style'        => 'masonry',
			'columns'      => '2',
			'margin'       => true,
			'hover'        => 'hover16',
			'linkto'       => 'project',
			'postsperpage' => 12,
			'showfilter'   => true,
			'showallbtn'   => true,
			'tax_text'     => 'All',
		),
	),

	array(
		'slug'        => 'minimal-masonry',
		'name'        => __( 'Minimal Masonry', 'portfolio-elementor' ),
		'description' => __( 'Four-column masonry with a clean, simple hover. Lets the images speak.', 'portfolio-elementor' ),
		'tier'        => 'free',
		'widget'      => 'portfolio',
		'settings'    => array(
			'style'        => 'masonry',
			'columns'      => '4',
			'margin'       => true,
			'hover'        => 'simple',
			'linkto'       => 'image',
			'postsperpage' => 12,
			'showfilter'   => true,
			'showallbtn'   => true,
			'tax_text'     => 'All',
		),
	),

	array(
		'slug'        => 'content-cards',
		'name'        => __( 'Content Cards', 'portfolio-elementor' ),
		'description' => __( 'Three columns of boxes with the title and category visible on the image, and a centered filter.', 'portfolio-elementor' ),
		'tier'        => 'free',
		'widget'      => 'portfolio',
		'settings'    => array(
			'style'        => 'box',
			'columns'      => '3',
			'margin'       => true,
			'hover'        => 'hover17',
			'linkto'       => 'project',
			'postsperpage' => 12,
			'showfilter'   => true,
			'showallbtn'   => true,
			'tax_text'     => 'All work',
		),
	),

	/* ------------------------------------------------------------------ */
	/* PRO (settings in grids__premium_only.php)                            */
	/* ------------------------------------------------------------------ */

	array(
		'slug'        => 'tilt-showcase',
		'name'        => __( 'Tilt Showcase', 'portfolio-elementor' ),
		'description' => __( 'Special Grid 1 with the 3D Tilt hover and a fade-up entrance animation.', 'portfolio-elementor' ),
		'tier'        => 'pro',
		'widget'      => 'portfolio',
	),

	array(
		'slug'        => 'lift-load-more',
		'name'        => __( 'Lift Cards + Load More', 'portfolio-elementor' ),
		'description' => __( 'Three columns with the Lift hover. Shows 6 projects and a "Load more" button.', 'portfolio-elementor' ),
		'tier'        => 'pro',
		'widget'      => 'portfolio',
	),

	array(
		'slug'        => 'pan-justified',
		'name'        => __( 'Pan Justified', 'portfolio-elementor' ),
		'description' => __( 'Justified rows with the Pan hover, which moves the image with the mouse.', 'portfolio-elementor' ),
		'tier'        => 'pro',
		'widget'      => 'portfolio',
	),

	array(
		'slug'        => 'numbered-pages',
		'name'        => __( 'Numbered Pages', 'portfolio-elementor' ),
		'description' => __( 'Four columns of boxes split in pages of 8 projects, with numbered pagination.', 'portfolio-elementor' ),
		'tier'        => 'pro',
		'widget'      => 'portfolio',
	),

	array(
		'slug'        => 'infinite-masonry',
		'name'        => __( 'Infinite Masonry', 'portfolio-elementor' ),
		'description' => __( 'Gap-less masonry that loads more projects as the visitor scrolls (infinite scroll).', 'portfolio-elementor' ),
		'tier'        => 'pro',
		'widget'      => 'portfolio',
	),

	array(
		'slug'        => 'searchable-portfolio',
		'name'        => __( 'Searchable Portfolio', 'portfolio-elementor' ),
		'description' => __( 'Search box combined with the category filter, and a zoom-in hover with a framed description.', 'portfolio-elementor' ),
		'tier'        => 'pro',
		'widget'      => 'portfolio',
	),

	array(
		'slug'        => 'feature-mosaic',
		'name'        => __( 'Feature Mosaic', 'portfolio-elementor' ),
		'description' => __( 'Special Grid 2 mosaic with a zoom entrance animation.', 'portfolio-elementor' ),
		'tier'        => 'pro',
		'widget'      => 'portfolio',
	),

	array(
		'slug'        => 'editorial-grid',
		'name'        => __( 'Editorial Grid', 'portfolio-elementor' ),
		'description' => __( 'Special Grid 3 with zoom-in hover and a fade entrance animation.', 'portfolio-elementor' ),
		'tier'        => 'pro',
		'widget'      => 'portfolio',
	),

	array(
		'slug'        => 'card-mosaic',
		'name'        => __( 'Card Mosaic', 'portfolio-elementor' ),
		'description' => __( 'Special Grid 4 with an info card that slides in from the left.', 'portfolio-elementor' ),
		'tier'        => 'pro',
		'widget'      => 'portfolio',
	),

	array(
		'slug'        => 'alternate-rows',
		'name'        => __( 'Alternate Rows', 'portfolio-elementor' ),
		'description' => __( 'Rows that alternate wide and narrow items, with a card from the bottom on hover.', 'portfolio-elementor' ),
		'tier'        => 'pro',
		'widget'      => 'portfolio',
	),

	array(
		'slug'        => 'grid-builder-magazine',
		'name'        => __( 'Magazine (Grid Builder)', 'portfolio-elementor' ),
		'description' => __( 'Custom layout made with the Grid Builder: big and small items mixed like a magazine. Elementor only.', 'portfolio-elementor' ),
		'tier'        => 'pro',
		'widget'      => 'portfolio',
		'surfaces'    => array( 'elementor' ),
	),

	array(
		'slug'        => 'protected-gallery',
		'name'        => __( 'Protected Gallery', 'portfolio-elementor' ),
		'description' => __( 'Gap-less five-column masonry where each photo turns black and white on hover, with image protection and deep links to the lightbox items.', 'portfolio-elementor' ),
		'tier'        => 'pro',
		'widget'      => 'portfolio',
	),
);
