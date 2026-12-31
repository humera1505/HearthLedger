
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$userId = (int) $_SESSION['user_id'];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$stmt = $pdo->prepare(
    'SELECT * FROM subscriptions WHERE id = ? AND user_id = ?'
);
$stmt->execute([$id, $userId]);
$item = $stmt->fetch();

if (!$item) {
    http_response_code(404);
    exit('Subscription not found.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $amount = $_POST['amount'] ?? '';
    $cycle = $_POST['billing_cycle'] ?? '';
    $date = $_POST['next_renewal_date'] ?? '';
    $method = trim($_POST['payment_method'] ?? '');
    $status = $_POST['status'] ?? '';

    if (
        $name === '' ||
        $category === '' ||
        !is_numeric($amount) ||
        (float) $amount <= 0 ||
        !valid_date($date) ||
        !in_array($cycle, ['Monthly', 'Yearly'], true) ||
        !in_array($status, ['Active', 'Paused'], true) ||
        $method === ''
    ) {
        $error = 'Please check the entered values.';
    } else {
        $up = $pdo->prepare(
            'UPDATE subscriptions
             SET name = ?, category = ?, amount = ?, billing_cycle = ?,
                 next_renewal_date = ?, payment_method = ?, status = ?
             WHERE id = ? AND user_id = ?'
        );

        $up->execute([
            $name,
            $category,
            (float) $amount,
            $cycle,
            $date,
            $method,
            $status,
            $id,
            $userId
        ]);

        set_flash('Subscription updated successfully.');
        redirect('subscriptions.php');
    }
}

$pageTitle = 'Edit Subscription';
require __DIR__ . '/includes/header.php';
?>

<style>
.edit-sub-page {
    max-width: 1000px;
    margin: 0 auto;
    color: #55413b;
}

.edit-sub-hero {
    background: linear-gradient(120deg, #f7dce3, #fff0f3 65%, #e8eee3);
    border-radius: 25px;
    padding: 30px 35px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
}

.edit-sub-hero .eyebrow {
    color: #927f77;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
    margin: 0 0 9px;
}

.edit-sub-hero h1 {
    color: #573c36;
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 32px;
    margin: 0 0 8px;
}

.edit-sub-hero p:last-child {
    color: #80645c;
    margin: 0;
    font-size: 14px;
}

.edit-sub-back {
    text-decoration: none;
    color: #573c36;
    background: rgba(255,255,255,.75);
    padding: 12px 19px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
    transition: .2s;
}

.edit-sub-back:hover {
    background: white;
    transform: translateY(-2px);
}

.edit-sub-panel {
    background: #fff;
    border: 1px solid #f0e4df;
    border-radius: 24px;
    padding: 30px;
    box-shadow: 0 12px 35px rgba(87,60,54,.07);
}

.edit-sub-heading {
    margin-bottom: 25px;
}

.edit-sub-heading h2 {
    font-family: 'Playfair Display', Georgia, serif;
    color: #573c36;
    font-size: 22px;
    margin: 0 0 7px;
}

.edit-sub-heading p {
    color: #927f77;
    font-size: 13px;
    margin: 0;
}

.edit-sub-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 21px;
}

.edit-sub-grid label {
    display: flex;
    flex-direction: column;
    gap: 9px;
    color: #573c36;
    font-size: 13px;
    font-weight: 700;
}

.edit-sub-grid input,
.edit-sub-grid select {
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #eadbd5;
    background: #fffaf7;
    border-radius: 13px;
    padding: 13px 15px;
    color: #55413b;
    font: inherit;
    font-size: 14px;
    outline: none;
    transition: .2s;
}

.edit-sub-grid input:focus,
.edit-sub-grid select:focus {
    border-color: #d98da2;
    box-shadow: 0 0 0 3px rgba(217,141,162,.13);
    background: #fff;
}

.edit-sub-actions {
    display: flex;
    gap: 12px;
    margin-top: 28px;
    flex-wrap: wrap;
}

.edit-sub-actions button,
.edit-sub-actions a {
    border: none;
    text-decoration: none;
    border-radius: 30px;
    padding: 13px 22px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.edit-sub-save {
    background: #573c36;
    color: #fff;
}

.edit-sub-save:hover {
    background: #80645c;
    transform: translateY(-2px);
}

.edit-sub-cancel {
    background: #e8eee3;
    color: #61765b;
}

.edit-sub-cancel:hover {
    background: #dce6d5;
}

.edit-sub-autopay {
    background: #f7dce3;
    color: #573c36;
}

.edit-sub-autopay:hover {
    background: #f0cbd6;
    transform: translateY(-2px);
}

.edit-sub-alert {
    background: #fff0f0;
    color: #a04444;
    border: 1px solid #f2d1d1;
    padding: 13px 16px;
    border-radius: 13px;
    margin-bottom: 22px;
    font-size: 13px;
}

.edit-sub-note {
    margin-top: 22px;
    padding: 15px 17px;
    border-radius: 15px;
    background: #f1f4eb;
    color: #61765b;
    font-size: 12px;
    line-height: 1.7;
}

@media (max-width: 650px) {
    .edit-sub-hero {
        padding: 24px;
        align-items: flex-start;
        flex-direction: column;
    }

    .edit-sub-hero h1 {
        font-size: 27px;
    }

    .edit-sub-panel {
        padding: 22px 18px;
    }

    .edit-sub-grid {
        grid-template-columns: 1fr;
    }

    .edit-sub-actions {
        flex-direction: column;
    }

    .edit-sub-actions button,
    .edit-sub-actions a {
        width: 100%;
        box-sizing: border-box;
    }
}
</style>

<div class="edit-sub-page">

    <section class="edit-sub-hero">
        <div>
            <p class="eyebrow">HEARTHLEDGER · SUBSCRIPTION MANAGEMENT</p>
            <h1>Edit Subscription ♡</h1>
            <p>Update your subscription details and manage your renewals.</p>
        </div>

        <a href="subscriptions.php" class="edit-sub-back">
            ← Back to Subscriptions
        </a>
    </section>

    <section class="edit-sub-panel">

        <div class="edit-sub-heading">
            <h2>♡ Update your subscription</h2>
            <p>Make changes to your service and billing information.</p>
        </div>

        <?php if ($error): ?>
            <div class="edit-sub-alert">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" class="edit-sub-grid" data-validate>

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <label>
                Service Name
                <input
                    name="name"
                    required
                    value="<?= e($item['name']) ?>"
                    placeholder="e.g. Netflix"
                >
            </label>

            <label>
                Category
                <input
                    name="category"
                    required
                    value="<?= e($item['category']) ?>"
                    placeholder="e.g. Entertainment"
                >
            </label>

            <label>
                Amount (₹)
                <input
                    type="number"
                    name="amount"
                    min="0.01"
                    step="0.01"
                    required
                    value="<?= e($item['amount']) ?>"
                >
            </label>

            <label>
                Billing Cycle
                <select name="billing_cycle" required>
                    <option value="Monthly"
                        <?= $item['billing_cycle'] === 'Monthly' ? 'selected' : '' ?>>
                        Monthly
                    </option>

                    <option value="Yearly"
                        <?= $item['billing_cycle'] === 'Yearly' ? 'selected' : '' ?>>
                        Yearly
                    </option>
                </select>
            </label>

            <label>
                Next Renewal Date
                <input
                    type="date"
                    name="next_renewal_date"
                    required
                    value="<?= e($item['next_renewal_date']) ?>"
                >
            </label>

            <label>
                Payment Method
                <input
                    name="payment_method"
                    required
                    value="<?= e($item['payment_method']) ?>"
                    placeholder="e.g. UPI"
                >
            </label>

            <label>
                Subscription Status
                <select name="status" required>
                    <option value="Active"
                        <?= $item['status'] === 'Active' ? 'selected' : '' ?>>
                        Active
                    </option>

                    <option value="Paused"
                        <?= $item['status'] === 'Paused' ? 'selected' : '' ?>>
                        Paused
                    </option>
                </select>
            </label>

            <div class="edit-sub-actions" style="grid-column: 1 / -1;">

                <button type="submit" class="edit-sub-save">
                    Save Changes ♡
                </button>

                <a
                    href="setup_autopay.php?subscription_id=<?= (int) $item['id'] ?>"
                    class="edit-sub-autopay"
                >
                    ♡ Setup Autopay
                </a>

                <a href="subscriptions.php" class="edit-sub-cancel">
                    Cancel
                </a>

            </div>

        </form>

        <div class="edit-sub-note">
            ♡ <strong>Autopay reminder:</strong>
            Set up demo autopay to record recurring subscription payments
            automatically in your academic project. This does not withdraw
            real money from your bank account.
        </div>

    </section>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
