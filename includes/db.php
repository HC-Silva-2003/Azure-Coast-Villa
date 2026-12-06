<?php
$host = getenv("DB_HOST") ?: "127.0.0.1";
$username = getenv("DB_USER") ?: "coastal_villa_app";
$password = getenv("DB_PASSWORD");
$database = getenv("DB_NAME") ?: "coastal_villa_db";
$port = (int)(getenv("DB_PORT") ?: 3306);

if ($password === false || trim($password) === '') {
    http_response_code(500);
    die("Database password is not configured.");
}

mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli($host, $username, $password, $database, $port);
if ($conn->connect_error) {
    http_response_code(500);
    die("Database connection failed. Check the settings in includes/db.php.");
}
$conn->set_charset("utf8mb4");
?>
