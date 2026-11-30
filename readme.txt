=== PowerFolio - Portfolio & Image Gallery for Elementor ===
Contributors: rexdot, wppug, dotrex, freemius
Tags: portfolio, image gallery, filterable gallery, elementor, gutenberg
Requires at least: 5.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 3.5.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Filterable portfolio and image gallery for Gutenberg, Elementor and shortcodes. Start from a ready-made template and publish in minutes.

== Description ==

PowerFolio lets you build a portfolio or a filterable image gallery with the editor you already use: the WordPress block editor (Gutenberg), Elementor or shortcodes.

Pick a ready-made template, add your projects or images, set your columns and layout, choose a hover effect, and publish. Every layout is responsive.

[See the live demo](https://powerfoliowp.com/)

= New in 3.5.0 =

* **Works without Elementor.** The PowerFolio blocks and shortcodes work on their own. The Elementor widgets require Elementor 3.5 or later.
* **Templates.** Go to PowerFolio > Templates to insert a ready-made grid: 6 free templates and 12 PRO templates.
* **Watermark (PRO).** Add a text or logo watermark to images in your grids, galleries and carousels. Original files remain untouched.
* **Instagram gallery (PRO).** Use your Instagram posts as the image source for the Image Gallery widget, block or shortcode.
* **Load more, infinite scroll and search (PRO)** for your grids.
* **New hover effects and entrance animations (PRO):** Tilt 3D, Lift and Pan, plus fade, fade up and zoom effects. Visitors who prefer reduced motion see no animation.
* **Image Audit (PRO).** Find PowerFolio images missing alt text and fix them in one screen.
* **AI ready.** PowerFolio supports the WordPress Abilities API (WordPress 6.9+), allowing AI assistants to list portfolio items and categories, read settings, build shortcodes and create draft items.

== Features ==

* Filterable Portfolio block (Gutenberg) and widget (Elementor)
* Filterable Image Gallery block (Gutenberg) and widget (Elementor)
* Shortcodes for any page builder or theme: [powerfolio] and [powerfolio_gallery]
* Ready-made grid templates (6 free)
* Masonry, boxed and packery grids
* 2 to 6 columns
* Category filter with an option to hide the "All" button
* Lightbox for images or a direct link to the project page
* YouTube and Vimeo videos in the lightbox (Elementor Image Gallery widget)
* Hover effects, colors, margins, borders and layout controls
* Lazy loaded images and schema.org ImageGallery structured data
* Works without Elementor
* WordPress Abilities API support (WordPress 6.9+)
* Fully responsive

== PRO Features ==

* 12 additional grid templates
* Grid Builder: set the width and height of each item with responsive controls
* Special grids and extra grid styles
* Portfolio Carousel widget
* More hover effects, including Tilt 3D, Lift and Pan
* Entrance animations for grid items
* Load more button, infinite scroll and text search
* Watermark for images displayed by PowerFolio
* Instagram as an image source
* Image Audit for missing alt text
* Lightbox deep links and image protection (disable right click and drag)
* Show a specific category or any post type in the grid
* Mobile columns and extended styling options

== Demo Videos ==
Getting started with your first portfolio #1
[youtube https://www.youtube.com/watch?v=6wrMp5li8ns&t]

Getting started with your first portfolio #2
[youtube https://www.youtube.com/watch?v=eikLVsTO0yw]

This is a detailed tutorial on how to build a nice portfolio with the plugin
[youtube https://www.youtube.com/watch?v=sJFL3iG1Xjk]

== Beta Features ==
We also have some features that are not the main purpose of the plugin but we can turn into main features of the plugin. E.g.
* Posts Grid Addon/Widget for Elementor
* Woocommerce Products Grid Addon/Widget for Elementor
* 4 Post/Product Grid Styles – Classic, Masonry and 2 creative styles

== POSTS GRID FOR ELEMENTOR WIDGET ==

With this Elementor widget, you can display the content of the “post” post type in a customizable post grid, with several style options.

== PRODUCTS GRID FOR ELEMENTOR WIDGET ==

You can use this Elementor widget to display the products of your Woocommerce store.

= Watermark (PRO) =
Go to Powerfolio > Watermark to add a text or image (logo) watermark to the images displayed by PowerFolio. Choose one of 9 positions or a diagonal tile, the opacity and the size. Apply it to the large image only (lightbox / image link) or also to the grid images.
The original file stays untouched in the media library: PowerFolio creates watermarked copies on demand in `wp-content/uploads/powerfolio-watermark/` and reuses them on the next page loads. Use the "Clear watermark cache" button to delete the copies.
Note: the watermark protects the images shown by PowerFolio. The original file URL from the media library is not changed.

== Installation Instructions / How to use ==
1. Upload `elementor-portfolio` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Click on the "Portfolio" link from the main menu
4. Click on "Add New Item", create your first portfolio content and publish. Create as many posts as you want.
5. Create a new page using Elementor, or edit an existing one
6. Drag and drop the portfolio widget to your page.
7. Customize it using the widget options and publish the page.
8. Done! Your new portfolio is ready!

= How to display the filterable portfolio grid using a shortcode =

The widget will be available in Elementor items. Just drag it to your website and select the customization options :)

You can also use the shortcode to display the portfolio grid on a page/post, or using Gutenberg and other page builders:

[powerfolio]

You can customize it using these options:

* **postsperpage:** Set a number of posts to show (eg: postsperpage="12").
* **showfilter**: Show the category filter on the top of the grid. Options: yes/no. (eg: showfilter="yes").
* **style**: Set the grid style of the portfolio. Options: masonry/box. (eg: style="box").
* **linkto**: Set the link type of the portfolio item. If is set to image, it will open the Featured Image on a lightbox. Options: image/project. (eg: linkto="image").
* **columns**: Set the columns per row of the portfolio grid. Options: 2/3/4. (eg: columns="4").
* **margin**: Choose if you want a margin between the items or no. Options: yes/no. (eg: margin="no").
* **pagination** (PRO): Enable pagination. Options: true/empty. (eg: pagination="true").
* **pagination_postsperpage** (PRO): Items per page, or items revealed per "Load more" step (eg: pagination_postsperpage="6").
* **pagination_type** (PRO): How the pagination works. Options: numbers (default) / load_more / infinite. Ignored in the free version. (eg: pagination_type="load_more").
* **load_more_text** (PRO): Text of the "Load more" button. Default: "Load more". (eg: load_more_text="Show more").
* **showsearch** (PRO): Show a search box above the filter that filters the items by title and category. Options: yes/no. Default: no. (eg: showsearch="yes").
* **search_placeholder** (PRO): Placeholder of the search box. (eg: search_placeholder="Search projects").
* **schema**: Add schema.org ImageGallery structured data (JSON-LD) for the grid images. Options: yes/no. Default: yes. (eg: schema="no").
* **deeplink** (PRO): Update the page URL when a lightbox item is opened, so the link opens the same item. Options: yes/no. Default: no. (eg: deeplink="yes").
* **protect** (PRO): Block right click and image dragging on the grid images and their lightbox. Options: yes/no. Default: no. (eg: protect="yes").
* **protect_message** (PRO): Optional message shown when someone right clicks a protected image. Default: empty (no message). (eg: protect_message="All rights reserved").
* **hover**: Hover effect style (eg: hover="hover1"). PRO styles include hover23 (Tilt 3D), hover24 (Lift) and hover25 (Pan).
* **entrance**: (PRO) Animates the items when they enter the screen. Options: none/fade/fade_up/zoom. Default: none. (eg: entrance="fade_up"). Disabled automatically for visitors who prefer reduced motion.

**Example with the "Load more" button (PRO):**

[powerfolio postsperpage="12" pagination="true" pagination_type="load_more" pagination_postsperpage="4" load_more_text="Show more"]

Images are lazy loaded by default. Developers can turn it off with the `powerfolio_lazy_load` filter (eg: add_filter( 'powerfolio_lazy_load', '__return_false' );).

**Example of a complete shortcode:**

[powerfolio postsperpage="12" type="no" showfilter="yes" style="masonry" linkto="image" columns="4" margin="no"]

**Example of a complete shortcode without the set properties:**
[powerfolio postsperpage="" showfilter="" style="" linkto="" columns="" margin=""]

= Instagram gallery (PRO) =

The Image Gallery (Elementor widget and Gutenberg block) has an "Images source" option: Media library (default) or Instagram. Add your Instagram access token in Powerfolio > Instagram first (Business or Creator account, token generated in your own Meta app).

You can also show the Instagram gallery with a shortcode:

[powerfolio_gallery source="instagram"]

* **source**: Images source. Only "instagram" is available in this shortcode (eg: source="instagram").
* **instagram_limit**: Number of posts to show, from 1 to 50. Default 12 (eg: instagram_limit="9").
* **instagram_link**: What happens when an image is clicked. Options: lightbox/instagram. "lightbox" opens the image in the lightbox, "instagram" opens the post on Instagram in a new tab. Videos always open the post. Default lightbox (eg: instagram_link="instagram").
* **style**: Grid style. Options: box/masonry and the PRO grids. Default box.
* **columns**: Columns per row. Options: 2/3/4/5/6. Default 3.
* **margin**: Margin between the items. Options: yes/no. Default yes.
* **hover**: Hover effect (eg: hover="hover1").
* **zoom_effect**: Zoom on hover. Options: yes/no. Default no.
* **hide_item_title**: Hide the caption over the image. Options: yes/no. Default no.

**Example:**

[powerfolio_gallery source="instagram" instagram_limit="9" instagram_link="lightbox" columns="3"]

Privacy: the images are loaded from the Instagram (Meta) servers. A suggested text is added to Settings > Privacy > Policy Guide.

== Frequently Asked Questions ==

= Do I need Elementor? =
No. Since version 3.5.0, PowerFolio works with the WordPress block editor (Gutenberg) and with shortcodes on its own. If you use Elementor, the PowerFolio widgets require Elementor 3.5 or later.

= Can I use PowerFolio with another page builder or theme? =
Yes. Use the [powerfolio] shortcode for portfolios and the [powerfolio_gallery] shortcode for the Instagram gallery (PRO). Shortcode options are listed below.

= Where are the templates? =
In your WordPress admin, go to PowerFolio > Templates. Free templates can be used immediately. PRO templates require a PRO license.

= Does the watermark change my original images? =
No. PowerFolio creates watermarked copies in wp-content/uploads/powerfolio-watermark/ and keeps the original media library files untouched. The direct file URL of the original upload is not protected.

= What do I need for the Instagram gallery? =
A Business or Creator Instagram account and an access token generated in your own Meta app. Enter the token under PowerFolio > Instagram. Images are loaded directly from Instagram servers.

= Is there a PRO version? =
Yes. The PRO version adds the features listed under "PRO Features". You can upgrade from the PowerFolio menu in your WordPress admin.

== Screenshots ==

1. **Portfolio Elementor Widget.** Showcase your work to your audience with a premium portfolio grid.


== Changelog ==
1.0.1 - Initial Release
1.1 - Added Gutenberg Editor to the Portfolio post type / Changed the post type label to "Portfolio" / Added "Freemius" / Fixed 404 errors on portfolio after activation
1.2 - Updated the admin page /  Fixed some issues / PRO version release
1.2.5 - Added video tutorial / Fixed issue with taxonomies and gutenberg / updated freemius SDK 
1.2.6 - Small Fixes / Added a new "Height" control for the boxed grid / Enabled Elementor editor by default for Portfolio Post Type
1.2.7 - Added height control for boxed layout / Added hover effects for the free version / Added 5 and 6 columns option / Small Fixes
1.2.8 - Added margin size control / Added hover effects for the free version / Added white background for transparent PNG's
1.2.9 - Added "All categories" text button / Added "Black and White" hover effect for PRO Version / Fixed Small Issues
2.0 - Added Elementor Image Gallery widget /  Added WordPress filters to the gallery filter / Added Grid Builder (PRO version only) / Added ImageLoaded to javascript / Added packery layout
2.1 - Added Product Grid and Post Grid Widgets
2.1.4 - Added item description for gallery widget
2.1.5 - Added .POT file
2.1.6 - Added option to hide the "All" button (free version) / Added "mobile columns" customization option for PRO version
2.1.7 - Updated Freemius SDK / Fixed error with $portfoliocolumns_mobile/ fixed error in powerfolio_shortcodes.php file
2.1.8 - Fixed issue with jQuery / Added option to use the Elementor native lightbox / Added next/prev buttons on Powerfolio lightbox
2.1.9 - Added border and border-color customization option for items. 
2.2 - Fixed conflicts between simple lightbox and elementor lightbox / Added filter option to completely disable simple lightbox / fixed small css glitches 
2.2.1 - Enabled more than 1 category on "display specific categories" mode
2.3 - Added filters on Portfolio CPT register class / Added option to hide item title and item description / Small UX improvements on the widget edit  / Updated Freemius SDK
2.3.1 - Added validation for shortcode attributes (security fix) / Updated Freemius SDK / Added the "Title Displayed 1" mode for the portfolio grid 
2.3.2 - Added sanitization to attributes and shortcodes (security fix)
2.3.3 - Updated JS libraries (Isotope/OwlCarousel)
2.3.4 - Updated Freemius SDK / Added 2 new hover options / Added PT-BR and Spanish translations
3.0 - Updated Freemius SDK / Major refactoring / Added gutenberg block for Portfolio and Image Gallery / New hover effects 
3.0.1 - Hotfixes for PHP warnings 
3.0.2 - Fix for error when elementor is disabled / hotfix for PHP 8 warning
3.0.3 - Freemius update / hotfix for a PHP error on upgrade
3.1 - Added the paginated grid feature
3.1.1 - Security Hotfix
3.1.2 - Update Freemius SDK / Fixed Undefined array key “pagination_postsperpage” PHP error
3.1.4 - Fixed issues with latest WP update / Updated Freemius SDK
3.2.0 - Added video lightbox support for YouTube and Vimeo / Improved security for Custom JS fields / Fixed lightbox conflicts / Restricted Custom JS field to administrators only
3.2.1 - Added Hover Image feature for Image Gallery widget / Added optional hover image field with smooth transition effect / Security fix
3.2.2 - Removed Custom JS Feature / Updated Freemius SDK
3.2.3 - Security Hotfix
3.2.4 - Added responsive controls for Grid Builder (PRO) / Added pixel support for border radius controls / Fixed Grid Builder mobile compatibility / Added Custom vs Automatic mobile layout modes / Improved CSS specificity and box-sizing for Grid Builder
3.2.5 - Added new grid: Alternate Rows 1 (PRO) / Grid Builder Improvements (PRO)  / Added pagination for grid builder and custom grids (PRO) / Small code improvements
3.2.7 - IMPORTANT: now requires Elementor 3.5 or later. Please update Elementor before updating PowerFolio, or your portfolio widgets will stop rendering until Elementor is updated. / WordPress 7.0 compatibility (tested up to 7.0) / Updated deprecated Elementor widget registration APIs / Fixed deprecated ServerSideRender import in Gutenberg blocks / Bumped minimum requirements (WordPress 5.0, Elementor 3.5) / Added pagination support to the Image Gallery widget / Fixed video lightbox size on mobile devices / Fixed upgrade box contrast in the Elementor editor dark mode / Grid Builder & Fixed Layout fixes (race conditions on rapid filter/pagination, resize and filter positioning) / Fixed Style 22 clickable text and icon / Fixed masonry image glitch / Added item icon control / Added integration hooks for addons
3.2.8 - Security: Harden Gutenberg block attribute sanitization (thanks to Rahid Zahirov for the responsible disclosure) / Tested up to WordPress 7.1
3.2.9 - Updated Freemius SDK to the latest version
3.2.10 - Updated Freemius SDK to the latest version
3.5.0 - Elementor is no longer required to activate PowerFolio: the Gutenberg blocks and shortcodes work on their own (the Elementor widgets still need Elementor 3.5 or later) / New: Templates, ready-made grid templates you can insert in one click (6 free, 12 PRO) / New: Page templates, full portfolio pages with demo content you can create in one click in Gutenberg or Elementor (3 free, 15 PRO) / New: Watermark (PRO), add a text or logo watermark to the images of your grids, galleries and carousels without changing the original files / New: Instagram as an images source for the Image Gallery widget, block and shortcode (PRO) / New: Load more button, infinite scroll and text search for the grids (PRO) / New: Lazy loading, attachment alt text and schema.org structured data for the grid images, plus lightbox deep links and image protection (PRO) / New: Hover effects Tilt 3D, Lift and Pan and entrance animations for the grid items (PRO), respecting reduced motion / New: Image Audit (PRO), find PowerFolio images without alt text and fix them in one screen / New: WordPress Abilities API support (WordPress 6.9+), so AI assistants can list and manage portfolio items / New: Build with AI page and Llamly AI integration links in the panel / New: Powerfolio Pro + Llamly AI Pro bundle on the upgrade page / Tested up to WordPress 7.1 and Elementor 4.4

== Upgrade Notice ==

= 3.5.0 =
Elementor is no longer required. Adds templates, watermark (PRO), Instagram gallery (PRO), load more and search (PRO), new hover effects, and Image Audit (PRO).
