<?php
/**
 * Timeline responsive layouts: mobile swipe deck + desktop magazine.
 *
 * @package AI_Awareness_Day
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Resolve cover image URL + fit mode (featured image, or partner logo for live sessions).
 *
 * @param WP_Post $entry Timeline post.
 * @param string  $size  thumb | hero.
 * @return array{url: string, fit: string, focal_post_id: int} fit is 'cover' or 'contain'; focal_post_id is post used for focal meta.
 */
function aiad_timeline_entry_cover_image_data(WP_Post $entry, string $size = 'thumb'): array
{
    $sizes = 'hero' === $size
        ? array('large', 'medium_large', 'medium')
        : array('medium_large', 'medium', 'large');

    $cover_fit = get_post_meta($entry->ID, '_aiad_timeline_cover_fit', true);
    foreach ($sizes as $img_size) {
        $url = get_the_post_thumbnail_url($entry->ID, $img_size);
        if ($url) {
            return array(
                'url' => $url,
                'fit' => 'contain' === $cover_fit ? 'contain' : 'cover',
                'focal_post_id' => $entry->ID,
            );
        }
    }

    $auto_type = get_post_meta($entry->ID, '_aiad_timeline_auto_type', true);
    $related = (int) get_post_meta($entry->ID, '_aiad_timeline_related_id', true);
    if ('live_session' === $auto_type && $related > 0) {
        $session_sizes = 'hero' === $size
            ? array('large', 'medium_large', 'medium')
            : array('medium_large', 'medium', 'large');

        foreach ($session_sizes as $img_size) {
            $session_url = get_the_post_thumbnail_url($related, $img_size);
            if ($session_url) {
                return array(
                    'url' => $session_url,
                    'fit' => 'cover',
                    'focal_post_id' => $related,
                );
            }
        }

        $partner_id = (int) get_post_meta($related, '_session_partner_id', true);
        if ($partner_id > 0) {
            foreach (array('medium_large', 'medium', 'large') as $img_size) {
                $logo = get_the_post_thumbnail_url($partner_id, $img_size);
                if ($logo) {
                    return array(
                        'url' => $logo,
                        'fit' => 'contain',
                        'focal_post_id' => $partner_id,
                    );
                }
            }
        }
    }

    return array(
        'url' => '',
        'fit' => 'cover',
        'focal_post_id' => $entry->ID,
    );
}

/**
 * Cover visual for swipe / magazine (featured image or gradient/tech fallback).
 *
 * @param WP_Post $entry   Timeline post.
 * @param string  $wrapper BEM block prefix (timeline-swipe | timeline-magazine).
 * @param string  $size    thumb | hero.
 * @return string HTML
 */
function aiad_timeline_entry_cover_visual(WP_Post $entry, string $wrapper, string $size = 'thumb'): string
{
    $icon = get_post_meta($entry->ID, '_aiad_timeline_icon', true) ?: 'announcement';
    $pinned = (bool) get_post_meta($entry->ID, '_aiad_timeline_pinned', true);
    $video_url = get_post_meta($entry->ID, '_aiad_timeline_video_url', true);
    $yt_id = function_exists('aiad_youtube_video_id') ? aiad_youtube_video_id($video_url) : '';
    $cover_image = aiad_timeline_entry_cover_image_data($entry, $size);
    $cover_fallback = get_post_meta($entry->ID, '_aiad_timeline_cover_fallback', true);
    $title = get_the_title($entry);
    $is_swipe = ('timeline-swipe' === $wrapper);

    if (!empty($yt_id)) {
        $yt_thumb = 'https://img.youtube.com/vi/' . $yt_id . '/hqdefault.jpg';
        return sprintf(
            '<figure class="%1$s__cover %1$s__cover--video"><img src="%2$s" alt="" loading="lazy" /></figure>',
            esc_attr($wrapper),
            esc_url($yt_thumb)
        );
    }

    if (!empty($cover_image['url'])) {
        $fit_class = 'contain' === $cover_image['fit'] ? ' resource-activity-figure__img--fit-contain timeline-cover-img--fit-contain' : '';
        $focal_id = isset($cover_image['focal_post_id']) ? (int) $cover_image['focal_post_id'] : $entry->ID;
        $style_attr = function_exists('aiad_entry_figure_img_style_attr')
            ? aiad_entry_figure_img_style_attr($focal_id, (string) $cover_image['fit'], 'feed')
            : '';
        return sprintf(
            '<figure class="%1$s__cover"><img class="%1$s__cover-img resource-activity-figure__img%3$s" src="%2$s" alt="" loading="lazy" width="800" height="600"%4$s /></figure>',
            esc_attr($wrapper),
            esc_url($cover_image['url']),
            esc_attr($fit_class),
            $style_attr // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper.
        );
    }

    $cover_mod = function_exists('aiad_timeline_cover_modifier_class')
        ? aiad_timeline_cover_modifier_class($icon, $pinned)
        : '';

    return sprintf(
        '<figure class="%1$s__cover %1$s__cover--fallback%2$s">%3$s</figure>',
        esc_attr($wrapper),
        $cover_mod ? ' ' . esc_attr($cover_mod) : '',
        aiad_timeline_cover_fallback_inner_html($icon, (string) $cover_fallback, $title, $is_swipe) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    );
}

/**
 * BEM modifier for magazine cover chrome (icon gradient / wedge).
 *
 * @param string $icon   Timeline icon key.
 * @param bool   $pinned Whether the entry is pinned.
 * @return string CSS class
 */
function aiad_timeline_cover_modifier_class(string $icon, bool $pinned): string
{
    if ($pinned) {
        return 'timeline-cover--pinned';
    }
    return 'timeline-cover--' . sanitize_html_class($icon);
}

/**
 * Optional overlay layers on magazine covers (gradient lives on inner fallback).
 *
 * @return string HTML
 */
function aiad_timeline_magazine_cover_layers_html(): string
{
    return '<span class="timeline-magazine__cover-scrim timeline-magazine__cover-scrim--top" aria-hidden="true"></span>'
        . '<span class="timeline-magazine__cover-fade" aria-hidden="true"></span>';
}

/**
 * Bottom scrim only (mobile swipe — no top gradient).
 *
 * @return string HTML
 */
function aiad_timeline_swipe_cover_layers_html(): string
{
    return '<span class="timeline-magazine__cover-fade" aria-hidden="true"></span>';
}

/**
 * Date only on mobile swipe cover (badge lives in panel).
 *
 * @param string $date_label Human-readable date.
 * @param string $date_iso   ISO datetime attribute.
 * @param string $date_title Optional full date for title attribute.
 * @return string HTML
 */
function aiad_timeline_swipe_cover_date_html(
    string $date_label,
    string $date_iso,
    string $date_title = ''
): string {
    $title_attr = $date_title ? ' title="' . esc_attr($date_title) . '"' : '';

    return sprintf(
        '<div class="timeline-magazine__cover-meta timeline-swipe__cover-meta" aria-hidden="true">'
        . '<time class="timeline-entry__date" datetime="%1$s"%2$s>%3$s</time>'
        . '</div>',
        esc_attr($date_iso),
        $title_attr,
        esc_html($date_label)
    );
}

/**
 * Partner pill + time on magazine cover (original entry badge/date styles).
 *
 * @param string $badge      Badge label.
 * @param string $icon       Icon key for badge colour.
 * @param bool   $pinned     Pinned state.
 * @param string $date_label Human-readable date.
 * @param string $date_iso   ISO datetime attribute.
 * @param string $date_title Optional full date for title attribute.
 * @return string HTML
 */
function aiad_timeline_magazine_cover_meta_html(
    string $badge,
    string $icon,
    bool $pinned,
    string $date_label,
    string $date_iso,
    string $date_title = ''
): string {
    $badge_class = $pinned ? 'pinned' : $icon;
    $title_attr = $date_title ? ' title="' . esc_attr($date_title) . '"' : '';

    return sprintf(
        '<div class="timeline-magazine__cover-meta" aria-hidden="true">'
        . '<div class="timeline-magazine__cover-meta-badge"><span class="timeline-entry__badge timeline-entry__badge--%1$s">%2$s</span></div>'
        . '<time class="timeline-entry__date" datetime="%3$s"%4$s>%5$s</time>'
        . '</div>',
        esc_attr($badge_class),
        esc_html($badge),
        esc_attr($date_iso),
        $title_attr,
        esc_html($date_label)
    );
}

/**
 * Shared action row for swipe hero and magazine hero.
 *
 * @param WP_Post $entry Timeline post.
 * @return string HTML
 */
/**
 * Like / share / link / open buttons for a timeline entry.
 *
 * @param WP_Post $entry   Timeline post.
 * @param bool    $compact Like and share only, for the newsroom's list rows, where
 *                         the title is already the link and the full set won't fit.
 * @return string HTML
 */
function aiad_timeline_entry_actions_html(WP_Post $entry, bool $compact = false): string
{
    $likes = (int) get_post_meta($entry->ID, '_aiad_timeline_like_count', true);
    $link_url = get_post_meta($entry->ID, '_aiad_timeline_link_url', true);
    $link_label = get_post_meta($entry->ID, '_aiad_timeline_link_label', true);
    $entry_url = get_permalink($entry) ?: home_url('/');
    $entry_title = get_the_title($entry);
    $link_label = $link_label ?: __('Learn more', 'ai-awareness-day');

    ob_start();
    ?>
    <div class="timeline-entry__actions<?php echo $compact ? ' timeline-entry__actions--compact' : ''; ?>" aria-label="<?php esc_attr_e('Actions', 'ai-awareness-day'); ?>">
        <button type="button" class="timeline-entry__like" data-entry-id="<?php echo esc_attr((string) $entry->ID); ?>"
            aria-pressed="false" aria-label="<?php esc_attr_e('Like this update', 'ai-awareness-day'); ?>">
            <span class="timeline-entry__like-icon"
                aria-hidden="true"><?php echo aiad_timeline_like_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
            <span class="timeline-entry__like-count"><?php echo esc_html((string) $likes); ?></span>
        </button>
        <button type="button" class="timeline-entry__share" data-entry-id="<?php echo esc_attr((string) $entry->ID); ?>"
            data-url="<?php echo esc_url($entry_url); ?>" data-title="<?php echo esc_attr($entry_title); ?>"
            aria-label="<?php esc_attr_e('Share this update', 'ai-awareness-day'); ?>">
            <span class="timeline-entry__share-icon"
                aria-hidden="true"><?php echo aiad_timeline_share_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
        </button>
        <?php if ($link_url && ! $compact): ?>
            <a href="<?php echo esc_url($link_url); ?>" class="timeline-entry__link timeline-entry__link--action"
                data-entry-id="<?php echo esc_attr((string) $entry->ID); ?>"
                aria-label="<?php echo esc_attr($link_label); ?>">
                <span class="timeline-entry__link-icon"
                    aria-hidden="true"><?php echo aiad_timeline_link_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
            </a>
        <?php endif; ?>
        <?php if (! $compact) : ?>
        <a href="<?php echo esc_url($entry_url); ?>"
            class="timeline-entry__link timeline-entry__link--action timeline-entry__view-post"
            data-entry-id="<?php echo esc_attr((string) $entry->ID); ?>"
            aria-label="<?php esc_attr_e('View full post', 'ai-awareness-day'); ?>">
            <span class="timeline-entry__link-icon"
                aria-hidden="true"><?php echo aiad_timeline_view_post_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
        </a>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Whether content embeds one of the site's tools, as the block or as the old shortcode: the tag is the old shortcode's
 * (aiad_speed_quiz, ai_risk_benchmark) and the block is aiad/speed-quiz, aiad/risk-benchmark.
 *
 * @param string $content Post content.
 * @param string $tag     Shortcode tag.
 */
function aiad_content_has_tool(string $content, string $tag): bool
{
    $slug = str_replace('_', '-', (string) preg_replace('/^(aiad_|ai_)/', '', $tag));
    return false !== strpos($content, '[' . $tag) || false !== strpos($content, '<!-- wp:aiad/' . $slug . ' ');
}

/**
 * Whether a timeline entry embeds an interactive shortcode (no full body in feed hero).
 *
 * @param WP_Post $entry Timeline post.
 */
function aiad_timeline_entry_has_interactive_shortcode(WP_Post $entry): bool
{
    foreach ( array( 'aiad_buzzwords', 'aiad_llm_explainer', 'aiad_llm_order_game', 'aiad_speed_quiz', 'aiad_computing_curriculum', 'aiad_misinformation_detector', 'aiad_neu_ai_report', 'aiad_risk_academy', 'ai_risk_benchmark' ) as $tag ) {
        if ( aiad_content_has_tool( $entry->post_content, $tag ) ) {
            return true;
        }
    }
    return false;
}

/**
 * CTA label + URL for interactive timeline hero entries (benchmark, quiz, etc.).
 *
 * @param WP_Post $entry Timeline post.
 * @return array{url: string, label: string}|null
 */
function aiad_timeline_hero_interactive_cta(WP_Post $entry): ?array
{
    if (!aiad_timeline_entry_has_interactive_shortcode($entry)) {
        return null;
    }

    $url = get_permalink($entry) ?: '';
    if ($url === '') {
        return null;
    }

    $label = __('Open interactive activity →', 'ai-awareness-day');
    $content = (string) $entry->post_content;

    if (aiad_content_has_tool( $content, 'aiad_speed_quiz' )) {
        $label = __('Take the speed quiz →', 'ai-awareness-day');
    } elseif (aiad_content_has_tool( $content, 'aiad_computing_curriculum' )) {
        $label = __('Try the curriculum challenge →', 'ai-awareness-day');
    } elseif (aiad_content_has_tool( $content, 'aiad_misinformation_detector' )) {
        $label = __('Try the misinformation detector →', 'ai-awareness-day');
    } elseif (aiad_content_has_tool( $content, 'aiad_neu_ai_report' )) {
        $label = __('Explore the NEU data →', 'ai-awareness-day');
    } elseif (aiad_content_has_tool( $content, 'aiad_llm_explainer' )) {
        $label = __('Try the 6-step explainer →', 'ai-awareness-day');
    } elseif (aiad_content_has_tool( $content, 'aiad_buzzwords' )) {
        $label = __('Explore the glossary →', 'ai-awareness-day');
    } elseif (aiad_content_has_tool( $content, 'aiad_risk_academy' )) {
        $label = __('Assess your school\'s AI risk →', 'ai-awareness-day');
    } elseif (aiad_content_has_tool( $content, 'ai_risk_benchmark' )) {
        $label = __('Start the free benchmark →', 'ai-awareness-day');
    }

    return array(
        'url'   => $url,
        'label' => $label,
    );
}

/**
 * Teaser HTML for magazine hero (excerpt + CTA instead of full interactive markup).
 *
 * @param WP_Post $entry Timeline post.
 * @return string HTML
 */
function aiad_timeline_hero_teaser_html(WP_Post $entry): string
{
    if (!aiad_timeline_entry_has_interactive_shortcode($entry)) {
        return (string) apply_filters('the_content', (string) get_post_field('post_content', $entry));
    }

    $excerpt = aiad_timeline_entry_excerpt_text($entry);
    if ($excerpt === '') {
        return '';
    }

    return '<p>' . esc_html($excerpt) . '</p>';
}

/**
 * Strip shortcodes/tags and collapse whitespace for timeline card excerpts.
 *
 * @param string $text Raw excerpt or content fragment.
 */
function aiad_timeline_normalize_excerpt_text(string $text): string
{
    $text = strip_shortcodes($text);
    $text = wp_strip_all_tags($text);
    $text = preg_replace('/\s+/u', ' ', trim($text));

    return is_string($text) ? $text : '';
}

/**
 * Plain-language blurb when a timeline entry body is an interactive shortcode only.
 *
 * @param WP_Post $entry Timeline post.
 */
function aiad_timeline_interactive_excerpt_fallback(WP_Post $entry): string
{
    $content = (string) get_post_field('post_content', $entry);

    if (aiad_content_has_tool( $content, 'ai_risk_benchmark' )) {
        if (function_exists('aiad_risk_benchmark_get_excerpt')) {
            return aiad_risk_benchmark_get_excerpt();
        }
        return __(
            'Free audit for teachers, students, parents and school leaders. Measure AI adoption, dependency and readiness at your school.',
            'ai-awareness-day'
        );
    }
    if (aiad_content_has_tool( $content, 'aiad_risk_academy' )) {
        return __(
            'Structured CPD to help school leaders assess and reduce AI-related risk across your community.',
            'ai-awareness-day'
        );
    }
    if (aiad_content_has_tool( $content, 'aiad_speed_quiz' )) {
        return __('Quick interactive quiz — test how well you spot AI facts from fiction.', 'ai-awareness-day');
    }
    if (aiad_content_has_tool( $content, 'aiad_computing_curriculum' )) {
        return __('Interactive challenge linking AI concepts to the computing curriculum.', 'ai-awareness-day');
    }
    if (aiad_content_has_tool( $content, 'aiad_misinformation_detector' )) {
        return __('Practice spotting misleading AI-generated claims and health misinformation.', 'ai-awareness-day');
    }
    if (aiad_content_has_tool( $content, 'aiad_neu_ai_report' )) {
        return __('Explore NEU survey data on how teachers are using AI in schools.', 'ai-awareness-day');
    }
    if (aiad_content_has_tool( $content, 'aiad_llm_explainer' ) || aiad_content_has_tool( $content, 'aiad_llm_order_game' )) {
        return __('Step-by-step explainer — see how large language models generate text.', 'ai-awareness-day');
    }
    if (aiad_content_has_tool( $content, 'aiad_buzzwords' )) {
        return __('Plain-English glossary of common AI terms for staff, students and parents.', 'ai-awareness-day');
    }

    return __('Open the interactive activity on the full update page.', 'ai-awareness-day');
}

/**
 * Plain-text excerpt for cards.
 *
 * @param WP_Post $entry Timeline post.
 * @return string
 */
function aiad_timeline_entry_excerpt_text(WP_Post $entry): string
{
    $manual = aiad_timeline_normalize_excerpt_text((string) get_post_field('post_excerpt', $entry));
    if ($manual !== '') {
        return $manual;
    }

    $generated = aiad_timeline_normalize_excerpt_text((string) get_the_excerpt($entry));
    if ($generated !== '') {
        return $generated;
    }

    $content = aiad_timeline_normalize_excerpt_text((string) get_post_field('post_content', $entry));
    if ($content !== '') {
        return wp_trim_words($content, 40, '…');
    }

    if (aiad_timeline_entry_has_interactive_shortcode($entry)) {
        return aiad_timeline_interactive_excerpt_fallback($entry);
    }

    return '';
}

/**
 * Short plain-text blurb for mobile swipe panel (not full post body).
 *
 * @param WP_Post $entry Timeline post.
 * @return string
 */
function aiad_timeline_swipe_excerpt_text(WP_Post $entry): string
{
    $text = aiad_timeline_entry_excerpt_text($entry);
    $text = preg_replace('/\s+/u', ' ', trim($text));

    return wp_trim_words($text, 28, '…');
}

/**
 * Render one mobile swipe slide (portrait: cover top, copy below).
 *
 * @param WP_Post $entry Timeline post.
 * @return string HTML
 */
function aiad_render_timeline_swipe_slide(WP_Post $entry): string
{
    $pinned = (bool) get_post_meta($entry->ID, '_aiad_timeline_pinned', true);
    $icon = get_post_meta($entry->ID, '_aiad_timeline_icon', true) ?: 'announcement';
    $badge = aiad_timeline_featured_badge_label($entry, $pinned, $icon);
    $date_human = human_time_diff(get_post_timestamp($entry), time());
    $date_label = sprintf(__('%s ago', 'ai-awareness-day'), $date_human);
    $date_full = get_the_date('j M Y', $entry);
    $entry_url = get_permalink($entry) ?: '#';
    $link_url = get_post_meta($entry->ID, '_aiad_timeline_link_url', true);
    $link_label = get_post_meta($entry->ID, '_aiad_timeline_link_label', true) ?: __('Learn more', 'ai-awareness-day');
    $cta_url = $link_url ? $link_url : $entry_url;

    ob_start();
    ?>
    <article class="timeline-swipe__slide" data-entry-id="<?php echo esc_attr((string) $entry->ID); ?>"
        aria-roledescription="slide">
        <div class="timeline-swipe__media">
            <?php echo aiad_timeline_entry_cover_visual($entry, 'timeline-swipe', 'hero'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php echo aiad_timeline_swipe_cover_layers_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php
            echo aiad_timeline_swipe_cover_date_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                $date_label,
                get_the_date('c', $entry),
                $date_full
            );
            ?>
            <div class="timeline-swipe__media-overlay">
                <h3 class="timeline-swipe__title"><?php echo esc_html(get_the_title($entry)); ?></h3>
            </div>
            <span class="timeline-swipe__media-hint" aria-hidden="true"><?php esc_html_e('Swipe', 'ai-awareness-day'); ?>
                →</span>
        </div>
        <div class="timeline-swipe__panel">
            <div class="timeline-swipe__panel-header">
                <span
                    class="timeline-entry__badge timeline-entry__badge--<?php echo esc_attr($pinned ? 'pinned' : $icon); ?>"><?php echo esc_html($badge); ?></span>
            </div>
            <?php
            $swipe_excerpt = aiad_timeline_swipe_excerpt_text($entry);
            if ($swipe_excerpt !== '') :
                ?>
            <div class="timeline-swipe__excerpt"><?php echo esc_html($swipe_excerpt); ?></div>
            <?php endif; ?>
            <div class="timeline-swipe__panel-footer">
                <?php echo aiad_timeline_entry_actions_html($entry); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <a href="<?php echo esc_url($cta_url); ?>"
                    class="timeline-swipe__cta btn-action"><?php echo esc_html($link_label); ?><span class="screen-reader-text">: <?php echo esc_html(get_the_title($entry)); ?></span></a>
            </div>
        </div>
    </article>
    <?php
    return ob_get_clean();
}

/**
 * Mobile swipe deck wrapper.
 *
 * @param WP_Post[] $entries Timeline posts.
 * @return string HTML
 */
function aiad_render_timeline_swipe_deck(array $entries): string
{
    if (empty($entries)) {
        return '';
    }

    ob_start();
    ?>
    <div class="timeline-swipe" data-slide-count="<?php echo esc_attr((string) count($entries)); ?>">
        <div class="timeline-swipe__viewport" tabindex="0" role="region"
            aria-label="<?php esc_attr_e('Campaign updates, swipe horizontally', 'ai-awareness-day'); ?>">
            <?php foreach ($entries as $entry): ?>
                <?php echo aiad_render_timeline_swipe_slide($entry); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Magazine supporting row (compact).
 *
 * @param WP_Post $entry Timeline post.
 * @return string HTML
 */
function aiad_render_timeline_magazine_row(WP_Post $entry): string
{
    $pinned = (bool) get_post_meta($entry->ID, '_aiad_timeline_pinned', true);
    $icon = get_post_meta($entry->ID, '_aiad_timeline_icon', true) ?: 'announcement';
    $badge = aiad_timeline_featured_badge_label($entry, $pinned, $icon);
    $cover_mod = aiad_timeline_cover_modifier_class($icon, $pinned);
    $date_human = human_time_diff(get_post_timestamp($entry), time());
    $date_label = sprintf(__('%s ago', 'ai-awareness-day'), $date_human);
    $date_iso = get_the_date('c', $entry);
    $entry_url = get_permalink($entry) ?: '#';

    ob_start();
    ?>
    <li class="timeline-magazine__card">
        <article class="timeline-magazine__card-inner">
            <div class="timeline-magazine__card-media">
                <a href="<?php echo esc_url($entry_url); ?>"
                    class="timeline-magazine__card-media-link timeline-magazine__card-media-link--chamfer <?php echo esc_attr($cover_mod); ?>"
                    tabindex="-1" aria-hidden="true">
                    <?php echo aiad_timeline_entry_cover_visual($entry, 'timeline-magazine', 'thumb'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <span class="timeline-magazine__cover-scrim timeline-magazine__cover-scrim--top"
                        aria-hidden="true"></span>
                </a>
                <?php echo aiad_timeline_magazine_cover_meta_html($badge, $icon, $pinned, $date_label, $date_iso); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
            <div class="timeline-magazine__card-body">
                <?php // h2: these cards sit straight under the archive's h1 (aiad_render_timeline_archive_feed()). ?>
                <h2 class="timeline-magazine__card-title">
                    <a href="<?php echo esc_url($entry_url); ?>"><?php echo esc_html(get_the_title($entry)); ?></a>
                </h2>
                <?php
                $card_excerpt = aiad_timeline_entry_excerpt_text($entry);
                if ($card_excerpt !== '') :
                    ?>
                <p class="timeline-magazine__card-excerpt"><?php echo esc_html($card_excerpt); ?></p>
                <?php endif; ?>
                <?php echo aiad_timeline_entry_actions_html($entry); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
        </article>
    </li>
    <?php
    return ob_get_clean();
}

/**
 * Desktop newsroom: the lead story beside a dated list of the next few.
 *
 * A hybrid of the old magazine and the first newsroom. From the magazine it
 * keeps the updates' real photos (59 of 97 live entries have one) and quick
 * engagement on every item, not only the lead: one-tap like and share on each
 * row. From the newsroom it keeps the scannable list and the lead's few lines
 * in place of the whole article. What it drops is the generated gradient cover:
 * an update without a photo shows its type's icon in a small tile rather than
 * a large fake image.
 *
 * Phones keep the swipe deck. The same entries feed both, and the AJAX filter
 * re-renders both through aiad_render_timeline_feed_layouts(). Like and share
 * are handled by the feed-level click listener in assets/js/timeline.js.
 *
 * @param WP_Post[] $entries Timeline posts, lead first (pinned entries lead).
 * @return string HTML
 */
function aiad_render_timeline_newsroom(array $entries): string
{
    if (empty($entries)) {
        return '';
    }

    $lead = $entries[0];
    $rest = array_slice($entries, 1, aiad_timeline_magazine_sub_count());

    $when = static function (WP_Post $entry): string {
        return sprintf(
            '<time class="timeline-newsroom__when" datetime="%1$s" title="%2$s">%3$s</time>',
            esc_attr(get_the_date('c', $entry)),
            esc_attr(get_the_date('j M Y', $entry)),
            /* translators: %s: human time difference, e.g. "3 months" */
            esc_html(sprintf(__('%s ago', 'ai-awareness-day'), human_time_diff(get_post_timestamp($entry), time())))
        );
    };
    $badge = static function (WP_Post $entry): string {
        $pinned = (bool) get_post_meta($entry->ID, '_aiad_timeline_pinned', true);
        $icon   = get_post_meta($entry->ID, '_aiad_timeline_icon', true) ?: 'announcement';
        return aiad_timeline_featured_badge_label($entry, $pinned, $icon);
    };

    // The entry's real picture: its YouTube thumbnail for a video post, else its
    // cover photo. An empty string means it has none, and no fake one is made up.
    $photo = static function (WP_Post $entry, string $size, string $class): string {
        $video_id = function_exists('aiad_youtube_video_id')
            ? aiad_youtube_video_id((string) get_post_meta($entry->ID, '_aiad_timeline_video_url', true))
            : '';
        if ($video_id) {
            return sprintf('<img class="%s" src="%s" alt="" loading="lazy" />', esc_attr($class), esc_url('https://img.youtube.com/vi/' . $video_id . '/hqdefault.jpg'));
        }
        $cover = aiad_timeline_entry_cover_image_data($entry, $size);
        if (empty($cover['url'])) {
            return '';
        }
        $style = function_exists('aiad_entry_figure_img_style_attr')
            ? aiad_entry_figure_img_style_attr((int) ($cover['focal_post_id'] ?? $entry->ID), (string) $cover['fit'], 'feed')
            : '';
        $fit = 'contain' === $cover['fit'] ? ' ' . $class . '--contain' : '';
        return sprintf('<img class="%s%s" src="%s" alt="" loading="lazy"%s />', esc_attr($class), esc_attr($fit), esc_url($cover['url']), $style);
    };

    $lead_url   = get_permalink($lead) ?: '';
    $lead_cta   = aiad_timeline_hero_interactive_cta($lead);
    $lead_text  = wp_trim_words(preg_replace('/\s+/u', ' ', trim(aiad_timeline_entry_excerpt_text($lead))), 32, '…');
    $lead_photo = $photo($lead, 'hero', 'timeline-newsroom__lead-img');
    // The lead always gets a picture: its photo, or else the same cover art the
    // phone deck shows for it. Only the smaller list rows fall back to an icon.
    $lead_media = $lead_photo ?: aiad_timeline_entry_cover_visual($lead, 'timeline-newsroom', 'hero');

    ob_start();
    ?>
    <div class="timeline-newsroom">
        <article class="timeline-newsroom__lead timeline-newsroom__lead--photo" data-entry-id="<?php echo esc_attr((string) $lead->ID); ?>">
            <?php
            /* The headline sits on the picture over a dark gradient, as on the phone
               card. The title link is the only link: its ::after stretches over the
               whole picture, so the image is still one click target. */
            ?>
            <div class="timeline-newsroom__lead-media">
                <?php echo $lead_media; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by its builders. ?>
                <div class="timeline-newsroom__lead-overlay">
                    <p class="timeline-newsroom__meta">
                        <span class="timeline-newsroom__badge"><?php echo esc_html($badge($lead)); ?></span>
                        <?php echo $when($lead); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure. ?>
                    </p>
                    <h3 class="timeline-newsroom__lead-title">
                        <?php if ($lead_url) : ?><a href="<?php echo esc_url($lead_url); ?>"><?php endif; ?>
                        <?php echo esc_html(get_the_title($lead)); ?>
                        <?php if ($lead_url) : ?></a><?php endif; ?>
                    </h3>
                </div>
            </div>
            <?php if ($lead_text !== '') : ?>
                <p class="timeline-newsroom__lead-text"><?php echo esc_html($lead_text); ?></p>
            <?php endif; ?>
            <div class="timeline-newsroom__lead-foot">
                <?php if ($lead_cta) : ?>
                    <a class="timeline-newsroom__read" href="<?php echo esc_url($lead_cta['url']); ?>"><?php echo esc_html($lead_cta['label']); ?></a>
                <?php elseif ($lead_url) : ?>
                    <a class="timeline-newsroom__read" href="<?php echo esc_url($lead_url); ?>"><?php esc_html_e('Read the full update', 'ai-awareness-day'); ?> <span aria-hidden="true">&rarr;</span></a>
                <?php endif; ?>
                <?php echo aiad_timeline_entry_actions_html($lead); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
        </article>
        <div class="timeline-newsroom__side">
        <?php if (!empty($rest)) : ?>
            <ol class="timeline-newsroom__list">
                <?php foreach ($rest as $entry) :
                    $url   = get_permalink($entry) ?: '#';
                    $thumb = $photo($entry, 'thumb', 'timeline-newsroom__thumb-img');
                    $icon  = get_post_meta($entry->ID, '_aiad_timeline_icon', true) ?: 'announcement';
                    ?>
                    <li class="timeline-newsroom__item" data-entry-id="<?php echo esc_attr((string) $entry->ID); ?>">
                        <a class="timeline-newsroom__thumb<?php echo $thumb ? '' : ' timeline-newsroom__thumb--icon'; ?>" href="<?php echo esc_url($url); ?>" tabindex="-1" aria-hidden="true">
                            <?php
                            echo $thumb // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure.
                                ?: aiad_timeline_icon_svg($icon); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG.
                            ?>
                        </a>
                        <div class="timeline-newsroom__item-body">
                            <p class="timeline-newsroom__item-meta">
                                <span class="timeline-newsroom__badge"><?php echo esc_html($badge($entry)); ?></span>
                                <?php echo $when($entry); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </p>
                            <a class="timeline-newsroom__item-title" href="<?php echo esc_url($url); ?>"><?php echo esc_html(get_the_title($entry)); ?></a>
                            <?php echo aiad_timeline_entry_actions_html($entry, true); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
            <?php
            // "View all" closes the list it continues, in the right-hand column. The
            // section's own link (section-timeline.php) is hidden on desktop while
            // this one is shown, and stays for the phone deck.
            $archive_url = get_post_type_archive_link('timeline') ?: home_url('/timeline/');
            ?>
            <a class="timeline-newsroom__all" href="<?php echo esc_url($archive_url); ?>"><?php esc_html_e('View all updates', 'ai-awareness-day'); ?> <span aria-hidden="true">&rarr;</span></a>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * /timeline/ archive — grid of magazine-style rows (all breakpoints).
 *
 * @param WP_Post[] $entries Timeline posts.
 * @return string HTML
 */
function aiad_render_timeline_archive_feed(array $entries): string
{
    if (empty($entries)) {
        return '<div class="timeline-feed__body timeline-feed__body--archive"><p class="timeline-feed__empty">'
            . esc_html__('No entries found.', 'ai-awareness-day')
            . '</p></div>';
    }

    ob_start();
    ?>
    <div class="timeline-feed__body timeline-feed__body--archive">
        <ul class="timeline-archive__list">
            <?php foreach ($entries as $entry): ?>
                <?php echo aiad_render_timeline_magazine_row($entry); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Mobile swipe + desktop magazine wrappers.
 *
 * @param WP_Post[] $entries Timeline posts.
 * @return string HTML
 */
function aiad_render_timeline_feed_layouts(array $entries): string
{
    if (empty($entries)) {
        return '<div class="timeline-feed__body"><p class="timeline-feed__empty">' . esc_html__('No entries found.', 'ai-awareness-day') . '</p></div>';
    }

    ob_start();
    ?>
    <div class="timeline-feed__body">
        <div class="timeline-feed__mobile">
            <?php echo aiad_render_timeline_swipe_deck($entries); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <div class="timeline-feed__desktop">
            <?php echo aiad_render_timeline_newsroom($entries); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
