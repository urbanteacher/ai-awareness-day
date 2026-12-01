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
	function reEsc( t ) { return t.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ); }
	// A definition without its own word in it: the whole name, its initials or a bracketed short form such as "(NLP)",
	// and the name's longer words with their endings ("agents", "prompting"), so the definition doesn't give it away.
	function blank( def, name ) {
		var out = def.replace( new RegExp( reEsc( name ), 'gi' ), '▢▢▢' );
		var parts = name.replace( /\(.*?\)/g, ' ' ).split( /[\s\-\/]+/ ).filter( Boolean );
		var short = [];
		def.replace( /\(([A-Z][A-Za-z0-9\-]{1,7})\)/g, function ( m, a ) { short.push( a ); return m; } );
		name.replace( /\(([^)]+)\)/g, function ( m, a ) { short.push( a ); return m; } );
		if ( parts.length > 1 ) { short.push( parts.map( function ( w ) { return w.charAt( 0 ); } ).join( '' ).toUpperCase() ); }
		short.forEach( function ( a ) {
			if ( a.length < 2 || 'AI' === a ) { return; }
			out = out.replace( new RegExp( '\\b' + reEsc( a ) + 's?\\b', 'g' ), '▢▢▢' );
		} );
		parts.forEach( function ( w ) {
			var stem = w.replace( /(ing|ed|es|s)$/i, '' );
			if ( stem.length < 4 || /^(with|from|that|this|into|over|your)$/i.test( stem ) ) { return; }
			out = out.replace( new RegExp( '\\b' + reEsc( stem ) + '[a-z]*', 'gi' ), '▢▢▢' );
		} );
		return out.replace( /▢▢▢(?:[\s\-]*▢▢▢)+/g, '▢▢▢' );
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
	function dayKey() {
		var n = londonParts( new Date() );
		return String( n.year ) + '-' + n.month + '-' + n.day;
	}
	var now = londonParts( new Date() );
	var ep = cfg.epoch.split( '-' ).map( Number );
	var dayNo = Math.round( ( Date.UTC( now.year, now.month - 1, now.day ) - Date.UTC( ep[ 0 ], ep[ 1 ] - 1, ep[ 2 ] ) ) / 864e5 );
	var puzzle = Math.max( 1, dayNo + 1 ); // #1 on the first day
	var DAY = String( now.year ) + '-' + now.month + '-' + now.day;
	// A page left open past midnight, or progress saved by this page open in another tab: start again from the saved state.
	var stale = false;
	function freshOrReload() {
		if ( stale || dayKey() !== DAY ) { window.location.reload(); return false; }
		return true;
	}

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
	function obj( x ) { return x && 'object' === typeof x && ! Array.isArray( x ) ? x : {}; }
	try {
		var saved = obj( JSON.parse( window.localStorage.getItem( KEY ) || 'null' ) );
		store.days = obj( saved.days ); store.stats = obj( saved.stats ); store.seen = obj( saved.seen );
	} catch ( e ) {}
	// Saved by this page in another tab: this tab's copy is out of date, so it reloads before it next plays or saves.
	window.addEventListener( 'storage', function ( ev ) { if ( KEY === ev.key ) { stale = true; } } );
	// A game's saved state, with anything missing or of the wrong kind put back to its start.
	function gameState( key, def ) {
		var st = obj( today[ key ] );
		Object.keys( def ).forEach( function ( k ) {
			if ( typeof st[ k ] !== typeof def[ k ] || Array.isArray( st[ k ] ) !== Array.isArray( def[ k ] ) ) { st[ k ] = def[ k ]; }
		} );
		today[ key ] = st;
		return st;
	}
	// Only today's games are kept.
	Object.keys( store.days ).forEach( function ( d ) { if ( d !== DAY ) { delete store.days[ d ]; } } );
	store.days[ DAY ] = obj( store.days[ DAY ] );
	var today = store.days[ DAY ];
	function save() {
		if ( stale ) { return; } // Never write over what another tab saved.
		try { window.localStorage.setItem( KEY, JSON.stringify( store ) ); } catch ( e ) {}
	}
	function stat( key ) {
		var s = obj( store.stats[ key ] ), d = { played: 0, won: 0, streak: 0, best: 0, last: -9, top: 0 };
		Object.keys( d ).forEach( function ( k ) { if ( 'number' !== typeof s[ k ] || s[ k ] !== s[ k ] ) { s[ k ] = d[ k ]; } } );
		store.stats[ key ] = s;
		return s;
	}
	// The streak as it stands today: a missed day has already broken it, even before the next game is played.
	function streak( s ) { return s.last >= dayNo - 1 ? s.streak : 0; }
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
		var t = Date.now(), n = londonParts( new Date( t ) );
		var at = t + ( 86400 - ( n.hour * 3600 + n.minute * 60 + n.second ) ) * 1000;
		// On the days the clocks change that lands an hour off midnight: move it back (or on) to midnight.
		var m = londonParts( new Date( at ) ), off = m.hour * 3600 + m.minute * 60 + m.second;
		at += m.hour < 12 ? -off * 1000 : ( 86400 - off ) * 1000;
		var s = Math.max( 0, Math.round( ( at - t ) / 1000 ) );
		return Math.floor( s / 3600 ) + 'h ' + String( Math.floor( s % 3600 / 60 ) ).padStart( 2, '0' ) + 'm';
	}
	var tick = null;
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
		says( '' );
		hintBtn.hidden = true;
		var s = stat( o.key );
		ui.result.innerHTML = '<h3>' + esc( o.head ) + '</h3><p class="alpt-gbar__name">' + o.name + '</p><p class="alpt-gbar__grid">' + esc( o.grid ) + '</p>' +
			'<div class="alpt-gbar__stats"><div><b>' + s.played + '</b><span>Played</span></div><div><b>' + ( s.played ? Math.round( s.won / s.played * 100 ) : 0 ) + '</b><span>Win %</span></div><div><b>' + streak( s ) + '</b><span>Streak</span></div><div><b>' + ( 'match' === o.key ? ( s.top || 0 ) : s.best ) + '</b><span>' + ( 'match' === o.key ? 'Top score' : 'Best' ) + '</span></div></div>' +
			'<button type="button" class="alpt-gbar__go" data-alpt-g-share>Share result</button><p class="alpt-gbar__next">New puzzle in <b>' + countdown() + '</b></p>';
		q( '[data-alpt-g-share]' ).addEventListener( 'click', function () { copy( o.grid + '\n' + cfg.share + '-' + o.key, this ); } );
		clearInterval( tick );
		tick = setInterval( function () { var b = ui.result.querySelector( '.alpt-gbar__next b' ); if ( b ) { b.textContent = countdown(); } }, 30000 );
		states();
	}
	function says( t ) { ui.msg.textContent = t; }
	var hintBtn = q( '[data-alpt-g-hint]' );
	// The answer's tiles, shown on the table when a game is lost.
	function reveal( list ) { list.forEach( function ( s ) { var t = tiles[ s ]; if ( t && 'hit' !== t.getAttribute( 'data-alpt-g' ) ) { t.setAttribute( 'data-alpt-g', 'reveal' ); } } ); }

	// ---- Compoundle: find today's compound in six tries ----
	var dle = ( function () {
		var ans = pickFor( compounds, 4711 );
		if ( ! ans ) { return null; }
		var n = ans[ 2 ].length;
		var st = gameState( 'dle', { tries: [], over: false, win: false, hints: 0 } );
		st.tries = st.tries.filter( function ( t ) { return Array.isArray( t ) && t.every( function ( x ) { return Array.isArray( x ) && by[ x[ 0 ] ]; } ); } );
		// Elements already found stay in the guess, so only the missing ones need picking.
		function found() {
			var f = [];
			st.tries.forEach( function ( t ) { t.forEach( function ( x ) { if ( 'hit' === x[ 1 ] && -1 === f.indexOf( x[ 0 ] ) ) { f.push( x[ 0 ] ); } } ); } );
			return f;
		}
		var pick = found();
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
		// An orange tile whose family has nothing left to find turns grey, so the table never points the wrong way.
		function settle() {
			var have = found(), open = ans[ 2 ].filter( function ( s ) { return -1 === have.indexOf( s ); } ).map( function ( s ) { return by[ s ][ 2 ]; } );
			Object.keys( tiles ).forEach( function ( s ) {
				if ( 'near' === tiles[ s ].getAttribute( 'data-alpt-g' ) && -1 === open.indexOf( by[ s ][ 2 ] ) ) { tiles[ s ].setAttribute( 'data-alpt-g', 'miss' ); }
			} );
		}
		tapSlot.label = function ( e ) { return 'Take out ' + e[ 1 ]; };
		function result() {
			var tries = st.tries;
			return {
				key: 'dle',
				head: st.win ? [ 'Genius!', 'Brilliant!', 'Great!', 'Nice!', 'Good!', 'Phew!' ][ tries.length - 1 ] : 'Next time!',
				name: '<b>' + esc( ans[ 1 ] ) + '</b> (' + ans[ 2 ].map( function ( x ) { return esc( by[ x ][ 1 ] ); } ).join( ', ' ) + '): ' + esc( ans[ 5 ] ),
				grid: 'Compoundle #' + puzzle + ' ' + ( st.win ? tries.length : 'X' ) + '/6' + ( st.hints ? ' 💡' : '' ) + '\n' + tries.map( function ( t ) { return t.map( function ( x ) { return 'hit' === x[ 1 ] ? '🟩' : 'near' === x[ 1 ] ? '🟧' : '⬜'; } ).join( '' ); } ).join( '\n' )
			};
		}
		var api = {
			key: 'dle', board: true,
			won: function () { return st.win; },
			rules: [ 'Compoundle', '<li>Read the clue: what today’s compound looks like in real life.</li><li>Tap the elements you think it’s made of on the table.</li><li>Press Check. Each one turns <span class="alpt-grules__ex is-hit">green</span> if it’s in the compound, <span class="alpt-grules__ex is-near">orange</span> if it’s in the right family, or grey if it isn’t.</li><li>The table keeps your marks. Six tries, and a new compound every day.</li>' ],
			status: function () { return st.over ? ( st.win ? 'Done today: ' + st.tries.length + '/6' : 'Done today' ) : st.tries.length ? 'Playing: ' + st.tries.length + '/6' : 'New today'; },
			start: function () {
				ui.clue.innerHTML = '<small>Today’s compound · ' + word( n ) + ' elements</small>' + esc( ans[ 8 ] );
				st.tries.forEach( function ( t ) { t.forEach( function ( x ) { mark( x[ 0 ], x[ 1 ] ); } ); } );
				settle();
				var s = stat( 'dle' );
				ui.sub.innerHTML = 'Compoundle #' + puzzle + ( streak( s ) ? ' · <b>🔥 ' + streak( s ) + '-day streak</b>' : '' );
				if ( st.over && ! st.win ) { reveal( ans[ 2 ] ); }
				pick = st.over ? [] : found();
				draw();
				says( st.tries.length ? '' : 'Tap ' + word( n ) + ' tiles on the table.' );
				if ( st.over ) { finish( result() ); }
			},
			tap: function ( s ) {
				if ( st.over ) { return; }
				var i = pick.indexOf( s );
				if ( -1 !== i ) { pick.splice( i, 1 ); says( '' ); } else if ( pick.length < n ) {
					pick.push( s );
					says( tiles[ s ] && 'miss' === tiles[ s ].getAttribute( 'data-alpt-g' ) ? by[ s ][ 1 ] + ' wasn’t in it last time.' : '' );
				} else { shake(); says( 'That’s ' + word( n ) + ' already. Tap one in the bar to swap it.' ); }
				draw();
			},
			go: function () {
				if ( pick.length < n || st.over ) { shake(); return; }
				// Orange as in Wordle: only for a family the answer still has an element to find in, counted once each,
				// so it never points at the family of an element already found.
				var have = found();
				pick.forEach( function ( s ) { if ( -1 !== ans[ 2 ].indexOf( s ) && -1 === have.indexOf( s ) ) { have.push( s ); } } );
				var want = {};
				ans[ 2 ].forEach( function ( s ) { if ( -1 === have.indexOf( s ) ) { want[ by[ s ][ 2 ] ] = ( want[ by[ s ][ 2 ] ] || 0 ) + 1; } } );
				var g = pick.map( function ( s ) {
					var r = 'miss';
					if ( -1 !== ans[ 2 ].indexOf( s ) ) { r = 'hit'; } else if ( want[ by[ s ][ 2 ] ] ) { r = 'near'; want[ by[ s ][ 2 ] ]--; }
					mark( s, r );
					return [ s, r ];
				} );
				st.tries.push( g );
				settle();
				pick = found();
				var hits = g.filter( function ( x ) { return 'hit' === x[ 1 ]; } ).length;
				var near = g.filter( function ( x ) { return 'near' === x[ 1 ]; } ).length;
				if ( hits === n || 6 === st.tries.length ) {
					st.over = true; st.win = hits === n; pick = [];
					if ( ! st.win ) { reveal( ans[ 2 ] ); }
					record( 'dle', st.win ); save(); draw();
					setTimeout( function () { if ( mode === api ) { finish( result() ); } }, 600 );
					return;
				}
				save();
				says( hits === n - 1 ? 'So close: one to go.' : hits ? hits + ' in, ' + near + ' in the right family.' : near ? 'None in yet, but ' + near + ' in the right family.' : 'Cold. Try another family.' );
				draw();
				states();
			},
			hint: function () {
				if ( st.over ) { return; }
				var have = found();
				var left = ans[ 2 ].filter( function ( s ) { return -1 === have.indexOf( s ); } );
				if ( ! left.length ) { return; }
				if ( ! st.hints ) { st.hints = 1; save(); }
				says( 'Hint: one you still need is in ' + F[ by[ left[ 0 ] ][ 2 ] ] + '.' );
			}
		};
		return api;
	}() );

	// ---- Match it: ten definitions, four cards each, against the clock ----
	var match = ( function () {
		var r = rng( dayNo * 7919 + 13 );
		var set = shuffle( words, r ).slice( 0, 10 );
		var st = gameState( 'match', { res: [], score: 0, over: false, at: {} } );
		st.res = st.res.slice( 0, 10 ).map( Boolean );
		var LONG = 20000; // ms for each question
		var round = st.res.length, choices = [], left = 100, timer = null, next = null, halved = false, busy = false, paused = 0;
		// The clock is a deadline kept with the game, so closing the bar, switching game or reloading doesn't refill it.
		function msLeft() { return paused || ( st.at.end - Date.now() ); }
		function run() {
			clearInterval( timer );
			timer = setInterval( function () {
				left = Math.max( 0, msLeft() / LONG * 100 );
				ui.clock.firstChild.style.width = left + '%';
				if ( left <= 0 ) { answer( null ); }
			}, 100 );
		}
		function ask() {
			clearInterval( timer );
			if ( mode !== api ) { return; }
			if ( round >= set.length ) {
				if ( ! st.over ) { st.over = true; record( 'match', st.res.filter( Boolean ).length >= 5, st.score ); save(); }
				ui.sub.textContent = 'Match it #' + puzzle + ' · 10 of 10 · ' + st.score + ' points';
				return finish( result() );
			}
			var e = set[ round ];
			var same = shuffle( words.filter( function ( x ) { return x[ 2 ] === e[ 2 ] && x[ 0 ] !== e[ 0 ]; } ), rng( dayNo * 31 + round ) ).slice( 0, 3 );
			choices = shuffle( [ e ].concat( same ), rng( dayNo * 17 + round ) ).map( function ( x ) { return x[ 0 ]; } );
			// The same question as before (after closing the bar or a reload) keeps its clock and its hint.
			if ( st.at.round !== round || 'number' !== typeof st.at.end ) { st.at = { round: round, end: Date.now() + LONG, half: false }; save(); }
			halved = !! st.at.half; busy = false; paused = 0;
			ui.sub.textContent = 'Match it #' + puzzle + ' · ' + ( round + 1 ) + ' of 10 · ' + st.score + ' points';
			ui.clue.innerHTML = '<small>Which card is this? · ' + esc( F[ e[ 2 ] ] || '' ) + '</small>' + esc( blank( e[ 3 ], e[ 1 ] ) );
			ui.rows.innerHTML = '';
			drawSlots( choices, 4, choose );
			ui.slots.classList.add( 'is-choices' );
			ui.go.hidden = true;
			drawTries( round, 10 );
			says( '' );
			if ( halved ) { takeTwo(); }
			left = Math.max( 0, msLeft() / LONG * 100 ); ui.clock.hidden = false; ui.clock.firstChild.style.width = left + '%';
			if ( left <= 0 ) { return answer( null ); }
			run();
		}
		function takeTwo() {
			var wrong = choices.filter( function ( s ) { return s !== set[ round ][ 0 ]; } ).slice( 0, 2 );
			Array.prototype.forEach.call( ui.slots.querySelectorAll( 'button' ), function ( b, i ) { if ( -1 !== wrong.indexOf( choices[ i ] ) ) { b.disabled = true; b.classList.add( 'is-out' ); } } );
		}
		function choose( s ) { answer( s ); }
		function answer( s ) {
			if ( busy ) { return; }
			busy = true; clearInterval( timer );
			left = Math.max( 0, msLeft() / LONG * 100 );
			var e = set[ round ], ok = s === e[ 0 ];
			var pts = ok ? Math.round( ( 50 + left / 2 ) * ( halved ? 0.5 : 1 ) ) : 0;
			st.score += pts; st.res.push( ok ); st.at = {}; save();
			Array.prototype.forEach.call( ui.slots.querySelectorAll( 'button' ), function ( b, i ) {
				b.disabled = true;
				if ( choices[ i ] === e[ 0 ] ) { b.classList.add( 'is-right' ); } else if ( choices[ i ] === s ) { b.classList.add( 'is-wrong' ); }
			} );
			says( ok ? '+' + pts + ' · ' + e[ 1 ] : ( s ? 'Not ' + by[ s ][ 1 ] + '. ' : 'Out of time. ' ) + 'It was ' + e[ 1 ] + '.' );
			round++;
			ui.sub.textContent = 'Match it #' + puzzle + ' · ' + Math.min( round + 1, 10 ) + ' of 10 · ' + st.score + ' points';
			next = setTimeout( ask, ok ? 900 : 1800 );
		}
		function result() {
			var right = st.res.filter( Boolean ).length;
			return { key: 'match', head: st.score + ' points', name: right + ' of 10 matched' + ( right >= 5 ? '' : ' · 5 or more keeps your streak' ), grid: 'Match it #' + puzzle + ' ' + st.res.map( function ( x ) { return x ? '🟦' : '⬜'; } ).join( '' ) + ' ' + st.score };
		}
		var api = {
			key: 'match', board: false,
			won: function () { return st.res.filter( Boolean ).length >= 5; },
			rules: [ 'Match it', '<li>Read the definition. Its word is hidden.</li><li>Tap the card it describes, from the four in the bar. All four are from the same family, so read closely.</li><li>Faster answers score more. Ten a day; get 5 or more to keep your streak.</li><li>Hint takes away two wrong cards, for half points.</li><li>The clock waits while these rules are open.</li>' ],
			status: function () { return st.over ? 'Done today: ' + st.score + ' points' : st.res.length ? 'Playing: ' + st.res.length + '/10' : 'New today'; },
			start: function () { if ( st.over ) { return finish( result() ); } round = st.res.length; ask(); },
			stop: function () {
				clearInterval( timer ); clearTimeout( next );
				if ( paused ) { st.at.end = Date.now() + paused; paused = 0; save(); }
				// Mid-answer (the pause before the next question): the next question waits for the game to be opened again.
				ui.slots.classList.remove( 'is-choices' ); ui.go.hidden = false;
			},
			// The rules sheet stops the clock and starts it again where it was.
			pause: function () { if ( timer && ! busy && ! paused ) { paused = Math.max( 1, msLeft() ); clearInterval( timer ); timer = null; } },
			resume: function () { if ( paused && mode === api ) { st.at.end = Date.now() + paused; paused = 0; save(); run(); } },
			tap: function () {},
			go: function () {},
			hint: function () {
				if ( busy || halved || st.over ) { return; }
				halved = true; st.at.half = true; save();
				takeTwo();
				says( 'Two taken away. Half points now.' );
			}
		};
		return api;
	}() );

	// ---- Mystery word: one hidden word; every wrong guess gives another clue ----
	var mystery = ( function () {
		var e = pickFor( words, 9001 );
		if ( ! e ) { return null; }
		var st = gameState( 'mystery', { shown: 1, wrong: [], over: false, win: false, hints: 0 } );
		st.wrong = st.wrong.filter( function ( s ) { return by[ s ]; } ).slice( 0, 5 );
		st.shown = Math.min( 5, Math.max( 1, st.shown ) );
		// The definition's first sentence, or all of it when that sentence is too short to be a clue (such as "GPU:").
		var full = blank( e[ 3 ], e[ 1 ] ), cut = full.search( /\.(\s|$)/ );
		var first = -1 === cut || cut < 40 ? full : full.slice( 0, cut + 1 );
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
			return { key: 'mystery', head: st.win ? ( 1 === st.shown ? 'First clue!' : 'Got it!' ) : 'Next time!', name: '<b>' + esc( e[ 1 ] ) + '</b> (' + esc( e[ 0 ] ) + '): ' + esc( e[ 3 ] ), grid: 'Mystery word #' + puzzle + ' ' + ( st.win ? st.shown : 'X' ) + '/5\n' + '🟥'.repeat( st.wrong.length ) + '💡'.repeat( st.hints ) + ( st.win ? '🟩' : '' ) };
		}
		return {
			key: 'mystery', board: true,
			won: function () { return st.win; },
			rules: [ 'Mystery word', '<li>One word on the table is hidden today.</li><li>Read the clue and tap the card you think it is, then Guess.</li><li>Each wrong guess fades that card and gives you another clue. Five guesses.</li><li>Fewer clues, better score. A new word every day.</li>' ],
			status: function () { return st.over ? ( st.win ? 'Done today: ' + st.shown + ' clue' + ( 1 === st.shown ? '' : 's' ) : 'Done today' ) : st.wrong.length ? 'Playing: clue ' + st.shown : 'New today'; },
			start: function () {
				st.wrong.forEach( function ( s ) { mark( s, 'miss' ); } );
				if ( st.win ) { mark( e[ 0 ], 'hit' ); } else if ( st.over ) { reveal( [ e[ 0 ] ] ); }
				draw();
				says( st.wrong.length ? '' : 'Tap the card you think it is.' );
				if ( st.over ) { finish( result() ); }
			},
			tap: function ( s ) {
				if ( st.over ) { return; }
				// A card already guessed wrong can't be guessed again (it would give a clue for nothing).
				if ( -1 !== st.wrong.indexOf( s ) ) { shake(); says( 'You’ve tried ' + by[ s ][ 1 ] + '. Pick another card.' ); return; }
				pick = [ s ]; says( '' ); draw();
			},
			go: function () {
				var s = pick[ 0 ];
				if ( ! s || st.over ) { return; }
				pick = [];
				if ( s === e[ 0 ] ) {
					st.over = true; st.win = true; mark( s, 'hit' ); record( 'mystery', true ); save(); draw();
					return finish( result() );
				}
				if ( -1 !== st.wrong.indexOf( s ) ) { return; }
				st.wrong.push( s );
				mark( s, 'miss' );
				if ( st.wrong.length >= 5 ) {
					st.over = true; reveal( [ e[ 0 ] ] ); record( 'mystery', false ); save(); draw();
					return finish( result() );
				}
				var more = st.shown < 5;
				st.shown = Math.min( st.shown + 1, 5 ); save();
				says( 'Not ' + by[ s ][ 1 ] + '. ' + ( more ? 'Another clue above.' : 'No more clues: ' + ( 5 - st.wrong.length ) + ' guess' + ( 4 === st.wrong.length ? '' : 'es' ) + ' left.' ) );
				draw();
				states();
			},
			hint: function () { if ( st.over || st.shown >= 5 ) { return; } st.shown++; st.hints = ( st.hints || 0 ) + 1; save(); draw(); says( 'Extra clue. It counts towards your score.' ); }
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
		if ( m.pause ) { m.pause(); }
		rulesCard.innerHTML = '<h3 id="alpt-grules-title">How to play ' + esc( m.rules[ 0 ] ) + '</h3><ol>' + m.rules[ 1 ] + '</ol><button type="button" class="alpt-gbar__go" data-alpt-grules-ok>Play</button>';
		rulesBox.hidden = false;
		rulesCard.querySelector( '[data-alpt-grules-ok]' ).addEventListener( 'click', closeRules );
		rulesCard.querySelector( '[data-alpt-grules-ok]' ).focus( { preventScroll: true } );
	}
	function closeRules() {
		if ( rulesBox.hidden ) { return; }
		rulesBox.hidden = true;
		// Back to where the player was, without scrolling: opened from Play down the page, that's the bar's own tab,
		// so the page stays on the table.
		var to = rulesFrom && bar.contains( rulesFrom ) && ! rulesFrom.hidden ? rulesFrom : bar.querySelector( '[data-alpt-g-tab][aria-selected="true"]' );
		if ( to && to.focus ) { to.focus( { preventScroll: true } ); }
		if ( mode && mode.resume ) { mode.resume(); }
	}
	// Another dialog open on the page (a card's "Show to class" board, Find Santa's board, a picture): Escape is its.
	function otherDialog() {
		return Array.prototype.some.call( document.querySelectorAll( '[aria-modal="true"], dialog[open]' ), function ( d ) {
			return ! rulesBox.contains( d ) && d.getClientRects().length > 0;
		} ) || !! document.fullscreenElement;
	}
	rulesBox.addEventListener( 'click', function ( ev ) { if ( ev.target === rulesBox ) { closeRules(); } } );
	document.addEventListener( 'keydown', function ( ev ) {
		if ( 'Escape' !== ev.key ) { return; }
		if ( ! rulesBox.hidden ) { closeRules(); } else if ( ! bar.hidden && ! ev.defaultPrevented && ! ev.target.closest( 'input, textarea, .alpt-board, dialog' ) && ! otherDialog() ) { close(); }
	} );

	// ---- Opening and closing ----
	function states() {
		Object.keys( games ).forEach( function ( k ) {
			var g = games[ k ], status = g.status(), done = 0 === status.indexOf( 'Done' ), lost = done && g.won && ! g.won();
			var badge = bar.querySelector( '[data-alpt-g-state="' + k + '"]' );
			if ( badge ) { badge.className = 'alpt-gbar__state' + ( done ? ' is-done' + ( lost ? ' is-lost' : '' ) : 'New today' === status ? ' is-new' : '' ); badge.textContent = done ? ( lost ? '✗' : '✓' ) : ''; badge.setAttribute( 'aria-label', ' ' + status ); }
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
		if ( ! freshOrReload() ) { return; }
		if ( mode && mode.stop ) { mode.stop(); }
		clearTiles();
		clearInterval( tick );
		mode = games[ key ];
		hintBtn.hidden = false;
		// A filter or search could be hiding the tile the game needs.
		if ( mode.board ) { root.dispatchEvent( new CustomEvent( 'alpt:clear-filters' ) ); }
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
		clearInterval( tick );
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
		// Folded, the bar steps aside: a tap opens the card as usual (to read it, or to play Find Santa).
		if ( ! mode || ! mode.board || bar.hidden || bar.classList.contains( 'is-min' ) ) { return; }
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
	// Back to a tab left open past midnight, or after this page saved progress in another tab: reload it.
	document.addEventListener( 'visibilitychange', function () { if ( ! document.hidden ) { freshOrReload(); } } );
	// A shared result links to #alpt-games-dle (or -match, -mystery): open that game, once the page has laid out.
	// Plain #alpt-games shows the games section.
	var hash = /^#alpt-games(?:-(dle|match|mystery))?$/.exec( window.location.hash );
	if ( hash ) {
		var go = function () { if ( hash[ 1 ] && games[ hash[ 1 ] ] ) { play( hash[ 1 ] ); } else { section.scrollIntoView( { block: 'start' } ); } };
		if ( 'complete' === document.readyState ) { setTimeout( go, 50 ); } else { window.addEventListener( 'load', function () { setTimeout( go, 50 ); } ); }
	}
}() );
