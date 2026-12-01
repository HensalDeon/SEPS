<?php
/**
 * `wp seps seed` — loads the approved design content into a fresh install.
 *
 * @package SEPS\Core
 */

namespace SEPS\Core\CLI;

use WP_CLI;

defined( 'ABSPATH' ) || exit;

/**
 * Seeds pages (sitemap), menus, Site Settings, home page sections, news posts,
 * testimonials and FAQs using the copy and imagery from the Figma design.
 *
 * Idempotent: every seeded item is tagged with a seed key and updated in place
 * on subsequent runs, so the command is safe to repeat.
 */
final class Seed_Command {

	private const SEED_META = '_seps_seed_key';

	/**
	 * Alt text of demo images used by several steps (photo() keeps them the
	 * same everywhere: the importer rewrites the alt text on every use).
	 */
	private const ALTS = array(
		'about-primary.jpg'            => 'Smiling student holding books with classmates',
		'about-secondary.jpg'          => 'Student shooting a basketball outdoors',
		'facility-1.jpg'               => 'Science laboratory glassware',
		'facility-2.jpg'               => 'Robotic arm in the computer science lab',
		'facility-3.jpg'               => 'Indoor sports hall',
		'facility-4.jpg'               => 'Library bookshelves and reading tables',
		'facility-5.jpg'               => 'Students raising hands in a science class',
		'facility-6.jpg'               => 'Student gardening in the organic farm',
		'faq.jpg'                      => 'Two students listening attentively in class',
		'footer.jpg'                   => 'Smiling young student drawing in class',
		'hero.jpg'                     => 'Young student concentrating on a drawing in class',
		'love-uae-hero.jpg'            => 'Teacher helping students with their writing in class',
		'love-uae-art-1.jpg'           => 'Student drawing of the Burj Khalifa, a mosque and the UAE flag',
		'love-uae-art-2.jpg'           => 'Pencil drawing of Global Village with Arabic lettering',
		'love-uae-art-3.jpg'           => 'Illustrated map of UAE landmarks',
		'love-uae-art-4.jpg'           => 'UAE social studies poster with the national emblem, an oryx and a traditional dish',
		'love-uae-art-5.jpg'           => 'Pencil sketch of the UAE flag for National Day',
		'love-uae-art-6.jpg'           => '“I love UAE” drawing with jets, a dome and a child waving the flag',
		'love-uae-art-7.jpg'           => 'Colourful painting of UAE landmarks',
		'love-uae-art-8.jpg'           => 'Arabic calligraphy in the colours of the UAE flag',
		'love-uae-art-9.jpg'           => 'Drawing of the UAE map in flag colours with the year 2024',
		'love-uae-art-10.jpg'          => 'National Identity project poster with photos of UAE landmarks',
		'nav-feature-about.jpg'        => 'Smiling young student in class',
		'nav-feature-academics.jpg'    => 'Student shooting a basketball at an outdoor court',
		'nav-feature-admissions.jpg'   => 'Young children building with blocks at a classroom table',
		'nav-feature-contact.jpg'      => 'Smiling students with books in a corridor',
		'nav-feature-news.jpg'         => 'Teacher presenting to students in an art room',
		'nav-feature-student-life.jpg' => 'Mother hugging her children at the school gate',
		'news-4.jpg'                   => 'Students playing football on the school field',
		'news-events-gallery-1.jpg'    => 'Empty classroom with desks and a chalkboard',
		'news-events-gallery-2.jpg'    => 'Students raising their hands in class',
		'news-events-gallery-3.jpg'    => 'Students listening in a lecture hall',
		'news-events-hero.jpg'         => 'Young children raising their hands in class',
		'news-flag-day.jpg'            => 'Student smiling at his desk in a lecture hall',
		'program-primary.jpg'          => 'Teacher high-fiving a primary student',
		'student-life-activities.jpg'  => 'Young student drawing with a pencil',
		'student-life-campus.jpg'      => 'The Sunrise English Private School building',
		'student-life-council-1.jpg'   => 'Utsukta Gurung',
		'student-life-council-2.jpg'   => 'Annmiya Aby',
		'student-life-council-3.jpg'   => 'Samit TV',
		'student-life-council-4.jpg'   => 'Shreyas Sanil',
		'student-life-hero.jpg'        => 'Young graduate in cap and gown making a heart with her hands',
		'student-life-year-1.jpg'      => 'Curved library bookshelves',
		'student-life-year-2.jpg'      => 'Students working in a classroom',
		'student-life-year-3.jpg'      => 'Graduates throwing their caps in the air',
	);

	/**
	 * "School Clinic" strip under the facilities photos (Home, Resources).
	 */
	private const CLINIC = array(
		'School Clinic',
		'A licensed on-site clinic that looks after students’ health, first aid and wellbeing throughout the school day.',
	);

	/**
	 * Attachment IDs keyed by seed key ("image:file.jpg", "document:file.pdf").
	 *
	 * @var array<string,int>
	 */
	private array $attachments = array();

	/**
	 * Page IDs keyed by seed key.
	 *
	 * @var array<string,int>
	 */
	private array $pages = array();

	/**
	 * Team term IDs keyed by slug.
	 *
	 * @var array<string,int>
	 */
	private array $teams = array();

	/**
	 * Steps in run order: key => label.
	 */
	private const STEPS = array(
		'identity'     => 'Site identity',
		'pages'        => 'Pages',
		'reading'      => 'Reading & permalink settings',
		'settings'     => 'Site Settings',
		'testimonials' => 'Testimonials',
		'faqs'         => 'FAQs',
		'posts'        => 'News posts',
		'menus'        => 'Menus (header dropdowns, top bar, footer)',
		'home'         => 'Home page sections',
		'staff'        => 'Staff',
		'about'        => 'About page',
		'academics'    => 'Academics page',
		'admissions'   => 'Admissions page',
		'student-life' => 'Student Life page',
		'news-events'  => 'News & Events page',
		'all-news'     => 'All News page (posts page) and article sidebar',
		'reports'      => 'Activity Reports page',
		'love-for-uae' => 'Love for the UAE page',
		'gallery'      => 'Photo Gallery page and albums',
		'contact'      => 'Contact page',
		'careers'      => 'Careers page',
		'resources'    => 'Resources page',
		'registration' => 'Register Now page (registration form)',
		'careers-application' => 'Careers Application page (application form)',
		'legal'        => 'Privacy Policy and Terms & Conditions pages',
		'confirmations' => 'Thank-you pages after sending a form',
	);

	/**
	 * Seed demo content for local development and design review.
	 *
	 * Seeded items are updated in place, so re-running a step overwrites any
	 * edits made to those items. Use --only to run just the steps you need.
	 *
	 * ## OPTIONS
	 *
	 * [--only=<steps>]
	 * : Comma-separated steps to run (default: all). Available: identity,
	 * pages, reading, settings, testimonials, faqs, posts, menus (after
	 * posts), home, staff, about, academics, admissions, student-life,
	 * news-events, all-news, reports, love-for-uae, gallery, contact, careers,
	 * resources, registration, careers-application, legal, confirmations.
	 *
	 * ## EXAMPLES
	 *
	 *     # Fresh site: everything.
	 *     wp seps seed
	 *
	 *     # Existing site: add the About page content only.
	 *     wp seps seed --only=staff,about
	 *
	 *     # Existing site: the December 2026 design update (dropdown menus,
	 *     # new sections and pages), keeping testimonials, FAQs, staff and Careers.
	 *     wp seps seed --only=pages,reading,settings,posts,menus,home,about,academics,admissions,student-life,news-events,all-news,reports,love-for-uae,gallery,contact,resources,registration,careers-application,legal,confirmations
	 *
	 * @param array<int,string>    $args       Positional arguments (unused).
	 * @param array<string,string> $assoc_args Associative arguments.
	 */
	public function __invoke( array $args, array $assoc_args ): void {
		if ( ! function_exists( 'update_field' ) ) {
			WP_CLI::error( 'Secure Custom Fields must be installed and active: wp plugin install secure-custom-fields --activate' );
		}

		if ( 'seps' !== get_template() ) {
			WP_CLI::warning( 'The SEPS theme is not active. Activate it first (wp theme activate seps) so the home page fields exist.' );
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$only = isset( $assoc_args['only'] ) ? array_filter( array_map( 'trim', explode( ',', $assoc_args['only'] ) ) ) : array_keys( self::STEPS );

		$unknown = array_diff( $only, array_keys( self::STEPS ) );
		if ( $unknown ) {
			WP_CLI::error( sprintf( 'Unknown step(s): %s. Available: %s', implode( ', ', $unknown ), implode( ', ', array_keys( self::STEPS ) ) ) );
		}

		// Later steps need the seeded page IDs even when pages aren't re-seeded.
		if ( ! in_array( 'pages', $only, true ) ) {
			$this->index_pages();
		}

		$handlers = array(
			'identity'     => fn() => $this->seed_identity(),
			'pages'        => fn() => $this->seed_pages(),
			'reading'      => fn() => $this->seed_reading_settings(),
			'menus'        => fn() => $this->seed_menus(),
			'settings'     => fn() => $this->seed_site_settings(),
			'testimonials' => fn() => $this->seed_testimonials(),
			'faqs'         => fn() => $this->seed_faqs(),
			'posts'        => fn() => $this->seed_posts(),
			'home'         => fn() => $this->seed_front_page(),
			'staff'        => fn() => $this->seed_staff(),
			'about'        => fn() => $this->seed_about(),
			'academics'    => fn() => $this->seed_academics(),
			'admissions'   => fn() => $this->seed_admissions(),
			'student-life' => fn() => $this->seed_student_life(),
			'news-events'  => fn() => $this->seed_news_events(),
			'all-news'     => fn() => $this->seed_all_news(),
			'reports'      => fn() => $this->seed_reports(),
			'love-for-uae' => fn() => $this->seed_love_for_uae(),
			'gallery'      => fn() => $this->seed_gallery(),
			'contact'      => fn() => $this->seed_contact(),
			'careers'      => fn() => $this->seed_careers(),
			'resources'    => fn() => $this->seed_resources(),
			'registration' => fn() => $this->seed_registration(),
			'careers-application' => fn() => $this->seed_careers_application(),
			'legal'        => fn() => $this->seed_legal(),
			'confirmations' => fn() => $this->seed_confirmations(),
		);

		foreach ( self::STEPS as $key => $label ) {
			if ( in_array( $key, $only, true ) ) {
				$this->step( $label, $handlers[ $key ] );
			}
		}

		WP_CLI::success( sprintf( 'Done. Visit %s', home_url( '/' ) ) );
	}

	/*
	 * -------------------------------------------------------------------------
	 * Steps
	 * -------------------------------------------------------------------------
	 */

	/**
	 * Site title, tagline and logo.
	 */
	private function seed_identity(): void {
		update_option( 'blogname', 'Sunrise English Private School' );
		update_option( 'blogdescription', 'Abu Dhabi' );
		set_theme_mod( 'custom_logo', $this->image( 'logo.png', 'Sunrise English Private School emblem' ) );
	}

	/**
	 * Top-level pages from the Figma sitemap.
	 *
	 * Most sitemap sub-items (e.g. About → Vision & Mission, Leadership) are
	 * sections on their page, reached from the header dropdowns. News &
	 * Events has four real sub-pages (All News, Love for UAE, Activity
	 * Reports, Photo Gallery). The thank-you pages are opened by the forms
	 * after sending. Pages seeded by earlier versions that are no longer in
	 * this list are moved to the Trash.
	 */
	private function seed_pages(): void {
		$pages = array(
			'home'           => 'Home',
			'about'          => 'About',
			'academics'      => 'Academics',
			'admissions'     => 'Admissions',
			'student-life'   => 'Student Life',
			'news-events'    => 'News & Events',
			'contact'        => 'Contact',
			'register-now'   => 'Register Now',
			'resources'      => 'Resources',
			'careers'        => 'Careers',
			'careers-application' => 'Careers Application',
			'privacy-policy' => 'Privacy Policy',
			'terms'          => 'Terms & Conditions',
			// Sub-pages of News & Events.
			'all-news'       => array( 'All News', 'news-events' ),
			'love-for-uae'   => array( 'Love for the UAE', 'news-events' ),
			'reports'        => array( 'Activity Reports', 'news-events' ),
			'photo-gallery'  => array( 'Photo Gallery', 'news-events' ),
			// Thank-you pages (not in menus; hidden from search engines).
			'registration-submitted' => 'Registration Submitted',
			'enquiry-sent'           => 'Enquiry Sent',
			'application-submitted'  => 'Application Submitted',
		);

		$this->adopt_privacy_page();

		$order = 0;
		foreach ( $pages as $key => $title ) {
			[ $title, $parent ] = is_array( $title ) ? $title : array( $title, '' );
			$this->page( $key, $title, ++$order, $parent );
		}

		// WordPress' privacy tools (Settings → Privacy) use the seeded page.
		update_option( 'wp_page_for_privacy_policy', $this->pages['privacy-policy'] );

		// Retire pages from earlier seeds that are no longer in the sitemap.
		$seeded = get_posts(
			array(
				'post_type'        => 'page',
				'post_status'      => 'any',
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'meta_key'         => self::SEED_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- CLI only.
				'suppress_filters' => true,
			)
		);

		foreach ( $seeded as $id ) {
			if ( ! isset( $pages[ (string) get_post_meta( $id, self::SEED_META, true ) ] ) ) {
				wp_trash_post( $id );
				WP_CLI::log( sprintf( '  Moved obsolete page to Trash: %s', get_the_title( $id ) ) );
			}
		}

		// Remove WordPress' default sample content (moved to Trash, recoverable).
		foreach ( array( 'hello-world' => 'post', 'sample-page' => 'page' ) as $slug => $type ) {
			$default = get_page_by_path( $slug, OBJECT, $type );
			if ( $default && ! get_post_meta( $default->ID, self::SEED_META, true ) ) {
				wp_trash_post( $default->ID );
			}
		}
	}

	/**
	 * Use one Privacy Policy page.
	 *
	 * WordPress creates a draft "Privacy Policy" page on install that holds the
	 * `privacy-policy` slug, so a second seeded page would end up at
	 * /privacy-policy-2/. Adopt WordPress' page instead; on sites seeded before
	 * this fix (both pages exist), trash WordPress' untouched draft so the
	 * seeded page gets the clean slug (trashed posts release their slug).
	 */
	private function adopt_privacy_page(): void {
		$core   = (int) get_option( 'wp_page_for_privacy_policy' );
		$seeded = $this->find( 'page', 'privacy-policy' );

		if ( ! $core || $core === $seeded || ! get_post( $core ) || 'trash' === get_post_status( $core ) ) {
			return;
		}

		if ( ! $seeded ) {
			update_post_meta( $core, self::SEED_META, 'privacy-policy' );
			return;
		}

		if ( 'draft' === get_post_status( $core ) ) {
			wp_trash_post( $core );
			WP_CLI::log( '  Moved WordPress’ default Privacy Policy draft to Trash (it held the privacy-policy address).' );
		} else {
			// WordPress' page is published (possibly edited): keep it, retire the duplicate.
			wp_trash_post( $seeded );
			delete_post_meta( $seeded, self::SEED_META );
			update_post_meta( $core, self::SEED_META, 'privacy-policy' );
			WP_CLI::log( '  Using the existing published Privacy Policy page; moved the duplicate to Trash. Re-run the menus step: wp seps seed --only=menus' );
		}
	}

	/**
	 * Static front page, posts page and pretty permalinks.
	 */
	private function seed_reading_settings(): void {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $this->pages['home'] );
		// News & Events is a section page; the list of all posts is All News.
		update_option( 'page_for_posts', $this->pages['all-news'] );

		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			update_option( 'permalink_structure', '/%postname%/' );
		}

		flush_rewrite_rules( false );
	}

	/**
	 * All theme menu locations. Footer column headings come from menu names.
	 */
	private function seed_menus(): void {
		$page = fn( string $key ): array => array( 'page' => $key );
		$link = fn( string $title, string $url = '#' ): array => array(
			'title' => $title,
			'url'   => $url,
		);
		// ETH Digital Campus (DC Netra): one sign-in for parents and staff
		// (fees are paid there too). No Student Portal for now (open question #56).
		$portal = 'https://seps.ethdigitalcampus.com/SEPS/';

		$locations = array(
			'primary'        => array( 'Primary Navigation', $this->primary_menu() ),
			'utility'        => array(
				'Top Bar',
				array(
					// The school's full disclosure document; the 18 separate documents
					// are on Academics (#mandatory-disclosure).
					array(
						'title'  => 'Mandatory Disclosure',
						'url'    => (string) wp_get_attachment_url( $this->document( 'mandatory-public-disclosure.pdf', 'Mandatory Public Disclosure' ) ),
						'target' => '_blank',
					),
					$page( 'resources' ),
					$page( 'careers' ),
				),
			),
			'footer_campus'  => array(
				'Explore Our Campus',
				array(
					$link( 'Facilities & Infrastructure', get_permalink( $this->pages['resources'] ) . '#facilities' ),
					$link( 'Sports & Activities', get_permalink( $this->pages['student-life'] ) . '#activities' ),
					$link( 'Arts & Student Life', get_permalink( $this->pages['student-life'] ) . '#arts' ),
					$page( 'photo-gallery' ),
				),
			),
			'footer_quick'   => array(
				'Quick Links',
				array(
					$page( 'home' ),
					$page( 'about' ),
					$page( 'academics' ),
					$link( 'CBSE Portal', 'https://www.cbse.gov.in/' ),
					$page( 'admissions' ),
					$page( 'student-life' ),
					$page( 'news-events' ),
					$page( 'careers' ),
					$page( 'contact' ),
					$page( 'register-now' ),
				),
			),
			'footer_portals' => array(
				'SEPS Portals',
				array(
					$link( 'Parent Portal', $portal ),
					$link( 'Staff Portal', $portal ),
					$link( 'Fee Payment', $portal ),
					$link( 'School Calendar', get_permalink( $this->pages['news-events'] ) . '#school-calendar' ),
				),
			),
			'legal'          => array(
				'Legal',
				array( $page( 'privacy-policy' ), $page( 'terms' ) ),
			),
		);

		$assigned = (array) get_theme_mod( 'nav_menu_locations', array() );

		foreach ( $locations as $location => [ $name, $items ] ) {
			$existing = wp_get_nav_menu_object( $name );
			if ( $existing ) {
				wp_delete_nav_menu( $existing->term_id );
			}

			$menu_id = wp_create_nav_menu( $name );
			if ( is_wp_error( $menu_id ) ) {
				WP_CLI::error( $menu_id );
			}

			$this->add_menu_items( (int) $menu_id, $items );
			$assigned[ $location ] = (int) $menu_id;
		}

		set_theme_mod( 'nav_menu_locations', $assigned );
	}

	/**
	 * Header navigation with dropdowns: top-level page → column headings →
	 * links (with a description line), plus a photo card per dropdown.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function primary_menu(): array {
		$at      = fn( string $page, string $anchor = '' ): string => (string) get_permalink( $this->pages[ $page ] ) . ( '' !== $anchor ? '#' . $anchor : '' );
		$item    = static fn( string $title, string $url, string $description, bool $new_tab = false ): array => array(
			'title'       => $title,
			'url'         => $url,
			'description' => $description,
			'target'      => $new_tab ? '_blank' : '',
		);
		$column  = static fn( string $title, array $links ): array => array(
			'title'    => $title,
			'url'      => '#',
			'children' => $links,
		);
		$feature = fn( string $image, string $heading, string $text, array $button, string $style = 'white' ): array => array(
			'feature_image'        => $this->photo( $image ),
			'feature_heading'      => $heading,
			'feature_text'         => $text,
			'feature_button'       => $button,
			'feature_button_style' => $style,
		);
		$pdf     = fn( string $path, string $name, string $title ): string => $this->school_file( $path, $title, $name );
		$newest  = get_posts(
			array(
				'post_type'      => 'post',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'post__in'       => array_filter( array( $this->find( 'post', 'news-featured' ) ) ),
			)
		);

		return array(
			array(
				'page'     => 'about',
				'feature'  => $feature( 'nav-feature-about.jpg', 'Established 1988', 'Nearly four decades of CBSE education in Abu Dhabi.', $this->link( 'about', 'About SEPS' ) ),
				'children' => array(
					$column(
						'Who We Are',
						array(
							$item( 'School Profile', $at( 'about', 'school-profile' ), 'Our history since 1988 and who we serve' ),
							$item( 'Vision & Mission', $at( 'about', 'vision-mission' ), 'What we stand for and where we are heading' ),
							$item( 'School Vision 2025–2030', $pdf( '2026/01/SCHOOL-VISION-2-3.pdf', 'school-vision-2025-2030.pdf', 'School Vision 2025–2030' ), 'Our five-year plan (PDF)', true ),
							$item( 'Core Values & Code of Conduct', $at( 'about', 'code-of-conduct' ), 'The values and behaviour we expect' ),
						)
					),
					$column(
						'Leadership',
						array(
							$item( 'Chairman’s Message', $at( 'about', 'chairman' ), 'A welcome from our Chairman' ),
							$item( 'Principal’s Message', $at( 'about', 'about-principal' ), 'Dr. Thakur S. Mulchandani' ),
							$item( 'Vice Principal’s Message', $at( 'about', 'vice-principal' ), 'Mr. Thomas Francis' ),
							$item( 'Senior Leadership Team', $at( 'about', 'leadership' ), 'The people who lead SEPS' ),
						)
					),
					$column(
						'Reports & Policies',
						array(
							$item( 'School Policies', $at( 'resources', 'policies' ), 'All 43 school policies' ),
							$item( 'Annual Report 2024–25', $pdf( '2026/02/Annual-Report-24-25-FINAL.pdf', 'annual-report-2024-25.pdf', 'Annual Report 2024–25' ), 'Our year in review (PDF)', true ),
							$item( 'School Inspection Report', $at( 'resources', 'inspection-report' ), 'ADEK Irtiqa’a 2024/25' ),
							$item( 'Parent Handbook', $at( 'resources', 'parent-handbook' ), 'Everything parents need to know' ),
						)
					),
				),
			),
			array(
				'page'     => 'academics',
				'feature'  => $feature( 'nav-feature-academics.jpg', 'CBSE Affiliated', 'A strong academic foundation from KG I to Grade XII.', $this->link( 'academics', 'Explore Academics' ) ),
				'children' => array(
					$column(
						'Learning at SEPS',
						array(
							$item( 'Curriculum', $at( 'academics', 'curriculum' ), 'CBSE from KG to Grade XII' ),
							$item( 'Subjects Offered', $at( 'academics', 'courses' ), 'Subjects and streams by grade' ),
							$item( 'Class & School Timings', $at( 'academics', 'timings' ), 'Daily schedule for each section' ),
							$item( 'Rules & Exam Regulations', $at( 'resources', 'school-rules' ), 'Academic rules and exam guidelines' ),
						)
					),
					$column(
						'CBSE',
						array(
							$item( 'CBSE Mandatory Disclosure', $at( 'academics', 'mandatory-disclosure' ), 'Documents required by CBSE' ),
							$item( 'CBSE Registration & Exam Fees', $pdf( '2026/09/CBSE-REGISTRATION-AND-BOARD-EXAM-FEE-DETAILS-2-1-1.pdf', 'cbse-registration-board-exam-fees.pdf', 'CBSE Registration and Board Exam Fee Details' ), 'Board exam fee details (PDF)', true ),
							$item( 'CBSE Login', 'https://www.cbse.gov.in/', 'Opens the CBSE portal', true ),
						)
					),
				),
			),
			array(
				'page'     => 'admissions',
				'feature'  => $feature( 'nav-feature-admissions.jpg', 'Admissions Open 2027–28', 'Registrations are open for KG to Grade XI.', $this->link( 'register-now', 'Register Now' ), 'yellow' ),
				'children' => array(
					$column(
						'Joining SEPS',
						array(
							$item( 'Admission Process & Criteria', $at( 'admissions', 'admission-process' ), 'Steps, age criteria and documents' ),
							$item( 'Registration & Timelines 2027–28', $at( 'admissions', 'registrations' ), 'Key dates for the new year' ),
							$item( 'Admission FAQs', $at( 'admissions', 'faqs' ), 'Answers to common questions' ),
							$item( 'Register Now', $at( 'register-now' ), 'Opens the online registration form' ),
						)
					),
					$column(
						'Fees & Services',
						array(
							$item( 'Fee Structure 2026–27', $at( 'admissions', 'fee-structure' ), 'Tuition fees by grade' ),
							$item( 'Transport', $at( 'admissions', 'transport' ), 'Bus routes and transport fees' ),
							$item( 'Uniform', $at( 'admissions', 'uniform' ), 'Uniform guide and where to buy' ),
							$item( 'Withdrawals & TC', $at( 'admissions', 'withdrawals' ), 'Leaving SEPS and transfer certificates' ),
						)
					),
				),
			),
			array(
				'page'     => 'student-life',
				'feature'  => $feature( 'nav-feature-student-life.jpg', 'More Than a School Day', 'Discover the clubs, events and friendships that shape our students.', $this->link( 'student-life', 'Explore Student Life' ) ),
				'children' => array(
					$column(
						'Life at SEPS',
						array(
							$item( 'Activities & Clubs', $at( 'student-life', 'activities' ), 'Sports, clubs and events' ),
							$item( 'Arts at SEPS', $at( 'student-life', 'arts' ), 'Music, dance, drama and visual arts' ),
							$item( 'Student Council', $at( 'student-life', 'student-council' ), 'Student leadership and voice' ),
							$item( 'Achievements', $at( 'student-life', 'achievements' ), 'Student and teacher achievements' ),
						)
					),
					$column(
						'Community',
						array(
							$item( 'Media Gallery', $at( 'photo-gallery' ), 'Photos from every school year' ),
							$item( 'Alumni', $at( 'student-life', 'alumni' ), 'Stay connected with SEPS' ),
						)
					),
				),
			),
			array(
				'page'     => 'news-events',
				'feature'  => $feature(
					'nav-feature-news.jpg',
					'Latest: UAE National Day',
					'How SEPS celebrated the nation on 30 November 2026.',
					array(
						'url'    => $newest ? (string) get_permalink( $newest[0] ) : $at( 'all-news' ),
						'title'  => 'Read Story',
						'target' => '',
					)
				),
				'children' => array(
					$column(
						'Latest',
						array(
							$item( 'All News', $at( 'all-news' ), 'Stories and updates from SEPS' ),
							$item( 'SEPS Chronicle', $at( 'news-events', 'chronicle' ), 'Our school newsletter' ),
							$item( 'ADEK School Calendar', $at( 'news-events', 'school-calendar' ), 'Key dates for 2026–27' ),
							$item( 'Media Coverage', $at( 'news-events', 'media-coverage' ), 'SEPS in the news' ),
						)
					),
					$column(
						'Stories & Gallery',
						array(
							$item( 'Love for UAE Blog', $at( 'love-for-uae' ), 'Student stories, poems and artwork' ),
							$item( 'Activity Reports', $at( 'reports' ), 'National Day, Flag Day and more' ),
							$item( 'Photo Gallery', $at( 'photo-gallery' ), 'Albums from school events' ),
							$item( 'Facebook Page', 'https://www.facebook.com/sepsauh/', 'Follow us on Facebook', true ),
						)
					),
				),
			),
			array(
				'page'     => 'contact',
				'feature'  => $feature( 'nav-feature-contact.jpg', 'Call +971 2 552 9989', "school@seps-auh.com\nP.O. Box 71356, Shabiya, ME-09, Abu Dhabi", $this->section_link( 'contact', 'enquiry-form', 'Send Enquiry' ) ),
				'children' => array(
					$column(
						'Get in Touch',
						array(
							$item( 'Send an Enquiry', $at( 'contact', 'enquiry-form' ), 'Ask us anything about SEPS' ),
							$item( 'Contact Details', $at( 'contact', 'contact-details' ), 'Phone, email and office hours' ),
							$item( 'Location Map', $at( 'contact', 'location' ), 'Find us in Shabiya, Abu Dhabi' ),
						)
					),
					$column(
						'Also Useful',
						array(
							$item( 'Careers', $at( 'careers' ), 'Join our team' ),
							$item( 'Register Now', $at( 'register-now' ), 'Apply for a place' ),
						)
					),
				),
			),
		);
	}

	/**
	 * Global Site Settings (options page).
	 */
	private function seed_site_settings(): void {
		$settings = array(
			'email'             => 'school@seps-auh.com',
			'phone'             => '+971 2 552 9989',
			'address'           => "P.O. Box 71356, Shabiya, ME-09, Near Safeer Mall,\nAbu Dhabi, United Arab Emirates",
			'social_links'      => array(
				array(
					'network' => 'facebook',
					'url'     => 'https://www.facebook.com/sepsauh/',
				),
				array(
					'network' => 'x',
					'url'     => 'https://x.com/PrivateSunrise',
				),
				array(
					'network' => 'instagram',
					'url'     => 'https://www.instagram.com/sepsauh/',
				),
				array(
					'network' => 'youtube',
					'url'     => 'https://www.youtube.com/channel/UCfLTdr7uO4GoMqRRN5mSoww',
				),
			),
			'header_button'     => $this->link( 'register-now', 'Register Now' ),
			'footer_heading'    => 'Sunrise English Private School, Abu Dhabi',
			'newsletter_text'   => 'Stay connected with SEPS. Subscribe for school updates, news and important announcements.',
			'newsletter_button' => $this->link( 'contact', 'Subscribe Now' ),
			'footer_image'      => $this->image( 'footer.jpg', 'Smiling young student drawing in class' ),
			'copyright'         => '© {year} Sunrise English Private School. All rights reserved.',
		);

		foreach ( $settings as $name => $value ) {
			update_field( "field_seps_settings_{$name}", $value, 'option' );
		}

		// Footer subscribe form; mails the school email saved above.
		update_field( 'field_seps_settings_newsletter_form', $this->newsletter_form(), 'option' );
	}

	/**
	 * Create or update the footer subscribe form (Contact Form 7): an email
	 * field and a "Subscribe Now" button. Each sign-up is emailed to the
	 * school and kept in Flamingo.
	 *
	 * @return int Form ID, or 0 when Contact Form 7 is not active.
	 */
	private function newsletter_form(): int {
		$template = '<label class="newsletter__field"><span class="screen-reader-text">Email address</span>[email* newsletter-email class:newsletter__input autocomplete:email placeholder "Enter your email address"]</label>' . "\n"
			. '[submit class:btn class:btn--light class:newsletter__button "Subscribe Now"]';

		return $this->cf7_form(
			'newsletter',
			'Footer subscribe (newsletter)',
			'settings',
			$template,
			array(
				'subject'            => 'New newsletter subscriber: [newsletter-email]',
				'additional_headers' => 'Reply-To: [newsletter-email]',
				'body'               => $this->mail_body(
					array(
						'Please add this address to the school’s mailing list for updates, news and announcements.' => '',
						"\nEmail" => '[newsletter-email]',
					),
					'the footer subscribe form'
				),
			),
			array(
				'mail_sent_ok'     => 'Thank you for subscribing! You’ll receive our school updates by email.',
				'mail_sent_ng'     => 'Sorry, something went wrong. Please try again later.',
				'spam'             => 'Sorry, something went wrong. Please try again later.',
				'validation_error' => 'Please enter a valid email address.',
				'invalid_required' => 'Please enter your email address.',
				'invalid_email'    => 'Please enter a valid email address.',
			)
		);
	}

	/**
	 * Parent testimonials (newest first in the carousel).
	 */
	private function seed_testimonials(): void {
		$items = array(
			array( 'Aisha Khan', 'Parent of Grade 5 & Grade 2 students', 'Choosing SEPS has been a wonderful experience for our family. The teachers are supportive, the school community is welcoming, and we’ve seen our child grow in confidence, independence and love for learning.' ),
			array( 'Fatima Al Hosani', 'Parent of Grade 4 Student', 'SEPS has been a wonderful place for our child to grow. We appreciate the caring teachers, supportive environment and the way the school encourages children to take part, express themselves and become more confident.' ),
			array( 'Rahul Menon', 'Parent of Grade 8 Student', 'The balance between academics and activities is excellent. Our son looks forward to school every day and the regular updates from teachers keep us closely involved in his progress.' ),
			array( 'Sara Ahmed', 'Parent of KG II Student', 'From the very first week, the kindergarten team made our daughter feel safe and happy. She has learned so much through play and is always excited to share what she did in class.' ),
		);

		foreach ( $items as $index => [ $name, $role, $quote ] ) {
			$id = $this->post(
				'seps_testimonial',
				'testimonial-' . ( $index + 1 ),
				array(
					'post_title' => $name,
					'post_date'  => wp_date( 'Y-m-d H:i:s', time() - ( $index * HOUR_IN_SECONDS ) ),
				)
			);

			update_field( 'field_seps_testimonial_quote', $quote, $id );
			update_field( 'field_seps_testimonial_author_role', $role, $id );
		}
	}

	/**
	 * FAQs (ordered by menu_order).
	 */
	private function seed_faqs(): void {
		$items = array(
			array( 'What curriculum does SEPS follow?', 'Sunrise English Private School follows the CBSE curriculum from KG I to Grade XII, with Arabic-medium subjects following the UAE Ministry of Education curriculum. The curriculum balances knowledge, skills and attitudes with practical and cross-curricular learning.' ),
			array( 'What is the admission process at SEPS?', 'Admission begins with online registration, followed by the required assessment or interview and submission of documents, depending on the grade. Eligibility and admission requirements vary by grade.' ),
			array( 'What are the school timings?', 'KG I and KG II generally run from 7:25 a.m. to 11:30 a.m. Grade I to XII runs from 7:25 a.m. to 2:10 p.m. from Monday to Thursday, with shorter hours on Friday.' ),
			array( 'Does SEPS offer extracurricular activities?', 'Yes. SEPS offers extracurricular activities, including sports and performing arts. The school also provides opportunities through co-curricular activities, educational trips, arts and other enrichment experiences.' ),
			array( 'Is school transportation available?', 'Yes. SEPS provides school transportation through its authorised transport operator, with bus services available to and from school in accordance with the school’s transport guidelines.' ),
		);

		$topic = term_exists( 'General', 'seps_faq_topic' ) ?: wp_insert_term( 'General', 'seps_faq_topic' );
		$term  = is_array( $topic ) ? (int) $topic['term_id'] : 0;

		foreach ( $items as $index => [ $question, $answer ] ) {
			$id = $this->post(
				'seps_faq',
				'faq-' . ( $index + 1 ),
				array(
					'post_title'   => $question,
					'post_content' => $answer,
					'menu_order'   => $index + 1,
				)
			);

			if ( $term ) {
				wp_set_object_terms( $id, $term, 'seps_faq_topic' );
			}
		}
	}

	/**
	 * News posts (All News) in the design's categories, newest first. The
	 * featured story (sticky) has a full article body as a block-editor
	 * example. Posts seeded by earlier versions are updated in place.
	 */
	private function seed_posts(): void {
		$cats = array();
		foreach ( array( 'Academics', 'Events', 'National Identity', 'Sports', 'Community', 'Kindergarten', 'Library' ) as $name ) {
			$term          = term_exists( $name, 'category' ) ?: wp_insert_term( $name, 'category' );
			$cats[ $name ] = is_array( $term ) ? (int) $term['term_id'] : 0;
		}

		// Seed key, category, date, title, excerpt, image.
		$posts = array(
			array( 'news-featured', 'National Identity', '2026-11-30 09:00', 'SEPS Celebrates UAE National Day', 'Students and staff came together for a morning of performances, traditional dress and heartfelt tributes to the nation, honouring the values that unite our school community.', 'faq.jpg' ),
			array( 'news-5', 'National Identity', '2026-11-30 08:00', 'UAE National Day Celebrations', 'A day of performances, traditional dress and pride in the nation our students call home.', 'hero.jpg' ),
			array( 'news-8', 'Community', '2026-11-16 09:00', 'International Day of Tolerance', 'Students celebrated the many cultures that make up the SEPS family.', 'student-life-council-3.jpg' ),
			array( 'news-1', 'Events', '2026-11-12 09:00', 'Green Week: Promoting Sustainability', 'Students took part in planting drives and eco-friendly projects across the campus.', 'footer.jpg' ),
			array( 'news-7', 'National Identity', '2026-11-03 09:00', 'Flag Day Assembly', 'The whole school gathered to raise the flag and honour the UAE.', 'news-flag-day.jpg' ),
			array( 'news-9', 'Library', '2026-10-10 09:00', 'Reading Week at SEPS', 'Author visits, book swaps and reading challenges for every grade.', 'nav-feature-student-life.jpg' ),
			array( 'news-3', 'Academics', '2026-05-20 09:00', 'Students Excel in CBSE Board Examinations', 'Our Grade X and XII students delivered outstanding results in the CBSE Board Examinations.', 'about-primary.jpg' ),
			array( 'news-4', 'Sports', '2026-02-18 09:00', 'Sports Day Celebration', 'A showcase of talent, teamwork and school spirit on the field.', 'about-secondary.jpg' ),
			array( 'news-6', 'Academics', '2026-01-28 09:00', 'Annual Science Exhibition', 'Young scientists presented models and experiments to parents and judges.', 'nav-feature-admissions.jpg' ),
			array( 'news-2', 'Kindergarten', '2026-01-15 09:00', 'Building Strong Foundations in Early Education', 'How our KG approach builds confidence and curiosity through play.', 'program-primary.jpg' ),
		);

		$sticky = array();

		foreach ( $posts as [ $key, $cat, $date, $title, $excerpt, $image ] ) {
			$content = 'news-featured' === $key
				? $this->article_content()
				: "<!-- wp:paragraph -->\n<p>{$excerpt}</p>\n<!-- /wp:paragraph -->";

			$id = $this->post(
				'post',
				$key,
				array(
					'post_title'    => $title,
					'post_excerpt'  => $excerpt,
					'post_content'  => $content,
					'post_date'     => $date . ':00',
					'post_category' => array_filter( array( $cats[ $cat ] ?? 0 ) ),
				)
			);

			// Replace the categories of earlier seeds ("News", "Love for the UAE").
			wp_set_post_categories( $id, array_filter( array( $cats[ $cat ] ?? 0 ) ), false );
			set_post_thumbnail( $id, $this->photo( $image ) );

			if ( 'news-featured' === $key ) {
				$sticky[] = $id;
			}
		}

		update_option( 'sticky_posts', $sticky );

		// The old catch-all categories are empty now: remove them.
		foreach ( array( 'News', 'Love for the UAE' ) as $old ) {
			$term = get_term_by( 'name', $old, 'category' );
			if ( $term && 0 === (int) $term->count && (int) get_option( 'default_category' ) !== (int) $term->term_id ) {
				wp_delete_term( $term->term_id, 'category' );
			}
		}
	}

	/**
	 * Block-editor body of the featured story (paragraphs, heading, two
	 * photos, quote), as in the design's article page.
	 */
	private function article_content(): string {
		$img = function ( string $file ): string {
			$id = $this->photo( $file );
			return sprintf(
				'<!-- wp:image {"id":%1$d,"sizeSlug":"large","linkDestination":"none"} -->' . "\n" . '<figure class="wp-block-image size-large"><img src="%2$s" alt="%3$s" class="wp-image-%1$d"/></figure>' . "\n" . '<!-- /wp:image -->',
				$id,
				esc_url( (string) wp_get_attachment_image_url( $id, 'large' ) ),
				esc_attr( self::ALTS[ $file ] )
			);
		};
		$p   = static fn( string $text ): string => "<!-- wp:paragraph -->\n<p>{$text}</p>\n<!-- /wp:paragraph -->";
		$day = 'Classrooms were decorated in the colours of the flag, and students took part in traditional dance, calligraphy and heritage activities. Parents joined the celebrations, making it a true community event.';

		return implode(
			"\n\n",
			array(
				$p( 'Sunrise English Private School marked UAE National Day with a celebration that brought together students from KG to Grade XII. The day began with a special assembly, where students recited poems, sang the national anthem and shared what the UAE means to them.' ),
				"<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">A celebration of unity</h2>\n<!-- /wp:heading -->",
				$p( $day ),
				"<!-- wp:gallery {\"columns\":2,\"linkTo\":\"none\"} -->\n<figure class=\"wp-block-gallery has-nested-images columns-2 is-cropped\">" . $img( 'news-4.jpg' ) . $img( 'facility-1.jpg' ) . "</figure>\n<!-- /wp:gallery -->",
				"<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><!-- wp:paragraph -->\n<p>“Our students showed what it means to belong to this country, with respect, joy and pride.”</p>\n<!-- /wp:paragraph --><cite>Dr. Thakur S. Mulchandani, School Director &amp; Principal</cite></blockquote>\n<!-- /wp:quote -->",
				$p( $day ),
			)
		);
	}

	/**
	 * Home page section groups.
	 */
	private function seed_front_page(): void {
		$front = $this->pages['home'];

		update_field(
			'field_seps_front_announcement',
			array(
				'enabled' => 1,
				'text'    => 'Admissions for 2027–2028 are now open.',
				'link'    => $this->section_link( 'admissions', 'registrations', 'View Admission Timelines' ),
			),
			$front
		);
		$apply = $this->link( 'register-now', 'Apply Now' );

		$sections = array(
			'hero'         => array(
				'enabled' => 1,
				'title'   => "Where Young Minds Grow,\nDream and Discover",
				'text'    => 'We believe education is about more than what happens in a classroom. At SEPS, students are encouraged to explore their potential, think independently and grow into confident, responsible individuals.',
				'button'  => $this->link( 'about', 'Discover SEPS' ),
				'image'   => $this->image( 'hero.jpg', 'Young student concentrating on a drawing in class' ),
			),
			'about'        => array(
				'enabled'         => 1,
				'heading'         => 'A Legacy Built on Education, Values and Excellence',
				'image'           => $this->image( 'about-primary.jpg', 'Smiling student holding books with classmates' ),
				'features'        => array(
					array(
						'icon'  => 'certificate',
						'title' => 'A Strong Academic Foundation',
						'text'  => 'Following the CBSE curriculum from KG to Grade XII, SEPS builds knowledge, skills and confidence through structured, progressive learning.',
					),
					array(
						'icon'  => 'student',
						'title' => 'Learning Across Subjects',
						'text'  => 'Cross-disciplinary and practical learning helps students connect ideas, apply knowledge and develop skills beyond the classroom.',
					),
				),
				'intro'           => 'Established in 1988, Sunrise English Private School has grown into one of Abu Dhabi’s pioneering Indian schools, with a longstanding commitment to academic excellence, holistic development and strong values. Our CBSE-based education combines structured learning with opportunities for students to explore, think critically and develop as confident individuals.',
				'button'          => $this->link( 'about', 'Learn More' ),
				'image_secondary' => $this->image( 'about-secondary.jpg', 'Student shooting a basketball outdoors' ),
			),
			'programs'     => array(
				'enabled' => 1,
				'heading' => "Explore Our\nPrograms",
				'intro'   => 'From the early years through Grade XII, SEPS provides a structured CBSE education that grows with each student, building strong foundations, broad knowledge and pathways for further study.',
				'items'   => array(
					array(
						'image'  => $this->image( 'program-kindergarten.jpg', 'Kindergarten children playing with building blocks' ),
						'title'  => 'Kindergarten',
						'text'   => 'A nurturing start to learning through English, Mathematics, Understanding the World, creative activities, music and games.',
						'button' => $apply,
						'label'  => 'KG I–II',
					),
					array(
						'image'  => $this->image( 'program-primary.jpg', 'Teacher high-fiving a primary student' ),
						'title'  => 'Primary Education',
						'text'   => 'Students build strong foundations across languages, mathematics, science, computing, social studies, arts, physical education and more.',
						'button' => $apply,
						'label'  => 'Grade I–V',
					),
					array(
						'image'  => $this->image( 'program-kindergarten.jpg', 'Kindergarten children playing with building blocks' ),
						'title'  => 'Secondary Education',
						'text'   => 'Students progress through a broad range of subjects, with specialised Science and Commerce streams available in Grades XI and XII.',
						'button' => $apply,
						'label'  => 'Grade VI–XII',
					),
				),
			),
			'student_life' => array(
				'enabled'    => 1,
				'heading'    => "Discover Life\nat SEPS",
				'text'       => 'From the early years to Grade XII, SEPS offers a supportive environment where students learn, explore their interests and grow with confidence.',
				'button'     => $this->link( 'student-life', 'Explore Student Life' ),
				'image'      => $this->image( 'student-life.jpg', 'Student smiling at his desk during class' ),
				'stat_value' => '75%+',
				'stat_text'  => '127 Grade 12 students and 167 Grade 10 students achieved aggregate scores of 75% or above in the 2024 CBSE Board Examinations.',
			),
			'principal'    => array(
				'enabled' => 1,
				'heading' => 'A Message from the Principal',
				'message' => "At Sunrise English Private School, we believe every student has the potential to learn, grow and make a difference. Our role is to create an environment where young minds are encouraged to think independently, discover their strengths and grow with confidence.\n\nAs we prepare our students to meet the challenges of a changing world, we remain committed to academic excellence, strong values and the holistic development of every learner.",
				'image'   => $this->image( 'principal.jpg', 'Dr. Thakur S. Mulchandani at his desk' ),
				'name'    => 'Dr. Thakur S. Mulchandani',
				'role'    => 'School Director & Principal, Sunrise English Private School',
				'button'  => $this->section_link( 'about', 'about-principal', 'Read Full Profile' ),
			),
			'vice_principal' => array(
				'enabled' => 1,
				'heading' => 'A Message from the Vice Principal',
				'message' => "Welcome to the Sunrise School community. As the Vice Principal, I am proud to be part of an institution that is committed to nurturing young minds in a supportive and inclusive learning environment. We believe that every child has unique potential, and our dedicated team of educators works tirelessly to ensure that students feel valued, inspired and empowered to achieve their best.\n\nTogether with our students, parents and staff, we strive to create a culture of respect, curiosity and lifelong learning. I warmly welcome you to explore our school and join us in this journey of growth and excellence.",
				'image'   => $this->image( 'staff-vice-principal.jpg', 'Mr. Thomas Francis, Vice Principal' ),
				'name'    => 'Mr. Thomas Francis, MA, M.Ed',
				'role'    => 'Vice Principal, Sunrise English Private School',
				'button'  => $this->section_link( 'about', 'vice-principal', 'Read Full Profile' ),
			),
			'facilities'   => array(
				'enabled' => 1,
				'heading' => 'Spaces That Inspire Learning',
				'intro'   => 'Our learning environment brings together dedicated academic facilities, creative spaces and opportunities for students to explore, experiment and stay active.',
				'button'  => $this->link( 'photo-gallery', 'View Gallery' ),
				'items'   => $this->facility_items(),
				'note_title' => self::CLINIC[0],
				'note_text'  => self::CLINIC[1],
			),
			'highlights'   => array(
				'enabled' => 1,
				'items'   => array(
					array( 'label' => '🏆 Academic Excellence' ),
					array( 'label' => '🎓 College-Ready Education' ),
					array( 'label' => '🌍 Recognized & Affiliated' ),
					array( 'label' => '🥇 Holistic Development' ),
					array( 'label' => '👩‍🏫 Strong Community' ),
					array( 'label' => '🏫 Lifelong Learning' ),
				),
			),
			'testimonials' => array(
				'enabled' => 1,
				'heading' => 'Hear from our Parents',
				'intro'   => 'Have questions about admissions, eligibility or the application process? Our team is here to help you take the next step.',
				'button'  => $this->link( 'contact', 'Enquire Now' ),
				'image'   => $this->image( 'testimonials.jpg', 'Mother hugging her two children outside school' ),
				'items'   => array(),
			),
			'alumni'       => array_merge(
				array( 'enabled' => 1 ),
				$this->alumni(
					'Our Alumni, Our Pride',
					'Since 1988, thousands of Sunriseans have gone on to universities and careers around the world. Join the SEPS alumni network to stay in touch, attend reunions and inspire the students who follow you.',
					$this->section_link( 'student-life', 'alumni', 'Join the Alumni Network' )
				)
			),
			'faq'          => array(
				'enabled' => 1,
				'heading' => "Frequently Asked\nQuestions",
				'image'   => $this->image( 'faq.jpg', 'Two students listening attentively in class' ),
				'items'   => array(),
			),
			'news'         => array(
				'enabled'  => 1,
				'heading'  => 'Latest News & Media Corner',
				'category' => '',
			),
		);

		foreach ( $sections as $name => $value ) {
			update_field( "field_seps_front_{$name}", $value, $front );
		}
	}

	/**
	 * Alumni section content (Home and Student Life share the cards).
	 *
	 * @param string              $heading Heading.
	 * @param string              $text    Text.
	 * @param array<string,mixed> $button  SCF link.
	 * @return array<string,mixed>
	 */
	private function alumni( string $heading, string $text, array $button ): array {
		$cards = array(
			array( 'School Updates & Events', 'Hear about achievements, faculty news and upcoming events.' ),
			array( 'Reunions', 'Reconnect with classmates and teachers at alumni gatherings.' ),
			array( 'Networking & Mentorship', 'Grow your network and access career resources and mentoring.' ),
			array( 'Give Back', 'Share your experience with students through talks and mentoring.' ),
		);

		return array(
			'heading' => $heading,
			'text'    => $text,
			'button'  => $button,
			'cards'   => array_map(
				static fn( array $card ): array => array(
					'title' => $card[0],
					'text'  => $card[1],
				),
				$cards
			),
		);
	}

	/**
	 * Staff members and their teams (Principals, Leadership Team).
	 *
	 * Only people with their own photo in the design get one; the design
	 * reuses other staff photos as placeholders, which we don't replicate.
	 */
	private function seed_staff(): void {
		foreach ( array( 'principals' => 'Principals', 'leadership-team' => 'Leadership Team' ) as $slug => $name ) {
			$term = term_exists( $slug, 'seps_team' ) ?: wp_insert_term( $name, 'seps_team', array( 'slug' => $slug ) );

			if ( is_wp_error( $term ) ) {
				WP_CLI::error( $term );
			}

			$this->teams[ $slug ] = (int) $term['term_id'];
		}

		$people = array(
			array( 'principals', 'Dr. Thakur S. Mulchandani', "Principal,\nSunrise English Private School", 'staff-principal.jpg' ),
			array( 'principals', 'Mr. Thomas Francis', "Vice Principal,\nSunrise English Private School", 'staff-vice-principal.jpg' ),
			array( 'leadership-team', 'Mrs. Cheryl Ann Felix', 'KG & Grade 1 Lead Teacher', 'staff-cheryl-ann-felix.jpg' ),
			array( 'leadership-team', 'Mrs. Deepa Binu', 'Grade 2–3 Primary Section Lead Teacher', 'staff-deepa-binu-photo.jpg' ),
			array( 'leadership-team', 'Mrs. Sumitha Anilkumar', 'Grade 4–5 Primary Section Lead Teacher', 'staff-sumitha-anilkumar-photo.jpg' ),
			array( 'leadership-team', 'Mrs. Nausheen Ikhlaq', 'Grade 1, 2 & 3 Supervisor, Primary Section', 'staff-nausheen-ikhlaq.jpg' ),
			array( 'leadership-team', 'Mrs. Shajila Saithoon Beevi Majeed', 'Grade 4–5 Supervisor, Primary Section', 'staff-shajila-saithoon-beevi-majeed.jpg' ),
			array( 'leadership-team', 'Mrs. Indu Suresh', 'Grade 6–12 Boys Section Lead Teacher', 'staff-indu-suresh.jpg' ),
			array( 'leadership-team', 'Mrs. Sheela Mohan', 'Boys Secondary Section Supervisor & CBSE Coordinator', 'staff-sheela-mohan.jpg' ),
			array( 'leadership-team', 'Mrs. Soudha Beevi Nasar', 'Grade 6–12 Girls Section Lead Teacher', 'staff-soudha-beevi-nasar.jpg' ),
			array( 'leadership-team', 'Mrs. Santhikrishna Nandanan', 'Girls Secondary Section Supervisor', 'staff-santhikrishna-nandanan.jpg' ),
		);

		foreach ( $people as $index => [ $team, $name, $position, $photo ] ) {
			$id = $this->post(
				'seps_person',
				'person-' . sanitize_title( $name ),
				array(
					'post_title' => $name,
					'menu_order' => $index + 1,
				)
			);

			update_field( 'field_seps_person_position', $position, $id );
			wp_set_object_terms( $id, $this->teams[ $team ], 'seps_team' );

			if ( $photo ) {
				set_post_thumbnail( $id, $this->image( $photo, $name ) );
			} else {
				delete_post_thumbnail( $id );
			}
		}
	}

	/**
	 * About page, built with the Page Sections builder. Vision & Mission,
	 * Core Values, the Chairman's message and Leadership are sections of it.
	 */
	private function seed_about(): void {
		foreach ( array( 'principals', 'leadership-team' ) as $slug ) {
			if ( ! isset( $this->teams[ $slug ] ) ) {
				$term = get_term_by( 'slug', $slug, 'seps_team' );
				if ( ! $term ) {
					WP_CLI::error( 'Staff teams are missing. Run: wp seps seed --only=staff,about' );
				}
				$this->teams[ $slug ] = (int) $term->term_id;
			}
		}

		$hero = fn( string $title, string $text ): array => array(
			'acf_fc_layout' => 'page_hero',
			'title'         => $title,
			'text'          => $text,
			'button'        => $this->link( 'register-now', 'Apply Now' ),
			'image'         => $this->image( 'about-hero.jpg', 'Young students drawing at their desks' ),
		);

		$mission = array(
			array( 'Academic Excellence', 'We pursue academic excellence while meeting the diverse academic and non-academic needs of every student.' ),
			array( 'Holistic Development', 'We nurture the whole child academically, socially and spiritually, helping students grow into responsible citizens.' ),
			array( 'Community & Collaboration', 'We engage parents, staff and stakeholders in continuous improvement and in shaping the school\'s direction and future.' ),
			array( 'UAE Culture & Values', 'We cultivate respect for the UAE\'s culture, religion and heritage while upholding the vision and values of Abu Dhabi 2030.' ),
			array( 'Relevant & Lifelong Learning', 'We provide value-based education relevant to life, fostering critical thinking, creativity, individuality and a lifelong passion for learning.' ),
			array( 'Excellence & Wellbeing', 'We uphold high standards, adapt to change and create a healthy, safe environment where every student can thrive.' ),
		);

		$vision = array(
			'acf_fc_layout'  => 'media_text',
			'image'          => $this->image( 'about-vision.jpg', 'Students walking together along a school corridor' ),
			'image_position' => 'left',
			'blocks'         => array(
				array(
					'heading' => 'Our Vision',
					'text'    => 'To foster excellence in educating young people through collaboration, informed decision-making and continuous improvement, preparing responsible citizens to meet future global challenges.',
					'cards'   => array(),
				),
				array(
					'heading' => 'Our Mission',
					'text'    => '',
					'cards'   => array_map(
						static fn( array $card ): array => array(
							'title' => $card[0],
							'text'  => $card[1],
						),
						$mission
					),
					'button'  => $this->school_link( 'Download School Vision 2025–2030', '2026/01/SCHOOL-VISION-2-3.pdf', 'school-vision-2025-2030.pdf', 'School Vision 2025–2030' ),
				),
			),
			'anchor'         => 'vision-mission',
		);

		$card = static fn( string $title, string $text ): array => array(
			'icon'  => '',
			'title' => $title,
			'width' => 'half',
			'text'  => $text,
			'rows'  => array(),
		);
		$list = static fn( array $items ): string => '<ul><li>' . implode( '</li><li>', $items ) . '</li></ul>';

		$profile = array(
			'acf_fc_layout' => 'info_cards',
			'background'    => 'white',
			'corner'        => 0,
			'compact'       => 0,
			'heading'       => 'Our School Profile',
			'intro'         => '<p>Established in 1988, Sunrise English Private School is one of the pioneer schools in Abu Dhabi. It follows the CBSE 10+2 pattern of education and has served expatriate Indian families for over 36 years.</p>',
			'button'        => null,
			'button_2'      => null,
			'columns'       => '4',
			'icon_style'    => 'above',
			'cards'         => array(
				$card( 'Our Educational Ethos', '<p>A safe, nurturing yet challenging environment that develops the whole student, emotionally, socially and academically, with respect for the culture and heritage of India and the UAE.</p>' ),
				$card( 'Innovative Learning Environment', '<p>Lively, interactive classrooms and modern teaching strategies that build students’ thinking and inventive skills, keeping pace with a changing world.</p>' ),
				$card( 'A Global Perspective', '<p>A global standard of education with opportunities for every student to discover their talents, think creatively and grow in body, mind and soul.</p>' ),
				$card( 'Environmental Awareness & Parental Support', '<p>Eco-club activities and the Sustainable Schools Initiative build care for the planet, while parents are welcomed as active partners in every student’s success.</p>' ),
			),
			'image'         => 0,
			'image_style'   => 'right',
			'anchor'        => 'school-profile',
		);

		// The Principal's message and profile, from seps-auh.com/about-our-principal.
		$paras    = static fn( array $items ): string => '<p>' . implode( '</p><p>', $items ) . '</p>';
		$bullets  = static fn( array $items ): string => '<ul><li>' . implode( '</li><li>', $items ) . '</li></ul>';
		$principal = array(
			'acf_fc_layout'  => 'profile',
			'background'     => 'white',
			'image_position' => 'left',
			'kicker'         => 'Warm Greetings from Sunrise English Private School',
			'heading'        => 'About Our Principal',
			'image'          => $this->image( 'staff-principal.jpg', 'Dr. Thakur S. Mulchandani' ),
			'name'           => 'Dr. Thakur S. Mulchandani',
			'role'           => "School Director & Principal\nFounder President, UAE Sahodaya Schools Complex",
			'intro'          => $paras(
				array(
					'To begin with, let me quote the words of Henry David Thoreau, who said “I learned this, at least, by my experiment; that if one advances confidently in the direction of his dreams, and endeavors to live the life which he has imagined, he will meet with a success unexpected in common hours.” In Sunrise School this is what we instill in the hearts and minds of children. We encourage each one of them to dream; weave and interlace beautiful patterns of dreams and aspiration that would undoubtedly meet with success.',
					'Undeniably, dreams are closely associated with success and are like anchors that hold us on the path of success. When you dream something, especially your goal, you find yourself closer to your aim, and thus you strive for it even harder.',
					'Apparently in this un-paralleled educational institution, we encourage our children to dream, aspire and strive to seek triumph. Thus we embark each one of them on the vehicle of education and steer them through a cheerful and pleasant journey of teaching and learning. All throughout the expedition, we guide and pastor them with tender care and affection until they disembark at their destination of accomplishment.',
				)
			),
			'more'           => $paras(
				array(
					'Nevertheless to mention, teaching and learning and churning out academic results are not only our dictum. In addition to encouraging our students to reach their academic potential, we also inculcate in them the virtues of sustainability, morality, and values. We continuously encourage students to develop the values and abilities they need to live meaningful lives as both individuals and members of the global community. To do this, we offer a supportive environment and help them hone their talents using a customized strategy combining the two educational schemas viz. scholastic and co-scholastic.',
					'Our pedagogical realm offers a cherishing and reassuring environment that supports each student’s personal development. By flawlessly and impeccably integrating technology into the curriculum, we augment this by offering learners enough exposure to the 21st century competencies of communication, critical thinking, and problem-solving skill. Furthermore, the holistic curriculum at Sunrise English Private School incorporates service to society, life skills instruction, experiential learning, and value-based education. The extremely competent faculty makes a conscious effort to give every student the opportunity to excel and achieve their fullest potential. The instructional strategies used at SEPS are well-researched and specifically designed to accommodate the needs of our learners.',
					'With the ultimate aim of scaling the ladder of excellence, we move hand in hand with our parents, whose constructive partnership and support is an inevitable ingredient that goes in accomplishing an all-round holistic education. We are very grateful to our parents for their sincere involvement and support in all the accomplishments of the school.',
					'Indisputably it has to be mentioned, without a collaborative cooperation between the school and home, offering an all-inclusive education for our students would remain an unreachable chase after the wind; worthless and futile. For this reason, the entire community at Sunrise thanks each and every parent and our well-wishers for helping us steal the march over many other educational institutions and continue maintaining our mark of distinction. Consequently, this uniqueness makes us focused and enables us to stay tuned as one of the leading pioneers imparting knowledge and kindling the torch of wisdom in the hearts of the progeny.',
					'Significantly I would like to delve deep into the need of respecting a child’s inborn trait of curiosity and inquiry. We can’t always know what’s behind a child’s question. But if we let a child know we respect the question, we’re letting that child know that we respect him and that would be a powerful way to inspire him and to make him feel that he is cared. This should be a cardinal virtue of each and every teacher and the basic tenet that makes him a quintessence to his students. At SEPS this proactive involvement is well maintained. Each crew of Sunrise School realize the fact that they leave behind them a trail of footprints in the sands of time; tracks that would obviously inspire and motivate their students. This no doubt would groom each and every student with a cutting edge to thrive in a world beckoning them with its infinite and unending opportunities.',
					'Extracurricular activities are viewed as an important component of a well-rounded education because they give students the chance to apply their academic knowledge in a practical setting and serve as a means of reinforcing classroom lessons. Co-curricular activities are planned and carried out at Sunrise School in a way that enables the children to discover their hidden abilities, increase their self-confidence, channel their energy productively, and enable them to imbue positivity in their attitude and personality.',
					'Celebration of various festivals, the commemoration of significant events and national holiday days in schools imprint religious tolerance, respect for those who practice other faiths, awareness of various political and social issues, and a deeper understanding of Indian culture and our illustrious past. In short, our pupils are instilled with a sense of cohesion, consensus and harmony. Our students will not only brighten their future but also contribute to a better world by having an enlightened mind, a kind heart, and a strong character.',
					'Explicitly may I connect with the words of Henry David Thoreau, who said, “Confident dreaming and endeavoring is a vital constituent to achieve success.” As the Principal of this unmatched educational institution and a forerunner in the field of facilitating the posterity, I appeal each student to dream; ignite your dreams and set colors to them; weave plumes to your dreams and entwine them with your diligence and commitment. Dare to live the life you have dreamed for, go forward and make your dreams come true.',
					'With these words let me take leave thanking you all once again and wishing each and every one the very best in all your ventures.',
					'Thanks and Regards,<br><strong>Dr. Thakur S. Mulchandani</strong><br>School Director/Principal, Sunrise English Private School L.L.C O.P.C, Abu Dhabi, UAE<br>Founder President, UAE Sahodaya Schools Complex',
				)
			),
			'more_label'     => 'Read the full message',
			'details_title'  => 'Professional Profile',
			'details'        => array(
				array(
					'title'   => 'Skills',
					'content' => $bullets(
						array(
							'Leadership &amp; Management',
							'Budget &amp; Fiscal Administration',
							'Strategic Planning and Implementation',
							'Policy Development and Implementation',
							'Operations Oversight',
							'Program Design and Implementation',
							'Evaluation and Assessment',
							'Education Leadership',
							'Staff Evaluation',
							'Data-Driven Decision-Making',
							'Performance Metrics &amp; Measures',
							'Team Leadership',
							'Relationship Management',
							'Public Outreach',
							'Community Relations',
						)
					),
				),
				array(
					'title'   => 'Experience',
					'content' => '<h4>Examination Roles</h4><p>Maharashtra State Board: Examiner for 9 years, Moderator for 7 years, and Chief Moderator for 1 year in Geometry.</p>'
						. '<h4>Teaching Experience</h4>' . $bullets( array( 'Ryan Group of Schools, Mumbai: 16 years', 'Rahul Group of Schools: 5 years' ) )
						. '<h4>Leadership and Achievements</h4>' . $bullets(
							array(
								'Demonstrated strong leadership acumen in previous designations.',
								'Encouraged focus on academic achievement and instructional excellence.',
								'Implemented strategies that increased graduation percentages.',
								'Provided comprehensive support and guidance to students for post-secondary plans, enhancing preparedness with robust resources and insights.',
								'Addressed educational issues, directed professional development, and increased instructional focus with staff through feedback and evaluation.',
								'Currently serving as School Director/Principal at Sunrise School, Abu Dhabi, UAE, since 2013.',
							)
						),
				),
				array(
					'title'   => 'Professional Objective',
					'content' => $paras(
						array(
							'I aim to build and sustain reciprocal family and community partnerships and leverage those partnerships to cultivate inclusive, caring, and culturally responsive school communities. Developing trust and creating a sense of transparency and shared purpose with parents, staff, community members, and students is also one of my prime objectives, as it provides opportunities for continual learning and growth.',
							'One of my hopes as an educator is to instill a love of learning in my students, as I share my own passion for learning with them. I feel there is a need for compassionate, strong, and dedicated individuals who are excited about working with children. In our competitive society, it is important for students to not only receive a solid education but to work with someone who is aware of and sensitive to their individual needs. I am such a person and will always strive to be the best educator that I can be.',
							'As an Educational Facilitator I also intend to offer professional development opportunities and support services to teachers, as well as create an environment where teachers are able to experiment and innovate. As a visionary, I intend to provide momentum and direction not only for school leaders but for each and every member of the community of schools.',
							'Basically, as a teacher at heart; a teacher of my students, my children, I believe success is achieved when a leader generates inspiration, motivation, and excitement among students, and that is exactly what I, as a Principal, would do, for I strongly believe true learning goes far beyond a curriculum. With this objective in mind, I have confidence that we can win a better future for our posterity.',
							'<strong>“Winners don’t do different things; they do things differently.”</strong>',
						)
					),
				),
				array(
					'title'   => 'Accomplishments',
					'content' => '<h4>Current Role</h4><p>Currently the Chairman of UAE SAHODAYA SCHOOLS COMPLEX since June 2022.</p>'
						. '<h4>Awards &amp; Recognitions</h4>' . $bullets(
							array(
								'Awarded the prestigious ‘Dr. APJ Abdul Kalam Outstanding Principal Award-2017’.',
								'Conferred GLOBAL GREEN SCHOOL STEWARDSHIP AWARD -2017 at United Nations, New York, USA on 22nd September, 2017.',
								'Nomination by the Department of School Education and Literacy, Ministry of Human Resources Department, Government of India for National Awards.',
								'Presented with School Excellence awards 2016 by Brain feed among top 25 Indian Schools of the Middle East.',
								'Chapter Convener of CBSE Gulf council for 2017-2018.',
								'Won Econs Education Summit and award for Flagship School and Green initiatives in New Delhi, India on 23.04.2016.',
								'Conferred with “Outstanding School Trophy” and cheque of Rs.10,000/- by Silver zone foundation, New Delhi, India.',
							)
						)
						. '<h4>Professional Development</h4><p>Conducted more than 200 continuous professional development training sessions and Webinars on various topics.</p>',
				),
			),
			'anchor'         => 'about-principal',
		);

		$values = array(
			'acf_fc_layout' => 'values',
			'heading'       => 'Core Values & Code of Conduct',
			'intro'         => 'Sunrise English Private School nurtures future citizens through a safe environment built on discipline, respect, perseverance and responsibility.',
			'panel_title'   => 'What Students Are Expected to Follow',
			'panel_items'   => array(
				array(
					'label' => 'Attendance & Punctuality',
					'text'  => 'Maintain 90% attendance, arrive on time and follow the school\'s leave procedures.',
				),
				array(
					'label' => 'Uniform & Personal Conduct',
					'text'  => 'Wear the proper school uniform, maintain personal cleanliness and follow classroom and behavioural expectations.',
				),
				array(
					'label' => 'School Rules & Safety',
					'text'  => 'Respect school property, follow rules in common areas and do not bring prohibited or sharp objects to school.',
				),
				array(
					'label' => 'Examinations',
					'text'  => 'Attend all school examinations and follow examination rules, including regulations against unfair means.',
				),
			),
			'panel_button'  => $this->link( 'resources', 'Learn More' ),
			'accordion'     => array(
				array(
					'title'    => 'Discipline',
					'subtitle' => 'Respecting rules and maintaining order',
					'points'   => "Follow school rules and regulations\nMaintain personal hygiene and cleanliness\nCare for school facilities and property\nAim towards 100% attendance\nMaintain discipline in common areas",
				),
				array(
					'title'    => 'Respect',
					'subtitle' => 'Honouring beliefs, culture and dignity',
					'points'   => "Respect religious beliefs and UAE culture\nRespect differences in opinions and beliefs\nTreat staff and students with dignity\nBe courteous and well-mannered",
				),
				array(
					'title'    => 'Perseverance',
					'subtitle' => 'Working hard and striving for improvement',
					'points'   => "Value hard work and diligence\nComplete assignments on time\nNever give up when facing challenges\nStrive for continuous improvement\nGive and receive help when needed",
				),
				array(
					'title'    => 'Responsibility',
					'subtitle' => 'Making responsible and informed choices',
					'points'   => "Be a responsible member of the school\nCare for younger students and others\nKeep school corridors quiet\nFollow school rules and authority\nMake right and informed decisions",
				),
				array(
					'title'    => 'Examination Rules',
					'subtitle' => 'Following every exam guideline with honesty and fairness',
					'points'   => "Attend all examinations conducted by the school\nPromotion is based on average marks across the year’s exams\nUnfair means lead to a warning letter; repetition leads to dismissal\nNo special examinations are held for absentees\nMaintain 90% attendance to be considered for promotion",
				),
			),
			'anchor'        => 'code-of-conduct',
		);

		$message = array(
			'acf_fc_layout' => 'message',
			'heading'       => 'A Message of Triumph',
			'message'       => "It gives me immense pleasure to celebrate the achievement of the coveted Band-A rating. This recognition is a testament to the hard work, dedication and honest efforts of the entire Sunrise family.\n\nSunrise English Private School has built a strong legacy in education, providing our students with opportunities to move beyond rote learning, discover their hidden potential and develop their individual talents and skills.\n\nWe believe in nurturing every child with care while allowing them to develop their own identity. I encourage our parents to join hands with us in giving our children the tools, opportunities and support they need to grow in body, mind and soul.\n\nI remain committed to extending my continued and unwavering support to the Sunrise community as we move forward with the same indomitable spirit.",
			'name'          => 'Mr. Saeed Omeir Yousef Ahmed Almheiri',
			'role'          => 'Chairman, Sunrise English Private School',
			'image'         => $this->image( 'about-chairman.jpg', 'Young graduate in cap and gown smiling at a desk' ),
			'quote'         => 'Children are the finest flowers, given to us to nurture with tender care.',
			'background'    => 'lilac',
			'layout'        => 'default',
			'anchor'        => 'chairman',
		);

		$vice_principal = array(
			'acf_fc_layout' => 'message',
			'heading'       => 'About Our Vice Principal',
			// From seps-auh.com/about-our-vice-principal.
			'message'       => "Thomas Francis is an accomplished educationist with over 17 years of experience in the field of education.\n\nHe began his career in Bangalore, where he worked across multiple curricula and gained extensive experience in academic and administrative practices. He later served as Academic Coordinator at Bhavans Public School, Doha, Qatar, for five years, contributing significantly to curriculum planning, assessment strategies, and school improvement initiatives.\n\nIn 2020, he joined Bhavans Al Saad Indian School, Al Ain, where he has been serving as Vice Principal for the past five years. In this role, he has been responsible for academic leadership, teacher development, student welfare, and fostering a culture of discipline and excellence across the school.\n\nThomas Francis is recognized for his dedication, professionalism, and passion for education, with a proven record of building effective school systems, promoting inclusive practices, and ensuring holistic student development.\n\nHe is supported by his spouse, Liza Thomas, Editor at TMG Magazines, Sharjah, and is blessed with two children—an elder son studying in Grade 9 and a 3 year old daughter.",
			'name'          => 'Mr. Thomas Francis, MA, M.Ed',
			'role'          => 'Vice Principal, Sunrise English Private School',
			'image'         => $this->image( 'staff-vice-principal.jpg', 'Mr. Thomas Francis, Vice Principal' ),
			'quote'         => 'Building effective school systems and ensuring every student’s holistic development.',
			'background'    => 'lilac',
			'layout'        => 'reversed',
			'anchor'        => 'vice-principal',
		);

		$team = array(
			'acf_fc_layout' => 'team',
			'heading'       => 'Senior Leadership Team',
			'intro'         => '',
			// Feedback: only the team grid, straight under the heading. The
			// Principal and Vice Principal have their own sections above.
			'groups'        => array(
				array(
					'heading' => '',
					'team'    => $this->teams['leadership-team'],
					'style'   => 'grid',
				),
			),
			'anchor'        => 'leadership',
		);

		update_field(
			'field_seps_page_sections',
			array(
				$hero( 'Discover Our School', 'Learn more about Sunrise English Private School, our educational approach, core values and commitment to helping every student learn, grow and reach their potential.' ),
				$profile,
				$vision,
				$values,
				$message,
				$principal,
				$vice_principal,
				$team,
			),
			$this->pages['about']
		);
	}

	/**
	 * Academics page: curriculum highlights, courses, timetable and the CBSE
	 * mandatory disclosure documents (Section ID "mandatory-disclosure", linked
	 * from the top bar).
	 */
	private function seed_academics(): void {
		$url   = (string) get_permalink( $this->pages['academics'] );
		$tiles = array(
			array( 'book', 'Structured Syllabus' ),
			array( 'tick', 'No-Fail Policy Till Grade 8' ),
			array( 'graduation', 'College Exam Aligned' ),
			array( 'globe', 'Relocation Friendly' ),
			array( 'bulb', 'Engineering & Medical Ready' ),
		);
		$cards = array(
			array( 'raindrop', 'Humanities', 'Geography, History, Economics and more.' ),
			array( 'sun', 'Science & Technology', 'Biology, Chemistry, Physics and related subjects.' ),
			array( 'cross-circle', 'Visual & Performing Arts', 'Dance, Music, Painting and more subjects.' ),
			array( 'home', 'Commerce', 'Business Studies, Accountancy, Entrepreneurship and more.' ),
			array( 'pin', 'Health & PE', 'Supporting students\' physical development, wellbeing and healthy lifestyles.' ),
		);
		$item  = static fn( string $badge, string $title, string $content ): array => compact( 'badge', 'title', 'content' );

		$sections = array(
			array(
				'acf_fc_layout' => 'page_hero',
				'title'         => 'A Curriculum Designed to Help Students Grow',
				'text'          => 'At SEPS, our CBSE curriculum combines structured learning with practical experiences, critical thinking and opportunities for students to explore their interests from KG to Grade XII.',
				'button'        => array(
					'url'    => $url . '#curriculum',
					'title'  => 'Explore Curriculum',
					'target' => '',
				),
				'image'         => $this->image( 'academics-hero.jpg', 'Smiling student holding a laptop against a brick wall' ),
				'decor'         => 'sun',
			),
			array(
				'acf_fc_layout' => 'features',
				'anchor'        => 'curriculum',
				'heading'       => 'CBSE Curriculum',
				'intro'         => 'The CBSE curriculum combines disciplinary and interdisciplinary learning with academic excellence, independent learning, inquiry and intercultural understanding, preparing students to grow as confident, capable learners.',
				'tiles'         => array_map(
					static fn( array $t ): array => array(
						'icon'  => $t[0],
						'label' => $t[1],
					),
					$tiles
				),
				'cards_heading' => 'Curriculum Focus Areas',
				'cards'         => array_map(
					static fn( array $c ): array => array(
						'icon'  => $c[0],
						'title' => $c[1],
						'text'  => $c[2],
					),
					$cards
				),
				'callout_icon'  => 'people',
				'callout_title' => 'Special Education Support',
				'callout_text'  => 'Students with learning difficulties may be referred to a Special Education teacher for remedial support, with examination papers adapted to meet their needs.',
				'callout_image' => $this->image( 'academics-special-education.jpg', 'Empty classroom with rows of desks' ),
			),
			array(
				'acf_fc_layout' => 'badge_accordion',
				'anchor'        => 'courses',
				'heading'       => 'Courses Offered',
				'intro'         => 'Our academic programme progresses from KG I through Grade XII, with students building their knowledge and skills across each stage before choosing specialised pathways in senior secondary.',
				'image'         => $this->image( 'academics-courses.jpg', 'Students studying at desks in a bright classroom' ),
				'groups'        => array(
					array(
						'heading' => '',
						'items'   => array(
							$item( 'KG I–II', 'Foundation Years', 'English, Mathematics, UTW, Art & Crafts, Music and Games.' ),
							$item( 'GRADE I–V', 'Primary', 'English, Hindi, Arabic, Islamic, Malayalam, Special English, Mathematics, Computer Science, EVS, UAE Social Studies, Moral Education, PHE, Art & Craft, Music and Dance.' ),
							$item( 'GRADE VI–VIII', 'Middle School', 'English, Hindi, Arabic, Mathematics, Science, Computer Science, UAE Social Studies, Social Science, Moral Education, PHE, Art & Craft, Moral Science / Islamic Studies.' ),
							$item( 'GRADE IX–X', 'Secondary', 'English, II-Language (Hindi / CBSE Arabic / French), Mathematics, Science, Computer Science, UAE Social Studies (Grade IX only), Social Science, Art Education, PHE, Moral Education (Grade IX only), Arabic, Moral Science / Islamic Studies.' ),
						),
					),
					array(
						'heading' => 'Senior Secondary Streams (Grade XI & XII)',
						'items'   => array(
							$item( 'Group 1', 'Science Stream | Computer Science', 'English, Physics, Chemistry, Mathematics, Computer Science, Arabic, Islamic Studies / Moral Science, GST, Art, PHE.' ),
							$item( 'Group 2', 'Science Stream | Biology & Mathematics', 'English, Physics, Chemistry, Biology, Mathematics, Arabic, Islamic Studies / Moral Science, GST, Art, PHE.' ),
							$item( 'Group 3', 'Science Stream | Biology & Psychology', 'English, Physics, Chemistry, Biology, Psychology, Arabic, Islamic Studies / Moral Science, GST, Art, PHE.' ),
							$item( 'Group 4', 'Commerce Stream | Marketing', 'English, Economics, Accountancy, Business Studies, Marketing, Arabic, Islamic Studies / Moral Science, GST, Art, PHE.' ),
							$item( 'Group 5', 'Commerce Stream | Informatics Practices', 'English, Economics, Accountancy, Business Studies, Informatics Practices, Arabic, Islamic Studies / Moral Science, GST, Art, PHE.' ),
						),
					),
				),
			),
			array(
				'acf_fc_layout' => 'timetable',
				'anchor'        => 'timings',
				'heading'       => 'A Day at Sunrise',
				'intro'         => 'Our school day follows a structured timetable that balances classroom learning, breaks and time for students to recharge.',
				'days'          => array(
					array(
						'label' => 'Monday – Thursday (Full School Day)',
						'rows'  => array(
							array( 'slots' => "Daily Assembly | 7:25 - 7:40 AM\nPeriod 1 | 7:40 - 8:25 AM\nPeriod 2 | 8:25 - 9:05 AM\nPeriod 3 | 9:05 - 9:45 AM" ),
							array( 'slots' => "Recess | 9:45 - 10:00 AM\nPeriod 4 | 10:00 - 10:40 AM\nPeriod 5 | 10:40 - 11:20 AM\nPeriod 6 | 11:20 - 12:00 PM\nPeriod 7 | 12:00 - 12:35 PM" ),
							array( 'slots' => "Recess | 12:35 - 1:00 PM\nPeriod 8 | 1:00 - 1:35 PM\nPeriod 9 | 1:35 - 2:10 PM\nStudent Dispersal | 2:10 PM" ),
						),
					),
					array(
						'label' => 'Friday (Half Day)',
						'rows'  => array(
							array( 'slots' => "Daily Assembly | 7:25 - 7:40 AM\nPeriod 1 | 7:40 - 8:15 AM\nPeriod 2 | 8:15 - 8:50 AM\nPeriod 3 | 8:50 - 9:25 AM" ),
							array( 'slots' => "Recess | 9:25 - 9:40 AM\nPeriod 4 | 9:40 - 10:15 AM\nPeriod 5 | 10:15 - 10:50 AM\nPeriod 6 | 10:50 - 11:25 AM\nStudent Dispersal | 2:10 PM" ),
						),
					),
				),
			),
			array(
				'acf_fc_layout' => 'documents',
				'anchor'        => 'mandatory-disclosure',
				'style'         => 'tiles',
				'columns'       => '3',
				'panel'         => 1,
				'attached'      => 0,
				'heading'       => 'CBSE Mandatory Public Disclosure',
				'intro'         => 'All 18 documents published under CBSE’s mandatory public disclosure requirements. Select a document to view or download it as a PDF.',
				'items'         => $this->disclosure_items(),
			),
		);

		update_field( 'field_seps_page_sections', $sections, $this->pages['academics'] );
	}

	/**
	 * CBSE Mandatory Public Disclosure documents (Academics), as published on
	 * the school's current website, shown as download tiles. The PDFs are in
	 * demo/documents. The full "Mandatory Public Disclosure" PDF is linked from
	 * the top bar instead (seed_menus()).
	 *
	 * @return array<int,array{title:string,image:int,file:int}>
	 */
	private function disclosure_items(): array {
		$docs = array(
			// Title, PDF.
			array( 'Fee Structure', 'fee-structure-2026-27.pdf' ),
			array( 'Annual Academic Calendar', 'annual-academic-calendar.pdf' ),
			array( 'Affidavit', 'affidavit.pdf' ),
			array( 'Parent Council Members (PTA)', 'parent-council-members.pdf' ),
			array( 'Teachers’ Details 2026', 'teachers-details-2026.pdf' ),
			array( 'Drinking Water Certificate', 'drinking-water-certificate.pdf' ),
			array( 'Water Test Report', 'water-test-report.pdf' ),
			array( 'CBSE Affiliation', 'affiliation-approval.pdf' ),
			array( 'Bus Licence', 'bus-license.pdf' ),
			array( 'Results & Academics', 'result-and-academics.pdf' ),
			array( 'Civil Defence Certificate 2026–27', 'civil-defence-certificate-2026-27.pdf' ),
			array( 'Commercial Licence', 'commercial-license.pdf' ),
			// The design says 2025–26; the school's file is named 2026–27 (open question).
			array( 'Clinic Licence 2025–26', 'clinic-license-2026-27.pdf' ),
			array( 'School Managing Committee', 'school-management-committee.pdf' ),
			array( 'No Objection Certificate (NOC)', 'noc.pdf' ),
			array( 'Self-Certification', 'self-certification.pdf' ),
			array( 'ADEK Licence', 'adek-license.pdf' ),
			// The same PDF as the commercial licence, as on the current website (confirmed, #59).
			array( 'School Trade Licence', 'commercial-license.pdf' ),
		);

		return array_map(
			fn( array $doc ): array => array(
				'title' => $doc[0],
				'file'  => $this->document( $doc[1], $doc[0] ),
				'image' => 0,
			),
			$docs
		);
	}

	/**
	 * Media coverage reports (seps-auh.com/media-coverage), keyed by school
	 * year, as "View" links. The school publishes them as Word documents.
	 *
	 * @return array<string,array{url:string,title:string,target:string}>
	 */
	private function media_coverage(): array {
		return array(
			'2022–23' => $this->school_link( 'View', '2024/11/media-coverage-NW-22-23.docx', 'media-coverage-2022-23.docx', 'Media Coverage 2022–23' ),
			'2023–24' => $this->school_link( 'View', '2024/11/media-coverageNW-23-24.docx', 'media-coverage-2023-24.docx', 'Media Coverage 2023–24' ),
			'2024–25' => $this->school_link( 'View', '2024/11/media-coverage-NW-24-25.docx', 'media-coverage-2024-25.docx', 'Media Coverage 2024–25' ),
		);
	}

	/**
	 * Resources "Policies": every policy published on seps-auh.com/policies,
	 * the four in the design first. Each card opens its PDF. Photos are
	 * placeholders: the designed four, then themed or rotating demo photos.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function policy_cards(): array {
		$photos = array(
			'policy-1'    => array( 'resources-policy-1.jpg', 'Teacher presenting to a class' ),
			'policy-2'    => array( 'resources-policy-2.jpg', 'Two staff members meeting at a desk' ),
			'policy-3'    => array( 'resources-policy-3.jpg', 'Teacher with young students in a classroom' ),
			'policy-4'    => array( 'resources-policy-4.jpg', 'Student writing in a notebook' ),
			'bus'         => array( 'admissions-transport.jpg', 'Yellow school bus on the road' ),
			'fees'        => array( 'admissions-fee.jpg', 'Students studying together in the library' ),
			'building'    => array( 'doc-commercial-license.jpg', 'Glass office building against the sky' ),
			'safety'      => array( 'doc-civil-defence.jpg', 'Fire extinguisher on a wall' ),
			'health'      => array( 'doc-clinic.jpg', 'Stethoscope on a white desk' ),
			'food'        => array( 'doc-drinking-water.jpg', 'Water poured into a glass' ),
			'sport'       => array( 'facility-3.jpg', 'Indoor sports hall' ),
			'calendar'    => array( 'doc-calendar.jpg', 'Open planner with handwritten notes' ),
			'parents'     => array( 'doc-parent-council.jpg', 'Two people talking at a meeting table' ),
			'digital'     => array( 'facility-2.jpg', 'Robotic arm in the computer science lab' ),
			'farm'        => array( 'facility-6.jpg', 'Student gardening in the organic farm' ),
			'kindergarten' => array( 'about-hero.jpg', 'Young students drawing at their desks' ),
		);
		// For the rest, in turn.
		$rotation = array(
			array( 'doc-teachers.jpg', 'Teacher with students in a classroom' ),
			array( 'doc-smc.jpg', 'Empty boardroom with a long table' ),
			array( 'academics-courses.jpg', 'Students studying at desks in a bright classroom' ),
			array( 'doc-self-certification.jpg', 'Clipboard on a wooden desk' ),
			array( 'about-vision.jpg', 'Students walking together along a school corridor' ),
			array( 'doc-affidavit.jpg', 'Hand signing a document with a fountain pen' ),
			array( 'about-primary.jpg', 'Smiling student holding books with classmates' ),
			array( 'doc-disclosure.jpg', 'Documents on a clipboard on a desk' ),
		);

		// Title, path under wp-content/uploads on seps-auh.com, photo key ('' = rotation).
		$policies = array(
			array( 'Attendance Policy', '2025/11/ATTENDANCE-POLICY.pdf', 'policy-1' ),
			array( 'Curriculum Policy', '2025/11/CURRICULUM-POLICY.pdf', 'policy-2' ),
			array( 'Assessment Policy', '2025/12/Assessment-Policy.pdf', 'policy-3' ),
			array( 'Student Protection Policy', '2025/11/Student-Protection-Policy-SEPS-.pdf', 'policy-4' ),
			array( 'Student Administrative Affairs Policy', '2025/11/STUDENT-ADMINISTRATIVE-AFFAIRS-POLICY.pdf', '' ),
			array( 'School Building and Facilities Policy', '2026/01/School-Building-and-Facilities-Policy.pdf', 'building' ),
			array( 'Financial Auditing and Reporting Policy', '2026/01/School-Policy-on-Financial-Auditing-and-Report-1.pdf', '' ),
			array( 'Student Performance Report Policy', '2026/01/Policy-on-Student-Performance-Report.pdf', '' ),
			array( 'Fees Policy', '2026/01/School-Policy-on-Fees.pdf', 'fees' ),
			array( 'Governance Policy', '2026/01/School-Policy-on-Governance.pdf', '' ),
			array( 'Coeducation Policy', '2026/01/School-Policy-on-Coeducation.pdf', '' ),
			array( 'Licensing Policy', '2026/01/School-Policy-on-Licensing.pdf', '' ),
			array( 'Employment Policy', '2026/01/EMPLOYMENT-POLICY.pdf', '' ),
			array( 'Staff Eligibility Policy', '2026/01/STAFF-ELIGIBILITY-POLICY.pdf', '' ),
			array( 'School Record Policy', '2025/11/SCHOOL-RECORD-POLICY.pdf', '' ),
			array( 'Values and Ethics Policy', '2025/11/POLICY-ON-VALUES-AND-ETHICS.pdf', '' ),
			array( 'Extracurricular and Activity Policy', '2025/11/EXTRA-CURRICULAR-AND-ACTIVITY-POLICY.pdf', 'sport' ),
			array( 'Staff Wellbeing Policy', '2025/11/STAFF-WELLBEING-POLICY.pdf', 'health' ),
			array( 'School Calendar & Public Holiday Policy', '2025/11/SCHOOL-CALENDER-PUBLIC-HOLIDAY-POLICY.pdf', 'calendar' ),
			array( 'Professional Code of Ethics Policy', '2025/11/SCHOOL-POLICY-ON-PROFESSIONAL-CODE-OF-ETHICS.pdf', '' ),
			array( 'Reporting Policy', '2025/11/SCHOOL-POLICY-ON-REPORTING.pdf', '' ),
			array( 'PE Policy', '2025/11/PE-POLICY-1.pdf', 'sport' ),
			array( 'Wellbeing Policy', '2025/11/Well-Being-Policy-2.pdf', 'health' ),
			array( 'Compliance Policy', '2025/11/Compliance-Policy.pdf', '' ),
			array( 'Sustainability Policy', '2025/11/School-Policy-on-Sustainability.pdf', 'farm' ),
			array( 'Career and University Guidance Policy', '2025/11/CU-Guidance-Policy-1.pdf', '' ),
			array( 'Inclusion Policy', '2025/11/INCLUSION-POLICY.pdf', '' ),
			array( 'Gifted and Talented Education Policy', '2025/11/GIFTED-AND-TALENTED-EDUCATION-POLICY.pdf', '' ),
			array( 'Transportation Policy', '2026/10/School-Transportation-Policy.pdf', 'bus' ),
			array( 'Safeguarding Policy', '2025/11/School-Safeguarding-policy-.pdf', '' ),
			array( 'Parent Engagement Policy', '2025/12/Parent-Engagement-Policy.pdf', 'parents' ),
			array( 'Educational Risk Policy', '2026/01/Educational-Risk-PolicyUpdated.pdf', '' ),
			array( 'Student Behaviour Policy', '2025/11/Student-Behavior-Policy-SEPS-.pdf', '' ),
			array( 'Student Mental Health Policy', '2025/11/Student-Mental-Health-Policy-.pdf', 'health' ),
			array( 'Digital Policy', '2025/12/DIGITAL-POLICY-1.pdf', 'digital' ),
			array( 'Cultural Consideration Policy', '2025/11/CULTURAL-CONSIDERATION-POLICY-.pdf', '' ),
			array( 'In-School Specialist Service Policy', '2025/11/IN-SCHOOL-SPECIALIST-SERVICE-POLICY.pdf', '' ),
			array( 'Food and Nutrition Policy', '2026/02/Food-and-Nutrition-Policy-1.pdf', 'food' ),
			array( 'Quality Assurance Policy', '2026/01/QUALITY-ASSURANCE-POLICY-SEALED.pdf', '' ),
			array( 'Kindergarten MoE Subjects Policy (English)', '2026/02/KINDERGARTEN-MOE-SUBJECTS-POLICY-ENGLISH.pdf', 'kindergarten' ),
			array( 'Kindergarten MoE Subjects Policy (Arabic)', '2026/02/KINDERGARTEN-MOE-SUBJECTS-POLICY-ARABIC.pdf', 'kindergarten' ),
			array( 'Health & Safety Policy', '2025/11/Health-Safety-policy-updated.pdf', 'safety' ),
			array( 'Occupational Safety & Health (OSH) Policy', '2025/05/SEPS.OSH_.POL_.01.pdf', 'safety' ),
		);

		// Short titles that differ from "<title> Policy" (design list).
		$labels = array(
			'Coeducation Policy'                         => 'Co-education',
			'School Record Policy'                       => 'School Records',
			'Extracurricular and Activity Policy'        => 'Extra-Curricular & Activities',
			'School Calendar & Public Holiday Policy'    => 'School Calendar & Public Holidays',
			'PE Policy'                                  => 'Physical Education',
			'In-School Specialist Service Policy'        => 'In-School Specialist Services',
			'Kindergarten MoE Subjects Policy (English)' => 'KG MoE Subjects (English)',
			'Kindergarten MoE Subjects Policy (Arabic)'  => 'KG MoE Subjects (Arabic)',
		);

		$cards = array();
		$turn  = 0;

		foreach ( $policies as [ $title, $path, $photo ] ) {
			[ $file, $alt ] = '' !== $photo ? $photos[ $photo ] : $rotation[ $turn++ % count( $rotation ) ];

			$cards[] = array(
				'image'      => $this->image( $file, $alt ),
				'title'      => $title,
				'text'       => '',
				// No link text: the whole card opens the PDF.
				'link'       => $this->school_link( '', $path, sanitize_file_name( strtolower( $title ) ) . '.pdf', $title ),
				// Short title in "All School Policies (43)".
				'list_label' => $labels[ $title ] ?? str_replace( ' and ', ' & ', preg_replace( '/ Policy$/', '', $title ) ),
			);
		}

		return $cards;
	}

	/**
	 * Admissions page: process, fees, transport, uniform, registrations,
	 * withdrawals and admissions FAQs (FAQ posts in the "Admissions" topic).
	 */
	private function seed_admissions(): void {
		$register = $this->link( 'register-now', 'Apply Now' );
		$link     = static fn( string $title, string $url = '#' ): array => array(
			'url'    => $url,
			'title'  => $title,
			'target' => '',
		);

		// Admissions FAQs. Only the first answer is in the design; the others
		// summarise content published elsewhere on the site.
		$topic = term_exists( 'Admissions', 'seps_faq_topic' ) ?: wp_insert_term( 'Admissions', 'seps_faq_topic' );
		$faqs  = array(
			array( 'What curriculum does the school follow?', 'We follow the CBSE (Central Board of Secondary Education) curriculum, offering a structured and well-balanced academic framework from KG I to Grade XII.' ),
			array( 'What is the admission process?', 'Complete the online registration form, then submit the printed form together with the documents listed under Admission Process on this page. Our admissions team will guide you through the next steps.' ),
			array( 'What are the school timings?', 'From Monday to Thursday the school day runs from the 7:25 AM assembly to 2:10 PM. Friday is a half day. The full timetable is on the Academics page.' ),
			array( 'Does the school offer extracurricular activities?', 'Yes. Students can take part in sports, arts, music, clubs and student council initiatives that complement classroom learning.' ),
			array( 'Is transportation available?', 'Yes. School transport is provided through Fast Rent a Car, our authorized transport provider. See Transport on this page for details and fees.' ),
		);
		$faq_ids = array();
		foreach ( $faqs as $index => [ $question, $answer ] ) {
			$id = $this->post(
				'seps_faq',
				'faq-admissions-' . ( $index + 1 ),
				array(
					'post_title'   => $question,
					'post_content' => $answer,
					'menu_order'   => 100 + $index,
				)
			);
			if ( is_array( $topic ) ) {
				wp_set_object_terms( $id, (int) $topic['term_id'], 'seps_faq_topic' );
			}
			$faq_ids[] = $id;
		}

		$list = static fn( array $items ): string => '<ul><li>' . implode( '</li><li>', $items ) . '</li></ul>';

		$sections = array(
			array(
				'acf_fc_layout' => 'page_hero',
				'title'         => 'Begin Your Child’s Journey at SEPS',
				'text'          => 'Give your child a strong start with quality CBSE education in a supportive learning environment, where academic growth, values and holistic development go hand in hand.',
				'note'          => 'Admissions 2026–2027',
				'button'        => $register,
				'image'         => $this->image( 'admissions-hero.jpg', 'Graduate in cap and gown holding books' ),
				'decor'         => 'none',
			),
			array(
				'acf_fc_layout' => 'requirements',
				'anchor'        => 'admission-process',
				'heading'       => 'Admission Process',
				'intro'         => 'Dear Parent, welcome to Sunrise English Private School. We are pleased that you are considering SEPS for your child’s education.',
				'button'        => $register,
				'left_title'    => 'Age Requirements',
				'left_rows'     => array(
					array(
						'badge' => 'KG 1',
						'text'  => '4 years by 31st March 2026',
					),
					array(
						'badge' => 'KG 2',
						'text'  => '5 years by 31 March 2026, or passed KG 1 within the UAE under MOE recognition',
					),
					array(
						'badge' => 'Grade 1',
						'text'  => '6 years by 31 March 2026, or passed KG 2 within the UAE under MOE recognition',
					),
					array(
						'badge' => 'Grade 2+',
						'text'  => 'Based on the Transfer Certificate and Final Report Card of the previous year, duly attested and stamped by the Ministry of Foreign Affairs and the Embassy in the country of origin.',
					),
				),
				'right_title'   => 'Documents Required',
				'right_items'   => implode(
					"\n",
					array(
						'Printed online registration form',
						'2 photographs',
						'Valid Emirates ID copies of the student and parents',
						'Attested Transfer Certificate, for Grade 2 and above',
						'Final report card of the last grade attended',
						'Vaccination record',
						'Electricity/water bill or tenancy contract mentioning the premises ID',
						'Passport and residence visa copies of the student/parent',
						'Attested birth certificate',
					)
				),
			),
			array(
				'acf_fc_layout' => 'info_cards',
				'background'    => 'navy',
				'corner'        => 1,
				'anchor'        => 'fee-structure',
				'heading'       => 'Fee Structure',
				'intro'         => '<p>We keep our fee information clear and accessible for families. Find details on fee terms, payment timings, accepted payment methods and bank transfer information below.</p>',
				'button'        => array(
					'url'    => (string) wp_get_attachment_url( $this->document( 'fee-structure-2026-27.pdf', 'Fee Structure' ) ),
					'title'  => 'View Fee Structure 2026–27',
					'target' => '_blank',
				),
				'button_2'      => $this->school_link( 'CBSE Registration & Board Exam Fees', '2026/09/CBSE-REGISTRATION-AND-BOARD-EXAM-FEE-DETAILS-2-1-1.pdf', 'cbse-registration-board-exam-fees.pdf', 'CBSE Registration and Board Exam Fee Details' ),
				'icon_style'    => 'above',
				'cards'         => array(
					array(
						'icon'  => 'payment',
						'title' => 'Modes of Payment',
						'width' => 'full',
						'text'  => '<p>Payment can be made by <strong>cash at the school counter, current-dated cheque or bank transfer.</strong> For bank transfers, please mention the student\'s name, grade and section as the reference.</p>',
						'rows'  => array(),
					),
					array(
						'icon'  => 'calendar',
						'title' => 'Three Terms a Year',
						'width' => 'half',
						'text'  => '<p>School fees are collected in three terms: <strong>April, October and January</strong>. Part-payment of fees is not permitted.</p>',
						'rows'  => array(),
					),
					array(
						'icon'  => 'clock',
						'title' => 'Collection Hours',
						'width' => 'half',
						'text'  => '<p><strong>Sunday to Thursday</strong>: 8:00 AM – 2:00 PM<br><strong>Friday &amp; Saturday</strong>: 8:00 AM – 12:00 PM</p>',
						'rows'  => array(),
					),
					array(
						'icon'  => '',
						'title' => 'Bank Transfer Details',
						'width' => 'full',
						'text'  => '',
						'rows'  => array(
							array(
								'label' => 'Account Name',
								'value' => 'Sunrise English Private School',
							),
							array(
								'label' => 'Bank Name',
								'value' => 'Abu Dhabi Commercial Bank',
							),
							array(
								'label' => 'Account No.',
								'value' => '252369920001',
							),
							array(
								'label' => 'IBAN',
								'value' => 'AE980030000252369920001',
							),
						),
					),
				),
				'image'         => $this->image( 'admissions-fee.jpg', 'Students studying together in the library' ),
				'image_style'   => 'right',
			),
			array(
				'acf_fc_layout' => 'text_image',
				'background'    => 'white',
				'anchor'        => 'transport',
				'heading'       => 'Transport',
				'content'       => '<p>Sunrise English Private School provides safe and reliable transportation through <strong>Fast Rent a Car,</strong> our authorized transport provider. Students should arrive at their pick-up point at least 5 minutes before the scheduled bus time.</p><p>For <strong>KG1 to Grade 6</strong>, an authorized adult with a Guardian Card must be present at drop-off. Alternative drop-off and later return requests require prior written approval and are subject to route and seat availability.</p>',
				'buttons'       => array(
					array(
						'link'  => $this->school_link( 'View Transport Fee', '2024/03/BUS-FEE-2023-2024-1-1.pdf', 'transport-fee.pdf', 'Transport Fee' ),
						'style' => 'accent',
					),
					array(
						'link'  => $this->school_link( 'View Transport Fee Policy', '2024/03/SEPS-TRANSPORT-FEE-POLICY-2.pdf', 'transport-fee-policy.pdf', 'Transport Fee Policy' ),
						'style' => 'primary',
					),
				),
				'image'         => $this->image( 'admissions-transport.jpg', 'Yellow school bus on the road' ),
				'image_size'    => 'narrow',
				'decor'         => 'flower',
			),
			array(
				'acf_fc_layout' => 'info_cards',
				'background'    => 'lilac',
				'corner'        => 0,
				'anchor'        => 'uniform',
				'heading'       => 'Uniform',
				'intro'         => '<p>All students at Sunrise English Private School must wear a <strong>clean, neatly ironed and complete school uniform</strong>, maintaining a smart and presentable appearance.</p>',
				'icon_style'    => 'inline',
				'cards'         => array(
					array(
						'icon'  => 'boy',
						'title' => 'Boys',
						'width' => 'half',
						'text'  => $list( array( 'Fancy shoes are not allowed', 'Hair must be short and neatly trimmed', 'Full-sleeve shirts and round-neck inner T-shirts are not allowed', 'Shirts must be neatly tucked in' ) ),
						'rows'  => array(),
					),
					array(
						'icon'  => 'girl',
						'title' => 'Girls',
						'width' => 'half',
						'text'  => $list( array( 'Short hair must not fall on the brow or face', 'Long hair must be worn in double plaits with black ribbons', 'Flowers or decorative ornaments are not allowed' ) ),
						'rows'  => array(),
					),
					array(
						'icon'  => '',
						'title' => 'Regular Uniform',
						'width' => 'half',
						'text'  => '<p><strong>For Boys</strong>: Dark grey classic trousers, sky blue shirt with school logo, school tie, black belt, navy blue socks and black shoes.</p><p><strong>For Girls</strong>: Sky blue shirt, blue and white checked pinafore with school logo, navy blue socks and black ribbon.</p>',
						'rows'  => array(),
					),
					array(
						'icon'  => '',
						'title' => 'Same for Girls & Boys',
						'width' => 'half',
						'text'  => '<p><strong>Sports Uniform</strong>: White polo shirt with house colour and school logo, navy blue track pants with house colour lining, navy blue socks and white canvas shoes.</p><p><strong>Winter Jacket</strong>: Navy blue fleece jacket.</p>',
						'rows'  => array(),
					),
				),
				'image'         => $this->image( 'admissions-uniform.jpg', 'Teacher writing on a chalkboard' ),
				'image_style'   => 'circle',
			),
			array(
				'acf_fc_layout' => 'text_image',
				'background'    => 'navy',
				'anchor'        => 'registrations',
				'heading'       => 'Registrations',
				'content'       => '<p>Stay informed about the registration and admission timelines for the 2027–2028 academic year, including registration dates, interviews, document submission, entrance tests and fee payment.</p>',
				'buttons'       => array(
					array(
						'link'  => $this->school_link( 'Download Admission Timelines 2027–28', '2026/11/REGISTRATION-AND-ADMISSION-TIMELINES-2027-1-1.pdf', 'registration-admission-timelines-2027-28.pdf', 'Registration and Admission Timelines 2027–2028' ),
						'style' => 'accent',
					),
					array(
						'link'  => $this->school_link( 'SEPS Parent-School Contract', '2026/06/SEPS-Parent-School-Contract-.pdf', 'seps-parent-school-contract.pdf', 'SEPS Parent-School Contract' ),
						'style' => 'outline',
					),
				),
				'image'         => $this->image( 'admissions-registration.jpg', 'Parent reading with a child in a library' ),
				'image_size'    => 'wide',
				'decor'         => 'halves',
			),
			array(
				'acf_fc_layout' => 'checklist',
				'anchor'        => 'withdrawals',
				'heading'       => 'Withdrawals',
				'notice_icon'   => 'alert',
				'notice_title'  => 'Withdrawal Notice',
				'notice_text'   => '<p>Parents who wish to withdraw their ward from the school at any time must submit a <strong>TC application in the prescribed format</strong> available on the school website.</p>',
				'notice_image'  => $this->image( 'admissions-withdrawal-notice.jpg', 'Three students studying outdoors with a laptop' ),
				'list_title'    => 'Application Checklist',
				'list_intro'    => '<p>Please ensure all required documents are ready before submitting the application. <strong>Incomplete applications cannot be processed.</strong></p>',
				'list'          => $list(
					array(
						'Clear all pending dues before submitting the form.',
						'<strong>N.O.C. from the new school</strong> is required for transfers within Abu Dhabi, Al Ain or the Western Region.',
						'TCs are issued within <strong>10 working days</strong> during the academic year.',
						'Post-academic-year applications must be submitted by the <strong>second week of January.</strong>',
						'Early TC requests require <strong>ADEK approval.</strong>',
						'Mid-session discontinuation requires <strong>Ministry approval.</strong>',
						'The student\'s attendance must continue until the last date stated on the TC form.',
						'TCs for use outside Abu Dhabi require <strong>Abu Dhabi Education Council attestation.</strong>',
						'TC issuance is subject to <strong>seat availability.</strong>',
						'TC requests are suspended during summer vacation; submit requests <strong>15 days before school closure</strong> if discontinuing after the break.',
						'For <strong>Grades X &amp; XII</strong>, TCs are issued after results are declared and ADEK approval is received.',
					)
				),
				'button'        => $this->school_link( 'Download TC Application Form', '2026/11/SEPS-TC-FORM.pdf', 'tc-application-form.pdf', 'TC Application Form' ),
				'image'         => $this->image( 'admissions-withdrawal.jpg', 'Student listening to a teacher in class' ),
			),
			array(
				'acf_fc_layout' => 'faq',
				'anchor'        => 'faqs',
				'background'    => 'white',
				'heading'       => "Frequently Asked\nQuestions",
				'image'         => $this->image( 'admissions-faq.jpg', 'Three students studying on a bench outdoors' ),
				'items'         => $faq_ids,
			),
		);

		update_field( 'field_seps_page_sections', $sections, $this->pages['admissions'] );
	}

	/**
	 * Student Life page: hero, student council, activities, achievements,
	 * media gallery and campus tour.
	 */
	private function seed_student_life(): void {
		$link = static fn( string $title, string $url = '#' ): array => array(
			'url'    => $url,
			'title'  => $title,
			'target' => '',
		);
		$card = fn( string $image, string $alt, string $title, string $text = '', ?array $url = null ): array => array(
			'image' => $this->image( $image, $alt ),
			'title' => $title,
			'text'  => $text,
			'link'  => $url,
		);

		// Whole-card link (no button text) to a report PDF on seps-auh.com.
		$report = fn( string $path, string $name, string $title ): array => $this->school_link( '', $path, $name, $title );

		$years = array(
			array( 'student-life-year-1.jpg', 'Curved library bookshelves', '2023–24' ),
			array( 'student-life-year-2.jpg', 'Students working in a classroom', '2024–25' ),
			array( 'student-life-year-3.jpg', 'Graduates throwing their caps in the air', '2025–26' ),
		);

		// Each year opens the school's achievements report (from seps-auh.com/achievements).
		$achievements = array(
			array( 'Celebrating the achievements and milestones of our students from the 2023–24 academic year.', $this->school_link( 'View', '2024/11/School-Achievements-23-24.pdf', 'school-achievements-2023-24.pdf', 'School Achievements 2023–24' ) ),
			array( 'Discover the academic, creative, sporting and extracurricular achievements from 2024–25.', $this->school_link( 'View', '2024/11/School-Achievements-24-25.pdf', 'school-achievements-2024-25.pdf', 'School Achievements 2024–25' ) ),
			array( 'Explore the latest achievements, milestones and accomplishments from the 2025–26 academic year.', $this->school_link( 'View', '2026/06/School-Achievements-2025-2026.pdf', 'school-achievements-2025-26.pdf', 'School Achievements 2025–26' ) ),
		);

		// Each year opens its albums on the Photo Gallery page. Texts as in the
		// design (the year labels and descriptions do not match; see OPEN-QUESTIONS.md).
		$albums  = (string) get_permalink( $this->pages['photo-gallery'] );
		$view    = static fn( string $year ): array => array(
			'url'    => add_query_arg( 'school-year', $year, $albums ) . '#albums',
			'title'  => 'View',
			'target' => '',
		);
		$gallery = array(
			array( 'Memorable moments from the 2022–23 academic year.', $view( '2023-24' ) ),
			array( 'A glimpse into school life and memorable moments from 2023–24.', $view( '2024-25' ) ),
			array( 'Explore moments from classrooms, activities, events and celebrations from 2024–25.', $view( '2025-26' ) ),
		);

		// Achievements and gallery: one card per school year, each with a "View" button.
		$year_cards = static fn( array $rows ): array => array_map(
			static fn( array $year, array $row ): array => $card( $year[0], $year[1], $year[2], $row[0], $row[1] ),
			$years,
			$rows
		);

		$sections = array(
			array(
				'acf_fc_layout' => 'page_hero',
				'title'         => 'More Than a School Day',
				'text'          => 'From learning and leadership to sports, activities and friendships, SEPS gives students the space to discover their strengths and make the most of their school years.',
				'note'          => '',
				'button'        => $link( 'Learn More', '#student-council' ),
				'image'         => $this->image( 'student-life-hero.jpg', 'Young graduate in cap and gown making a heart with her hands' ),
				'image_focus'   => 'top',
				'decor'         => 'flower',
			),
			array(
				'acf_fc_layout' => 'card_list',
				'background'    => 'lilac',
				'heading'       => 'Student Council 2025–2026',
				'intro'         => '<p>We warmly congratulate the elected members of the School Cabinet and Council of Ministers for the 2025–2026 academic year.</p><p>Your election reflects the leadership qualities you have demonstrated and the trust your peers have placed in you. As you take on these responsibilities, lead with integrity, serve by example and uphold the values and standards of our school community.</p><p>We look forward to the positive changes, ideas and initiatives you will bring to SEPS during your tenure.</p>',
				'signature'     => "With appreciation,\nFaculty & Staff, Sunrise English Private School",
				'button'        => null,
				'display'       => 'carousel',
				'columns'       => '4',
				'image_height'  => 'medium',
				'panel'         => 1,
				'panel_title'   => 'Elected Cabinet & Council of Ministers',
				'cards'         => array(
					$card( 'student-life-council-1.jpg', 'Utsukta Gurung', 'Utsukta Gurung', 'Home Minister' ),
					$card( 'student-life-council-2.jpg', 'Annmiya Aby', 'Annmiya Aby', 'Health Minister' ),
					$card( 'student-life-council-3.jpg', 'Samit TV', 'Samit TV', 'Culture Minister' ),
					$card( 'student-life-council-4.jpg', 'Shreyas Sanil', 'Shreyas Sanil', 'Sports Minister' ),
				),
				'image'         => 0,
				'decor'         => 'none',
				'anchor'        => 'student-council',
			),
			array(
				'acf_fc_layout' => 'card_list',
				'background'    => 'white',
				'heading'       => 'Education, National Identity & Activities',
				'intro'         => '<p>Learning at SEPS extends beyond the classroom through cultural celebrations, national occasions, creative activities and community initiatives that help students explore their talents and build a strong sense of identity.</p>',
				'signature'     => '',
				'button'        => $link( 'Read More', get_permalink( $this->pages['news-events'] ) ),
				'display'       => 'carousel',
				'dots'          => 0, // Arrows only, as in the design.
				'columns'       => '4',
				'image_height'  => 'small',
				'panel'         => 1,
				'panel_title'   => '',
				// Activity reports from seps-auh.com/reports: the four in the design, then the
				// other three (with photos reused from elsewhere on the site). Each opens its PDF.
				'cards'         => array(
					$card( 'student-life-activity-1.jpg', 'Students pointing at a world map with flags', 'GCC Exhibition Report 2024', '', $report( '2024/11/Report-on-GCC-exhibition-2024.pdf', 'gcc-exhibition-report-2024.pdf', 'GCC Exhibition Report 2024' ) ),
					$card( 'student-life-activity-2.jpg', 'Students visiting an art exhibition', 'National Day Report 2023', '', $report( '2024/11/National-Day-Report-2023.pdf', 'national-day-report-2023.pdf', 'National Day Report 2023' ) ),
					$card( 'student-life-activity-3.jpg', 'Flag flying against the sky', 'Flag Day Assembly 2023', '', $report( '2024/11/2-Flag-Day-Assembly-2023-Report.pdf', 'flag-day-assembly-2023-report.pdf', 'Flag Day Assembly 2023' ) ),
					$card( 'student-life-activity-4.jpg', 'Children working together on a flags project', 'Emirates Red Crescent', '', $report( '2024/11/3.1.5-Report-Emirates-Red-Crescent-1.pdf', 'emirates-red-crescent-report.pdf', 'Emirates Red Crescent Report' ) ),
					$card( 'about-vision.jpg', 'Students walking together along a school corridor', 'Commemoration Day Report', '', $report( '2024/11/Report-of-commemoration-day-.pdf', 'commemoration-day-report.pdf', 'Commemoration Day Report' ) ),
					$card( 'about-primary.jpg', 'Smiling student holding books with classmates', 'Grade 7 Visual Arts Exhibition Trip', '', $report( '2024/11/Educational-trip-grade-7-for-visual-Arts-exhibition.pdf', 'grade-7-visual-arts-exhibition-trip.pdf', 'Grade 7 Visual Arts Exhibition Trip' ) ),
					$card( 'admissions-transport.jpg', 'Yellow school bus on the road', 'Future Riders Program Field Trip', '', $report( '2024/11/9.-Field-Trip-Future-Riders-Program-.pdf', 'future-riders-field-trip.pdf', 'Future Riders Program Field Trip' ) ),
				),
				'image'         => $this->image( 'student-life-activities.jpg', 'Young student drawing with a pencil' ),
				'decor'         => 'none',
				'anchor'        => 'activities',
			),
			array(
				'acf_fc_layout' => 'card_list',
				'background'    => 'navy',
				'heading'       => "Celebrating Our Achievements\nThrough the Years",
				'intro'         => '<p>Every achievement tells a story of effort, talent and determination. Explore the milestones and accomplishments that have shaped the Sunrise English Private School community through the years.</p>',
				'signature'     => '',
				'button'        => $this->school_link( 'View Teachers’ Achievements 2025–26', '2026/06/Teachers-achievement-2025-2026.pdf', 'teachers-achievements-2025-26.pdf', 'Teachers’ Achievements 2025–26' ),
				'display'       => 'carousel',
				'columns'       => '3',
				'image_height'  => 'large',
				'panel'         => 0,
				'panel_title'   => '',
				'cards'         => $year_cards( $achievements ),
				'image'         => 0,
				'decor'         => 'sun',
				'anchor'        => 'achievements',
			),
			array(
				'acf_fc_layout' => 'card_list',
				'background'    => 'lilac',
				'heading'       => 'Media Gallery',
				'intro'         => '<p>Every school year brings moments worth remembering. Explore our gallery of classrooms, celebrations, activities and everyday experiences that make life at SEPS memorable.</p>',
				'signature'     => '',
				'button'        => null,
				'display'       => 'grid',
				'columns'       => '3',
				'image_height'  => 'large',
				'panel'         => 0,
				'panel_title'   => '',
				'cards'         => $year_cards( $gallery ),
				'image'         => 0,
				'decor'         => 'none',
				'anchor'        => 'media-gallery',
			),
			array(
				'acf_fc_layout' => 'card_list',
				'background'    => 'lilac',
				'heading'       => 'Arts at SEPS',
				'intro'         => '<p>Creativity is part of everyday learning at SEPS. Students explore visual arts, music, dance and drama through classes, clubs, exhibitions and school performances.</p>',
				'signature'     => '',
				'button'        => null,
				'display'       => 'grid',
				'columns'       => '3',
				'image_height'  => 'large',
				'panel'         => 0,
				'panel_title'   => '',
				// Placeholder photos, as in the design. No galleries exist yet, so the
				// cards have no "View" button (add a link per card when they do).
				'cards'         => array(
					$card( 'facility-5.jpg', 'Students raising hands in a science class', 'Visual Arts', 'Drawing, painting and craft work from classrooms and exhibitions.' ),
					$card( 'student-life-year-2.jpg', 'Students working in a classroom', 'Music', 'Vocal and instrumental performances from assemblies and events.' ),
					$card( 'student-life-year-3.jpg', 'Graduates throwing their caps in the air', 'Dance & Drama', 'Stage performances from cultural days and annual celebrations.' ),
				),
				'image'         => 0,
				'decor'         => 'none',
				'anchor'        => 'arts',
			),
			array_merge(
				array(
					'acf_fc_layout' => 'alumni',
					'anchor'        => 'alumni',
				),
				$this->alumni(
					'Stay Connected with SEPS Alumni',
					'Once a Sunrisean, always a Sunrisean. Update your details so we can keep you informed about school news, invite you to reunions and connect you with fellow alumni and current students.',
					array(
						// The school's alumni form (seps-auh.com/alumni).
						'url'    => 'https://docs.google.com/forms/d/1ERb_76RFgh98MjXLfzH_DrRW0hy9FmdSuzdQnmbRJyw/viewform',
						'title'  => 'Update Your Details',
						'target' => '_blank',
					)
				)
			),
			array(
				'acf_fc_layout'  => 'text_image',
				'background'     => 'white',
				'heading'        => 'Discover Our Campus',
				'content'        => '<p>Step inside a learning environment built for more than the classroom, with science labs, robotics, art and music rooms, a library and spaces for learning, activities and student life.</p><p>Come see the SEPS learning environment for yourself and discover the spaces where students learn, create and grow.</p>',
				'buttons'        => array(
					array(
						'link'  => $this->link( 'contact', 'Contact Us' ),
						'style' => 'primary',
					),
				),
				'image'          => $this->image( 'student-life-campus.jpg', 'The Sunrise English Private School building' ),
				'image_size'     => 'large',
				'image_position' => 'left',
				'decor'          => 'none',
			),
		);

		update_field( 'field_seps_page_sections', $sections, $this->pages['student-life'] );
	}

	/**
	 * News & Events page: hero, SEPS Chronicle, ADEK calendar, media
	 * gallery (→ Photo Gallery by year), media coverage and the latest
	 * stories (→ Love for the UAE). Its sub-pages are seeded by the
	 * all-news, love-for-uae, reports and gallery steps.
	 */
	private function seed_news_events(): void {
		$coverage = $this->media_coverage();
		$gallery  = (string) get_permalink( $this->pages['photo-gallery'] );
		$year     = fn( string $label ): array => array(
			'url'    => add_query_arg( 'school-year', str_replace( '–', '-', $label ), $gallery ) . '#albums',
			'title'  => 'View',
			'target' => '',
		);
		$cards    = fn( array $rows ): array => array_map(
			fn( array $row ): array => array(
				'image' => $this->photo( $row[0] ),
				'title' => $row[1],
				'text'  => $row[2],
				'link'  => $row[3],
			),
			$rows
		);

		$sections = array(
			array(
				'acf_fc_layout' => 'page_hero',
				'title'         => 'Where SEPS Comes to Life',
				'text'          => 'Stay connected with the latest news, events and stories from Sunrise English Private School, from academic activities and student achievements to celebrations, competitions and community initiatives.',
				'note'          => '',
				'button'        => $this->link( 'all-news', 'View News' ),
				'button_2'      => $this->link( 'photo-gallery', 'Explore News' ),
				'image'         => $this->photo( 'news-events-hero.jpg' ),
				'image_focus'   => 'center',
				'decor'         => 'none',
			),
			array(
				'acf_fc_layout'  => 'text_image',
				'background'     => 'lilac',
				'anchor'         => 'chronicle',
				'heading'        => 'SEPS Chronicle',
				'content'        => '<p>A collection of the moments, milestones and stories that make life at SEPS memorable.</p><p>Explore student achievements, school events, activities and celebrations that showcase the many ways our community learns, participates and grows together.</p>',
				'buttons'        => array(
					array(
						'link'  => $this->school_link( 'View SEPS Chronicle', '2026/01/The-sunrise-Chronicle.pdf', 'sunrise-chronicle.pdf', 'The Sunrise Chronicle' ),
						'style' => 'primary',
					),
				),
				'image'          => $this->image( 'news-events-chronicle.jpg', 'Students talking with a teacher in the library' ),
				'image_size'     => 'circle',
				'image_position' => 'left',
				'decor'          => 'flower_photo',
				'corner'         => 1,
			),
			array(
				'acf_fc_layout'  => 'text_image',
				'background'     => 'white',
				'anchor'         => 'school-calendar', // Footer "School Calendar".
				'heading'        => 'ADEK School Calendar',
				'content'        => '<p>Stay up to date with important dates across the school year, including academic terms, holidays and key school milestones.</p><p>Keep the calendar handy to plan ahead and stay informed throughout the year.</p>',
				'buttons'        => array(
					array(
						'link'  => $this->school_link( 'View Calendar', '2026/10/ADEK-School-Calendar-Indian-SUNRISE-ENGLISH-PRIVATE-SCHOOL-L.L.C-O.P.C-9120-2026-2027-.pdf', 'adek-school-calendar-2026-27.pdf', 'ADEK School Calendar 2026–27' ),
						'style' => 'primary',
					),
				),
				'image'          => $this->image( 'news-events-calendar.jpg', 'Close-up of a printed calendar' ),
				'image_size'     => 'wide',
				'image_position' => 'right',
				'decor'          => 'none',
				'corner'         => 0,
			),
			array(
				'acf_fc_layout' => 'card_list',
				'background'    => 'navy',
				'heading'       => 'Media Gallery',
				'intro'         => '<p>Every school year brings moments worth remembering. Explore our gallery of classrooms, celebrations, activities and everyday experiences that make life at SEPS memorable.</p>',
				'signature'     => '',
				'button'        => null,
				'display'       => 'grid',
				'columns'       => '3',
				'image_height'  => 'large',
				'panel'         => 0,
				'panel_title'   => '',
				// Each year opens its albums on the Photo Gallery page.
				'cards'         => $cards(
					array(
						array( 'news-events-gallery-1.jpg', '2022–23', 'Memorable moments from the 2022–23 academic year.', $year( '2022–23' ) ),
						array( 'news-events-gallery-2.jpg', '2023–24', 'A glimpse into school life and memorable moments from 2023–24.', $year( '2023–24' ) ),
						array( 'news-events-gallery-3.jpg', '2024–25', 'Explore moments from classrooms, activities, events and celebrations from 2024–25.', $year( '2024–25' ) ),
					)
				),
				'image'         => 0,
				'decor'         => 'halves',
				'anchor'        => 'media-gallery',
			),
			array(
				'acf_fc_layout' => 'card_list',
				'background'    => 'navy',
				'heading'       => 'Media Coverage',
				'intro'         => '<p>SEPS in the news. Browse newspaper features, TV segments and online articles about our students, events and achievements.</p>',
				'signature'     => '',
				'button'        => null,
				'display'       => 'grid',
				'columns'       => '3',
				'image_height'  => 'large',
				'panel'         => 0,
				'panel_title'   => '',
				// Placeholder photos (design). No 2025–26 report has been published yet.
				'cards'         => $cards(
					array(
						array( 'news-events-gallery-1.jpg', '2025–26', 'Press and media coverage of SEPS from the 2025–26 academic year.', null ),
						array( 'news-events-gallery-2.jpg', '2024–25', 'Press and media coverage of SEPS from the 2024–25 academic year.', $coverage['2024–25'] ),
						array( 'news-events-gallery-3.jpg', '2023–24', 'Press and media coverage of SEPS from the 2023–24 academic year.', $coverage['2023–24'] ),
					)
				),
				'image'         => 0,
				'decor'         => 'halves',
				'anchor'        => 'media-coverage',
			),
			array(
				'acf_fc_layout' => 'posts',
				'heading'       => 'Love for the UAE',
				'intro'         => '<p>Explore how our students express their appreciation for the UAE through stories, poems, creative work and reflections on its culture, heritage and national identity.</p><p>Discover student voices that celebrate the country they call home and the values that connect our school community to the UAE.</p>',
				'button'        => $this->link( 'love-for-uae', 'View Blogs' ),
				'category'      => 0,
				'count'         => 3,
				'image'         => $this->image( 'news-events-uae.jpg', 'Student presenting her work while a classmate raises a hand' ),
				'anchor'        => 'love-for-uae',
			),
		);

		update_field( 'field_seps_page_sections', $sections, $this->pages['news-events'] );
	}

	/**
	 * All News (the posts page, a sub-page of News & Events): its hero. The
	 * category tabs, featured story and grid come from the posts.
	 */
	private function seed_all_news(): void {
		update_field(
			'field_seps_page_sections',
			array(
				array(
					'acf_fc_layout' => 'page_hero',
					'title'         => 'All News',
					'text'          => 'The latest stories, achievements and events from across Sunrise English Private School.',
					'note'          => '',
					'button'        => null,
					'button_2'      => null,
					'image'         => $this->photo( 'news-events-hero.jpg' ),
					'image_focus'   => 'center',
					'decor'         => 'none',
				),
			),
			$this->pages['all-news']
		);

		// Sidebar box beside every news article (Site Settings → News articles).
		update_field( 'field_seps_settings_article_cta_title', 'Admissions Open 2027–28', 'option' );
		update_field( 'field_seps_settings_article_cta_text', 'Give your child a strong start at SEPS, from KG to Grade XII.', 'option' );
		update_field( 'field_seps_settings_article_cta_button', $this->link( 'register-now', 'Register Now' ), 'option' );
	}

	/**
	 * Activity reports (seps-auh.com/reports): topic, title, text, PDF path,
	 * Media Library file name, photo.
	 *
	 * @return array<int,array<int,string>>
	 */
	private function reports(): array {
		return array(
			array( 'Exhibitions', 'Report on GCC Exhibition 2024', 'Students showcased the culture and heritage of GCC countries.', '2024/11/Report-on-GCC-exhibition-2024.pdf', 'gcc-exhibition-report-2024.pdf', 'student-life-activity-1.jpg' ),
			array( 'National Identity', 'National Day Report 2023', 'How SEPS celebrated the 52nd UAE National Day.', '2024/11/National-Day-Report-2023.pdf', 'national-day-report-2023.pdf', 'student-life-activity-2.jpg' ),
			array( 'National Identity', 'Flag Day Assembly 2023', 'A special assembly honouring the UAE flag.', '2024/11/2-Flag-Day-Assembly-2023-Report.pdf', 'flag-day-assembly-2023-report.pdf', 'student-life-activity-3.jpg' ),
			array( 'Community', 'Report Emirates Red Crescent', 'Our students’ work with the Emirates Red Crescent.', '2024/11/3.1.5-Report-Emirates-Red-Crescent-1.pdf', 'emirates-red-crescent-report.pdf', 'student-life-activity-4.jpg' ),
			array( 'National Identity', 'Report of Commemoration Day', 'Remembering the UAE’s martyrs with a school-wide tribute.', '2024/11/Report-of-commemoration-day-.pdf', 'commemoration-day-report.pdf', 'nav-feature-admissions.jpg' ),
			array( 'Field Trips', 'Grade 7 Visual Arts Exhibition Trip', 'Grade 7 visit an art exhibition as part of their visual arts studies.', '2024/11/Educational-trip-grade-7-for-visual-Arts-exhibition.pdf', 'grade-7-visual-arts-exhibition-trip.pdf', 'nav-feature-news.jpg' ),
			array( 'Field Trips', 'Field Trip: Future Riders Program', 'Students learn road safety through the Future Riders Program.', '2024/11/9.-Field-Trip-Future-Riders-Program-.pdf', 'future-riders-field-trip.pdf', 'news-4.jpg' ),
		);
	}

	/**
	 * Activity Reports page (sub-page of News & Events): reports as cards
	 * with topic filters; each opens its PDF.
	 */
	private function seed_reports(): void {
		$alts = array(
			'student-life-activity-1.jpg' => 'Students pointing at a world map with flags',
			'student-life-activity-2.jpg' => 'Students visiting an art exhibition',
			'student-life-activity-3.jpg' => 'Flag flying against the sky',
			'student-life-activity-4.jpg' => 'Children working together on a flags project',
		);
		$cards = array_map(
			fn( array $r ): array => array(
				'image' => isset( $alts[ $r[5] ] ) ? $this->image( $r[5], $alts[ $r[5] ] ) : $this->photo( $r[5] ),
				'tag'   => $r[0],
				'title' => $r[1],
				'text'  => $r[2],
				'link'  => $this->school_link( 'View Report (PDF)', $r[3], $r[4], $r[1] ),
			),
			$this->reports()
		);

		update_field(
			'field_seps_page_sections',
			array(
				array(
					'acf_fc_layout' => 'page_hero',
					'title'         => "Activity\nReports",
					'text'          => 'Read reports on the events, trips and national occasions our students take part in, from National Day and Flag Day to exhibitions and community programmes.',
					'note'          => '',
					'button'        => array(
						'url'    => '#reports',
						'title'  => 'View Reports',
						'target' => '',
					),
					'button_2'      => $this->school_link( 'Annual Report', '2026/02/Annual-Report-24-25-FINAL.pdf', 'annual-report-2024-25.pdf', 'Annual Report 2024–25' ),
					'image'         => $this->photo( 'news-events-hero.jpg' ),
					'image_focus'   => 'center',
					'decor'         => 'none',
				),
				array(
					'acf_fc_layout' => 'card_list',
					'background'    => 'white',
					'heading'       => 'All Reports',
					'intro'         => '<p>Each report covers what happened, who took part and what students learned. Select a report to open the full PDF.</p>',
					'signature'     => '',
					'button'        => null,
					'display'       => 'grid',
					'columns'       => '4',
					'image_height'  => 'medium',
					'panel'         => 0,
					'panel_title'   => '',
					'card_style'    => 'bordered',
					'filters'       => 1,
					'cards'         => $cards,
					'image'         => 0,
					'decor'         => 'none',
					'list_title'    => '',
					'anchor'        => 'reports',
				),
			),
			$this->pages['reports']
		);
	}

	/**
	 * Love for the UAE page (sub-page of News & Events): student blogs (PDFs
	 * on seps-auh.com/blog-love-for-uae) and an artwork gallery.
	 */
	private function seed_love_for_uae(): void {
		// Title, byline, path under wp-content/uploads on seps-auh.com.
		$blogs = array(
			array( 'UAE Blog', 'Adityanandan Biju, Grade 11 A', '2024/12/Adityanandan-Biju-11-A-UAE-blog.pdf' ),
			array( 'Love for UAE', 'Santino Antonio, Grade 2 D', '2024/12/Santino-Antonio-2D.pdf' ),
			array( 'Love for UAE', 'Kripa, Grade 7 H', '2024/12/LOVE-FOR-UAE-BLOG-BY-KRIPA-7H-1.pdf' ),
			array( 'Love for UAE', 'French Department, Grades 9 & 10', '2024/12/LOVE-FOR-UAE-BLOG-FRENCH-DEPARTMENT-GR.10-9-BOYS-GIRLS.pdf' ),
			array( 'UAE Blog', 'Ken Saji', '2024/12/KenSaji_UAE-Blog.pdf' ),
			array( 'I Love UAE', 'Darsh M, Grade 4 C', '2024/12/ILOVEUAE-DarshM-4C-1.pdf' ),
			array( 'I Love UAE', 'Nakshatra Denson', '2024/12/I-LOVE-UAE_NAKSHATRA-DENSON.pdf' ),
			array( 'I Love UAE', 'SEPS students', '2024/12/I-LOVE-UAE.pdf' ),
			array( 'Feeling at Home in UAE', 'SEPS students', '2024/12/Feeling-at-Home-in-UAE.pdf' ),
			array( 'Student Reflections', 'SEPS students', '2024/12/Nov-17-Doc-2-4.pdf' ),
			array( 'Love for UAE Gallery', 'Student artwork collection', '2024/12/PDF-Gallery_20241119_072143.pdf' ),
		);

		$cards = array_map(
			fn( array $b ): array => array(
				'image' => 0,
				'title' => $b[0],
				'text'  => $b[1],
				'link'  => $this->school_link( 'Read Blog', $b[2], 'love-for-uae-' . sanitize_file_name( strtolower( basename( $b[2] ) ) ), $b[0] . ' – ' . $b[1] ),
			),
			$blogs
		);

		update_field(
			'field_seps_page_sections',
			array(
				array(
					'acf_fc_layout' => 'page_hero',
					'title'         => "Love for\nthe UAE",
					'text'          => 'Stories, poems, artwork and reflections from SEPS students celebrating the country they call home, its culture, heritage and values.',
					'note'          => '',
					'button'        => array(
						'url'    => '#student-blogs',
						'title'  => 'Read the Blogs',
						'target' => '',
					),
					'button_2'      => array(
						'url'    => '#gallery',
						'title'  => 'View Gallery',
						'target' => '',
					),
					'image'         => $this->photo( 'love-uae-hero.jpg' ),
					'image_focus'   => 'center',
					'decor'         => 'none',
				),
				array(
					'acf_fc_layout' => 'card_list',
					'background'    => 'white',
					'heading'       => 'Student Blogs',
					'intro'         => '<p>Written by students across every grade for the Love for UAE campaign. Select a blog to read it in full.</p>',
					'signature'     => '',
					'button'        => null,
					'display'       => 'grid',
					'columns'       => '4',
					'image_height'  => 'large',
					'panel'         => 0,
					'panel_title'   => '',
					'card_style'    => 'document',
					'filters'       => 0,
					'cards'         => $cards,
					'image'         => 0,
					'decor'         => 'none',
					'list_title'    => '',
					'anchor'        => 'student-blogs',
				),
				array(
					'acf_fc_layout' => 'photo_grid',
					'heading'       => 'Gallery',
					'intro'         => 'Artwork and moments from the Love for UAE celebrations at SEPS.',
					'photos'        => array_map( fn( int $n ): int => $this->photo( "love-uae-art-{$n}.jpg" ), range( 1, 10 ) ),
					'columns'       => '5',
					'anchor'        => 'gallery',
				),
			),
			$this->pages['love-for-uae']
		);
	}

	/**
	 * Photo Gallery page (sub-page of News & Events) and demo albums. The
	 * photos are placeholders reused from other pages.
	 */
	private function seed_gallery(): void {
		if ( ! post_type_exists( 'seps_album' ) ) {
			WP_CLI::warning( 'The Photo Albums post type is missing: update and activate the SEPS Core plugin.' );
			return;
		}

		update_field(
			'field_seps_page_sections',
			array(
				array(
					'acf_fc_layout' => 'page_hero',
					'title'         => 'Photo Gallery',
					'text'          => 'Moments from classrooms, celebrations, sports and everyday life at SEPS.',
					'note'          => '',
					'button'        => null,
					'button_2'      => null,
					'image'         => $this->photo( 'news-events-gallery-2.jpg' ),
					'image_focus'   => 'center',
					'decor'         => 'none',
				),
				array(
					'acf_fc_layout' => 'albums',
					'heading'       => '',
					'per_page'      => 8,
					'anchor'        => '',
				),
			),
			$this->pages['photo-gallery']
		);

		$years = array();
		foreach ( array( '2022–23', '2023–24', '2024–25', '2025–26', '2026–27' ) as $name ) {
			$slug           = str_replace( '–', '-', $name );
			$term           = term_exists( $slug, 'seps_school_year' ) ?: wp_insert_term( $name, 'seps_school_year', array( 'slug' => $slug ) );
			$years[ $name ] = is_array( $term ) ? (int) $term['term_id'] : 0;
		}

		$photos = array( 'facility-1.jpg', 'facility-2.jpg', 'facility-3.jpg', 'facility-4.jpg', 'facility-5.jpg', 'facility-6.jpg', 'student-life-hero.jpg', 'student-life-council-1.jpg', 'student-life-council-2.jpg', 'student-life-council-3.jpg', 'student-life-council-4.jpg' );
		$ids    = array_map( fn( string $file ): int => $this->photo( $file ), $photos );

		// Key, title, date, school year, cover, description.
		$albums = array(
			array( 'album-national-day-2026', 'UAE National Day 2026', '20261130', '2026–27', 'about-primary.jpg', 'Photos from our National Day celebrations on 30 November 2026: performances, traditional dress and student artwork.' ),
			array( 'album-green-week-2026', 'Green Week', '20261112', '2026–27', 'program-primary.jpg', 'Planting drives and eco-friendly projects across the campus.' ),
			array( 'album-flag-day-2026', 'Flag Day Assembly', '20261103', '2026–27', 'nav-feature-student-life.jpg', 'The whole school gathered to raise the flag and honour the UAE.' ),
			array( 'album-tolerance-day-2026', 'International Day of Tolerance', '20261116', '2026–27', 'news-4.jpg', 'Celebrating the many cultures that make up the SEPS family.' ),
			array( 'album-kg-graduation-2026', 'KG Graduation', '20260615', '2025–26', 'news-flag-day.jpg', 'Our youngest graduates celebrate the end of kindergarten.' ),
			array( 'album-arts-crafts-2026', 'Arts & Crafts Showcase', '20260420', '2025–26', 'nav-feature-news.jpg', 'Paintings, crafts and models from every grade.' ),
			array( 'album-sports-day-2026', 'Sports Day', '20260218', '2025–26', 'about-secondary.jpg', 'Track, field and team events on Sports Day.' ),
			array( 'album-science-exhibition-2026', 'Annual Science Exhibition', '20260128', '2025–26', 'nav-feature-admissions.jpg', 'Young scientists present their models and experiments.' ),
			array( 'album-gcc-exhibition-2024', 'GCC Exhibition', '20241120', '2024–25', 'facility-4.jpg', 'Students showcase the culture and heritage of GCC countries.' ),
			array( 'album-national-day-2023', 'UAE National Day 2023', '20231130', '2023–24', 'facility-6.jpg', 'How SEPS celebrated the 52nd UAE National Day.' ),
			array( 'album-flag-day-2022', 'Flag Day 2022', '20221103', '2022–23', 'student-life-hero.jpg', 'Our Flag Day assembly in 2022.' ),
		);

		foreach ( $albums as [ $key, $title, $date, $year, $cover, $text ] ) {
			$id = $this->post(
				'seps_album',
				$key,
				array(
					'post_title'   => $title,
					'post_excerpt' => $text,
					'post_date'    => wp_date( 'Y-m-d H:i:s', (int) strtotime( $date ) ),
				)
			);

			set_post_thumbnail( $id, $this->photo( $cover ) );
			wp_set_object_terms( $id, array( $years[ $year ] ), 'seps_school_year' );
			update_field( 'field_seps_album_date', $date, $id );
			update_field( 'field_seps_album_photos', $ids, $id );
		}

		flush_rewrite_rules( false );
	}

	/**
	 * Thank-you pages, opened by the forms after sending (see form_settings()).
	 */
	private function seed_confirmations(): void {
		$steps = static fn( array $items ): array => array_map(
			static fn( string $text ): array => array( 'text' => $text ),
			$items
		);
		$home  = array(
			'url'    => home_url( '/' ),
			'title'  => 'Back to Home',
			'target' => '',
		);

		$pages = array(
			'registration-submitted' => array(
				'heading'       => 'Registration submitted',
				'text'          => 'Thank you for registering with Sunrise English Private School. Your reference number is {reference}. We have sent a copy to your email.',
				'steps_heading' => 'What happens next',
				'steps'         => $steps(
					array(
						'Our admissions team reviews your registration within 3 working days.',
						'We contact you to book an entrance assessment, if your child’s grade needs one.',
						'You receive the admission decision and next steps by email.',
					)
				),
				'button'        => $home,
				'button_2'      => $this->section_link( 'admissions', 'admission-process', 'View Admission Process' ),
			),
			'enquiry-sent'           => array(
				'heading'       => 'Thank you, we’ve received your enquiry',
				'text'          => 'A member of our team will get back to you within 1–2 working days. For urgent questions, call us on {phone}.',
				'steps_heading' => '',
				'steps'         => array(),
				'button'        => $home,
				'button_2'      => $this->link( 'all-news', 'Read Latest News' ),
			),
			'application-submitted'  => array(
				'heading'       => 'Application received',
				'text'          => 'Thank you for your interest in joining SEPS. Our HR team will review your application and contact shortlisted candidates for an interview.',
				'steps_heading' => 'What happens next',
				'steps'         => $steps(
					array(
						'We review your CV and documents against the role.',
						'Shortlisted candidates are invited for an interview and, for teaching roles, a demo lesson.',
						'We let every applicant know the outcome by email.',
					)
				),
				'button'        => $this->link( 'careers', 'Back to Careers' ),
				'button_2'      => array_merge( $home, array( 'title' => 'Back to Home' ) ),
			),
		);

		foreach ( $pages as $key => $section ) {
			update_field(
				'field_seps_page_sections',
				array( array_merge( array( 'acf_fc_layout' => 'confirmation' ), $section ) ),
				$this->pages[ $key ]
			);
		}
	}

	/**
	 * Contact page: hero, enquiry form, contact details and map.
	 */
	private function seed_contact(): void {
		$lines = static fn( array $items ): string => '<p>' . implode( '<br>', $items ) . '</p>';
		$query = rawurlencode( 'Sunrise English Private School, Mussafah, Abu Dhabi' );

		$sections = array(
			array(
				'acf_fc_layout' => 'page_hero',
				'title'         => 'We’re Here to Connect, Support & Stay in Touch',
				'text'          => 'Have a question about admissions, academics, school life or anything else at SEPS? Get in touch with our team and we’ll be happy to help.',
				'note'          => '',
				'button'        => array(
					'url'    => '#enquiry-form',
					'title'  => 'Send an Enquiry',
					'target' => '',
				),
				'button_2'      => null,
				'image'         => $this->image( 'contact-hero.jpg', 'Child writing in a workbook at a wooden desk' ),
				'image_focus'   => 'center',
				'layout'        => 'wide',
				'decor'         => 'flower',
			),
			array(
				'acf_fc_layout' => 'contact_form',
				'heading'       => 'We’d Love to Hear From You',
				'intro'         => 'Have a question or need more information about SEPS? Send us your enquiry, and our team will get back to you as soon as possible.',
				'form'          => $this->enquiry_form(),
				'image'         => $this->image( 'contact-enquiry.jpg', 'Grandfather and grandson reading together' ),
			),
			array(
				'acf_fc_layout' => 'info_cards',
				'background'    => 'white',
				'corner'        => 0,
				'compact'       => 1,
				'anchor'        => 'contact-details',
				'heading'       => 'Reach Us Directly',
				'intro'         => '<p>Find the essential contact details for Sunrise English Private School, including our phone, email, address and office and school hours.</p>',
				'button'        => null,
				'icon_style'    => 'inline',
				'cards'         => array(
					array(
						'icon'  => 'call',
						'title' => 'Phone & Email',
						'width' => 'half',
						'text'  => '<p><a href="tel:+97125529989">+971 2 552 9989</a><br><a href="mailto:school@seps-auh.com">school@seps-auh.com</a></p>',
						'rows'  => array(),
					),
					array(
						'icon'  => 'clock',
						'title' => 'Office Hours - Accounts only',
						'width' => 'half',
						'text'  => $lines( array( 'Monday–Thursday: 7:00 AM–3:00 PM', 'Friday: 8:00 AM–1:00 PM', 'Saturday: 8:00 AM–11:00 AM' ) ),
						'rows'  => array(),
					),
					array(
						'icon'  => 'heart',
						'title' => 'Postal Address',
						'width' => 'half',
						'text'  => $lines( array( 'Shabiya, ME-09,', 'Near Safeer Mall, Mussafah', 'P.O. Box 71356, Abu Dhabi,', 'United Arab Emirates' ) ),
						'rows'  => array(),
					),
					array(
						'icon'  => 'payment',
						'title' => 'School Hours',
						'width' => 'half',
						'text'  => $lines( array( 'KG: Monday–Friday, 7:30 AM–11:30 AM', 'Grades 1–12: Monday–Thursday, 7:30 AM–2:00 PM', 'Friday: 7:30 AM–11:30 AM' ) ),
						'rows'  => array(),
					),
				),
				'image'         => 0,
				'image_style'   => 'right',
			),
			array(
				'acf_fc_layout' => 'map',
				'anchor'        => 'location',
				'heading'       => 'Our Location',
				'intro'         => 'Find Sunrise English Private School on the map and get directions to our campus.',
				'button'        => array(
					'url'    => 'https://www.google.com/maps/search/?api=1&query=' . $query,
					'title'  => 'View Location',
					'target' => '_blank',
				),
				'embed_url'     => 'https://www.google.com/maps?q=' . $query . '&output=embed',
			),
		);

		update_field( 'field_seps_page_sections', $sections, $this->pages['contact'] );
	}

	/**
	 * Careers page: hero and teaching / non-teaching roles.
	 */
	private function seed_careers(): void {
		$link = static fn( string $title, string $url = '#' ): array => array(
			'url'    => $url,
			'title'  => $title,
			'target' => '',
		);

		$sections = array(
			array(
				'acf_fc_layout'  => 'page_hero',
				'title'          => "Build Your Career\nat SEPS",
				'text'           => 'Join a school community committed to quality education, where educators and staff can contribute their expertise, grow professionally and make a meaningful difference in students’ lives.',
				'note'           => '',
				'button'         => $link( 'Learn More', '#roles' ),
				'button_2'       => null,
				'image'          => $this->image( 'careers-hero.jpg', 'Graduates in caps and gowns on campus' ),
				'image_focus'    => 'center',
				'layout'         => 'standard',
				'decor'          => 'sun',
				'decor_position' => 'top',
			),
			array(
				'acf_fc_layout' => 'stacked_cards',
				'background'    => 'white',
				'heading'       => 'Teaching & Academic Roles',
				'intro'         => 'Explore opportunities to join SEPS’s teaching and academic teams and contribute to students’ learning and development.',
				'image'         => $this->image( 'careers-roles.jpg', 'Smiling graduate in a cap and gown' ),
				'cards'         => array(
					array(
						'image' => $this->image( 'careers-academic.jpg', 'Teacher at the board with students raising hands' ),
						'title' => 'Academic Careers',
						'text'  => 'Bring your subject expertise and passion for education to the SEPS teaching community.',
						'link'  => null,
					),
					array(
						'image' => $this->image( 'careers-non-academic.jpg', 'Staff member helping a student with her work' ),
						'title' => 'Non-Academic Careers',
						'text'  => 'Explore roles that support the school’s wider operations and help our community thrive.',
						'link'  => null,
					),
				),
				'button'        => $this->link( 'careers-application', 'View Application Form' ),
				'anchor'        => 'roles',
			),
		);

		update_field( 'field_seps_page_sections', $sections, $this->pages['careers'] );
	}

	/**
	 * Register Now page: hero and the registration form (Contact Form 7).
	 */
	private function seed_registration(): void {
		$sections = array(
			array(
				'acf_fc_layout'  => 'page_hero',
				'title'          => 'Register Your Child at SEPS',
				'text'           => 'Begin your child’s journey with Sunrise English Private School. Complete the registration form below and our admissions team will contact you with the next steps.',
				'note'           => '',
				'button'         => null,
				'button_2'       => null,
				'image'          => $this->image( 'contact-hero.jpg', 'Child writing in a workbook at a wooden desk' ),
				'image_focus'    => 'center',
				'layout'         => 'wide',
				'decor'          => 'flower',
				'decor_position' => 'auto',
			),
			array(
				'acf_fc_layout' => 'contact_form',
				'layout'        => 'full',
				'heading'       => 'Registration Form',
				'intro'         => '<p>Fields marked <span class="enquiry__req">*</span> are required. Already have an account? <a href="https://seps.ethdigitalcampus.com/RegistrationPortal/forms/Utility/Login.jsp?dbConnVar=SEPS" target="_blank" rel="noopener noreferrer"><strong>Sign In</strong></a></p>',
				'form'          => $this->registration_form(),
				'image'         => 0,
			),
		);

		update_field( 'field_seps_page_sections', $sections, $this->pages['register-now'] );
	}

	/**
	 * Careers Application page: hero and the job application form (Contact
	 * Form 7, with CV and cover letter uploads).
	 */
	private function seed_careers_application(): void {
		$sections = array(
			array(
				'acf_fc_layout'  => 'page_hero',
				'title'          => "Apply to Join\nOur Team",
				'text'           => 'Whether you teach or support our school’s operations, we’d love to hear from you. Complete the application below and our HR team will be in touch if your profile matches a current opening.',
				'note'           => '',
				'button'         => null,
				'button_2'       => null,
				'image'          => $this->image( 'careers-hero.jpg', 'Graduates in caps and gowns on campus' ),
				'image_focus'    => 'center',
				'layout'         => 'standard',
				'decor'          => 'sun',
				'decor_position' => 'top',
			),
			array(
				'acf_fc_layout' => 'contact_form',
				'layout'        => 'full',
				'heading'       => 'Application Form',
				'intro'         => '<p>Fields marked <span class="enquiry__req">*</span> are required. Fields tagged <strong>Academic roles</strong> only apply to teaching positions.</p>',
				'form'          => $this->application_form(),
				'image'         => 0,
			),
		);

		update_field( 'field_seps_page_sections', $sections, $this->pages['careers-application'] );
	}

	/**
	 * Privacy Policy and Terms & Conditions: a text-only title band and the
	 * policy text.
	 *
	 * A starting draft written for this website (UAE / Abu Dhabi, the
	 * site's forms and services). The school must have it reviewed before
	 * launch; see OPEN-QUESTIONS.md.
	 */
	private function seed_legal(): void {
		$updated = 'Last updated: 30 November 2026';
		$policy  = esc_url( (string) get_permalink( $this->pages['privacy-policy'] ) );
		$contact = '<p><strong>Sunrise English Private School</strong><br>P.O. Box 71356, Shabiya, ME-09, Near Safeer Mall, Mussafah, Abu Dhabi, United Arab Emirates<br>Email: <a href="mailto:school@seps-auh.com">school@seps-auh.com</a><br>Phone: <a href="tel:+97125529989">+971 2 552 9989</a></p>';
		$photo   = $this->image( 'about-hero.jpg', 'Young students drawing at their desks' );
		$hero    = static fn( string $title, string $text ) => array(
			'acf_fc_layout'   => 'page_hero',
			'title'           => $title,
			'text'            => $text,
			'note'            => '',
			'breadcrumb_home' => 1,
			'button'          => null,
			'button_2'        => null,
			'image'           => $photo,
			'image_focus'     => 'upper',
			'layout'          => 'standard',
			'decor'           => 'none',
			'decor_position'  => 'auto',
		);
		$text    = static fn( string $html ) => array(
			'acf_fc_layout' => 'text',
			'heading'       => '',
			'note'          => $updated,
			'toc'           => 1,
			'content'       => $html,
			'box_heading'   => 'Questions about this page?',
			'box_text'      => 'Contact us at {email} or {phone}.',
		);

		$privacy = <<<HTML
<p>Sunrise English Private School (“SEPS”, “the school”, “we”, “us”) respects your privacy. This policy explains what personal information we collect through this website, how we use and protect it, and the rights you have. It applies to information collected through this website, including the contact, registration and job application forms.</p>
<p>We handle personal information in line with the UAE Personal Data Protection Law (Federal Decree-Law No. 45 of 2021) and the requirements of the Abu Dhabi Department of Education and Knowledge (ADEK).</p>

<h2>1. Who we are</h2>
<p>Sunrise English Private School is a private CBSE school in Abu Dhabi, United Arab Emirates. The school is responsible for the personal information collected through this website. You can contact us using the details in section 12.</p>

<h2>2. Information we collect</h2>
<h3>Information you give us</h3>
<ul>
<li><strong>Enquiry form (Contact page):</strong> your name, phone number, email address, the subject of your enquiry, your preferred contact time and your message.</li>
<li><strong>Registration form (Register Now):</strong> details about the student, including name, gender, date and town of birth, nationality, religion, mother tongue, blood group, location of residence and address in the UAE, eSIS number, previous school, whether school transport is needed, special educational needs (SEN) status, passport, visa and Emirates ID details; details of any siblings at SEPS; details of the parents, including names, nationality, occupation, qualification, organisation, staff ID, office address and telephone, home telephone, Emirates ID details, email addresses and mobile numbers; the family’s home address; and, where a guardian is the main contact, the guardian’s name, gender, nationality, relationship with the student, email address, mobile number and city.</li>
<li><strong>Job application form (Careers):</strong> the position you are applying for, your name, email address, mobile number and date of birth, details of your most recent role (including remuneration), your answers to our additional questions (including vaccination status and ADEK approval), and your CV and cover letter.</li>
<li><strong>Emails and calls:</strong> anything you choose to tell us when you contact us directly.</li>
</ul>
<p>Some of this information is sensitive, such as a student’s religion and blood group, an applicant’s vaccination status, and passport and Emirates ID details. We ask for it only because it is needed for admission, for the student’s welfare, for recruitment, or because the school is required to collect it, and we restrict who can see it.</p>
<h3>Information collected automatically</h3>
<p>Like most websites, our web server records technical information when you visit, such as your IP address, browser type and the pages you request. We use it to keep the website secure and working properly.</p>

<h2>3. How we use your information</h2>
<ul>
<li>To answer your enquiries and contact you at your preferred time.</li>
<li>To process registrations and admissions, including assessing applications, communicating with parents and meeting ADEK and Ministry of Education requirements.</li>
<li>To consider job applications and contact applicants.</li>
<li>To keep the website and our systems secure, prevent spam and misuse, and fix problems.</li>
<li>To meet our legal and regulatory obligations.</li>
</ul>
<p>We use personal information because it is necessary to respond to your request or to take steps you have asked us to take (such as a registration or application), because the law requires it, or with your consent. Where we rely on your consent, you can withdraw it at any time.</p>
<p>We do not sell your personal information, and we do not use it for advertising.</p>

<h2>4. Who we share it with</h2>
<p>We share personal information only when we need to:</p>
<ul>
<li><strong>School staff</strong> who need it to handle your enquiry, registration or application.</li>
<li><strong>Government and education authorities</strong>, such as ADEK and the Ministry of Education, where the law or our licence requires it.</li>
<li><strong>Service providers</strong> who help us run the website and our communications, such as our website hosting provider and email services. They may only use the information to provide their services to us.</li>
<li><strong>Others where the law requires it</strong>, for example to comply with a court order or to protect the safety of students and staff.</li>
</ul>

<h2>5. Cookies and third-party content</h2>
<p>We do not use advertising or analytics cookies. Our website uses only the cookies it needs to work and to keep it secure.</p>
<p>The Contact page shows an embedded Google Map. When it loads, Google may set its own cookies and collect information about your visit, as described in <a href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer">Google’s Privacy Policy</a>. Links to other websites, such as our parent and student portals, are covered by those websites’ own privacy policies.</p>

<h2>6. Where your information is stored</h2>
<p>Our website and email services are provided by third parties, and some of their servers may be located outside the United Arab Emirates. Where personal information is transferred outside the UAE, we take steps to make sure it is protected to the standard required by UAE law.</p>

<h2>7. How long we keep it</h2>
<p>We keep personal information only for as long as we need it for the purpose it was collected for, or as long as the law requires. For example, records of enrolled students form part of the student record that the school must keep, while enquiries, and registrations and job applications that do not go ahead, are deleted once they are no longer needed.</p>

<h2>8. How we protect it</h2>
<p>Our website uses an encrypted (HTTPS) connection, access to submitted information is limited to authorised staff, and we use technical and organisational measures to protect personal information against loss, misuse and unauthorised access. No method of transmission over the internet is completely secure, but we work to protect the information you share with us.</p>

<h2>9. Children’s information</h2>
<p>Information about students is provided by their parents or legal guardians. Our forms are intended to be completed by adults, and we do not knowingly collect personal information directly from children through this website.</p>

<h2>10. Your rights</h2>
<p>Subject to UAE law, you have the right to:</p>
<ul>
<li>ask what personal information we hold about you and receive a copy of it;</li>
<li>ask us to correct information that is inaccurate or incomplete;</li>
<li>ask us to delete your information, or to restrict how we use it;</li>
<li>object to our use of your information;</li>
<li>withdraw your consent where we rely on it.</li>
</ul>
<p>To make a request, contact us using the details below. We may need to confirm your identity before we respond. Some requests may be limited where we are required by law to keep information, for example as part of a student’s school record. If you are not satisfied with our response, you may complain to the UAE Data Office.</p>

<h2>11. Changes to this policy</h2>
<p>We may update this policy from time to time. The date at the top of this page shows when it was last updated.</p>

<h2>12. Contact us</h2>
<p>For any question about this policy or your personal information, please contact:</p>
{$contact}
HTML;

		$terms = <<<HTML
<p>These terms apply to your use of the Sunrise English Private School (“SEPS”, “the school”, “we”, “us”) website. By using the website, you agree to them. If you do not agree, please do not use the website.</p>

<h2>1. About the website</h2>
<p>This website provides information about the school, its curriculum, admissions, school life and news, and lets you contact us, register your child and apply for jobs online. The school may change, suspend or withdraw any part of the website at any time.</p>

<h2>2. Accuracy of information</h2>
<p>We work to keep the information on this website accurate and up to date, but it is provided for general information only. Details such as fees, dates, timings, transport, policies and admission requirements may change and are confirmed only by the school directly. If anything is unclear, please contact us before relying on it.</p>

<h2>3. Registrations, enquiries and applications</h2>
<ul>
<li>When you submit a form, you confirm that the information you provide is accurate and complete and that you are entitled to provide it, including information about your child or other family members.</li>
<li>Submitting a registration does not guarantee a place at the school. Admission is subject to the school’s admission process, seat availability and ADEK requirements.</li>
<li>Submitting a job application does not guarantee an interview or employment.</li>
<li>Our <a href="{$policy}">Privacy Policy</a> explains how we handle the information you submit.</li>
</ul>

<h2>4. Intellectual property</h2>
<p>The content of this website, including text, photographs, graphics, the school name, logo and crest, belongs to the school or is used with permission. You may view and print pages for your personal, non-commercial use. You may not copy, reproduce, modify or publish any content for any other purpose without the school’s written permission.</p>

<h2>5. Acceptable use</h2>
<p>You must not use the website in any way that is unlawful or that could damage it or interfere with others’ use of it. In particular, you must not:</p>
<ul>
<li>submit false, misleading or someone else’s information;</li>
<li>send spam or upload files that contain viruses or other harmful code;</li>
<li>try to gain unauthorised access to the website, its servers or the information it holds;</li>
<li>use automated tools to collect information from the website.</li>
</ul>

<h2>6. Links to other websites</h2>
<p>The website links to other websites and services, such as our parent and student portals, fee payment, Google Maps and social media. We are not responsible for the content, availability or privacy practices of those websites, which have their own terms.</p>

<h2>7. Availability and liability</h2>
<p>We aim to keep the website available and secure, but we do not guarantee that it will always be available or free from errors or viruses. To the extent permitted by law, the school is not liable for any loss or damage arising from your use of the website or your reliance on its content. Nothing in these terms limits any liability that cannot be limited under UAE law.</p>

<h2>8. Governing law</h2>
<p>These terms are governed by the laws of the United Arab Emirates as applied in the Emirate of Abu Dhabi. Any dispute relating to them is subject to the jurisdiction of the courts of Abu Dhabi.</p>

<h2>9. Changes to these terms</h2>
<p>We may update these terms from time to time. The date at the top of this page shows when they were last updated. Continuing to use the website after a change means you accept the updated terms.</p>

<h2>10. Contact us</h2>
<p>For any question about these terms, please contact:</p>
{$contact}
HTML;

		update_field(
			'field_seps_page_sections',
			array(
				$hero( 'Privacy Policy', 'How Sunrise English Private School collects, uses and protects your personal information.' ),
				$text( $privacy ),
			),
			$this->pages['privacy-policy']
		);

		update_field(
			'field_seps_page_sections',
			array(
				$hero( 'Terms & Conditions', 'The terms that apply when you use the Sunrise English Private School website.' ),
				$text( $terms ),
			),
			$this->pages['terms']
		);
	}

	/**
	 * Create or update the Contact page enquiry form (Contact Form 7).
	 *
	 * @return int Form ID, or 0 when Contact Form 7 is not active.
	 */
	private function enquiry_form(): int {
		$subjects = array( 'Admissions', 'Academics', 'Fees & Payments', 'Transport', 'Student Life & Activities', 'General Enquiry' );
		$times    = array( 'Morning', 'Afternoon', 'Evening' );

		$template = implode(
			"\n\n",
			array(
				$this->form_field( 'Parent’s Name', '[text* your-name id:enquiry-name class:enquiry__control autocomplete:name maxlength:100 placeholder "Enter full name here"]', 'enquiry-name' ),
				$this->form_field( 'Phone Number', $this->form_phone( 'phone-code', 'your-phone', 'enquiry-phone', true, 'Enter phone number here' ), 'enquiry-phone' ),
				$this->form_field( 'Email Address', '[email* your-email id:enquiry-email class:enquiry__control autocomplete:email placeholder "Enter email address here"]', 'enquiry-email', 'enquiry__field--full' ),
				$this->form_field( 'Subject', '[select* your-subject id:enquiry-subject class:enquiry__control class:enquiry__select first_as_label "What is this regarding" ' . $this->form_options( $subjects ) . ']', 'enquiry-subject' ),
				$this->form_field( 'Preferred Contact Time', '[select contact-time id:enquiry-time class:enquiry__control class:enquiry__select ' . $this->form_options( $times ) . ']', 'enquiry-time' ),
				$this->form_field( 'Message', '[textarea* your-message id:enquiry-message class:enquiry__control class:enquiry__textarea maxlength:5000 placeholder "Tell us a bit about your enquiry..."]', 'enquiry-message', 'enquiry__field--full' ),
				'<div class="enquiry__actions">[submit class:btn class:btn--primary class:enquiry__submit "Send Enquiry"]</div>',
			)
		);

		return $this->cf7_form(
			'contact-enquiry',
			'Contact page enquiry',
			'contact',
			$template,
			array(
				'subject'            => 'New enquiry: [your-subject] ([your-name])',
				'additional_headers' => 'Reply-To: [your-name] <[your-email]>',
				'body'               => $this->mail_body(
					array(
						'Parent’s name'          => '[your-name]',
						'Phone'                  => '[phone-code] [your-phone]',
						'Email'                  => '[your-email]',
						'Subject'                => '[your-subject]',
						'Preferred contact time' => '[contact-time]',
						'Message'                => "\n[your-message]",
					),
					'the Contact page'
				),
			),
			array(
				'mail_sent_ok' => 'Thank you! Your enquiry has been sent. Our team will get back to you as soon as possible.',
				'mail_sent_ng' => 'Sorry, something went wrong and your enquiry was not sent. Please try again, or email us directly.',
				'spam'         => 'Sorry, something went wrong and your enquiry was not sent. Please try again, or email us directly.',
			),
			$this->form_settings( 'enquiry-sent' )
		);
	}

	/**
	 * Create or update the registration form (Register Now page).
	 *
	 * @return int Form ID, or 0 when Contact Form 7 is not active.
	 */
	private function registration_form(): int {
		$req    = '<span class="enquiry__req" aria-hidden="true">*</span>';
		$text   = static fn( string $name, string $placeholder, bool $required = false, string $type = 'text', string $extra = '' ): string => sprintf(
			'[%1$s%2$s %3$s id:reg-%3$s class:enquiry__control%4$s placeholder "%5$s"]',
			$type,
			$required ? '*' : '',
			$name,
			$extra ? ' ' . $extra : '',
			$placeholder
		);
		$date   = static fn( string $name, bool $required = false ): string => sprintf( '[date%1$s %2$s id:reg-%2$s class:enquiry__control]', $required ? '*' : '', $name );
		$select = fn( string $name, string $placeholder, array $options, bool $required = false ): string => sprintf(
			'[select%1$s %2$s id:reg-%2$s class:enquiry__control class:enquiry__select first_as_label "%3$s" %4$s]',
			$required ? '*' : '',
			$name,
			$placeholder,
			$this->form_options( $options )
		);
		$radio  = fn( string $name, array $options ): string => sprintf( '[radio %1$s use_label_element %2$s]', $name, $this->form_options( $options ) );
		$f      = fn( string $label, string $tag, string $name, bool $required = false, string $class = '' ): string => $this->form_field( $label . ( $required ? ' ' . $req : '' ), $tag, 'reg-' . $name, $class );
		$choice = fn( string $label, string $tag ): string => $this->form_choice( $label . ' ' . $req, $tag );

		$grades   = array_merge( array( 'KG 1', 'KG 2' ), array_map( static fn( int $n ): string => 'Grade ' . $n, range( 1, 12 ) ) );
		$genders  = array( 'Male', 'Female' );
		$yes_no   = array( 'Yes', 'No' );
		$religion = array( 'Islam', 'Christianity', 'Hinduism', 'Buddhism', 'Sikhism', 'Jainism', 'Judaism', 'Other' );
		$blood    = array( 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-' );
		$areas    = array( 'Mussafah', 'Shabiya', 'Mohammed Bin Zayed City', 'Khalifa City', 'Baniyas', 'Al Shamkha', 'Al Reef', 'Al Reem Island', 'Abu Dhabi Island', 'Al Ain', 'Other' );

		// Up to three siblings; the second and third appear on "+ Add Another Sibling".
		$siblings = '';
		foreach ( range( 1, 3 ) as $n ) {
			$fields = implode(
				"\n",
				array(
					$f( 'Sibling Name', $text( "sibling-{$n}-name", 'Enter sibling’s name' ), "sibling-{$n}-name" ),
					$f( 'Grade', $select( "sibling-{$n}-grade", 'Select grade', $grades ), "sibling-{$n}-grade" ),
					$f( 'Gender', $select( "sibling-{$n}-gender", 'Select gender', $genders ), "sibling-{$n}-gender" ),
					$f( 'Enrolment Number', $text( "sibling-{$n}-enrolment", 'Enter enrolment number' ), "sibling-{$n}-enrolment" ),
					$f( 'School', $select( "sibling-{$n}-school", 'Select school', array( 'Sunrise English Private School, Abu Dhabi' ) ), "sibling-{$n}-school" ),
				)
			);
			$siblings .= 1 === $n
				? $fields . "\n"
				: sprintf( "<div class=\"enquiry__repeat\" data-repeat=\"siblings\" hidden>\n<h4 class=\"enquiry__subhead\">Sibling %d</h4>\n%s\n</div>\n", $n, $fields );
		}
		$siblings .= '<button type="button" class="enquiry__add" data-repeat-add="siblings" hidden>+ Add Another Sibling</button>';

		$parent = function ( string $who, string $title, bool $main ) use ( $f, $text, $date, $select, $choice, $radio, $yes_no ): string {
			$phone = fn( string $kind, string $label ): string => $f( $label, $this->form_phone( "{$who}-{$kind}-phone-code", "{$who}-{$kind}-phone", "reg-{$who}-{$kind}-phone", false, 'Enter telephone number' ), "{$who}-{$kind}-phone" );

			return implode(
				"\n",
				array(
					"<h4 class=\"enquiry__subhead\">{$title}</h4>",
					$f( 'First Name', $text( "{$who}-first-name", 'Enter first name', true, 'text', 'autocomplete:given-name' ), "{$who}-first-name", true ),
					$f( 'Middle Name', $text( "{$who}-middle-name", 'Enter middle name', false, 'text', 'autocomplete:additional-name' ), "{$who}-middle-name" ),
					$f( 'Last Name', $text( "{$who}-last-name", 'Enter last name', true, 'text', 'autocomplete:family-name' ), "{$who}-last-name", true ),
					$choice( 'School Staff', $radio( "{$who}-staff", $yes_no ) ),
					$f( 'Occupation', $text( "{$who}-occupation", 'Enter occupation', $main ), "{$who}-occupation", $main ),
					$f( 'Qualification', $text( "{$who}-qualification", 'Enter qualification' ), "{$who}-qualification" ),
					$f( 'Nationality', $select( "{$who}-nationality", 'Select nationality', $this->countries(), true ), "{$who}-nationality", true ),
					$f( 'Organisation', $text( "{$who}-organisation", 'Enter organisation', $main ), "{$who}-organisation", $main ),
					$f( 'Emirates ID Number', $text( "{$who}-emirates-id", '784-XXXX-XXXXXXX-X', false, 'text', 'maxlength:18' ), "{$who}-emirates-id" ),
					$f( 'Emirates ID Expiry Date', $date( "{$who}-emirates-id-expiry" ), "{$who}-emirates-id-expiry" ),
					$f( 'Email Address', $text( "{$who}-email", 'Enter email address', true, 'email', 'autocomplete:email' ), "{$who}-email", true ),
					$f( 'Mobile Number', $this->form_phone( "{$who}-mobile-code", "{$who}-mobile", "reg-{$who}-mobile", true, 'Enter mobile number' ), "{$who}-mobile", true ),
					$f( 'Staff ID (if school staff)', $text( "{$who}-staff-id", 'Enter staff ID' ), "{$who}-staff-id" ),
					$f( 'Office Address', $text( "{$who}-office-address", 'Enter office address' ), "{$who}-office-address" ),
					$f( 'Office P.O. Box', $text( "{$who}-office-po-box", 'Enter P.O. box' ), "{$who}-office-po-box" ),
					$phone( 'office', 'Office Telephone' ),
					$phone( 'home', 'Home Telephone' ),
				)
			);
		};

		// Shown only when the main member is a guardian (data-show-if, theme
		// form-extras.js); its key fields are then required (required-if).
		$g        = 'required-if:primary-contact:Guardian';
		$guardian = "<div class=\"enquiry__group\" data-show-if=\"primary-contact:Guardian\">\n" . implode(
			"\n",
			array(
				'<h4 class="enquiry__subhead">Guardian’s Details (only if the main member is a guardian)</h4>',
				$f( 'First Name ' . $req, $text( 'guardian-first-name', 'Enter first name', false, 'text', "{$g} autocomplete:given-name" ), 'guardian-first-name' ),
				$f( 'Last Name ' . $req, $text( 'guardian-last-name', 'Enter last name', false, 'text', "{$g} autocomplete:family-name" ), 'guardian-last-name' ),
				$f( 'Gender', $select( 'guardian-gender', 'Select gender', $genders ), 'guardian-gender' ),
				// Radios are always required in Contact Form 7, so "No" is preselected.
				$this->form_choice( 'School Staff', '[radio guardian-staff use_label_element default:2 "Yes" "No"]' ),
				$f( 'Nationality ' . $req, sprintf( '[select guardian-nationality id:reg-guardian-nationality class:enquiry__control class:enquiry__select %s first_as_label "Select nationality" %s]', $g, $this->form_options( $this->countries() ) ), 'guardian-nationality' ),
				$f( 'Relationship with Student ' . $req, sprintf( '[select guardian-relationship id:reg-guardian-relationship class:enquiry__control class:enquiry__select %s first_as_label "Select relationship" %s]', $g, $this->form_options( array( 'Grandparent', 'Uncle / Aunt', 'Brother / Sister', 'Other relative', 'Legal guardian', 'Other' ) ) ), 'guardian-relationship' ),
				$f( 'Email Address ' . $req, $text( 'guardian-email', 'Enter email address', false, 'email', "{$g} autocomplete:email" ), 'guardian-email' ),
				$f( 'Mobile Number ' . $req, '<div class="enquiry__phone">[text guardian-mobile-code class:enquiry__control class:enquiry__code maxlength:5 autocomplete:tel-country-code "+971"][tel guardian-mobile id:reg-guardian-mobile class:enquiry__control maxlength:20 autocomplete:tel-national ' . $g . ' placeholder "Enter mobile number"]</div>', 'guardian-mobile' ),
				$f( 'City', $text( 'guardian-city', 'Enter city' ), 'guardian-city' ),
			)
		) . "\n</div>";

		$template = implode(
			"\n\n",
			array(
				$this->form_step(
					'01',
					'Academic Details',
					implode(
						"\n",
						array(
							$f( 'Academic Year', $select( 'academic-year', 'Select academic year', array( '2026–2027', '2027–2028' ), true ), 'academic-year', true ),
							$f( 'Grade', $select( 'grade', 'Select grade', $grades, true ), 'grade', true ),
						)
					)
				),
				$this->form_step(
					'02',
					'Student Details',
					implode(
						"\n",
						array(
							$f( 'First Name (as per passport)', $text( 'student-first-name', 'Enter first name', true ), 'student-first-name', true ),
							$f( 'Middle Name', $text( 'student-middle-name', 'Enter middle name' ), 'student-middle-name' ),
							$f( 'Last Name', $text( 'student-last-name', 'Enter last name', true ), 'student-last-name', true ),
							$choice( 'Gender', $radio( 'student-gender', $genders ) ),
							$f( 'Date of Birth', $date( 'student-dob', true ), 'student-dob', true ),
							$f( 'Birth Town', $text( 'student-birthplace', 'Enter birth town', true ), 'student-birthplace', true ),
							$f( 'Religion', $select( 'student-religion', 'Select religion', $religion, true ), 'student-religion', true ),
							$f( 'Mother Tongue', $text( 'student-mother-tongue', 'Enter mother tongue', true ), 'student-mother-tongue', true ),
							$f( 'Blood Group', $select( 'student-blood-group', 'Select blood group', $blood, true ), 'student-blood-group', true ),
							$f( 'Nationality', $select( 'student-nationality', 'Select nationality', $this->countries(), true ), 'student-nationality', true ),
							$f( 'Location of Residence', $select( 'residence-area', 'Select area', $areas ), 'residence-area' ),
							$f( 'eSIS Number', $text( 'esis-number', 'Enter eSIS number' ), 'esis-number' ),
							$f( 'Previous School Name', $text( 'previous-school', 'Enter school name' ), 'previous-school' ),
							$choice( 'Transport Required?', $radio( 'transport-required', $yes_no ) ),
							$choice( 'SEN Student?', $radio( 'sen-student', $yes_no ) ),
							$f( 'Address in the UAE', $text( 'uae-address', 'Enter flat, building, street and area', true, 'text', 'maxlength:250 autocomplete:street-address' ), 'uae-address', true, 'enquiry__field--full' ),
						)
					)
				),
				$this->form_step(
					'03',
					'Passport &amp; Visa Details',
					implode(
						"\n",
						array(
							$f( 'Passport Number', $text( 'passport-number', 'Enter passport number', true ), 'passport-number', true ),
							$f( 'Passport Issue Date', $date( 'passport-issue-date', true ), 'passport-issue-date', true ),
							$f( 'Passport Expiry Date', $date( 'passport-expiry-date', true ), 'passport-expiry-date', true ),
							$f( 'Passport Place of Issue', $text( 'passport-place', 'Enter place of issue' ), 'passport-place' ),
							$f( 'Visa Number', $text( 'visa-number', 'Enter visa number' ), 'visa-number' ),
							$f( 'Visa Valid Until', $date( 'visa-valid-until' ), 'visa-valid-until' ),
							$f( 'Emirates ID Number', $text( 'student-emirates-id', '784-XXXX-XXXXXXX-X', false, 'text', 'maxlength:18' ), 'student-emirates-id' ),
							$f( 'Emirates ID Expiry Date', $date( 'student-emirates-id-expiry' ), 'student-emirates-id-expiry' ),
						)
					)
				),
				$this->form_step( '04', 'Sibling Information', $siblings, '(if any sibling studies at SEPS)' ),
				$this->form_step(
					'05',
					'Parent Details',
					implode(
						"\n",
						array(
							$choice( 'Main Member', $radio( 'primary-contact', array( 'Father', 'Mother', 'Guardian' ) ) ),
							$parent( 'father', 'Father’s Details', true ),
							$parent( 'mother', 'Mother’s Details', false ),
							'<h4 class="enquiry__subhead">Home Address</h4>',
							$f( 'City', $text( 'home-city', 'Enter city', false, 'text', 'autocomplete:address-level2' ), 'home-city' ),
							$f( 'Flat No.', $text( 'home-flat', 'Enter flat number' ), 'home-flat' ),
							$f( 'Building No.', $text( 'home-building', 'Enter building number' ), 'home-building' ),
							$f( 'Street', $text( 'home-street', 'Enter street' ), 'home-street' ),
							$f( 'Sector / Area', $text( 'home-area', 'Enter sector or area' ), 'home-area' ),
							$f( 'Landmark', $text( 'home-landmark', 'Enter nearest landmark' ), 'home-landmark' ),
							$guardian,
						)
					)
				),
				'<p class="enquiry__consent">By submitting this form, you confirm that the information provided is accurate and complete.</p>',
				'<div class="enquiry__actions">[submit class:btn class:btn--primary class:enquiry__submit "Submit Registration"]</div>',
			)
		);

		// One field per line: with "exclude blank" on, empty fields drop out.
		$sibling_lines = array();
		foreach ( range( 1, 3 ) as $n ) {
			$sibling_lines += array(
				"\nSibling {$n}"                => '',
				"Sibling {$n} name"             => "[sibling-{$n}-name]",
				"Sibling {$n} grade"            => "[sibling-{$n}-grade]",
				"Sibling {$n} gender"           => "[sibling-{$n}-gender]",
				"Sibling {$n} enrolment number" => "[sibling-{$n}-enrolment]",
				"Sibling {$n} school"           => "[sibling-{$n}-school]",
			);
		}
		$parent_lines = static function ( string $who, string $title ): array {
			return array(
				"\n{$title}"                      => '',
				"{$title}’s first name"           => "[{$who}-first-name]",
				"{$title}’s middle name"          => "[{$who}-middle-name]",
				"{$title}’s last name"            => "[{$who}-last-name]",
				"{$title} is school staff"        => "[{$who}-staff]",
				"{$title}’s occupation"           => "[{$who}-occupation]",
				"{$title}’s qualification"        => "[{$who}-qualification]",
				"{$title}’s nationality"          => "[{$who}-nationality]",
				"{$title}’s organisation"         => "[{$who}-organisation]",
				"{$title}’s Emirates ID"          => "[{$who}-emirates-id]",
				"{$title}’s Emirates ID expiry"   => "[{$who}-emirates-id-expiry]",
				"{$title}’s email"                => "[{$who}-email]",
				"{$title}’s mobile"               => "[{$who}-mobile-code] [{$who}-mobile]",
				"{$title}’s staff ID"             => "[{$who}-staff-id]",
				"{$title}’s office address"       => "[{$who}-office-address]",
				"{$title}’s office P.O. box"      => "[{$who}-office-po-box]",
				"{$title}’s office telephone"     => "[{$who}-office-phone]",
				"{$title}’s home telephone"       => "[{$who}-home-phone]",
			);
		};
		$student_lines = array(
			'Academic year'            => '[academic-year]',
			'Grade'                    => '[grade]',
			"\nStudent"                => '',
			'First name'               => '[student-first-name]',
			'Middle name'              => '[student-middle-name]',
			'Last name'                => '[student-last-name]',
			'Gender'                   => '[student-gender]',
			'Date of birth'            => '[student-dob]',
			'Birth town'               => '[student-birthplace]',
			'Religion'                 => '[student-religion]',
			'Mother tongue'            => '[student-mother-tongue]',
			'Blood group'              => '[student-blood-group]',
			'Nationality'              => '[student-nationality]',
			'Location of residence'    => '[residence-area]',
			'eSIS number'              => '[esis-number]',
			'Previous school'          => '[previous-school]',
			'Transport required'       => '[transport-required]',
			'SEN student'              => '[sen-student]',
			'Address in the UAE'       => '[uae-address]',
			"\nPassport & visa"        => '',
			'Passport number'          => '[passport-number]',
			'Passport issue date'      => '[passport-issue-date]',
			'Passport expiry date'     => '[passport-expiry-date]',
			'Passport place of issue'  => '[passport-place]',
			'Visa number'              => '[visa-number]',
			'Visa valid until'         => '[visa-valid-until]',
			'Student’s Emirates ID'    => '[student-emirates-id]',
			'Student’s Emirates ID expiry' => '[student-emirates-id-expiry]',
		);

		return $this->cf7_form(
			'registration',
			'Registration form',
			'registration',
			$template,
			array(
				'subject'            => 'New registration [seps-reference]: [student-first-name] [student-last-name] – [grade], [academic-year]',
				'additional_headers' => 'Reply-To: [father-email], [mother-email]',
				'body'               => $this->mail_body(
					array_merge(
						array( 'Reference' => '[seps-reference]' ),
						$student_lines,
						$sibling_lines,
						array( "\nMain member" => '[primary-contact]' ),
						$parent_lines( 'father', 'Father' ),
						$parent_lines( 'mother', 'Mother' ),
						array(
							"\nHome address" => '',
							'City'            => '[home-city]',
							'Flat no.'        => '[home-flat]',
							'Building no.'    => '[home-building]',
							'Street'          => '[home-street]',
							'Sector / area'   => '[home-area]',
							'Landmark'        => '[home-landmark]',
							"\nGuardian"                => '',
							'Guardian’s first name'     => '[guardian-first-name]',
							'Guardian’s last name'      => '[guardian-last-name]',
							'Guardian’s gender'         => '[guardian-gender]',
							'Guardian’s nationality'    => '[guardian-nationality]',
							'Relationship with student' => '[guardian-relationship]',
							'Guardian’s email'          => '[guardian-email]',
							'Guardian’s mobile'         => '[guardian-mobile]',
							'Guardian’s city'           => '[guardian-city]',
						)
					),
					'the Register Now page'
				),
			),
			array(
				'mail_sent_ok' => 'Thank you! Your registration has been received. Our admissions team will contact you with the next steps.',
				'mail_sent_ng' => 'Sorry, something went wrong and your registration was not sent. Please try again, or contact the school.',
				'spam'         => 'Sorry, something went wrong and your registration was not sent. Please try again, or contact the school.',
			),
			$this->form_settings( 'registration-submitted', 'seps_reference: SEPS' ),
			array(
				// A copy for the parents ("We have sent a copy to your email").
				'recipient' => '[father-email], [mother-email]',
				'subject'   => 'Your registration at Sunrise English Private School ([seps-reference])',
				'body'      => "Dear Parent,\n\nThank you for registering with Sunrise English Private School. Your reference number is [seps-reference]. Our admissions team reviews every registration within 3 working days and will contact you about the next steps.\n\nA copy of your registration follows.\n\n" . $this->mail_body(
					array_merge(
						$student_lines,
						array( "\nMain member" => '[primary-contact]' ),
						$parent_lines( 'father', 'Father' ),
						$parent_lines( 'mother', 'Mother' )
					),
					'the Register Now page'
				),
			)
		);
	}

	/**
	 * Create or update the job application form (Careers Application page).
	 *
	 * Subject, Classes Taught and Subjects Taught are only required for
	 * academic roles (`required-if:job-type:Academic`, see the theme's CF7
	 * integration).
	 *
	 * @return int Form ID, or 0 when Contact Form 7 is not active.
	 */
	private function application_form(): int {
		$req     = '<span class="enquiry__req" aria-hidden="true">*</span>';
		$tag     = '<span class="enquiry__tag">Academic roles</span>';
		$text    = static fn( string $name, string $placeholder, string $flags = '', string $extra = '' ): string => sprintf(
			'[text%1$s %2$s id:job-%2$s class:enquiry__control%3$s placeholder "%4$s"]',
			$flags,
			$name,
			$extra ? ' ' . $extra : '',
			$placeholder
		);
		$f       = fn( string $label, string $control, string $name, string $class = '' ): string => $this->form_field( $label, $control, 'job-' . $name, $class );
		$choice  = fn( string $label, string $control ): string => $this->form_choice( $label . ' ' . $req, $control );
		$upload  = static fn( string $name, string $label, bool $required ): string => sprintf(
			"<div class=\"enquiry__field\">\n<span class=\"enquiry__label\">%1\$s</span>\n<label class=\"enquiry__drop\">\n<span class=\"enquiry__drop-icon\" aria-hidden=\"true\"></span>\n<span>Drag &amp; drop your file here or <u>Browse</u></span>\n<span class=\"enquiry__drop-hint\" data-file-hint>PDF, DOC or DOCX · Max 5 MB</span>\n[file%2\$s %3\$s limit:5mb filetypes:pdf|doc|docx]\n</label>\n</div>",
			$label,
			$required ? '*' : '',
			$name
		);
		$academic = 'required-if:job-type:Academic';
		$depts    = array( 'Kindergarten', 'Primary', 'Middle School', 'Secondary', 'Senior Secondary', 'Special Education', 'Administration', 'Accounts & Finance', 'Admissions & Front Office', 'IT', 'Transport', 'Facilities & Maintenance', 'Other' );

		$template = implode(
			"\n\n",
			array(
				$this->form_step(
					'01',
					'Position',
					implode(
						"\n",
						array(
							$this->form_choice( 'Job Type ' . $req, '[radio job-type class:enquiry__cards use_label_element "Academic" "Non-Academic"]', 'enquiry__field--wide' ),
							$f( 'Position Applied For ' . $req, $text( 'position', 'e.g. Grade 5 Science Teacher, Accountant', '*' ), 'position', 'enquiry__field--first' ),
							$f( 'Division / Department ' . $req, '[select* department id:job-department class:enquiry__control class:enquiry__select first_as_label "Select division or department" ' . $this->form_options( $depts ) . ']', 'department' ),
							$f( "Subject {$req} {$tag}", $text( 'subject', 'Enter subject', '', $academic ), 'subject' ),
						)
					)
				),
				$this->form_step(
					'02',
					'Personal Information',
					implode(
						"\n",
						array(
							$f( 'Full Name ' . $req, $text( 'full-name', 'Enter your full name', '*', 'autocomplete:name' ), 'full-name' ),
							$f( 'Email Address ' . $req, '[email* email id:job-email class:enquiry__control autocomplete:email placeholder "Enter your email address"]', 'email' ),
							$f( 'Mobile Number', $this->form_phone( 'mobile-code', 'mobile', 'job-mobile', false, 'Enter mobile number' ), 'mobile' ),
							$f( 'Date of Birth ' . $req, '[date* date-of-birth id:job-date-of-birth class:enquiry__control]', 'date-of-birth' ),
						)
					)
				),
				$this->form_step(
					'03',
					'Most Recent Experience',
					implode(
						"\n",
						array(
							$f( 'Name of Institution ' . $req, $text( 'institution', 'Enter institution name', '*' ), 'institution' ),
							$f( 'Duration of Work ' . $req, $text( 'duration', 'e.g. Aug 2021 – Jun 2024', '*' ), 'duration' ),
							$f( 'Remuneration ' . $req, $text( 'remuneration', 'Enter monthly salary (AED)', '*' ), 'remuneration' ),
							$f( "Classes Taught {$req} {$tag}", $text( 'classes-taught', 'e.g. Grades 6–8', '', $academic ), 'classes-taught' ),
							$f( "Subjects Taught {$req} {$tag}", $text( 'subjects-taught', 'e.g. Mathematics, Physics', '', $academic ), 'subjects-taught' ),
							$f( 'Reason for Leaving', $text( 'leaving-reason', 'Enter reason' ), 'leaving-reason' ),
							$f( 'Remarks', '[textarea remarks id:job-remarks class:enquiry__control class:enquiry__textarea class:enquiry__textarea--short maxlength:3000 placeholder "Anything else you’d like us to know"]', 'remarks', 'enquiry__field--full' ),
						)
					)
				),
				$this->form_step(
					'04',
					'Additional Information',
					implode(
						"\n",
						array(
							$choice( 'Are you fully vaccinated?', '[radio vaccinated use_label_element "Yes" "No"]' ),
							$choice( 'Have you ever received ADEK approval?', '[radio adek-approval use_label_element "Yes" "No"]' ),
						)
					)
				),
				$this->form_step(
					'05',
					'Documents',
					$upload( 'cv', 'CV / Resume ' . $req, true ) . "\n" . $upload( 'cover-letter', 'Cover Letter', false ),
					'',
					'enquiry__grid--2'
				),
				'<p class="enquiry__consent">By submitting this application, you confirm that the information provided is accurate and complete.</p>',
				'<div class="enquiry__actions">[submit class:btn class:btn--primary class:enquiry__submit "Submit Application"]</div>',
			)
		);

		return $this->cf7_form(
			'careers-application',
			'Careers application',
			'careers-application',
			$template,
			array(
				'subject'            => 'Job application: [position] ([job-type]) – [full-name]',
				'additional_headers' => 'Reply-To: [full-name] <[email]>',
				'attachments'        => "[cv]\n[cover-letter]",
				'body'               => $this->mail_body(
					array(
						'Job type'             => '[job-type]',
						'Position'             => '[position]',
						'Division/department'  => '[department]',
						'Subject'              => '[subject]',
						"\nApplicant"          => '',
						'Name'                 => '[full-name]',
						'Email'                => '[email]',
						'Mobile'               => '[mobile-code] [mobile]',
						'Date of birth'        => '[date-of-birth]',
						"\nMost recent role"   => '',
						'Institution'          => '[institution]',
						'Duration'             => '[duration]',
						'Remuneration'         => '[remuneration]',
						'Classes taught'       => '[classes-taught]',
						'Subjects taught'      => '[subjects-taught]',
						'Reason for leaving'   => '[leaving-reason]',
						'Remarks'              => '[remarks]',
						"\nAdditional"         => '',
						'Fully vaccinated'     => '[vaccinated]',
						'ADEK approval'        => '[adek-approval]',
						"\nThe CV and cover letter are attached." => '',
					),
					'the Careers Application page'
				),
			),
			array(
				'mail_sent_ok' => 'Thank you for applying! Our HR team will be in touch if your profile matches a current opening.',
				'mail_sent_ng' => 'Sorry, something went wrong and your application was not sent. Please try again, or email us directly.',
				'spam'         => 'Sorry, something went wrong and your application was not sent. Please try again, or email us directly.',
			),
			$this->form_settings( 'application-submitted' )
		);
	}

	/**
	 * Create or update a seeded Contact Form 7 form.
	 *
	 * Mail goes to the school email from Site Settings, from an address on the
	 * site's own domain (CF7 rejects mail-tags inside the address; update it
	 * per environment, see README "Email delivery"). Recipients, wording and
	 * messages are then edited in Contact → Contact Forms.
	 *
	 * @param string               $key      Seed key.
	 * @param string               $title    Form title in the admin.
	 * @param string               $step     Seeder step (for the "not active" warning).
	 * @param string               $template Form template (theme markup + form-tags).
	 * @param array<string,mixed>  $mail     Mail properties (subject, body, headers…).
	 * @param array<string,string> $messages Messages to override.
	 * @return int Form ID, or 0 when Contact Form 7 is not active.
	 */
	private function cf7_form( string $key, string $title, string $step, string $template, array $mail, array $messages, string $settings = '', array $mail_2 = array() ): int {
		if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
			WP_CLI::warning( "Contact Form 7 is not active: the \"{$title}\" form was skipped. Install and activate it (wp plugin install contact-form-7 flamingo --activate), then run: wp seps seed --only={$step}" );
			return 0;
		}

		$school = sanitize_email( (string) get_field( 'email', 'option' ) );
		$domain = (string) preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

		$id   = $this->find( 'wpcf7_contact_form', $key );
		$form = $id ? \WPCF7_ContactForm::get_instance( $id ) : null;

		if ( ! $form ) {
			$form = \WPCF7_ContactForm::get_template( array( 'title' => $title ) );
		}

		$form->set_title( $title );
		$form->set_properties(
			array(
				'form'     => $template,
				'mail'     => array_merge(
					array(
						'active'             => true,
						'recipient'          => is_email( $school ) ? $school : '[_site_admin_email]',
						'sender'             => '[_site_title] <wordpress@' . $domain . '>',
						'additional_headers' => '',
						'attachments'        => '',
						'use_html'           => false,
						'exclude_blank'      => true,
					),
					$mail
				),
				'messages' => array_merge(
					(array) $form->prop( 'messages' ),
					array( 'validation_error' => 'Please check the highlighted fields and try again.' ),
					$messages
				),
				'additional_settings' => $settings,
				// Mail (2): an optional copy to the person who sent the form.
				'mail_2'   => array_merge(
					array(
						'active'             => false,
						'recipient'          => '',
						'sender'             => '[_site_title] <wordpress@' . $domain . '>',
						'additional_headers' => is_email( $school ) ? 'Reply-To: ' . $school : '',
						'attachments'        => '',
						'use_html'           => false,
						'exclude_blank'      => true,
					),
					$mail_2,
					$mail_2 ? array( 'active' => true ) : array()
				),
			)
		);
		$id = (int) $form->save();

		update_post_meta( $id, self::SEED_META, $key );

		if ( ! class_exists( 'Flamingo_Inbound_Message' ) ) {
			WP_CLI::log( '  Tip: activate the Flamingo plugin to keep a copy of every submission in the admin.' );
		}

		return $id;
	}

	/**
	 * Contact Form 7 "Additional Settings": the thank-you page to open after a
	 * successful send (read by the theme), plus any extra lines.
	 *
	 * @param string $page_key Seed key of the thank-you page.
	 * @param string $extra    Extra settings lines.
	 */
	private function form_settings( string $page_key, string $extra = '' ): string {
		$lines = array();

		if ( isset( $this->pages[ $page_key ] ) ) {
			$lines[] = 'seps_redirect: ' . wp_make_link_relative( (string) get_permalink( $this->pages[ $page_key ] ) );
		} else {
			WP_CLI::warning( "The \"{$page_key}\" page does not exist yet, so the form stays on its page after sending. Run: wp seps seed --only=pages,confirmations, then this step again." );
		}

		if ( '' !== $extra ) {
			$lines[] = $extra;
		}

		return implode( "\n", $lines );
	}

	/**
	 * Plain-text mail body: "Label: value" lines; a label starting with a
	 * line break and an empty value is a heading.
	 *
	 * @param array<string,string> $lines Label => mail-tag text.
	 * @param string               $where Where the form is, e.g. "the Contact page".
	 */
	private function mail_body( array $lines, string $where ): string {
		$body = array();
		foreach ( $lines as $label => $value ) {
			$body[] = '' === $value ? $label : "{$label}: {$value}";
		}
		$body[] = "\n-- \nSent from {$where} of [_site_title] ([_site_url]).";

		return implode( "\n", $body );
	}

	/**
	 * Form field: label + control (theme markup used by the form templates).
	 *
	 * @param string $label Label (may contain the required marker / tags).
	 * @param string $tag   Control (form-tag or HTML).
	 * @param string $for   ID of the control the label points to.
	 * @param string $class Extra field class.
	 */
	private function form_field( string $label, string $tag, string $for, string $class = '' ): string {
		return sprintf(
			"<div class=\"enquiry__field%s\">\n\t<label class=\"enquiry__label\" for=\"%s\">%s</label>\n\t%s\n</div>",
			$class ? ' ' . $class : '',
			$for,
			$label,
			$tag
		);
	}

	/**
	 * Radio group: a fieldset whose legend is the label.
	 *
	 * @param string $label Legend.
	 * @param string $tag   Radio form-tag.
	 * @param string $class Extra field class.
	 */
	private function form_choice( string $label, string $tag, string $class = '' ): string {
		return sprintf(
			"<fieldset class=\"enquiry__field enquiry__field--choice%s\">\n\t<legend class=\"enquiry__label\">%s</legend>\n\t%s\n</fieldset>",
			$class ? ' ' . $class : '',
			$label,
			$tag
		);
	}

	/**
	 * Country code + phone number pair.
	 *
	 * @param string $code_name   Country code field name.
	 * @param string $name        Number field name.
	 * @param string $id          Number field ID.
	 * @param bool   $required    Number required.
	 * @param string $placeholder Number placeholder.
	 */
	private function form_phone( string $code_name, string $name, string $id, bool $required, string $placeholder ): string {
		return sprintf(
			'<div class="enquiry__phone">[text %1$s class:enquiry__control class:enquiry__code maxlength:5 autocomplete:tel-country-code "+971"][tel%2$s %3$s id:%4$s class:enquiry__control maxlength:20 autocomplete:tel-national placeholder "%5$s"]</div>',
			$code_name,
			$required ? '*' : '',
			$name,
			$id,
			$placeholder
		);
	}

	/**
	 * Numbered step: "01 Title" and a grid of fields.
	 *
	 * @param string $number Step number, e.g. "01".
	 * @param string $title  Step title.
	 * @param string $fields Fields markup.
	 * @param string $note   Optional note after the title.
	 * @param string $grid   Extra grid class.
	 */
	private function form_step( string $number, string $title, string $fields, string $note = '', string $grid = '' ): string {
		return sprintf(
			"<div class=\"enquiry__step\">\n<h3 class=\"enquiry__step-title\"><span class=\"enquiry__step-number\">%1\$s</span> %2\$s%3\$s</h3>\n<div class=\"enquiry__grid%4\$s\">\n%5\$s\n</div>\n</div>",
			$number,
			$title,
			$note ? " <span class=\"enquiry__step-note\">{$note}</span>" : '',
			$grid ? ' ' . $grid : '',
			$fields
		);
	}

	/**
	 * Quoted option list for a form-tag.
	 *
	 * @param string[] $options Options.
	 */
	private function form_options( array $options ): string {
		return '"' . implode( '" "', $options ) . '"';
	}

	/**
	 * Countries for the nationality dropdowns (UAE first).
	 *
	 * @return string[]
	 */
	private function countries(): array {
		$others = array( 'Afghanistan', 'Albania', 'Algeria', 'Andorra', 'Angola', 'Antigua and Barbuda', 'Argentina', 'Armenia', 'Australia', 'Austria', 'Azerbaijan', 'Bahamas', 'Bahrain', 'Bangladesh', 'Barbados', 'Belarus', 'Belgium', 'Belize', 'Benin', 'Bhutan', 'Bolivia', 'Bosnia and Herzegovina', 'Botswana', 'Brazil', 'Brunei', 'Bulgaria', 'Burkina Faso', 'Burundi', 'Cabo Verde', 'Cambodia', 'Cameroon', 'Canada', 'Central African Republic', 'Chad', 'Chile', 'China', 'Colombia', 'Comoros', 'Congo', 'Costa Rica', 'Côte d’Ivoire', 'Croatia', 'Cuba', 'Cyprus', 'Czechia', 'Democratic Republic of the Congo', 'Denmark', 'Djibouti', 'Dominica', 'Dominican Republic', 'Ecuador', 'Egypt', 'El Salvador', 'Equatorial Guinea', 'Eritrea', 'Estonia', 'Eswatini', 'Ethiopia', 'Fiji', 'Finland', 'France', 'Gabon', 'Gambia', 'Georgia', 'Germany', 'Ghana', 'Greece', 'Grenada', 'Guatemala', 'Guinea', 'Guinea-Bissau', 'Guyana', 'Haiti', 'Honduras', 'Hungary', 'Iceland', 'India', 'Indonesia', 'Iran', 'Iraq', 'Ireland', 'Italy', 'Jamaica', 'Japan', 'Jordan', 'Kazakhstan', 'Kenya', 'Kiribati', 'Kuwait', 'Kyrgyzstan', 'Laos', 'Latvia', 'Lebanon', 'Lesotho', 'Liberia', 'Libya', 'Liechtenstein', 'Lithuania', 'Luxembourg', 'Madagascar', 'Malawi', 'Malaysia', 'Maldives', 'Mali', 'Malta', 'Marshall Islands', 'Mauritania', 'Mauritius', 'Mexico', 'Micronesia', 'Moldova', 'Monaco', 'Mongolia', 'Montenegro', 'Morocco', 'Mozambique', 'Myanmar', 'Namibia', 'Nauru', 'Nepal', 'Netherlands', 'New Zealand', 'Nicaragua', 'Niger', 'Nigeria', 'North Korea', 'North Macedonia', 'Norway', 'Oman', 'Pakistan', 'Palau', 'Palestine', 'Panama', 'Papua New Guinea', 'Paraguay', 'Peru', 'Philippines', 'Poland', 'Portugal', 'Qatar', 'Romania', 'Russia', 'Rwanda', 'Saint Kitts and Nevis', 'Saint Lucia', 'Saint Vincent and the Grenadines', 'Samoa', 'San Marino', 'São Tomé and Príncipe', 'Saudi Arabia', 'Senegal', 'Serbia', 'Seychelles', 'Sierra Leone', 'Singapore', 'Slovakia', 'Slovenia', 'Solomon Islands', 'Somalia', 'South Africa', 'South Korea', 'South Sudan', 'Spain', 'Sri Lanka', 'Sudan', 'Suriname', 'Sweden', 'Switzerland', 'Syria', 'Tajikistan', 'Tanzania', 'Thailand', 'Timor-Leste', 'Togo', 'Tonga', 'Trinidad and Tobago', 'Tunisia', 'Türkiye', 'Turkmenistan', 'Tuvalu', 'Uganda', 'Ukraine', 'United Kingdom', 'United States', 'Uruguay', 'Uzbekistan', 'Vanuatu', 'Vatican City', 'Venezuela', 'Vietnam', 'Yemen', 'Zambia', 'Zimbabwe' );

		return array_merge( array( 'United Arab Emirates' ), $others );
	}

	/**
	 * Resources page: annual report, library, policies, school rules,
	 * inspection report, parent handbook and facilities.
	 */
	private function seed_resources(): void {
		$link   = static fn( string $title, string $url = '#' ): array => array(
			'url'    => $url,
			'title'  => $title,
			'target' => '',
		);
		$button = static fn( array $link ): array => array(
			array(
				'link'  => $link,
				'style' => 'primary',
			),
		);
		$list   = static fn( array $items ): string => '<ul><li>' . implode( '</li><li>', $items ) . '</li></ul>';

		// Only "General Rules" is written out in the design; the other items
		// repeat what the site already says and point to the Parent Handbook.
		$rules = array(
			array(
				'title'    => 'General Rules',
				'subtitle' => 'Safe and responsible school life.',
				'content'  => $list(
					array(
						'Be at school by <strong>7:20 a.m.</strong> and follow entry rules.',
						'Inform the school by <strong>7:45 a.m.</strong> if a student is on leave.',
						'Own Transport pickup is at <strong>2:20 p.m.</strong> and students must be picked up by <strong>2:45 p.m.</strong>, or by <strong>4:00 p.m.</strong> if staying for an after-school activity.',
						'Wear the school ID card and proper school uniform every day.',
						'Maintain personal hygiene, cleanliness and tidiness.',
						'Take care of school facilities and property.',
						'Maintain discipline in corridors, bathrooms, buses, playgrounds and other shared areas.',
					)
				),
			),
			array(
				'title'    => 'Attendance & Leave',
				'subtitle' => 'Guidelines for regular attendance and approved leave.',
				'content'  => $list(
					array(
						'Regular attendance is expected throughout the school year.',
						'Inform the school by <strong>7:45 a.m.</strong> if a student is on leave.',
						'The full attendance and leave guidelines are in the Parent Handbook.',
					)
				),
			),
			array(
				'title'    => 'Special Care / Special Needs',
				'subtitle' => 'Supporting students who require special care.',
				'content'  => '<p>Students who need special care are supported by our Special Education team. Please speak to the school about your child’s needs; the full guidelines are in the Parent Handbook.</p>',
			),
			array(
				'title'    => 'Disciplinary Behavior & Classroom Conduct',
				'subtitle' => 'Guidelines for respectful and responsible behaviour.',
				'content'  => '<p>Students are expected to be respectful and responsible in class and around the school. The full code of conduct is in the Parent Handbook.</p>',
			),
		);

		$sections = array(
			array(
				'acf_fc_layout'  => 'page_hero',
				'title'          => "Explore Our School\nResources",
				'text'           => 'Find the information and resources you need, from academic guidance and school policies to parent handbooks, calendars and essential documents.',
				'note'           => '',
				'button'         => $link( 'Learn More', '#explore' ),
				'button_2'       => null,
				'image'          => $this->image( 'resources-hero.jpg', 'Students talking with a teacher in the library' ),
				'image_focus'    => 'center',
				'layout'         => 'standard',
				'decor'          => 'none',
				'decor_position' => 'auto',
			),
			array(
				'acf_fc_layout'  => 'text_image',
				'background'     => 'white',
				'heading'        => 'Progress & Achievements',
				'content'        => '<p>Go behind the highlights of the year and discover the achievements, activities, academic progress and milestones that shaped life at SEPS in 2024–25.</p>',
				'buttons'        => $button( $this->school_link( 'View Annual Report 2024–25', '2026/02/Annual-Report-24-25-FINAL.pdf', 'annual-report-2024-25.pdf', 'Annual Report 2024–25' ) ),
				'image'          => $this->image( 'resources-progress.jpg', 'Young children raising their hands in class' ),
				'image_size'     => 'circle_small',
				'image_position' => 'left',
				'decor'          => 'halves_brand',
				'corner'         => 0,
				'anchor'         => 'explore',
			),
			array(
				'acf_fc_layout'  => 'text_image',
				'background'     => 'lilac',
				'heading'        => 'Explore Our Library',
				'content'        => '<p>A space for reading, research and discovery, our library brings together books, reference materials and digital resources to support learning across grades and subjects.</p><p>From guided reading and book reviews to reading activities that encourage students to discover new books and ideas, the library helps make reading a part of everyday school life.</p>',
				'buttons'        => array(), // "Explore Library" is hidden until the library content is ready (open question #61).
				'image'          => $this->image( 'resources-library.jpg', 'Children reading books in the library' ),
				'image_size'     => 'fill',
				'image_position' => 'right',
				'decor'          => 'none',
				'corner'         => 0,
			),
			array(
				'acf_fc_layout' => 'card_list',
				'background'    => 'white',
				'anchor'        => 'policies',
				'heading'       => 'Policies',
				'intro'         => '<p>Our policies provide clear guidance for learning, student wellbeing, safety and the wider school community.</p><p>Explore the policies that guide everyday life at SEPS, covering academics, attendance, assessment, student support, safeguarding, transport, staff responsibilities and more.</p>',
				'signature'     => '',
				'button'        => null,
				'display'       => 'carousel',
				'columns'       => '4',
				'image_height'  => 'small',
				'panel'         => 0,
				'panel_title'   => '',
				'cards'         => $this->policy_cards(),
				'image'         => 0,
				'decor'         => 'none',
				'list_title'    => 'All School Policies',
			),
			array(
				'acf_fc_layout' => 'accordion_panel',
				'anchor'        => 'school-rules',
				'background'    => 'navy',
				'heading'       => 'School Rules & Regulations',
				'intro'         => 'Essential guidelines for students and parents covering daily conduct, attendance, special care and classroom behaviour at SEPS.',
				'image'         => $this->image( 'resources-rules.jpg', 'Young students writing at their desks' ),
				'items'         => $rules,
				'decor'         => 'halves',
			),
			array(
				'acf_fc_layout'  => 'text_image',
				'background'     => 'white',
				'anchor'         => 'inspection-report',
				'heading'        => 'School Inspection Report',
				'content'        => '<p>Take a closer look at SEPS through the 2024/25 ADEK Irtiqa’a School Inspection Report, covering teaching and learning, academic performance, student development and school leadership.</p><p>Discover the report’s findings, strengths and areas identified for continued improvement.</p>',
				'buttons'        => $button( $this->school_link( 'View Report', '2025/03/ADEK-Irtiqaa-School-Inspection-Report-2024-25.pdf', 'school-inspection-report-2024-25.pdf', 'ADEK Irtiqa’a School Inspection Report 2024–25' ) ),
				'image'          => $this->image( 'resources-inspection.jpg', 'Student writing in class' ),
				'image_size'     => 'circle_large',
				'image_position' => 'right',
				'decor'          => 'sun_photo',
				'corner'         => 0,
			),
			array(
				'acf_fc_layout'  => 'text_image',
				'background'     => 'lilac',
				'anchor'         => 'parent-handbook',
				'heading'        => 'Parent Handbook',
				'content'        => '<p>Everything parents need to know about life at SEPS, from school routines and expectations to important guidelines and everyday information.</p><p>Keep the handbook handy for useful information throughout the school year.</p>',
				'buttons'        => $button( $this->school_link( 'View Handbook', '2025/01/Parent-Handbook.pdf', 'parent-handbook.pdf', 'Parent Handbook' ) ),
				'image'          => $this->image( 'resources-handbook.jpg', 'Cover of the SEPS school diary' ),
				'image_size'     => 'document',
				'image_position' => 'left',
				'decor'          => 'none',
				'corner'         => 0,
			),
			array(
				'acf_fc_layout' => 'documents',
				'anchor'        => 'parent-documents',
				'style'         => 'tiles',
				'columns'       => '2',
				'panel'         => 0,
				'attached'      => 1,
				'heading'       => 'More Documents for Parents',
				'intro'         => 'Agreements and frameworks every SEPS family should read alongside the Parent Handbook.',
				'items'         => array_values(
					array_filter(
						array(
							array(
								'title' => 'SEPS Parent-School Contract',
								'file'  => $this->school_file_id( '2026/06/SEPS-Parent-School-Contract-.pdf', 'SEPS Parent-School Contract', 'seps-parent-school-contract.pdf' ),
								'image' => 0,
							),
							array(
								'title' => 'Framework for the Parents’ Council 2026–2027',
								'file'  => $this->school_file_id( '2026/06/FRAMEWORK-FOR-THE-ESTABLISHMENT-OF-THE-PARENTS-COUNCIL-ACADEMIC-YEAR-2026-2027.pdf', 'Framework for the Parents’ Council 2026–2027', 'parents-council-framework-2026-27.pdf' ),
								'image' => 0,
							),
						),
						static fn( array $doc ): bool => $doc['file'] > 0
					)
				),
			),
			array(
				'acf_fc_layout' => 'facilities',
				'anchor'        => 'facilities',
				'heading'       => 'Spaces That Inspire Learning',
				'intro'         => 'Our learning environment brings together dedicated academic facilities, creative spaces and opportunities for students to explore, experiment and stay active.',
				'button'        => $this->link( 'photo-gallery', 'View Gallery' ),
				'items'         => $this->facility_items(),
				'note_title'    => self::CLINIC[0],
				'note_text'     => self::CLINIC[1],
			),
		);

		update_field( 'field_seps_page_sections', $sections, $this->pages['resources'] );
	}

	/**
	 * Facilities ("Spaces That Inspire Learning"), shared by the home page and
	 * Resources.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function facility_items(): array {
		return array(
			array(
				'image' => $this->image( 'facility-1.jpg', 'Science laboratory glassware' ),
				'title' => 'Science Laboratories',
				'tags'  => "Physics\nChemistry\nBiology",
			),
			array(
				'image' => $this->image( 'facility-2.jpg', 'Robotic arm in the computer science lab' ),
				'title' => 'Computer Science & Robotics',
				'tags'  => "Technology\nInnovation",
			),
			array(
				'image' => $this->image( 'facility-3.jpg', 'Indoor sports hall' ),
				'title' => 'Sports Facilities',
				'tags'  => "Football\nPhysical Education",
			),
			array(
				'image' => $this->image( 'facility-4.jpg', 'Library bookshelves and reading tables' ),
				'title' => 'Libraries',
				'tags'  => "Reading\nResearch",
			),
			array(
				'image' => $this->image( 'facility-5.jpg', 'Students raising hands in a science class' ),
				'title' => 'Art & Music',
				'tags'  => 'Creative Expression',
			),
			array(
				'image' => $this->image( 'facility-6.jpg', 'Student gardening in the organic farm' ),
				'title' => 'Organic Farm',
				'tags'  => "Sustainability\nAwareness",
			),
		);
	}

	/*
	 * -------------------------------------------------------------------------
	 * Helpers
	 * -------------------------------------------------------------------------
	 */

	/**
	 * Run and log a step.
	 *
	 * @param string   $label    Step label.
	 * @param callable $callback Step body.
	 */
	private function step( string $label, callable $callback ): void {
		WP_CLI::log( "• {$label}…" );
		$callback();
	}

	/**
	 * Map seed keys to existing page IDs (when the pages step is skipped).
	 */
	private function index_pages(): void {
		$ids = get_posts(
			array(
				'post_type'        => 'page',
				'post_status'      => 'any',
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'meta_key'         => self::SEED_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- CLI only.
				'suppress_filters' => true,
			)
		);

		foreach ( $ids as $id ) {
			$this->pages[ (string) get_post_meta( $id, self::SEED_META, true ) ] = (int) $id;
		}

		if ( ! isset( $this->pages['home'] ) ) {
			WP_CLI::error( 'Seeded pages not found. Run the full seed first: wp seps seed' );
		}
	}

	/**
	 * Find a seeded post by key.
	 *
	 * @param string $post_type Post type.
	 * @param string $key       Seed key.
	 */
	private function find( string $post_type, string $key ): int {
		$ids = get_posts(
			array(
				'post_type'        => $post_type,
				'post_status'      => 'any',
				'meta_key'         => self::SEED_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- CLI only.
				'meta_value'       => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- CLI only.
				'fields'           => 'ids',
				'posts_per_page'   => 1,
				'suppress_filters' => true,
			)
		);

		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * Create or update a seeded post.
	 *
	 * @param string              $post_type Post type.
	 * @param string              $key       Seed key.
	 * @param array<string,mixed> $data      wp_insert_post() data.
	 */
	private function post( string $post_type, string $key, array $data ): int {
		$data = array_merge(
			array(
				'post_type'   => $post_type,
				'post_status' => 'publish',
			),
			$data
		);

		$existing = $this->find( $post_type, $key );
		if ( $existing ) {
			$data['ID'] = $existing;
		}

		$id = wp_insert_post( wp_slash( $data ), true );
		if ( is_wp_error( $id ) ) {
			WP_CLI::error( $id );
		}

		update_post_meta( $id, self::SEED_META, $key );

		return (int) $id;
	}

	/**
	 * Create or update a seeded page.
	 *
	 * @param string $key    Seed key (also the slug).
	 * @param string $title  Title.
	 * @param int    $order  Menu order.
	 * @param string $parent Seed key of the parent page ('' for top level).
	 */
	private function page( string $key, string $title, int $order, string $parent = '' ): int {
		$this->pages[ $key ] = $this->post(
			'page',
			$key,
			array(
				'post_title'  => $title,
				'post_name'   => $key,
				'post_parent' => '' !== $parent ? $this->pages[ $parent ] : 0,
				'menu_order'  => $order,
			)
		);

		return $this->pages[ $key ];
	}

	/**
	 * SCF link value pointing at a seeded page.
	 *
	 * @param string $page_key Seed key.
	 * @param string $title    Link text.
	 * @return array{url:string,title:string,target:string}
	 */
	private function link( string $page_key, string $title ): array {
		return array(
			'url'    => (string) get_permalink( $this->pages[ $page_key ] ),
			'title'  => $title,
			'target' => '',
		);
	}

	/**
	 * SCF link value pointing at a section (Section ID) on a seeded page.
	 *
	 * @param string $page_key Seed key.
	 * @param string $anchor   Section ID.
	 * @param string $title    Link text.
	 * @return array{url:string,title:string,target:string}
	 */
	private function section_link( string $page_key, string $anchor, string $title ): array {
		$link         = $this->link( $page_key, $title );
		$link['url'] .= '#' . $anchor;

		return $link;
	}

	/**
	 * Import a demo image once and return its attachment ID.
	 *
	 * @param string $file File name in demo/images.
	 * @param string $alt  Alternative text.
	 */
	private function image( string $file, string $alt ): int {
		$id = $this->attachment( 'images', $file, $alt );

		update_post_meta( $id, '_wp_attachment_image_alt', $alt );

		return $id;
	}

	/**
	 * Import a demo image with its standard alt text (self::ALTS).
	 *
	 * @param string $file File name in demo/images.
	 */
	private function photo( string $file ): int {
		return $this->image( $file, self::ALTS[ $file ] ?? '' );
	}

	/**
	 * Import a demo document (PDF) once and return its attachment ID.
	 *
	 * @param string $file  File name in demo/documents.
	 * @param string $title Media Library title.
	 */
	private function document( string $file, string $title ): int {
		return $this->attachment( 'documents', $file, $title );
	}

	/**
	 * URL of a document published on the school's current website
	 * (seps-auh.com), imported into the Media Library once.
	 *
	 * These files (about 170 MB, some over 20 MB) are too large to keep in the
	 * repository, so they are downloaded when seeding. If the download fails,
	 * the link points to the file on the current website instead.
	 *
	 * @param string $path  Path after https://seps-auh.com/wp-content/uploads/.
	 * @param string $title Media Library title.
	 * @param string $name  File name in the Media Library.
	 */
	private function school_file( string $path, string $title, string $name ): string {
		$source = 'https://seps-auh.com/wp-content/uploads/' . $path;
		$key    = "school-file:{$name}";

		if ( ! isset( $this->attachments[ $key ] ) ) {
			$id = $this->find( 'attachment', $key );

			if ( ! $id ) {
				WP_CLI::log( "Downloading {$name} from seps-auh.com…" );
				$tmp = download_url( $source, 300 );

				if ( is_wp_error( $tmp ) ) {
					WP_CLI::warning( "Could not download {$source} ({$tmp->get_error_message()}); linking to it instead." );
					return $source;
				}

				$id = media_handle_sideload(
					array(
						'name'     => $name,
						'tmp_name' => $tmp,
					),
					0,
					$title
				);

				if ( is_wp_error( $id ) ) {
					wp_delete_file( $tmp );
					WP_CLI::warning( "Could not import {$name} ({$id->get_error_message()}); linking to it instead." );
					return $source;
				}

				update_post_meta( $id, self::SEED_META, $key );
			}

			$this->attachments[ $key ] = (int) $id;
		}

		return (string) wp_get_attachment_url( $this->attachments[ $key ] );
	}

	/**
	 * Attachment ID of a document on the school's current website (imported
	 * once, see school_file()), for file fields. 0 if the download failed.
	 *
	 * @param string $path  Path after https://seps-auh.com/wp-content/uploads/.
	 * @param string $title Media Library title.
	 * @param string $name  File name in the Media Library.
	 */
	private function school_file_id( string $path, string $title, string $name ): int {
		$this->school_file( $path, $title, $name );

		return (int) ( $this->attachments[ "school-file:{$name}" ] ?? 0 );
	}

	/**
	 * Link (SCF link array) to a document on the school's current website,
	 * opening in a new tab. See school_file().
	 *
	 * @param string $title Link text ('' for a whole-card link).
	 * @param string $path  Path after https://seps-auh.com/wp-content/uploads/.
	 * @param string $name  File name in the Media Library.
	 * @param string $label Media Library title (defaults to the link text).
	 * @return array{url:string,title:string,target:string}
	 */
	private function school_link( string $title, string $path, string $name, string $label = '' ): array {
		return array(
			'url'    => $this->school_file( $path, '' !== $label ? $label : $title, $name ),
			'title'  => $title,
			'target' => '_blank',
		);
	}

	/**
	 * Import a file from the plugin's demo folder into the Media Library once
	 * (found again by its seed key on later runs).
	 *
	 * @param string $folder Folder in demo/: 'images' or 'documents'.
	 * @param string $file   File name.
	 * @param string $title  Attachment title.
	 */
	private function attachment( string $folder, string $file, string $title ): int {
		$key = ( 'images' === $folder ? 'image' : 'document' ) . ":{$file}";

		if ( isset( $this->attachments[ $key ] ) ) {
			return $this->attachments[ $key ];
		}

		$id = $this->find( 'attachment', $key );

		if ( ! $id ) {
			$source = SEPS_CORE_DIR . "demo/{$folder}/{$file}";
			$tmp    = wp_tempnam( $file );

			if ( ! is_readable( $source ) || ! copy( $source, $tmp ) ) {
				WP_CLI::error( "Cannot read demo file {$folder}/{$file}." );
			}

			$id = media_handle_sideload(
				array(
					'name'     => $file,
					'tmp_name' => $tmp,
				),
				0,
				$title
			);

			if ( is_wp_error( $id ) ) {
				wp_delete_file( $tmp );
				WP_CLI::error( $id );
			}

			update_post_meta( $id, self::SEED_META, $key );
		}

		$this->attachments[ $key ] = (int) $id;

		return (int) $id;
	}

	/**
	 * Add items to a nav menu, with nested children (header dropdowns).
	 *
	 * Item keys: 'page' (seed key) or 'title' + 'url'; optional 'title' (label
	 * for a page item), 'description' (grey line in dropdowns), 'target'
	 * ('_blank'), 'children' (nested items) and 'feature' (dropdown photo
	 * card fields, see the theme's inc/scf/fields-menu.php).
	 *
	 * @param int                            $menu_id Menu term ID.
	 * @param array<int,array<string,mixed>> $items   Items.
	 * @param int                            $parent  Parent menu item ID.
	 */
	private function add_menu_items( int $menu_id, array $items, int $parent = 0 ): void {
		foreach ( $items as $position => $item ) {
			$args = array(
				'menu-item-status'      => 'publish',
				'menu-item-position'    => $position + 1,
				'menu-item-parent-id'   => $parent,
				'menu-item-description' => (string) ( $item['description'] ?? '' ),
				'menu-item-target'      => (string) ( $item['target'] ?? '' ),
			);

			if ( isset( $item['page'] ) ) {
				$args += array(
					'menu-item-type'      => 'post_type',
					'menu-item-object'    => 'page',
					'menu-item-object-id' => $this->pages[ $item['page'] ],
					'menu-item-title'     => (string) ( $item['title'] ?? '' ),
				);
			} else {
				$args += array(
					'menu-item-type'  => 'custom',
					'menu-item-title' => $item['title'],
					'menu-item-url'   => $item['url'],
				);
			}

			$item_id = wp_update_nav_menu_item( $menu_id, 0, $args );
			if ( is_wp_error( $item_id ) ) {
				WP_CLI::error( $item_id );
			}

			foreach ( (array) ( $item['feature'] ?? array() ) as $name => $value ) {
				update_field( "field_seps_menu_{$name}", $value, (int) $item_id );
			}

			if ( ! empty( $item['children'] ) ) {
				$this->add_menu_items( $menu_id, $item['children'], (int) $item_id );
			}
		}
	}
}
