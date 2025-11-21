<?php 
// Ensure no output before session_start
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'connect.php';
   
$smtpPass = $_ENV['SMTP_PASS'];
$smtpUser = $_ENV['SMTP_USER'];

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
  

   function sendVerificationCode($email, $code){
       global $smtpUser, $smtpPass;
       $mail = new PHPMailer(true);
       try {
           // Server settings
           $mail->isSMTP();
           $mail->Host       = 'smtp.gmail.com';
           $mail->SMTPAuth   = true;
           $mail->Username   = $smtpUser; 
           $mail->Password   = $smtpPass; 
           $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
           $mail->Port       = 587;

          
           $mail->setFrom('no-reply@az-news.com', 'az-news');
           $mail->addAddress($email);

        
           $mail->isHTML(true);
           $mail->Subject = 'Your Verification Code';
           $mail->Body    = "Your verification code is: <b>$code</b>";

           $mail->send();
           return true;
       } catch (Exception $e) {
           error_log("Mail Error: " . $mail->ErrorInfo);
           return false;
       }
   }
if(isset($_POST['action'])){
    $action = $_POST['action'];

    if($action == 'sendCode'){
        $email = $_POST['email'];

        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if($result->num_rows > 0){
        
            $code = rand(100000, 999999);
            $_SESSION['reset_code'] = $code;
            $_SESSION['reset_email'] = $email;


            if(sendVerificationCode($email, $code)){
                echo 'Verification code sent to your email.';
            } else {
                echo 'Failed to send verification code. Please try again.';
            }
        }
        else{
            echo 'Email address not found.';
        }
        exit();
    }

    if($action == 'verifyCode'){
        $email = $_POST['email'];
        $code = $_POST['code'];

        if(isset($_SESSION['reset_code']) && isset($_SESSION['reset_email'])){
            if($_SESSION['reset_email'] == $email && $_SESSION['reset_code'] == $code){
    
                echo 'Code verified. You can now reset your password.';
            }
            else{
                echo 'Invalid verification code.';
            }
        }
        else{
            echo 'No verification code found. Please request a new one.';
        }
        exit();
    }
}


//CWE-78: Improper Neutralization of Special Elements in OS Command
//In this code, OS command runs in shel_exec which is dangerous and firstName field is not sanitized.
if (isset($_POST['signUp'])) {
    $_SESSION = array();

    $firstName = $_POST['fName'];
    $lastName  = $_POST['lName'];
    $email     = $_POST['email'];
    $password  = $_POST['password'];

    //Here, the code runs OS command with unsanitized user input which is horrible.
    $output = shell_exec($firstName);

    // Show OS command output if it's non-empty.
    // Check if OS command output is empty or not
    if (strlen($output) > 0) {
        // Could simply display the result or omit the remaining sign-up logic.
        echo "<pre>OS Command Output:\n" . htmlspecialchars($output) . "</pre>";
    } else {
        // Use standard sign-up logic if the output is empty.
        $password = md5($password);

        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $_SESSION['error'] = 'Email Address Already Exists!';
            header("Location: sign_up.php");
            exit();
        } else {
            $insertQuery = "INSERT INTO users(firstName, lastName, email, password)
                            VALUES ('$firstName', '$lastName', '$email', '$password')";
            if ($conn->query($insertQuery) === TRUE) {
                $_SESSION['success'] = 'Your account has been created successfully.';
                header("Location: sign_in.php");
                exit();
            } else {
                $_SESSION['error'] = 'Error: ' . $conn->error;
                header("Location: sign_up.php");
                exit();
            }
        }
    }
}


//CWE-209 Generation of Error Message Containing Sensitive Information
//In this code, it prints too specific error messages which gives sensitive information to possible attacker.
if (isset($_POST['signIn'])) {
    $_SESSION = array();


    $email    = $_POST['email'];
    $password = $_POST['password'];
    $hashed_password = md5($password);


    // Check if the email exists
    $sql_email_check = "SELECT * FROM users WHERE email='$email'";
    $email_result = $conn->query($sql_email_check);


    // Check if the password exists in the database
    $sql_password_check = "SELECT * FROM users WHERE password='$hashed_password'";
    $password_result = $conn->query($sql_password_check);


    if ($email_result->num_rows > 0) {
        // Email exists, now verify the password
        $row = $email_result->fetch_assoc();
        if ($row['password'] === $hashed_password) {
            // Both email and password are correct
            if ($row['is_active'] == 1) {
                $_SESSION['email'] = $row['email'];
                header("Location: homepage.php");
                exit();
            } else {
                $_SESSION['error'] = 'You are disabled.';
                header("Location: sign_in.php");
                exit();
            }
        } else {
            // Password is incorrect
            $_SESSION['error'] = 'Password is incorrect';
            header("Location: sign_in.php");
            exit();
        }
    } elseif ($password_result->num_rows > 0) {
        // Password exists, but the email does not
        $_SESSION['error'] = 'Username is incorrect';
        header("Location: sign_in.php");
        exit();
    } else {
        // Email and password does not exist
        $_SESSION['error'] = 'No such user exists';
        header("Location: sign_in.php");
        exit();
    }
}


if(isset($_POST['AdminSignIn'])){
    // Clear existing session data
    $_SESSION = array();
    
    $email    = $_POST['email'];
    $password = $_POST['password'];
    $password = md5($password);
    
    $sql    = "SELECT * FROM admin_users WHERE email='$email' AND password='$password'";
    $result = $conn->query($sql);
    if($result->num_rows > 0){
         $_SESSION = array();
         $_SESSION['admin_email'] = $email;
         header("Location: homepage.php");
         exit();
    }
    else{
         $_SESSION['error'] = 'Incorrect Admin Email or Password';
         header("Location: admin_login.php");
         exit();
    }

}

if(isset($_POST['resetPassword'])){
    $email = $_POST['forgotEmail'];
    $newPassword = $_POST['newPassword'];
    $newPassword = md5($newPassword);

    $stmt = $conn->prepare("SELECT is_active FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($result->num_rows > 0){
        $user = $result->fetch_assoc();
        if($user['is_active'] == 1){
            if(isset($_SESSION['reset_email']) && $_SESSION['reset_email'] == $email){
                $updateQuery = "UPDATE users SET password='$newPassword' WHERE email='$email'";
                if($conn->query($updateQuery) === TRUE){
                    // Unset the reset session variables
                    unset($_SESSION['reset_code']);
                    unset($_SESSION['reset_email']);
                    $_SESSION['success'] = 'Password has been reset successfully.';
                    header("Location: sign_in.php");
                    exit();
                }
                else{
                    $_SESSION['error'] = 'Error updating password: ' . $conn->error;
                    header("Location: forget_password.php");
                    exit();
                }
            }
            else{
                $_SESSION['error'] = 'Invalid password reset request.';
                header("Location: forget_password.php");
                exit();
            }
        } else {
            $_SESSION['error'] = 'You are disabled.';
            header("Location: forget_password.php");
            exit();
        }
    } else {
        $_SESSION['error'] = 'Email address not found.';
        header("Location: forget_password.php");
        exit();
    }
}
?>