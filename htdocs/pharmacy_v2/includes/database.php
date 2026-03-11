<?php
// Database credentials
$host = 'mysql';
$username = 'root';
$password = 'root';
$database = 'test';

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// keep connection open for page lifecycle

// set charset
if (! $conn->set_charset('utf8mb4')) {
    // charset set failed, but continue
}

