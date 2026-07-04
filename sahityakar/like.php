<?php
session_start();
include("db.php");

header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])){
    echo json_encode(['success' => false, 'error' => 'not_logged_in']);
    exit();
}

if(!isset($_POST['post_id']) || !is_numeric($_POST['post_id'])){
    echo json_encode(['success' => false, 'error' => 'invalid_post']);
    exit();
}

$user_id = intval($_SESSION['user_id']);
$post_id = intval($_POST['post_id']);

$check = mysqli_query($conn,
    "SELECT id FROM likes WHERE user_id = $user_id AND post_id = $post_id"
);

if(mysqli_num_rows($check) > 0){
    mysqli_query($conn, "DELETE FROM likes WHERE user_id = $user_id AND post_id = $post_id");
    $liked = false;
} else {
    mysqli_query($conn, "INSERT INTO likes (user_id, post_id) VALUES ($user_id, $post_id)");
    $liked = true;
}

$count_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM likes WHERE post_id = $post_id");
$count = mysqli_fetch_assoc($count_result)['total'];

echo json_encode(['success' => true, 'liked' => $liked, 'count' => $count]);
exit();
?>