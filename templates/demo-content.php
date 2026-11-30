<?php
/**
 * PowerFolio Templates: Free demo images and demo projects.
 *
 * Images ship in templates/demo/ (CC0 photos, see templates/CREDITS.md).
 * PRO pages add more images from templates/pages__premium_only.php.
 *
 * @package PowerFolio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(

	// key => file (relative to the plugin root) and alt text.
	'images'   => array(
		'waterfall-landscape'       => array( 'file' => 'templates/demo/waterfall-landscape.webp', 'alt' => __( 'Waterfall in a green valley', 'portfolio-elementor' ) ),
		'lake-louise'               => array( 'file' => 'templates/demo/lake-louise.webp', 'alt' => __( 'Lake surrounded by mountains', 'portfolio-elementor' ) ),
		'gray-haired-man'           => array( 'file' => 'templates/demo/gray-haired-man.webp', 'alt' => __( 'Portrait of a gray-haired man', 'portfolio-elementor' ) ),
		'brunette-portrait'         => array( 'file' => 'templates/demo/brunette-portrait.webp', 'alt' => __( 'Portrait of a woman', 'portfolio-elementor' ) ),
		'design-work'               => array( 'file' => 'templates/demo/design-work.webp', 'alt' => __( 'Sketches and design work on a desk', 'portfolio-elementor' ) ),
		'arched-white-architecture' => array( 'file' => 'templates/demo/arched-white-architecture.webp', 'alt' => __( 'White arches', 'portfolio-elementor' ) ),
		'green-living-room'         => array( 'file' => 'templates/demo/green-living-room.webp', 'alt' => __( 'Living room corner with plants', 'portfolio-elementor' ) ),
		'business-watch'            => array( 'file' => 'templates/demo/business-watch.webp', 'alt' => __( 'Wristwatch on a table', 'portfolio-elementor' ) ),
		'fall-fashion'              => array( 'file' => 'templates/demo/fall-fashion.webp', 'alt' => __( 'Fall fashion outfit', 'portfolio-elementor' ) ),
	),

	// Demo portfolio projects (created only when the portfolio is empty).
	'projects' => array(
		array( 'title' => __( 'Valley Light', 'portfolio-elementor' ), 'image' => 'waterfall-landscape', 'category' => __( 'Landscape', 'portfolio-elementor' ) ),
		array( 'title' => __( 'Still Water', 'portfolio-elementor' ), 'image' => 'lake-louise', 'category' => __( 'Landscape', 'portfolio-elementor' ) ),
		array( 'title' => __( 'Arthur', 'portfolio-elementor' ), 'image' => 'gray-haired-man', 'category' => __( 'Portraits', 'portfolio-elementor' ) ),
		array( 'title' => __( 'Marina', 'portfolio-elementor' ), 'image' => 'brunette-portrait', 'category' => __( 'Portraits', 'portfolio-elementor' ) ),
		array( 'title' => __( 'White Arches', 'portfolio-elementor' ), 'image' => 'arched-white-architecture', 'category' => __( 'Spaces', 'portfolio-elementor' ) ),
		array( 'title' => __( 'Green Corner', 'portfolio-elementor' ), 'image' => 'green-living-room', 'category' => __( 'Spaces', 'portfolio-elementor' ) ),
		array( 'title' => __( 'Time Piece', 'portfolio-elementor' ), 'image' => 'business-watch', 'category' => __( 'Product', 'portfolio-elementor' ) ),
		array( 'title' => __( 'Studio Sketches', 'portfolio-elementor' ), 'image' => 'design-work', 'category' => __( 'Product', 'portfolio-elementor' ) ),
		array( 'title' => __( 'Autumn Edit', 'portfolio-elementor' ), 'image' => 'fall-fashion', 'category' => __( 'Fashion', 'portfolio-elementor' ) ),
	),
);
