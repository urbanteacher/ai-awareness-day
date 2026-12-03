<?php
/**
 * Open Graph meta tags and social sharing functionality.
 *
 * Moved from the theme's inc/sharing.php; the site name, event date and homepage description now come from the SEO
 * settings (seo/settings.php) instead of the Customizer.
 *
 * @package AIAD_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Extract a YouTube video ID from common URL formats.
 *
 * @param string $url Video or page URL.
 * @return string 11-character ID or empty string.
 */
function aiad_youtube_id_from_url( string $url ): string {
	$url = trim( $url );
	if ( $url === '' ) {
		return '';
	}
	if ( preg_match( '#youtu\.be/([a-zA-Z0-9_-]{11})#', $url, $m ) ) {
		return $m[1];
	}
	if ( preg_match( '#[?&]v=([a-zA-Z0-9_-]{11})#', $url, $m ) ) {
		return $m[1];
	}
	if ( preg_match( '#/embed/([a-zA-Z0-9_-]{11})#', $url, $m ) ) {
		return $m[1];
	}
	if ( preg_match( '#youtube\.com/shorts/([a-zA-Z0-9_-]{11})#', $url, $m ) ) {
		return $m[1];
	}
	return '';
}

/**
 * Open Graph image URL for a YouTube video (1280×720 when maxres is available).
 *
 * @param string $video_id 11-character ID.
 * @return string HTTPS URL to i.ytimg.com.
 */
function aiad_youtube_og_thumbnail_url( string $video_id ): string {
	if ( strlen( $video_id ) !== 11 ) {
		return '';
	}
	return 'https://i.ytimg.com/vi/' . $video_id . '/maxresdefault.jpg';
}

/**
 * Get Open Graph data for current page.
 *
 * @return array<string, mixed> Array with 'title', 'description', 'image', 'image_id', 'url', 'type', 'site_name'.
 */
function aiad_get_og_data(): array {
	$site_name = aiad_seo_setting( 'site_name' ) ?: get_bloginfo( 'name' );

	$data = array(
		'title'       => '',
		'description' => '',
		'image'       => '',
		'image_id'    => 0,
		'image_alt'   => '',
		'image_dims'  => array(), // [ width, height ] for external og:image (e.g. YouTube) when image_id is 0.
		'url'         => home_url( '/' ),
		'type'        => 'website',
		'site_name'   => $site_name,
	);

	// Front page
	if ( is_front_page() ) {
		$data['title'] = function_exists( 'aiad_seo_home_title' ) ? aiad_seo_home_title() : $site_name;

		$data['description'] = aiad_seo_setting( 'home_description' ) ?: get_bloginfo( 'description' );
		// Trim to ~160 chars for optimal preview display
		if ( strlen( $data['description'] ) > 160 ) {
			$data['description'] = wp_trim_words( $data['description'], 25, '…' );
		}

		$share_image = function_exists( 'aiad_get_social_share_image_data' )
			? aiad_get_social_share_image_data()
			: array( 'image_id' => 0, 'image' => '' );
		if ( ! empty( $share_image['image'] ) ) {
			$data['image_id'] = $share_image['image_id'];
			$data['image']    = $share_image['image'];
		}

	} elseif ( function_exists( 'aiad_is_national_conversation_page' ) && aiad_is_national_conversation_page() ) {
		$data['title']       = __( 'The National AI Conversation 2027', 'aiad-core' ) . ' — ' . $site_name;
		$data['description'] = __( 'Students question and debate AI, from five minutes in class to judged debates between schools. For primary, secondary and post-16, before AI Awareness Day 2027.', 'aiad-core' );
		$data['url']         = home_url( '/national-conversation/' );

		$share_image = function_exists( 'aiad_get_social_share_image_data' )
			? aiad_get_social_share_image_data()
			: array( 'image_id' => 0, 'image' => '' );
		if ( ! empty( $share_image['image'] ) ) {
			$data['image_id'] = $share_image['image_id'];
			$data['image']    = $share_image['image'];
		}

	} elseif ( function_exists( 'aiad_is_literacy_table_page' ) && aiad_is_literacy_table_page() ) {
		// The AI Literacy Periodic Table shares as itself, with the launch post's cover as its card.
		$data['title']       = __( 'The AI Literacy Periodic Table', 'aiad-core' ) . ' — ' . $site_name;
		$data['description'] = __( '142 AI terms in plain English, with the issues they raise, a question for class on every one, a printable poster and ready-made lessons. Free for schools.', 'aiad-core' );
		$data['url']         = get_permalink();

		$launch   = get_page_by_path( 'ai-literacy-periodic-table-launch', OBJECT, 'timeline' );
		$cover_id = $launch ? (int) get_post_thumbnail_id( $launch ) : 0;
		if ( $cover_id ) {
			$data['image_id']  = $cover_id;
			$data['image']     = (string) wp_get_attachment_image_url( $cover_id, 'full' );
			$data['image_alt'] = __( 'The AI Literacy Periodic Table', 'aiad-core' );
		} else {
			$share_image = function_exists( 'aiad_get_social_share_image_data' )
				? aiad_get_social_share_image_data()
				: array( 'image_id' => 0, 'image' => '' );
			if ( ! empty( $share_image['image'] ) ) {
				$data['image_id'] = $share_image['image_id'];
				$data['image']    = $share_image['image'];
			}
		}

	} elseif ( is_singular( array( 'resource', 'partner', 'timeline', 'live_session' ) ) ) {
		global $post;
		$data['title'] = sprintf( '%s — %s', get_the_title( $post ), $site_name );
		$data['url']   = get_permalink( $post );
		$data['type']  = 'article';

		// Get description - try multiple sources based on post type
		$description = '';
		
		if ( 'timeline' === $post->post_type ) {
			// For timeline entries, check various meta fields and content
			$timeline_content = '';

			// A hand-written excerpt is the most reliable description.
			if ( has_excerpt( $post ) ) {
				$timeline_content = get_the_excerpt( $post );
			} elseif ( ! empty( $post->post_content ) ) {
				// Strip shortcodes first so tool-only entries (e.g. [aiad_risk_academy])
				// never leak a raw shortcode string into the meta description.
				$raw              = strip_shortcodes( $post->post_content );
				// Replace block-level tags with a space so sentences don't merge.
				$raw              = preg_replace( '#</?(?:p|div|br|li|h[1-6]|blockquote)[^>]*>#i', ' ', $raw );
				$timeline_content = wp_strip_all_tags( $raw );
			}
			
			// If no editor content, try to get description from meta fields
			if ( empty( $timeline_content ) ) {
				// Try link label or video URL as fallback content indicators
				$link_label = get_post_meta( $post->ID, '_aiad_timeline_link_label', true );
				$video_url = get_post_meta( $post->ID, '_aiad_timeline_video_url', true );
				$linkedin_url = get_post_meta( $post->ID, '_aiad_timeline_linkedin_url', true );
				$card_type = get_post_meta( $post->ID, '_aiad_timeline_card_type', true );
				
				if ( ! empty( $link_label ) ) {
					$timeline_content = $link_label;
				} elseif ( ! empty( $video_url ) ) {
					$timeline_content = __( 'Watch video', 'aiad-core' );
				} elseif ( ! empty( $linkedin_url ) ) {
					$timeline_content = __( 'View LinkedIn post', 'aiad-core' );
				}
			}
			
			// Last-resort fallback: use the post title so og:description is never empty
			$description = ! empty( $timeline_content ) ? $timeline_content : get_the_title( $post );

		} elseif ( 'live_session' === $post->post_type ) {
			if ( ! empty( $post->post_content ) ) {
				$description = wp_trim_words( wp_strip_all_tags( $post->post_content ), 25, '…' );
			} else {
				$description = get_the_title( $post );
			}

		} else {
			// For resources and partners, use subtitle meta field
			$subtitle = get_post_meta( $post->ID, '_aiad_subtitle', true );
			if ( $subtitle ) {
				$description = $subtitle;
			} elseif ( has_excerpt( $post ) ) {
				$description = get_the_excerpt( $post );
			} elseif ( ! empty( $post->post_content ) ) {
				$description = wp_trim_words( strip_shortcodes( $post->post_content ), 25, '…' );
			} else {
				// Last-resort fallback: use the post title so og:description is never empty
				$description = get_the_title( $post );
			}
		}
		
		// Only set description if we have content
		if ( ! empty( $description ) ) {
			$data['description'] = $description;
		}

		// Image: featured image → content image → YouTube poster (video resources) → site logo.
		if ( has_post_thumbnail( $post ) ) {
			$data['image_id'] = get_post_thumbnail_id( $post );
			$data['image']    = wp_get_attachment_image_url( $data['image_id'], 'aiad_social' ) ?: '';
		} else {
			// Try to extract the first image from post content
			$first_image_id = 0;
			$blocks = parse_blocks( $post->post_content );
			foreach ( $blocks as $block ) {
				if ( 'core/image' === $block['blockName'] && ! empty( $block['attrs']['id'] ) ) {
					$first_image_id = (int) $block['attrs']['id'];
					break;
				}
			}
			// Fallback: regex match any <img> src in rendered content
			if ( ! $first_image_id ) {
				preg_match( '/<img[^>]+src=["\']([^"\']+)/i', $post->post_content, $matches );
				if ( ! empty( $matches[1] ) ) {
					$first_image_id = attachment_url_to_postid( $matches[1] );
					if ( ! $first_image_id ) {
						// Use the URL directly even without an attachment ID
						$data['image'] = $matches[1];
					}
				}
			}
			if ( $first_image_id ) {
				$data['image_id'] = $first_image_id;
				$data['image']    = wp_get_attachment_image_url( $first_image_id, 'aiad_social' ) ?: '';
			}
			// Video-backed resource: use YouTube thumbnail so social cards are 16:9 (not a cropped site logo).
			if ( empty( $data['image'] ) && 'resource' === $post->post_type ) {
				$preview_video = get_post_meta( $post->ID, '_aiad_preview_video_url', true );
				if ( is_string( $preview_video ) && $preview_video !== '' ) {
					$yt_id = aiad_youtube_id_from_url( $preview_video );
					if ( $yt_id !== '' ) {
						$data['image']       = aiad_youtube_og_thumbnail_url( $yt_id );
						$data['image_id']    = 0;
						$data['image_dims']  = array( 1280, 720 );
						$data['image_alt']   = sprintf(
							/* translators: %s: resource title */
							__( '%s — video thumbnail', 'aiad-core' ),
							get_the_title( $post )
						);
					}
				}
			}
			// Lesson with a PDF deck: its cover slide as a 1200x630 card, so a shared lesson shows its own title in the 2027 look.
			if ( empty( $data['image'] ) && 'resource' === $post->post_type && function_exists( 'aiad_resource_deck_images' ) ) {
				$deck_images = aiad_resource_deck_images( (string) get_post_meta( $post->ID, '_aiad_download_url', true ) );
				if ( '' !== $deck_images['share'] ) {
					$data['image']      = $deck_images['share'];
					$data['image_id']   = 0;
					$data['image_dims'] = array( 1200, 630 );
					$data['image_alt']  = sprintf(
						/* translators: %s: resource title */
						__( '%s — title slide', 'aiad-core' ),
						get_the_title( $post )
					);
				}
			}
			// Final fallback: Site Icon PNG (not hero GIF).
			if ( empty( $data['image'] ) && function_exists( 'aiad_get_social_share_image_data' ) ) {
				$share_image = aiad_get_social_share_image_data();
				if ( ! empty( $share_image['image'] ) ) {
					$data['image_id'] = $share_image['image_id'];
					$data['image']    = $share_image['image'];
				}
			}
		}

		// Live session: partner logo when no featured image.
		if ( empty( $data['image'] ) && 'live_session' === $post->post_type ) {
			$partner_id = (int) get_post_meta( $post->ID, '_session_partner_id', true );
			if ( $partner_id ) {
				$partner_thumb = get_the_post_thumbnail_url( $partner_id, 'aiad_social' );
				if ( $partner_thumb ) {
					$data['image'] = $partner_thumb;
				}
			}
		}

	} elseif ( is_post_type_archive() ) {
		$post_type     = get_post_type();
		$archive_title = post_type_archive_title( '', false );
		$data['title'] = sprintf( '%s — %s', $archive_title ?: ucfirst( $post_type ), $site_name );
		$data['url']   = get_post_type_archive_link( $post_type );

		if ( 'resource' === $post_type ) {
			$data['description'] = __( 'Lesson starters, lesson activities, and assembly materials for AI Awareness Day.', 'aiad-core' );
		} elseif ( 'partner' === $post_type ) {
			$data['description'] = __( 'Schools, charities, universities, institutes, tech companies, sponsors, and educators supporting AI Awareness Day.', 'aiad-core' );
		} else {
			$data['description'] = get_bloginfo( 'description' );
		}

		$share_image = function_exists( 'aiad_get_social_share_image_data' )
			? aiad_get_social_share_image_data()
			: array( 'image_id' => 0, 'image' => '' );
		if ( ! empty( $share_image['image'] ) ) {
			$data['image_id'] = $share_image['image_id'];
			$data['image']    = $share_image['image'];
		}

	} else {
		// Default fallback. A page describes itself (its excerpt, else its opening text) rather than every page
		// sharing the tagline as its description.
		$data['title']       = $site_name;
		$data['description'] = get_bloginfo( 'description' );
		$data['url']         = is_singular() ? get_permalink() : home_url( '/' );
		if ( is_singular() ) {
			$page = get_queried_object();
			if ( $page instanceof WP_Post ) {
				$data['title'] = wp_strip_all_tags( wp_get_document_title() );
				if ( has_excerpt( $page ) ) {
					$data['description'] = get_the_excerpt( $page );
				} else {
					$raw  = preg_replace( '#</?(?:p|div|br|li|h[1-6])[^>]*>#i', ' ', strip_shortcodes( excerpt_remove_blocks( $page->post_content ) ) );
					$text = trim( wp_strip_all_tags( (string) $raw ) );
					if ( mb_strlen( $text ) > 40 ) {
						$data['description'] = wp_trim_words( $text, 28, '…' );
					}
				}
			}
		}

		$share_image = function_exists( 'aiad_get_social_share_image_data' )
			? aiad_get_social_share_image_data()
			: array( 'image_id' => 0, 'image' => '' );
		if ( ! empty( $share_image['image'] ) ) {
			$data['image_id'] = $share_image['image_id'];
			$data['image']    = $share_image['image'];
		}
	}

	/**
	 * Filter the share and search data before it is tidied (modules/seo/search.php sets hand-written search copy).
	 *
	 * @param array<string, mixed> $data Title, description, image, url, type, site_name.
	 */
	$data = (array) apply_filters( 'aiad_og_data', $data );

	// Normalise description: strip HTML, collapse whitespace, trim to 155 chars
	if ( ! empty( $data['description'] ) ) {
		$data['description'] = wp_strip_all_tags( $data['description'] );
		$data['description'] = trim( preg_replace( '/\s+/', ' ', $data['description'] ) );
		if ( mb_strlen( $data['description'] ) > 155 ) {
			$data['description'] = mb_substr( $data['description'], 0, 152 ) . '…';
		}
	}

	return $data;
}

/**
 * Generate context-specific share message for Web Share API.
 *
 * @param string   $context Context: 'resource', 'front_page', 'archive', 'timeline'.
 * @param WP_Post|null $post Post object for resource context.
 * @return string Share message with {URL} placeholder.
 */
function aiad_get_share_message( string $context, ?WP_Post $post = null ): string {
	
	switch ( $context ) {
		case 'resource':
			if ( ! $post ) {
				global $post;
			}
			if ( ! $post ) {
				return sprintf( __( 'I found this free AI activity for AI Awareness Day 👉 {URL}', 'aiad-core' ) );
			}
			
			// Get key stage
			$key_stages = function_exists( 'aiad_get_resource_key_stages' )
				? aiad_get_resource_key_stages( (int) $post->ID )
				: array();
			$key_stage_labels = array();
			if ( function_exists( 'aiad_key_stage_options' ) && ! empty( $key_stages ) ) {
				$ks_options = aiad_key_stage_options();
				foreach ( $key_stages as $ks ) {
					if ( isset( $ks_options[ $ks ] ) ) {
						$key_stage_labels[] = $ks_options[ $ks ];
					}
				}
			}
			$key_stage_str = ! empty( $key_stage_labels ) ? implode( '/', $key_stage_labels ) : '';
			
			// Get duration
			$duration_str = '';
			$duration_terms = get_the_terms( $post->ID, 'resource_duration' );
			if ( $duration_terms && ! is_wp_error( $duration_terms ) && function_exists( 'aiad_duration_badge_label' ) ) {
				$duration_str = aiad_duration_badge_label( $duration_terms[0] );
			} elseif ( $duration_terms && ! is_wp_error( $duration_terms ) ) {
				$duration_str = $duration_terms[0]->name;
			} else {
				$duration_meta = get_post_meta( $post->ID, '_aiad_duration', true );
				if ( $duration_meta ) {
					$duration_str = $duration_meta;
				}
			}
			
			// Build message
			if ( $key_stage_str && $duration_str ) {
				return sprintf(
					__( 'I found this free AI activity for %s — takes just %s. Worth a look for AI Awareness Day 👉 {URL}', 'aiad-core' ),
					$key_stage_str,
					$duration_str
				);
			} elseif ( $key_stage_str ) {
				return sprintf(
					__( 'I found this free AI activity for %s. Worth a look for AI Awareness Day 👉 {URL}', 'aiad-core' ),
					$key_stage_str
				);
			} elseif ( $duration_str ) {
				return sprintf(
					__( 'I found this free AI activity — takes just %s. Worth a look for AI Awareness Day 👉 {URL}', 'aiad-core' ),
					$duration_str
				);
			}
			return __( 'I found this free AI activity for AI Awareness Day 👉 {URL}', 'aiad-core' );
			
		case 'front_page':
			$event_date = aiad_seo_setting( 'event_date' );
			if ( $event_date ) {
				return sprintf(
					__( 'Our school is taking part in AI Awareness Day (%s). Free resources for every key stage 👉 {URL}', 'aiad-core' ),
					$event_date
				);
			}
			return __( 'Our school is taking part in AI Awareness Day. Free resources for every key stage 👉 {URL}', 'aiad-core' );
			
		case 'archive':
			return __( 'Check out these free AI resources for AI Awareness Day 👉 {URL}', 'aiad-core' );
			
		case 'timeline':
			// Timeline entries use their title as the message (handled in timeline.js)
			return '';
			
		default:
			return __( 'Check out AI Awareness Day 👉 {URL}', 'aiad-core' );
	}
}

/**
 * Output Open Graph and Twitter Card meta tags.
 */
function aiad_output_og_tags(): void {
	if ( function_exists( 'aiad_seo_should_output' ) && ! aiad_seo_should_output() ) {
		return;
	}
	
	$og_data = aiad_get_og_data();
	
	if ( empty( $og_data['title'] ) ) {
		return;
	}
	
	// Open Graph tags
	echo '<meta property="og:title" content="' . esc_attr( $og_data['title'] ) . '" />' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $og_data['description'] ) . '" />' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $og_data['url'] ) . '" />' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $og_data['type'] ) . '" />' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( $og_data['site_name'] ) . '" />' . "\n";
	echo '<meta property="og:locale" content="en_GB" />' . "\n";
	
	if ( ! empty( $og_data['image'] ) ) {
		echo '<meta property="og:image" content="' . esc_url( $og_data['image'] ) . '" />' . "\n";
		$image_id = ! empty( $og_data['image_id'] ) ? (int) $og_data['image_id'] : 0;
		if ( $image_id ) {
			$image_src = wp_get_attachment_image_src( $image_id, 'aiad_social' );
			if ( $image_src ) {
				echo '<meta property="og:image:width" content="' . esc_attr( $image_src[1] ) . '" />' . "\n";
				echo '<meta property="og:image:height" content="' . esc_attr( $image_src[2] ) . '" />' . "\n";
			}
			$image_alt = get_post_meta( $image_id, '_wp_attachment_image_alt', true );
			if ( $image_alt ) {
				echo '<meta property="og:image:alt" content="' . esc_attr( $image_alt ) . '" />' . "\n";
			}
		} elseif ( ! empty( $og_data['image_dims'] ) && is_array( $og_data['image_dims'] ) && count( $og_data['image_dims'] ) >= 2 ) {
			echo '<meta property="og:image:width" content="' . esc_attr( (string) $og_data['image_dims'][0] ) . '" />' . "\n";
			echo '<meta property="og:image:height" content="' . esc_attr( (string) $og_data['image_dims'][1] ) . '" />' . "\n";
			if ( ! empty( $og_data['image_alt'] ) ) {
				echo '<meta property="og:image:alt" content="' . esc_attr( $og_data['image_alt'] ) . '" />' . "\n";
			}
		}
	}
	
	// Twitter Card tags
	echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $og_data['title'] ) . '" />' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr( $og_data['description'] ) . '" />' . "\n";
	if ( ! empty( $og_data['image'] ) ) {
		echo '<meta name="twitter:image" content="' . esc_url( $og_data['image'] ) . '" />' . "\n";
	}
	
	// Article metadata for singular posts (improves freshness signals)
	if ( 'article' === $og_data['type'] && is_singular() ) {
		global $post;
		if ( $post ) {
			echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( 'c', $post ) ) . '" />' . "\n";
			echo '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( 'c', $post ) ) . '" />' . "\n";
		}
	}
}
add_action( 'wp_head', 'aiad_output_og_tags', 5 );
