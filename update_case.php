<?php
session_start();
include 'db_connect.php';


if (!isset($_SESSION['user_id'])) {
    die("Unauthorized access");
}

$updated_by = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $case_id = $_POST['case_id'];
    $new_subject = trim($_POST['subject']);
    $new_status = trim($_POST['status']);
    $new_posting_date = trim($_POST['posting_date']);

    // Step 1: Fetch current data
    $stmt = $conn->prepare("SELECT subject, status, posting_date FROM cases WHERE case_id = ?");
    $stmt->bind_param("s", $case_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        die("Case not found.");
    }

    $current = $result->fetch_assoc();

    // Step 2: Compare & log changes
    function log_change($conn, $case_id, $field, $old, $new, $updated_by) {
        $stmt = $conn->prepare("INSERT INTO case_updates (case_id, field_name, old_value, new_value, updated_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssi", $case_id, $field, $old, $new, $updated_by);
        $stmt->execute();
    }

    if ($current['subject'] !== $new_subject) {
        log_change($conn, $case_id, 'subject', $current['subject'], $new_subject, $updated_by);
    }

    if ($current['status'] !== $new_status) {
        log_change($conn, $case_id, 'status', $current['status'], $new_status, $updated_by);
    }

    if ($current['posting_date'] !== $new_posting_date) {
        log_change($conn, $case_id, 'posting_date', $current['posting_date'], $new_posting_date, $updated_by);
    }

    // Step 3: Update case
    $stmt = $conn->prepare("UPDATE cases SET subject = ?, status = ?, posting_date = ?, updated_at = NOW() WHERE case_id = ?");
    $stmt->bind_param("ssss", $new_subject, $new_status, $new_posting_date, $case_id);
    if ($stmt->execute()) {
        echo "✅ Case updated successfully.";
    } else {
        echo "❌ Error updating case: " . $conn->error;
    }
}
?>
