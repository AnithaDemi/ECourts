<?php
session_start();
include 'db_connect.php';
include 'header.php';
include 'case_alerts.php';

if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Unauthorized'); window.location.href='index.php';</script>";
    exit;
}

$user_id = $_SESSION['user_id'];
$category_filter = $_GET['case_category'] ?? '';
$type_filter = $_GET['case_type'] ?? '';
$status_filter = $_GET['status'] ?? '';
$view = $_GET['view'] ?? 'all';
$mandal_filter = $_GET['mandal'] ?? '';
$last3months = isset($_GET['last3months']) ? true : false;

$case_categories = [];
$cat_query = $conn->query("SELECT DISTINCT case_category FROM cases WHERE case_category IS NOT NULL AND case_category != ''");
while ($row = $cat_query->fetch_assoc()) {
    $case_categories[] = $row['case_category'];
}

$case_types = [];
$type_query = $conn->query("SELECT DISTINCT case_type FROM cases WHERE case_type IS NOT NULL AND case_type != ''");
while ($row = $type_query->fetch_assoc()) {
    $case_types[] = $row['case_type'];
}

$status_options = ['Open', 'Closed', 'Pending'];

$mandal_counts = [];
$mandal_sql = "SELECT mandal, COUNT(*) as case_count FROM cases GROUP BY mandal";
$mandal_result = $conn->query($mandal_sql);
while ($row = $mandal_result->fetch_assoc()) {
    $mandal_counts[] = $row;
}

$mandal_case_counts = [];

$result = mysqli_query($conn, "SELECT LOWER(mandal) as mandal, COUNT(*) AS total FROM cases GROUP BY mandal");

while ($row = mysqli_fetch_assoc($result)) {
    $mandal_case_counts[trim($row['mandal'])] = $row['total'];
}


$today = date('Y-m-d');
$three_months_ago = date('Y-m-d', strtotime('-3 months'));
$officer_filter = isset($_GET['officer']) ? trim($_GET['officer']) : '';

$sql = "
    SELECT DISTINCT c.*
    FROM cases c
    LEFT JOIN petitioners p ON c.case_id = p.case_id
    LEFT JOIN respondents r ON c.case_id = r.case_id
    WHERE TRIM(c.case_number) != ''
";
$params = [];
$types = "";

if ($view === 'my') {
    $sql .= " AND (p.user_id = ? OR r.user_id = ?)";
    $params[] = $user_id;
    $params[] = $user_id;
    $types .= "ii";
}

if (!empty($category_filter)) {
    $sql .= " AND case_category = ?";
    $params[] = $category_filter;
    $types .= "s";
}
if (!empty($type_filter)) {
    $sql .= " AND case_type = ?";
    $params[] = $type_filter;
    $types .= "s";
}
if (!empty($status_filter)) {
    $sql .= " AND status = ?";
    $params[] = $status_filter;
    $types .= "s";
}
if (!empty($mandal_filter)) {
    $sql .= " AND c.mandal = ?";
    $params[] = $mandal_filter;
    $types .= "s";
}
if ($last3months) {
    $sql .= " AND status = 'Pending' AND (posting_date BETWEEN ? AND ?)";
    $params[] = $three_months_ago;
    $params[] = $today;
    $types .= "ss";
}
if (!empty($officer_filter)) {
    $sql .= " AND (LOWER(p.name) LIKE ? OR LOWER(r.name) LIKE ?)";
    $params[] = "%" . strtolower($officer_filter) . "%";
    $params[] = "%" . strtolower($officer_filter) . "%";
    $types .= "ss";
}


$sql .= " ORDER BY (posting_date IS NULL), posting_date DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Collector Dashboard</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: white;
            margin: 0;
            padding: 0;
        }

        .dashboard-container {
            margin-left: 240px;
            padding: 30px;
            box-sizing: border-box;
        }

        h2 {
            color: #2c3e50;
            margin-bottom: 20px;
        }

        .filter-section {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.06);
            margin-bottom: 20px;
        }

        .filter-section label {
            font-weight: bold;
            margin-right: 10px;
        }

        .filter-section select {
            padding: 8px 12px;
            font-size: 14px;
            border-radius: 4px;
            border: 1px solid #ccc;
            min-width: 200px;
        }

        .case-table-container {
            max-height: 240px;
            overflow-y: auto;
            overflow-x: auto;
            border: 1px solid #ccc;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        td {
            padding: 12px 14px;
            border-bottom: 1px solid #eee;
            text-align: left;
            font-size: 12px;
        }

        th {
            background: #000000ff;
            color: #fff;
            position: sticky;
            top: 0;
            z-index: 1;
             padding: 12px 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
            font-size: 14px;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .no-data {
            margin-top: 20px;
            color: red;
            font-weight: bold;
        }

        .mandal-tiles-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 15px;
            background:white;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.06);
            width: 100%;
            min-height: 50px;
            max-height: 10vh;
            overflow-y: auto;
        }

        .mandal-tiles-container a {
            text-decoration: none;
        }

        .mandal-tile {
            background-color: #f0f8ff;
            border: 1px solid #007bff;
            border-radius: 8px;
            padding: 10px;
            text-align: center;
            font-size: 14px;
            color: #007bff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            height: 50px;
            box-shadow: 1px 1px 5px rgba(0,0,0,0.05);
            transition: transform 0.2s ease;
            overflow: hidden;
        }

        .mandal-name {
            font-weight: bold;
            font-size: 13px;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
            color:black;
        }

        .mandal-count {
            background-color: white;
            color: #000;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            margin-top: 5px;
        }

        .mandal-tile:hover {
            transform: scale(1.05);
            cursor: pointer;
        }

        .case-tabs {
            margin-bottom: 20px;
        }

        .tab-button {
            padding: 10px 20px;
            border: none;
            background: #f1f1f1;
            color: #333;
            cursor: pointer;
            font-size: 14px;
            border-radius: 5px 5px 0 0;
            margin-right: 10px;
            text-decoration: none;
        }

        .tab-button.active {
            background: #000000ff;
            color: #fff;
        }

        .highlight-pending {
            background-color: #fffacc !important;
        }

        .export-button {
            margin-bottom: 10px;
            padding: 8px 16px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .export-button:hover {
            background: #218838;
        }

        @media screen and (max-width: 768px) {
            .dashboard-container {
                margin-left: 0;
                padding: 20px;
            }
        }

        /*new css*/
    .hover-wrapper {
    position: relative;
    overflow: visible !important;
}

.hover-list {
    display: none;
    position: fixed; /* Fixed so it’s not constrained by scroll container */
    background: #ffffff;
    border: 1px solid #ccc;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    z-index: 9999;
    min-width: 160px;
    max-height: 300px;
    overflow-y: auto;
    border-radius: 6px;
    padding: 8px 0;
}

.hover-list a {
    display: block;
    padding: 8px 14px;
    font-size: 14px;
    color: #007bff;
    text-decoration: none;
    white-space: nowrap;
}

.hover-list a:hover {
    background: #f1f1f1;
}
/* Floating hover list outside the scroll container */
#hoverListBox {
    position: absolute;
    z-index: 99999;
    display: none;
    background: white;
    border: 1px solid #ccc;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    border-radius: 6px;
    padding: 8px 0;
    white-space: nowrap;
    max-height: 300px;
    overflow-y: auto;
    min-width: 220px;
}
#hoverListBox a {
    display: block;
    padding: 8px 14px;
    font-size: 14px;
    color: #007bff;
    text-decoration: none;
    white-space: nowrap;
}

#hoverListBox a:hover {
    background: #f1f1f1;
}
.filter-summary {
    margin: 15px 0;
    font-size: 16px;
    color: #333;
}

.filter-label {
    color: #555;
    font-weight: bold;
}

.filter-value {
    color: #007bff;
}

/*Responsive CSS*/

@media screen and (max-width: 768px) {
    .dashboard-container {
        margin-left: 0;
        padding: 15px;
    }

    .filter-section {
        padding: 15px;
    }

    .filter-section label,
    .filter-section select {
        display: block;
        width: 100%;
        margin-bottom: 10px;
    }

    .case-tabs {
        overflow-x: auto;
        white-space: nowrap;
    }

    .tab-button {
        font-size: 13px;
        padding: 8px 12px;
        margin-bottom: 8px;
    }

    .mandal-tiles-container {
        grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
        gap: 10px;
        max-height: none;
        overflow-y: visible;
    }

    .mandal-tile {
        font-size: 13px;
        padding: 8px;
        height: auto;
    }

    .mandal-name {
        font-size: 12px;
    }

    .mandal-count {
        font-size: 11px;
        padding: 3px 8px;
    }

    .export-button {
        width: 100%;
        font-size: 14px;
    }

    .case-table-container {
        max-height: none;
        overflow-x: auto;
    }

    table {
        min-width: 600px;
        font-size: 12px;
    }

    td, th {
        padding: 10px 12px;
    }

    h2 {
        font-size: 20px;
    }
}

@media screen and (max-width: 480px) {
    .tab-button {
        font-size: 12px;
        padding: 6px 10px;
    }

    .mandal-tile {
        font-size: 12px;
    }

    .mandal-name {
        font-size: 11px;
    }

    .mandal-count {
        font-size: 10px;
    }

    .hover-list,
    #hoverListBox {
        min-width: 180px;
    }

    .hover-list a,
    #hoverListBox a {
        font-size: 13px;
        padding: 6px 12px;
    }
}


    </style>
</head>
<body>

<div class="dashboard-container">
    <h2 style="color:blue">Collector Dashboard - <?= $view === 'my' ? "My Cases" : "All Cases" ?></h2>
<!--new code-->
<div class="mandal-tiles-container">
    <!-- Floating list container -->
<div id="hoverListBox"></div>

    <?php
    $divisions = [
        'Division A' => ["Abdullapurmet Mandal","Balapur Mandal", "Chevella Mandal", "Gandipet Mandal", "Hayathnagar Mandal"],
        'Division B' => ["Ibrahimpatnam Mandal","Kandukur Mandal", "Maheshwaram Mandal", "Moinabad Mandal","Farooqnagar Mandal",],
        'Division C' => [ "Rajendranagar Mandal","Saroornagar Mandal","Kadthal Mandal","Kothur Mandal"],
        'Division D' => [ "Serilingampally Mandal","Shankarpally Mandal","Madgul Mandal","Kondurg Mandal"],
        'Division E' => [ "Shabad Mandal","Manchal Mandal","Amangal Mandal", "Nandigam Mandal","Jilled Chowdergudem Mandal"],
        'Division F' => ["Shamshabad Mandal", "Yacharam Mandal","Talakondapalle Mandal","Keshampeta Mandal" ],
    ];

 foreach ($divisions as $division => $mandals): 
$mandals_with_counts = array_map(function($mandal) use ($mandal_case_counts) {
    $lookup = strtolower(trim($mandal));
    $count = isset($mandal_case_counts[$lookup]) ? $mandal_case_counts[$lookup] : 0;
    return ['label' => $mandal . ' (' . $count . ')', 'value' => $mandal];
}, $mandals);
?>
    <div class="mandal-tile hover-tile"
         data-mandals='<?= json_encode($mandals_with_counts) ?>'
         data-division="<?= htmlspecialchars($division) ?>">
        <div class="mandal-name"><?= htmlspecialchars($division) ?></div>
        <div class="mandal-count"><?= count($mandals) ?> Mandals</div>
    </div>
<?php endforeach; ?>

    <!-- District Officers -->
    <div class="mandal-tile hover-tile"
         data-officers='<?= json_encode(["Sri Goutham Kumar", "Sri C Narayana Reddy, IAS, Collector, RRD", "Sri N Srinivas Reddy","Sri K Shashanka IAS"]) ?>'
         data-division="District Officers">
        <div class="mandal-name">District Officers</div>
        <div class="mandal-count">View</div>
    </div>
</div>

    <div class="case-tabs">
        <a href="?view=all" class="tab-button <?= $view === 'all' ? 'active' : '' ?>">All Cases</a>
        <a href="?view=my" class="tab-button <?= $view === 'my' ? 'active' : '' ?>">My Cases</a>
    </div>

    <div class="filter-section">
        <form method="GET" action="collector_dashboard.php" id="filterForm" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <input type="hidden" name="view" value="<?= htmlspecialchars($view) ?>">
            <?php if (!empty($mandal_filter)): ?>
                <input type="hidden" name="mandal" value="<?= htmlspecialchars($mandal_filter) ?>">
            <?php endif; ?>
            <div>
                <label for="case_category">Category</label>
                <select name="case_category" id="case_category">
                    <option value="">-- All --</option>
                    <?php foreach ($case_categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= ($cat == $category_filter ? 'selected' : '') ?>><?= htmlspecialchars($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="case_type">Type</label>
                <select name="case_type" id="case_type">
                    <option value="">-- All --</option>
                    <?php foreach ($case_types as $type): ?>
                        <option value="<?= htmlspecialchars($type) ?>" <?= ($type == $type_filter ? 'selected' : '') ?>><?= htmlspecialchars($type) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="status">Status</label>
                <select name="status" id="status">
                    <option value="">-- All --</option>
                    <?php foreach ($status_options as $status): ?>
                        <option value="<?= $status ?>" <?= ($status == $status_filter ? 'selected' : '') ?>><?= $status ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label><input type="checkbox" name="last3months" onchange="this.form.submit()" <?= $last3months ? 'checked' : '' ?>> Last 3 Months Pending</label>
            </div>
        </form>
    </div>

    <?php if ($result->num_rows > 0): ?>

        <button class="export-button" onclick="exportTableToExcel('casesTable', 'Case_Report')">Download Report</button>

        <?php
$filterTitleParts = [];

if (!empty($mandal_filter)) {
    $filterTitleParts[] = "<span class='filter-label'>Mandal:</span> <span class='filter-value'>" . htmlspecialchars($mandal_filter) . "</span>";
}
if (!empty($type_filter)) {
    $filterTitleParts[] = "<span class='filter-label'>Case Type:</span> <span class='filter-value'>" . htmlspecialchars($type_filter) . "</span>";
}
if (!empty($category_filter)) {
    $filterTitleParts[] = "<span class='filter-label'>Category:</span> <span class='filter-value'>" . htmlspecialchars($category_filter) . "</span>";
}
if (!empty($status_filter)) {
    $filterTitleParts[] = "<span class='filter-label'>Status:</span> <span class='filter-value'>" . htmlspecialchars($status_filter) . "</span>";
}
if ($last3months) {
    $filterTitleParts[] = "<span class='filter-label'>Time:</span> <span class='filter-value'>Last 3 Months Pending</span>";
}
if (!empty($officer_filter)) {
    $filterTitleParts[] = "<span class='filter-label'>Officer:</span> <span class='filter-value'>" . htmlspecialchars($officer_filter) . "</span>";
}

if (!empty($filterTitleParts)) {
    echo "<div class='filter-summary'>" . implode(" &nbsp;|&nbsp; ", $filterTitleParts) . "</div>";
}
?>
        <div class="case-table-container">
            <table id="casesTable">
                <thead>
                    <tr>
                        <th>Number</th>
                        <th>Type</th>
                        <th>Subject</th>
                        <th>Advocate</th>
                        <th>Posting Date</th>
                        <th>Mandal</th>
                        <th>Status</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr onclick="window.location.href='case_details.php?case_id=<?= $row['case_id'] ?>'" style="cursor: pointer;" class="<?= $row['status'] === 'Pending' ? 'highlight-pending' : '' ?>">
                        <td><?= htmlspecialchars($row['case_number']) ?></td>
                        <td><?= htmlspecialchars($row['case_type']) ?></td>
                        <td><?= htmlspecialchars($row['subject']) ?></td>
                        <td><?= htmlspecialchars($row['advocate']) ?></td>
                        <td><?= htmlspecialchars($row['posting_date']) ?></td>
                        <td><?= htmlspecialchars($row['mandal']) ?></td>
                        <td><?= htmlspecialchars($row['status']) ?></td>
                        <td><?= htmlspecialchars($row['remarks']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="no-data">No cases found.</div>
    <?php endif; ?>
</div>

<script>
    document.querySelectorAll('#case_category, #case_type, #status').forEach(el => {
        el.addEventListener('change', () => document.getElementById('filterForm').submit());
    });

    function exportTableToExcel(tableID, filename = '') {
        let dataType = 'application/vnd.ms-excel';
        let table = document.getElementById(tableID);
        let tableHTML = table.outerHTML.replace(/ /g, '%20');
        filename = filename ? filename + '.xls' : 'case_data.xls';
        let downloadLink = document.createElement("a");
        document.body.appendChild(downloadLink);
        downloadLink.href = 'data:' + dataType + ', ' + tableHTML;
        downloadLink.download = filename;
        downloadLink.click();
        document.body.removeChild(downloadLink);
    }

    /*Additional script new*/
const hoverListBox = document.getElementById("hoverListBox");
let hoverTimeout;

// Show hover list
function showHoverList(tile, items, isOfficer = false) {
    hoverListBox.innerHTML = '';
    const view = "<?= htmlspecialchars($view) ?>";

items.forEach(item => {
    const link = document.createElement('a');
    const label = item.label || item; // item is either object or string
    const value = item.value || item;

    link.href = isOfficer
        ? `collector_dashboard.php?officer=${encodeURIComponent(value)}&view=${view}`
        : `collector_dashboard.php?mandal=${encodeURIComponent(value)}&view=${view}`;
    link.textContent = label;
    hoverListBox.appendChild(link);
});

    const rect = tile.getBoundingClientRect();
    const scrollTop = window.scrollY;
    const scrollLeft = window.scrollX;

    const hoverWidth = 220;
    const hoverHeight = hoverListBox.scrollHeight || 180;

    let left = rect.right + scrollLeft + 8; // default: right of tile
    let top = rect.top + scrollTop;         // align to top of tile

    // If going off right edge, show to the left
    if (left + hoverWidth > window.innerWidth + scrollLeft) {
        left = rect.left + scrollLeft - hoverWidth - 8;
    }

    // Prevent going below screen
    if (top + hoverHeight > window.innerHeight + scrollTop) {
        top = window.innerHeight + scrollTop - hoverHeight - 10;
    }

    // Avoid going above screen
    if (top < scrollTop) {
        top = scrollTop + 10;
    }

    hoverListBox.style.top = `${top}px`;
    hoverListBox.style.left = `${left}px`;
    hoverListBox.style.display = 'block';
    hoverListBox.style.zIndex = '99999';
}

// Hide hover list with delay
function hideHoverListDelayed() {
    hoverTimeout = setTimeout(() => {
        hoverListBox.style.display = 'none';
    }, 200); // small delay to allow cursor to enter
}

// Cancel hide if mouse re-enters
function cancelHideHoverList() {
    clearTimeout(hoverTimeout);
}

// Add event listeners
document.querySelectorAll('.hover-tile').forEach(tile => {
    tile.addEventListener('mouseenter', () => {
        cancelHideHoverList();
        const mandals = tile.dataset.mandals ? JSON.parse(tile.dataset.mandals) : null;
        const officers = tile.dataset.officers ? JSON.parse(tile.dataset.officers) : null;
        showHoverList(tile, mandals || officers, !!officers);
    });

    tile.addEventListener('mouseleave', hideHoverListDelayed);
});

hoverListBox.addEventListener('mouseenter', cancelHideHoverList);
hoverListBox.addEventListener('mouseleave', hideHoverListDelayed);
</script>

</body>
</html>
