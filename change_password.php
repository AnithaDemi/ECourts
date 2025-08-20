<?php
session_start();
include 'db_connect.php';
include 'header.php';
include 'case_alerts.php';

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    header("Location: index.php");
    exit();
}

$success = $error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old_password = $_POST['old_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Fetch current hashed password from DB
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($hashed_password);
    $stmt->fetch();
    $stmt->close();

    // Validate old password
    if (!password_verify($old_password, $hashed_password)) {
        $error = "Old password is incorrect.";
    } elseif ($old_password === $new_password) {
        $error = "New password must be different from old password.";
    } elseif ($new_password !== $confirm_password) {
        $error = "New password and confirm password do not match.";
    } else {
        $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update->bind_param("si", $new_hashed, $user_id);
        if ($update->execute()) {
            session_destroy();
            header("Location: index.php?message=Password updated. Please login again.");
            exit();
        } else {
            $error = "Error updating password.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Change Password</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f4f6f9;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .container {
            width: 100%;
            max-width: 400px;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            margin-bottom: 25px;
            color: #333;
        }

        label {
            font-weight: bold;
            margin-top: 15px;
            display: block;
            color: #555;
        }

.input-group {
    position: relative;
    width: 100%; /* or set a fixed width like 300px */
    max-width: 100%;
    box-sizing: border-box;
}
        input[type="password"], input[type="text"] {
            width: 100%;
            padding: 10px 40px 10px 10px;
            font-size: 14px;
            border: 1px solid #ccc;
            border-radius: 6px;
            margin-top: 6px;
            box-sizing: border-box;
        }

        .toggle-icon {
            position: absolute;
            right: 10px;
            top: 60%;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 16px;
        }

        .btn {
            margin-top: 20px;
            width: 100%;
            padding: 10px;
            background-color: #007bff;
            border: none;
            color: white;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
        }

        .btn:hover {
            background-color: #0056b3;
        }

        .message {
            color: red;
            margin-top: 10px;
            text-align: center;
        }

        .success {
            color: green;
        }

        /*Resonsive CSS*/

@media screen and (max-width: 480px) {
    body {
        padding: 20px;
        height: auto; /* Prevent overflow issue on smaller screens */
    }

    .container {
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    }

    h2 {
        font-size: 20px;
    }

    label {
        font-size: 14px;
    }

    input[type="password"],
    input[type="text"] {
        font-size: 13px;
        padding: 10px 38px 10px 10px;
    }

    .toggle-icon {
        font-size: 14px;
        right: 8px;
    }

    .btn {
        font-size: 15px;
        padding: 10px;
    }

    .message {
        font-size: 14px;
    }
}


    </style>
</head>
<body>
    <div class="container">
        <h2>Change Password</h2>
        <form method="POST">
            <label for="old_password">Old Password</label>
            <div class="input-group">
                <input type="password" name="old_password" id="old_password" required>
                <span class="toggle-icon" onclick="togglePassword('old_password', this)">👁️</span>
            </div>

            <label for="new_password">New Password</label>
            <div class="input-group">
                <input type="password" name="new_password" id="new_password" required>
                <span class="toggle-icon" onclick="togglePassword('new_password', this)">👁️</span>
            </div>

            <label for="confirm_password">Confirm Password</label>
            <div class="input-group">
                <input type="password" name="confirm_password" id="confirm_password" required>
                <span class="toggle-icon" onclick="togglePassword('confirm_password', this)">👁️</span>
            </div>

            <button type="submit" class="btn">Update Password</button>

            <?php if ($error): ?>
                <div class="message"><?= htmlspecialchars($error) ?></div>
            <?php elseif ($success): ?>
                <div class="message success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
        </form>
    </div>

    <script>
        function togglePassword(fieldId, icon) {
            const field = document.getElementById(fieldId);
            if (field.type === 'password') {
                field.type = 'text';
                icon.textContent = '🙈';
            } else {
                field.type = 'password';
                icon.textContent = '👁️';
            }
        }
    </script>
</body>
</html>
