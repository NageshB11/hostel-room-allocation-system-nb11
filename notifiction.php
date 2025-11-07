<?php
session_start();
if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}

include('db.php');

$student_email = $_SESSION['user_email'];
$student_data = [];
$approved = false;
$payment_message = "";
$bed_details = null;
$payment_details = [];
$student_exists = false;

try {
    $stmt = $conn->prepare("SELECT * FROM hostel_admissions WHERE email = :email");
    $stmt->execute(['email' => $student_email]);
    $student_data = $stmt->fetch(PDO::FETCH_ASSOC);

    $student_exists = ($student_data !== false);

    if ($student_exists) {

        if ($student_data['status'] == 'accepted') {
            $approved = true;

            $stmt = $conn->prepare("SELECT bed_id FROM allocated_beds WHERE TRIM(email) = :email");
            $stmt->execute(['email' => trim($student_email)]);
            $bed_result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($bed_result) {
                $bed_details = $bed_result['bed_id'];
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_txn'])) {
            $txn_id = trim($_POST['transaction_id']);
            $installment = $_POST['installment'] ?? 'first';
            $amount = ($installment === 'first') ? 17500 : 17500; 

            if (!empty($txn_id)) {
                $check = $conn->prepare("SELECT * FROM payments WHERE transaction_id = :txn_id");
                $check->execute(['txn_id' => $txn_id]);

                if ($check->rowCount() == 0) {
                    $insert = $conn->prepare("INSERT INTO payments (email, transaction_id, amount, status, installment) VALUES (:email, :txn_id, :amount, 'verified', :installment)");
                    $insert->execute([
                        'email' => $student_email,
                        'txn_id' => $txn_id,
                        'amount' => $amount,
                        'installment' => $installment
                    ]);

                    $payment_message = "<p style='color:green;font-weight:bold;'>Transaction submitted successfully for " . ucfirst($installment) . " Installment!</p>";
                } else {
                    $payment_message = "<p style='color:red;font-weight:bold;'>This Transaction ID has already been used.</p>";
                }
            } else {
                $payment_message = "<p style='color:red;font-weight:bold;'>Please enter a valid Transaction ID.</p>";
            }
        }

        $stmt = $conn->prepare("SELECT transaction_id, amount, installment, submitted_at FROM payments WHERE TRIM(email) = :email ORDER BY submitted_at ASC");
        $stmt->execute(['email' => trim($student_email)]);
        $payment_details = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $total_paid = 0;
        $installments_paid = [];
        foreach ($payment_details as $payment) {
            $total_paid += $payment['amount'];
            $installments_paid[] = $payment['installment'];
        }
        $total_fee = 35000;
        $remaining_amount = $total_fee - $total_paid;
    }
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hostel Application Status</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        .form-group input[type="text"], .form-group select {
            padding: 8px;
            width: 100%;
            border: 1px solid #aaa;
            border-radius: 4px;
        }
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

        .status-approved {
            color: #4CAF50;
            font-weight: bold;
            font-size: 20px;
            margin-bottom: 15px;
            text-align: center;
            padding: 15px;
            background-color: #e8f5e9;
            border-radius: 8px;
            border-left: 5px solid #4CAF50;
        }

        .status-pending {
            color: #FF9800;
            font-weight: bold;
            font-size: 18px;
            margin-bottom: 15px;
            text-align: center;
            padding: 15px;
            background-color: #fff3e0;
            border-radius: 8px;
            border-left: 5px solid #FF9800;
        }

        .status-rejected {
            color: #F44336;
            font-weight: bold;
            font-size: 18px;
            margin-bottom: 15px;
            text-align: center;
            padding: 15px;
            background-color: #ffebee;
            border-radius: 8px;
            border-left: 5px solid #F44336;
        }

        .student-details {
            margin: 20px 0;
            padding: 20px;
            background-color: #f9f9f9;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
        }

        .student-details h3 {
            color: #4a3f94;
            margin-top: 0;
            border-bottom: 2px solid #4a3f94;
            padding-bottom: 10px;
        }

        .detail-row {
            display: flex;
            margin-bottom: 10px;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }

        .detail-label {
            font-weight: bold;
            width: 150px;
            color: #555;
        }

        .detail-value {
            flex: 1;
            color: #333;
        }

        .payment-summary {
            margin: 20px 0;
            padding: 20px;
            background-color: #e3f2fd;
            border-radius: 8px;
            border-left: 4px solid #2196F3;
        }

        .payment-summary h3 {
            color: #1976D2;
            margin-top: 0;
        }

        .installment-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin: 15px 0;
        }

        .installment-card {
            padding: 15px;
            border-radius: 8px;
            border: 2px solid #ddd;
        }

        .installment-paid {
            background-color: #e8f5e9;
            border-color: #4CAF50;
        }

        .installment-pending {
            background-color: #fff3e0;
            border-color: #FF9800;
        }

        .fee-details {
            margin: 20px 0;
            padding: 15px;
            background-color: #e8f5e9;
            border-radius: 5px;
        }

        .fee-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }

        .fee-table th, .fee-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        .fee-table th {
            background-color: #4a3f94;
            color: white;
        }

        .fee-table tr:nth-child(even) {
            background-color: #f2f2f2;
        }

        .payment-form {
            margin-top: 20px;
            padding: 20px;
            background-color: #e3f2fd;
            border-radius: 5px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .submit-btn {
            background-color: #4a3f94;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s ease;
        }

        .submit-btn:hover {
            background-color: #3b327a;
        }
        
        .print-btn {
            background-color: #28a745;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            margin: 10px;
            transition: background-color 0.3s ease;
        }
        
        .print-btn:hover {
            background-color: #218838;
        }
        
        #printableArea {
            display: none;
            padding: 30px;
            background-color: white;
            border: 2px solid #4a3f94;
            margin-top: 20px;
            font-family: Arial, sans-serif;
        }
        
        @media print {
            body * {
                visibility: hidden;
            }
            #printableArea, #printableArea * {
                visibility: visible;
            }
            #printableArea {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
        }
        
        .room-allocated {
            background-color: #e8f5e9;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #4CAF50;
            margin-top: 15px;
        }

        .room-allocated h4 {
            color: #4CAF50;
            margin-top: 0;
        }

        .congratulations-banner {
            background: linear-gradient(135deg, #4CAF50, #45a049);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
        }

        .congratulations-banner h2 {
            margin: 0;
            font-size: 24px;
        }

        .congratulations-banner p {
            margin: 10px 0 0 0;
            font-size: 16px;
            opacity: 0.9;
        }

        .action-buttons {
            text-align: center;
            margin: 30px 0;
            padding: 20px;
            background-color: #f8f9fa;
            border-radius: 10px;
            border: 2px dashed #28a745;
        }

        .action-buttons h4 {
            color: #28a745;
            margin-top: 0;
            margin-bottom: 15px;
        }

        .print-btn {
            background-color: #28a745;
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            margin: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
        }

        .print-btn:hover {
            background-color: #218838;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(40, 167, 69, 0.4);
        }

        .payment-status {
            background-color: #e8f5e9;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #4CAF50;
            margin-top: 15px;
        }

        .amount-highlight {
            font-size: 18px;
            font-weight: bold;
            color: #1976D2;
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

    <div class="main-container">
        <div class="sidebar">
            <a href="welcome.php">Student Dashboard</a>
            <a href="#" class="active">Notifications</a>
            <a href="complaints.php">Complaints & Queries</a>
            <a href="logout.php">Logout</a>
        </div>

        <div class="content-area">
    <div id="content" class="welcome-container">
        <h2>Welcome, <?php echo htmlspecialchars($_SESSION['user_email']); ?></h2>
        
        <?php if (!$student_exists): ?>

            <div class="info-box">
                <div style="text-align: center; margin-bottom: 30px;">
                    <img src="./images/form-icon.png" alt="Application Form" style="width: 100px; height: 100px; margin-bottom: 20px;" onerror="this.src='./images/logo.jpeg'; this.style.borderRadius='50%';">
                    <h2 style="color: #4a3f94; margin-bottom: 10px;">Welcome to MGM Hostel Portal</h2>
                    <p style="color: #666; font-size: 18px;">You haven't applied for hostel accommodation yet.</p>
                </div>
                
                <div style="background-color: #e3f2fd; padding: 25px; border-radius: 10px; margin: 20px 0; text-align: center; border-left: 5px solid #2196F3;">
                    <h3 style="color: #1976D2; margin-top: 0;">📝 Complete Your Hostel Application</h3>
                    <p>To apply for hostel accommodation, you need to fill out the admission form first.</p>
                    <p>The application process takes approximately 5-10 minutes to complete.</p>
                    
                    <div style="margin: 25px 0;">
                        <a href="welcome.php" style="background-color: #4a3f94; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 16px; transition: all 0.3s ease;">
                            Apply for Hostel Accommodation
                        </a>
                    </div>
                </div>
                
                <div style="background-color: #f9f9f9; padding: 20px; border-radius: 8px; margin-top: 30px;">
                    <h4 style="color: #4a3f94; margin-top: 0;">📋 Application Process</h4>
                    <ol style="padding-left: 20px; line-height: 1.6;">
                        <li><strong>Fill Application Form</strong> - Provide your personal and academic details</li>
                        <li><strong>Upload Documents</strong> - Submit required documents like ID proof, photo, etc.</li>
                        <li><strong>Make Payment</strong> - Pay the hostel fees as per the instructions</li>
                        <li><strong>Await Approval</strong> - Your application will be reviewed by the administration</li>
                    </ol>
                </div>
                
                <div style="margin-top: 30px; text-align: center; padding: 15px; border-top: 1px solid #ddd;">
                    <p><strong>Need Help?</strong></p>
                    <p>Contact Hostel Office: <strong>+91-2462-229342</strong> | Email: <strong>mgmhostel2127@gmail.com</strong></p>
                </div>
            </div>
        <?php else: ?>
            <div class="info-box">
                <?php if ($approved): ?>
                    
                    <div class="status-approved">
                        ✅ ADMISSION STATUS: ACCEPTED
                    </div>
                    
                    <div class="student-details">
                        <h3>📋 Your Admission Details</h3>
                        <div class="detail-row">
                            <div class="detail-label">Full Name:</div>
                            <div class="detail-value"><?php echo htmlspecialchars($student_data['full_name']); ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Email:</div>
                            <div class="detail-value"><?php echo htmlspecialchars($student_data['email']); ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Branch:</div>
                            <div class="detail-value"><?php echo htmlspecialchars($student_data['branch']); ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Year:</div>
                            <div class="detail-value"><?php echo htmlspecialchars($student_data['year']); ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Mobile:</div>
                            <div class="detail-value"><?php echo htmlspecialchars($student_data['mobile']); ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Parent Mobile:</div>
                            <div class="detail-value"><?php echo htmlspecialchars($student_data['pmobile']); ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Date of Birth:</div>
                            <div class="detail-value"><?php echo htmlspecialchars($student_data['dob']); ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Address:</div>
                            <div class="detail-value"><?php echo htmlspecialchars($student_data['address']); ?></div>
                        </div>
                        
                        <?php if ($bed_details): ?>
                            <div class="room-allocated">
                                <h4>🏠 Room Allocation Confirmed</h4>
                                <p><strong>Your allocated bed is: <?php echo htmlspecialchars($bed_details); ?></strong></p>
                                <p>Please note down your bed number for future reference.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($payment_details)): ?>
                        <div class="payment-summary">

                            <div class="installment-info">
                                <div class="installment-card <?php echo in_array('first', $installments_paid) ? 'installment-paid' : 'installment-pending'; ?>">
                                    <h4>First Installment</h4>
                                    <p><strong>Amount:</strong> ₹17,500</p>
                                    <p><strong>Status:</strong> 
                                        <?php if (in_array('first', $installments_paid)): ?>
                                            <span style="color: #4CAF50; font-weight: bold;">✅ Paid</span>
                                            <?php 
                                            foreach ($payment_details as $payment) {
                                                if ($payment['installment'] === 'first') {
                                                    echo "<br><small>TXN ID: " . htmlspecialchars($payment['transaction_id']) . "</small>";
                                                    echo "<br><small>Date: " . date('d-m-Y', strtotime($payment['submitted_at'])) . "</small>";
                                                    break;
                                                }
                                            }
                                            ?>
                                        <?php else: ?>
                                            <span style="color: #FF9800; font-weight: bold;">⏳ Pending</span>
                                        <?php endif; ?>
                                    </p>
                                </div>

                                <div class="installment-card <?php echo in_array('second', $installments_paid) ? 'installment-paid' : 'installment-pending'; ?>">
                                    <h4>Second Installment</h4>
                                    <p><strong>Amount:</strong> ₹17,500</p>
                                    <p><strong>Status:</strong> 
                                        <?php if (in_array('second', $installments_paid)): ?>
                                            <span style="color: #4CAF50; font-weight: bold;">✅ Paid</span>
                                            <?php 
                                            foreach ($payment_details as $payment) {
                                                if ($payment['installment'] === 'second') {
                                                    echo "<br><small>TXN ID: " . htmlspecialchars($payment['transaction_id']) . "</small>";
                                                    echo "<br><small>Date: " . date('d-m-Y', strtotime($payment['submitted_at'])) . "</small>";
                                                    break;
                                                }
                                            }
                                            ?>
                                        <?php else: ?>
                                            <span style="color: #FF9800; font-weight: bold;">⏳ Pending</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($payment_details)): ?>
                        <div class="action-buttons">
                            <h4>📄 Download Your Official Documents</h4>
                            <button onclick="generatePDF()" class="print-btn">📄 Download Hostel Allotment Letter (PDF)</button>
                        </div>
                        
                    <?php endif; ?>

                <?php elseif (isset($student_data['status']) && $student_data['status'] == 'rejected'): ?>
                    <div class="status-rejected">❌ Your Hostel Application has been Rejected</div>
                    <p>We regret to inform you that your hostel application has not been approved. Please contact the hostel office for more information.</p>
                    <p><strong>Contact Information:</strong></p>
                    <p>📞 Phone: +91-2462-229342<br>
                    📧 Email: mgmhostel2127@gmail.com<br>
                    🏢 Office: Hostel Administration Office, MGM College of Engineering</p>
                    
                <?php else: ?>
                    <div class="status-pending">⏳ Your Hostel Application is Under Review</div>
                    <p>Your application is currently being reviewed by the administration. You will receive a notification once a decision has been made.</p>
                    <div class="student-details">
                        <h3>📋 Application Summary</h3>
                        <div class="detail-row">
                            <div class="detail-label">Application Date:</div>
                            <div class="detail-value"><?php echo date('d-m-Y', strtotime($student_data['submission_date'] ?? 'now')); ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Current Status:</div>
                            <div class="detail-value">Pending Review</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Expected Decision:</div>
                            <div class="detail-value">Within 3-5 working days</div>
                        </div>
                    </div>
                    <p><strong>Note:</strong> Please check this page regularly for updates on your application status.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
            
            <div id="printableArea">
                <div style="text-align: center; margin-bottom: 30px; border-bottom: 3px solid #4a3f94; padding-bottom: 20px;">
                    <h1 style="color: #4a3f94; margin: 0; font-size: 24px;">MAHATMA GANDHI MISSION's</h1>
                    <h2 style="color: #4a3f94; margin: 5px 0; font-size: 20px;">COLLEGE OF ENGINEERING, NANDED</h2>
                    <h3 style="color: #4a3f94; margin: 10px 0; font-size: 18px;">HOSTEL ALLOTMENT LETTER</h3>
                    <p style="margin: 5px 0; font-size: 14px;">Near Airport Road, Nanded - 431605</p>
                    <p style="margin: 5px 0; font-size: 12px;">Phone: +91-2462-229342 | Email: hostel@mgmcen.ac.in</p>
                </div>
                
                <div style="text-align: right; margin-bottom: 20px;">
                    <p style="margin: 0;"><strong>Date:</strong> <?php echo date('d-m-Y'); ?></p>
                    <p style="margin: 0;"><strong>Allotment No:</strong> MGM/HOSTEL/<?php echo date('Y'); ?>/<?php echo str_pad($student_data['id'], 4, '0', STR_PAD_LEFT); ?></p>
                </div>
                
                <div style="margin: 20px 0;">
                    <p style="margin: 0;"><strong>To,</strong></p>
                    <p style="margin: 5px 0; font-size: 16px; font-weight: bold;"><?php echo htmlspecialchars($student_data['full_name']); ?></p>
                    <p style="margin: 0;"><?php echo htmlspecialchars($student_data['branch']); ?> - <?php echo htmlspecialchars($student_data['year']); ?></p>
                    <p style="margin: 0;"><?php echo htmlspecialchars($student_data['email']); ?></p>
                </div>
                
                <div style="text-align: center; margin: 30px 0; padding: 15px; background-color: #e8f5e9; border-radius: 8px;">
                    <h2 style="color: #4CAF50; margin: 0; font-size: 20px;">HOSTEL ACCOMMODATION ALLOTTED</h2>
                </div>
                
                <div style="margin: 20px 0; line-height: 1.6;">
                    <p><strong>Subject:</strong> Allotment of Hostel Accommodation for Academic Year <?php echo htmlspecialchars($student_data['academic_year'] ?? '2024-2025'); ?></p>
                    
                    <p>Dear Student,</p>
                    
                    <p>We are pleased to inform you that you have been allotted accommodation in the college hostel for the academic year <?php echo htmlspecialchars($student_data['academic_year'] ?? '2024-2025'); ?>. The details of your allotment are as follows:</p>
                </div>
                
                <div style="border: 2px solid #4a3f94; padding: 20px; margin: 20px 0; border-radius: 8px; background-color: #f9f9f9;">
                    <h3 style="text-align: center; margin-top: 0; color: #4a3f94; border-bottom: 1px solid #4a3f94; padding-bottom: 10px;">ALLOTMENT DETAILS</h3>
                    <table style="width: 100%; border-collapse: collapse; margin: 15px 0;">
                        <tr>
                            <td style="padding: 8px; border-bottom: 1px solid #ddd; font-weight: bold; width: 40%;">Student Name:</td>
                            <td style="padding: 8px; border-bottom: 1px solid #ddd;"><?php echo htmlspecialchars($student_data['full_name']); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px; border-bottom: 1px solid #ddd; font-weight: bold;">Course & Year:</td>
                            <td style="padding: 8px; border-bottom: 1px solid #ddd;"><?php echo htmlspecialchars($student_data['branch']); ?> - <?php echo htmlspecialchars($student_data['year']); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px; border-bottom: 1px solid #ddd; font-weight: bold;">Mobile Number:</td>
                            <td style="padding: 8px; border-bottom: 1px solid #ddd;"><?php echo htmlspecialchars($student_data['mobile']); ?></td>
                        </tr>
                        <tr style="background-color: #e8f5e9;">
                            <td style="padding: 12px; font-weight: bold; color: #4CAF50; font-size: 16px;">Allotted Bed:</td>
                            <td style="padding: 12px; font-weight: bold; color: #4CAF50; font-size: 18px;"><?php echo htmlspecialchars($bed_details); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px; border-bottom: 1px solid #ddd; font-weight: bold;">Academic Year:</td>
                            <td style="padding: 8px; border-bottom: 1px solid #ddd;"><?php echo htmlspecialchars($student_data['academic_year'] ?? '2024-2025'); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px; border-bottom: 1px solid #ddd; font-weight: bold;">Allotment Date:</td>
                            <td style="padding: 8px; border-bottom: 1px solid #ddd;"><?php echo date('d-m-Y'); ?></td>
                        </tr>
                    </table>
                </div>

                <div style="border: 1px solid #2196F3; padding: 15px; margin: 20px 0; border-radius: 8px; background-color: #f3f8ff;">
                    <h3 style="color: #1976D2; margin-top: 0;">PAYMENT DETAILS</h3>
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="padding: 5px; font-weight: bold;">Total Hostel Fee:</td>
                            <td style="padding: 5px;">₹35,000</td>
                        </tr>
                        <tr>
                            <td style="padding: 5px; font-weight: bold;">Amount Paid:</td>
                            <td style="padding: 5px; color: #4CAF50; font-weight: bold;">₹<?php echo number_format($total_paid); ?></td>
                        </tr>
                        <?php foreach ($payment_details as $payment): ?>
                        <tr>
                            <td style="padding: 5px; padding-left: 20px;"><?php echo ucfirst($payment['installment']); ?> Installment:</td>
                            <td style="padding: 5px;">₹<?php echo number_format($payment['amount']); ?> (TXN: <?php echo htmlspecialchars($payment['transaction_id']); ?>)</td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if ($remaining_amount > 0): ?>
                        <tr>
                            <td style="padding: 5px; font-weight: bold; color: #FF9800;">Remaining Amount:</td>
                            <td style="padding: 5px; color: #FF9800; font-weight: bold;">₹<?php echo number_format($remaining_amount); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
                
                <div style="margin: 20px 0; line-height: 1.6;">
                    <h3 style="color: #4a3f94;">IMPORTANT INSTRUCTIONS:</h3>
                    <ol style="margin: 10px 0; padding-left: 20px;">
                        <li>You are required to report to the hostel on or before the commencement of the academic session.</li>
                        <li>This allotment letter must be presented at the time of admission to the hostel.</li>
                        <li>Hostel rules and regulations must be strictly followed.</li>
                        <li>Any damage to hostel property will be charged separately.</li>
                        <li>The allotment is subject to the terms and conditions of the hostel.</li>
                        <?php if ($remaining_amount > 0): ?>
                        <li style="color: #FF9800; font-weight: bold;">Complete the remaining payment of ₹<?php echo number_format($remaining_amount); ?> before check-in.</li>
                        <?php endif; ?>
                    </ol>
                </div>
                
                <div style="margin-top: 40px; display: flex; justify-content: space-between;">
                    <!-- <div>
                        <p style="margin: 0;"><strong>For any queries, contact:</strong></p>
                        <p style="margin: 5px 0;">📞 +91-2462-229342</p>
                        <p style="margin: 5px 0;">📧 hostel@mgmcen.ac.in</p>
                    </div> -->
                    <!-- <div style="text-align: center;">
                        <p style="margin-top: 60px; border-top: 1px solid #000; padding-top: 5px; width: 200px;">
                            <strong>Hostel Warden</strong><br>
                            MGM College of Engineering, Nanded
                        </p>
                    </div> -->
                </div>
                
                <div style="margin-top: 30px; text-align: center; font-size: 12px; color: #666; border-top: 1px solid #ddd; padding-top: 15px;">
                    <p style="margin: 5px 0; font-style: italic;">This is an official allotment letter of MGM's College of Engineering, Nanded.</p>
                    <p style="margin: 5px 0;">Please preserve this document for future reference and hostel check-in.</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function generatePDF() {
            const { jsPDF } = window.jspdf;
            
            const printArea = document.getElementById('printableArea');
            printArea.style.display = 'block';
            
            html2canvas(printArea, {
                scale: 2,
                useCORS: true,
                allowTaint: true,
                backgroundColor: '#ffffff'
            }).then(canvas => {

                printArea.style.display = 'none';
                
                const imgData = canvas.toDataURL('image/png');
                const pdf = new jsPDF('p', 'mm', 'a4');
                const imgWidth = 210; 
                const pageHeight = 297; 
                const imgHeight = canvas.height * imgWidth / canvas.width;
                let heightLeft = imgHeight;
                
                let position = 0;

                pdf.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight);
                heightLeft -= pageHeight;

                while (heightLeft >= 0) {
                    position = heightLeft - imgHeight;
                    pdf.addPage();
                    pdf.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight);
                    heightLeft -= pageHeight;
                }

                const studentName = '<?php echo preg_replace("/[^a-zA-Z0-9]/", "_", $student_data['full_name'] ?? 'Student'); ?>';
                const currentDate = new Date().toISOString().split('T')[0];
                const filename = `Hostel_Allotment_Letter_${studentName}.pdf`;
                
                pdf.save(filename);
            }).catch(error => {
                console.error('Error generating PDF:', error);
                alert('Error generating PDF. Please try again or use the print option.');
            });
        }
    </script>
</body>
</html>