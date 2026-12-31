
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$userId = (int)$_SESSION['user_id'];

/* INITIALIZE DASHBOARD VARIABLES */
$categories = [];
$categoryRows = [];
$upcoming = [];
$overdue = [];
$overdueTotal = 0;
$upcomingCount = 0;

$today = date('Y-m-d');
$monthStart = date('Y-m-01');
$monthEnd = date('Y-m-t');
$sevenDays = date('Y-m-d', strtotime('+7 days'));

$displayName = trim((string)($_SESSION['full_name'] ?? '')) !== ''
    ? $_SESSION['full_name']
    : ($_SESSION['username'] ?? 'there');

/* MONTHLY SUBSCRIPTION EXPENSES */

$stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(CASE WHEN billing_cycle = 'Monthly' THEN amount ELSE 0 END), 0) AS monthly_total,
        COALESCE(SUM(CASE WHEN billing_cycle = 'Yearly' THEN amount ELSE 0 END), 0) AS yearly_total
    FROM subscriptions
    WHERE user_id = ?
    AND status = 'Active'
");
$stmt->execute([$userId]);

$subs = $stmt->fetch() ?: ['monthly_total' => 0, 'yearly_total' => 0];

$monthlySubs = (float)$subs['monthly_total'];
$yearlySubs = (float)$subs['yearly_total'] / 12;

/* MONTHLY UTILITY EXPENSES */

$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM utility_bills
    WHERE user_id = ?
    AND billing_month BETWEEN ? AND ?
");
$stmt->execute([$userId, $monthStart, $monthEnd]);

$monthlyUtilities = (float)$stmt->fetchColumn();

$totalMonthly = $monthlySubs + $yearlySubs + $monthlyUtilities;

/* UPCOMING BILLS */

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM utility_bills
    WHERE user_id = ?
    AND status <> 'Paid'
    AND due_date BETWEEN ? AND ?
");
$stmt->execute([$userId, $today, $sevenDays]);

$upcomingCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT bill_type, provider_name, amount, due_date
    FROM utility_bills
    WHERE user_id = ?
    AND status <> 'Paid'
    AND due_date BETWEEN ? AND ?
    ORDER BY due_date ASC
    LIMIT 5
");
$stmt->execute([$userId, $today, $sevenDays]);

$upcoming = $stmt->fetchAll();

/* OVERDUE BILLS */

$stmt = $pdo->prepare("
    SELECT bill_type, provider_name, amount, due_date
    FROM utility_bills
    WHERE user_id = ?
    AND status <> 'Paid'
    AND due_date < ?
    ORDER BY due_date ASC
");
$stmt->execute([$userId, $today]);

$overdue = $stmt->fetchAll();

$overdueTotal = array_sum(array_column($overdue, 'amount'));

/* SPENDING BY CATEGORY */

$stmt = $pdo->prepare("
    SELECT category, SUM(monthly_amount) AS total
    FROM (
        SELECT
            category,
            CASE billing_cycle
                WHEN 'Yearly' THEN amount / 12
                ELSE amount
            END AS monthly_amount
        FROM subscriptions
        WHERE user_id = ?
        AND status = 'Active'
    ) s
    GROUP BY category
");

$stmt->execute([$userId]);
$subscriptionCategoryRows = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT bill_type AS category, SUM(amount) AS total
    FROM utility_bills
    WHERE user_id = ?
    AND billing_month BETWEEN ? AND ?
    GROUP BY bill_type
");

$stmt->execute([$userId, $monthStart, $monthEnd]);

$utilityCategoryRows = $stmt->fetchAll();

$categoryRows = array_merge(
    $subscriptionCategoryRows,
    $utilityCategoryRows
);

foreach ($categoryRows as $row) {
    $key = $row['category'];

    $categories[$key] = ($categories[$key] ?? 0)
        + (float)$row['total'];
}

arsort($categories);

$max = !empty($categories) ? max($categories) : 0;

$pageTitle = 'Dashboard';

require __DIR__ . '/includes/header.php';
?>

<style>
.dashboard-page {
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

.dashboard-page *,
.dashboard-page *::before,
.dashboard-page *::after {
    box-sizing: border-box;
}

.dashboard-page h1,
.dashboard-page h2,
.dashboard-page h3 {
    font-family: 'Playfair Display', serif;
    color: var(--dash-brown);
}

.dashboard-page a {
    text-decoration: none;
}

.dashboard-hero {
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

.dashboard-hero::after {
    content: "♡";
    position: absolute;
    right: 35%;
    top: 5px;
    font-size: 100px;
    color: rgba(217,141,162,.10);
    pointer-events: none;
}

.dashboard-eyebrow {
    color: var(--dash-pink-dark);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin: 0 0 10px;
}

.dashboard-hero h1 {
    font-size: clamp(27px, 4vw, 39px);
    line-height: 1.2;
    margin: 0 0 12px;
}

.dashboard-hero .hero-description {
    color: var(--dash-muted);
    font-size: 14px;
    line-height: 1.7;
    margin: 0;
}

.dashboard-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    position: relative;
    z-index: 1;
}

.dashboard-btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    padding: 12px 19px;
    border-radius: 50px;
    font-size: 13px;
    font-weight: 700;
    transition: .2s ease;
    border: 1px solid transparent;
}

.dashboard-btn:hover {
    transform: translateY(-2px);
}

.dashboard-btn-pink {
    background: var(--dash-pink);
    color: var(--dash-brown);
}

.dashboard-btn-brown {
    background: var(--dash-brown);
    color: white;
}

.dashboard-btn-green {
    background: var(--dash-sage-light);
    color: var(--dash-sage-dark);
    border-color: #dce6d5;
}

.dashboard-btn-outline {
    background: white;
    color: var(--dash-brown);
    border-color: var(--dash-border);
}

.dashboard-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.dashboard-stat {
    padding: 25px;
    background: white;
    border: 1px solid var(--dash-border);
    border-radius: 22px;
    box-shadow: var(--dash-shadow);
    min-width: 0;
}

.dashboard-stat.featured {
    background: var(--dash-pink-light);
    border-color: #f4dce3;
}

.dashboard-stat.green {
    background: var(--dash-sage-light);
    border-color: #dfe8d9;
}

.dashboard-stat.danger {
    background: #fff5f1;
    border-color: #f3dfd6;
}

.dashboard-stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 18px;
}

.dashboard-stat-label {
    font-size: 12px;
    font-weight: 700;
    color: var(--dash-brown-light);
}

.dashboard-stat-icon {
    width: 38px;
    height: 38px;
    display: grid;
    place-items: center;
    border-radius: 13px;
    background: rgba(255,255,255,.8);
    font-size: 18px;
}

.dashboard-stat strong {
    display: block;
    font-size: clamp(25px, 3vw, 34px);
    color: var(--dash-brown);
    font-weight: 800;
    overflow-wrap: anywhere;
}

.dashboard-stat small {
    display: block;
    margin-top: 9px;
    color: var(--dash-muted);
    font-size: 12px;
    line-height: 1.5;
}

.dashboard-panel {
    background: white;
    border: 1px solid var(--dash-border);
    border-radius: 22px;
    padding: 25px;
    box-shadow: var(--dash-shadow);
    margin-bottom: 22px;
    min-width: 0;
}

.dashboard-section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 22px;
}

.dashboard-section-heading .dashboard-eyebrow {
    margin-bottom: 5px;
}

.dashboard-section-heading h2 {
    font-size: 23px;
    margin: 0;
}

.dashboard-link {
    font-size: 12px;
    font-weight: 700;
    color: var(--dash-pink-dark);
    white-space: nowrap;
}

.dashboard-link:hover {
    color: var(--dash-brown);
}

.dashboard-columns {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 22px;
}

.dashboard-list {
    display: flex;
    flex-direction: column;
}

.dashboard-list-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #f4eeea;
}

.dashboard-list-row:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.dashboard-list-info {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}

.dashboard-list-icon {
    width: 40px;
    height: 40px;
    min-width: 40px;
    display: grid;
    place-items: center;
    background: var(--dash-pink-light);
    border-radius: 13px;
    font-size: 17px;
}

.dashboard-list-info strong {
    display: block;
    font-size: 13px;
    color: var(--dash-brown);
    overflow-wrap: anywhere;
}

.dashboard-list-info small {
    display: block;
    margin-top: 5px;
    font-size: 11px;
    color: var(--dash-muted);
}

.dashboard-list-amount {
    font-size: 13px;
    color: var(--dash-brown);
    white-space: nowrap;
}

.dashboard-breakdown {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.dashboard-breakdown-label {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 9px;
    font-size: 12px;
}

.dashboard-breakdown-label span {
    color: var(--dash-brown-light);
}

.dashboard-breakdown-label strong {
    color: var(--dash-brown);
}

.dashboard-meter {
    height: 9px;
    width: 100%;
    background: #f7f1ed;
    border-radius: 20px;
    overflow: hidden;
}

.dashboard-meter span {
    display: block;
    height: 100%;
    border-radius: 20px;
    background: linear-gradient(90deg, var(--dash-pink-dark), var(--dash-sage));
}

.dashboard-empty {
    padding: 28px 15px;
    text-align: center;
    background: var(--dash-cream);
    border-radius: 17px;
}

.dashboard-empty-icon {
    font-size: 30px;
    margin-bottom: 10px;
}

.dashboard-empty strong {
    display: block;
    color: var(--dash-brown);
    font-size: 14px;
}

.dashboard-empty p {
    color: var(--dash-muted);
    font-size: 12px;
    line-height: 1.7;
    margin: 8px auto 0;
    max-width: 300px;
}

.dashboard-overdue {
    background: #fff5f1;
    border-color: #f1ddd4;
}

.dashboard-overdue .dashboard-list-icon {
    background: #f9e4dc;
}

.dashboard-overdue .dashboard-section-heading h2 {
    color: #8c5145;
}

.dashboard-overdue-note {
    font-size: 13px;
    color: var(--dash-brown-light);
    line-height: 1.6;
    margin: -7px 0 12px;
}

.dashboard-quick-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

/* FLOATING AI ASSISTANT BUTTON */

.ai-help-float {
    position: fixed;
    right: 25px;
    bottom: 25px;
    z-index: 9999;
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 12px 19px;
    border-radius: 50px;
    background: #573c36;
    color: #fffaf4 !important;
    text-decoration: none !important;
    font-family: 'DM Sans', sans-serif;
    font-size: 12px;
    font-weight: 700;
    box-shadow: 0 8px 25px rgba(87,60,54,.22);
    border: 1px solid rgba(255,255,255,.2);
    transition: all .25s ease;
}

.ai-help-float:hover {
    background: #80645c;
    color: white !important;
    transform: translateY(-4px);
    box-shadow: 0 12px 28px rgba(87,60,54,.25);
}

.ai-help-icon {
    width: 34px;
    height: 34px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    background: #f7dce3;
    color: #573c36;
    font-size: 18px;
}

.ai-help-text {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.ai-help-text small {
    font-size: 10px;
    font-weight: 500;
    color: #e8d9d4;
}

@media (max-width: 800px) {
    .dashboard-hero {
        align-items: flex-start;
        flex-direction: column;
    }

    .dashboard-stats {
        grid-template-columns: 1fr 1fr;
    }

    .dashboard-columns {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 520px) {
    .dashboard-hero {
        padding: 24px 20px;
    }

    .dashboard-stats {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .dashboard-stat {
        padding: 20px;
    }

    .dashboard-panel {
        padding: 20px;
    }

    .dashboard-section-heading {
        align-items: flex-start;
    }

    .dashboard-hero h1 {
        font-size: 27px;
    }

    .dashboard-actions {
        width: 100%;
    }

    .dashboard-actions .dashboard-btn {
        flex: 1;
    }

    .ai-help-float {
        right: 15px;
        bottom: 15px;
        padding: 10px 14px;
    }

    .ai-help-icon {
        width: 31px;
        height: 31px;
    }
}
</style>

<div class="dashboard-page">

    <!-- WELCOME SECTION -->

    <section class="dashboard-hero">
        <div>
            <p class="dashboard-eyebrow">♡ YOUR FINANCIAL OVERVIEW</p>

            <h1>
                Good to see you,<br>
                <?= e($displayName) ?>!
            </h1>

            <p class="hero-description">
                Your money, your plans, and everything in one calm little place.
            </p>
        </div>

        <div class="dashboard-actions">
            <a class="dashboard-btn dashboard-btn-brown"
               href="add_subscription.php">
                + Add Subscription
            </a>

            <a class="dashboard-btn dashboard-btn-green"
               href="add_bill.php">
                + Add Utility Bill
            </a>
        </div>
    </section>

    <!-- SUMMARY CARDS -->

    <section class="dashboard-stats">

        <article class="dashboard-stat featured">
            <div class="dashboard-stat-top">
                <span class="dashboard-stat-label">Estimated Monthly Spending</span>
                <span class="dashboard-stat-icon">♡</span>
            </div>

            <strong><?= money($totalMonthly) ?></strong>

            <small>Subscriptions and utility bills combined.</small>
        </article>

        <article class="dashboard-stat green">
            <div class="dashboard-stat-top">
                <span class="dashboard-stat-label">Upcoming Bills</span>
                <span class="dashboard-stat-icon">🌿</span>
            </div>

            <strong><?= $upcomingCount ?></strong>

            <small>Unpaid bills due within the next 7 days.</small>
        </article>

        <article class="dashboard-stat danger">
            <div class="dashboard-stat-top">
                <span class="dashboard-stat-label">Overdue Bills</span>
                <span class="dashboard-stat-icon">♡</span>
            </div>

            <strong><?= count($overdue) ?></strong>

            <small>
                <?= $overdue
                    ? 'Total overdue: ' . money($overdueTotal)
                    : 'Everything is up to date!' ?>
            </small>
        </article>

    </section>

    <!-- OVERDUE BILLS -->

    <?php if ($overdue): ?>

        <section class="dashboard-panel dashboard-overdue">

            <div class="dashboard-section-heading">
                <div>
                    <p class="dashboard-eyebrow">NEEDS YOUR ATTENTION</p>
                    <h2>Let's take care of these bills.</h2>
                </div>

                <a href="bills.php" class="dashboard-link">View all →</a>
            </div>

            <p class="dashboard-overdue-note">
                You have <?= count($overdue) ?> unpaid overdue bill(s).
                Their combined amount is <?= money($overdueTotal) ?>.
            </p>

            <div class="dashboard-list">

                <?php foreach ($overdue as $bill): ?>

                    <div class="dashboard-list-row">

                        <div class="dashboard-list-info">
                            <span class="dashboard-list-icon">!</span>

                            <div>
                                <strong>
                                    <?= e($bill['bill_type']) ?>
                                    ·
                                    <?= e($bill['provider_name']) ?>
                                </strong>

                                <small>
                                    Due <?= e(date('d M Y', strtotime($bill['due_date']))) ?>
                                </small>
                            </div>
                        </div>

                        <strong class="dashboard-list-amount">
                            <?= money($bill['amount']) ?>
                        </strong>

                    </div>

                <?php endforeach; ?>

            </div>
        </section>

    <?php endif; ?>

    <!-- UPCOMING PAYMENTS AND CATEGORY BREAKDOWN -->

    <div class="dashboard-columns">

        <section class="dashboard-panel">

            <div class="dashboard-section-heading">
                <div>
                    <p class="dashboard-eyebrow">COMING UP</p>
                    <h2>Upcoming Payments</h2>
                </div>

                <a href="bills.php" class="dashboard-link">All bills →</a>
            </div>

            <?php if (!$upcoming): ?>

                <div class="dashboard-empty">
                    <div class="dashboard-empty-icon">🌿</div>
                    <strong>Nothing due just yet!</strong>

                    <p>
                        You have no unpaid utility bills due in the
                        next seven days. Enjoy the breathing room.
                    </p>
                </div>

            <?php else: ?>

                <div class="dashboard-list">

                    <?php foreach ($upcoming as $bill): ?>

                        <div class="dashboard-list-row">

                            <div class="dashboard-list-info">
                                <span class="dashboard-list-icon">♡</span>

                                <div>
                                    <strong>
                                        <?= e($bill['bill_type']) ?>
                                        ·
                                        <?= e($bill['provider_name']) ?>
                                    </strong>

                                    <small>
                                        Due <?= e(date('d M Y', strtotime($bill['due_date']))) ?>
                                    </small>
                                </div>
                            </div>

                            <strong class="dashboard-list-amount">
                                <?= money($bill['amount']) ?>
                            </strong>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

        <!-- CATEGORY BREAKDOWN -->

        <section class="dashboard-panel">

            <div class="dashboard-section-heading">
                <div>
                    <p class="dashboard-eyebrow">WHERE IT GOES</p>
                    <h2>Spending by Category</h2>
                </div>
            </div>

            <?php if (empty($categories)): ?>

                <div class="dashboard-empty">
                    <div class="dashboard-empty-icon">🌷</div>

                    <strong>Your spending overview will appear here.</strong>

                    <p>
                        Add a subscription or utility bill to see
                        your category breakdown.
                    </p>
                </div>

            <?php else: ?>

                <div class="dashboard-breakdown">

                    <?php foreach ($categories as $category => $amount): ?>

                        <div>
                            <div class="dashboard-breakdown-label">
                                <span><?= e($category) ?></span>
                                <strong><?= money($amount) ?></strong>
                            </div>

                            <div class="dashboard-meter">
                                <span style="width:<?= $max > 0
                                    ? (int)round($amount / $max * 100)
                                    : 0 ?>%"></span>
                            </div>
                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </div>

    <!-- QUICK ACTIONS -->

    <section class="dashboard-panel">

        <div class="dashboard-section-heading">
            <div>
                <p class="dashboard-eyebrow">A LITTLE SHORTCUT</p>
                <h2>What would you like to do?</h2>
            </div>
        </div>

        <div class="dashboard-quick-actions">

            <a href="subscriptions.php"
               class="dashboard-btn dashboard-btn-pink">
                View Subscriptions →
            </a>

            <a href="bills.php"
               class="dashboard-btn dashboard-btn-green">
                View Utility Bills →
            </a>

            <a href="history.php"
               class="dashboard-btn dashboard-btn-outline">
                Payment History →
            </a>

        </div>

    </section>

</div>

<!-- FLOATING AI ASSISTANT BUTTON -->

<a href="assistant.php" class="ai-help-float">
    <span class="ai-help-icon">✦</span>

    <span class="ai-help-text">
        <span>Need help?</span>
        <small>Ask our AI Assistant ♡</small>
    </span>
</a>

<?php require __DIR__ . '/includes/footer.php'; ?>
