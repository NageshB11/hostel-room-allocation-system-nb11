<?php
session_start();

if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "hostel_system");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_email = $_SESSION['user_email'];
$stmt = $conn->prepare("SELECT id, status FROM hostel_admissions WHERE email = ? LIMIT 1");
$stmt->bind_param("s", $user_email);
$stmt->execute();
$result = $stmt->get_result();

$approved = false;
$application_exists = false;
$application_status = '';

if ($row = $result->fetch_assoc()) {
    $application_exists = true;
    $application_status = $row['status'];
    $approved = ($application_status === 'approved');
}

$stmt->close();

function getPaymentStatus($email) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("SELECT installment, status, submitted_at FROM payments WHERE email = ? ORDER BY submitted_at DESC");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $payments = [];
        while ($row = $result->fetch_assoc()) {
            $payments[] = $row;
        }
        
        $hasFirstPaid = false;
        $hasFirstVerified = false;
        $hasSecondPaid = false;
        $canPaySecond = false;
        
        foreach ($payments as $payment) {
            if ($payment['installment'] === 'first') {
                $hasFirstPaid = true;
                if ($payment['status'] === 'verified') {
                    $hasFirstVerified = true;
                    $firstVerifiedDate = $payment['submitted_at'];
                    
                    // Check if 5 months have passed
                    $verifiedDate = new DateTime($firstVerifiedDate);
                    $currentDate = new DateTime();
                    $monthsDiff = $verifiedDate->diff($currentDate)->m + ($verifiedDate->diff($currentDate)->y * 12);
                    $canPaySecond = $monthsDiff >= 5;
                }
            } elseif ($payment['installment'] === 'second') {
                $hasSecondPaid = true;
            }
        }
        
        return [
            'hasFirstPaid' => $hasFirstPaid,
            'hasFirstVerified' => $hasFirstVerified,
            'hasSecondPaid' => $hasSecondPaid,
            'canPaySecond' => $canPaySecond,
            'payments' => $payments
        ];
        
    } catch (Exception $e) {
        error_log("Payment status check error: " . $e->getMessage());
        return [
            'hasFirstPaid' => false,
            'hasFirstVerified' => false,
            'hasSecondPaid' => false,
            'canPaySecond' => false,
            'payments' => []
        ];
    }
}

$paymentStatus = getPaymentStatus($user_email);

$conn->close();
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
      transition: all 0.3s ease;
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
        
    /* Validation styles */
    .error-text {
      color: #f44336;
      font-size: 12px;
      margin-top: 5px;
      display: none;
    }
    .error-text.show {
      display: block;
    }
    input.error, select.error, textarea.error {
      border-color: #f44336;
      background-color: #ffebee;
      animation: shake 0.5s ease-in-out;
    }
    input.success, select.success, textarea.success {
      border-color: #4caf50;
      background-color: #f1f8e9;
    }
    @keyframes shake {
      0%, 100% { transform: translateX(0); }
      25% { transform: translateX(-5px); }
      75% { transform: translateX(5px); }
    }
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
    .success-container {
      background-color: #f1f8e9;
      border: 1px solid #4caf50;
      border-radius: 8px;
      padding: 15px;
      margin-bottom: 20px;
      color: #2e7d32;
      animation: slideDown 0.3s ease-out;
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
    input[type="submit"]:disabled {
      opacity: 0.6;
      cursor: not-allowed;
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
    .status-pending {
      background-color: #fff3cd;
      border: 1px solid #ffeaa7;
      color: #856404;
    }
    .status-approved {
      background-color: #d4edda;
      border: 1px solid #c3e6cb;
      color: #155724;
    }
    .status-rejected {
      background-color: #f8d7da;
      border: 1px solid #f5c6cb;
      color: #721c24;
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
      const submissionDateField = document.getElementById('submission_date');
      if (submissionDateField) {
        submissionDateField.value = today;
      }
      
      const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
      const todayFormatted = new Date().toLocaleDateString('en-US', options);
      const dateDisplay = document.getElementById('current_date_display');
      if (dateDisplay) {
        dateDisplay.textContent = todayFormatted;
      }

      // Initialize validation
      initializeValidation();
    });

    function initializeValidation() {
      const form = document.getElementById('admissionForm').querySelector('form');
      if (!form) return;
      
      const submitBtn = form.querySelector('input[type="submit"]');

      // Add event listeners for real-time validation
      const inputs = form.querySelectorAll('input, select, textarea');
      inputs.forEach(input => {
        if (input.type !== 'submit' && input.type !== 'hidden') {
          input.addEventListener('input', () => validateField(input));
          input.addEventListener('blur', () => validateField(input));
        }
      });

      // Form submission validation
      form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        let isValid = true;
        inputs.forEach(input => {
          if (input.type !== 'submit' && input.type !== 'hidden') {
            if (!validateField(input)) {
              isValid = false;
            }
          }
        });

        if (isValid) {
          // Show loading state
          submitBtn.disabled = true;
          submitBtn.classList.add('loading');
          submitBtn.value = 'Submitting...';
          
          // Submit form
          form.submit();
        } else {
          // Scroll to first error
          const firstError = form.querySelector('.error');
          if (firstError) {
            firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }
        }
      });
    }

    function validateField(field) {
      const fieldName = field.name;
      const value = field.value.trim();
      let isValid = true;
      let errorMessage = '';

      // Clear previous validation state
      field.classList.remove('error', 'success');
      const errorElement = field.parentElement.querySelector('.error-text');
      if (errorElement) {
        errorElement.classList.remove('show');
      }

      // Required field validation
      if (field.hasAttribute('required') && !value) {
        errorMessage = 'This field is required';
        isValid = false;
      }
      // Specific field validations
      else if (fieldName === 'full_name' && value) {
        // Stricter validation: letters and spaces only
        if (!/^[a-zA-Z\s]{2,100}$/.test(value)) {
          errorMessage = 'Name should contain only letters and spaces (2-100 characters)';
          isValid = false;
        } else if (value.length < 2) {
          errorMessage = 'Name should be at least 2 characters long';
          isValid = false;
        } else if (!/[a-zA-Z]/.test(value)) {
          errorMessage = 'Name should contain at least one letter';
          isValid = false;
        } else if (!/[aeiouAEIOU]/.test(value)) {
          errorMessage = 'Name should contain at least one vowel';
          isValid = false;
        }
      }
      else if (fieldName === 'address' && value) {
        // Allow letters, numbers, spaces, commas, dots, hyphens, and common address characters
        if (!/^[a-zA-Z0-9\s,.\-#/()]{10,300}$/.test(value)) {
          errorMessage = 'Address should contain valid characters and be 10-300 characters long';
          isValid = false;
        } else if (value.length < 10) {
          errorMessage = 'Please provide a complete address (minimum 10 characters)';
          isValid = false;
        } else if (!/[a-zA-Z]/.test(value)) {
          errorMessage = 'Address should contain letters';
          isValid = false;
        }
      }
      else if (fieldName === 'mobile' && value) {
        // Indian mobile number validation: starts with 6,7,8,9 and has 10 digits
        if (!/^[6-9]\d{9}$/.test(value)) {
          errorMessage = 'Enter a valid Indian mobile number (10 digits starting with 6, 7, 8, or 9)';
          isValid = false;
        }
      }
      else if (fieldName === 'pmobile' && value) {
        // Parent mobile number validation: same as mobile
        if (!/^[6-9]\d{9}$/.test(value)) {
          errorMessage = 'Enter a valid Indian mobile number (10 digits starting with 6, 7, 8, or 9)';
          isValid = false;
        }
      }
      else if (fieldName === 'dob' && value) {
        const dob = new Date(value);
        const today = new Date();
        const age = today.getFullYear() - dob.getFullYear();
        const monthDiff = today.getMonth() - dob.getMonth();
        
        // More accurate age calculation
        let actualAge = age;
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
          actualAge--;
        }
        
        if (actualAge < 16 || actualAge > 35) {
          errorMessage = 'Age should be between 16 and 35 years';
          isValid = false;
        }
      }
      else if (fieldName === 'caste' && value) {
        if (!/^[a-zA-Z\s]{2,50}$/.test(value)) {
          errorMessage = 'Enter a valid caste (letters and spaces only, 2-50 characters)';
          isValid = false;
        }
      }
      else if (fieldName === 'parents_occupation' && value) {
        // Allow letters, spaces, and common occupation characters
        if (!/^[a-zA-Z\s&.,\-()]{2,100}$/.test(value)) {
          errorMessage = 'Enter a valid occupation (2-100 characters)';
          isValid = false;
        }
      }
      else if (fieldName === 'photo' && field.files.length > 0) {
        const file = field.files[0];
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        const maxSize = 2 * 1024 * 1024; // 2MB

        if (!allowedTypes.includes(file.type)) {
          errorMessage = 'Please upload a valid image file (JPG, PNG only)';
          isValid = false;
        } else if (file.size > maxSize) {
          errorMessage = 'File size should be less than 2MB';
          isValid = false;
        }
      }

      // Show validation result
      if (!isValid) {
        showFieldError(field, errorMessage);
      } else if (value || field.files.length > 0) {
        showFieldSuccess(field);
      }

      return isValid;
    }

    function showFieldError(field, message) {
      field.classList.add('error');
      let errorElement = field.parentElement.querySelector('.error-text');
      if (!errorElement) {
        errorElement = document.createElement('div');
        errorElement.className = 'error-text';
        field.parentElement.appendChild(errorElement);
      }
      errorElement.textContent = message;
      errorElement.classList.add('show');
    }

    function showFieldSuccess(field) {
      field.classList.add('success');
    }

    // Auto-hide messages
    function autoHideMessage(element, delay = 7000) {
      setTimeout(() => {
        if (element) {
          element.style.opacity = '0';
          setTimeout(() => {
            element.remove();
          }, 300);
        }
      }, delay);
    }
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
    <a href="#" class="active">Student Dashboard</a>
    <a href="notifiction.php">Notifications</a>
    <a href="complaints.php">Complaints & Queries</a>
    <?php if ($application_exists && ($approved || !$paymentStatus['hasSecondPaid'])): ?>
      <a href="pay.php" style="background-color: #10b981; color: white;">💳 Fee Payment</a>
    <?php endif; ?>
    <a href="logout.php">Logout</a>
  </div>
  
  <div class="content-area">
    <div id="content" class="welcome-container">
      <h2>Welcome, <?php echo htmlspecialchars($_SESSION['user_email']); ?>!</h2>
      
      <?php if ($application_exists): ?>
        <?php if ($approved): ?>
          <div class="info-box status-approved">
            <p><strong>✅ Application Approved!</strong></p>
            <p>Your Hostel Admission Form has been approved! Please upload your fee receipt to confirm your hostel accommodation.</p>
            <button class="toggle-btn" onclick="toggleForm()">Upload Fee Receipt</button>
          </div>
        <?php elseif ($application_status === 'pending'): ?>
          <div class="info-box status-pending">
            <p><strong>⏳ Application Under Review</strong></p>
            <p>Your hostel admission form has been submitted and is currently under review. You will be notified once the review is complete.</p>
          </div>
        <?php elseif ($application_status === 'rejected'): ?>
          <div class="info-box status-rejected">
            <p><strong>❌ Application Rejected</strong></p>
            <p>Unfortunately, your hostel admission form has been rejected. Please contact the hostel office for more information.</p>
          </div>
        <?php endif; ?>
      <?php else: ?>
        <div class="info-box">
          <p>We're glad to have you on board!</p>
          <p>As a student of MGM's College of Engineering, you can now proceed to apply for hostel accommodation online.</p>
          <p>Please click the button below to fill out the <strong>Hostel Admission Form</strong>.</p>
          <button class="toggle-btn" onclick="toggleForm()">Fill Hostel Admission Form</button>
        </div>
      <?php endif; ?>

      <?php if ($application_exists && $approved && !$paymentStatus['hasSecondPaid']): ?>
        <div class="info-box" style="background: #fef3c7; border: 1px solid #f59e0b;">
          <h3 style="color: #d97706;">💳 Payment Required</h3>
          <p>Your hostel admission has been approved! Please complete your fee payment to secure your accommodation.</p>
          
          <?php if (!$paymentStatus['hasFirstPaid']): ?>
            <p><strong>Next Step:</strong> Pay the first installment of ₹17,500</p>
          <?php elseif ($paymentStatus['hasFirstPaid'] && !$paymentStatus['hasFirstVerified']): ?>
            <p><strong>Status:</strong> First installment submitted, awaiting verification</p>
          <?php elseif ($paymentStatus['hasFirstVerified'] && !$paymentStatus['canPaySecond']): ?>
            <p><strong>Status:</strong> First installment verified. Second installment available in 5 months.</p>
          <?php elseif ($paymentStatus['canPaySecond'] && !$paymentStatus['hasSecondPaid']): ?>
            <p><strong>Next Step:</strong> Pay the second installment of ₹17,500</p>
          <?php endif; ?>
          
          <button class="form-button" onclick="window.location.href='payment.php'" style="background-color: #10b981; margin-top: 15px;">
            Go to Payment Page
          </button>
        </div>
      <?php endif; ?>

      <?php if (!empty($paymentStatus['payments'])): ?>
        <div class="info-box" style="background: #f0f9ff; border: 1px solid #0ea5e9;">
          <h3 style="color: #0369a1;">Payment History</h3>
          <?php foreach ($paymentStatus['payments'] as $payment): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #e0f2fe;">
              <div>
                <strong><?= ucfirst($payment['installment']) ?> Installment</strong><br>
                <small style="color: #64748b;"><?= date('M d, Y', strtotime($payment['submitted_at'])) ?></small>
              </div>
              <div style="padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; <?= $payment['status'] === 'verified' ? 'background: #dcfce7; color: #166534;' : 'background: #fef3c7; color: #d97706;' ?>">
                <?= ucfirst($payment['status']) ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div id="admissionForm" style="display: none;">
      <h3 style="margin-top: 30px; text-align: center;">Hostel Admission Form</h3>
      
      <form action="submit_admission.php" method="POST" enctype="multipart/form-data" class="form-grid" novalidate>
        <div class="form-group">
          <label>Full Name: <span style="color: red;">*</span></label>
          <input type="text" name="full_name" required maxlength="100" placeholder="Enter your full name">
          <div class="form-note">Enter your complete name as per official documents (letters, spaces, dots, apostrophes allowed)</div>
        </div>

        <div class="form-group">
          <label>Address: <span style="color: red;">*</span></label>
          <textarea name="address" rows="4" required maxlength="300" placeholder="Enter your complete permanent address with city, state, and PIN code"></textarea>
          <div class="form-note">Provide your complete permanent address (minimum 10 characters)</div>
        </div>

        <div class="form-group">
          <label>Gender: <span style="color: red;">*</span></label>
          <select name="gender" required>
            <option value="">Select Gender</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
          </select>
        </div>

        <div class="form-group">
          <label>Date of Birth: <span style="color: red;">*</span></label>
          <input type="date" name="dob" required>
          <div class="form-note">Age should be between 16-35 years</div>
        </div>

        <div class="form-group">
          <label>Caste: <span style="color: red;">*</span></label>
          <input type="text" name="caste" required maxlength="50" placeholder="Enter your caste category">
          <div class="form-note">Enter your caste/category (e.g., General, OBC, SC, ST)</div>
        </div>

        <div class="form-group">
          <label>Mobile Number: <span style="color: red;">*</span></label>
          <input type="text" name="mobile" pattern="[6-9][0-9]{9}" maxlength="10" required placeholder="Enter 10-digit mobile number">
          <div class="form-note">Indian mobile number (10 digits starting with 6, 7, 8, or 9)</div>
        </div>

        <div class="form-group">
          <label>Parent Mobile Number: <span style="color: red;">*</span></label>
          <input type="text" name="pmobile" pattern="[6-9][0-9]{9}" maxlength="10" required placeholder="Enter parent's 10-digit mobile number">
          <div class="form-note">Parent's Indian mobile number (10 digits starting with 6, 7, 8, or 9)</div>
        </div>

        <div class="form-group">
          <label>Branch: <span style="color: red;">*</span></label>
          <select name="branch" required>
            <option value="">Select Branch</option>
            <option value="Computer Science and Engineering">Computer Science and Engineering</option>
            <option value="Electronics and Telecommunication Engineering">Electronics and Telecommunication Engineering</option>
            <option value="Information Technology">Information Technology</option>
            <option value="Mechanical Engineering">Mechanical Engineering</option>
            <option value="Civil Engineering">Civil Engineering</option>
          </select>
          <div class="form-note">Select your engineering branch</div>
        </div>

        <div class="form-group">
          <label>Year: <span style="color: red;">*</span></label>
          <select name="year" required>
            <option value="">Select Year</option>
            <option value="FE">First Year (FE)</option>
            <option value="SE">Second Year (SE)</option>
            <option value="TE">Third Year (TE)</option>
            <option value="BE">Final Year (BE)</option>
          </select>
        </div>

        <div class="form-group">
          <label>Academic Year: <span style="color: red;">*</span></label>
          <select name="academic_year" required>
            <option value="">Select Academic Year</option>
            <option value="2024-2025">2024-2025</option>
            <option value="2025-2026">2025-2026</option>
            <option value="2026-2027">2026-2027</option>
            <option value="2027-2028">2027-2028</option>
          </select>
        </div>

        <div class="form-group">
          <label>Parent's Occupation: <span style="color: red;">*</span></label>
          <input type="text" name="parents_occupation" required maxlength="100" placeholder="Enter parent's occupation">
          <div class="form-note">Enter father's or mother's occupation/profession</div>
        </div>

        <div class="form-group full-width">
          <label>Upload Passport Size Photo: <span style="color: red;">*</span></label>
          <input type="file" name="photo" accept="image/jpeg,image/jpg,image/png" required>
          <div class="form-note">Upload a recent passport size photo (JPG/PNG format, max 2MB)</div>
        </div>

        <input type="hidden" id="submission_date" name="submission_date" value="">
        
        <div class="form-group full-width" style="text-align: center;">
          <input type="submit" value="Submit Application" id="submitBtn">
        </div>

        <div class="submission-date">
          <p>Form will be submitted on: <span id="current_date_display"></span></p>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Auto-hide any existing messages
document.addEventListener('DOMContentLoaded', function() {
  const messages = document.querySelectorAll('.error-container, .success-container');
  messages.forEach(message => {
    autoHideMessage(message, 7000);
  });
});
</script>

</body>
</html>
