
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$categories = ['Entertainment', 'Software', 'Education', 'Shopping', 'Fitness', 'Cloud storage', 'Other'];
$paymentMethods = ['UPI', 'Credit Card', 'Debit Card', 'Net Banking', 'Cash', 'Other'];
$cycles = ['Monthly', 'Yearly'];
$statuses = ['Active', 'Paused'];

$error = '';
$errors = [];
$setupAutopay = false;

$values = [
    'name' => '',
    'category' => 'Entertainment',
    'amount' => '',
    'billing_cycle' => 'Monthly',
    'next_renewal_date' => date('Y-m-d'),
    'payment_method' => 'UPI',
    'status' => 'Active'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach ($values as $key => $_) {
        $values[$key] = trim((string)($_POST[$key] ?? ''));
    }

    $setupAutopay = isset($_POST['setup_autopay'])
        && $_POST['setup_autopay'] === '1';

    $amount = (float)$values['amount'];

    if ($values['name'] === '') {
        $errors[] = 'Please enter a service name.';
    } elseif (mb_strlen($values['name']) > 120) {
        $errors[] = 'The service name must be 120 characters or fewer.';
    }

    if (!in_array($values['category'], $categories, true)) {
        $errors[] = 'Please choose a valid category.';
    }

    if (!is_numeric($values['amount']) || $amount <= 0) {
        $errors[] = 'Please enter an amount greater than zero.';
    } elseif ($amount > 99999999.99) {
        $errors[] = 'That amount is too large.';
    }

    if (!valid_date($values['next_renewal_date'])) {
        $errors[] = 'Please enter a valid renewal date.';
    }

    if (!in_array($values['billing_cycle'], $cycles, true)) {
        $errors[] = 'Please choose a valid billing cycle.';
    }

    if (!in_array($values['payment_method'], $paymentMethods, true)) {
        $errors[] = 'Please choose a valid payment method.';
    }

    if (!in_array($values['status'], $statuses, true)) {
        $errors[] = 'Please choose a valid status.';
    }

    if ($errors) {
        $error = implode(' ', $errors);
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO subscriptions
            (user_id, name, category, amount, billing_cycle,
            next_renewal_date, payment_method, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            (int)$_SESSION['user_id'],
            $values['name'],
            $values['category'],
            $amount,
            $values['billing_cycle'],
            $values['next_renewal_date'],
            $values['payment_method'],
            $values['status']
        ]);

        $subscriptionId = (int)$pdo->lastInsertId();

        if ($setupAutopay) {
            set_flash('Subscription added! Complete your autopay setup below.');
            redirect('setup_autopay.php?subscription_id=' . $subscriptionId);
        }

        set_flash('Subscription added.');
        redirect('subscriptions.php');
    }
}

$pageTitle = 'Add Subscription';

require __DIR__ . '/includes/header.php';
?>

<style>
.add-sub-page {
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

.add-sub-page *,
.add-sub-page *::before,
.add-sub-page *::after {
    box-sizing: border-box;
}

.add-sub-page h1,
.add-sub-page h2 {
    font-family: 'Playfair Display', serif;
    color: var(--brown);
}

.add-sub-hero {
    background:
        radial-gradient(circle at 95% 5%, var(--sage-light), transparent 30%),
        radial-gradient(circle at 5% 100%, var(--pink), transparent 35%),
        var(--cream);
    border: 1px solid var(--border);
    border-radius: 25px;
    padding: 32px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
}

.add-sub-eyebrow {
    font-size: 11px;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: var(--pink-dark);
    font-weight: 800;
    margin: 0 0 9px;
}

.add-sub-hero h1 {
    font-size: clamp(28px, 4vw, 38px);
    margin: 0 0 10px;
}

.add-sub-hero p:last-child {
    color: var(--muted);
    font-size: 13px;
    margin: 0;
    line-height: 1.7;
}

.add-sub-back {
    color: var(--brown);
    background: white;
    border: 1px solid var(--border);
    padding: 12px 18px;
    border-radius: 50px;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
    transition: .2s;
}

.add-sub-back:hover {
    background: var(--pink-light);
    transform: translateY(-2px);
}

.add-sub-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 24px;
    box-shadow: var(--shadow);
    padding: 32px;
}

.add-sub-card-heading {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 28px;
}

.add-sub-icon {
    width: 48px;
    height: 48px;
    display: grid;
    place-items: center;
    border-radius: 16px;
    background: var(--pink-light);
    font-size: 22px;
}

.add-sub-card-heading h2 {
    font-size: 22px;
    margin: 0 0 5px;
}

.add-sub-card-heading p {
    color: var(--muted);
    font-size: 12px;
    margin: 0;
}

.add-sub-form {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 22px;
}

.add-sub-field {
    display: flex;
    flex-direction: column;
    gap: 9px;
    min-width: 0;
}

.add-sub-field label {
    font-size: 12px;
    color: var(--brown);
    font-weight: 700;
}

.add-sub-field input,
.add-sub-field select {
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
    transition: .2s;
}

.add-sub-field input:focus,
.add-sub-field select:focus {
    border-color: var(--pink-dark);
    box-shadow: 0 0 0 3px rgba(217,141,162,.13);
    background: white;
}

.add-sub-field input::placeholder {
    color: #b4a39c;
}

.add-sub-field select {
    cursor: pointer;
}

.add-sub-error {
    background: var(--pink-light);
    color: #99556a;
    border: 1px solid #f1d5df;
    border-radius: 13px;
    padding: 13px 16px;
    font-size: 13px;
    margin-bottom: 22px;
}

/* AUTOPAY OPTION */

.add-sub-autopay {
    grid-column: 1 / -1;
    background: linear-gradient(135deg, #fff0f3, #e8eee3);
    border: 1px solid var(--border);
    border-radius: 17px;
    padding: 18px 20px;
}

.add-sub-autopay-label {
    display: flex;
    align-items: flex-start;
    gap: 13px;
    cursor: pointer;
}

.add-sub-autopay-label input {
    accent-color: var(--pink-dark);
    width: 17px;
    height: 17px;
    margin-top: 3px;
    cursor: pointer;
    flex-shrink: 0;
}

.add-sub-autopay-content {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.add-sub-autopay-content strong {
    color: var(--brown);
    font-size: 13px;
}

.add-sub-autopay-content small {
    color: var(--brown-light);
    font-size: 12px;
    line-height: 1.6;
}

.add-sub-actions {
    grid-column: 1 / -1;
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    padding-top: 10px;
    margin-top: 5px;
}

.add-sub-button {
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

.add-sub-button:hover {
    transform: translateY(-2px);
}

.add-sub-save {
    background: var(--brown);
    color: white;
}

.add-sub-save:hover {
    background: var(--brown-light);
}

.add-sub-cancel {
    background: var(--sage-light);
    color: var(--sage-dark);
    border-color: #dce6d5;
}

.add-sub-note {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 17px 20px;
    background: var(--sage-light);
    border: 1px solid #dce6d5;
    border-radius: 17px;
    margin-top: 22px;
}

.add-sub-note-icon {
    font-size: 19px;
}

.add-sub-note p {
    color: var(--sage-dark);
    font-size: 12px;
    line-height: 1.7;
    margin: 0;
}

@media (max-width: 650px) {
    .add-sub-hero {
        flex-direction: column;
        align-items: flex-start;
        padding: 24px 20px;
    }

    .add-sub-card {
        padding: 23px 18px;
    }

    .add-sub-form {
        grid-template-columns: 1fr;
        gap: 18px;
    }

    .add-sub-autopay,
    .add-sub-actions {
        grid-column: auto;
    }

    .add-sub-actions {
        flex-direction: column;
    }

    .add-sub-button {
        width: 100%;
    }
}
</style>

<div class="add-sub-page">

    <section class="add-sub-hero">
        <div>
            <p class="add-sub-eyebrow">♡ ADD A RECURRING COST</p>
            <h1>New Subscription</h1>
            <p>
                Keep track of your favourite services and their renewal dates.
            </p>
        </div>

        <a href="subscriptions.php" class="add-sub-back">
            ← Back to subscriptions
        </a>
    </section>

    <section class="add-sub-card">

        <div class="add-sub-card-heading">
            <div class="add-sub-icon">🌷</div>

            <div>
                <h2>Subscription Details</h2>
                <p>Fill in the details below to add a new subscription.</p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="add-sub-error">
                ♡ <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" class="add-sub-form" data-validate>

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <div class="add-sub-field">
                <label for="name">Service Name *</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    required
                    maxlength="120"
                    value="<?= e($values['name']) ?>"
                    placeholder="e.g. Netflix, Spotify"
                >
            </div>

            <div class="add-sub-field">
                <label for="category">Category *</label>
                <select id="category" name="category" required>
                    <?php foreach ($categories as $option): ?>
                        <option
                            value="<?= e($option) ?>"
                            <?= $values['category'] === $option ? 'selected' : '' ?>
                        >
                            <?= e($option) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="add-sub-field">
                <label for="amount">Subscription Amount (₹) *</label>
                <input
                    id="amount"
                    type="number"
                    name="amount"
                    min="0.01"
                    max="99999999.99"
                    step="0.01"
                    required
                    value="<?= e($values['amount']) ?>"
                    placeholder="e.g. 299"
                >
            </div>

            <div class="add-sub-field">
                <label for="billing_cycle">Billing Cycle *</label>
                <select id="billing_cycle" name="billing_cycle" required>
                    <?php foreach ($cycles as $option): ?>
                        <option
                            value="<?= e($option) ?>"
                            <?= $values['billing_cycle'] === $option ? 'selected' : '' ?>
                        >
                            <?= e($option) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="add-sub-field">
                <label for="next_renewal_date">Next Renewal Date *</label>
                <input
                    id="next_renewal_date"
                    type="date"
                    name="next_renewal_date"
                    required
                    value="<?= e($values['next_renewal_date']) ?>"
                >
            </div>

            <div class="add-sub-field">
                <label for="payment_method">Payment Method</label>
                <select id="payment_method" name="payment_method">
                    <?php foreach ($paymentMethods as $option): ?>
                        <option
                            value="<?= e($option) ?>"
                            <?= $values['payment_method'] === $option ? 'selected' : '' ?>
                        >
                            <?= e($option) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="add-sub-field">
                <label for="status">Subscription Status</label>
                <select id="status" name="status">
                    <?php foreach ($statuses as $option): ?>
                        <option
                            value="<?= e($option) ?>"
                            <?= $values['status'] === $option ? 'selected' : '' ?>
                        >
                            <?= e($option) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- AUTOPAY CHECKBOX -->

            <div class="add-sub-autopay">
                <label class="add-sub-autopay-label">
                    <input
                        type="checkbox"
                        name="setup_autopay"
                        value="1"
                        <?= $setupAutopay ? 'checked' : '' ?>
                    >

                    <span class="add-sub-autopay-content">
                        <strong>♡ Set Up Autopay</strong>
                        <small>
                            Continue to the autopay setup page after saving
                            this subscription. Configure your demo payment
                            details and recurring payment schedule.
                        </small>
                    </span>
                </label>
            </div>

            <div class="add-sub-actions">

                <button
                    type="submit"
                    class="add-sub-button add-sub-save"
                >
                    ♡ Save Subscription
                </button>

                <a
                    href="subscriptions.php"
                    class="add-sub-button add-sub-cancel"
                >
                    Cancel
                </a>

            </div>

        </form>
    </section>

    <div class="add-sub-note">
        <span class="add-sub-note-icon">🌿</span>
        <p>
            <strong>A little reminder:</strong>
            Keep your renewal date updated so HearthLedger can help
            you stay aware of upcoming subscription payments.
            Autopay in this academic project will use simulated payments,
            not real bank withdrawals.
        </p>
    </div>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
