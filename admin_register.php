<?php 
session_start();
require_once('../ADMIN/db_satistrack.php');


$success = $error = "";
$showFaceModal = false;

// ✅ Updated Offices List
$offices = [
    "Accounting Office" => "ACC",
    "Budget Office" => "BDG",
    "Cashier’s Office" => "CSH",
    "General Services Office" => "GSO",
    "Human Resource Management Office" => "HRM",
    "ICT-Infra Office" => "ICT",
    "Infirmary" => "INF",
    "Infrastructure Office" => "IFR",
    "Internal Audit Services" => "IAS",
    "Library" => "LIB",
    "Management Information System Office" => "MIS",
    "Office of Student Affairs and Services" => "OSA",
    "Office of the Executive Officer" => "OEO",
    "Office of the President" => "OTP",
    "Office of the Vice President for Academic Affairs" => "OAA",
    "Office of the Vice President for Administrative and Finance Services" => "OAF",
    "Office of the Vice President for Research and Development, Extension and Training" => "ORD",
    "Office of the Vice President for Planning and Development" => "OPD",
    "Procurement Office" => "PRO",
    "Quality Assurance Office" => "QAO",
    "Records Office" => "REC",
    "Registrar’s Office" => "REG",
    "Resource Generation and Management Office" => "RGM",
    "Safety and Security Office" => "SEC",
    "Supply Office" => "SUP"
];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $office_name = $_POST['office_name'] ?? '';

    // ✅ Validate fields
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password) || empty($office_name)) {
        $error = "All fields are required.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // ✅ Hash password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        if (!$password_hash) {
            $error = "Password hashing failed.";
        } else {
            // ✅ Prepare insert
            $stmt = $conn->prepare("INSERT INTO admins (username, email, office_name, password) VALUES (?, ?, ?, ?)");
            
            if (!$stmt) {
                $error = "Prepare failed: " . $conn->error;
            } else {
                $stmt->bind_param("ssss", $username, $email, $office_name, $password_hash);

                if ($stmt->execute()) {
                    $success = "Admin registered successfully under <strong>$office_name</strong>.";
                    $_SESSION['temp_admin_id'] = $stmt->insert_id;
                    $_SESSION['temp_admin_username'] = $username;
                } else {
                    $error = "Registration failed: " . $stmt->error;
                }
            }
        }
    }
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Registration - ISU</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body {
    margin: 0;
    padding: 0;
    background: linear-gradient(135deg, #43a047, #66bb6a);
    font-family: 'Poppins', sans-serif;
}

.auth-container {
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}

.auth-card {
    background: white;
    border-radius: 15px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
    width: 400px;
    padding: 30px 35px;
    text-align: center;
}

.logo-container {
    margin-bottom: 10px;
}

.logo {
    width: 80px;
    height: 80px;
}

.auth-title {
    font-size: 24px;
    color: #2e7d32;
    font-weight: 700;
    margin-bottom: 5px;
}

.auth-subtitle {
    font-size: 14px;
    color: #555;
    margin-bottom: 20px;
}

.alert {
    border-radius: 10px;
    padding: 12px;
    margin-bottom: 15px;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.alert.error {
    background: #ffebee;
    color: #c62828;
    border: 1px solid #ef9a9a;
}

.alert.success {
    background: #e8f5e9;
    color: #2e7d32;
    border: 1px solid #81c784;
}

.form-container {
    text-align: left;
    margin-top: 15px;
}

.field {
    position: relative;
    margin-bottom: 18px;
}

.field-group {
    position: relative;
    display: flex;
    align-items: center;
}

.field-icon {
    position: absolute;
    left: 12px;
    color: #43a047;
    font-size: 16px;
}

input, select {
    width: 100%;
    padding: 14px 12px 14px 38px;
    border: 2px solid #a5d6a7;
    border-radius: 8px;
    outline: none;
    font-size: 15px;
    transition: 0.3s;
    background: #fafafa;
    font-family: 'Poppins', sans-serif;
}

input:focus, select:focus {
    border-color: #43a047;
    background: #fff;
}

label {
    position: absolute;
    top: 14px;
    left: 38px;
    color: #777;
    transition: 0.3s;
    font-size: 14px;
    pointer-events: none;
}

input:focus + label,
input:not(:placeholder-shown) + label {
    top: -10px;
    left: 35px;
    font-size: 12px;
    color: #43a047;
    background: white;
    padding: 0 5px;
}

.submit-btn {
    width: 100%;
    background: linear-gradient(135deg, #43a047, #66bb6a);
    color: white;
    padding: 12px 0;
    border: none;
    border-radius: 25px;
    font-weight: 700;
    font-size: 16px;
    cursor: pointer;
    transition: 0.3s;
}

.submit-btn:hover {
    background: linear-gradient(135deg, #388e3c, #43a047);
}

.submit-btn.loading {
    opacity: 0.7;
    cursor: not-allowed;
}

.auth-footer {
    margin-top: 15px;
    font-size: 14px;
    color: #555;
}

.auth-footer a {
    color: #2e7d32;
    font-weight: 600;
    text-decoration: none;
}

.auth-footer a:hover {
    text-decoration: underline;
}
</style>
</head>
<body>

<div class="auth-container">
    <div class="auth-card">
        <div class="logo-container">
            <img src="logo/isu.png" alt="Isabela State University" class="logo">
        </div>
        
        <h2 class="auth-title">Admin Registration</h2>
        <p class="auth-subtitle">Create your administrator account</p>
        
        <?php if($error): ?>
            <div class="alert error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert success">
                <i class="fas fa-check-circle"></i>
                <?= $success ?>
            </div>
        <?php endif; ?>
        
        <form method="post" autocomplete="off" class="form-container" id="registrationForm">
            
            <div class="field">
                <div class="field-group">
                    <i class="fas fa-user field-icon"></i>
                    <input type="text" name="username" placeholder=" " required>
                    <label>Username</label>
                </div>
            </div>
            
            <div class="field">
                <div class="field-group">
                    <i class="fas fa-envelope field-icon"></i>
                    <input type="email" name="email" placeholder=" " required>
                    <label>Email Address</label>
                </div>
            </div>

            <!-- ✅ Office Dropdown -->
            <div class="field">
                <div class="field-group">
                    <i class="fas fa-building field-icon"></i>
                    <select name="office_name" id="office_name" required>
                        <option value="" disabled selected>Select Office</option>
                        <?php foreach($offices as $office => $code): ?>
                            <option value="<?= htmlspecialchars($office) ?>" data-code="<?= htmlspecialchars($code) ?>">
                                <?= htmlspecialchars($office) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <input type="hidden" name="office_code" id="office_code">

            <div class="field">
                <div class="field-group">
                    <i class="fas fa-lock field-icon"></i>
                    <input type="password" name="password" placeholder=" " required minlength="8">
                    <label>Password</label>
                </div>
            </div>
            
            <div class="field">
                <div class="field-group">
                    <i class="fas fa-lock field-icon"></i>
                    <input type="password" name="confirm_password" placeholder=" " required minlength="8">
                    <label>Confirm Password</label>
                </div>
            </div>
            
            <button type="submit" name="register" class="submit-btn" id="submitBtn">
                <i class="fas fa-user-plus" style="margin-right: 8px;"></i>
                Create Account
            </button>
        </form>
        
        <div class="auth-footer">
            <p>Already have an account? <a href="admin_login.php">Sign in here</a></p>
        </div>
    </div>
</div>

<script>
// Auto-fill office code when office is selected
document.getElementById('office_name').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    document.getElementById('office_code').value = selectedOption.getAttribute('data-code');
});

// Loading animation
document.getElementById('registrationForm').addEventListener('submit', function() {
    const submitBtn = document.getElementById('submitBtn');
    submitBtn.classList.add('loading');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 8px;"></i>Creating Account...';
});
</script>

</body>
</html>
