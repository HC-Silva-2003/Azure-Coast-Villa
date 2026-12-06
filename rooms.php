
<?php
require_once "includes/db.php";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Get all available rooms
$sql = "SELECT *
        FROM rooms
        WHERE room_status = 'Available'
        ORDER BY room_id ASC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Our Rooms | Azure Coast Villa</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .rooms-page {
            background: #f5f8f7;
            min-height: 100vh;
            padding: 80px 7%;
        }

        .rooms-heading {
            text-align: center;
            margin-bottom: 55px;
        }

        .rooms-heading span {
            color: #079b9b;
            letter-spacing: 4px;
            font-size: 13px;
            font-weight: bold;
        }

        .rooms-heading h1 {
            font-family: Georgia, serif;
            font-size: 48px;
            color: #12333d;
            margin: 18px 0;
        }

        .rooms-heading p {
            color: #64777b;
            font-size: 16px;
        }

        .rooms-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 30px;
            max-width: 1200px;
            margin: auto;
        }

        .room-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0,0,0,0.07);
            transition: 0.3s;
        }

        .room-card:hover {
            transform: translateY(-7px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.12);
        }

        .room-card img {
            width: 100%;
            height: 280px;
            object-fit: cover;
            display: block;
        }

        .room-info {
            padding: 28px;
        }

        .room-category {
            color: #079b9b;
            font-size: 12px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .room-info h2 {
            font-family: Georgia, serif;
            color: #12333d;
            font-size: 27px;
            margin: 12px 0;
        }

        .room-description {
            color: #64777b;
            line-height: 1.7;
            min-height: 50px;
        }

        .room-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #e7eeee;
            margin-top: 20px;
            padding-top: 20px;
            gap: 10px;
        }

        .room-price {
            color: #087f83;
            font-size: 21px;
            font-weight: bold;
        }

        .room-price small {
            display: block;
            font-size: 12px;
            color: #89989a;
            font-weight: normal;
        }

        .room-guests {
            color: #64777b;
            font-size: 14px;
        }

        .room-book-btn {
            display: inline-block;
            margin-top: 20px;
            background: #11b5b5;
            color: #07333a;
            padding: 13px 25px;
            text-decoration: none;
            border-radius: 30px;
            font-weight: bold;
            transition: 0.3s;
        }

        .room-book-btn:hover {
            background: #078b91;
            color: white;
        }

        .no-rooms {
            grid-column: 1 / -1;
            text-align: center;
            padding: 50px;
            background: white;
            border-radius: 15px;
            color: #64777b;
        }

        @media(max-width: 768px) {
            .rooms-grid {
                grid-template-columns: 1fr;
            }

            .rooms-heading h1 {
                font-size: 35px;
            }

            .rooms-page {
                padding: 50px 5%;
            }
        }
    </style>

</head>

<body>

<?php include "includes/navbar.php"; ?>

<main class="rooms-page">

    <div class="rooms-heading">

        <span>AZURE COAST ACCOMMODATION</span>

        <h1>Discover Your Perfect Stay</h1>

        <p>
            Experience comfort, luxury and beautiful coastal surroundings.
            Find the perfect room for your holiday.
        </p>

    </div>

    <div class="rooms-grid">

        <?php if ($result && $result->num_rows > 0): ?>

            <?php while ($room = $result->fetch_assoc()): ?>

                <div class="room-card">

                    <img
                        src="assets/images/<?php echo e($room['image']); ?>"
                        alt="<?php echo e($room['room_name']); ?>"
                        onerror="this.onerror=null;this.src='assets/images/room-placeholder.jpg';"
                    >

                    <div class="room-info">

                        <span class="room-category">
                            <?php echo e($room['room_type']); ?>
                        </span>

                        <h2>
                            <?php echo e($room['room_name']); ?>
                        </h2>

                        <p class="room-description">
                            <?php echo e($room['description']); ?>
                        </p>

                        <div class="room-details">

                            <div class="room-price">

                                Rs.
                                <?php echo number_format(
                                    (float)$room['price_per_night'],
                                    2
                                ); ?>

                                <small>Per Night</small>

                            </div>

                            <div class="room-guests">

                                <span>👥</span>

                                <?php echo (int)$room['max_guests']; ?>
                                Guests

                            </div>

                        </div>

                        <a
                            href="booking.php?room_id=<?php echo (int)$room['room_id']; ?>"
                            class="room-book-btn"
                        >
                            Book This Room →
                        </a>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="no-rooms">

                <h2>No Rooms Available</h2>

                <p>
                    Please check again later.
                </p>

            </div>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
