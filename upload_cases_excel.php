<?php
session_start();
$created_by = $_SESSION['user_id'] ?? 0;

include 'db_connect.php';
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('memory_limit', '1024M');
ini_set('max_execution_time', 900);
ini_set('post_max_size', '100M');
ini_set('upload_max_filesize', '100M');
set_time_limit(0); 
ignore_user_abort(true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file'])) {
    $file = $_FILES['excel_file']['tmp_name'];

    
    if (!$file) {
        die("No file uploaded.");
    }

    // Preload all existing case_numbers
    $existingCases = [];
    $result = $conn->query("SELECT case_number FROM cases");
    while ($row = $result->fetch_assoc()) {
        $existingCases[strtolower(trim($row['case_number']))] = true;
    }

    $spreadsheet = IOFactory::load($file);
    $allSheets = $spreadsheet->getAllSheets();
    $insertedCases = 0;

    $allowed_categories = ['Revenue', 'Supreme', 'HighCourt'];
    $allowed_statuses = ['Open', 'Pending', 'Closed'];

    foreach ($allSheets as $sheetIndex => $sheet) {
        $rows = $sheet->toArray();

        if (count($rows) < 2) continue;

        $header = array_map(fn($h) => is_string($h) ? strtolower(trim($h)) : '', $rows[0]);

        $expectedCols = [
            'case_category', 'status', 'case_type', 'court_no', 'cause_list', 'justice', 'case_number',
            'petitioner_names', 'respondent_names', 'subject', 'advocate',
            'posting_date', 'mandal', 'remarks'
        ];

        $headerMap = array_flip($header);
        $indexes = [];
        $missingCols = false;

        foreach ($expectedCols as $col) {
            if (isset($headerMap[$col])) {
                $indexes[$col] = $headerMap[$col];
            } else {
                $missingCols = true;
                break;
            }
        }

        if ($missingCols) continue;

        $conn->begin_transaction();

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];

            $get = fn($col) => trim($row[$indexes[$col]] ?? '');

            $case_number = $get('case_number');
            if (empty($case_number)) continue;

            $case_number_key = strtolower($case_number);
            if (isset($existingCases[$case_number_key])) continue; // duplicate, skip

            $case_category = in_array($get('case_category'), $allowed_categories) ? $get('case_category') : 'Revenue';
            $status = in_array($get('status'), $allowed_statuses) ? $get('status') : 'Pending';

            $case_type = $get('case_type') ?: 'Unknown';
            $court_no = $get('court_no');
            $cause_list = $get('cause_list');
            $justice = $get('justice');
            $subject = $get('subject');
            $advocate = $get('advocate');
            $mandal = $get('mandal');
            $remarks = $get('remarks');

            $posting_date_raw = $get('posting_date');
            $posting_date = null;
            if (!empty($posting_date_raw)) {
                if (is_numeric($posting_date_raw)) {
                    $posting_date = Date::excelToDateTimeObject($posting_date_raw)->format('Y-m-d');
                } else {
                    $timestamp = strtotime($posting_date_raw);
                    $posting_date = $timestamp ? date('Y-m-d', $timestamp) : null;
                }
            }

            $pending_stage = '';
            $jurisdiction = '';
            $current_stage = '';
            $division = '';
            $section = '';
            $action_taken = '';

            try {
$stmt = $conn->prepare("INSERT INTO cases (
    case_category, case_type, case_number, subject, court_no, cause_list, justice,
    advocate, pending_stage, jurisdiction, current_stage, posting_date,
    action_taken, remarks, mandal, division, section, status, created_by
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$stmt->bind_param("ssssssssssssssssssi",
    $case_category, $case_type, $case_number, $subject, $court_no, $cause_list,
    $justice, $advocate, $pending_stage, $jurisdiction, $current_stage,
    $posting_date, $action_taken, $remarks, $mandal, $division, $section, $status, $created_by
);

                if ($stmt->execute()) {
                    $case_id = $stmt->insert_id;
                    $insertedCases++;
                    $existingCases[$case_number_key] = true; // track inserted case
                } else {
                    error_log("Insert error (row $i): " . $stmt->error . "\n", 3, 'upload_errors.log');
                    continue;
                }
                $stmt->close();

                // Insert petitioners
                $pet_names = preg_split('/\r\n|\r|\n/', $get('petitioner_names'));
                foreach ($pet_names as $name) {
                    $name = trim($name);
                    if ($name !== '') {
                        $stmt = $conn->prepare("INSERT INTO petitioners (case_id, name) VALUES (?, ?)");
                        $stmt->bind_param("is", $case_id, $name);
                        $stmt->execute();
                        $stmt->close();
                    }
                }

                // Insert respondents
                $res_names = preg_split('/\r\n|\r|\n/', $get('respondent_names'));
                foreach ($res_names as $name) {
                    $name = trim($name);
                    if ($name !== '') {
                        $stmt = $conn->prepare("INSERT INTO respondents (case_id, name) VALUES (?, ?)");
                        $stmt->bind_param("is", $case_id, $name);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            } catch (Exception $e) {
                error_log("Exception at row $i: " . $e->getMessage() . "\n", 3, 'upload_errors.log');
                continue;
            }
        }

        $conn->commit();
    }

    echo "<script>alert('Upload complete: $insertedCases unique case(s) inserted.'); window.location.href='case_list.php';</script>";
} else {
    echo "Invalid request.";
}
?>
