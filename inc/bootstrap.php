<?php
/**
 * AI Awareness Day Theme Functions: the theme's real functions.php, which functions.php loads once WordPress and PHP
 * are new enough (inc/requirements.php).
 *
 * @package AI_Awareness_Day
 * @version 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'AIAD_VERSION', '1.7.0' );

if ( ! defined( 'AIAD_DIR' ) ) {
    define( 'AIAD_DIR', dirname( __DIR__ ) );
}
if ( ! defined( 'AIAD_URI' ) ) {
    define( 'AIAD_URI', get_template_directory_uri() );
}

$aiad_dir = AIAD_DIR;

/**
 * Load a module that moved to the aiad-core plugin, from the plugin's copy in this theme, unless the active plugin
 * already provides it. Keeps the theme working with or without the plugin.
 */
function aiad_require_core_module( string $module ): void {
	if ( function_exists( 'aiad_core_provides' ) && aiad_core_provides( $module ) ) {
		return;
	}
	require_once AIAD_DIR . '/plugins/aiad-core/modules/' . $module . '.php';
}

// Loaded first: modules that ship their own assets build their paths and URLs with it.
aiad_require_core_module( 'paths' );
aiad_require_core_module( 'campaign' );

aiad_require_core_module( 'admin' );

/*
 * Despite the filename this is not admin-only: footer.php calls
 * aiad_get_assets_pack_public_url() to link the Assets Pack, and the init hook
 * that creates the page lives here too. Loaded only under is_admin(), neither
 * existed on the front end, so the footer's function_exists() check failed and
 * the link fell back to an empty Customizer URL and rendered as dead text.
 * Its only other hook is wp_dashboard_setup, which simply never fires here.
 */
require_once $aiad_dir . '/inc/admin-assets-pack.php';

require_once $aiad_dir . '/inc/theme-assets.php';
require_once $aiad_dir . '/inc/setup.php';
require_once $aiad_dir . '/inc/helpers.php';
aiad_require_core_module( 'helpers-data' );
aiad_require_core_module( 'post-types' );
require_once $aiad_dir . '/inc/walkthrough.php';
require_once $aiad_dir . '/inc/migrate-2027-branding.php';
require_once $aiad_dir . '/inc/partner-profiles.php';
require_once $aiad_dir . '/inc/article-oracy.php';
require_once $aiad_dir . '/inc/article-human-bottleneck.php';
require_once $aiad_dir . '/inc/article-november-2026-newsletter.php';
require_once $aiad_dir . '/inc/article-december-2026-newsletter.php';
require_once $aiad_dir . '/inc/article-crazy-week-in-ai.php';
require_once $aiad_dir . '/inc/article-two-out-of-three.php';
require_once $aiad_dir . '/inc/article-milburn-review.php';
require_once $aiad_dir . '/inc/article-ai-policy-compared.php';
require_once $aiad_dir . '/inc/article-literacy-table.php';
require_once $aiad_dir . '/inc/homepage-blocks.php';
require_once $aiad_dir . '/inc/homepage-migration.php';
require_once $aiad_dir . '/inc/homepage-campaign.php';
require_once $aiad_dir . '/inc/homepage-resources.php';
require_once $aiad_dir . '/inc/site-parts.php';
aiad_require_core_module( 'rest-client' );
aiad_require_core_module( 'contact' );
aiad_require_core_module( 'resource-filter' );
aiad_require_core_module( 'certificates' );
require_once $aiad_dir . '/inc/timeline.php';
aiad_require_core_module( 'live-sessions' );
require_once $aiad_dir . '/inc/live-sessions.php';
aiad_require_core_module( 'tracking' );
aiad_require_core_module( 'ai-tools' );
require_once $aiad_dir . '/inc/tools.php';
require_once $aiad_dir . '/inc/courses.php';
aiad_require_core_module( 'seo' );
aiad_require_core_module( 'tools' );
aiad_require_core_module( 'survey' );
require_once $aiad_dir . '/inc/bundled-plugins.php';
aiad_require_core_module( 'benchmark-content' );
aiad_require_core_module( 'certificate-showcase' );
require_once $aiad_dir . '/inc/hub-resource-page.php';
require_once $aiad_dir . '/inc/resource-lesson.php';
require_once $aiad_dir . '/inc/block-markup.php';
require_once $aiad_dir . '/inc/editable-pages.php';
require_once $aiad_dir . '/inc/national-conversation-page.php';
require_once $aiad_dir . '/inc/national-conversation-content.php';
aiad_require_core_module( 'literacy-table' );
require_once $aiad_dir . '/inc/literacy-table-page.php';
aiad_require_core_module( 'literacy-term' );
