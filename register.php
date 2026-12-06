
<?php
session_start();
require_once "includes/db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $email = strtolower(trim($_POST["email"] ?? ""));
    $phone = trim($_POST["phone"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    // Validate full name
    if (strlen($full_name) < 3) {
        $error = "Full name must contain at least 3 characters.";

    // Validate email
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    // Validate phone number
    } elseif (!preg_match('/^07[0-9]{8}$/', $phone)) {
        $error = "Enter a valid Sri Lankan mobile number (e.g. 0712345678).";

    // Validate password
    } elseif (strlen($password) < 8) {
        $error = "Password must contain at least 8 characters.";

    // Confirm password
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";

    } else {

        // Check whether email already exists
        $check = $conn->prepare(
            "SELECT user_id FROM users WHERE email = ?"
        );

        $check->bind_param("s", $email);
        $check->execute();

        $existing = $check->get_result();

        if ($existing->num_rows > 0) {

            $error = "This email is already registered.";

        } else {

            // Hash password
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Default role
            $role = "guest";

            // Insert new guest
            $stmt = $conn->prepare(
                "INSERT INTO users
                (name, email, contact_number, password, role)
                VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "sssss",
                $full_name,
                $email,
                $phone,
                $hashed_password,
                $role
            );

            if ($stmt->execute()) {

                header("Location: login.php?registered=1");
                exit;

            } else {

                $error = "Registration failed. Please try again.";

            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Guest Registration | Azure Coast Villa</title>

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
    max-width: 480px;
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 10px 35px rgba(0,0,0,.08);
}

.auth-card h1 {
    font-family: Georgia, serif;
    color: #12333d;
    margin-bottom: 10px;
}

.auth-card p {
    color: #64777b;
    margin-bottom: 25px;
}

.auth-card label {
    display: block;
    margin: 15px 0 7px;
    color: #12333d;
    font-weight: 600;
}

.auth-card input {
    width: 100%;
    padding: 13px;
    border: 1px solid #dce5e5;
    border-radius: 7px;
    font-size: 15px;
}

.auth-card input:focus {
    outline: none;
    border-color: #11b5b5;
}

.auth-card button {
    width: 100%;
    padding: 14px;
    margin-top: 25px;
    border: none;
    border-radius: 30px;
    background: #11b5b5;
    color: #07333a;
    font-weight: bold;
    cursor: pointer;
}

.auth-card button:hover {
    background: #0da3a3;
}

.auth-error {
    background: #ffe8e8;
    color: #b42318;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 15px;
}

.auth-link {
    text-align: center;
    margin-top: 20px;
}

</style>

</head>

<body>

<div class="auth-page">

<div class="auth-card">

<h1>Create Your Account</h1>

<p>Register with Azure Coast Villa and manage your bookings.</p>

<?php if ($error): ?>

    <div class="auth-error">
        <?php echo htmlspecialchars($error); ?>
    </div>

<?php endif; ?>

<form method="POST">

    <label>Full Name</label>

    <input
        type="text"
        name="full_name"
        required
        minlength="3"
        maxlength="100"
        value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
    >

    <label>Email Address</label>

    <input
        type="email"
        name="email"
        required
        maxlength="100"
        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
    >

    <label>Phone Number</label>

    <input
        type="tel"
        name="phone"
        required
        minlength="10"
        maxlength="10"
        pattern="07[0-9]{8}"
        placeholder="0712345678"
        value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
    >

    <label>Password</label>

    <input
        type="password"
        name="password"
        required
        minlength="8"
    >

    <label>Confirm Password</label>

    <input
        type="password"
        name="confirm_password"
        required
        minlength="8"
    >

    <button type="submit">
        Create Account →
    </button>

</form>

<div class="auth-link">

    Already have an account?

    <a href="login.php">Login Here</a>

</div>

</div>
</div>

</body>
</html>
