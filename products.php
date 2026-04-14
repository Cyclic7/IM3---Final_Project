<?php
// products.php — Full CRUD interface for the products table
require_once 'config.php';

// ── Helper ────────────────────────────────────────────────────────────────────

// Returns a safe string for HTML output
function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// ── READ ──────────────────────────────────────────────────────────────────────

// Fetches all products joined with seller username, newest first
function get_all_products(PDO $pdo): array {
    try {
        $stmt = $pdo->prepare(
            'SELECT p.*, u.username AS seller_name
               FROM products p
               JOIN users u ON p.user_id = u.user_id
           ORDER BY p.created_at DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

// Fetches a single product by its primary key
function get_product_by_id(PDO $pdo, int $product_id): array|false {
    try {
        $stmt = $pdo->prepare(
            'SELECT p.*, u.username AS seller_name
               FROM products p
               JOIN users u ON p.user_id = u.user_id
              WHERE p.product_id = :product_id'
        );
        $stmt->execute([':product_id' => $product_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return false;
    }
}

// Fetches all products listed by a specific seller (user_id)
function get_products_by_seller(PDO $pdo, int $user_id): array {
    try {
        $stmt = $pdo->prepare(
            'SELECT p.*, u.username AS seller_name
               FROM products p
               JOIN users u ON p.user_id = u.user_id
              WHERE p.user_id = :user_id
           ORDER BY p.created_at DESC'
        );
        $stmt->execute([':user_id' => $user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

// Returns all users for the seller dropdown
function get_all_users(PDO $pdo): array {
    try {
        $stmt = $pdo->prepare('SELECT user_id, username FROM users ORDER BY username');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

// ── CREATE ────────────────────────────────────────────────────────────────────

// Inserts a new product listing; returns true or an error string
function create_product(PDO $pdo, int $user_id, string $name, string $description,
                        float $price, int $stock): string|true {
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO products (user_id, name, description, price, stock)
             VALUES (:user_id, :name, :description, :price, :stock)'
        );
        $stmt->execute([
            ':user_id'     => $user_id,
            ':name'        => $name,
            ':description' => $description,
            ':price'       => $price,
            ':stock'       => $stock,
        ]);
        return true;
    } catch (PDOException $e) {
        return $e->getMessage();
    }
}

// ── UPDATE ────────────────────────────────────────────────────────────────────

// Updates the editable fields of an existing product
function update_product(PDO $pdo, int $product_id, string $name, string $description,
                        float $price, int $stock): string|true {
    try {
        $stmt = $pdo->prepare(
            'UPDATE products
                SET name = :name, description = :description,
                    price = :price, stock = :stock
              WHERE product_id = :product_id'
        );
        $stmt->execute([
            ':name'        => $name,
            ':description' => $description,
            ':price'       => $price,
            ':stock'       => $stock,
            ':product_id'  => $product_id,
        ]);
        return true;
    } catch (PDOException $e) {
        return $e->getMessage();
    }
}

// ── DELETE ────────────────────────────────────────────────────────────────────

// Removes a product and its associated order_items (cascade)
function delete_product(PDO $pdo, int $product_id): string|true {
    try {
        $stmt = $pdo->prepare('DELETE FROM products WHERE product_id = :product_id');
        $stmt->execute([':product_id' => $product_id]);
        return true;
    } catch (PDOException $e) {
        return $e->getMessage();
    }
}

// ── Request handling ─────────────────────────────────────────────────────────

$message      = '';
$message_type = '';
$edit_product = null;
$filter_seller = (int) ($_GET['seller'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $user_id     = (int)   ($_POST['user_id']     ?? 0);
        $name        = trim($_POST['name']        ?? '');
        $description = trim($_POST['description'] ?? '');
        $price       = (float) ($_POST['price']       ?? 0);
        $stock       = (int)   ($_POST['stock']       ?? 0);

        if ($user_id === 0 || $name === '' || $price <= 0) {
            $message      = 'Seller, product name, and a positive price are required.';
            $message_type = 'error';
        } else {
            $result = create_product($pdo, $user_id, $name, $description, $price, $stock);
            if ($result === true) {
                $message      = 'Product created successfully.';
                $message_type = 'success';
            } else {
                $message      = $result;
                $message_type = 'error';
            }
        }
    }

    if ($action === 'update') {
        $product_id  = (int)   ($_POST['product_id']  ?? 0);
        $name        = trim($_POST['name']        ?? '');
        $description = trim($_POST['description'] ?? '');
        $price       = (float) ($_POST['price']       ?? 0);
        $stock       = (int)   ($_POST['stock']       ?? 0);

        if ($product_id === 0 || $name === '' || $price <= 0) {
            $message      = 'Product name and a positive price are required.';
            $message_type = 'error';
        } else {
            $result = update_product($pdo, $product_id, $name, $description, $price, $stock);
            if ($result === true) {
                $message      = 'Product updated successfully.';
                $message_type = 'success';
            } else {
                $message      = $result;
                $message_type = 'error';
            }
        }
    }

    if ($action === 'delete') {
        $product_id = (int) ($_POST['product_id'] ?? 0);
        $result     = delete_product($pdo, $product_id);
        if ($result === true) {
            $message      = 'Product deleted.';
            $message_type = 'success';
        } else {
            $message      = $result;
            $message_type = 'error';
        }
    }
}

if (isset($_GET['edit'])) {
    $edit_product = get_product_by_id($pdo, (int) $_GET['edit']);
}

$products = $filter_seller > 0
    ? get_products_by_seller($pdo, $filter_seller)
    : get_all_products($pdo);

$all_users = get_all_users($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products — Marketplace</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar">
    <a class="nav-brand" href="index.php">🛒 MarketHub</a>
    <div class="nav-links">
        <a href="index.php">Dashboard</a>
        <a href="users.php">Users</a>
        <a href="products.php" class="active">Products</a>
        <a href="orders.php">Orders</a>
    </div>
</nav>

<main class="container">
    <h1 class="page-title">Product Listings</h1>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= $message_type ?>"><?= h($message) ?></div>
    <?php endif; ?>

    <!-- ── Create / Edit Form ── -->
    <section class="card">
        <h2><?= $edit_product ? 'Edit Product' : 'Add New Product' ?></h2>
        <form method="post" action="products.php">
            <input type="hidden" name="action" value="<?= $edit_product ? 'update' : 'create' ?>">
            <?php if ($edit_product): ?>
                <input type="hidden" name="product_id" value="<?= (int) $edit_product['product_id'] ?>">
            <?php endif; ?>

            <div class="form-row">
                <?php if (!$edit_product): ?>
                <div class="form-group">
                    <label for="user_id">Seller</label>
                    <select id="user_id" name="user_id" required>
                        <option value="">— select seller —</option>
                        <?php foreach ($all_users as $u): ?>
                            <option value="<?= (int) $u['user_id'] ?>">
                                <?= h($u['username']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="form-group">
                    <label for="name">Product Name</label>
                    <input type="text" id="name" name="name" required
                           value="<?= $edit_product ? h($edit_product['name']) : '' ?>">
                </div>
                <div class="form-group">
                    <label for="price">Price ($)</label>
                    <input type="number" id="price" name="price" step="0.01" min="0.01" required
                           value="<?= $edit_product ? h($edit_product['price']) : '' ?>">
                </div>
                <div class="form-group">
                    <label for="stock">Stock</label>
                    <input type="number" id="stock" name="stock" min="0" required
                           value="<?= $edit_product ? h($edit_product['stock']) : '0' ?>">
                </div>
            </div>
            <div class="form-group full-width">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3"><?= $edit_product ? h($edit_product['description']) : '' ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <?= $edit_product ? '💾 Save Changes' : '➕ Add Product' ?>
                </button>
                <?php if ($edit_product): ?>
                    <a href="products.php" class="btn btn-secondary">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- ── Filter by Seller ── -->
    <section class="card">
        <div class="filter-bar">
            <form method="get" action="products.php" class="inline-form">
                <label for="seller">Filter by Seller:</label>
                <select id="seller" name="seller" onchange="this.form.submit()">
                    <option value="0">All Sellers</option>
                    <?php foreach ($all_users as $u): ?>
                        <option value="<?= (int) $u['user_id'] ?>"
                            <?= $filter_seller === (int) $u['user_id'] ? 'selected' : '' ?>>
                            <?= h($u['username']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($filter_seller > 0): ?>
                    <a href="products.php" class="btn btn-secondary btn-sm">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <h2>Products (<?= count($products) ?>)</h2>
        <?php if (empty($products)): ?>
            <p class="empty-state">No products found.</p>
        <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Seller</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Listed</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td><?= (int) $p['product_id'] ?></td>
                    <td>
                        <strong><?= h($p['name']) ?></strong>
                        <?php if (!empty($p['description'])): ?>
                            <div class="cell-sub"><?= h(mb_substr($p['description'], 0, 60)) ?>…</div>
                        <?php endif; ?>
                    </td>
                    <td><?= h($p['seller_name']) ?></td>
                    <td class="currency">$<?= number_format((float) $p['price'], 2) ?></td>
                    <td>
                        <span class="badge <?= (int) $p['stock'] > 0 ? 'badge-success' : 'badge-danger' ?>">
                            <?= (int) $p['stock'] ?>
                        </span>
                    </td>
                    <td><?= h(date('d M Y', strtotime($p['created_at']))) ?></td>
                    <td class="action-cell">
                        <a href="products.php?edit=<?= (int) $p['product_id'] ?>" class="btn btn-edit">✏️ Edit</a>
                        <form method="post" action="products.php" style="display:inline"
                              onsubmit="return confirm('Delete <?= h($p['name']) ?>?')">
                            <input type="hidden" name="action"     value="delete">
                            <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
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
</body>
</html>