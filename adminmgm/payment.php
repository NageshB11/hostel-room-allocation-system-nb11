<?php 
include 'db_config.php';

if (isset($_POST['verify'])) {
    $txn = $conn->real_escape_string(trim($_POST['txn']));

    $sql = "SELECT * FROM payments WHERE transaction_id='$txn'";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $data = $result->fetch_assoc();
        $name = htmlspecialchars($data['name']);
        $amount = htmlspecialchars($data['amount']);
        $submitted_at = htmlspecialchars($data['submitted_at']);
        $status = $data['status'];

        if ($status === 'pending') {
            $updateSql = "UPDATE payments SET status='verified' WHERE transaction_id='$txn'";
            $conn->query($updateSql);
            $msg = "<p style='color:green'><b>Payment Verified Successfully!</b></p>";
        } else {
            $msg = "<p style='color:blue'><b>Payment already verified.</b></p>";
        }

        $msg .= "<p><b>Student Name:</b> $name</p>";
        $msg .= "<p><b>Transaction ID:</b> $txn</p>";
        $msg .= "<p><b>Amount Paid:</b> ₹$amount</p>";
        $msg .= "<p><b>Send Time:</b> $submitted_at</p>";

    } else {
        $msg = "<p style='color:red'>Transaction ID not found.</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Hostel Room Allocation</title>
  <style>
    * {
      box-sizing: border-box;
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    }
    body {
      margin: 0;
      padding: 0;
      height: 100vh;
      display: flex;
      flex-direction: column;
    }
    .header-top {
      background-color: #876dc7;
      color: white;
      padding: 10px 20px;
      display: flex;
      align-items: center;
      height: 150px;
      position: relative;
    }
    .college-logo {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid white;
    }
    .header-center {
      position: absolute;
      left: 50%;
      transform: translateX(-50%);
      text-align: center;
      color: black;
    }
    .tab-container {
      display: flex;
      margin: 10px;
      flex: 1;
      border: 1px solid #ccc;
      border-radius: 8px;
      background-color: #fff;
      min-height: 500px;
    }
    .tab {
      width: 220px;
      background-color: #f1f1f1;
      display: flex;
      flex-direction: column;
      border-right: 1px solid #ccc;
    }
    .tab button {
      background-color: inherit;
      color: black;
      padding: 14px 10px;
      width: 100%;
      border: none;
      outline: none;
      text-align: left;
      cursor: pointer;
      font-size: 15px;
      transition: 0.3s;
    }
    .tab button:hover {
      background-color: #ddd;
    }
    .tab button.active {
      background-color: #ccc;
      font-weight: bold;
    }
    .submenu {
      display: none;
      flex-direction: column;
      padding-left: 15px;
      background-color: #e9e9e9;
    }
    .submenu.show {
      display: flex;
    }
    .submenu a {
      padding: 8px;
      text-decoration: none;
      color: #333;
      font-size: 14px;
    }
    .submenu a:hover {
      background-color: #dcdcdc;
    }
    .submenu a.active {
      background-color: #ccc;
      font-weight: bold;
    }
    .tabcontent {
      flex: 1;
      padding: 20px;
      overflow-y: auto;
    }
    .logout-btn {
      background-color: #876dc7;
      color: white;
    }
    .logout-btn:hover {
      background-color: #e03a4e;
      transform: scale(1.02);
    }
    .dashboard {
      font-family: Arial, sans-serif;
      max-width: 1200px;
    }
    .dashboard-header h2 {
      color: #333;
      margin-bottom: 30px;
    }
    table {
      border-collapse: collapse;
      width: 100%;
    }
    th, td {
      padding: 10px;
      text-align: left;
      border: 1px solid #ccc;
    }
    tr:nth-child(even) {
      background-color: #f9f9f9;
    }
    .error-msg {
      color: red;
      margin-bottom: 15px;
    }
  </style>
</head>
<body>

  <header>
    <div class="header-top">
      <div style="position: absolute; left: 20px;">
        <img src="../images/logo.jpeg" alt="Logo" class="college-logo" />
      </div>
      <div class="header-center">
        <div style="font-size: 20px; font-weight: bold;">MAHATMA GANDHI MISSION's</div>
        <div style="font-size: 26px; font-weight: bold;">COLLEGE OF ENGINEERING, NANDED</div>
        <div>Near Airport Road, Nanded - 431605</div>
        <div style="font-size: 24px; font-weight: bold; color:black;">Hostel Room Allocation</div>
      </div>
    </div>
  </header>

  <div class="tab-container">
    <div class="tab">
      <button class="tablinks" onclick="window.location.href='admin_dashboard.php'">Dashboard</button>
      <button onclick="toggleSubmenu('boysSubmenu')">Boys Hostel</button>
      <div id="boysSubmenu" class="submenu">
        <a href="room_allocation.php" target="contentFrame">List Of Payment</a>
        <a href="manage_rooms.php" target="contentFrame">Manage Rooms</a>
        <a href="boys_students.php" target="_blank">View Students</a>
      </div>

      <button onclick="toggleSubmenu('girlsSubmenu')">Girls Hostel</button>
      <div id="girlsSubmenu" class="submenu">
        <a href="girls_room_allocation.php" target="contentFrame">List Of Payment</a>
        <a href="girls_manage_room.php" target="contentFrame">Manage Rooms</a>
        <a href="girls_students.php" target="contentFrame">View Students</a>
      </div>

      <button id="defaultOpen" class="tablinks" onclick="openTab(event, 'paymentVerification')">Payment Verification</button>
      <!-- <button class="tablinks" onclick="openTab(event, 'sendNotifications')">Send Notifications</button> -->
      <button class="tablinks" onclick="location.href='view_complaints.php'">View Complaints</button>
      <button class="tablinks logout-btn" onclick="location.href='logout.php'">Logout</button>
    </div>

    <div class="tabcontent" id="paymentVerification" style="display:block;">
      <h2>Admin: Verify Payment</h2>
      <form method="post" action="">
          Enter Transaction ID: <input type="text" name="txn" required><br><br>
          <button type="submit" name="verify">Verify Payment</button>
      </form>
      <br>
      <div id="paymentResult">
        <?php 
        if (isset($msg)) {
          echo $msg;
        }
        ?>
      </div>
    </div>

    <div class="tabcontent" id="sendNotifications" style="display:none;">
      <h2>Send Notifications</h2>
      <p>This feature is under development.</p>
    </div>
  </div>

<script>
function openTab(evt, tabName) {
  var tabcontent = document.getElementsByClassName("tabcontent");
  for (var i = 0; i < tabcontent.length; i++) {
    tabcontent[i].style.display = "none";
  }

  var tablinks = document.getElementsByClassName("tablinks");
  for (var i = 0; i < tablinks.length; i++) {
    tablinks[i].classList.remove("active");
  }

  document.getElementById(tabName).style.display = "block";
  evt.currentTarget.classList.add("active");

  var submenus = document.getElementsByClassName("submenu");
  for (var i = 0; i < submenus.length; i++) {
    submenus[i].classList.remove("show");
  }
}

function toggleSubmenu(id) {
  var submenu = document.getElementById(id);
  if (submenu.classList.contains("show")) {
    submenu.classList.remove("show");
  } else {
    submenu.classList.add("show");
  }
}

document.getElementById("defaultOpen").click();
</script>

</body>
</html>
