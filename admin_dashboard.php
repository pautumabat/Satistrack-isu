<?php
require_once "../db_satistrack.php";
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

// Fetch admin details
$admin_id = $_SESSION['admin_id'];
$admin_name = "Admin";
$admin_photo = "logo/default-avatar.png";

$stmt = $conn->prepare("SELECT username, face_image FROM admins WHERE admin_id = ?");
if ($stmt) {
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $admin_name = $row['username'];
        if (!empty($row['face_image']) && file_exists($row['face_image'])) {
            $admin_photo = $row['face_image'];
        }
    }
    $stmt->close();
}

// Get current date for filtering
$currentMonth = date('Y-m');
$today = date('Y-m-d');

// ==================== VISITORS PER DAY (THIS MONTH) ====================
$visitorsPerDay = [];
$stmt = $conn->prepare("
    SELECT DATE(submitted_at) as date, 
           COUNT(DISTINCT id) as count
    FROM survey_responses 
    WHERE DATE_FORMAT(submitted_at, '%Y-%m') = ?
    GROUP BY DATE(submitted_at)
    ORDER BY date ASC
");
$stmt->bind_param("s", $currentMonth);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $visitorsPerDay[] = $row;
}
$stmt->close();

// Total visitors today
$visitorsToday = 0;
$stmt = $conn->prepare("
    SELECT COUNT(DISTINCT id) as count
    FROM survey_responses 
    WHERE DATE(submitted_at) = ?
");
$stmt->bind_param("s", $today);
$stmt->execute();
$visitorsToday = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// ==================== TOTAL SURVEYS TAKEN (THIS MONTH) ====================
$totalSurveysTaken = 0;
$stmt = $conn->prepare("
    SELECT COUNT(DISTINCT id) as count
    FROM survey_responses 
    WHERE DATE_FORMAT(submitted_at, '%Y-%m') = ?
");
$stmt->bind_param("s", $currentMonth);
$stmt->execute();
$totalSurveysTaken = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// ==================== ACCESS CODE STATUS - FETCH ALL FROM DATABASE ====================
$totalCodes = 0;
$usedCodes = 0;
$unusedCodes = 0;
$expiredCodes = 0;

// Count total codes
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM survey_codes");
$stmt->execute();
$totalCodes = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Count used codes
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM survey_codes WHERE status = 'used'");
$stmt->execute();
$usedCodes = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// Count unused codes
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM survey_codes WHERE status = 'unused'");
$stmt->execute();
$unusedCodes = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// Count expired codes
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM survey_codes WHERE status = 'expired'");
$stmt->execute();
$expiredCodes = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// ==================== EXTRACT DATA FROM JSON answers_data ====================
function extractAnswersFromJSON($conn, $questionPattern, $excludeOffices = false) {
    $labels = [];
    $data = [];
    
    // Define unwanted responses to exclude
    $excludedResponses = [
        'Strongly Agree',
        'Agree', 
        'Neither Agree nor Disagree',
        'Disagree',
        'Strongly Disagree',
        'Very Satisfied',
        'Satisfied',
        'Neutral',
        'Dissatisfied',
        'Very Dissatisfied',
        'Yes',
        'No',
        'N/A',
        'n/a',
        'NA',
        'Excellent',
        'Good',
        'Fair',
        'Poor',
        'Very Poor',
        'Somewhat easy to see',
        'Helped very much',
        'Somewhat helped',
        'I know what a CC is but NOT see this posted in the office',
        'I know what a CC is and I saw this posted in the office',
        'I learned of the CC when I saw this posted in the office',
        'Easy to see',
        'Difficult to see'
    ];
    
    // Get all unique office names from the database for exclusion
    $officeNames = [];
    if ($excludeOffices) {
        $officeStmt = $conn->prepare("
            SELECT DISTINCT sr.answer_text 
            FROM survey_responses sr
            JOIN survey_questions sq ON sr.question_id = sq.question_id
            WHERE sq.question_text LIKE '%office%'
            AND sr.answer_text IS NOT NULL 
            AND sr.answer_text != ''
            AND sr.answer_text != '-- Select an option --'
        ");
        $officeStmt->execute();
        $officeResult = $officeStmt->get_result();
        while ($officeRow = $officeResult->fetch_assoc()) {
            $officeNames[] = trim($officeRow['answer_text']);
        }
        $officeStmt->close();
    }
    
    // Get all survey responses
    $stmt = $conn->prepare("SELECT answers_data FROM survey_responses WHERE answers_data IS NOT NULL");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $answerCounts = [];
    
    while ($row = $result->fetch_assoc()) {
        $answersData = json_decode($row['answers_data'], true);
        if ($answersData) {
            foreach ($answersData as $questionId => $answer) {
                // Get question text to match pattern
                $qStmt = $conn->prepare("SELECT question_text FROM survey_questions WHERE question_id = ?");
                $qStmt->bind_param("i", $questionId);
                $qStmt->execute();
                $qResult = $qStmt->get_result();
                $qData = $qResult->fetch_assoc();
                $qStmt->close();
                
                if ($qData && stripos($qData['question_text'], str_replace('%', '', $questionPattern)) !== false) {
                    $answerText = is_array($answer) ? implode(', ', $answer) : $answer;
                    $trimmedAnswer = trim($answerText);
                    
                    // Skip empty, default, numeric, and excluded responses
                    if ($answerText && 
                        $answerText != '' && 
                        $answerText != '-- Select an option --' &&
                        !is_numeric($answerText) &&
                        !in_array($trimmedAnswer, $excludedResponses)) {
                        
                        // Additional check: skip if answer is purely numeric (1-5 ratings)
                        if (!preg_match('/^[1-5]$/', $trimmedAnswer)) {
                            
                            // If excludeOffices is true, skip office names
                            if ($excludeOffices && in_array($trimmedAnswer, $officeNames)) {
                                continue;
                            }
                            
                            if (!isset($answerCounts[$answerText])) {
                                $answerCounts[$answerText] = 0;
                            }
                            $answerCounts[$answerText]++;
                        }
                    }
                }
            }
        }
    }
    $stmt->close();
    
    // Sort by count descending
    arsort($answerCounts);
    
    foreach ($answerCounts as $answer => $count) {
        $labels[] = htmlspecialchars($answer);
        $data[] = intval($count);
    }
    
    return [$labels, $data];
}

// Get all demographics from JSON - now with proper filtering
list($ageLabels, $ageData) = extractAnswersFromJSON($conn, 'age');
list($sexLabels, $sexData) = extractAnswersFromJSON($conn, 'sex');
list($regionLabels, $regionData) = extractAnswersFromJSON($conn, 'region');
list($clientTypeLabels, $clientTypeData) = extractAnswersFromJSON($conn, 'client');
list($officeLabels, $officeData) = extractAnswersFromJSON($conn, 'office');

// Service Availed - EXCLUDE office names from appearing here
list($serviceLabels, $serviceData) = extractAnswersFromJSON($conn, 'service', true);

// ==================== CITIZEN'S CHARTER DATA ====================
list($awarenessLabels, $awarenessData) = extractAnswersFromJSON($conn, 'awareness');
list($visibilityLabels, $visibilityData) = extractAnswersFromJSON($conn, 'CC');
list($helpLabels, $helpData) = extractAnswersFromJSON($conn, 'help');

// ==================== SERVICE SATISFACTION FROM JSON (ALL 9 QUESTIONS) ====================
$satisfactionQuestions = [
    'satisfied with the service' => 'I am satisfied with the service',
    'reasonable amount of time' => 'Reasonable time for transaction',
    'followed the transaction' => 'Office followed requirements/steps',
    'steps I needed' => 'Steps were easy and simple',
    'easily found information' => 'Easy to find information',
    'reasonable amount of fees' => 'Reasonable fees paid',
    'office was fair' => 'Office was fair to everyone',
    'treated courteously' => 'Treated courteously by staff',
    'got what I needed' => 'Got what I needed from office'
];

$satisfactionData = [];
$allAnswerOptions = [];

foreach ($satisfactionQuestions as $keyword => $questionLabel) {
    $stmt = $conn->prepare("SELECT answers_data FROM survey_responses WHERE answers_data IS NOT NULL");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $questionData = [];
    
    while ($row = $result->fetch_assoc()) {
        $answersData = json_decode($row['answers_data'], true);
        if ($answersData) {
            foreach ($answersData as $questionId => $answer) {
                // Get question text
                $qStmt = $conn->prepare("SELECT question_text FROM survey_questions WHERE question_id = ?");
                $qStmt->bind_param("i", $questionId);
                $qStmt->execute();
                $qResult = $qStmt->get_result();
                $qData = $qResult->fetch_assoc();
                $qStmt->close();
                
                if ($qData && stripos($qData['question_text'], $keyword) !== false) {
                    $answerText = is_array($answer) ? implode(', ', $answer) : $answer;
                    if ($answerText && $answerText != '') {
                        if (!isset($questionData[$answerText])) {
                            $questionData[$answerText] = 0;
                        }
                        $questionData[$answerText]++;
                        
                        if (!in_array($answerText, $allAnswerOptions)) {
                            $allAnswerOptions[] = $answerText;
                        }
                    }
                }
            }
        }
    }
    
    if (!empty($questionData)) {
        $satisfactionData[] = [
            'label' => $questionLabel,
            'data' => $questionData
        ];
    }
    $stmt->close();
}

// ==================== OFFICE PERFORMANCE ANALYTICS (ENHANCED) ====================
$officePerformance = [];

// Get all responses
$stmt = $conn->prepare("
    SELECT id, survey_code, answers_data, submitted_at
    FROM survey_responses 
    WHERE answers_data IS NOT NULL
    ORDER BY submitted_at DESC
");
$stmt->execute();
$result = $stmt->get_result();

$responsesByOffice = [];

while ($row = $result->fetch_assoc()) {
    $answersData = json_decode($row['answers_data'], true);
    if (!$answersData) continue;
    
    $officeName = null;
    $ratings = [];
    $positiveKeywords = ['Strongly Agree', 'Very Satisfied', 'Agree', 'Satisfied', 'Excellent', 'Good', 'Yes'];
    $negativeKeywords = ['Strongly Disagree', 'Very Dissatisfied', 'Disagree', 'Dissatisfied', 'Poor', 'Very Poor', 'No'];
    $neutralKeywords = ['Neither Agree nor Disagree', 'Neutral', 'Fair', 'Average'];
    
    $positiveCount = 0;
    $negativeCount = 0;
    $neutralCount = 0;
    
    foreach ($answersData as $questionId => $answer) {
        // Get question details
        $qStmt = $conn->prepare("SELECT question_text, question_type FROM survey_questions WHERE question_id = ?");
        $qStmt->bind_param("i", $questionId);
        $qStmt->execute();
        $qResult = $qStmt->get_result();
        $qData = $qResult->fetch_assoc();
        $qStmt->close();
        
        if (!$qData) continue;
        
        $questionText = $qData['question_text'];
        $answerText = is_array($answer) ? implode(', ', $answer) : $answer;
        
        // Extract office name
        if (stripos($questionText, 'office') !== false && !$officeName) {
            if ($answerText && $answerText != '' && $answerText != '-- Select an option --') {
                $officeName = $answerText;
            }
        }
        
        // Extract ratings (numeric 1-5)
        if (is_numeric($answer) && $answer >= 1 && $answer <= 5) {
            $ratings[] = intval($answer);
        }
        
        // Count positive/negative/neutral responses
        $classified = false;
        foreach ($positiveKeywords as $keyword) {
            if (stripos($answerText, $keyword) !== false) {
                $positiveCount++;
                $classified = true;
                break;
            }
        }
        
        if (!$classified) {
            foreach ($negativeKeywords as $keyword) {
                if (stripos($answerText, $keyword) !== false) {
                    $negativeCount++;
                    $classified = true;
                    break;
                }
            }
        }
        
        if (!$classified) {
            foreach ($neutralKeywords as $keyword) {
                if (stripos($answerText, $keyword) !== false) {
                    $neutralCount++;
                    break;
                }
            }
        }
    }
    
    if ($officeName && $officeName != '' && $officeName != '-- Select an option --') {
        if (!isset($responsesByOffice[$officeName])) {
            $responsesByOffice[$officeName] = [
                'count' => 0,
                'ratings' => [],
                'positive' => 0,
                'negative' => 0,
                'neutral' => 0
            ];
        }
        
        $responsesByOffice[$officeName]['count']++;
        $responsesByOffice[$officeName]['ratings'] = array_merge($responsesByOffice[$officeName]['ratings'], $ratings);
        $responsesByOffice[$officeName]['positive'] += $positiveCount;
        $responsesByOffice[$officeName]['negative'] += $negativeCount;
        $responsesByOffice[$officeName]['neutral'] += $neutralCount;
    }
}
$stmt->close();

// Calculate performance metrics
foreach ($responsesByOffice as $officeName => $data) {
    $avgRating = !empty($data['ratings']) ? array_sum($data['ratings']) / count($data['ratings']) : 0;
    $totalSentiment = $data['positive'] + $data['negative'] + $data['neutral'];
    $satisfactionRate = $totalSentiment > 0 ? round(($data['positive'] / $totalSentiment) * 100, 2) : 0;
    
    $officePerformance[] = [
        'office_name' => $officeName,
        'total_responses' => $data['count'],
        'positive_responses' => $data['positive'],
        'negative_responses' => $data['negative'],
        'neutral_responses' => $data['neutral'],
        'satisfaction_rate' => $satisfactionRate,
        'avg_rating' => $avgRating
    ];
}

// Sort by satisfaction rate (descending)
usort($officePerformance, function($a, $b) {
    if ($b['satisfaction_rate'] == $a['satisfaction_rate']) {
        return $b['total_responses'] - $a['total_responses'];
    }
    return $b['satisfaction_rate'] <=> $a['satisfaction_rate'];
});

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SatisTrack Analytics Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0"></script>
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
    --green-primary: #2e7d32;
    --green-light: #388e3c;
    --green-dark: #1b5e20;
  --success: #43a047;
    --warning: #f39c12;
    --danger: #e74c3c;
    --white: #ffffff;
    --text-primary: #2d3748;
    --text-secondary: #64748b;
    --border: #e2e8f0;
    --shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
    --shadow-md: 0 6px 20px rgba(0, 0, 0, 0.15);
    --shadow-lg: 0 12px 40px rgba(0, 0, 0, 0.2);
    --radius: 16px;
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
}
/* Sidebar Logo Container */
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
.main-content {
    padding: 30px;
    margin-left: 0;
    transition: margin-left 0.4s ease;
}

.admin-photo {
    width: 70px;
    height: 70px;
    border-radius: 50%;
    border: 4px solid var(--green-primary);
    box-shadow: 0 8px 20px rgba(46, 125, 50, 0.3);
}

.admin-info h1 {
    font-size: 32px;
    font-weight: 900;
    background: linear-gradient(135deg, var(--green-light) 0%, var(--green-primary) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.admin-info p {
    font-size: 15px;
    color: var(--green-primary);
    font-weight: 600;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 40px;
    margin-left: 70px;
}

.topbar-left {
    display: flex;
    align-items: center;
    gap: 20px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 28px;
    margin-bottom: 45px;
}

.card {
    background: white;
    padding: 35px;
    border-radius: 24px;
    box-shadow: var(--shadow);
    text-align: center;
    transition: all 0.4s ease;
    cursor: pointer;
    position: relative;
    overflow: hidden;
}

.card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 5px;
    background: linear-gradient(135deg, var(--green-light), var(--green-primary));
    transform: scaleX(0);
    transition: transform 0.4s ease;
}

.card:hover::before {
    transform: scaleX(1);
}

.card:hover {
    transform: translateY(-8px) scale(1.02);
}

.card .icon {
    font-size: 52px;
    width: 90px;
    height: 90px;
    margin: 0 auto 20px;
    background: linear-gradient(135deg, rgba(46, 125, 50, 0.15), rgba(56, 142, 60, 0.15));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.card .icon i {
    background: linear-gradient(135deg, var(--green-light), var(--green-primary));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.card h3 {
    font-size: 17px;
    font-weight: 700;
    color: var(--green-primary);
    text-transform: uppercase;
    margin-bottom: 10px;
}

.card p.stat {
    font-size: 42px;
    font-weight: 900;
    margin: 12px 0;
    background: linear-gradient(135deg, var(--green-light), var(--green-primary));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.code-breakdown {
    display: flex;
    gap: 15px;
    margin-top: 15px;
    justify-content: center;
}

.code-stat {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 10px 15px;
    background: #f8fafc;
    border-radius: 10px;
    border: 2px solid var(--border);
}

.code-stat.used { border-color: var(--success); }
.code-stat.unused { border-color: var(--green-primary); }
.code-stat.expired { border-color: var(--danger); }

.code-stat span:first-child {
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    color: var(--green-primary);
    margin-bottom: 5px;
}

.code-stat span:last-child {
    font-size: 20px;
    font-weight: 800;
}

.layer {
    margin-bottom: 55px;
}

.layer h2 {
    margin: 0 0 35px;
    color: var(--green-primary);
    font-size: 32px;
    font-weight: 900;
    text-align: center;
    text-shadow: 0 4px 12px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
    position: relative;
}

.layer h2::after {
    content: '';
    position: absolute;
    bottom: -15px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 5px;
    background: linear-gradient(135deg, var(--green-light), var(--green-primary));
    border-radius: 3px;
}

.charts-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
    gap: 35px;
}

.chart-box {
    background: white;
    padding: 35px;
    border-radius: 24px;
    box-shadow: var(--shadow);
    transition: all 0.4s ease;
}

.chart-box:hover {
    transform: translateY(-5px);
}

.chart-box h3 {
    margin-bottom: 28px;
    color: var(--green-primary);
    font-size: 20px;
    text-align: center;
    font-weight: 800;
    padding-bottom: 16px;
    border-bottom: 3px solid var(--border);
}

canvas {
    width: 100%!important;
    height: 380px!important;
}

.ranking-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    margin-top: 20px;
}

.ranking-table thead {
    background: linear-gradient(135deg, var(--green-primary), var(--green-light));
    color: white;
}

.ranking-table th {
    padding: 18px;
    text-align: left;
    font-weight: 700;
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.ranking-table th:first-child {
    border-top-left-radius: 12px;
    text-align: center;
    width: 80px;
}

.ranking-table th:last-child {
    border-top-right-radius: 12px;
}

.ranking-table td {
    padding: 16px 18px;
    border-bottom: 1px solid var(--border);
    font-size: 14px;
}

.ranking-table tbody tr {
    transition: all 0.3s ease;
    background: white;
}

.ranking-table tbody tr:hover {
    background: #f8fafc;
    transform: scale(1.01);
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}

.rank-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 45px;
    height: 45px;
    border-radius: 50%;
    font-weight: 900;
    font-size: 18px;
}

.rank-badge.rank-1 {
    background: linear-gradient(135deg, #FFD700, #FFA500);
    color: #fff;
    box-shadow: 0 4px 15px rgba(255, 215, 0, 0.4);
}

.rank-badge.rank-2 {
    background: linear-gradient(135deg, #C0C0C0, #A8A8A8);
    color: #fff;
    box-shadow: 0 4px 15px rgba(192, 192, 192, 0.4);
}

.rank-badge.rank-3 {
    background: linear-gradient(135deg, #CD7F32, #B8860B);
    color: #fff;
    box-shadow: 0 4px 15px rgba(205, 127, 50, 0.4);
}

.rank-badge.rank-other {
    background: linear-gradient(135deg, #e2e8f0, #cbd5e0);
    color: #2d3748;
    font-weight: 700;
}

.performance-badge {
    display: inline-block;
    padding: 6px 14px;
    border-radius: 20px;
    font-weight: 700;
    font-size: 13px;
}

.performance-badge.excellent {
    background: #d4edda;
    color: #155724;
}

.performance-badge.good {
    background: #d1ecf1;
    color: #0c5460;
}

.performance-badge.average {
    background: #fff3cd;
    color: #856404;
}

.performance-badge.poor {
    background: #f8d7da;
    color: #721c24;
}

.no-data {
    text-align: center;
    color: var(--text-secondary);
    padding: 70px 50px;
    font-style: italic;
    font-weight: 600;
}

.no-data i {
    font-size: 72px;
    color: var(--border);
    margin-bottom: 24px;
    display: block;
}

@media(max-width: 1024px) {
    .charts-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 768px) {
    .sidebar {
        width: 300px;
    }
    
    .main-content {
        margin-left: 0;
        padding: 28px;
    }
    
    .topbar {
        margin-left: 70px;
    }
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
            <a href="admin_dashboard.php" class="nav-link active">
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

<div class="main-content" id="mainContent">
    <header class="topbar">
        <div class="topbar-left">
            <img src="<?php echo htmlspecialchars($admin_photo); ?>" alt="Admin" class="admin-photo">
            <div class="admin-info">
                <h1>Welcome, <?php echo htmlspecialchars($admin_name); ?>!</h1>
                <p><i class="fas fa-chart-bar"></i> Analytics Dashboard - <?php echo date('F Y'); ?></p>
            </div>
        </div>
    </header>

    <!-- KEY METRICS -->
    <div class="layer">
        <h2><i class="fas fa-tachometer-alt"></i> Key Metrics</h2>
        <section class="cards">
            <div class="card">
                <div class="icon"><i class="fas fa-users"></i></div>
                <h3>Visitors Today</h3>
                <p class="stat"><?php echo number_format($visitorsToday); ?></p>
            </div>
            <div class="card">
                <div class="icon"><i class="fas fa-clipboard-check"></i></div>
                <h3>Surveys This Month</h3>
                <p class="stat"><?php echo number_format($totalSurveysTaken); ?></p>
            </div>
            <div class="card">
                <div class="icon"><i class="fas fa-ticket-alt"></i></div>
                <h3>Access Codes</h3>
                <p class="stat"><?php echo number_format($totalCodes); ?></p>
                <div class="code-breakdown">
                    <div class="code-stat used">
                        <span>Used</span>
                        <span><?php echo number_format($usedCodes); ?></span>
                    </div>
                    <div class="code-stat unused">
                        <span>Available</span>
                        <span><?php echo number_format($unusedCodes); ?></span>
                    </div>
                    <div class="code-stat expired">
                        <span>Expired</span>
                        <span><?php echo number_format($expiredCodes); ?></span>
                    </div>
                </div>
            </div>
        </section>
    </div>

<!-- OFFICE PERFORMANCE RANKING -->
<div class="layer">
    <h2><i class="fas fa-trophy"></i> Office Performance</h2>

    <?php if (!empty($officePerformance)): ?>
        <div class="chart-box">
            <table class="ranking-table">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Office Name</th>
                        <th>Total Responses</th>
                        <th>Performance</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($officePerformance as $index => $office): 
                    $rank = $index + 1;

                    // Ranking badge classes
                    $rankClass = ($rank == 1 ? 'rank-1' : ($rank == 2 ? 'rank-2' : ($rank == 3 ? 'rank-3' : 'rank-other')));

                    // SAFE fields with neutral added
                    $totalResponses = $office['total_responses'] ?? 0;
					$positiveCount = $office['positive_responses'] ?? 0;
					$negativeCount = $office['negative_responses'] ?? 0;
					$neutralCount = $office['neutral_responses'] ?? 0;

					// Calculate total sentiment responses
					$totalSentiment = $positiveCount + $negativeCount + $neutralCount;
                    
                    // Calculate percentages for the bar chart
                    if ($totalSentiment > 0) {
                        $negativePercent = round(($negativeCount / $totalSentiment) * 100, 1);
                        $neutralPercent = round(($neutralCount / $totalSentiment) * 100, 1);
                        $positivePercent = round(($positiveCount / $totalSentiment) * 100, 1);
                    } else {
                        $negativePercent = 0;
                        $neutralPercent = 0;
                        $positivePercent = 0;
                    }
                ?>
                    <tr>
                        <!-- Rank -->
                        <td style="text-align: center;">
                            <span class="rank-badge <?php echo $rankClass; ?>">
                                <?php 
                                if ($rank == 1) echo '<i class="fas fa-trophy"></i>';
                                elseif ($rank == 2) echo '<i class="fas fa-medal"></i>';
                                elseif ($rank == 3) echo '<i class="fas fa-award"></i>';
                                else echo $rank;
                                ?>
                            </span>
                        </td>

                        <!-- Office Name -->
                        <td><strong><?php echo htmlspecialchars($office['office_name']); ?></strong></td>

                        <!-- Total Responses -->
                        <td><?php echo number_format($totalResponses); ?></td>

                        <!-- PERFORMANCE COLUMN (DIVERGING BAR CHART) -->
                        <td style="width: 500px;">
                            <!-- Bar Chart Container -->
                            <div style="display:flex; width:100%; max-width: 100%; height:35px; background:#e0e0e0; border-radius:3px; overflow:hidden; margin-top:5px;">
                                <div style="width: <?php echo $negativePercent; ?>%; background:#FF6363; transition: width 0.3s ease;"></div>
                                <div style="width: <?php echo $neutralPercent; ?>%; background:#FFD66B; transition: width 0.3s ease;"></div>
                                <div style="width: <?php echo $positivePercent; ?>%; background:#2ecc71; transition: width 0.3s ease;"></div>
                            </div>
                            
                            <!-- Percentage Labels -->
                            <div style="font-size: 11px; color: #64748b; margin-top: 6px; display: flex; justify-content: space-between;">
                                <span style="color: #FF6363;">Negative: <?php echo $negativePercent; ?>%</span>
                                <span style="color: #FFD66B;">Neutral: <?php echo $neutralPercent; ?>%</span>
                                <span style="color: #2ecc71;">Positive: <?php echo $positivePercent; ?>%</span>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php else: ?>
        <div class="chart-box">
            <div class="no-data">
                <i class="fas fa-chart-bar"></i>
                <p>No office performance data available yet. Complete surveys to see rankings.</p>
            </div>
        </div>
    <?php endif; ?>
</div>


    <!-- CLIENT DEMOGRAPHICS -->
    <div class="layer">
        <h2><i class="fas fa-users"></i> Client Demographics</h2>
        <section class="charts-grid">
            <?php if (!empty($ageData)): ?>
            <div class="chart-box">
                <h3><i class="fas fa-birthday-cake"></i> Age Distribution</h3>
                <canvas id="ageChart"></canvas>
            </div>
            <?php endif; ?>

            <?php if (!empty($sexData)): ?>
            <div class="chart-box">
                <h3><i class="fas fa-venus-mars"></i> Gender Distribution</h3>
                <canvas id="sexChart"></canvas>
            </div>
            <?php endif; ?>

            <?php if (!empty($regionData)): ?>
            <div class="chart-box">
                <h3><i class="fas fa-map-marked-alt"></i> Regional Distribution</h3>
                <canvas id="regionChart"></canvas>
            </div>
            <?php endif; ?>

            <?php if (!empty($clientTypeData)): ?>
            <div class="chart-box">
                <h3><i class="fas fa-user-tag"></i> Client Type</h3>
                <canvas id="clientTypeChart"></canvas>
            </div>
            <?php endif; ?>

            <?php if (!empty($officeData)): ?>
            <div class="chart-box">
                <h3><i class="fas fa-building"></i> Office Visited</h3>
                <canvas id="officeChart"></canvas>
            </div>
            <?php endif; ?>

            <?php if (!empty($serviceData)): ?>
            <div class="chart-box">
                <h3><i class="fas fa-concierge-bell"></i> Service Availed</h3>
                <canvas id="serviceChart"></canvas>
            </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- CITIZEN'S CHARTER -->
    <div class="layer">
        <h2><i class="fas fa-file-contract"></i> Citizen's Charter </h2>
        <section class="charts-grid">
            <?php if (!empty($awarenessData)): ?>
            <div class="chart-box">
                <h3><i class="fas fa-lightbulb"></i> CC Awareness</h3>
                <canvas id="awarenessChart"></canvas>
            </div>
            <?php endif; ?>

            <?php if (!empty($visibilityData)): ?>
            <div class="chart-box">
                <h3><i class="fas fa-eye"></i> CC Visibility</h3>
                <canvas id="visibilityChart"></canvas>
            </div>
            <?php endif; ?>

            <?php if (!empty($helpData)): ?>
            <div class="chart-box">
                <h3><i class="fas fa-hands-helping"></i> CC Helpfulness</h3>
                <canvas id="helpChart"></canvas>
            </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- SERVICE SATISFACTION -->
    <div class="layer">
        <h2><i class="fas fa-smile-beam"></i> Service Satisfaction </h2>
        <section class="charts-grid" style="grid-template-columns: 1fr;">
            <?php if (!empty($satisfactionData)): ?>
            <div class="chart-box">
            
                <canvas id="satisfactionChart" style="height: 500px!important;"></canvas>
            </div>
            <?php else: ?>
            <div class="chart-box">
                <div class="no-data">
                    <i class="fas fa-chart-line"></i>
                    <p>No service satisfaction data available yet.</p>
                </div>
            </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<script>
Chart.register(ChartDataLabels);
Chart.defaults.font.family = 'Inter';
Chart.defaults.font.size = 13;
Chart.defaults.color = '#2d3748';

const colors = ['#16a085', '#1abc9c', '#27ae60', '#2ecc71', '#3498db', '#2980b9', '#9b59b6', '#8e44ad', '#f39c12', '#e67e22', '#e74c3c', '#c0392b'];

// Sidebar Toggle Functions
const hamburger = document.getElementById('hamburger');
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('overlay');
const mainContent = document.getElementById('mainContent');

hamburger.addEventListener('click', function() {
    sidebar.classList.toggle('active');
    hamburger.classList.toggle('active');
    overlay.classList.toggle('active');
});

overlay.addEventListener('click', function() {
    sidebar.classList.remove('active');
    hamburger.classList.remove('active');
    overlay.classList.remove('active');
});

// Chart creation with NO data labels
const createChart = (id, labels, data, type = 'doughnut') => {
    const ctx = document.getElementById(id);
    if (!ctx) return;
    
    new Chart(ctx, {
        type: type,
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: colors,
                borderColor: '#ffffff',
                borderWidth: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        font: { size: 14, weight: '700' }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.9)',
                    padding: 16,
                    titleFont: { size: 15, weight: 'bold' },
                    bodyFont: { size: 14 },
                    borderColor: '#16a085',
                    borderWidth: 2,
                    cornerRadius: 10
                },
                datalabels: {
                    display: false
                }
            }
        }
    });
};

const createBarChart = (id, labels, data, label, color) => {
    const ctx = document.getElementById(id);
    if (!ctx) return;
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: label,
                data: data,
                backgroundColor: color,
                borderColor: color,
                borderWidth: 2,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.9)',
                    padding: 16,
                    titleFont: { size: 15, weight: 'bold' },
                    bodyFont: { size: 14 },
                    borderColor: color,
                    borderWidth: 2,
                    cornerRadius: 10
                },
                datalabels: {
                    display: false
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: '#2d3748',
                        font: { size: 12, weight: '600' },
                        maxRotation: 45,
                        minRotation: 45
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0, 0, 0, 0.1)' },
                    ticks: {
                        color: '#64748b',
                        font: { size: 13, weight: '600' },
                        stepSize: 1
                    }
                }
            }
        }
    });
};

// Demographics Charts
<?php if (!empty($ageData)): ?>
createChart('ageChart', <?= json_encode($ageLabels) ?>, <?= json_encode($ageData) ?>, 'doughnut');
<?php endif; ?>

<?php if (!empty($sexData)): ?>
createChart('sexChart', <?= json_encode($sexLabels) ?>, <?= json_encode($sexData) ?>, 'pie');
<?php endif; ?>

<?php if (!empty($regionData)): ?>
createChart('regionChart', <?= json_encode($regionLabels) ?>, <?= json_encode($regionData) ?>, 'polarArea');
<?php endif; ?>

<?php if (!empty($clientTypeData)): ?>
createChart('clientTypeChart', <?= json_encode($clientTypeLabels) ?>, <?= json_encode($clientTypeData) ?>, 'doughnut');
<?php endif; ?>

<?php if (!empty($officeData)): ?>
createBarChart('officeChart', <?= json_encode($officeLabels) ?>, <?= json_encode($officeData) ?>, 'Responses', '#16a085');
<?php endif; ?>

<?php if (!empty($serviceData)): ?>
createBarChart('serviceChart', <?= json_encode($serviceLabels) ?>, <?= json_encode($serviceData) ?>, 'Responses', '#3498db');
<?php endif; ?>

// CC Charts
<?php if (!empty($awarenessData)): ?>
createChart('awarenessChart', <?= json_encode($awarenessLabels) ?>, <?= json_encode($awarenessData) ?>, 'doughnut');
<?php endif; ?>

<?php if (!empty($visibilityData)): ?>
createChart('visibilityChart', <?= json_encode($visibilityLabels) ?>, <?= json_encode($visibilityData) ?>, 'doughnut');
<?php endif; ?>

<?php if (!empty($helpData)): ?>
createChart('helpChart', <?= json_encode($helpLabels) ?>, <?= json_encode($helpData) ?>, 'doughnut');
<?php endif; ?>

// Combined Satisfaction Bar Chart (All 9 Questions)
<?php if (!empty($satisfactionData)): ?>
{
    const satisfactionData = <?= json_encode($satisfactionData) ?>;
    const allAnswerOptions = <?= json_encode($allAnswerOptions) ?>;
    
    const satisfactionColors = {
        'Strongly Agree': '#27ae60',
        'Agree': '#2ecc71',
        'Neither Agree nor Disagree': '#f39c12',
        'Disagree': '#e67e22',
        'Strongly Disagree': '#e74c3c',
        'Very Satisfied': '#27ae60',
        'Satisfied': '#2ecc71',
        'Neutral': '#f39c12',
        'Dissatisfied': '#e67e22',
        'Very Dissatisfied': '#e74c3c',
        'Yes': '#27ae60',
        'No': '#e74c3c'
    };
    
    const questionLabels = satisfactionData.map(q => q.label);
    
    const datasets = allAnswerOptions.map((option, index) => {
        const dataPoints = satisfactionData.map(q => q.data[option] || 0);
        const color = satisfactionColors[option] || colors[index % colors.length];
        
        return {
            label: option,
            data: dataPoints,
            backgroundColor: color,
            borderColor: color,
            borderWidth: 2,
            borderRadius: 8
        };
    });
    
    new Chart(document.getElementById('satisfactionChart'), {
        type: 'bar',
        data: {
            labels: questionLabels,
            datasets: datasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        padding: 20,
                        font: { size: 14, weight: '700' },
                        usePointStyle: true
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.9)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    titleFont: { size: 15, weight: 'bold' },
                    bodyFont: { size: 14 },
                    borderColor: '#16a085',
                    borderWidth: 2,
                    cornerRadius: 10,
                    padding: 16,
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: function(context) {
                            return `${context.dataset.label}: ${context.parsed.y} responses`;
                        }
                    }
                },
                datalabels: {
                    display: false
                }
            },
            scales: {
                x: {
                    stacked: false,
                    grid: { display: false },
                    ticks: {
                        color: '#2d3748',
                        font: { size: 12, weight: '600' }
                    }
                },
                y: {
                    stacked: false,
                    beginAtZero: true,
                    grid: { color: 'rgba(0, 0, 0, 0.1)' },
                    ticks: {
                        color: '#64748b',
                        font: { size: 13, weight: '600' },
                        stepSize: 1
                    }
                }
            },
            interaction: {
                mode: 'index',
                intersect: false
            }
        }
    });
}
<?php endif; ?>

// Animations
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        card.style.transition = 'all 0.6s ease';
        
        setTimeout(() => {
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 80 * index);
    });
    
    const chartBoxes = document.querySelectorAll('.chart-box');
    chartBoxes.forEach((box, index) => {
        box.style.opacity = '0';
        box.style.transition = 'opacity 0.6s ease';
        
        setTimeout(() => {
            box.style.opacity = '1';
        }, 100 * index);
    });
});

function confirmLogout() {
    if (confirm('Are you sure you want to logout?')) {
        window.location.href = 'logout.php';
    }
}

console.log('✅ Dashboard loaded successfully');
console.log('📊 Total surveys this month:', <?php echo $totalSurveysTaken; ?>);
console.log('👥 Visitors today:', <?php echo $visitorsToday; ?>);
console.log('🎫 Total codes:', <?php echo $totalCodes; ?>);
console.log('✅ Used codes:', <?php echo $usedCodes; ?>);
console.log('📝 Unused codes:', <?php echo $unusedCodes; ?>);
console.log('❌ Expired codes:', <?php echo $expiredCodes; ?>);
</script>

</body>
</html>