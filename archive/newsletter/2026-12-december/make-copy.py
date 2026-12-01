# One source for the December newsletter: writes the Beehiiv copy (markdown) and the site update (block markup).
# Run from the theme root: python3 archive/newsletter/2026-12-december/make-copy.py
import html, re
SITE='SITE_URI'
doc=[]  # (kind, payload)
def P(t): doc.append(('p',t))
def H(t): doc.append(('h',t))
def I(n,alt): doc.append(('img',(n,alt)))
def B(l,u): doc.append(('btn',(l,u)))
def L(items): doc.append(('ul',items))
def O(items): doc.append(('ol',items))
def A(t,u): return f'<a href="{u}">{t}</a>'

I('07-big-news-for-schools','Big news for schools: three stories to know. Curriculum: media literacy from Year 1 and AI in GCSEs, closes 7 Feb. The PM: humans must remain in control of AI. Safety certificates for school AI, closes 4 Feb.')
P('Hello,')
P('Are we ready for the AI curriculum shake-up? Under the government’s new plans, pupils as young as five would start learning about media and news (the first step to spotting fake news), and teenagers would learn about AI, including in a broader Computing GCSE. At the same time, the Prime Minister has said humans must stay in control of AI, and the DfE wants views on safety certificates for the AI tools schools use. Here’s what it all means for you, then the rest of our news.')
H('Big news for schools')
P('<strong>A new national curriculum, with media literacy from Year 1.</strong> The government has published its proposals for England’s new national curriculum. Digital and media literacy would start in Year 1, so pupils as young as five would look at different kinds of media and news sources. Through primary they learn to recognise misleading content, and at secondary they learn how AI-generated content is made and how to judge its bias and trustworthiness. The Computing GCSE broadens to include data and AI, and digital technology, data and AI is among the areas being explored for new vocational GCSEs. The final curriculum is now due next summer, with first teaching from September 2028 and new GCSEs phased in from 2029. The consultation is open until 7 February 2027, and teachers can have their say. '+A('Respond to the curriculum consultation','https://www.gov.uk/government/consultations/education-for-all-a-national-curriculum-with-ambition-for-every-child'))
P('<strong>The Prime Minister: humans must remain in control of AI.</strong> Speaking to MPs on the Commons Liaison Committee, Andy Burnham called on nations to unite around one principle: humans must always keep control over AI systems. He set out four guardrails, announced a new AI Cabinet Committee that he will chair, and called for a global agreement through the UK’s G20 presidency. The same question sits at the heart of our 2027 theme, Keep Humans in the Loop, and it makes a ready-made question for any classroom: who should be in control of AI, and how would we know if we weren’t? '+A('Read the government’s announcement','https://www.gov.uk/government/news/prime-minister-andy-burnham-we-need-to-draw-a-line-in-the-sand-humans-must-remain-in-control-of-ai'))
P('<strong>Safety certificates for AI used in schools.</strong> The DfE is consulting on a scheme to certify the safety of edtech and AI products used in schools: web filtering, tools that handle sensitive pupil data, AI tools that students use directly, and personalised learning tools. It would check safety, not whether a tool helps pupils learn, and would take at least 18 months to set up. Until then, choosing AI tools stays a human judgement for every school. The consultation closes on 4 February 2027. '+A('Have your say on AI safety certificates','https://www.gov.uk/government/consultations/introducing-an-edtech-and-ai-product-safety-certification-scheme'))
P('You can start now: our new AI Literacy Periodic Table, below, has Misinformation, Disinformation and Malinformation ready for older pupils, with ideas for younger ones.')
H('The AI Literacy Periodic Table'); I('01-periodic-table','New on our site: 142 AI words, one table. The AI Literacy Periodic Table, free for every classroom, with seven families and 55 compounds. Tiles include Chatbot, Hallucination, Deepfake and Bias.')
P('Many older students already use a chatbot. Far fewer could tell you what one actually is. So in November we launched our most complete AI literacy tool yet, for upper primary right through to university: the <strong>AI Literacy Periodic Table</strong>.')
P('It breaks AI down into 142 words, grouped into seven families like a chemistry table, from the foundations everything is built on to the governance that holds it together. Every word has:')
L(['<strong>A picture</strong> made for the classroom, and a plain-English definition','<strong>A question to talk about</strong>, and the issues it raises','<strong>The lessons and resources</strong> that teach it'])
P('Put a word on the board with the definition hidden and let the room guess first. Combine words into compounds (Chatbot + Hallucination = Confident but Wrong), run a debate, or print cards and an A3 poster for a display. Free, no sign-up, from Key Stage 2 up.')
P('<strong>It’s not just for young people.</strong> Teachers can test their own knowledge with the ten-question Buzzword check, and the table runs from first words like Chatbot and Algorithm to the technical terms behind today’s AI, such as Transformer, Embedding and Fine-Tuning, so it works in college and university too.')
P('<strong>Handled with care.</strong> Words that touch on sensitive topics, such as Deepfake and Chatbot, carry a safeguarding note for teachers and point students to support, including Childline (0800 1111), Childline’s Report Remove tool (for under-18s who want a nude image of themselves taken offline) and, where it fits, Samaritans (116 123). If a pupil discloses anything, follow your school’s safeguarding procedures and tell your designated safeguarding lead.')
P('New to it? Our launch post sets out five ways to use it in school, from preparing for the National AI Conversation to building a display board. '+A('Read the five ways',SITE+'/timeline/ai-literacy-periodic-table-launch/'))
P('Which word would you put on your board first? Just reply and tell us.')
B('Explore the periodic table',SITE+'/ai-literacy-periodic-table/')
H('Try it: Mis, dis or mal?'); I('08-mis-dis-mal','Try it: Mis, dis or mal? One card from the table: Hallucination plus Recommendation Engine equals Misinformation, false and shared by mistake. Debate it: if you share something false without knowing, is it your fault?')
P('Here’s a taste of how the table handles it, with the misinformation the new curriculum wants pupils to spot. Two elements, Hallucination and Recommendation Engine, combine into <strong>Misinformation</strong>: a false claim made up by an AI that people believe and pass on by mistake, while recommendation feeds show it to more and more people.')
P('<strong>For example:</strong> a chatbot’s invented “fact” about a school closure is screenshotted and shared in a parents’ group.')
P('<strong>Debate it:</strong> if you share something false without knowing, is it your fault?')
L(['<strong>Yes:</strong> pressing share makes you a publisher. The harm is the same whether you meant it or not, and a ten-second check is a small thing to ask.','<strong>No:</strong> nobody has time to check everything they see. Feeds are built to make you share before you think, and AI mistakes sound sure of themselves and look real.'])
P('<strong>Keep humans in the loop:</strong> check a claim with a trusted source before you share it, and correct it if you already passed it on.')
P('Then try its two partners: <strong>Disinformation</strong> (false, and shared on purpose) and <strong>Malinformation</strong> (true, but used to cause harm). This card is written for secondary pupils. With younger ones, start with the word Misinformation and its question: “Have you ever shared something that turned out to be false? How did you find out?”')
B('Try Mis, dis or mal?',SITE+'/ai-literacy-periodic-table/#alpt-cp-ha-rc')
H('Find Santa'); I('02-find-santa','AI Literacy Periodic Table, 1 to 25 December. Where is Santa hiding today? New riddle every day. Read the riddle, open a word’s card, then ask “Is Santa here?”')
P('Until 25 December, the periodic table has a riddle a day. Each one describes a word on the table, and Santa is hiding in that word’s card. You get three guesses, with warm and cold hints, and a streak to keep going.')
P('<strong>Day 1’s riddle, to get you started:</strong> “Ask me out loud to set a timer for the mince pies or add tinsel to the shopping list, and I’ll do it. I live in your phone or smart speaker. Who am I?” Open a word’s card on the table and press “Is Santa here?” to check.')
P('It makes a five-minute festive starter: press “Show to class” to put the riddle on the board, and let the room argue over the answer.')
B('Play today’s riddle',SITE+'/ai-literacy-periodic-table/')
H('One month to go'); I('03-one-month-to-go','National AI Conversation. One month to go: classrooms, schools and trusts start debating AI on 1 January 2027.')
P('The National AI Conversation opens on <strong>1 January 2027</strong>. From January to April, primary, secondary and post-16 students question, discuss and debate the role AI should play in their lives, building to AI Awareness Day on <strong>Thursday 29 April 2027</strong>.')
I('06b-ways-to-engage','More ways to engage. Pick your level: start with one class, go as far as a national debate. Classroom Conversation, School Debate, MAT Debate, and our flagship, the National Debate Network.')
L(['<strong>Classroom Conversation:</strong> one theme, a five-minute starter and a class discussion.','<strong>School Debate:</strong> class vs class, house vs house or year vs year.','<strong>MAT Debate:</strong> schools across your trust debate each other.','<strong>National Debate Network:</strong> our flagship, debating schools beyond your own.'])
P('We’ll share how to sign up in the January issue. Want a head start? The '+A('lesson starters on our resources page',SITE+'/resources/')+' are ready to use now.')
B('Explore the National AI Conversation',SITE+'/national-conversation/')
H('Four new reads'); I('04-four-new-reads','Worth a read: four new reads. England’s AI rules depend on where you study. The Milburn Review and AI skills. The 2 Out of 3 Principle. The crazy week in AI.')
P('<strong>England’s AI rules depend on where you study.</strong> No Act of Parliament requires an AI policy, so every school, trust, college and university writes its own. We read ten published policies, from a Sheffield primary to three universities, and set out six simple checks for yours. '+A('Read our AI policy article',SITE+'/timeline/england-ai-policy-schools-colleges-universities/'))
P('<strong>The Milburn Review and AI skills.</strong> Alan Milburn’s review calls for AI skills training for every young person, but doesn’t say what AI skills are. Here’s our view, from the classroom to the workplace. '+A('Read our response',SITE+'/timeline/milburn-review-ai-work-readiness/'))
P('<strong>The 2 Out of 3 Principle.</strong> In a guest post, Phil Wickins suggests splitting any task into thinking, doing and evaluating, and keeping humans in charge of at least two. Then let pupils argue about which two. '+A('Read the guest post',SITE+'/timeline/two-out-of-three-principle/'))
P('<strong>The crazy week in AI.</strong> Seven stories from one week, in plain English, each with what it means for teachers. '+A('Catch up on the crazy week in AI',SITE+'/timeline/crazy-week-in-ai/'))
H('Partner with us'); I('12-partner-with-us','Partner with us. Join the loop: we’re welcoming new partners and sponsors for AI Awareness Day 2027. The five theme tiles in a ring, with one open place marked Your organisation.')
P('The National AI Conversation is our biggest season yet, and for the first time we’re inviting organisations to support the campaign directly, as partners and sponsors: from contributing resources to supporting the National Debate Network, or even sponsoring the day itself. If that sounds like your organisation, get in touch through our contact form (choose “Organisation”) or simply reply to this email.')
B('Talk to us about partnering',SITE+'/#contact')
H('Three quick ways to get involved')
L(['<strong>Planning on leading a debate next year?</strong> Let us know: we’re more than willing to support you. Email '+A('info@aiawarenessday.co.uk','mailto:info@aiawarenessday.co.uk')+' or simply reply to this email.',
   '<strong>Before term ends:</strong> take the '+A('free AI audit',SITE+'/timeline/ai-risk-readiness-benchmark/')+' (10–15 minutes, anonymous) and see where your school stands.',
   '<strong>Follow us on Instagram</strong> at '+A('@aiawarenessday','https://www.instagram.com/aiawarenessday/')+' for a big question a week, and share your hot take on AI by inviting us as a collaborator.'])
H('Coming up'); I('06-coming-up','Coming up: mark your calendar. 1 to 25 December, Find Santa on the periodic table. 1 January 2027, the National Conversation opens. 29 April 2027, AI Awareness Day.')
L(['<strong>1–25 December:</strong> Find Santa, a riddle a day on the periodic table','<strong>1 January 2027:</strong> the National AI Conversation opens','<strong>4 and 7 February 2027:</strong> the AI safety and national curriculum consultations close','<strong>Thursday 29 April 2027:</strong> AI Awareness Day','<strong>Summer 2027:</strong> the new national curriculum is due to be published'])
P('Thank you for everything you’ve done with us this year. Have a restful break, and we’ll see you in January.')

def block(k,v,site):
    if k=='p': return f'<!-- wp:paragraph -->\n<p>{v}</p>\n<!-- /wp:paragraph -->'
    if k=='h': return f'<!-- wp:heading {{"textColor":"responsible-deep"}} -->\n<h2 class="wp-block-heading has-responsible-deep-color has-text-color">{v}</h2>\n<!-- /wp:heading -->'
    if k=='img': return f'<!-- wp:image {{"sizeSlug":"full","linkDestination":"none"}} -->\n<figure class="wp-block-image size-full"><img src="IMG:{v[0]}" alt="{html.escape(v[1])}"/></figure>\n<!-- /wp:image -->'
    if k=='btn': return f'<!-- wp:buttons -->\n<div class="wp-block-buttons"><!-- wp:button -->\n<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{v[1]}">{v[0]}</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->'
    if k=='ol': return '<!-- wp:list {"ordered":true} -->\n<ol class="wp-block-list">'+''.join(f'<!-- wp:list-item -->\n<li>{i}</li>\n<!-- /wp:list-item -->' for i in v)+'</ol>\n<!-- /wp:list -->'
    if k=='ul': return '<!-- wp:list -->\n<ul class="wp-block-list">'+''.join(f'<!-- wp:list-item -->\n<li>{i}</li>\n<!-- /wp:list-item -->' for i in v)+'</ul>\n<!-- /wp:list -->'
# On the website there is no email to reply to.
WEB={' or simply reply to this email.':'.','Which word would you put on your board first? Just reply and tell us.':'Which word would you put on your board first? Tell us on <a href="https://www.instagram.com/aiawarenessday/">Instagram</a> or LinkedIn.'}
def web(v):
    if isinstance(v,list):
        return [web(i) for i in v]
    if isinstance(v,str):
        for a,b in WEB.items(): v=v.replace(a,b)
    return v
site=[block(k,web(v),True) for k,v in doc if not (k=='p' and v=='Hello,')]
site.append(block('p','Get every newsletter in your inbox: <a href="https://aiawarenessday.beehiiv.com/subscribe">subscribe for free</a>.',True))
open('inc/articles/december-2026-newsletter.html','w').write('\n\n'.join(site)+'\n')

def md(t):
    t=re.sub(r'<a href="([^"]+)">([^<]+)</a>',r'[\2](\1)',t); t=re.sub(r'</?strong>','**',t); return t.replace('&amp;','&').replace('SITE_URI','https://aiawarenessday.co.uk')
out=['# December 2026 newsletter: the AI Literacy Periodic Table (plus the November round-up)','',
'Banners: `beehiiv-upload/` (transparent, 1200×600), made by `archive/design-kit/dec-banners.html` + `render-dec-banners.mjs`, plus two November banners reused (12-partner-with-us, 06-ways-to-engage). The website version is `inc/articles/december-2026-newsletter.html`; both are written by one script, so they say the same thing.','',
'- **Title / subject (88 characters):** Are we ready for the AI curriculum shake-up? Five-year-olds could learn to spot fake news',
'- **Subtitle / preview text (76 characters):** Plus the PM on human control of AI, AI safety checks and a riddle a day.','','---','']
for k,v in doc:
    if k=='p': out+= [md(v),'']
    elif k=='h': out+= ['## '+md(v),'']
    elif k=='img': out+= [f'[{v[0]}.png] Alt text: {v[1]}','']
    elif k=='btn': out+= [f'Button: **{v[0]}** → {md(v[1])}','']
    elif k=='ol': out+= [f'{n}. '+md(i) for n,i in enumerate(v,1)]+['']
    elif k=='ul': out+= ['- '+md(i) for i in v]+['']
out+=["Know a colleague who’d enjoy this? Forward it on, or send them to aiawarenessday.co.uk to sign up. And just reply to this email to tell us what you’d like to see next.",'','Keep Humans in the Loop,','The AI Awareness Day team','']
open('archive/newsletter/2026-12-december/newsletter-copy.md','w').write('\n'.join(out))
