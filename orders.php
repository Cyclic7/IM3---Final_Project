<?php
// orders.php — Full CRUD for orders + order_items; uses DB transactions on create
require_once 'config.php';

// ── Helper ────────────────────────────────────────────────────────────────────

// Returns a safe string for HTML output
function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// ── READ ──────────────────────────────────────────────────────────────────────

// Fetches all orders joined with buyer username, newest first
function get_all_orders(PDO $pdo): array {
    try {
        $stmt = $pdo->prepare(
            'SELECT o.*, u.username AS buyer_name
               FROM orders o
               JOIN users u ON o.user_id = u.user_id
           ORDER BY o.created_at DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

// Fetches a single order by primary key, including buyer name
function get_order_by_id(PDO $pdo, int $order_id): array|false {
    try {
        $stmt = $pdo->prepare(
            'SELECT o.*, u.username AS buyer_name
               FROM orders o
               JOIN users u ON o.user_id = u.user_id
              WHERE o.order_id = :order_id'
        );
        $stmt->execute([':order_id' => $order_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return false;
    }
}

// Fetches all line items for a given order, joined with product names
function get_order_items(PDO $pdo, int $order_id): array {
    try {
        $stmt = $pdo->prepare(
            'SELECT oi.*, p.name AS product_name
               FROM order_items oi
               JOIN products p ON oi.product_id = p.product_id
              WHERE oi.order_id = :order_id'
        );
        $stmt->execute([':order_id' => $order_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

// Returns all users for the buyer dropdown
function get_all_users(PDO $pdo): array {
    try {
        $stmt = $pdo->prepare('SELECT user_id, username FROM users ORDER BY username');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

// Returns all products for the item picker
function get_all_products(PDO $pdo): array {
    try {
        $stmt = $pdo->prepare('SELECT product_id, name, price, stock FROM products WHERE stock > 0 ORDER BY name');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

// ── CREATE ────────────────────────────────────────────────────────────────────

// Creates an order + its items inside a single transaction; returns true or error string
function create_order(PDO $pdo, int $user_id, array $items): string|true {
    // $items = [ ['product_id' => int, 'quantity' => int, 'unit_price' => float], ... ]
    if (empty($items)) {
        return 'An order must contain at least one item.';
    }

    $total = 0.0;
    foreach ($items as $item) {
        $total += $item['unit_price'] * $item['quantity'];
    }

    try {
        $pdo->beginTransaction();

        // Insert parent order row
        $stmt = $pdo->prepare(
            'INSERT INTO orders (user_id, total_amount, status) VALUES (:user_id, :total, :status)'
        );
        $stmt->execute([':user_id' => $user_id, ':total' => $total, ':status' => 'pending']);
        $order_id = (int) $pdo->lastInsertId();

        // Insert each line item
        $item_stmt = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, quantity, unit_price)
             VALUES (:order_id, :product_id, :quantity, :unit_price)'
        );
        foreach ($items as $item) {
            $item_stmt->execute([
                ':order_id'   => $order_id,
                ':product_id' => $item['product_id'],
                ':quantity'   => $item['quantity'],
                ':unit_price' => $item['unit_price'],
            ]);
        }

        $pdo->commit();
        return true;
    } catch (PDOException $e) {
        $pdo->rollBack();
        return $e->getMessage();
    }
}

// ── UPDATE ────────────────────────────────────────────────────────────────────

// Updates only the status field of an order
function update_order(PDO $pdo, int $order_id, string $status): string|true {
    $allowed = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
    if (!in_array($status, $allowed, true)) {
        return 'Invalid status value.';
    }
    try {
        $stmt = $pdo->prepare('UPDATE orders SET status = :status WHERE order_id = :order_id');
        $stmt->execute([':status' => $status, ':order_id' => $order_id]);
        return true;
    } catch (PDOException $e) {
        return $e->getMessage();
    }
}

// ── DELETE ────────────────────────────────────────────────────────────────────

// Removes an order and its items (cascade)
function delete_order(PDO $pdo, int $order_id): string|true {
    try {
        $stmt = $pdo->prepare('DELETE FROM orders WHERE order_id = :order_id');
        $stmt->execute([':order_id' => $order_id]);
        return true;
    } catch (PDOException $e) {
        return $e->getMessage();
    }
}

// ── Request handling ─────────────────────────────────────────────────────────

$message      = '';
$message_type = '';
$view_order   = null;
$view_items   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $user_id     = (int) ($_POST['user_id'] ?? 0);
        $product_ids = $_POST['product_id'] ?? [];
        $quantities  = $_POST['quantity']   ?? [];

        if ($user_id === 0 || empty($product_ids)) {
            $message      = 'Please select a buyer and at least one product.';
            $message_type = 'error';
        } else {
            // Build items array — fetch current prices from DB
            $items = [];
            foreach ($product_ids as $idx => $pid) {
                $pid = (int) $pid;
                $qty = max(1, (int) ($quantities[$idx] ?? 1));
                if ($pid === 0) continue;

                $ps = $pdo->prepare('SELECT price FROM products WHERE product_id = :pid');
                $ps->execute([':pid' => $pid]);
                $row = $ps->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $items[] = [
                        'product_id' => $pid,
                        'quantity'   => $qty,
                        'unit_price' => (float) $row['price'],
                    ];
                }
            }

            $result = create_order($pdo, $user_id, $items);
            if ($result === true) {
                $message      = 'Order created successfully.';
                $message_type = 'success';
            } else {
                $message      = $result;
                $message_type = 'error';
            }
        }
    }

    if ($action === 'update_status') {
        $order_id = (int)  ($_POST['order_id'] ?? 0);
        $status   = trim($_POST['status']   ?? '');
        $result   = update_order($pdo, $order_id, $status);
        if ($result === true) {
            $message      = 'Order status updated.';
            $message_type = 'success';
        } else {
            $message      = $result;
            $message_type = 'error';
        }
    }

    if ($action === 'delete') {
        $order_id = (int) ($_POST['order_id'] ?? 0);
        $result   = delete_order($pdo, $order_id);
        if ($result === true) {
            $message      = 'Order deleted.';
            $message_type = 'success';
        } else {
            $message      = $result;
            $message_type = 'error';
        }
    }
}

if (isset($_GET['view'])) {
    $view_order = get_order_by_id($pdo, (int) $_GET['view']);
    if ($view_order) {
        $view_items = get_order_items($pdo, (int) $view_order['order_id']);
    }
}

$orders      = get_all_orders($pdo);
$all_users   = get_all_users($pdo);
$all_products = get_all_products($pdo);

$status_options = ['pending','processing','shipped','delivered','cancelled'];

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
    <title>Orders — Marketplace</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar">
    <a class="nav-brand" href="index.php">🛒 MarketHub</a>
    <div class="nav-links">
        <a href="index.php">Dashboard</a>
        <a href="users.php">Users</a>
        <a href="products.php">Products</a>
        <a href="orders.php" class="active">Orders</a>
    </div>
</nav>

<main class="container">
    <h1 class="page-title">Order Management</h1>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= $message_type ?>"><?= h($message) ?></div>
    <?php endif; ?>

    <!-- ── View Order Detail ── -->
    <?php if ($view_order): ?>
    <section class="card highlight-card">
        <div class="card-header-row">
            <h2>Order #<?= (int) $view_order['order_id'] ?> Detail</h2>
            <a href="orders.php" class="btn btn-secondary btn-sm">✕ Close</a>
        </div>
        <dl class="detail-list">
            <dt>Buyer</dt>  <dd><?= h($view_order['buyer_name']) ?></dd>
            <dt>Status</dt> <dd><span class="badge <?= $status_colors[$view_order['status']] ?? '' ?>"><?= h($view_order['status']) ?></span></dd>
            <dt>Total</dt>  <dd class="currency">$<?= number_format((float) $view_order['total_amount'], 2) ?></dd>
            <dt>Placed</dt> <dd><?= h(date('d M Y H:i', strtotime($view_order['created_at']))) ?></dd>
        </dl>
        <h3>Line Items</h3>
        <div class="table-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>Product</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr>
            </thead>
            <tbody>
            <?php foreach ($view_items as $i => $item): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= h($item['product_name']) ?></td>
                    <td><?= (int) $item['quantity'] ?></td>
                    <td class="currency">$<?= number_format((float) $item['unit_price'], 2) ?></td>
                    <td class="currency">$<?= number_format($item['unit_price'] * $item['quantity'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </section>
    <?php endif; ?>

    <!-- ── Create Order Form ── -->
    <section class="card">
        <h2>Create New Order</h2>
        <form method="post" action="orders.php" id="order-form">
            <input type="hidden" name="action" value="create">
            <div class="form-row">
                <div class="form-group">
                    <label for="user_id">Buyer</label>
                    <select id="user_id" name="user_id" required>
                        <option value="">— select buyer —</option>
                        <?php foreach ($all_users as $u): ?>
                            <option value="<?= (int) $u['user_id'] ?>"><?= h($u['username']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <h3 style="margin-top:1rem">Order Items</h3>
            <div id="items-container">
                <div class="item-row form-row">
                    <div class="form-group">
                        <label>Product</label>
                        <select name="product_id[]" required>
                            <option value="">— select product —</option>
                            <?php foreach ($all_products as $p): ?>
                                <option value="<?= (int) $p['product_id'] ?>">
                                    <?= h($p['name']) ?> — $<?= number_format((float) $p['price'], 2) ?> (<?= (int) $p['stock'] ?> left)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group form-group-sm">
                        <label>Qty</label>
                        <input type="number" name="quantity[]" min="1" value="1" required>
                    </div>
                    <div class="form-group form-group-xs" style="align-self:flex-end">
                        <button type="button" class="btn btn-delete btn-sm remove-item-btn">✕</button>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="button" id="add-item-btn" class="btn btn-secondary">＋ Add Item</button>
                <button type="submit" class="btn btn-primary">🛒 Place Order</button>
            </div>
        </form>
    </section>

    <!-- ── Orders Table ── -->
    <section class="card">
        <h2>All Orders (<?= count($orders) ?>)</h2>
        <?php if (empty($orders)): ?>
            <p class="empty-state">No orders found.</p>
        <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Buyer</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Placed</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><?= (int) $o['order_id'] ?></td>
                    <td><?= h($o['buyer_name']) ?></td>
                    <td class="currency">$<?= number_format((float) $o['total_amount'], 2) ?></td>
                    <td>
                        <!-- Inline status update -->
                        <form method="post" action="orders.php" class="inline-status-form">
                            <input type="hidden" name="action"   value="update_status">
                            <input type="hidden" name="order_id" value="<?= (int) $o['order_id'] ?>">
                            <select name="status" onchange="this.form.submit()"
                                    class="status-select status-<?= h($o['status']) ?>">
                                <?php foreach ($status_options as $s): ?>
                                    <option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>>
                                        <?= ucfirst($s) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <td><?= h(date('d M Y', strtotime($o['created_at']))) ?></td>
                    <td class="action-cell">
                        <a href="orders.php?view=<?= (int) $o['order_id'] ?>" class="btn btn-view">🔍 View</a>
                        <form method="post" action="orders.php" style="display:inline"
                              onsubmit="return confirm('Delete order #<?= (int) $o['order_id'] ?>?')">
                            <input type="hidden" name="action"   value="delete">
                            <input type="hidden" name="order_id" value="<?= (int) $o['order_id'] ?>">
                            <button type="submit" class="btn btn-delete">🗑 Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </section>
</main>

<script>
// Dynamically add / remove order item rows
const container = document.getElementById('items-container');
const addBtn    = document.getElementById('add-item-btn');

// Clone the first item row as a template for new rows
addBtn.addEventListener('click', () => {
    const first_row = container.querySelector('.item-row');
    const new_row   = first_row.cloneNode(true);
    // Reset cloned inputs
    new_row.querySelectorAll('select, input').forEach(el => {
        if (el.tagName === 'SELECT') el.selectedIndex = 0;
        if (el.tagName === 'INPUT')  el.value = el.defaultValue;
    });
    container.appendChild(new_row);
    bind_remove_buttons();
});

function bind_remove_buttons() {
    document.querySelectorAll('.remove-item-btn').forEach(btn => {
        btn.onclick = () => {
            const rows = container.querySelectorAll('.item-row');
            if (rows.length > 1) btn.closest('.item-row').remove();
        };
    });
}
bind_remove_buttons();
</script>
</body>
</html>