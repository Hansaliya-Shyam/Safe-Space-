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
$message = '';

if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim($_POST['admin_id'] ?? '');
    $password = $_POST['password'] ?? '';

    $account = null;
    foreach ($_SESSION['admin_accounts'] as $admin) {
        if ($admin['id'] === $id) {
            $account = $admin;
            break;
        }
    }

    if (!$account || !password_verify($password, $account['password_hash'])) {
        $errors[] = 'Invalid admin ID or password.';
    } else {
        $_SESSION['active_admin'] = [
            'id' => $account['id'],
            'name' => $account['name'],
            'role' => $account['role'],
        ];
        header('Location: dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SAFE - Admin Login</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
    <div class="bg-shape bg-shape-1"></div>
    <div class="bg-shape bg-shape-2"></div>

    <div class="login-container">
        <!-- Right Side Login Form -->
        <div class="login-form-wrapper">
            <div class="login-card">
                <div class="login-header">
                    <h2>Admin Login</h2>
                    <p>Access the SAFE Dashboard</p>
                </div>

                <?php if ($errors): ?>
                    <div class="alert error">
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo htmlspecialchars($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($message): ?>
                    <div class="alert success">
                        <div><?php echo htmlspecialchars($message); ?></div>
                    </div>
                <?php endif; ?>

                <form method="post">
                    <div class="form-group">
                        <label for="admin_id">Admin ID</label>
                        <input 
                            type="text" 
                            id="admin_id"
                            name="admin_id" 
                            placeholder="Enter your admin ID" 
                            required
                            autofocus
                        >
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input 
                            type="password" 
                            id="password"
                            name="password" 
                            placeholder="Enter your password" 
                            required
                        >
                    </div>

                    <button type="submit" class="submit-btn">Login to Dashboard</button>
                </form>

                <div class="form-footer">
                    <p>New admin? <a href="signup.php">Create an account</a></p>
                </div>

                <div class="demo-info">
                    <strong>Demo Credentials:</strong>
                    superadmin / admin123<br>
                    monitor1 / monitor123
                </div>
            </div>
        </div>
    </div>
</body>
</html>
