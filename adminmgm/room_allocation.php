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
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Hostel Room Allocation</title>
  <style>
    * { box-sizing: border-box; font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; }
    body { margin: 0; padding: 0; height: 100vh; display: flex; flex-direction: column; }
    .header-top { background-color: #876dc7; color: white; padding: 10px 20px; display: flex; align-items: center; height: 150px; position: relative; }
    .college-logo { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 2px solid white; }
    .header-center { position: absolute; left: 50%; transform: translateX(-50%); text-align: center; }
    .tab-container { display: flex; margin: 10px; flex: 1; border: 1px solid #ccc; border-radius: 8px; background-color: #fff; min-height: 500px; }
    .tab { width: 220px; background-color: #f1f1f1; display: flex; flex-direction: column; border-right: 1px solid #ccc; }
    .tab button, .tab a { background-color: inherit; color: black; padding: 14px 10px; width: 100%; border: none; outline: none; text-align: left; cursor: pointer; font-size: 15px; transition: 0.3s; text-decoration: none; }
    .tab button:hover, .tab a:hover { background-color: #ddd; }
    .tab button.active, .tab a.active { background-color: #ccc; font-weight: bold; }
    .submenu { display: none; flex-direction: column; padding-left: 15px; background-color: #e9e9e9; }
    .submenu.show { display: flex; }
    .tabcontent { flex: 1; padding: 20px; overflow-y: auto; }
    .logout-btn { background-color: #876dc7; color: white; }
    .logout-btn:hover { background-color: #6a53b0; }
    .dashboard { font-family: Arial, sans-serif; max-width: 1200px; }
    .dashboard-header h2 { color: #333; margin-bottom: 30px; }
    table { border-collapse: collapse; width: 100%; margin-top: 20px; }
    th, td { padding: 10px; text-align: center; border: 1px solid #999; }
    th { background-color: #876dc7; color: white; }
    tr:nth-child(even) { background-color: #f2f2f2; }
    .stats-container { display: flex; gap: 20px; margin-bottom: 20px; }
    .stat-box { background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #876dc7; flex: 1; }
    .stat-number { font-size: 24px; font-weight: bold; color: #876dc7; }
    .stat-label { color: #666; font-size: 14px; }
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
      <div style="font-size: 24px; font-weight: bold; color: white;">Hostel Room Allocation</div>
    </div>
  </div>
</header>

<div class="tab-container">
  <div class="tab">
    <button onclick="openTab(event, 'dashboard')" id="defaultOpen">Dashboard</button>

    <button onclick="toggleSubmenu('boysSubmenu')">Boys Hostel</button>
    <div id="boysSubmenu" class="submenu show">
      <a href="boys_payment.php" class="active">List Of Payment</a>
      <a href="manage_rooms.php">Manage Rooms</a>
      <a href="boys_students.php">View Students</a>
    </div>

    <button onclick="toggleSubmenu('girlsSubmenu')">Girls Hostel</button>
    <div id="girlsSubmenu" class="submenu">
      <a href="girls_payment.php">List Of Payment</a>
      <a href="girls_manage_room.php">Manage Rooms</a>
      <a href="girls_students.php">View Students</a>
    </div>

    <button onclick="location.href='payment.php'">Payment Verification</button>
    <button onclick="location.href='view_complaints.php'">View Complaints</button>
    <button class="logout-btn" onclick="location.href='logout.php'">Logout</button>
  </div>

  <div class="tabcontent" id="dashboard" style="display: block;">
    <div class="dashboard">
      <div class="dashboard-header">
        <h2>Boys Hostel - Payment List</h2>
      </div>

<?php
$stats_sql = "
  SELECT 
    COUNT(*) as total_payments,
    SUM(p.amount) as total_amount,
    COUNT(DISTINCT p.email) as unique_students
  FROM payments p
  JOIN hostel_admissions s ON p.email = s.email
  WHERE s.gender = 'Male'
";

$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

$sql = "
  SELECT 
    p.id,
    s.full_name AS name,
    s.email,
    s.mobile AS mobile,
    s.pmobile,
    s.academic_year AS year,
    s.branch,
    p.transaction_id,
    p.amount AS complete_fees,
    (35000 - p.amount) AS remaining_fees,
    ab.bed_id,
    p.submitted_at
  FROM payments p
  JOIN hostel_admissions s ON p.email = s.email
  LEFT JOIN allocated_beds ab ON p.email = ab.email
  WHERE s.gender = 'Male'
  ORDER BY p.submitted_at DESC
";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    echo "<table>
            <tr>
              <th>S.No</th>
              <th>Name</th>
              <th>Email</th>
              <th>Mobile</th>
              <th>Parent Mobile</th>
              <th>Year</th>
              <th>Branch</th>
              <th>Transaction ID</th>
              <th>Amount Paid (₹)</th>
              <th>Remaining (₹)</th>
              <th>Bed ID</th>
              <th>Payment Date</th>
            </tr>";

    $serial = 1;
    while ($row = $result->fetch_assoc()) {
        
        echo "<tr>";
        echo "<td>" . $serial++ . "</td>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>" . htmlspecialchars($row['mobile']) . "</td>";
        echo "<td>" . htmlspecialchars($row['pmobile']) . "</td>";
        echo "<td>" . htmlspecialchars($row['year']) . "</td>";
        echo "<td>" . htmlspecialchars($row['branch']) . "</td>";
        echo "<td style='font-family: monospace;'>" . htmlspecialchars($row['transaction_id']) . "</td>";
        echo "<td>₹" . number_format($row['complete_fees']) . "</td>";
        echo "<td>₹" . number_format($row['remaining_fees']) . "</td>";
        echo "<td>" . htmlspecialchars($row['bed_id'] ?? 'Not Allocated') . "</td>";
        echo "<td>" . date('d-m-Y H:i', strtotime($row['submitted_at'])) . "</td>";
        echo "</tr>";
    }

    echo "</table>";
} else {
    echo "<div style='text-align: center; padding: 40px; background: #f8f9fa; border-radius: 8px; border: 2px dashed #876dc7;'>
            <h3 style='color: #876dc7; margin-bottom: 10px;'>No Payment Records Found</h3>
            <p style='color: #666;'>No male students have made payments yet.</p>
          </div>";
}
$conn->close();
?>
    </div>
  </div>
</div>

<script>
  function openTab(evt, tabName) {
    var i, tabcontent, tablinks;
    tabcontent = document.getElementsByClassName("tabcontent");
    for (i = 0; i < tabcontent.length; i++) tabcontent[i].style.display = "none";
    tablinks = document.getElementsByClassName("tablinks");
    for (i = 0; i < tablinks.length; i++) tablinks[i].classList.remove("active");
    evt.currentTarget.classList.add("active");
    document.getElementById(tabName).style.display = "block";
  }

  function toggleSubmenu(id) {
    const submenu = document.getElementById(id);
    submenu.classList.toggle("show");
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('boysSubmenu').classList.add('show');
  });
</script>

</body>
</html>