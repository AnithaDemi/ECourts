<?php
session_start();
include 'db_connect.php';

$role = $_GET['role'] ?? 'user';
$currentDate = date('Y-m-d');

// Get user mandal from session
$mandal = $_SESSION['mandal'] ?? '';

// Initialize query
if ($role === 'collector') {
    // Collector sees all cases for today
    $stmt = $conn->prepare("SELECT case_number, subject FROM cases WHERE posting_date = ?");
    $stmt->bind_param("s", $currentDate);
} else {
    // Everyone else sees only cases from their mandal
    $stmt = $conn->prepare("SELECT case_number, subject FROM cases WHERE posting_date = ? AND mandal = ?");
    $stmt->bind_param("ss", $currentDate, $mandal);
}

// Execute query
$cases = [];
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $cases[] = $row;
}

// Format alert content
$caseString = "";
if (count($cases) > 0) {
    foreach ($cases as $case) {
        $caseString .= "Case No: {$case['case_number']}, \\n Subject: {$case['subject']}\\n";
    }
} else {
    $caseString = "No cases found for today ($currentDate).";
}

// Determine dashboard redirect
$dashboard = match ($role) {
    'collector' => 'collector_dashboard.php',
    'rdo' => 'rdo_dashboard.php',
    'thasildar' => 'thasildar_dashboard.php',
    default => 'user_dashboard.php',
};
?>
<!DOCTYPE html>
<html>
<head>
    <title>Redirecting...</title>
    <script>
        window.onload = function () {
            alert("<?php echo $caseString; ?>");
            window.location.href = "<?php echo $dashboard; ?>";
        };
    </script>
</head>
<body>
</body>
</html>
