<?php
session_start();
require_once '../config.php';

// If user is already logged in, redirect to admin dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error = 'Username and password are required.';
    } else {
        try {
            $pdo = connect_db();
            if ($pdo) {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
                $stmt->execute([$username]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    // Password is correct, start session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    header("Location: index.php"); // Redirect to a new admin dashboard page
                    exit;
                } else {
                    $error = 'Invalid username or password.';
                }
            } else {
                $error = 'Database is not configured. Please run the installer.';
            }
        } catch (Exception $e) {
            $error = 'An error occurred: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <title>Admin Login - CineCraze</title>
    <style>
        :root {
            --primary: #e50914;
            --primary-dark: #b20710;
            --background: #0a0a0a;
            --surface: #1a1a1a;
            --surface-light: #2d2d2d;
            --text: #ffffff;
            --text-secondary: #b3b3b3;
            --danger: #f40612;
            --border-radius: clamp(8px, 1vw, 16px);
        }

        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: 
                radial-gradient(ellipse 120% 80% at 50% 0%, rgba(26, 26, 26, 0.9) 0%, transparent 70%),
                linear-gradient(180deg, #0a0a0a 0%, #141414 50%, #0a0a0a 100%);
            color: var(--text);
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: clamp(12px, 3vw, 40px);
            font-size: clamp(12px, 0.9vw, 16px);
            -webkit-font-smoothing: antialiased;
        }

        .login-container {
            background-color: var(--surface);
            padding: clamp(20px, 4vw, 44px);
            border-radius: var(--border-radius);
            width: 100%;
            max-width: min(420px, 100%);
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }

        h1 {
            color: var(--primary);
            text-align: center;
            margin-bottom: clamp(18px, 3vw, 30px);
            font-size: clamp(1.4rem, 2vw, 1.9rem);
        }

        .form-group {
            margin-bottom: clamp(14px, 2vw, 20px);
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: clamp(10px, 1.4vw, 14px);
            background-color: var(--background);
            border: 1px solid #333;
            border-radius: var(--border-radius);
            color: var(--text);
            font-size: clamp(14px, 1.1vw, 16px);
            box-sizing: border-box;
        }

        input:focus {
            outline: none;
            border-color: var(--primary);
        }

        .btn {
            width: 100%;
            padding: clamp(12px, 1.6vw, 16px);
            background-color: var(--primary);
            border: none;
            border-radius: var(--border-radius);
            color: var(--text);
            font-size: clamp(16px, 1.3vw, 18px);
            font-weight: 800;
            cursor: pointer;
            transition: background-color 0.2s;
            min-height: 44px;
        }

        .btn:hover {
            background-color: #b20710;
        }

        .error-message {
            background-color: rgba(244, 6, 18, 0.2);
            color: var(--danger);
            border: 1px solid var(--danger);
            padding: clamp(12px, 1.6vw, 16px);
            margin-bottom: clamp(14px, 2vw, 20px);
            border-radius: var(--border-radius);
            text-align: center;
        }

        /* Smart Watch: 120px - 200px */
        @media (max-width: 200px) {
            .login-container {
                padding: 10px;
                width: 95%;
            }

            h1 {
                font-size: 1rem;
                margin-bottom: 12px;
            }

            .form-group {
                margin-bottom: 10px;
            }

            label {
                font-size: 0.7rem;
                margin-bottom: 4px;
            }

            input[type="text"],
            input[type="password"] {
                padding: 8px 10px;
                font-size: 0.7rem;
            }

            .btn {
                padding: 10px 14px;
                font-size: 0.75rem;
                min-height: 36px;
            }

            .error-message {
                padding: 8px 10px;
                font-size: 0.7rem;
            }
        }

        /* Very Small Phones: 201px - 319px */
        @media (min-width: 201px) and (max-width: 319px) {
            .login-container {
                padding: 14px;
                width: 92%;
            }

            h1 {
                font-size: 1.2rem;
            }

            input[type="text"],
            input[type="password"] {
                padding: 10px 12px;
                font-size: 0.8rem;
            }

            .btn {
                padding: 12px 16px;
                font-size: 0.85rem;
            }
        }

        /* 8K TVs: 3841px+ */
        @media (min-width: 3841px) {
            .login-container {
                padding: 80px;
                max-width: 1000px;
            }

            h1 {
                font-size: 3.5rem;
                margin-bottom: 40px;
            }

            .form-group {
                margin-bottom: 32px;
            }

            label {
                font-size: 1.8rem;
                margin-bottom: 16px;
            }

            input[type="text"],
            input[type="password"] {
                padding: 28px 36px;
                font-size: 1.8rem;
                border-radius: 20px;
            }

            .btn {
                padding: 32px 56px;
                font-size: 2rem;
                min-height: 80px;
                border-radius: 20px;
            }

            .error-message {
                padding: 24px 32px;
                font-size: 1.6rem;
            }
        }

        /* 4K TVs: 2561px - 3840px */
        @media (min-width: 2561px) and (max-width: 3840px) {
            .login-container {
                padding: 64px;
                max-width: 800px;
            }

            h1 {
                font-size: 2.8rem;
                margin-bottom: 32px;
            }

            .form-group {
                margin-bottom: 24px;
            }

            label {
                font-size: 1.4rem;
                margin-bottom: 12px;
            }

            input[type="text"],
            input[type="password"] {
                padding: 24px 30px;
                font-size: 1.4rem;
                border-radius: 16px;
            }

            .btn {
                padding: 28px 48px;
                font-size: 1.6rem;
                min-height: 72px;
                border-radius: 16px;
            }

            .error-message {
                padding: 20px 28px;
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h1>Admin Login</h1>
        <?php if ($error): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form action="login.php" method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn">Log In</button>
        </form>
    </div>
</body>
</html>
