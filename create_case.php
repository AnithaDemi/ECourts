<?php
// create_case.php
session_start();
include 'db_connect.php';
include 'header.php'; 
include 'case_alerts.php';

?>
<!DOCTYPE html>
<html>
<head>
    <title>Create Case</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background: #f4f4f4;
        }
        .container {
            width: 90%;
            margin: 20px auto;
            background: #e6ecf0;
            padding: 20px;
            border-radius: 10px;
            margin-left: 260px; /* << add this line to push content right */
            max-height: 80vh; /* Set a maximum height for the container */
            overflow-y: auto; /* Enable vertical scrolling */
        }
        .main-title {
            text-align: center;
            margin-top: 30px;
            font-size: 28px;
            color: #333;
            width: 100%;
        }
        h2 {
            text-align: center;
            margin-bottom: 20px;
        }
        .form-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .form-group {
            flex: 1;
            margin-right: 15px;
        }
        .form-group:last-child {
            margin-right: 0;
        }
        input, select {
            width: 100%;
            padding: 8px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        .section-title {
            font-weight: bold;
            margin-top: 20px;
        }
        table {
            width: 100%;
            margin-top: 10px;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #999;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #333;
            color: #fff;
        }
        .actions button {
            margin-right: 5px;
            background: #007bff;
            border: none;
            color: #fff;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
        }
           .page-wrapper {
        padding: 20px;
    }

    .header-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    .main-title {
        margin: 0;
        font-size: 24px;
        color: #333;
    }

    .upload-form {
        display: flex;
        align-items: center;
        gap: 10px;
    }

.upload-form input[type="file"] {
    border: 1px solid #ccc;
    padding: 6px 8px;
    border-radius: 4px;
    background-color: #fff;
    font-size: 14px;
    margin-left:230px;
}

.upload-form button {
    background-color: #28a745;
    color: white;
    padding: 8px 14px;
    font-size: 13px;
    border: none;   
    border-radius: 4px;
}

    .upload-form button:hover {
        background-color: #218838;
    }

    @media (max-width: 600px) {
        .header-bar {
            flex-direction: column;
            align-items: flex-start;
        }

        .upload-form {
            margin-top: 10px;
        }
    }
        .actions .delete-btn {
            background-color: red;
        }
        #petitionerTable, #respondentTable {
            display: none;
        }
        button {
            cursor: pointer;
            background-color: darkgreen;
            color: #fff;
        }
        /* Add to your existing <style> section */
.form-footer {
    position: sticky;
    bottom: 0;
    background: #e6ecf0; /* Match your form background */
    padding: 10px 0;
    display: flex;
    justify-content: space-between;
    gap: 10px;
    margin-top: 20px;
    border-top: 1px solid #ccc; /* Optional divider */
    z-index: 1000; /* Ensures buttons stay on top */
}
.jurisdiction-section {
    background-color: #f1f9ff; /* Light blue background */
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    border: 1px solid #b3d7f5;
}

.jurisdiction-section .section-title {
    font-size: 18px;
    font-weight: bold;
    margin-bottom: 15px;
    color: #0056b3;
}

    </style>
</head>
<body>
    
<div class="page-wrapper">
    <div class="header-bar">
        <h2 class="main-title">Create Case</h2>

        <form class="upload-form" action="upload_cases_excel.php" method="POST" enctype="multipart/form-data">
            <input type="file" name="excel_file" accept=".xls,.xlsx" required>
            <button type="submit">📥 Upload</button>
        </form>
    </div>
        <div class="container">
<form method="post" action="process_case.php" onsubmit="return prepareCaseData();">
            <div class="form-row">
                <div class="form-group">
                    <label>Case Type</label>
                    <select name="case_type" id="case_type">
                        <option value="">Select</option>
                        <option value="AS (FIRST APPEAL)">AS (FIRST APPEAL)</option>
                        <option value="CA (CONTEMPT APPEAL)">CA (CONTEMPT APPEAL)</option>
                        <option value="CC (CONTEMPT CASE)">CC (CONTEMPT CASE)</option>
                        <option value="CMA (CIVIL MISCELLANEOUS APPEAL)">CMA (CIVIL MISCELLANEOUS APPEAL)</option>
                        <option value="CRLRP (CRIMINAL PETITION)">CRLRP (CRIMINAL PETITION)</option>
                        <option value="CRLRC (CRIMINAL REVISION CASE)">CRLRC (CRIMINAL REVISION CASE)</option>
                        <option value="CRP (CIVIL REVISION PETITION)">CRP (CIVIL REVISION PETITION)</option>
                        <option value="EP (ELECTION PETITION)">EP (ELECTION PETITION)</option>
                        <option value="LAAS (LAND ACQUISITION FIRST APPEAL)">LAAS (LAND ACQUISITION FIRST APPEAL)</option>
                        <option value="SA (SECOND APPEAL)">SA (SECOND APPEAL)</option>
                        <option value="SUOMOTU WP(PIL) (PUBLIC INTEREST LITIGATION)">SUOMOTU WP(PIL) (PUBLIC INTEREST LITIGATION)</option>
                        <option value="TUPWP (PIL)">TUPWP (PIL)</option>
                        <option value="TUPWP (TAKEN UP WRIT PETITION)">TUPWP (TAKEN UP WRIT PETITION)</option>
                        <option value="WA (WRIT APPEAL)">WA (WRIT APPEAL)</option>
                        <option value="WP (WRIT PETITION)">WP (WRIT PETITION)</option>
                        <option value="WP (PIL) (PUBLIC INTEREST LITIGATION)">WP (PIL) (PUBLIC INTEREST LITIGATION)</option>
                        <option value="WP (TR) (WRIT PETITION TRANSFERRED)">WP (TR) (WRIT PETITION TRANSFERRED)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Case Number</label>
                    <input type="text" name="case_number">
                </div>
              
            </div>
            <div class="form-group" style="width: 100%; margin-bottom: 10px;">
    <label>Subject / Gist</label>
    <input type="text" name="subject" style="width: 100%;">
</div>

            <div class="form-row">
                <div class="form-group">
                    <label>Court No</label>
                    <input type="text" name="court_no">
                </div>
                <div class="form-group">
                    <label>Cause List No</label>
                    <input type="text" name="cause_list">
                </div>
                <div class="form-group">
                    <label>Honorable Justice</label>
                    <input type="text" name="justice">
                </div>
            </div>

            <!-- Petitioner Section -->
            <div class="section-title">Petitioner Details</div>
            <div class="form-row">
                <input type="text" id="pet_name" placeholder="Name">
                <input type="text" id="pet_address" placeholder="Address">
                <button type="button" onclick="addPetitioner()">Add</button>
            </div>
            <table id="petitionerTable">
                <thead>
                    <tr><th>Name</th><th>Address</th><th>Action</th></tr>
                </thead>
                <tbody></tbody>
            </table>

            <!-- Respondent Section -->
            <div class="section-title">Respondent Details</div>
            <div class="form-row">
                <input type="text" id="res_name" placeholder="Name">
                <input type="text" id="res_profession" placeholder="Profession">
                <button type="button" onclick="addRespondent()">Add</button>
            </div>
            <table id="respondentTable">
                <thead>
                    <tr><th>Name</th><th>Profession</th><th>Action</th></tr>
                </thead>
                <tbody></tbody>
            </table>
<input type="hidden" name="petitioners_data" id="petitioners_data">
<input type="hidden" name="respondents_data" id="respondents_data">
            <!-- Additional Fields -->
            <div class="section-title"> </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Respondent Advocate</label>
                    <input type="text" name="advocate">
                </div>
                <div class="form-group">
                    <label>Pending Stage</label>
                    <input type="text" name="pending_stage">
                </div>
<!--<div class="form-group">
                    <label>Last Pending Stage</label>
                    <input type="text" name="last_pending_stage">
                </div>-->
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Current Stage</label>
                    <input type="text" name="current_stage">
                </div>
                <div class="form-group">
                    <label>Posting Date</label>
                    <input type="date" name="posting_date">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Action Taken</label>
                    <input type="text" name="action_taken">
                </div>
                <div class="form-group">
                    <label>Remarks</label>
                    <input type="text" name="remarks">
                </div>
            </div>
            <div class="form-row">
    <div class="form-group">
        <label>Case Category</label>
        <select name="case_category" required>
            <option value="">Select</option>
            <option value="Revenue">Revenue</option>
            <option value="High Court">High Court</option>
            <option value="Revenue Tribal">Revenue Tribal</option>
            <option value="Supreme Court">Supreme Court</option>
        </select>
    </div>
    <div class="form-group">
        <label>Status</label>
        <select name="status" required>
            <option value="">Select</option>
            <option value="Pending">Pending</option>
            <option value="Closed">Closed</option>
            <option value="Open">Open</option>
        </select>
    </div>
</div>

            <div class="jurisdiction-section">
            <div class="section-title">Jurisdiction Information</div>
            <div class="form-row">
                <div class="form-group">
                    <label>Division</label>
                    <select id="division" onchange="updateMandals()" >
                        <option value="">Select Division</option>
                        <option value="Division A">Division A</option>
                        <option value="Division B">Division B</option>
                        <option value="Division C">Division C</option>
                        <option value="Division D">Division D</option>                        
                        <option value="Division E">Division E</option>
                        <option value="Division F">Division F</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Mandal</label>
                    <select id="mandal" onchange="updateJurisdiction()" required>
                        <option value="">Select Mandal</option>
                        <!-- Will populate dynamically -->
                    </select>
                </div>
                <div class="form-group">
                    <label>Collectorate Section</label>
                    <select id="section" onchange="updateJurisdiction()" required>
                        <option value="">Select Section</option>
                        <option value="Section X">Section X</option>
                        <option value="Section Y">Section Y</option>
                        <option value="Section Z">Section Z</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label>Jurisdiction</label>
                    <input type="text" id="jurisdiction" name="jurisdiction" readonly>
                </div>
            </div>
</div>
            <br>
<div class="form-footer">
    <button type="button" class="btn-back" onclick="history.back()" style="background-color: red; padding: 8px 20px; border-radius: 4px;">
        ⬅️ Back
    </button>
    <button type="submit" style="background-color: darkgreen; padding: 8px 20px; border-radius: 4px;">
       Create Case
    </button>
</div>
        </form>
    </div>
</div>
</div>

<script>
    function addPetitioner() {
        const name = document.getElementById('pet_name').value.trim();
        const addr = document.getElementById('pet_address').value.trim();

        if (!name || !addr) {
            alert('All petitioner fields are required');
            return;
        }

        document.getElementById('petitionerTable').style.display = 'table';
        const table = document.getElementById('petitionerTable').querySelector('tbody');
        const row = table.insertRow();
        row.innerHTML = `<td>${name}</td><td>${addr}</td>
            <td class='actions'>
                <button onclick='editPetitioner(this)'>Edit</button>
                <button onclick='this.closest("tr").remove()'>Delete</button>
            </td>`;
        document.getElementById('pet_name').value = '';
        document.getElementById('pet_address').value = '';
    }

    function addRespondent() {
        const name = document.getElementById('res_name').value.trim();
        const prof = document.getElementById('res_profession').value.trim();

        if (!name || !prof) {
            alert('All respondent fields are required');
            return;
        }

        document.getElementById('respondentTable').style.display = 'table';
        const table = document.getElementById('respondentTable').querySelector('tbody');
        const row = table.insertRow();
        row.innerHTML = `<td>${name}</td><td>${prof}</td>
            <td class='actions'>
                <button onclick='editRespondent(this)'>Edit</button>
                <button onclick='this.closest("tr").remove()'>Delete</button>
            </td>`;
        document.getElementById('res_name').value = '';
        document.getElementById('res_profession').value = '';
    }

    function editPetitioner(button) {
        const row = button.closest('tr');
        document.getElementById('pet_name').value = row.cells[0].textContent;
        document.getElementById('pet_address').value = row.cells[1].textContent;
        row.remove();
    }

    function editRespondent(button) {
        const row = button.closest('tr');
        document.getElementById('res_name').value = row.cells[0].textContent;
        document.getElementById('res_profession').value = row.cells[1].textContent;
        row.remove();
    }

    const divisionMandalMap = {
"Division A" : ["Abdullapurmet Mandal","Balapur Mandal", "Chevella Mandal", "Gandipet Mandal", "Hayathnagar Mandal"],
        "Division B": ["Ibrahimpatnam Mandal","Kandukur Mandal", "Maheshwaram Mandal", "Moinabad Mandal","Farooqnagar Mandal"],
        "Division C ": [ "Rajendranagar Mandal","Saroornagar Mandal","Kadthal Mandal","Kothur Mandal"],
        "Division D" :[ "Serilingampally Mandal","Shankarpally Mandal","Madgul Mandal","Kondurg Mandal"],
        "Division E" : [ "Shabad Mandal","Manchal Mandal","Amangal Mandal", "Nandigam Mandal","Jilled Chowdergudem Mandal"],
        "Division F": ["Shamshabad Mandal", "Yacharam Mandal","Talakondapalle Mandal","Keshampeta Mandal" ] 
     };

    function updateMandals() {
        const division = document.getElementById('division').value;
        const mandalSelect = document.getElementById('mandal');
        mandalSelect.innerHTML = '<option value="">Select Mandal</option>';
        let mandals = divisionMandalMap[division] || Object.values(divisionMandalMap).flat();
        [...new Set(mandals)].forEach(mandal => {
            const option = document.createElement('option');
            option.value = mandal;
            option.textContent = mandal;
            mandalSelect.appendChild(option);
        });
        updateJurisdiction();
    }

    function updateJurisdiction() {
        const division = document.getElementById('division').value;
        const mandal = document.getElementById('mandal').value;
        const section = document.getElementById('section').value;
        document.getElementById('jurisdiction').value = [division, mandal, section].filter(Boolean).join(" / ");
    }

    window.onload = function () {
        updateMandals(); // populate mandals on load

        // Handle form submit to gather petitioners/respondents data
        document.querySelector("form").addEventListener("submit", function () {
            const petitioners = [];
            document.querySelectorAll("#petitionerTable tbody tr").forEach(row => {
                petitioners.push({
                    name: row.cells[0].innerText.trim(),
                    address: row.cells[1].innerText.trim()
                });
            });
            document.getElementById("petitioners_data").value = JSON.stringify(petitioners);

            const respondents = [];
            document.querySelectorAll("#respondentTable tbody tr").forEach(row => {
                respondents.push({
                    name: row.cells[0].innerText.trim(),
                    profession: row.cells[1].innerText.trim()
                });
            });
            document.getElementById("respondents_data").value = JSON.stringify(respondents);
        });
    };

    /*pet and res*/
    function prepareCaseData() {
    const petitioners = [];
    document.querySelectorAll("#petitionerTable tbody tr").forEach(row => {
        petitioners.push({
            name: row.cells[0].innerText.trim(),
            address: row.cells[1].innerText.trim()
        });
    });
    document.getElementById("petitioners_data").value = JSON.stringify(petitioners);

    const respondents = [];
    document.querySelectorAll("#respondentTable tbody tr").forEach(row => {
        respondents.push({
            name: row.cells[0].innerText.trim(),
            profession: row.cells[1].innerText.trim()
        });
    });
    document.getElementById("respondents_data").value = JSON.stringify(respondents);

    return true; // allow form to submit
}

</script>
</body>
</html>
