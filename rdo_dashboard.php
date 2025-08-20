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
// Get mandals assigned to this RDO
$mandals = [];
$mandal_sql = $conn->prepare("SELECT mandal_name FROM rdo_mandals WHERE rdo_id = ?");
$mandal_sql->bind_param("i", $user_id);
$mandal_sql->execute();
$mandal_result = $mandal_sql->get_result();
while ($row = $mandal_result->fetch_assoc()) {
    $mandals[] = $row['mandal_name'];
}

if (empty($mandals)) {
echo "<div class='main-content'><p>No mandals assigned to this RDO.</p></div>";
    exit();
}

$placeholders = implode(',', array_fill(0, count($mandals), '?'));
$types = str_repeat('s', count($mandals));

// Get selected filter values
$category_filter = $_GET['case_category'] ?? '';
$type_filter = $_GET['case_type'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Get distinct case categories
$case_categories = [];
$category_query = $conn->query("SELECT DISTINCT case_category FROM cases WHERE case_category IS NOT NULL AND case_category != ''");
while ($row = $category_query->fetch_assoc()) {
    $case_categories[] = $row['case_category'];
}

// Get distinct case types
$case_types = [];
$type_query = $conn->query("SELECT DISTINCT case_type FROM cases WHERE case_type IS NOT NULL AND case_type != ''");
while ($row = $type_query->fetch_assoc()) {
    $case_types[] = $row['case_type'];
}

// Status options
$status_options = ['Open', 'Closed', 'Pending'];

// Fetch "My Cases"
$my_cases_sql = "
    SELECT DISTINCT c.* FROM cases c
    LEFT JOIN petitioners p ON p.case_id = c.case_id
    LEFT JOIN respondents r ON r.case_id = c.case_id
    WHERE (p.user_id = ? OR r.user_id = ?) AND c.mandal IN ($placeholders)";
$types_my = "ii" . $types;
$params_my = [$user_id, $user_id, ...$mandals];

if (!empty($category_filter)) {
    $my_cases_sql .= " AND c.case_category = ?";
    $types_my .= "s";
    $params_my[] = $category_filter;
}
if (!empty($type_filter)) {
    $my_cases_sql .= " AND c.case_type = ?";
    $types_my .= "s";
    $params_my[] = $type_filter;
}
if (!empty($status_filter)) {
    $my_cases_sql .= " AND c.status = ?";
    $types_my .= "s";
    $params_my[] = $status_filter;
}

$my_cases_sql .= " ORDER BY c.posting_date";
$my_cases_stmt = $conn->prepare($my_cases_sql);
$my_cases_stmt->bind_param($types_my, ...$params_my);
$my_cases_stmt->execute();
$my_cases = $my_cases_stmt->get_result();

// Fetch "All Cases"
$all_cases_sql = "SELECT * FROM cases WHERE mandal IN ($placeholders)";
$types_all = $types;
$params_all = [...$mandals];

if (!empty($category_filter)) {
    $all_cases_sql .= " AND case_category = ?";
    $types_all .= "s";
    $params_all[] = $category_filter;
}
if (!empty($type_filter)) {
    $all_cases_sql .= " AND case_type = ?";
    $types_all .= "s";
    $params_all[] = $type_filter;
}
if (!empty($status_filter)) {
    $all_cases_sql .= " AND status = ?";
    $types_all .= "s";
    $params_all[] = $status_filter;
}

$all_cases_sql .= " ORDER BY posting_date";
$all_cases_stmt = $conn->prepare($all_cases_sql);
$all_cases_stmt->bind_param($types_all, ...$params_all);
$all_cases_stmt->execute();
$all_cases = $all_cases_stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>RDO Dashboard</title>
    <style>
     html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
            font-family: Arial, sans-serif;
            background: #f4f4f4;
        }

        .main-content {
            display: flex;
            flex-direction: column;
            height: 100vh;
            padding: 20px;
            box-sizing: border-box;
        }

        .scrollable-container {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            max-height: 100%;
            background: #fff;
            border-radius: 8px;
            padding: 15px;
        }

        .mandal-tiles {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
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
        }

        .tab.active {
            background: #007bff;
            color: white;
            font-weight: bold;
        }

        #caseTableMy, #caseTableAll {
            display: none;
        }

        table {
            width: 100%;
            background: white;
            border-collapse: collapse;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
        }

        th, td {
            padding: 12px;
            border: 1px solid #ddd;
        }

        th {
            background-color: #007bff;
            color: white;
        }

        tr:hover {
            background-color: #eef;
            cursor: pointer;
        }

        .filter-box {
            margin-bottom: 20px;
            padding: 10px 0;
            border-bottom: 1px solid #ccc;
            display: flex;
            justify-content: flex-start;
            align-items: flex-end;
            gap: 20px;
            flex-wrap: wrap;
        }

        .filter-box label {
            font-weight: bold;
            display: block;
            margin-bottom: 5px;
            color: #333;
        }

        .filter-box select {
            padding: 8px 10px;
            border-radius: 4px;
            border: 1px solid #ccc;
            min-width: 160px;
            background-color: #fff;
        }

        @media (max-width: 991px) {
            .filter-box {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .tabs {
                flex-direction: column;
                gap: 5px;
            }

            .mandal-tiles {
                flex-direction: column;
                gap: 10px;
            }

            table {
                min-width: 600px;
            }

            .scrollable-container {
                overflow-x: auto;
            }
        }

        @media (max-width: 576px) {
            .tab {
                font-size: 14px;
                padding: 8px 12px;
            }

            .mandal-tile {
                font-size: 14px;
                padding: 10px;
            }

            .filter-box select {
                width: 100%;
            }

            th, td {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
<div class="main-content">
    <h2>RDO Dashboard</h2>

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

    <!-- Filter Section -->
    <div class="filter-box">
        <form method="GET" action="" style="display: flex; gap: 20px; align-items: center;">
            <div>
                <label for="case_category">Case Category:</label><br>
                <select name="case_category" onchange="this.form.submit()">
                    <option value="">-- All --</option>
                    <?php foreach ($case_categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= $cat == $category_filter ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="case_type">Case Type:</label><br>
                <select name="case_type" onchange="this.form.submit()">
                    <option value="">-- All --</option>
                    <?php foreach ($case_types as $type): ?>
                        <option value="<?= htmlspecialchars($type) ?>" <?= $type == $type_filter ? 'selected' : '' ?>>
                            <?= htmlspecialchars($type) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="status">Status:</label><br>
                <select name="status" onchange="this.form.submit()">
                    <option value="">-- All --</option>
                    <?php foreach ($status_options as $status): ?>
                        <option value="<?= $status ?>" <?= $status == $status_filter ? 'selected' : '' ?>>
                            <?= $status ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>

    <!-- Tab Bar -->
    <div class="tabs">
        <div class="tab active" id="tab-my" onclick="switchTab('my')">My Cases</div>
        <div class="tab" id="tab-all" onclick="switchTab('all')">All Cases</div>
    </div>

    <!-- Scrollable Table Area -->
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
                <?php if ($my_cases->num_rows > 0): ?>
                    <?php while ($row = $my_cases->fetch_assoc()): ?>
                        <tr onclick="window.location.href='case_details.php?case_id=<?= $row['case_id'] ?>'">
                            <td><?= htmlspecialchars($row['case_number']) ?></td>
                            <td><?= htmlspecialchars($row['case_type']) ?></td>
                            <td><?= htmlspecialchars($row['court_no']) ?></td>
                            <td><?= date('d-m-Y', strtotime($row['posting_date'])) ?></td>
                            <td><?= htmlspecialchars($row['mandal']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align:center; color:red; font-style:italic;">No cases found.</td></tr>
                <?php endif; ?>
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
                <?php if ($all_cases->num_rows > 0): ?>
                    <?php while ($row = $all_cases->fetch_assoc()): ?>
                        <tr onclick="window.location.href='case_details.php?case_id=<?= $row['case_id'] ?>'">
                            <td><?= htmlspecialchars($row['case_number']) ?></td>
                            <td><?= htmlspecialchars($row['case_type']) ?></td>
                            <td><?= htmlspecialchars($row['court_no']) ?></td>
                            <td><?= date('d-m-Y', strtotime($row['posting_date'])) ?></td>
                            <td><?= htmlspecialchars($row['mandal']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align:center;">No cases found.</td></tr>
                <?php endif; ?>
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

// ✅ SHOW ALL CASES BY DEFAULT
switchTab('all');
</script>

</body>
</html>
