
<?php
session_start();
require_once "../includes/db.php";

// Check guest login
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'guest'
) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$error = "";


/* Guest Profile */
$profileQuery = $conn->prepare("
    SELECT name, email, contact_number, created_at
    FROM users
    WHERE user_id = ?
");

$profileQuery->bind_param("i", $user_id);
$profileQuery->execute();

$profileResult = $profileQuery->get_result();
$guestProfile = $profileResult->fetch_assoc();

$profileQuery->close();


// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get booking summary counts
$totalBookings = 0;
$pendingBookings = 0;
$confirmedBookings = 0;

$summaryQuery = $conn->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN booking_status = 'Pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN booking_status = 'Confirmed' THEN 1 ELSE 0 END) AS confirmed
    FROM bookings
    WHERE user_id = ?
");

$summaryQuery->bind_param("i", $user_id);
$summaryQuery->execute();

$summaryResult = $summaryQuery->get_result();
$summary = $summaryResult->fetch_assoc();

$totalBookings = (int)$summary['total'];
$pendingBookings = (int)$summary['pending'];
$confirmedBookings = (int)$summary['confirmed'];

$summaryQuery->close();

// Cancel booking
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['cancel_booking'])) {

    $booking_id = (int) ($_POST['booking_id'] ?? 0);
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = "Invalid request. Please try again.";

    } elseif ($booking_id <= 0) {
        $error = "Invalid booking.";

    } else {

        // Guest can cancel only their own Pending booking
        $cancel = $conn->prepare("
            UPDATE bookings
            SET booking_status = 'Cancelled'
            WHERE booking_id = ?
            AND user_id = ?
            AND booking_status = 'Pending'
        ");

        $cancel->bind_param("ii", $booking_id, $user_id);
        $cancel->execute();

        if ($cancel->affected_rows > 0) {
            header("Location: dashboard.php?cancelled=1");
            exit;
        } else {
            $error = "This booking cannot be cancelled.";
        }

        $cancel->close();
    }
}

// Get guest bookings
$stmt = $conn->prepare("
    SELECT
        b.booking_id,
        b.check_in,
        b.check_out,
        b.guests,
        b.total_amount,
        b.booking_status,
        b.booking_date,
        r.room_name
    FROM bookings b
    INNER JOIN rooms r ON b.room_id = r.room_id
    WHERE b.user_id = ?
    ORDER BY b.booking_date DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$bookings = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Guest Dashboard | Azure Coast Villa</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 35px 20px;
    background: #f2f6f5;
    font-family: Arial, sans-serif;
    color: #173942;
}

.dashboard {
    width: 100%;
    max-width: 1250px;
    margin: 20px auto;
}

/* Welcome Card */

.welcome {
    position: relative;
    overflow: hidden;
    background: linear-gradient(125deg, #102f39, #174b53);
    padding: 55px 50px;
    border-radius: 22px;
    margin-bottom: 30px;
    box-shadow: 0 15px 35px rgba(16, 47, 57, 0.13);
}

.welcome::after {
    content: "";
    position: absolute;
    width: 300px;
    height: 300px;
    border: 1px solid rgba(255,255,255,0.10);
    border-radius: 50%;
    right: -80px;
    top: -110px;
    box-shadow:
        0 0 0 35px rgba(255,255,255,0.025),
        0 0 0 70px rgba(255,255,255,0.02);
    pointer-events: none;
}

.welcome h1 {
    position: relative;
    z-index: 1;
    font-family: Georgia, serif;
    font-size: clamp(30px, 4vw, 43px);
    color: #ffffff;
    margin: 0 0 18px;
}

.welcome p {
    position: relative;
    z-index: 1;
    color: #d2e5e5;
    font-size: 16px;
    line-height: 1.7;
    margin: 7px 0;
}

.welcome .btn {
    position: relative;
    z-index: 2;
    display: inline-block;
    padding: 14px 25px;
    margin: 20px 10px 0 0;
    border-radius: 30px;
    background: #16b8b6;
    color: #08363d;
    text-decoration: none;
    font-weight: bold;
    transition: 0.25s;
}

.welcome .btn:hover {
    background: #ffffff;
    transform: translateY(-3px);
}

/* Booking Card */

.booking-box {
    display: block !important;
    width: 100% !important;
    background: #ffffff;
    padding: 38px;
    border-radius: 22px;
    box-shadow: 0 12px 35px rgba(20, 55, 60, 0.06);
    border: 1px solid #e8eeee;
    overflow: hidden;
}

.booking-box h2 {
    display: block !important;
    width: 100% !important;
    font-family: Georgia, serif;
    font-size: 32px;
    color: #12333d;
    margin: 0 0 28px;
}

/* Messages */

.message {
    display: block;
    width: 100%;
    padding: 16px 20px;
    margin-bottom: 25px;
    border-radius: 12px;
    font-size: 15px;
    line-height: 1.6;
}

.success {
    background: #e7f7ee;
    color: #187343;
    border: 1px solid #c9ead7;
}

.error {
    background: #fff0f0;
    color: #b42318;
    border: 1px solid #f5d0d0;
}

/* Table Wrapper */

.table-wrap {
    display: block !important;
    width: 100% !important;
    overflow-x: auto;
    border: 1px solid #e7eeee;
    border-radius: 14px;
    margin: 0;
}

/* Booking Table */

table {
    width: 100%;
    min-width: 950px;
    border-collapse: separate;
    border-spacing: 0;
    background: #ffffff;
}

thead th {
    background: #eaf5f4;
    color: #173942;
    padding: 21px 18px;
    text-align: left;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.3px;
    white-space: nowrap;
    border-bottom: 1px solid #dcebea;
}

tbody td {
    padding: 21px 18px;
    color: #526970;
    font-size: 14px;
    border-bottom: 1px solid #edf1f1;
    white-space: nowrap;
    vertical-align: middle;
}

tbody tr:last-child td {
    border-bottom: none;
}

tbody tr {
    transition: background 0.2s;
}

tbody tr:hover {
    background: #f5faf9;
}

/* Status */

.status {
    display: inline-block;
    padding: 9px 16px;
    border-radius: 25px;
    font-size: 12px;
    font-weight: 700;
}

.status.pending {
    background: #fff3d5;
    color: #996900;
}

.status.confirmed {
    background: #def5e7;
    color: #187443;
}

.status.cancelled {
    background: #ffe5e5;
    color: #bd3030;
}

.status.completed {
    background: #e5edff;
    color: #285ca8;
}

/* Cancel Button */

.cancel-btn {
    padding: 10px 19px;
    border: none;
    border-radius: 25px;
    background: #e95060;
    color: white;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: 0.25s;
}

.cancel-btn:hover {
    background: #c93646;
    transform: translateY(-2px);
    box-shadow: 0 5px 12px rgba(201,54,70,0.2);
}

/* Empty State */

.empty-message {
    width: 100%;
    padding: 45px 25px;
    text-align: center;
    background: #f5faf9;
    border: 1px dashed #cbdedd;
    border-radius: 15px;
    color: #637a7f;
}

.empty-message p {
    margin-bottom: 15px;
    font-size: 16px;
}

.empty-message .btn {
    display: inline-block;
    padding: 13px 23px;
    background: #13b4b2;
    color: #07363d;
    border-radius: 25px;
    text-decoration: none;
    font-weight: bold;
}

.view-details-btn {
    display: inline-block;
    margin-right: 8px;
    padding: 10px 15px;
    border-radius: 25px;
    background: #e5f5f3;
    color: #087f7d;
    text-decoration: none;
    font-size: 12px;
    font-weight: 750;
    transition: .25s ease;
}
.view-details-btn:hover {
    background: #0eaaa5;
    color: #fff;
    transform: translateY(-2px);
}

/* Responsive */

@media (max-width: 768px) {
    body {
        padding: 15px;
    }

    .dashboard {
        margin: 10px auto;
    }

    .welcome {
        padding: 35px 25px;
    }

    .welcome h1 {
        font-size: 30px;
    }

    .booking-box {
        padding: 23px;
    }

    .booking-box h2 {
        font-size: 26px;
    }
}


/* ===== FINAL LUXURY DASHBOARD POLISH ===== */

/* Page background */
body {
    background:
        radial-gradient(circle at 10% 5%, #e5f3f1 0, transparent 30%),
        #f4f7f6;
}

/* Main layout */
.dashboard {
    max-width: 1280px;
    margin: 35px auto;
}

/* Welcome card */
.welcome {
    min-height: 300px;
    padding: 55px 55px;
    border: 1px solid rgba(255,255,255,0.12);
    box-shadow: 0 18px 45px rgba(13, 49, 58, 0.15);
}

.welcome h1 {
    letter-spacing: -1.2px;
    line-height: 1.2;
}

.welcome p:first-of-type {
    font-size: 18px;
    color: #ffffff;
    font-weight: 600;
}

.welcome p {
    max-width: 600px;
}

/* Buttons */
.welcome .btn {
    min-width: 145px;
    text-align: center;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
}

.welcome .btn:active {
    transform: scale(0.97);
}

/* Booking section */
.booking-box {
    position: relative;
    padding: 42px;
    box-shadow: 0 15px 40px rgba(20, 55, 60, 0.055);
    transition: box-shadow 0.25s ease;
}

.booking-box h2 {
    position: relative;
    padding-bottom: 17px;
    margin-bottom: 30px;
    letter-spacing: -0.5px;
}

.booking-box h2::after {
    content: "";
    position: absolute;
    bottom: 0;
    left: 0;
    width: 55px;
    height: 4px;
    border-radius: 5px;
    background: #13b5b3;
}

/* Success message */
.message.success {
    border-left: 5px solid #22a66b;
    box-shadow: 0 5px 15px rgba(34,166,107,0.05);
}

/* Table */
.table-wrap {
    box-shadow: 0 7px 22px rgba(20,55,60,0.035);
}

thead th {
    padding: 22px 20px;
    letter-spacing: 0.4px;
    font-size: 13px;
}

tbody td {
    padding: 23px 20px;
    font-size: 14px;
    transition: background 0.2s ease;
}

tbody tr:hover td {
    background: #f1f9f7;
}

/* Booking ID */
tbody td:first-child {
    color: #0b9293;
    font-weight: 700;
}

/* Room name */
tbody td:nth-child(2) {
    color: #173942;
    font-weight: 600;
}

/* Amount */
tbody td:nth-child(6) {
    color: #078c8d;
    font-weight: 700;
}

/* Status */
.status {
    min-width: 95px;
    text-align: center;
    letter-spacing: 0.2px;
    box-shadow: 0 3px 8px rgba(0,0,0,0.035);
}

/* Cancel button */
.cancel-btn {
    min-width: 95px;
    box-shadow: 0 4px 12px rgba(233,80,96,0.14);
}

.cancel-btn:hover {
    box-shadow: 0 7px 16px rgba(201,54,70,0.23);
}

/* Empty state */
.empty-message {
    padding: 55px 25px;
}

.empty-message p {
    font-size: 17px;
    line-height: 1.7;
}

/* Responsive */
@media (max-width: 768px) {
    .dashboard {
        margin: 15px auto;
    }

    .welcome {
        min-height: auto;
        padding: 35px 25px;
    }

    .booking-box {
        padding: 25px 20px;
    }

    .welcome h1 {
        font-size: 29px;
    }
}


/* Booking Summary Cards */
.summary-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
    margin: 30px 0;
}

.summary-card {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 28px;
    border-radius: 22px;
    background: #ffffff;
    border: 1px solid #e6efed;
    box-shadow: 0 12px 30px rgba(16,59,67,0.06);
    transition: 0.3s ease;
}

.summary-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 18px 35px rgba(16,59,67,0.12);
}

.summary-icon {
    width: 58px;
    height: 58px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 18px;
    font-size: 27px;
    font-weight: bold;
}

.summary-card p {
    color: #6a8588;
    font-size: 14px;
    margin: 0 0 8px;
}

.summary-card h2 {
    color: #103b43;
    font-size: 32px;
    margin: 0;
}

.total-card .summary-icon {
    background: #e3f5f2;
    color: #078e8b;
}

.pending-card .summary-icon {
    background: #fff2d5;
    color: #b77916;
}

.confirmed-card .summary-icon {
    background: #e4f5e9;
    color: #23834c;
}

@media (max-width: 768px) {
    .summary-grid {
        grid-template-columns: 1fr;
    }
}


/* Guest Profile Card */
.profile-card {
    margin: 28px 0;
    padding: 30px 35px;
    border-radius: 25px;
    background: linear-gradient(120deg, #ffffff, #f1faf8);
    border: 1px solid #e2efec;
    box-shadow: 0 12px 32px rgba(16,59,67,0.06);
}

.profile-heading {
    display: flex;
    align-items: center;
    gap: 20px;
    padding-bottom: 25px;
    border-bottom: 1px solid #e2eeeb;
}

.profile-avatar {
    width: 72px;
    height: 72px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 22px;
    background: linear-gradient(135deg, #16c2b9, #087c7c);
    color: white;
    font-size: 30px;
    font-weight: 800;
    box-shadow: 0 8px 18px rgba(19,184,180,0.2);
}

.profile-label {
    color: #079b98;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
}

.profile-heading h2 {
    color: #103b43;
    font-size: 25px;
    margin: 6px 0;
}

.profile-heading p {
    color: #779094;
    margin: 0;
    font-size: 14px;
}

.profile-details {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    padding-top: 25px;
}

.profile-item {
    display: flex;
    align-items: center;
    gap: 13px;
    min-width: 0;
}

.profile-item > span {
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    background: #e3f5f2;
    color: #078e8b;
    font-size: 20px;
}

.profile-item small {
    color: #789094;
    font-size: 12px;
}

.profile-item p {
    color: #173d45;
    font-weight: 650;
    font-size: 14px;
    margin: 5px 0 0;
    overflow-wrap: anywhere;
}

@media(max-width: 768px) {
    .profile-card {
        padding: 24px 20px;
    }

    .profile-details {
        grid-template-columns: 1fr;
    }
}


    </style>

</head>

<body>

<div class="dashboard">

    <!-- Welcome Section -->

    <div class="welcome">

        <h1>Welcome to Azure Coast Villa!</h1>

        <p>
            Hello,
            <?php
            echo htmlspecialchars(
                $_SESSION['full_name'] ?? 'Guest',
                ENT_QUOTES,
                'UTF-8'
            );
            ?>!
        </p>

        <p>Manage your reservations and enjoy your stay.</p>

        <a href="../rooms.php" class="btn">
            Explore Rooms
        </a>

        <a href="../logout.php" class="btn">
            Logout
        </a>

    </div>


<div class="profile-card">

    <div class="profile-heading">
        <div class="profile-avatar">
            <?php echo strtoupper(substr($guestProfile['name'], 0, 1)); ?>
        </div>

        <div>
            <span class="profile-label">GUEST PROFILE</span>
            <h2><?php echo htmlspecialchars($guestProfile['name']); ?></h2>
            <p>Azure Coast Villa Guest</p>
        </div>
    </div>

    <div class="profile-details">

        <div class="profile-item">
            <span>✉</span>
            <div>
                <small>Email Address</small>
                <p><?php echo htmlspecialchars($guestProfile['email']); ?></p>
            </div>
        </div>

        <div class="profile-item">
            <span>☎</span>
            <div>
                <small>Contact Number</small>
                <p><?php echo htmlspecialchars($guestProfile['contact_number']); ?></p>
            </div>
        </div>

        <div class="profile-item">
            <span>✦</span>
            <div>
                <small>Member Since</small>
                <p>
                    <?php echo date("F Y", strtotime($guestProfile['created_at'])); ?>
                </p>
            </div>
        </div>

    </div>

</div>



<div class="summary-grid">

    <div class="summary-card total-card">
        <div class="summary-icon">📅</div>
        <div>
            <p>Total Bookings</p>
            <h2><?php echo $totalBookings; ?></h2>
        </div>
    </div>

    <div class="summary-card pending-card">
        <div class="summary-icon">⏳</div>
        <div>
            <p>Pending Bookings</p>
            <h2><?php echo $pendingBookings; ?></h2>
        </div>
    </div>

    <div class="summary-card confirmed-card">
        <div class="summary-icon">✓</div>
        <div>
            <p>Confirmed Bookings</p>
            <h2><?php echo $confirmedBookings; ?></h2>
        </div>
    </div>

</div>



    <!-- My Bookings Section -->

    <div class="booking-box">

        <h2>My Bookings</h2>


        <!-- Success Messages -->

        <?php if (isset($_GET['booked'])): ?>

            <div class="message success">
                Booking created successfully!
                Your reservation is pending confirmation.
            </div>

        <?php endif; ?>


        <?php if (isset($_GET['cancelled'])): ?>

            <div class="message success">
                Your booking has been cancelled successfully.
            </div>

        <?php endif; ?>


        <!-- Error Message -->

        <?php if (!empty($error)): ?>

            <div class="message error">
                <?php
                echo htmlspecialchars(
                    $error,
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </div>

        <?php endif; ?>


        <!-- Booking Table -->

        <?php if ($bookings->num_rows > 0): ?>

            <div class="table-wrap">

                <table>

                    <thead>

                        <tr>
                            <th>Booking ID</th>
                            <th>Room</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Guests</th>
                            <th>Total Amount</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php while ($booking = $bookings->fetch_assoc()): ?>

                            <?php
                            $status = $booking['booking_status'];
                            $status_class = strtolower($status);
                            ?>

                            <tr>

                                <td>
                                    #<?php
                                    echo (int) $booking['booking_id'];
                                    ?>
                                </td>


                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $booking['room_name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    );
                                    ?>
                                </td>


                                <td>
                                    <?php
                                    echo htmlspecialchars($booking['check_in']);
                                    ?>
                                </td>


                                <td>
                                    <?php
                                    echo htmlspecialchars($booking['check_out']);
                                    ?>
                                </td>


                                <td>
                                    <?php
                                    echo (int) $booking['guests'];
                                    ?>
                                </td>


                                <td>
                                    Rs.
                                    <?php
                                    echo number_format(
                                        (float) $booking['total_amount'],
                                        2
                                    );
                                    ?>
                                </td>


                                <td>

                                    <span class="status <?php echo htmlspecialchars($status_class); ?>">
                                        <?php
                                        echo htmlspecialchars($status);
                                        ?>
                                    </span>

                                </td>


                                <td>

                                    <a href="booking-details.php?id=<?php echo (int) $booking['booking_id']; ?>" class="view-details-btn">View Details</a>

                                    <?php if ($status === 'Pending'): ?>

                                        <form
                                            method="POST"
                                            action="dashboard.php"
                                            onsubmit="return confirm('Are you sure you want to cancel this booking?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="booking_id"
                                                value="<?php echo (int) $booking['booking_id']; ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="cancel_booking"
                                                class="cancel-btn"
                                            >
                                                Cancel
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span>Not Available</span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    </tbody>

                </table>

            </div>


        <?php else: ?>

            <!-- No Bookings -->

            <div class="empty-message">

                <p>You haven't made any bookings yet.</p>

                <a href="../rooms.php" class="btn">
                    Book Your First Room
                </a>

            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
