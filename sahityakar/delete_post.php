<?php
session_start();
include("db.php");

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Validate post ID
if(!isset($_GET['id']) || !is_numeric($_GET['id'])){
    header("Location: profile.php");
    exit();
}

$post_id = (int)$_GET['id'];

// Fetch post — must belong to logged-in user
$post_query = mysqli_query($conn,
    "SELECT * FROM posts WHERE id='$post_id' AND user_id='$user_id'"
);

if(mysqli_num_rows($post_query) === 0){
    // Post not found or doesn't belong to user
    header("Location: profile.php");
    exit();
}

$post = mysqli_fetch_assoc($post_query);

// Delete the post image from disk (if any)
if(!empty($post['image'])){
    $image_path = "uploads/posts/" . $post['image'];
    if(file_exists($image_path)){
        unlink($image_path);
    }
}

// Delete the post from the database
mysqli_query($conn, "DELETE FROM posts WHERE id='$post_id' AND user_id='$user_id'");

// Redirect back to profile
header("Location: profile.php?deleted=1");
exit();
?>