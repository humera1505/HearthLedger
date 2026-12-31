
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$billTypes = ['Electricity', 'Water', 'Wi-Fi', 'Gas', 'Mobile Postpaid', 'DTH / Cable', 'Other'];
$paymentMethods = ['UPI', 'Credit Card', 'Debit Card', 'Net Banking', 'Cash', 'Other'];
$statuses = ['Unpaid', 'Paid'];

$errors = [];

$values = [
    'bill_type' => 'Electricity',
    'bill_type_other' => '',
    'provider_name' => '',
    'billing_month' => date('Y-m-01'),
    'amount' => '',
    'due_date' => date('Y-m-d'),
    'status' => 'Unpaid',
    'payment_method' => 'UPI',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach ($values as $key => $_) {
        $values[$key] = trim((string)($_POST[$key] ?? ''));
    }

    $amount = (float)$values['amount'];

    if ($values['provider_name'] === '') {
        $errors[] = 'Please enter a provider name.';
    } elseif (mb_strlen($values['provider_name']) > 120) {
        $errors[] = 'The provider name must be 120 characters or fewer.';
    }

    if (!in_array($values['bill_type'], $billTypes, true)) {
        $errors[] = 'Please choose a valid bill type.';
    }

    $billType = $values['bill_type'] === 'Other'
        ? $values['bill_type_other']
        : $values['bill_type'];

    if ($values['bill_type'] === 'Other') {
        if ($billType === '') {
            $errors[] = 'Please specify the bill type.';
        } elseif (mb_strlen($billType) > 60) {
            $errors[] = 'The specified bill type must be 60 characters or fewer.';
        }
    }

    if (!is_numeric($values['amount']) || $amount <= 0) {
        $errors[] = 'Please enter an amount greater than zero.';
    } elseif ($amount > 99999999.99) {
        $errors[] = 'That amount is too large.';
    }

    if (!valid_date($values['billing_month']) || !valid_date($values['due_date'])) {
        $errors[] = 'Please enter a valid billing month and due date.';
    }

    if (!in_array($values['status'], $statuses, true)) {
        $errors[] = 'Please choose a valid status.';
    }

    if (!in_array($values['payment_method'], $paymentMethods, true)) {
        $errors[] = 'Please choose a valid payment method.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO utility_bills
                (user_id, bill_type, provider_name, billing_month, amount, due_date, status, payment_method)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            (int)$_SESSION['user_id'],
            $billType,
            $values['provider_name'],
            $values['billing_month'],
            $amount,
            $values['due_date'],
            $values['status'],
            $values['payment_method'],
        ]);

        set_flash('Utility bill added.');
        redirect('bills.php');
    }
}

$pageTitle = 'Add utility bill';
require __DIR__ . '/includes/header.php';
?>

<style>

/* ==================================
   HEARTHLEDGER - ADD UTILITY BILL
   DASHBOARD MATCHING DESIGN
================================== */

.add-bill-page {
    --dash-pink: #f7dce3;
    --dash-pink-light: #fff0f3;
    --dash-pink-dark: #d98da2;
    --dash-brown: #573c36;
    --dash-brown-light: #80645c;
    --dash-cream: #fffaf4;
    --dash-sage: #a8b99c;
    --dash-sage-light: #e8eee3;
    --dash-sage-dark: #61765b;
    --dash-text: #55413b;
    --dash-muted: #927f77;
    --dash-border: #f0e4df;
    --dash-shadow: 0 12px 35px rgba(87,60,54,.07);

    color: var(--dash-text);
    font-family: 'DM Sans', sans-serif;
    padding-bottom: 35px;
}

.add-bill-page *,
.add-bill-page *::before,
.add-bill-page *::after {
    box-sizing: border-box;
}

.add-bill-page h1,
.add-bill-page h2,
.add-bill-page h3 {
    font-family: 'Playfair Display', serif;
    color: var(--dash-brown);
}

.add-bill-page a {
    text-decoration: none;
}

/* HERO */

.add-bill-hero {
    position: relative;
    overflow: hidden;
    background:
        radial-gradient(circle at 90% 10%, #e8eee3 0, transparent 28%),
        radial-gradient(circle at 5% 100%, #f7dce3 0, transparent 35%),
        var(--dash-cream);
    border: 1px solid var(--dash-border);
    border-radius: 25px;
    padding: 35px;
    margin-bottom: 25px;

    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 25px;
}

.add-bill-hero::after {
    content: "♡";
    position: absolute;
    right: 35%;
    top: 5px;
    font-size: 100px;
    color: rgba(217,141,162,.10);
    pointer-events: none;
}

.add-bill-eyebrow {
    color: var(--dash-pink-dark);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin: 0 0 10px;
}

.add-bill-hero h1 {
    font-size: clamp(27px, 4vw, 39px);
    line-height: 1.2;
    margin: 0 0 12px;
}

.add-bill-description {
    color: var(--dash-muted);
    font-size: 14px;
    line-height: 1.7;
    margin: 0;
}

/* BUTTONS */

.add-bill-btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    padding: 12px 19px;
    border-radius: 50px;
    font-size: 13px;
    font-weight: 700;
    transition: .2s ease;
    border: 1px solid transparent;
    cursor: pointer;
    font-family: inherit;
}

.add-bill-btn:hover {
    transform: translateY(-2px);
}

.add-bill-btn-brown {
    background: var(--dash-brown);
    color: white;
}

.add-bill-btn-green {
    background: var(--dash-sage-light);
    color: var(--dash-sage-dark);
    border-color: #dce6d5;
}

.add-bill-btn-outline {
    background: white;
    color: var(--dash-brown);
    border-color: var(--dash-border);
}

/* FORM PANEL */

.add-bill-panel {
    background: white;
    border: 1px solid var(--dash-border);
    border-radius: 22px;
    padding: 30px;
    box-shadow: var(--dash-shadow);
    margin-bottom: 22px;
}

.add-bill-section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.add-bill-section-heading h2 {
    font-size: 23px;
    margin: 0;
}

.add-bill-section-heading p {
    color: var(--dash-muted);
    font-size: 12px;
    margin: 6px 0 0;
}

/* FORM GRID */

.add-bill-form {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 21px;
}

.add-bill-form label {
    display: flex;
    flex-direction: column;
    gap: 9px;
    color: var(--dash-brown-light);
    font-size: 12px;
    font-weight: 700;
    min-width: 0;
}

.add-bill-form input,
.add-bill-form select {
    width: 100%;
    min-width: 0;
    padding: 13px 14px;
    border: 1px solid var(--dash-border);
    border-radius: 11px;
    background: var(--dash-cream);
    color: var(--dash-brown);
    font-family: 'DM Sans', sans-serif;
    font-size: 13px;
    transition: .2s ease;
}

.add-bill-form input::placeholder {
    color: #b5a69f;
}

.add-bill-form input:focus,
.add-bill-form select:focus {
    outline: none;
    border-color: var(--dash-pink-dark);
    background: white;
    box-shadow: 0 0 0 3px var(--dash-pink-light);
}

/* CUSTOM OTHER FIELD */

.add-bill-other {
    padding: 14px;
    background: var(--dash-pink-light);
    border: 1px solid #f4dce3;
    border-radius: 14px;
}

.add-bill-other input {
    background: white;
}

/* FORM HELP TEXT */

.add-bill-hint {
    color: var(--dash-muted);
    font-size: 11px;
    font-weight: 400;
    line-height: 1.5;
}

/* ALERT */

.add-bill-alert {
    padding: 14px 17px;
    border-radius: 13px;
    margin-bottom: 23px;
    font-size: 13px;
    line-height: 1.7;
}

.add-bill-alert.error {
    background: #fff0ed;
    border: 1px solid #f1d5cf;
    color: #a45146;
}

/* FORM ACTIONS */

.add-bill-actions {
    grid-column: 1 / -1;
    display: flex;
    flex-wrap: wrap;
    gap: 11px;
    padding-top: 22px;
    margin-top: 5px;
    border-top: 1px solid var(--dash-border);
}

.add-bill-save {
    background: var(--dash-brown);
    color: white;
    padding: 13px 25px;
}

.add-bill-cancel {
    background: var(--dash-pink);
    color: var(--dash-brown);
    padding: 13px 25px;
}

/* BOTTOM NOTE */

.add-bill-note {
    background: var(--dash-sage-light);
    border: 1px solid #dfe8d9;
    border-radius: 17px;
    padding: 19px 22px;
    display: flex;
    align-items: center;
    gap: 13px;
    margin-top: 22px;
}

.add-bill-note-icon {
    font-size: 23px;
}

.add-bill-note strong {
    display: block;
    color: var(--dash-sage-dark);
    font-size: 13px;
}

.add-bill-note p {
    margin: 5px 0 0;
    color: var(--dash-brown-light);
    font-size: 11px;
    line-height: 1.6;
}

/* RESPONSIVE */

@media (max-width: 800px) {
    .add-bill-hero {
        align-items: flex-start;
        flex-direction: column;
    }
}

@media (max-width: 600px) {
    .add-bill-hero {
        padding: 24px 20px;
    }

    .add-bill-hero h1 {
        font-size: 27px;
    }

    .add-bill-panel {
        padding: 20px;
    }

    .add-bill-form {
        grid-template-columns: 1fr;
        gap: 17px;
    }

    .add-bill-actions {
        flex-direction: column;
    }

    .add-bill-actions .add-bill-btn {
        width: 100%;
    }
}

</style>


<div class="add-bill-page">

    <!-- HERO SECTION -->

    <section class="add-bill-hero">

        <div>
            <p class="add-bill-eyebrow">♡ HOUSEHOLD ESSENTIALS</p>

            <h1>Add a New Bill 🌷</h1>

            <p class="add-bill-description">
                Keep your household expenses organised.
                Add your bill details and let HearthLedger
                take care of keeping everything in one place.
            </p>
        </div>

        <a href="bills.php"
           class="add-bill-btn add-bill-btn-green">
            ← Back to Bills
        </a>

    </section>


    <!-- FORM SECTION -->

    <section class="add-bill-panel">

        <div class="add-bill-section-heading">

            <div>
                <p class="add-bill-eyebrow">BILL INFORMATION</p>
                <h2>Let's add the details.</h2>
                <p>Fill in the information below to save your utility bill.</p>
            </div>

        </div>


        <?php if ($errors): ?>

            <div class="add-bill-alert error">
                <strong>Please check the following:</strong><br>
                <?= e(implode(' ', $errors)) ?>
            </div>

        <?php endif; ?>


        <form method="post" class="add-bill-form" data-validate>

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(csrf_token()) ?>">


            <!-- BILL TYPE -->

            <label>
                Bill Type

                <select name="bill_type">
                    <?php foreach ($billTypes as $option): ?>
                        <option value="<?= e($option) ?>"
                            <?= $values['bill_type'] === $option ? 'selected' : '' ?>>
                            <?= e($option) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <span class="add-bill-hint">
                    Choose the type of household bill.
                </span>
            </label>


            <!-- OTHER BILL TYPE -->

            <label id="bill-type-other-field"
                   class="add-bill-other"
                   style="<?= $values['bill_type'] === 'Other' ? '' : 'display:none' ?>">

                Please Specify Bill Type

                <input
                    name="bill_type_other"
                    maxlength="60"
                    value="<?= e($values['bill_type_other']) ?>"
                    placeholder="e.g. Society maintenance"
                    <?= $values['bill_type'] === 'Other' ? 'required' : '' ?>
                >

                <span class="add-bill-hint">
                    Enter your custom bill category.
                </span>

            </label>


            <!-- PROVIDER -->

            <label>
                Provider Name

                <input
                    name="provider_name"
                    required
                    maxlength="120"
                    value="<?= e($values['provider_name']) ?>"
                    placeholder="e.g. MSEDCL, Tata Play"
                >

                <span class="add-bill-hint">
                    Enter the company or service provider.
                </span>
            </label>


            <!-- BILLING MONTH -->

            <label>
                Billing Month

                <input
                    type="date"
                    name="billing_month"
                    required
                    value="<?= e($values['billing_month']) ?>"
                >

                <span class="add-bill-hint">
                    Select the billing period.
                </span>
            </label>


            <!-- AMOUNT -->

            <label>
                Bill Amount (₹)

                <input
                    type="number"
                    name="amount"
                    min="0.01"
                    max="99999999.99"
                    step="0.01"
                    required
                    value="<?= e($values['amount']) ?>"
                    placeholder="e.g. 1500"
                >

                <span class="add-bill-hint">
                    Enter the amount payable in rupees.
                </span>
            </label>


            <!-- DUE DATE -->

            <label>
                Due Date

                <input
                    type="date"
                    name="due_date"
                    required
                    value="<?= e($values['due_date']) ?>"
                >

                <span class="add-bill-hint">
                    When should this bill be paid?
                </span>
            </label>


            <!-- STATUS -->

            <label>
                Payment Status

                <select name="status">
                    <?php foreach ($statuses as $option): ?>
                        <option value="<?= e($option) ?>"
                            <?= $values['status'] === $option ? 'selected' : '' ?>>
                            <?= e($option) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <span class="add-bill-hint">
                    Choose whether the bill is paid or unpaid.
                </span>
            </label>


            <!-- PAYMENT METHOD -->

            <label>
                Payment Method

                <select name="payment_method">
                    <?php foreach ($paymentMethods as $option): ?>
                        <option value="<?= e($option) ?>"
                            <?= $values['payment_method'] === $option ? 'selected' : '' ?>>
                            <?= e($option) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <span class="add-bill-hint">
                    Select your preferred payment method.
                </span>
            </label>


            <!-- BUTTONS -->

            <div class="add-bill-actions">

                <button type="submit"
                        class="add-bill-btn add-bill-save">
                    ♡ Save Utility Bill
                </button>

                <a href="bills.php"
                   class="add-bill-btn add-bill-cancel">
                    Cancel
                </a>

            </div>

        </form>

    </section>


    <!-- BOTTOM NOTE -->

    <div class="add-bill-note">

        <span class="add-bill-note-icon">🌿</span>

        <div>
            <strong>A little reminder from HearthLedger</strong>

            <p>
                Keep your due dates updated and your payments organised.
                Small steps make managing money easier!
            </p>
        </div>

    </div>

</div>


<script>
(function () {
    var typeSelect = document.querySelector('select[name="bill_type"]');
    var otherField = document.getElementById('bill-type-other-field');

    if (!typeSelect || !otherField) {
        return;
    }

    var otherInput = otherField.querySelector('input[name="bill_type_other"]');

    function syncOtherField() {
        var isOther = typeSelect.value === 'Other';

        otherField.style.display = isOther ? '' : 'none';
        otherInput.required = isOther;

        if (!isOther) {
            otherInput.value = '';
        }
    }

    typeSelect.addEventListener('change', syncOtherField);
    syncOtherField();
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
