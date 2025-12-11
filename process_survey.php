<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "satistrack_db";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Collect form data
$respondent_name     = $_POST['name']; // ✅ Fix: match DB column
$email               = $_POST['email'];
$phone               = $_POST['phone'];
$age_group           = $_POST['age_group'];
$sex                 = $_POST['sex'];
$client_type         = $_POST['client_type'];
$region              = $_POST['region'];
$date_of_transaction = $_POST['date_of_transaction'];
$time_of_transaction = $_POST['time_of_transaction'];
$office              = $_POST['office'];
$service             = $_POST['service'];
$awareness_cc        = $_POST['awareness_cc'];
$visibility_cc       = $_POST['visibility_cc'];
$help_cc             = $_POST['help_cc'];
$satisfaction_service= $_POST['satisfaction_service']; // ✅ fix
$fairness            = $_POST['fairness'];             // ✅ fix
$reliability         = $_POST['reliability'];          // ✅ fix
$suggestions         = $_POST['suggestions'];

// Insert into DB
$sql = "INSERT INTO survey_responses (
    respondent_name, email, phone, age_group, sex, client_type, region,
    date_of_transaction, time_of_transaction, office, service,
    awareness_cc, visibility_cc, help_cc, satisfaction_service,
    fairness, reliability, suggestions
) VALUES (
    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
)";

$stmt = $conn->prepare($sql);
$stmt->bind_param(
    "ssssssssssssssssss",
    $respondent_name, $email, $phone, $age_group, $sex, $client_type, $region,
    $date_of_transaction, $time_of_transaction, $office, $service,
    $awareness_cc, $visibility_cc, $help_cc, $satisfaction_service,
    $fairness, $reliability, $suggestions
);

if ($stmt->execute()) {
    echo "<script>alert('Survey submitted successfully!'); window.location.href = 'TY.php';</script>";
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
