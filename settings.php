<?php
session_start();
require_once "../ADMIN/db_satistrack.php";

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

$admin_id = $_SESSION['admin_id'];

// Fetch admin info
$stmt = $conn->prepare("SELECT admin_id, username, email FROM admins WHERE admin_id = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "Admin not found.";
    exit;
}

$admin = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Settings</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
<script src="https://kit.fontawesome.com/a3b93e92f0.js" crossorigin="anonymous"></script>

<style>
/* ============================
   CSS VARIABLES
=============================== */
:root {
    --primary: #2E7D32;
    --primary-light: #4CAF50;
    --bg-light: #e8f5e9;
    --bg-light2: #c8e6c9;
    --shadow-sm: 0 4px 10px rgba(0,0,0,0.08);
    --shadow-md: 0 8px 18px rgba(0,0,0,0.12);
    --shadow-lg: 0 15px 30px rgba(0,0,0,0.18);
}

/* RESET */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: "Inter", sans-serif;
}

body {
    background: linear-gradient(135deg, var(--bg-light) 0%, var(--bg-light2) 100%);
    color: #1A3321;
    min-height: 100vh;
}

/* ============================
   OVERLAY
=============================== */
.overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.55);
    backdrop-filter: blur(3px);
    z-index: 998;
    animation: fadeIn .3s ease;
}
.overlay.active {
    display: block;
}
@keyframes fadeIn {
    from { opacity: 0; } to { opacity: 1; }
}

/* ============================
   HAMBURGER BUTTON
=============================== */
.hamburger {
    position: fixed;
    top: 20px;
    left: 20px;
    width: 52px;
    height: 52px;
    background: linear-gradient(135deg, var(--primary-light), var(--primary));
    border: none;
    border-radius: 12px;
    cursor: pointer;
    z-index: 1000;
    box-shadow: var(--shadow-md);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    gap: 6px;
    transition: .3s;
}
.hamburger span {
    width: 26px;
    height: 3px;
    background: white;
    border-radius: 2px;
    transition: .3s;
}
.hamburger:hover { transform: scale(1.05); }

/* Hamburger Animation */
.hamburger.active span:nth-child(1) {
    transform: rotate(45deg) translate(5px, 5px);
}
.hamburger.active span:nth-child(2) {
    opacity: 0;
}
.hamburger.active span:nth-child(3) {
    transform: rotate(-45deg) translate(6px, -6px);
}

/* ============================
   SIDEBAR
=============================== */
.sidebar {
    position: fixed;
    left: -300px;
    top: 0;
    width: 300px;
    height: 100vh;
    background: linear-gradient(180deg, var(--primary-light), var(--primary));
    transition: .35s;
    z-index: 999;
    box-shadow: var(--shadow-lg);
    overflow-y: auto;
}

.sidebar.active {
    left: 0;
}

/* Logo Section */
.sidebar-header {
    padding: 25px 0;
    display: flex;
    justify-content: center;
    border-bottom: 1px solid rgba(255,255,255,0.2);
}

.sidebar-logo img {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    border: 4px solid rgba(255,255,255,0.4);
    background: rgba(255,255,255,0.15);
    padding: 10px;
    filter: brightness(1.1);
    transition: .3s;
}

/* Nav Section */
.sidebar-nav { padding: 18px; }

.nav-section-title {
    color: rgba(255,255,255,0.7);
    font-size: 12px;
    margin-bottom: 10px;
    text-transform: uppercase;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px;
    border-radius: 10px;
    color: white;
    text-decoration: none;
    margin-bottom: 6px;
    transition: .25s;
    font-weight: 600;
}

.nav-link:hover {
    background: rgba(255,255,255,0.2);
    transform: translateX(5px);
}

.nav-link.active {
    background: rgba(255,255,255,0.3);
}

/* ============================
   MAIN SETTINGS CARD
=============================== */
.container {
    max-width: 650px;
    margin: 120px auto;
    padding: 20px;
}

.settings-card {
    background: white;
    padding: 35px;
    border-radius: 20px;
    box-shadow: var(--shadow-md);
    border-left: 6px solid var(--primary);
}

.settings-title {
    font-size: 32px;
    font-weight: 800;
    margin-bottom: 20px;
}

/* Form */
.form-group { margin-bottom: 20px; }

label {
    font-weight: 700;
    margin-bottom: 8px;
    display: block;
}

.form-control {
    width: 100%;
    padding: 14px;
    background: #f8fafc;
    border: 2px solid #dce7dd;
    border-radius: 10px;
    transition: .3s;
}
.form-control:focus {
    border-color: var(--primary);
    background: white;
    outline: none;
    box-shadow: 0 0 0 4px rgba(46,125,50,0.15);
}

.btn-save {
    width: 100%;
    padding: 16px;
    background: var(--primary);
    color: white;
    font-weight: 800;
    font-size: 17px;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    transition: .3s;
}
.btn-save:hover {
    background: #1B5E20;
    transform: translateY(-2px);
}

/* Notifications */
.notification {
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-weight: 700;
}

.success {
    background: #C8E6C9;
    color: #1B5E20;
    border-left: 6px solid var(--primary);
}

.error {
    background: #FFCDD2;
    color: #B71C1C;
    border-left: 6px solid #D32F2F;
}
</style>
</head>

<body>

<!-- Overlay -->
<div class="overlay" id="overlay"></div>

<!-- Hamburger Button -->
<button class="hamburger" id="hamburger">
    <span></span>
    <span></span>
    <span></span>
</button>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <img src="logo/isu.png" alt="ISU Logo">
        </div>
    </div>

    <div class="sidebar-nav">
        <div class="nav-section">
            <div class="nav-section-title">Main</div>
            <a href="admin_dashboard.php" class="nav-link">
                <i class="fas fa-chart-line"></i>
                <span>Dashboard</span>
            </a>
            <a href="admin_generate_code.php" class="nav-link">
                <i class="fas fa-key"></i>
                <span>Generate Code</span>
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Management</div>
            <a href="surveys.php" class="nav-link">
                <i class="fas fa-clipboard-list"></i>
                <span>Surveys</span>
            </a>
            <a href="reports.php" class="nav-link">
                <i class="fas fa-chart-bar"></i>
                <span>Reports</span>
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">System</div>
            <a href="settings.php" class="nav-link active ">
                <i class="fas fa-user-circle"></i>
                <span>Profile</span>
            </a>
            <a href="javascript:void(0);" class="nav-link" onclick="confirmLogout()">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>
</aside>

<!-- MAIN CONTENT -->
<div class="container">
    <div class="settings-card">

        <h2 class="settings-title">Admin Profile Settings</h2>

        <?php if (isset($_GET['success'])): ?>
            <div class="notification success">Profile updated successfully!</div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="notification error">Error updating profile. Try again.</div>
        <?php endif; ?>

        <form action="update_profile.php" method="POST">

            <div class="form-group">
                <label>Username</label>
                <input type="text" class="form-control" name="username"
                    value="<?php echo htmlspecialchars($admin['username']); ?>" required>
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" class="form-control" name="email"
                    value="<?php echo htmlspecialchars($admin['email']); ?>" required>
            </div>

            <div class="form-group">
                <label>New Password (optional)</label>
                <input type="password" class="form-control" name="new_password">
            </div>

            <button type="submit" class="btn-save">Save Changes</button>

        </form>
    </div>
</div>

<script>
// Sidebar Show/Hide
const sidebar = document.getElementById("sidebar");
const overlay = document.getElementById("overlay");
const hamburger = document.getElementById("hamburger");

hamburger.addEventListener("click", () => {
    sidebar.classList.toggle("active");
    hamburger.classList.toggle("active");
    overlay.classList.toggle("active");
});

overlay.addEventListener("click", () => {
    sidebar.classList.remove("active");
    hamburger.classList.remove("active");
    overlay.classList.remove("active");
});

// Logout confirm
function confirmLogout() {
    if (confirm("Are you sure you want to logout?")) {
        window.location.href = "logout.php";
    }
}
</script>

</body>
</html>
