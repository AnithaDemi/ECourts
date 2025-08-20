<?php
session_start();
include 'db_connect.php';
include 'header.php';

$emailError = "";
$mandals = [
    "Abdullapurmet Mandal",
    "Balapur Mandal",
    "Chevella Mandal",
    "Gandipet Mandal",
    "Hayathnagar Mandal",
    "Ibrahimpatnam Mandal",
    "Kandukur Mandal",
    "Maheshwaram Mandal",
    "Moinabad Mandal",
    "Rajendranagar Mandal",
    "Saroornagar Mandal",
    "Serilingampally Mandal",
    "Shabad Mandal",
    "Shamshabad Mandal",
    "Yacharam Mandal","Shankarpally Mandal","Manchal Mandal","Madgul Mandal","Amangal Mandal", "Talakondapalle Mandal", "Keshampeta Mandal","Kadthal Mandal", "Kothur Mandal","Nandigam Mandal","Farooqnagar Mandal","Kondurg Mandal","Jilled Chowdergudem Mandal"
];
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $profession = trim($_POST['profession']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $checkStmt->bind_param("s", $email);
    $checkStmt->execute();
    $checkStmt->store_result();

    if ($checkStmt->num_rows > 0) {
        $emailError = "Email already used.";
    } else {
$mandal = null;
$professionLower = strtolower($profession);

if (in_array($professionLower, ['rdo', 'mro', 'thasildar']) && !empty($_POST['mandals'])) {
    $mandals = $_POST['mandals'];

    // For Thasildar: only one mandal allowed
    if ($professionLower === 'thasildar') {
        $mandal = $mandals[0];
    } else {
        // For RDO or MRO: store all as comma-separated string
        $mandal = implode(', ', $mandals);
    }
}

$stmt = $conn->prepare("INSERT INTO users (name, profession, email, phone, password, mandal) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssssss", $name, $profession, $email, $phone, $password, $mandal);

if ($stmt->execute()) {
    $user_id = $stmt->insert_id;

    // Optionally also insert into `rdo_mandals` if needed
    if (!empty($mandals)) {
        $insertMandalStmt = $conn->prepare("INSERT INTO rdo_mandals (rdo_id, mandal_name) VALUES (?, ?)");
        foreach ($mandals as $m) {
            $insertMandalStmt->bind_param("is", $user_id, $m);
            $insertMandalStmt->execute();
        }
        $insertMandalStmt->close();
    }

    header("Location: users_list.php");
    exit();
} else {
    $emailError = "Error: " . $stmt->error;
}
        $stmt->close();
    }

    $checkStmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create User</title>
    <style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 0;
    font-family: Arial, sans-serif;
    background: #f4f4f4;
    min-height: 100vh;
    display: flex;
}

/* Sidebar Styles */
.sidebar {
    width: 220px;
    background-color: #2c3e50;
    color: white;
    padding: 20px;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    position: fixed;
    top: 0;
    left: 0;
    height: 100%;
    transition: transform 0.3s ease;
    z-index: 999;
}

.sidebar h2 {
    font-size: 24px;
    text-align: center;
    margin: 0 0 30px;
}

.sidebar a {
    color: white;
    text-decoration: none;
    padding: 10px 15px;
    margin: 5px 0;
    border-radius: 5px;
    transition: background-color 0.3s;
}

.sidebar a:hover {
    background-color: #34495e;
}

/* Toggle button */
.toggle-btn {
    position: fixed;
    top: 10px;
    left: 10px;
    font-size: 24px;
    cursor: pointer;
    z-index: 1000;
    background: #2c3e50;
    color: white;
    padding: 8px 12px;
    border-radius: 4px;
}

/* Main Content Layout */
.main-content {
    margin-left: 220px;
    padding: 20px;
    flex-grow: 1;
    width: calc(100% - 220px);
    transition: margin-left 0.3s ease, width 0.3s ease;
}

/* When sidebar is collapsed */
.sidebar.collapsed {
    transform: translateX(-100%);
}

.main-content.collapsed {
    margin-left: 0;
    width: 100%;
}

/* Form Container */
.container {
    max-width: 500px;
    margin: auto;
    text-align: center;
    width: 100%;
    padding: 20px;
}

.container h2 {
    font-size: 26px;
    margin-bottom: 20px;
    color: #333;
}

.form-wrapper {
    background: #fff;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
    width: 100%;
}

/* Form Elements */
label {
    display: block;
    text-align: left;
    margin-top: 12px;
    font-weight: bold;
    font-size: 15px;
}

input[type="text"],
input[type="email"],
input[type="tel"],
input[type="password"],
select {
    width: 100%;
    padding: 10px;
    margin-top: 6px;
    margin-bottom: 12px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 14px;
}

/* Password Toggle */
.password-wrapper {
    position: relative;
}

.toggle-password {
    position: absolute;
    top: 50%;
    right: 10px;
    transform: translateY(-50%);
    cursor: pointer;
    font-size: 14px;
}

/* Buttons */
.btn-group {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    margin-top: 20px;
}

button {
    flex: 1;
    padding: 10px 15px;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 15px;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-submit {
    background-color: #28a745;
}

.btn-back {
    background-color: #dc3545;
}

button:hover {
    opacity: 0.9;
}

/* Error Message */
.error-message {
    color: red;
    font-size: 14px;
    text-align: left;
    margin-top: -5px;
}

/* Dropdown Styles */
.dropdown-container {
    position: relative;
    width: 100%;
    border: 1px solid #ccc;
    border-radius: 4px;
}

.dropdown-display {
    padding: 10px;
    cursor: pointer;
    background-color: #f9f9f9;
    min-height: 42px;
}

.checkbox-dropdown {
    display: none;
    position: absolute;
    background-color: white;
    border: 1px solid #ccc;
    width: 100%;
    max-height: 200px;
    overflow-y: auto;
    z-index: 1;
    padding: 10px;
}

/* Responsive */
@media (max-width: 768px) {
    .sidebar {
        transform: translateX(-100%);
    }

    .sidebar.active {
        transform: translateX(0);
    }

    .main-content {
        margin-left: 0;
        width: 100%;
    }

    .container h2 {
        font-size: 22px;
    }

    .form-wrapper {
        padding: 25px;
    }

    label {
        font-size: 14px;
    }

    input,
    select {
        font-size: 13px;
    }

    .toggle-password {
        font-size: 13px;
    }

    button {
        font-size: 14px;
    }

    .dropdown-display {
        font-size: 13px;
        padding: 9px;
    }

    .checkbox-dropdown {
        font-size: 13px;
    }

    .btn-group {
        flex-direction: column;
    }

    button {
        width: 100%;
    }
}

@media (max-width: 480px) {
    body {
        flex-direction: column;
        padding: 10px;
        align-items: stretch;
    }

    .form-wrapper {
        padding: 20px;
        border-radius: 8px;
        box-shadow: none;
    }

    .container {
        padding: 10px;
    }

    .btn-group {
        gap: 10px;
    }
}

    </style>
</head>
<body>
<div class="main-content">
<div class="container">
    <h2>Create User</h2>
    <div class="form-wrapper">
        <form method="post">
            <label for="name">Name:</label>
            <input type="text" name="name" required>

            <label for="profession">Profession:</label>
            <select name="profession" id="profession-select" required>
                <option value="">Select Profession</option>
                <option value="Collector">Collector</option>
                <option value="RDO">RDO</option>
                <option value="Thasildar">Thasildar</option>
                <option value="User">User</option>
            </select>

<div id="mandal-selection" style="display: none;">
    <label id="mandal-label">Assign Mandals:</label>
    <div class="dropdown-container">
        <div class="dropdown-display" onclick="toggleDropdown()" id="dropdownLabel">Select Mandals</div>
        <div class="checkbox-dropdown" id="checkboxDropdown">
            <?php foreach ($mandals as $mandal): ?>
                <label>
                    <input type="checkbox" name="mandals[]" value="<?= htmlspecialchars($mandal) ?>" onchange="updateSelectedMandals()">
                    <?= htmlspecialchars($mandal) ?>
                </label><br>
            <?php endforeach; ?>
        </div>
    </div>
</div>
            <label for="email">Email:</label>
            <input type="email" name="email" required>
            <?php if (!empty($emailError)) { ?>
                <div class="error-message"><?php echo $emailError; ?></div>
            <?php } ?>

            <label for="phone">Phone Number:</label>
            <input type="tel" name="phone" required>

            <label for="password">Password:</label>
            <div class="password-wrapper">
                <input type="password" name="password" id="password" required>
                <span class="toggle-password" onclick="togglePassword()">👁️</span>
            </div>

            <div class="btn-group">
                <button type="button" class="btn-back" onclick="history.back()">⬅️ Back</button>
                <button type="submit" class="btn-submit">Create User</button>
            </div>
        </form>
    </div>
</div>
            </div>
<script>
      

function togglePassword() {
    const pass = document.getElementById("password");
    pass.type = pass.type === "password" ? "text" : "password";
}
/*check box drop down*/
function toggleDropdown() {
    const dropdown = document.getElementById("checkboxDropdown");
    dropdown.style.display = dropdown.style.display === "block" ? "none" : "block";
}

function updateSelectedMandals() {
    const checkboxes = document.querySelectorAll('#checkboxDropdown input[type="checkbox"]');
    const selected = Array.from(checkboxes)
        .filter(cb => cb.checked)
        .map(cb => cb.value);
    document.getElementById("dropdownLabel").innerText = selected.length > 0
        ? selected.join(", ")
        : "Select Mandals";

    // If profession is Thasildar, allow only one checkbox
    const profession = document.getElementById("profession-select").value;
    if (profession === "Thasildar") {
        checkboxes.forEach(cb => {
            if (!cb.checked) cb.disabled = selected.length >= 1;
            else cb.disabled = false;
        });
    } else {
        checkboxes.forEach(cb => cb.disabled = false); // RDO or other: enable all
    }
}

document.addEventListener("click", function(event) {
    const dropdown = document.getElementById("checkboxDropdown");
    const trigger = document.getElementById("dropdownLabel");
    if (!dropdown.contains(event.target) && !trigger.contains(event.target)) {
        dropdown.style.display = "none";
    }
});

document.getElementById("profession-select").addEventListener("change", function () {
    const selected = this.value;
    const mandalDiv = document.getElementById("mandal-selection");
    const mandalLabel = document.getElementById("mandal-label");
    const checkboxes = document.querySelectorAll('#checkboxDropdown input[type="checkbox"]');

    // Reset selections
    checkboxes.forEach(cb => {
        cb.checked = false;
        cb.disabled = false;
    });
    document.getElementById("dropdownLabel").innerText = "Select Mandals";

    if (selected === "RDO") {
        mandalDiv.style.display = "block";
        mandalLabel.innerText = "Assign Mandals (multiple):";
    } else if (selected === "Thasildar") {
        mandalDiv.style.display = "block";
        mandalLabel.innerText = "Assign Mandal (only one):";
    } else {
        mandalDiv.style.display = "none";
    }
});
</script>

</body>
</html>
