

<?php
$conn = new mysqli("localhost", "root", "", "hostel_system");
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}
$result = $conn->query("SELECT * FROM complaints ORDER BY submitted_at DESC");
?>

<!DOCTYPE html>
<html>
<head>
  <title>View Complaints</title>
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
      <div style="position: absolute; left: 20px; display: flex; align-items: center;">
        <img src="../images/logo.jpeg" alt="Logo" class="college-logo" />
      </div>
      <div style="position: absolute; left: 50%; transform: translateX(-50%); text-align: center;">
        <div style="font-size: 18px; font-weight: bold;">MAHATMA GANDHI MISSION's</div>
        <div style="font-size: 24px; font-weight: bold;">COLLEGE OF ENGINEERING, NANDED</div>
        <div style="font-size: 16px; font-weight: bold;">Admin - View Complaints</div>
        <div class="top-bar">
          <div>Near Airport Road, Nanded - 431605</div>
        </div>
      </div>
    </div>
  </header>

  <div class="tab-container">
    <div class="tab">
      <button class="payment" onclick="location.href='admin_dashboard.php'">Dashboard</button>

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

      <button class="payment" onclick="location.href='payment.php'">Payment Verification</button>
      <!-- <button class="tablinks" onclick="openTab(event, 'notifications')">Send Notifications</button> -->
      <button class="tablinks active" onclick="location.href='view_complaints.php'">View Complaints</button>
      <button class="tablinks logout-btn" onclick="location.href='logout.php'">Logout</button>
    </div>

    <div class="tabcontent" id="dashboard" style="display:block;">
      <h2>Student Complaints</h2>
      <table>
        <tr>
          <th>Student Name</th>
          <th>Email</th>
          <th>Complaint</th>
          <th>Submitted At</th>
        </tr>
        <?php while ($row = $result->fetch_assoc()) { ?>
          <tr>
            <td><?= htmlspecialchars($row['student_name']) ?></td>
            <td><?= htmlspecialchars($row['student_email']) ?></td>
            <td><?= nl2br(htmlspecialchars($row['complaint'])) ?></td>
            <td><?= $row['submitted_at'] ?></td>
          </tr>
        <?php } ?>
      </table>
    </div>
  </div>

  <script>
    function openTab(evt, tabName) {
      var i, tabcontent, tablinks;

      tabcontent = document.getElementsByClassName("tabcontent");
      for (i = 0; i < tabcontent.length; i++) {
        tabcontent[i].style.display = "none";
      }

      tablinks = document.getElementsByClassName("tablinks");
      for (i = 0; i < tablinks.length; i++) {
        tablinks[i].classList.remove("active");
      }

      evt.currentTarget.classList.add("active");
      document.getElementById(tabName).style.display = "block";
    }

    function toggleSubmenu(id) {
      const submenu = document.getElementById(id);
      submenu.classList.toggle("show");
    }
  </script>
</body>
</html>
