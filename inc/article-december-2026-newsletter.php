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
			'post_title'   => 'December Newsletter: Are We Ready for the AI Curriculum Shake-Up?',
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

	update_option( 'aiad_newsletter_2026_12_hash', md5( (string) file_get_contents( $file ) ), false );
	update_option( 'aiad_newsletter_2026_12_added', '1' );
}
add_action( 'init', static function (): void { aiad_article_run_once( 'aiad_newsletter_2026_12_added', 'aiad_migrate_december_2026_newsletter' ); }, 53 );

/**
 * Bring the live update into line with inc/articles/december-2026-newsletter.html when the file changes after it was
 * first published (the newsletter was still being edited when the first deploy published it). Only while nobody has
 * edited the update in WordPress (its modified time still equals its publish time), so an editor's changes are kept.
 * Banners already in the media library are reused; a new one is imported. The title and excerpt follow too.
 */
function aiad_sync_december_2026_newsletter(): void {
	$file = AIAD_DIR . '/inc/articles/december-2026-newsletter.html';
	$raw  = is_readable( $file ) ? (string) file_get_contents( $file ) : '';
	$post = get_page_by_path( 'december-2026', OBJECT, 'timeline' );
	// Done for this version of the file whatever happens below, so it is tried once per change, not on every request.
	update_option( 'aiad_newsletter_2026_12_hash', md5( $raw ), false );
	if ( '' === $raw || ! $post || $post->post_modified_gmt !== $post->post_date_gmt ) {
		return;
	}
	$content = str_replace( 'SITE_URI', untrailingslashit( home_url() ), $raw );
	$dir     = AIAD_DIR . '/assets/images/newsletter/2026-12';
	$have    = array();
	foreach ( get_attached_media( 'image', $post->ID ) as $media ) {
		$have[ basename( (string) get_attached_file( $media->ID ) ) ] = $media->ID;
	}
	preg_match_all( '/IMG:([a-z0-9-]+)/', $content, $found );
	foreach ( array_unique( $found[1] ) as $name ) {
		$attachment = $have[ 'newsletter-2026-12-' . $name . '.png' ] ?? 0;
		if ( ! $attachment ) {
			$attachment = aiad_article_import_image( (int) $post->ID, $dir . '/' . $name . '.png', 'newsletter-2026-12-' . $name . '.png', '' );
		}
		$url     = $attachment ? (string) wp_get_attachment_url( $attachment ) : untrailingslashit( AIAD_URI ) . '/assets/images/newsletter/2026-12/' . $name . '.png';
		$content = str_replace( 'IMG:' . $name . '"', $url . '"', $content );
	}
	global $wpdb;
	// A direct update, so the modified time stays equal to the publish time and later file changes still sync.
	$wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $post->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	clean_post_cache( $post->ID );
}
add_action(
	'init',
	static function (): void {
		$file = AIAD_DIR . '/inc/articles/december-2026-newsletter.html';
		if ( get_option( 'aiad_newsletter_2026_12_added' ) !== '1' || ! is_readable( $file ) || md5_file( $file ) === get_option( 'aiad_newsletter_2026_12_hash' ) ) {
			return;
		}
		aiad_article_run_once( 'aiad_newsletter_2026_12_synced_' . md5_file( $file ), 'aiad_sync_december_2026_newsletter' );
	},
	54
);
