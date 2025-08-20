<?php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

// Session values
$user_id = $_SESSION['user_id'] ?? 0;
$profession = strtolower($_SESSION['profession'] ?? '');
$mandal = $_SESSION['mandal'] ?? '';

// Response setup
$html = '';
$unreadIds = [];

//  1. Mark an update as seen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_id'])) {
    $update_id = intval($_POST['update_id']);
    $stmt = $conn->prepare("INSERT IGNORE INTO case_updates_seen (user_id, update_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $update_id);
    $stmt->execute();
    echo json_encode(["success" => true]);
    exit;
}

//  2. Fetch unseen case updates based on mandal/profession
if ($profession === 'collector') {    // Mandal-level user → only updates for their mandal
  $query = "
        SELECT cu.id, cu.case_id, cu.field_name, cu.old_value, cu.new_value, cu.updated_at, u.name AS updated_by_name
        FROM case_updates cu
        JOIN users u ON cu.updated_by = u.id
        LEFT JOIN case_updates_seen seen ON seen.update_id = cu.id AND seen.user_id = ?
        WHERE seen.update_id IS NULL
        ORDER BY cu.updated_at DESC
      "; 
           $stmt = $conn->prepare($query);
 $stmt->bind_param("i", $user_id);
} else {
    // Collector/Admin-level → all unseen updates
 $query = "
        SELECT cu.id, cu.case_id, cu.field_name, cu.old_value, cu.new_value, cu.updated_at, u.name AS updated_by_name
        FROM case_updates cu
        JOIN users u ON cu.updated_by = u.id
        JOIN cases c ON cu.case_id = c.case_id
        LEFT JOIN case_updates_seen seen ON seen.update_id = cu.id AND seen.user_id = ?
        WHERE seen.update_id IS NULL AND c.mandal = ?
        ORDER BY cu.updated_at DESC"; 
 $stmt = $conn->prepare($query);
    $stmt->bind_param("is", $user_id, $mandal);
}

$stmt->execute();
$result = $stmt->get_result();

//  3. Format alert HTML
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $unreadIds[] = $row['id'];
        $case_id = htmlspecialchars($row['case_id']);
        $field = htmlspecialchars($row['field_name']);
        $old = htmlspecialchars($row['old_value']);
        $new = htmlspecialchars($row['new_value']);
        $who = htmlspecialchars($row['updated_by_name']);
        $when = htmlspecialchars(date("d M Y, h:i A", strtotime($row['updated_at'])));

        $html .= "
        <a href='case_details.php?case_id={$case_id}' 
           style='text-decoration: none; color: inherit;' 
           onclick='markAsSeen({$row['id']})'>
            <div onmouseover=\"this.style.background='#f9f9f9'\" 
                 onmouseout=\"this.style.background='white'\" 
                 style='cursor:pointer; padding: 8px 0; border-bottom: 1px solid #eee;'>
                <strong>Case No:</strong> {$case_id}<br>
                <strong>Field:</strong> {$field}<br>
                <strong>Changed:</strong> \"{$old}\" → \"{$new}\"<br>
                <strong>By:</strong> {$who}<br>
                <small>{$when}</small>
            </div>
        </a>";
    }
} else {
    $html = "<p>No new updates.</p>";
}

//  4. Return the result as JSON
echo json_encode([
    "count" => count($unreadIds),
    "html" => $html
]);
