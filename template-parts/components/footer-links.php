<?php
/**
 * The footer's download and resource links (newsletter, press release, asset pack, implementation guide): the
 * footer template part's footer links block (blocks/footer-links) prints them. The addresses are set on Settings → AI Awareness Day
 * and on their pages; a link without one stays hidden until it has one.
 *
 * @package AI_Awareness_Day
 */
if ( ! defined( 'ABSPATH' ) ) {
    return;
}
?>
        <?php
        $defaults      = aiad_get_customizer_defaults();
        $press_url = function_exists( 'aiad_get_press_release_public_url' ) ? aiad_get_press_release_public_url() : '';
        $resource_links = array(
            __( 'Newsletter', 'ai-awareness-day' )           => aiad_site_value( 'newsletter_url', 'https://aiawarenessday.beehiiv.com/p/november-2026' ),
            __( 'Press Release', 'ai-awareness-day' )        => $press_url,
            __( 'Asset Pack', 'ai-awareness-day' )           => function_exists( 'aiad_get_assets_pack_public_url' ) ? aiad_get_assets_pack_public_url() : aiad_site_value( 'asset_pack_url', '' ),
            __( 'Implementation Guide', 'ai-awareness-day' ) => aiad_site_value( 'implementation_guide_url', '' ),
        );
        // One link into the guides: the toolkit page (plugins/aiad-core/modules/seo/guides.php) leads to the AI literacy
        // guide and the topic guides (curriculum, teachers, SLT, parents), so the footer stays short.
        $toolkit_page = get_page_by_path( 'ai-toolkit-for-schools' );
        if ( $toolkit_page && 'publish' === $toolkit_page->post_status ) {
            $resource_links[ __( 'AI Awareness Day Toolkit for Schools', 'ai-awareness-day' ) ] = get_permalink( $toolkit_page );
        } ?>
        <nav class="footer-links" aria-label="<?php esc_attr_e( 'Downloads and resources', 'ai-awareness-day' ); ?>">
            <?php
            // Pages on this site open in the same tab; downloads and other sites (the newsletter) in a new one.
            $site_host   = wp_parse_url( home_url(), PHP_URL_HOST );
            $current_url = untrailingslashit( home_url( add_query_arg( array() ) ) );
            foreach ( array_filter( $resource_links ) as $label => $url ) :
                $is_page = wp_parse_url( $url, PHP_URL_HOST ) === $site_host && ! preg_match( '/\.(pdf|zip|docx?|pptx?)$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) );
                ?>
                    <a href="<?php echo esc_url( $url ); ?>"<?php echo $is_page ? '' : ' target="_blank" rel="noopener noreferrer"'; ?><?php echo $is_page && untrailingslashit( $url ) === $current_url ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
            <?php endforeach; ?>
        </nav>
