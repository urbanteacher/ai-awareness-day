<?php
/**
 * Four guide pages, one per search phrase schools use, built like the AI literacy guide (search.php): each pulls
 * together what the site already offers. Search Console (Dec 2026) showed the site already ranks 1st for "ai cpd
 * for teachers" and 4th for "ai curriculum for non-technical teachers", with no page aimed at either.
 *
 * Every page is created once. When the text here changes (AIAD_SEO_TOPIC_GUIDES_REV), a page nobody has edited in
 * WordPress is brought up to date; a page someone has edited is left as it is.
 *
 * @package AI_Awareness_Day
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Bump when the guide text below changes, so unedited live pages pick it up. */
const AIAD_SEO_TOPIC_GUIDES_REV = 2;

/**
 * Block helpers for the guide text.
 *
 * @return array{p: callable, h2: callable, ul: callable, a: callable}
 */
function aiad_seo_guide_blocks(): array {
	return array(
		'p'  => static fn( string $html ): string => "<!-- wp:paragraph -->\n<p>{$html}</p>\n<!-- /wp:paragraph -->\n\n",
		'h2' => static fn( string $text ): string => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">{$text}</h2>\n<!-- /wp:heading -->\n\n",
		'ul' => static function ( array $items ): string {
			$li = '';
			foreach ( $items as $item ) {
				$li .= "<!-- wp:list-item -->\n<li>{$item}</li>\n<!-- /wp:list-item -->\n";
			}
			return "<!-- wp:list -->\n<ul class=\"wp-block-list\">{$li}</ul>\n<!-- /wp:list -->\n\n";
		},
		'a'  => static fn( string $path, string $text ): string => '<a href="' . esc_url( str_starts_with( $path, 'http' ) ? $path : home_url( $path ) ) . '">' . $text . '</a>',
	);
}

/**
 * The guides: slug => page title, search title, description, content builder, closing band and "more" links.
 *
 * @return array<string, array<string, mixed>>
 */
function aiad_seo_topic_guides(): array {
	return array(
		'ai-toolkit-for-schools'         => array(
			'title'    => __( 'AI Awareness Day Toolkit for Schools', 'aiad-core' ),
			'search'   => __( 'Free AI Toolkit for Schools: Guides for Staff and Parents', 'aiad-core' ),
			'desc'     => __( 'Free AI guides for schools in one place: AI literacy, the AI curriculum, training for teachers and SLT, and support for parents.', 'aiad-core' ),
			'content'  => 'aiad_seo_guide_toolkit',
			'audience' => 'Teachers',
			'more'     => false, // The page is itself the list of guides.
			'close'    => array(
				'text'  => __( 'On Thursday 29 April 2027, every school is invited to commit to one AI literacy activity: a lesson, an assembly or a debate. Everything here is free.', 'aiad-core' ),
				'links' => array(
					array( '/ai-literacy-periodic-table/', __( 'The Periodic Table', 'aiad-core' ) ),
					array( '/resources/', __( 'Lessons and assemblies', 'aiad-core' ) ),
				),
			),
		),
		'ai-curriculum-for-schools'      => array(
			'title'    => __( 'AI Curriculum for Schools: A Guide for Teachers', 'aiad-core' ),
			'search'   => __( 'AI Curriculum for Schools: Free Lessons and Resources', 'aiad-core' ),
			'desc'     => __( 'Teach AI across the curriculum, from primary to post-16: what fits each key stage, free lessons and assemblies, and the 2028 curriculum changes.', 'aiad-core' ),
			'content'  => 'aiad_seo_guide_curriculum',
			'audience' => 'Teachers',
			'close'    => array(
				'text'  => __( 'On Thursday 29 April 2027, pick one subject and one AI word from the Periodic Table, and teach it: a starter, a lesson or a debate. Every resource here is free.', 'aiad-core' ),
				'links' => array(
					array( '/ai-literacy-periodic-table/', __( 'The Periodic Table', 'aiad-core' ) ),
					array( '/national-conversation/', __( 'Join the National AI Conversation', 'aiad-core' ) ),
				),
			),
		),
		'ai-training-for-teachers'       => array(
			'title'    => __( 'Free AI Training and CPD for Teachers', 'aiad-core' ),
			'search'   => __( 'Free AI Training and CPD for Teachers | AI Awareness Day', 'aiad-core' ),
			'desc'     => __( 'Free AI training and CPD for teachers: BCS and DfE courses, short sessions you can do today, safe-use guides and a CPD pathway for your school.', 'aiad-core' ),
			'content'  => 'aiad_seo_guide_teachers',
			'audience' => 'Teachers',
			'close'    => array(
				'text'  => __( 'Make Thursday 29 April 2027 your school’s AI CPD day: one short session for staff, and one activity for pupils.', 'aiad-core' ),
				'links' => array(
					array( '/ai-champion-programme/', __( 'AI Champion Programme', 'aiad-core' ) ),
					array( '/ai-literacy-periodic-table/', __( 'The Periodic Table', 'aiad-core' ) ),
				),
			),
		),
		'ai-training-for-school-leaders' => array(
			'title'    => __( 'AI Training for School Leaders and SLT', 'aiad-core' ),
			'search'   => __( 'Free AI Training for School Leaders, SLT and Headteachers', 'aiad-core' ),
			'desc'     => __( 'Free AI training for headteachers and SLT: where to start, your responsibilities, AI policy and governance, DfE guidance and your school’s readiness.', 'aiad-core' ),
			'content'  => 'aiad_seo_guide_leaders',
			'audience' => 'School leaders',
			'close'    => array(
				'text'  => __( 'On Thursday 29 April 2027, use AI Awareness Day to start the AI conversation with staff, pupils, parents and governors together.', 'aiad-core' ),
				'links' => array(
					array( '/timeline/student-parent-teacher-or-school-leader-audit-your-ai-usage-with-our-ai-risk-readiness-benchmark/', __( 'Take the benchmark', 'aiad-core' ) ),
					array( '/school-ai-governance/', __( 'School AI governance', 'aiad-core' ) ),
				),
			),
		),
		'ai-for-parents'                 => array(
			'title'    => __( 'AI for Parents: How to Support Your Child with AI at Home', 'aiad-core' ),
			'search'   => __( 'AI for Parents: How to Support Your Child with AI at Home', 'aiad-core' ),
			'desc'     => __( 'A free guide for parents: how to talk to your child about AI, keep homework honest, check age limits, stay safe and what to do if something goes wrong.', 'aiad-core' ),
			'content'  => 'aiad_seo_guide_parents',
			'audience' => 'Parents',
			'close'    => array(
				'text'  => __( 'On Thursday 29 April 2027, schools across the UK are invited to take part in AI Awareness Day. Ask your child’s school what they are planning, and try one conversation about AI at home that week.', 'aiad-core' ),
				'links' => array(
					array( '/talking-to-children-about-ai/', __( 'Conversation starters', 'aiad-core' ) ),
					array( '/parent-ai-safety/', __( 'Parent AI safety guide', 'aiad-core' ) ),
				),
			),
			// Parents get parent guides at the foot of the page, not the guides for schools.
			'more'     => array(
				'heading' => __( 'More guides for parents', 'aiad-core' ),
				'links'   => array(
					array( '/parent-ai-homework-guide/', __( 'Parent AI homework guide', 'aiad-core' ) ),
					array( '/parent-deepfake-awareness/', __( 'Deepfake awareness for parents', 'aiad-core' ) ),
					array( '/timeline/parent-tips/', __( '5 tips to help your child use AI well', 'aiad-core' ) ),
					array( '/partners/parent-zone/', __( 'Parent Zone', 'aiad-core' ) ),
				),
			),
		),
	);
}

/**
 * Every guide slug, the AI literacy guide included.
 *
 * @return string[]
 */
function aiad_seo_all_guide_slugs(): array {
	return array_merge( array( AIAD_SEO_GUIDE_SLUG ), array_keys( aiad_seo_topic_guides() ) );
}

/**
 * Whether this request is one of the guide pages.
 */
function aiad_seo_is_guide_page(): bool {
	return is_page( aiad_seo_all_guide_slugs() );
}

/**
 * The topic guide for this request, if it is one.
 *
 * @return array<string, mixed>|null
 */
function aiad_seo_current_topic_guide(): ?array {
	foreach ( aiad_seo_topic_guides() as $slug => $guide ) {
		if ( is_page( $slug ) ) {
			return $guide + array( 'slug' => $slug );
		}
	}
	return null;
}

/**
 * Create each guide page once, and bring an unedited page up to date when the guide text changes.
 * A page someone has edited in WordPress is never overwritten.
 */
function aiad_seo_maybe_create_topic_guides(): void {
	$done = get_option( 'aiad_seo_topic_guides_created', array() );
	$done = is_array( $done ) ? $done : array();
	$rev  = (int) get_option( 'aiad_seo_topic_guides_rev', 1 );
	$hash = get_option( 'aiad_seo_topic_guides_hash', array() );
	$hash = is_array( $hash ) ? $hash : array();

	$changed = false;
	foreach ( aiad_seo_topic_guides() as $slug => $guide ) {
		if ( isset( $done[ $slug ] ) ) {
			continue;
		}
		$existing = get_page_by_path( $slug );
		if ( $existing ) {
			$done[ $slug ] = $existing->ID;
			$changed       = true;
			continue;
		}
		$content = call_user_func( $guide['content'] );
		$page_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $guide['title'],
					'post_name'    => $slug,
					'post_excerpt' => $guide['desc'],
					'post_content' => $content,
				)
			)
		);
		if ( $page_id && ! is_wp_error( $page_id ) ) {
			$done[ $slug ] = $page_id;
			$hash[ $slug ] = md5( (string) get_post_field( 'post_content', $page_id, 'raw' ) );
			$changed       = true;
		}
	}

	if ( $rev < AIAD_SEO_TOPIC_GUIDES_REV ) {
		foreach ( aiad_seo_topic_guides() as $slug => $guide ) {
			$page = isset( $done[ $slug ] ) ? get_post( (int) $done[ $slug ] ) : null;
			if ( ! $page || 'page' !== $page->post_type ) {
				continue;
			}
			// Unedited: its text is what we last wrote, or (pages from the first version) it was never modified.
			$untouched = isset( $hash[ $slug ] )
				? md5( $page->post_content ) === $hash[ $slug ]
				: $page->post_modified_gmt === $page->post_date_gmt;
			if ( ! $untouched ) {
				continue;
			}
			wp_update_post(
				wp_slash(
					array(
						'ID'           => $page->ID,
						'post_title'   => $guide['title'],
						'post_excerpt' => $guide['desc'],
						'post_content' => call_user_func( $guide['content'] ),
					)
				)
			);
			$hash[ $slug ] = md5( (string) get_post_field( 'post_content', $page->ID, 'raw' ) );
		}
		update_option( 'aiad_seo_topic_guides_rev', AIAD_SEO_TOPIC_GUIDES_REV );
		$changed = true;
	}

	if ( $changed ) {
		update_option( 'aiad_seo_topic_guides_created', $done );
		update_option( 'aiad_seo_topic_guides_hash', $hash );
	}
}
add_action( 'init', 'aiad_seo_maybe_create_topic_guides', 51 );

/**
 * @param string $title Title so far.
 */
function aiad_seo_topic_guide_title( string $title ): string {
	$guide = aiad_seo_current_topic_guide();
	return $guide ? $guide['search'] : $title;
}
add_filter( 'pre_get_document_title', 'aiad_seo_topic_guide_title', 17 );

/**
 * @param array<string, mixed> $data Share and search data.
 * @return array<string, mixed>
 */
function aiad_seo_topic_guide_og( array $data ): array {
	$guide = aiad_seo_current_topic_guide();
	if ( $guide ) {
		$data['title']       = $guide['search'];
		$data['description'] = $guide['desc'];
	}
	return $data;
}
add_filter( 'aiad_og_data', 'aiad_seo_topic_guide_og' );

/**
 * Article schema for each topic guide, with its dates and audience, so search engines see when it was updated.
 */
function aiad_seo_topic_guide_schema(): void {
	$guide = aiad_seo_current_topic_guide();
	$post  = get_queried_object();
	if ( ! $guide || ! ( $post instanceof WP_Post ) ) {
		return;
	}
	$publisher = function_exists( 'aiad_get_organization_schema' ) ? aiad_get_organization_schema() : array( 'name' => get_bloginfo( 'name' ) );
	unset( $publisher['@context'] );
	$publisher['@type'] = 'Organization';
	$schema = array(
		'@context'         => 'https://schema.org',
		'@type'            => 'Article',
		'headline'         => $guide['title'],
		'description'      => $guide['desc'],
		'url'              => get_permalink( $post ),
		'mainEntityOfPage' => get_permalink( $post ),
		'inLanguage'       => 'en-GB',
		'datePublished'    => get_post_time( DATE_ATOM, true, $post ),
		'dateModified'     => get_post_modified_time( DATE_ATOM, true, $post ),
		'author'           => $publisher,
		'publisher'        => $publisher,
		'audience'         => array(
			'@type'        => 'Audience',
			'audienceType' => $guide['audience'] ?? 'Teachers',
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'aiad_seo_topic_guide_schema', 30 );

/**
 * The "More free guides" links shown at the foot of every guide, leaving out the one being read.
 * A guide can list its own links instead (the parents guide lists guides for parents).
 */
function aiad_seo_more_guides(): string {
	$topic = aiad_seo_current_topic_guide();
	if ( $topic && array_key_exists( 'more', $topic ) && false === $topic['more'] ) {
		return '';
	}
	if ( ! empty( $topic['more'] ) ) {
		$items = '';
		foreach ( $topic['more']['links'] as $link ) {
			$items .= '<li><a href="' . esc_url( home_url( $link[0] ) ) . '">' . esc_html( $link[1] ) . '</a></li>';
		}
		return '<nav class="aiad-guide-more" aria-labelledby="aiad-guide-more"><h2 id="aiad-guide-more">' . esc_html( $topic['more']['heading'] ) . '</h2><ul>' . $items . '</ul></nav>';
	}

	$guides = array( AIAD_SEO_GUIDE_SLUG => __( 'AI Literacy for Schools', 'aiad-core' ) );
	foreach ( aiad_seo_topic_guides() as $slug => $guide ) {
		$guides[ $slug ] = $guide['title'];
	}
	$items = '';
	foreach ( $guides as $slug => $label ) {
		if ( is_page( $slug ) ) {
			continue;
		}
		$page = get_page_by_path( $slug );
		if ( ! $page || 'publish' !== $page->post_status ) {
			continue;
		}
		$items .= '<li><a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( $label ) . '</a></li>';
	}
	if ( '' === $items ) {
		return '';
	}
	return '<nav class="aiad-guide-more" aria-labelledby="aiad-guide-more"><h2 id="aiad-guide-more">' . esc_html__( 'More free guides', 'aiad-core' ) . '</h2><ul>' . $items . '</ul></nav>';
}

/**
 * The toolkit: one page that leads to every guide, then the classroom resources.
 */
function aiad_seo_guide_toolkit(): string {
	extract( aiad_seo_guide_blocks() ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
	$card  = static fn( string $path, string $who, string $title, string $text ): string => '<li class="aiad-toolkit-card"><a href="' . esc_url( home_url( $path ) ) . '"><span class="aiad-toolkit-card__who">' . esc_html( $who ) . '</span><span class="aiad-toolkit-card__title">' . esc_html( $title ) . '</span><span class="aiad-toolkit-card__text">' . esc_html( $text ) . '</span></a></li>';
	$guides = '<ul class="aiad-toolkit-grid">'
		. $card( '/' . AIAD_SEO_GUIDE_SLUG . '/', 'Start here', 'AI Literacy for Schools', 'What AI literacy is, why it matters, and how to start with the AI Literacy Periodic Table.' )
		. $card( '/ai-curriculum-for-schools/', 'Teachers and curriculum leads', 'AI Curriculum for Schools', 'What fits each key stage, free lessons and assemblies, and the 2028 curriculum changes.' )
		. $card( '/ai-training-for-teachers/', 'Teachers', 'Free AI Training and CPD', 'Free courses from BCS and the DfE, short CPD you can do today, and using AI safely.' )
		. $card( '/ai-training-for-school-leaders/', 'Headteachers, SLT and governors', 'AI Training for School Leaders', 'Where to start, your responsibilities, AI policy and governance, and buying AI tools.' )
		. $card( '/ai-for-parents/', 'Parents and carers', 'AI for Parents', 'How to support your child with AI at home, keep them safe, and what to do if something goes wrong.' )
		. '</ul>';
	return $p( 'Everything a school needs to get ready for AI Awareness Day on <strong>Thursday 29 April 2027</strong>, and to keep going afterwards. Pick the guide for you. Every resource is free.' )
		. $h2( 'Guides' )
		. "<!-- wp:html -->\n{$guides}\n<!-- /wp:html -->\n\n"
		. $h2( 'For the classroom' )
		. $ul(
			array(
				$a( '/ai-literacy-periodic-table/', 'The AI Literacy Periodic Table' ) . ': 142 AI terms in plain English, with games, a poster and lessons.',
				$a( '/resources/', 'Lessons and assemblies' ) . ': starters, tutor-time activities and assemblies for every phase.',
				$a( '/national-conversation/', 'The National AI Conversation' ) . ': debate AI, from five minutes in class to judged debates between schools.',
				$a( '/timeline/student-parent-teacher-or-school-leader-audit-your-ai-usage-with-our-ai-risk-readiness-benchmark/', 'The AI Risk & Readiness Benchmark' ) . ': a free self-assessment for students, parents, teachers and leaders.',
			)
		);
}

/**
 * AI in the curriculum.
 */
function aiad_seo_guide_curriculum(): string {
	extract( aiad_seo_guide_blocks() ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
	return $p( 'AI is on its way into the curriculum. Under the government’s ' . $a( 'https://www.gov.uk/government/consultations/education-for-all-a-national-curriculum-with-ambition-for-every-child', 'proposals for England’s new national curriculum' ) . ', digital and media literacy would be taught from Key Stage 1, pupils would learn how algorithms and AI-generated content shape the information they see, and the Computing GCSE would broaden to cover data and AI. The consultation is open until 7 February 2027, and first teaching is proposed from September 2028. ' . $a( '/timeline/december-2026/', 'Our December newsletter explains what it means for schools' ) . '.' )
		. $p( 'Schools do not need to wait. AI is not only a computing topic: it shapes what pupils read in English, the sources they trust in history, the data they meet in science and the jobs they will go into. This guide sets out free resources to teach AI across the curriculum, from primary to post-16, including for teachers who are not computing specialists.' )
		. $h2( 'Where AI fits at each key stage' )
		. $p( 'A simple way to plan, using what most schools already teach. It is our suggestion, not a national scheme of work.' )
		. $ul(
			array(
				'<strong>Key Stages 1 and 2:</strong> what AI is and is not, that computers learn from examples, and that not everything online is true. Fits computing and PSHE. Start with the assembly ' . $a( '/resources/ai-is-already-here/', 'AI Is Already Here!' ) . '.',
				'<strong>Key Stage 3:</strong> data, bias and checking sources, in computing, English, history and science. Try ' . $a( '/resources/how-does-ai-actually-think/', 'how AI “thinks”' ) . ' and ' . $a( '/how-to-check-ai-answers/', 'how to check AI answers' ) . '.',
				'<strong>Key Stage 4:</strong> how AI models are trained, ethics, and the rules on AI in coursework. Use ' . $a( '/timeline/how-does-a-large-language-model-work/', 'how a large language model works' ) . ' and ' . $a( '/resources/the-hidden-costs-of-ai/', 'the hidden costs of AI' ) . '.',
				'<strong>Post-16:</strong> careers, short courses and debate. See ' . $a( '/resources/your-ai-ready-future/', 'Your AI-Ready Future' ) . ' and ' . $a( '/timeline/ai-micro-credentials-and-short-courses/', 'short online AI courses students can take and list on a CV' ) . '.',
			)
		)
		. $h2( 'Start with the words: the AI Literacy Periodic Table' )
		. $p( 'The ' . $a( '/ai-literacy-periodic-table/', '<strong>AI Literacy Periodic Table</strong>' ) . ' sets out 142 AI terms in plain English, in seven families, from the foundations of AI to generative AI, agents and the rules that govern them. Every term has an illustration, a question for class and the issues it raises, so any subject can pick up the terms that matter to it. It comes with games, a printable poster and ready-made lessons, including a 50-minute lesson.' )
		. $h2( 'Teaching AI across the curriculum, subject by subject' )
		. $ul(
			array(
				$a( '/resources/', 'Lessons and assemblies' ) . ': 5-minute lesson starters, tutor-time video activities and assemblies, such as ' . $a( '/resources/how-ai-actually-works-bbc-ideas/', 'how AI actually works' ) . '.',
				'Fits science and geography: ' . $a( '/resources/how-ai-uses-our-drinking-water-bbc/', 'how AI uses our drinking water' ) . ', a 15-minute tutor-time activity built on a BBC World Service video about data centres and water.',
				'Fits PSHE and citizenship: ' . $a( '/resources/whos-really-behind-the-screen/', 'Who’s Really Behind the Screen?' ) . ' A five-minute starter on deepfakes and online image abuse.',
				'Fits art, music and English: ' . $a( '/resources/ai-as-your-creative-partner/', 'AI as your creative partner' ) . ', on using AI to support creativity rather than replace it.',
				'Oracy and debate: ' . $a( '/national-conversation/', 'the National AI Conversation' ) . ', where students question and debate AI, from five minutes in class to judged debates between schools.',
				'Hands-on activities: ' . $a( '/from-partners/', 'free activities from our partners' ) . ', for primary and Key Stage 3.',
			)
		)
		. $h2( 'For teachers who are not computing specialists' )
		. $ul(
			array(
				$a( '/timeline/experience-the-computing-curriculum/', 'Experience the computing curriculum' ) . ': try KS2 to KS5 computing as a pupil would, made for non-specialist teachers.',
				$a( '/timeline/how-does-a-large-language-model-work/', 'How does a large language model work?' ) . ' A six-step explainer with classroom analogies and no jargon.',
				$a( '/timeline/15-ai-buzzwords-teachers-2026/', '15 AI buzzwords every teacher should know' ) . ', with a classroom angle for each.',
				$a( '/teacher-ai-lesson-planning-checklist/', 'AI lesson planning checklist' ) . ': how to check and safely use AI-made teaching materials.',
				$a( '/teacher-ai-assessment-guide/', 'AI and assessment' ) . ': what the exam boards (JCQ) expect when pupils use AI in coursework.',
				'Want training first? See our guide to ' . $a( '/ai-training-for-teachers/', 'free AI training and CPD for teachers' ) . '.',
			)
		)
		. $h2( 'AI skills to build into your curriculum' )
		. $ul(
			array(
				$a( '/how-to-check-ai-answers/', 'How to check AI answers' ) . ', and ' . $a( '/think-first-prompt-second/', 'Think First, Prompt Second' ) . ': a routine for independent learning.',
				$a( '/student-ai-study-skills/', 'Student AI study skills' ) . ': using AI to revise and learn without letting it do the thinking.',
				$a( '/student-ai-privacy-guide/', 'Student AI privacy guide' ) . ': what never to share with an AI tool.',
			)
		)
		. $h2( 'More on the curriculum changes' )
		. $ul(
			array(
				$a( '/timeline/is-ai-killing-computer-science-in-uk-schools/', 'Is AI killing computer science in schools?' ) . ' What the computing changes mean.',
				$a( '/timeline/england-ai-policy-schools-colleges-universities/', 'How AI guidance differs from primary to university in England' ) . '.',
				$a( 'https://experience-ai.org/', 'Experience AI' ) . ': free AI lessons for 11 to 14 year olds from the Raspberry Pi Foundation and Google DeepMind.',
			)
		);
}

/**
 * AI training and CPD for teachers.
 */
function aiad_seo_guide_teachers(): string {
	extract( aiad_seo_guide_blocks() ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
	return $p( 'Most state school teachers have had no formal AI training. In a 2025 Sutton Trust survey of more than 10,000 teachers in England, only 21% in state schools had any, against 45% in private schools. Yet pupils already use AI for homework, and colleagues use it to plan. This guide brings together free AI training and CPD for teachers, from a first hour on what AI is to leading AI across a school. Everything on it is free.' )
		. $h2( 'Start here' )
		. $p( 'If you have one hour, take the BCS AI Confidence module for school staff (below). Then read the ' . $a( '/teacher-ai-privacy-guide/', 'teacher AI privacy guide' ) . ' before you put anything into an AI tool.' )
		. $h2( 'Free AI training courses for teachers' )
		. $ul(
			array(
				$a( 'https://www.bcs.org/deliver-and-teach-qualifications/teachers-schools-and-colleges/ai-confidence/', '<strong>BCS AI Confidence</strong>' ) . ': free online modules of about an hour each from BCS, The Chartered Institute for IT, trialled with schools. There is one for anyone working in a school, one for leaders, one for SENCOs and one for careers leads. Sign-up is free and no membership is needed. ' . $a( '/timeline/ai-confidence/', 'Our summary of BCS AI Confidence' ) . '.',
				$a( 'https://www.gov.uk/government/collections/using-ai-in-education-settings-support-materials', '<strong>DfE: Using AI in education settings</strong>' ) . ': free materials from the Department for Education on using AI safely and well in schools, including a toolkit for leaders. We ran ' . $a( '/timeline/leadership-breakfast-briefing-on-dfe-ai-materials/', 'a briefing on them' ) . ' with their lead developer on AI Awareness Day 2026.',
				$a( 'https://experience-ai.org/', '<strong>Experience AI</strong>' ) . ': free lessons and teacher training from the Raspberry Pi Foundation and Google DeepMind, for teaching AI to 11 to 14 year olds.',
			)
		)
		. $h2( 'Short AI CPD for teachers you can do today' )
		. $ul(
			array(
				$a( '/ai-literacy-periodic-table/', 'The AI Literacy Periodic Table' ) . ': look up any of 142 AI terms in plain English.',
				$a( '/timeline/how-does-a-large-language-model-work/', 'How does a large language model work?' ) . ' How ChatGPT-style tools predict the next word, in six steps.',
				$a( '/timeline/15-ai-buzzwords-teachers-2026/', '15 AI buzzwords every teacher should know' ) . ', then test yourself with ' . $a( '/timeline/ai-speed-quiz-for-teachers/', 'the AI speed quiz for teachers' ) . '.',
				$a( '/timeline/misinformation-detector-teachers/', 'The misinformation challenge' ) . ': check headlines, AI outputs and viral posts before you share them.',
				$a( '/timeline/experience-the-computing-curriculum/', 'Experience the computing curriculum' ) . ': try KS2 to KS5 computing as a pupil would, made for non-specialist teachers.',
			)
		)
		. $h2( 'Using AI safely in your teaching' )
		. $ul(
			array(
				$a( '/teacher-ai-verification-framework/', 'Teacher AI verification framework' ) . ': how to check what AI gives you before it reaches pupils.',
				$a( '/teacher-ai-privacy-guide/', 'Teacher AI privacy guide' ) . ': what never to put into an AI tool.',
				$a( '/teacher-ai-assessment-guide/', 'AI and assessment' ) . ': integrity, and what the exam boards (JCQ) expect when pupils use AI in coursework.',
				$a( '/teacher-ai-lesson-planning-checklist/', 'AI lesson planning checklist' ) . ': how to check and safely use AI-made teaching materials.',
				$a( '/ai-tools/', 'AI tools for teachers' ) . ': a directory of AI tools, sorted by task.',
			)
		)
		. $h2( 'An AI CPD pathway for staff: the AI Champion Programme' )
		. $p( 'Our ' . $a( '/ai-champion-programme/', 'AI Champion Programme' ) . ' builds AI leadership inside a school in five levels, from AI Aware to School AI Lead, so staff CPD has somewhere to go after the first session. Leading AI across a school? See our guide to ' . $a( '/ai-training-for-school-leaders/', 'AI training for school leaders' ) . '.' )
		. $h2( 'Live AI CPD sessions' )
		. $p( 'Live sessions for <strong>Thursday 29 April 2027</strong> will be announced in ' . $a( 'https://aiawarenessday.beehiiv.com/', 'our newsletter' ) . '. Last year, teachers joined ' . $a( '/timeline/ai-for-all-teacher-training-virtual-cpd-session/', 'AI for All, from Tech She Can and Microsoft' ) . ', for teachers at every level of confidence, and ' . $a( '/events/secondary-teacher-cpd/', 'a session for KS4 teachers' ) . ' with STEM Learning. See ' . $a( '/timeline_category/training-cpd/', 'all our training and CPD posts' ) . '.' );
}

/**
 * AI training for school leaders and SLT.
 */
function aiad_seo_guide_leaders(): string {
	extract( aiad_seo_guide_blocks() ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
	return $p( 'AI is already in your school, whether or not there is a plan for it: in pupils’ homework, in staff planning and in the tools you buy. For senior leaders the questions are about governance, safeguarding, data protection, policy and evidence. This guide gathers free AI training and tools for headteachers, SLT, governors and trust leaders.' )
		. $h2( 'Where to start: four steps this term' )
		. $ul(
			array(
				'<strong>See where you stand.</strong> Take the free ' . $a( '/timeline/student-parent-teacher-or-school-leader-audit-your-ai-usage-with-our-ai-risk-readiness-benchmark/', 'AI Risk & Readiness Benchmark' ) . '.',
				'<strong>Name the people.</strong> One SLT lead and one governor for AI.',
				'<strong>Review or write your AI policy.</strong> ' . $a( '/ai-policy-generator/', 'Guidance on school AI policy' ) . '.',
				'<strong>List the AI tools you already use</strong> and start an ' . $a( '/ai-risk-register/', 'AI risk register' ) . ' for them.',
			)
		)
		. $h2( 'What leaders are responsible for' )
		. $p( 'Leaders and governors stay accountable for safeguarding and for how pupil data is used, including in AI tools. ' . $a( 'https://www.gov.uk/government/publications/keeping-children-safe-in-education--2', 'Keeping children safe in education 2026' ) . ', in force since 1 September 2026, is the safeguarding guidance to read alongside the DfE’s AI materials. Your data protection officer should review any AI tool that handles personal data. No law requires a separate AI policy, but most schools find one helps staff and pupils know where they stand. This guide is not legal advice.' )
		. $h2( 'Free AI training for school leaders and SLT' )
		. $ul(
			array(
				$a( 'https://www.gov.uk/government/publications/using-ai-in-education-support-for-school-and-college-leaders', '<strong>DfE: Using AI in education, support for school and college leaders</strong>' ) . ': free materials and a leadership toolkit from the Department for Education, updated May 2026. We ran ' . $a( '/timeline/leadership-breakfast-briefing-on-dfe-ai-materials/', 'a leadership briefing on them' ) . ' with their lead developer on AI Awareness Day 2026.',
				$a( 'https://developstore.bcs.org/ai-confidence/ai-for-school-leaders/', '<strong>BCS AI Confidence: AI for School Leaders</strong>' ) . ': a free module of about an hour on when to use AI, when not to, and who is accountable when AI is involved in a decision. ' . $a( '/timeline/ai-confidence/', 'Our summary of BCS AI Confidence' ) . '.',
				$a( '/ai-champion-programme/', 'The AI Champion Programme' ) . ': build AI leadership in your staff, in five levels up to School AI Lead.',
				'For your staff: ' . $a( '/ai-training-for-teachers/', 'free AI training and CPD for teachers' ) . '.',
			)
		)
		. $h2( 'AI governance, policy and compliance' )
		. $ul(
			array(
				$a( '/school-ai-governance/', 'School AI governance' ) . ': a checklist based on DfE guidance, for leadership, policy, staff and pupils.',
				$a( '/dfe-ai-compliance-checklist/', 'AI compliance checklist' ) . ' (based on DfE guidance): governance, safeguarding and readiness.',
				$a( '/ai-policy-generator/', 'School AI policy' ) . ': guidance on writing or adapting your policy, and ' . $a( '/timeline/england-ai-policy-schools-colleges-universities/', 'how AI guidance differs from primary to university in England' ) . '.',
				$a( '/ai-risk-register/', 'AI risk register' ) . ': identify AI risks, assign owners and track controls.',
			)
		)
		. $p( 'These are our own tools, built on DfE guidance. They are not official DfE documents.' )
		. $h2( 'Benchmark your school’s AI readiness' )
		. $ul(
			array(
				$a( '/timeline/student-parent-teacher-or-school-leader-audit-your-ai-usage-with-our-ai-risk-readiness-benchmark/', 'The AI Risk & Readiness Benchmark' ) . ': a free self-assessment of how staff and pupils use and rely on AI, and where the risks lie.',
				$a( '/school-ai-maturity/', 'School AI maturity framework' ) . ': what good looks like, from Emerging to Leading, with priority actions.',
				$a( '/annual-benchmark-review/', 'Annual benchmark review' ) . ': compare your scores year on year, for governors.',
				$a( '/ai-awareness-day/', 'The AI Awareness Day framework' ) . ': a whole-school programme for leaders, staff, pupils and parents, which can use your benchmark results.',
			)
		)
		. $h2( 'Buying and approving AI tools' )
		. $p( 'The DfE is ' . $a( 'https://www.gov.uk/government/consultations/introducing-an-edtech-and-ai-product-safety-certification-scheme', 'consulting until 4 February 2027' ) . ' on a safety certification scheme for edtech and AI products used in schools. Until a scheme exists, schools check tools themselves against the DfE’s ' . $a( 'https://www.gov.uk/government/publications/generative-ai-product-safety-standards', 'generative AI product safety standards' ) . '. Before you approve a tool, ask:' )
		. $ul(
			array(
				'Is it safe for pupils, and does it meet the DfE’s product safety standards?',
				'How does it handle pupil data, and has your data protection officer reviewed it?',
				'Does it actually help pupils learn?',
				'What does the contract say about data, costs and ending it?',
			)
		)
		. $p( 'More: ' . $a( '/timeline/assessment-of-the-education-technology-market-in-england/', 'the new economics of edtech' ) . ', and our ' . $a( '/' . AIAD_SEO_GUIDE_SLUG . '/', 'AI literacy guide' ) . ', which sets out our AI Pedagogy model for deciding which tools come into the classroom.' );
}

/**
 * AI for parents.
 */
function aiad_seo_guide_parents(): string {
	extract( aiad_seo_guide_blocks() ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
	return $p( 'Your child may already be using AI: for homework, in apps, on their phone or through a chatbot. You do not need to be an expert to help. What matters most is talking about it, learning together, and setting a few clear habits at home. Below are six simple things you can do, and free guides for parents.' )
		. $h2( 'How can I support my child with AI at home?' )
		. $ul(
			array(
				'<strong>Talk about it.</strong> Ask what AI they use, what for, and what they think of it. ' . $a( '/talking-to-children-about-ai/', 'Conversation starters and questions to ask' ) . '.',
				'<strong>Explore it together.</strong> Try an AI tool side by side and ask it something you both know the answer to, such as the capital of France or your team’s last score. Did it get it right?',
				'<strong>Check what it says.</strong> AI can sound sure and still be wrong. Show your child how to check an answer in a book or on a trusted website, such as BBC Bitesize. ' . $a( '/how-to-check-ai-answers/', 'How to check AI answers' ) . '.',
				'<strong>Keep homework honest.</strong> AI should help your child think, not do the thinking for them. ' . $a( '/parent-ai-homework-guide/', 'Parent AI homework guide' ) . '.',
				'<strong>Keep personal details private.</strong> Don’t type full names, addresses or school names into AI tools, and don’t upload photos of your child. ' . $a( '/student-ai-privacy-guide/', 'What never to share (the guide we give students)' ) . '.',
				'<strong>Check the age limit.</strong> Most AI chatbots say users must be at least 13. ChatGPT needs a parent’s permission for under-18s, and Claude is for adults only. Check the app’s rules before your child signs up.',
			)
		)
		. $h2( 'What changes with age?' )
		. $ul(
			array(
				'<strong>Primary school:</strong> use AI together, not alone. Keep it on a shared device in a family room, and talk about what it gets wrong.',
				'<strong>Secondary school:</strong> agree simple rules together, ask to see how they used AI for homework, and talk about fake images and chatbots that act like friends.',
			)
		)
		. $h2( 'Is AI safe for my child?' )
		. $ul(
			array(
				$a( '/parent-ai-safety/', 'Parent AI safety guide' ) . ': helping your child use AI safely at home.',
				$a( '/parent-deepfake-awareness/', 'Deepfake awareness for parents' ) . ': fake pictures, fake voices, and how to help if your child is targeted.',
				$a( '/timeline/parent-tips/', '5 tips to help your child use AI well' ) . ', including signs your child may be spending too much time with a chatbot, or treating it like a friend.',
				$a( '/partners/parent-zone/', 'Parent Zone' ) . ': a UK charity that helps families with life online.',
			)
		)
		. $h2( 'What to do if something goes wrong' )
		. $ul(
			array(
				'If someone has made or shared a sexual image of your child, real or made by AI, report it to ' . $a( 'https://www.ceop.police.uk/', 'CEOP' ) . ' or the police. Making or sharing a sexual image of anyone under 18 is a crime, even if AI made it.',
				'Your child can get a nude image of themselves taken down with Report Remove, from ' . $a( 'https://www.childline.org.uk/', 'Childline' ) . ' and the Internet Watch Foundation.',
				'For other harmful content online, use ' . $a( 'https://reportharmfulcontent.com/', 'Report Harmful Content' ) . '.',
				'To talk to someone, call the NSPCC helpline on 0808 800 5000. Your child can call Childline free on 0800 1111.',
				'Tell your child’s school too, so they can help.',
			)
		)
		. $h2( 'Learn about AI yourself' )
		. $ul(
			array(
				$a( '/ai-literacy-periodic-table/', 'The AI Literacy Periodic Table' ) . ': 142 AI words explained in plain English, to explore with your child.',
				$a( '/timeline/student-parent-teacher-or-school-leader-audit-your-ai-usage-with-our-ai-risk-readiness-benchmark/', 'The AI Risk & Readiness Benchmark' ) . ': a free quiz to check your family’s AI habits.',
				$a( '/think-first-prompt-second/', 'Think First, Prompt Second' ) . ' and ' . $a( '/student-ai-study-skills/', 'AI study skills' ) . ': simple study habits for using AI well, which you can practise at home.',
			)
		);
}
