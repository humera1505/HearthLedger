
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$receipt = $_SESSION['payment_receipt'] ?? null;

if (!$receipt) {
    redirect('subscriptions.php');
}

// Clear the receipt so refreshing cannot reuse it.
unset($_SESSION['payment_receipt']);

require_once __DIR__ . '/includes/header.php';
?>

<style>
.success-page {
    --pink: #f7dce3;
    --pink-light: #fff0f3;
    --brown: #573c36;
    --brown-light: #80645c;
    --cream: #fffaf4;
    --sage: #a8b99c;
    --sage-light: #e8eee3;
    --sage-dark: #61765b;

    min-height: 75vh;
    padding: 45px 16px 65px;
    color: var(--brown);
}

.success-container {
    max-width: 620px;
    margin: auto;
}

.success-card {
    background:
        radial-gradient(circle at 95% 5%, var(--pink) 0, transparent 32%),
        radial-gradient(circle at 5% 95%, var(--sage-light) 0, transparent 35%),
        white;
    border: 1px solid #f0e6df;
    border-radius: 28px;
    padding: 42px;
    text-align: center;
    box-shadow: 0 12px 35px rgba(87, 60, 54, .07);
}

.success-icon {
    width: 82px;
    height: 82px;
    margin: 0 auto 22px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    background: var(--sage-light);
    color: var(--sage-dark);
    font-size: 39px;
}

.success-eyebrow {
    color: var(--sage-dark);
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
}

.success-card h1 {
    font-family: Georgia, serif;
    font-size: clamp(29px, 5vw, 39px);
    margin: 12px 0;
}

.success-message {
    color: var(--brown-light);
    line-height: 1.7;
    font-size: 14px;
}

.receipt {
    margin-top: 30px;
    padding: 24px;
    background: var(--cream);
    border: 1px solid #f0e6df;
    border-radius: 18px;
    text-align: left;
}

.receipt-heading {
    font-family: Georgia, serif;
    font-size: 21px;
    margin: 0 0 18px;
}

.receipt-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 13px 0;
    border-bottom: 1px solid #eee5df;
    font-size: 14px;
}

.receipt-row span:first-child {
    color: var(--brown-light);
}

.receipt-row strong {
    text-align: right;
}

.receipt-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 20px;
    padding: 17px;
    border-radius: 14px;
    background: var(--sage-light);
}

.receipt-total strong {
    color: var(--sage-dark);
    font-size: 24px;
}

.demo-label {
    margin-top: 18px;
    padding: 12px;
    border-radius: 12px;
    background: var(--pink-light);
    color: var(--brown-light);
    font-size: 12px;
    line-height: 1.6;
}

.success-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 25px;
}

.success-button {
    flex: 1;
    min-width: 180px;
    display: inline-block;
    text-align: center;
    text-decoration: none;
    padding: 14px 20px;
    border-radius: 30px;
    background: var(--brown);
    color: white;
    font-size: 14px;
    font-weight: 700;
    transition: .2s;
}

.success-button:hover {
    background: var(--brown-light);
    color: white;
}

.success-button.secondary {
    background: var(--sage-light);
    color: var(--sage-dark);
}

.success-button.secondary:hover {
    background: #dce7d5;
}

@media (max-width: 520px) {
    .success-card {
        padding: 27px 19px;
    }

    .receipt {
        padding: 18px;
    }
}
</style>

<div class="success-page">
    <div class="success-container">
        <section class="success-card">

            <div class="success-icon">✓</div>

            <div class="success-eyebrow">
                HearthLedger · Payment complete
            </div>

            <h1>Payment successful!</h1>

            <p class="success-message">
                Your demo payment has been recorded successfully.
                Your subscription renewal date has been updated.
            </p>

            <div class="receipt">
                <h2 class="receipt-heading">Payment receipt ♡</h2>

                <div class="receipt-row">
                    <span>Service</span>
                    <strong><?= e($receipt['name']) ?></strong>
                </div>

                <div class="receipt-row">
                    <span>Payment date</span>
                    <strong><?= date('d M Y', strtotime($receipt['date'])) ?></strong>
                </div>

                <div class="receipt-row">
                    <span>Payment method</span>
                    <strong><?= e($receipt['method']) ?></strong>
                </div>

                <div class="receipt-row">
                    <span>Next renewal</span>
                    <strong><?= date('d M Y', strtotime($receipt['next_renewal'])) ?></strong>
                </div>

                <div class="receipt-total">
                    <span>Total paid</span>
                    <strong><?= money($receipt['amount']) ?></strong>
                </div>
            </div>

            <div class="demo-label">
                Academic Demo Mode: No real money was deducted.
                This receipt represents a simulated transaction.
            </div>

            <div class="success-actions">
                <a href="subscriptions.php" class="success-button">
                    Back to subscriptions
                </a>

                <a href="history.php" class="success-button secondary">
                    View payment history
                </a>
            </div>

        </section>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
