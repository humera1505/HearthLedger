
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$userId = (int) $_SESSION['user_id'];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$st = $pdo->prepare(
    'SELECT * FROM utility_bills WHERE id = ? AND user_id = ?'
);
$st->execute([$id, $userId]);
$item = $st->fetch();

if (!$item) {
    http_response_code(404);
    exit('Utility bill not found.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $type = trim($_POST['bill_type'] ?? '');
    $provider = trim($_POST['provider_name'] ?? '');
    $month = $_POST['billing_month'] ?? '';
    $amount = $_POST['amount'] ?? '';
    $due = $_POST['due_date'] ?? '';
    $status = $_POST['status'] ?? '';
    $method = trim($_POST['payment_method'] ?? '');

    if (
        $type === '' ||
        $provider === '' ||
        $method === '' ||
        !is_numeric($amount) ||
        (float) $amount <= 0 ||
        !valid_date($month) ||
        !valid_date($due) ||
        !in_array($status, ['Paid', 'Unpaid'], true)
    ) {
        $error = 'Please check the entered values.';
    } else {
        $up = $pdo->prepare(
            'UPDATE utility_bills
             SET bill_type = ?, provider_name = ?, billing_month = ?,
                 amount = ?, due_date = ?, status = ?, payment_method = ?
             WHERE id = ? AND user_id = ?'
        );

        $up->execute([
            $type,
            $provider,
            $month,
            (float) $amount,
            $due,
            $status,
            $method,
            $id,
            $userId
        ]);

        set_flash('Utility bill updated successfully.');
        redirect('bills.php');
    }
}

$pageTitle = 'Edit Utility Bill';
require __DIR__ . '/includes/header.php';
?>

<style>
.edit-bill-page {
    max-width: 1000px;
    margin: 0 auto;
    color: #55413b;
}

.edit-bill-hero {
    background: linear-gradient(120deg, #f7dce3, #fff0f3 65%, #e8eee3);
    border-radius: 25px;
    padding: 30px 35px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
}

.edit-bill-hero .eyebrow {
    color: #927f77;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
    margin: 0 0 9px;
}

.edit-bill-hero h1 {
    color: #573c36;
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 32px;
    margin: 0 0 8px;
}

.edit-bill-hero p:last-child {
    color: #80645c;
    margin: 0;
    font-size: 14px;
}

.edit-bill-back {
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

.edit-bill-back:hover {
    background: white;
    transform: translateY(-2px);
}

.edit-bill-panel {
    background: #fff;
    border: 1px solid #f0e4df;
    border-radius: 24px;
    padding: 30px;
    box-shadow: 0 12px 35px rgba(87,60,54,.07);
}

.edit-bill-panel-heading {
    margin-bottom: 25px;
}

.edit-bill-panel-heading h2 {
    font-family: 'Playfair Display', Georgia, serif;
    color: #573c36;
    font-size: 22px;
    margin: 0 0 7px;
}

.edit-bill-panel-heading p {
    color: #927f77;
    font-size: 13px;
    margin: 0;
}

.edit-bill-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 21px;
}

.edit-bill-grid label {
    display: flex;
    flex-direction: column;
    gap: 9px;
    color: #573c36;
    font-size: 13px;
    font-weight: 700;
}

.edit-bill-grid input,
.edit-bill-grid select {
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

.edit-bill-grid input:focus,
.edit-bill-grid select:focus {
    border-color: #d98da2;
    box-shadow: 0 0 0 3px rgba(217,141,162,.13);
    background: #fff;
}

.edit-bill-actions {
    display: flex;
    gap: 12px;
    margin-top: 28px;
    flex-wrap: wrap;
}

.edit-bill-actions button,
.edit-bill-actions a {
    border: none;
    text-decoration: none;
    border-radius: 30px;
    padding: 13px 23px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.edit-bill-save {
    background: #573c36;
    color: #fff;
}

.edit-bill-save:hover {
    background: #80645c;
    transform: translateY(-2px);
}

.edit-bill-cancel {
    background: #e8eee3;
    color: #61765b;
}

.edit-bill-cancel:hover {
    background: #dce6d5;
}

.edit-bill-alert {
    background: #fff0f0;
    color: #a04444;
    border: 1px solid #f2d1d1;
    padding: 13px 16px;
    border-radius: 13px;
    margin-bottom: 22px;
    font-size: 13px;
}

.edit-bill-note {
    margin-top: 22px;
    padding: 15px 17px;
    border-radius: 15px;
    background: #f1f4eb;
    color: #61765b;
    font-size: 12px;
    line-height: 1.7;
}

@media (max-width: 650px) {
    .edit-bill-hero {
        padding: 24px;
        align-items: flex-start;
        flex-direction: column;
    }

    .edit-bill-hero h1 {
        font-size: 27px;
    }

    .edit-bill-panel {
        padding: 22px 18px;
    }

    .edit-bill-grid {
        grid-template-columns: 1fr;
    }

    .edit-bill-actions {
        flex-direction: column;
    }

    .edit-bill-actions button,
    .edit-bill-actions a {
        width: 100%;
        box-sizing: border-box;
    }
}
</style>

<div class="edit-bill-page">

    <section class="edit-bill-hero">
        <div>
            <p class="eyebrow">HEARTHLEDGER · BILL MANAGEMENT</p>
            <h1>Edit Utility Bill ♡</h1>
            <p>Make changes to your bill details and keep everything organised.</p>
        </div>

        <a href="bills.php" class="edit-bill-back">← Back to Bills</a>
    </section>

    <section class="edit-bill-panel">

        <div class="edit-bill-panel-heading">
            <h2>♡ Update your bill</h2>
            <p>Review the information below and save your changes.</p>
        </div>

        <?php if ($error): ?>
            <div class="edit-bill-alert">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" class="edit-bill-grid" data-validate>

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <label>
                Bill Type
                <input
                    type="text"
                    name="bill_type"
                    required
                    value="<?= e($item['bill_type']) ?>"
                    placeholder="e.g. Electricity"
                >
            </label>

            <label>
                Provider Name
                <input
                    type="text"
                    name="provider_name"
                    required
                    value="<?= e($item['provider_name']) ?>"
                    placeholder="e.g. MSEDCL"
                >
            </label>

            <label>
                Billing Month
                <input
                    type="date"
                    name="billing_month"
                    required
                    value="<?= e($item['billing_month']) ?>"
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
                    placeholder="Enter bill amount"
                >
            </label>

            <label>
                Due Date
                <input
                    type="date"
                    name="due_date"
                    required
                    value="<?= e($item['due_date']) ?>"
                >
            </label>

            <label>
                Payment Status
                <select name="status" required>
                    <option value="Unpaid"
                        <?= $item['status'] === 'Unpaid' ? 'selected' : '' ?>>
                        Unpaid
                    </option>

                    <option value="Paid"
                        <?= $item['status'] === 'Paid' ? 'selected' : '' ?>>
                        Paid
                    </option>
                </select>
            </label>

            <label>
                Payment Method
                <input
                    type="text"
                    name="payment_method"
                    required
                    value="<?= e($item['payment_method']) ?>"
                    placeholder="e.g. UPI, Cash, Card"
                >
            </label>

            <div class="edit-bill-actions" style="grid-column: 1 / -1;">
                <button type="submit" class="edit-bill-save">
                    Save Changes ♡
                </button>

                <a href="bills.php" class="edit-bill-cancel">
                    Cancel
                </a>
            </div>

        </form>

        <div class="edit-bill-note">
            ♡ <strong>A little reminder:</strong>
            Keep your bill amount and due date accurate so HearthLedger
            can help you stay on top of your monthly expenses.
        </div>

    </section>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
