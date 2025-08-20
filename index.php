<?php
ob_start();    
session_start();
function generateCaptchaText($length = 6) {
    return substr(str_shuffle("ABCDEFGHJKLMNPQRSTUVWXYZ23456789"), 0, $length);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (!isset($_SESSION['captcha_text']) || isset($_GET['regen_captcha'])) {
        $_SESSION['captcha_text'] = generateCaptchaText();
    }
}
include 'db_connect.php';

if (isset($_POST['login'])) {
$identifier = $_POST['identifier'];
    $password = $_POST['password'];
    $enteredCaptcha = $_POST['captcha'] ?? '';

    if (strcasecmp($enteredCaptcha, $_SESSION['captcha_text']) !== 0) {
        $error_message = "Invalid CAPTCHA entered.";
        $_SESSION['captcha_text'] = generateCaptchaText();
    } else {
$stmt = $conn->prepare("SELECT id, name, profession, mandal, password FROM users WHERE email = ? OR phone = ?");
$stmt->bind_param("ss", $identifier, $identifier);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['profession'] = $user['profession'];
$_SESSION['captcha_text'] = generateCaptchaText();

$profession = strtolower(trim($user['profession']));

// Set mandals based on profession
if ($profession === 'thasildar') {
    if (empty($user['mandal'])) {
        die("❌ Thasildar mandal is missing in the users table. Please contact admin.");
    }
    $_SESSION['mandals'] = [$user['mandal']];
} elseif ($profession === 'rdo') {
    $rdo_mandals_stmt = $conn->prepare("SELECT mandal_name FROM rdo_mandals WHERE rdo_id = ?");
    $rdo_mandals_stmt->bind_param("i", $user['id']);
    $rdo_mandals_stmt->execute();
    $rdo_result = $rdo_mandals_stmt->get_result();

    $mandals = [];
    while ($row = $rdo_result->fetch_assoc()) {
        $mandals[] = $row['mandal_name'];
    }

    if (empty($mandals)) {
        die("❌ No mandals assigned to this RDO. Please contact admin.");
    }

    $_SESSION['mandals'] = $mandals;
    $rdo_mandals_stmt->close();
} else {
    // Collector or general user — optionally load all mandals if needed
    $_SESSION['mandals'] = [];
}
                switch ($profession) {
case 'collector': header("Location: login_success.php?role=collector"); break;
case 'rdo': header("Location: login_success.php?role=rdo"); break;
case 'thasildar': header("Location: login_success.php?role=thasildar"); break;
default: header("Location: login_success.php?role=user"); break;                }
                exit();
            }
             else {
                $error_message = "Invalid email or password.";
            }
        } else {
            $error_message = "No user found with that email.";
        }
        $_SESSION['captcha_text'] = generateCaptchaText();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - District Collectorate</title>
    <style>
body {
    font-family: Arial, sans-serif;
    background: #f2f2f2;
    margin: 0;
    padding: 0;
    overflow: hidden;
    height: 100vh;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 40px;
    background-color: #fff;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    position: relative;
}

.header img {
    max-height: 100px;
    width: auto;
}

.header-title {
    position: absolute;
    left: 50%;
    transform: translateX(-50%);
    font-size: 32px;
    font-weight: bold;
    color: blue;
    white-space: nowrap;
}

.main-content {
    display: flex;
    height: calc(100vh - 150px);
}

.left-image {
    flex: 7;
    background: url('ECourts Images/BG.jpeg') no-repeat center center;
    background-size: contain;
    background-color: #e8e8e8;
}

.login-form {
    flex: 3;
    background-color: #ffffff;
    padding: 30px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    box-shadow: -3px 0 5px rgba(0,0,0,0.1);
}

.login-form h2 {
    text-align: center;
    margin-bottom: 20px;
}

.login-form form {
    display: flex;
    flex-direction: column;
}

.password-wrapper {
    position: relative;
    width: 100%;
    max-width: 100%;
}

.password-wrapper input {
    width: 100%;
    padding-right: 40px;
    height: 40px;
    box-sizing: border-box;
    font-size: 16px;
}

.lock-icon {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 18px;
    cursor: pointer;
    user-select: none;
}

.login-form input[type="email"],
.login-form input[type="password"],
.login-form input[type="text"] {
    padding: 10px;
    margin: 10px 0;
    border-radius: 4px;
    border: 1px solid #ccc;
}

.login-form button {
    padding: 10px;
    margin-top: 10px;
    background-color: #007bff;
    color: white;
    font-weight: bold;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

.login-form button:hover {
    background-color: #0056b3;
}

.captcha-container {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 10px 0;
}

.captcha-box {
    font-weight: bold;
    font-size: 20px;
    background: #eee;
    padding: 10px 15px;
    border-radius: 4px;
}

.error {
    color: red;
    text-align: center;
}

/*  Responsive Styles */
@media (max-width: 768px) {
    body {
        overflow: auto;
        height: auto;
    }

    .header {
        flex-direction: column;
        text-align: center;
        padding: 10px;
        gap: 10px;
    }

    .header-title {
        position: static;
        transform: none;
        margin: 5px 0;
        font-size: 20px;
    }

    .header img {
        max-height: 80px;
    }

    .main-content {
        flex-direction: column;
        height: auto;
    }

    .left-image {
        height: 200px;
        background-size: cover;
    }

    .login-form {
        padding: 20px;
        box-shadow: none;
    }

    .captcha-box {
        font-size: 16px;
    }
}

    </style>
</head>
<body>

<div class="header">
    <img src="ECourts Images/rangareddy_district.png" alt="District Image">
    <div class="header-title">DISTRICT COLLECTOR RANGAREDDY</div>
    <img src="ECourts Images/CM_photo.png" alt="CM Photo">
</div>

    <div class="main-content">
        <div class="left-image"></div>

        <div class="login-form">
            <h2>Login</h2>
            <?php if (isset($error_message)) echo "<div class='error'>$error_message</div>"; $email_cookie = $_COOKIE['remember_email'] ?? '';
$password_cookie = $_COOKIE['remember_password'] ?? '';?>
            
 <form method="POST">
<input type="text" name="identifier" placeholder="Email or Phone" required>

<div class="password-wrapper">
    <input type="password" name="password" id="password" placeholder="Password" required>
    <span id="togglePassword" class="lock-icon">🔒</span>
</div>
                <div class="captcha-container">
                    <div class="captcha-box"><?php echo $_SESSION['captcha_text']; ?></div>
                    <a href="?regen_captcha=1">🔁</a>
                </div>

                <input type="text" name="captcha" placeholder="Enter CAPTCHA" required>

                <button type="submit" name="login">Login</button>
            </form>
        </div>
    </div>

    <script>
   const togglePassword = document.getElementById("togglePassword");
    const passwordInput = document.getElementById("password");

    togglePassword.addEventListener("click", function () {
        const isPassword = passwordInput.type === "password";
        passwordInput.type = isPassword ? "text" : "password";
        this.textContent = isPassword ? "🔓" : "🔒";
    });
        </script>
</body>
</html>
