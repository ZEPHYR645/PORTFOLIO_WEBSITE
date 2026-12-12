<!doctype html>

<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="Portfolio of Gareth Harriott — Full-stack developer specializing in React, Node.js, PHP, SQL, and business application development." />
    <meta name="theme-color" content="#ffffff" />
    <title>Portfolio — Gareth Harriott</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Inter:wght@400;500;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="land_css.css" />
    <!-- adidas design system applied to the landing page chrome (monochrome, adineue-style type, 3px radius). -->
    <style>
        /* ===== ADIDAS DESIGN SYSTEM =====
           Pure black-on-white monochrome, no chromatic accent.
           adineue substitute: Anton (display) + Inter (body). Arial in button chrome.
           One radius (3px). Flat surfaces, no shadows, no gradients, no pills. */
        :root {
            --ink: #000000;
            --canvas: #ffffff;
            --ink-muted: #999999;
            --hairline: #cccccc;
            --font-display: "Anton", Inter, Arial, sans-serif;
            --font-body: Inter, Arial, sans-serif;
            --font-chrome: Arial, sans-serif;
            color-scheme: light;
        }

        html { scroll-behavior: smooth; }

        body {
            background: var(--canvas);
            color: var(--ink);
            font-family: var(--font-body);
            padding: 20px;
            line-height: 1.45;
            display: block; /* reset land_css flex centering */
        }

        ::selection { background: var(--ink); color: var(--canvas); }
        :focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; }

        /* Preloader */
        #loader {
            position: fixed; inset: 0; z-index: 9999;
            background: var(--canvas);
            display: grid; place-items: center;
            transition: opacity 0.5s ease, visibility 0.5s ease;
        }
        #loader.hidden { opacity: 0; visibility: hidden; pointer-events: none; }
        .loader-ring {
            width: 40px; height: 40px; border-radius: 50%;
            border: 3px solid var(--hairline);
            border-top-color: var(--ink);
            animation: spin 0.9s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Scroll reveal — restrained, monochrome */
        .reveal {
            opacity: 0; transform: translateY(24px);
            transition: opacity 0.6s ease, transform 0.6s ease;
        }
        .reveal.visible { opacity: 1; transform: translateY(0); }

        /* Header — flat white canvas, 20px padding, no border, whitespace does the work */
        header {
            position: relative;
            display: flex; justify-content: space-between; align-items: center;
            gap: 20px; margin-bottom: 40px;
        }
        .brand { display: flex; gap: 12px; align-items: center; text-decoration: none; color: inherit; }
        .logo {
            font-family: var(--font-display);
            font-size: 26px; line-height: 1; letter-spacing: 0.02em;
            font-weight: 400; color: var(--ink);
            width: auto; height: auto; /* reset land_css blue rounded box */
            background: none; border-radius: 0; box-shadow: none;
        }
        .brand-title { font-family: var(--font-display); font-size: 16px; line-height: 1.1; letter-spacing: 0.06em; text-transform: uppercase; }
        .brand-sub { font-size: 12px; color: var(--ink-muted); text-transform: uppercase; letter-spacing: 0.08em; margin-top: 3px; }

        nav { display: flex; align-items: center; }
        nav a {
            color: var(--ink);
            text-decoration: none;
            margin-left: 8px;
            font-size: 20px; font-weight: 500; line-height: 1.4; /* label-md */
            padding: 8px 16px;
        }
        nav a:hover { text-decoration: underline; text-underline-offset: 4px; }
        nav a.active { text-decoration: underline; text-underline-offset: 4px; font-weight: 700; }
        nav a.cta {
            background: var(--ink); color: var(--canvas);
            border-radius: 3px;
            font-family: var(--font-chrome);
            font-size: 16px; font-weight: 500; line-height: 1;
            padding: 14px 32px; height: 46px;
            display: inline-flex; align-items: center;
        }
        nav a.cta:hover { background: var(--canvas); color: var(--ink); border: 1px solid var(--ink); padding: 13px 31px; text-decoration: none; }

        .menu-toggle { display: none; background: none; border: none; color: var(--ink); font-size: 24px; cursor: pointer; padding: 8px; }
        @media (max-width: 720px) {
            .menu-toggle { display: block; }
            nav {
                position: absolute; top: 72px; right: 0; z-index: 99;
                flex-direction: column; align-items: stretch;
                background: var(--canvas); border: 1px solid var(--ink); border-radius: 0;
                padding: 8px; min-width: 220px;
                transform: scale(0.96); opacity: 0; pointer-events: none;
                transition: opacity 0.2s ease, transform 0.2s ease;
            }
            nav.open { transform: scale(1); opacity: 1; pointer-events: all; }
            nav a { margin: 0; }
            nav a.cta { margin: 8px 0 0 0; text-align: center; justify-content: center; }
        }

        /* Hero — single centered column, wordmark-as-hero, uppercase mantra */
        .hero {
            display: block; text-align: center;
            max-width: 860px; margin: 0 auto 40px;
            padding: 40px 0;
        }
        .wordmark {
            font-family: var(--font-display);
            font-size: 96px; line-height: 1; letter-spacing: 0.01em;
            color: var(--ink); margin: 0 0 20px 0;
        }
        .eyebrow {
            font-size: 16.67px; line-height: 23.33px;
            color: var(--ink-muted);
            text-transform: uppercase; letter-spacing: 0.08em;
            margin: 0 0 16px 0;
        }
        h1 {
            font-family: var(--font-display); font-weight: 400;
            font-size: 30px; line-height: 1.2; letter-spacing: 0.02em;
            text-transform: uppercase; color: var(--ink);
            max-width: 800px; margin: 0 auto 20px auto;
        }
        p.lead {
            font-size: 20px; line-height: 28px; font-weight: 400;
            color: var(--ink); max-width: 640px; margin: 0 auto 28px auto;
        }
        .actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }

        /* Buttons — flat black, 3px radius, Arial label, no shadow */
        .btn {
            font-family: var(--font-chrome);
            font-size: 16px; font-weight: 500; line-height: 1;
            padding: 14px 32px; height: 46px;
            border-radius: 3px; border: 1px solid var(--ink);
            background: var(--ink); color: var(--canvas);
            cursor: pointer; text-decoration: none;
            display: inline-flex; align-items: center; justify-content: center;
            transition: background 0.15s ease, color 0.15s ease;
            box-shadow: none; /* reset land_css tinted shadow */
        }
        .btn:hover { background: var(--canvas); color: var(--ink); }
        .btn.secondary { background: var(--canvas); color: var(--ink); padding: 14px 32px; }
        .btn.secondary:hover { background: var(--ink); color: var(--canvas); }

        /* The only mid-tone — grey disabled-style chip, mirroring the captured "I am not a Robot" button */
        .availability {
            display: inline-block;
            background: var(--ink-muted); color: var(--canvas);
            font-family: var(--font-chrome);
            font-size: 15px; font-weight: 400; line-height: 1;
            padding: 14px 32px; height: 46px; border: 0; border-radius: 3px;
            margin-top: 24px;
        }
        .hero-meta, .skills {
            font-size: 16.67px; line-height: 23.33px;
            color: var(--ink-muted);
            text-transform: uppercase; letter-spacing: 0.08em;
            margin: 14px 0 0 0;
        }
        .hero-meta strong { color: var(--ink); font-weight: 500; }

        /* Stats — print-style ruled row */
        #stats .section-head { margin-bottom: 0; border-bottom: 0; }
        .stats-grid {
            display: grid; grid-template-columns: repeat(4, 1fr);
            border-top: 1px solid var(--ink); border-bottom: 1px solid var(--ink);
            margin: 0 0 40px 0;
        }
        .stat-card {
            padding: 30px 20px; text-align: center;
            border: 0; border-left: 1px solid var(--ink); /* reset land_css border/radius */
            border-radius: 0; background: var(--canvas);
        }
        .stat-card:first-child { border-left: 0; }
        .stat-card:hover { transform: none; border-color: var(--ink); /* reset land_css hover lift */ }
        .stat-num {
            font-family: var(--font-display); font-size: 40px; line-height: 1;
            font-weight: 400; color: var(--ink);
            background: none; -webkit-text-fill-color: var(--ink); /* reset land_css gradient text */
        }
        .stat-label {
            font-size: 16.67px; line-height: 23.33px;
            color: var(--ink-muted); text-transform: uppercase; letter-spacing: 0.08em;
            margin-top: 10px;
        }

        /* Section headings — editorial rule beneath */
        .section-head {
            display: flex; justify-content: space-between; align-items: baseline;
            gap: 20px; flex-wrap: wrap;
            border-bottom: 1px solid var(--ink);
            padding-bottom: 12px; margin-bottom: 0;
        }
        .section-head h2 {
            font-family: var(--font-display); font-weight: 400;
            font-size: 24px; line-height: 1.2; letter-spacing: 0.04em;
            text-transform: uppercase; color: var(--ink); margin: 0;
        }
        .section-head p { margin: 0; color: var(--ink-muted); font-size: 16.67px; line-height: 23.33px; }

        /* Project cards — flat, ink-bordered, invert on hover */
        .projects {
            display: grid; grid-template-columns: repeat(3, 1fr);
            gap: 20px; margin: 30px 0 40px 0;
        }
        .card {
            background: var(--canvas); color: var(--ink);
            border: 1px solid var(--ink); border-radius: 0;
            padding: 30px 20px;
            transition: background 0.2s ease, color 0.2s ease;
        }
        .card:hover { background: var(--ink); color: var(--canvas); transform: none; box-shadow: none; /* reset land_css hover lift/shadow */ }
        .thumb {
            height: 110px; margin-bottom: 16px;
            display: flex; align-items: center; justify-content: center;
            color: var(--ink);
            background: transparent; border-radius: 0; /* reset land_css gradient box */
        }
        .thumb svg { width: 52px; height: 52px; }
        .project-badge {
            display: inline-block; margin-bottom: 10px;
            font-size: 12px; font-weight: 700; padding: 0;
            text-transform: uppercase; letter-spacing: 0.08em; color: var(--ink);
        }
        .card h3 {
            font-family: var(--font-display); font-weight: 400;
            font-size: 24px; line-height: 1.2; letter-spacing: 0.03em;
            text-transform: uppercase; color: var(--ink); margin: 0 0 8px 0;
        }
        .card p { font-size: 16.67px; line-height: 23.33px; color: var(--ink-muted); margin: 0; }
        .card:hover .project-badge, .card:hover h3, .card:hover .thumb { color: var(--canvas); }

        /* About — two-up explanation columns with an ink divider */
        .about-grid {
            display: grid; grid-template-columns: 1fr 1fr;
            gap: 40px; margin: 30px 0 0 0;
        }
        .about-col h3 {
            font-family: var(--font-display); font-weight: 400;
            font-size: 24px; line-height: 1.2; letter-spacing: 0.04em;
            text-transform: uppercase; margin: 0 0 12px 0;
        }
        .about-col p { font-size: 20px; line-height: 28px; color: var(--ink); margin: 0 0 14px 0; }
        .about-col p.muted { color: var(--ink-muted); font-size: 16.67px; line-height: 23.33px; }
        .about-col + .about-col { border-left: 1px solid var(--ink); padding-left: 40px; }

        /* Contact — centered, input + flat button like the captured surface */
        #contact { text-align: center; padding: 40px 0 0 0; }
        #contact h2 {
            font-family: var(--font-display); font-weight: 400;
            font-size: 30px; line-height: 1.2; letter-spacing: 0.02em;
            text-transform: uppercase; margin: 0 0 12px 0;
        }
        #contact p.sub { font-size: 20px; line-height: 28px; color: var(--ink-muted); margin: 0 auto 24px auto; max-width: 520px; }
        .cta-form { display: flex; justify-content: center; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; }
        .cta-form input {
            font-family: var(--font-chrome);
            font-size: 15px; font-weight: 400; line-height: 1;
            padding: 8px; height: 46px; width: 280px;
            border: 1px solid var(--hairline); border-radius: 3px;
            background: var(--canvas); color: var(--ink);
        }
        .cta-form input:focus { outline: none; border-color: var(--ink); box-shadow: none; /* reset land_css blue focus halo */ }
        .cta-form input::placeholder { color: var(--ink-muted); }
        .cta-alt { margin-top: 8px; }
        .cta-alt a { color: var(--ink); font-size: 16.67px; text-underline-offset: 3px; }

        /* Footer */
        footer {
            margin-top: 40px; padding-top: 20px;
            border-top: 1px solid var(--ink);
            text-align: center;
            font-size: 16.67px; line-height: 23.33px; color: var(--ink-muted);
        }
        footer a { color: var(--ink); text-decoration: underline; text-underline-offset: 3px; }

        /* Scroll to top — flat black square, 3px radius (no circular chrome) */
        #scrollTop {
            position: fixed; bottom: 20px; right: 20px; z-index: 90;
            width: 46px; height: 46px; border-radius: 3px;
            background: var(--ink); color: var(--canvas);
            border: 1px solid var(--ink); cursor: pointer; font-size: 18px;
            display: grid; place-items: center;
            opacity: 0; transform: translateY(20px);
            transition: opacity 0.3s ease, transform 0.3s ease, background 0.15s ease, color 0.15s ease;
        }
        #scrollTop.visible { opacity: 1; transform: translateY(0); }
        #scrollTop:hover { background: var(--canvas); color: var(--ink); }

        /* Reduced motion */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; }
        }

        /* Responsive */
        @media (max-width: 980px) {
            body { padding: 20px; }
            .projects { grid-template-columns: repeat(2, 1fr); }
            .about-grid { grid-template-columns: 1fr; gap: 0; }
            .about-col + .about-col { border-left: 0; padding-left: 0; border-top: 1px solid var(--ink); padding-top: 24px; margin-top: 24px; }
        }
        @media (max-width: 860px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .stat-card:nth-child(odd) { border-left: 0; }
            .stat-card:nth-child(n+3) { border-top: 1px solid var(--ink); }
        }
        @media (max-width: 720px) {
            .wordmark { font-size: 72px; }
            h1 { font-size: 26px; }
            header { flex-direction: row; }
        }
        @media (max-width: 560px) {
            .projects { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr; }
            .stat-card { border-left: 0; }
            .stat-card:nth-child(n+2) { border-top: 1px solid var(--ink); }
            .cta-form input { width: 100%; }
            .cta-form { flex-direction: column; align-items: center; }
            .cta-form .btn { width: 100%; }
        }
    </style>
</head>
<body>

    <!-- Preloader -->
    <div id="loader"><div class="loader-ring"></div></div>

    <div class="container" role="main">

        <!-- Header -->
        <header>
            <a class="brand" href="landing_page.php" aria-label="Gareth Harriott Portfolio Home">
                <span class="logo" aria-hidden="true">GH</span>
                <span>
                    <span class="brand-title">Portfolio</span><br />
                    <span class="brand-sub">Full-Stack Product Developer</span>
                </span>
            </a>
            <button class="menu-toggle" aria-label="Toggle navigation" onclick="document.querySelector('nav').classList.toggle('open')">
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>
                </svg>
            </button>
            <nav aria-label="Main navigation">
                <a href="#work" class="nav-link">Work</a>
                <a href="#about" class="nav-link">About</a>
                <a href="#stats" class="nav-link">Stats</a>
                <a href="Contact.php" class="cta">Contact</a>
            </nav>
        </header>

        <!-- Hero -->
        <section class="hero reveal">
            <div class="wordmark" aria-label="GH monogram">GH</div>
            <p class="eyebrow">Hi — I'm Gareth Harriott</p>
            <h1>Design-forward full-stack developer building delightful applications for wonderful clients</h1>
            <p class="lead">I craft clean, accessible interfaces and ship performant applications. I focus on clarity, functionality and thoughtful design that meets organisational needs.</p>
            <div class="actions">
                <a class="btn" href="#work">See my work</a>
                <a class="btn secondary" href="Contact.php">Hire me</a>
            </div>

            <span class="availability">Available for freelance or contract work</span>
            <p class="hero-meta"><strong>Based in:</strong> Remote — UCT +02 / Hybrid / On-site</p>
            <p class="skills">React &middot; Node.js &middot; PHP &middot; SQL &middot; JavaScript &middot; Chart.js &middot; UI/UX</p>
        </section>

        <!-- Stats -->
        <section id="stats" class="reveal">
            <div class="section-head">
                <h2>At a glance</h2>
                <p>Numbers from the live platform suite.</p>
            </div>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-num" data-target="5">0</div>
                    <div class="stat-label">Live Modules</div>
                </div>
                <div class="stat-card">
                    <div class="stat-num" data-target="100">0</div>
                    <div class="stat-label">% Custom Code</div>
                </div>
                <div class="stat-card">
                    <div class="stat-num" data-target="24">0</div>
                    <div class="stat-label">/7 Support Ready</div>
                </div>
                <div class="stat-card">
                    <div class="stat-num" data-target="99">0</div>
                    <div class="stat-label">% Client Focus</div>
                </div>
            </div>
        </section>

        <!-- Work -->
        <section id="work" class="reveal">
            <div class="section-head">
                <h2>Selected work</h2>
                <p>A handful of projects showcasing product thinking, UI polish and shipping.</p>
            </div>

            <div class="projects" aria-live="polite">

                <article class="card" onclick="document.location='ecommerce.php'" role="link" tabindex="0" onkeypress="if(event.key==='Enter')document.location='ecommerce.php'">
                    <div class="thumb" aria-hidden="true">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M6 6h15l-1.5 9h-12L6 6zM9 21a1 1 0 100-2 1 1 0 000 2zm9 0a1 1 0 100-2 1 1 0 000 2z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                        </svg>
                    </div>
                    <span class="project-badge">PHP + MySQL</span>
                    <h3>E-commerce Prototype</h3>
                    <p>Checkout flows, wishlist management, payment simulation and mobile-first performance.</p>
                </article>

                <article class="card" onclick="document.location='POS_1.php'" role="link" tabindex="0" onkeypress="if(event.key==='Enter')document.location='POS_1.php'">
                    <div class="thumb" aria-hidden="true">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M6 2h9l3 3v16l-3-2-3 2-3-2-3 2V5z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                            <path d="M9 8h6M9 12h6M9 16h4" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>
                        </svg>
                    </div>
                    <span class="project-badge">Real-time JS</span>
                    <h3>Point of Sale System</h3>
                    <p>Modern POS with live inventory deduction, thermal receipt printing and transaction integrity.</p>
                </article>

                <article class="card" onclick="document.location='salesBI.php'" role="link" tabindex="0" onkeypress="if(event.key==='Enter')document.location='salesBI.php'">
                    <div class="thumb" aria-hidden="true">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M5 19V9M11 19V5M17 19v-7M21 19H3" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>
                        </svg>
                    </div>
                    <span class="project-badge">Data &amp; BI</span>
                    <h3>Sales Analysis</h3>
                    <p>Business intelligence with dynamic Chart.js visualizations, CSV import/export and regional analytics.</p>
                </article>

                <article class="card" onclick="document.location='hrm.php'" role="link" tabindex="0" onkeypress="if(event.key==='Enter')document.location='hrm.php'">
                    <div class="thumb" aria-hidden="true">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M8 7a3 3 0 106 0 3 3 0 00-6 0zM4 21v-2a4 4 0 014-4h8a4 4 0 014 4v2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                        </svg>
                    </div>
                    <span class="project-badge">Enterprise HR</span>
                    <h3>Human Resources Management</h3>
                    <p>Comprehensive HR platform with employee onboarding, leave handling, and payroll management.</p>
                </article>

            </div>
        </section>

        <!-- About -->
        <section id="about" class="reveal">
            <div class="section-head">
                <h2>About</h2>
                <p>How I think about building software.</p>
            </div>
            <div class="about-grid">
                <div class="about-col">
                    <h3>What I do</h3>
                    <p>I build interfaces that balance utility, cost and user experience. I work together with stakeholders to create solutions that drive business value. Together we can create something amazing!</p>
                    <p class="muted">From retail POS systems to HR management platforms, I understand the operational pain points of real businesses and translate them into clean, efficient software.</p>
                </div>
                <div class="about-col">
                    <h3>How I work</h3>
                    <p>Clean, accessible interfaces first. I focus on clarity, functionality and thoughtful design that meets organisational needs — shipping performant applications with honest, maintainable code.</p>
                    <p class="muted">React, Node.js, PHP and SQL across the stack — with UI/UX thinking applied to every screen I build.</p>
                </div>
            </div>
        </section>

        <!-- Contact CTA -->
        <section id="contact" class="reveal">
            <h2>Let's build something great</h2>
            <p class="sub">Available for freelance, contract or full-time work. I reply within 24 hours.</p>
            <form class="cta-form" onsubmit="event.preventDefault(); const e=this.querySelector('input').value.trim(); location.href='mailto:garysangwani@gmail.com?subject='+encodeURIComponent('Portfolio inquiry')+'&body='+encodeURIComponent(e ? 'From: '+e+'\n\n' : '');">
                <input type="email" placeholder="Your email address" aria-label="Your email address" required />
                <button type="submit" class="btn">Get in touch</button>
            </form>
            <p class="cta-alt">or <a href="Contact.php">use the contact form</a></p>
        </section>

        <!-- Footer -->
        <footer>
            &copy; <span id="year"></span> Gareth Harriott Freelance Developer<br />
            <a href="terms.php">Terms of Service</a>
        </footer>

    </div>

    <!-- Scroll to top -->
    <button id="scrollTop" onclick="window.scrollTo({top:0,behavior:'smooth'})" aria-label="Scroll to top">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <path d="M12 5v14M5 12l7-7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
        </svg>
    </button>

    <script>
        // Year
        document.getElementById('year').textContent = new Date().getFullYear();

        // Preloader
        window.addEventListener('load', () => {
            setTimeout(() => document.getElementById('loader').classList.add('hidden'), 400);
        });

        // Scroll reveal observer
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    if (entry.target.id === 'stats') animateCounters();
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

        document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

        // Scroll-to-top visibility
        const scrollBtn = document.getElementById('scrollTop');
        window.addEventListener('scroll', () => {
            scrollBtn.classList.toggle('visible', window.scrollY > 500);
        });

        // Active nav link on scroll
        const sections = document.querySelectorAll('section[id]');
        const navLinks = document.querySelectorAll('.nav-link');
        window.addEventListener('scroll', () => {
            let current = '';
            sections.forEach(sec => {
                const top = window.scrollY;
                const offset = sec.offsetTop - 120;
                const height = sec.offsetHeight;
                if (top >= offset && top < offset + height) current = sec.getAttribute('id');
            });
            navLinks.forEach(link => {
                link.classList.toggle('active', link.getAttribute('href') === '#' + current);
            });
        });

        // Number counter animation
        let countersAnimated = false;
        function animateCounters() {
            if (countersAnimated) return;
            countersAnimated = true;
            document.querySelectorAll('.stat-num').forEach(counter => {
                const target = +counter.getAttribute('data-target');
                const duration = 1500;
                const start = performance.now();
                const tick = (now) => {
                    const progress = Math.min((now - start) / duration, 1);
                    const ease = 1 - Math.pow(1 - progress, 3); // easeOutCubic
                    counter.textContent = Math.floor(ease * target) + (target === 100 || target === 99 ? '%' : target === 24 ? '/7' : '+');
                    if (progress < 1) requestAnimationFrame(tick);
                };
                requestAnimationFrame(tick);
            });
        }

        // Close mobile menu on link click
        document.querySelectorAll('nav a').forEach(link => {
            link.addEventListener('click', () => document.querySelector('nav').classList.remove('open'));
        });
    </script>
</body>
</html>
