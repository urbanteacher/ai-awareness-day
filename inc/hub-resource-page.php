<?php
/**
 * Benchmark hub resource pages — timeline-style reading layout.
 *
 * @package AI_Awareness_Day
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the current request is an AIRB intervention hub page.
 */
function aiad_is_hub_resource_page( ?WP_Post $post = null ): bool {
	if ( ! class_exists( 'AIRB_Hub_Content' ) ) {
		return false;
	}

	if ( null === $post ) {
		if ( ! is_page() ) {
			return false;
		}
		$post = get_queried_object();
	}

	if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
		return false;
	}

	return in_array( $post->post_name, AIRB_Hub_Content::intervention_slugs(), true );
}

/**
 * Audience badge label for a hub resource page.
 */
function aiad_hub_resource_badge_label( ?WP_Post $post = null ): string {
	if ( null === $post ) {
		$post = get_queried_object();
	}

	$audience = 'all';
	if (
		$post instanceof WP_Post
		&& class_exists( 'AIRB_Defaults' )
		&& method_exists( 'AIRB_Defaults', 'hub_audience_for_slug' )
	) {
		$audience = AIRB_Defaults::hub_audience_for_slug( $post->post_name );
	}

	if ( class_exists( 'AIRB_Defaults' ) && method_exists( 'AIRB_Defaults', 'hub_audience_badge_label' ) ) {
		return AIRB_Defaults::hub_audience_badge_label( $audience );
	}

	$labels = array(
		'teacher' => __( 'Teacher resource', 'ai-awareness-day' ),
		'student' => __( 'Student resource', 'ai-awareness-day' ),
		'parent'  => __( 'Parent resource', 'ai-awareness-day' ),
		'leader'  => __( 'Leadership resource', 'ai-awareness-day' ),
		'all'     => __( 'School resource', 'ai-awareness-day' ),
	);

	return $labels[ $audience ] ?? $labels['all'];
}

/**
 * Back link target for hub resource pages.
 */
function aiad_hub_resource_back_url(): string {
	if ( class_exists( 'AIRB_Defaults' ) ) {
		return AIRB_Defaults::benchmark_page_url();
	}

	return home_url( '/' );
}

/**
 * Use the hub resource template (templates/page-hub-resource.html) for AIRB intervention pages: it goes to the front
 * of the page template hierarchy, ahead of the page template WordPress would pick.
 *
 * @param string[] $templates Template file names, most specific first.
 * @return string[]
 */
function aiad_hub_resource_template_hierarchy( array $templates ): array {
	if ( aiad_is_hub_resource_page() ) {
		array_unshift( $templates, 'page-hub-resource.php' );
	}
	return $templates;
}
add_filter( 'page_template_hierarchy', 'aiad_hub_resource_template_hierarchy' );

/**
 * Timeline-style CSS for hub resource pages.
 */
function aiad_hub_resource_assets(): void {
	if ( is_admin() || ! aiad_is_hub_resource_page() ) {
		return;
	}

	$single_timeline_css = AIAD_DIR . '/assets/css/pages/single-timeline.css';
	if ( is_readable( $single_timeline_css ) ) {
		wp_enqueue_style(
			'aiad-single-timeline',
			AIAD_URI . '/assets/css/pages/single-timeline.css',
			array( 'aiad-style' ),
			AIAD_VERSION . '.' . (string) filemtime( $single_timeline_css )
		);
	}

	$hub_css = AIAD_DIR . '/assets/css/pages/single-hub-resource.css';
	if ( is_readable( $hub_css ) ) {
		wp_enqueue_style(
			'aiad-single-hub-resource',
			AIAD_URI . '/assets/css/pages/single-hub-resource.css',
			array( 'aiad-single-timeline' ),
			AIAD_VERSION . '.' . (string) filemtime( $hub_css )
		);
	}
}
add_action( 'wp_enqueue_scripts', 'aiad_hub_resource_assets', 15 );

/**
 * Blog posts featured on a hub page, by the page's slug: the post's slug, and the heading the card goes before (it
 * goes at the end of the page if that heading isn't there).
 *
 * @return array<string, array{post: string, before: string}>
 */
function aiad_hub_resource_featured_posts(): array {
	return array(
		// Ten real AI policies compared, from a Sheffield primary to three universities: after "Why This Matters",
		// which says no one policy fits every school.
		'ai-policy-generator' => array(
			'post'   => 'england-ai-policy-schools-colleges-universities',
			'before' => 'Before You Adapt Your Policy',
		),
	);
}

/**
 * A card for the hub page's featured blog post, placed in the page's content.
 *
 * @param string $content The page's content.
 */
function aiad_hub_resource_featured_post( string $content ): string {
	if ( ! is_page() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$map  = aiad_hub_resource_featured_posts();
	$slug = (string) get_post_field( 'post_name', get_the_ID() );
	if ( ! isset( $map[ $slug ] ) ) {
		return $content;
	}
	$post = get_page_by_path( $map[ $slug ]['post'], OBJECT, 'timeline' );
	if ( ! $post || 'publish' !== $post->post_status ) {
		return $content;
	}
	$url     = get_permalink( $post );
	$excerpt = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( $post->post_content ), 40, '…' );
	ob_start();
	?>
<aside class="hub-featured-post" aria-labelledby="hub-featured-post-title">
	<?php if ( has_post_thumbnail( $post ) ) : ?>
	<a class="hub-featured-post__media" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true">
		<?php echo get_the_post_thumbnail( $post, 'medium_large', array( 'class' => 'hub-featured-post__img', 'alt' => '', 'loading' => 'lazy' ) ); ?>
	</a>
	<?php endif; ?>
	<div class="hub-featured-post__body">
		<p class="hub-featured-post__eyebrow"><?php esc_html_e( 'From our blog', 'ai-awareness-day' ); ?></p>
		<h2 id="hub-featured-post-title" class="hub-featured-post__title"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></h2>
		<p class="hub-featured-post__excerpt"><?php echo esc_html( $excerpt ); ?></p>
		<a class="hub-featured-post__cta" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Read the article', 'ai-awareness-day' ); ?> <span aria-hidden="true">→</span></a>
	</div>
</aside>
	<?php
	$card = ob_get_clean();
	if ( preg_match( '#<h2\b[^>]*>\s*' . preg_quote( esc_html( $map[ $slug ]['before'] ), '#' ) . '#u', $content, $m, PREG_OFFSET_CAPTURE ) ) {
		return substr_replace( $content, $card, $m[0][1], 0 );
	}
	return $content . $card;
}
add_filter( 'the_content', 'aiad_hub_resource_featured_post', 20 );
