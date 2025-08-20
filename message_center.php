<?php
session_start();
include 'db_connect.php';
include 'case_alerts.php';

if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Unauthorized'); window.location.href='index.php';</script>";
    exit();
}

$user_id = $_SESSION['user_id'];

// Send a message (with optional reply)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['receiver_id'], $_POST['message'])) {
    $receiver_id = intval($_POST['receiver_id']);
    $message = trim($_POST['message']);
    $reply_to_id = !empty($_POST['reply_to_id']) ? intval($_POST['reply_to_id']) : null;

    if (!empty($message)) {
$stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, created_at, is_read, reply_to_id) VALUES (?, ?, ?, NOW(), 0, ?)");
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("iisi", $user_id, $receiver_id, $message, $reply_to_id);
        if (!$stmt->execute()) {
            die("Execute failed: " . $stmt->error);
        }
    }
}

// Fetch users for dropdown
$users = $conn->query("SELECT id, name FROM users WHERE id != $user_id");

// Fetch chat messages
$chat = [];
if (isset($_GET['with'])) {
    $chat_with = intval($_GET['with']);

    // Mark received messages as read
    $markRead = $conn->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ?");
    $markRead->bind_param("ii", $user_id, $chat_with);
    $markRead->execute();

    // Fetch messages with sender and receiver names
    $stmt = $conn->prepare("
        SELECT m.*, 
               sender.name AS sender_name, 
               receiver.name AS receiver_name
        FROM messages m
        JOIN users sender ON sender.id = m.sender_id
        JOIN users receiver ON receiver.id = m.receiver_id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) 
           OR (m.sender_id = ? AND m.receiver_id = ?)
ORDER BY m.created_at ASC
    ");
    $stmt->bind_param("iiii", $user_id, $chat_with, $chat_with, $user_id);
    $stmt->execute();
    $chat = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Message Center</title>
    <style>
        body { font-family: Arial; background: #f4f4f4; margin: 0; padding: 0; }
        .main-content { margin-left: 220px; padding: 20px; }
        h2 { margin-bottom: 20px; }
        .message-form { margin-bottom: 20px; }
        select, textarea, button { width: 100%; padding: 10px; margin: 5px 0; }
        .chat-box { background: #fff; padding: 15px; border-radius: 5px; max-height: 400px; overflow-y: auto; border: 1px solid #ccc; }
        .msg { margin-bottom: 10px; padding: 10px; border-radius: 6px; }
        .sent { background-color: #d1ecf1; text-align: right; }
        .received { background-color: #f8d7da; text-align: left; }
        small { display: block; margin-top: 5px; color: #555; font-size: 12px; }
    </style>
</head>
<body>
<?php include 'header.php'; ?>

<div class="main-content">
    <h2 style="text-align:center; color:blue">Messages</h2>

    <form method="get" class="message-form">
        <label>Select User to Chat With:</label>
        <select name="with" onchange="this.form.submit()">
            <option value="">-- Select User --</option>
            <?php while($u = $users->fetch_assoc()): ?>
                <option value="<?= $u['id'] ?>" <?= isset($chat_with) && $chat_with == $u['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($u['name']) ?>
                </option>
            <?php endwhile; ?>
        </select>
    </form>

    <?php if (isset($chat_with)): ?>
        <div class="chat-box">
            <?php while ($msg = $chat->fetch_assoc()): ?>
                <div class="msg <?= $msg['sender_id'] == $user_id ? 'sent' : 'received' ?>">
                    <?php if ($msg['reply_to_id']): 
                        $replyStmt = $conn->prepare("SELECT message FROM messages WHERE id = ?");
                        $replyStmt->bind_param("i", $msg['reply_to_id']);
                        $replyStmt->execute();
                        $replyResult = $replyStmt->get_result();
                        $replyMsg = $replyResult->fetch_assoc();
                    ?>
                        <div style="background:#eee; padding:6px; font-size:small; margin-bottom:4px;">
                            <strong>Replied to:</strong> <?= htmlspecialchars($replyMsg['message'] ?? 'Message not found') ?>
                        </div>
                    <?php endif; ?>

                    <strong><?= htmlspecialchars($msg['sender_name']) ?>:</strong><br>
                    <?= htmlspecialchars($msg['message']) ?>
<small><?= date('d M Y, h:i A', strtotime($msg['created_at'])) ?></small>
                    <br>
<a href="#" class="reply-btn" data-msg-id="<?= $msg['id'] ?>" data-msg-text="<?= htmlspecialchars($msg['message'], ENT_QUOTES) ?>">🔁 Reply</a>
                </div>
            <?php endwhile; ?>
        </div>

        <form method="post" class="message-form">
            <input type="hidden" name="receiver_id" value="<?= $chat_with ?>">
            <div id="replyPreview" style="display:none; background:#eee; padding:8px; border-left:4px solid #888; margin-bottom:8px;">
                <strong>Replying to:</strong> <span id="replyText"></span>
                <button type="button" onclick="cancelReply()" style="float:right;">❌ Cancel</button>
                <input type="hidden" name="reply_to_id" id="reply_to_id">
            </div>
            <textarea name="message" placeholder="Type your message here..." required></textarea>
            <button type="submit">Send Message</button>
        </form>
    <?php endif; ?>
</div>

<script>
document.querySelectorAll('.reply-btn').forEach(function(btn) {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        const msgId = this.getAttribute('data-msg-id');
        const msgText = this.getAttribute('data-msg-text');
        
        document.getElementById('replyText').textContent = msgText;
        document.getElementById('reply_to_id').value = msgId;
        document.getElementById('replyPreview').style.display = 'block';
    });
});

function cancelReply() {
    document.getElementById('reply_to_id').value = '';
    document.getElementById('replyPreview').style.display = 'none';
}

// Scroll to bottom of chat
const chatBox = document.querySelector('.chat-box');
if (chatBox) {
    chatBox.scrollTop = chatBox.scrollHeight;
}
</script>
</body>
</html>
