<?php
session_start(); 
require 'connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
    *{
        margin:0;
        padding:0;
        box-sizing:border-box;
        font-family:"poppins",sans-serif;
    }
    body{
        background-color: #f0f2f5;
        background: #f0f2f5;
    }
    .container{
        background: #fff;
        width: 450px;
        padding: 1.5rem;
        margin: 50px auto;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        transition: opacity 0.5s ease;
    }
    form{
        margin:0 2rem;
    }
    .form-title{
        font-size:1.5rem;
        font-weight:bold;
        text-align:center;
        padding:1.3rem;
        margin-bottom:0.4rem;
    }
    input{
        color:inherit;
        width:100%;
        background-color:transparent;
        border:none;
        border-bottom:1px solid #757575;
        padding-left:1.5rem;
        font-size:15px;
    }
    .input-group{
        padding:1% 0;
        position:relative;
    }
    .input-group i{
        position:absolute;
        color:black;
    }
    input:focus{
        background-color: transparent;
        outline: transparent;
        border-bottom: 2px solid #007bff;
    }
    input::placeholder{
        color:transparent;
    }
    label{
        color:#757575;
        position:relative;
        left:1.2em;
        top:-1.3em;
        cursor:auto;
        transition:0.3s ease all;
    }
    input:focus~label,input:not(:placeholder-shown)~label{
        top:-3em;
        color: #007bff;
        font-size:15px;
    }
    .btn{
        font-size:1.1rem;
        padding:8px 0;
        border-radius:5px;
        outline:none;
        border:none;
        width:100%;
        background: #007bff;
        color:white;
        cursor:pointer;
        transition:0.9s;
        margin-top: 1rem;
    }
    .btn:hover{
        background: #0056b3;
    }
    .links{
        text-align: center;
        margin-top: 1rem;
    }
    .links a{
        color: #007bff;
        text-decoration: none;
    }
    .links a:hover{
        text-decoration: underline;
    }
    </style>
</head>
<body>



     <?php
    if (isset($_SESSION['error'])) {
        echo "<div style='color: red; text-align: center; margin: 10px 0;'>" . $_SESSION['error'] . "</div>";
        unset($_SESSION['error']); // Clear the error message
    }

    if (isset($_SESSION['success'])) {
        echo "<div style='color: green; text-align: center; margin: 10px 0;'>" . $_SESSION['success'] . "</div>";
        unset($_SESSION['success']); // Clear the success message
    }
    
    ?>
    <div class="container">
        <div class="form-title">Sign Up</div>
        <form method="post" action="backend_register.php">
            <div class="input-group">
                <i class="fas fa-user"></i>
                <input type="text" name="fName" placeholder="First Name" required>
                <label>First Name</label>
            </div>
            <div class="input-group">
                <i class="fas fa-user"></i>
                <input type="text" name="lName" placeholder="Last Name" required>
                <label>Last Name</label>
            </div>
            <div class="input-group">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" placeholder="Email" required>
                <label>Email</label>
            </div>
            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="Password" required>
                <label>Password</label>
            </div>
            <button type="submit" name="signUp" class="btn">Sign Up</button>
            <div class="links">
                <p>Already have an account? <a href="sign_in.php">Sign In</a></p>
            </div>
        </form>
    </div>
</body>
</html>
