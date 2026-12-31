
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$userId = (int)$_SESSION['user_id'];

$paymentMethods = [
    'UPI',
    'Credit Card',
    'Debit Card',
    'Net Banking'
];

$error = '';
$errors = [];

$subscriptionId = filter_input(
    INPUT_POST,
    'subscription_id',
    FILTER_VALIDATE_INT
);

if (!$subscriptionId) {
    $subscriptionId = filter_input(
        INPUT_GET,
        'subscription_id',
        FILTER_VALIDATE_INT
    );
}

if (!$subscriptionId || $subscriptionId < 1) {
    set_flash('Please select a valid subscription.');
    redirect('subscriptions.php');
}

/* FETCH SUBSCRIPTION AND CUSTOMER DETAILS */

$stmt = $pdo->prepare(
    "SELECT
        s.id,
        s.name,
        s.amount,
        s.billing_cycle,
        s.next_renewal_date,
        s.payment_method AS subscription_payment_method,
        s.status AS subscription_status,
        u.full_name,
        u.email
    FROM subscriptions s
    INNER JOIN users u ON u.id = s.user_id
    WHERE s.id = ? AND s.user_id = ?
    LIMIT 1"
);

$stmt->execute([$subscriptionId, $userId]);
$subscription = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$subscription) {
    set_flash('Subscription not found.');
    redirect('subscriptions.php');
}

if ($subscription['subscription_status'] !== 'Active') {
    set_flash('Only active subscriptions can have autopay enabled.');
    redirect('subscriptions.php');
}

/* DEFAULT FORM VALUES */

$values = [
    'customer_name' => $subscription['full_name'],
    'customer_email' => $subscription['email'],
    'provider_name' => $subscription['name'],
    'provider_account_id' => '',
    'payment_method' => in_array(
        $subscription['subscription_payment_method'],
        $paymentMethods,
        true
    ) ? $subscription['subscription_payment_method'] : 'UPI'
];

/* HANDLE FORM SUBMISSION */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    foreach ($values as $key => $_) {
        $values[$key] = trim(
            (string)($_POST[$key] ?? '')
        );
    }

    if ($values['customer_name'] === '') {
        $errors[] = 'Please enter your full name.';
    } elseif (mb_strlen($values['customer_name']) > 120) {
        $errors[] = 'Your name is too long.';
    }

    if (
        !filter_var(
            $values['customer_email'],
            FILTER_VALIDATE_EMAIL
        )
    ) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (mb_strlen($values['customer_email']) > 150) {
        $errors[] = 'Your email address is too long.';
    }

    if ($values['provider_name'] === '') {
        $errors[] = 'Please enter the provider name.';
    } elseif (mb_strlen($values['provider_name']) > 120) {
        $errors[] = 'The provider name is too long.';
    }

    if ($values['provider_account_id'] === '') {
        $errors[] = 'Please enter your provider account ID or registered email.';
    } elseif (mb_strlen($values['provider_account_id']) > 150) {
        $errors[] = 'The provider account detail is too long.';
    }

    if (!in_array($values['payment_method'], $paymentMethods, true)) {
        $errors[] = 'Please select a valid payment method.';
    }

    if (!isset($_POST['autopay_consent'])) {
        $errors[] = 'Please provide consent to enable demo autopay.';
    }

    if ($errors) {
        $error = implode(' ', $errors);
    } else {

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO autopay_settings (
                    user_id,
                    subscription_id,
                    customer_name,
                    customer_email,
                    provider_name,
                    provider_account_id,
                    payment_method,
                    status,
                    consent_at,
                    next_charge_date
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 'Active', NOW(), ?)

                ON DUPLICATE KEY UPDATE
                    customer_name = VALUES(customer_name),
                    customer_email = VALUES(customer_email),
                    provider_name = VALUES(provider_name),
                    provider_account_id = VALUES(provider_account_id),
                    payment_method = VALUES(payment_method),
                    status = 'Active',
                    consent_at = NOW(),
                    next_charge_date = VALUES(next_charge_date)"
            );

            $stmt->execute([
                $userId,
                $subscriptionId,
                $values['customer_name'],
                $values['customer_email'],
                $values['provider_name'],
                $values['provider_account_id'],
                $values['payment_method'],
                $subscription['next_renewal_date']
            ]);

            set_flash(
                'Autopay has been successfully set up for your subscription!'
            );

            redirect('subscriptions.php');

        } catch (PDOException $e) {
            $error = 'Unable to save your autopay settings. Please try again.';
        }
    }
}

$pageTitle = 'Setup Autopay';

require __DIR__ . '/includes/header.php';
?>

<style>
.autopay-page {
    --pink: #f7dce3;
    --pink-light: #fff0f3;
    --pink-dark: #d98da2;
    --brown: #573c36;
    --brown-light: #80645c;
    --cream: #fffaf4;
    --sage: #a8b99c;
    --sage-light: #e8eee3;
    --sage-dark: #61765b;
    --text: #55413b;
    --muted: #927f77;
    --border: #f0e4df;
    --shadow: 0 12px 35px rgba(87,60,54,.07);

    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    padding-bottom: 35px;
}

.autopay-page *,
.autopay-page *::before,
.autopay-page *::after {
    box-sizing: border-box;
}

.autopay-page h1,
.autopay-page h2 {
    font-family: 'Playfair Display', serif;
    color: var(--brown);
}

/* HERO */

.autopay-hero {
    background:
        radial-gradient(circle at 95% 5%, var(--sage-light), transparent 30%),
        radial-gradient(circle at 5% 100%, var(--pink), transparent 35%),
        var(--cream);
    border: 1px solid var(--border);
    border-radius: 25px;
    padding: 32px;
    margin-bottom: 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.autopay-eyebrow {
    font-size: 11px;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: var(--pink-dark);
    font-weight: 800;
    margin: 0 0 9px;
}

.autopay-hero h1 {
    font-size: clamp(28px, 4vw, 38px);
    margin: 0 0 10px;
}

.autopay-hero p:last-child {
    color: var(--muted);
    font-size: 13px;
    line-height: 1.7;
    margin: 0;
}

.autopay-back {
    color: var(--brown);
    background: white;
    border: 1px solid var(--border);
    padding: 12px 18px;
    border-radius: 50px;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
}

/* SUBSCRIPTION SUMMARY */

.autopay-summary {
    background: white;
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 22px 25px;
    margin-bottom: 22px;
    box-shadow: var(--shadow);
}

.autopay-summary h2 {
    font-size: 19px;
    margin: 0 0 15px;
}

.autopay-summary-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
}

.autopay-summary-item {
    background: var(--cream);
    border-radius: 14px;
    padding: 14px;
}

.autopay-summary-item span {
    display: block;
    font-size: 11px;
    color: var(--muted);
    margin-bottom: 6px;
}

.autopay-summary-item strong {
    color: var(--brown);
    font-size: 14px;
}

/* FORM */

.autopay-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 24px;
    box-shadow: var(--shadow);
    padding: 32px;
}

.autopay-heading {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 25px;
}

.autopay-icon {
    width: 48px;
    height: 48px;
    display: grid;
    place-items: center;
    border-radius: 16px;
    background: var(--pink-light);
    font-size: 22px;
}

.autopay-heading h2 {
    font-size: 22px;
    margin: 0 0 5px;
}

.autopay-heading p {
    font-size: 12px;
    color: var(--muted);
    margin: 0;
}

.autopay-form {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 21px;
}

.autopay-section-title {
    grid-column: 1 / -1;
    font-family: 'Playfair Display', serif;
    font-size: 17px;
    color: var(--brown);
    border-bottom: 1px solid var(--border);
    padding-bottom: 10px;
    margin-top: 8px;
}

.autopay-field {
    display: flex;
    flex-direction: column;
    gap: 9px;
    min-width: 0;
}

.autopay-field label {
    font-size: 12px;
    color: var(--brown);
    font-weight: 700;
}

.autopay-field input,
.autopay-field select {
    width: 100%;
    min-height: 49px;
    padding: 12px 15px;
    border-radius: 13px;
    border: 1px solid var(--border);
    background: var(--cream);
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    font-size: 13px;
    outline: none;
}

.autopay-field input:focus,
.autopay-field select:focus {
    border-color: var(--pink-dark);
    box-shadow: 0 0 0 3px rgba(217,141,162,.13);
    background: white;
}

.autopay-field input::placeholder {
    color: #b4a39c;
}

.autopay-field input[readonly] {
    background: #f4f3ed;
    color: var(--brown-light);
    cursor: not-allowed;
}

.autopay-hint {
    font-size: 11px;
    color: var(--muted);
    line-height: 1.6;
}

/* CONSENT */

.autopay-consent {
    grid-column: 1 / -1;
    background: linear-gradient(135deg, var(--pink-light), var(--sage-light));
    border: 1px solid var(--border);
    border-radius: 17px;
    padding: 19px;
}

.autopay-consent label {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    cursor: pointer;
}

.autopay-consent input {
    width: 17px;
    height: 17px;
    margin-top: 3px;
    accent-color: var(--pink-dark);
    flex-shrink: 0;
}

.autopay-consent strong {
    display: block;
    color: var(--brown);
    font-size: 13px;
    margin-bottom: 6px;
}

.autopay-consent small {
    display: block;
    color: var(--brown-light);
    font-size: 11px;
    line-height: 1.7;
}

/* NOTE */

.autopay-notice {
    grid-column: 1 / -1;
    padding: 15px 17px;
    background: var(--sage-light);
    border: 1px solid #dce6d5;
    border-radius: 14px;
    color: var(--sage-dark);
    font-size: 12px;
    line-height: 1.7;
}

/* ERROR */

.autopay-error {
    background: var(--pink-light);
    color: #99556a;
    border: 1px solid #f1d5df;
    border-radius: 13px;
    padding: 13px 16px;
    font-size: 13px;
    margin-bottom: 22px;
}

/* BUTTONS */

.autopay-actions {
    grid-column: 1 / -1;
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    padding-top: 8px;
}

.autopay-button {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    min-height: 47px;
    padding: 12px 24px;
    border-radius: 50px;
    border: 1px solid transparent;
    font-family: 'DM Sans', sans-serif;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: .2s;
}

.autopay-button:hover {
    transform: translateY(-2px);
}

.autopay-enable {
    background: var(--brown);
    color: white;
}

.autopay-enable:hover {
    background: var(--brown-light);
}

.autopay-cancel {
    background: var(--sage-light);
    color: var(--sage-dark);
    border-color: #dce6d5;
}

@media (max-width: 650px) {
    .autopay-hero {
        flex-direction: column;
        align-items: flex-start;
        padding: 24px 20px;
    }

    .autopay-card {
        padding: 23px 18px;
    }

    .autopay-form,
    .autopay-summary-grid {
        grid-template-columns: 1fr;
    }

    .autopay-actions {
        flex-direction: column;
    }

    .autopay-button {
        width: 100%;
    }
}
</style>

<div class="autopay-page">

    <!-- PAGE HEADING -->

    <section class="autopay-hero">
        <div>
            <p class="autopay-eyebrow">♡ SMART RECURRING PAYMENTS</p>
            <h1>Set Up Autopay</h1>
            <p>
                Set up a convenient recurring payment schedule
                for your favourite subscription.
            </p>
        </div>

        <a href="subscriptions.php" class="autopay-back">
            ← Back to subscriptions
        </a>
    </section>

    <!-- SUBSCRIPTION SUMMARY -->

    <section class="autopay-summary">
        <h2>🌷 Subscription Summary</h2>

        <div class="autopay-summary-grid">

            <div class="autopay-summary-item">
                <span>Service</span>
                <strong><?= e($subscription['name']) ?></strong>
            </div>

            <div class="autopay-summary-item">
                <span>Amount</span>
                <strong>₹<?= number_format((float)$subscription['amount'], 2) ?></strong>
            </div>

            <div class="autopay-summary-item">
                <span>Billing Cycle</span>
                <strong><?= e($subscription['billing_cycle']) ?></strong>
            </div>

            <div class="autopay-summary-item">
                <span>First Scheduled Date</span>
                <strong><?= date('d M Y', strtotime($subscription['next_renewal_date'])) ?></strong>
            </div>

            <div class="autopay-summary-item">
                <span>Payment Schedule</span>
                <strong><?= e($subscription['billing_cycle']) ?></strong>
            </div>

            <div class="autopay-summary-item">
                <span>Autopay Status</span>
                <strong>Ready to configure</strong>
            </div>

        </div>
    </section>

    <!-- AUTOPAY FORM -->

    <section class="autopay-card">

        <div class="autopay-heading">
            <div class="autopay-icon">💳</div>

            <div>
                <h2>Autopay Details</h2>
                <p>Enter your customer and provider information below.</p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="autopay-error">
                ♡ <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" class="autopay-form" data-validate>

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <input
                type="hidden"
                name="subscription_id"
                value="<?= (int)$subscriptionId ?>"
            >

            <div class="autopay-section-title">
                01. Customer Information
            </div>

            <div class="autopay-field">
                <label for="customer_name">Full Name *</label>
                <input
                    type="text"
                    id="customer_name"
                    name="customer_name"
                    maxlength="120"
                    required
                    value="<?= e($values['customer_name']) ?>"
                    placeholder="Your full name"
                >
            </div>

            <div class="autopay-field">
                <label for="customer_email">Email Address *</label>
                <input
                    type="email"
                    id="customer_email"
                    name="customer_email"
                    maxlength="150"
                    required
                    value="<?= e($values['customer_email']) ?>"
                    placeholder="your@email.com"
                >
            </div>

            <div class="autopay-section-title">
                02. Provider Information
            </div>

            <div class="autopay-field">
                <label for="provider_name">Provider Name *</label>
                <input
                    type="text"
                    id="provider_name"
                    name="provider_name"
                    maxlength="120"
                    required
                    value="<?= e($values['provider_name']) ?>"
                    placeholder="e.g. Netflix, Spotify"
                >
            </div>

            <div class="autopay-field">
                <label for="provider_account_id">
                    Provider Account ID / Registered Email *
                </label>
                <input
                    type="text"
                    id="provider_account_id"
                    name="provider_account_id"
                    maxlength="150"
                    required
                    value="<?= e($values['provider_account_id']) ?>"
                    placeholder="Your account ID or registered email"
                >
                <small class="autopay-hint">
                    Enter the account identifier used with your subscription provider.
                </small>
            </div>

            <div class="autopay-section-title">
                03. Payment Information
            </div>

            <div class="autopay-field">
                <label for="payment_method">Preferred Payment Method *</label>
                <select
                    id="payment_method"
                    name="payment_method"
                    required
                >
                    <?php foreach ($paymentMethods as $method): ?>
                        <option
                            value="<?= e($method) ?>"
                            <?= $values['payment_method'] === $method ? 'selected' : '' ?>
                        >
                            <?= e($method) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="autopay-field">
                <label>First Scheduled Payment Date</label>
                <input
                    type="text"
                    readonly
                    value="<?= e(date('d M Y', strtotime($subscription['next_renewal_date']))) ?>"
                >
                <small class="autopay-hint">
                    This date comes from your subscription renewal date.
                </small>
            </div>

            <!-- CONSENT -->

            <div class="autopay-consent">
                <label>
                    <input
                        type="checkbox"
                        name="autopay_consent"
                        value="1"
                        required
                    >

                    <span>
                        <strong>♡ I authorise HearthLedger Demo Autopay</strong>
                        <small>
                            I agree to enable the recurring payment schedule
                            shown above for this subscription. I understand
                            that this academic project simulates payments and
                            does not make real bank or UPI withdrawals.
                        </small>
                    </span>
                </label>
            </div>

            <div class="autopay-notice">
                🌿 <strong>Payment security:</strong>
                This demo stores your payment method preference and provider
                account identifier only. Do not enter card numbers, CVV,
                UPI PINs, OTPs or banking passwords.
            </div>

            <!-- BUTTONS -->

            <div class="autopay-actions">

                <button
                    type="submit"
                    class="autopay-button autopay-enable"
                >
                    ♡ Enable Autopay
                </button>

                <a
                    href="subscriptions.php"
                    class="autopay-button autopay-cancel"
                >
                    Cancel
                </a>

            </div>

        </form>

    </section>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
