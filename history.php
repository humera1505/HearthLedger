
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$userId = (int) $_SESSION['user_id'];

$type = $_GET['type'] ?? '';
$month = $_GET['month'] ?? '';
$method = $_GET['method'] ?? '';
$search = trim($_GET['q'] ?? '');

$sql = 'SELECT * FROM payment_history WHERE user_id = ?';
$params = [$userId];

if (in_array($type, ['Subscription', 'Utility bill'], true)) {
    $sql .= ' AND payment_type = ?';
    $params[] = $type;
}

if ($month !== '' && preg_match('/^\d{4}-\d{2}$/', $month)) {
    $sql .= " AND DATE_FORMAT(payment_date, '%Y-%m') = ?";
    $params[] = $month;
}

if ($method !== '') {
    $sql .= ' AND payment_method = ?';
    $params[] = $method;
}

if ($search !== '') {
    $sql .= ' AND (item_name LIKE ? OR category LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

$sql .= ' ORDER BY payment_date DESC, id DESC';

$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$pageTitle = 'Payment History';
require __DIR__ . '/includes/header.php';
?>

<style>
.history-page {
    max-width: 1150px;
    margin: 0 auto;
    color: #55413b;
}

.history-hero {
    background: linear-gradient(120deg, #f7dce3, #fff0f3 65%, #e8eee3);
    border-radius: 25px;
    padding: 30px 35px;
    margin-bottom: 25px;
}

.history-hero .eyebrow {
    color: #927f77;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
    margin: 0 0 9px;
}

.history-hero h1 {
    color: #573c36;
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 32px;
    margin: 0 0 8px;
}

.history-hero p:last-child {
    color: #80645c;
    margin: 0;
    font-size: 14px;
    line-height: 1.6;
}

.history-panel {
    background: #fff;
    border: 1px solid #f0e4df;
    border-radius: 24px;
    padding: 28px;
    box-shadow: 0 12px 35px rgba(87,60,54,.07);
}

.history-panel-heading {
    margin-bottom: 22px;
}

.history-panel-heading h2 {
    font-family: 'Playfair Display', Georgia, serif;
    color: #573c36;
    font-size: 22px;
    margin: 0 0 7px;
}

.history-panel-heading p {
    color: #927f77;
    font-size: 13px;
    margin: 0;
}

.history-filters {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    align-items: end;
    padding: 20px;
    background: #fffaf7;
    border: 1px solid #f0e4df;
    border-radius: 18px;
    margin-bottom: 25px;
}

.history-filters label {
    display: flex;
    flex-direction: column;
    gap: 8px;
    color: #573c36;
    font-size: 12px;
    font-weight: 700;
}

.history-filters input,
.history-filters select {
    width: 100%;
    box-sizing: border-box;
    min-width: 0;
    padding: 12px 13px;
    border: 1px solid #eadbd5;
    border-radius: 12px;
    background: #fff;
    color: #55413b;
    font: inherit;
    font-size: 13px;
    outline: none;
}

.history-filters input:focus,
.history-filters select:focus,
.history-quick-search input:focus {
    border-color: #d98da2;
    box-shadow: 0 0 0 3px rgba(217,141,162,.13);
}

.history-filter-actions {
    display: flex;
    gap: 10px;
    align-items: center;
    grid-column: 1 / -1;
    flex-wrap: wrap;
}

.history-filter-button {
    background: #573c36;
    color: white;
    border: none;
    border-radius: 30px;
    padding: 12px 22px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

.history-filter-button:hover {
    background: #80645c;
    transform: translateY(-2px);
}

.history-clear {
    text-decoration: none;
    color: #80645c;
    font-size: 13px;
    font-weight: 700;
    padding: 10px;
}

.history-clear:hover {
    color: #d98da2;
}

.history-quick-search {
    max-width: 350px;
    margin: 0 0 20px auto;
}

.history-quick-search label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #573c36;
    margin-bottom: 8px;
}

.history-quick-search input {
    width: 100%;
    box-sizing: border-box;
    padding: 12px 15px;
    border: 1px solid #eadbd5;
    border-radius: 13px;
    background: #fffaf7;
    color: #55413b;
    outline: none;
    font-size: 13px;
}

.history-table-wrap {
    overflow-x: auto;
    border: 1px solid #f0e4df;
    border-radius: 17px;
}

.history-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 720px;
}

.history-table thead {
    background: #fff0f3;
}

.history-table th {
    padding: 16px 17px;
    color: #80645c;
    font-size: 11px;
    font-weight: 800;
    text-align: left;
    text-transform: uppercase;
    letter-spacing: .6px;
    white-space: nowrap;
}

.history-table td {
    padding: 16px 17px;
    border-top: 1px solid #f4ece8;
    color: #55413b;
    font-size: 13px;
}

.history-table tbody tr {
    transition: .2s;
}

.history-table tbody tr:hover {
    background: #fffaf7;
}

.history-table td strong {
    color: #573c36;
    font-weight: 700;
}

.history-type {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 30px;
    background: #e8eee3;
    color: #61765b;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.history-amount {
    font-weight: 800;
    color: #573c36;
    white-space: nowrap;
}

.history-empty {
    text-align: center;
    padding: 45px 20px;
    background: #fffaf7;
    border: 1px dashed #eadbd5;
    border-radius: 17px;
}

.history-empty .empty-icon {
    font-size: 30px;
    margin-bottom: 10px;
}

.history-empty h3 {
    color: #573c36;
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 20px;
    margin: 0 0 8px;
}

.history-empty p {
    color: #927f77;
    font-size: 13px;
    margin: 0;
}

.history-footer-note {
    margin-top: 22px;
    padding: 15px 17px;
    border-radius: 15px;
    background: #f1f4eb;
    color: #61765b;
    font-size: 12px;
    line-height: 1.7;
}

@media (max-width: 850px) {
    .history-filters {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .history-hero {
        padding: 24px;
    }

    .history-hero h1 {
        font-size: 27px;
    }

    .history-panel {
        padding: 19px 15px;
    }

    .history-filters {
        grid-template-columns: 1fr;
        padding: 15px;
    }

    .history-filter-actions {
        grid-column: auto;
    }

    .history-quick-search {
        max-width: 100%;
    }
}
</style>

<div class="history-page">

    <section class="history-hero">
        <p class="eyebrow">HEARTHLEDGER · YOUR FINANCIAL RECORD</p>
        <h1>Payment History ♡</h1>
        <p>
            Every payment, neatly recorded in one place.
            Keep track of your subscriptions and utility expenses.
        </p>
    </section>

    <section class="history-panel">

        <div class="history-panel-heading">
            <h2>♡ Your payment records</h2>
            <p>Browse, search and filter your completed payments.</p>
        </div>

        <form method="get" class="history-filters">

            <label>
                Search
                <input
                    type="search"
                    name="q"
                    value="<?= e($search) ?>"
                    placeholder="Search item or category"
                >
            </label>

            <label>
                Payment Type
                <select name="type">
                    <option value="">All types</option>

                    <?php foreach (['Subscription', 'Utility bill'] as $x): ?>
                        <option
                            value="<?= e($x) ?>"
                            <?= $type === $x ? 'selected' : '' ?>
                        >
                            <?= e($x) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Month
                <input
                    type="month"
                    name="month"
                    value="<?= e($month) ?>"
                >
            </label>

            <label>
                Payment Method
                <select name="method">
                    <option value="">All methods</option>

                    <?php foreach (
                        ['UPI', 'Credit Card', 'Debit Card', 'Net Banking', 'Cash', 'Other']
                        as $x
                    ): ?>
                        <option
                            value="<?= e($x) ?>"
                            <?= $method === $x ? 'selected' : '' ?>
                        >
                            <?= e($x) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <div class="history-filter-actions">
                <button type="submit" class="history-filter-button">
                    Apply Filters ♡
                </button>

                <a href="history.php" class="history-clear">
                    Clear Filters
                </a>
            </div>

        </form>

        <?php if (!$rows): ?>

            <div class="history-empty">
                <div class="empty-icon">♡</div>
                <h3>No payment records found</h3>
                <p>
                    No payments match your filters right now.
                    Try changing your search or clearing the filters.
                </p>
            </div>

        <?php else: ?>

            <div class="history-quick-search">
                <label for="historyQuickSearch">Quick Search</label>
                <input
                    type="search"
                    id="historyQuickSearch"
                    data-table-search="#history-table"
                    placeholder="Search payment records..."
                >
            </div>

            <div class="history-table-wrap">
                <table
                    id="history-table"
                    class="history-table data-table searchable-table"
                >
                    <thead>
                        <tr>
                            <th>Payment Date</th>
                            <th>Item</th>
                            <th>Type</th>
                            <th>Category</th>
                            <th>Amount</th>
                            <th>Method</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td data-label="Payment Date">
                                    <?= e($r['payment_date']) ?>
                                </td>

                                <td data-label="Item">
                                    <strong>
                                        <?= e($r['item_name']) ?>
                                    </strong>
                                </td>

                                <td data-label="Type">
                                    <span class="history-type">
                                        <?= e($r['payment_type']) ?>
                                    </span>
                                </td>

                                <td data-label="Category">
                                    <?= e($r['category']) ?>
                                </td>

                                <td data-label="Amount">
                                    <span class="history-amount">
                                        <?= money($r['amount']) ?>
                                    </span>
                                </td>

                                <td data-label="Method">
                                    <?= e($r['payment_method']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>

        <?php endif; ?>

        <div class="history-footer-note">
            ♡ <strong>HearthLedger tip:</strong>
            Regularly review your payment history to understand
            where your money goes and keep your monthly budget organised.
        </div>

    </section>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
