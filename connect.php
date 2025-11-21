<?php
require 'vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

$pass = $_ENV['DB_PASS'];
$user = $_ENV['DB_USER'];
$host = $_ENV['DB_HOST'];
$db = $_ENV['DB_NAME'];

$smtpPass = $_ENV['SMTP_PASS'];
$smtpUser = $_ENV['SMTP_USER'];

$conn=new mysqli($host,$user,$pass,$db);
if($conn->connect_error){
    echo "Failed to connect DB".$conn->connect_error;
}
?>