<!DOCTYPE html>

<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ffffff">
    <title>Terms of Service</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Inter:wght@400;500;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="land_css.css">
    <style>
        /* adidas design system — pure black-on-white, Anton/Inter type, 3px radius */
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

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--canvas);
            color: var(--ink);
            font-family: var(--font-body);
            display: block; /* reset land_css flex centering */
            padding: 20px;
        }

        ::selection { background: var(--ink); color: var(--canvas); }
        :focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; }

        .terms-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 40px 24px 64px;
            background: var(--canvas);
        }
        .terms-card {
            background: var(--canvas);
            border: 1px solid var(--ink);
            border-radius: 0;
            padding: 40px;
            line-height: 1.7;
            color: var(--ink);
        }
        .terms-card h1 {
            font-family: var(--font-display);
            font-weight: 400;
            font-size: 2rem;
            letter-spacing: 0.02em;
            text-transform: uppercase;
            margin-top: 0;
            margin-bottom: 8px;
            color: var(--ink);
        }
        .terms-card h2 {
            font-family: var(--font-display);
            font-weight: 400;
            font-size: 1.25rem;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-top: 32px;
            margin-bottom: 12px;
            color: var(--ink);
            border-bottom: 1px solid var(--ink);
            padding-bottom: 8px;
        }
        .terms-card p, .terms-card li {
            color: var(--ink);
            font-size: 0.95rem;
        }
        .terms-card ul {
            padding-left: 20px;
        }
        .terms-card li {
            margin-bottom: 8px;
        }
        .effective-date {
            font-size: 0.85rem;
            color: var(--ink-muted);
            margin-bottom: 24px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }
        .back-btn {
            display: inline-block;
            margin-bottom: 24px;
            color: var(--ink);
            text-decoration: none;
            font-weight: 600;
            border-bottom: 1px solid transparent;
            transition: border-color 0.2s ease;
        }
        .back-btn:hover {
            border-bottom-color: var(--ink);
        }
        .terms-card a {
            color: var(--ink);
            text-underline-offset: 3px;
        }
    </style>
</head>
<body>
    <div class="terms-container">
        <a href="landing_page.php" class="back-btn">Back to Home</a>
        
        <article class="terms-card">
            <h1>Terms of Service</h1>
            <div class="effective-date">Last Updated: July 2026</div>

            <p>Welcome to our website. By accessing or using our services, web applications, or digital products, you agree to be bound by these Terms of Service. Please read them carefully.</p>

            <h2>1. Acceptance of Terms</h2>
            <p>By accessing or browsing this website, uploading data, or making transactions through our platform, you acknowledge that you have read, understood, and agreed to these Terms of Service, as well as our Privacy Policy.</p>

            <h2>2. Use of Services & Account Conduct</h2>
            <p>You agree to use this platform only for lawful purposes. You are strictly prohibited from:</p>
            <ul>
                <li>Uploading malicious files, scripts, or content designed to compromise server security or functionality.</li>
                <li>Attempting unauthorized access to administrative features, database schemas, or other users' data.</li>
                <li>Engaging in automated web scraping, rate-limit bypassing, or denial-of-service activities.</li>
            </ul>

            <h2>3. Intellectual Property Rights</h2>
            <p>All content on this website—including source code, UI designs, graphics, branding elements, and documentation—is the intellectual property of the site owner and developer. You may not reproduce, duplicate, or redistribute any part of this platform without prior written consent.</p>

            <h2>4. User Data & File Uploads</h2>
            <p>When you upload files (such as CSV spreadsheets or dataset imports) to our analytics engines or store components:</p>
            <ul>
                <li>You retain ownership of your original raw data.</li>
                <li>You grant us a temporary license to process, parse, and aggregate the data solely to provide you with application features (e.g., generating metrics or visual analytics charts).</li>
            </ul>

            <h2>5. Disclaimer of Warranties</h2>
            <p>This website and all included tools, analytics modules, and features are provided on an <strong>"AS IS"</strong> and <strong>"AS AVAILABLE"</strong> basis. While we strive for absolute accuracy, we do not warrant that statistical outputs, calculations, or server response times will be completely uninterrupted or error-free.</p>

            <h2>6. Limitation of Liability</h2>
            <p>To the maximum extent permitted by applicable law, the site owner shall not be liable for any direct, indirect, incidental, consequential, or special damages arising out of or in connection with your use of—or inability to use—this website, its database features, or uploaded analytical datasets.</p>

            <h2>7. External Links & Third-Party Services</h2>
            <p>Our website may contain links to external scripts, CDN assets (such as Chart.js library assets), or third-party web services. We do not exercise control over third-party providers and assume no responsibility for their content or privacy practices.</p>

            <h2>8. Modifications to Terms</h2>
            <p>We reserve the right to revise or update these Terms of Service at any time without prior notice. Changes become effective immediately upon being published to this page. Your continued use of the website following any modifications signifies acceptance of the updated terms.</p>

            <h2>9. Contact Information</h2>
            <p>If you have questions regarding these Terms of Service or require support, please contact us through the <a href="Contact.php">Contact Page</a>.</p>
        </article>
    </div>
</body>
</html>
