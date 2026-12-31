
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$userId = (int) $_SESSION['user_id'];

/* FILTERS AND SUBSCRIPTION LIST */

$status = $_GET['status'] ?? '';
$cycle = $_GET['cycle'] ?? '';

$sql = 'SELECT * FROM subscriptions WHERE user_id = ?';
$params = [$userId];

if (in_array($status, ['Active', 'Paused'], true)) {
    $sql .= ' AND status = ?';
    $params[] = $status;
}

if (in_array($cycle, ['Monthly', 'Yearly'], true)) {
    $sql .= ' AND billing_cycle = ?';
    $params[] = $cycle;
}

$sql .= ' ORDER BY next_renewal_date ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$subscriptions = $stmt->fetchAll();

$pageTitle = 'Subscriptions';
require __DIR__ . '/includes/header.php';
?>

<style>
/* HEARTHLEDGER SUBSCRIPTIONS PAGE */

.sub-page {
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

.sub-page *,
.sub-page *::before,
.sub-page *::after {
    box-sizing: border-box;
}

.sub-page h1,
.sub-page h2 {
    font-family: 'Playfair Display', serif;
    color: var(--brown);
}

/* HERO */

.sub-hero {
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
    gap: 18px;
}

.sub-eyebrow {
    font-size: 11px;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: var(--pink-dark);
    font-weight: 800;
    margin: 0 0 9px;
}

.sub-hero h1 {
    font-size: clamp(28px, 4vw, 38px);
    margin: 0 0 10px;
}

.sub-hero-description {
    color: var(--muted);
    font-size: 13px;
    margin: 0;
    line-height: 1.7;
}

.sub-add-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: var(--brown);
    color: white;
    text-decoration: none;
    padding: 13px 21px;
    border-radius: 50px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    transition: .2s;
}

.sub-add-button:hover {
    background: var(--brown-light);
    transform: translateY(-2px);
}

/* SUMMARY */

.sub-summary {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 17px;
    margin-bottom: 24px;
}

.sub-stat {
    background: white;
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 21px;
    box-shadow: var(--shadow);
}

.sub-stat-icon {
    width: 39px;
    height: 39px;
    display: grid;
    place-items: center;
    border-radius: 13px;
    font-size: 18px;
    margin-bottom: 13px;
}

.sub-stat:nth-child(1) .sub-stat-icon {
    background: var(--pink-light);
}

.sub-stat:nth-child(2) .sub-stat-icon {
    background: var(--sage-light);
}

.sub-stat:nth-child(3) .sub-stat-icon {
    background: #f7eee2;
}

.sub-stat-label {
    font-size: 11px;
    color: var(--muted);
    margin-bottom: 6px;
}

.sub-stat-value {
    color: var(--brown);
    font-family: 'Playfair Display', serif;
    font-size: 25px;
    font-weight: 700;
}

/* MAIN CARD */

.sub-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 24px;
    padding: 28px;
    box-shadow: var(--shadow);
}

.sub-card-heading {
    display: flex;
    align-items: center;
    gap: 13px;
    margin-bottom: 22px;
}

.sub-card-icon {
    width: 45px;
    height: 45px;
    display: grid;
    place-items: center;
    border-radius: 15px;
    background: var(--pink-light);
    font-size: 21px;
}

.sub-card-heading h2 {
    font-size: 22px;
    margin: 0 0 5px;
}

.sub-card-heading p {
    font-size: 12px;
    color: var(--muted);
    margin: 0;
}

/* DEMO NOTICE */

.sub-demo {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 15px 18px;
    background: var(--sage-light);
    border: 1px solid #dce6d5;
    border-radius: 15px;
    margin-bottom: 23px;
}

.sub-demo-icon {
    font-size: 20px;
}

.sub-demo strong {
    display: block;
    color: var(--sage-dark);
    font-size: 12px;
    margin-bottom: 4px;
}

.sub-demo p {
    color: var(--sage-dark);
    font-size: 11px;
    line-height: 1.6;
    margin: 0;
}

/* FILTERS */

.sub-filters {
    display: flex;
    align-items: end;
    flex-wrap: wrap;
    gap: 13px;
    padding: 18px;
    background: var(--cream);
    border: 1px solid var(--border);
    border-radius: 17px;
    margin-bottom: 20px;
}

.sub-filter-field {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 145px;
    flex: 1;
}

.sub-filter-field label {
    font-size: 11px;
    font-weight: 700;
    color: var(--brown);
}

.sub-filter-field select,
.sub-search input {
    width: 100%;
    min-height: 43px;
    padding: 10px 13px;
    border-radius: 11px;
    border: 1px solid var(--border);
    background: white;
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    font-size: 12px;
    outline: none;
}

.sub-filter-field select:focus,
.sub-search input:focus {
    border-color: var(--pink-dark);
    box-shadow: 0 0 0 3px rgba(217,141,162,.12);
}

.sub-filter-button,
.sub-clear-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 43px;
    padding: 10px 17px;
    border-radius: 50px;
    font-family: 'DM Sans', sans-serif;
    font-size: 11px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
}

.sub-filter-button {
    border: 0;
    background: var(--brown);
    color: white;
}

.sub-clear-button {
    color: var(--sage-dark);
    background: var(--sage-light);
}

/* SEARCH */

.sub-search {
    display: block;
    max-width: 320px;
    margin-bottom: 18px;
}

.sub-search label {
    display: block;
    color: var(--brown);
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 7px;
}

/* TABLE */

.sub-table-wrap {
    width: 100%;
    overflow-x: auto;
    border: 1px solid var(--border);
    border-radius: 17px;
}

.sub-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

.sub-table th {
    padding: 15px 13px;
    text-align: left;
    color: var(--brown);
    background: var(--pink-light);
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: .7px;
    white-space: nowrap;
}

.sub-table td {
    padding: 16px 13px;
    border-top: 1px solid var(--border);
    color: var(--text);
    font-size: 12px;
    vertical-align: middle;
}

.sub-table tbody tr:hover {
    background: #fffdfb;
}

.sub-service {
    color: var(--brown);
    font-weight: 700;
}

.sub-amount {
    color: var(--brown);
    font-weight: 700;
    white-space: nowrap;
}

.sub-badge {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 50px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.sub-active {
    color: var(--sage-dark);
    background: var(--sage-light);
}

.sub-paused {
    color: var(--brown-light);
    background: #f3eee8;
}

/* ACTIONS */

.sub-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 7px;
}

.sub-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 0;
    padding: 8px 12px;
    border-radius: 50px;
    font-family: 'DM Sans', sans-serif;
    font-size: 10px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: .2s;
    white-space: nowrap;
}

.sub-action:hover {
    transform: translateY(-1px);
}

.sub-pay {
    background: var(--brown);
    color: white;
}

.sub-edit {
    background: var(--sage-light);
    color: var(--sage-dark);
}

.sub-delete {
    background: var(--pink-light);
    color: #a85c72;
}

/* EMPTY STATE */

.sub-empty {
    text-align: center;
    padding: 55px 20px;
    background: var(--cream);
    border: 1px dashed #e8d9d2;
    border-radius: 18px;
}

.sub-empty-icon {
    font-size: 35px;
    margin-bottom: 12px;
}

.sub-empty h2 {
    font-size: 23px;
    margin: 0 0 8px;
}

.sub-empty p {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.7;
    margin: 0 0 18px;
}

/* RESPONSIVE */

@media (max-width: 700px) {
    .sub-hero {
        flex-direction: column;
        align-items: flex-start;
        padding: 25px 21px;
    }

    .sub-add-button {
        width: 100%;
    }

    .sub-summary {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .sub-stat {
        padding: 17px;
    }

    .sub-card {
        padding: 21px 15px;
    }

    .sub-filters {
        align-items: stretch;
        flex-direction: column;
    }

    .sub-filter-field {
        min-width: 0;
    }

    .sub-filter-button,
    .sub-clear-button {
        width: 100%;
    }
}
</style>

<div class="sub-page">

    <!-- HERO -->

    <section class="sub-hero">
        <div>
            <p class="sub-eyebrow">♡ YOUR RECURRING SERVICES</p>
            <h1>My Subscriptions</h1>
            <p class="sub-hero-description">
                All your favourite services, organised in one peaceful place.
            </p>
        </div>

        <a href="add_subscription.php" class="sub-add-button">
            + Add subscription
        </a>
    </section>

    <?php
    $activeCount = 0;
    $pausedCount = 0;
    $monthlyTotal = 0;

    foreach ($subscriptions as $s) {
        if ($s['status'] === 'Active') {
            $activeCount++;

            $monthlyTotal += $s['billing_cycle'] === 'Yearly'
                ? (float)$s['amount'] / 12
                : (float)$s['amount'];
        } else {
            $pausedCount++;
        }
    }
    ?>

    <!-- SUMMARY CARDS -->

    <section class="sub-summary">

        <div class="sub-stat">
            <div class="sub-stat-icon">🌷</div>
            <div class="sub-stat-label">Active subscriptions</div>
            <div class="sub-stat-value"><?= $activeCount ?></div>
        </div>

        <div class="sub-stat">
            <div class="sub-stat-icon">🌿</div>
            <div class="sub-stat-label">Paused subscriptions</div>
            <div class="sub-stat-value"><?= $pausedCount ?></div>
        </div>

        <div class="sub-stat">
            <div class="sub-stat-icon">♡</div>
            <div class="sub-stat-label">Estimated monthly cost</div>
            <div class="sub-stat-value"><?= money($monthlyTotal) ?></div>
        </div>

    </section>

    <!-- SUBSCRIPTION LIST -->

    <section class="sub-card">

        <div class="sub-card-heading">
            <div class="sub-card-icon">📋</div>
            <div>
                <h2>Subscription Overview</h2>
                <p>Manage your services and keep track of renewals.</p>
            </div>
        </div>

        <div class="sub-demo">
            <span class="sub-demo-icon">🌿</span>
            <div>
                <strong>Demo Payment Mode</strong>
                <p>
                    Pay Now opens a simulated checkout.
                    No real money is deducted. Successful demo payments
                    are saved in your payment history.
                </p>
            </div>
        </div>

        <!-- FILTERS -->

        <form method="get" class="sub-filters">

            <div class="sub-filter-field">
                <label for="sub-status">Subscription status</label>
                <select name="status" id="sub-status">
                    <option value="">All statuses</option>
                    <option value="Active" <?= $status === 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Paused" <?= $status === 'Paused' ? 'selected' : '' ?>>Paused</option>
                </select>
            </div>

            <div class="sub-filter-field">
                <label for="sub-cycle">Billing cycle</label>
                <select name="cycle" id="sub-cycle">
                    <option value="">All cycles</option>
                    <option value="Monthly" <?= $cycle === 'Monthly' ? 'selected' : '' ?>>Monthly</option>
                    <option value="Yearly" <?= $cycle === 'Yearly' ? 'selected' : '' ?>>Yearly</option>
                </select>
            </div>

            <button type="submit" class="sub-filter-button">
                Apply filters
            </button>

            <a href="subscriptions.php" class="sub-clear-button">
                Clear filters
            </a>

        </form>

        <?php if (!$subscriptions): ?>

            <div class="sub-empty">
                <div class="sub-empty-icon">🌸</div>
                <h2>No subscriptions found</h2>
                <p>
                    There are no subscriptions matching your filters.
                    Add a service to start organising your recurring expenses.
                </p>
                <a href="add_subscription.php" class="sub-add-button">
                    + Add your first subscription
                </a>
            </div>

        <?php else: ?>

            <!-- SEARCH -->

            <div class="sub-search">
                <label for="sub-quick-search">Quick search</label>
                <input
                    type="search"
                    id="sub-quick-search"
                    data-table-search="#subscriptions-table"
                    placeholder="Search your subscriptions..."
                >
            </div>

            <!-- TABLE -->

            <div class="sub-table-wrap">

                <table class="sub-table searchable-table" id="subscriptions-table">

                    <thead>
                        <tr>
                            <th>Service</th>
                            <th>Category</th>
                            <th>Amount</th>
                            <th>Cycle</th>
                            <th>Next renewal</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($subscriptions as $s): ?>

                            <tr>

                                <td>
                                    <span class="sub-service">
                                        <?= e($s['name']) ?>
                                    </span>
                                </td>

                                <td><?= e($s['category']) ?></td>

                                <td>
                                    <span class="sub-amount">
                                        <?= money($s['amount']) ?>
                                    </span>
                                </td>

                                <td><?= e($s['billing_cycle']) ?></td>

                                <td><?= e($s['next_renewal_date']) ?></td>

                                <td><?= e($s['payment_method']) ?></td>

                                <td>
                                    <span class="sub-badge <?= $s['status'] === 'Active' ? 'sub-active' : 'sub-paused' ?>">
                                        <?= e($s['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="sub-actions">

                                        <?php if ($s['status'] === 'Active'): ?>

                                            <a
                                                href="pay_now.php?id=<?= (int)$s['id'] ?>"
                                                class="sub-action sub-pay"
                                            >
                                                Pay Now
                                            </a>

                                        <?php endif; ?>

                                        <a
                                            href="edit_subscription.php?id=<?= (int)$s['id'] ?>"
                                            class="sub-action sub-edit"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="post"
                                            action="delete_subscription.php"
                                            data-confirm="Delete this subscription? Its payment history will also be removed."
                                        >
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e(csrf_token()) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int)$s['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="sub-action sub-delete"
                                            >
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

    </section>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
