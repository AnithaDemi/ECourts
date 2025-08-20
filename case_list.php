<?php
session_start();
include 'db_connect.php';
include 'header.php';
include 'case_alerts.php';

$profession = strtolower($_SESSION['profession'] ?? '');
$user_mandals = $_SESSION['mandals'] ?? [];

$case_category_filter = $_GET['case_category'] ?? '';
$case_type_filter = $_GET['case_type'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Base query
$filter_clauses = [];
$params = [];
$types = '';

// Add filters if provided
if ($case_category_filter !== '') {
    $filter_clauses[] = 'c.case_category = ?';
    $params[] = $case_category_filter;
    $types .= 's';
}

if ($case_type_filter !== '') {
    $filter_clauses[] = 'c.case_type = ?';
    $params[] = $case_type_filter;
    $types .= 's';
}

if ($status_filter !== '') {
    $filter_clauses[] = 'c.status = ?';
    $params[] = $status_filter;
    $types .= 's';
}

// Collector sees all
if ($profession === 'collector') {
    $sql = "SELECT 
                c.case_id,
                c.case_number,
                c.case_category,
                c.case_type,
                c.status,
                c.mandal,
                c.court_no,
                (SELECT GROUP_CONCAT(name SEPARATOR ', ') FROM petitioners WHERE case_id = c.case_id) AS petitioner_names,
                (SELECT GROUP_CONCAT(name SEPARATOR ', ') FROM respondents WHERE case_id = c.case_id) AS respondent_names
            FROM cases c";

    if (!empty($filter_clauses)) {
        $sql .= " WHERE " . implode(' AND ', $filter_clauses);
    }

    $sql .= " ORDER BY c.posting_date DESC";

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

} else {
    if (!is_array($user_mandals) || count($user_mandals) === 0) {
        die("No assigned mandals found. Please contact admin.");
    }

    $mandal_placeholders = implode(',', array_fill(0, count($user_mandals), '?'));
    $mandal_clause = "c.mandal IN ($mandal_placeholders)";
    $sql = "SELECT 
                c.case_id,
                c.case_number,
                c.case_category,
                c.case_type,
                c.status,
                c.mandal,
                c.court_no,
                (SELECT GROUP_CONCAT(name SEPARATOR ', ') FROM petitioners WHERE case_id = c.case_id) AS petitioner_names,
                (SELECT GROUP_CONCAT(name SEPARATOR ', ') FROM respondents WHERE case_id = c.case_id) AS respondent_names
            FROM cases c WHERE $mandal_clause";

    if (!empty($filter_clauses)) {
        $sql .= " AND " . implode(' AND ', $filter_clauses);
    }

    $sql .= " ORDER BY c.posting_date DESC";

    $stmt = $conn->prepare($sql);
    $all_params = array_merge($user_mandals, $params);
    $all_types = str_repeat('s', count($user_mandals)) . $types;

    $stmt->bind_param($all_types, ...$all_params);
}

$stmt->execute();
$result = $stmt->get_result();

// Fetch distinct filter options
$category_options = $conn->query("SELECT DISTINCT case_category FROM cases WHERE case_category IS NOT NULL");
$type_options = $conn->query("SELECT DISTINCT case_type FROM cases WHERE case_type IS NOT NULL");
$status_options = $conn->query("SELECT DISTINCT status FROM cases WHERE status IS NOT NULL");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Case List</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f4f4;
        }
        .main-content {
            padding: 20px;
            margin-left: 250px;
            max-width: calc(100% - 250px);
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            align-items: center;
            padding: 10px 0 20px;
        }
        .page-header h2 {
            margin: 0;
            font-size: 24px;
            flex: 1;
            text-align: center;
        }
        .create-btn {
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
        }
        .create-btn:hover {
            background-color: #0056b3;
        }
         .edit-btn {
            background-color: #ffffffff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
        }
        .edit:hover {
            background-color: #bce0e4ff;
        }

        .container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .table-container {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            font-size:13px;
        }
        th {
            background-color: #007bff;
            color: white;
        }
        tr:hover {
            background-color: #f1f1f1;
            cursor: pointer;
        }
        @media (max-width: 767px) {
            table {
                font-size: 14px;
                min-width: unset;
            }
        }
        .scrollable-table-container {
    max-height: 500px; /* or adjust to your layout */
    overflow-y: auto;
    border: 1px solid #ccc;
    border-radius: 5px;
}
.scrollable-table-container table {
    width: 100%;
    border-collapse: collapse;
}
.scrollable-table-container th, 
.scrollable-table-container td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}
.scrollable-table-container th {
    background-color: #007bff;
    color: white;
    position: sticky;
    top: 0;
    z-index: 1;
}
/*Responsive CSS*/

@media screen and (max-width: 768px) {
    .main-content {
        margin-left: 0;
        max-width: 100%;
        padding: 15px;
    }

    .page-header {
        flex-direction: column;
        align-items: stretch;
        text-align: center;
    }

    .page-header h2 {
        font-size: 20px;
        margin-bottom: 10px;
    }

    .create-btn, .edit-btn {
        width: 100%;
        font-size: 16px;
        padding: 12px;
    }

    .container {
        padding: 15px;
    }

    .table-container {
        overflow-x: auto;
    }

    table {
        font-size: 13px;
        min-width: 600px;
    }

    .scrollable-table-container {
        max-height: 300px;
        overflow-x: auto;
        overflow-y: auto;
    }
}
    </style>
</head>
<body>
<div class="main-content">
    <div class="page-header">
        <h2>Case List (<?= date("F Y") ?>)</h2>
        <a href="create_case.php" class="create-btn">+ Create Case</a>
    </div>

    <!-- Filters -->
    <form method="GET" style="margin-bottom: 20px; display: flex; gap: 15px; flex-wrap: wrap;">
        <div>
            <label>Category
                <select name="case_category" onchange="this.form.submit()">
                    <option value="">All</option>
                    <?php while ($row = $category_options->fetch_assoc()): ?>
                        <option value="<?= $row['case_category'] ?>" <?= $row['case_category'] === $case_category_filter ? 'selected' : '' ?>>
                            <?= $row['case_category'] ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </label>
        </div>

        <div>
            <label>Type:
                <select name="case_type" onchange="this.form.submit()">
                    <option value="">All</option>
                    <?php while ($row = $type_options->fetch_assoc()): ?>
                        <option value="<?= $row['case_type'] ?>" <?= $row['case_type'] === $case_type_filter ? 'selected' : '' ?>>
                            <?= $row['case_type'] ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </label>
        </div>

        <div>
            <label>Status:
                <select name="status" onchange="this.form.submit()">
                    <option value="">All</option>
                    <?php while ($row = $status_options->fetch_assoc()): ?>
                        <option value="<?= $row['status'] ?>" <?= $row['status'] === $status_filter ? 'selected' : '' ?>>
                            <?= $row['status'] ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </label>
        </div>

    </form>

    <div class="container">
        <div class="scrollable-table-container">
            <table>
<thead>
    <tr>
        <th>Case Number</th>
        <th>Case Type</th>
        <th>Mandal</th>
        <th>Court No</th>
        <th>Petitioner(s)</th>
        <th>Respondent(s)</th>
        <th>Actions</th> <!-- New Column -->
    </tr>
</thead>
<tbody>
<?php if ($result->num_rows > 0): ?>
    <?php while($row = $result->fetch_assoc()): ?>
        <?php
            if (empty($row['case_type']) || empty($row['case_number']) || empty($row['mandal'])) {
                continue;
            }
        ?>
        <tr>
            <td onclick="window.location.href='case_details.php?case_id=<?= $row['case_id'] ?>'"><?= htmlspecialchars($row['case_number']) ?></td>
            <td onclick="window.location.href='case_details.php?case_id=<?= $row['case_id'] ?>'"><?= htmlspecialchars($row['case_type']) ?></td>
            <td onclick="window.location.href='case_details.php?case_id=<?= $row['case_id'] ?>'"><?= htmlspecialchars($row['mandal']) ?></td>
            <td onclick="window.location.href='case_details.php?case_id=<?= $row['case_id'] ?>'"><?= htmlspecialchars($row['court_no']) ?></td>
            <td onclick="window.location.href='case_details.php?case_id=<?= $row['case_id'] ?>'"><?= htmlspecialchars($row['petitioner_names']) ?></td>
            <td onclick="window.location.href='case_details.php?case_id=<?= $row['case_id'] ?>'"><?= htmlspecialchars($row['respondent_names']) ?></td>
            <?php
$subject = $row['subject'] ?? '';
$mandal = $row['mandal'] ?? '';
$location_name = '';
$map_query = '';

// Try to extract village name from subject (e.g., "... at Gollur village")
if (!empty($subject) && preg_match('/\bat\s+([a-zA-Z\s]+?)(?:\s+village|\s|$)/i', $subject, $matches)) {
    $village = trim($matches[1]);
    $location_name = $village . ' village';
    $map_query = urlencode($location_name);
}

// Fallback to mandal if village not found
if (empty($location_name) && !empty($mandal)) {
    $location_name = $mandal . ' Mandal';
    $map_query = urlencode($location_name);
}

// Final fallback
if (empty($location_name)) {
    $location_name = 'Rangareddy District, Telangana';
    $map_query = urlencode($location_name);
}
?>

<td>
    <div style="display: inline-flex; gap: 6px; align-items: center;">
        <a href="edit_case.php?case_id=<?= $row['case_id'] ?>" 
           class="edit-btn" 
           style="padding: 4px 10px; font-size: 14px;">✏️</a>

        <a href="https://www.google.com/maps/search/?api=1&query=<?= $map_query ?>" 
           target="_blank" 
           title="View Location on Map" 
           style="font-size: 16px; color: #da251eff;">📍</a>
    </div>
</td>

</tr>
    <?php endwhile; ?>
<?php else: ?>
    <tr>
        <td colspan="7" style="text-align: center;">No cases found for <?= date("F Y") ?>.</td>
    </tr>
<?php endif; ?>
</tbody>
        </table>
    </div>
</div>
</body>
</html>
