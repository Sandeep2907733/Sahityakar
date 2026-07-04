<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include("../db.php");

if(!$conn){
    die("Database connection failed: " . mysqli_connect_error());
}

$message = "";

/*
========================
ADMIN REGISTRATION
========================
*/
if(isset($_POST['register'])){

    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    if(empty($username) || empty($email) || empty($password)){
        $message = "All fields are required!";
    }
    elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $message = "Invalid email format!";
    }
    else {

        // check duplicate username or email
        $check = mysqli_query(
            $conn,
            "SELECT * FROM admin 
             WHERE username='$username' OR email='$email'"
        );

        if(mysqli_num_rows($check) > 0){
            $message = "Username or Email already exists!";
        } else {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $insert = mysqli_query(
                $conn,
                "INSERT INTO admin(username, email, password)
                 VALUES('$username', '$email', '$hash')"
            );

            if($insert){
                $message = "Admin registered successfully! Now login.";
            } else {
                $message = "Registration failed!";
            }
        }
    }
}

/*
========================
ADMIN LOGIN
========================
*/
if(isset($_POST['login'])){

    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    if(empty($username) || empty($password)){
        $message = "All fields are required!";
    }
    else {

        $query = mysqli_query(
            $conn,
            "SELECT * FROM admin WHERE username='$username'"
        );

        if(mysqli_num_rows($query) == 1){

            $admin = mysqli_fetch_assoc($query);

            if(password_verify($password, $admin['password'])){

                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];

                header("Location:index.php");
                exit();

            } else {
                $message = "Wrong password!";
            }

        } else {
            $message = "Admin not found!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Auth - Sahityakar</title>

    <link rel="stylesheet" href="../css/style.css">

    <style>
        body{
            font-family: Arial;
            background:#f5f5f5;
        }

        .auth-box{
            width:400px;
            margin:80px auto;
            background:white;
            padding:25px;
            border-radius:12px;
            box-shadow:0 5px 20px rgba(0,0,0,0.1);
        }

        h2{
            text-align:center;
            margin-bottom:20px;
        }

        input{
            width:100%;
            padding:10px;
            margin:8px 0;
            border:1px solid #ddd;
            border-radius:8px;
        }

        button{
            width:100%;
            padding:10px;
            margin-top:10px;
            border:none;
            border-radius:8px;
            background:#5b21b6;
            color:white;
            cursor:pointer;
        }

        .message{
            text-align:center;
            color:red;
            margin-bottom:10px;
        }

        .tabs{
            display:flex;
            justify-content:space-between;
            margin-bottom:15px;
        }

        .tabs button{
            width:48%;
            background:#eee;
            color:#000;
        }

        .tabs button.active{
            background:#5b21b6;
            color:white;
        }
    </style>
</head>

<body>

<div class="auth-box">

    <h2>Admin Panel</h2>

    <p class="message"><?php echo $message; ?></p>

    <div class="tabs">
        <button onclick="showLogin()" id="loginBtn" class="active">Login</button>
        <button onclick="showRegister()" id="registerBtn">Register</button>
    </div>

    <!-- LOGIN FORM -->
    <form method="POST" id="loginForm">

        <input type="text" name="username" placeholder="Username">

        <input type="password" name="password" placeholder="Password">

        <button type="submit" name="login">Login</button>

    </form>

    <!-- REGISTER FORM -->
    <form method="POST" id="registerForm" style="display:none;">

        <input type="text" name="username" placeholder="Create Username">

        <input type="email" name="email" placeholder="Email">

        <input type="password" name="password" placeholder="Create Password">

        <button type="submit" name="register">Register</button>

    </form>

</div>

<script>
function showLogin(){
    document.getElementById("loginForm").style.display = "block";
    document.getElementById("registerForm").style.display = "none";

    document.getElementById("loginBtn").classList.add("active");
    document.getElementById("registerBtn").classList.remove("active");
}

function showRegister(){
    document.getElementById("loginForm").style.display = "none";
    document.getElementById("registerForm").style.display = "block";

    document.getElementById("registerBtn").classList.add("active");
    document.getElementById("loginBtn").classList.remove("active");
}
</script>

</body>
</html>