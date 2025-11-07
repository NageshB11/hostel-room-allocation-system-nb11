<?php
session_start();
if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}

$approved = false; 

?>

<!DOCTYPE html>
<html>
<head>
  <title>Welcome</title>
  <style>

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f4f4f9;
      margin: 0;
      padding: 0;
      display: flex;
      flex-direction: column;
      height: 100vh;
    }

    .header-top {
      background-color: #876dc7;
      color: white;
      padding: 10px 20px;
      height: 100px;
      display: flex;
      align-items: center;
      position: relative;
    }

    .header-top img {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid white;
      background-color: white;
    }

    .header-top div.center {
      position: absolute;
      left: 50%;
      transform: translateX(-50%);
      text-align: center;
    }

    .main-container {
      display: flex;
      flex: 1;
    }

    .sidebar {
      width: 220px;
      background-color: #fff;
      border-right: 1px solid #ddd;
      display: flex;
      flex-direction: column;
      padding-top: 20px;
      box-shadow: 0 0 8px rgba(0, 0, 0, 0.1);
    }

    .sidebar a {
      padding: 15px 20px;
      text-decoration: none;
      color: #333;
      font-weight: 500;
      transition: background 0.3s ease;
    }

    .sidebar a:hover {
      background-color: #f0f0f0;
    }

    .sidebar a.active {
      background-color: #4a3f94;
      color: white;
    }

    .content-area {
      flex: 1;
      padding: 20px;
      overflow-y: auto;
    }

    .welcome-container {
      text-align: center;
      padding: 40px 20px;
    }

    .welcome-container h2 {
      color: #4a3f94;
    }

    .info-box {
      max-width: 800px;
      margin: 20px auto;
      background: #ffffff;
      border: 1px solid #ddd;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      text-align: left;
      font-size: 16px;
      color: #333;
    }

    .form-button, .toggle-btn {
      background-color: #4a3f94;
      color: white;
      padding: 12px 20px;
      border: none;
      border-radius: 6px;
      font-size: 16px;
      cursor: pointer;
      transition: background-color 0.3s ease;
      margin-top: 10px;
    }

    .form-button:hover, .toggle-btn:hover {
      background-color: #3b327a;
    }

    .form-grid {
      display: flex;
      flex-wrap: wrap;
      gap: 20px;
      margin-top: 20px;
    }

    .form-group {
      flex: 1 1 45%;
      display: flex;
      flex-direction: column;
    }

    .form-group.full-width {
      flex: 1 1 100%;
    }

    input[type="text"],
    input[type="date"],
    input[type="file"],
    select,
    textarea {
      padding: 10px;
      border-radius: 5px;
      border: 1px solid #ccc;
      font-size: 14px;
    }

    input[type="submit"] {
      padding: 12px 24px;
      background-color: #4a3f94;
      color: white;
      border: none;
      border-radius: 6px;
      font-size: 16px;
      cursor: pointer;
    }

    input[type="submit"]:hover {
      background-color: #3b327a;
    }

    #admissionForm {
      display: none;
      padding: 20px;
      margin: 20px auto;
      max-width: 800px;
      background-color: #ffffff;
      border-radius: 8px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }

    #content.hidden {
      display: none;
    }

    .roommate-options {
      display: flex;
      gap: 15px;
      margin-top: 5px;
    }

    .roommate-option {
      display: flex;
      align-items: center;
    }

    .roommate-option input {
      margin-right: 5px;
    }

    .form-note {
      font-size: 13px;
      color: #666;
      margin-top: 5px;
    }

    .submission-date {
      font-size: 14px;
      color: #666;
      text-align: center;
      margin-top: 20px;
      padding-top: 10px;
      border-top: 1px solid #eee;
    }
    form {
      max-width: 400px;
      margin: auto;
      margin-top: 40px;
      background-color: #f9f9f9;
      padding: 20px;
      border-radius: 10px;
    }

    form input, form textarea {
      width: 100%;
      padding: 10px;
      margin: 8px 0;
      border: 1px solid #ccc;
      border-radius: 4px;
    }

    form button {
      width: 100%;
      background-color: #876dc7;
      color: white;
      padding: 10px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
    }

    form button:hover {
      background-color: #6d58af;
    }

    h2 {
      text-align: center;
    }
  </style>
  <script>
    function toggleForm() {
      var form = document.getElementById("admissionForm");
      var content = document.getElementById("content");
      if (form.style.display === "none") {
        form.style.display = "block";
        content.classList.add("hidden");
      } else {
        form.style.display = "none";
        content.classList.remove("hidden");
      }
    }

    document.addEventListener('DOMContentLoaded', function() {
      const today = new Date().toISOString().split('T')[0];
      document.getElementById('submission_date').value = today;

      const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
      const todayFormatted = new Date().toLocaleDateString('en-US', options);
      document.getElementById('current_date_display').textContent = todayFormatted;
    });
  </script>
</head>
<body>

<header>
  <div class="header-top">
    <div style="position: absolute; left: 20px;">
      <img src="./images/logo.jpeg" alt="Logo" />
    </div>
    <div class="center">
      <div style="font-size: 18px; font-weight: bold;">MAHATMA GANDHI MISSION's</div>
      <div style="font-size: 24px; font-weight: bold;">COLLEGE OF ENGINEERING, NANDED</div>
      <div style="font-size: 16px; font-weight: bold;">Hostel Room Allocation</div>
      <div>Near Airport Road, Nanded - 431605</div>
    </div>
  </div>
</header>

<div class="main-container">
  <div class="sidebar">
    <a href="welcome.php">Student Dashboard</a>
    <a href="notifiction.php">Notifications</a>
    <a href="complaints.php" class="active">Complaints & Queries</a>
    <a href="logout.php">Logout</a>
  </div>

  <?php
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $conn = new mysqli("localhost", "root", "", "hostel_system");
  if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
  }

  $name = $conn->real_escape_string($_POST['student_name']);
  $email = $conn->real_escape_string($_POST['student_email']);
  $complaint = $conn->real_escape_string($_POST['complaint']);

  $stmt = $conn->prepare("INSERT INTO complaints (student_name, student_email, complaint) VALUES (?, ?, ?)");
  $stmt->bind_param("sss", $name, $email, $complaint);
  $stmt->execute();

  $message = "<p style='text-align: center; color: green;'>Complaint submitted successfully!</p>";
}
?>

  <form method="POST">
  <h2>Submit Complaint</h2>
  <input type="text" name="student_name" placeholder="Your Name" required>
  <input type="email" name="student_email" placeholder="Your Email" required>
  <textarea name="complaint" placeholder="Write your complaint here..." rows="5" required></textarea>
  <button type="submit">Submit Complaint</button>
</form>

<?php echo $message; ?>

    
</body>
</html>