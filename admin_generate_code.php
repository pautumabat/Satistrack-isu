<?php
session_start();
require_once "../ADMIN/db_satistrack.php";

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Get admin session data
$admin_id = $_SESSION['admin_id'];
$admin_office = $_SESSION['office'] ?? null;
$admin_username = $_SESSION['admin_username'] ?? 'Admin';

// ✅ EXCLUSIVE: Only QAO admins can access this page
if ($admin_office !== 'Quality Assurance Office') {
    header("Location: offices_generate_code.php");
    exit();
}

$success = "";
$error = "";

// Define ALL offices with prefixes (QAO can generate codes for any office)
$all_offices = [
    "Resource Generation Management Office" => "RGM",
    "Cashier's Office" => "CSH",
    "Infirmary (Health Services)" => "INF",
    "Library" => "LIB",
    "Office of the Student Affairs Services" => "OSA",
    "Records Office" => "REC",
    "Registrar's Office" => "REG",
    "Office of the President" => "PRE",
    "Office of the Vice Presidents" => "VPS",
    "Office of the Executive Officer / Campus Administrator" => "ADM",
    "Accounting Office" => "ACC",
    "Budget Office" => "BDG",
    "Dean's / Program Chair Office" => "DEA",
    "Human Resource Management Office" => "HRM",
    "ICT Infra Office" => "ICT",
    "Internal Audit Services" => "IAS",
    "Management Information System Office" => "MIS",
    "Procurement Office" => "PRC",
    "Quality Assurance Office" => "QAO",
    "Supply Office" => "SUP",
    "Infrastructure Office" => "IFR",
    "General Services-Motor Pool" => "GSM",
    "Safety and Security Office" => "SSO",
    "Feedback and Complaints Mechanism" => "FCM",
    "Client Satisfaction Measurement" => "CSM"
];

// Handle code generation - QAO only
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["generate_code"])) {
    $officeName = "Quality Assurance Office";
    $prefix = "QAO";
    
    $random = strtoupper(substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 4));
    $newCode = "{$prefix}-{$random}";

    $stmt = $conn->prepare("
        INSERT INTO survey_codes (code, office_name, client_type, status, max_uses, generated_by, valid_from, valid_until)
        VALUES (?, ?, ?, 'unused', 1, ?, NOW(), DATE_ADD(NOW(), INTERVAL 5 MINUTE))
    ");
    $stmt->bind_param("sssi", $newCode, $officeName, $prefix, $admin_id);

    if ($stmt->execute()) {
        $success = "
        ✅ Code generated successfully for <strong>{$officeName}</strong>!<br><br>
        <div style='background: linear-gradient(135deg, #fff9c4 0%, #fff59d 100%);
                    padding: 20px; border-radius: 12px; margin: 15px 0;
                    border: 2px dashed #f57f17;'>
            <div style='font-size: 32px; font-weight: 800; color: #2e7d32;
                        text-align: center; letter-spacing: 4px; font-family: monospace;'>
                {$newCode}
            </div>
            <div style='text-align:center; font-style:italic; color:#4e342e; margin-top:10px;'>
                — {$officeName} —
            </div>
        </div>
        <div style='text-align: center; color: #666; font-size: 14px;'>
            ⏳ <strong>Valid for 5 minutes after creation</strong><br>
            📋 Share this code with clients under the {$officeName}
        </div>";
    } else {
        $error = "Error generating code. Please try again.";
    }
    $stmt->close();
}

// ✅ Fetch ONLY QAO codes
$query = "
    SELECT 
        sc.id,
        sc.code,
        sc.office_name,
        sc.client_type,
        sc.status,
        sc.valid_from,
        sc.valid_until,
        a.username AS generated_by,
        COUNT(sr.id) AS times_used
    FROM survey_codes sc
    LEFT JOIN survey_responses sr ON sc.code = sr.survey_code
    LEFT JOIN admins a ON sc.generated_by = a.admin_id
    WHERE sc.office_name = 'Quality Assurance Office'
    GROUP BY sc.id 
    ORDER BY sc.valid_from DESC
";

$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>QAO - Survey Code Generator | SatisTrack</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    --primary: #2e7d32;
    --primary-light: #388e3c;
    --primary-dark: #1b5e20;
    --success: #43a047;
    --warning: #f57f17;
    --danger: #c62828;
    --qao-accent: #1565c0;
    --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.1);
    --shadow-md: 0 6px 20px rgba(0, 0, 0, 0.15);
    --shadow-lg: 0 12px 40px rgba(0, 0, 0, 0.2);
}

body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #e8f5e8 0%, #c8e6c9 100%);
    color: var(--primary);
    min-height: 100vh;
    overflow-x: hidden;
}

/* Overlay */
.overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 998;
    backdrop-filter: blur(4px);
    animation: fadeIn 0.3s ease;
}

.overlay.active {
    display: block;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

/* Sidebar - Hidden by Default */
.sidebar {
    position: fixed;
    left: -300px;
    top: 0;
    width: 300px;
    height: 100vh;
    background: linear-gradient(180deg, var(--primary-light) 0%, var(--primary) 100%);
    box-shadow: var(--shadow-lg);
    z-index: 999;
    transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    overflow-y: auto;
}

.sidebar.active {
    left: 0;
}

.sidebar-header {
    padding: 25px;
    background: rgba(255, 255, 255, 0.1);
    border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    display: flex;
    align-items: center;
    justify-content: space-between;
}/* Sidebar Logo Container */
.sidebar-logo {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 25px 0;
    width: 100%;
    white-space: nowrap;
}

/* Default Logo Size (BIG like your sample) */
.sidebar-logo img {
    width: 150px;     /* bigger default size */
    height: 150px;
    border-radius: 50%;
    border: 3px solid rgba(255, 255, 255, 0.3);
    padding: 8px;
    background: rgba(255, 255, 255, 0.1);
    transition: all 0.3s ease;
    filter: brightness(1.1);
    object-fit: cover;
}

/* Expanded Sidebar Logo — even BIGGER */
.sidebar.expanded .sidebar-logo img {
    width: 200px;
    height: 200px;
    padding: 10px;
    border-width: 4px;
}


.sidebar-logo-text {
    color: white;
    font-size: 18px;
    font-weight: 800;
}

.sidebar-close {
    background: rgba(255, 255, 255, 0.2);
    color: white;
    border: none;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 18px;
    transition: all 0.3s ease;
}

.sidebar-close:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: rotate(90deg);
}

.sidebar-nav {
    padding: 20px 15px;
}

.nav-section {
    margin-bottom: 25px;
}

.nav-section-title {
    color: rgba(255, 255, 255, 0.6);
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    padding: 0 15px 10px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 15px;
    color: rgba(255, 255, 255, 0.9);
    text-decoration: none;
    border-radius: 10px;
    margin-bottom: 5px;
    transition: all 0.3s ease;
    font-weight: 500;
}

.nav-link:hover {
    background: rgba(255, 255, 255, 0.15);
    transform: translateX(5px);
}

.nav-link.active {
    background: rgba(255, 255, 255, 0.25);
    font-weight: 700;
}

.nav-link i {
    width: 20px;
    text-align: center;
    font-size: 18px;
}

/* Hamburger Button */
.hamburger {
    position: fixed;
    top: 20px;
    left: 20px;
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary) 100%);
    border: none;
    border-radius: 12px;
    cursor: pointer;
    z-index: 1000;
    box-shadow: var(--shadow-md);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 5px;
    transition: all 0.3s ease;
}

.hamburger:hover {
    transform: scale(1.05);
    box-shadow: var(--shadow-lg);
}

.hamburger span {
    width: 24px;
    height: 3px;
    background: white;
    border-radius: 2px;
    transition: all 0.3s ease;
}

.hamburger.active span:nth-child(1) {
    transform: rotate(45deg) translate(6px, 6px);
}

.hamburger.active span:nth-child(2) {
    opacity: 0;
}

.hamburger.active span:nth-child(3) {
    transform: rotate(-45deg) translate(6px, -6px);
}

/* Main Content */
.container {
    padding: 40px;
    max-width: 1400px;
    margin: 0 auto;
}

.header {
    text-align: center;
    margin-bottom: 30px;
    margin-top: 40px;
}

h1 {
    font-weight: 800;
    font-size: 36px;
    color: var(--primary);
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
}

h1 i {
    font-size: 40px;
    color: #4caf50;
}

.subtitle {
    font-size: 16px;
    color: #555;
    font-weight: 500;
}

.admin-info {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border: 2px solid var(--qao-accent);
    border-radius: 12px;
    padding: 15px 20px;
    margin-bottom: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    font-weight: 600;
    color: var(--qao-accent);
}

.admin-info i {
    font-size: 20px;
}

.qao-badge {
    background: linear-gradient(135deg, #1565c0 0%, #1976d2 100%);
    color: white;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-left: 8px;
}

/* Success & Error Boxes */
.success-box, .error-box {
    max-width: 900px;
    margin: 20px auto;
    padding: 20px;
    border-radius: 12px;
    text-align: center;
    font-weight: 600;
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.success-box {
    background: #e8f5e9;
    border: 3px solid #81c784;
    color: var(--primary);
}

.error-box {
    background: #ffebee;
    border: 3px solid #ef9a9a;
    color: var(--danger);
}

/* Form Section */
.action-section {
    background: linear-gradient(135deg, #f1f8f4 0%, #e8f5e9 100%);
    border-radius: 20px;
    padding: 35px;
    margin: 30px auto;
    border: 3px solid #4caf50;
    max-width: 600px;
}

.office-display {
    font-size: 24px;
    font-weight: 700;
    color: var(--primary);
    margin-bottom: 20px;
    padding: 15px;
    background: white;
    border-radius: 12px;
    border: 2px dashed #4caf50;
    text-align: center;
}

.office-display i {
    color: #4caf50;
    margin-right: 10px;
}

.generate-btn {
    background: linear-gradient(135deg, var(--primary-light) 0%, #4caf50 100%);
    color: white;
    border: none;
    border-radius: 12px;
    padding: 16px 40px;
    font-size: 18px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    box-shadow: var(--shadow-md);
    width: 100%;
    margin-top: 20px;
}

.generate-btn:hover {
    background: linear-gradient(135deg, var(--success) 0%, #66bb6a 100%);
    transform: translateY(-3px);
    box-shadow: var(--shadow-lg);
}

.generate-btn i {
    font-size: 18px;
}

/* Table Section */
.table-section {
    margin-top: 50px;
}

.table-section h2 {
    text-align: center;
    color: var(--primary);
    font-size: 28px;
    font-weight: 800;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
}

.table-section h2 i {
    font-size: 30px;
    color: #4caf50;
}

.table-wrapper {
    overflow-x: auto;
    border-radius: 12px;
    box-shadow: var(--shadow-md);
    background: white;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 16px;
    text-align: center;
    border-bottom: 1px solid #e0e0e0;
    font-size: 14px;
}

th {
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
    color: white;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-size: 13px;
}

tr:hover {
    background: #f1f8f4;
}

td {
    font-weight: 500;
    color: #333;
}

.code-cell {
    font-family: 'Courier New', monospace;
    font-weight: 700;
    color: #1565c0;
    font-size: 16px;
}

.office-cell {
    font-weight: 600;
    color: #555;
    text-align: left;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
}

.status-badge.used {
    background: #ffcdd2;
    color: var(--danger);
}

.status-badge.unused {
    background: #c8e6c9;
    color: var(--success);
}

.status-badge.expired {
    background: #ffe0b2;
    color: var(--warning);
}

.no-data {
    text-align: center;
    padding: 40px;
    color: #777;
    font-style: italic;
    font-size: 16px;
}

.no-data i {
    font-size: 48px;
    color: #ccc;
    margin-bottom: 15px;
    display: block;
}

/* Responsive */
@media (max-width: 768px) {
    .container {
        padding: 20px;
    }
    
    h1 {
        font-size: 28px;
        flex-direction: column;
    }
    
    .action-section {
        padding: 25px;
    }
    
    table {
        font-size: 12px;
    }
    
    th, td {
        padding: 10px 8px;
    }
}
</style>
</head>
<body>

<!-- Overlay -->
<div class="overlay" id="overlay" onclick="closeSidebar()"></div>

<!-- Hamburger Button -->
<button class="hamburger" id="hamburger" onclick="toggleSidebar()">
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
            <a href="admin_generate_code.php" class="nav-link active">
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
            <a href="settings.php" class="nav-link">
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

<!-- Main Content -->
<div class="container">
    

    <?php if ($success): ?>
        <div class="success-box"><?= $success ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error-box"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
    <?php endif; ?>

    <div class="action-section">
        <div class="office-display">
            <i class="fas fa-building"></i>
            Quality Assurance Office (QAO)
        </div>
        <form method="POST">
            <button type="submit" name="generate_code" class="generate-btn">
                <i class="fas fa-magic"></i> Generate New QAO Code
            </button>
        </form>
    </div>

    <div class="table-section">
        <h2><i class="fas fa-list-alt"></i> Generated QAO Codes</h2>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Office</th>
                        <th>Generated By</th>
                        <th>Status</th>
                        <th>Times Used</th>
                        <th>Created</th>
                        <th>Expires</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): 
                            $isExpired = $row['valid_until'] && strtotime($row['valid_until']) < time();
                            $isUsed = $row['times_used'] > 0;

                            if ($isUsed) {
                                $statusClass = 'used';
                                $statusText = 'Used';
                                $statusIcon = 'fa-check-circle';
                            } elseif ($isExpired) {
                                $statusClass = 'expired';
                                $statusText = 'Expired';
                                $statusIcon = 'fa-clock';
                            } else {
                                $statusClass = 'unused';
                                $statusText = 'Unused';
                                $statusIcon = 'fa-circle';
                            }
                        ?>
                            <tr>
                                <td class="code-cell"><?= htmlspecialchars($row['code']) ?></td>
                                <td class="office-cell"><?= htmlspecialchars($row['office_name']) ?></td>
                                <td><?= htmlspecialchars($row['generated_by'] ?? '—') ?></td>
                                <td>
                                    <span class="status-badge <?= $statusClass ?>">
                                        <i class="fas <?= $statusIcon ?>"></i> <?= $statusText ?>
                                    </span>
                                </td>
                                <td><?= $row['times_used'] ?: 0 ?></td>
                                <td><?= date('M d, Y h:i A', strtotime($row['valid_from'])) ?></td>
                                <td>
                                    <?php if ($row['valid_until']): ?>
                                        <?= date('M d, Y h:i A', strtotime($row['valid_until'])) ?>
                                        <?php if ($isExpired): ?>
                                            <br><small style="color: #f57c00;"><i class="fas fa-exclamation-triangle"></i> Expired</small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: #999;">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="no-data"><i class="fas fa-inbox"></i><br>No codes generated yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Sidebar Toggle Functions
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const hamburger = document.getElementById('hamburger');
    const overlay = document.getElementById('overlay');
    
    sidebar.classList.toggle('active');
    hamburger.classList.toggle('active');
    overlay.classList.toggle('active');
}

function closeSidebar() {
    const sidebar = document.getElementById('sidebar');
    const hamburger = document.getElementById('hamburger');
    const overlay = document.getElementById('overlay');
    
    sidebar.classList.remove('active');
    hamburger.classList.remove('active');
    overlay.classList.remove('active');
}

function confirmLogout() {
    if (confirm('Are you sure you want to logout?')) {
        window.location.href = 'logout.php';
    }
}

// Auto-refresh page every 60 seconds to update expired codes
setInterval(function() {
    location.reload();
}, 60000);
</script>

</body>
</html>