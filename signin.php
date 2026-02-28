<?php
session_start();
include "db.php"; // database connection
require_once "send_mail.php"; // include your PHPMailer helper

$error = "";
$success = "";
$show_reset_form = false; 

// --- Handle Sign In ---
if (isset($_POST['signin'])) {
    $school_id  = trim($_POST['school_id']);  
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT * FROM users WHERE school_id = ?");
    $stmt->bind_param("s", $school_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user['password'])) {
            $_SESSION['school_id'] = $user['school_id'];
            $_SESSION['full_name'] = $user['full_name'];

            // Send login notice email (optional)
            sendLoginNoticeEmail($user['email'], $user['full_name'], $_SERVER['REMOTE_ADDR']);

            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "User ID not found.";
    }
    $stmt->close();
}

// --- Handle Reset Password ---
if (isset($_POST['reset'])) {
    $new_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $school_id_reset = $_POST['school_id_reset'];

    if (empty($new_password) || empty($confirm_password)) {
        $error = "All fields are required.";
        $show_reset_form = true;
    } elseif ($new_password !== $confirm_password) {
        $error = "Passwords do not match.";
        $show_reset_form = true;
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE school_id = ?");
        $stmt->bind_param("ss", $hashed_password, $school_id_reset);

        if ($stmt->execute()) {
            $success = "Password updated successfully!";
            $show_reset_form = false;

            // Fetch user info for email
            $stmt_user = $conn->prepare("SELECT full_name, email FROM users WHERE school_id = ?");
            $stmt_user->bind_param("s", $school_id_reset);
            $stmt_user->execute();
            $result_user = $stmt_user->get_result();
            if ($user_email = $result_user->fetch_assoc()) {
                // Send email to user
                send_mail(
                    $user_email['email'],
                    $user_email['full_name'],
                    'CCST Library Password Reset',
                    "<p>Hello <strong>{$user_email['full_name']}</strong>,</p>
                     <p>Your password has been successfully reset. If you did not perform this action, please contact the library administrator immediately.</p>
                     <p>Time: " . date('F d, Y h:i A') . "</p>"
                );

                // Optional: notify admin
                send_mail(
                    'shanedeneese@gmail.com',
                    'Admin',
                    'User Password Reset',
                    "<p>User <strong>{$user_email['full_name']}</strong> (School ID: {$school_id_reset}) has reset their password.</p>
                     <p>Time: " . date('F d, Y h:i A') . "</p>"
                );
            }
            $stmt_user->close();
        } else {
            $error = "Error: " . $stmt->error;
            $show_reset_form = true;
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>CCST Library System | Sign In</title>
<style>
* { box-sizing: border-box; font-family: Arial, sans-serif; }
body { margin: 0; background: #2fa4f5; display: flex; justify-content: center; align-items: center; height: 100vh; }
.container { background: #fff; width: 420px; border-radius: 12px; padding: 25px 20px; text-align: center; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2); position: relative; }
.logo img { width: 90px; margin-bottom: 10px; }
h2 { margin: 5px 0 15px; }
.form-box { background: #e0e0e0; border-radius: 12px; padding: 20px; text-align: center; }
.form-box p { font-size: 13px; color: #555; margin-bottom: 15px; }
input { width: 100%; padding: 10px; margin-bottom: 10px; border-radius: 6px; border: 1px solid #ccc; outline: none; background-color: #fff; color: #000; font-size: 14px; }
button { width: 100%; padding: 10px; background: #2fa4f5; border: none; border-radius: 6px; color: white; font-weight: bold; cursor: pointer; font-size: 14px; margin-top: 5px; }
button:hover { background: #1e90e0; }
a { color: #2fa4f5; text-decoration: none; cursor: pointer; font-weight: bold; }
.error { color: red; font-size: 13px; margin-bottom: 10px; }
.toast { position: absolute; top: 10px; left: 50%; transform: translateX(-50%); background: green; color: #fff; padding: 10px 20px; border-radius: 8px; font-size: 14px; display: none; z-index: 100; }
.checkbox { display: flex; align-items: center; font-size: 12px; margin-bottom: 10px; gap: 5px; }
.checkbox input { width: auto; height: auto; margin: 0; }
</style>
</head>
<body>

<div class="container">
    <div class="logo">
        <img src="logo.png" alt="CCST Logo">
    </div>

    <h2>CCST Library System</h2>

    <?php if($error) echo "<div class='error'>$error</div>"; ?>
    <?php if($success) echo "<div class='toast' id='toast'>$success</div>"; ?>

    <!-- Sign In Form -->
    <div class="form-box">
        <p>Sign In to your account</p>
        <form method="POST" id="signin-form" style="<?php echo $show_reset_form?'display:none;':''; ?>">
            <input type="text" name="school_id" placeholder="School ID" required>
            <input type="password" name="password" id="password" placeholder="Password" required>

            <div style="display:flex; justify-content:space-between; align-items:center; font-size:12px; margin-bottom:10px;">
                <label class="checkbox">
                    <input type="checkbox" onclick="togglePassword()">
                    Show Password
                </label>
                <a onclick="showResetForm()">Forgot Password?</a>
            </div>

            <button type="submit" name="signin">SIGN IN</button>
            <p style="margin-top:10px;">Don’t have an account? <a href="signup.php">Sign Up</a></p>
        </form>

        <!-- Reset Password Form -->
        <form method="POST" id="reset-form" style="<?php echo $show_reset_form?'display:block;':'display:none;'; ?>">
            <input type="hidden" name="school_id_reset" value="<?php echo isset($school_id)?htmlspecialchars($school_id):''; ?>">
            <input type="password" name="password" placeholder="New Password" required>
            <input type="password" name="confirm_password" placeholder="Confirm Password" required>
            
            <button type="submit" name="reset">Reset Password</button>
            <button type="button" onclick="returnToSignIn()" style="background:#2fa4f5; color:#fff;">Return to Sign In</button>
        </form>
    </div>
</div>

<script>
function togglePassword() {
    const pass = document.getElementById("password");
    pass.type = pass.type === "password" ? "text" : "password";
}

function showResetForm() {
    document.getElementById('signin-form').style.display = 'none';
    document.getElementById('reset-form').style.display = 'block';
}

function returnToSignIn() {
    document.getElementById('reset-form').style.display = 'none';
    document.getElementById('signin-form').style.display = 'block';
}

// Show toast if password updated
<?php if($success): ?>
const toast = document.getElementById("toast");
toast.style.display = "block";
setTimeout(()=>{ toast.style.display = "none"; }, 3000);
<?php endif; ?>
</script>

</body>
</html>