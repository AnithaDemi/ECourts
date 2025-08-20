<?php
include 'db_connect.php';
include 'case_alerts.php';

$search_mandal = $_GET['mandal'] ?? '';

// Fetch case list with latest update per case
$sql = "
    SELECT 
        c.case_id,
        c.case_type,
        c.court_no,
        c.posting_date,
        c.mandal,
        (SELECT GROUP_CONCAT(name SEPARATOR ', ') FROM petitioners WHERE case_id = c.case_id) AS petitioner_names,
        (SELECT GROUP_CONCAT(name SEPARATOR ', ') FROM respondents WHERE case_id = c.case_id) AS respondent_names
    FROM cases c
";

if (!empty($search_mandal)) {
    $sql .= " WHERE c.mandal LIKE ? ";
}

$sql .= " ORDER BY MONTH(c.posting_date) = MONTH(CURDATE()) DESC, c.posting_date DESC";

$stmt = $conn->prepare($sql);
if (!empty($search_mandal)) {
    $like_mandal = "%" . $search_mandal . "%";
    $stmt->bind_param("s", $like_mandal);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Public Case List</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: Arial; background: #f4f4f4; margin: 0; padding: 20px; }
        .container { background: white; padding: 20px; border-radius: 10px; max-width: 1200px; margin: auto; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; }
        .search-bar { text-align: center; margin-bottom: 20px; }
        .search-bar input[type="text"] { padding: 8px; width: 300px; border: 1px solid #ccc; border-radius: 5px; }
        .search-bar button { padding: 8px 12px; border: none; background: #007bff; color: white; border-radius: 5px; cursor: pointer; }
        .search-bar button:hover { background: #0056b3; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 10px; border-bottom: 1px solid #ddd; text-align: left; }
        th { background-color: #007bff; color: white; }
        tr:hover { background-color: #f9f9f9; cursor: pointer; }
        .no-results { text-align: center; padding: 20px; font-style: italic; color: gray; }
    </style>
</head>
<body>
    <div class="container">
        <h2>📄 Public Case List (<?= date("F Y") ?>)</h2>

        <div class="search-bar">
            <form method="GET" action="">
                <input type="text" name="mandal" placeholder="Search by Mandal..." value="<?= htmlspecialchars($search_mandal) ?>">
                <button type="submit">Search</button>
            </form>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Case Type</th>
                    <th>Court No</th>
                    <th>Petitioner(s)</th>
                    <th>Respondent(s)</th>
                    <th>Posting Date</th>
                    <th>Mandal</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <tr onclick="window.location.href='public_case_details.php?case_id=<?= $row['case_id'] ?>'">
                            <td><?= htmlspecialchars($row['case_type']) ?></td>
                            <td><?= htmlspecialchars($row['court_no']) ?></td>
                            <td><?= htmlspecialchars($row['petitioner_names']) ?></td>
                            <td><?= htmlspecialchars($row['respondent_names']) ?></td>
                            <td><?= date("d-m-Y", strtotime($row['posting_date'])) ?></td>
                            <td><?= htmlspecialchars($row['mandal']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="no-results">No cases found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
