<?php
session_start();
include 'connect.php';

// This is an example of CWE-601: URL Redirection to Untrusted Site ('Open Redirect')
// WARNING: This code is intentionally vulnerable for educational purposes
// The vulnerability allows attackers to redirect users to malicious websites

$redirect_url = isset($_GET['url']) ? $_GET['url'] : 'homepage.php';

// VULNERABLE REDIRECT: No validation of destination URL
// Example of how it can be exploited:
// http://yoursite.com/redirect.php?url=https://malicious-site.com
header("Location: " . $redirect_url);
exit();
?>