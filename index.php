<?php
session_start();
require_once 'functions.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Step 1: Email Submission
    if (isset($_POST['email'])) {
        $email = trim($_POST['email']);
        $_SESSION['email'] = $email;
        $code = generateVerificationCode();
        sendVerificationEmail($email, $code); // uses default type 'subscribe'
        $message = "📨 Verification code sent to $email";
    }

    // Step 2: Code Verification using verifyCode()
    if (isset($_POST['verification_code']) && isset($_SESSION['email'])) {
        $email = $_SESSION['email'];
        $userCode = trim($_POST['verification_code']);

        if (verifyCode($email, $userCode, 'subscribe')) {
            registerEmail($email);
            sendXKCDUpdatesToSingleUser($email);
            $path = __DIR__ . "/pending_verifications/" . urlencode($email) . "_subscribe.txt";
            if (file_exists($path)) {
                unlink($path);
            }
            unset($_SESSION['email']);
            $message = "✅ Email $email registered successfully.";
        } else {
            $message = "❌ Invalid verification code.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>XKCD Comic Subscription</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f2f3f7;
            max-width: 500px;
            margin: 50px auto;
            padding: 30px;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            color: #2c3e50;
        }

        form {
            margin-bottom: 20px;
        }

        label {
            font-weight: bold;
        }

        input[type="email"],
        input[type="text"] {
            width: 100%;
            padding: 12px;
            margin: 10px 0 20px;
            border: 1px solid #ccc;
            border-radius: 8px;
        }

        button {
            background-color: #3498db;
            color: #fff;
            padding: 10px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            width: 100%;
        }

        button:hover {
            background-color: #2980b9;
        }

        p {
            font-size: 16px;
            color: #2d3436;
            text-align: center;
        }

        strong {
            display: block;
            margin-bottom: 10px;
        }

        .message-success {
            color: green;
        }

        .message-error {
            color: red;
        }
    </style>
</head>
<body>
    <h2>📬 XKCD Comic Subscription</h2>

    <?php if (!empty($message)) {
        $class = strpos($message, '✅') !== false ? 'message-success' : 'message-error';
        echo "<p class=\"$class\"><strong>$message</strong></p>";
    } ?>

    <form method="POST">
        <label for="email">Email Address:</label>
        <input type="email" name="email" placeholder="Enter your email" required>
        <button id="submit-email">Send Verification Code</button>
    </form>

    <form method="POST">
        <label for="verification_code">Verification Code:</label>
        <input type="text" name="verification_code" maxlength="6" placeholder="Enter code" required>
        <button id="submit-verification">Verify & Subscribe</button>
    </form>
</body>
</html>