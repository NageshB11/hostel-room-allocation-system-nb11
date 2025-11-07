<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['admin'])) {
    header("Location: index.html");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "hostel_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Fetch girls hostel bed allocation status with student details
$allocated_girls = [];
$student_details = []; // New array to store student details

$query = "
  SELECT 
      a.bed_id, 
      a.student_email,
      a.status as bed_status,
      h.status as admission_status,
      h.gender,
      h.full_name,
      h.mobile,
      h.email as student_email,
      CASE 
        WHEN h.status = 'accepted' THEN 'accepted'
        WHEN a.status = 'accepted' THEN 'accepted'
        WHEN h.status = 'pending' THEN 'pending'
        WHEN a.status = 'pending' THEN 'pending'
        ELSE 'available'
      END as final_status
  FROM allocated_beds_girls a
  LEFT JOIN hostel_admissions h ON (
      TRIM(a.student_email) = TRIM(h.email)
  )
  WHERE a.bed_id LIKE 'GH-%'
";

$result = $conn->query($query);
if ($result) {
  while ($row = $result->fetch_assoc()) {
      $allocated_girls[$row['bed_id']] = $row['final_status'];
      
      // Store student details for booked/pending beds
      if ($row['final_status'] !== 'available') {
          $student_details[$row['bed_id']] = [
              'full_name' => $row['full_name'] ?? 'N/A',
              'email' => $row['student_email'] ?? $row['student_email'],
              'mobile' => $row['mobile'] ?? 'N/A',
              'status' => $row['final_status']
          ];
      }
  }
}

// Calculate statistics
$total_beds = 0;
$available_beds = 0;
$booked_beds = 0;
$pending_beds = 0;

// Count beds for First Floor (1-16) and Second Floor (17-33)
for ($i = 1; $i <= 33; $i++) {
  $room_prefix = $i <= 16 ? 'GH-G' : 'GH-F';
  $room = $room_prefix . str_pad($i, 2, '0', STR_PAD_LEFT);
  
  foreach (['A', 'B', 'C'] as $suffix) {
    $bed_id = $room . $suffix;
    $total_beds++;
    
    if (isset($allocated_girls[$bed_id])) {
      $status = $allocated_girls[$bed_id];
      if ($status === 'accepted') $booked_beds++;
      elseif ($status === 'pending') $pending_beds++;
      else $available_beds++;
    } else {
      $available_beds++;
    }
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Girls Hostel Room Allocation</title>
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

    .tab-container { display: flex; margin: 10px; flex: 1; border: 1px solid #ccc; border-radius: 8px; background: #fff; min-height: 500px; }
    .tab {
      width: 220px; background: #f1f1f1; display: flex; flex-direction: column;
      border-right: 1px solid #ccc;
    }
    .tab button, .tab a {
      background: inherit; color: black; padding: 14px 10px;
      width: 100%; border: none; outline: none; text-align: left;
      cursor: pointer; font-size: 15px; transition: 0.3s;
      text-decoration: none;
    }
    .tab button:hover, .tab a:hover { background: #ddd; }
    .tab a.active { background: #ccc; font-weight: bold; }
    .submenu { display: none; flex-direction: column; padding-left: 15px; background: #e9e9e9; }
    .submenu.show { display: flex; }

    .logout-btn {
      background-color: #876dc7;
      color: white;
    }

    .logout-btn:hover {
      background-color: #e03a4e;
      transform: scale(1.02);
    }

    .room-section {
      margin-bottom: 30px;
    }

    .room-section h3 {
      margin-bottom: 15px;
      color: #333;
    }

    .rooms {
      display: flex;
      flex-wrap: wrap;
      gap: 15px;
    }

    .room {
      padding: 10px;
      border-radius: 6px;
      background-color: #e91e63;
      color: white;
      font-weight: bold;
      width: 120px;
      text-align: center;
    }

    .room-name {
      margin-bottom: 8px;
    }

    .beds {
      display: flex;
      justify-content: center;
      gap: 5px;
    }

    .bed-circle {
      width: 18px;
      height: 18px;
      border-radius: 50%;
      background-color: green; 
      border: 1px solid #fff;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .bed-circle.occupied {
      background-color: red; 
    }

    .bed-circle.pending {
      background-color: orange;
    }

    .bed-circle.clickable:hover {
      transform: scale(1.2);
      box-shadow: 0 0 10px rgba(255,255,255,0.8);
    }

    .stats-section {
      margin-bottom: 20px;
      padding: 15px;
      background-color: #f9f9f9;
      border-radius: 8px;
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 15px;
      margin-bottom: 20px;
    }

    .stat-card {
      background: white;
      padding: 15px;
      border-radius: 8px;
      text-align: center;
      border: 1px solid #ddd;
    }

    .stat-number {
      font-size: 24px;
      font-weight: bold;
      margin-bottom: 5px;
    }

    .stat-label {
      font-size: 12px;
      color: #666;
    }

    .available .stat-number { color: green; }
    .booked .stat-number { color: red; }
    .pending .stat-number { color: orange; }
    .total .stat-number { color: #333; }

    .legend {
      display: flex;
      justify-content: center;
      gap: 20px;
      margin-bottom: 20px;
      padding: 10px;
      background-color: #f0f0f0;
      border-radius: 8px;
    }

    .legend-item {
      display: flex;
      align-items: center;
      gap: 5px;
      font-size: 14px;
    }

    .legend-color {
      width: 15px;
      height: 15px;
      border-radius: 50%;
      border: 1px solid #ccc;
    }

    .legend-available { background-color: green; }
    .legend-booked { background-color: red; }
    .legend-pending { background-color: orange; }

    .tabcontent { flex: 1; padding: 20px; overflow-y: auto; }
    .dashboard { font-family: Arial, sans-serif; max-width: 1200px; }
    .dashboard-header h2 { color: #333; margin-bottom: 30px; }

    /* Modal Styles */
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0,0,0,0.5);
      animation: fadeIn 0.3s;
    }

    .modal-content {
      background-color: #fefefe;
      margin: 10% auto;
      padding: 20px;
      border: none;
      border-radius: 10px;
      width: 90%;
      max-width: 500px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.3);
      animation: slideIn 0.3s;
    }

    .modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
      padding-bottom: 10px;
      border-bottom: 2px solid #e91e63;
    }

    .modal-title {
      color: #e91e63;
      font-size: 20px;
      font-weight: bold;
      margin: 0;
    }

    .close {
      color: #aaa;
      font-size: 28px;
      font-weight: bold;
      cursor: pointer;
      transition: color 0.3s;
    }

    .close:hover {
      color: #e91e63;
    }

    .student-info {
      display: grid;
      gap: 15px;
    }

    .info-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 10px;
      background-color: #f8f9fa;
      border-radius: 5px;
      border-left: 4px solid #e91e63;
    }

    .info-label {
      font-weight: bold;
      color: #555;
    }

    .info-value {
      color: #333;
      font-weight: 500;
    }

    .status-badge {
      padding: 5px 15px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: bold;
      text-transform: uppercase;
    }

    .status-accepted {
      background-color: #d4edda;
      color: #155724;
    }

    .status-pending {
      background-color: #fff3cd;
      color: #856404;
    }

    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }

    @keyframes slideIn {
      from { transform: translateY(-50px); opacity: 0; }
      to { transform: translateY(0); opacity: 1; }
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
        <div style="font-size: 24px; font-weight: bold; color:black;">Girls Hostel Room Allocation</div>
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
      <div id="girlsSubmenu" class="submenu show">
        <a href="girls_room_allocation.php" target="contentFrame">List Of Payment</a>
        <a href="#" onclick="showManageRooms()" class="active">Manage Rooms</a>
        <a href="girls_students.php" target="contentFrame">View Students</a>
      </div>

      <button class="payment" onclick="location.href='payment.php'">Payment Verification</button>
      <button class="tablinks" onclick="location.href='view_complaints.php'">View Complaints</button>
      <button class="tablinks logout-btn" onclick="location.href='logout.php'">Logout</button>
    </div>

    <!-- Dashboard Content -->
    <div class="tabcontent" id="dashboard">
      <h2>Dashboard</h2>
      <p>Welcome to the admin dashboard.</p>
    </div>

    <!-- Girls Hostel Room Management Content -->
    <div class="tabcontent active" id="manageRooms">
      
      <!-- Statistics Section -->
      <div class="stats-section">
        <h3>Room Statistics</h3>
        <div class="stats-grid">
          <div class="stat-card available">
            <div class="stat-number"><?= $available_beds ?></div>
            <div class="stat-label">Available</div>
          </div>
          <div class="stat-card booked">
            <div class="stat-number"><?= $booked_beds ?></div>
            <div class="stat-label">Booked</div>
          </div>
          <div class="stat-card pending">
            <div class="stat-number"><?= $pending_beds ?></div>
            <div class="stat-label">Pending</div>
          </div>
          <div class="stat-card total">
            <div class="stat-number"><?= $total_beds ?></div>
            <div class="stat-label">Total Beds</div>
          </div>
        </div>

        <!-- Legend -->
        <div class="legend">
          <div class="legend-item">
            <div class="legend-color legend-available"></div>
            <span>Available</span>
          </div>
          <div class="legend-item">
            <div class="legend-color legend-booked"></div>
            <span>Booked (Click to view details)</span>
          </div>
          <div class="legend-item">
            <div class="legend-color legend-pending"></div>
            <span>Pending (Click to view details)</span>
          </div>
        </div>
      </div>

      <!-- First Floor -->
      <div class="room-section">
        <h3>First Floor (Rooms 1 to 16)</h3>
        <div class="rooms">
          <?php
          for ($i = 1; $i <= 16; $i++) {
            $room = 'GH-G' . str_pad($i, 2, '0', STR_PAD_LEFT);
            echo "<div class='room'>";
            echo "<div class='room-name'>$room</div>";
            echo "<div class='beds'>";
            
            foreach (['A', 'B', 'C'] as $suffix) {
              $bed_id = $room . $suffix;
              $bed_class = 'bed-circle';
              $onclick = '';
              
              if (isset($allocated_girls[$bed_id])) {
                $status = $allocated_girls[$bed_id];
                if ($status === 'accepted') {
                  $bed_class .= ' occupied clickable';
                  $onclick = "onclick=\"showStudentDetails('$bed_id')\"";
                } elseif ($status === 'pending') {
                  $bed_class .= ' pending clickable';
                  $onclick = "onclick=\"showStudentDetails('$bed_id')\"";
                }
              }
              
              echo "<div class='$bed_class' title='Bed $bed_id' $onclick></div>";
            }
            
            echo "</div></div>";
          }
          ?>
        </div>
      </div>

      <!-- Second Floor -->
      <div class="room-section">
        <h3>Second Floor (Rooms 17 to 33)</h3>
        <div class="rooms">
          <?php
          for ($i = 17; $i <= 33; $i++) {
            $room = 'GH-F' . str_pad($i, 2, '0', STR_PAD_LEFT);
            echo "<div class='room'>";
            echo "<div class='room-name'>$room</div>";
            echo "<div class='beds'>";
            
            foreach (['A', 'B', 'C'] as $suffix) {
              $bed_id = $room . $suffix;
              $bed_class = 'bed-circle';
              $onclick = '';
              
              if (isset($allocated_girls[$bed_id])) {
                $status = $allocated_girls[$bed_id];
                if ($status === 'accepted') {
                  $bed_class .= ' occupied clickable';
                  $onclick = "onclick=\"showStudentDetails('$bed_id')\"";
                } elseif ($status === 'pending') {
                  $bed_class .= ' pending clickable';
                  $onclick = "onclick=\"showStudentDetails('$bed_id')\"";
                }
              }
              
              echo "<div class='$bed_class' title='Bed $bed_id' $onclick></div>";
            }
            
            echo "</div></div>";
          }
          ?>
        </div>
      </div>
    </div>

    <div class="tabcontent" id="notifications">
      <h2>Send Notifications</h2>
      <p>Notification section coming soon.</p>
    </div>
  </div>

  <!-- Student Details Modal -->
  <div id="studentModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="modalTitle">Student Details</h2>
        <span class="close" onclick="closeModal()">&times;</span>
      </div>
      <div class="student-info" id="studentInfo">
        <!-- Student details will be populated here -->
      </div>
    </div>
  </div>

  <script>
    // Store student details in JavaScript
    const studentDetails = <?= json_encode($student_details) ?>;

    function toggleSubmenu(id) {
      var submenu = document.getElementById(id);
      submenu.classList.toggle("show");
    }

    function openTab(evt, tabName) {
      var i, tabcontent, tablinks;
      tabcontent = document.getElementsByClassName("tabcontent");
      for (i = 0; i < tabcontent.length; i++) {
        tabcontent[i].style.display = "none";
        tabcontent[i].classList.remove("active");
      }
      tablinks = document.getElementsByClassName("tablinks");
      for (i = 0; i < tablinks.length; i++) {
        tablinks[i].className = tablinks[i].className.replace(" active", "");
      }
      document.getElementById(tabName).style.display = "block";
      document.getElementById(tabName).classList.add("active");
      if (evt && evt.currentTarget) {
        evt.currentTarget.className += " active";
      }
    }

    function showManageRooms() {
      // Hide all tab content
      var tabcontent = document.getElementsByClassName("tabcontent");
      for (var i = 0; i < tabcontent.length; i++) {
        tabcontent[i].style.display = "none";
        tabcontent[i].classList.remove("active");
      }
      
      // Show manage rooms content
      document.getElementById("manageRooms").style.display = "block";
      document.getElementById("manageRooms").classList.add("active");
    }

    function showStudentDetails(bedId) {
      const student = studentDetails[bedId];
      if (!student) {
        alert('No student details found for this bed.');
        return;
      }

      document.getElementById('modalTitle').textContent = `Bed ${bedId} - Student Details`;
      
      const statusClass = student.status === 'accepted' ? 'status-accepted' : 'status-pending';
      const statusText = student.status === 'accepted' ? 'Confirmed' : 'Pending Approval';
      
      document.getElementById('studentInfo').innerHTML = `
        <div class="info-row">
          <span class="info-label">Bed ID:</span>
          <span class="info-value">${bedId}</span>
        </div>
        <div class="info-row">
          <span class="info-label">Student Name:</span>
          <span class="info-value">${student.full_name}</span>
        </div>
        <div class="info-row">
          <span class="info-label">Email:</span>
          <span class="info-value">${student.email}</span>
        </div>
        <div class="info-row">
          <span class="info-label">Mobile:</span>
          <span class="info-value">${student.mobile}</span>
        </div>
        <div class="info-row">
          <span class="info-label">Status:</span>
          <span class="status-badge ${statusClass}">${statusText}</span>
        </div>
      `;
      
      document.getElementById('studentModal').style.display = 'block';
    }

    function closeModal() {
      document.getElementById('studentModal').style.display = 'none';
    }

    // Close modal when clicking outside of it
    window.onclick = function(event) {
      const modal = document.getElementById('studentModal');
      if (event.target === modal) {
        modal.style.display = 'none';
      }
    }

    window.onload = function () {
      // Show manage rooms directly on page load
      showManageRooms();
      // Show girls submenu by default
      document.getElementById('girlsSubmenu').classList.add('show');
    };
  </script>

</body>
</html>