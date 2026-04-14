<?php
// index.php — Dashboard hub with summary stats and quick navigation
require_once 'config.php';

// ── Helper ────────────────────────────────────────────────────────────────────

// Returns a safe string for HTML output
function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// ── Summary stats ─────────────────────────────────────────────────────────────

// Counts rows in any given table
function count_table(PDO $pdo, string $table): int {
    try {
        // Table name is hard-coded from internal calls only — never user input
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `{$table}`");
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

// Returns the sum of total_amount for all non-cancelled orders
function get_total_revenue(PDO $pdo): float {
    try {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'cancelled'"
        );
        $stmt->execute();
        return (float) $stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0.0;
    }
}

// Returns the 5 most recent orders with buyer name
function get_recent_orders(PDO $pdo, int $limit = 5): array {
    try {
        $stmt = $pdo->prepare(
            'SELECT o.order_id, o.total_amount, o.status, o.created_at, u.username AS buyer_name
               FROM orders o
               JOIN users u ON o.user_id = u.user_id
           ORDER BY o.created_at DESC
              LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

// Returns the 5 most recently listed products
function get_recent_products(PDO $pdo, int $limit = 5): array {
    try {
        $stmt = $pdo->prepare(
            'SELECT p.product_id, p.name, p.price, p.stock, u.username AS seller_name
               FROM products p
               JOIN users u ON p.user_id = u.user_id
           ORDER BY p.created_at DESC
              LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

// ── Data for page ─────────────────────────────────────────────────────────────
$total_users    = count_table($pdo, 'users');
$total_products = count_table($pdo, 'products');
$total_orders   = count_table($pdo, 'orders');
$total_revenue  = get_total_revenue($pdo);
$recent_orders  = get_recent_orders($pdo);
$recent_products = get_recent_products($pdo);

$status_colors = [
    'pending'    => 'badge-warning',
    'processing' => 'badge-info',
    'shipped'    => 'badge-primary',
    'delivered'  => 'badge-success',
    'cancelled'  => 'badge-danger',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — MarketHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar">
    <a class="nav-brand" href="index.php">🛒 MarketHub</a>
    <div class="nav-links">
        <a href="index.php" class="active">Dashboard</a>
        <a href="users.php">Users</a>
        <a href="products.php">Products</a>
        <a href="orders.php">Orders</a>
    </div>
</nav>

<main class="container">
    <div class="hero">
        <h1>Welcome to <span class="accent">MarketHub</span></h1>
        <p>Your online marketplace management dashboard. Monitor activity and manage all records below.</p>
    </div>

    <!-- ── Stat Cards ── -->
    <div class="stats-grid">
        <a href="users.php" class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-value"><?= $total_users ?></div>
            <div class="stat-label">Registered Users</div>
        </a>
        <a href="products.php" class="stat-card">
            <div class="stat-icon">📦</div>
            <div class="stat-value"><?= $total_products ?></div>
            <div class="stat-label">Product Listings</div>
        </a>
        <a href="orders.php" class="stat-card">
            <div class="stat-icon">🛒</div>
            <div class="stat-value"><?= $total_orders ?></div>
            <div class="stat-label">Total Orders</div>
        </a>
        <div class="stat-card stat-card--revenue">
            <div class="stat-icon">💰</div>
            <div class="stat-value">$<?= number_format($total_revenue, 2) ?></div>
            <div class="stat-label">Revenue (excl. cancelled)</div>
        </div>
    </div>

    <!-- ── Quick Links ── -->
    <div class="quick-links">
        <a href="users.php" class="quick-link-btn">➕ Add User</a>
        <a href="products.php" class="quick-link-btn">➕ Add Product</a>
        <a href="orders.php" class="quick-link-btn">🛒 Create Order</a>
    </div>

    <!-- ── Recent Activity ── -->
    <div class="two-col-grid">

        <section class="card">
            <h2>Recent Orders</h2>
            <?php if (empty($recent_orders)): ?>
                <p class="empty-state">No orders yet.</p>
            <?php else: ?>
            <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>Buyer</th><th>Total</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php foreach ($recent_orders as $o): ?>
                    <tr>
                        <td><a href="orders.php?view=<?= (int) $o['order_id'] ?>">#<?= (int) $o['order_id'] ?></a></td>
                        <td><?= h($o['buyer_name']) ?></td>
                        <td class="currency">$<?= number_format((float) $o['total_amount'], 2) ?></td>
                        <td><span class="badge <?= $status_colors[$o['status']] ?? '' ?>"><?= h($o['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <a href="orders.php" class="card-footer-link">View all orders →</a>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2>Recent Listings</h2>
            <?php if (empty($recent_products)): ?>
                <p class="empty-state">No products yet.</p>
            <?php else: ?>
            <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Product</th><th>Seller</th><th>Price</th><th>Stock</th></tr>
                </thead>
                <tbody>
                <?php foreach ($recent_products as $p): ?>
                    <tr>
                        <td><?= h($p['name']) ?></td>
                        <td><?= h($p['seller_name']) ?></td>
                        <td class="currency">$<?= number_format((float) $p['price'], 2) ?></td>
                        <td>
                            <span class="badge <?= (int) $p['stock'] > 0 ? 'badge-success' : 'badge-danger' ?>">
                                <?= (int) $p['stock'] ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <a href="products.php" class="card-footer-link">View all products →</a>
            <?php endif; ?>
        </section>

    </div>
</main>

<footer class="site-footer">
    <p>MarketHub &copy; <?= date('Y') ?> — Built with PHP &amp; MySQL</p>
</footer>
</body>
</html>