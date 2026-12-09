import re
import os

with open('portfolio_index.html', 'r', encoding='utf-8') as f:
    content = f.read()

# Find the exact img tag or phw div
match = re.search(r'(<div class="phw">[\s\S]*?<img src="data:image/[^"]+"[^>]*>[\s\S]*?</div>)', content)
if not match:
    # Try finding just the img tag
    match_img = re.search(r'(<img src="data:image/[^"]+"[^>]*>)', content)
    if match_img:
        phw_tag = f'<div class="phw">{match_img.group(1)}</div>'
    else:
        raise Exception("Could not find base64 image tag in portfolio_index.html")
else:
    phw_tag = match.group(1)

print(f"Successfully extracted photo tag. Length: {len(phw_tag)}")

new_html = f'''<!DOCTYPE html>
<html lang="en" class="js">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Rehan Ahmad | Full Stack Developer & AI Engineer</title>
<meta name="description" content="Portfolio of Rehan Ahmad, Full Stack Developer with 2+ years of experience building modern React/Next.js apps, AI features, payment systems, and scalable Node.js backends.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,400&display=swap" rel="stylesheet">
<style>
:root {{
  --bg: #0b0e1b;
  --bg2: #141830;
  --bg-card: rgba(20, 24, 48, 0.7);
  --tx: #f3f5fc;
  --mu: #9fa7cb;
  --mu-light: #c5cbf0;
  --ac: #7f95ff;
  --ac-glow: rgba(127, 149, 255, 0.22);
  --ln: rgba(143, 162, 255, 0.16);
  --ln-subtle: rgba(255, 255, 255, 0.07);
  --d: 'Bricolage Grotesque', system-ui, sans-serif;
  --body: 'DM Sans', system-ui, sans-serif;
  --pad: clamp(1.2rem, 4vw, 3.5rem);
  --gut: max(var(--pad), calc((100vw - 1180px)/2));
}}

* {{
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}}

html {{
  scroll-behavior: smooth;
  color-scheme: dark;
}}

body {{
  background: var(--bg);
  color: var(--tx);
  font: 400 1rem/1.65 var(--body);
  -webkit-font-smoothing: antialiased;
  overflow-x: hidden;
  position: relative;
}}

/* Subtle ambient background glow */
body::before {{
  content: "";
  position: fixed;
  top: -20%;
  left: 30%;
  width: 50vw;
  height: 50vw;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(127, 149, 255, 0.08) 0%, transparent 70%);
  pointer-events: none;
  z-index: 0;
}}

h1, h2, h3, h4 {{
  font-family: var(--d);
  line-height: 1.15;
  letter-spacing: -0.02em;
  color: var(--tx);
}}

a {{
  color: inherit;
}}

:focus-visible {{
  outline: 2px solid var(--ac);
  outline-offset: 3px;
}}

/* Top Scroll Progress Bar */
.bar {{
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  background: linear-gradient(90deg, #6c82ff, var(--ac), #b4c2ff);
  transform: scaleX(var(--s, 0));
  transform-origin: 0 50%;
  z-index: 50;
  box-shadow: 0 0 10px var(--ac);
}}

/* Initial Preloader */
.ld {{
  position: fixed;
  inset: 0;
  z-index: 60;
  background: var(--bg);
  display: grid;
  place-items: center;
  font: 800 clamp(1.6rem, 5vw, 2.8rem)/1 var(--d);
  letter-spacing: -0.03em;
  color: var(--tx);
  transition: transform 0.8s cubic-bezier(0.76, 0, 0.24, 1);
}}
body.ready .ld {{
  transform: translateY(-100%);
  pointer-events: none;
}}

/* Header & Nav */
header {{
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  z-index: 40;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.9rem var(--gut);
  background: rgba(11, 14, 27, 0.85);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  border-bottom: 1px solid var(--ln-subtle);
  transition: padding 0.3s;
}}

header b {{
  font: 800 1.2rem var(--d);
  letter-spacing: -0.02em;
  background: linear-gradient(135deg, #fff 30%, var(--ac));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}}

header nav {{
  display: flex;
  gap: clamp(0.75rem, 2vw, 1.8rem);
  align-items: center;
}}

header a {{
  text-decoration: none;
  color: var(--mu);
  font-size: clamp(0.82rem, 0.72rem + 0.3vw, 0.95rem);
  font-weight: 500;
  transition: color 0.25s, transform 0.2s;
  padding: 0.2rem 0.1rem;
}}

header a:hover,
header a.on {{
  color: var(--tx);
}}

/* =========================================
   HERO SCROLL-DRIVEN SECTION
   ========================================= */
.track {{
  height: 720vh; /* Smooth, measured scrolling for 7 panels */
  position: relative;
}}

.stage {{
  position: sticky;
  top: 0;
  height: 100svh;
  display: grid;
  grid-template-columns: minmax(220px, 320px) 1fr;
  column-gap: clamp(1.4rem, 4vw, 3.5rem);
  padding: 0 var(--gut);
  align-items: center;
  overflow: hidden;
  max-width: 1280px;
  margin: 0 auto;
}}

/* Photo Container - Clean portrait presentation, NO background arch */
.phw {{
  grid-column: 1;
  grid-row: 1;
  position: relative;
  width: 100%;
  max-width: 320px;
  max-height: min(68svh, 480px);
  aspect-ratio: 760 / 1139;
  justify-self: center;
  align-self: center;
  display: flex;
  align-items: center;
  justify-content: center;
}}

.phw img {{
  width: 100%;
  height: 100%;
  max-height: 100%;
  object-fit: contain;
  object-position: center bottom;
  display: block;
  border-radius: 1.25rem;
  filter: drop-shadow(0 16px 36px rgba(0, 0, 0, 0.55));
  transition: opacity 0.9s 0.2s, transform 1s 0.2s cubic-bezier(0.2, 0.7, 0.2, 1);
}}

body:not(.ready) .phw img {{
  opacity: 0;
  transform: translateY(30px) scale(0.96);
}}

/* Content Container (Text & Panels) */
.L {{
  grid-column: 2;
  grid-row: 1;
  display: flex;
  flex-direction: column;
  gap: clamp(0.7rem, 2vh, 1.4rem);
  min-width: 0;
  position: relative;
  z-index: 2;
}}

.panels {{
  display: grid;
  min-width: 0;
  position: relative;
}}

/* Individual Panel - Bulletproof transition prevents text-over-text collision */
.p {{
  grid-area: 1 / 1;
  display: flex;
  flex-direction: column;
  justify-content: flex-start;
  align-items: flex-start;
  gap: clamp(0.4rem, 1.1vw, 0.8rem);
  opacity: 0;
  visibility: hidden;
  pointer-events: none;
  transform: translateY(18px);
  transition: opacity 0.2s ease, transform 0.2s ease, visibility 0.2s ease;
  min-width: 0;
}}

.p.on {{
  opacity: 1;
  visibility: visible;
  pointer-events: auto;
  transform: translateY(0);
  transition: opacity 0.35s cubic-bezier(0.16, 1, 0.3, 1), transform 0.35s cubic-bezier(0.16, 1, 0.3, 1), visibility 0.35s;
}}

.p.out {{
  opacity: 0;
  visibility: hidden;
  pointer-events: none;
  transform: translateY(-18px);
  transition: opacity 0.18s ease, transform 0.18s ease, visibility 0.18s ease;
}}

body:not(.ready) .p.on {{
  opacity: 0;
  transform: translateY(24px);
}}

/* Hero Typography - Sized with care, never overwhelming */
.p h1 {{
  font-size: clamp(1.8rem, 1.1rem + 2.2vw, 2.9rem);
  font-weight: 800;
  letter-spacing: -0.025em;
  line-height: 1.12;
  overflow-wrap: break-word;
}}

.p h2 {{
  font-size: clamp(1.35rem, 0.95rem + 1.2vw, 2rem);
  font-weight: 700;
  letter-spacing: -0.02em;
  line-height: 1.2;
  overflow-wrap: break-word;
}}

.role {{
  font: 600 clamp(0.95rem, 0.82rem + 0.4vw, 1.2rem)/1.3 var(--d);
  color: var(--ac);
  letter-spacing: -0.01em;
}}

.p > p {{
  max-width: 38rem;
  color: var(--mu);
  font-size: clamp(0.88rem, 0.82rem + 0.22vw, 1.05rem);
  line-height: 1.58;
}}

/* Quick Tech Chips */
.chips {{
  list-style: none;
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
  padding: 0;
  margin-top: 0.25rem;
}}

.chips li {{
  border: 1px solid var(--ln);
  border-radius: 99px;
  padding: 0.2rem 0.65rem;
  font-size: clamp(0.72rem, 0.68rem + 0.15vw, 0.84rem);
  background: var(--bg2);
  color: var(--mu-light);
  white-space: nowrap;
}}

/* Hero Panel Indicator Buttons */
.idx {{
  display: flex;
  gap: clamp(0.4rem, 1.2vw, 0.85rem);
  flex-wrap: wrap;
  margin-top: 0.4rem;
  padding-top: 0.4rem;
  border-top: 1px solid var(--ln-subtle);
}}

.idx button {{
  background: none;
  border: 0;
  border-bottom: 2px solid transparent;
  color: var(--mu);
  font: 500 clamp(0.74rem, 0.68rem + 0.2vw, 0.88rem) var(--body);
  padding: 0.3rem 0.15rem;
  cursor: pointer;
  transition: color 0.25s, border-color 0.25s;
}}

.idx button:hover {{
  color: var(--tx);
}}

.idx button.on {{
  color: var(--tx);
  border-color: var(--ac);
  font-weight: 600;
}}

/* =========================================
   CONTENT SECTIONS (Work, Experience, Skills, Education, Contact)
   ========================================= */
.sec {{
  padding: 12vh var(--gut) 4vh;
  position: relative;
  z-index: 1;
}}

.sec-title {{
  font-size: clamp(1.8rem, 1.2rem + 2vw, 2.8rem);
  margin-bottom: 0.6rem;
  letter-spacing: -0.025em;
}}

.sec-desc {{
  color: var(--mu);
  font-size: clamp(0.92rem, 0.85rem + 0.2vw, 1.05rem);
  max-width: 36rem;
  margin-bottom: 2.5rem;
}}

.grid-cards {{
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}}

.card {{
  background: var(--bg-card);
  border: 1px solid var(--ln);
  border-radius: 1.1rem;
  padding: clamp(1.4rem, 3vw, 2rem);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  transition: transform 0.3s, border-color 0.3s, box-shadow 0.3s;
}}

.card:hover {{
  border-color: rgba(143, 162, 255, 0.35);
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
  transform: translateY(-2px);
}}

.card-header {{
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-bottom: 0.6rem;
}}

.card-header h3 {{
  font-size: clamp(1.2rem, 1rem + 0.4vw, 1.45rem);
  font-weight: 700;
}}

.card-tag {{
  color: var(--ac);
  font-size: 0.88rem;
  font-weight: 500;
}}

.card-sub {{
  color: var(--mu);
  font-size: 0.9rem;
  margin-bottom: 0.9rem;
}}

.card p {{
  color: var(--mu-light);
  font-size: clamp(0.88rem, 0.84rem + 0.15vw, 0.98rem);
  line-height: 1.6;
  margin-bottom: 1.1rem;
}}

/* Skills Table / Grid */
.skills-grid {{
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 1.2rem;
}}

.skill-category {{
  background: var(--bg-card);
  border: 1px solid var(--ln);
  border-radius: 1rem;
  padding: 1.4rem;
}}

.skill-category h3 {{
  font-size: 1.1rem;
  color: var(--ac);
  margin-bottom: 0.6rem;
}}

.skill-category p {{
  color: var(--mu-light);
  font-size: 0.92rem;
  line-height: 1.55;
}}

/* Contact Section */
.ct {{
  padding-bottom: 8vh;
}}

.ct-box {{
  background: linear-gradient(145deg, rgba(20, 24, 48, 0.8), rgba(15, 18, 38, 0.9));
  border: 1px solid var(--ln);
  border-radius: 1.4rem;
  padding: clamp(2rem, 5vw, 3.5rem);
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1.2rem;
}}

.ct a.email-link {{
  font: 800 clamp(1.3rem, 1rem + 2.5vw, 2.6rem)/1.1 var(--d);
  color: var(--tx);
  text-decoration: none;
  border-bottom: 2px solid var(--ac);
  overflow-wrap: anywhere;
  word-break: break-all;
  transition: color 0.25s, border-color 0.25s;
}}

.ct a.email-link:hover {{
  color: var(--ac);
}}

.ct-meta {{
  color: var(--mu);
  font-size: 1rem;
}}

.ct-links {{
  display: flex;
  gap: 1.2rem;
  flex-wrap: wrap;
  justify-content: center;
  margin-top: 0.6rem;
}}

.ct-links a {{
  background: var(--bg2);
  border: 1px solid var(--ln);
  padding: 0.5rem 1.4rem;
  border-radius: 99px;
  text-decoration: none;
  font-weight: 500;
  font-size: 0.92rem;
  transition: all 0.25s;
}}

.ct-links a:hover {{
  border-color: var(--ac);
  color: var(--tx);
  transform: translateY(-2px);
}}

/* Footer */
footer {{
  padding: 4vh var(--gut);
  text-align: center;
  color: var(--mu);
  font-size: 0.88rem;
  border-top: 1px solid var(--ln-subtle);
}}

/* Scroll reveal helper */
.js .rv {{
  opacity: 0;
  transform: translateY(20px);
  transition: opacity 0.7s cubic-bezier(0.2, 0.7, 0.2, 1), transform 0.7s cubic-bezier(0.2, 0.7, 0.2, 1);
}}
.js .rv.in {{
  opacity: 1;
  transform: none;
}}

/* =========================================
   RESPONSIVE DESIGN BREAKPOINTS
   ========================================= */

/* Tablet (<= 860px) */
@media (max-width: 860px) {{
  .stage {{
    grid-template-columns: clamp(140px, 24vw, 220px) 1fr;
    column-gap: 1.4rem;
  }}
  .phw {{
    max-width: 220px;
    max-height: min(60svh, 340px);
  }}
  .sec {{
    padding: 10vh var(--gut) 3vh;
  }}
}}

/* Mobile (<= 560px) - STRICT SIDE-BY-SIDE PRESERVED */
@media (max-width: 560px) {{
  .stage {{
    grid-template-columns: clamp(92px, 28vw, 130px) 1fr;
    column-gap: 0.85rem;
    padding: 0 var(--pad);
  }}
  .phw {{
    max-width: clamp(92px, 28vw, 130px);
    max-height: min(48svh, 210px);
    border-radius: 0.9rem;
  }}
  .phw img {{
    border-radius: 0.9rem;
  }}
  .L {{
    gap: 0.5rem;
  }}
  .p {{
    gap: 0.35rem;
  }}
  .p h1 {{
    font-size: clamp(1.22rem, 5.2vw, 1.55rem);
    line-height: 1.15;
  }}
  .p h2 {{
    font-size: clamp(1.05rem, 4.2vw, 1.3rem);
    line-height: 1.2;
  }}
  .role {{
    font-size: clamp(0.78rem, 2.8vw, 0.92rem);
  }}
  .p > p {{
    font-size: clamp(0.76rem, 2.7vw, 0.86rem);
    line-height: 1.45;
  }}
  .chips li {{
    font-size: 0.68rem;
    padding: 0.12rem 0.45rem;
  }}
  .idx {{
    gap: 0.25rem 0.5rem;
  }}
  .idx button {{
    font-size: 0.7rem;
    padding: 0.15rem 0;
  }}
  .sec {{
    padding: 8vh var(--pad) 2vh;
  }}
  .card {{
    padding: 1.2rem;
  }}
}}

/* Extra Small (<= 360px, e.g. 320px devices) */
@media (max-width: 360px) {{
  .stage {{
    grid-template-columns: 85px 1fr;
    column-gap: 0.6rem;
    padding: 0 0.75rem;
  }}
  .phw {{
    max-width: 85px;
    max-height: 150px;
  }}
  .p h1 {{ font-size: 1.15rem; }}
  .p h2 {{ font-size: 0.96rem; }}
  .p > p {{ font-size: 0.72rem; line-height: 1.38; }}
  .chips li {{ font-size: 0.64rem; padding: 0.1rem 0.4rem; }}
  .idx button {{ font-size: 0.66rem; }}
}}

/* Landscape / Short Viewports */
@media (max-height: 560px) {{
  .stage {{
    padding-top: 2.2rem;
  }}
  .phw {{
    max-height: 50svh;
  }}
  .p h1 {{ font-size: 1.3rem; }}
  .p h2 {{ font-size: 1.1rem; }}
  .p > p {{ font-size: 0.8rem; line-height: 1.35; }}
  .idx {{ display: none; }}
}}

@media (prefers-reduced-motion: reduce) {{
  * {{
    transition: none !important;
    scroll-behavior: auto !important;
  }}
  .ld {{ display: none; }}
  .js .rv {{ opacity: 1; transform: none; }}
}}
</style>
</head>
<body>

<div class="bar"></div>
<div class="ld" aria-hidden="true">Rehan Ahmad</div>

<header>
  <b>RA</b>
  <nav>
    <a href="#work">Work</a>
    <a href="#skills">Skills</a>
    <a href="#experience">Experience</a>
    <a href="#education">Education</a>
    <a href="#contact">Contact</a>
  </nav>
</header>

<main>
  <!-- Hero Scroll Section: 7 comprehensive panels -->
  <div class="track">
    <section class="stage" aria-label="Rehan Ahmad - Portfolio Overview">
      
      <!-- Side 1: Photo (Left side, clean portrait without background shape) -->
      {phw_tag}

      <!-- Side 2: Text & Scroll Panels (Right side) -->
      <div class="L">
        <div class="panels">
          
          <!-- Panel 1: Intro -->
          <div class="p on">
            <h1>Rehan Ahmad</h1>
            <div class="role">Full Stack Developer & AI Engineer</div>
            <p>I build complete web applications and smart digital features for businesses — handling everything from intuitive interfaces on screen to reliable servers and databases behind the scenes.</p>
            <ul class="chips">
              <li>React.js</li>
              <li>Next.js</li>
              <li>Node.js</li>
              <li>Python</li>
              <li>MongoDB</li>
            </ul>
          </div>

          <!-- Panel 2: Frontend & Modern Websites -->
          <div class="p">
            <h2>Fast, Modern Web Apps</h2>
            <div class="role">Clean design that works seamlessly everywhere</div>
            <p>I craft fast, responsive websites that load in seconds, look great on any phone, tablet, or desktop, and rank higher on Google search.</p>
            <ul class="chips">
              <li>Next.js 16</li>
              <li>React.js</li>
              <li>TypeScript</li>
              <li>Tailwind CSS</li>
              <li>Responsive UI</li>
            </ul>
          </div>

          <!-- Panel 3: Practical AI -->
          <div class="p">
            <h2>Smart Features Powered by AI</h2>
            <div class="role">Real intelligence built for business value</div>
            <p>I add practical AI to products — predicting sales trends, automatically summarizing customer reviews, and intelligently matching people to jobs using deep semantic search.</p>
            <ul class="chips">
              <li>TensorFlow.js</li>
              <li>HuggingFace</li>
              <li>OpenAI API</li>
              <li>Google Gemini API</li>
              <li>Smart Matching</li>
            </ul>
          </div>

          <!-- Panel 4: Payments & Trust -->
          <div class="p">
            <h2>Payments & Security</h2>
            <div class="role">Safe checkout, escrow, and subscriptions</div>
            <p>I build seamless payment flows with Stripe and PayPal, escrow payments for multi-sided marketplaces, subscription billing, and rock-solid user authentication to protect customer data.</p>
            <ul class="chips">
              <li>Stripe</li>
              <li>PayPal</li>
              <li>Escrow Billing</li>
              <li>JWT & OAuth 2.0</li>
              <li>Firebase Auth</li>
            </ul>
          </div>

          <!-- Panel 5: Backend & APIs -->
          <div class="p">
            <h2>Reliable Backend & APIs</h2>
            <div class="role">High-performance server architecture</div>
            <p>I engineer the behind-the-scenes engine that connects your app smoothly to databases, external services, and cloud storage — fast, secure, and built to handle real traffic.</p>
            <ul class="chips">
              <li>Node.js</li>
              <li>Express.js</li>
              <li>FastAPI</li>
              <li>RESTful APIs</li>
              <li>MongoDB</li>
            </ul>
          </div>

          <!-- Panel 6: Dashboards & Realtime -->
          <div class="p">
            <h2>Live Dashboards & Analytics</h2>
            <div class="role">Instant metrics and real-time control panels</div>
            <p>Custom control panels that let business owners track activity in real-time — live staff check-ins on interactive maps, instant chat, automated email notifications, and PDF reports.</p>
            <ul class="chips">
              <li>React Dashboards</li>
              <li>WebSockets</li>
              <li>Live Maps</li>
              <li>Real-time Charts</li>
              <li>PDF Reports</li>
            </ul>
          </div>

          <!-- Panel 7: Track Record & Experience -->
          <div class="p">
            <h2>2+ Years Shipping Production Code</h2>
            <div class="role">Proven results across client platforms</div>
            <p>From frontend developer to full stack lead at SYSFOC Web Solutions — successfully architecting and shipping marketplaces, stores, and AI tools with a 3.72 CGPA in Computer Science.</p>
            <ul class="chips">
              <li>SYSFOC Web Solutions</li>
              <li>GuardMate</li>
              <li>E-Commerce</li>
              <li>BS Computer Science</li>
            </ul>
          </div>

        </div>

        <!-- Navigation Buttons for Panels -->
        <div class="idx">
          <button class="on">About</button>
          <button>Web Apps</button>
          <button>AI Features</button>
          <button>Payments</button>
          <button>Backend</button>
          <button>Dashboards</button>
          <button>Experience</button>
        </div>

      </div>

    </section>
  </div>

  <!-- Projects Section -->
  <section class="sec" id="work">
    <h2 class="sec-title">Featured Projects</h2>
    <p class="sec-desc">Production applications and platforms engineered with modern stacks and AI capabilities.</p>

    <div class="grid-cards">
      
      <!-- Project 1: GuardMate -->
      <div class="card">
        <div class="card-header">
          <h3>GuardMate</h3>
          <span class="card-tag">Marketplace & AI Matching</span>
        </div>
        <div class="card-sub">Next.js • TypeScript • Python • FastAPI • MongoDB • HuggingFace • WebSockets • Stripe • PayPal</div>
        <p>A complete online security services marketplace where security companies post jobs and verified guards apply. Built three dedicated role-based portals (Admin, Boss, Guard) with interactive map check-ins, real-time WebSocket chat, and secure escrow payments with automated payouts and platform commissions. Developed a custom Python/FastAPI microservice using HuggingFace Sentence Transformers (all-MiniLM-L6-v2) for intelligent semantic matching — analyzing guards' skills, certifications, and experience rather than basic keyword search.</p>
        <ul class="chips">
          <li>Role-Based Portals</li>
          <li>Semantic Job Matching</li>
          <li>Escrow Billing</li>
          <li>Live Maps & Check-ins</li>
          <li>WebSockets Chat</li>
          <li>Automated Backups</li>
        </ul>
      </div>

      <!-- Project 2: E-Commerce Platform -->
      <div class="card">
        <div class="card-header">
          <h3>Enterprise E-Commerce Platform</h3>
          <span class="card-tag">Full-Stack Store & AI Automation</span>
        </div>
        <div class="card-sub">Next.js 16 • TypeScript • MongoDB • Stripe • PayPal • Firebase Auth • OpenRouter AI • GitHub Actions</div>
        <p>An enterprise-grade online shopping platform featuring Stripe and PayPal checkouts with automatic Stripe Tax calculation, multi-currency support, dark mode, PDF invoice generation, and automated SMTP email alerts. Integrated OpenRouter AI API for automatic review summarization, and built automated product catalog imports via AliExpress & CJDropshipping APIs. Includes a powerful Admin Dashboard with Return & Refund (RMA) management and automated Backblaze B2 database backups via GitHub Actions.</p>
        <ul class="chips">
          <li>Stripe & PayPal</li>
          <li>Automatic Tax Calculation</li>
          <li>Multi-Currency</li>
          <li>AI Review Summaries</li>
          <li>RMA Refund System</li>
          <li>Automated Backups</li>
        </ul>
      </div>

      <!-- Project 3: AI Business Automation -->
      <div class="card">
        <div class="card-header">
          <h3>AI Business Automation Platform</h3>
          <span class="card-tag">Final Year Project • Predictive Analytics</span>
        </div>
        <div class="card-sub">React.js • Node.js • Express.js • MongoDB • TensorFlow.js • Brain.js</div>
        <p>A full MERN stack business management system integrating client-side machine learning models. Built sales trend forecasting with TensorFlow.js and inventory anomaly detection with Brain.js to empower managers with data-backed purchasing decisions. Features interactive analytics dashboards with live charts, automated email alerts, and auto-generated business reports.</p>
        <ul class="chips">
          <li>TensorFlow.js Forecasting</li>
          <li>Brain.js Anomaly Detection</li>
          <li>Interactive Charts</li>
          <li>Automated Email Alerts</li>
          <li>PDF Report Generator</li>
        </ul>
      </div>

      <!-- Project 4: PimaRisk Engine -->
      <div class="card">
        <div class="card-header">
          <h3>PimaRisk Clinical Analytics Engine</h3>
          <span class="card-tag">Data Science & Health Analytics</span>
        </div>
        <div class="card-sub">Python • Pandas • NumPy • Clinical Data Analysis</div>
        <p>A modular data science pipeline that analyzes 768 patient clinical records, computing weighted risk scores across five diagnostic indicators and categorizing patients into clear risk tiers using min-max normalization. Engineered across distinct modules for data cleaning, mathematical scoring, formatted terminal reports, and structured CSV export.</p>
        <ul class="chips">
          <li>768 Clinical Records</li>
          <li>Weighted Scoring Algorithm</li>
          <li>Min-Max Normalization</li>
          <li>Automated Data Pipeline</li>
          <li>CSV Export Engine</li>
        </ul>
      </div>

    </div>
  </section>

  <!-- Technical Skills Section -->
  <section class="sec" id="skills">
    <h2 class="sec-title">Technical Expertise</h2>
    <p class="sec-desc">Comprehensive toolkit across modern frontend, backend, AI models, and cloud infrastructure.</p>

    <div class="skills-grid">
      <div class="skill-category">
        <h3>Languages</h3>
        <p>JavaScript (ES6+), TypeScript, Python, SQL, HTML5, CSS3</p>
      </div>

      <div class="skill-category">
        <h3>Frontend Development</h3>
        <p>React.js, Next.js (SSR / SSG / App Router), Tailwind CSS, Material UI, ShadcnUI, Bootstrap, Responsive Layouts</p>
      </div>

      <div class="skill-category">
        <h3>Backend & APIs</h3>
        <p>Node.js, Express.js, FastAPI, RESTful APIs, WebSockets, Microservices, Async State Architecture</p>
      </div>

      <div class="skill-category">
        <h3>Databases & Storage</h3>
        <p>MongoDB, Mongoose, SQL, Cloudflare R2, Backblaze B2, Automated Backups</p>
      </div>

      <div class="skill-category">
        <h3>AI & Machine Learning</h3>
        <p>HuggingFace Transformers, TensorFlow.js, Brain.js, PyTorch, NumPy, Pandas, OpenAI API, Google Gemini API, OpenRouter</p>
      </div>

      <div class="skill-category">
        <h3>Auth & Security</h3>
        <p>JWT, OAuth 2.0, Firebase Authentication, Role-Based Access Control (RBAC), Data Sanitation</p>
      </div>

      <div class="skill-category">
        <h3>Cloud & DevOps</h3>
        <p>Docker, Vercel, Cloudflare R2, GitHub Actions CI/CD, SMTP Relays</p>
      </div>

      <div class="skill-category">
        <h3>Tools & Workflow</h3>
        <p>Git & GitHub, Postman, Cursor AI, VS Code, Agile Sprint Planning</p>
      </div>
    </div>
  </section>

  <!-- Experience Section -->
  <section class="sec" id="experience">
    <h2 class="sec-title">Work Experience</h2>
    <p class="sec-desc">Demonstrated industry impact across production applications and client deliverables.</p>

    <div class="grid-cards">
      <div class="card">
        <div class="card-header">
          <h3>Full Stack Developer</h3>
          <span class="card-tag">SYSFOC Web Solutions • Nov 2024 – Present</span>
        </div>
        <p>• Architect and ship production Next.js applications with SSR and dynamic API routes, improving SEO performance and page speed across multiple client products.<br>
• Delivered flagship client projects including GuardMate (security services marketplace) and an enterprise E-Commerce platform, integrating AI features such as HuggingFace semantic search and OpenAI review summaries.<br>
• Build modular React component libraries integrated with Node.js and Express backends, reducing UI inconsistencies and accelerating feature delivery.<br>
• Design and consume RESTful APIs, ensuring seamless data flow between frontend interfaces and server databases in fast-paced sprint cycles.</p>
        <ul class="chips">
          <li>Next.js SSR</li>
          <li>AI Microservices</li>
          <li>Payment Systems</li>
          <li>Team Leadership</li>
        </ul>
      </div>

      <div class="card">
        <div class="card-header">
          <h3>React.js Developer</h3>
          <span class="card-tag">SYSFOC Web Solutions • June 2024 – Oct 2024</span>
        </div>
        <p>• Engineered reusable React UI components adopted across 3+ web applications, establishing standardized design patterns and accelerating team velocity.<br>
• Integrated third-party APIs and managed complex asynchronous state using React hooks, ensuring smooth, bug-free user experiences against tight sprint deadlines.</p>
        <ul class="chips">
          <li>React Hooks</li>
          <li>Reusable Components</li>
          <li>Third-Party APIs</li>
          <li>Agile Delivery</li>
        </ul>
      </div>

      <div class="card">
        <div class="card-header">
          <h3>Frontend Developer</h3>
          <span class="card-tag">SYSFOC Web Solutions • April 2024 – June 2024</span>
        </div>
        <p>• Developed responsive, cross-browser compatible web pages using HTML5, CSS3, and JavaScript ES6+.<br>
• Converted high-fidelity design mockups into pixel-accurate, accessible layouts with fluid mobile responsiveness.</p>
        <ul class="chips">
          <li>Responsive Design</li>
          <li>Cross-Browser Compatibility</li>
          <li>Pixel-Perfect UI</li>
        </ul>
      </div>
    </div>
  </section>

  <!-- Education Section -->
  <section class="sec" id="education">
    <h2 class="sec-title">Education</h2>
    <p class="sec-desc">Academic excellence with strong computer science and software engineering foundations.</p>

    <div class="card">
      <div class="card-header">
        <h3>BS in Computer Science — CGPA 3.72</h3>
        <span class="card-tag">University of Sahiwal • 2021 – 2025</span>
      </div>
      <p>Graduated with strong academic distinction. Special focus on modern software architecture, algorithms, and artificial intelligence.</p>
      <div style="margin-top: 0.6rem;">
        <strong style="color: var(--tx); font-size: 0.92rem; display: block; margin-bottom: 0.4rem;">Academic Distinctions:</strong>
        <ul class="chips">
          <li>Artificial Intelligence</li>
          <li>Information Security</li>
          <li>Computer Networking</li>
          <li>Operating Systems</li>
          <li>Software Engineering</li>
        </ul>
      </div>
    </div>
  </section>

  <!-- Contact Section -->
  <section class="sec ct" id="contact">
    <div class="ct-box">
      <h2 class="sec-title" style="margin-bottom: 0;">Let's Build Something Great Together</h2>
      <p class="sec-desc" style="margin-bottom: 0.5rem;">Have a project in mind, need an AI-powered web app, or looking for a full stack engineer? Get in touch today.</p>
      
      <a class="email-link" href="mailto:rehan048686@gmail.com">rehan048686@gmail.com</a>
      
      <div class="ct-meta">
        <span>📍 Sahiwal, Punjab, Pakistan</span> • <span>📞 +92 313 053 8686</span>
      </div>

      <div class="ct-links">
        <a href="https://linkedin.com/in/rehan-ahmad-05ba0a2a2" target="_blank" rel="noopener">LinkedIn</a>
        <a href="https://github.com/RehanAhmad86" target="_blank" rel="noopener">GitHub</a>
        <a href="mailto:rehan048686@gmail.com">Send Email</a>
      </div>
    </div>
  </section>
</main>

<footer>
  <p>© 2025 Rehan Ahmad • Full Stack Developer & AI Engineer • Built with precision & clean code</p>
</footer>

<script>
(function() {{
  var T = document.querySelector('.track');
  var P = [].slice.call(document.querySelectorAll('.p'));
  var B = [].slice.call(document.querySelectorAll('.idx button'));
  var bar = document.querySelector('.bar');
  var ticking = false;

  var navLinks = [].slice.call(document.querySelectorAll('header a'));
  var navTargets = navLinks.map(function(a) {{
    var href = a.getAttribute('href');
    return href && href.startsWith('#') ? document.querySelector(href) : null;
  }});

  function update() {{
    ticking = false;
    if (!T) return;

    var trackRect = T.getBoundingClientRect();
    var scrollable = T.offsetHeight - window.innerHeight;
    
    if (scrollable > 0) {{
      var progress = Math.min(1, Math.max(0, -trackRect.top / scrollable));
      var activeIndex = Math.min(P.length - 1, Math.floor(progress * P.length));

      P.forEach(function(panel, idx) {{
        panel.classList.toggle('on', idx === activeIndex);
        panel.classList.toggle('out', idx < activeIndex);
      }});

      B.forEach(function(btn, idx) {{
        btn.classList.toggle('on', idx === activeIndex);
      }});
    }}

    // Progress bar update
    var root = document.documentElement;
    var totalHeight = root.scrollHeight - window.innerHeight;
    if (totalHeight > 0 && bar) {{
      bar.style.setProperty('--s', (window.scrollY / totalHeight).toFixed(4));
    }}

    // Header active section highlighting
    navTargets.forEach(function(sec, idx) {{
      if (!sec) return;
      var rect = sec.getBoundingClientRect();
      var inView = rect.top < window.innerHeight * 0.55 && rect.bottom > window.innerHeight * 0.25;
      navLinks[idx].classList.toggle('on', inView);
    }});
  }}

  function requestTick() {{
    if (!ticking) {{
      ticking = true;
      requestAnimationFrame(update);
    }}
  }}

  window.addEventListener('scroll', requestTick, {{ passive: true }});
  window.addEventListener('resize', update);

  // Tab button click handlers for direct jump
  B.forEach(function(btn, idx) {{
    btn.addEventListener('click', function() {{
      if (!T) return;
      var scrollable = T.offsetHeight - window.innerHeight;
      var targetY = T.offsetTop + (scrollable * (idx + 0.5) / P.length);
      window.scrollTo({{ top: targetY, behavior: 'smooth' }});
    }});
  }});

  // IntersectionObserver for below-hero reveal
  if ('IntersectionObserver' in window) {{
    var observer = new IntersectionObserver(function(entries) {{
      entries.forEach(function(entry) {{
        if (entry.isIntersecting) {{
          entry.target.classList.add('in');
          observer.unobserve(entry.target);
        }}
      }});
    }}, {{ threshold: 0.12 }});

    document.querySelectorAll('.card, .skill-category, .sec-title, .ct-box').forEach(function(el, i) {{
      el.classList.add('rv');
      el.style.transitionDelay = (i % 3 * 80) + 'ms';
      observer.observe(el);
    }});
  }}

  // Initialize
  update();

  // Intro loader dismiss
  var triggerReady = function() {{
    document.body.classList.add('ready');
  }};

  if (document.readyState === 'complete') {{
    setTimeout(triggerReady, 200);
  }} else {{
    window.addEventListener('load', function() {{
      setTimeout(triggerReady, 200);
    }});
  }}
  setTimeout(triggerReady, 2000);
}})();
</script>

</body>
</html>
'''

with open('portfolio_index.html', 'w', encoding='utf-8') as f:
    f.write(new_html)

print("Successfully written updated portfolio_index.html!")
