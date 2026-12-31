
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$userId = (int) $_SESSION['user_id'];

$st = $pdo->prepare(
    'SELECT full_name, username, email, created_at
     FROM users WHERE id = ?'
);
$st->execute([$userId]);
$user = $st->fetch();

if (!$user) {
    http_response_code(404);
    exit('User profile not found.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $check = $pdo->prepare(
        'SELECT password_hash FROM users WHERE id = ?'
    );
    $check->execute([$userId]);
    $hash = $check->fetchColumn();

    if (!password_verify($current, $hash)) {
        $error = 'Your current password is incorrect.';
    } elseif (strlen($new) < 8) {
        $error = 'The new password must contain at least 8 characters.';
    } elseif ($new !== $confirm) {
        $error = 'The new passwords do not match.';
    } elseif ($new === $current) {
        $error = 'Your new password must be different from your current password.';
    } else {
        $up = $pdo->prepare(
            'UPDATE users SET password_hash = ? WHERE id = ?'
        );

        $up->execute([
            password_hash($new, PASSWORD_DEFAULT),
            $userId
        ]);

        set_flash('Password updated successfully.');
        redirect('profile.php');
    }
}

$pageTitle = 'My Profile';
require __DIR__ . '/includes/header.php';
?>

<style>
.profile-page {
    max-width: 1050px;
    margin: 0 auto;
    color: #55413b;
}

.profile-hero {
    background: linear-gradient(120deg, #f7dce3, #fff0f3 65%, #e8eee3);
    border-radius: 25px;
    padding: 30px 35px;
    margin-bottom: 25px;
}

.profile-hero .eyebrow {
    color: #927f77;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
    margin: 0 0 9px;
}

.profile-hero h1 {
    color: #573c36;
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 32px;
    margin: 0 0 8px;
}

.profile-hero p:last-child {
    color: #80645c;
    margin: 0;
    font-size: 14px;
    line-height: 1.6;
}

.profile-columns {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 22px;
    align-items: start;
}

.profile-panel {
    background: #fff;
    border: 1px solid #f0e4df;
    border-radius: 24px;
    padding: 28px;
    box-shadow: 0 12px 35px rgba(87,60,54,.07);
}

.profile-panel .eyebrow {
    color: #a47d78;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.6px;
    margin: 0 0 10px;
}

.profile-panel h2 {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 23px;
    color: #573c36;
    margin: 0 0 22px;
}

.profile-avatar {
    width: 68px;
    height: 68px;
    border-radius: 50%;
    background: #f7dce3;
    color: #573c36;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 27px;
    font-weight: 700;
    margin-bottom: 17px;
}

.profile-details {
    margin: 0;
}

.profile-details dt {
    color: #927f77;
    font-size: 12px;
    font-weight: 700;
    margin-top: 20px;
    margin-bottom: 7px;
}

.profile-details dd {
    color: #573c36;
    font-size: 14px;
    font-weight: 600;
    margin: 0;
    padding: 12px 14px;
    background: #fffaf7;
    border: 1px solid #f0e4df;
    border-radius: 12px;
    overflow-wrap: anywhere;
}

.profile-member-note {
    background: #f1f4eb;
    color: #61765b;
    border-radius: 14px;
    padding: 14px 15px;
    margin-top: 23px;
    font-size: 12px;
    line-height: 1.7;
}

.profile-form {
    display: flex;
    flex-direction: column;
    gap: 17px;
}

.profile-form label {
    display: flex;
    flex-direction: column;
    gap: 9px;
    color: #573c36;
    font-size: 13px;
    font-weight: 700;
}

.profile-form input {
    width: 100%;
    box-sizing: border-box;
    padding: 13px 15px;
    border: 1px solid #eadbd5;
    background: #fffaf7;
    color: #55413b;
    border-radius: 13px;
    font: inherit;
    font-size: 14px;
    outline: none;
    transition: .2s;
}

.profile-form input:focus {
    border-color: #d98da2;
    box-shadow: 0 0 0 3px rgba(217,141,162,.13);
    background: #fff;
}

.profile-update-btn {
    border: none;
    border-radius: 30px;
    padding: 14px 22px;
    background: #573c36;
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
    margin-top: 5px;
}

.profile-update-btn:hover {
    background: #80645c;
    transform: translateY(-2px);
}

.profile-alert {
    background: #fff0f0;
    color: #a04444;
    border: 1px solid #f2d1d1;
    padding: 13px 16px;
    border-radius: 13px;
    margin-bottom: 20px;
    font-size: 13px;
}

.profile-security-note {
    background: #fff0f3;
    color: #80645c;
    border-radius: 14px;
    padding: 14px 15px;
    margin-top: 21px;
    font-size: 12px;
    line-height: 1.7;
}

@media (max-width: 750px) {
    .profile-columns {
        grid-template-columns: 1fr;
    }

    .profile-hero {
        padding: 24px;
    }

    .profile-hero h1 {
        font-size: 27px;
    }

    .profile-panel {
        padding: 23px 19px;
    }
}
</style>

<div class="profile-page">

    <section class="profile-hero">
        <p class="eyebrow">HEARTHLEDGER · ACCOUNT SETTINGS</p>
        <h1>Your Profile ♡</h1>
        <p>
            Your personal account details and security settings,
            all in one cosy little space.
        </p>
    </section>

    <div class="profile-columns">

        <!-- ACCOUNT DETAILS -->
        <section class="profile-panel">

            <p class="eyebrow">♡ ACCOUNT DETAILS</p>

            <div class="profile-avatar">
                <?= e(strtoupper(substr($user['full_name'], 0, 1))) ?>
            </div>

            <h2><?= e($user['full_name']) ?></h2>

            <dl class="profile-details">

                <dt>Full Name</dt>
                <dd><?= e($user['full_name']) ?></dd>

                <dt>Username</dt>
                <dd><?= e($user['username']) ?></dd>

                <dt>Email Address</dt>
                <dd><?= e($user['email']) ?></dd>

                <dt>Member Since</dt>
                <dd>
                    <?= e(date('d M Y', strtotime($user['created_at']))) ?>
                </dd>

            </dl>

            <div class="profile-member-note">
                ♡ Thank you for being a part of HearthLedger.
                Keep your subscriptions and expenses organised!
            </div>

        </section>

        <!-- CHANGE PASSWORD -->
        <section class="profile-panel">

            <p class="eyebrow">♡ ACCOUNT SECURITY</p>
            <h2>Change Password</h2>

            <?php if ($error): ?>
                <div class="profile-alert">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form
                method="post"
                class="profile-form"
                data-validate
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrf_token()) ?>"
                >

                <label>
                    Current Password
                    <input
                        type="password"
                        name="current_password"
                        required
                        autocomplete="current-password"
                        placeholder="Enter current password"
                    >
                </label>

                <label>
                    New Password
                    <input
                        type="password"
                        name="new_password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="At least 8 characters"
                    >
                </label>

                <label>
                    Confirm New Password
                    <input
                        type="password"
                        name="confirm_password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Re-enter new password"
                    >
                </label>

                <button
                    type="submit"
                    class="profile-update-btn"
                >
                    Update Password ♡
                </button>

            </form>

            <div class="profile-security-note">
                <strong>Security reminder:</strong>
                Never share your password with anyone.
                Choose a strong password that you don't use on other websites.
            </div>

        </section>

    </div>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
