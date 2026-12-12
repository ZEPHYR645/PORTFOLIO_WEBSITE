<?php
$next_page = "landing_page.php"; // Target page
$delay_seconds = 3;                  // Countdown time
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ffffff">
    <!-- Meta refresh fallback -->
    <meta http-equiv="refresh" content="<?php echo $delay_seconds; ?>;url=<?php echo $next_page; ?>">
    <title>Loading Next Page...</title>
    <style>
        /* adidas design system — pure black-on-white, Anton/Inter type, flat */
        :root {
            --ink: #000000;
            --canvas: #ffffff;
            --ink-muted: #999999;
            --hairline: #cccccc;
            --font-display: "Anton", Inter, Arial, sans-serif;
            --font-body: Inter, Arial, sans-serif;
            color-scheme: light;
        }
        body {
            background-color: var(--canvas);
            color: var(--ink);
            font-family: var(--font-body);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            padding: 20px;
        }
        ::selection { background: var(--ink); color: var(--canvas); }
        .card {
            background-color: var(--canvas);
            padding: 40px;
            border-radius: 0;
            border: 1px solid var(--ink);
            text-align: center;
            max-width: 420px;
            width: 100%;
        }
        .mark {
            font-family: var(--font-display);
            font-weight: 400;
            font-size: 56px;
            line-height: 1;
            letter-spacing: 0.01em;
            color: var(--ink);
            margin-bottom: 16px;
        }
        h1 {
            font-family: var(--font-display);
            font-weight: 400;
            font-size: 24px;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--ink);
            margin: 0 0 12px;
        }
        p {
            color: var(--ink-muted);
            margin-bottom: 20px;
            font-size: 16px;
            line-height: 1.5;
        }
        .countdown {
            font-family: var(--font-display);
            font-weight: 400;
            font-size: 2rem;
            color: var(--ink);
        }
        a {
            color: var(--ink);
            text-underline-offset: 3px;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <div class="card">
        <div class="mark" aria-hidden="true">GH</div>
        <h1>Redirecting</h1>
        <p>Loading the next page in <span id="timer" class="countdown"><?php echo $delay_seconds; ?></span> seconds.</p>
        <p><small>If you are not redirected automatically, <a href="<?php echo $next_page; ?>">click here</a>.</small></p>
    </div>

    <script>
        let seconds = <?php echo $delay_seconds; ?>;
        const nextPage = "<?php echo $next_page; ?>";
        const timerElement = document.getElementById('timer');

        const interval = setInterval(() => {
            seconds--;
            if (timerElement) timerElement.textContent = seconds;
            
            if (seconds <= 0) {
                clearInterval(interval);
                window.location.href = nextPage;
            }
        }, 1000);
    </script>

</body>
</html>
