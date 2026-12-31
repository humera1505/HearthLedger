
<?php
session_start();

$isLoggedIn = isset($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>HearthLedger | A Little More in Control</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --pink: #f7dce3;
            --pink-light: #fff0f3;
            --pink-dark: #d98da2;
            --brown: #573c36;
            --brown-light: #80645c;
            --cream: #fffaf4;
            --white: #ffffff;
            --sage: #a8b99c;
            --sage-light: #e8eee3;
            --sage-dark: #61765b;
            --rose: #edb7c5;
            --text: #55413b;
            --muted: #927f77;
            --border: #f0e4df;
            --shadow: 0 12px 35px rgba(87, 60, 54, 0.09);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            background: var(--cream);
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            line-height: 1.7;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        button {
            font: inherit;
        }

        /* NAVIGATION */

        .navbar {
            width: 100%;
            padding: 18px 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(255, 250, 244, 0.94);
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 100;
            backdrop-filter: blur(12px);
        }

        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 27px;
            font-weight: 700;
            color: var(--brown);
        }

        .logo span {
            color: var(--pink-dark);
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 29px;
            font-size: 14px;
            font-weight: 600;
            color: var(--brown-light);
        }

        .nav-links a:hover {
            color: var(--sage-dark);
        }

        .nav-buttons {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 21px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 700;
            transition: 0.25s ease;
            border: none;
            cursor: pointer;
        }

        .btn:hover {
            transform: translateY(-3px);
        }

        .btn-pink {
            background: var(--pink-dark);
            color: white;
            box-shadow: 0 5px 15px rgba(217, 141, 162, 0.2);
        }

        .btn-brown {
            background: var(--brown);
            color: white;
        }

        .btn-outline {
            border: 1px solid var(--border);
            color: var(--brown);
            background: white;
        }

        .btn-green {
            background: var(--sage);
            color: white;
        }

        /* HERO */

        .hero {
            padding: 85px 7% 95px;
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            align-items: center;
            gap: 65px;
            overflow: hidden;
            background:
                radial-gradient(circle at 85% 15%, #e8eee3 0, transparent 25%),
                radial-gradient(circle at 8% 90%, #f8e1e7 0, transparent 30%),
                var(--cream);
        }

        .eyebrow {
            display: inline-block;
            background: var(--sage-light);
            color: var(--sage-dark);
            padding: 8px 17px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 22px;
        }

        .hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(45px, 5.5vw, 73px);
            line-height: 1.12;
            color: var(--brown);
            margin-bottom: 22px;
        }

        .hero h1 em {
            color: var(--pink-dark);
            font-style: normal;
        }

        .hero-description {
            max-width: 520px;
            color: var(--muted);
            font-size: 16px;
            margin-bottom: 30px;
        }

        .hero-buttons {
            display: flex;
            gap: 13px;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }

        .little-note {
            color: var(--sage-dark);
            font-size: 13px;
            font-weight: 700;
        }

        /* DASHBOARD PREVIEW */

        .preview-wrap {
            position: relative;
            padding: 15px;
        }

        .preview-card {
            background: white;
            border-radius: 27px;
            padding: 27px;
            box-shadow: 0 20px 60px rgba(87, 60, 54, 0.12);
            border: 1px solid var(--border);
            position: relative;
            z-index: 2;
        }

        .preview-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .preview-top h3 {
            font-family: 'Playfair Display', serif;
            font-size: 21px;
            color: var(--brown);
        }

        .preview-label {
            background: var(--sage-light);
            color: var(--sage-dark);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 800;
        }

        .total-card {
            padding: 23px;
            background: var(--pink-light);
            border-radius: 19px;
            margin-bottom: 17px;
        }

        .total-card small {
            color: var(--brown-light);
            font-weight: 600;
        }

        .total-card h2 {
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            color: var(--brown);
            margin: 5px 0;
        }

        .total-card p {
            color: var(--pink-dark);
            font-size: 12px;
            font-weight: 700;
        }

        .preview-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 13px;
            margin-bottom: 20px;
        }

        .mini-stat {
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 15px;
        }

        .mini-stat span {
            font-size: 22px;
        }

        .mini-stat p {
            font-size: 12px;
            color: var(--muted);
            margin-top: 5px;
        }

        .mini-stat strong {
            color: var(--brown);
            font-size: 18px;
        }

        .preview-reminder {
            display: flex;
            gap: 12px;
            align-items: center;
            padding: 15px;
            border-radius: 15px;
            background: var(--sage-light);
        }

        .preview-reminder .icon {
            font-size: 23px;
        }

        .preview-reminder strong {
            display: block;
            font-size: 13px;
            color: var(--sage-dark);
        }

        .preview-reminder small {
            font-size: 11px;
            color: var(--brown-light);
        }

        .floating-heart {
            position: absolute;
            font-size: 42px;
            color: var(--pink-dark);
            top: -18px;
            right: -10px;
            z-index: 3;
        }

        .floating-leaf {
            position: absolute;
            font-size: 48px;
            bottom: -15px;
            left: -20px;
            z-index: 3;
        }

        /* GENERAL SECTIONS */

        .section {
            padding: 85px 7%;
        }

        .section-heading {
            text-align: center;
            max-width: 680px;
            margin: 0 auto 48px;
        }

        .section-heading small {
            color: var(--pink-dark);
            font-weight: 800;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .section-heading h2 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(32px, 4vw, 45px);
            color: var(--brown);
            margin: 12px 0;
        }

        .section-heading p {
            color: var(--muted);
            font-size: 15px;
        }

        /* FEATURES */

        .features {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .feature-card {
            background: white;
            padding: 27px 23px;
            border-radius: 22px;
            border: 1px solid var(--border);
            box-shadow: 0 5px 20px rgba(87, 60, 54, 0.035);
            transition: 0.3s ease;
        }

        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow);
        }

        .feature-card:nth-child(2) {
            background: var(--pink-light);
        }

        .feature-card:nth-child(3) {
            background: #f0f3ec;
        }

        .feature-card:nth-child(4) {
            background: #f8eee7;
        }

        .feature-icon {
            width: 57px;
            height: 57px;
            display: grid;
            place-items: center;
            background: white;
            border-radius: 18px;
            font-size: 27px;
            margin-bottom: 20px;
        }

        .feature-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            color: var(--brown);
            margin-bottom: 10px;
        }

        .feature-card p {
            color: var(--muted);
            font-size: 13px;
            margin-bottom: 17px;
        }

        .feature-link {
            color: var(--sage-dark);
            font-weight: 800;
            font-size: 12px;
        }

        .feature-status {
            display: inline-block;
            font-size: 10px;
            background: var(--sage-light);
            color: var(--sage-dark);
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: 800;
            margin-top: 3px;
        }

        /* HOW IT WORKS */

        .how-section {
            background: var(--pink-light);
        }

        .steps {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            max-width: 1050px;
            margin: auto;
        }

        .step {
            text-align: center;
            padding: 30px 25px;
            background: white;
            border-radius: 23px;
            box-shadow: 0 5px 20px rgba(87, 60, 54, 0.04);
        }

        .step-number {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            margin: 0 auto 17px;
            background: var(--sage-light);
            color: var(--sage-dark);
            font-family: 'Playfair Display', serif;
            font-size: 23px;
            font-weight: 700;
        }

        .step h3 {
            font-family: 'Playfair Display', serif;
            color: var(--brown);
            margin-bottom: 10px;
            font-size: 20px;
        }

        .step p {
            color: var(--muted);
            font-size: 13px;
        }

        /* AUTOPAY NOTE */

        .autopay-banner {
            margin: 0 7%;
            padding: 42px;
            border-radius: 28px;
            background: var(--sage-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 25px;
        }

        .autopay-banner h2 {
            font-family: 'Playfair Display', serif;
            font-size: 31px;
            color: var(--brown);
            margin-bottom: 8px;
        }

        .autopay-banner p {
            color: var(--brown-light);
            max-width: 620px;
            font-size: 14px;
        }

        .autopay-icon {
            font-size: 65px;
        }

        /* ABOUT */

        .about-card {
            max-width: 900px;
            margin: auto;
            text-align: center;
            padding: 55px 45px;
            border-radius: 30px;
            background: white;
            border: 1px solid var(--border);
            box-shadow: var(--shadow);
        }

        .about-decoration {
            font-size: 34px;
            margin-bottom: 15px;
        }

        .about-card h2 {
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            color: var(--brown);
            margin-bottom: 18px;
        }

        .about-card p {
            color: var(--muted);
            max-width: 700px;
            margin: 0 auto 20px;
            font-size: 15px;
        }

        .about-values {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 25px;
        }

        .about-values span {
            background: var(--sage-light);
            color: var(--sage-dark);
            border-radius: 25px;
            padding: 8px 15px;
            font-size: 12px;
            font-weight: 800;
        }

        /* CTA */

        .cta {
            padding: 75px 7%;
            text-align: center;
            background: var(--brown);
            color: white;
        }

        .cta h2 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(32px, 4vw, 44px);
            margin-bottom: 12px;
        }

        .cta p {
            color: #e8d9d2;
            margin-bottom: 25px;
        }

        .cta .btn {
            background: var(--pink);
            color: var(--brown);
        }

        /* FOOTER */

        footer {
            background: #49332e;
            padding: 35px 7%;
            text-align: center;
            color: #eadbd4;
            font-size: 12px;
        }

        footer strong {
            display: block;
            font-family: 'Playfair Display', serif;
            font-size: 23px;
            color: white;
            margin-bottom: 7px;
        }

        footer .footer-heart {
            color: var(--pink);
        }

        /* STRAWBERRY WELCOME ANIMATION */

        .strawberry-intro {
            position: fixed;
            inset: 0;
            z-index: 9999;
            background: var(--cream);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            transition: opacity 0.7s ease, visibility 0.7s ease;
        }

        .strawberry-intro.hide {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }

        .strawberry-character {
            font-size: 100px;
            position: relative;
            display: inline-block;
            animation: strawberryBounce 1s ease-in-out infinite alternate;
        }

        .strawberry-wink {
            position: absolute;
            font-size: 30px;
            right: 5px;
            top: 35px;
            display: inline-block;
            transform-origin: center;
            animation: strawberryWink 2.5s infinite;
        }

        .strawberry-intro p {
            font-family: 'Playfair Display', serif;
            font-size: 23px;
            color: var(--brown);
            margin-top: 22px;
        }

        .strawberry-intro small {
            color: var(--muted);
            font-size: 12px;
            margin-top: 8px;
        }

        @keyframes strawberryBounce {
            from {
                transform: translateY(0) rotate(-5deg);
            }

            to {
                transform: translateY(-15px) rotate(5deg);
            }
        }

        @keyframes strawberryWink {
            0%, 75%, 100% {
                transform: scaleY(1);
            }

            80%, 88% {
                transform: scaleY(0.1);
            }

            84% {
                transform: scaleY(0.05);
            }
        }

        /* MOBILE */

        @media (max-width: 1050px) {
            .features {
                grid-template-columns: repeat(2, 1fr);
            }

            .hero {
                gap: 35px;
            }
        }

        @media (max-width: 760px) {
            .navbar {
                padding: 15px 5%;
                flex-wrap: wrap;
                gap: 14px;
            }

            .nav-links {
                order: 3;
                width: 100%;
                justify-content: center;
                gap: 18px;
                flex-wrap: wrap;
                font-size: 12px;
            }

            .logo {
                font-size: 23px;
            }

            .nav-buttons .btn {
                padding: 9px 13px;
                font-size: 12px;
            }

            .hero {
                grid-template-columns: 1fr;
                padding: 65px 6%;
                text-align: center;
            }

            .hero-description {
                margin-left: auto;
                margin-right: auto;
            }

            .hero-buttons {
                justify-content: center;
            }

            .preview-wrap {
                max-width: 500px;
                width: 100%;
                margin: auto;
            }

            .section {
                padding: 65px 6%;
            }

            .steps {
                grid-template-columns: 1fr;
            }

            .autopay-banner {
                margin: 0 6%;
                padding: 30px;
                flex-direction: column;
                text-align: center;
            }

            .about-card {
                padding: 40px 23px;
            }
        }

        @media (max-width: 480px) {
            .features {
                grid-template-columns: 1fr;
            }

            .preview-card {
                padding: 19px;
            }

            .preview-stats {
                gap: 9px;
            }

            .mini-stat {
                padding: 12px;
            }

            .mini-stat strong {
                font-size: 16px;
            }

            .about-card h2 {
                font-size: 29px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .strawberry-character,
            .strawberry-wink {
                animation: none;
            }
        }
    </style>
</head>

<body>

<!-- STRAWBERRY WELCOME SCREEN -->

<div class="strawberry-intro" id="strawberryIntro">

    <div class="strawberry-character">
        🍓
        <span class="strawberry-wink">😉</span>
    </div>

    <p>Welcome to HearthLedger ♡</p>

    <small>A little sweetness for your finances...</small>

</div>


<!-- NAVIGATION -->

<nav class="navbar">

    <a href="index.php" class="logo">
        Hearth<span>Ledger</span> ♡
    </a>

    <div class="nav-links">
        <a href="#home">Home</a>
        <a href="#features">Features</a>
        <a href="#how-it-works">How it works</a>
        <a href="#about">About Us</a>
    </div>

    <div class="nav-buttons">

        <?php if ($isLoggedIn): ?>

            <a href="dashboard.php" class="btn btn-green">
                My Dashboard →
            </a>

        <?php else: ?>

            <a href="login.php" class="btn btn-outline">
                Login
            </a>

            <a href="register.php" class="btn btn-pink">
                Get Started
            </a>

        <?php endif; ?>

    </div>

</nav>


<!-- HERO -->

<header class="hero" id="home">

    <div class="hero-content">

        <span class="eyebrow">
            ✿ A softer way to manage money
        </span>

        <h1>
            Your money,<br>
            your peace of <em>mind.</em>
        </h1>

        <p class="hero-description">
            Meet HearthLedger, your little corner for keeping
            subscriptions, everyday bills and upcoming payments
            organised. Less forgetting, less confusion and a
            little more breathing room.
        </p>

        <div class="hero-buttons">

            <?php if ($isLoggedIn): ?>

                <a href="dashboard.php" class="btn btn-brown">
                    Go to Dashboard →
                </a>

            <?php else: ?>

                <a href="register.php" class="btn btn-pink">
                    Start Organising ♡
                </a>

                <a href="#features" class="btn btn-outline">
                    Explore Features
                </a>

            <?php endif; ?>

        </div>

        <div class="little-note">
            🌿 Small steps towards smarter spending.
        </div>

    </div>


    <!-- VISUAL DASHBOARD PREVIEW -->

    <div class="preview-wrap">

        <div class="floating-heart">♡</div>
        <div class="floating-leaf">🌿</div>

        <div class="preview-card">

            <div class="preview-top">
                <h3>Your money overview</h3>
                <span class="preview-label">A little preview</span>
            </div>

            <div class="total-card">

                <small>Monthly spending example</small>

                <h2>₹2,797</h2>

                <p>✿ Stay aware, spend mindfully</p>

            </div>

            <div class="preview-stats">

                <div class="mini-stat">
                    <span>🎬</span>
                    <p>Subscriptions</p>
                    <strong>₹799</strong>
                </div>

                <div class="mini-stat">
                    <span>💡</span>
                    <p>Utility bills</p>
                    <strong>₹1,998</strong>
                </div>

            </div>

            <div class="preview-reminder">

                <div class="icon">🔔</div>

                <div>
                    <strong>A little reminder!</strong>
                    <small>Keep an eye on your upcoming payments.</small>
                </div>

            </div>

        </div>

    </div>

</header>


<!-- FEATURES -->

<section class="section" id="features">

    <div class="section-heading">

        <small>♡ Your little money toolkit</small>

        <h2>Everything in one happy place.</h2>

        <p>
            More than a bill tracker. HearthLedger brings together
            helpful tools to make managing everyday payments easier.
        </p>

    </div>


    <div class="features">

        <article class="feature-card">

            <div class="feature-icon">🌷</div>

            <h3>Subscription Tracker</h3>

            <p>
                Keep all your recurring subscriptions together.
                Check their costs, renewal dates and payment details
                without searching everywhere.
            </p>

            <a href="subscriptions.php" class="feature-link">
                Explore subscriptions →
            </a>

        </article>


        <article class="feature-card">

            <div class="feature-icon">🤖</div>

            <h3>AI Money Assistant</h3>

            <p>
                Meet Berry, your friendly AI money companion.
                Ask questions, get helpful explanations and receive
                assistance with managing your finances.
            </p>

            <span class="feature-status">
                ✿ AVAILABLE NOW
            </span>

        </article>


        <article class="feature-card">

            <div class="feature-icon">💌</div>

            <h3>Smart Reminders</h3>

            <p>
                Stay on top of upcoming subscription renewals,
                utility bill due dates and payments that need
                your attention with helpful reminders.
            </p>

            <span class="feature-status">
                ✿ AVAILABLE NOW
            </span>

        </article>


        <article class="feature-card">

            <div class="feature-icon">🌿</div>

            <h3>AutoPay Manager</h3>

            <p>
                Keep your automatic payment preferences organised.
                Manage your AutoPay settings and keep track of
                subscriptions using automatic payments.
            </p>

            <span class="feature-status">
                ✿ AVAILABLE NOW
            </span>

        </article>

    </div>

</section>


<!-- HOW IT WORKS -->

<section class="section how-section" id="how-it-works">

    <div class="section-heading">

        <small>✿ Simple as one, two, three</small>

        <h2>Your money routine, made easier.</h2>

        <p>
            Getting organised doesn't have to be complicated.
            Start with a few little steps.
        </p>

    </div>


    <div class="steps">

        <div class="step">

            <div class="step-number">01</div>

            <h3>Add your payments ♡</h3>

            <p>
                Enter your subscriptions and utility bills,
                including their amounts and due dates.
            </p>

        </div>


        <div class="step">

            <div class="step-number">02</div>

            <h3>Keep everything organised 🌿</h3>

            <p>
                View your expenses, track recurring payments
                and check what's coming up.
            </p>

        </div>


        <div class="step">

            <div class="step-number">03</div>

            <h3>Feel more in control ✨</h3>

            <p>
                Use your spending overview and helpful tools
                to make more informed payment decisions.
            </p>

        </div>

    </div>

</section>


<!-- AUTOPAY FEATURE BANNER -->

<section class="section">

    <div class="autopay-banner">

        <div>

            <h2>A little more payment peace. 🌿</h2>

            <p>
                Keep your automatic payment preferences organised
                alongside your subscriptions. Know which services
                are marked for AutoPay and when their next payment
                is expected.
            </p>

            <span class="feature-status">
                ✿ AUTOPAY MANAGEMENT — AVAILABLE NOW
            </span>

        </div>

        <div class="autopay-icon">🌱</div>

    </div>

</section>


<!-- ABOUT US -->

<section class="section" id="about">

    <div class="about-card">

        <div class="about-decoration">
            🎀 🌷 🌿
        </div>

        <span class="eyebrow">
            A little about us
        </span>

        <h2>Built with a simple purpose. ♡</h2>

        <p>
            HearthLedger is an academic mini-project created
            with one simple idea: managing everyday payments
            should feel less stressful and more organised.

            We wanted to bring subscriptions, utility bills,
            payment history and helpful reminders together
            in one easy-to-use place.
        </p>

        <p>
            Our goal is to make money organisation feel
            approachable, understandable and friendly.
            Because taking care of your finances can start
            with small, simple habits.
        </p>

        <div class="about-values">

            <span>♡ Simplicity</span>
            <span>🌿 Organisation</span>
            <span>✿ Mindful Spending</span>
            <span>🎀 Friendly Design</span>

        </div>

    </div>

</section>


<!-- CALL TO ACTION -->

<section class="cta">

    <h2>Ready to make money management a little easier?</h2>

    <p>
        Start organising your subscriptions and bills today.
        Your future self might just thank you. ♡
    </p>

    <?php if ($isLoggedIn): ?>

        <a href="dashboard.php" class="btn">
            Visit My Dashboard →
        </a>

    <?php else: ?>

        <a href="register.php" class="btn">
            Create Your Free Account ♡
        </a>

    <?php endif; ?>

</section>


<!-- FOOTER -->

<footer>

    <strong>HearthLedger ♡</strong>

    Made with love, little flowers and a little bit of green. 🌿

    <br><br>

    <span class="footer-heart">
        © <?php echo date('Y'); ?> HearthLedger.
    </span>

    <br>

    <span>
        An academic mini-project for smarter everyday money organisation.
    </span>

</footer>


<!-- STRAWBERRY INTRO ANIMATION SCRIPT -->

<script>
window.addEventListener('load', function () {

    const intro = document.getElementById('strawberryIntro');

    if (!intro) {
        return;
    }

    setTimeout(function () {
        intro.classList.add('hide');
    }, 3500);

    setTimeout(function () {
        intro.style.display = 'none';
    }, 4300);

});
</script>

</body>
</html>
