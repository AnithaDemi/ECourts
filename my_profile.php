<?php
session_start();
include 'db_connect.php';
include 'header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user profile
$stmt = $conn->prepare("SELECT name, profession, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("User not found.");
}

$user = $result->fetch_assoc();
$stmt->close();

// Determine redirect dashboard
$profession = strtolower($user['profession']);
$dashboard_link = match ($profession) {
    'collector' => 'collector_dashboard.php',
    'rdo' => 'rdo_dashboard.php',
    'Thasildhar' => 'thasildhar_dashboard.php',
        'mro' => 'mro_dashboard.php',

    default => 'dashboard.php'
};
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Profile</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
        }

        .main-wrapper {
            width: 600px;
            margin: 50px auto;
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            height:500px;
        }

        h2 {
            color: #2c3e50;
            margin-bottom: 30px;
            text-align: center;
        }

        .profile-field {
            margin-bottom: 20px;
        }

        .profile-label {
            font-weight: bold;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 5px;
            font-size: 16px;
        }

        .profile-value {
            padding: 10px;
            background-color: #f1f1f1;
            border-radius: 5px;
            font-size: 15px;
            word-break: break-word;
        }

        .btn-group {
            display: flex;
            justify-content: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 30px;
        }

        .back-btn, .dashboard-btn {
            text-align: center;
            text-decoration: none;
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            font-size: 15px;
        }

        .dashboard-btn {
            background-color: #28a745;
        }

        .back-btn:hover {
            background-color: #0056b3;
        }

        .dashboard-btn:hover {
            background-color: #1e7e34;
        }

        @media (max-width: 500px) {
            .main-wrapper {
                margin: 20px;
                padding: 20px;
            }

            .profile-label {
                font-size: 15px;
            }

            .profile-value {
                font-size: 14px;
            }

            .back-btn, .dashboard-btn {
                padding: 8px 15px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="main-wrapper">
        <h2>👤 My Profile</h2>

        <div class="profile-field">
            <label class="profile-label">🧑 Name</label>
            <div class="profile-value"><?= htmlspecialchars($user['name']) ?></div>
        </div>

        <div class="profile-field">
            <label class="profile-label">💼 Profession</label>
            <div class="profile-value"><?= htmlspecialchars($user['profession']) ?></div>
        </div>

        <div class="profile-field">
            <label class="profile-label">📧 Email</label>
            <div class="profile-value"><?= htmlspecialchars($user['email']) ?></div>
        </div>

        <div class="btn-group">
            <a href="<?= $dashboard_link ?>" class="dashboard-btn">➡️ Go to <?= ucfirst($profession) ?> Dashboard</a>
           <!-- <a href="index.php" class="back-btn">← Logout</a>-->
        </div>
    </div>
</body>
</html>
