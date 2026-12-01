/**
 * Daily games on the AI Literacy Periodic Table (modules/literacy-table/games/daily.php): Compoundle, Match it and
 * Mystery word, played in a bar docked at the bottom of the screen with the table as the board.
 *
 * Each day's puzzles come from the table's own data ([data-alpt-data]), chosen by the UK date so everyone gets the same
 * ones and they change at midnight. No safeguarding word is ever a puzzle. Progress, streaks and "seen the rules" are
 * kept in this browser only (localStorage), and the page works without them.
 *
 * Compoundle and Mystery word take tiles from the table (a tap picks the tile instead of opening its card). Match it
 * gives four cards in the bar, so the clock is fair on a phone, where only a few tiles fit on the screen.
 *
 * Styles: "Daily games" in assets/css/pages/ai-literacy-periodic-table.css. Mocks: assets/previews/table-games.
 */
( function () {
	'use strict';

	var root = document.querySelector( '.alpt' );
	var section = document.querySelector( '[data-alpt-games]' );
	var bar = document.querySelector( '[data-alpt-gbar]' );
	var dataEl = root && root.querySelector( '[data-alpt-data]' );
	var cfgEl = document.querySelector( '[data-alpt-games-data]' );
	if ( ! root || ! section || ! bar || ! dataEl || ! cfgEl ) {
		return;
	}
	var data, cfg;
	try {
		data = JSON.parse( dataEl.textContent );
		cfg = JSON.parse( cfgEl.textContent );
	} catch ( e ) {
		return;
	}

	var F = data.families || {};
	var themes = data.themes || {};
	var safe = data.safe || [];
	var elements = data.elements || []; // [ sym, name, family, def, id, theme, … ]
	var by = {};
	elements.forEach( function ( e ) { by[ e[ 0 ] ] = e; } );
	var tiles = {};
	Array.prototype.forEach.call( root.querySelectorAll( '[data-alpt-el]' ), function ( t ) {
		var e = elements[ parseInt( t.getAttribute( 'data-alpt-el' ), 10 ) ];
		if ( e ) {
			tiles[ e[ 0 ] ] = t;
		}
	} );

	function q( sel, scope ) { return ( scope || bar ).querySelector( sel ); }
	function el( tag, cls, html ) {
		var n = document.createElement( tag );
		if ( cls ) { n.className = cls; }
		if ( null != html ) { n.innerHTML = html; }
		return n;
	}
	function esc( s ) { return String( s ).replace( /[&<>"]/g, function ( c ) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ c ]; } ); }
	// A definition without its own word in it.
	function blank( def, name ) {
		return def.replace( new RegExp( name.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ), 'gi' ), '▢▢▢' );
	}

	// ---- The day, in the UK ----
	function londonParts( d ) {
		var out = {};
		try {
			new Intl.DateTimeFormat( 'en-GB', { timeZone: 'Europe/London', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' } ).formatToParts( d ).forEach( function ( p ) { out[ p.type ] = parseInt( p.value, 10 ); } );
		} catch ( e ) {
			out = { year: d.getFullYear(), month: d.getMonth() + 1, day: d.getDate(), hour: d.getHours(), minute: d.getMinutes(), second: d.getSeconds() };
		}
		return out;
	}
	var now = londonParts( new Date() );
	var ep = cfg.epoch.split( '-' ).map( Number );
	var dayNo = Math.round( ( Date.UTC( now.year, now.month - 1, now.day ) - Date.UTC( ep[ 0 ], ep[ 1 ] - 1, ep[ 2 ] ) ) / 864e5 );
	var puzzle = Math.max( 1, dayNo + 1 ); // #1 on the first day
	var DAY = String( now.year ) + '-' + now.month + '-' + now.day;

	// The same shuffle for everyone, from a number.
	function rng( seed ) {
		return function () {
			seed |= 0; seed = seed + 0x6D2B79F5 | 0;
			var t = Math.imul( seed ^ seed >>> 15, 1 | seed );
			t = t + Math.imul( t ^ t >>> 7, 61 | t ) ^ t;
			return ( ( t ^ t >>> 14 ) >>> 0 ) / 4294967296;
		};
	}
	function shuffle( list, r ) {
		var a = list.slice();
		for ( var i = a.length - 1; i > 0; i-- ) { var j = Math.floor( r() * ( i + 1 ) ); var t = a[ i ]; a[ i ] = a[ j ]; a[ j ] = t; }
		return a;
	}
	function pickFor( list, salt ) {
		// A fixed order (so the list never repeats until it has all been used), then today's place in it.
		var order = shuffle( list, rng( salt ) );
		return order[ ( ( dayNo % order.length ) + order.length ) % order.length ];
	}
	var words = elements.filter( function ( e ) { return safe.indexOf( e[ 0 ] ) === -1 && tiles[ e[ 0 ] ]; } );
	var compounds = ( data.compounds || [] ).filter( function ( c ) {
		return c[ 2 ].every( function ( s ) { return by[ s ] && tiles[ s ] && safe.indexOf( s ) === -1; } ) && c[ 2 ].length <= 4;
	} );

	// ---- Saved progress ----
	var KEY = 'alpt-games-v1';
	var store = { days: {}, stats: {}, seen: {} };
	try {
		var saved = JSON.parse( window.localStorage.getItem( KEY ) || 'null' );
		if ( saved && 'object' === typeof saved ) {
			store.days = saved.days || {}; store.stats = saved.stats || {}; store.seen = saved.seen || {};
		}
	} catch ( e ) {}
	// Only today's games are kept.
	Object.keys( store.days ).forEach( function ( d ) { if ( d !== DAY ) { delete store.days[ d ]; } } );
	store.days[ DAY ] = store.days[ DAY ] || {};
	var today = store.days[ DAY ];
	function save() {
		try { window.localStorage.setItem( KEY, JSON.stringify( store ) ); } catch ( e ) {}
	}
	function stat( key ) {
		store.stats[ key ] = store.stats[ key ] || { played: 0, won: 0, streak: 0, best: 0, last: -9, top: 0 };
		return store.stats[ key ];
	}
	function record( key, win, score ) {
		var s = stat( key );
		if ( s.last === dayNo ) { return s; }
		s.played++;
		if ( win ) {
			s.won++;
			s.streak = s.last === dayNo - 1 ? s.streak + 1 : 1;
			s.best = Math.max( s.best, s.streak );
		} else {
			s.streak = 0;
		}
		if ( score ) { s.top = Math.max( s.top || 0, score ); }
		s.last = dayNo;
		save();
		return s;
	}

	// ---- The bar's parts ----
	var ui = {
		clue: q( '[data-alpt-g-clue]' ), rows: q( '[data-alpt-g-rows]' ), slots: q( '[data-alpt-g-slots]' ), go: q( '[data-alpt-g-go]' ),
		msg: q( '[data-alpt-g-msg]' ), tries: q( '[data-alpt-g-tries]' ), play: q( '[data-alpt-g-play]' ), result: q( '[data-alpt-g-result]' ),
		clock: q( '[data-alpt-g-clock]' ), sub: q( '[data-alpt-g-sub]' )
	};
	function drawSlots( list, n, onTap ) {
		ui.slots.style.setProperty( '--n', n );
		ui.slots.innerHTML = '';
		for ( var i = 0; i < n; i++ ) {
			var li = el( 'li' );
			var s = list[ i ];
			if ( s ) {
				var e = by[ s ];
				var b = el( 'button', 'alpt-gbar__slot alpt-fam--' + e[ 2 ], '<b>' + esc( e[ 0 ] ) + '</b><span>' + esc( e[ 1 ] ) + '</span>' );
				b.type = 'button';
				b.setAttribute( 'aria-label', onTap.label ? onTap.label( e ) : e[ 1 ] );
				( function ( sym ) { b.addEventListener( 'click', function () { onTap( sym ); } ); } )( s );
				li.appendChild( b );
			} else {
				li.className = 'alpt-gbar__slot alpt-gbar__slot--empty';
			}
			ui.slots.appendChild( li );
		}
	}
	function drawTries( used, total ) {
		ui.tries.innerHTML = '';
		for ( var i = 0; i < total; i++ ) { ui.tries.appendChild( el( 'i', i < used ? 'is-used' : '' ) ); }
		ui.tries.setAttribute( 'role', 'img' );
		ui.tries.setAttribute( 'aria-label', ( total - used ) + ' of ' + total + ' left' );
	}
	function mark( sym, state ) {
		var t = tiles[ sym ];
		if ( ! t ) { return; }
		if ( 'hit' !== t.getAttribute( 'data-alpt-g' ) ) {
			t.setAttribute( 'data-alpt-g', state );
		}
	}
	function clearTiles() {
		Object.keys( tiles ).forEach( function ( s ) { tiles[ s ].removeAttribute( 'data-alpt-g' ); tiles[ s ].classList.remove( 'is-g-pick' ); } );
	}
	function picked( list ) {
		Object.keys( tiles ).forEach( function ( s ) { tiles[ s ].classList.toggle( 'is-g-pick', list.indexOf( s ) !== -1 ); } );
	}
	function shake() {
		ui.slots.classList.remove( 'is-shake' );
		void ui.slots.offsetWidth;
		ui.slots.classList.add( 'is-shake' );
	}
	function countdown() {
		var n = londonParts( new Date() );
		var s = 86400 - ( n.hour * 3600 + n.minute * 60 + n.second );
		return Math.floor( s / 3600 ) + 'h ' + String( Math.floor( s % 3600 / 60 ) ).padStart( 2, '0' ) + 'm';
	}
	function copy( text, button ) {
		var done = function () { button.textContent = 'Copied'; setTimeout( function () { button.textContent = 'Share result'; }, 2000 ); };
		var fallback = function () {
			var t = el( 'textarea', 'alpt-gbar__copy' ); t.value = text; t.readOnly = true;
			button.insertAdjacentElement( 'afterend', t ); t.select();
		};
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( text ).then( done, fallback );
		} else {
			fallback();
		}
	}
	function finish( o ) {
		ui.play.hidden = true;
		ui.clock.hidden = true;
		ui.result.hidden = false;
		var s = stat( o.key );
		ui.result.innerHTML = '<h3>' + esc( o.head ) + '</h3><p class="alpt-gbar__name">' + o.name + '</p><p class="alpt-gbar__grid">' + esc( o.grid ) + '</p>' +
			'<div class="alpt-gbar__stats"><div><b>' + s.played + '</b><span>Played</span></div><div><b>' + ( s.played ? Math.round( s.won / s.played * 100 ) : 0 ) + '</b><span>Win %</span></div><div><b>' + s.streak + '</b><span>Streak</span></div><div><b>' + ( 'match' === o.key ? ( s.top || 0 ) : s.best ) + '</b><span>' + ( 'match' === o.key ? 'Top score' : 'Best' ) + '</span></div></div>' +
			'<button type="button" class="alpt-gbar__go" data-alpt-g-share>Share result</button><p class="alpt-gbar__next">New puzzle in <b>' + countdown() + '</b></p>';
		q( '[data-alpt-g-share]' ).addEventListener( 'click', function () { copy( o.grid + '\n' + cfg.share, this ); } );
		states();
	}
	function says( t ) { ui.msg.textContent = t; }

	// ---- Compoundle: find today's compound in six tries ----
	var dle = ( function () {
		var ans = pickFor( compounds, 4711 );
		if ( ! ans ) { return null; }
		var n = ans[ 2 ].length;
		var st = today.dle = today.dle || { tries: [], over: false, win: false };
		var pick = [];
		function word( c ) { return 2 === c ? 'two' : 3 === c ? 'three' : 'four'; }
		function draw() {
			drawSlots( pick, n, tapSlot );
			picked( pick );
			drawTries( st.tries.length, 6 );
			ui.go.disabled = st.over;
			ui.go.textContent = pick.length < n ? 'Choose ' + ( n - pick.length ) + ' more' : 'Check';
			ui.rows.innerHTML = '';
			st.tries.slice( -1 ).forEach( function ( t ) {
				var ol = el( 'ol' ); ol.style.setProperty( '--n', n );
				t.forEach( function ( x ) { ol.appendChild( el( 'li', 'is-' + x[ 1 ], esc( x[ 0 ] ) + ' <span>' + esc( by[ x[ 0 ] ] ? by[ x[ 0 ] ][ 1 ] : '' ) + '</span>' ) ); } );
				ui.rows.appendChild( ol );
			} );
		}
		function tapSlot( s ) { api.tap( s ); }
		tapSlot.label = function ( e ) { return 'Take out ' + e[ 1 ]; };
		function result() {
			var tries = st.tries;
			return {
				key: 'dle',
				head: st.win ? [ 'Genius!', 'Brilliant!', 'Great!', 'Nice!', 'Good!', 'Phew!' ][ tries.length - 1 ] : 'Next time!',
				name: '<b>' + esc( ans[ 1 ] ) + '</b>: ' + esc( ans[ 5 ] ),
				grid: 'Compoundle #' + puzzle + ' ' + ( st.win ? tries.length : 'X' ) + '/6\n' + tries.map( function ( t ) { return t.map( function ( x ) { return 'hit' === x[ 1 ] ? '🟩' : 'near' === x[ 1 ] ? '🟨' : '⬜'; } ).join( '' ); } ).join( '\n' )
			};
		}
		var api = {
			key: 'dle', board: true,
			rules: [ 'Compoundle', '<li>Read the clue: what today’s compound looks like in real life.</li><li>Tap the elements you think it’s made of on the table.</li><li>Press Check. Each one turns <span class="alpt-grules__ex is-hit">green</span> if it’s in the compound, <span class="alpt-grules__ex is-near">orange</span> if it’s in the right family, or grey if it isn’t.</li><li>The table keeps your marks. Six tries, and a new compound every day.</li>' ],
			status: function () { return st.over ? ( st.win ? 'Done today: ' + st.tries.length + '/6' : 'Done today' ) : st.tries.length ? 'Playing: ' + st.tries.length + '/6' : 'New today'; },
			start: function () {
				ui.clue.innerHTML = '<small>Today’s compound · ' + word( n ) + ' elements</small>' + esc( ans[ 8 ] );
				st.tries.forEach( function ( t ) { t.forEach( function ( x ) { mark( x[ 0 ], x[ 1 ] ); } ); } );
				var s = stat( 'dle' );
				ui.sub.innerHTML = 'Compoundle #' + puzzle + ( s.streak ? ' · <b>🔥 ' + s.streak + '-day streak</b>' : '' );
				draw();
				says( st.tries.length ? '' : 'Tap ' + word( n ) + ' tiles on the table.' );
				if ( st.over ) { finish( result() ); }
			},
			tap: function ( s ) {
				if ( st.over ) { return; }
				var i = pick.indexOf( s );
				if ( -1 !== i ) { pick.splice( i, 1 ); } else if ( pick.length < n ) { pick.push( s ); } else { shake(); says( 'That’s ' + word( n ) + ' already. Tap one in the bar to swap it.' ); }
				draw();
			},
			go: function () {
				if ( pick.length < n ) { shake(); return; }
				var fams = ans[ 2 ].map( function ( s ) { return by[ s ][ 2 ]; } );
				var g = pick.map( function ( s ) {
					var r = -1 !== ans[ 2 ].indexOf( s ) ? 'hit' : -1 !== fams.indexOf( by[ s ][ 2 ] ) ? 'near' : 'miss';
					mark( s, r );
					return [ s, r ];
				} );
				st.tries.push( g );
				pick = [];
				var hits = g.filter( function ( x ) { return 'hit' === x[ 1 ]; } ).length;
				var near = g.filter( function ( x ) { return 'near' === x[ 1 ]; } ).length;
				if ( hits === n || 6 === st.tries.length ) {
					st.over = true; st.win = hits === n;
					record( 'dle', st.win ); save(); draw();
					setTimeout( function () { finish( result() ); }, 600 );
					return;
				}
				save();
				says( hits === n - 1 ? 'So close: one to go.' : hits ? hits + ' in, ' + near + ' in the right family.' : near ? 'None in yet, but ' + near + ' in the right family.' : 'Cold. Try another family.' );
				draw();
				states();
			},
			hint: function () {
				var found = {};
				st.tries.forEach( function ( t ) { t.forEach( function ( x ) { if ( 'hit' === x[ 1 ] ) { found[ x[ 0 ] ] = 1; } } ); } );
				var left = ans[ 2 ].filter( function ( s ) { return ! found[ s ]; } );
				if ( ! left.length ) { return; }
				says( 'Hint: one you still need is in ' + F[ by[ left[ 0 ] ][ 2 ] ] + '.' );
			}
		};
		return api;
	}() );

	// ---- Match it: ten definitions, four cards each, against the clock ----
	var match = ( function () {
		var r = rng( dayNo * 7919 + 13 );
		var set = shuffle( words, r ).slice( 0, 10 );
		var st = today.match = today.match || { res: [], score: 0, over: false };
		var round = st.res.length, choices = [], left = 100, timer = null, halved = false, busy = false;
		function ask() {
			clearInterval( timer );
			if ( round >= set.length ) {
				st.over = true; record( 'match', st.res.filter( Boolean ).length >= 5, st.score ); save();
				return finish( result() );
			}
			var e = set[ round ];
			var same = shuffle( words.filter( function ( x ) { return x[ 2 ] === e[ 2 ] && x[ 0 ] !== e[ 0 ]; } ), rng( dayNo * 31 + round ) ).slice( 0, 3 );
			choices = shuffle( [ e ].concat( same ), rng( dayNo * 17 + round ) ).map( function ( x ) { return x[ 0 ]; } );
			halved = false; busy = false;
			ui.sub.textContent = 'Match it #' + puzzle + ' · ' + ( round + 1 ) + ' of 10 · ' + st.score + ' points';
			ui.clue.innerHTML = '<small>Which card is this? · ' + esc( F[ e[ 2 ] ] || '' ) + '</small>' + esc( blank( e[ 3 ], e[ 1 ] ) );
			ui.rows.innerHTML = '';
			drawSlots( choices, 4, choose );
			ui.slots.classList.add( 'is-choices' );
			ui.go.hidden = true;
			drawTries( round, 10 );
			says( '' );
			left = 100; ui.clock.hidden = false; ui.clock.firstChild.style.width = '100%';
			timer = setInterval( function () {
				left -= 0.5;
				ui.clock.firstChild.style.width = Math.max( left, 0 ) + '%';
				if ( left <= 0 ) { answer( null ); }
			}, 100 );
		}
		function choose( s ) { answer( s ); }
		function answer( s ) {
			if ( busy ) { return; }
			busy = true; clearInterval( timer );
			var e = set[ round ], ok = s === e[ 0 ];
			var pts = ok ? Math.round( ( 50 + left / 2 ) * ( halved ? 0.5 : 1 ) ) : 0;
			st.score += pts; st.res.push( ok ); save();
			Array.prototype.forEach.call( ui.slots.querySelectorAll( 'button' ), function ( b, i ) {
				b.disabled = true;
				if ( choices[ i ] === e[ 0 ] ) { b.classList.add( 'is-right' ); } else if ( choices[ i ] === s ) { b.classList.add( 'is-wrong' ); }
			} );
			says( ok ? '+' + pts + ' · ' + e[ 1 ] : ( s ? 'Not ' + by[ s ][ 1 ] + '. ' : 'Out of time. ' ) + 'It was ' + e[ 1 ] + '.' );
			round++;
			setTimeout( ask, ok ? 900 : 1800 );
		}
		function result() {
			var right = st.res.filter( Boolean ).length;
			return { key: 'match', head: st.score + ' points', name: right + ' of 10 matched', grid: 'Match it #' + puzzle + ' ' + st.res.map( function ( x ) { return x ? '🟦' : '⬜'; } ).join( '' ) + ' ' + st.score };
		}
		return {
			key: 'match', board: false,
			rules: [ 'Match it', '<li>Read the definition. Its word is hidden.</li><li>Tap the card it describes, from the four in the bar. All four are from the same family, so read closely.</li><li>Faster answers score more. Ten a day.</li><li>Hint takes away two wrong cards, for half points.</li>' ],
			status: function () { return st.over ? 'Done today: ' + st.score + ' points' : st.res.length ? 'Playing: ' + st.res.length + '/10' : 'New today'; },
			start: function () { if ( st.over ) { return finish( result() ); } round = st.res.length; ask(); },
			stop: function () { clearInterval( timer ); ui.slots.classList.remove( 'is-choices' ); ui.go.hidden = false; },
			tap: function () {},
			go: function () {},
			hint: function () {
				if ( busy || halved ) { return; }
				halved = true;
				var wrong = choices.filter( function ( s ) { return s !== set[ round ][ 0 ]; } ).slice( 0, 2 );
				Array.prototype.forEach.call( ui.slots.querySelectorAll( 'button' ), function ( b, i ) { if ( -1 !== wrong.indexOf( choices[ i ] ) ) { b.disabled = true; b.classList.add( 'is-out' ); } } );
				says( 'Two taken away. Half points now.' );
			}
		};
	}() );

	// ---- Mystery word: one hidden word; every wrong guess gives another clue ----
	var mystery = ( function () {
		var e = pickFor( words, 9001 );
		if ( ! e ) { return null; }
		var st = today.mystery = today.mystery || { shown: 1, wrong: [], over: false, win: false };
		var full = blank( e[ 3 ], e[ 1 ] ), cut = full.search( /[.:](\s|$)/ );
		var first = -1 === cut ? full : full.slice( 0, cut + 1 );
		var clues = [
			'It’s in ' + ( F[ e[ 2 ] ] || 'the table' ) + '.',
			'It’s ' + e[ 1 ].length + ' characters long and starts with “' + e[ 1 ].charAt( 0 ) + '”.',
			first,
			themes[ e[ 5 ] ] ? 'It’s one of the ' + themes[ e[ 5 ] ] + ' theme’s words.' : 'Its symbol starts with “' + e[ 0 ].charAt( 0 ) + '”.',
			'Its symbol is ' + e[ 0 ] + '.'
		];
		var pick = [];
		function draw() {
			ui.sub.textContent = 'Mystery word #' + puzzle + ' · clue ' + st.shown + ' of 5';
			ui.clue.innerHTML = '<small>Clues · ' + st.shown + ' of 5</small><ol class="alpt-gbar__clues">' + clues.slice( 0, st.shown ).map( function ( c ) { return '<li>' + esc( c ) + '</li>'; } ).join( '' ) + '</ol>';
			ui.rows.innerHTML = '';
			drawSlots( pick, 1, function () { pick = []; draw(); } );
			picked( pick );
			drawTries( st.wrong.length, 5 );
			ui.go.disabled = ! pick.length || st.over;
			ui.go.textContent = pick.length ? 'Guess' : 'Tap a card on the table';
		}
		function result() {
			return { key: 'mystery', head: st.win ? ( 1 === st.shown ? 'First clue!' : 'Got it!' ) : 'Next time!', name: '<b>' + esc( e[ 1 ] ) + '</b> (' + esc( e[ 0 ] ) + '): ' + esc( e[ 3 ] ), grid: 'Mystery word #' + puzzle + ' ' + ( st.win ? st.shown : 'X' ) + '/5\n' + '🟥'.repeat( st.wrong.length ) + ( st.win ? '🟩' : '' ) };
		}
		return {
			key: 'mystery', board: true,
			rules: [ 'Mystery word', '<li>One word on the table is hidden today.</li><li>Read the clue and tap the card you think it is, then Guess.</li><li>Each wrong guess fades that card and gives you another clue. Five guesses.</li><li>Fewer clues, better score. A new word every day.</li>' ],
			status: function () { return st.over ? ( st.win ? 'Done today: ' + st.shown + ' clue' + ( 1 === st.shown ? '' : 's' ) : 'Done today' ) : st.wrong.length ? 'Playing: clue ' + st.shown : 'New today'; },
			start: function () {
				st.wrong.forEach( function ( s ) { mark( s, 'miss' ); } );
				if ( st.win ) { mark( e[ 0 ], 'hit' ); }
				draw();
				says( st.wrong.length ? '' : 'Tap the card you think it is.' );
				if ( st.over ) { finish( result() ); }
			},
			tap: function ( s ) { if ( st.over ) { return; } pick = [ s ]; draw(); },
			go: function () {
				var s = pick[ 0 ];
				if ( ! s || st.over ) { return; }
				pick = [];
				if ( s === e[ 0 ] ) {
					st.over = true; st.win = true; mark( s, 'hit' ); record( 'mystery', true ); save(); draw();
					return finish( result() );
				}
				if ( -1 === st.wrong.indexOf( s ) ) { st.wrong.push( s ); }
				mark( s, 'miss' );
				if ( st.wrong.length >= 5 ) {
					st.over = true; record( 'mystery', false ); save(); draw();
					return finish( result() );
				}
				st.shown = Math.min( st.shown + 1, 5 ); save();
				says( 'Not ' + by[ s ][ 1 ] + '. Another clue above.' );
				draw();
				states();
			},
			hint: function () { if ( st.over || st.shown >= 5 ) { return; } st.shown++; save(); draw(); says( 'Extra clue. It counts towards your score.' ); }
		};
	}() );

	var games = { dle: dle, match: match, mystery: mystery };
	Object.keys( games ).forEach( function ( k ) { if ( ! games[ k ] ) { delete games[ k ]; } } );
	var mode = null;

	// ---- Rules sheet: the first time each game is played, then from Rules ----
	var rulesBox = document.querySelector( '[data-alpt-grules]' );
	var rulesCard = document.querySelector( '[data-alpt-grules-card]' );
	var rulesFrom = null;
	function rules( m ) {
		rulesFrom = document.activeElement;
		rulesCard.innerHTML = '<h3 id="alpt-grules-title">How to play ' + esc( m.rules[ 0 ] ) + '</h3><ol>' + m.rules[ 1 ] + '</ol><button type="button" class="alpt-gbar__go" data-alpt-grules-ok>Play</button>';
		rulesBox.hidden = false;
		rulesCard.querySelector( '[data-alpt-grules-ok]' ).addEventListener( 'click', closeRules );
		rulesCard.querySelector( '[data-alpt-grules-ok]' ).focus( { preventScroll: true } );
	}
	function closeRules() {
		rulesBox.hidden = true;
		if ( rulesFrom && rulesFrom.focus ) { rulesFrom.focus(); }
	}
	rulesBox.addEventListener( 'click', function ( ev ) { if ( ev.target === rulesBox ) { closeRules(); } } );
	document.addEventListener( 'keydown', function ( ev ) {
		if ( 'Escape' !== ev.key ) { return; }
		if ( ! rulesBox.hidden ) { closeRules(); } else if ( ! bar.hidden && ! ev.target.closest( 'input, textarea, .alpt-board' ) ) { close(); }
	} );

	// ---- Opening and closing ----
	function states() {
		Object.keys( games ).forEach( function ( k ) {
			var g = games[ k ], status = g.status(), done = 0 === status.indexOf( 'Done' );
			var badge = bar.querySelector( '[data-alpt-g-state="' + k + '"]' );
			if ( badge ) { badge.className = 'alpt-gbar__state' + ( done ? ' is-done' : 'New today' === status ? ' is-new' : '' ); badge.textContent = done ? '✓' : ''; badge.setAttribute( 'aria-label', status ); }
			var card = section.querySelector( '[data-alpt-game-status="' + k + '"]' );
			if ( card ) { card.textContent = status; card.className = 'alpt-games__status' + ( done ? ' is-done' : '' ); }
			var play = section.querySelector( '[data-alpt-game-play="' + k + '"]' );
			if ( play ) { play.textContent = done ? 'See result' : 0 === status.indexOf( 'Playing' ) ? 'Carry on' : 'Play'; }
		} );
		var strip = document.querySelector( '[data-alpt-gamelink]' );
		if ( strip ) {
			var keys = Object.keys( games ), n = keys.filter( function ( k ) { return 0 === games[ k ].status().indexOf( 'Done' ); } ).length;
			strip.querySelector( '[data-alpt-gamelink-status]' ).textContent = n + ' of ' + keys.length + ' done today';
			strip.querySelector( '[data-alpt-gamelink-play]' ).textContent = n === keys.length ? 'See today’s results' : n ? 'Carry on' : 'Play today’s games';
		}
	}
	function setHeight() {
		document.documentElement.style.setProperty( '--alpt-gbar-h', bar.hidden ? '0px' : bar.offsetHeight + 'px' );
	}
	function open( key ) {
		if ( ! games[ key ] ) { return; }
		if ( mode && mode.stop ) { mode.stop(); }
		clearTiles();
		mode = games[ key ];
		bar.hidden = false;
		root.classList.add( 'is-gaming' );
		document.documentElement.classList.add( 'alpt-gaming' );
		Array.prototype.forEach.call( bar.querySelectorAll( '[data-alpt-g-tab]' ), function ( t ) { t.setAttribute( 'aria-selected', String( t.getAttribute( 'data-alpt-g-tab' ) === key ) ); } );
		ui.play.hidden = false; ui.result.hidden = true; ui.rows.innerHTML = ''; ui.clock.hidden = true; ui.go.hidden = false; ui.slots.classList.remove( 'is-choices' ); says( '' );
		mode.start();
		setHeight();
		if ( ! store.seen[ key ] ) { store.seen[ key ] = 1; save(); rules( mode ); }
	}
	function close() {
		if ( mode && mode.stop ) { mode.stop(); }
		mode = null;
		bar.hidden = true;
		root.classList.remove( 'is-gaming' );
		document.documentElement.classList.remove( 'alpt-gaming' );
		clearTiles();
		setHeight();
		states();
	}
	Array.prototype.forEach.call( section.querySelectorAll( '[data-alpt-game-play]' ), function ( b ) {
		var key = b.getAttribute( 'data-alpt-game-play' );
		if ( ! games[ key ] ) { b.closest( 'li' ).hidden = true; return; }
		b.addEventListener( 'click', function () { play( key ); } );
	} );
	// Open a game and, for the games played on it, bring the table into view above the bar. The scroll waits until the
	// bar (and the rules sheet, shown the first time, which takes focus) is in place: either stops a smooth scroll under way.
	function play( key ) {
		open( key );
		if ( games[ key ].board ) {
			var grid = root.querySelector( '.alpt-grid' );
			if ( grid ) { window.setTimeout( function () { grid.scrollIntoView( { behavior: 'smooth', block: 'start' } ); }, 60 ); }
		}
	}
	function nextGame() {
		return Object.keys( games ).filter( function ( k ) { return 0 !== games[ k ].status().indexOf( 'Done' ); } )[ 0 ];
	}
	// The strip near the top of the page: today's first unfinished game, or the results once all are done.
	var link = document.querySelector( '[data-alpt-gamelink]' );
	if ( link ) {
		link.querySelector( '[data-alpt-gamelink-play]' ).addEventListener( 'click', function () {
			var k = nextGame();
			if ( k ) { play( k ); } else { section.scrollIntoView( { behavior: 'smooth', block: 'start' } ); }
		} );
		link.hidden = false;
	}
	Array.prototype.forEach.call( bar.querySelectorAll( '[data-alpt-g-tab]' ), function ( t ) {
		t.addEventListener( 'click', function () { open( t.getAttribute( 'data-alpt-g-tab' ) ); } );
	} );
	q( '[data-alpt-g-go]' ).addEventListener( 'click', function () { if ( mode ) { mode.go(); } } );
	q( '[data-alpt-g-hint]' ).addEventListener( 'click', function () { if ( mode ) { mode.hint(); } } );
	q( '[data-alpt-g-rules]' ).addEventListener( 'click', function () { if ( mode ) { rules( mode ); } } );
	q( '[data-alpt-g-close]' ).addEventListener( 'click', close );
	q( '[data-alpt-g-grab]' ).addEventListener( 'click', function () {
		var min = bar.classList.toggle( 'is-min' );
		this.setAttribute( 'aria-expanded', String( ! min ) );
		setHeight();
	} );
	if ( 'ResizeObserver' in window ) {
		new ResizeObserver( setHeight ).observe( bar );
	}

	// While a game that uses the table is open, a tap on a tile picks it instead of opening its card.
	root.addEventListener( 'click', function ( ev ) {
		if ( ! mode || ! mode.board || bar.hidden ) { return; }
		var t = ev.target.closest && ev.target.closest( '[data-alpt-el]' );
		if ( ! t ) { return; }
		var e = elements[ parseInt( t.getAttribute( 'data-alpt-el' ), 10 ) ];
		if ( ! e ) { return; }
		ev.preventDefault();
		ev.stopPropagation();
		mode.tap( e[ 0 ] );
	}, true );

	save();
	states();
	section.hidden = false;
	// A link to #alpt-games opens the first game not yet done today.
	if ( '#alpt-games' === window.location.hash ) {
		var next = Object.keys( games ).filter( function ( k ) { return 0 !== games[ k ].status().indexOf( 'Done' ); } )[ 0 ];
		if ( next ) { section.scrollIntoView(); }
	}
}() );
