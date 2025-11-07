<?php
session_start();

if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: enter.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $valid_email = 'admin@example.com';
    $valid_password = 'admin123'; 

    if ($email === $valid_email && $password === $valid_password) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_email'] = $email;
        header("Location: enter.php");
        exit();
    } else {
        $error = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Login</title>
  <link rel="stylesheet" href="../styles.css" />
  <style>
    form {
      margin-top: 150px;
      text-align: center;
    }
    input {
      padding: 8px;
      width: 250px;
      font-size: 16px;
    }
    button {
      padding: 10px 20px;
      background-color: #876dc7;
      border: none;
      color: white;
      font-size: 18px;
      cursor: pointer;
      border-radius: 5px;
    }
    button:hover {
      background-color: #6a53a1;
    }
  </style>
</head>
<body>
  <header>
    <div class="header-top" style="background-color: #876dc7; color: white; padding: 10px 20px; position: relative; height: 100px; display: flex; align-items: center;">
      <div style="position: absolute; left: 20px; display: flex; align-items: center;">
        <img src="../images/logo.jpeg" alt="Logo" class="college-logo" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 2px solid white; background-color: white;" />
      </div>
      <div style="position: absolute; left: 50%; transform: translateX(-50%); text-align: center;">
        <div style="font-size: 20px; font-weight: bold;">MAHATMA GANDHI MISSION's</div>
        <div style="font-size: 26px; font-weight: bold;">COLLEGE OF ENGINEERING, NANDED</div>
        <div class="top-bar">
          <div>Near Airport Road, Nanded - 431605</div>
        </div>
      </div>
    </div>
  </header>

  <form action="admin_login.php" method="POST">
    <h2>Admin Login</h2>

    <?php if (isset($error)): ?>
      <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <input type="email" name="email" placeholder="Admin Email" required />
    <br /><br />
    <input type="password" name="password" placeholder="Password" required />
    <br /><br />
    <button type="submit">Login</button>
  </form>
</body>
</html>
