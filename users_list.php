<?php
session_start();
include 'db_connect.php';
include 'header.php';
include 'case_alerts.php';

$mandals = [
    "Abdullapurmet Mandal", "Balapur Mandal", "Chevella Mandal", "Gandipet Mandal", "Hayathnagar Mandal",
    "Ibrahimpatnam Mandal", "Kandukur Mandal", "Maheshwaram Mandal", "Moinabad Mandal", "Rajendranagar Mandal",
    "Saroornagar Mandal", "Serilingampally Mandal", "Shabad Mandal", "Shamshabad Mandal", "Yacharam Mandal"
];

$professions = ["RDO", "MRO", "Thasildar", "Collector", "User"];

// Handle status change by Collector
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['change_status_user_id']) && $_SESSION['profession'] === 'Collector') {
        $userId = $_POST['change_status_user_id'];
        $newStatus = $_POST['new_status'];
        $stmt = $conn->prepare("UPDATE users SET status=? WHERE id=?");
        $stmt->bind_param("si", $newStatus, $userId);
        $stmt->execute();
    }
    if (isset($_POST['update_user'])) {
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, profession=? WHERE id=?");
        $stmt->bind_param("ssssi", $_POST['name'], $_POST['email'], $_POST['phone'], $_POST['profession'], $_POST['id']);
        $stmt->execute();

        $conn->query("DELETE FROM rdo_mandals WHERE rdo_id = " . intval($_POST['id']));
        if (!empty($_POST['mandals'])) {
            $insertStmt = $conn->prepare("INSERT INTO rdo_mandals (rdo_id, mandal_name) VALUES (?, ?)");
            foreach ($_POST['mandals'] as $mandal) {
                $insertStmt->bind_param("is", $_POST['id'], $mandal);
                $insertStmt->execute();
            }
        }
    }
}
$updateSuccess = false; // initialize flag

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_user'])) {
$stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, profession=?, status=? WHERE id=?");
$stmt->bind_param("sssssi", $_POST['name'], $_POST['email'], $_POST['phone'], $_POST['profession'], $_POST['status'], $_POST['id']);
        $stmt->execute();

        $conn->query("DELETE FROM rdo_mandals WHERE rdo_id = " . intval($_POST['id']));
        if (!empty($_POST['mandals'])) {
            $insertStmt = $conn->prepare("INSERT INTO rdo_mandals (rdo_id, mandal_name) VALUES (?, ?)");
            foreach ($_POST['mandals'] as $mandal) {
                $insertStmt->bind_param("is", $_POST['id'], $mandal);
                $insertStmt->execute();
            }
        }

        $updateSuccess = true; // set flag
    }
}


$sql = "SELECT u.id, u.name, u.profession, u.email, u.phone, u.status,
        GROUP_CONCAT(r.mandal_name) AS mandals
        FROM users u
        LEFT JOIN rdo_mandals r ON u.id = r.rdo_id
        GROUP BY u.id";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Users List</title>
    <style>
body {
    font-family: Arial;
    background: #f4f4f4;
    margin: 0;
}
.main-content {
    margin-left: 220px;
    padding: 20px;
}
h2 {
    margin-bottom: 20px;
}
.create-btn {
    background: green;
    color: white;
    padding: 10px 15px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    margin-right:55px;
}
table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    margin-top: 20px;
}
th, td {
    padding: 10px;
    border: 1px solid #ccc;
}
th {
    background: #007bff;
    color: white;
}
.action-btn {
    padding: 6px 12px;
    border-radius: 4px;
    cursor: pointer;
    border: none;
    color: white;
}
.edit-btn {
    background: #ffc107;
    color: black;
}
.view-btn {
    background: #17a2b8;
}
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.modal {
    display: none;
    position: fixed;
    z-index: 999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}
.modal-content {
    background-color: #fff;
    margin: 5% auto;
    padding: 20px;
    width: 450px;
    border-radius: 10px;
    position: relative;
}
.close-btn {
    position: absolute;
    top: 10px;
    right: 15px;
    font-size: 18px;
    font-weight: bold;
    cursor: pointer;
}
label {
    display: block;
    margin: 8px 0 4px;
}
input, select {
    width: 100%;
    padding: 6px;
    margin-bottom: 10px;
}
.view-label {
    display: inline-block;
    width: 140px;
    font-weight: bold;
    text-align: left;
}
.view-row {
    display: flex;
    margin-bottom: 8px;
    flex-wrap: wrap;
}

/* Responsive Design */
/* Mobile and Tablet Responsive Styles */
@media (max-width: 1024px) {
    .main-content {
        margin-left: 0;
        padding: 10px;
    }

    .page-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .create-btn {
        width: 100%;
        text-align: center;
    }

    table {
        border: none;
    }

    thead {
        display: none;
    }

    tr {
        display: block;
        margin-bottom: 20px;
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        padding: 10px;
    }

    td {
        display: block;
        text-align: right;
        padding-left: 50%;
        position: relative;
        border: none;
        border-bottom: 1px solid #eee;
    }

    td::before {
        content: attr(data-label);
        position: absolute;
        left: 10px;
        width: 45%;
        font-weight: bold;
        text-align: left;
    }

    .modal-content {
        width: 95%;
        max-width: 500px;
    }

    input, select {
        width: 100%;
        padding: 10px;
        font-size: 16px;
    }

    .action-btn {
        width: 48%;
        font-size: 14px;
    }
}
    </style>
    <script>
        function openModal(id) {
            document.getElementById(id).style.display = 'block';
        }
        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }
    </script>
</head>
<body>
<div class="main-content">
    <div class="page-header">
        <h2 style="text-align:center; color:blue">Users List</h2>
        <button class="create-btn" onclick="location.href='create_user.php'">➕ Create User</button>
    </div>
    <table>
        <thead>
        <tr>
            <th>Name</th>
            <th>Profession</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php while($row = $result->fetch_assoc()):
            $mandalsArr = $row['mandals'] ? explode(',', $row['mandals']) : [];
        ?>
<tr>
    <td data-label="Name"><?= htmlspecialchars($row['name']) ?></td>
    <td data-label="Profession"><?= htmlspecialchars($row['profession']) ?></td>
    <td data-label="Email"><?= htmlspecialchars($row['email']) ?></td>
    <td data-label="Phone"><?= htmlspecialchars($row['phone']) ?></td>
    <td data-label="Status">
<?php if (isset($_SESSION['profession']) && $_SESSION['profession'] === 'Collector'): ?>
            <form method="post" style="display:inline;" onsubmit="return confirm('Change user status?');">
                <input type="hidden" name="change_status_user_id" value="<?= $row['id'] ?>">
                <select name="new_status" onchange="this.form.submit()">
                    <option value="Active" <?= $row['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Inactive" <?= $row['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </form>
        <?php else: ?>
            <span style="color:<?= $row['status'] === 'Active' ? 'green' : 'red' ?>">
                <?= htmlspecialchars($row['status']) ?>
            </span>
        <?php endif; ?>
    </td>
    <td data-label="Actions">
        <button class="action-btn edit-btn" onclick="openModal('editModal<?= $row['id'] ?>')">Edit</button>
        <button class="action-btn view-btn" onclick="openModal('viewModal<?= $row['id'] ?>')">View</button>
    </td>
</tr>

            <div id="editModal<?= $row['id'] ?>" class="modal">
                <div class="modal-content">
                    <span class="close-btn" onclick="closeModal('editModal<?= $row['id'] ?>')">&times;</span>
                    <h3>Edit User - <?= htmlspecialchars($row['name']) ?></h3>
                    <form method="post">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <input type="hidden" name="update_user" value="1">
                        <label>Name:</label>
                        <input type="text" name="name" value="<?= htmlspecialchars($row['name']) ?>" required>

                        <label>Email:</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($row['email']) ?>" required>

                        <label>Phone:</label>
                        <input type="text" name="phone" value="<?= htmlspecialchars($row['phone']) ?>" required>

                        <label>Profession:</label>
                        <select name="profession" required>
                            <?php foreach ($professions as $p): ?>
                                <option value="<?= $p ?>" <?= $p === $row['profession'] ? 'selected' : '' ?>><?= $p ?></option>
                            <?php endforeach; ?>
                        </select>

<?php if ($row['profession'] === 'RDO'): ?>
    <label>Mandals:</label>
    <div style="max-height: 120px; overflow-y: auto; border: 1px solid #ccc; padding: 5px;">
        <?php foreach ($mandals as $m): ?>
            <div>
                <label>
                    <input type="checkbox" name="mandals[]" value="<?= $m ?>" <?= in_array($m, $mandalsArr) ? 'checked' : '' ?>>
                    <?= $m ?>
                </label>
            </div>
        <?php endforeach; ?>
    </div>
<?php elseif (in_array($row['profession'], ['MRO', 'Thasildar'])): ?>
    <label>Mandal:</label>
    <select name="mandals[]" required>
        <option value="">--Select Mandal--</option>
        <?php foreach ($mandals as $m): ?>
            <option value="<?= $m ?>" <?= in_array($m, $mandalsArr) ? 'selected' : '' ?>><?= $m ?></option>
        <?php endforeach; ?>
    </select>
<?php endif; ?>
<label>Status:</label>
<select name="status" required>
    <option value="Active" <?= $row['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
    <option value="Inactive" <?= $row['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
</select>


<div style="display: flex; justify-content: space-between;">
    <button type="submit" class="action-btn" style="background-color: green;">Update</button>
    <button type="button" class="action-btn" style="background-color: red;" onclick="closeModal('editModal<?= $row['id'] ?>')">Cancel</button>
</div>
                    </form>
                </div>
            </div>

<div id="viewModal<?= $row['id'] ?>" class="modal">
    <div class="modal-content" style="font-family: Arial;">
        <span class="close-btn" onclick="closeModal('viewModal<?= $row['id'] ?>')">&times;</span>
        <h3>View User - <?= htmlspecialchars($row['name']) ?></h3>
        <pre style="font-size: 15px;">
Name           : <?= htmlspecialchars($row['name']) ?>

Email Address  : <?= htmlspecialchars($row['email']) ?>

Phone          : <?= htmlspecialchars($row['phone']) ?>

Profession     : <?= htmlspecialchars($row['profession']) ?>

Mandals        : <?= htmlspecialchars($row['mandals']) ?>

Status         : <?= htmlspecialchars($row['status']) ?>
        </pre>
    </div>
</div>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php if ($updateSuccess): ?>
<script>
    alert("User updated successfully!");
</script>
<?php endif; ?>

</body>
</html>
