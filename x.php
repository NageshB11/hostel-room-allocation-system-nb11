<?php
$conn = new mysqli("localhost", "root", "", "hostel_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

$allocated_boys = [];
$query = "
  SELECT 
      a.bed_id, 
      a.email as bed_email,
      a.status as bed_status,
      h.status as admission_status,
      h.gender,
      CASE 
        WHEN h.status = 'accepted' THEN 'accepted'
        WHEN a.status = 'accepted' THEN 'accepted'
        WHEN h.status = 'pending' THEN 'pending'
        WHEN a.status = 'pending' THEN 'pending'
        ELSE 'available'
      END as final_status
  FROM allocated_beds a
  LEFT JOIN hostel_admissions h ON (
      TRIM(a.email) = TRIM(h.email)
  )
  WHERE a.bed_id LIKE 'BH-%'
";

$result = $conn->query($query);
$debug_boys = [];

if ($result) {
  while ($row = $result->fetch_assoc()) {
      if ($row['gender'] !== 'Female' && strpos($row['bed_id'], 'BH-') === 0) {
          $allocated_boys[$row['bed_id']] = $row['final_status'];
      }
      $debug_boys[] = $row;
  }
}

$allocated_girls = [];
$query_girls = "
  SELECT 
      a.bed_id, 
      a.student_email,
      a.status as bed_status,
      h.status as admission_status,
      h.gender,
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

$result_girls = $conn->query($query_girls);
$debug_girls = [];

if ($result_girls) {
  while ($row = $result_girls->fetch_assoc()) {
      $allocated_girls[$row['bed_id']] = $row['final_status'];
      $debug_girls[] = $row;
  }
}

$debug_log = "\n=== X.PHP FIXED STATUS DEBUG LOG - " . date('Y-m-d H:i:s') . " ===\n";
$debug_log .= "Boys beds found: " . count($allocated_boys) . "\n";
foreach ($debug_boys as $bed) {
    $debug_log .= "BOYS - Bed: {$bed['bed_id']} | Email: {$bed['bed_email']} | Bed Status: {$bed['bed_status']} | Admission Status: {$bed['admission_status']} | Final: {$bed['final_status']}\n";
}

$debug_log .= "\nGirls beds found: " . count($allocated_girls) . "\n";
foreach ($debug_girls as $bed) {
    $debug_log .= "GIRLS - Bed: {$bed['bed_id']} | Email: {$bed['student_email']} | Bed Status: {$bed['bed_status']} | Admission Status: {$bed['admission_status']} | Final: {$bed['final_status']}\n";
}

file_put_contents('x_php_status_debug.txt', $debug_log, FILE_APPEND);
?>

<!DOCTYPE html>
<html>
<head>
<title>Interactive Hostel Room Allocation - FIXED</title>
<style>
 body {
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', Arial, sans-serif;
      background-image: url('images/MGM.webp'); 
      background-size: cover;
      background-repeat: no-repeat;
      background-position: center;
      min-height: 100vh;
    }

  .container {
    max-width: 1200px;
    margin: 0 auto;
    text-align: center;
    position: relative;
  }

  .nav-buttons {
    margin: 30px 0;
    display: flex;
    justify-content: center;
    gap: 20px;
  }

  .nav-btn {
    padding: 15px 30px;
    font-size: 18px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    border-radius: 50px;
    background: linear-gradient(45deg, #876dc7, #a855f7);
    color: white;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(135, 109, 199, 0.3);
    position: relative;
    overflow: hidden;
  }

  .nav-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(135, 109, 199, 0.4);
  }

  .nav-btn.active {
    background: linear-gradient(45deg, #10b981, #059669);
    box-shadow: 0 8px 25px rgba(16, 185, 129, 0.4);
  }

  .nav-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s;
  }

  .nav-btn:hover::before {
    left: 100%;
  }

  .room {
    margin: 15px;
    padding: 20px;
    border: 2px solid transparent;
    display: inline-block;
    vertical-align: top;
    width: 160px;
    border-radius: 15px;
    background: rgba(255, 255, 255, 0.95);
    box-shadow: 0 8px 32px rgba(0,0,0,0.1);
    backdrop-filter: blur(10px);
    transition: all 0.3s ease;
    position: relative;
  }

  .room:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.2);
    border-color: #876dc7;
  }

  .room h4 {
    margin: 0 0 15px 0;
    font-size: 16px;
    font-weight: 700;
    color: #4a5568;
  }

  .bed {
    display: inline-block;
    margin: 8px;
    padding: 12px;
    color: white;
    border-radius: 12px;
    text-decoration: none;
    width: 40px;
    height: 40px;
    text-align: center;
    font-weight: bold;
    font-size: 12px;
    line-height: 16px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
  }

  .bed.free { 
    background: linear-gradient(45deg, #10b981, #059669);
    cursor: pointer;
    animation: pulse-green 2s infinite;
  }

  .bed.accepted { 
    background: linear-gradient(45deg, #ef4444, #dc2626);
    cursor: not-allowed;
    pointer-events: none;
    animation: pulse-red 2s infinite;
  }

  .bed.pending {
    background: linear-gradient(45deg, #f59e0b, #d97706);
    cursor: not-allowed;
    pointer-events: none;
    animation: pulse-orange 2s infinite;
  }

  .bed.free:hover {
    transform: scale(1.3) rotate(10deg);
    box-shadow: 0 10px 30px rgba(16, 185, 129, 0.6);
    z-index: 10;
  }

  .bed.free:active {
    transform: scale(1.1) rotate(5deg);
    transition: all 0.1s ease;
  }

  /* Click Animation */
  .bed.free:hover::before {
    content: '→';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 16px;
    font-weight: bold;
    color: white;
    animation: bounce 0.6s infinite;
  }

  @keyframes bounce {
    0%, 20%, 50%, 80%, 100% { transform: translate(-50%, -50%) translateY(0); }
    40% { transform: translate(-50%, -50%) translateY(-5px); }
    60% { transform: translate(-50%, -50%) translateY(-3px); }
  }

  /* Pulse Animations */
  @keyframes pulse-green {
    0%, 100% { box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3); }
    50% { box-shadow: 0 4px 25px rgba(16, 185, 129, 0.6); }
  }

  @keyframes pulse-red {
    0%, 100% { box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3); }
    50% { box-shadow: 0 4px 25px rgba(239, 68, 68, 0.6); }
  }

  @keyframes pulse-orange {
    0%, 100% { box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3); }
    50% { box-shadow: 0 4px 25px rgba(245, 158, 11, 0.6); }
  }

  #boysHostel, #girlsHostel {
    margin-top: 30px;
    display: none;
    animation: fadeIn 0.5s ease-in;
  }

  @keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
  }

  #girlsHostel {
    max-width: 1000px;
    margin: 30px auto;
  }

  .floor-title {
    font-size: 24px;
    margin: 30px 0 20px 0;
    font-weight: bold;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
    position: relative;
  }

  #girlsHostel .floor-title {
    color: #e91e63;
  }

  #girlsHostel .floor-title::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 100px;
    height: 3px;
    background: linear-gradient(45deg, #e91e63, #ad1457);
    border-radius: 2px;
  }

  #boysHostel .floor-title {
    color: #3b82f6;
  }

  #boysHostel .floor-title::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 100px;
    height: 3px;
    background: linear-gradient(45deg, #3b82f6, #1d4ed8);
    border-radius: 2px;
  }

  #girlsHostel .room {
    background: linear-gradient(135deg, #fce4ec, #f8bbd9);
    border-color: #e91e63;
  }

  #girlsHostel .room h4 {
    color: #ad1457;
  }

  #girlsHostel .bed.accepted { 
    background: linear-gradient(45deg, #e91e63, #ad1457);
  }

  #boysHostel .room {
    background: linear-gradient(135deg, #e6f1ff, #c7d9f1);
    border-color: #3b82f6;
  }

  #boysHostel .room h4 {
    color: #1d4ed8;
  }

  .legend {
    margin: 30px 0;
    background: rgba(255, 255, 255, 0.95);
    padding: 25px;
    border-radius: 20px;
    display: inline-block;
    box-shadow: 0 10px 40px rgba(0,0,0,0.1);
    backdrop-filter: blur(10px);
  }

  .legend h3 {
    margin-top: 0;
    color: #2d3748;
    font-size: 20px;
  }

  .legend-item {
    display: inline-block;
    margin: 8px 15px;
    padding: 10px 15px;
    border-radius: 25px;
    color: #fff;
    font-weight: bold;
    font-size: 14px;
    transition: transform 0.2s ease;
  }

  .legend-item:hover {
    transform: scale(1.1);
  }

  .free.legend-item { 
    background: linear-gradient(45deg, #10b981, #059669);
    animation: pulse-green 2s infinite;
  }
  .booked.legend-item { 
    background: linear-gradient(45deg, #ef4444, #dc2626);
    animation: pulse-red 2s infinite;
  }
  .pending.legend-item { 
    background: linear-gradient(45deg, #f59e0b, #d97706);
    animation: pulse-orange 2s infinite;
  }

  .header {
    background: linear-gradient(135deg, #876dc7, #a855f7);
    color: white;
    padding: 20px;
    position: relative;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
  }

  .header-content {
    display: flex;
    align-items: center;
    max-width: 1200px;
    margin: 0 auto;
  }

  .logo {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid white;
    background-color: white;
    margin-right: 30px;
  }

  .header-text {
    flex: 1;
    text-align: center;
  }

  .header-text h1 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
  }

  .header-text p {
    margin: 5px 0 0 0;
    opacity: 0.9;
  }

  .floor-container {
    margin-bottom: 40px;
    padding-bottom: 20px;
    border-bottom: 1px dashed rgba(255,255,255,0.3);
  }

  .instructions {
    background: rgba(255, 255, 255, 0.95);
    padding: 20px;
    border-radius: 15px;
    margin: 20px 0;
    box-shadow: 0 8px 32px rgba(0,0,0,0.1);
    backdrop-filter: blur(10px);
  }

  .instructions h4 {
    margin: 0 0 10px 0;
    color: #876dc7;
    font-size: 18px;
  }

  .instructions p {
    margin: 0;
    color: #4a5568;
    font-size: 14px;
  }

  .debug-info {
    background: rgba(255, 255, 255, 0.9);
    padding: 15px;
    border-radius: 10px;
    margin: 20px 0;
    font-size: 12px;
    border-left: 4px solid #28a745;
  }
</style>

<script>
function showHostel(hostel) {
  document.querySelectorAll('.nav-btn').forEach(btn => btn.classList.remove('active'));
  event.target.classList.add('active');
  
  document.getElementById('boysHostel').style.display = 'none';
  document.getElementById('girlsHostel').style.display = 'none';
  
  if (hostel === 'boys') {
    document.getElementById('boysHostel').style.display = 'block';
  } else if (hostel === 'girls') {
    document.getElementById('girlsHostel').style.display = 'block';
  }
}

function addLoadingEffect(element) {
  element.style.transform = 'scale(1.2) rotate(360deg)';
  element.style.transition = 'all 0.5s ease';
  element.innerHTML = '⏳';
  
  setTimeout(() => {
    element.innerHTML = '→';
  }, 200);
}
</script>
</head>
<body>

<header>
    <div class="header-top" style="background-color: #876dc7; color: white; padding: 10px 20px; position: relative; height: 100px; display: flex; align-items: center;">
      <div style="position: absolute; left: 20px; display: flex; align-items: center;">
        <img src="./images/logo.jpeg" alt="Logo" class="college-logo" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 2px solid white; background-color: white;" />
      </div>

      <div style="position: absolute; left: 50%; transform: translateX(-50%); text-align: center;">
        <div style="font-size: 18px; font-weight: bold;">MAHATMA GANDHI MISSION's</div>
        <div style="font-size: 24px; font-weight: bold;">COLLEGE OF ENGINEERING, NANDED</div>
        <div style="font-size: 16px; font-weight: bold;">Hostel Room Allocation</div>
        <div class="top-bar">
          <div>Near Airport Road, Nanded - 431605</div>
        </div>
      </div>
    </div>

  </header>

<div class="container">

  <div class="legend">
    <h3>🏠 Bed Status Legend</h3>
    <span class="legend-item free">✅ Available</span>
    <span class="legend-item booked">❌ Already Booked</span>
  </div>

  <div class="nav-buttons">
    <button class="nav-btn" onclick="showHostel('boys')">
      🏠 Boys Hostel
    </button>
    <button class="nav-btn" onclick="showHostel('girls')">
      🏠 Girls Hostel
    </button>
  </div>

  <div id="boysHostel">
    <h2 style="color: white; font-size: 28px; margin-bottom: 30px;">🏠 Boys Hostel - Direct Bed Booking</h2>

    <div class="floor-container">
      <div class="floor-title">🏢 Ground Floor (Rooms 1 to 10)</div>
      <?php
      for ($i = 1; $i <= 10; $i++) {
        $room = 'BH-G' . str_pad($i, 2, '0', STR_PAD_LEFT);
        echo "<div class='room'><h4>Room $room</h4>";
        foreach (['A', 'B', 'C'] as $suffix) {
          $bed_id = $room . $suffix;

          if (isset($allocated_boys[$bed_id])) {
            $status = $allocated_boys[$bed_id];
            
            if ($status === 'accepted') {
              $status_class = 'accepted';
              $link = '#';
              $onclick = '';
            } elseif ($status === 'pending') {
              $status_class = 'pending';
              $link = '#';
              $onclick = '';
            } else {
              $status_class = 'free';
              $link = "registration.php?bed_id=$bed_id";
              $onclick = "onclick=\"addLoadingEffect(this)\"";
            }
          } else {
            $status_class = 'free';
            $link = "registration.php?bed_id=$bed_id";
            $onclick = "onclick=\"addLoadingEffect(this)\"";
          }
          
          echo "<a href='$link' class='bed $status_class' $onclick>$bed_id</a>";
        }
        echo "</div>";
      }
      ?>
    </div>

    <div class="floor-container">
      <div class="floor-title">🏢 First Floor (Rooms 11 to 20)</div>
      <?php
      for ($i = 11; $i <= 20; $i++) {
        $room = 'BH-F' . str_pad($i, 2, '0', STR_PAD_LEFT);
        echo "<div class='room'><h4>Room $room</h4>";
        foreach (['A', 'B', 'C'] as $suffix) {
          $bed_id = $room . $suffix;

          if (isset($allocated_boys[$bed_id])) {
            $status = $allocated_boys[$bed_id];
            
            if ($status === 'accepted') {
              $status_class = 'accepted';
              $link = '#';
              $onclick = '';
            } elseif ($status === 'pending') {
              $status_class = 'pending';
              $link = '#';
              $onclick = '';
            } else {
              $status_class = 'free';
              $link = "registration.php?bed_id=$bed_id";
              $onclick = "onclick=\"addLoadingEffect(this)\"";
            }
          } else {
            $status_class = 'free';
            $link = "registration.php?bed_id=$bed_id";
            $onclick = "onclick=\"addLoadingEffect(this)\"";
          }
          
          echo "<a href='$link' class='bed $status_class' $onclick>$bed_id</a>";
        }
        echo "</div>";
      }
      ?>
    </div>
  </div>

  <div id="girlsHostel">
    <h2 style="color: white; font-size: 28px; margin-bottom: 30px;">🏠 Girls Hostel - Direct Bed Booking</h2>

    <div class="floor-container">
      <div class="floor-title">First Floor (Rooms 1 to 16)</div>
      <?php
      for ($i = 1; $i <= 16; $i++) {
        $room = 'GH-G' . str_pad($i, 2, '0', STR_PAD_LEFT);
        echo "<div class='room'><h4>Room $room</h4>";
        foreach (['A', 'B', 'C'] as $suffix) {
          $bed_id = $room . $suffix;

          if (isset($allocated_girls[$bed_id])) {
            $status = $allocated_girls[$bed_id];
            
            if ($status === 'accepted') {
              $status_class = 'accepted';
              $link = '#';
              $onclick = '';
            } elseif ($status === 'pending') {
              $status_class = 'pending';
              $link = '#';
              $onclick = '';
            } else {
              $status_class = 'free';
              $link = "registration.php?bed_id=$bed_id";
              $onclick = "onclick=\"addLoadingEffect(this)\"";
            }
          } else {
            $status_class = 'free';
            $link = "registration.php?bed_id=$bed_id";
            $onclick = "onclick=\"addLoadingEffect(this)\"";
          }
          
          echo "<a href='$link' class='bed $status_class' $onclick>$bed_id</a>";
        }
        echo "</div>";
      }
      ?>
    </div>

    <div class="floor-container">
      <div class="floor-title">Second Floor (Rooms 17 to 33)</div>
      <?php
      for ($i = 17; $i <= 33; $i++) {
        $room = 'GH-F' . str_pad($i, 2, '0', STR_PAD_LEFT);
        echo "<div class='room'><h4>Room $room</h4>";
        foreach (['A', 'B', 'C'] as $suffix) {
          $bed_id = $room . $suffix;

          if (isset($allocated_girls[$bed_id])) {
            $status = $allocated_girls[$bed_id];
            
            if ($status === 'accepted') {
              $status_class = 'accepted';
              $link = '#';
              $onclick = '';
            } elseif ($status === 'pending') {
              $status_class = 'pending';
              $link = '#';
              $onclick = '';
            } else {
              $status_class = 'free';
              $link = "registration.php?bed_id=$bed_id";
              $onclick = "onclick=\"addLoadingEffect(this)\"";
            }
          } else {
            $status_class = 'free';
            $link = "registration.php?bed_id=$bed_id";
            $onclick = "onclick=\"addLoadingEffect(this)\"";
          }
          
          echo "<a href='$link' class='bed $status_class' $onclick>$bed_id</a>";
        }
        echo "</div>";
      }
      ?>
    </div>
  </div>
</div>
</body>
</html>