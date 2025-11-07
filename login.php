<?php
session_start();

// Configuration
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "hostel_system";

$errors = [];
$success_message = '';
$prefill_email = $_GET['email'] ?? '';
$prefill_pass = $_GET['password'] ?? '';

// Rate limiting (simple file-based approach)
function checkRateLimit($ip) {
    $file = 'login_attempts.txt';
    $max_attempts = 5;
    $time_window = 900; // 15 minutes
    
    if (!file_exists($file)) {
        file_put_contents($file, '');
    }
    
    $attempts = file_get_contents($file);
    $attempts_array = $attempts ? json_decode($attempts, true) : [];
    
    $current_time = time();
    $ip_attempts = $attempts_array[$ip] ?? [];
    
    // Clean old attempts
    $ip_attempts = array_filter($ip_attempts, function($timestamp) use ($current_time, $time_window) {
        return ($current_time - $timestamp) < $time_window;
    });
    
    if (count($ip_attempts) >= $max_attempts) {
        return false;
    }
    
    return true;
}

function recordFailedAttempt($ip) {
    $file = 'login_attempts.txt';
    $attempts = file_get_contents($file);
    $attempts_array = $attempts ? json_decode($attempts, true) : [];
    
    if (!isset($attempts_array[$ip])) {
        $attempts_array[$ip] = [];
    }
    
    $attempts_array[$ip][] = time();
    file_put_contents($file, json_encode($attempts_array));
}

// Server-side validation functions
function validateEmail($email) {
    $errors = [];
    
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    } elseif (!preg_match("/^(sd\d+|s\d+)_\w+@mgmcen\.ac\.in$/", $email)) {
        $errors[] = "Email must be in format: sd123_name@mgmcen.ac.in or s123_name@mgmcen.ac.in";
    }
    
    return $errors;
}

function validatePassword($password) {
    $errors = [];
    
    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    } elseif (strlen($password) > 50) {
        $errors[] = "Password must be less than 50 characters.";
    }
    
    return $errors;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $user_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    // Check rate limiting
    if (!checkRateLimit($user_ip)) {
        $errors[] = "Too many failed login attempts. Please try again in 15 minutes.";
    } else {
        // Validate input
        $email_errors = validateEmail($email);
        $password_errors = validatePassword($password);
        $errors = array_merge($email_errors, $password_errors);
        
        if (empty($errors)) {
            try {
                $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
                
                if ($conn->connect_error) {
                    throw new Exception("Database connection failed.");
                }
                
                $conn->set_charset("utf8");
                $login_successful = false;
                $bed_id = '';
                $hostel_type = '';
                
                // Try boys hostel first
                $stmt = $conn->prepare("SELECT bed_id, password FROM allocated_beds WHERE email = ? LIMIT 1");
                if ($stmt) {
                    $stmt->bind_param("s", $email);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($row = $result->fetch_assoc()) {
                        // For backward compatibility, check both hashed and plain text passwords
                        if (password_verify($password, $row['password']) || $password === $row['password']) {
                            $login_successful = true;
                            $bed_id = $row['bed_id'];
                            $hostel_type = 'boys';
                        }
                    }
                    $stmt->close();
                }
                
                // If not found in boys hostel, try girls hostel
                if (!$login_successful) {
                    $stmt = $conn->prepare("SELECT bed_id, password FROM allocated_beds_girls WHERE student_email = ? LIMIT 1");
                    if ($stmt) {
                        $stmt->bind_param("s", $email);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        if ($row = $result->fetch_assoc()) {
                            if (password_verify($password, $row['password']) || $password === $row['password']) {
                                $login_successful = true;
                                $bed_id = $row['bed_id'];
                                $hostel_type = 'girls';
                            }
                        }
                        $stmt->close();
                    }
                }
                
                if ($login_successful) {
                    $_SESSION['user_email'] = $email;
                    $_SESSION['bed_id'] = $bed_id;
                    $_SESSION['hostel_type'] = $hostel_type;
                    $_SESSION['login_time'] = time();
                    
                    // Clear any failed attempts for this IP
                    $file = 'login_attempts.txt';
                    if (file_exists($file)) {
                        $attempts = file_get_contents($file);
                        $attempts_array = $attempts ? json_decode($attempts, true) : [];
                        unset($attempts_array[$user_ip]);
                        file_put_contents($file, json_encode($attempts_array));
                    }
                    
                    header("Location: welcome.php");
                    exit;
                } else {
                    recordFailedAttempt($user_ip);
                    $errors[] = "Invalid email or password. Please check your credentials and try again.";
                }
                
                $conn->close();
                
            } catch (Exception $e) {
                error_log("Login error: " . $e->getMessage());
                $errors[] = "An error occurred during login. Please try again later.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Hostel Login</title>
  <style>
    * {
       box-sizing: border-box;
       font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
       transition: all 0.3s ease;
    }
    body {
      font-family: Arial, sans-serif;
      margin: 0;
      padding: 0;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      animation: gradientBG 15s ease infinite;
      background-size: 400% 400%;
    }
    @keyframes gradientBG {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }
    .header-top {
      background: rgba(135, 109, 199, 0.95);
      color: white;
      padding: 15px 20px;
      height: 100px;
      display: flex;
      align-items: center;
      position: relative;
      box-shadow: 0 4px 20px rgba(0,0,0,0.15);
      backdrop-filter: blur(10px);
      z-index: 10;
    }
    .header-top img {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      object-fit: cover;
      border: 3px solid white;
      background-color: white;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      transition: transform 0.3s ease;
    }
    .header-top img:hover {
      transform: scale(1.05) rotate(5deg);
    }
    .header-top div.center {
      position: absolute;
      left: 50%;
      transform: translateX(-50%);
      text-align: center;
      text-shadow: 1px 1px 3px rgba(0,0,0,0.2);
    }
    .form-container {
      max-width: 450px;
      margin: 80px auto;
      background: rgba(255, 255, 255, 0.95);
      padding: 40px;
      box-shadow: 0 20px 40px rgba(0,0,0,0.2);
      border-radius: 20px;
      transform: translateY(0);
      transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
      position: relative;
      overflow: hidden;
    }
    .form-container:hover {
      transform: translateY(-5px);
      box-shadow: 0 25px 50px rgba(0,0,0,0.25);
    }
    .form-container::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 5px;
      background: linear-gradient(90deg, #667eea, #764ba2, #10b981);
    }
    input {
      width: 100%;
      padding: 15px;
      margin: 15px 0;
      border: 2px solid #ddd;
      border-radius: 10px;
      font-size: 16px;
      background: #f8f9fa;
      transition: all 0.3s ease;
    }
    input:focus {
      outline: none;
      border-color: #876dc7;
      box-shadow: 0 0 0 3px rgba(135, 109, 199, 0.2);
      background: white;
      transform: translateY(-2px);
    }
    input:hover {
      border-color: #aaa;
    }
    button {
      width: 100%;
      padding: 16px;
      margin: 20px 0 10px;
      background: linear-gradient(45deg, #876dc7, #a855f7);
      color: white;
      border: none;
      border-radius: 10px;
      cursor: pointer;
      font-size: 18px;
      font-weight: 600;
      letter-spacing: 0.5px;
      box-shadow: 0 4px 15px rgba(135, 109, 199, 0.3);
      position: relative;
      overflow: hidden;
      transition: all 0.3s ease;
    }
    button:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 25px rgba(135, 109, 199, 0.4);
    }
    button:active {
      transform: translateY(1px);
      box-shadow: 0 2px 10px rgba(135, 109, 199, 0.3);
    }
    button::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
      transition: left 0.5s;
    }
    button:hover::before {
      left: 100%;
    }
    h2 {
      text-align: center;
      color: #333;
      font-size: 28px;
      margin-bottom: 30px;
      position: relative;
      padding-bottom: 15px;
    }
    h2::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 50%;
      transform: translateX(-50%);
      width: 60px;
      height: 3px;
      background: linear-gradient(90deg, #876dc7, #a855f7);
      border-radius: 3px;
    }
    @media (max-width: 600px) {
      .form-container {
        margin: 60px 20px;
        padding: 30px;
      }
      .header-top div.center {
        font-size: 90%;
      }
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
    form {
      animation: fadeIn 0.5s ease-out;
    }
    .navbar {
    display: flex;
    justify-content: center;
    gap: 20px;
    background-color: #5e4aa0;
    padding: 10px 0;
  }
  .navbar a {
    font-size: 16px;
    padding: 6px 12px;
    border-radius: 6px;
    transition: 0.3s;
  }
  .navbar a:hover {
    background-color: lightblue;
    color: #004080;
  }
  .navbar a.active {
    background-color: white;
    color: #876dc7;
    font-weight: bold;
    border: 1px solid #876dc7;
  }
  a {
    color: white;
    text-decoration: none;
    font-weight: bold;
  }
  a:hover {
    text-decoration: underline;
  }
  
  /* Additional styles for validation */
  .error-message {
    background-color: #ffebee;
    border: 1px solid #f44336;
    color: #c62828;
    padding: 10px;
    border-radius: 5px;
    margin-bottom: 15px;
    font-size: 14px;
  }
  .error-text {
    color: #f44336;
    font-size: 12px;
    margin-top: 5px;
    display: none;
  }
  .error-text.show {
    display: block;
  }
  input.error {
    border-color: #f44336;
    background-color: #ffebee;
  }
  input.success {
    border-color: #4caf50;
    background-color: #f1f8e9;
  }
  button:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
  }
  </style>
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
  <div class="navbar">
      <a href="./index.html">Home</a>
      <a href="#about">About Us</a>
      <a href="./contact.html">Contact Us</a>
      <a href="./login.php" class="active">Login</a>
    </div>
</header>

<div class="form-container">
  <h2>Hostel Login</h2>
  
  <?php if (!empty($errors)): ?>
    <div class="error-message">
      <?php foreach ($errors as $error): ?>
        <div><?= htmlspecialchars($error) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <form id="loginForm" method="POST" novalidate>
    <input type="email" 
           id="email" 
           name="email" 
           required 
           placeholder="Email"
           pattern="^(sd\d+|s\d+)_\w+@mgmcen\.ac\.in$"
           title="Use sd<number>_...@mgmcen.ac.in or s<number>_...@mgmcen.ac.in"
           value="<?= htmlspecialchars($prefill_email) ?>">
    <div class="error-text" id="emailError"></div>
    
    <input type="password" 
           id="password" 
           name="password" 
           required 
           placeholder="Password" 
           value="<?= htmlspecialchars($prefill_pass) ?>">
    <div class="error-text" id="passwordError"></div>
    
    <button type="submit" id="loginBtn">
      <span id="btnText">Login</span>
    </button>
    
    <div style="text-align: center; margin-top: 10px;">
      <a href="forgot_password.php" style="color: #876dc7; text-decoration: none; font-weight: 600;">Forgot Password?</a>
    </div>
  </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('loginForm');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const loginBtn = document.getElementById('loginBtn');
    const btnText = document.getElementById('btnText');

    // Email validation regex
    const emailRegex = /^(sd\d+|s\d+)_\w+@mgmcen\.ac\.in$/;

    // Real-time validation
    emailInput.addEventListener('input', validateEmail);
    emailInput.addEventListener('blur', validateEmail);
    passwordInput.addEventListener('input', validatePassword);
    passwordInput.addEventListener('blur', validatePassword);

    // Form submission
    form.addEventListener('submit', function(e) {
        const isEmailValid = validateEmail();
        const isPasswordValid = validatePassword();

        if (!isEmailValid || !isPasswordValid) {
            e.preventDefault();
            return false;
        }

        // Show loading state
        loginBtn.disabled = true;
        btnText.textContent = 'Logging in...';
    });

    function validateEmail() {
        const email = emailInput.value.trim();
        const errorElement = document.getElementById('emailError');

        // Clear previous states
        emailInput.classList.remove('error', 'success');
        errorElement.classList.remove('show');

        if (!email) {
            showError(emailInput, errorElement, 'Email is required');
            return false;
        }

        if (!isValidEmail(email)) {
            showError(emailInput, errorElement, 'Please enter a valid email address');
            return false;
        }

        if (!emailRegex.test(email)) {
            showError(emailInput, errorElement, 'Email must be in format: sd123_name@mgmcen.ac.in or s123_name@mgmcen.ac.in');
            return false;
        }

        showSuccess(emailInput);
        return true;
    }

    function validatePassword() {
        const password = passwordInput.value;
        const errorElement = document.getElementById('passwordError');

        // Clear previous states
        passwordInput.classList.remove('error', 'success');
        errorElement.classList.remove('show');

        if (!password) {
            showError(passwordInput, errorElement, 'Password is required');
            return false;
        }

        if (password.length < 6) {
            showError(passwordInput, errorElement, 'Password must be at least 6 characters long');
            return false;
        }

        if (password.length > 50) {
            showError(passwordInput, errorElement, 'Password must be less than 50 characters');
            return false;
        }

        showSuccess(passwordInput);
        return true;
    }

    function showError(input, errorElement, message) {
        input.classList.add('error');
        errorElement.textContent = message;
        errorElement.classList.add('show');
    }

    function showSuccess(input) {
        input.classList.add('success');
    }

    function isValidEmail(email) {
        const basicEmailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return basicEmailRegex.test(email);
    }

    // Auto-hide server errors after 5 seconds
    const errorMessage = document.querySelector('.error-message');
    if (errorMessage) {
        setTimeout(function() {
            errorMessage.style.opacity = '0';
            setTimeout(function() {
                errorMessage.remove();
            }, 300);
        }, 5000);
    }
});
</script>

</body>
</html>
