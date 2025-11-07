<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate"); 
header("Pragma: no-cache"); 
header("Expires: 0"); 

if (!isset($_SESSION['admin'])) {
    header("Location: index.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "hostel_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$boys_capacity = 60;
$boys_rooms_total = 20; 

$boys_query = "
    SELECT 
        COUNT(*) as total_beds,
        SUM(CASE 
            WHEN h.status = 'accepted' OR a.status = 'accepted' THEN 1
            ELSE 0
        END) as occupied_beds
    FROM allocated_beds a
    LEFT JOIN hostel_admissions h ON (TRIM(a.email) = TRIM(h.email))
    WHERE a.bed_id LIKE 'BH-%'
";

$boys_result = $conn->query($boys_query);
$boys_data = $boys_result->fetch_assoc();
$boys_occupied = $boys_data['occupied_beds'];

$boys_rooms_occupied = ceil($boys_occupied / 3);
$boys_rooms_available = $boys_rooms_total - $boys_rooms_occupied;

$girls_capacity = 98;
$girls_rooms_total = 33; 

$girls_query = "
    SELECT 
        COUNT(*) as total_beds,
        SUM(CASE 
            WHEN h.status = 'accepted' OR a.status = 'accepted' THEN 1
            ELSE 0
        END) as occupied_beds
    FROM allocated_beds_girls a
    LEFT JOIN hostel_admissions h ON (TRIM(a.student_email) = TRIM(h.email))
    WHERE a.bed_id LIKE 'GH-%'
";

$girls_result = $conn->query($girls_query);
$girls_data = $girls_result->fetch_assoc();
$girls_occupied = $girls_data['occupied_beds'];

$girls_rooms_occupied = ceil($girls_occupied / 3);
$girls_rooms_available = $girls_rooms_total - $girls_rooms_occupied;

$total_students = $boys_occupied + $girls_occupied;
$total_rooms = $boys_rooms_total + $girls_rooms_total;
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard</title>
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
    }

    .section-title {
      font-size: 20px;
      font-weight: bold;
      margin: 5px 10px 5px;
      color: #333;
    }

    .tab-container {
      display: flex;
      margin: 10px 10px;
      flex: 1;
      border: 1px solid #ccc;
      border-radius: 8px;
      background-color: #fff;
      min-height: 500px;
      overflow: none;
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

    .submenu a {
      padding: 8px;
      text-decoration: none;
      color: #333;
      font-size: 14px;
    }

    .submenu a:hover {
      background-color: #dcdcdc;
    }

    .submenu.show {
      display: flex;
    }

    .tabcontent {
      flex: 1;
      padding: 20px;
      display: none;
      overflow-y: auto;
    }

    .tabcontent.active {
      display: block;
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

    .metrics-container {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 30px;
    }

    .metric-block {
      background-color: #fff;
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      padding: 25px;
      text-align: center;
      transition: transform 0.3s ease;
    }

    .metric-block:hover {
      transform: translateY(-5px);
    }

    .metric-value {
      font-size: 36px;
      font-weight: bold;
      color: #2c3e50;
      margin-bottom: 10px;
    }

    .metric-label {
      font-size: 16px;
      color: #7f8c8d;
      margin-bottom: 15px;
      text-transform: uppercase;
    }

    .metric-link {
      color: #3498db;
      text-decoration: none;
      font-weight: 500;
      display: inline-block;
    }

    .metric-link:hover {
      text-decoration: underline;
    }
    
    .boys-metric {
      border-top: 4px solid #3498db;
    }
    
    .girls-metric {
      border-top: 4px solid #e83e8c;
    }
    
    .progress-container {
      width: 100%;
      background-color: #f1f1f1;
      border-radius: 5px;
      margin: 10px 0;
    }
    
    .progress-bar {
      height: 20px;
      border-radius: 5px;
      text-align: center;
      line-height: 20px;
      color: white;
      font-weight: bold;
    }
    
    .boys-progress {
      background-color: #3498db;
    }
    
    .girls-progress {
      background-color: #e83e8c;
    }

    @media (max-width: 768px) {
      .metrics-container {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 480px) {
      .metrics-container {
        grid-template-columns: 1fr;
      }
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
      <div style="font-size: 24px; font-weight: bold; color:white;">Hostel Room Allocation</div>
    </div>
  </div>
</header>

<div class="tab-container">
  <div class="tab">
    <button class="tablinks" onclick="openTab(event, 'dashboard')" id="defaultOpen">Dashboard</button>
    
    <button onclick="toggleSubmenu('boysSubmenu')">Boys Hostel</button>
    <div id="boysSubmenu" class="submenu">
      <a href="room_allocation.php" target="contentFrame">Room Allocation</a>
      <a href="manage_rooms.php" target="contentFrame">Manage Rooms</a>
      <a href="boys_students.php" target="contentframe">View Students</a>
    </div>

    <button onclick="toggleSubmenu('girlsSubmenu')">Girls Hostel</button>
    <div id="girlsSubmenu" class="submenu">
      <a href="girls_room_allocation.php" target="contentFrame">Room Allocation</a>
      <a href="girls_manage_room.php" target="contentFrame">Manage Rooms</a>
      <a href="girls_students.php" target="contentFrame">View Students</a>
    </div>
    
    <button class="payment" onclick="location.href='payment.php'">Payment Verification</button>
    <button class="tablinks" onclick="location.href='view_complaints.php'">View Complaints</button>
    <button class="tablinks logout-btn" onclick="location.href='logout.php'">Logout</button>
  </div>

  <div id="dashboard" class="tabcontent">
    <div class="dashboard">
      <div class="dashboard-header">
        <h2>Dashboard</h2>
      </div>
      
      <div class="metrics-container">
        <div class="metric-block">
          <div class="metric-value"><?php echo $total_students; ?></div>
          <div class="metric-label">Total Students</div>
 
        </div>
        
        <div class="metric-block">
          <div class="metric-value"><?php echo $total_rooms; ?></div>
          <div class="metric-label">Total Rooms</div>

        </div>
        <br>
        <div class="metric-block boys-metric">
          <div class="metric-value"><?php echo $boys_occupied; ?>/<?php echo $boys_capacity; ?></div>
          <div class="metric-label">Boys Occupancy</div>
          <div class="progress-container">
            <div class="progress-bar boys-progress" style="width: <?php echo ($boys_occupied/$boys_capacity)*100; ?>%">
              <?php echo round(($boys_occupied/$boys_capacity)*100); ?>%
            </div>
          </div>
          <div style="margin: 5px 0; font-size: 14px;">
            Rooms: <?php echo $boys_rooms_occupied; ?> occupied / <?php echo $boys_rooms_available; ?> available
          </div>
          <a href="manage_rooms.php" class="metric-link">FULL DETAIL →</a>
        </div>
        <div class="metric-block girls-metric">
          <div class="metric-value"><?php echo $girls_occupied; ?>/<?php echo $girls_capacity; ?></div>
          <div class="metric-label">Girls Occupancy</div>
          <div class="progress-container">
            <div class="progress-bar girls-progress" style="width: <?php echo ($girls_occupied/$girls_capacity)*100; ?>%">
              <?php echo round(($girls_occupied/$girls_capacity)*100); ?>%
            </div>
          </div>
          <div style="margin: 5px 0; font-size: 14px;">
            Rooms: <?php echo $girls_rooms_occupied; ?> occupied / <?php echo $girls_rooms_available; ?> available
          </div>
          <a href="girls_manage_room.php" class="metric-link">FULL DETAIL →</a>
        </div>
      </div>
    </div>
  </div>
  <div id="notifications" class="tabcontent">
    <h3>Send Notifications</h3>
    <p><a href="send_notifications.php" target="contentFrame">Click here to send email or SMS notifications.</a></p>
  </div>
</div>

<script>
  function openTab(evt, tabName) {
    const tabcontent = document.getElementsByClassName("tabcontent");
    const tablinks = document.getElementsByClassName("tablinks");
    for (let i = 0; i < tabcontent.length; i++) {
      tabcontent[i].classList.remove("active");
    }
    for (let i = 0; i < tablinks.length; i++) {
      tablinks[i].classList.remove("active");
    }
    document.getElementById(tabName).classList.add("active");
    evt.currentTarget.classList.add("active");
  }
  function toggleSubmenu(id) {
    const submenu = document.getElementById(id);
    submenu.classList.toggle("show");
  }
  document.getElementById("defaultOpen").click();
</script>
</body>
</html>