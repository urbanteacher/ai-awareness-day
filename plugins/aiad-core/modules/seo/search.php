<?php
/**
 * Search rankings: page titles and descriptions that say what the site is about, and the
 * "AI literacy for schools" guide page.
 *
 * The homepage's <title> was "AI Awareness Day – Keep Humans in the Loop": nothing a teacher would search for. Its
 * share title read "AI Awareness Day 2027 — AI Awareness Day 2027", because the SEO settings were copied from the
 * Customizer's hero, whose "date" field holds the title. Pages fell back to the tagline as their description.
 *
 * @package AIAD_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The day itself, as the share title and share message show it.
 */
const AIAD_SEO_EVENT_DATE = 'Thursday 29 April 2027';

/**
 * The guide page's slug.
 */
const AIAD_SEO_GUIDE_SLUG = 'ai-literacy-for-uk-schools';

/**
 * The homepage's <title> and share title: the name, then the search phrase.
 */
function aiad_seo_home_title(): string {
	return __( 'AI Awareness Day 2027 | AI Literacy for Schools', 'aiad-core' );
}

/**
 * The homepage description, used when the setting still holds the text copied from the Customizer.
 */
function aiad_seo_home_description(): string {
	return __( 'Free AI literacy for schools: lessons, assemblies, debates and the AI Literacy Periodic Table. Join AI Awareness Day on Thursday 29 April 2027.', 'aiad-core' );
}

/**
 * Repair the two SEO settings the Customizer copy got wrong, once. A value someone has typed in since is kept.
 */
function aiad_seo_repair_settings(): void {
	if ( get_option( 'aiad_seo_search_repair' ) ) {
		return;
	}
	$saved = get_option( 'aiad_seo', null );
	if ( is_array( $saved ) ) {
		$date = trim( (string) ( $saved['event_date'] ?? '' ) );
		if ( '' === $date || false !== stripos( $date, 'AI Awareness Day' ) ) {
			$saved['event_date'] = AIAD_SEO_EVENT_DATE;
		}
		$desc = trim( (string) ( $saved['home_description'] ?? '' ) );
		if ( '' === $desc || str_starts_with( $desc, 'National AI Awareness Day is a nationwide campaign' ) ) {
			$saved['home_description'] = aiad_seo_home_description();
		}
		update_option( 'aiad_seo', $saved );
	}
	update_option( 'aiad_seo_search_repair', 1 );
}

/**
 * Take "UK" out of the guide page and the saved homepage description, once. They were first saved as "AI literacy
 * for UK schools"; the page keeps its address so links and Google's queue still find it.
 */
function aiad_seo_drop_uk(): void {
	if ( get_option( 'aiad_seo_drop_uk' ) ) {
		return;
	}
	$swap = static fn( string $s ): string => str_replace(
		array( 'for UK Schools', 'for UK schools', 'in UK schools', 'for a UK school' ),
		array( 'for Schools', 'for schools', 'in schools', 'for a school' ),
		$s
	);
	$saved = get_option( 'aiad_seo', null );
	if ( is_array( $saved ) && isset( $saved['home_description'] ) ) {
		$saved['home_description'] = $swap( (string) $saved['home_description'] );
		update_option( 'aiad_seo', $saved );
	}
	$page = get_page_by_path( AIAD_SEO_GUIDE_SLUG );
	if ( $page ) {
		wp_update_post(
			wp_slash(
			array(
				'ID'           => $page->ID,
				'post_title'   => $swap( $page->post_title ),
				'post_excerpt' => $swap( $page->post_excerpt ),
				'post_content' => $swap( $page->post_content ),
			)
			)
		);
	}
	update_option( 'aiad_seo_drop_uk', 1 );
}
add_action( 'init', 'aiad_seo_drop_uk', 60 );
add_action( 'init', 'aiad_seo_repair_settings', 5 );

/**
 * The browser tab and search result title for the homepage and the guide.
 *
 * @param string $title Title so far (empty unless another filter set one).
 */
function aiad_seo_document_title( string $title ): string {
	if ( is_front_page() ) {
		return aiad_seo_home_title();
	}
	if ( is_page( AIAD_SEO_GUIDE_SLUG ) ) {
		return __( 'AI Literacy for Schools: A Free Guide | AI Awareness Day', 'aiad-core' );
	}
	return $title;
}
add_filter( 'pre_get_document_title', 'aiad_seo_document_title', 15 );

/**
 * Hand-written search titles and descriptions for pages Google shows often but few people click
 * (Search Console, September to November 2026). Keyed by path; the page's own title and text are unchanged.
 *
 * @return array<string, array{0: string, 1: string}> Path => [ title, description ].
 */
function aiad_seo_search_copy(): array {
	return array(
		// 8 impressions in three months: nobody searches "AI literacy periodic table", but "ai buzzwords" brings
		// 1,600 impressions to the 15-buzzword post. The table is 142 buzzwords, so its search copy says so.
		'/ai-literacy-periodic-table/' => array(
			__( '142 AI Buzzwords Explained: The AI Literacy Periodic Table', 'aiad-core' ),
			__( 'Every AI buzzword in plain English: 142 illustrated terms from chatbots to agentic AI, with class questions, games and lessons. Free for schools.', 'aiad-core' ),
		),
		// 11,000 impressions at position 4.4, 0.4% clicked: searches for "who's behind the screen".
		'/resources/whos-really-behind-the-screen/' => array(
			__( 'Who’s Behind the Screen? A 5-Minute Deepfake Lesson | AI Awareness Day', 'aiad-core' ),
			__( 'Free 5-minute lesson on deepfakes and AI image abuse, with slides, teacher notes and safeguarding tips, so students can check who is behind the screen.', 'aiad-core' ),
		),
		'/timeline/english-premier-league/' => array(
			__( 'How the Premier League Uses AI | AI Awareness Day', 'aiad-core' ),
			__( 'How AI tracks players, predicts injuries, scouts talent and checks big refereeing calls in the Premier League, and why football is a great way into AI.', 'aiad-core' ),
		),
		'/resources/how-ai-uses-our-drinking-water-bbc/' => array(
			__( 'How Does AI Use Water? A BBC Video Lesson | AI Awareness Day', 'aiad-core' ),
			__( 'Free 16-minute lesson built on the BBC video: how data centres use water to cool AI, why it matters for water security, and questions for class debate.', 'aiad-core' ),
		),
		'/from-partners/' => array(
			__( 'Free AI Games and Activities for Schools | AI Awareness Day', 'aiad-core' ),
			__( 'Free AI games, quests and classroom activities from Google, the BBC, Microsoft and other trusted organisations, by theme, session length and format.', 'aiad-core' ),
		),
		'/timeline/ai-tutors/' => array(
			__( 'AI Tutors in Schools: Hope or Hype? | AI Awareness Day', 'aiad-core' ),
			__( 'AI tutors promise personal help for every pupil, and the government is backing them. What past edtech promises teach us, and what to ask first.', 'aiad-core' ),
		),
		'/timeline/parent-tips/' => array(
			__( '5 Tips to Help Your Child Use AI Well | AI Awareness Day', 'aiad-core' ),
			__( 'Five practical tips for parents: teach your child to prompt AI well, explore it together, and spot the signs of an unhealthy bond with a chatbot.', 'aiad-core' ),
		),
		'/timeline/is-ai-killing-computer-science-in-uk-schools/' => array(
			__( 'Is AI Killing Computer Science? What the Data Says | AI Awareness Day', 'aiad-core' ),
			__( 'GCSE Computing entries fell 7% in 2026, but the data points to the curriculum, not fear of AI. What the Ofqual, BCS and Royal Society figures show.', 'aiad-core' ),
		),
	);
}

/**
 * The hand-written search copy for the current request, if it has any.
 *
 * @return array{0: string, 1: string}|null
 */
function aiad_seo_current_search_copy(): ?array {
	if ( is_admin() || is_feed() ) {
		return null;
	}
	$path = (string) wp_parse_url( add_query_arg( array() ), PHP_URL_PATH );
	$path = trailingslashit( '/' . ltrim( $path, '/' ) );
	return aiad_seo_search_copy()[ $path ] ?? null;
}

/**
 * @param string $title Title so far.
 */
function aiad_seo_search_copy_title( string $title ): string {
	$copy = aiad_seo_current_search_copy();
	return $copy ? $copy[0] : $title;
}
add_filter( 'pre_get_document_title', 'aiad_seo_search_copy_title', 16 );

/**
 * @param array<string, mixed> $data Share and search data.
 * @return array<string, mixed>
 */
function aiad_seo_search_copy_og( array $data ): array {
	$copy = aiad_seo_current_search_copy();
	if ( $copy ) {
		$data['title']       = $copy[0];
		$data['description'] = $copy[1];
	}
	return $data;
}
add_filter( 'aiad_og_data', 'aiad_seo_search_copy_og' );

/**
 * Tell search engines the Periodic Table is a glossary: one DefinedTermSet of all 142 terms, each pointing at its
 * definition in the page's glossary (#alpt-…).
 */
function aiad_seo_literacy_table_schema(): void {
	if ( ! function_exists( 'aiad_is_literacy_table_page' ) || ! aiad_is_literacy_table_page() || ! function_exists( 'aiad_literacy_elements' ) ) {
		return;
	}
	$url   = function_exists( 'aiad_literacy_table_url' ) ? aiad_literacy_table_url() : home_url( '/ai-literacy-periodic-table/' );
	$set   = $url . '#glossary';
	$terms = array();
	foreach ( aiad_literacy_elements() as $el ) {
		$terms[] = array(
			'@type'            => 'DefinedTerm',
			'@id'              => $url . '#' . $el['id'],
			'name'             => $el['name'],
			'termCode'         => $el['sym'],
			'description'      => wp_strip_all_tags( (string) $el['def'] ),
			'url'              => $url . '#' . $el['id'],
			'inDefinedTermSet' => array( '@id' => $set ),
		);
	}
	$schema = array(
		'@context'       => 'https://schema.org',
		'@type'          => 'DefinedTermSet',
		'@id'            => $set,
		'name'           => __( 'The AI Literacy Periodic Table: 142 AI buzzwords explained', 'aiad-core' ),
		'description'    => __( 'Every AI buzzword in plain English, from chatbots to agentic AI, for teachers and students.', 'aiad-core' ),
		'url'            => $url,
		'inLanguage'     => 'en-GB',
		'isAccessibleForFree' => true,
		'educationalUse' => __( 'AI literacy', 'aiad-core' ),
		'audience'       => array( '@type' => 'EducationalAudience', 'educationalRole' => 'teacher' ),
		'publisher'      => array( '@type' => 'Organization', 'name' => 'AI Awareness Day', 'url' => home_url( '/' ) ),
		'hasDefinedTerm' => $terms,
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'aiad_seo_literacy_table_schema', 30 );

/**
 * The 15 AI Buzzwords post is the site's second-best page on Google for "ai buzzwords". Point its readers, and the
 * search weight it carries, at the full table of 142, before the 15-card glossary.
 *
 * @param string $content Post content.
 */
function aiad_seo_buzzwords_table_card( string $content ): string {
	if ( ! is_singular( 'timeline' ) || ! in_the_loop() || ! is_main_query() || '15-ai-buzzwords-teachers-2026' !== get_post_field( 'post_name', get_the_ID() ) ) {
		return $content;
	}
	if ( ! function_exists( 'aiad_literacy_table_url' ) || str_contains( $content, 'aiad-bz-table-card' ) ) {
		return $content;
	}
	$card = '<aside class="aiad-bz-table-card" style="margin:1.5rem 0;padding:1.1rem 1.25rem;border:2px solid #231F20;background:#F6F4ED;box-shadow:6px 6px 0 #FF7038">'
		. '<p style="margin:0 0 .35rem;font-weight:700;font-size:1.1rem">' . esc_html__( 'Want all of them? Here are 142 AI buzzwords, explained.', 'aiad-core' ) . '</p>'
		. '<p style="margin:0 0 .75rem">' . esc_html__( 'The AI Literacy Periodic Table sets out every AI buzzword teachers hear, from chatbots to agentic AI: 142 illustrated terms in plain English, with a question for class on each, games and ready-made lessons. Free.', 'aiad-core' ) . '</p>'
		. '<p style="margin:0"><a href="' . esc_url( aiad_literacy_table_url() ) . '" style="display:inline-block;padding:.55rem 1rem;background:#231F20;color:#fff;font-weight:700;text-decoration:none">' . esc_html__( 'See all 142 AI buzzwords →', 'aiad-core' ) . '</a></p>'
		. '</aside>';
	$at = strpos( $content, '<div class="wp-block-aiad-buzzwords' );
	return false === $at ? $card . $content : substr_replace( $content, $card, $at, 0 );
}
add_filter( 'the_content', 'aiad_seo_buzzwords_table_card', 20 );

/**
 * A page whose own title already ends with the site name ("National Survey 2026 — AI Awareness Day") would
 * otherwise get it twice.
 *
 * @param array<string, string> $parts Title parts.
 * @return array<string, string>
 */
function aiad_seo_title_without_repeated_name( array $parts ): array {
	if ( isset( $parts['title'], $parts['site'] ) && '' !== $parts['site'] ) {
		$parts['title'] = (string) preg_replace( '/\s*[—–|-]\s*' . preg_quote( $parts['site'], '/' ) . '\s*$/u', '', $parts['title'] );
	}
	return $parts;
}
add_filter( 'document_title_parts', 'aiad_seo_title_without_repeated_name' );

/**
 * The guide's text, in blocks. Every claim is about what this site offers; the AI Awareness Day 2027 message is "Keep Humans in the Loop".
 */
function aiad_seo_guide_content(): string {
	$home  = esc_url( home_url( '/' ) );
	$table = esc_url( home_url( '/ai-literacy-periodic-table/' ) );
	$conv  = esc_url( home_url( '/national-conversation/' ) );
	$res   = esc_url( home_url( '/resources/' ) );
	$tools = esc_url( home_url( '/ai-tools/' ) );
	$check = esc_url( home_url( '/how-to-check-ai-answers/' ) );
	$think = esc_url( home_url( '/think-first-prompt-second/' ) );
	$spriv = esc_url( home_url( '/student-ai-privacy-guide/' ) );
	$tpriv = esc_url( home_url( '/teacher-ai-privacy-guide/' ) );
	$verif = esc_url( home_url( '/teacher-ai-verification-framework/' ) );
	$assess = esc_url( home_url( '/teacher-ai-assessment-guide/' ) );
	$policy = esc_url( home_url( '/ai-policy-generator/' ) );
	$gov   = esc_url( home_url( '/school-ai-governance/' ) );
	$dfe   = esc_url( home_url( '/dfe-ai-compliance-checklist/' ) );
	$talk  = esc_url( home_url( '/talking-to-children-about-ai/' ) );
	$psafe = esc_url( home_url( '/parent-ai-safety/' ) );
	$deep  = esc_url( home_url( '/parent-deepfake-awareness/' ) );

	$p  = static fn( string $html ): string => "<!-- wp:paragraph -->\n<p>{$html}</p>\n<!-- /wp:paragraph -->\n\n";
	$h2 = static fn( string $text ): string => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">{$text}</h2>\n<!-- /wp:heading -->\n\n";
	$ul = static function ( array $items ): string {
		$li = '';
		foreach ( $items as $item ) {
			$li .= "<!-- wp:list-item -->\n<li>{$item}</li>\n<!-- /wp:list-item -->\n";
		}
		return "<!-- wp:list -->\n<ul class=\"wp-block-list\">{$li}</ul>\n<!-- /wp:list -->\n\n";
	};

	return $p( 'Pupils already use AI at home, for homework and on their phones. AI literacy is what lets them use it well: knowing what it is, questioning what it tells them, and using it wisely. This guide sets out what AI literacy means for a school and where to find free resources to teach it, from primary to post-16. The message for AI Awareness Day 2027 is simple: <strong>keep humans in the loop</strong>.' )
		. $h2( 'Start here: the AI Literacy Periodic Table' )
		. $p( 'The <a href="' . $table . '"><strong>AI Literacy Periodic Table</strong></a> is the most complete AI literacy resource for schools, and it is free. It sets out 142 AI terms as a periodic table, in seven families, from the foundations of AI to generative AI, autonomous agents and the rules that govern them. Every term is illustrated and explained in plain English for teachers and students.' )
		. $ul(
			array(
				'<strong>Definitions that go further:</strong> every term has a plain-English definition, the issues it raises, the terms it connects to and a question to ask the class.',
				'<strong>Images and animation:</strong> illustrated cards for every term, and a timeline you can play to watch the words of AI arrive year by year.',
				'<strong>Interactive games:</strong> daily puzzles that use the table as the board (Compoundle, Match it and Mystery word), with the same puzzles for everyone each day so a class can compare results.',
				'<strong>The compound challenge:</strong> combine elements to discover 56 compounds, the AI systems people use every day, at levels from primary upwards, each with a question to debate.',
				'<strong>Ready for the classroom:</strong> a word of the week to show the class, activities from 5 to 50 minutes, ready-made lessons, and cards and a poster to print for a display board.',
			)
		)
		. $p( '<a href="' . $table . '">Open the AI Literacy Periodic Table</a>' )
		. $h2( 'What is AI literacy?' )
		. $p( 'AI literacy is more than knowing the words. It means understanding how AI tools work, what they get wrong, the questions they raise about fairness, privacy and truth, and when a human needs to stay in the loop. It comes down to three things:' )
		. $ul(
			array(
				'<strong>Know it:</strong> what AI is, how it learns from data and why it can sound sure and still be wrong.',
				'<strong>Question it:</strong> checking answers, spotting deepfakes and noticing bias.',
				'<strong>Use it wisely:</strong> thinking first, keeping personal data out of AI tools and being honest about AI help in schoolwork.',
			)
		)
		. $h2( 'Why AI literacy matters in schools' )
		. $p( 'AI now shapes what pupils read, watch and hand in. Without AI literacy they can take a made-up fact as true, share personal details with a chatbot or let AI do the thinking that homework is meant to build. Staff need it too: to check AI-made teaching materials, to protect pupil data and to keep assessment fair.' )
		. $h2( 'More free AI literacy resources for teachers' )
		. $ul(
			array(
				'<a href="' . $res . '">Lessons and assemblies</a>: lesson starters, activities and assembly materials for every key stage.',
				'<a href="' . $conv . '">The National AI Conversation</a>: students question and debate AI, from five minutes in class to judged debates between schools, for primary, secondary and post-16.',
				'<a href="' . $tools . '">AI tools for teachers</a>: tools for audio and video, content, images and design, and interactive demos.',
			)
		)
		. $h2( 'Guides for students' )
		. $ul(
			array(
				'<a href="' . $check . '">How to check AI answers</a>: spot when AI is wrong.',
				'<a href="' . $think . '">Think First, Prompt Second</a>: use AI without losing independent learning.',
				'<a href="' . $spriv . '">Student AI privacy guide</a>: what never to share with an AI tool.',
			)
		)
		. $h2( 'Guides for teachers and school leaders' )
		. $ul(
			array(
				'<a href="' . $verif . '">Teacher AI verification framework</a> and <a href="' . $tpriv . '">teacher AI privacy guide</a>.',
				'<a href="' . $assess . '">AI and assessment</a>: assessment integrity and JCQ expectations.',
				'<a href="' . $policy . '">School AI policy</a>, <a href="' . $gov . '">AI governance</a> and the <a href="' . $dfe . '">DfE AI compliance checklist</a>.',
			)
		)
		. $h2( 'Guides for parents' )
		. $ul(
			array(
				'<a href="' . $talk . '">Talking to children about AI</a>.',
				'<a href="' . $psafe . '">Keeping children safe with AI</a> and <a href="' . $deep . '">deepfake awareness</a>.',
			)
		)
		. $h2( 'Take part in AI Awareness Day 2027' )
		. $p( 'AI Awareness Day is a national day for schools on <strong>Thursday 29 April 2027</strong>. The model is simple: your school commits to one AI literacy activity, such as a lesson, an assembly or a debate, and every resource here is free. <a href="' . $home . '">Find out how to take part</a>.' );
}

/**
 * Create the guide page once.
 */
function aiad_seo_maybe_create_guide_page(): void {
	if ( get_option( 'aiad_seo_guide_page_created' ) ) {
		return;
	}
	$existing = get_page_by_path( AIAD_SEO_GUIDE_SLUG );
	if ( $existing ) {
		update_option( 'aiad_seo_guide_page_created', $existing->ID );
		return;
	}
	$page_id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => __( 'AI Literacy for Schools', 'aiad-core' ),
			'post_name'    => AIAD_SEO_GUIDE_SLUG,
			'post_excerpt' => __( 'What AI literacy means for schools, starting with the free AI Literacy Periodic Table: 142 illustrated AI terms, interactive games and ready-made lessons.', 'aiad-core' ),
			'post_content' => aiad_seo_guide_content(),
		)
	);
	if ( $page_id && ! is_wp_error( $page_id ) ) {
		update_option( 'aiad_seo_guide_page_created', $page_id );
	}
}
add_action( 'init', 'aiad_seo_maybe_create_guide_page', 50 );

/**
 * The guide is on the plain page template, whose links carry no colour and whose title sits under the fixed header.
 * Give it a readable measure, visible links in the deep brand colour, and room under the header.
 */
function aiad_seo_guide_styles(): void {
	if ( ! aiad_seo_is_guide_page() ) {
		return;
	}
	$css = '.aiad-guide .page-default{padding-top:calc(79px + clamp(1.5rem,4vw,3rem))}'
		. '.aiad-guide .page-default__inner article{max-width:46rem;margin-inline:auto}'
		. '.aiad-guide .entry-content{font-size:1.0625rem;line-height:1.65}'
		. '.aiad-guide .entry-content h2{margin:2.25rem 0 .75rem}'
		. '.aiad-guide .entry-content p,.aiad-guide .entry-content ul{margin:0 0 1rem}'
		. '.aiad-guide .entry-content ul{padding-left:1.25rem}'
		. '.aiad-guide .entry-content li{margin-bottom:.4rem}'
		. '.aiad-guide .entry-content a{color:var(--a27-deep,#006A7D);text-decoration:underline;text-underline-offset:.15em;font-weight:600}'
		. '.aiad-guide .entry-content a:hover,.aiad-guide .entry-content a:focus-visible{color:var(--a27-ink,#231F20)}'
		// Coming soon: The AI Pedagogy.
		. '.aiad-guide .aiad-guide-soon{display:flex;flex-direction:column;margin:2.5rem 8px 2.5rem 0;padding:clamp(1.25rem,3vw,1.75rem);border:2px solid var(--a27-ink,#231F20);background:#FFFFFF;box-shadow:8px 8px 0 var(--a27-smart,#FF7038)}'
		. '.aiad-guide .entry-content .aiad-guide-soon__sticker{margin:0 0 .85rem;background:var(--a27-smart,#FF7038);color:var(--a27-ink,#231F20)}'
		. '.aiad-guide .entry-content .aiad-guide-soon__title{margin:0 0 .5rem}'
		. '.aiad-guide .entry-content .aiad-guide-soon__text:last-child{margin-bottom:0}'
		. '.aiad-guide .entry-content .aiad-guide-soon__lede{font-size:1.15rem;font-weight:600;line-height:1.45}'
		. '.aiad-guide .entry-content .aiad-guide-soon__line{list-style:none;display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:.5rem;margin:.5rem 0 1.5rem;padding:0;counter-reset:none}'
		. '.aiad-guide .aiad-guide-soon__line li{position:relative;margin:0;padding:.6rem .7rem;border:2px solid var(--a27-ink,#231F20);background:var(--a27-cream,#F6F4ED);font-size:.85rem;line-height:1.3}'
		. '.aiad-guide .aiad-guide-soon__line li:not(:last-child)::after{content:"→";position:absolute;right:-.55rem;top:50%;transform:translateY(-50%);font-weight:700;z-index:1}'
		. '.aiad-guide .aiad-guide-soon__line li.is-next{background:var(--a27-smart,#FF7038)}'
		. '.aiad-guide .aiad-guide-soon__line span{display:block;font-size:.75rem;font-weight:700;letter-spacing:.06em}'
		. '.aiad-guide .aiad-guide-soon__line b{display:block;margin:.15rem 0}'
		. '.aiad-guide .aiad-guide-soon__line i{display:block;font-style:normal}'
		. '.aiad-guide .aiad-guide-soon__line em{display:block;margin-top:.4rem;font-size:.72rem;font-style:normal;font-weight:700;letter-spacing:.02em}'
		. '.aiad-guide .aiad-guide-soon__line li.is-own{border-style:dashed}'
		. '.aiad-guide .aiad-guide-soon__line li.is-published{background:#FFFFFF}'
		. '.aiad-guide .entry-content .aiad-guide-soon__pillars{list-style:none;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem;margin:0 0 1.25rem;padding:0}'
		. '.aiad-guide .aiad-guide-soon__pillars li{margin:0;padding:1rem;border-top:6px solid var(--a27-smart,#FF7038);background:var(--a27-cream,#F6F4ED)}'
		. '.aiad-guide .entry-content .aiad-guide-soon__pillars h4{margin:0 0 .35rem;font-size:1.15rem}'
		. '.aiad-guide .aiad-guide-soon__pillars h4 span{display:inline-grid;place-items:center;width:1.6rem;height:1.6rem;margin-right:.25rem;border-radius:50%;background:var(--a27-ink,#231F20);color:#FFFFFF;font-size:.85rem}'
		. '.aiad-guide .entry-content .aiad-guide-soon__pillars p{margin:0 0 .5rem;font-size:.95rem;line-height:1.5}'
		. '.aiad-guide .entry-content .aiad-guide-soon__pillars p:last-child{margin-bottom:0}'
		. '.aiad-guide .entry-content .aiad-guide-soon__q{font-weight:700}'
		. '.aiad-guide .aiad-guide-soon__field{margin:.25rem 0 .5rem}'
		. '.aiad-guide .entry-content .aiad-guide-soon__field p{margin:0 0 .5rem;font-size:.9rem;color:#5B5654}'
		. '.aiad-guide .entry-content .aiad-guide-soon__field ul{list-style:none;display:flex;flex-wrap:wrap;gap:.35rem;margin:0 0 .85rem;padding:0}'
		. '.aiad-guide .entry-content .aiad-guide-soon__field li{margin:0;padding:.2rem .55rem;border:1px solid #C9C4BA;border-radius:999px;font-size:.78rem;line-height:1.3;color:#5B5654;background:#FFFFFF}'
		. '.aiad-guide .entry-content .aiad-guide-soon__group{margin:1.25rem 0 .75rem;font-size:1.2rem}'
		. '.aiad-guide .entry-content .aiad-guide-soon__note{margin:-.25rem 0 1.25rem;padding:.75rem 1rem;border:2px dashed var(--a27-ink,#231F20);font-size:.95rem}'
		. '.aiad-guide .aiad-guide-soon__promise{margin:0 0 1rem;padding:.25rem 0 .25rem 1rem;border-left:6px solid var(--a27-smart,#FF7038)}'
		. '.aiad-guide .entry-content .aiad-guide-soon__promise p{margin:0;font-size:1.2rem;font-weight:700;line-height:1.4}'
		. '@media (max-width:640px){.aiad-guide .entry-content .aiad-guide-soon__line{grid-template-columns:1fr 1fr;gap:.75rem}.aiad-guide .aiad-guide-soon__line li::after{display:none}.aiad-guide .entry-content .aiad-guide-soon__pillars{grid-template-columns:1fr}}'
		// More free guides: links to the other guides, above the band.
		. '.aiad-guide .entry-content .aiad-toolkit-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(16rem,100%),1fr));gap:1rem;margin:0 0 2.5rem;padding:0;list-style:none}'
		. '.aiad-guide .entry-content .aiad-toolkit-card{margin:0}'
		. '.aiad-guide .entry-content .aiad-toolkit-card a{display:flex;flex-direction:column;gap:.35rem;height:100%;padding:1.1rem 1.25rem 1.25rem;border:2px solid var(--a27-ink,#231F20);background:#fff;color:var(--a27-ink,#231F20);font-weight:400;text-decoration:none}'
		. '.aiad-guide .entry-content .aiad-toolkit-card a:hover,.aiad-guide .entry-content .aiad-toolkit-card a:focus-visible{background:var(--a27-ink,#231F20);color:var(--a27-cream,#F6F4ED)}'
		. '.aiad-guide .entry-content .aiad-toolkit-card a:focus-visible{outline:3px solid var(--a27-safe-deep,#006A7D);outline-offset:3px}'
		. '.aiad-toolkit-card__who{font-size:.75rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--a27-safe-deep,#006A7D)}'
		. '.aiad-toolkit-card a:hover .aiad-toolkit-card__who,.aiad-toolkit-card a:focus-visible .aiad-toolkit-card__who{color:var(--a27-responsible,#63DF93)}'
		. '.aiad-toolkit-card__title{font-size:1.2rem;font-weight:700;line-height:1.25}'
		. '.aiad-toolkit-card__title::after{content:" →"}'
		. '.aiad-toolkit-card__text{font-size:.95rem;line-height:1.5}'
		. '.aiad-guide .aiad-guide-more{margin:3rem 0 0;padding:1.25rem 1.5rem;border:2px solid var(--a27-ink,#231F20);background:var(--a27-cream,#F6F4ED)}'
		. '.aiad-guide .entry-content .aiad-guide-more h2{margin:0 0 .75rem;font-size:1.25rem}'
		. '.aiad-guide .entry-content .aiad-guide-more ul{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(15rem,100%),1fr));gap:.4rem 1.5rem;margin:0;padding-left:1.1rem}'
		// The closing band, as on the Periodic Table page (its stylesheet is not loaded here), full width.
		. '.aiad-guide .page-default{padding-bottom:0;overflow-x:clip}'
		. '.aiad-guide .entry-content .alpt-close{margin:3.5rem calc(50% - 50vw) 0;padding:3.5rem 16px 4.5rem;background:var(--a27-ink,#231F20);color:var(--a27-cream,#F6F4ED)}'
		. '.aiad-guide .aiad-guide-close__inner{max-width:46rem;margin-inline:auto;display:flex;flex-direction:column}'
		. '.aiad-guide .alpt-sticker{align-self:flex-start;margin:0 0 1rem;padding:.3rem .65rem;background:var(--a27-responsible,#63DF93);color:var(--a27-ink,#231F20);font-size:.75rem;font-weight:700;letter-spacing:.08em;line-height:1.3;text-transform:uppercase;transform:rotate(-2deg)}'
		. '.aiad-guide .entry-content .alpt-close__title{margin:0;font-size:clamp(2rem,4.5vw,3.2rem);color:var(--a27-cream,#F6F4ED)}'
		. '.aiad-guide .alpt-close__text{max-width:44rem;margin:1rem 0 0;font-size:1.1rem;color:#D9D6CE}'
		. '.aiad-guide .entry-content .alpt-actions{display:flex;flex-wrap:wrap;gap:.75rem;margin:1.5rem 0 0}'
		. '.aiad-guide .entry-content .alpt-btn{display:inline-flex;align-items:center;min-height:2.75rem;padding:.55rem 1.1rem;border:2px solid var(--a27-cream,#F6F4ED);background:transparent;color:var(--a27-cream,#F6F4ED);font-size:.95rem;font-weight:700;line-height:1.2;text-decoration:none}'
		. '.aiad-guide .entry-content .alpt-btn--ink{border-color:var(--a27-responsible,#63DF93);background:var(--a27-responsible,#63DF93);color:var(--a27-ink,#231F20)}'
		. '.aiad-guide .entry-content .alpt-btn:hover,.aiad-guide .entry-content .alpt-btn:focus-visible{border-color:var(--a27-cream,#F6F4ED);background:var(--a27-cream,#F6F4ED);color:var(--a27-ink,#231F20)}'
		. '.aiad-guide .entry-content .alpt-btn:focus-visible{outline:3px solid var(--a27-responsible,#63DF93);outline-offset:3px}';
	wp_register_style( 'aiad-guide', false, array(), '1' );
	wp_enqueue_style( 'aiad-guide' );
	wp_add_inline_style( 'aiad-guide', $css );
}
add_action( 'wp_enqueue_scripts', 'aiad_seo_guide_styles', 30 );

/**
 * Body class for the guide's styles.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function aiad_seo_guide_body_class( array $classes ): array {
	if ( aiad_seo_is_guide_page() ) {
		$classes[] = 'aiad-guide';
	}
	return $classes;
}
add_filter( 'body_class', 'aiad_seo_guide_body_class' );

/**
 * The guide ends on the Periodic Table page's closing band, "Ready for AI Awareness Day?", in the same words and look.
 * Added here rather than saved in the page, so it stays in step with the code.
 *
 * @param string $content The page's content.
 */
function aiad_seo_guide_close( string $content ): string {
	if ( ! aiad_seo_is_guide_page() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$topic = function_exists( 'aiad_seo_current_topic_guide' ) ? aiad_seo_current_topic_guide() : null;
	$bench = home_url( '/timeline/student-parent-teacher-or-school-leader-audit-your-ai-usage-with-our-ai-risk-readiness-benchmark/' );
	ob_start();
	?>
<section class="alpt-close aiad-guide-close" aria-labelledby="aiad-guide-close">
	<div class="aiad-guide-close__inner">
		<p class="alpt-sticker" aria-hidden="true"><?php esc_html_e( 'Thursday 29 April 2027', 'aiad-core' ); ?></p>
		<h2 id="aiad-guide-close" class="alpt-close__title"><?php esc_html_e( 'Ready for AI Awareness Day?', 'aiad-core' ); ?></h2>
		<?php if ( ! empty( $topic['close'] ) ) : // A guide with its own message, such as the one for parents. ?>
		<p class="alpt-close__text"><?php echo esc_html( $topic['close']['text'] ); ?></p>
		<p class="alpt-actions">
			<a class="alpt-btn alpt-btn--ink" href="<?php echo esc_url( home_url( '/#contact' ) ); ?>"><?php esc_html_e( 'Get involved', 'aiad-core' ); ?></a>
			<?php foreach ( $topic['close']['links'] as $link ) : ?>
			<a class="alpt-btn alpt-btn--ghost" href="<?php echo esc_url( home_url( $link[0] ) ); ?>"><?php echo esc_html( $link[1] ); ?></a>
			<?php endforeach; ?>
		</p>
		<?php else : ?>
		<p class="alpt-close__text"><?php esc_html_e( 'On Thursday 29 April 2027, put the poster up, run the 50-minute lesson, and turn a Talk about it question into a debate for the National AI Conversation. Know the word, question it, and keep humans in the loop.', 'aiad-core' ); ?></p>
		<p class="alpt-actions">
			<a class="alpt-btn alpt-btn--ink" href="<?php echo esc_url( home_url( '/#contact' ) ); ?>"><?php esc_html_e( 'Get involved', 'aiad-core' ); ?></a>
			<a class="alpt-btn alpt-btn--ghost" href="<?php echo esc_url( home_url( '/national-conversation/' ) ); ?>"><?php esc_html_e( 'Join the National AI Conversation', 'aiad-core' ); ?></a>
			<a class="alpt-btn alpt-btn--ghost" href="<?php echo esc_url( $bench ); ?>"><?php esc_html_e( 'Take the benchmark', 'aiad-core' ); ?></a>
		</p>
		<?php endif; ?>
	</div>
</section>
	<?php
	$close = ( function_exists( 'aiad_seo_more_guides' ) ? aiad_seo_more_guides() : '' ) . ob_get_clean();

	// The topic guides end with the band; The AI Pedagogy card belongs to the AI literacy guide.
	if ( $topic ) {
		return $content . $close;
	}

	// Coming soon: The AI Pedagogy, before "Take part in AI Awareness Day 2027" (else just before the band).
	ob_start();
	?>
<aside class="aiad-guide-soon" aria-labelledby="aiad-guide-soon">
	<p class="alpt-sticker aiad-guide-soon__sticker"><?php esc_html_e( 'Coming soon · 2027', 'aiad-core' ); ?></p>
	<h2 id="aiad-guide-soon" class="aiad-guide-soon__title"><?php esc_html_e( 'The AI Pedagogy', 'aiad-core' ); ?></h2>
	<p class="aiad-guide-soon__lede"><?php esc_html_e( 'Verification, Validation, Purpose, Application: a gate that decides which AI tools come into the classroom, and a way of learning with them that leaves proof of the student’s own thinking.', 'aiad-core' ); ?></p>
	<?php
	// Published research on how technology belongs in learning, in date order, arriving at The AI Pedagogy.
	$lineage = array(
		array( '2006–10', 'TPACK & SAMR', __( 'the teacher and the task', 'aiad-core' ), __( 'Mishra & Koehler; Puentedura', 'aiad-core' ), false ),
		array( '2014', 'ICAP', __( 'how the learner engages', 'aiad-core' ), __( 'Chi & Wylie', 'aiad-core' ), false ),
		array( '2020', 'PICRAT', __( 'what students do, and what the technology does', 'aiad-core' ), __( 'Kimmons, Graham & West', 'aiad-core' ), false ),
		array( '2023', 'AI Assessment Scale', __( 'how much AI is allowed in assessment', 'aiad-core' ), __( 'Perkins, Furze, Roe & MacVaugh', 'aiad-core' ), false ),
		array( '2027', 'The AI Pedagogy', __( 'the tool and the learner, together', 'aiad-core' ), '', true ),
	);
	?>
	<?php
	// The wider field, for flavour: frameworks teachers have used to think about technology in learning, in date order.
	// The four boxes below are the line this work followed, ending at The AI Pedagogy.
	$field = array(
		'ACOT 1985', 'LoTi 1995', 'Community of Inquiry 2000', 'Merrill 2002', 'RAT 2006',
		'Bloom’s Digital Taxonomy 2008', 'Triple E', 'DigCompEdu 2017', 'UNESCO AI competencies 2024',
	);
	?>
	<div class="aiad-guide-soon__field">
		<p><?php esc_html_e( 'Published frameworks teachers have used to think about technology in learning:', 'aiad-core' ); ?></p>
		<ul>
			<?php foreach ( $field as $f ) : ?>
			<li><?php echo esc_html( $f ); ?></li>
			<?php endforeach; ?>
		</ul>
		<p><?php esc_html_e( 'Four steps in that research show how the question has moved, from the teacher and the task, to the learner, to AI. The AI Pedagogy is our model, built on them; it is not a national or official framework.', 'aiad-core' ); ?></p>
	</div>
	<ol class="aiad-guide-soon__line" aria-label="<?php esc_attr_e( 'How the question changed', 'aiad-core' ); ?>">
		<?php foreach ( $lineage as $i => $step ) : ?>
		<li class="<?php echo esc_attr( trim( ( $step[4] ? 'is-own' : 'is-published' ) . ( count( $lineage ) - 1 === $i ? ' is-next' : '' ) ) ); ?>"><span><?php echo esc_html( $step[0] ); ?></span><b><?php echo esc_html( $step[1] ); ?></b><i><?php echo esc_html( $step[2] ); ?></i><?php if ( '' !== $step[3] ) : ?><em><?php echo esc_html( $step[3] ); ?></em><?php endif; ?></li>
		<?php endforeach; ?>
	</ol>
	<?php
	// Verification and Validation are the gate (is the tool trusted, does it work?); Purpose and Application are the
	// learning. Each pillar has its one-line definition first, because
	// "verification" and "validation" mean other things in software and research.
	$groups = array(
		array(
			'title'   => __( 'The gate: should this tool be in the classroom?', 'aiad-core' ),
			'pillars' => array(
				array(
					__( 'Verification', 'aiad-core' ),
					__( 'An outside body has checked the tool is safe.', 'aiad-core' ),
					__( 'Before an AI tool enters the classroom it meets external standards for safety, data protection and reliability, such as the DfE’s product safety expectations for generative AI in education, UK GDPR, or ISO/IEC 42001 for AI management. The DfE is <a href="https://www.gov.uk/government/consultations/introducing-an-edtech-and-ai-product-safety-certification-scheme">consulting on a safety certificate</a> for AI tools used in schools (closes 4 February 2027), but it would take at least 18 months to set up; until then, the school makes this check itself. AI tools change with every model update, so the check is repeated when the tool changes and at least once a year.', 'aiad-core' ),
				),
				array(
					__( 'Validation', 'aiad-core' ),
					__( 'The tool has proved it works in our classrooms.', 'aiad-core' ),
					__( 'Verification says a tool is safe; validation says it helps students learn. Even the DfE’s proposed certificate would check safety, not whether a tool helps pupils learn, so this check stays with the school. Its impact is checked through student outcomes, teacher observation and learner feedback, and reviewed every term, not once.', 'aiad-core' ),
				),
			),
			'note'    => __( 'Tools students choose themselves, at home or on their phones, have not passed the gate. Students learn to treat them with extra care: no personal data, every answer checked, and any use declared.', 'aiad-core' ),
		),
		array(
			'title'   => __( 'The learning: how students learn with AI', 'aiad-core' ),
			'pillars' => array(
				array(
					__( 'Purpose', 'aiad-core' ),
					__( 'Every use of AI has a clear learning aim, and is used fairly and openly.', 'aiad-core' ),
					__( 'The test: does the tool support students’ thinking or replace it? If the aim isn’t clear, the tool isn’t used. Purpose includes ethics: noticing bias in outputs, making sure every student has fair access, saying when AI was used, and keeping work honest.', 'aiad-core' ),
				),
				array(
					__( 'Application', 'aiad-core' ),
					__( 'Students apply AI to real problems, and can show the thinking is their own.', 'aiad-core' ),
					__( 'Students work on a real problem, such as air pollution or youth violence. They build the skills by making the solution, checking every AI output as they go: is it right, is it biased, did it invent anything? Then they show proof of their own thinking: how they used the tool, what it contributed and what they decided themselves.', 'aiad-core' ),
				),
			),
			'note'    => '',
		),
	);
	$n = 0;
	foreach ( $groups as $group ) :
		?>
	<h3 class="aiad-guide-soon__group"><?php echo esc_html( $group['title'] ); ?></h3>
	<ol class="aiad-guide-soon__pillars" start="<?php echo esc_attr( (string) ( $n + 1 ) ); ?>">
		<?php foreach ( $group['pillars'] as $pillar ) : ++$n; ?>
		<li>
			<h4><span aria-hidden="true"><?php echo esc_html( (string) $n ); ?></span> <?php echo esc_html( $pillar[0] ); ?></h4>
			<p class="aiad-guide-soon__q"><?php echo esc_html( $pillar[1] ); ?></p>
			<p><?php echo wp_kses( $pillar[2], array( 'strong' => array(), 'a' => array( 'href' => true ) ) ); ?></p>
		</li>
		<?php endforeach; ?>
	</ol>
		<?php if ( '' !== $group['note'] ) : ?>
	<p class="aiad-guide-soon__note"><?php echo esc_html( $group['note'] ); ?></p>
		<?php endif; ?>
	<?php endforeach; ?>
	<p class="aiad-guide-soon__text"><?php esc_html_e( 'Together they cover the tool, the learner and the evidence. The AI Pedagogy builds on everything before it rather than replacing it: the gate keeps the tools trustworthy, and applying AI to real problems keeps the learning the student’s own.', 'aiad-core' ); ?></p>
	<blockquote class="aiad-guide-soon__promise"><p><?php esc_html_e( '“Every AI tool we use is trusted and proven, every use has a purpose, and every student can show the thinking is their own.”', 'aiad-core' ); ?></p></blockquote>
	<p class="aiad-guide-soon__text"><a href="<?php echo esc_url( 'https://aiawarenessday.beehiiv.com/' ); ?>"><?php esc_html_e( 'Get the newsletter to hear when The AI Pedagogy launches', 'aiad-core' ); ?></a></p>
</aside>
	<?php
	$soon = ob_get_clean();
	if ( preg_match( '#<h2\b[^>]*>\s*Take part in AI Awareness Day#u', $content, $m, PREG_OFFSET_CAPTURE ) ) {
		$content = substr_replace( $content, $soon, $m[0][1], 0 );
	} else {
		$content .= $soon;
	}
	return $content . $close;
}
add_filter( 'the_content', 'aiad_seo_guide_close', 20 );
