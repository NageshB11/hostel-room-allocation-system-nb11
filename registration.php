<?php
session_start();

// Configuration
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "hostel_system";

$bed_id = $_GET['bed_id'] ?? '';
$errors = [];
$success_message = '';

// Validation functions
function detectHostelType($bed_id) {
    return str_starts_with($bed_id, 'GH-') ? 'girls' : 'boys';
}

function validateEmail($email) {
    $errors = [];
    
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    } elseif (!preg_match("/^(sd\d+|s\d+)_\w+@mgmcen\.ac\.in$/", $email)) {
        $errors[] = "Email must be in college format: sd123_name@mgmcen.ac.in or s123_name@mgmcen.ac.in";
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

function validateBedId($bed_id) {
    $errors = [];
    
    if (empty($bed_id)) {
        $errors[] = "Bed ID is required.";
    } elseif (!preg_match("/^(GH-|BH-)?[A-Z0-9\-]+$/", $bed_id)) {
        $errors[] = "Invalid bed ID format.";
    }
    
    return $errors;
}

function checkBedAvailability($bed_id, $hostel_type) {
    global $db_host, $db_user, $db_pass, $db_name;
    
    try {
        $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
        
        if ($conn->connect_error) {
            throw new Exception("Database connection failed.");
        }
        
        $conn->set_charset("utf8");
        
        if ($hostel_type === 'girls') {
            $stmt = $conn->prepare("SELECT id FROM allocated_beds_girls WHERE bed_id = ? LIMIT 1");
        } else {
            $stmt = $conn->prepare("SELECT id FROM allocated_beds WHERE bed_id = ? LIMIT 1");
        }
        
        if (!$stmt) {
            throw new Exception("Database query preparation failed.");
        }
        
        $stmt->bind_param("s", $bed_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $is_available = $result->num_rows === 0;
        
        $stmt->close();
        $conn->close();
        
        return $is_available;
        
    } catch (Exception $e) {
        error_log("Bed availability check error: " . $e->getMessage());
        return false;
    }
}

function checkEmailExists($email, $hostel_type) {
    global $db_host, $db_user, $db_pass, $db_name;
    
    try {
        $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
        
        if ($conn->connect_error) {
            throw new Exception("Database connection failed.");
        }
        
        $conn->set_charset("utf8");
        
        // Check in both tables to prevent duplicate registrations
        $stmt1 = $conn->prepare("SELECT id FROM allocated_beds WHERE email = ? LIMIT 1");
        $stmt1->bind_param("s", $email);
        $stmt1->execute();
        $result1 = $stmt1->get_result();
        
        $stmt2 = $conn->prepare("SELECT id FROM allocated_beds_girls WHERE student_email = ? LIMIT 1");
        $stmt2->bind_param("s", $email);
        $stmt2->execute();
        $result2 = $stmt2->get_result();
        
        $exists = ($result1->num_rows > 0) || ($result2->num_rows > 0);
        
        $stmt1->close();
        $stmt2->close();
        $conn->close();
        
        return $exists;
        
    } catch (Exception $e) {
        error_log("Email check error: " . $e->getMessage());
        return true; // Assume exists to be safe
    }
}

function registerStudent($bed_id, $email, $password, $hostel_type) {
    global $db_host, $db_user, $db_pass, $db_name;
    
    try {
        $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
        
        if ($conn->connect_error) {
            throw new Exception("Database connection failed.");
        }
        
        $conn->set_charset("utf8");
        
        // Hash password for security
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        if ($hostel_type === 'girls') {
            $name_part = explode('_', explode('@', $email)[0]);
            $student_name = isset($name_part[1]) ? ucfirst($name_part[1]) : 'Student';
            
            $stmt = $conn->prepare("INSERT INTO allocated_beds_girls (bed_id, student_name, student_email, password) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $bed_id, $student_name, $email, $hashed_password);
        } else {
            $stmt = $conn->prepare("INSERT INTO allocated_beds (bed_id, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $bed_id, $email, $hashed_password);
        }
        
        if (!$stmt) {
            throw new Exception("Database query preparation failed.");
        }
        
        $success = $stmt->execute();
        
        if ($success) {
            // Log successful registration
            $debug_msg = "REGISTRATION SUCCESS - " . date('Y-m-d H:i:s') . "\n";
            $debug_msg .= "Bed: $bed_id | Email: $email | Hostel: $hostel_type | Table: " . ($hostel_type === 'girls' ? 'allocated_beds_girls' : 'allocated_beds') . "\n\n";
            file_put_contents('registration_debug.txt', $debug_msg, FILE_APPEND);
        }
        
        $stmt->close();
        $conn->close();
        
        return $success;
        
    } catch (Exception $e) {
        error_log("Registration error: " . $e->getMessage());
        return false;
    }
}

$hostel_type = detectHostelType($bed_id);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $bed = trim($_POST['bed_id'] ?? '');
    $hostel_type = detectHostelType($bed);
    
    // Validate all inputs
    $email_errors = validateEmail($email);
    $password_errors = validatePassword($password);
    $bed_errors = validateBedId($bed);
    
    $errors = array_merge($email_errors, $password_errors, $bed_errors);
    
    if (empty($errors)) {
        // Check if email already exists
        if (checkEmailExists($email, $hostel_type)) {
            $errors[] = "This email is already registered. Please use a different email or login with existing credentials.";
        }
        
        // Check bed availability
        if (!checkBedAvailability($bed, $hostel_type)) {
            $errors[] = "This bed is no longer available. Please select a different bed.";
        }
        
        // If no errors, proceed with registration
        if (empty($errors)) {
            if (registerStudent($bed, $email, $password, $hostel_type)) {
                $_SESSION['registration_success'] = "Registration successful! You can now login with your credentials.";
                $_SESSION['registered_email'] = $email;
                $_SESSION['registered_bed'] = $bed;
                $_SESSION['hostel_type'] = $hostel_type;
                
                header("Location: login.php");
                exit;
            } else {
                $errors[] = "Registration failed due to a system error. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Hostel Bed Registration - <?= ucfirst($hostel_type) ?> Hostel</title>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      margin: 0;
      padding: 0;
      min-height: 100vh;
    }
    .header-top {
      background: rgba(135, 109, 199, 0.95);
      color: white;
      padding: 15px 20px;
      height: 100px;
      display: flex;
      align-items: center;
      position: relative;
      backdrop-filter: blur(10px);
      box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    }
    .header-top img {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      object-fit: cover;
      border: 3px solid white;
      background-color: white;
    }
    .header-top div.center {
      position: absolute;
      left: 50%;
      transform: translateX(-50%);
      text-align: center;
    }
    .form-container {
      max-width: 450px;
      margin: 40px auto;
      padding: 40px;
      background: rgba(255, 255, 255, 0.95);
      border-radius: 20px;
      box-shadow: 0 20px 40px rgba(0,0,0,0.1);
      backdrop-filter: blur(10px);
      position: relative;
      overflow: hidden;
    }
    .form-container::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 5px;
      background: <?= $hostel_type === 'girls' ? 'linear-gradient(90deg, #e91e63, #ad1457)' : 'linear-gradient(90deg, #3b82f6, #1d4ed8)' ?>;
    }
    .hostel-indicator {
      text-align: center;
      margin-bottom: 20px;
      padding: 15px;
      border-radius: 10px;
      background: <?= $hostel_type === 'girls' ? 'linear-gradient(135deg, #fce4ec, #f8bbd9)' : 'linear-gradient(135deg, #e6f1ff, #c7d9f1)' ?>;
      color: <?= $hostel_type === 'girls' ? '#ad1457' : '#1d4ed8' ?>;
      font-weight: bold;
      font-size: 16px;
    }
    h2 {
      text-align: center;
      color: #333;
      margin-bottom: 30px;
      font-size: 24px;
      font-weight: 700;
    }
    .bed-info {
      background: linear-gradient(135deg, #e3f2fd, #bbdefb);
      padding: 15px;
      border-radius: 10px;
      margin-bottom: 25px;
      text-align: center;
      border-left: 4px solid #2196f3;
    }
    .bed-info strong {
      color: #1976d2;
      font-size: 18px;
    }
    form {
      display: flex;
      flex-direction: column;
    }
    label {
      margin: 15px 0 8px;
      font-weight: 600;
      color: #333;
      font-size: 14px;
    }
    input {
      padding: 15px;
      border: 2px solid #ddd;
      border-radius: 8px;
      font-size: 16px;
      transition: all 0.3s ease;
      background: #f8f9fa;
    }
    input:focus {
      outline: none;
      border-color: <?= $hostel_type === 'girls' ? '#e91e63' : '#3b82f6' ?>;
      background: white;
      box-shadow: 0 0 0 3px <?= $hostel_type === 'girls' ? 'rgba(233, 30, 99, 0.1)' : 'rgba(59, 130, 246, 0.1)' ?>;
    }
    button {
      margin-top: 25px;
      padding: 18px;
      background: <?= $hostel_type === 'girls' ? 'linear-gradient(45deg, #e91e63, #ad1457)' : 'linear-gradient(45deg, #3b82f6, #1d4ed8)' ?>;
      color: white;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-size: 16px;
      font-weight: 600;
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
    }
    button:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 25px <?= $hostel_type === 'girls' ? 'rgba(233, 30, 99, 0.4)' : 'rgba(59, 130, 246, 0.4)' ?>;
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
    .back-link {
      text-align: center;
      margin-top: 20px;
    }
    .back-link a {
      color: <?= $hostel_type === 'girls' ? '#e91e63' : '#3b82f6' ?>;
      text-decoration: none;
      font-weight: 500;
      padding: 8px 15px;
      border-radius: 6px;
      transition: all 0.3s ease;
    }
    .back-link a:hover {
      background: <?= $hostel_type === 'girls' ? 'rgba(233, 30, 99, 0.1)' : 'rgba(59, 130, 246, 0.1)' ?>;
    }
    
    /* Validation styles */
    .error-container {
      background-color: #ffebee;
      border: 1px solid #f44336;
      border-radius: 8px;
      padding: 15px;
      margin-bottom: 20px;
      animation: slideDown 0.3s ease-out;
    }
    .error-container ul {
      margin: 0;
      padding-left: 20px;
    }
    .error-container li {
      color: #c62828;
      margin-bottom: 5px;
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
    @keyframes slideDown {
      from {
        opacity: 0;
        transform: translateY(-10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }
    .loading {
      position: relative;
    }
    .loading::after {
      content: '';
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
      width: 16px;
      height: 16px;
      border: 2px solid #ffffff;
      border-radius: 50%;
      border-top-color: transparent;
      animation: spin 1s linear infinite;
    }
    @keyframes spin {
      0% { transform: translateY(-50%) rotate(0deg); }
      100% { transform: translateY(-50%) rotate(360deg); }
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
  </header>

  <div class="form-container">
    <div class="hostel-indicator">
      <?= $hostel_type === 'girls' ? 'Girls Hostel Registration' : 'Boys Hostel Registration' ?>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="error-container">
        <ul>
          <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="bed-info">
      <strong>Selected Bed: <?= htmlspecialchars($bed_id) ?></strong><br>
      <small>Hostel Type: <?= ucfirst($hostel_type) ?></small>
    </div>

    <form id="registrationForm" method="POST" novalidate>
      <input type="hidden" name="bed_id" value="<?= htmlspecialchars($bed_id) ?>">
      
      <label for="email">College Email:</label>
      <input type="email" 
             id="email" 
             name="email" 
             required
             pattern="^(sd\d+|s\d+)_\w+@mgmcen\.ac\.in$"
             title="Use College Email format: sd23_lastname_firstname@mgmcen.ac.in"
             placeholder="sd23_lastname_firstname@mgmcen.ac.in">
      <div class="error-text" id="emailError"></div>

      <label for="password">Password:</label>
      <input type="password" 
             id="password" 
             name="password" 
             required
             placeholder="Create a password for your account (min 6 characters)">
      <div class="error-text" id="passwordError"></div>

      <button type="submit" id="registerBtn">
        <span id="btnText">Register for <?= ucfirst($hostel_type) ?> Hostel</span>
      </button>
    </form>

    <div class="back-link">
      <a href="x.php">← Back to Bed Selection</a>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('registrationForm');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const registerBtn = document.getElementById('registerBtn');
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
            registerBtn.disabled = true;
            registerBtn.classList.add('loading');
            btnText.textContent = 'Registering...';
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
                showError(emailInput, errorElement, 'Email must be in college format: sd123_name@mgmcen.ac.in');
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

        // Auto-hide server errors after 7 seconds
        const errorContainer = document.querySelector('.error-container');
        if (errorContainer) {
            setTimeout(function() {
                errorContainer.style.opacity = '0';
                setTimeout(function() {
                    errorContainer.remove();
                }, 300);
            }, 7000);
        }
    });
  </script>
</body>
</html>
