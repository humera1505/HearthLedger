
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$userId = (int)$_SESSION['user_id'];
$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    $find = $pdo->prepare("
        SELECT * FROM utility_bills
        WHERE id = ? AND user_id = ? AND status <> 'Paid'
    ");
    $find->execute([$id ?: 0, $userId]);
    $bill = $find->fetch();

    if (!$bill) {
        set_flash('Bill not found or already paid.', 'error');
        redirect('bills.php');
    }

    $pdo->beginTransaction();

    try {
        $update = $pdo->prepare("
            UPDATE utility_bills
            SET status = 'Paid'
            WHERE id = ? AND user_id = ? AND status <> 'Paid'
        ");
        $update->execute([$id, $userId]);

        if ($update->rowCount() !== 1) {
            $pdo->rollBack();
            set_flash('Bill not found or already paid.', 'error');
            redirect('bills.php');
        }

        $log = $pdo->prepare("
            INSERT INTO payment_history
            (user_id, utility_bill_id, payment_type, item_name,
             category, amount, payment_date, payment_method)
            VALUES (?, ?, 'Utility bill', ?, ?, ?, ?, ?)
        ");

        $log->execute([
            $userId,
            $id,
            $bill['bill_type'] . ' - ' . $bill['provider_name'],
            $bill['bill_type'],
            $bill['amount'],
            $today,
            $bill['payment_method']
        ]);

        $pdo->commit();
        set_flash('Bill marked as paid and added to payment history.');

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('Could not record payment.', 'error');
    }

    redirect('bills.php');
}

/* FILTER */

$filter = $_GET['status'] ?? '';

$sql = 'SELECT * FROM utility_bills WHERE user_id = ?';
$params = [$userId];

if (in_array($filter, ['Paid', 'Unpaid', 'Overdue'], true)) {
    if ($filter === 'Overdue') {
        $sql .= " AND status <> 'Paid' AND due_date < ?";
        $params[] = $today;
    } else {
        $sql .= ' AND status = ?';
        $params[] = $filter;
    }
}

$sql .= ' ORDER BY due_date DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bills = $stmt->fetchAll();

/* PAGE */

$pageTitle = 'Utility bills';
require __DIR__ . '/includes/header.php';
?>

<style>

/* ==================================
   HEARTHLEDGER UTILITY BILLS
   MATCHING DASHBOARD DESIGN
================================== */

.bills-page {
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

.bills-page *,
.bills-page *::before,
.bills-page *::after {
    box-sizing: border-box;
}

.bills-page h1,
.bills-page h2,
.bills-page h3 {
    font-family: 'Playfair Display', serif;
    color: var(--dash-brown);
}

.bills-page a {
    text-decoration: none;
}

/* HERO */

.bills-hero {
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

.bills-hero::after {
    content: "♡";
    position: absolute;
    right: 35%;
    top: 5px;
    font-size: 100px;
    color: rgba(217,141,162,.10);
    pointer-events: none;
}

.bills-eyebrow {
    color: var(--dash-pink-dark);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin: 0 0 10px;
}

.bills-hero h1 {
    font-size: clamp(27px, 4vw, 39px);
    line-height: 1.2;
    margin: 0 0 12px;
}

.bills-hero-description {
    color: var(--dash-muted);
    font-size: 14px;
    line-height: 1.7;
    margin: 0;
}

.bills-hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    position: relative;
    z-index: 1;
}

/* BUTTONS */

.bills-btn {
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

.bills-btn:hover {
    transform: translateY(-2px);
}

.bills-btn-pink {
    background: var(--dash-pink);
    color: var(--dash-brown);
}

.bills-btn-brown {
    background: var(--dash-brown);
    color: white;
}

.bills-btn-green {
    background: var(--dash-sage-light);
    color: var(--dash-sage-dark);
    border-color: #dce6d5;
}

.bills-btn-outline {
    background: white;
    color: var(--dash-brown);
    border-color: var(--dash-border);
}

/* SUMMARY CARDS */

.bills-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.bills-stat {
    padding: 23px;
    background: white;
    border: 1px solid var(--dash-border);
    border-radius: 22px;
    box-shadow: var(--dash-shadow);
    min-width: 0;
}

.bills-stat.pink {
    background: var(--dash-pink-light);
    border-color: #f4dce3;
}

.bills-stat.green {
    background: var(--dash-sage-light);
    border-color: #dfe8d9;
}

.bills-stat.cream {
    background: var(--dash-cream);
}

.bills-stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
}

.bills-stat-label {
    font-size: 12px;
    font-weight: 700;
    color: var(--dash-brown-light);
}

.bills-stat-icon {
    width: 38px;
    height: 38px;
    display: grid;
    place-items: center;
    border-radius: 13px;
    background: rgba(255,255,255,.8);
    font-size: 18px;
}

.bills-stat strong {
    display: block;
    font-size: 30px;
    color: var(--dash-brown);
    font-weight: 800;
}

.bills-stat small {
    display: block;
    margin-top: 8px;
    color: var(--dash-muted);
    font-size: 12px;
}

/* MAIN PANEL */

.bills-panel {
    background: white;
    border: 1px solid var(--dash-border);
    border-radius: 22px;
    padding: 25px;
    box-shadow: var(--dash-shadow);
    margin-bottom: 22px;
    min-width: 0;
}

.bills-section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 22px;
}

.bills-section-heading .bills-eyebrow {
    margin-bottom: 5px;
}

.bills-section-heading h2 {
    font-size: 23px;
    margin: 0;
}

.bills-muted {
    font-size: 12px;
    color: var(--dash-muted);
    line-height: 1.6;
}

/* FILTER BAR */

.bills-filter {
    display: flex;
    align-items: flex-end;
    flex-wrap: wrap;
    gap: 12px;
    padding: 18px;
    background: var(--dash-cream);
    border: 1px solid var(--dash-border);
    border-radius: 17px;
    margin-bottom: 22px;
}

.bills-filter label {
    display: flex;
    flex-direction: column;
    gap: 8px;
    font-size: 12px;
    font-weight: 700;
    color: var(--dash-brown-light);
}

.bills-filter select {
    min-width: 190px;
    padding: 11px 14px;
    border: 1px solid var(--dash-border);
    background: white;
    color: var(--dash-brown);
    border-radius: 10px;
    font-family: inherit;
    font-size: 13px;
}

.bills-filter select:focus,
.bills-search input:focus {
    outline: none;
    border-color: var(--dash-pink-dark);
    box-shadow: 0 0 0 3px var(--dash-pink-light);
}

.bills-filter .filter-apply {
    background: var(--dash-brown);
    color: white;
}

.bills-filter .filter-clear {
    color: var(--dash-pink-dark);
    font-size: 12px;
    font-weight: 700;
    padding: 12px 8px;
}

/* SEARCH */

.bills-search {
    display: block;
    max-width: 360px;
    margin-bottom: 18px;
    color: var(--dash-brown-light);
    font-size: 12px;
    font-weight: 700;
}

.bills-search input {
    display: block;
    width: 100%;
    margin-top: 8px;
    padding: 12px 14px;
    border: 1px solid var(--dash-border);
    border-radius: 11px;
    background: var(--dash-cream);
    color: var(--dash-brown);
    font-family: inherit;
    font-size: 13px;
}

/* TABLE */

.bills-table-wrap {
    overflow-x: auto;
    border: 1px solid var(--dash-border);
    border-radius: 16px;
}

.bills-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
}

.bills-table thead {
    background: var(--dash-pink-light);
}

.bills-table th {
    padding: 16px 14px;
    color: var(--dash-brown-light);
    font-size: 11px;
    text-align: left;
    text-transform: uppercase;
    letter-spacing: .7px;
    white-space: nowrap;
}

.bills-table td {
    padding: 17px 14px;
    color: var(--dash-text);
    font-size: 13px;
    border-bottom: 1px solid #f4eeea;
    vertical-align: middle;
}

.bills-table tbody tr:last-child td {
    border-bottom: none;
}

.bills-table tbody tr:hover {
    background: #fffaf8;
}

.bills-table td strong {
    color: var(--dash-brown);
}

.bills-cell-sub {
    display: block;
    color: var(--dash-muted);
    font-size: 11px;
    margin-top: 5px;
}

/* STATUS BADGES */

.bills-badge {
    display: inline-flex;
    align-items: center;
    padding: 7px 12px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.bills-badge-paid {
    background: var(--dash-sage-light);
    color: var(--dash-sage-dark);
}

.bills-badge-unpaid {
    background: #f9efd9;
    color: #92703d;
}

.bills-badge-overdue {
    background: #f9e4dc;
    color: #a45146;
}

/* TABLE ACTIONS */

.bills-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 7px;
}

.bills-action {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    padding: 8px 12px;
    border: none;
    border-radius: 9px;
    font-size: 11px;
    font-weight: 700;
    font-family: inherit;
    cursor: pointer;
    transition: .2s ease;
    white-space: nowrap;
}

.bills-action:hover {
    transform: translateY(-1px);
}

.bills-action-pay {
    background: var(--dash-sage-light);
    color: var(--dash-sage-dark);
}

.bills-action-edit {
    background: var(--dash-pink);
    color: var(--dash-brown);
}

.bills-action-delete {
    background: #f9e4dc;
    color: #a45146;
}

.bills-inline-form {
    display: inline-flex;
    margin: 0;
}

/* EMPTY STATE */

.bills-empty {
    padding: 45px 20px;
    text-align: center;
    background: var(--dash-cream);
    border-radius: 17px;
}

.bills-empty-icon {
    font-size: 35px;
    margin-bottom: 12px;
}

.bills-empty strong {
    display: block;
    color: var(--dash-brown);
    font-family: 'Playfair Display', serif;
    font-size: 19px;
}

.bills-empty p {
    color: var(--dash-muted);
    font-size: 12px;
    line-height: 1.7;
    margin: 9px auto 18px;
}

/* FOOTER NOTE */

.bills-footer-note {
    margin-top: 22px;
    padding-top: 16px;
    border-top: 1px solid var(--dash-border);
    color: var(--dash-muted);
    font-size: 12px;
    text-align: center;
}

/* RESPONSIVE */

@media (max-width: 800px) {
    .bills-hero {
        align-items: flex-start;
        flex-direction: column;
    }

    .bills-stats {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 520px) {
    .bills-hero {
        padding: 24px 20px;
    }

    .bills-hero h1 {
        font-size: 27px;
    }

    .bills-stats {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .bills-panel {
        padding: 17px;
    }

    .bills-section-heading {
        align-items: flex-start;
    }

    .bills-hero-actions {
        width: 100%;
    }

    .bills-hero-actions .bills-btn {
        flex: 1;
    }
}

</style>


<div class="bills-page">

    <!-- HERO SECTION -->

    <section class="bills-hero">

        <div>
            <p class="bills-eyebrow">♡ HOUSEHOLD ESSENTIALS</p>

            <h1>Your Utility Bills</h1>

            <p class="bills-hero-description">
                Keep your household expenses organised and stay
                on top of every payment, one bill at a time.
            </p>
        </div>

        <div class="bills-hero-actions">
            <a href="add_bill.php"
               class="bills-btn bills-btn-brown">
                + Add Utility Bill
            </a>

            <a href="history.php"
               class="bills-btn bills-btn-green">
                Payment History →
            </a>
        </div>

    </section>


    <!-- SUMMARY CARDS -->

    <section class="bills-stats">

        <article class="bills-stat pink">

            <div class="bills-stat-top">
                <span class="bills-stat-label">Bills Displayed</span>
                <span class="bills-stat-icon">♡</span>
            </div>

            <strong><?= count($bills) ?></strong>

            <small>
                Bills matching your current filter.
            </small>

        </article>


        <article class="bills-stat green">

            <div class="bills-stat-top">
                <span class="bills-stat-label">Paid Bills</span>
                <span class="bills-stat-icon">🌿</span>
            </div>

            <strong>
                <?= count(array_filter($bills, fn($b) => $b['status'] === 'Paid')) ?>
            </strong>

            <small>
                Successfully recorded payments.
            </small>

        </article>


        <article class="bills-stat cream">

            <div class="bills-stat-top">
                <span class="bills-stat-label">Unpaid Bills</span>
                <span class="bills-stat-icon">♡</span>
            </div>

            <strong>
                <?= count(array_filter($bills, fn($b) => $b['status'] !== 'Paid')) ?>
            </strong>

            <small>
                Bills awaiting payment, including overdue bills.
            </small>

        </article>

    </section>


    <!-- BILL MANAGEMENT -->

    <section class="bills-panel">

        <div class="bills-section-heading">

            <div>
                <p class="bills-eyebrow">YOUR HOUSEHOLD EXPENSES</p>
                <h2>All Your Bills</h2>
                <p class="bills-muted">
                    Electricity, water, Wi-Fi, gas, mobile and more.
                </p>
            </div>

        </div>


        <!-- FILTER -->

        <form method="get" class="bills-filter">

            <label>
                Filter by status

                <select name="status">
                    <option value="">All bills</option>

                    <?php foreach (['Paid', 'Unpaid', 'Overdue'] as $option): ?>
                        <option value="<?= e($option) ?>"
                            <?= $filter === $option ? 'selected' : '' ?>>
                            <?= e($option) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </label>

            <button class="bills-btn filter-apply">
                Apply Filter
            </button>

            <a href="bills.php" class="filter-clear">
                Clear filter
            </a>

        </form>


        <?php if (!$bills): ?>

            <div class="bills-empty">

                <div class="bills-empty-icon">🌷</div>

                <strong>No bills found!</strong>

                <p>
                    Your utility bills will appear here once you add them.
                    Let's get everything organised.
                </p>

                <a href="add_bill.php"
                   class="bills-btn bills-btn-brown">
                    + Add Your First Bill
                </a>

            </div>

        <?php else: ?>


            <!-- SEARCH -->

            <label class="bills-search">
                Quick Search

                <input
                    type="search"
                    data-table-search="#bills-table"
                    placeholder="Search by bill type or provider..."
                >
            </label>


            <!-- BILLS TABLE -->

            <div class="bills-table-wrap">

                <table id="bills-table" class="bills-table searchable-table">

                    <thead>
                        <tr>
                            <th>Bill Details</th>
                            <th>Billing Month</th>
                            <th>Amount</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($bills as $bill): ?>

                        <?php
                        $effective = (
                            $bill['status'] !== 'Paid' &&
                            $bill['due_date'] < $today
                        )
                            ? 'Overdue'
                            : $bill['status'];

                        $badge = $effective === 'Paid'
                            ? 'bills-badge-paid'
                            : ($effective === 'Overdue'
                                ? 'bills-badge-overdue'
                                : 'bills-badge-unpaid');
                        ?>

                        <tr>

                            <td>
                                <strong><?= e($bill['bill_type']) ?></strong>

                                <small class="bills-cell-sub">
                                    <?= e($bill['provider_name']) ?>
                                </small>
                            </td>

                            <td>
                                <?= e(date(
                                    'M Y',
                                    strtotime($bill['billing_month'])
                                )) ?>
                            </td>

                            <td>
                                <strong><?= money($bill['amount']) ?></strong>
                            </td>

                            <td>
                                <?= e($bill['due_date']) ?>
                            </td>

                            <td>
                                <span class="bills-badge <?= $badge ?>">
                                    <?= e($effective) ?>
                                </span>
                            </td>

                            <td>

                                <div class="bills-actions">

                                    <?php if ($bill['status'] !== 'Paid'): ?>

                                        <form method="post"
                                              class="bills-inline-form">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= e(csrf_token()) ?>">

                                            <input type="hidden"
                                                   name="id"
                                                   value="<?= (int)$bill['id'] ?>">

                                            <button class="bills-action bills-action-pay">
                                                ✓ Mark Paid
                                            </button>

                                        </form>

                                    <?php endif; ?>


                                    <a class="bills-action bills-action-edit"
                                       href="edit_bill.php?id=<?= (int)$bill['id'] ?>">
                                        Edit
                                    </a>


                                    <form method="post"
                                          action="delete_bill.php"
                                          class="bills-inline-form"
                                          data-confirm="Delete this bill and its linked payment history?">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= e(csrf_token()) ?>">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= (int)$bill['id'] ?>">

                                        <button class="bills-action bills-action-delete">
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>


        <div class="bills-footer-note">
            ♡ A little organisation today makes tomorrow easier.
        </div>

    </section>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
