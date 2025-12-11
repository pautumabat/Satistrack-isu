<?php 
session_start();
require_once("../ADMIN/db_satistrack.php");

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username_or_email = trim($_POST["username_or_email"] ?? "");
    $password = $_POST["password"] ?? "";
    $office = $_POST["office"] ?? "";

    if (!empty($username_or_email) && !empty($password) && !empty($office)) {

        // Fetch admin based on username/email + office
        $stmt = $conn->prepare("
            SELECT admin_id, username, email, password, office_name 
            FROM admins 
            WHERE (username = ? OR email = ?) 
            AND office_name = ?
            LIMIT 1
        ");
        $stmt->bind_param("sss", $username_or_email, $username_or_email, $office);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();

            if (password_verify($password, $row["password"])) {

                // Store session data
                $_SESSION['admin_id'] = $row['admin_id'];
                $_SESSION['admin_username'] = $row['username'];
                $_SESSION['office'] = $row['office_name'];

                // Conditional routing
                if ($office === "Quality Assurance Office") {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: offices_generate_code.php");
                }
                exit;

            } else {
                $error = "Invalid password.";
            }
        } else {
            $error = "No admin found for that account and office.";
        }

        $stmt->close();
    } else {
        $error = "Please fill in all fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login - ISU</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

:root {
    --primary-color: #006400;
    --secondary-color: #04a850;
    --error-color: #EF4444;
    --text-light: #6b7280;
}

* { margin: 0; padding: 0; box-sizing: border-box; }

body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #388e3c 0%, #2e7d32 100%);
    height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
}

.auth-card {
    background: #ffffffee;
    border-radius: 20px;
    padding: 40px;
    width: 420px;
    max-width: 90vw;
    text-align: center;
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    animation: fadeIn 0.5s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.logo { width: 100px; margin-bottom: 15px; }

.auth-title {
    font-size: 26px;
    font-weight: 700;
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.auth-subtitle { color: var(--text-light); margin-bottom: 25px; }

.field-group {
    display: flex;
    align-items: center;
    background: #fff;
    border: 1px solid #d1d5db;
    border-radius: 12px;
    margin-bottom: 15px;
    padding: 0 10px;
    transition: border 0.3s ease;
}

.field-group:focus-within { border: 1px solid var(--secondary-color); }

.field-group i { color: #888; margin-right: 10px; }

.field-group input,
.field-group select {
    flex: 1;
    border: none;
    outline: none;
    background: none;
    padding: 14px 12px;
    font-size: 16px;
}

/* Fix dropdown arrow alignment */
select {
    appearance: none;
    -webkit-appearance: none;
}

.submit-btn {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    color: white;
    font-size: 17px;
    font-weight: 600;
    cursor: pointer;
    margin-top: 10px;
    transition: transform 0.2s ease, opacity 0.3s ease;
}

.submit-btn:hover {
    opacity: 0.9;
    transform: scale(1.02);
}

.alert {
    background: #fee2e2;
    color: var(--error-color);
    border: 1px solid #fca5a5;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 15px;
    font-weight: 500;
    text-align: left;
}

.auth-footer { margin-top: 20px; font-size: 14px; color: var(--text-light); }

.auth-footer a {
    color: var(--primary-color);
    font-weight: 600;
    text-decoration: none;
}

.auth-footer a:hover { text-decoration: underline; }
</style>
</head>

<body>

<div class="auth-card">
    <img src="logo/isu.png" alt="Isabela State University" class="logo">

    <h2 class="auth-title">Admin Login</h2>
    <p class="auth-subtitle">Sign in to access your portal</p>

    <?php if($error): ?>
        <div class="alert"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off">

        <div class="field-group">
            <i class="fas fa-user"></i>
            <input type="text" name="username_or_email" placeholder="Username or Email" required>
        </div>

        <div class="field-group">
            <i class="fas fa-lock"></i>
            <input type="password" name="password" placeholder="Password" required>
        </div>

        <!-- Office Dropdown -->
        <div class="field-group">
            <i class="fas fa-building"></i>
            <select name="office" required>
                <option value="">Select Office</option>
                <option value="Resource Generation Management Office">Resource Generation Management Office (RGM)</option>
                <option value="Cashier’s Office">Cashier’s Office (CSH)</option>
                <option value="Infirmary (Health Services)">Infirmary (INF)</option>
                <option value="Library">Library (LIB)</option>
                <option value="Office of the Student Affairs Services">Office of the Student Affairs Services (OSA)</option>
                <option value="Records Office">Records Office (REC)</option>
                <option value="Registrar’s Office">Registrar’s Office (REG)</option>
                <option value="Office of the President">Office of the President (PRE)</option>
                <option value="Office of the Vice Presidents">Office of the Vice Presidents (VPS)</option>
                <option value="Office of the Executive Officer / Campus Administrator">Office of the Executive Officer / Campus Administrator (ADM)</option>
                <option value="Accounting Office">Accounting Office (ACC)</option>
                <option value="Budget Office">Budget Office (BDG)</option>
                <option value="Dean’s / Program Chair Office">Dean’s / Program Chair Office (DEA)</option>
                <option value="Human Resource Management Office">Human Resource Management Office (HRM)</option>
                <option value="ICT Infra Office">ICT Infra Office (ICT)</option>
                <option value="Internal Audit Services">Internal Audit Services (IAS)</option>
                <option value="Management Information System Office">Management Information System Office (MIS)</option>
                <option value="Procurement Office">Procurement Office (PRC)</option>
                <option value="Quality Assurance Office">Quality Assurance Office (QAO)</option>
                <option value="Supply Office">Supply Office (SUP)</option>
                <option value="Infrastructure Office">Infrastructure Office (INF)</option>
                <option value="General Services-Motor Pool">General Services-Motor Pool (GSM)</option>
                <option value="Safety and Security Office">Safety and Security Office (SSO)</option>
                <option value="Feedback and Complaints Mechanism">Feedback and Complaints Mechanism (FCM)</option>
                <option value="Client Satisfaction Measurement">Client Satisfaction Measurement (CSM)</option>
            </select>
        </div>

        <button type="submit" class="submit-btn">
            <i class="fas fa-sign-in-alt"></i> Sign In
        </button>
    </form>

    <div class="auth-footer">
        <p>Don't have an account? <a href="admin_register.php">Create admin account</a></p>
    </div>
</div>

</body>
</html>
