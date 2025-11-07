<?php
session_start();
if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}

$email = $_SESSION['user_email'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $host = "localhost";
    $dbname = "hostel_system";
    $username = "root";
    $password = "";

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        die("Database connection failed: " . $e->getMessage());
    }

    $full_name = htmlspecialchars($_POST['full_name']);
    $address = htmlspecialchars($_POST['address']);
    $gender = $_POST['gender'];
    $dob = $_POST['dob'];
    $caste = htmlspecialchars($_POST['caste']);
    $mobile = htmlspecialchars($_POST['mobile']);
    $pmobile = htmlspecialchars($_POST['pmobile']);
    $branch = htmlspecialchars($_POST['branch']);
    $year = $_POST['year'];
    $academic_year = htmlspecialchars($_POST['academic_year']);
    $parents_occupation = htmlspecialchars($_POST['parents_occupation']);
    $roommate_preference = $_POST['roommate_preference'];
    $submission_date = $_POST['submission_date'];

    $photo = $_FILES['photo'];
    $targetDir = "uploads/";

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $fileName = basename($photo["name"]);
    $fileSize = $photo["size"];
    $fileTmp = $photo["tmp_name"];
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $allowedTypes = ["jpg", "jpeg", "png", "gif"];

    if (!in_array($fileExt, $allowedTypes)) {
        die("Invalid image format. Only JPG, JPEG, PNG, and GIF are allowed.");
    }

    if ($fileSize > 2 * 1024 * 1024) {
        die("File size exceeds 2MB.");
    }

    $newFileName = uniqid("photo_", true) . "." . $fileExt;
    $filePath = $targetDir . $newFileName;

    if (!move_uploaded_file($fileTmp, $filePath)) {
        die("Error uploading file.");
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM hostel_admissions WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $existingRecord = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingRecord) {
            echo "<script>alert('You have already submitted the form.'); window.location.href='welcome.php';</script>";
        } else {
            $stmt = $pdo->prepare("INSERT INTO hostel_admissions 
                (email, full_name, address, gender, dob, caste, mobile, pmobile, 
                 branch, year, academic_year, parents_occupation, roommate_preference, photo_path, submission_date)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $stmt->execute([
                $email, $full_name, $address, $gender, $dob, $caste,
                $mobile, $pmobile, $branch, $year, $academic_year,
                $parents_occupation, $roommate_preference, $filePath, $submission_date
            ]);

            echo "<script>
                    alert('Hostel admission form submitted successfully! Please proceed to pay the hostel fee.');
                    window.location.href = 'pay.php';
                  </script>";
        }
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }

} else {
    header("Location: welcome.php");
    exit();
}
?>
