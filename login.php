
<?php
session_start();
require_once "includes/db.php";

$error = "";

// Redirect already logged-in users
if (isset($_SESSION['user_id'])) {

    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: guest/dashboard.php");
    }

    exit;
}

// Login process
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (empty($email) || empty($password)) {

        $error = "Please enter your email and password.";

    } else {

        // Find user by email
        $stmt = $conn->prepare("
            SELECT user_id, name, email, password, role
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        // Verify password
        if ($user && password_verify($password, $user['password'])) {

            $role = $user['role'] ?? 'guest';

            if (!in_array($role, ['guest', 'admin'], true)) {

                $error = "Invalid account role.";

            } else {

                // Regenerate session ID
                session_regenerate_id(true);

                // Store user details in session
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['full_name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $role;

                // Redirect according to role
                if ($role === 'admin') {

                    header("Location: admin/dashboard.php");

                } else {

                    header("Location: guest/dashboard.php");
                }

                exit;
            }

        } else {

            $error = "Invalid email or password.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Azure Coast Villa</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .auth-page {
            min-height: 100vh;
            background: #f5f8f7;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        .auth-card {
            background: white;
            width: 100%;
            max-width: 460px;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 35px rgba(0,0,0,.08);
        }

        .auth-card h1 {
            font-family: Georgia, serif;
            color: #12333d;
            margin-bottom: 10px;
            font-size: 34px;
        }

        .auth-card p {
            color: #64777b;
            margin-bottom: 25px;
        }

        .auth-card label {
            display: block;
            margin: 18px 0 8px;
            color: #12333d;
            font-weight: 600;
        }

        .auth-card input {
            width: 100%;
            padding: 14px;
            border: 1px solid #dce5e5;
            border-radius: 7px;
            font-size: 15px;
            box-sizing: border-box;
        }

        .auth-card input:focus {
            outline: none;
            border-color: #11b5b5;
        }

        .auth-card button {
            width: 100%;
            padding: 15px;
            margin-top: 25px;
            border: none;
            border-radius: 30px;
            background: #11b5b5;
            color: #07333a;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
        }

        .auth-card button:hover {
            background: #078b91;
            color: white;
        }

        .auth-error {
            background: #ffe8e8;
            color: #b42318;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 15px;
        }

        .auth-success {
            background: #e5f7eb;
            color: #18743b;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 15px;
        }

        .auth-link {
            text-align: center;
            margin-top: 22px;
            color: #64777b;
        }

        .auth-link a {
            color: #078b91;
            font-weight: bold;
            text-decoration: none;
        }

        .home-link {
            display: block;
            text-align: center;
            margin-top: 18px;
            color: #64777b;
            text-decoration: none;
        }
    </style>

</head>

<body>

<div class="auth-page">

    <div class="auth-card">

        <h1>Welcome Back</h1>

        <p>
            Login to Azure Coast Villa and manage your stay.
        </p>

        <?php if (!empty($_GET['registered'])): ?>
            <div class="auth-success">
                Account created successfully! Please login.
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="auth-error">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                placeholder="Enter your email"
                value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                required
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                placeholder="Enter your password"
                required
            >

            <button type="submit">
                Login →
            </button>

        </form>

        <div class="auth-link">
            Don't have an account?
            <a href="register.php">Register Here</a>
        </div>

        <a href="index.php" class="home-link">
            ← Back to Home
        </a>

    </div>

</div>

</body>
</html>
