<?php
session_start();
require_once 'functions.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Step 1: User submits email to unsubscribe
    if (isset($_POST['unsubscribe_email'])) {
        $email = trim($_POST['unsubscribe_email']);
        $_SESSION['unsubscribe_email'] = $email;
        $code = generateVerificationCode();
        sendVerificationEmail($email, $code, 'unsubscribe');
        $message = "📨 Unsubscribe code sent to $email";
    }

    // Step 2: User enters verification code
    if (isset($_POST['verification_code']) && isset($_SESSION['unsubscribe_email'])) {
        $email = $_SESSION['unsubscribe_email'];
        $userCode = trim($_POST['verification_code']);

        if (verifyCode($email, $userCode, 'unsubscribe')) {
            unsubscribeEmail($email);
            $path = __DIR__ . "/pending_verifications/" . urlencode($email) . "_unsubscribe.txt";
            if (file_exists($path)) unlink($path);
            $message = "✅ $email unsubscribed successfully.";
            unset($_SESSION['unsubscribe_email']);
        } else {
            $message = "❌ Invalid verification code.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Unsubscribe | XKCD Comics</title>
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
            color: #c0392b;
        }

        form {
            margin-bottom: 25px;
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
            background-color: #e74c3c;
            color: #fff;
            padding: 10px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            width: 100%;
        }

        button:hover {
            background-color: #c0392b;
        }

        p {
            font-size: 16px;
            color: #2d3436;
            text-align: center;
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
    <h2>📭 Unsubscribe from XKCD Comics</h2>

    <?php if (!empty($message)) {
        $class = strpos($message, '✅') !== false ? 'message-success' : 'message-error';
        echo "<p class=\"$class\"><strong>$message</strong></p>";
    } ?>

    <form method="POST">
        <label for="unsubscribe_email">Email Address:</label>
        <input type="email" name="unsubscribe_email" required placeholder="Enter your email">
        <button id="submit-unsubscribe">Unsubscribe</button>
    </form>

    <form method="POST">
        <label for="verification_code">Verification Code:</label>
        <input type="text" name="verification_code" maxlength="6" required placeholder="Enter verification code">
        <button id="submit-verification">Verify</button>
    </form>
</body>
</html>