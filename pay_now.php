
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$user_id = $_SESSION['user_id'];
$subscription_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$subscription_id) {
    redirect('subscriptions.php');
}

$stmt = $pdo->prepare("
    SELECT *
    FROM subscriptions
    WHERE id = ? AND user_id = ? AND status = 'Active'
");
$stmt->execute([$subscription_id, $user_id]);
$subscription = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$subscription) {
    set_flash('Subscription not found or is not active.', 'error');
    redirect('subscriptions.php');
}

$error = '';
$payment_failed = false;

$payment_methods = [
    'UPI',
    'Credit Card',
    'Debit Card',
    'Net Banking'
];

$selected_method = in_array(
    $subscription['payment_method'],
    $payment_methods,
    true
) ? $subscription['payment_method'] : 'UPI';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $selected_method = $_POST['payment_method'] ?? '';
    $payment_action = $_POST['payment_action'] ?? '';

    if (!in_array($selected_method, $payment_methods, true)) {
        $error = 'Please select a valid payment method.';
    } elseif (!in_array($payment_action, ['success', 'failure'], true)) {
        $error = 'Invalid payment request.';
    } else {

        // Recheck ownership and status before processing.
        $stmt = $pdo->prepare("
            SELECT *
            FROM subscriptions
            WHERE id = ? AND user_id = ? AND status = 'Active'
        ");
        $stmt->execute([$subscription_id, $user_id]);
        $subscription = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$subscription) {
            set_flash('This subscription is no longer available for payment.', 'error');
            redirect('subscriptions.php');
        }

        if ($payment_action === 'failure') {
            $payment_failed = true;
            $error = 'Demo payment failed. No payment was recorded and your renewal date was not changed.';
        } else {

            try {
                $pdo->beginTransaction();

                $payment_date = date('Y-m-d');

                // Calculate the next renewal date safely.
                $current_date = new DateTime($subscription['next_renewal_date']);
                $original_day = (int) $current_date->format('d');

                if ($subscription['billing_cycle'] === 'Yearly') {
                    $current_date->modify('first day of january next year');
                    $current_date->setDate(
                        (int) $current_date->format('Y'),
                        (int) $current_date->format('m'),
                        $original_day
                    );
                } else {
                    $current_date->modify('first day of next month');

                    $last_day = (int) $current_date->format('t');
                    $current_date->setDate(
                        (int) $current_date->format('Y'),
                        (int) $current_date->format('m'),
                        min($original_day, $last_day)
                    );
                }

                $next_renewal = $current_date->format('Y-m-d');

                // Save the completed demo payment.
                $stmt = $pdo->prepare("
                    INSERT INTO payment_history
                    (
                        user_id,
                        subscription_id,
                        payment_type,
                        item_name,
                        category,
                        amount,
                        payment_date,
                        payment_method
                    )
                    VALUES (?, ?, 'Subscription', ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $user_id,
                    $subscription_id,
                    $subscription['name'],
                    $subscription['category'],
                    $subscription['amount'],
                    $payment_date,
                    $selected_method
                ]);

                // Update the subscription only after successful payment.
                $stmt = $pdo->prepare("
                    UPDATE subscriptions
                    SET next_renewal_date = ?, payment_method = ?
                    WHERE id = ? AND user_id = ?
                ");

                $stmt->execute([
                    $next_renewal,
                    $selected_method,
                    $subscription_id,
                    $user_id
                ]);

                $pdo->commit();

                $_SESSION['payment_receipt'] = [
                    'name' => $subscription['name'],
                    'amount' => $subscription['amount'],
                    'method' => $selected_method,
                    'date' => $payment_date,
                    'next_renewal' => $next_renewal
                ];

                redirect('payment_success.php');

            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error = 'Something went wrong while processing the demo payment. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
.pay-page {
    --pay-pink: #f7dce3;
    --pay-pink-light: #fff0f3;
    --pay-pink-dark: #d98da2;
    --pay-brown: #573c36;
    --pay-brown-light: #80645c;
    --pay-cream: #fffaf4;
    --pay-sage: #a8b99c;
    --pay-sage-light: #e8eee3;
    --pay-sage-dark: #61765b;

    color: var(--pay-brown);
    padding: 30px 16px 60px;
}

.pay-page * {
    box-sizing: border-box;
}

.pay-container {
    max-width: 900px;
    margin: auto;
}

.pay-hero {
    padding: 35px;
    border-radius: 26px;
    background:
        radial-gradient(circle at 90% 10%, #f4dce4 0, transparent 35%),
        radial-gradient(circle at 5% 95%, #e8eee3 0, transparent 35%),
        var(--pay-cream);
    margin-bottom: 25px;
}

.pay-eyebrow {
    color: var(--pay-sage-dark);
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
}

.pay-hero h1 {
    font-family: Georgia, serif;
    font-size: clamp(30px, 5vw, 43px);
    margin: 12px 0;
    color: var(--pay-brown);
}

.pay-hero p {
    color: var(--pay-brown-light);
    margin: 0;
    line-height: 1.7;
}

.pay-layout {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
}

.pay-card {
    background: #fff;
    border: 1px solid #f0e6df;
    border-radius: 22px;
    padding: 26px;
    box-shadow: 0 8px 25px rgba(87, 60, 54, 0.05);
}

.pay-card h2 {
    font-family: Georgia, serif;
    font-size: 23px;
    margin: 0 0 22px;
}

.pay-service {
    display: flex;
    align-items: center;
    gap: 15px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eee5df;
}

.pay-icon {
    width: 52px;
    height: 52px;
    display: grid;
    place-items: center;
    border-radius: 16px;
    background: var(--pay-pink-light);
    font-size: 24px;
}

.pay-service h3 {
    margin: 0 0 5px;
    font-size: 18px;
}

.pay-service p {
    margin: 0;
    color: var(--pay-brown-light);
    font-size: 13px;
}

.pay-detail {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 13px 0;
    border-bottom: 1px solid #f1ebe5;
    font-size: 14px;
}

.pay-detail span:first-child {
    color: var(--pay-brown-light);
}

.pay-detail strong {
    text-align: right;
}

.pay-total {
    margin-top: 18px;
    padding: 18px;
    border-radius: 16px;
    background: var(--pay-sage-light);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.pay-total span {
    font-weight: 600;
}

.pay-total strong {
    font-size: 25px;
    color: var(--pay-sage-dark);
}

.pay-method {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px;
    margin-bottom: 11px;
    border: 1px solid #eee4dd;
    border-radius: 14px;
    cursor: pointer;
    transition: .2s;
}

.pay-method:hover {
    background: var(--pay-pink-light);
    border-color: var(--pay-pink-dark);
}

.pay-method input {
    accent-color: var(--pay-sage-dark);
    width: 17px;
    height: 17px;
}

.pay-method span {
    font-weight: 600;
    font-size: 14px;
}

.pay-error {
    padding: 14px 16px;
    background: #fff0ed;
    color: #a34438;
    border-radius: 12px;
    margin-bottom: 18px;
    font-size: 13px;
    line-height: 1.6;
}

.pay-demo {
    padding: 14px;
    background: var(--pay-sage-light);
    border-radius: 13px;
    color: var(--pay-sage-dark);
    font-size: 13px;
    line-height: 1.6;
    margin: 18px 0;
}

.pay-button {
    display: block;
    width: 100%;
    border: 0;
    border-radius: 30px;
    padding: 15px;
    background: var(--pay-brown);
    color: white;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

.pay-button:hover {
    background: var(--pay-brown-light);
    transform: translateY(-1px);
}

.pay-failure-button {
    display: block;
    width: 100%;
    margin-top: 11px;
    padding: 12px;
    border: 1px solid #e8c7c7;
    border-radius: 30px;
    background: white;
    color: #a34438;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.pay-failure-button:hover {
    background: #fff3f1;
}

.pay-note {
    text-align: center;
    font-size: 12px;
    color: var(--pay-brown-light);
    margin-top: 15px;
}

@media (max-width: 700px) {
    .pay-layout {
        grid-template-columns: 1fr;
    }

    .pay-hero {
        padding: 25px;
    }

    .pay-card {
        padding: 21px;
    }
}
</style>

<div class="pay-page">
    <div class="pay-container">

        <section class="pay-hero">
            <div class="pay-eyebrow">HearthLedger · Secure Checkout Demo</div>
            <h1>Complete your payment ♡</h1>
            <p>
                Review your subscription and choose a payment method.
                This is an academic demonstration — no real money will be charged.
            </p>
        </section>

        <div class="pay-layout">

            <section class="pay-card">
                <h2>Order summary</h2>

                <div class="pay-service">
                    <div class="pay-icon">♡</div>
                    <div>
                        <h3><?= e($subscription['name']) ?></h3>
                        <p><?= e($subscription['category']) ?> subscription</p>
                    </div>
                </div>

                <div class="pay-detail">
                    <span>Billing cycle</span>
                    <strong><?= e($subscription['billing_cycle']) ?></strong>
                </div>

                <div class="pay-detail">
                    <span>Current renewal date</span>
                    <strong><?= date('d M Y', strtotime($subscription['next_renewal_date'])) ?></strong>
                </div>

                <div class="pay-detail">
                    <span>Status</span>
                    <strong><?= e($subscription['status']) ?></strong>
                </div>

                <div class="pay-total">
                    <span>Total to pay</span>
                    <strong><?= money($subscription['amount']) ?></strong>
                </div>
            </section>

            <section class="pay-card">
                <h2>Payment method</h2>

                <?php if ($error): ?>
                    <div class="pay-error">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token"
                           value="<?= e(csrf_token()) ?>">

                    <?php
                    $method_icons = [
                        'UPI' => '📱',
                        'Credit Card' => '💳',
                        'Debit Card' => '💳',
                        'Net Banking' => '🏦'
                    ];
                    ?>

                    <?php foreach ($payment_methods as $method): ?>
                        <label class="pay-method">
                            <input
                                type="radio"
                                name="payment_method"
                                value="<?= e($method) ?>"
                                <?= $selected_method === $method ? 'checked' : '' ?>
                            >
                            <span>
                                <?= $method_icons[$method] ?>
                                <?= e($method) ?>
                            </span>
                        </label>
                    <?php endforeach; ?>

                    <div class="pay-demo">
                        <strong>Demo payment mode</strong><br>
                        No card numbers, UPI IDs, bank details or real transactions are required.
                    </div>

                    <button
                        type="submit"
                        name="payment_action"
                        value="success"
                        class="pay-button"
                    >
                        Confirm Demo Payment
                    </button>

                    <button
                        type="submit"
                        name="payment_action"
                        value="failure"
                        class="pay-failure-button"
                    >
                        Test Failed Payment
                    </button>

                    <p class="pay-note">
                        This payment is simulated for academic project purposes only.
                    </p>
                </form>
            </section>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
