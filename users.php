<?php
// users.php — Full CRUD interface for the users table
require_once 'config.php';

// ── Helper ──────────────────────────────────────────────────────────────────

// Returns a safe string for HTML output
function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// ── READ ─────────────────────────────────────────────────────────────────────

// Fetches every user ordered by creation date descending
function get_all_users(PDO $pdo): array {
    try {
        $stmt = $pdo->prepare('SELECT * FROM users ORDER BY created_at DESC');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

// Fetches a single user row by primary key
function get_user_by_id(PDO $pdo, int $user_id): array|false {
    try {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $user_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return false;
    }
}

// ── CREATE ────────────────────────────────────────────────────────────────────

// Inserts a new user; returns true on success, error string on failure
function create_user(PDO $pdo, string $username, string $email, string $password): string|true {
    try {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare(
            'INSERT INTO users (username, email, password_hash) VALUES (:username, :email, :hash)'
        );
        $stmt->execute([':username' => $username, ':email' => $email, ':hash' => $hash]);
        return true;
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return 'Username or email already exists.';
        }
        return $e->getMessage();
    }
}

// ── UPDATE ────────────────────────────────────────────────────────────────────

// Updates username and email for an existing user
function update_user(PDO $pdo, int $user_id, string $username, string $email): string|true {
    try {
        $stmt = $pdo->prepare(
            'UPDATE users SET username = :username, email = :email WHERE user_id = :user_id'
        );
        $stmt->execute([':username' => $username, ':email' => $email, ':user_id' => $user_id]);
        return true;
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return 'Username or email already taken by another account.';
        }
        return $e->getMessage();
    }
}

// ── DELETE ────────────────────────────────────────────────────────────────────

// Removes a user row; cascades to their products and orders
function delete_user(PDO $pdo, int $user_id): string|true {
    try {
        $stmt = $pdo->prepare('DELETE FROM users WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $user_id]);
        return true;
    } catch (PDOException $e) {
        return $e->getMessage();
    }
}

// ── Request handling ─────────────────────────────────────────────────────────

$message      = '';
$message_type = '';          // 'success' | 'error'
$edit_user    = null;

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($username === '' || $email === '' || $password === '') {
            $message      = 'All fields are required.';
            $message_type = 'error';
        } else {
            $result = create_user($pdo, $username, $email, $password);
            if ($result === true) {
                $message      = 'User created successfully.';
                $message_type = 'success';
            } else {
                $message      = $result;
                $message_type = 'error';
            }
        }
    }

    if ($action === 'update') {
        $user_id  = (int) ($_POST['user_id']  ?? 0);
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email']    ?? '');

        if ($user_id === 0 || $username === '' || $email === '') {
            $message      = 'Username and email are required.';
            $message_type = 'error';
        } else {
            $result = update_user($pdo, $user_id, $username, $email);
            if ($result === true) {
                $message      = 'User updated successfully.';
                $message_type = 'success';
            } else {
                $message      = $result;
                $message_type = 'error';
            }
        }
    }

    if ($action === 'delete') {
        $user_id = (int) ($_POST['user_id'] ?? 0);
        $result  = delete_user($pdo, $user_id);
        if ($result === true) {
            $message      = 'User deleted.';
            $message_type = 'success';
        } else {
            $message      = $result;
            $message_type = 'error';
        }
    }
}

// Load edit form pre-fill
if (isset($_GET['edit'])) {
    $edit_user = get_user_by_id($pdo, (int) $_GET['edit']);
}

$users = get_all_users($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users — Marketplace</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar">
    <a class="nav-brand" href="index.php">🛒 MarketHub</a>
    <div class="nav-links">
        <a href="index.php">Dashboard</a>
        <a href="users.php" class="active">Users</a>
        <a href="products.php">Products</a>
        <a href="orders.php">Orders</a>
    </div>
</nav>

<main class="container">
    <h1 class="page-title">User Management</h1>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= $message_type ?>"><?= h($message) ?></div>
    <?php endif; ?>

    <!-- ── Create / Edit Form ── -->
    <section class="card">
        <h2><?= $edit_user ? 'Edit User' : 'Add New User' ?></h2>
        <form method="post" action="users.php">
            <input type="hidden" name="action"  value="<?= $edit_user ? 'update' : 'create' ?>">
            <?php if ($edit_user): ?>
                <input type="hidden" name="user_id" value="<?= (int) $edit_user['user_id'] ?>">
            <?php endif; ?>

            <div class="form-row">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required
                           value="<?= $edit_user ? h($edit_user['username']) : '' ?>">
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required
                           value="<?= $edit_user ? h($edit_user['email']) : '' ?>">
                </div>
                <?php if (!$edit_user): ?>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <?= $edit_user ? '💾 Save Changes' : '➕ Add User' ?>
                </button>
                <?php if ($edit_user): ?>
                    <a href="users.php" class="btn btn-secondary">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- ── Users Table ── -->
    <section class="card">
        <h2>All Users (<?= count($users) ?>)</h2>
        <?php if (empty($users)): ?>
            <p class="empty-state">No users found.</p>
        <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= (int) $u['user_id'] ?></td>
                    <td><?= h($u['username']) ?></td>
                    <td><?= h($u['email']) ?></td>
                    <td><?= h(date('d M Y', strtotime($u['created_at']))) ?></td>
                    <td class="action-cell">
                        <a href="users.php?edit=<?= (int) $u['user_id'] ?>" class="btn btn-edit">✏️ Edit</a>
                        <form method="post" action="users.php" style="display:inline"
                              onsubmit="return confirm('Delete user <?= h($u['username']) ?>?')">
                            <input type="hidden" name="action"  value="delete">
                            <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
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