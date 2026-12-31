<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $phone = preg_replace('/[\s\-()]/', '', trim($_POST['phone'] ?? ''));

    if ($fullName === '' || $username === '' || $email === '' || $phone === '') {
        $error = 'Please fill in your name, username, email address, and phone number.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $error = 'Please enter a valid email address.';
    } elseif (mb_strlen($username) < 3 || mb_strlen($username) > 50) {
        $error = 'Your username must be between 3 and 50 characters.';
    } elseif (!preg_match('/^\+?[0-9]{10,15}$/', $phone)) {
        $error = 'Please enter a valid phone number (10 to 15 digits).';
    } elseif (strlen($password) < 8) {
        $error = 'Choose a password with at least 8 characters.';
    } else {
        $check = $pdo->prepare(
            'SELECT id FROM users
             WHERE email = ? OR username = ?
             LIMIT 1'
        );

        $check->execute([$email, $username]);

        if ($check->fetch()) {
            $error = 'That email address or username is already registered.';
        } else {
            $insert = $pdo->prepare(
                'INSERT INTO users
                (full_name, username, email, phone, password_hash)
                VALUES (?, ?, ?, ?, ?)'
            );

            $insert->execute([
                $fullName,
                $username,
                $email,
                $phone,
                password_hash($password, PASSWORD_DEFAULT)
            ]);

            set_flash('Account created. Please sign in.');
            redirect('login.php');
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account | HearthLedger</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --pink: #f7dce3;
            --pink-light: #fff0f3;
            --pink-dark: #d98da2;
            --brown: #573c36;
            --brown-light: #80645c;
            --cream: #fffaf4;
            --sage: #a8b99c;
            --sage-light: #e8eee3;
            --sage-dark: #61765b;
            --white: #ffffff;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--brown);
            display: flex;
            flex-direction: column;
        }

        .navbar {
            width: 100%;
            padding: 22px 8%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 27px;
            font-weight: 700;
            color: var(--brown);
            text-decoration: none;
        }

        .logo span {
            color: var(--sage-dark);
        }

        .back-link {
            color: var(--brown-light);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .back-link:hover {
            color: var(--pink-dark);
        }

        .auth-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 20px 55px;
            position: relative;
            overflow: hidden;
        }

        .decoration {
            position: absolute;
            border-radius: 50%;
            z-index: 0;
        }

        .decoration.one {
            width: 260px;
            height: 260px;
            background: var(--pink);
            opacity: 0.65;
            top: 8%;
            left: 8%;
        }

        .decoration.two {
            width: 190px;
            height: 190px;
            background: var(--sage-light);
            bottom: 5%;
            right: 10%;
        }

        .auth-card {
            width: 100%;
            max-width: 490px;
            background: var(--white);
            border-radius: 25px;
            padding: 40px 42px;
            position: relative;
            z-index: 1;
            box-shadow: 0 18px 55px rgba(87, 60, 54, 0.10);
            border: 1px solid #f4e8e4;
        }

        .icon-circle {
            width: 62px;
            height: 62px;
            border-radius: 20px;
            background: var(--pink-light);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 29px;
            margin-bottom: 22px;
        }

        .eyebrow {
            color: var(--sage-dark);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2.5px;
            margin-bottom: 12px;
        }

        h1 {
            font-family: 'Playfair Display', serif;
            font-size: 35px;
            line-height: 1.2;
            margin-bottom: 12px;
            color: var(--brown);
        }

        .description {
            color: #927d75;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 25px;
        }

        .alert {
            padding: 13px 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .alert.error {
            background: #fff0f0;
            color: #a94442;
            border: 1px solid #f3d0d0;
        }

        .stack-form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: var(--brown);
        }

        input {
            width: 100%;
            padding: 14px 16px;
            margin-top: 8px;
            border: 1px solid #eaded9;
            border-radius: 12px;
            outline: none;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            color: var(--brown);
            background: #fffdfb;
            transition: 0.2s ease;
        }

        input:focus {
            border-color: var(--sage);
            box-shadow: 0 0 0 3px rgba(168, 185, 156, 0.18);
        }

        input::placeholder {
            color: #b6a6a0;
        }

        .hint {
            font-size: 11px;
            font-weight: 500;
            color: #a18d85;
        }

        .btn {
            border: none;
            border-radius: 12px;
            padding: 15px 20px;
            font-family: 'DM Sans', sans-serif;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .btn-primary {
            background: var(--sage-dark);
            color: white;
            box-shadow: 0 6px 15px rgba(97, 118, 91, 0.18);
        }

        .btn-primary:hover {
            background: #50674a;
            transform: translateY(-2px);
        }

        .btn-block {
            width: 100%;
            margin-top: 7px;
        }

        .auth-switch {
            text-align: center;
            margin-top: 24px;
            font-size: 13px;
            color: #927d75;
        }

        .auth-switch a {
            color: var(--sage-dark);
            font-weight: 700;
            text-decoration: none;
        }

        .auth-switch a:hover {
            text-decoration: underline;
        }

        .footer {
            text-align: center;
            padding: 18px;
            color: #a18d85;
            font-size: 12px;
        }

        @media (max-width: 520px) {
            .navbar {
                padding: 20px 6%;
            }

            .auth-card {
                padding: 32px 24px;
            }

            h1 {
                font-size: 30px;
            }

            .decoration.one {
                left: -120px;
            }

            .decoration.two {
                right: -100px;
            }
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <a href="index.php" class="logo">Hearth<span>Ledger</span>.</a>
        <a href="index.php" class="back-link">← Back to home</a>
    </nav>

    <main class="auth-container">

        <div class="decoration one"></div>
        <div class="decoration two"></div>

        <div class="auth-card">

            <div class="icon-circle">🌸</div>

            <p class="eyebrow">A FRESH START</p>

            <h1>Create your account.</h1>

            <p class="description">
                Start your journey towards a more organised financial life.
                Create your account and bring all your expenses together.
            </p>

            <?php if ($error): ?>
                <div class="alert error">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="post" class="stack-form" data-validate>

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrf_token()) ?>"
                >

                <label>
                    Full name

                    <input
                        type="text"
                        name="full_name"
                        placeholder="Enter your full name"
                        required
                        maxlength="100"
                        autocomplete="name"
                        value="<?= e($_POST['full_name'] ?? '') ?>"
                    >
                </label>

                <label>
                    Username

                    <input
                        type="text"
                        name="username"
                        placeholder="Choose a username"
                        required
                        minlength="3"
                        maxlength="50"
                        autocomplete="username"
                        value="<?= e($_POST['username'] ?? '') ?>"
                    >
                </label>

                <label>
                    Email address

                    <input
                        type="email"
                        name="email"
                        placeholder="Enter your email address"
                        required
                        maxlength="150"
                        autocomplete="email"
                        value="<?= e($_POST['email'] ?? '') ?>"
                    >
                </label>

                <label>
                    Phone number

                    <input
                        type="tel"
                        name="phone"
                        inputmode="tel"
                        placeholder="e.g. 9876543210"
                        required
                        maxlength="18"
                        pattern="[0-9+() -]{10,18}"
                        autocomplete="tel"
                        value="<?= e($_POST['phone'] ?? '') ?>"
                    >
                </label>

                <label>
                    Password
                    <span class="hint">(at least 8 characters)</span>

                    <input
                        type="password"
                        name="password"
                        placeholder="Create a password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                    >
                </label>

                <button class="btn btn-primary btn-block" type="submit">
                    Create my account →
                </button>

            </form>

            <p class="auth-switch">
                Already have an account?
                <a href="login.php">Sign in</a>
            </p>

        </div>

    </main>

    <footer class="footer">
        Made with ♡ for a calmer financial life · HearthLedger
    </footer>

</body>
</html>