
<?php
session_start();
require_once "../includes/db.php";

// Admin access protection
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$adminName = $_SESSION['full_name'] ?? $_SESSION['name'] ?? 'Administrator';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$successMessage = '';
$errorMessage = '';
$editRoom = null;

// --------------------------------------------------
// ADD ROOM
// --------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_room'])) {

    $roomName = trim($_POST['room_name'] ?? '');
    $roomType = trim($_POST['room_type'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price_per_night'] ?? 0);
    $maxGuests = (int)($_POST['max_guests'] ?? 0);
    $roomStatus = $_POST['room_status'] ?? 'Available';
    $image = trim($_POST['image'] ?? '');

    if (
        $roomName === '' ||
        $roomType === '' ||
        $description === '' ||
        $price <= 0 ||
        $maxGuests <= 0
    ) {
        $errorMessage = "Please fill in all required fields correctly.";
    } else {

        $stmt = $conn->prepare("
            INSERT INTO rooms
            (room_name, room_type, description, price_per_night,
             max_guests, room_status, image)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "sssdiss",
            $roomName,
            $roomType,
            $description,
            $price,
            $maxGuests,
            $roomStatus,
            $image
        );

        if ($stmt->execute()) {
            header("Location: rooms.php?success=added");
            exit;
        } else {
            $errorMessage = "Unable to add room. Please try again.";
        }

        $stmt->close();
    }
}

// --------------------------------------------------
// UPDATE ROOM
// --------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_room'])) {

    $roomId = (int)($_POST['room_id'] ?? 0);
    $roomName = trim($_POST['room_name'] ?? '');
    $roomType = trim($_POST['room_type'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price_per_night'] ?? 0);
    $maxGuests = (int)($_POST['max_guests'] ?? 0);
    $roomStatus = $_POST['room_status'] ?? 'Available';
    $image = trim($_POST['image'] ?? '');

    if (
        $roomId <= 0 ||
        $roomName === '' ||
        $roomType === '' ||
        $description === '' ||
        $price <= 0 ||
        $maxGuests <= 0
    ) {
        $errorMessage = "Please enter valid room details.";
    } else {

        $stmt = $conn->prepare("
            UPDATE rooms
            SET room_name = ?,
                room_type = ?,
                description = ?,
                price_per_night = ?,
                max_guests = ?,
                room_status = ?,
                image = ?
            WHERE room_id = ?
        ");

        $stmt->bind_param(
            "sssdissi",
            $roomName,
            $roomType,
            $description,
            $price,
            $maxGuests,
            $roomStatus,
            $image,
            $roomId
        );

        if ($stmt->execute()) {
            header("Location: rooms.php?success=updated");
            exit;
        } else {
            $errorMessage = "Unable to update room. Please try again.";
        }

        $stmt->close();
    }
}

// --------------------------------------------------
// DELETE ROOM
// --------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_room'])) {

    $roomId = (int)($_POST['room_id'] ?? 0);

    if ($roomId > 0) {

        $stmt = $conn->prepare("
            DELETE FROM rooms WHERE room_id = ?
        ");

        $stmt->bind_param("i", $roomId);

        if ($stmt->execute()) {
            header("Location: rooms.php?success=deleted");
            exit;
        } else {
            $errorMessage = "This room cannot be deleted. It may have existing bookings.";
        }

        $stmt->close();
    }
}

// --------------------------------------------------
// SUCCESS MESSAGES
// --------------------------------------------------
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'added':
            $successMessage = "Room added successfully!";
            break;
        case 'updated':
            $successMessage = "Room details updated successfully!";
            break;
        case 'deleted':
            $successMessage = "Room deleted successfully!";
            break;
    }
}

// --------------------------------------------------
// GET ROOM DETAILS FOR EDITING
// --------------------------------------------------
if (isset($_GET['edit'])) {

    $editId = (int)$_GET['edit'];

    if ($editId > 0) {

        $stmt = $conn->prepare("
            SELECT *
            FROM rooms
            WHERE room_id = ?
        ");

        $stmt->bind_param("i", $editId);
        $stmt->execute();

        $result = $stmt->get_result();
        $editRoom = $result->fetch_assoc();

        $stmt->close();

        if (!$editRoom) {
            $errorMessage = "Room not found.";
        }
    }
}

// --------------------------------------------------
// ROOM SUMMARY
// --------------------------------------------------
$totalRooms = 0;
$availableRooms = 0;
$unavailableRooms = 0;

$summaryResult = $conn->query("
    SELECT
        COUNT(*) AS total_rooms,
        SUM(CASE WHEN room_status = 'Available' THEN 1 ELSE 0 END) AS available_rooms,
        SUM(CASE WHEN room_status <> 'Available' THEN 1 ELSE 0 END) AS unavailable_rooms
    FROM rooms
");

if ($summaryResult) {
    $summary = $summaryResult->fetch_assoc();

    $totalRooms = (int)$summary['total_rooms'];
    $availableRooms = (int)$summary['available_rooms'];
    $unavailableRooms = (int)$summary['unavailable_rooms'];
}

// --------------------------------------------------
// GET ALL ROOMS
// --------------------------------------------------
$rooms = $conn->query("
    SELECT *
    FROM rooms
    ORDER BY room_id DESC
");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Rooms | Azure Coast Villa</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f0f6f5;
            color: #123b46;
            font-family: Arial, sans-serif;
        }

        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR */
        .sidebar {
            width: 300px;
            flex-shrink: 0;
            background: #103943;
            color: white;
            padding: 30px 24px;
            min-height: 100vh;
        }

        .sidebar-logo {
            font-family: Georgia, serif;
            font-size: 27px;
            margin-bottom: 65px;
            white-space: nowrap;
        }

        .sidebar-logo span {
            color: #15b7b2;
        }

        .menu-label {
            color: #a9c5c9;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 1px;
            margin: 35px 15px 18px;
        }

        .sidebar a {
            display: block;
            text-decoration: none;
            color: white;
            padding: 17px 18px;
            margin-bottom: 10px;
            border-radius: 13px;
            font-size: 16px;
            transition: 0.25s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #17aaa9;
            color: #07343b;
        }

        /* MAIN CONTENT */
        .main-content {
            flex: 1;
            min-width: 0;
            padding: 45px;
        }

        .page-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 35px;
        }

        .page-heading h1 {
            font-family: Georgia, serif;
            font-size: 43px;
            margin: 0;
            color: #103943;
        }

        .admin-badge {
            background: white;
            color: #079c9b;
            border-radius: 35px;
            padding: 18px 27px;
            font-weight: bold;
            white-space: nowrap;
        }

        .page-description {
            color: #789197;
            margin-top: 12px;
            font-size: 16px;
        }

        /* SUMMARY CARDS */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: white;
            border-radius: 24px;
            padding: 23px 27px;
            min-height: 150px;
            box-shadow: 0 8px 25px rgba(15, 57, 65, 0.04);
        }

        .summary-icon {
            font-size: 25px;
            margin-bottom: 12px;
        }

        .summary-card p {
            color: #789197;
            font-size: 14px;
            margin: 0 0 10px;
        }

        .summary-card h2 {
            color: #103943;
            font-size: 31px;
            margin: 0;
        }

        /* CONTENT CARD */
        .content-card {
            background: white;
            border-radius: 26px;
            padding: 32px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(15, 57, 65, 0.04);
        }

        .content-card h2 {
            font-family: Georgia, serif;
            color: #103943;
            font-size: 30px;
            margin: 0 0 12px;
        }

        .section-description {
            color: #789197;
            margin-bottom: 30px;
            line-height: 1.5;
        }

        /* FORM */
        .room-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 23px;
        }

        .form-group {
            min-width: 0;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 12px;
            color: #123b46;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 15px 17px;
            border: 1px solid #dce9e9;
            background: #fbfdfd;
            border-radius: 13px;
            font-size: 14px;
            font-family: Arial, sans-serif;
            color: #123b46;
            outline: none;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #13aaa9;
            box-shadow: 0 0 0 3px rgba(19, 170, 169, 0.10);
        }

        .form-group textarea {
            min-height: 115px;
            resize: vertical;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        .btn {
            display: inline-block;
            border: none;
            cursor: pointer;
            text-decoration: none;
            padding: 14px 25px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: bold;
            text-align: center;
            transition: 0.2s;
        }

        .btn-primary {
            background: #13aaa9;
            color: white;
        }

        .btn-primary:hover {
            background: #0b8f90;
            transform: translateY(-2px);
        }

        .btn-light {
            background: #eaf3f3;
            color: #123b46;
        }

        .btn-light:hover {
            background: #dceaea;
        }

        .btn-danger {
            background: #f04c60;
            color: white;
        }

        .btn-danger:hover {
            background: #d9364b;
        }

        /* TABLE */
        .table-wrap {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #e4eeee;
            border-radius: 18px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        thead th {
            background: #eaf5f4;
            color: #123b46;
            padding: 17px 12px;
            text-align: left;
            font-size: 13px;
            white-space: nowrap;
        }

        tbody td {
            padding: 17px 12px;
            border-bottom: 1px solid #edf1f1;
            font-size: 13px;
            vertical-align: middle;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tbody tr:hover {
            background: #fbfdfd;
        }

        .room-image {
            width: 90px;
            height: 75px;
            object-fit: cover;
            border-radius: 13px;
            display: block;
            background: #eaf5f4;
        }

        .room-name {
            font-weight: bold;
            color: #123b46;
            margin-bottom: 7px;
        }

        .room-type {
            color: #789197;
            font-size: 12px;
        }

        .room-price {
            color: #079e9d;
            font-weight: bold;
            white-space: nowrap;
        }

        .status-badge {
            display: inline-block;
            padding: 9px 14px;
            border-radius: 25px;
            font-size: 11px;
            font-weight: bold;
            white-space: nowrap;
        }

        .status-available {
            background: #def5e8;
            color: #16814c;
        }

        .status-unavailable {
            background: #fde5e8;
            color: #c13b4d;
        }

        .action-buttons {
            display: flex;
            gap: 7px;
            align-items: center;
        }

        .action-buttons .btn {
            padding: 10px 15px;
            font-size: 12px;
        }

        .delete-form {
            margin: 0;
        }

        .message {
            padding: 16px 20px;
            border-radius: 13px;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .success-message {
            background: #e3f7eb;
            color: #167548;
            border: 1px solid #c8edda;
        }

        .error-message {
            background: #fdebed;
            color: #b72e42;
            border: 1px solid #f5cbd1;
        }

        .empty-message {
            text-align: center;
            padding: 40px 15px;
            color: #789197;
        }

        @media (max-width: 1100px) {
            .sidebar {
                width: 240px;
            }

            .main-content {
                padding: 25px;
            }

            .summary-grid {
                gap: 12px;
            }

            .content-card {
                padding: 23px;
            }
        }

        @media (max-width: 800px) {
            .admin-layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                min-height: auto;
            }

            .sidebar-logo {
                margin-bottom: 20px;
            }

            .summary-grid {
                grid-template-columns: 1fr;
            }

            .room-form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full-width {
                grid-column: auto;
            }

            .page-heading h1 {
                font-size: 32px;
            }
        }
    </style>
</head>

<body>

<div class="admin-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="sidebar-logo">
            Azure Coast <span>Villa</span>
        </div>

        <div class="menu-label">MAIN MENU</div>

        <a href="dashboard.php">▦ Dashboard</a>

        <a href="bookings.php">▤ Manage Bookings</a>

        <a href="rooms.php" class="active">▣ Manage Rooms</a>

        <div class="menu-label">WEBSITE</div>

        <a href="../index.php">⌂ Visit Website</a>

        <a href="../logout.php">↪ Logout</a>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <div class="page-heading">

            <div>
                <h1>Manage Rooms</h1>

                <p class="page-description">
                    Add, update and manage Azure Coast Villa rooms.
                </p>
            </div>

            <div class="admin-badge">
                ✦ Administrator
            </div>

        </div>


        <!-- MESSAGES -->
        <?php if ($successMessage): ?>
            <div class="message success-message">
                <?php echo e($successMessage); ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage): ?>
            <div class="message error-message">
                <?php echo e($errorMessage); ?>
            </div>
        <?php endif; ?>


        <!-- SUMMARY CARDS -->
        <div class="summary-grid">

            <div class="summary-card">
                <div class="summary-icon">🛏️</div>
                <p>Total Rooms</p>
                <h2><?php echo $totalRooms; ?></h2>
            </div>

            <div class="summary-card">
                <div class="summary-icon">✓</div>
                <p>Available Rooms</p>
                <h2><?php echo $availableRooms; ?></h2>
            </div>

            <div class="summary-card">
                <div class="summary-icon">✕</div>
                <p>Unavailable Rooms</p>
                <h2><?php echo $unavailableRooms; ?></h2>
            </div>

        </div>


        <!-- ADD / EDIT FORM -->
        <section class="content-card" id="room-form">

            <h2>
                <?php echo $editRoom ? 'Edit Room Details' : 'Add New Room'; ?>
            </h2>

            <p class="section-description">
                <?php echo $editRoom
                    ? 'Update the selected room information below.'
                    : 'Enter the room information below.'; ?>
            </p>


            <form method="POST" action="rooms.php<?php echo $editRoom ? '?edit=' . (int)$editRoom['room_id'] : ''; ?>">

                <?php if ($editRoom): ?>
                    <input
                        type="hidden"
                        name="room_id"
                        value="<?php echo (int)$editRoom['room_id']; ?>"
                    >
                <?php endif; ?>


                <div class="room-form-grid">

                    <div class="form-group">

                        <label>Room Name</label>

                        <input
                            type="text"
                            name="room_name"
                            placeholder="Example: Luxury Family Suite"
                            value="<?php echo e($editRoom['room_name'] ?? ''); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>Room Type</label>

                        <input
                            type="text"
                            name="room_type"
                            placeholder="Example: Family Suite"
                            value="<?php echo e($editRoom['room_type'] ?? ''); ?>"
                            required
                        >

                    </div>


                    <div class="form-group full-width">

                        <label>Description</label>

                        <textarea
                            name="description"
                            placeholder="Enter room description..."
                            required
                        ><?php echo e($editRoom['description'] ?? ''); ?></textarea>

                    </div>


                    <div class="form-group">

                        <label>Price Per Night (Rs.)</label>

                        <input
                            type="number"
                            name="price_per_night"
                            min="1"
                            step="0.01"
                            placeholder="25000"
                            value="<?php echo e($editRoom['price_per_night'] ?? ''); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>Maximum Guests</label>

                        <input
                            type="number"
                            name="max_guests"
                            min="1"
                            placeholder="4"
                            value="<?php echo e($editRoom['max_guests'] ?? ''); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>Room Status</label>

                        <select name="room_status" required>

                            <option value="Available"
                                <?php echo (($editRoom['room_status'] ?? 'Available') === 'Available') ? 'selected' : ''; ?>>
                                Available
                            </option>

                            <option value="Unavailable"
                                <?php echo (($editRoom['room_status'] ?? '') === 'Unavailable') ? 'selected' : ''; ?>>
                                Unavailable
                            </option>

                        </select>

                    </div>


                    <div class="form-group">

                        <label>Room Image Filename</label>

                        <input
                            type="text"
                            name="image"
                            placeholder="premium-villa.jpg"
                            value="<?php echo e($editRoom['image'] ?? ''); ?>"
                        >

                    </div>

                </div>


                <div class="form-actions">

                    <?php if ($editRoom): ?>

                        <button
                            type="submit"
                            name="update_room"
                            class="btn btn-primary"
                        >
                            Update Room
                        </button>

                        <a href="rooms.php" class="btn btn-light">
                            Cancel
                        </a>

                    <?php else: ?>

                        <button
                            type="submit"
                            name="add_room"
                            class="btn btn-primary"
                        >
                            + Add Room
                        </button>

                    <?php endif; ?>

                </div>

            </form>

        </section>


        <!-- ALL ROOMS TABLE -->
        <section class="content-card">

            <h2>All Villa Rooms</h2>

            <p class="section-description">
                View and manage all registered rooms.
            </p>


            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Room Details</th>
                            <th>Price / Night</th>
                            <th>Max Guests</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>


                    <tbody>

                    <?php if ($rooms && $rooms->num_rows > 0): ?>

                        <?php while ($room = $rooms->fetch_assoc()): ?>

                            <?php
                                $status = $room['room_status'] ?? 'Unavailable';

                                $statusClass = (
                                    strtolower($status) === 'available'
                                ) ? 'status-available' : 'status-unavailable';

                                $imageName = trim($room['image'] ?? '');

                                // Database currently stores image filenames.
                                if ($imageName !== '') {
                                    if (strpos($imageName, 'assets/images/') === 0) {
                                        $imagePath = '../' . $imageName;
                                    } else {
                                        $imagePath = '../assets/images/' . basename($imageName);
                                    }
                                } else {
                                    $imagePath = '../assets/images/default-room.jpg';
                                }
                            ?>

                            <tr>

                                <td>
                                    <img
                                        src="<?php echo e($imagePath); ?>"
                                        alt="<?php echo e($room['room_name']); ?>"
                                        class="room-image"
                                        onerror="this.onerror=null;this.src='../assets/images/default-room.jpg';"
                                    >
                                </td>


                                <td>

                                    <div class="room-name">
                                        <?php echo e($room['room_name']); ?>
                                    </div>

                                    <div class="room-type">
                                        <?php echo e($room['room_type']); ?>
                                    </div>

                                </td>


                                <td class="room-price">
                                    Rs. <?php
                                        echo number_format(
                                            (float)$room['price_per_night'],
                                            2
                                        );
                                    ?>
                                </td>


                                <td>
                                    <?php echo (int)$room['max_guests']; ?>
                                </td>


                                <td>
                                    <span class="status-badge <?php echo $statusClass; ?>">
                                        <?php echo e($status); ?>
                                    </span>
                                </td>


                                <td>

                                    <div class="action-buttons">

                                        <a
                                            href="rooms.php?edit=<?php echo (int)$room['room_id']; ?>#room-form"
                                            class="btn btn-light"
                                        >
                                            Edit
                                        </a>


                                        <form
                                            method="POST"
                                            action="rooms.php"
                                            class="delete-form"
                                            onsubmit="return confirm('Are you sure you want to delete this room?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="room_id"
                                                value="<?php echo (int)$room['room_id']; ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="delete_room"
                                                class="btn btn-danger"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty-message">
                                No rooms found. Add your first room above.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>
