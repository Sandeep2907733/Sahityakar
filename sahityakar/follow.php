<?php
session_start();
include("db.php");

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'not_logged_in']);
    exit;
}

$follower_id  = intval($_SESSION['user_id']);
$following_id = intval($_POST['author_id'] ?? 0);

if ($following_id <= 0 || $following_id === $follower_id) {
    echo json_encode(['success' => false, 'error' => 'invalid']);
    exit;
}

// Get the author's username for the toast message
$uq = mysqli_query($conn, "SELECT username FROM users WHERE id='$following_id'");
$author = mysqli_fetch_assoc($uq);
if (!$author) {
    echo json_encode(['success' => false, 'error' => 'user_not_found']);
    exit;
}

// Check if already following
$check = mysqli_query($conn,
    "SELECT id FROM followers WHERE follower_id='$follower_id' AND following_id='$following_id'"
);

if (mysqli_num_rows($check) > 0) {
    // Unfollow
    mysqli_query($conn,
        "DELETE FROM followers WHERE follower_id='$follower_id' AND following_id='$following_id'"
    );
    echo json_encode([
        'success'   => true,
        'following' => false,
        'username'  => $author['username']
    ]);
} else {
    // Follow
    mysqli_query($conn,
        "INSERT INTO followers (follower_id, following_id) VALUES ('$follower_id', '$following_id')"
    );
    echo json_encode([
        'success'   => true,
        'following' => true,
        'username'  => $author['username']
    ]);
}