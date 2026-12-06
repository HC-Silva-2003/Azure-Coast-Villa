
<?php
$baseUrl = "/Coastal_Villa";
require_once __DIR__ . "/includes/db.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Azure Coast Villa | Sri Lanka</title>

    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/style.css">
</head>
<body>

<!-- NAVIGATION -->
<header class="site-header">
    <a href="<?= $baseUrl ?>/index.php" class="brand">
        <span class="brand-icon">A</span>
        <span class="brand-name">Azure Coast <i>Villa</i></span>
    </a>

    <nav class="main-nav">
        <a href="<?= $baseUrl ?>/index.php" class="active">Home</a>
        <a href="#about">About</a>
        <a href="<?= $baseUrl ?>/rooms.php">Rooms</a>
        <a href="#facilities">Facilities</a>
        <a href="#gallery">Gallery</a>
        <a href="#contact">Contact</a>
    </nav>

    
<div class="header-actions">
    <a href="<?= $baseUrl ?>/login.php" class="header-login">Login</a>
    <a href="<?= $baseUrl ?>/register.php" class="header-login">Register</a>
    <a href="#booking" class="header-book">Book Now</a>
</div>

</header>

<!-- HERO -->
<main>
<section class="hero">

    <div class="hero-background"></div>
    <div class="hero-shade"></div>

    <div class="hero-container">

        <div class="hero-content">

            <div class="location-tag">
                <span class="location-dot"></span>
                SOUTHERN COAST · SRI LANKA
            </div>

            <h1>
                Your coastal escape<br>
                in <span>beautiful Sri Lanka.</span>
            </h1>

            <p class="hero-description">
                Discover peaceful moments beside the ocean.
                Experience tropical beauty, warm hospitality
                and unforgettable coastal adventures.
            </p>

            <div class="hero-actions">

                <a href="#booking" class="hero-primary">
                    Book Your Stay <span>→</span>
                </a>

                <a href="<?= $baseUrl ?>/rooms.php" class="hero-secondary">
                    Explore Rooms
                </a>

            </div>

        </div>

    </div>

    <!-- FEATURE STRIP -->
    <div class="feature-strip">

        <div class="feature-item">
            <span class="feature-icon">⌁</span>
            <div>
                <h3>Coastal Location</h3>
                <p>Near the beautiful beach</p>
            </div>
        </div>

        <div class="feature-item">
            <span class="feature-icon">☼</span>
            <div>
                <h3>Relaxing Stay</h3>
                <p>Peaceful tropical surroundings</p>
            </div>
        </div>

        <div class="feature-item">
            <span class="feature-icon">♨</span>
            <div>
                <h3>Breakfast</h3>
                <p>Fresh morning experiences</p>
            </div>
        </div>

        <div class="feature-item">
            <span class="feature-icon">⌘</span>
            <div>
                <h3>Free Wi-Fi</h3>
                <p>Stay connected, always</p>
            </div>
        </div>

        <div class="feature-item">
            <span class="feature-icon">♧</span>
            <div>
                <h3>Family Friendly</h3>
                <p>Comfort for everyone</p>
            </div>
        </div>

        <div class="feature-item">
            <span class="feature-icon">✧</span>
            <div>
                <h3>Local Experience</h3>
                <p>Discover Sri Lankan culture</p>
            </div>
        </div>

    </div>

</section>

<!-- BOOKING SECTION -->
<section class="booking-section" id="booking">

    <div class="booking-heading">
        <span class="section-eyebrow">PLAN YOUR ESCAPE</span>
        <h2>Find your perfect stay</h2>
        <p>Select your dates and discover the right room for your holiday.</p>
    </div>

    <form class="booking-box" action="<?= $baseUrl ?>/availability.php" method="GET" id="availabilityForm">

        <div class="booking-field">
            <label for="checkin">CHECK-IN</label>
            <input type="date" id="checkin" name="checkin" required>
        </div>

        <div class="booking-field">
            <label for="checkout">CHECK-OUT</label>
            <input type="date" id="checkout" name="checkout" required>
        </div>

        <div class="booking-field">
            <label for="guests">GUESTS</label>
            <select id="guests" name="guests" required>
                <option value="1">1 Guest</option>
                <option value="2" selected>2 Guests</option>
                <option value="3">3 Guests</option>
                <option value="4">4 Guests</option>
                <option value="5">5 Guests</option>
                <option value="6">6 Guests</option>
            </select>
        </div>

        <button type="submit" class="booking-submit">
            Search Availability →
        </button>

    </form>

</section>

<!-- ABOUT -->
<section class="about-section" id="about">

    <div class="about-image">
        <img
            src="https://images.unsplash.com/photo-1571896349842-33c89424de2d?auto=format&fit=crop&w=1200&q=85"
            alt="Tropical villa swimming pool">
    </div>

    <div class="about-content">

        <span class="section-eyebrow">WELCOME TO AZURE COAST</span>

        <h2>A little paradise<br>by the <span>ocean</span></h2>

        <p>
            Azure Coast Villa is a relaxing coastal retreat
            designed for travellers who appreciate comfort,
            nature and memorable experiences.
        </p>

        <p>
            Escape the everyday routine and enjoy peaceful
            surroundings, beautiful beaches and the warmth
            of Sri Lankan hospitality.
        </p>

        <a href="<?= $baseUrl ?>/rooms.php" class="about-link">
            Discover Our Rooms →
        </a>

    </div>

</section>

<!-- FACILITIES -->
<section class="facilities-section" id="facilities">

    <div class="section-heading">
        <span class="section-eyebrow">EXPERIENCE MORE</span>
        <h2>Designed for relaxation</h2>
        <p>Enjoy thoughtful facilities during your stay.</p>
    </div>

    <div class="facilities-grid">

        <div class="facility-card">
            <div class="facility-symbol">☼</div>
            <h3>Swimming Pool</h3>
            <p>Refresh yourself in a relaxing tropical environment.</p>
        </div>

        <div class="facility-card">
            <div class="facility-symbol">⌁</div>
            <h3>Free Wi-Fi</h3>
            <p>Stay connected throughout your holiday.</p>
        </div>

        <div class="facility-card">
            <div class="facility-symbol">♨</div>
            <h3>Breakfast</h3>
            <p>Start your day with delicious fresh food.</p>
        </div>

        <div class="facility-card">
            <div class="facility-symbol">♧</div>
            <h3>Tropical Garden</h3>
            <p>Relax among beautiful tropical greenery.</p>
        </div>

    </div>

</section>

<!-- GALLERY -->
<section class="gallery-section" id="gallery">

    <div class="section-heading">
        <span class="section-eyebrow">VISUAL JOURNEY</span>
        <h2>Moments at Azure Coast</h2>
    </div>

    <div class="gallery-grid">

        <div class="gallery-item gallery-large">
            <img
                src="https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1200&q=85"
                alt="Luxury villa">
        </div>

        <div class="gallery-item">
            <img
                src="https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?auto=format&fit=crop&w=900&q=85"
                alt="Villa interior">
        </div>

        <div class="gallery-item">
            <img
                src="https://images.unsplash.com/photo-1611892440504-42a792e24d32?auto=format&fit=crop&w=900&q=85"
                alt="Comfortable bedroom">
        </div>

        <div class="gallery-item">
            <img
                src="https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?auto=format&fit=crop&w=900&q=85"
                alt="Beautiful villa">
        </div>

    </div>

</section>

<!-- CALL TO ACTION -->
<section class="cta-section">

    <div class="cta-content">
        <span class="section-eyebrow">YOUR NEXT JOURNEY</span>

        <h2>Make your next holiday<br>truly <span>memorable.</span></h2>

        <p>Discover your perfect room and experience the beauty of the coast.</p>

        <a href="#booking" class="hero-primary">
            Book Your Stay →
        </a>
    </div>

</section>

</main>

<!-- FOOTER -->
<footer class="site-footer" id="contact">

    <div class="footer-main">

        <div class="footer-brand">
            <a href="<?= $baseUrl ?>/index.php" class="brand footer-logo">
                <span class="brand-icon">A</span>
                <span class="brand-name">Azure Coast <i>Villa</i></span>
            </a>

            <p>
                A peaceful coastal escape inspired by
                the beauty of Sri Lanka.
            </p>
        </div>

        <div class="footer-links">
            <h3>Explore</h3>
            <a href="<?= $baseUrl ?>/index.php">Home</a>
            <a href="#about">About</a>
            <a href="<?= $baseUrl ?>/rooms.php">Rooms</a>
            <a href="#facilities">Facilities</a>
        </div>

        <div class="footer-links">
            <h3>Guest Services</h3>
            <a href="<?= $baseUrl ?>/login.php">Guest Login</a>
            <a href="<?= $baseUrl ?>/register.php">Register</a>
            <a href="#booking">Reservations</a>
        </div>

        <div class="footer-links">
            <h3>Contact</h3>
            <p>Sri Lanka</p>
            <p>hello@azurecoastvilla.com</p>
        </div>

    </div>

    <div class="footer-bottom">
        <p>© 2026 Azure Coast Villa. All rights reserved.</p>
        <p>Designed for a beautiful coastal experience.</p>
    </div>

</footer>

<script>
// Set today's date as the earliest available check-in date.
document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("availabilityForm");
    const checkin = document.getElementById("checkin");
    const checkout = document.getElementById("checkout");

    if (!form || !checkin || !checkout) return;

    const today = new Date();
    const localToday = new Date(today.getTime() - today.getTimezoneOffset() * 60000)
        .toISOString().split("T")[0];

    checkin.min = localToday;
    checkout.min = localToday;

    checkin.addEventListener("change", function () {
        if (checkin.value) {
            checkout.min = checkin.value;
            if (checkout.value && checkout.value <= checkin.value) {
                checkout.value = "";
            }
        } else {
            checkout.min = localToday;
        }
    });

    form.addEventListener("submit", function (event) {
        if (!checkin.value || !checkout.value) {
            event.preventDefault();
            alert("Please select both check-in and check-out dates.");
            return;
        }

        if (checkin.value < localToday || checkout.value <= checkin.value) {
            event.preventDefault();
            alert("Please select valid dates. Check-out must be after check-in.");
            return;
        }
    });
});
</script>

<script src="<?= $baseUrl ?>/assets/js/script.js"></script>

</body>
</html>
