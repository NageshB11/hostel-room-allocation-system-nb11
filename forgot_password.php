<?php
$step = 1;
$message = '';
$show_reset_form = false;

$conn = new mysqli("localhost", "root", "", "hostel_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $new_password = $_POST['new_password'] ?? '';

    if (!preg_match("/^(sd\d+|s\d+)_\w+@mgmcen\.ac\.in$/", $email)) {
        $message = "<span style='color:red;'>Invalid email format.</span>";
    } else {
        if (isset($_POST['check_email'])) {
            $stmt = $conn->prepare("SELECT email FROM allocated_beds WHERE email=? UNION SELECT student_email FROM allocated_beds_girls WHERE student_email=?");
            $stmt->bind_param("ss", $email, $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $step = 2; //
                $show_reset_form = true;
            } else {
                $message = "<span style='color:red;'>Email not found in records.</span>";
            }
        }
        if (isset($_POST['reset_password'])) {

            $updated = false;

            $stmt = $conn->prepare("UPDATE allocated_beds SET password=? WHERE email=?");
            $stmt->bind_param("ss", $new_password, $email);
            $stmt->execute();
            if ($stmt->affected_rows > 0) $updated = true;

            $stmt = $conn->prepare("UPDATE allocated_beds_girls SET password=? WHERE student_email=?");
            $stmt->bind_param("ss", $new_password, $email);
            $stmt->execute();
            if ($stmt->affected_rows > 0) $updated = true;

            if ($updated) {
                $message = "<span style='color:green;'>Password successfully updated. <a href='login.php'>Login now</a></span>";
            } else {
                $message = "<span style='color:red;'>Something went wrong. Please try again.</span>";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Forgot Password</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f4f4f4;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }
    .box {
      background: white;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 0 15px rgba(0,0,0,0.1);
      width: 90%;
      max-width: 400px;
    }
    h2 {
      text-align: center;
      margin-bottom: 20px;
    }
    input {
      width: 100%;
      padding: 12px;
      margin: 10px 0;
      border-radius: 8px;
      border: 1px solid #ccc;
    }
    button {
      width: 100%;
      padding: 12px;
      background: #876dc7;
      color: white;
      font-weight: bold;
      border: none;
      border-radius: 8px;
      cursor: pointer;
    }
    button:hover {
      background: #6b55b9;
    }
    .msg {
      text-align: center;
      margin-top: 10px;
    }
    
  </style>
</head>
<body>

<div class="box">
  <h2>Reset Your Password</h2>

  <?php if (!$show_reset_form): ?>
    <form method="POST">
      <input type="email" name="email" required placeholder="Enter your registered email">
      <button type="submit" name="check_email">Verify Email</button>
    </form>
  <?php else: ?>
    <form method="POST">
      <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
      <input type="password" name="new_password" required placeholder="Enter new password">
      <button type="submit" name="reset_password">Reset Password</button>
    </form>
  <?php endif; ?>

  <div class="msg"><?= $message ?></div>
</div>

</body>
</html>
