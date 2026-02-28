<?php
session_start();
include "db.php"; // your database connection
require_once "send_mail.php"; // include your PHPMailer helper

$error = "";
$success = "";

// Initialize variables to remember input
$school_id = "";
$full_name = "";
$email = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $school_id = trim($_POST['school_id']);
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($school_id) || empty($full_name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
        $password = "";
        $confirm_password = "";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        if (!$stmt) die("Prepare failed: " . $conn->error);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Email already registered.";
            $password = "";
            $confirm_password = "";
        } else {
            // Insert new user
            $stmt_insert = $conn->prepare("INSERT INTO users (school_id, full_name, email, password) VALUES (?, ?, ?, ?)");
            if (!$stmt_insert) die("Prepare failed: " . $conn->error);
            $stmt_insert->bind_param("ssss", $school_id, $full_name, $email, $hashed_password);

            if ($stmt_insert->execute()) {
                // Send welcome email to the user
                $emailResult = sendWelcomeEmail($email, $full_name);
                if (!$emailResult['ok']) error_log("Welcome email failed: " . $emailResult['error']);

                // Notify admin about new registration
                send_mail(
                    'shanedeneese@gmail.com',
                    'Admin',
                    'New Library Registration',
                    "<p>New user registered:</p>
                    <ul>
                        <li>Full Name: {$full_name}</li>
                        <li>School ID: {$school_id}</li>
                        <li>Email: {$email}</li>
                    </ul>"
                );

                $success = "Account created successfully! <a href='signin.php'>Sign In</a>";
                $school_id = $full_name = $email = $password = $confirm_password = "";
            } else {
                $error = "Error: " . $stmt_insert->error;
            }

            $stmt_insert->close();
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>CCST Library System | Sign Up</title>
<style>
    * { box-sizing: border-box; font-family: Arial, sans-serif; }
    body { margin: 0; background: #2fa4f5; display: flex; align-items: center; justify-content: center; height: 100vh; }
    .container { background: #fff; width: 420px; border-radius: 12px; padding: 25px 20px; text-align: center; box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
    .logo img { width: 90px; margin-bottom: 10px; }
    h2 { margin: 5px 0 15px; }
    .form-box { background: #f0f0f0; border-radius: 12px; padding: 20px; }
    .form-box h3 { margin-bottom: 5px; }
    .form-box p { font-size: 13px; color: #555; margin-bottom: 15px; }
    input { width: 100%; padding: 10px; margin-bottom: 10px; border-radius: 6px; border: none; outline: none; }
    .checkbox { display: flex; align-items: center; font-size: 12px; margin-bottom: 10px; color: #444; }
    .checkbox input { width: auto; margin-right: 6px; }
    button { width: 100%; padding: 10px; background: #2fa4f5; border: none; border-radius: 6px; color: white; font-weight: bold; cursor: pointer; }
    button:hover { background: #1e90e0; }
    .link { font-size: 12px; margin-top: 10px; }
    .link a { color: #2fa4f5; text-decoration: none; font-weight: bold; }
    .error { color: red; margin-bottom: 10px; }
    .success { color: green; margin-bottom: 10px; }
</style>
</head>
<body>

<div class="container">
    <div class="logo">
        <img src="logo.png" alt="CCST Logo">
    </div>

    <h2>CCST Library System</h2>

    <div class="form-box">
        <h3>Sign Up</h3>
        <p>Create a new account</p>

        <?php if($error) { echo "<div class='error'>$error</div>"; } ?>
        <?php if($success) { echo "<div class='success'>$success</div>"; } ?>

        <form method="POST" action="">
            <input type="text" name="school_id" placeholder="School ID" value="<?php echo htmlspecialchars($school_id); ?>" required>
            <input type="text" name="full_name" placeholder="Full Name" value="<?php echo htmlspecialchars($full_name); ?>" required>
            <input type="email" name="email" placeholder="Email Address" value="<?php echo htmlspecialchars($email); ?>" required>
            <input type="password" name="password" placeholder="Password" value="" required>
            <input type="password" name="confirm_password" placeholder="Confirm Password" value="" required>
            <button type="submit">SIGN UP</button>
        </form>

        <div class="link">
            Already have an account? <a href="signin.php">Sign In</a>
        </div>
    </div>
</div>

</body>
</html>