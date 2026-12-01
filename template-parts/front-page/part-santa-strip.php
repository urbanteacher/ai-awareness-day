<?php
/**
 * Homepage Find Santa strip, straight after the hero (template-parts/front-page/section-hero.php), in the Santa card's
 * Christmas look: ink, a red glow, coloured lights, snow, the hat tile and holly. It links to the AI Literacy Periodic
 * Table, where the day's riddle is. Shown from 1 to 25 December (UK time) of the riddles' year, from the same data as
 * the table's Santa card (aiad-core modules/literacy-table/santa.php), so nobody has to take it down after Christmas.
 * Editors, and local or staging copies, can see it any day with ?santa-day=N.
 *
 * @package AI_Awareness_Day
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}
if ( ! function_exists( 'aiad_literacy_santa' ) || ! function_exists( 'aiad_literacy_table_url' ) ) {
	return;
}

$aiad_santa = aiad_literacy_santa();
if ( ! $aiad_santa ) {
	return;
}

$aiad_now   = new DateTimeImmutable( 'now', new DateTimeZone( 'Europe/London' ) );
$aiad_day   = ( (int) $aiad_now->format( 'Y' ) === $aiad_santa['year'] && '12' === $aiad_now->format( 'm' ) ) ? (int) $aiad_now->format( 'j' ) : 0;
$aiad_ask   = isset( $_GET['santa-day'] ) ? absint( wp_unslash( $_GET['santa-day'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( $aiad_ask && function_exists( 'aiad_literacy_santa_preview' ) && aiad_literacy_santa_preview() ) {
	$aiad_day = min( 25, $aiad_ask );
}
if ( $aiad_day < 1 || $aiad_day > 25 ) {
	return;
}

$aiad_lights = array( '#D7263D', '#F2C14E', '#63DF93', '#00BEDD', '#FA83EB' );
?>
<section class="santa-strip" aria-labelledby="santa-strip-title">
	<div class="santa-strip__lights" aria-hidden="true">
		<?php for ( $aiad_i = 0; $aiad_i < 14; $aiad_i++ ) : ?>
			<i style="background:<?php echo esc_attr( $aiad_lights[ $aiad_i % 5 ] ); ?>"></i>
		<?php endfor; ?>
	</div>
	<div class="container santa-strip__inner">
		<div class="santa-strip__tile" aria-hidden="true">
			<b>?</b>
			<svg class="santa-strip__hat" viewBox="0 0 60 44"><path d="M6 34C10 14 26 2 44 6c6 2 9 8 9 14-8-5-16-3-22 3z" fill="#E4002B"/><rect x="2" y="30" width="44" height="11" fill="#fff"/><circle cx="53" cy="22" r="6" fill="#fff"/></svg>
		</div>
		<div class="santa-strip__text">
			<p class="santa-strip__eyebrow">
				<?php
				/* translators: %d: day of December, 1 to 25 */
				printf( esc_html__( 'Find Santa · Day %d of 25', 'ai-awareness-day' ), (int) $aiad_day );
				?>
			</p>
			<h2 class="santa-strip__title" id="santa-strip-title"><?php esc_html_e( 'Where is Santa hiding today?', 'ai-awareness-day' ); ?></h2>
			<p class="santa-strip__desc"><?php esc_html_e( 'A new riddle every day on the AI Literacy Periodic Table. Read it, open a word’s card and ask “Is Santa here?” A five-minute festive starter for any class.', 'ai-awareness-day' ); ?></p>
		</div>
		<a class="santa-strip__cta" href="<?php echo esc_url( aiad_literacy_table_url() ); ?>"><?php esc_html_e( 'Play today’s riddle', 'ai-awareness-day' ); ?></a>
		<svg class="santa-strip__holly" viewBox="0 0 90 60" aria-hidden="true"><path d="M45 34C34 20 18 22 6 14c4 10 0 16 6 22-6 2-8 6-6 10 12-6 26 0 39-12z" fill="#2F7D4F"/><path d="M45 34C56 20 72 22 84 14c-4 10 0 16-6 22 6 2 8 6 6 10-12-6-26 0-39-12z" fill="#1F6A40"/><circle cx="40" cy="38" r="6" fill="#D7263D"/><circle cx="51" cy="37" r="6" fill="#E4314A"/><circle cx="45.5" cy="46" r="6" fill="#C21D33"/></svg>
	</div>
</section>
