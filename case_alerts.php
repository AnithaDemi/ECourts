<?php include 'db_connect.php'; ?>
<style>
.alert-bell-container {
    position: fixed;
    top: 10px;
    right: 30px;
    z-index: 999;
}
.alert-bell {
    position: fixed;
    top: 10px;
    right: 30px;
    font-size: 24px;
    cursor: pointer;
    z-index: 999;
}
.alert-count {
    background: red;
    color: white;
    border-radius: 50%;
    padding: 2px 6px;
    font-size: 12px;
    margin-left: 5px;
    vertical-align: top;
}
.alert-popup {
    display: none;
    position: fixed;
    top: 50px;
    right: 30px;
    background-color: #fff;
    border: 1px solid #ccc;
    width: 320px;
    max-height: 400px;
    overflow-y: auto;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    padding: 10px;
    z-index: 1000;
    font-size: 14px;
}
.alert-popup h4 {
    margin-top: 0;
    font-size: 16px;
    border-bottom: 1px solid #ddd;
    padding-bottom: 5px;
}
.alert-popup div {
    padding: 6px 0;
    border-bottom: 1px solid #eee;
}
.alert-popup div:last-child {
    border-bottom: none;
}

/*css*/

@media screen and (max-width: 600px) {
    .alert-bell-container,
    .alert-bell {
        right: 15px;
        top: 10px;
    }

    .alert-popup {
        width: 90%;
        right: 5%;
        top: 50px;
        max-height: 70vh;
    }
}

</style>

<div class="top-right-controls">
  <div class="alert-bell" onclick="toggleAlertPopup()">
    🔔 <span id="notif-count" class="alert-count"></span>
  </div>
</div>

<!-- Only ONE popup -->
<div class="alert-popup" id="alertPopup">
  <h4>Recent Case Updates</h4>
  <div id="notif-content"><p>Loading...</p></div>
</div>

<script>
function toggleAlertPopup() {
    const popup = document.getElementById("alertPopup");
    const isOpen = popup.style.display === "block";
    popup.style.display = isOpen ? "none" : "block";

    if (!isOpen) {
        fetchNotifications(true); // fetch + mark as seen
        localStorage.setItem("notificationsCleared", Date.now()); // notify other tabs
    }
}

function fetchNotifications(clearCountOnOpen = false) {
    fetch("fetch_notifications.php")
        .then(res => res.json())
        .then(data => {
            const content = document.getElementById("notif-content");
            const count = document.getElementById("notif-count");

            content.innerHTML = data.html && data.html.trim()
                ? data.html
                : "<p>No recent updates.</p>";

            count.textContent = clearCountOnOpen || data.count === 0
                ? ""
                : data.count;
        })
        .catch(err => {
            console.error("Notification fetch error", err);
            document.getElementById("notif-content").innerHTML = "<p>No New Notifications.</p>";
        });
}

// Always update every 10s
setInterval(() => fetchNotifications(false), 10000);

// Sync count on other tabs
window.addEventListener("storage", function (event) {
    if (event.key === "notificationsCleared") {
        fetchNotifications(false);
    }
});

window.onload = () => fetchNotifications(false);
</script>
