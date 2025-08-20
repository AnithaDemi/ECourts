<?php

$dashboard = "dashboard.php"; // fallback

if (isset($_SESSION['profession'])) {
    $profession = strtolower($_SESSION['profession']);
    if ($profession === 'rdo') {
        $dashboard = "rdo_dashboard.php";
    } elseif ($profession === 'collector') {
        $dashboard = "collector_dashboard.php";
    } elseif ($profession === 'thasildar') {
        $dashboard = "thasildar_dashboard.php";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>ECourts</title>
    <style>
body {
    margin: 0;
    font-family: Arial, sans-serif;
    display: flex;
    min-height: 100vh;
    overflow: hidden;
}

.sidebar {
    width: 220px;
    background-color: #2c3e50;
    color: white;
    padding: 20px;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    position: fixed;
    top: 0;
    left: 0;
    height: 100%;
    transition: transform 0.3s ease;
    z-index: 999;
}

.sidebar h2 {
    margin-top: 0;
    font-size: 24px;
    text-align: center;
    margin-bottom: 30px;
}

.sidebar a {
    color: white;
    text-decoration: none;
    padding: 10px 15px;
    margin: 5px 0;
    border-radius: 5px;
    transition: background-color 0.3s;
}

.sidebar a:hover {
    background-color: #34495e;
}

.main-content {
    margin-left: 220px;
    padding: 20px;
    flex-grow: 1;
    background-color: #f4f4f4;
    height: 100vh;
    overflow-y: auto;
    box-sizing: border-box;
    transition: margin-left 0.3s ease;
    width: 100%;
}

.dropdown {
    position: relative;
}

.dropbtn {
    background-color: transparent;
    color: white;
    padding: 10px 15px;
    border: none;
    text-align: left;
    width: 100%;
    font-size: 16px;
    cursor: pointer;
    border-radius: 5px;
    margin: 5px 0;
}

.dropbtn:hover {
    background-color: #34495e;
}

.dropdown-content {
    display: none;
    flex-direction: column;
    background-color: #2c3e50;
    padding-left: 10px;
    transition: all 0.3s ease;
}

.dropdown-content a {
    padding: 8px 20px;
    text-decoration: none;
    color: white;
    display: block;
}

.dropdown-content a:hover {
    background-color: #34495e;
}

.toggle-btn {
    position: fixed;
    top: 10px;
    left: 10px;
    font-size: 24px;
    cursor: pointer;
    z-index: 1000;
    background: #2c3e50;
    color: white;
    padding: 8px 12px;
    border-radius: 4px;
}

/* Sidebar collapsed */
.sidebar.collapsed {
    transform: translateX(-100%);
}

/* Main content full width when sidebar is hidden */
.main-content.collapsed {
    margin-left: 0;
    width: 100%;
}

/* Responsive styles */
@media (max-width: 1024px) {
    .sidebar {
        position: fixed;
        transform: translateX(-100%);
        width: 260px;
        height: 100%;
        z-index: 999;
    }

    .sidebar.active {
        transform: translateX(0);
        box-shadow: 2px 0 10px rgba(0, 0, 0, 0.3);
    }

    .main-content {
        margin-left: 0;
        transition: margin-left 0.3s ease;
    }

    .main-content.shifted {
        margin-left: 260px; /* push content to the right when sidebar is visible */
    }
}

@media (max-width: 600px) {
    .sidebar h2 {
        font-size: 20px;
    }

    .dropbtn,
    .sidebar a {
        font-size: 14px;
        padding: 8px 12px;
    }

    .dropdown-content a {
        padding: 6px 16px;
    }

    .main-content {
        padding: 15px;
    }
}
    </style>
</head>
<body>
<script>
    function toggleDropdown() {
    const dropdown = document.getElementById("dropdown-content");
    dropdown.style.display = dropdown.style.display === "flex" ? "none" : "flex";
}
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.querySelector('.main-content');

    sidebar.classList.toggle('collapsed');

    if (window.innerWidth <= 768) {
        // For mobile view
        sidebar.classList.toggle('active');
        mainContent.classList.toggle('shifted');
    } else {
        // For desktop view
        mainContent.classList.toggle('collapsed');
    }
}
</script>
<div class="toggle-btn" onclick="toggleSidebar()">☰</div>

<div class="sidebar" id="sidebar">
   <h2> </h2>
<a href="<?= $dashboard ?>">📊 Dashboard</a>
<?php
// Fetch latest unread message sender (for redirection)
$latestSenderId = null;
if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT sender_id FROM messages WHERE receiver_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $stmt->bind_result($latestSenderId);
    $stmt->fetch();
    $stmt->close();
}
?>
<a href="<?= $latestSenderId ? 'message_center.php?with=' . $latestSenderId : 'message_center.php' ?>">
    💬 Messages <span id="message-count" style="color: yellow; font-weight: bold;"></span>
</a>
<!--<a href="message_center.php" style="<?/*= basename($_SERVER['PHP_SELF']) === 'message_center.php' ? 'background-color:#34495e;' : '' */?>">💬 Messages</a>-->

<?php
$hiddenProfessions = ['rdo', 'mro', 'user', 'thasildar'];
$profession = strtolower($_SESSION['profession'] ?? '');


if (!in_array($profession, $hiddenProfessions)) :
?>

    <a href="users_list.php">👥 Users</a>
<?php endif; ?>
    <a href="case_list.php">📂 Cases</a>
 <div class="dropdown">
        <button class="dropbtn" onclick="toggleDropdown()">⚙️ Settings ▼</button>
        <div class="dropdown-content" id="dropdown-content">
            <a href="my_profile.php" style="white-space: nowrap;">👤 My Profile</a>
            <a href="change_password.php" style="white-space: nowrap;">🔒 Change Password</a>
            <a href="logout.php">🚪 Logout</a>
        </div>
    </div>
</div>

<script>
function markAsSeen(updateId) {
    fetch('fetch_notifications.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams({ update_id: updateId })
    }).then(res => res.json()).then(data => {
        if (data.success) {
            // Optionally refresh count
            if (typeof loadNotificationCount === 'function') loadNotificationCount();
        }
    });
}

/*real-time message notifications*/


function loadMessageCount() {
    fetch('check_new_messages.php')
        .then(response => response.json())
        .then(data => {
            const countSpan = document.getElementById('message-count');
            if (data.new > 0) {
                countSpan.textContent = `(${data.new})`;
            } else {
                countSpan.textContent = '';
            }
        });
}


// Check immediately on load
loadMessageCount();

// Check every 10 seconds
setInterval(loadMessageCount, 10000);
</script>

