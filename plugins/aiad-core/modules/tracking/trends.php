<?php
/**
 * Dashboard widget: Trends, month by month.
 *
 * The other dashboard widgets show all-time totals, which hide a quiet month. This one shows the last six months
 * side by side. Two kinds of figure:
 * - Dated records (sign-ups, benchmark completions, debate schools, survey responses, Jetpack visitors) have real
 *   history, counted from their dates.
 * - Running counters (partner clicks, session joins, downloads, views) have no dates, so a daily snapshot of their
 *   totals is kept from the day this shipped; their months fill in from then.
 *
 * @package AI_Awareness_Day
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AIAD_TRENDS_SNAPSHOTS = 'aiad_trend_snapshots';
const AIAD_TRENDS_MONTHS    = 6;

/**
 * The running counters to snapshot: key => [ label, meta key, post type ].
 *
 * @return array<string, array{0: string, 1: string, 2: string}>
 */
function aiad_trends_counters(): array {
	return array(
		'partner_clicks' => array( __( 'Clicks out to partner resources', 'aiad-core' ), '_aiad_partner_ai_clicks', 'partner' ),
		'session_joins'  => array( __( 'Live session joins', 'aiad-core' ), '_aiad_session_joins', 'live_session' ),
		'downloads'      => array( __( 'Resource downloads', 'aiad-core' ), '_aiad_download_count', 'resource' ),
		'resource_views' => array( __( 'Resource views', 'aiad-core' ), '_aiad_view_count', 'resource' ),
		'article_views'  => array( __( 'Article views (timeline and blog)', 'aiad-core' ), '_aiad_engagement_views', '' ),
		'tool_clicks'    => array( __( 'AI tool visits', 'aiad-core' ), '_aiad_tool_clicks', 'ai_tool' ),
	);
}

/**
 * Today's total for each running counter.
 *
 * @return array<string, int>
 */
function aiad_trends_counter_totals(): array {
	global $wpdb;
	$totals = array();
	foreach ( aiad_trends_counters() as $key => $counter ) {
		$types = '' === $counter[2] ? array( 'timeline', 'post' ) : array( $counter[2] );
		$in    = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$totals[ $key ] = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(CAST(pm.meta_value AS UNSIGNED)),0)
				 FROM {$wpdb->postmeta} pm
				 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 WHERE pm.meta_key = %s AND p.post_type IN ($in) AND p.post_status = 'publish'",
				array_merge( array( $counter[1] ), $types )
			)
		);
	}
	return $totals;
}

/**
 * Store today's counter totals, once a day. Snapshots older than about 13 months are dropped.
 */
function aiad_trends_take_snapshot(): void {
	$snaps = get_option( AIAD_TRENDS_SNAPSHOTS, array() );
	$snaps = is_array( $snaps ) ? $snaps : array();
	$today = wp_date( 'Y-m-d' );
	if ( isset( $snaps[ $today ] ) ) {
		return;
	}
	$snaps[ $today ] = aiad_trends_counter_totals();
	ksort( $snaps );
	$cutoff = wp_date( 'Y-m-d', strtotime( '-400 days' ) );
	foreach ( array_keys( $snaps ) as $day ) {
		if ( $day < $cutoff ) {
			unset( $snaps[ $day ] );
		}
	}
	update_option( AIAD_TRENDS_SNAPSHOTS, $snaps, false );
}
add_action( 'aiad_trends_daily', 'aiad_trends_take_snapshot' );

/**
 * Schedule the daily snapshot.
 */
function aiad_trends_schedule(): void {
	if ( ! wp_next_scheduled( 'aiad_trends_daily' ) ) {
		wp_schedule_event( time() + 300, 'daily', 'aiad_trends_daily' );
	}
}
add_action( 'init', 'aiad_trends_schedule' );

/**
 * The last N months as 'Y-m' keys, oldest first; the last one is the current month.
 *
 * @return string[]
 */
function aiad_trends_month_keys(): array {
	$keys  = array();
	$first = new DateTimeImmutable( wp_date( 'Y-m-01' ), wp_timezone() );
	for ( $i = AIAD_TRENDS_MONTHS - 1; $i >= 0; $i-- ) {
		$keys[] = $first->modify( "-{$i} months" )->format( 'Y-m' );
	}
	return $keys;
}

/**
 * Count rows per month from a dated table or post type.
 *
 * @param string $sql SQL that selects `ym` (YYYY-MM) and `n`, already restricted to the window.
 * @return array<string, int> 'Y-m' => count.
 */
function aiad_trends_monthly_counts( string $sql ): array {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
	$rows = $wpdb->get_results( $sql, ARRAY_A );
	$out  = array();
	foreach ( (array) $rows as $row ) {
		$out[ (string) $row['ym'] ] = (int) $row['n'];
	}
	return $out;
}

/**
 * Whether a database table exists.
 *
 * @param string $table Full table name.
 */
function aiad_trends_table_exists( string $table ): bool {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
}

/**
 * Jetpack's monthly visitors, when Jetpack Stats is connected. Cached for twelve hours.
 *
 * @return array<string, int>|null 'Y-m' => visitors, or null when unavailable.
 */
function aiad_trends_jetpack_visitors(): ?array {
	if ( ! class_exists( '\Automattic\Jetpack\Stats\WPCOM_Stats' ) ) {
		return null;
	}
	$cached = get_transient( 'aiad_trends_jetpack' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$out = array();
	try {
		$stats = new \Automattic\Jetpack\Stats\WPCOM_Stats();
		$data  = $stats->get_visits(
			array(
				'unit'     => 'month',
				'quantity' => AIAD_TRENDS_MONTHS,
				'stat_fields' => 'visitors',
			)
		);
		if ( is_array( $data ) && ! empty( $data['data'] ) && ! empty( $data['fields'] ) ) {
			$period  = array_search( 'period', $data['fields'], true );
			$visitor = array_search( 'visitors', $data['fields'], true );
			if ( false !== $period && false !== $visitor ) {
				foreach ( $data['data'] as $row ) {
					$out[ substr( (string) $row[ $period ], 0, 7 ) ] = (int) $row[ $visitor ];
				}
			}
		}
	} catch ( \Throwable $e ) {
		$out = array();
	}
	if ( ! $out ) {
		set_transient( 'aiad_trends_jetpack', array(), HOUR_IN_SECONDS );
		return null;
	}
	set_transient( 'aiad_trends_jetpack', $out, 12 * HOUR_IN_SECONDS );
	return $out;
}

/**
 * Every row of the widget: label, monthly values (null = not tracked yet), and a note.
 *
 * @return array<int, array{label: string, values: array<string, int|null>, note: string}>
 */
function aiad_trends_rows(): array {
	global $wpdb;
	$months = aiad_trends_month_keys();
	$start  = $months[0] . '-01 00:00:00';
	$rows   = array();
	$fill   = static function ( array $counts ) use ( $months ): array {
		$values = array();
		foreach ( $months as $m ) {
			$values[ $m ] = (int) ( $counts[ $m ] ?? 0 );
		}
		return $values;
	};

	$visitors = aiad_trends_jetpack_visitors();
	if ( null !== $visitors ) {
		$rows[] = array(
			'label'  => __( 'Website visitors (Jetpack)', 'aiad-core' ),
			'values' => $fill( $visitors ),
			'note'   => '',
		);
	}

	$posts = static fn( string $type ): string => $wpdb->prepare(
		"SELECT DATE_FORMAT(post_date,'%%Y-%%m') AS ym, COUNT(*) AS n FROM {$wpdb->posts}
		 WHERE post_type = %s AND post_status = 'publish' AND post_date >= %s GROUP BY ym",
		$type,
		$start
	);

	$rows[] = array(
		'label'  => __( 'Sign-ups (contact form)', 'aiad-core' ),
		'values' => $fill( aiad_trends_monthly_counts( $posts( 'form_submission' ) ) ),
		'note'   => '',
	);

	$bench = $wpdb->prefix . 'airb_submissions';
	if ( aiad_trends_table_exists( $bench ) ) {
		$rows[] = array(
			'label'  => __( 'Benchmark completions', 'aiad-core' ),
			'values' => $fill( aiad_trends_monthly_counts( $wpdb->prepare( "SELECT DATE_FORMAT(created_at,'%%Y-%%m') AS ym, COUNT(*) AS n FROM {$bench} WHERE created_at >= %s GROUP BY ym", $start ) ) ),
			'note'   => '',
		);
	}

	$schools = $wpdb->prefix . 'aiadn_schools';
	if ( aiad_trends_table_exists( $schools ) ) {
		$rows[] = array(
			'label'  => __( 'Schools joining the National AI Conversation', 'aiad-core' ),
			'values' => $fill( aiad_trends_monthly_counts( $wpdb->prepare( "SELECT DATE_FORMAT(created_at,'%%Y-%%m') AS ym, COUNT(*) AS n FROM {$schools} WHERE created_at >= %s GROUP BY ym", $start ) ) ),
			'note'   => '',
		);
	}

	if ( post_type_exists( 'survey_response' ) ) {
		$rows[] = array(
			'label'  => __( 'Survey responses', 'aiad-core' ),
			'values' => $fill( aiad_trends_monthly_counts( $posts( 'survey_response' ) ) ),
			'note'   => '',
		);
	}

	// Running counters: each month is its last snapshot minus the previous month's last snapshot.
	$snaps = get_option( AIAD_TRENDS_SNAPSHOTS, array() );
	$snaps = is_array( $snaps ) ? $snaps : array();
	ksort( $snaps );
	$first_day = $snaps ? (string) array_key_first( $snaps ) : '';
	$month_end = array();
	foreach ( $snaps as $day => $totals ) {
		$month_end[ substr( (string) $day, 0, 7 ) ] = (array) $totals;
	}
	$today = aiad_trends_counter_totals();
	$month_end[ end( $months ) ] = $today;

	foreach ( aiad_trends_counters() as $key => $counter ) {
		$values = array();
		$prev   = null;
		// The month before the window, as a baseline when snapshots go back that far.
		$before = ( new DateTimeImmutable( $months[0] . '-01', wp_timezone() ) )->modify( '-1 month' )->format( 'Y-m' );
		if ( isset( $month_end[ $before ][ $key ] ) ) {
			$prev = (int) $month_end[ $before ][ $key ];
		}
		foreach ( $months as $m ) {
			$end = isset( $month_end[ $m ][ $key ] ) ? (int) $month_end[ $m ][ $key ] : null;
			if ( null === $end || null === $prev ) {
				$values[ $m ] = null;
			} else {
				$values[ $m ] = max( 0, $end - $prev );
			}
			if ( null !== $end ) {
				$prev = $end;
			}
		}
		// The month the snapshots began has no baseline: count from the first snapshot.
		if ( $first_day ) {
			$fm = substr( $first_day, 0, 7 );
			if ( in_array( $fm, $months, true ) && null === $values[ $fm ] && isset( $month_end[ $fm ][ $key ], $snaps[ $first_day ][ $key ] ) ) {
				$values[ $fm ] = max( 0, (int) $month_end[ $fm ][ $key ] - (int) $snaps[ $first_day ][ $key ] );
			}
		}
		$rows[] = array(
			'label'  => $counter[0],
			'values' => $values,
			'note'   => 'counter',
		);
	}

	return $rows;
}

/**
 * Register the widget.
 */
function aiad_trends_register_widget(): void {
	wp_add_dashboard_widget( 'aiad_trends', __( '📈 Trends — month by month', 'aiad-core' ), 'aiad_trends_widget_callback' );
}
add_action( 'wp_dashboard_setup', 'aiad_trends_register_widget', 5 );

/**
 * Render the widget.
 */
function aiad_trends_widget_callback(): void {
	aiad_trends_take_snapshot();
	$months  = aiad_trends_month_keys();
	$current = end( $months );
	$last    = $months[ count( $months ) - 2 ];
	$before  = $months[ count( $months ) - 3 ];
	$rows    = aiad_trends_rows();
	$snaps   = get_option( AIAD_TRENDS_SNAPSHOTS, array() );
	$since   = is_array( $snaps ) && $snaps ? (string) array_key_first( $snaps ) : wp_date( 'Y-m-d' );
	$label   = static fn( string $ym ): string => wp_date( 'M', strtotime( $ym . '-15' ) );
	$day_of  = (int) wp_date( 'j' );
	$in_mon  = (int) wp_date( 't' );
	?>
	<style>
		#aiad_trends table{width:100%;border-collapse:collapse;font-size:13px}
		#aiad_trends th,#aiad_trends td{padding:6px 4px;text-align:right;border-bottom:1px solid #f0f0f1;vertical-align:middle}
		#aiad_trends th:first-child,#aiad_trends td:first-child{text-align:left}
		#aiad_trends thead th{font-weight:600;color:#50575e;font-size:12px}
		#aiad_trends .aiad-tr-bars{display:flex;align-items:flex-end;gap:2px;height:22px;justify-content:flex-end}
		#aiad_trends .aiad-tr-bars span{display:block;width:7px;background:#2271b1;border-radius:1px 1px 0 0;min-height:1px}
		#aiad_trends .aiad-tr-bars span.is-now{background:#72aee6}
		#aiad_trends .aiad-tr-bars span.is-none{background:#dcdcde}
		#aiad_trends .aiad-tr-up{color:#007017;font-weight:600}
		#aiad_trends .aiad-tr-down{color:#b32d2e;font-weight:600}
		#aiad_trends .aiad-tr-muted{color:#8c8f94}
		#aiad_trends .aiad-tr-group td{padding-top:12px;font-weight:600;color:#1d2327;border-bottom:none}
		#aiad_trends p.description{margin:10px 0 0}
	</style>
	<table>
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Measure', 'aiad-core' ); ?></th>
				<th scope="col"><?php echo esc_html( sprintf( '%s–%s', $label( $months[0] ), $label( $current ) ) ); ?></th>
				<th scope="col"><?php echo esc_html( $label( $before ) ); ?></th>
				<th scope="col"><?php echo esc_html( $label( $last ) ); ?></th>
				<th scope="col"><?php esc_html_e( 'Change', 'aiad-core' ); ?></th>
				<th scope="col"><?php echo esc_html( sprintf( /* translators: 1: month, 2: day, 3: days in month */ __( '%1$s (%2$d/%3$d days)', 'aiad-core' ), $label( $current ), $day_of, $in_mon ) ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php
			$shown_counter_heading = false;
			foreach ( $rows as $row ) :
				if ( 'counter' === $row['note'] && ! $shown_counter_heading ) :
					$shown_counter_heading = true;
					?>
					<tr class="aiad-tr-group"><td colspan="6"><?php esc_html_e( 'Clicks and downloads', 'aiad-core' ); ?> <span class="aiad-tr-muted">— <?php echo esc_html( sprintf( /* translators: %s: date */ __( 'tracked month by month since %s', 'aiad-core' ), wp_date( 'j M Y', strtotime( $since ) ) ) ); ?></span></td></tr>
					<?php
				endif;
				$vals = $row['values'];
				$max  = max( 1, max( array_map( 'intval', array_filter( $vals, static fn( $v ) => null !== $v ) ?: array( 0 ) ) ) );
				$a    = $vals[ $before ];
				$b    = $vals[ $last ];
				?>
				<tr>
					<td><?php echo esc_html( $row['label'] ); ?></td>
					<td>
						<span class="aiad-tr-bars" aria-hidden="true">
							<?php foreach ( $vals as $m => $v ) : ?>
								<span class="<?php echo null === $v ? 'is-none' : ( $m === $current ? 'is-now' : '' ); ?>" style="height:<?php echo null === $v ? 2 : max( 1, (int) round( 22 * $v / $max ) ); ?>px" title="<?php echo esc_attr( $label( $m ) . ': ' . ( null === $v ? '—' : number_format_i18n( $v ) ) ); ?>"></span>
							<?php endforeach; ?>
						</span>
					</td>
					<td><?php echo null === $a ? '<span class="aiad-tr-muted">—</span>' : esc_html( number_format_i18n( $a ) ); ?></td>
					<td><?php echo null === $b ? '<span class="aiad-tr-muted">—</span>' : esc_html( number_format_i18n( $b ) ); ?></td>
					<td>
						<?php
						if ( null === $a || null === $b ) {
							echo '<span class="aiad-tr-muted">—</span>';
						} elseif ( 0 === $a ) {
							echo $b > 0 ? '<span class="aiad-tr-up">' . esc_html__( 'new', 'aiad-core' ) . '</span>' : '<span class="aiad-tr-muted">0</span>';
						} else {
							$pct = (int) round( 100 * ( $b - $a ) / $a );
							$cls = $pct > 0 ? 'aiad-tr-up' : ( $pct < 0 ? 'aiad-tr-down' : 'aiad-tr-muted' );
							echo '<span class="' . esc_attr( $cls ) . '">' . esc_html( ( $pct > 0 ? '▲ +' : ( $pct < 0 ? '▼ ' : '' ) ) . $pct . '%' ) . '</span>';
						}
						?>
					</td>
					<td><?php echo null === $vals[ $current ] ? '<span class="aiad-tr-muted">—</span>' : esc_html( number_format_i18n( $vals[ $current ] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p class="description">
		<?php
		echo esc_html(
			sprintf(
				/* translators: 1: month, 2: month */
				__( 'Change compares %1$s with %2$s, the last two full months. Sign-ups, benchmark, debate schools and survey responses count from their dates, so their history is complete. Clicks and downloads are running totals with no dates; their months fill in from the day tracking began.', 'aiad-core' ),
				$label( $last ),
				$label( $before )
			)
		);
		?>
		<?php if ( null === aiad_trends_jetpack_visitors() ) : ?>
			<?php esc_html_e( 'Website visitors appear here when Jetpack Stats is connected.', 'aiad-core' ); ?>
		<?php endif; ?>
		<a href="https://search.google.com/search-console/performance/search-analytics?resource_id=<?php echo rawurlencode( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Google search clicks →', 'aiad-core' ); ?></a>
	</p>
	<?php
}
