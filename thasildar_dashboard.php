<?php
session_start();
include 'db_connect.php';
include 'header.php';
include 'case_alerts.php';

if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Unauthorized access'); window.location.href='index.php';</script>";
    exit();
}

$user_id = $_SESSION['user_id'];
$checkStatus = $conn->query("SELECT status FROM users WHERE id = $user_id");
$user = $checkStatus->fetch_assoc();
if ($user['status'] !== 'Active') {
    // Optionally redirect or show a message
    echo "<h3 style='color:red;'>Your account is inactive. No cases to show.</h3>";
    exit;
}
$mandal_stmt = $conn->prepare("SELECT mandal FROM users WHERE id = ?");
$mandal_stmt->bind_param("i", $user_id);
$mandal_stmt->execute();
$mandal_result = $mandal_stmt->get_result();
$user = $mandal_result->fetch_assoc();

$mandal = $user['mandal'] ?? null;

if (empty($mandal)) {
    echo "<div style='margin-left:240px; padding:20px;'>❌ Thasildar mandal is missing in the users table. Please contact admin.</div>";
    exit();
}

$case_category_filter = $_GET['case_category'] ?? '';
$case_type_filter = $_GET['case_type'] ?? '';
$status_filter = $_GET['status'] ?? '';

$case_categories = $conn->query("SELECT DISTINCT case_category FROM cases WHERE case_category IS NOT NULL AND case_category != ''")->fetch_all(MYSQLI_ASSOC);
$case_types = $conn->query("SELECT DISTINCT case_type FROM cases WHERE case_type IS NOT NULL AND case_type != ''")->fetch_all(MYSQLI_ASSOC);
$statuses = $conn->query("SELECT DISTINCT status FROM cases WHERE status IS NOT NULL AND status != ''")->fetch_all(MYSQLI_ASSOC);

$filters_applied = $case_category_filter || $case_type_filter || $status_filter;
$filter_sql = '';
$filter_params = [];
$filter_types = '';

if (!empty($case_category_filter)) {
    $filter_sql .= " AND c.case_category = ?";
    $filter_params[] = $case_category_filter;
    $filter_types .= 's';
}
if (!empty($case_type_filter)) {
    $filter_sql .= " AND c.case_type = ?";
    $filter_params[] = $case_type_filter;
    $filter_types .= 's';
}
if (!empty($status_filter)) {
    $filter_sql .= " AND c.status = ?";
    $filter_params[] = $status_filter;
    $filter_types .= 's';
}

$mandals = [$mandal];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Thasildar Dashboard</title>
    <style>
    /*    body {
            margin-left: 240px;
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            padding: 20px;
            display: block;
        }*/
        .mandal-tiles {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
            padding: 10px;
            background: #fff;
            border-radius: 8px;
        }
        .mandal-tile {
            background: rgb(52, 111, 175);
            color: white;
            padding: 12px 20px;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            min-width: 120px;
            text-align: center;
        }
        .tabs {
            display: flex;
            margin-bottom: 10px;
        }
        .tab {
            padding: 10px 20px;
            background: #ccc;
            border-radius: 6px 6px 0 0;
            margin-right: 5px;
            cursor: pointer;
            font-size:13px;

        }
        .tab.active {
            background: #007bff;
            color: white;
            font-weight: bold;
        }
        #caseTableMy, #caseTableAll {
            display: none;
            margin-top: 0;

        }
table {
    width: 100%;
    table-layout: fixed;
    background: white;
    border-collapse: collapse;
    box-shadow: 0 0 10px rgba(0,0,0,0.05);
}
        td {
            padding: 10px;
            border: 1px solid #ddd;
            font-size:12px;

        }
        th {
            background-color: #007bff;
            color: white;
            padding: 12px;
            border: 1px solid #ddd;
            font-size:14px;

        }
        tr:hover {
            background-color: #eef;
            cursor: pointer;
        }
        .filter-box {
            margin-bottom: 15px;
        }
.scrollable-container {
    max-height: 400px;
    overflow-y: auto;
    width: 100%;
    padding: 0;
    margin: 0;
    box-sizing: border-box;
}
    </style>
</head>
<body>
<div class="main-content">
<h2>Thasildar Dashboard</h2>

<!-- Mandal Tiles -->
<div class="mandal-tiles">
<?php foreach ($mandals as $mandal):
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM cases WHERE mandal = ?");
    $stmt->bind_param("s", $mandal);
    $stmt->execute();
    $count = $stmt->get_result()->fetch_assoc();
?>
    <div class="mandal-tile">
        <?= htmlspecialchars($mandal) ?><br>
        <?= $count['count'] ?> case(s)
    </div>
<?php endforeach; ?>
</div>

<!-- Filter Form -->
<!-- Styled Filter Box with Auto Submit -->
<div class="filter-box">
    <form method="GET" action="" id="filterForm" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
        <div style="flex: 1; min-width: 180px;">
            <label style="font-weight: bold;">Category:</label>
            <select name="case_category" onchange="document.getElementById('filterForm').submit();" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid #ccc;">
                <option value="">All Categories</option>
                <?php foreach ($case_categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat['case_category']) ?>" <?= $case_category_filter === $cat['case_category'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['case_category']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="flex: 1; min-width: 180px;">
            <label style="font-weight: bold;">Case Type:</label>
            <select name="case_type" onchange="document.getElementById('filterForm').submit();" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid #ccc;">
                <option value="">All Case Types</option>
                <?php foreach ($case_types as $ct): ?>
                    <option value="<?= htmlspecialchars($ct['case_type']) ?>" <?= $case_type_filter === $ct['case_type'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($ct['case_type']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="flex: 1; min-width: 180px;">
            <label style="font-weight: bold;">Status:</label>
            <select name="status" onchange="document.getElementById('filterForm').submit();" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid #ccc;">
                <option value="">All Statuses</option>
                <?php foreach ($statuses as $st): ?>
                    <option value="<?= htmlspecialchars($st['status']) ?>" <?= $status_filter === $st['status'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($st['status']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
</div>


<?php if ($filters_applied): ?>
    <div class="scrollable-container">
        <table>
            <thead>
                <tr>
                    <th>Case Number</th>
                    <th>Case Type</th>
                    <th>Court No</th>
                    <th>Posting Date</th>
                    <th>Mandal</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $combined_sql = "
                    SELECT DISTINCT c.* FROM cases c
                    LEFT JOIN petitioners p ON p.case_id = c.case_id
                    LEFT JOIN respondents r ON r.case_id = c.case_id
                    WHERE (p.user_id = ? OR r.user_id = ? OR c.mandal = ?) $filter_sql
                    ORDER BY c.posting_date
                ";
                $stmt = $conn->prepare($combined_sql);
                $stmt->bind_param("iis" . $filter_types, $user_id, $user_id, $mandal, ...$filter_params);
                $stmt->execute();
                $result = $stmt->get_result();

                while ($row = $result->fetch_assoc()): ?>
                    <tr onclick="window.location.href='case_details.php?case_id=<?= $row['case_id'] ?>'">
                        <td><?= htmlspecialchars($row['case_number']) ?></td>
                        <td><?= htmlspecialchars($row['case_type']) ?></td>
                        <td><?= htmlspecialchars($row['court_no']) ?></td>
                        <td><?= date('d-m-Y', strtotime($row['posting_date'])) ?></td>
                        <td><?= htmlspecialchars($row['mandal']) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="tabs">
        <div class="tab active" onclick="switchTab('my')">My Cases</div>
        <div class="tab" onclick="switchTab('all')">All Cases</div>
    </div>

    <div class="scrollable-container">
        <div id="caseTableMy">
            <table>
                <thead>
                    <tr>
                        <th>Case Number</th>
                        <th>Case Type</th>
                        <th>Court No</th>
                        <th>Posting Date</th>
                        <th>Mandal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $conn->prepare("
                        SELECT DISTINCT c.* FROM cases c
                        LEFT JOIN petitioners p ON p.case_id = c.case_id
                        LEFT JOIN respondents r ON r.case_id = c.case_id
                        WHERE (p.user_id = ? OR r.user_id = ?) AND c.mandal = ?
                        ORDER BY c.posting_date
                    ");
                    $stmt->bind_param("iis", $user_id, $user_id, $mandal);
                    $stmt->execute();
                    $my_cases = $stmt->get_result();
                    while ($row = $my_cases->fetch_assoc()): ?>
                        <tr onclick="window.location.href='case_details.php?case_id=<?= $row['case_id'] ?>'">
                            <td><?= htmlspecialchars($row['case_number']) ?></td>
                            <td><?= htmlspecialchars($row['case_type']) ?></td>
                            <td><?= htmlspecialchars($row['court_no']) ?></td>
                            <td><?= date('d-m-Y', strtotime($row['posting_date'])) ?></td>
                            <td><?= htmlspecialchars($row['mandal']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div id="caseTableAll">
            <table>
                <thead>
                    <tr>
                        <th>Case Number</th>
                        <th>Case Type</th>
                        <th>Court No</th>
                        <th>Posting Date</th>
                        <th>Mandal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
$stmt = $conn->prepare("
    SELECT DISTINCT c.* FROM cases c
    LEFT JOIN petitioners p ON p.case_id = c.case_id
    LEFT JOIN respondents r ON r.case_id = c.case_id
    WHERE c.mandal = ? OR p.user_id = ? OR r.user_id = ?
    ORDER BY c.posting_date DESC
");
$stmt->bind_param("sii", $mandal, $user_id, $user_id);
                    $stmt->execute();
                    $all_cases = $stmt->get_result();
                    while ($row = $all_cases->fetch_assoc()): ?>
                        <tr onclick="window.location.href='case_details.php?case_id=<?= $row['case_id'] ?>'">
                            <td><?= htmlspecialchars($row['case_number']) ?></td>
                            <td><?= htmlspecialchars($row['case_type']) ?></td>
                            <td><?= htmlspecialchars($row['court_no']) ?></td>
                            <td><?= date('d-m-Y', strtotime($row['posting_date'])) ?></td>
                            <td><?= htmlspecialchars($row['mandal']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
                    </div>
    <script>
    function switchTab(tab) {
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('#caseTableMy, #caseTableAll').forEach(e => e.style.display = 'none');

        if (tab === 'my') {
            document.querySelector('.tab:nth-child(1)').classList.add('active');
            document.getElementById('caseTableMy').style.display = 'block';
        } else {
            document.querySelector('.tab:nth-child(2)').classList.add('active');
            document.getElementById('caseTableAll').style.display = 'block';
        }
    }
    switchTab('my');
    </script>
<?php endif; ?>

</body>
</html>
