<?php
session_start();

// Database configuration
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "hostel_system";

// Check if user is logged in
if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}

$user_email = $_SESSION['user_email'];

// Function to check payment status and eligibility
function getPaymentStatus($email) {
    $db_host = "localhost";
    $db_user = "root";
    $db_pass = "";
    $db_name = "hostel_system";
    
    try {
        $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
        
        if ($conn->connect_error) {
            throw new Exception("Database connection failed: " . $conn->connect_error);
        }
        
        $conn->set_charset("utf8");
        
        // Check existing payments
        $stmt = $conn->prepare("SELECT installment, status, submitted_at FROM payments WHERE email = ? ORDER BY submitted_at DESC");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $payments = [];
        while ($row = $result->fetch_assoc()) {
            $payments[] = $row;
        }
        
        $stmt->close();
        $conn->close();
        
        // Determine what installments are available
        $hasFirstPaid = false;
        $hasFirstVerified = false;
        $firstVerifiedDate = null;
        $hasSecondPaid = false;
        $canPaySecond = false;
        
        foreach ($payments as $payment) {
            if ($payment['installment'] === 'first') {
                $hasFirstPaid = true;
                if ($payment['status'] === 'verified') {
                    $hasFirstVerified = true;
                    $firstVerifiedDate = $payment['submitted_at'];
                }
            } elseif ($payment['installment'] === 'second') {
                $hasSecondPaid = true;
            }
        }
        
        // Check if 5 months have passed since first installment verification
        if ($hasFirstVerified && $firstVerifiedDate) {
            $verifiedDate = new DateTime($firstVerifiedDate);
            $currentDate = new DateTime();
            $monthsDiff = $verifiedDate->diff($currentDate)->m + ($verifiedDate->diff($currentDate)->y * 12);
            $canPaySecond = $monthsDiff >= 5;
        }
        
        return [
            'hasFirstPaid' => $hasFirstPaid,
            'hasFirstVerified' => $hasFirstVerified,
            'hasSecondPaid' => $hasSecondPaid,
            'canPaySecond' => $canPaySecond,
            'firstVerifiedDate' => $firstVerifiedDate,
            'payments' => $payments
        ];
        
    } catch (Exception $e) {
        error_log("Payment status check error: " . $e->getMessage());
        return [
            'hasFirstPaid' => false,
            'hasFirstVerified' => false,
            'hasSecondPaid' => false,
            'canPaySecond' => false,
            'firstVerifiedDate' => null,
            'payments' => []
        ];
    }
}

$paymentStatus = getPaymentStatus($user_email);

// Handle AJAX requests
if (isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    if ($_POST['ajax'] === 'step1') {
        // Validate step 1 data
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $bank_name = trim($_POST['bank_name'] ?? '');
        
        $errors = [];
        
        // Validation
        if (empty($name) || !preg_match("/^[a-zA-Z\s.''-]{2,100}$/", $name)) {
            $errors[] = "Please enter a valid name (2-100 characters, letters only)";
        }
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address";
        }
        
        // Check if email matches logged-in user
        if ($email !== $user_email) {
            $errors[] = "Email must match your logged-in account: " . $user_email;
        }
        
        if (empty($bank_name) || !preg_match("/^[a-zA-Z\s&.-]{2,100}$/", $bank_name)) {
            $errors[] = "Please enter a valid bank name";
        }
        
        if (!empty($errors)) {
            echo json_encode(['success' => false, 'errors' => $errors]);
        } else {
            // Store in session for step 2
            $_SESSION['payment_step1'] = [
                'name' => $name,
                'email' => $email,
                'bank_name' => $bank_name
            ];
            echo json_encode(['success' => true]);
        }
        exit;
    }
    
    if ($_POST['ajax'] === 'step2') {
        // Check if step 1 data exists
        if (!isset($_SESSION['payment_step1'])) {
            echo json_encode(['success' => false, 'message' => 'Session expired. Please start again.']);
            exit;
        }
        
        $step1_data = $_SESSION['payment_step1'];
        $amount = (int)$_POST['amount'];
        $installment = $_POST['installment'];
        
        // Re-check payment status to prevent manipulation
        $currentStatus = getPaymentStatus($user_email);
        
        // Validate installment eligibility
        if ($installment === 'first' && $currentStatus['hasFirstPaid']) {
            echo json_encode(['success' => false, 'message' => 'First installment already paid. Please wait for verification.']);
            exit;
        }
        
        if ($installment === 'second') {
            if (!$currentStatus['hasFirstVerified']) {
                echo json_encode(['success' => false, 'message' => 'First installment must be verified before paying second installment.']);
                exit;
            }
            if (!$currentStatus['canPaySecond']) {
                echo json_encode(['success' => false, 'message' => 'Second installment can only be paid 5 months after first installment verification.']);
                exit;
            }
            if ($currentStatus['hasSecondPaid']) {
                echo json_encode(['success' => false, 'message' => 'Second installment already paid.']);
                exit;
            }
        }
        
        // Validate amount
        if ($installment === 'first' && $amount !== 17500) {
            echo json_encode(['success' => false, 'message' => 'Invalid amount for first installment']);
            exit;
        }
        
        if ($installment === 'second' && $amount !== 17500) {
            echo json_encode(['success' => false, 'message' => 'Invalid amount for second installment']);
            exit;
        }
        
        try {
            $db_host = "localhost";
            $db_user = "root";
            $db_pass = "";
            $db_name = "hostel_system";
            
            $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
            
            if ($conn->connect_error) {
                throw new Exception("Database connection failed: " . $conn->connect_error);
            }
            
            $conn->set_charset("utf8");
            
            // Generate transaction ID
            $transaction_id = strtoupper(uniqid("TXN"));
            
            // Insert payment record
            $stmt = $conn->prepare("INSERT INTO payments (name, email, bank_name, transaction_id, amount, installment, status, submitted_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())");
            
            if (!$stmt) {
                throw new Exception("Database prepare failed: " . $conn->error);
            }
            
            $stmt->bind_param("ssssss", 
                $step1_data['name'], 
                $step1_data['email'], 
                $step1_data['bank_name'], 
                $transaction_id, 
                $amount, 
                $installment
            );
            
            if ($stmt->execute()) {
                // Clear session data
                unset($_SESSION['payment_step1']);
                
                $installmentText = $installment === 'first' ? 'First Installment' : 'Second Installment';
                
                echo json_encode([
                    'success' => true,
                    'message' => "Payment Submitted Successfully!<br><strong>Transaction ID:</strong> $transaction_id<br><strong>Amount:</strong> ₹" . number_format($amount) . "<br><strong>Installment:</strong> $installmentText<br><strong>Bank:</strong> " . htmlspecialchars($step1_data['bank_name']) . "<br><br><em>Your payment is pending verification. You will be notified once verified.</em>"
                ]);
            } else {
                throw new Exception("Payment processing failed");
            }
            
            $stmt->close();
            $conn->close();
            
        } catch (Exception $e) {
            error_log("Payment error: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Payment processing failed. Please try again.']);
        }
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hostel Fee Payment</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #876dc7, #a855f7);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 16px;
        }
        
        .form-container {
            padding: 40px;
        }
        
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 40px;
        }
        
        .step {
            display: flex;
            align-items: center;
            margin: 0 20px;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e5e7eb;
            color: #6b7280;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 10px;
            transition: all 0.3s ease;
        }
        
        .step.active .step-number {
            background: #876dc7;
            color: white;
        }
        
        .step.completed .step-number {
            background: #10b981;
            color: white;
        }
        
        .step-text {
            font-weight: 500;
            color: #6b7280;
        }
        
        .step.active .step-text {
            color: #876dc7;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
        }
        
        input, select {
            width: 100%;
            padding: 15px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #f9fafb;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #876dc7;
            background: white;
            box-shadow: 0 0 0 3px rgba(135, 109, 199, 0.1);
        }
        
        input.error, select.error {
            border-color: #ef4444;
            background: #fef2f2;
        }
        
        input.success, select.success {
            border-color: #10b981;
            background: #f0fdf4;
        }
        
        .error-text {
            color: #ef4444;
            font-size: 14px;
            margin-top: 5px;
            display: none;
        }
        
        .error-text.show {
            display: block;
        }
        
        .btn {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #876dc7, #a855f7);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(135, 109, 199, 0.4);
        }
        
        .btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }
        
        .btn-secondary {
            background: #6b7280;
            margin-right: 15px;
            width: auto;
            padding: 15px 30px;
        }
        
        .btn-secondary:hover:not(:disabled) {
            background: #4b5563;
        }
        
        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .message.success {
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        
        .message.error {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        
        .message.warning {
            background: #fffbeb;
            color: #d97706;
            border: 1px solid #fed7aa;
        }
        
        .info-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .info-box h3 {
            color: #1e40af;
            margin-bottom: 15px;
        }
        
        .info-box ul {
            list-style: none;
            padding: 0;
        }
        
        .info-box li {
            padding: 8px 0;
            border-bottom: 1px solid #e0e7ff;
        }
        
        .info-box li:last-child {
            border-bottom: none;
        }
        
        .info-box strong {
            color: #1e40af;
        }
        
        .status-box {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .status-box.warning {
            background: #fffbeb;
            border: 1px solid #fed7aa;
        }
        
        .status-box h3 {
            color: #166534;
            margin-bottom: 15px;
        }
        
        .status-box.warning h3 {
            color: #d97706;
        }
        
        .dashboard-link {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 24px;
            background: #f3f4f6;
            color: #374151;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .dashboard-link:hover {
            background: #e5e7eb;
        }
        
        .loading {
            position: relative;
        }
        
        .loading::after {
            content: '';
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            border: 2px solid #ffffff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: translateY(-50%) rotate(0deg); }
            100% { transform: translateY(-50%) rotate(360deg); }
        }
        
        .hidden {
            display: none;
        }
        
        .payment-history {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .payment-history h3 {
            color: #374151;
            margin-bottom: 15px;
        }
        
        .payment-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .payment-item:last-child {
            border-bottom: none;
        }
        
        .payment-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .payment-status.verified {
            background: #dcfce7;
            color: #166534;
        }
        
        .payment-status.pending {
            background: #fef3c7;
            color: #d97706;
        }
        
        @media (max-width: 768px) {
            .container {
                margin: 10px;
            }
            
            .form-container {
                padding: 20px;
            }
            
            .step {
                margin: 0 10px;
            }
            
            .step-text {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Hostel Fee Payment</h1>
            <p>Secure online payment for hostel accommodation</p>
        </div>
        
        <div class="form-container">
            <!-- Payment Status Display -->
            <?php if (!empty($paymentStatus['payments'])): ?>
                <div class="payment-history">
                    <h3>Payment History</h3>
                    <?php foreach ($paymentStatus['payments'] as $payment): ?>
                        <div class="payment-item">
                            <div>
                                <strong><?= ucfirst($payment['installment']) ?> Installment</strong><br>
                                <small><?= date('M d, Y', strtotime($payment['submitted_at'])) ?></small>
                            </div>
                            <div class="payment-status <?= $payment['status'] ?>">
                                <?= ucfirst($payment['status']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <!-- Payment Status Messages -->
            <?php if ($paymentStatus['hasFirstPaid'] && !$paymentStatus['hasFirstVerified']): ?>
                <div class="status-box warning">
                    <h3>⏳ First Installment Under Review</h3>
                    <p>Your first installment payment is pending verification. You will be able to pay the second installment 5 months after the first installment is verified.</p>
                </div>
            <?php elseif ($paymentStatus['hasFirstVerified'] && !$paymentStatus['canPaySecond']): ?>
                <div class="status-box warning">
                    <h3>⏰ Second Installment Available Soon</h3>
                    <p>Your first installment has been verified on <?= date('M d, Y', strtotime($paymentStatus['firstVerifiedDate'])) ?>. The second installment will be available 5 months after verification.</p>
                </div>
            <?php elseif ($paymentStatus['hasFirstVerified'] && $paymentStatus['canPaySecond'] && !$paymentStatus['hasSecondPaid']): ?>
                <div class="status-box">
                    <h3>✅ Second Installment Available</h3>
                    <p>Your first installment has been verified. You can now pay the second installment.</p>
                </div>
            <?php elseif ($paymentStatus['hasSecondPaid']): ?>
                <div class="status-box">
                    <h3>🎉 Payment Complete</h3>
                    <p>Both installments have been paid. Thank you for completing your hostel fee payment!</p>
                </div>
            <?php endif; ?>
            
            <!-- Only show payment form if payment is still needed -->
            <?php if (!$paymentStatus['hasSecondPaid']): ?>
                <!-- Step Indicator -->
                <div class="step-indicator">
                    <div class="step active" id="step1-indicator">
                        <div class="step-number">1</div>
                        <div class="step-text">Personal Details</div>
                    </div>
                    <div class="step" id="step2-indicator">
                        <div class="step-number">2</div>
                        <div class="step-text">Payment Details</div>
                    </div>
                </div>
                
                <!-- Messages -->
                <div id="message" class="message hidden"></div>
                
                <!-- Step 1: Personal Details -->
                <div id="step1-form">
                    <h2 style="margin-bottom: 30px; color: #374151;">Personal & Bank Details</h2>
                    
                    <form id="personalDetailsForm" novalidate>
                        <div class="form-group">
                            <label for="name">Full Name *</label>
                            <input type="text" id="name" name="name" required maxlength="100" placeholder="Enter your full name">
                            <div class="error-text" id="nameError"></div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" required placeholder="<?= htmlspecialchars($user_email) ?>" value="<?= htmlspecialchars($user_email) ?>" readonly>
                            <div class="error-text" id="emailError"></div>
                            <small style="color: #6b7280;">This is your logged-in email address</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="bank_name">Bank Name *</label>
                            <input type="text" id="bank_name" name="bank_name" required maxlength="100" placeholder="Enter your bank name">
                            <div class="error-text" id="bankError"></div>
                        </div>
                        
                        <button type="submit" class="btn" id="step1Btn">
                            Continue to Payment
                        </button>
                    </form>
                </div>
                
                <!-- Step 2: Payment Details -->
                <div id="step2-form" class="hidden">
                    <button type="button" class="btn-secondary" id="backBtn">← Back</button>
                    
                    <h2 style="margin-bottom: 20px; color: #374151;">Payment Details</h2>
                    
                    <div class="info-box">
                        <h3>Available Payment Options</h3>
                        <ul>
                            <?php if (!$paymentStatus['hasFirstPaid']): ?>
                                <li><strong>First Installment:</strong> ₹17,500 (Available now)</li>
                            <?php endif; ?>
                            <?php if ($paymentStatus['canPaySecond'] && !$paymentStatus['hasSecondPaid']): ?>
                                <li><strong>Second Installment:</strong> ₹17,500 (Available now)</li>
                            <?php endif; ?>
                        </ul>
                        <p style="margin-top: 15px; color: #7c3aed; font-weight: 500;">
                            ℹ️ Second installment becomes available 5 months after first installment verification.
                        </p>
                    </div>
                    
                    <form id="paymentForm" novalidate>
                        <div class="form-group">
                            <label for="installment">Installment Type *</label>
                            <select id="installment" name="installment" required>
                                <option value="">-- Select Installment --</option>
                                <?php if (!$paymentStatus['hasFirstPaid']): ?>
                                    <option value="first">First Installment - ₹17,500</option>
                                <?php endif; ?>
                                <?php if ($paymentStatus['canPaySecond'] && !$paymentStatus['hasSecondPaid']): ?>
                                    <option value="second">Second Installment - ₹17,500</option>
                                <?php endif; ?>
                            </select>
                            <div class="error-text" id="installmentError"></div>
                        </div>
                        
                        <div class="form-group">
                            <label for="amount">Amount (₹) *</label>
                            <input type="number" id="amount" name="amount" readonly required>
                            <div class="error-text" id="amountError"></div>
                        </div>
                        
                        <button type="submit" class="btn" id="paymentBtn">
                            Process Payment
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px;">
                    <h3 style="color: #10b981; margin-bottom: 20px;">All Payments Completed! 🎉</h3>
                    <p style="color: #6b7280;">You have successfully completed all hostel fee payments.</p>
                </div>
            <?php endif; ?>
            
            <a href="welcome.php" class="dashboard-link">← Back to Dashboard</a>
        </div>
    </div>
    
    <script>
// Form elements
const step1Form = document.getElementById('step1-form');
const step2Form = document.getElementById('step2-form');
const step1Indicator = document.getElementById('step1-indicator');
const step2Indicator = document.getElementById('step2-indicator');
const messageDiv = document.getElementById('message');

// Form inputs
const nameInput = document.getElementById('name');
const emailInput = document.getElementById('email');
const bankInput = document.getElementById('bank_name');
const installmentSelect = document.getElementById('installment');
const amountInput = document.getElementById('amount');

// Buttons
const step1Btn = document.getElementById('step1Btn');
const paymentBtn = document.getElementById('paymentBtn');
const backBtn = document.getElementById('backBtn');

console.log('Payment form initialized'); // Debug log

// Check if forms exist (they might not if all payments are complete)
if (step1Form && step2Form) {
    console.log('Forms found, setting up validation'); // Debug log
    
    // Validation functions
    function validateField(field) {
        const value = field.value.trim();
        const fieldName = field.name;
        let isValid = true;
        let errorMessage = '';
        
        console.log('Validating field:', fieldName, 'Value:', value); // Debug log
        
        // Clear previous validation
        field.classList.remove('error', 'success');
        const errorElement = document.getElementById(fieldName + 'Error');
        if (errorElement) {
            errorElement.classList.remove('show');
        }
        
        // Validation rules
        if (field.hasAttribute('required') && !value) {
            errorMessage = 'This field is required';
            isValid = false;
        } else if (fieldName === 'name' && value) {
            if (!/^[a-zA-Z\s.''-]{2,100}$/.test(value)) {
                errorMessage = 'Name should contain only letters, spaces, dots, apostrophes (2-100 characters)';
                isValid = false;
            }
        } else if (fieldName === 'email' && value) {
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
                errorMessage = 'Please enter a valid email address';
                isValid = false;
            }
        } else if (fieldName === 'bank_name' && value) {
            if (!/^[a-zA-Z\s&.-]{2,100}$/.test(value)) {
                errorMessage = 'Bank name should contain only letters, spaces, &, ., - (2-100 characters)';
                isValid = false;
            }
        }
        
        // Show validation result
        if (!isValid) {
            showFieldError(field, errorMessage);
        } else if (value) {
            showFieldSuccess(field);
        }
        
        console.log('Field validation result:', fieldName, isValid); // Debug log
        return isValid;
    }
    
    function showFieldError(field, message) {
        field.classList.add('error');
        const errorElement = document.getElementById(field.name + 'Error');
        if (errorElement) {
            errorElement.textContent = message;
            errorElement.classList.add('show');
        }
    }
    
    function showFieldSuccess(field) {
        field.classList.add('success');
    }
    
    function showMessage(message, type) {
        messageDiv.innerHTML = message;
        messageDiv.className = `message ${type}`;
        messageDiv.classList.remove('hidden');
        messageDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    
    function hideMessage() {
        messageDiv.classList.add('hidden');
    }
    
    // Real-time validation
    [nameInput, emailInput, bankInput].forEach(input => {
        if (input && !input.readOnly) {
            input.addEventListener('input', () => validateField(input));
            input.addEventListener('blur', () => validateField(input));
        }
    });
    
    // Installment selection handler
    if (installmentSelect) {
        installmentSelect.addEventListener('change', function() {
            const selected = this.value;
            if (selected === 'first' || selected === 'second') {
                amountInput.value = 17500;
            } else {
                amountInput.value = '';
            }
        });
    }
    
    // Step 1 form submission - FIXED
    const personalDetailsForm = document.getElementById('personalDetailsForm');
    if (personalDetailsForm) {
        personalDetailsForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            console.log('Step 1 form submitted'); // Debug log
            
            // Validate all fields
            const isNameValid = validateField(nameInput);
            const isEmailValid = true; // Email is readonly and pre-filled
            const isBankValid = validateField(bankInput);
            
            console.log('Validation results:', { isNameValid, isEmailValid, isBankValid }); // Debug log
            
            if (!isNameValid || !isBankValid) {
                console.log('Validation failed, stopping submission');
                showMessage('Please fix the errors above before continuing.', 'error');
                return;
            }
            
            // Show loading
            step1Btn.disabled = true;
            step1Btn.classList.add('loading');
            step1Btn.textContent = 'Processing...';
            hideMessage();
            
            console.log('Sending AJAX request...'); // Debug log
            
            // Submit step 1 data
            const formData = new FormData();
            formData.append('ajax', 'step1');
            formData.append('name', nameInput.value.trim());
            formData.append('email', emailInput.value.trim());
            formData.append('bank_name', bankInput.value.trim());
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(res => {
                console.log('Response received:', res.status); // Debug log
                if (!res.ok) {
                    throw new Error('Network response was not ok');
                }
                return res.json();
            })
            .then(data => {
                console.log('Response data:', data); // Debug log
                if (data.success) {
                    console.log('Moving to step 2...'); // Debug log
                    // Move to step 2
                    step1Form.classList.add('hidden');
                    step2Form.classList.remove('hidden');
                    step1Indicator.classList.remove('active');
                    step1Indicator.classList.add('completed');
                    step2Indicator.classList.add('active');
                    hideMessage();
                } else {
                    console.log('Step 1 validation errors:', data.errors); // Debug log
                    if (data.errors && Array.isArray(data.errors)) {
                        showMessage(data.errors.join('<br>'), 'error');
                    } else {
                        showMessage('Validation failed. Please check your inputs.', 'error');
                    }
                }
            })
            .catch(error => {
                console.error('AJAX error:', error); // Debug log
                showMessage('An error occurred. Please try again. Check the browser console for details.', 'error');
            })
            .finally(() => {
                // Reset loading state
                step1Btn.disabled = false;
                step1Btn.classList.remove('loading');
                step1Btn.textContent = 'Continue to Payment';
            });
        });
    } else {
        console.error('personalDetailsForm not found!');
    }
    
    // Step 2 form submission
    const paymentForm = document.getElementById('paymentForm');
    if (paymentForm) {
        paymentForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (!installmentSelect.value || !amountInput.value) {
                showMessage('Please select an installment type', 'error');
                return;
            }
            
            // Show loading
            paymentBtn.disabled = true;
            paymentBtn.classList.add('loading');
            paymentBtn.textContent = 'Processing Payment...';
            hideMessage();
            
            // Submit payment data
            const formData = new FormData();
            formData.append('ajax', 'step2');
            formData.append('installment', installmentSelect.value);
            formData.append('amount', amountInput.value);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showMessage(data.message, 'success');
                    // Reset form
                    paymentForm.reset();
                    amountInput.value = '';
                    
                    // Reload page after 3 seconds to show updated status
                    setTimeout(() => {
                        window.location.reload();
                    }, 3000);
                } else {
                    showMessage(data.message, 'error');
                }
            })
            .catch(() => {
                showMessage('Payment processing failed. Please try again.', 'error');
            })
            .finally(() => {
                paymentBtn.disabled = false;
                paymentBtn.classList.remove('loading');
                paymentBtn.textContent = 'Process Payment';
            });
        });
    }
    
    // Back button handler
    if (backBtn) {
        backBtn.addEventListener('click', function() {
            step2Form.classList.add('hidden');
            step1Form.classList.remove('hidden');
            step2Indicator.classList.remove('active');
            step1Indicator.classList.remove('completed');
            step1Indicator.classList.add('active');
            hideMessage();
        });
    }
} else {
    console.log('Forms not found - payments may be complete');
}
</script>
