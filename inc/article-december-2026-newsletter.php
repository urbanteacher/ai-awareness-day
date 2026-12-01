<?php
/**
 * One-time: publish the November 2026 newsletter (the stakes of keeping humans in the loop, the AI Literacy Periodic Table and the November round-up) as a campaign update, the way the October issue
 * is at /timeline/october-newsletter/ (this one at /timeline/december-2026/). The text is inc/articles/december-2026-newsletter.html, the same words as the
 * Beehiiv issue (archive/newsletter/2026-12-december/newsletter-copy.md). Its banners, in
 * assets/images/newsletter/2026-12/ (from archive/design-kit/dec-banners.html), are imported into the media library and
 * the IMG:{name} placeholders replaced with their addresses; the text-free website-cover.jpg becomes the featured image. Runs once
 * on the first request after a deploy; the update can then be edited or trashed in the editor without this putting it
 * back.
 *
 * @package AI_Awareness_Day
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Publish the update once, with its banners, excerpt, topic (Campaign news) and featured image.
 */
function aiad_migrate_december_2026_newsletter(): void {
	if ( get_option( 'aiad_newsletter_2026_12_added' ) === '1' || ! post_type_exists( 'timeline' ) || ! taxonomy_exists( 'timeline_category' ) ) {
		return;
	}
	$slug = 'december-2026';
	if ( get_page_by_path( $slug, OBJECT, 'timeline' ) ) {
		update_option( 'aiad_newsletter_2026_12_added', '1' );
		return;
	}
	$file = AIAD_DIR . '/inc/articles/december-2026-newsletter.html';
	if ( ! is_readable( $file ) ) {
		return;
	}
	$content = str_replace( 'SITE_URI', untrailingslashit( home_url() ), (string) file_get_contents( $file ) );

	kses_remove_filters();
	$id = wp_insert_post(
		array(
			'post_type'    => 'timeline',
			'post_status'  => 'publish',
			'post_name'    => $slug,
			'post_title'   => 'December Newsletter: Five-Year-Olds Will Learn to Spot Fake News, and Teenagers Will Learn About AI. Are You Ready?',
			'post_excerpt' => 'The Prime Minister says humans must stay in control of AI, media literacy starts from age five, and the DfE is consulting on safety checks for school AI. Plus a taste of the AI Literacy Periodic Table, Find Santa and one month to the National AI Conversation.',
			'post_content' => '',
		)
	);
	kses_init_filters();
	if ( ! $id || is_wp_error( $id ) ) {
		return;
	}

	// The text-free cover is the featured image; each banner is imported and its placeholder pointed at it.
	$dir   = AIAD_DIR . '/assets/images/newsletter/2026-12';
	$cover = aiad_article_import_image( (int) $id, $dir . '/website-cover.jpg', 'newsletter-2026-12-cover.jpg', 'Tiles from the AI Literacy Periodic Table in its family colours, on a dark background' );
	if ( $cover ) {
		set_post_thumbnail( $id, $cover );
	}
	preg_match_all( '/IMG:([a-z0-9-]+)/', $content, $found );
	foreach ( array_unique( $found[1] ) as $name ) {
		$attachment = aiad_article_import_image( (int) $id, $dir . '/' . $name . '.png', 'newsletter-2026-12-' . $name . '.png', '' );
		$url        = $attachment ? (string) wp_get_attachment_url( $attachment ) : untrailingslashit( AIAD_URI ) . '/assets/images/newsletter/2026-12/' . $name . '.png';
		$content    = str_replace( 'IMG:' . $name . '"', $url . '"', $content );
	}

	global $wpdb;
	$wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	clean_post_cache( $id );

	update_post_meta( $id, '_aiad_timeline_source', 'manual' );
	update_post_meta( $id, '_aiad_timeline_icon', 'announcement' );
	$term = get_term_by( 'slug', 'campaign-news', 'timeline_category' );
	if ( $term ) {
		wp_set_object_terms( $id, array( (int) $term->term_id ), 'timeline_category', false );
	}

	update_option( 'aiad_newsletter_2026_12_added', '1' );
}
add_action( 'init', static function (): void { aiad_article_run_once( 'aiad_newsletter_2026_12_added', 'aiad_migrate_december_2026_newsletter' ); }, 53 );
