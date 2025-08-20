<?php
session_start();
include 'db_connect.php';
include 'header.php';
include 'case_alerts.php';

if (!isset($_GET['case_id']) || !is_numeric($_GET['case_id'])) {
    die("Invalid case ID.");
}

$case_id = intval($_GET['case_id']);

// Fetch case info
$case_sql = $conn->prepare("SELECT * FROM cases WHERE case_id = ?");
$case_sql->bind_param("i", $case_id);
$case_sql->execute();
$case_result = $case_sql->get_result();

if ($case_result->num_rows === 0) {
    die("Case not found.");
}
$case = $case_result->fetch_assoc();

// Fetch Petitioners
$petitioners = [];
$pet_stmt = $conn->prepare("SELECT id, name, address FROM petitioners WHERE case_id = ?");
$pet_stmt->bind_param("i", $case_id);
$pet_stmt->execute();
$pet_result = $pet_stmt->get_result();
while ($row = $pet_result->fetch_assoc()) {
    $petitioners[] = $row;
}
$pet_stmt->close();

// Fetch Respondents
$respondents = [];
$res_stmt = $conn->prepare("SELECT id, name, profession FROM respondents WHERE case_id = ?");
$res_stmt->bind_param("i", $case_id);
$res_stmt->execute();
$res_result = $res_stmt->get_result();
while ($row = $res_result->fetch_assoc()) {
    $respondents[] = $row;
}
$res_stmt->close();

// Fetch history
$history = [];
$history_stmt = $conn->prepare("SELECT h.*, u.name AS updated_by_name FROM case_updates h LEFT JOIN users u ON h.updated_by = u.id WHERE h.case_id = ? ORDER BY h.updated_at DESC");
$history_stmt->bind_param("i", $case_id);
$history_stmt->execute();
$history_result = $history_stmt->get_result();
while ($row = $history_result->fetch_assoc()) {
    $history[] = $row;
}
$history_stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
  <title>Edit Case</title>
  <style>
 * {
      box-sizing: border-box;
    }

body {
  margin: 0;
  height: 100vh;
  overflow: hidden;
  font-family: Arial, sans-serif;
}

.main-content {
  display: flex;
  flex-direction: column;
height: calc(120vh - 150px);
  padding: 80px 20px 20px;
  overflow: hidden;
}

.panel {
  background: #fff;
  padding: 15px;
  border-radius: 8px;
  box-shadow: 0 0 5px rgba(0,0,0,0.1);
  margin-bottom: 20px;
}

/*  Make container take all available space */
.two-column-container {
  display: flex;
  gap: 20px;
  min-height: 0;
}
/*  Allow independent vertical scroll */
.column-scrollable {
  flex: 1;
  overflow-y: auto;
  background: #fff;
  border-radius: 8px;
  padding: 15px;
  min-height: 0; /*  Critical fix */
}

    .form-group {
      margin-bottom: 10px;
      font-size:12px;
    }

    .form-group label {
      display: block;
      margin-bottom: 4px;
      font-weight: bold;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
      width: 100%;
      padding: 8px;
      border: 1px solid #ccc;
      border-radius: 4px;
      font-size:13px;
    }

    .horizontal-group {
      display: flex;
      gap: 10px;
      margin-bottom: 10px;
    }

    .horizontal-group .form-group {
      flex: 1;
    }

    .tab-content {
      margin-top: 10px;
    }

.section-title {
  font-size: 18px;
  font-weight: bold;
  margin-bottom: 10px;
  padding-bottom: 5px;
  border-bottom: 2px solid #007BFF;
  background: white;
  position: sticky;
  top: 0;
  z-index: 3;
}

.tabs {
  display: flex;
  gap: 10px;
  margin-bottom: 10px;
  position: sticky;
  top: 40px; /* Push below section-title */
  background: #fff;
  z-index: 2;
  padding: 10px 0;
}
    .tab {
      padding: 8px 12px;
      border: none;
      border-radius: 5px;
      background-color: #ddd;
      cursor: pointer;
    }

    .tab.active {
      background-color: #007BFF;
      color: white;
    }

    .history-entry {
      margin-bottom: 10px;
      padding: 8px;
      background: #f9f9f9;
      border-left: 3px solid #007BFF;
    }

    .submit-btn {
      padding: 10px 20px;
      font-size: 16px;
      background: green;
      color: white;
      border: none;
      border-radius: 5px;
      cursor: pointer;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 10px;
    }

    table th, table td {
      border: 1px solid #ccc;
      padding: 6px;
    }

    button {
      cursor: pointer;
    }
/* Responsive Styles */
@media (max-width: 768px) {

  .horizontal-group {
    flex-direction: column;
  }
}


  </style>

  <script>
    function toggleRowEdit(button) {
      const row = button.closest('tr');
      const inputs = row.querySelectorAll('input');
      inputs.forEach(input => input.readOnly = !input.readOnly);
      button.textContent = button.textContent === '✏️Edit' ? '✅Save' : '✏️Edit';
    }

    function addPetitionerRow() {
      const table = document.querySelector('#petitioner-table tbody');
      const row = `<tr>
        <td><input type="text" name="pet_name[]" required></td>
        <td><input type="text" name="pet_address[]" required></td>
        <td><button type="button" onclick="toggleRowEdit(this)">✏️Edit</button> <button type="button" onclick="this.closest('tr').remove()">🗑️</button></td>
      </tr>`;
      table.insertAdjacentHTML('beforeend', row);
    }

    function addRespondentRow() {
      const table = document.querySelector('#respondent-table tbody');
      const row = `<tr>
        <td><input type="text" name="res_name[]" required></td>
        <td><input type="text" name="res_profession[]" required></td>
        <td><button type="button" onclick="toggleRowEdit(this)">✏️Edit</button> <button type="button" onclick="this.closest('tr').remove()">🗑️</button></td>
      </tr>`;
      table.insertAdjacentHTML('beforeend', row);
    }

    function updateLastPendingStage() {
      const current = document.getElementById('current_stage').value;
      document.getElementById('last_pending_stage').value = current;
    }
  </script>
</head>
<body>

<div style="position: fixed; top: 0; left: 220px; width: calc(100% - 200px);  padding: 15px 20px; z-index: 1000; box-shadow: 0 2px 5px rgba(255, 255, 255, 0.1);">
  <h2 style="margin: 0;"> Edit Case</h2>
</div>
<div class="main-content">
<form id="case-form" method="POST" action="process_case.php" style="display: flex; flex-direction: column; flex: 1; height:400px;">
    <input type="hidden" name="case_id" value="<?= $case_id ?>">

    <!-- First Row: Full Width Static Case Info -->
    <div class="panel">
      <div class="section-title">Case Information</div>
      <div class="horizontal-group">
        <div class="form-group">
          <label>Category</label>
          <div><?= htmlspecialchars($case['case_category']) ?></div>
        </div>
        <div class="form-group">
          <label>Type</label>
          <div><?= htmlspecialchars($case['case_type']) ?></div>
        </div>
        <div class="form-group">
          <label>Number</label>
          <div><?= htmlspecialchars($case['case_number']) ?></div>
        </div>
        
        <div class="form-group">
          <label>Jurisdiction</label>
          <div><?= htmlspecialchars($case['jurisdiction']) ?></div>
        </div>
        <div class="form-group">
          <label>Mandal</label>
          <div><?= htmlspecialchars($case['mandal']) ?></div>
        </div>
      </div>
      <div class="form-group">
        <label>Subject</label>
        <div><?= htmlspecialchars($case['subject']) ?></div>
      </div>
    </div>

    <!--  Second Row: Two Columns -->
      <div class="two-column-container">

        <!--  Left Column -->
        <div class="column-scrollable">
          <div class="section-title">Case Update Info</div>

          <div class="form-group">
            <label>Court No</label>
            <input type="text" name="court_no" value="<?= htmlspecialchars($case['court_no']) ?>">
          </div>

          <div class="form-group">
            <label>Cause List</label>
            <input type="text" name="cause_list" value="<?= htmlspecialchars($case['cause_list']) ?>">
          </div>
          
            <div class="form-group">
          <label>Advocate</label>
          <input type="text" name="cause_list" value="<?= htmlspecialchars($case['advocate']) ?>">
        </div>

          <div class="horizontal-group">
            <div class="form-group">
              <label>Justice</label>
              <input type="text" name="justice" value="<?= htmlspecialchars($case['justice']) ?>">
            </div>

          

            <div class="form-group">
              <label>Pending Stage</label>
              <input type="text" name="pending_stage" value="<?= htmlspecialchars($case['pending_stage']) ?>">
            </div>
          </div>

          <div class="horizontal-group">
            <div class="form-group">
              <label>Posting Date</label>
              <input type="date" name="posting_date" value="<?= date('Y-m-d', strtotime($case['posting_date'])) ?>">
            </div>
            <div class="form-group">
              <label>Status</label>
              <select name="status">
                <option value="Open" <?= $case['status'] === 'Open' ? 'selected' : '' ?>>Open</option>
                <option value="Pending" <?= $case['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                <option value="Closed" <?= $case['status'] === 'Closed' ? 'selected' : '' ?>>Closed</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label>Current Stage</label>
            <input type="text" id="current_stage" name="current_stage" value="<?= htmlspecialchars($case['current_stage']) ?>" oninput="updateLastPendingStage()">
          </div>

          <div class="form-group">
            <label>Last Pending Stage</label>
            <input type="text" id="last_pending_stage" name="last_pending_stage" value="<?= htmlspecialchars($case['last_pending_stage']) ?>" readonly>
          </div>

          <!-- Petitioners -->
          <div class="form-group">
            <label>Petitioners</label>
            <table id="petitioner-table">
              <thead><tr><th>Name</th><th>Address</th><th>Action</th></tr></thead>
              <tbody>
              <?php foreach ($petitioners as $pet): ?>
                <tr>
                  <td><input type="text" name="pet_name[]" value="<?= htmlspecialchars($pet['name']) ?>" readonly></td>
                  <td><input type="text" name="pet_address[]" value="<?= htmlspecialchars($pet['address']) ?>" readonly></td>
                  <td><button type="button" onclick="toggleRowEdit(this)">✏️</button> <button type="button" onclick="this.closest('tr').remove()">🗑️</button></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
            <button type="button" onclick="addPetitionerRow()">+ Add Petitioner</button>
          </div>

          <!-- Respondents -->
          <div class="form-group">
            <label>Respondents</label>
            <table id="respondent-table">
              <thead><tr><th>Name</th><th>Profession</th><th>Action</th></tr></thead>
              <tbody>
              <?php foreach ($respondents as $res): ?>
                <tr>
                  <td><input type="text" name="res_name[]" value="<?= htmlspecialchars($res['name']) ?>" readonly></td>
                  <td><input type="text" name="res_profession[]" value="<?= htmlspecialchars($res['profession']) ?>" readonly></td>
                  <td><button type="button" onclick="toggleRowEdit(this)">✏️</button> <button type="button" onclick="this.closest('tr').remove()">🗑️</button></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
            <button type="button" onclick="addRespondentRow()">+ Add Respondent</button>
          </div>
        </div>

        <!--  Right Column -->
        <div class="column-scrollable">
          <div class="section-title">Details & History</div>

          <div class="tabs">
            <button type="button" class="tab active" onclick="showTab('fields')">📝 Actions</button>
            <button type="button" class="tab" onclick="showTab('history')">📜 History</button>
          </div>

          <div id="fields-tab" class="tab-content">
            <div class="form-group">
              <label>Action Taken</label>
              <input type="text" name="action_taken" value="<?= htmlspecialchars($case['action_taken']) ?>">
            </div>
            <div class="form-group">
              <label>Remarks</label>
              <textarea name="remarks" rows="3"><?= htmlspecialchars($case['remarks']) ?></textarea>
            </div>
          </div>

          <div id="history-tab" class="tab-content" style="display:none;">
            <?php foreach ($history as $entry): ?>
              <div class="history-entry">
                <strong><?= htmlspecialchars($entry['field_name']) ?>:</strong><br>
                <em><?= htmlspecialchars($entry['old_value']) ?> → <?= htmlspecialchars($entry['new_value']) ?></em><br>
                <small>By <?= htmlspecialchars($entry['updated_by_name']) ?> on <?= date('d-m-Y h:i A', strtotime($entry['updated_at'])) ?></small>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

    </form>
  </div>

  <div style="position: fixed; bottom: 0; left: 0; width: 100%;  padding: 10px 20px; box-shadow: 0 -2px 5px rgba(255, 255, 255, 0.1); text-align: right; z-index: 1000;">
  <button type="submit" form="case-form" class="submit-btn">💾 Update Case</button>
</div>
  <script>
    function showTab(tab) {
      document.getElementById('fields-tab').style.display = tab === 'fields' ? 'block' : 'none';
      document.getElementById('history-tab').style.display = tab === 'history' ? 'block' : 'none';

      const tabs = document.querySelectorAll('.tab');
      tabs.forEach(t => t.classList.remove('active'));
      if (tab === 'fields') tabs[0].classList.add('active');
      else tabs[1].classList.add('active');
    }

    function toggleRowEdit(btn) {
      const row = btn.closest('tr');
      row.querySelectorAll('input').forEach(input => {
        input.readOnly = !input.readOnly;
      });
    }

    function addPetitionerRow() {
      const table = document.querySelector('#petitioner-table tbody');
      const row = document.createElement('tr');
      row.innerHTML = `
        <td><input type="text" name="pet_name[]"></td>
        <td><input type="text" name="pet_address[]"></td>
        <td><button type="button" onclick="toggleRowEdit(this)">✏️</button> <button type="button" onclick="this.closest('tr').remove()">🗑️</button></td>
      `;
      table.appendChild(row);
    }

    function addRespondentRow() {
      const table = document.querySelector('#respondent-table tbody');
      const row = document.createElement('tr');
      row.innerHTML = `
        <td><input type="text" name="res_name[]"></td>
        <td><input type="text" name="res_profession[]"></td>
        <td><button type="button" onclick="toggleRowEdit(this)">✏️</button> <button type="button" onclick="this.closest('tr').remove()">🗑️</button></td>
      `;
      table.appendChild(row);
    }

    function updateLastPendingStage() {
      document.getElementById('last_pending_stage').value = document.getElementById('current_stage').value;
    }
  </script>
</body>
</html>