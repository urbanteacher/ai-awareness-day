<?php
/**
 * Debate cards: a section after the compound combinations on the AI Literacy Periodic Table's page.
 *
 * The cards are in data/literacy-table/debates.json, each one a compound with a one-line description, its row in the
 * key table, and three points on each side of the compound's own debate question (from compounds.json). The points
 * stay closed (a details element) until the teacher opens them, so the class argues first. "Show to class" opens the
 * compound on the class board, where Debate it and Both sides show the same question and points
 * (assets/js/literacy-table.js; the points reach it as "debates" in the table's data).
 *
 * @package AIAD_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The debate cards, each joined to its compound, or an empty array if the file is missing or none of its compounds
 * is on the table.
 *
 * @return array{sticker: string, title: string, lead: string, key: array<int, string>, cards: array<int, array{compound: array<string, mixed>, short: string, false: string, harm: string, yes: array<int, string>, no: array<int, string>}>}|array{}
 */
function aiad_literacy_debates(): array {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	$data  = aiad_literacy_data( 'debates' );
	$by_id = array_column( aiad_literacy_compounds(), null, 'id' );
	$cards = array();
	$clean = static fn( $list ): array => array_values( array_filter( array_map( 'strval', (array) $list ), static fn( string $s ): bool => '' !== trim( $s ) ) );
	foreach ( (array) ( $data['cards'] ?? array() ) as $card ) {
		$id = (string) ( $card['compound'] ?? '' );
		// A card for a compound that isn't on the table (renamed or removed) is left out.
		if ( ! isset( $by_id[ $id ] ) ) {
			continue;
		}
		$cards[] = array(
			'compound' => $by_id[ $id ],
			'short'    => (string) ( $card['short'] ?? '' ),
			'false'    => (string) ( $card['false'] ?? '' ),
			'harm'     => (string) ( $card['harm'] ?? '' ),
			'yes'      => $clean( $card['yes'] ?? array() ),
			'no'       => $clean( $card['no'] ?? array() ),
		);
	}
	$out = $cards ? array(
		'sticker' => (string) ( $data['sticker'] ?? '' ),
		'title'   => (string) ( $data['title'] ?? '' ),
		'lead'    => (string) ( $data['lead'] ?? '' ),
		'key'     => array_map( 'strval', (array) ( $data['key'] ?? array() ) ),
		'cards'   => $cards,
	) : array();
	return $out;
}

/**
 * Both sides for the class board: compound id => [ yes points, no points ].
 *
 * @return array<string, array{0: array<int, string>, 1: array<int, string>}>
 */
function aiad_literacy_debate_sides(): array {
	$sides = array();
	foreach ( aiad_literacy_debates()['cards'] ?? array() as $card ) {
		if ( $card['yes'] || $card['no'] ) {
			$sides[ $card['compound']['id'] ] = array( $card['yes'], $card['no'] );
		}
	}
	return $sides;
}

/**
 * The Debate cards section.
 *
 * @param array<string, array<string, mixed>> $by_sym The table's elements by symbol.
 * @param array<string, string>               $levels Level key => label.
 */
function aiad_render_literacy_debates( array $by_sym, array $levels ): string {
	$debates = aiad_literacy_debates();
	if ( ! $debates ) {
		return '';
	}
	$key = $debates['key'];
	ob_start();
	?>
	<section class="alpt-debates" aria-labelledby="alpt-debates-title" id="alpt-debates">
		<?php if ( '' !== $debates['sticker'] ) : ?>
			<p class="alpt-sticker"><?php echo esc_html( $debates['sticker'] ); ?></p>
		<?php endif; ?>
		<h2 id="alpt-debates-title" class="alpt-debates__title"><?php echo esc_html( $debates['title'] ); ?></h2>
		<?php if ( '' !== $debates['lead'] ) : ?>
			<p class="alpt-debates__lead"><?php echo esc_html( $debates['lead'] ); ?></p>
		<?php endif; ?>
		<?php if ( 2 === count( $key ) ) : ?>
			<div class="alpt-debates__key-wrap">
				<table class="alpt-debates__key">
					<thead>
						<tr><td></td><th scope="col"><?php echo esc_html( $key[0] ); ?></th><th scope="col"><?php echo esc_html( $key[1] ); ?></th></tr>
					</thead>
					<tbody>
						<?php foreach ( $debates['cards'] as $card ) : ?>
							<tr>
								<th scope="row"><?php echo esc_html( $card['compound']['name'] ); ?></th>
								<td<?php echo 0 === stripos( $card['false'], 'yes' ) ? ' class="is-yes"' : ''; ?>><?php echo esc_html( $card['false'] ); ?></td>
								<td<?php echo 0 === stripos( $card['harm'], 'yes' ) ? ' class="is-yes"' : ''; ?>><?php echo esc_html( $card['harm'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
		<ul class="alpt-debates__grid">
			<?php foreach ( $debates['cards'] as $card ) : ?>
				<?php $c = $card['compound']; ?>
				<li class="alpt-debate alpt-debate--<?php echo esc_attr( $c['strand'] ); ?><?php echo $c['volatile'] ? ' alpt-debate--volatile' : ''; ?>">
					<div class="alpt-compound__tags">
						<span class="alpt-badge alpt-badge--<?php echo $c['volatile'] ? 'volatile' : 'stable'; ?>"><?php echo $c['volatile'] ? esc_html__( 'Volatile', 'aiad-core' ) : esc_html__( 'Stable', 'aiad-core' ); ?></span>
						<span class="alpt-compound__level alpt-level--<?php echo esc_attr( $c['level'] ); ?>"><span class="alpt-level-mark" aria-hidden="true"></span><?php echo esc_html( $levels[ $c['level'] ] ?? '' ); ?></span>
					</div>
					<h3 class="alpt-debate__name"><?php echo esc_html( $c['name'] ); ?></h3>
					<?php if ( '' !== $card['short'] ) : ?>
						<p class="alpt-debate__short"><?php echo esc_html( $card['short'] ); ?></p>
					<?php endif; ?>
					<p class="alpt-compound__made"><?php esc_html_e( 'Made from', 'aiad-core' ); ?></p>
					<ul class="alpt-compound__formula">
						<?php foreach ( $c['syms'] as $i => $sym ) : ?>
							<?php if ( $i > 0 ) : ?><li class="alpt-compound__plus" aria-hidden="true">+</li><?php endif; ?>
							<li class="alpt-compound__el alpt-fam--<?php echo esc_attr( $by_sym[ $sym ]['family'] ?? '' ); ?>">
								<span class="alpt-compound__el-sym"><?php echo esc_html( $sym ); ?></span>
								<span class="alpt-compound__el-name"><?php echo esc_html( $by_sym[ $sym ]['name'] ?? '' ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
					<div class="alpt-debate__box">
						<p class="alpt-debate__label"><?php esc_html_e( 'Debate it', 'aiad-core' ); ?></p>
						<p class="alpt-debate__q"><?php echo esc_html( $c['debate'] ); ?></p>
						<?php $sides_id = 'alpt-debate-sides-' . $c['id']; ?>
						<div class="alpt-debate__actions">
							<?php if ( $card['yes'] || $card['no'] ) : ?>
								<button type="button" class="alpt-btn alpt-debate__toggle" data-alpt-debate-sides aria-expanded="false" aria-controls="<?php echo esc_attr( $sides_id ); ?>" hidden><?php esc_html_e( 'Both sides', 'aiad-core' ); ?></button>
							<?php endif; ?>
							<button type="button" class="alpt-btn alpt-board-btn alpt-debate__board" data-alpt-board-debate="<?php echo esc_attr( $c['id'] ); ?>" hidden><span class="alpt-board-btn__icon" aria-hidden="true"></span><?php esc_html_e( 'Show to class', 'aiad-core' ); ?></button>
						</div>
						<?php if ( $card['yes'] || $card['no'] ) : ?>
							<?php // Open without JavaScript; the script closes it behind Both sides. ?>
							<div class="alpt-debate__sides" id="<?php echo esc_attr( $sides_id ); ?>">
								<?php foreach ( array( 'yes' => __( 'Yes, because…', 'aiad-core' ), 'no' => __( 'No, because…', 'aiad-core' ) ) as $side => $label ) : ?>
									<?php if ( $card[ $side ] ) : ?>
										<div class="alpt-debate__side">
											<p class="alpt-debate__label"><?php echo esc_html( $label ); ?></p>
											<ul>
												<?php foreach ( $card[ $side ] as $point ) : ?>
													<li><?php echo esc_html( $point ); ?></li>
												<?php endforeach; ?>
											</ul>
										</div>
									<?php endif; ?>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
	return (string) ob_get_clean();
}
