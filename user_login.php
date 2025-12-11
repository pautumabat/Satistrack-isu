<?php
session_start();
include "db_satistrack.php";

$error = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $survey_code = trim($_POST["survey_code"] ?? "");
    $responseKey = $_POST['g-recaptcha-response'] ?? '';

    // Google reCAPTCHA Secret Key
    $secretKey = "6Ldsh_ErAAAAAAkO-o53ODIXpLZDblsrkhvFYLef";
    $userIP = $_SERVER['REMOTE_ADDR'];

    // Verify reCAPTCHA
    $ch = curl_init("https://www.google.com/recaptcha/api/siteverify");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, [
        'secret' => $secretKey,
        'response' => $responseKey,
        'remoteip' => $userIP
    ]);
    $verifyResponse = curl_exec($ch);
    curl_close($ch);

    if (!$verifyResponse) {
        $error = "Unable to verify reCAPTCHA. Please check your internet connection.";
    } else {
        $responseData = json_decode($verifyResponse);

        if (empty($responseData->success) || !$responseData->success) {
            $error = "Please complete the reCAPTCHA verification.";
        } else {
            if (!empty($survey_code)) {
                // Check if code exists and is valid
                $stmt = $conn->prepare("
                    SELECT * FROM survey_codes 
                    WHERE code = ? 
                    AND is_used = 0 
                    AND (expires_at IS NULL OR expires_at > NOW())
                ");
                $stmt->bind_param("s", $survey_code);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result && $result->num_rows > 0) {
                    $code_data = $result->fetch_assoc();
                    
                    // Set expiration to 5 minutes from now if not already set
                    if ($code_data['expires_at'] === null) {
                        $expires_at = date('Y-m-d H:i:s', strtotime('+5 minutes'));
                        $update_expiry = $conn->prepare("UPDATE survey_codes SET expires_at = ? WHERE code = ?");
                        $update_expiry->bind_param("ss", $expires_at, $survey_code);
                        $update_expiry->execute();
                        $update_expiry->close();
                    }
                    
                    // Mark code as used
                    $update_stmt = $conn->prepare("UPDATE survey_codes SET is_used = 1, used_at = NOW() WHERE code = ?");
                    $update_stmt->bind_param("s", $survey_code);
                    $update_stmt->execute();
                    $update_stmt->close();
                    
                    // Get the first active survey
                    $survey_stmt = $conn->prepare("SELECT survey_id FROM surveys WHERE status = 'active' LIMIT 1");
                    $survey_stmt->execute();
                    $survey_result = $survey_stmt->get_result();
                    
                    if ($survey_result && $survey_result->num_rows > 0) {
                        $survey_row = $survey_result->fetch_assoc();
                        $survey_id = $survey_row['survey_id'];
                        
                        // Save session data
                        $_SESSION["survey_code"] = $survey_code;
                        $_SESSION["office_name"] = $code_data['office_name']; 
                        $_SESSION["survey_id"] = $survey_id;
                        $_SESSION["survey_authenticated"] = true;

                        // Redirect to take survey
                        header("Location: take_survey.php?id=" . $survey_id);
                        exit;
                    } else {
                        $error = "No active surveys available at the moment.";
                    }
                    $survey_stmt->close();
                } else {
                    $error = "Invalid, expired, or already used survey code.";
                }
                $stmt->close();
            } else {
                $error = "Please enter your survey code.";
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
<title>Survey Login - SatisTrack</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<style>
/* Reset & Root */
* { margin:0; padding:0; box-sizing:border-box; }
:root {
    --primary:#006400; --primary-light:#228B22; --primary-dark:#004d00;
    --secondary:#32CD32; --accent:#00FF7F;
    --success:#10B981; --error:#EF4444; --warning:#F59E0B;
    --text-dark:#1f2937; --text-light:#6b7280; --white:#ffffff;
}
body {
    font-family:'Inter', sans-serif;
    background: linear-gradient(135deg, #388e3c 0%, #2e7d32 100%);
    min-height:100vh;
    display:flex; align-items:center; justify-content:center;
    padding:20px;
}
.container {
    width:100%; max-width:1100px;
    background:white; border-radius:24px;
    overflow:hidden; box-shadow:0 20px 60px rgba(0,100,0,0.2);
    display:grid; grid-template-columns:1.2fr 1fr; min-height:650px;
    animation:fadeIn 0.6s ease;
}
@keyframes fadeIn { from{opacity:0;transform:scale(0.95);} to{opacity:1;transform:scale(1);} }

/* Form Section */
.form-section{padding:50px 45px; display:flex; flex-direction:column; justify-content:center;}
.logo-header{text-align:center;margin-bottom:35px;}
.logo-icon-wrapper{width:80px;height:80px;margin:0 auto 20px;background:linear-gradient(135deg,var(--primary),var(--primary-light));border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 8px 25px rgba(0,100,0,0.3);}
.logo-icon-wrapper img{width:100%;height:100%;object-fit:cover;border-radius:50%;}
.logo-icon-wrapper i{font-size:40px;color:white;}
.logo-header h1{font-size:28px;font-weight:800;color:var(--primary-dark);margin-bottom:5px;}
.logo-header p{font-size:14px;color:var(--text-light);}
.form-title{font-size:22px;font-weight:700;color:var(--text-dark);margin-bottom:8px;}
.form-subtitle{font-size:14px;color:var(--text-light);margin-bottom:30px;}
.alert{padding:14px 18px;border-radius:10px;margin-bottom:20px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;animation:slideIn 0.5s ease;}
.alert.error{background:#FEE2E2;color:var(--error);border:2px solid #FCA5A5;}
.alert.success{background:#D1FAE5;color:var(--success);border:2px solid #6EE7B7;}
@keyframes slideIn { from{opacity:0;transform:translateX(-20px);} to{opacity:1;transform:translateX(0);} }
.form-group{margin-bottom:20px;}
.form-label{display:flex;align-items:center;gap:8px;font-size:14px;font-weight:600;color:var(--text-dark);margin-bottom:8px;}
.form-label i{color:var(--primary); font-size:16px;}
.input-wrapper{position:relative; display:flex; align-items:center; background:#f8f9fa; border-radius:12px; border:2px solid #e5e7eb; transition:all 0.3s ease;}
.input-wrapper:focus-within{border-color:var(--primary); box-shadow:0 0 0 4px rgba(0,100,0,0.1); background:white;}
.input-icon{padding:0 16px; color:var(--text-light); font-size:18px; transition:all 0.3s ease;}
.input-wrapper:focus-within .input-icon{color:var(--primary);}
.form-input,.form-select{flex:1; padding:14px 16px 14px 0; border:none; outline:none; background:transparent; font-size:15px; color:var(--text-dark); font-family:inherit;}
.form-input::placeholder{color:var(--text-light);}
.form-select{appearance:none; cursor:pointer; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%23006400'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 16px center; background-size:20px; padding-right:48px;}
.captcha-wrapper{margin:24px 0; display:flex; justify-content:center; padding:15px; background:#f8f9fa; border-radius:12px;}
.btn-submit{width:100%;padding:15px;border:none;border-radius:12px;background:linear-gradient(135deg,var(--primary),var(--primary-light));color:white;font-size:16px;font-weight:600;cursor:pointer;transition:all 0.3s ease;box-shadow:0 8px 20px rgba(0,100,0,0.25);display:flex;align-items:center;justify-content:center;gap:10px;font-family:inherit;}
.btn-submit:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 12px 30px rgba(0,100,0,0.35);}
.btn-submit:active:not(:disabled){transform:translateY(0);}
.btn-submit:disabled{opacity:0.6;cursor:not-allowed;}

/* QR Section */
.qr-section{background:linear-gradient(135deg,var(--primary) 0%,var(--primary-dark) 100%);padding:50px 40px;display:flex;flex-direction:column;justify-content:center;align-items:center;color:white;position:relative;overflow:hidden;}
.qr-section::before{content:'';position:absolute;top:-50%;left:-50%;width:200%;height:200%;background:radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);background-size:50px 50px;}
.qr-content{position:relative; z-index:2; text-align:center;}
.qr-title{font-size:24px;font-weight:700;margin-bottom:15px; display:flex;align-items:center;justify-content:center;gap:10px;}
.qr-title i{font-size:28px;}
.qr-subtitle{font-size:15px; opacity:0.9;margin-bottom:35px; line-height:1.6;}
.qr-code-box{background:white;padding:25px;border-radius:20px; display:inline-block;box-shadow:0 15px 40px rgba(0,0,0,0.3);margin-bottom:25px;}
.qr-code{width:220px;height:220px;border-radius:12px;}
.qr-instructions{background:rgba(255,255,255,0.15);backdrop-filter:blur(10px);padding:20px;border-radius:12px;margin-top:20px;}
.qr-instructions p{font-size:13px;margin-bottom:12px;display:flex;align-items:center;gap:10px;}
.qr-instructions p i{font-size:18px;opacity:0.9;}
.qr-instructions p:last-child{margin-bottom:0;}

/* Responsive */
@media(max-width:968px){.container{grid-template-columns:1fr;max-width:500px;}.qr-section{padding:40px 30px;}.form-section{padding:40px 30px;}.qr-code-box{padding:20px;}.qr-code{width:180px;height:180px;}}
@media(max-width:640px){body{padding:10px;}.form-title{font-size:20px;}.logo-header h1{font-size:24px;}.captcha-wrapper{transform:scale(0.9);padding:10px;}}
</style>
</head>
<body>
<div class="container">
    <!-- Left Form -->
    <div class="form-section">
        <div class="logo-header">
            <div class="logo-icon-wrapper">
                <img src="admin/logo/isu.png" alt="ISU Logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"/>
                <i class="fas fa-poll" style="display:none;"></i>
            </div>
            <h1>SatisTrack</h1>
            <p>Client Satisfaction Survey System</p>
        </div>

        <h2 class="form-title">Access Survey</h2>
        <p class="form-subtitle">Enter your access code to begin</p>

        <?php if (!empty($error)): ?>
        <div class="alert error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <form method="POST" id="surveyForm">
            <div class="form-group">
                <label class="form-label" for="survey_code"><i class="fas fa-key"></i> Survey Access Code</label>
                <div class="input-wrapper">
                    <i class="fas fa-hashtag input-icon"></i>
                    <input type="text" id="survey_code" name="survey_code" class="form-input" placeholder="Enter your survey code (e.g., ACC-K7P2)" required autocomplete="off">
                </div>
            </div>

            <div class="captcha-wrapper">
                <div class="g-recaptcha" data-sitekey="6Ldsh_ErAAAAADsvRJXsCfRxaZxleo_63PiKDLez"></div>
            </div>

            <button type="submit" class="btn-submit"><i class="fas fa-arrow-right"></i> Access Survey</button>
        </form>
    </div>

    <!-- Right QR -->
    <div class="qr-section">
        <div class="qr-content">
            <h2 class="qr-title"><i class="fas fa-qrcode"></i> Quick Access</h2>
            <p class="qr-subtitle">Scan this QR code with your mobile device for instant access to the survey</p>
            <div class="qr-code-box">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/survey_login.php'); ?>" 
                     alt="Survey QR Code" class="qr-code">
            </div>
            <div class="qr-instructions">
                <p><i class="fas fa-mobile-alt"></i> Open your camera app</p>
                <p><i class="fas fa-camera"></i> Point at the QR code</p>
                <p><i class="fas fa-hand-pointer"></i> Tap the notification to open</p>
            </div>
        </div>
    </div>
</div>
</body>
</html>
<?php __halt_compiler(); ?>
/* ✅ CSS from your original design is preserved (no change) */
