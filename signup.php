<?php
session_start();

if (!isset($_SESSION['admin_accounts'])) {
    $_SESSION['admin_accounts'] = [
        [
            'id' => 'superadmin',
            'name' => 'Super Admin',
            'password_hash' => password_hash('admin123', PASSWORD_DEFAULT),
            'role' => 'super',
        ],
        [
            'id' => 'monitor1',
            'name' => 'Monitor Admin',
            'password_hash' => password_hash('monitor123', PASSWORD_DEFAULT),
            'role' => 'monitor',
        ],
    ];
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim($_POST['admin_id'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'monitor';

    if ($id === '' || $name === '' || $password === '') {
        $errors[] = 'Please fill in all fields.';
    }

    foreach ($_SESSION['admin_accounts'] as $admin) {
        if ($admin['id'] === $id) {
            $errors[] = 'Admin ID already exists.';
            break;
        }
    }

    if (!$errors) {
        $_SESSION['admin_accounts'][] = [
            'id' => $id,
            'name' => $name,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
        ];
        $_SESSION['flash_message'] = 'Account created. You can login now.';
        header('Location: login.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Safe Admin Signup</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Urbanist:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="signup-page">
    <div class="background-orb orb-one"></div>
    <div class="background-orb orb-two"></div>
    <div class="background-orb orb-three"></div>

    <main class="auth-container single">
        <section class="auth-card secondary">
            <div class="auth-header">
                <span class="tag">NEW ADMIN</span>
                <h2>Create account</h2>
                <p>Register a new admin with role permissions.</p>
            </div>

            <?php if ($errors): ?>
                <div class="alert error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form class="auth-form" method="post">
                <label>
                    Name
                    <input type="text" name="name" placeholder="Admin name" required>
                </label>
                <label>
                    Admin ID
                    <input type="text" name="admin_id" placeholder="Unique admin ID" required>
                </label>
                <label>
                    Password
                    <input type="password" name="password" placeholder="Create password" required>
                </label>
                <label>
                    Role
                    <select name="role">
                        <option value="super">Super Admin</option>
                        <option value="monitor" selected>Monitor</option>
                    </select>
                </label>
                <button type="submit" class="ghost-btn">Sign up</button>
            </form>

            <div class="auth-footer">
                <p>Already have access? <a class="link" href="login.php">Go to login</a></p>
            </div>
        </section>
    </main>
</body>
</html>
