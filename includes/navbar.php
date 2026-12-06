
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['full_name'] ?? 'Guest';
$userRole = $_SESSION['role'] ?? 'guest';

$base = '/CoastalVilla/';
?>

<style>
.main-navbar {
    width: 100%;
    padding: 20px 7%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: relative;
    z-index: 1000;
    background: #12333d;
    box-sizing: border-box;
}

.nav-logo {
    color: white;
    font-family: Georgia, serif;
    font-size: 25px;
    text-decoration: none;
    white-space: nowrap;
}

.nav-links {
    display: flex;
    align-items: center;
    gap: 25px;
}

.nav-links a {
    color: white;
    text-decoration: none;
    font-size: 15px;
    transition: 0.3s;
}

.nav-links a:hover {
    color: #11b5b5;
}

.nav-button {
    background: #11b5b5;
    color: #07333a !important;
    padding: 13px 25px;
    border-radius: 30px;
    font-weight: bold;
}

.nav-register {
    border: 1px solid #11b5b5;
    padding: 12px 23px;
    border-radius: 30px;
}

.nav-user {
    color: #11b5b5 !important;
    font-weight: bold;
}

.nav-logout {
    border: 1px solid rgba(255,255,255,0.5);
    padding: 10px 20px;
    border-radius: 25px;
}

@media(max-width: 900px) {
    .main-navbar {
        flex-direction: column;
        gap: 20px;
    }

    .nav-links {
        flex-wrap: wrap;
        justify-content: center;
        gap: 15px;
    }
}
</style>

<nav class="main-navbar">

    <a href="<?php echo $base; ?>index.php" class="nav-logo">
        Azure Coast <i>Villa</i>
    </a>

    <div class="nav-links">

        <a href="<?php echo $base; ?>index.php">Home</a>
        <a href="<?php echo $base; ?>index.php#about">About</a>
        <a href="<?php echo $base; ?>rooms.php">Rooms</a>
        <a href="<?php echo $base; ?>index.php#facilities">Facilities</a>
        <a href="<?php echo $base; ?>index.php#gallery">Gallery</a>
        <a href="<?php echo $base; ?>index.php#contact">Contact</a>

        <?php if ($isLoggedIn && $userRole === 'admin'): ?>

            <a href="<?php echo $base; ?>admin/dashboard.php">
                Admin: <?php echo htmlspecialchars($userName); ?>
            </a>

            <a href="<?php echo $base; ?>admin/dashboard.php">
                Dashboard
            </a>

            <a href="<?php echo $base; ?>logout.php">
                Logout
            </a>

        <?php elseif ($isLoggedIn && $userRole === 'guest'): ?>

            <a href="<?php echo $base; ?>guest/dashboard.php">
                My Bookings
            </a>

            <a href="<?php echo $base; ?>guest/dashboard.php" class="nav-user">
                Hi, <?php echo htmlspecialchars($userName); ?>
            </a>

            <a href="<?php echo $base; ?>logout.php">
                Logout
            </a>

            <a href="<?php echo $base; ?>rooms.php" class="nav-button">
                Book Now
            </a>

        <?php else: ?>

            <a href="<?php echo $base; ?>login.php">Login</a>

            <a href="<?php echo $base; ?>register.php"
               class="nav-register">
                Register
            </a>

            <a href="<?php echo $base; ?>rooms.php"
               class="nav-button">
                Book Now
            </a>

        <?php endif; ?>

    </div>

</nav>
