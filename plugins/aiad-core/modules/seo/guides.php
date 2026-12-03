<?php
/**
 * Four guide pages, one per search phrase schools use, built like the AI literacy guide (search.php): each pulls
 * together what the site already offers. Search Console (Dec 2026) showed the site already ranks 1st for "ai cpd
 * for teachers" and 4th for "ai curriculum for non-technical teachers", with no page aimed at either.
 *
 * Every page is created once; after that it is an ordinary page that can be edited in WordPress.
 *
 * @package AI_Awareness_Day
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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
 * The guides: slug => page title, search title, description, closing band text and links, content builder.
 *
 * @return array<string, array<string, mixed>>
 */
function aiad_seo_topic_guides(): array {
	return array(
		'ai-curriculum-for-schools'      => array(
			'title'   => __( 'AI in the Curriculum: A Guide for Schools', 'aiad-core' ),
			'search'  => __( 'AI Curriculum for Schools: Free Lessons and Resources | AI Awareness Day', 'aiad-core' ),
			'desc'    => __( 'AI across the curriculum, in every subject and key stage: free lessons, assemblies, debates and the AI Literacy Periodic Table. For non-specialists too.', 'aiad-core' ),
			'content' => 'aiad_seo_guide_curriculum',
		),
		'ai-training-for-teachers'       => array(
			'title'   => __( 'AI Training and CPD for Teachers', 'aiad-core' ),
			'search'  => __( 'Free AI Training and CPD for Teachers | AI Awareness Day', 'aiad-core' ),
			'desc'    => __( 'Free AI training and CPD for teachers: short courses, guides to checking AI, privacy and assessment, interactive explainers and an AI Champion pathway.', 'aiad-core' ),
			'content' => 'aiad_seo_guide_teachers',
		),
		'ai-training-for-school-leaders' => array(
			'title'   => __( 'AI Training for School Leaders and SLT', 'aiad-core' ),
			'search'  => __( 'AI Training for School Leaders and SLT | AI Awareness Day', 'aiad-core' ),
			'desc'    => __( 'Free AI training and tools for SLT: governance, AI policy, DfE compliance, safeguarding, risk and a benchmark of where your school stands.', 'aiad-core' ),
			'content' => 'aiad_seo_guide_leaders',
		),
		'ai-for-parents'                 => array(
			'title'   => __( 'AI for Parents: How to Support Your Child with AI at Home', 'aiad-core' ),
			'search'  => __( 'How to Support Your Child with AI at Home: A Guide for Parents', 'aiad-core' ),
			'desc'    => __( 'How to support your child with AI at home: what to talk about, homework, safety, deepfakes and privacy, with free guides for parents.', 'aiad-core' ),
			'content' => 'aiad_seo_guide_parents',
			'close'   => array(
				'text'  => __( 'On Thursday 29 April 2027, schools across the country take part in AI Awareness Day. Ask your child’s school what they are doing, and try one conversation about AI at home that week. Know it, question it, and keep humans in the loop.', 'aiad-core' ),
				'links' => array(
					array( '/talking-to-children-about-ai/', __( 'Conversation starters', 'aiad-core' ) ),
					array( '/parent-ai-safety/', __( 'Parent AI safety guide', 'aiad-core' ) ),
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
 * Create each guide page once. A page already at that address is left as it is.
 */
function aiad_seo_maybe_create_topic_guides(): void {
	$done = get_option( 'aiad_seo_topic_guides_created', array() );
	$done = is_array( $done ) ? $done : array();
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
		$page_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $guide['title'],
					'post_name'    => $slug,
					'post_excerpt' => $guide['desc'],
					'post_content' => call_user_func( $guide['content'] ),
				)
			)
		);
		if ( $page_id && ! is_wp_error( $page_id ) ) {
			$done[ $slug ] = $page_id;
			$changed       = true;
		}
	}
	if ( $changed ) {
		update_option( 'aiad_seo_topic_guides_created', $done );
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
 * The "More free guides" links shown at the foot of every guide, leaving out the one being read.
 */
function aiad_seo_more_guides(): string {
	$guides = array( AIAD_SEO_GUIDE_SLUG => __( 'AI literacy for schools', 'aiad-core' ) );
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
 * AI in the curriculum.
 */
function aiad_seo_guide_curriculum(): string {
	extract( aiad_seo_guide_blocks() ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
	return $p( 'AI is arriving in the curriculum. Under the government’s proposals for England’s new national curriculum, digital and media literacy would start in Year 1, secondary pupils would learn how AI-generated content is made and how to judge it, and the Computing GCSE would broaden to include data and AI. The consultation is open until 7 February 2027, with first teaching planned from September 2028 (' . $a( '/timeline/december-2026/', 'our December newsletter explains what it means' ) . ').' )
		. $p( 'Schools do not need to wait. AI is not only a computing topic: it shapes what pupils read in English, the sources they trust in history, the data they meet in science and the jobs they will go into. This guide sets out free resources to teach AI across the curriculum, from primary to post-16, including for teachers who are not computing specialists.' )
		. $h2( 'Start with the words: the AI Literacy Periodic Table' )
		. $p( 'The ' . $a( '/ai-literacy-periodic-table/', '<strong>AI Literacy Periodic Table</strong>' ) . ' sets out 142 AI terms in plain English, in seven families, from the foundations of AI to generative AI, agents and the rules that govern them. Every term has an illustration, a question for class and the issues it raises, so any subject can pick up the terms that matter to it. It comes with games, a printable poster and ready-made lessons.' )
		. $h2( 'AI across subjects and key stages' )
		. $ul(
			array(
				$a( '/resources/', 'Lessons and assemblies' ) . ': lesson starters, 50-minute lessons and assemblies for every key stage, from ' . $a( '/resources/how-does-ai-actually-think/', 'how AI “thinks”' ) . ' to ' . $a( '/resources/the-hidden-costs-of-ai/', 'the hidden costs of AI' ) . ' and ' . $a( '/resources/your-ai-ready-future/', 'AI and future careers' ) . '.',
				'Science and geography: ' . $a( '/resources/how-ai-uses-our-drinking-water-bbc/', 'how AI uses our drinking water' ) . ', a lesson built on a BBC video about data centres and water security.',
				'PSHE and citizenship: ' . $a( '/resources/whos-really-behind-the-screen/', 'Who’s Really Behind the Screen?' ) . ', a five-minute starter on deepfakes and online image abuse.',
				'Art, music and English: ' . $a( '/resources/ai-as-your-creative-partner/', 'AI as your creative partner' ) . ', on using AI to support creativity rather than replace it.',
				'Oracy and debate: ' . $a( '/national-conversation/', 'the National AI Conversation' ) . ', where students question and debate AI, from five minutes in class to judged debates between schools.',
			)
		)
		. $h2( 'For teachers who are not computing specialists' )
		. $ul(
			array(
				$a( '/timeline/experience-the-computing-curriculum/', 'Experience the computing curriculum' ) . ': an interactive taster of KS2 to KS5 computing for non-specialist teachers.',
				$a( '/timeline/how-does-a-large-language-model-work/', 'How does a large language model work?' ) . ': a six-step explainer with classroom analogies and no jargon.',
				$a( '/timeline/15-ai-buzzwords-teachers-2026/', '15 AI buzzwords every teacher should know' ) . ', with a classroom angle for each.',
				$a( '/teacher-ai-lesson-planning-checklist/', 'AI lesson planning checklist' ) . ' for planning, checking and using AI-made teaching materials safely.',
			)
		)
		. $h2( 'Skills students need with AI' )
		. $ul(
			array(
				$a( '/how-to-check-ai-answers/', 'How to check AI answers' ) . ' and ' . $a( '/think-first-prompt-second/', 'Think First, Prompt Second' ) . ' for independent learning.',
				$a( '/student-ai-study-skills/', 'Student AI study skills' ) . ' and the ' . $a( '/student-ai-privacy-guide/', 'student AI privacy guide' ) . '.',
				$a( '/timeline/ai-micro-credentials-and-short-courses/', 'AI micro-credentials and short courses for students' ) . '.',
			)
		)
		. $h2( 'Take part in AI Awareness Day 2027' )
		. $p( 'On <strong>Thursday 29 April 2027</strong>, every school is asked to commit to one AI literacy activity: a lesson, an assembly or a debate. Every resource here is free. ' . $a( '/', 'Find out how to take part' ) . '.' );
}

/**
 * AI training and CPD for teachers.
 */
function aiad_seo_guide_teachers(): string {
	extract( aiad_seo_guide_blocks() ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
	return $p( 'Most teachers have had no formal AI training: in the NEU’s survey of over 9,400 state school teachers, 79% said so (' . $a( '/timeline/ai-confidence/', 'see our summary' ) . '). Yet pupils already use AI for homework, and colleagues use it to plan. This guide brings together free AI training and CPD for teachers, from a first hour on what AI is to leading AI across a school.' )
		. $h2( 'Free AI courses for teachers' )
		. $ul(
			array(
				'<strong>BCS AI Confidence</strong>: free, hour-long online modules from BCS, The Chartered Institute for IT, tested in schools. One for anyone working in a school, one for leaders, one for SENCOs and one for careers leads. No membership needed. ' . $a( '/timeline/ai-confidence/', 'What’s in it' ) . '.',
				'<strong>DfE training materials</strong> on the safe and effective use of AI in schools, including a leadership toolkit. ' . $a( '/timeline/leadership-breakfast-briefing-on-dfe-ai-materials/', 'Our briefing with their lead developer' ) . ' explains what they cover.',
			)
		)
		. $h2( 'Short, practical CPD you can do today' )
		. $ul(
			array(
				$a( '/ai-literacy-periodic-table/', 'The AI Literacy Periodic Table' ) . ': 142 AI terms in plain English. Learn the words before you teach them.',
				$a( '/timeline/how-does-a-large-language-model-work/', 'How does a large language model work?' ) . ': tokens, attention and prediction in six steps.',
				$a( '/timeline/15-ai-buzzwords-teachers-2026/', '15 AI buzzwords every teacher should know' ) . ' and ' . $a( '/timeline/ai-speed-quiz-for-teachers/', 'the AI speed quiz for teachers' ) . '.',
				$a( '/timeline/misinformation-detector-teachers/', 'The misinformation challenge' ) . ': check headlines, AI outputs and viral posts before you share.',
				$a( '/timeline/experience-the-computing-curriculum/', 'Experience the computing curriculum' ) . ', for non-specialist teachers.',
			)
		)
		. $h2( 'Using AI safely in your teaching' )
		. $ul(
			array(
				$a( '/teacher-ai-verification-framework/', 'Teacher AI verification framework' ) . ': how to check what AI gives you before it reaches pupils.',
				$a( '/teacher-ai-privacy-guide/', 'Teacher AI privacy guide' ) . ': what never to put into an AI tool.',
				$a( '/teacher-ai-assessment-guide/', 'AI and assessment' ) . ': integrity and JCQ expectations.',
				$a( '/teacher-ai-lesson-planning-checklist/', 'AI lesson planning checklist' ) . ', ready to download.',
				$a( '/ai-tools/', 'AI tools for teachers' ) . ': tools for audio and video, content, images and design.',
			)
		)
		. $h2( 'A CPD pathway: the AI Champion Programme' )
		. $p( 'The ' . $a( '/ai-champion-programme/', 'AI Champion Programme' ) . ' builds AI leadership inside a school in five levels, from AI Aware to School AI Lead, so staff CPD has somewhere to go after the first session.' )
		. $h2( 'Live sessions on AI Awareness Day' )
		. $p( 'On AI Awareness Day 2026, teachers joined live CPD, including ' . $a( '/timeline/ai-for-all-teacher-training-virtual-cpd-session/', 'AI for All, run with Microsoft' ) . ' for primary and secondary teachers of every subject, and ' . $a( '/events/secondary-teacher-cpd/', 'a session for KS4 teachers' ) . ' with STEM Learning. Sessions for <strong>Thursday 29 April 2027</strong> will be announced in ' . $a( 'https://aiawarenessday.beehiiv.com/', 'the newsletter' ) . '.' )
		. $h2( 'Take part in AI Awareness Day 2027' )
		. $p( 'Use the day as your school’s AI CPD moment: one activity for staff, one for pupils. ' . $a( '/', 'Find out how to take part' ) . '.' );
}

/**
 * AI training for school leaders and SLT.
 */
function aiad_seo_guide_leaders(): string {
	extract( aiad_seo_guide_blocks() ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
	return $p( 'AI is already in your school, whether or not there is a plan for it: in pupils’ homework, in staff planning and in the tools you buy. For senior leaders the questions are about governance, safeguarding, data protection, policy and evidence. This guide gathers free AI training and tools for school leaders and SLT.' )
		. $h2( 'Training for leaders' )
		. $ul(
			array(
				'<strong>DfE training materials and leadership toolkit</strong> on the safe and effective use of AI. ' . $a( '/timeline/leadership-breakfast-briefing-on-dfe-ai-materials/', 'Our leadership briefing' ) . ', with the materials’ lead developer, covers the safeguarding updates and the module referenced in the proposed KCSIE.',
				'<strong>BCS AI Confidence for school leaders</strong>: a free, hour-long module on when to use AI, when not to, and what accountability looks like when a machine is involved in a decision. ' . $a( '/timeline/ai-confidence/', 'More about the course' ) . '.',
				$a( '/ai-champion-programme/', 'The AI Champion Programme' ) . ': build AI leadership in your staff, in five levels up to School AI Lead.',
			)
		)
		. $h2( 'Governance, policy and compliance' )
		. $ul(
			array(
				$a( '/school-ai-governance/', 'School AI governance' ) . ': a DfE-aligned checklist for leadership, policy, staff and pupils.',
				$a( '/dfe-ai-compliance-checklist/', 'DfE AI compliance checklist' ) . ': governance, safeguarding and readiness.',
				$a( '/ai-policy-generator/', 'School AI policy' ) . ': guidance on writing or adapting your policy, and ' . $a( '/timeline/england-ai-policy-schools-colleges-universities/', 'how England’s AI rules differ' ) . ' from primary to university.',
				$a( '/ai-risk-register/', 'AI risk register' ) . ': identify AI risks, assign owners and track controls.',
			)
		)
		. $h2( 'Know where your school stands' )
		. $ul(
			array(
				$a( '/timeline/student-parent-teacher-or-school-leader-audit-your-ai-usage-with-our-ai-risk-readiness-benchmark/', 'The AI Risk & Readiness Benchmark' ) . ': measure how dependent staff and pupils are becoming on AI, and where the risks lie. Free.',
				$a( '/school-ai-maturity/', 'School AI maturity framework' ) . ': from Emerging to Leading, with priority actions.',
				$a( '/annual-benchmark-review/', 'Annual benchmark review' ) . ' and the ' . $a( '/national-benchmark-report/', 'national benchmark report' ) . ' to compare and evidence progress.',
				$a( '/ai-awareness-day/', 'The AI Awareness Day framework' ) . ': a whole-school programme for leaders, staff, students and parents, built on your benchmark data.',
			)
		)
		. $h2( 'Buying and approving AI tools' )
		. $p( 'The DfE is consulting on a safety certificate for edtech and AI products used in schools. Until a scheme exists, the school makes the check itself: is the tool safe, does it protect pupil data, and does it actually help pupils learn? Our ' . $a( '/' . AIAD_SEO_GUIDE_SLUG . '/', 'AI literacy guide' ) . ' sets out The AI Pedagogy, our model for deciding which tools come into the classroom.' )
		. $h2( 'Lead your school into AI Awareness Day 2027' )
		. $p( 'On <strong>Thursday 29 April 2027</strong>, every school is asked to commit to one AI literacy activity. For leaders it is a chance to start the policy conversation with staff, pupils and parents together. ' . $a( '/', 'Find out how to take part' ) . '.' );
}

/**
 * AI for parents.
 */
function aiad_seo_guide_parents(): string {
	extract( aiad_seo_guide_blocks() ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
	return $p( 'Your child may already be using AI: for homework, in apps, on their phone or through a chatbot. You do not need to be an expert to help. What matters most is talking about it, staying curious together, and setting a few clear habits at home. This guide sets out how to support your child with AI at home, with free guides for parents.' )
		. $h2( 'Six ways to support your child with AI at home' )
		. $ul(
			array(
				'<strong>Talk about it.</strong> Ask what AI they use, what for, and what they think of it. ' . $a( '/talking-to-children-about-ai/', 'Conversation starters and questions to ask' ) . '.',
				'<strong>Explore it together.</strong> Try an AI tool side by side and ask it something you both know the answer to. Did it get it right?',
				'<strong>Check what it says.</strong> AI can sound sure and still be wrong. Show your child how to check an answer against another source. ' . $a( '/how-to-check-ai-answers/', 'How to check AI answers' ) . '.',
				'<strong>Keep homework honest.</strong> AI should help your child think, not do the thinking for them. ' . $a( '/parent-ai-homework-guide/', 'Parent AI homework guide' ) . '.',
				'<strong>Keep personal details private.</strong> No full names, addresses, school names or photos in AI tools. ' . $a( '/student-ai-privacy-guide/', 'What never to share' ) . '.',
				'<strong>Check the age rating.</strong> Many AI chatbots are not meant for young children. Look at the age limit before your child signs up.',
			)
		)
		. $h2( 'Keeping your child safe' )
		. $ul(
			array(
				$a( '/parent-ai-safety/', 'Parent AI safety guide' ) . ': helping your child use AI safely and responsibly at home.',
				$a( '/parent-deepfake-awareness/', 'Deepfake awareness for parents' ) . ': fake images, fake voices and AI-enabled harm, and what to do.',
				$a( '/timeline/parent-tips/', '5 tips to help your child use AI well' ) . ', including the signs of an unhealthy attachment to a chatbot.',
			)
		)
		. $h2( 'Learn about AI yourself' )
		. $ul(
			array(
				$a( '/ai-literacy-periodic-table/', 'The AI Literacy Periodic Table' ) . ': 142 AI words in plain English, to explore with your child.',
				$a( '/timeline/parents-teachers-on-raising-children-in-the-age-of-ai/', 'Raising children in the age of AI' ) . ': a calm, evidence-based talk for parents and teachers.',
				$a( '/timeline/student-parent-teacher-or-school-leader-audit-your-ai-usage-with-our-ai-risk-readiness-benchmark/', 'The AI Risk & Readiness Benchmark' ) . ': there is a version for parents to check your family’s AI habits. Free.',
				$a( '/think-first-prompt-second/', 'Think First, Prompt Second' ) . ' and ' . $a( '/student-ai-study-skills/', 'AI study skills' ) . ': the habits schools teach, to back up at home.',
			)
		)
		. $h2( 'AI Awareness Day 2027' )
		. $p( 'On <strong>Thursday 29 April 2027</strong>, schools across the country take part in AI Awareness Day. Ask your child’s school what they are planning, and ' . $a( '/', 'find out more' ) . '.' );
}
