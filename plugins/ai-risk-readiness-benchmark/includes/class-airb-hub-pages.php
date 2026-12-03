<?php
/**
 * Seeds resource hub pages linked from benchmark improvement pathways.
 *
 * @package AIRB
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates editable WordPress pages for the improvement hub (once per site).
 */
class AIRB_Hub_Pages {

	private const OPTION = 'airb_hub_pages_seeded_v1';

	private const PATCH_NO_BENCHMARK = 'airb_hub_pages_no_benchmark_v1';

	private const PATCH_INTERVENTION = 'airb_hub_intervention_v19';

	private const PATCH_HUB_CONTACT_CTA = 'airb_hub_contact_cta_v1';

	private const PATCH_HUB_INTEREST_HASH = 'airb_hub_interest_hash_v2';

	private const PATCH_POLICY_TEMPLATE_CLAIM = 'airb_hub_policy_template_claim_v1';

	private const PATCH_LADDER_LAYOUT = 'airb_hub_ladder_layout_v1';

	/**
	 * Register front-end hooks (interactive checklist assets).
	 */
	public static function register(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_hub_assets' ), 25 );
	}

	/**
	 * Enqueue checklist + contextual interest form on intervention hub pages.
	 */
	public static function enqueue_hub_assets(): void {
		if ( ! function_exists( 'is_page' ) || ! is_page() ) {
			return;
		}

		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return;
		}

		if ( ! in_array( $post->post_name, AIRB_Hub_Content::intervention_slugs(), true ) ) {
			return;
		}

		wp_enqueue_style(
			'airb-front',
			AIRB_PLUGIN_URL . 'public/css/airb-front.css',
			array(),
			AIRB_VERSION
		);
		wp_enqueue_style(
			'airb-hub-interest',
			AIRB_PLUGIN_URL . 'public/css/airb-hub-interest.css',
			array( 'airb-front' ),
			AIRB_VERSION
		);
		if ( AIRB_Hub_Content::uses_ladder( $post->post_name ) ) {
			wp_enqueue_style(
				'airb-ladder',
				AIRB_PLUGIN_URL . 'public/css/airb-ladder.css',
				array(),
				AIRB_VERSION . '-' . (string) @filemtime( AIRB_PLUGIN_DIR . 'public/css/airb-ladder.css' )
			);
		}
		wp_enqueue_style(
			'airb-checklist',
			AIRB_PLUGIN_URL . 'public/css/airb-checklist.css',
			array(),
			AIRB_VERSION
		);
		wp_enqueue_script(
			'airb-hub-interest',
			AIRB_PLUGIN_URL . 'public/js/airb-hub-interest.js',
			array(),
			AIRB_VERSION,
			true
		);
		wp_enqueue_script(
			'airb-checklist',
			AIRB_PLUGIN_URL . 'public/js/airb-checklist.js',
			array( 'airb-hub-interest' ),
			AIRB_VERSION,
			true
		);

		$config = AIRB_Hub_Interest::client_config( $post );
		wp_localize_script(
			'airb-hub-interest',
			'airbHubInterest',
			array(
				'rest'    => rest_url( 'airb/v1/' ),
				'config'  => $config ? $config : array(),
				'i18n'    => array(
					'emailInvalid'     => __( 'Please enter a valid email address.', 'ai-risk-benchmark' ),
					'interestRequired' => __( 'Please select at least one option.', 'ai-risk-benchmark' ),
					'error'            => __( 'Something went wrong. Please try again.', 'ai-risk-benchmark' ),
					'sending'          => __( 'Sending…', 'ai-risk-benchmark' ),
					'loading'          => __( 'Loading your improvement journey…', 'ai-risk-benchmark' ),
					'stepDone'         => __( 'Done', 'ai-risk-benchmark' ),
					'stepCurrent'      => __( 'In progress', 'ai-risk-benchmark' ),
					'stepTodo'         => __( 'To do', 'ai-risk-benchmark' ),
					'noBenchmark'      => __( 'Complete the benchmark to personalise your next steps.', 'ai-risk-benchmark' ),
					'startBenchmark'   => __( 'Take the benchmark', 'ai-risk-benchmark' ),
				),
			)
		);
		wp_localize_script(
			'airb-checklist',
			'airbHubChecklist',
			array(
				'contactEmail' => AIRB_Hub_Content::campaign_contact_email(),
				'i18n'         => array(
					'progressLabel'   => __( 'Completed', 'ai-risk-benchmark' ),
					'emailSlt'        => __( 'Email my checklist to my SLT', 'ai-risk-benchmark' ),
					'emailTeam'       => __( 'Need further support?', 'ai-risk-benchmark' ),
					'reset'           => __( 'Reset', 'ai-risk-benchmark' ),
					'ragGreen'        => __( 'On track', 'ai-risk-benchmark' ),
					'ragAmber'        => __( 'Some gaps remain', 'ai-risk-benchmark' ),
					'ragRed'          => __( 'Significant work required', 'ai-risk-benchmark' ),
					'emailSubject'    => __( 'AI readiness checklist', 'ai-risk-benchmark' ),
					'emailIntro'      => __( 'Here is my progress against this AI readiness checklist:', 'ai-risk-benchmark' ),
					'emailProgress'   => __( 'Completed', 'ai-risk-benchmark' ),
					'emailStatus'     => __( 'Status', 'ai-risk-benchmark' ),
					'emailTeamClosing'=> __( 'Please contact me for guidance and support on the gaps above, and how AI Awareness Day can help our school.', 'ai-risk-benchmark' ),
				),
			)
		);
	}

	/**
	 * @deprecated Use enqueue_hub_assets().
	 */
	public static function enqueue_checklist_assets(): void {
		self::enqueue_hub_assets();
	}

	/**
	 * Seed hub pages if not already done.
	 */
	public static function maybe_seed(): void {
		if ( get_option( self::OPTION ) === 'yes' ) {
			self::maybe_remove_embedded_benchmark();
			self::maybe_upgrade_intervention_content();
			self::maybe_fix_hub_contact_cta_links();
			self::maybe_fix_hub_interest_hash_links();
			self::maybe_fix_policy_template_claim();
			self::maybe_apply_ladder_layout();
			return;
		}

		if ( ! function_exists( 'wp_insert_post' ) ) {
			return;
		}

		$pages = AIRB_Defaults::hub_page_definitions();
		foreach ( $pages as $page ) {
			self::ensure_page( (array) $page );
		}

		update_option( self::OPTION, 'yes', true );
		self::maybe_remove_embedded_benchmark();
		self::maybe_upgrade_intervention_content();
		self::maybe_fix_hub_contact_cta_links();
		self::maybe_fix_hub_interest_hash_links();
		self::maybe_fix_policy_template_claim();
		self::maybe_apply_ladder_layout();
	}

	/**
	 * Once: rebuild the pages that now use the ladder layout (the AI Champion Programme), which used to be a long run of
	 * headings with a list printed after its closing line.
	 */
	public static function maybe_apply_ladder_layout(): void {
		if ( get_option( self::PATCH_LADDER_LAYOUT ) === 'yes' || ! function_exists( 'get_page_by_path' ) ) {
			return;
		}
		foreach ( AIRB_Hub_Content::intervention_slugs() as $slug ) {
			if ( ! AIRB_Hub_Content::uses_ladder( $slug ) ) {
				continue;
			}
			$page = get_page_by_path( $slug, OBJECT, 'page' );
			if ( ! $page instanceof WP_Post ) {
				continue;
			}
			wp_update_post(
				array(
					'ID'           => (int) $page->ID,
					'post_content' => wp_slash( AIRB_Hub_Content::for_slug( $slug, (string) $page->post_excerpt, __( 'Take the free AI Risk & Readiness Benchmark™', 'ai-risk-benchmark' ) ) ),
				)
			);
		}
		update_option( self::PATCH_LADDER_LAYOUT, 'yes', true );
	}

	/**
	 * Once: correct the School AI Policy page, which said the DfE publishes an AI policy template. It does not: DfE guidance asks
	 * schools to update existing policies, and JCQ asks exam centres to cover AI in their malpractice policy. Replaces only the
	 * affected wording (title, excerpt and four phrases), so any other edits made in the editor are kept.
	 */
	public static function maybe_fix_policy_template_claim(): void {
		if ( get_option( self::PATCH_POLICY_TEMPLATE_CLAIM ) === 'yes' || ! function_exists( 'get_page_by_path' ) ) {
			return;
		}
		$page = get_page_by_path( 'ai-policy-generator', OBJECT, 'page' );
		if ( $page instanceof WP_Post ) {
			$swap    = array(
				'Adapt the Official DfE AI Policy Template to Your School' => 'Write or Update Your School’s AI Policy Using DfE Guidance',
				'The Department for Education publishes a free AI policy template that schools can adapt — there is no need to start from scratch. This page shows you how to tailor it to your context,' => 'There is no official DfE AI policy template, and no law requires a standalone AI policy. The DfE asks schools to update their existing safeguarding, online safety and behaviour policies for the risks of AI, and exam centres must cover AI misuse in their JCQ malpractice policy. This page shows you how to set out those expectations for your context,',
				'Download the official DfE AI policy template and adapt it using the sections above.' => 'Read the DfE’s support materials for school leaders, then draft or update your policy using the sections above.',
				'(policy guidance &amp; template)' => '(support materials for leaders)',
			);
			$content = str_replace( array_keys( $swap ), array_values( $swap ), (string) $page->post_content );
			$title   = 'School AI Policy: DfE Templates & Support' === $page->post_title ? 'School AI Policy: Guidance & Support' : $page->post_title;
			$excerpt = str_replace( 'Adapt the official DfE AI policy template to your school,', 'Write or update your school’s AI policy using DfE guidance,', (string) $page->post_excerpt );
			if ( $content !== $page->post_content || $title !== $page->post_title || $excerpt !== $page->post_excerpt ) {
				wp_update_post(
					array(
						'ID'           => (int) $page->ID,
						'post_title'   => $title,
						'post_excerpt' => $excerpt,
						'post_content' => $content,
					)
				);
			}
		}
		update_option( self::PATCH_POLICY_TEMPLATE_CLAIM, 'yes', true );
	}

	/**
	 * Hub pages are resource articles — remove legacy full benchmark embeds.
	 */
	public static function maybe_remove_embedded_benchmark(): void {
		if ( get_option( self::PATCH_NO_BENCHMARK ) === 'yes' ) {
			return;
		}

		if ( ! function_exists( 'get_page_by_path' ) || ! function_exists( 'wp_update_post' ) ) {
			return;
		}

		foreach ( AIRB_Defaults::hub_page_definitions() as $def ) {
			$slug = sanitize_title( (string) ( $def['slug'] ?? '' ) );
			if ( ! $slug ) {
				continue;
			}

			$existing = get_page_by_path( $slug, OBJECT, 'page' );
			if ( ! $existing instanceof WP_Post ) {
				continue;
			}

			$content = (string) $existing->post_content;
			if ( false === strpos( $content, '[ai_risk_benchmark]' ) ) {
				continue;
			}

			$content = (string) preg_replace(
				'/<!--\s*wp:shortcode\s*-->\s*\[ai_risk_benchmark\]\s*<!--\s*\/wp:shortcode\s*-->\s*/i',
				'',
				$content
			);
			$content = str_replace( '[ai_risk_benchmark]', '', $content );

			wp_update_post(
				array(
					'ID'           => (int) $existing->ID,
					'post_content' => trim( $content ),
				)
			);
		}

		update_option( self::PATCH_NO_BENCHMARK, 'yes', true );
	}

	/**
	 * Upgrade hub pages to latest DfE-aligned intervention framework content.
	 */
	public static function maybe_upgrade_intervention_content(): void {
		if ( get_option( self::PATCH_INTERVENTION ) === 'yes' ) {
			return;
		}

		if ( ! function_exists( 'get_page_by_path' ) || ! function_exists( 'wp_update_post' ) ) {
			return;
		}

		$marker = AIRB_Hub_Content::CONTENT_VERSION_MARKER;

		foreach ( AIRB_Defaults::hub_page_definitions() as $def ) {
			$slug = sanitize_title( (string) ( $def['slug'] ?? '' ) );
			if ( ! $slug || ! in_array( $slug, AIRB_Hub_Content::intervention_slugs(), true ) ) {
				continue;
			}

			$content  = (string) ( $def['content'] ?? '' );
			$existing = get_page_by_path( $slug, OBJECT, 'page' );

			if ( ! $existing instanceof WP_Post ) {
				self::ensure_page( (array) $def );
				continue;
			}

			$current = (string) $existing->post_content;
			if ( false !== strpos( $current, $marker ) ) {
				continue;
			}

			wp_update_post(
				array(
					'ID'           => (int) $existing->ID,
					'post_title'   => (string) ( $def['title'] ?? $existing->post_title ),
					'post_excerpt' => (string) ( $def['excerpt'] ?? $existing->post_excerpt ),
					'post_content' => $content,
				)
			);
		}

		update_option( self::PATCH_INTERVENTION, 'yes', true );
	}

	/**
	 * Point "Book / contact" training CTAs at the on-page hub interest form.
	 */
	public static function maybe_fix_hub_contact_cta_links(): void {
		if ( get_option( self::PATCH_HUB_CONTACT_CTA ) === 'yes' ) {
			return;
		}

		if ( ! function_exists( 'get_page_by_path' ) || ! function_exists( 'wp_update_post' ) ) {
			return;
		}

		$contact_path = trailingslashit( (string) parse_url( AIRB_Defaults::hub_page_url( 'contact' ), PHP_URL_PATH ) );

		foreach ( AIRB_Defaults::hub_page_definitions() as $def ) {
			$slug = sanitize_title( (string) ( $def['slug'] ?? '' ) );
			if ( ! $slug || ! in_array( $slug, AIRB_Hub_Content::intervention_slugs(), true ) ) {
				continue;
			}

			$existing = get_page_by_path( $slug, OBJECT, 'page' );
			if ( ! $existing instanceof WP_Post ) {
				continue;
			}

			$current = (string) $existing->post_content;
			if ( false === strpos( $current, $contact_path ) && false === strpos( $current, '/contact/' ) ) {
				continue;
			}

			$excerpt = (string) ( $def['excerpt'] ?? $existing->post_excerpt );
			$content = (string) ( $def['content'] ?? '' );
			if ( ! $content ) {
				$cta     = __( 'Take the free AI Risk & Readiness Benchmark™', 'ai-risk-benchmark' );
				$content = AIRB_Hub_Content::for_slug( $slug, $excerpt, $cta );
			}

			wp_update_post(
				array(
					'ID'           => (int) $existing->ID,
					'post_content' => $content,
				)
			);
		}

		update_option( self::PATCH_HUB_CONTACT_CTA, 'yes', true );
	}

	/**
	 * Replace broken #airb-hub-interest?prefill= hash links with data-prefill anchors.
	 */
	public static function maybe_fix_hub_interest_hash_links(): void {
		if ( get_option( self::PATCH_HUB_INTEREST_HASH ) === 'yes' ) {
			return;
		}

		if ( ! function_exists( 'get_page_by_path' ) || ! function_exists( 'wp_update_post' ) ) {
			return;
		}

		foreach ( AIRB_Defaults::hub_page_definitions() as $def ) {
			$slug = sanitize_title( (string) ( $def['slug'] ?? '' ) );
			if ( ! $slug || ! in_array( $slug, AIRB_Hub_Content::intervention_slugs(), true ) ) {
				continue;
			}

			$existing = get_page_by_path( $slug, OBJECT, 'page' );
			if ( ! $existing instanceof WP_Post ) {
				continue;
			}

			$current = (string) $existing->post_content;
			if ( false === strpos( $current, '#airb-hub-interest?' ) ) {
				continue;
			}

			$content = (string) ( $def['content'] ?? '' );
			if ( ! $content ) {
				$excerpt = (string) ( $def['excerpt'] ?? $existing->post_excerpt );
				$cta     = __( 'Take the free AI Risk & Readiness Benchmark™', 'ai-risk-benchmark' );
				$content = AIRB_Hub_Content::for_slug( $slug, $excerpt, $cta );
			}

			wp_update_post(
				array(
					'ID'           => (int) $existing->ID,
					'post_content' => $content,
				)
			);
		}

		update_option( self::PATCH_HUB_INTEREST_HASH, 'yes', true );
	}

	/**
	 * @param array<string, mixed> $def Page definition.
	 */
	private static function ensure_page( array $def ): void {
		$slug = sanitize_title( (string) ( $def['slug'] ?? '' ) );
		if ( ! $slug ) {
			return;
		}

		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $existing instanceof WP_Post ) {
			return;
		}

		$title   = (string) ( $def['title'] ?? $slug );
		$excerpt = (string) ( $def['excerpt'] ?? '' );
		$content = (string) ( $def['content'] ?? '' );

		wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_excerpt' => $excerpt,
				'post_content' => $content,
				'post_status'  => 'publish',
				'post_author'  => 1,
			),
			true
		);
	}
}
