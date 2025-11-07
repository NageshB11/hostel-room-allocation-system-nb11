<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['admin'])) {
    header("Location: index.html");
    exit();
}

include('../db.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['student_id'], $_POST['seat_status'])) {
        $student_id = intval($_POST['student_id']);
        $seat_status_display = $_POST['seat_status']; 
        
        $seat_status_db = strtolower($seat_status_display); 
        
        try {

            $conn->beginTransaction();

            $stmt = $conn->prepare("SELECT email FROM hostel_admissions WHERE id = ?");
            $stmt->execute([$student_id]);
            $student = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($student) {
                $email = $student['email'];
                $clean_email = strtolower(trim($email));

                $stmt = $conn->prepare("UPDATE hostel_admissions SET status = ? WHERE id = ?");
                $result1 = $stmt->execute([$seat_status_db, $student_id]);

                $stmt = $conn->prepare("UPDATE allocated_beds_girls SET status = ? WHERE student_email = ?");
                $result2 = $stmt->execute([$seat_status_db, $email]);

                $stmt = $conn->prepare("UPDATE allocated_beds_girls SET status = ? WHERE TRIM(student_email) = ?");
                $result3 = $stmt->execute([$seat_status_db, trim($email)]);

                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM allocated_beds_girls WHERE student_email = ? OR TRIM(student_email) = ?");
                $stmt->execute([$email, trim($email)]);
                $bed_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

                $conn->commit();

                $log_message = date('Y-m-d H:i:s') . " - GIRLS HOSTEL FIXED: Student ID: $student_id, Email: '$email', DB Status: '$seat_status_db', Display Status: '$seat_status_display', Bed Records: $bed_count\n";
                file_put_contents('girls_status_log.txt', $log_message, FILE_APPEND);
                
                if ($bed_count > 0) {
                    $_SESSION['status_message'] = "Student status updated to $seat_status_display successfully! (Database: $seat_status_db)";
                } else {
                    $_SESSION['status_message'] = "Student status updated to $seat_status_display, but no bed allocation found for this email.";
                }
            } else {
                $conn->rollBack();
                $_SESSION['status_message'] = "Error: Student not found.";
            }
            
        } catch (PDOException $e) {
            $conn->rollBack();
            $_SESSION['status_message'] = "Error updating status: " . $e->getMessage();
            file_put_contents('girls_error_log.txt', date('Y-m-d H:i:s') . " - Error: " . $e->getMessage() . "\n", FILE_APPEND);
        }
        
        header("Location: girls_students.php");
        exit();
    }
}

try {

    $stmt = $conn->query("SELECT * FROM hostel_admissions WHERE gender = 'Female' ORDER BY id DESC");
    $girls_students = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Query failed: " . $e->getMessage();
    $girls_students = [];
}

$bed_map = [];
$txn_map = [];

try {
    $stmt = $conn->query("SELECT student_email, bed_id, status FROM allocated_beds_girls");
    $bed_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $bed_log = "GIRLS HOSTEL FIXED - Bed allocation data as of " . date('Y-m-d H:i:s') . ":\n";
    $bed_log .= "Raw bed data count: " . count($bed_data) . "\n";
    
    foreach ($bed_data as $row) {
        $email_key = strtolower(trim($row['student_email']));
        $bed_map[$email_key] = $row['bed_id'];
        $bed_log .= "Email: '{$row['student_email']}' -> Clean: '$email_key' -> Bed: {$row['bed_id']} -> Status: '{$row['status']}'\n";
    }
    
    $stmt2 = $conn->query("
        SELECT a.email, a.bed_id, a.status, h.gender 
        FROM allocated_beds a 
        LEFT JOIN hostel_admissions h ON TRIM(a.email) = TRIM(h.email) 
        WHERE h.gender = 'Female'
    ");
    $mixed_bed_data = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    
    $bed_log .= "\nChecking allocated_beds table for female students:\n";
    $bed_log .= "Mixed bed data count: " . count($mixed_bed_data) . "\n";
    
    foreach ($mixed_bed_data as $row) {
        $email_key = strtolower(trim($row['email']));
        if (!isset($bed_map[$email_key])) { 
            $bed_map[$email_key] = $row['bed_id'];
            $bed_log .= "FOUND IN BOYS TABLE: Email: '{$row['email']}' -> Clean: '$email_key' -> Bed: {$row['bed_id']} -> Status: '{$row['status']}'\n";
        }
    }
    
    file_put_contents('girls_bed_log.txt', $bed_log, FILE_APPEND);

    $stmt = $conn->query("SELECT LOWER(TRIM(email)) as clean_email, transaction_id FROM payments");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $txn_map[$row['clean_email']] = $row['transaction_id'];
    }
} catch (PDOException $e) {
    $error = "Error fetching related data: " . $e->getMessage();
    file_put_contents('girls_error_log.txt', date('Y-m-d H:i:s') . " - DB Error: " . $e->getMessage() . "\n", FILE_APPEND);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Girls Hostel Students - FIXED</title>
  <style>
    * { box-sizing: border-box; font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; }
    body { margin: 0; padding: 0; height: 100vh; display: flex; flex-direction: column; }
    .header-top {
      background-color: #876dc7; color: white; padding: 10px 20px;
      display: flex; align-items: center; height: 150px; position: relative;
    }
    .college-logo {
      width: 80px; height: 80px; border-radius: 50%;
      object-fit: cover; border: 2px solid white;
    }
    .header-center {
      position: absolute; left: 50%; transform: translateX(-50%);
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
    table { border-collapse: collapse; width: 100%; margin-top: 20px; font-size: 14px; }
    th, td { border: 1px solid #999; padding: 10px; text-align: center; }
    th { background: #876dc7; color: white; }
    tr:nth-child(even) { background: #f2f2f2; }
    img.photo { width: 60px; height: 60px; object-fit: cover; border: 2px solid #ccc; }
    .success-message { padding: 10px; background: #d4edda; color: #155724; margin-bottom: 10px; border-radius: 5px; }
    .error-message { padding: 10px; background: #f8d7da; color: #721c24; margin-bottom: 10px; border-radius: 5px; }
    .status-btn {
      border: none; padding: 6px 12px; margin: 2px; font-size: 12px; border-radius: 4px;
      cursor: pointer; font-weight: bold;
    }
    .accept { background: #28a745; color: white; }
    .reject { background: #dc3545; color: white; }
    .accept:hover { background: #218838; }
    .reject:hover { background: #c82333; }
  
    .status-accepted { color: #28a745; font-weight: bold; font-size: 16px; }
    .status-rejected { color: #dc3545; font-weight: bold; font-size: 16px; }
    .status-not-decided { color: #6c757d; font-weight: normal; font-size: 14px; }
    
    .row-accepted { background-color: #d4edda !important; }
    .row-rejected { background-color: #f8d7da !important; }
    .row-pending { background-color: #fff3cd !important; }
    
    .debug-info {
      background: #f8f9fa; padding: 10px; margin: 10px 0; border-radius: 5px; font-size: 12px;
      border-left: 4px solid #28a745;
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
    </div>
  </div>
</header>

<div class="tab-container">
  <div class="tab">
    <a href="admin_dashboard.php">Dashboard</a>
    <button onclick="toggleSubmenu('boysSubmenu')">Boys Hostel</button>
    <div id="boysSubmenu" class="submenu">
      <a href="room_allocation.php">List Of Payment</a>
      <a href="manage_rooms.php">Manage Rooms</a>
      <a href="boys_students.php">View Students</a>
    </div>

    <button onclick="toggleSubmenu('girlsSubmenu')">Girls Hostel</button>
    <div id="girlsSubmenu" class="submenu show">
      <a href="girls_room_allocation.php">List Of Payment</a>
      <a href="girls_manage_room.php">Manage Rooms</a>
      <a href="girls_students.php" class="active">View Students</a>
    </div>

    <button onclick="location.href='payment.php'">Payment Verification</button>
    <button onclick="location.href='view_complaints.php'">View Complaints</button>
    <button class="logout-btn" onclick="location.href='logout.php'">Logout</button>
  </div>

  <div style="flex: 1; padding: 20px;">
    <?php if (!empty($_SESSION['status_message'])): ?>
      <div class="success-message"><?= $_SESSION['status_message']; unset($_SESSION['status_message']); ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
      <div class="error-message"><?= $error; ?></div>
    <?php endif; ?>

    <?php if (count($girls_students) > 0): ?>
      <div style="overflow-x: auto;">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Photo</th>
              <th>Full Name</th>
              <th>Email</th>
              <th>Mobile</th>
              <th>Branch</th>
              <th>Year</th>
              <th>Transaction ID</th>
              <th>Selected Bed</th>
              <th>Admission Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($girls_students as $student):
              $email = strtolower(trim($student['email']));
              $transaction_id = $txn_map[$email] ?? 'N/A';
              $selected_bed = $bed_map[$email] ?? 'Not Allocated';

              $seat_status = trim($student['status'] ?? '');

              $row_class = '';
              if ($seat_status === 'accepted') {
                  $row_class = 'row-accepted';
              } elseif ($seat_status === 'rejected') {
                  $row_class = 'row-rejected';
              } elseif ($transaction_id !== 'N/A' && $selected_bed !== 'Not Allocated') {
                  $row_class = 'row-pending';
              }

              $has_payment = ($transaction_id !== 'N/A');
              $has_bed = ($selected_bed !== 'Not Allocated');
              $show_action_buttons = $has_payment && $has_bed;
            ?>
            <tr class="<?= $row_class ?>">
              <td><?= htmlspecialchars($student['id']) ?></td>
              <td>
                <?php if (!empty($student['photo_path'])): ?>
                  <img src="../<?= htmlspecialchars($student['photo_path']) ?>" alt="Photo" class="photo" />
                <?php else: ?> N/A <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($student['full_name']) ?></td>
              <td><?= htmlspecialchars($student['email']) ?></td>
              <td><?= htmlspecialchars($student['mobile']) ?></td>
              <td><?= htmlspecialchars($student['branch']) ?></td>
              <td><?= htmlspecialchars($student['year']) ?></td>
              <td><?= htmlspecialchars($transaction_id) ?></td>
              <td><?= htmlspecialchars($selected_bed) ?></td>
              <td>
                <?php if ($seat_status === 'accepted'): ?>
                  <span class="status-accepted">Accepted</span>
                <?php elseif ($seat_status === 'rejected'): ?>
                  <span class="status-rejected">Rejected</span>
                <?php else: ?>
                  <span class="status-not-decided">-</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($show_action_buttons): ?>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="student_id" value="<?= $student['id'] ?>">
                    <input type="hidden" name="seat_status" value="Accepted">
                    <button type="submit" class="status-btn accept" 
                            onclick="return confirm('Accept <?= htmlspecialchars($student['full_name']) ?>?\n\nThis will mark their bed as RED (booked) in x.php')">
                      ✅ Accept
                    </button>
                  </form>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="student_id" value="<?= $student['id'] ?>">
                    <input type="hidden" name="seat_status" value="Rejected">
                    <button type="submit" class="status-btn reject" 
                            onclick="return confirm('Reject <?= htmlspecialchars($student['full_name']) ?>?\n\nThis will mark their bed as GREEN (available) in x.php')">
                      ❌ Reject
                    </button>
                  </form>
                <?php else: ?>
                  <span style="color: gray; font-size: 12px;">
                    <?php if (!$has_payment): ?>
                      No Payment
                    <?php elseif (!$has_bed): ?>
                      No Bed Selected
                    <?php else: ?>
                      Incomplete
                    <?php endif; ?>
                  </span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p>No female students have applied yet.</p>
    <?php endif; ?>
  </div>
</div>

<script>
  function toggleSubmenu(submenuId) {
    document.querySelectorAll('.submenu').forEach(s => {
      if (s.id !== submenuId) s.classList.remove('show');
    });
    const submenu = document.getElementById(submenuId);
    submenu.classList.toggle('show');
    localStorage.setItem(submenuId, submenu.classList.contains('show'));
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('girlsSubmenu').classList.add('show');
  });
</script>
</body>
</html>