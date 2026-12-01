<?php
/**
 * Daily games on the AI Literacy Periodic Table's page: Compoundle, Match it and Mystery word, in place of the compound
 * challenge (whose markup and script stay on the page, hidden, so they can come back).
 *
 * The section lists the three games. Playing one opens the games bar, docked at the bottom like the challenge bar was,
 * and the table itself is the board: tapping a tile picks it. assets/js/literacy-table-games/daily.js chooses each day's puzzles
 * from the table's own data (the same for everyone, by the UK date), keeps progress and streaks in the browser, and
 * never uses a safeguarding word. Mocks: assets/previews/table-games (games-bar, daily-games). Find Santa, the December game, is beside this file (santa.php).
 *
 * @package AIAD_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A short strip near the top of the table's page (after the word of the week, or Find Santa in December) that opens
 * today's first unfinished game, so the games aren't only found far down the page. Hidden until daily.js runs.
 */
function aiad_render_literacy_games_link(): string {
	// Hidden through December, while Find Santa has the top of the page: it appears from 1 January 2027 (UK date).
	if ( wp_date( 'Y-m-d', null, new DateTimeZone( 'Europe/London' ) ) < '2027-01-01' ) {
		return '';
	}
	ob_start();
	?>
<div class="alpt-gamelink" data-alpt-gamelink hidden>
	<div class="alpt-gamelink__text">
		<p class="alpt-gamelink__label"><?php esc_html_e( 'Daily games · new every day', 'aiad-core' ); ?></p>
		<p class="alpt-gamelink__names"><?php esc_html_e( 'Compoundle, Match it and Mystery word', 'aiad-core' ); ?></p>
		<div class="alpt-gamelink__status" data-alpt-gamelink-status></div>
	</div>
	<button type="button" class="alpt-btn alpt-btn--ink" data-alpt-gamelink-play><?php esc_html_e( 'Play today’s games', 'aiad-core' ); ?></button>
</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * The daily games section, the games bar and the rules sheet.
 */
function aiad_render_literacy_games(): string {
	wp_enqueue_script( 'aiad-literacy-games' );
	$games = array(
		'dle'     => array( __( 'Compoundle', 'aiad-core' ), __( 'Find today’s compound in six tries. The table shows what you’ve learned.', 'aiad-core' ), __( '2–4 min', 'aiad-core' ) ),
		'match'   => array( __( 'Match it', 'aiad-core' ), __( 'Ten definitions. Pick the card each one describes, against the clock.', 'aiad-core' ), __( '1–2 min', 'aiad-core' ) ),
		'mystery' => array( __( 'Mystery word', 'aiad-core' ), __( 'One hidden word. Every wrong guess gives you another clue.', 'aiad-core' ), __( '1–3 min', 'aiad-core' ) ),
	);
	$config = array(
		'share' => aiad_literacy_table_url() . '#alpt-games',
		// The first puzzle: days since this date (UK) number them, #1 on 1 December 2026.
		'epoch' => '2026-12-01',
	);
	ob_start();
	?>
	<section class="alpt-games" id="alpt-games" aria-labelledby="alpt-games-title" data-alpt-games hidden>
		<p class="alpt-sticker"><?php esc_html_e( 'Daily games · new every day', 'aiad-core' ); ?></p>
		<h2 id="alpt-games-title" class="alpt-games__title"><?php esc_html_e( 'Play the table', 'aiad-core' ); ?></h2>
		<p class="alpt-games__lead"><?php esc_html_e( 'Short daily puzzles that use the table as the board. Everyone gets the same puzzles each day, so a class can compare results.', 'aiad-core' ); ?></p>
		<ul class="alpt-games__list">
			<?php foreach ( $games as $key => $g ) : ?>
				<li class="alpt-games__card alpt-games__card--<?php echo esc_attr( $key ); ?>">
					<p class="alpt-games__time"><?php echo esc_html( $g[2] ); ?></p>
					<h3 class="alpt-games__name"><?php echo esc_html( $g[0] ); ?></h3>
					<p class="alpt-games__about"><?php echo esc_html( $g[1] ); ?></p>
					<div class="alpt-games__status" data-alpt-game-status="<?php echo esc_attr( $key ); ?>"></div>
					<button type="button" class="alpt-btn alpt-btn--ink" data-alpt-game-play="<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Play', 'aiad-core' ); ?></button>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>

	<section class="alpt-gbar" data-alpt-gbar aria-label="<?php esc_attr_e( 'Daily games', 'aiad-core' ); ?>" hidden>
		<button class="alpt-gbar__grab" type="button" aria-expanded="true" aria-label="<?php esc_attr_e( 'Fold or open the games bar', 'aiad-core' ); ?>" data-alpt-g-grab></button>
		<div class="alpt-gbar__inner">
			<div class="alpt-gbar__tabs" role="tablist" aria-label="<?php esc_attr_e( 'Games', 'aiad-core' ); ?>">
				<?php foreach ( $games as $key => $g ) : ?>
					<button type="button" role="tab" aria-selected="false" data-alpt-g-tab="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $g[0] ); ?><span class="alpt-gbar__state" data-alpt-g-state="<?php echo esc_attr( $key ); ?>"></span></button>
				<?php endforeach; ?>
			</div>
			<div class="alpt-gbar__clock" data-alpt-g-clock hidden><i></i></div>
			<div class="alpt-gbar__play" data-alpt-g-play>
				<div class="alpt-gbar__clue" data-alpt-g-clue></div>
				<div class="alpt-gbar__rows" data-alpt-g-rows></div>
				<div class="alpt-gbar__pick">
					<ol class="alpt-gbar__slots" data-alpt-g-slots aria-label="<?php esc_attr_e( 'Your guess', 'aiad-core' ); ?>"></ol>
					<button type="button" class="alpt-gbar__go" data-alpt-g-go disabled></button>
				</div>
				<div class="alpt-gbar__foot"><span class="alpt-gbar__tries" data-alpt-g-tries></span><span class="alpt-gbar__msg" aria-live="polite" data-alpt-g-msg></span></div>
			</div>
			<div class="alpt-gbar__result" data-alpt-g-result hidden></div>
			<div class="alpt-gbar__links">
				<span data-alpt-g-sub></span>
				<button type="button" data-alpt-g-hint><?php esc_html_e( 'Hint', 'aiad-core' ); ?></button>
				<button type="button" data-alpt-g-rules><?php esc_html_e( 'Rules', 'aiad-core' ); ?></button>
				<button type="button" data-alpt-g-close><?php esc_html_e( 'Close', 'aiad-core' ); ?></button>
			</div>
		</div>
	</section>

	<div class="alpt-grules" data-alpt-grules hidden>
		<div class="alpt-grules__card" role="dialog" aria-modal="true" aria-labelledby="alpt-grules-title" data-alpt-grules-card tabindex="-1"></div>
	</div>
	<script type="application/json" data-alpt-games-data><?php echo wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
	<?php
	return (string) ob_get_clean();
}
