<?php
session_start();
include 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Unauthorized access. Please login.'); window.location.href='index.php';</script>";
    exit();
}

function log_case_update($conn, $case_id, $field, $old_value, $new_value, $updated_by) {
    if ($old_value != $new_value) {
        $stmt = $conn->prepare("INSERT INTO case_updates (case_id, field_name, old_value, new_value, updated_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("isssi", $case_id, $field, $old_value, $new_value, $updated_by);
        $stmt->execute();
    }
}


if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $case_id = $_POST['case_id'] ?? null;
    $case_type = $_POST['case_type'] ?? '';
    $case_number = $_POST['case_number'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $court_no = $_POST['court_no'] ?? '';
    $cause_list = $_POST['cause_list'] ?? '';
    $justice = $_POST['justice'] ?? '';
    $advocate = $_POST['advocate'] ?? '';
    $pending_stage = $_POST['pending_stage'] ?? '';
    $current_stage = $_POST['current_stage'] ?? '';
    $case_category = $_POST['case_category'] ?? '';
$status = $_POST['status'] ?? '';
    $posting_date = $_POST['posting_date'] ?? date('Y-m-d');
    $action_taken = $_POST['action_taken'] ?? '';
    $remarks = $_POST['remarks'] ?? '';
    $jurisdiction = trim($_POST['jurisdiction'] ?? '');
    
    // Extract mandal from jurisdiction
    $jurisdiction_parts = explode(" / ", $jurisdiction);
    $mandal = '';
    if (count($jurisdiction_parts) === 3) {
        $mandal = trim($jurisdiction_parts[1]);
    } elseif (count($jurisdiction_parts) === 2) {
        $mandal = trim($jurisdiction_parts[0]);
    }

    $created_by = $_SESSION['user_id'];

    if ($case_id) {
        // === Update existing case ===
        $get_stage = $conn->prepare("SELECT current_stage, last_pending_stage, posting_date, action_taken, remarks FROM cases WHERE case_id = ?");
        $get_stage->bind_param("i", $case_id);
        $get_stage->execute();
        $result = $get_stage->get_result();
        if ($result->num_rows === 0) {
            echo "<script>alert('Case not found.'); window.history.back();</script>";
            exit();
        }
        $existing_data = $result->fetch_assoc();
        $get_stage->close();

        $last_pending_stage = ($existing_data['current_stage'] !== $current_stage)
            ? $existing_data['current_stage']
            : $existing_data['last_pending_stage'];

      $update_sql = $conn->prepare("UPDATE cases SET 
    current_stage = ?, 
    last_pending_stage = ?, 
    posting_date = ?, 
    action_taken = ?, 
    remarks = ?, 
    status = ?
    WHERE case_id = ?");
$update_sql->bind_param("ssssssi", $current_stage, $last_pending_stage, $posting_date, $action_taken, $remarks, $status, $case_id);

        if ($update_sql->execute()) {
            // Log changes
            $fields = [
                'current_stage' => $existing_data['current_stage'],
                'posting_date' => $existing_data['posting_date'],
                'action_taken' => $existing_data['action_taken'],
                'remarks' => $existing_data['remarks']
            ];
            foreach ($fields as $field => $old_value) {
                $new_value = $_POST[$field] ?? '';
                if ($old_value != $new_value) {
                    log_case_update($conn, $case_id, $field, $old_value, $new_value, $created_by);
                }
            }

            // Update petitioners
$delete_pet_stmt = $conn->prepare("DELETE FROM petitioners WHERE case_id = ?");
if (!$delete_pet_stmt) {
    die("Prepare failed for petitioners delete: " . $conn->error);
}
$delete_pet_stmt->bind_param("i", $case_id);
$delete_pet_stmt->execute();
$delete_pet_stmt->close();
            if (!empty($_POST['pet_name']) && !empty($_POST['pet_address'])) {
                $pet_stmt = $conn->prepare("INSERT INTO petitioners (case_id, name, address, user_id) VALUES (?, ?, ?, ?)");
                for ($i = 0; $i < count($_POST['pet_name']); $i++) {
                    $name = trim($_POST['pet_name'][$i]);
                    $address = trim($_POST['pet_address'][$i]);
                    if ($name && $address) {
                        $pet_stmt->bind_param("issi", $case_id, $name, $address, $created_by);
                        $pet_stmt->execute();
                    }
                }
                $pet_stmt->close();
            }

            // Update respondents
$delete_res_stmt = $conn->prepare("DELETE FROM respondents WHERE case_id = ?");
if (!$delete_res_stmt) {
    die("Prepare failed for respondents delete: " . $conn->error);
}
$delete_res_stmt->bind_param("i", $case_id);
$delete_res_stmt->execute();
$delete_res_stmt->close();
            if (!empty($_POST['res_name']) && !empty($_POST['res_profession'])) {
                $res_stmt = $conn->prepare("INSERT INTO respondents (case_id, name, profession, user_id) VALUES (?, ?, ?, ?)");
                for ($i = 0; $i < count($_POST['res_name']); $i++) {
                    $name = trim($_POST['res_name'][$i]);
                    $prof = trim($_POST['res_profession'][$i]);
                    if ($name && $prof) {
                        $res_stmt->bind_param("issi", $case_id, $name, $prof, $created_by);
                        $res_stmt->execute();
                    }
                }
                $res_stmt->close();
            }

            echo "<script>alert('Case updated successfully.'); window.location.href='case_details.php?case_id=$case_id';</script>";
        } else {
            echo "<script>alert('Error updating case: " . htmlspecialchars($update_sql->error) . "'); window.history.back();</script>";
        }
        $update_sql->close();

    } else {
        // === Insert new case ===
        $stmt = $conn->prepare("INSERT INTO cases (
            case_category, case_type, case_number, subject, court_no, cause_list, justice, advocate,
            pending_stage, last_pending_stage, current_stage, posting_date, status,
            action_taken, remarks, jurisdiction, mandal, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->bind_param(
            "sssssssssssssssssi",
            $case_category, $case_type, $case_number, $subject, $court_no, $cause_list, $justice, $advocate,
            $pending_stage, $pending_stage, $current_stage, $posting_date, $status,
            $action_taken, $remarks, $jurisdiction, $mandal, $created_by
        );

        if ($stmt->execute()) {
            $case_id = $stmt->insert_id;

            // Insert petitioners
            if (!empty($_POST['petitioners_data'])) {
                $petitioners = json_decode($_POST['petitioners_data'], true);
                if (is_array($petitioners) && count($petitioners) > 0) {
                    $pet_stmt = $conn->prepare("INSERT INTO petitioners (case_id, name, address, user_id) VALUES (?, ?, ?, ?)");
                    foreach ($petitioners as $p) {
                        $name = trim($p['name'] ?? '');
                        $address = trim($p['address'] ?? '');
                        if ($name && $address) {
                            $pet_stmt->bind_param("issi", $case_id, $name, $address, $created_by);
                            $pet_stmt->execute();
                        }
                    }
                    $pet_stmt->close();
                }
            }

            // Insert respondents
            if (!empty($_POST['respondents_data'])) {
                $respondents = json_decode($_POST['respondents_data'], true);
                if (is_array($respondents) && count($respondents) > 0) {
                    $res_stmt = $conn->prepare("INSERT INTO respondents (case_id, name, profession, user_id) VALUES (?, ?, ?, ?)");
                    foreach ($respondents as $r) {
                        $name = trim($r['name'] ?? '');
                        $profession = trim($r['profession'] ?? '');
                        if ($name && $profession) {
                            $res_stmt->bind_param("issi", $case_id, $name, $profession, $created_by);
                            $res_stmt->execute();
                        }
                    }
                    $res_stmt->close();
                }
            }

            echo "<script>alert('Case created successfully.'); window.location.href='case_list.php';</script>";
        } else {
            echo "<script>alert('Error saving case: " . htmlspecialchars($stmt->error) . "'); window.history.back();</script>";
        }
        $stmt->close();
    }

    $conn->close();
} else {
    header("Location: create_case.php");
    exit();
}