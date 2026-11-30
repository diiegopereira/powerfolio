<?php
/**
 * PowerFolio Templates: full portfolio pages.
 *
 * Every page is listed here so the Templates screen can show it. Free pages
 * carry their content (sections). PRO pages only carry name, niche and
 * description; their content lives in pages__premium_only.php, which is not
 * shipped in the Free zip.
 *
 * A page is a list of sections rendered by Powerfolio_Templates_Pages for
 * Gutenberg (core blocks + PowerFolio block) and Elementor (Elementor Free
 * widgets + PowerFolio widget). Section types: hero, about, grid, services,
 * stats, testimonial, cta. "grid" uses a grid template by slug (templates/grids.php).
 * Images are keys of templates/demo-content.php (or of the PRO image list).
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
		'slug'        => 'photographer',
		'name'        => __( 'Photographer', 'portfolio-elementor' ),
		'niche'       => __( 'Photography', 'portfolio-elementor' ),
		'description' => __( 'Full-screen photo hero, a short bio, a masonry portfolio, services, a client quote and a contact call.', 'portfolio-elementor' ),
		'tier'        => 'free',
		'sections'    => array(
			array(
				'type'    => 'hero',
				'variant' => 'cover',
				'image'   => 'waterfall-landscape',
				'eyebrow' => __( 'Landscape & portrait photography', 'portfolio-elementor' ),
				'title'   => __( 'Light, places and the people in them', 'portfolio-elementor' ),
				'text'    => __( 'I photograph quiet landscapes and honest portraits for magazines, brands and families.', 'portfolio-elementor' ),
				'button'  => __( 'See the work', 'portfolio-elementor' ),
			),
			array(
				'type'    => 'about',
				'variant' => 'image-left',
				'image'   => 'gray-haired-man',
				'eyebrow' => __( 'About', 'portfolio-elementor' ),
				'title'   => __( 'Twenty years behind the camera', 'portfolio-elementor' ),
				'text'    => __( 'I started with a borrowed film camera and never stopped. Today I split my time between editorial assignments, commissioned portraits and long walks with a tripod. Every project starts with a conversation and ends with a set of images you will want to print.', 'portfolio-elementor' ),
			),
			array(
				'type'  => 'grid',
				'grid'  => 'soft-masonry',
				'title' => __( 'Selected work', 'portfolio-elementor' ),
				'text'  => __( 'Filter by category to browse the series.', 'portfolio-elementor' ),
			),
			array(
				'type'  => 'services',
				'title' => __( 'What I offer', 'portfolio-elementor' ),
				'items' => array(
					array( 'title' => __( 'Portrait sessions', 'portfolio-elementor' ), 'text' => __( 'Studio or on location, for individuals, couples and teams.', 'portfolio-elementor' ) ),
					array( 'title' => __( 'Editorial', 'portfolio-elementor' ), 'text' => __( 'Stories for magazines and brands, from brief to final selection.', 'portfolio-elementor' ) ),
					array( 'title' => __( 'Fine art prints', 'portfolio-elementor' ), 'text' => __( 'Limited editions printed on archival paper, signed and numbered.', 'portfolio-elementor' ) ),
				),
			),
			array(
				'type'  => 'testimonial',
				'quote' => __( 'The photos captured exactly how that day felt. We still get compliments on them every week.', 'portfolio-elementor' ),
				'name'  => __( 'Laura M.', 'portfolio-elementor' ),
				'role'  => __( 'Client', 'portfolio-elementor' ),
			),
			array(
				'type'   => 'cta',
				'title'  => __( 'Let us plan your session', 'portfolio-elementor' ),
				'text'   => __( 'Tell me about your idea and I will reply within two days.', 'portfolio-elementor' ),
				'button' => __( 'Get in touch', 'portfolio-elementor' ),
			),
		),
	),

	array(
		'slug'        => 'graphic-designer',
		'name'        => __( 'Graphic Designer', 'portfolio-elementor' ),
		'niche'       => __( 'Design', 'portfolio-elementor' ),
		'description' => __( 'Split hero with a project image, numbers, a two-column portfolio, services and a contact call.', 'portfolio-elementor' ),
		'tier'        => 'free',
		'sections'    => array(
			array(
				'type'    => 'hero',
				'variant' => 'split',
				'image'   => 'design-work',
				'eyebrow' => __( 'Graphic designer', 'portfolio-elementor' ),
				'title'   => __( 'Identities, editorial and packaging that people remember', 'portfolio-elementor' ),
				'text'    => __( 'Independent designer helping small brands look as good as they are.', 'portfolio-elementor' ),
				'button'  => __( 'View projects', 'portfolio-elementor' ),
			),
			array(
				'type'  => 'stats',
				'items' => array(
					array( 'value' => '120+', 'label' => __( 'Projects delivered', 'portfolio-elementor' ) ),
					array( 'value' => '9', 'label' => __( 'Years of practice', 'portfolio-elementor' ) ),
					array( 'value' => '14', 'label' => __( 'Design awards', 'portfolio-elementor' ) ),
				),
			),
			array(
				'type'  => 'grid',
				'grid'  => 'two-column-showcase',
				'title' => __( 'Recent projects', 'portfolio-elementor' ),
				'text'  => __( 'A few of the brands I worked with this year.', 'portfolio-elementor' ),
			),
			array(
				'type'    => 'about',
				'variant' => 'image-right',
				'image'   => 'brunette-portrait',
				'eyebrow' => __( 'About me', 'portfolio-elementor' ),
				'title'   => __( 'Simple ideas, carefully made', 'portfolio-elementor' ),
				'text'    => __( 'I believe good design is clear before it is clever. I work directly with founders and small teams, from the first sketch to the files that go to print, so nothing gets lost along the way.', 'portfolio-elementor' ),
			),
			array(
				'type'  => 'services',
				'title' => __( 'Services', 'portfolio-elementor' ),
				'items' => array(
					array( 'title' => __( 'Brand identity', 'portfolio-elementor' ), 'text' => __( 'Logo, type, color and a guide your team can actually use.', 'portfolio-elementor' ) ),
					array( 'title' => __( 'Editorial design', 'portfolio-elementor' ), 'text' => __( 'Books, magazines and reports with a clear reading rhythm.', 'portfolio-elementor' ) ),
					array( 'title' => __( 'Packaging', 'portfolio-elementor' ), 'text' => __( 'Boxes and labels that stand out on the shelf and online.', 'portfolio-elementor' ) ),
				),
			),
			array(
				'type'   => 'cta',
				'title'  => __( 'Have a project in mind?', 'portfolio-elementor' ),
				'text'   => __( 'I am booking new projects for next month.', 'portfolio-elementor' ),
				'button' => __( 'Start a project', 'portfolio-elementor' ),
			),
		),
	),

	array(
		'slug'        => 'agency-minimal',
		'name'        => __( 'Minimal Agency', 'portfolio-elementor' ),
		'niche'       => __( 'Agency', 'portfolio-elementor' ),
		'description' => __( 'Big type hero, a statement, a clean masonry, services, a testimonial and a contact call.', 'portfolio-elementor' ),
		'tier'        => 'free',
		'sections'    => array(
			array(
				'type'    => 'hero',
				'variant' => 'minimal',
				'eyebrow' => __( 'Creative studio', 'portfolio-elementor' ),
				'title'   => __( 'We design brands, websites and campaigns for curious companies.', 'portfolio-elementor' ),
				'text'    => __( 'A small team of designers, writers and developers. Based everywhere, working with everyone.', 'portfolio-elementor' ),
				'button'  => __( 'Our work', 'portfolio-elementor' ),
			),
			array(
				'type'  => 'grid',
				'grid'  => 'minimal-masonry',
				'title' => __( 'Work', 'portfolio-elementor' ),
				'text'  => '',
			),
			array(
				'type'    => 'about',
				'variant' => 'image-right',
				'image'   => 'arched-white-architecture',
				'eyebrow' => __( 'Studio', 'portfolio-elementor' ),
				'title'   => __( 'Small team, close collaboration', 'portfolio-elementor' ),
				'text'    => __( 'No account managers between you and the people doing the work. We keep projects small in number so each one gets the attention it deserves.', 'portfolio-elementor' ),
			),
			array(
				'type'  => 'services',
				'title' => __( 'What we do', 'portfolio-elementor' ),
				'items' => array(
					array( 'title' => __( 'Strategy', 'portfolio-elementor' ), 'text' => __( 'Positioning, naming and messaging.', 'portfolio-elementor' ) ),
					array( 'title' => __( 'Design', 'portfolio-elementor' ), 'text' => __( 'Identity systems, websites and campaigns.', 'portfolio-elementor' ) ),
					array( 'title' => __( 'Development', 'portfolio-elementor' ), 'text' => __( 'Fast, accessible websites you can edit yourself.', 'portfolio-elementor' ) ),
				),
			),
			array(
				'type'  => 'testimonial',
				'quote' => __( 'They understood our business in a week and gave us a brand we are proud of.', 'portfolio-elementor' ),
				'name'  => __( 'Daniel R.', 'portfolio-elementor' ),
				'role'  => __( 'Founder', 'portfolio-elementor' ),
			),
			array(
				'type'   => 'cta',
				'title'  => __( 'Let us work together', 'portfolio-elementor' ),
				'text'   => __( 'Send us a short note about your project.', 'portfolio-elementor' ),
				'button' => __( 'Contact us', 'portfolio-elementor' ),
			),
		),
	),

	/* ------------------------------------------------------------------ */
	/* PRO (content in pages__premium_only.php)                            */
	/* ------------------------------------------------------------------ */

	array( 'slug' => 'architect', 'tier' => 'pro', 'name' => __( 'Architect', 'portfolio-elementor' ), 'niche' => __( 'Architecture', 'portfolio-elementor' ), 'description' => __( 'Concrete and light: cover hero, practice statement, editorial grid and services.', 'portfolio-elementor' ) ),
	array( 'slug' => 'wedding-photographer', 'tier' => 'pro', 'name' => __( 'Wedding Photographer', 'portfolio-elementor' ), 'niche' => __( 'Photography', 'portfolio-elementor' ), 'description' => __( 'Romantic cover hero, story, a gap-less gallery, packages and kind words.', 'portfolio-elementor' ) ),
	array( 'slug' => 'illustrator', 'tier' => 'pro', 'name' => __( 'Illustrator', 'portfolio-elementor' ), 'niche' => __( 'Illustration', 'portfolio-elementor' ), 'description' => __( 'Playful split hero, tilt portfolio, commissions and a contact call.', 'portfolio-elementor' ) ),
	array( 'slug' => 'tattoo-studio', 'tier' => 'pro', 'name' => __( 'Tattoo Studio', 'portfolio-elementor' ), 'niche' => __( 'Tattoo', 'portfolio-elementor' ), 'description' => __( 'Bold cover hero, artists, a protected gallery and booking info.', 'portfolio-elementor' ) ),
	array( 'slug' => 'fashion', 'tier' => 'pro', 'name' => __( 'Fashion', 'portfolio-elementor' ), 'niche' => __( 'Fashion', 'portfolio-elementor' ), 'description' => __( 'Editorial hero, lookbook mosaic, collections and press quote.', 'portfolio-elementor' ) ),
	array( 'slug' => 'interior-designer', 'tier' => 'pro', 'name' => __( 'Interior Designer', 'portfolio-elementor' ), 'niche' => __( 'Interiors', 'portfolio-elementor' ), 'description' => __( 'Calm split hero, approach, card mosaic of rooms and services.', 'portfolio-elementor' ) ),
	array( 'slug' => 'product-ecommerce', 'tier' => 'pro', 'name' => __( 'Product Studio', 'portfolio-elementor' ), 'niche' => __( 'Product / e-commerce', 'portfolio-elementor' ), 'description' => __( 'Product hero, numbers, load-more catalog and studio services.', 'portfolio-elementor' ) ),
	array( 'slug' => '3d-artist', 'tier' => 'pro', 'name' => __( '3D Artist', 'portfolio-elementor' ), 'niche' => __( '3D', 'portfolio-elementor' ), 'description' => __( 'Big type hero, feature mosaic, tools and a client quote.', 'portfolio-elementor' ) ),
	array( 'slug' => 'videomaker', 'tier' => 'pro', 'name' => __( 'Videomaker', 'portfolio-elementor' ), 'niche' => __( 'Video', 'portfolio-elementor' ), 'description' => __( 'Cinematic cover hero, reel grid with pan effect, services and booking.', 'portfolio-elementor' ) ),
	array( 'slug' => 'ui-ux-studio', 'tier' => 'pro', 'name' => __( 'UI/UX Studio', 'portfolio-elementor' ), 'niche' => __( 'Digital product', 'portfolio-elementor' ), 'description' => __( 'Product-minded hero, results, searchable case studies and process.', 'portfolio-elementor' ) ),
	array( 'slug' => 'art-gallery', 'tier' => 'pro', 'name' => __( 'Art Gallery', 'portfolio-elementor' ), 'niche' => __( 'Art', 'portfolio-elementor' ), 'description' => __( 'Gallery cover hero, current show, numbered collection and visit info.', 'portfolio-elementor' ) ),
	array( 'slug' => 'freelancer-minimal', 'tier' => 'pro', 'name' => __( 'Minimal Freelancer', 'portfolio-elementor' ), 'niche' => __( 'Freelancer', 'portfolio-elementor' ), 'description' => __( 'One-person studio: text hero, alternate rows of work and a short bio.', 'portfolio-elementor' ) ),
	array( 'slug' => 'restaurant-food', 'tier' => 'pro', 'name' => __( 'Restaurant & Food', 'portfolio-elementor' ), 'niche' => __( 'Food', 'portfolio-elementor' ), 'description' => __( 'Warm cover hero, the kitchen story, a dish gallery and reservations.', 'portfolio-elementor' ) ),
	array( 'slug' => 'real-estate', 'tier' => 'pro', 'name' => __( 'Real Estate', 'portfolio-elementor' ), 'niche' => __( 'Real estate', 'portfolio-elementor' ), 'description' => __( 'Property split hero, numbers, a filterable listing grid and agents.', 'portfolio-elementor' ) ),
	array( 'slug' => 'event', 'tier' => 'pro', 'name' => __( 'Event', 'portfolio-elementor' ), 'niche' => __( 'Events', 'portfolio-elementor' ), 'description' => __( 'Festival-style cover hero, numbers, past editions grid and tickets call.', 'portfolio-elementor' ) ),
);
