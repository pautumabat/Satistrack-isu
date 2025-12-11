<?php
session_start();
include "../ADMIN/db_satistrack.php";

// Handle sentiment update via AJAX
if (isset($_POST['update_sentiment'])) {
    $response_id = intval($_POST['response_id']);
    $sentiment = $_POST['sentiment'];
    
    $stmt = $conn->prepare("UPDATE survey_responses SET sentiment = ? WHERE id = ?");
    $stmt->bind_param("si", $sentiment, $response_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
    exit;
}

// Get report type and date parameters
$reportType = isset($_GET['report_type']) ? $_GET['report_type'] : 'month';
$selectedYear = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$selectedSemester = isset($_GET['semester']) ? intval($_GET['semester']) : 1;
$selectedOffice = isset($_GET['office']) ? $_GET['office'] : '';

// Calculate date ranges based on report type
switch ($reportType) {
    case 'semester':
        if ($selectedSemester == 1) {
            $startDate = "$selectedYear-01-01";
            $endDate = "$selectedYear-06-30";
            $reportPeriod = "First Semester $selectedYear (January - June)";
        } else {
            $startDate = "$selectedYear-07-01";
            $endDate = "$selectedYear-12-31";
            $reportPeriod = "Second Semester $selectedYear (July - December)";
        }
        break;
        
    case 'year':
        $startDate = "$selectedYear-01-01";
        $endDate = "$selectedYear-12-31";
        $reportPeriod = "Year $selectedYear";
        break;
        
    case 'month':
    default:
        $selectedMonth = isset($_GET['month']) ? intval($_GET['month']) : date('n');
        $startDate = "$selectedYear-" . str_pad($selectedMonth, 2, '0', STR_PAD_LEFT) . "-01";
        $endDate = date("Y-m-t", strtotime($startDate));
        $reportPeriod = date('F Y', strtotime($startDate));
        break;
}

// Get comparison period
switch ($reportType) {
    case 'semester':
        $prevYear = $selectedSemester == 1 ? $selectedYear - 1 : $selectedYear;
        $prevSem = $selectedSemester == 1 ? 2 : 1;
        if ($prevSem == 1) {
            $prevStartDate = "$prevYear-01-01";
            $prevEndDate = "$prevYear-06-30";
        } else {
            $prevStartDate = "$prevYear-07-01";
            $prevEndDate = "$prevYear-12-31";
        }
        $comparisonPeriod = $prevSem == 1 ? "First Semester $prevYear" : "Second Semester $prevYear";
        break;
        
    case 'year':
        $prevYear = $selectedYear - 1;
        $prevStartDate = "$prevYear-01-01";
        $prevEndDate = "$prevYear-12-31";
        $comparisonPeriod = "Year $prevYear";
        break;
        
    case 'month':
    default:
        $prevDate = date("Y-m-01", strtotime("-1 month", strtotime($startDate)));
        $prevStartDate = $prevDate;
        $prevEndDate = date("Y-m-t", strtotime($prevDate));
        $comparisonPeriod = date('F Y', strtotime($prevDate));
        break;
}

// Build WHERE clause for office filter
function buildWhereClause($startDate, $endDate, $office = '') {
    $where = "DATE(submitted_at) BETWEEN ? AND ?";
    if ($office) {
        $where .= " AND survey_code IN (
            SELECT survey_code FROM survey_responses 
            WHERE question_id IN (SELECT question_id FROM survey_questions WHERE question_text LIKE '%office%')
            AND answer_text LIKE ?
        )";
    }
    return $where;
}

function getParams($startDate, $endDate, $office = '') {
    $params = [$startDate, $endDate];
    if ($office) {
        $params[] = "%$office%";
    }
    return $params;
}

// Enhanced statistics function
function getStatistic($conn, $query, $params = []) {
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row ? $row : ['count' => 0];
}

// Core statistics for current period
$whereClause = buildWhereClause($startDate, $endDate, $selectedOffice);
$params = getParams($startDate, $endDate, $selectedOffice);

// Count unique survey submissions
$currentCount = getStatistic($conn, 
    "SELECT COUNT(DISTINCT survey_code) as count 
     FROM survey_responses WHERE $whereClause", 
    $params)['count'];

$prevParams = getParams($prevStartDate, $prevEndDate, $selectedOffice);
$previousCount = getStatistic($conn, 
    "SELECT COUNT(DISTINCT survey_code) as count 
     FROM survey_responses WHERE " . buildWhereClause($prevStartDate, $prevEndDate, $selectedOffice), 
    $prevParams)['count'];

// Calculate growth percentage
$growthPercent = $previousCount > 0 ? (($currentCount - $previousCount) / $previousCount) * 100 : 0;

// Extract structured data from answers_data JSON
function extractRatings($conn, $startDate, $endDate, $office = '') {
    $whereClause = buildWhereClause($startDate, $endDate, $office);
    $params = getParams($startDate, $endDate, $office);
    
    $stmt = $conn->prepare("
        SELECT answers_data 
        FROM survey_responses 
        WHERE $whereClause AND answers_data IS NOT NULL
        GROUP BY survey_code
    ");
    
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $ratings = [];
    while ($row = $result->fetch_assoc()) {
        $data = json_decode($row['answers_data'], true);
        if ($data) {
            foreach ($data as $questionId => $answer) {
                // Only includes numeric answers between 1-5
                if (is_numeric($answer) && $answer >= 1 && $answer <= 5) {
                    $ratings[] = intval($answer);
                }
            }
        }
    }
    
    return $ratings;
}

$currentRatings = extractRatings($conn, $startDate, $endDate, $selectedOffice);
$avgSatisfaction = !empty($currentRatings) ? array_sum($currentRatings) / count($currentRatings) : 0;

$prevRatings = extractRatings($conn, $prevStartDate, $prevEndDate, $selectedOffice);
$prevAvgSatisfaction = !empty($prevRatings) ? array_sum($prevRatings) / count($prevRatings) : 0;

// Rating distribution
function getRatingDistribution($ratings) {
    $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    foreach ($ratings as $rating) {
        if (isset($dist[$rating])) {
            $dist[$rating]++;
        }
    }
    return $dist;
}

$ratingDist = getRatingDistribution($currentRatings);

// ==================== OFFICE PERFORMANCE ANALYTICS (ENHANCED) ====================
$officeSummary = [];

// Get all responses
$officeStmt = $conn->prepare("
    SELECT id, survey_code, answers_data, submitted_at
    FROM survey_responses 
    WHERE DATE(submitted_at) BETWEEN ? AND ?
        AND answers_data IS NOT NULL
    ORDER BY submitted_at DESC
");
$officeStmt->bind_param("ss", $startDate, $endDate);
$officeStmt->execute();
$result = $officeStmt->get_result();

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
        
        // Apply office filter if selected
        if ($selectedOffice && $officeName && stripos($officeName, $selectedOffice) === false) {
            continue 2; // Skip this entire response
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
                'neutral' => 0,
                'comments' => 0
            ];
        }
        
        $responsesByOffice[$officeName]['count']++;
        $responsesByOffice[$officeName]['ratings'] = array_merge($responsesByOffice[$officeName]['ratings'], $ratings);
        $responsesByOffice[$officeName]['positive'] += $positiveCount;
        $responsesByOffice[$officeName]['negative'] += $negativeCount;
        $responsesByOffice[$officeName]['neutral'] += $neutralCount;
    }
}
$officeStmt->close();

// Calculate performance metrics
foreach ($responsesByOffice as $officeName => $data) {
    $avgRating = !empty($data['ratings']) ? array_sum($data['ratings']) / count($data['ratings']) : 0;
    $totalSentiment = $data['positive'] + $data['negative'] + $data['neutral'];
    $satisfactionRate = $totalSentiment > 0 ? round(($data['positive'] / $totalSentiment) * 100, 2) : 0;
    
    $officeSummary[] = [
        'office' => $officeName,
        'total_responses' => $data['count'],
        'avg_rating' => $avgRating,
        'positive_count' => $data['positive'],
        'negative_count' => $data['negative'],
        'neutral_count' => $data['neutral'],
        'satisfaction_rate' => $satisfactionRate
    ];
}

// Sort by satisfaction rate (descending)
usort($officeSummary, function($a, $b) {
    if ($b['satisfaction_rate'] == $a['satisfaction_rate']) {
        return $b['total_responses'] - $a['total_responses'];
    }
    return $b['satisfaction_rate'] <=> $a['satisfaction_rate'];
});

// Trend data - FIXED: Handle empty results
$dailyTrend = [];
if ($reportType == 'month') {
    $stmt = $conn->prepare("
        SELECT DATE(submitted_at) as date, 
               COUNT(DISTINCT survey_code) as count 
        FROM survey_responses 
        WHERE $whereClause
        GROUP BY DATE(submitted_at) 
        ORDER BY date ASC
    ");
} else {
    $stmt = $conn->prepare("
        SELECT DATE_FORMAT(submitted_at, '%Y-%U') as week, 
               MIN(DATE(submitted_at)) as date,
               COUNT(DISTINCT survey_code) as count 
        FROM survey_responses 
        WHERE $whereClause
        GROUP BY DATE_FORMAT(submitted_at, '%Y-%U') 
        ORDER BY week ASC
    ");
}

$types = str_repeat('s', count($params));
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

while($row = $result->fetch_assoc()) {
    $dailyTrend[] = $row;
}

// Feedback/Suggestions Analysis
$suggestionsCount = 0;
$positiveFeedbackCount = 0;
$negativeFeedbackCount = 0;
$unclassifiedFeedbackCount = 0;

// Get all responses with answers_data
$feedbackStmt = $conn->prepare("
    SELECT DISTINCT sr.id, sr.survey_code, sr.answers_data, sr.sentiment, sr.submitted_at
    FROM survey_responses sr
    WHERE DATE(sr.submitted_at) BETWEEN ? AND ?
    AND sr.answers_data IS NOT NULL
    GROUP BY sr.survey_code
    ORDER BY sr.submitted_at DESC
");

$feedbackStmt->bind_param("ss", $startDate, $endDate);
$feedbackStmt->execute();
$feedbackResult = $feedbackStmt->get_result();

$allFeedbackData = [];

while ($row = $feedbackResult->fetch_assoc()) {
    $answersData = json_decode($row['answers_data'], true);
    if (!$answersData) continue;
    
    // Initialize variables
    $officeName = null;
    $serviceName = null;
    $feedbackText = null;
    
    foreach ($answersData as $questionId => $answer) {
        $answerText = is_array($answer) ? implode(', ', $answer) : $answer;
        
        // Question 582: Office/College Providing the Service
        if ($questionId == 582) {
            if ($answerText && $answerText != '' && $answerText != '-- Select an option --') {
                $officeName = $answerText;
            }
        }
        
        // Question 583: Nature of Service
        if ($questionId == 583) {
            if ($answerText && $answerText != '' && $answerText != '-- Select an option --') {
                $serviceName = $answerText;
            }
        }
        
        // Question 596: Comments and Suggestions
        if ($questionId == 596) {
            if ($answerText && strlen($answerText) > 10) {
                $feedbackText = $answerText;
            }
        }
    }
    
    // Apply office filter if selected
    if ($selectedOffice && $officeName && stripos($officeName, $selectedOffice) === false) {
        continue;
    }
    
    // Only count if there's actual feedback text
    if ($feedbackText) {
        $suggestionsCount++;
        
        if ($row['sentiment'] == 'positive') {
            $positiveFeedbackCount++;
        } elseif ($row['sentiment'] == 'negative') {
            $negativeFeedbackCount++;
        } else {
            $unclassifiedFeedbackCount++;
        }
        
        $allFeedbackData[] = [
            'id' => $row['id'],
            'survey_code' => $row['survey_code'],
            'office' => $officeName ?: 'Not specified',
            'service' => $serviceName ?: 'Not specified',
            'suggestions' => $feedbackText,
            'sentiment' => $row['sentiment'],
            'submitted_at' => $row['submitted_at']
        ];
    }
}

// Group feedback by sentiment
$positiveFeedback = array_filter($allFeedbackData, function($item) {
    return $item['sentiment'] == 'positive';
});

$negativeFeedback = array_filter($allFeedbackData, function($item) {
    return $item['sentiment'] == 'negative';
});

$unclassifiedFeedback = array_filter($allFeedbackData, function($item) {
    return empty($item['sentiment']) || $item['sentiment'] == '';
});

// Apply filter for display
$feedbackFilter = isset($_GET['feedback_filter']) ? $_GET['feedback_filter'] : 'all';

if ($feedbackFilter == 'positive') {
    $feedbackList = $positiveFeedback;
} elseif ($feedbackFilter == 'negative') {
    $feedbackList = $negativeFeedback;
} elseif ($feedbackFilter == 'unclassified') {
    $feedbackList = $unclassifiedFeedback;
} else {
    $feedbackList = $allFeedbackData;
}



// CSV Export - Complete detailed report
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Complete_Survey_Report_' . str_replace(' ', '_', $reportPeriod) . '.csv');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Header
    fputcsv($output, ['ISABELA STATE UNIVERSITY - ECHAGUE']);
    fputcsv($output, ['COMPREHENSIVE SURVEY ANALYTICS REPORT']);
    fputcsv($output, ['SATISTRACK SYSTEM']);
    fputcsv($output, []);
    fputcsv($output, ['Report Period:', $reportPeriod]);
    if ($selectedOffice) {
        fputcsv($output, ['Filtered by Office:', $selectedOffice]);
    }
    fputcsv($output, ['Report Generated:', date('F d, Y h:i:s A')]);
    fputcsv($output, []);
    fputcsv($output, ['========================================']);
    fputcsv($output, []);
    
    // Executive Summary
    fputcsv($output, ['EXECUTIVE SUMMARY']);
    fputcsv($output, []);
    fputcsv($output, ['Metric', 'Value']);
    fputcsv($output, ['Total Survey Responses', number_format($currentCount)]);
    fputcsv($output, ['Average Satisfaction Score', number_format($avgSatisfaction, 2) . '/5.0']);
    fputcsv($output, ['Total Feedback Comments', number_format($suggestionsCount)]);
    fputcsv($output, ['Positive Feedback', number_format($positiveFeedbackCount)]);
    fputcsv($output, ['Negative Feedback', number_format($negativeFeedbackCount)]);
    fputcsv($output, ['Unclassified Feedback', number_format($unclassifiedFeedbackCount)]);
    fputcsv($output, []);
    fputcsv($output, ['========================================']);
    fputcsv($output, []);
    
    // Complete Individual Survey Responses with ALL columns
    fputcsv($output, ['COMPLETE SURVEY RESPONSES']);
    fputcsv($output, []);
    
    // Get ALL survey questions to build headers
    $headerQuery = $conn->query("
        SELECT question_id, question_text, question_order 
        FROM survey_questions 
        ORDER BY question_order ASC
    ");
    
    $questionHeaders = [];
    $questionIds = [];
    while ($q = $headerQuery->fetch_assoc()) {
        $questionHeaders[] = $q['question_text'];
        $questionIds[$q['question_id']] = $q['question_text'];
    }
    
    // Create header row with question texts as columns
    fputcsv($output, array_merge(['Response No.', 'Survey Code', 'Date & Time'], $questionHeaders));
    
    // Get all unique survey submissions with answers_data
    $allResponses = $conn->prepare("
        SELECT survey_code, answers_data, submitted_at
        FROM survey_responses
        WHERE DATE(submitted_at) BETWEEN ? AND ?
        AND answers_data IS NOT NULL
        " . ($selectedOffice ? "AND survey_code IN (
            SELECT DISTINCT sr2.survey_code 
            FROM survey_responses sr2
            WHERE sr2.answers_data IS NOT NULL
            AND JSON_SEARCH(sr2.answers_data, 'one', ?, NULL, '$.*') IS NOT NULL
        )" : "") . "
        GROUP BY survey_code
        ORDER BY submitted_at DESC
    ");
    
    if ($selectedOffice) {
        $officePattern = "%$selectedOffice%";
        $allResponses->bind_param("sss", $startDate, $endDate, $officePattern);
    } else {
        $allResponses->bind_param("ss", $startDate, $endDate);
    }
    
    $allResponses->execute();
    $allResponsesResult = $allResponses->get_result();
    
    $responseNum = 1;
    while ($response = $allResponsesResult->fetch_assoc()) {
        $surveyCode = $response['survey_code'];
        $submittedAt = date('M d, Y h:i A', strtotime($response['submitted_at']));
        
        // Decode the answers_data JSON
        $answersData = json_decode($response['answers_data'], true);
        
        if (!$answersData) {
            continue; // Skip if JSON is invalid
        }
        
        // Start building the row
        $row = [
            $responseNum,
            $surveyCode,
            $submittedAt
        ];
        
        // Add answers for each question in the correct order
        foreach ($questionIds as $qId => $qText) {
            if (isset($answersData[$qId])) {
                $answer = $answersData[$qId];
                
                // Handle array answers (multi-select checkboxes)
                if (is_array($answer)) {
                    $row[] = implode(', ', $answer);
                } else {
                    $row[] = $answer;
                }
            } else {
                $row[] = ''; // Empty if no answer for this question
            }
        }
        
        fputcsv($output, $row);
        $responseNum++;
    }
    
    fputcsv($output, []);
    fputcsv($output, ['========================================']);
    fputcsv($output, []);
    
    // Office Performance Summary
    if (!empty($officeSummary)) {
        fputcsv($output, ['OFFICE PERFORMANCE SUMMARY']);
        fputcsv($output, []);
        fputcsv($output, ['Office', 'Total Responses', 'Avg Rating', 'Positive', 'Negative', 'Neutral', 'Satisfaction Rate %']);
        
        foreach ($officeSummary as $office) {
            fputcsv($output, [
                $office['office'],
                $office['total_responses'],
                number_format($office['avg_satisfaction'], 2),
                $office['positive_count'],
                $office['negative_count'],
                $office['neutral_count'],
                $office['satisfaction_rate']
            ]);
        }
        
        fputcsv($output, []);
        fputcsv($output, ['========================================']);
        fputcsv($output, []);
    }
    
    // Feedback by Sentiment
    fputcsv($output, ['POSITIVE FEEDBACK']);
    fputcsv($output, []);
    fputcsv($output, ['Office', 'Service', 'Comment', 'Date']);
    foreach ($positiveFeedback as $feedback) {
        fputcsv($output, [
            $feedback['office'],
            $feedback['service'],
            $feedback['suggestions'],
            date('M d, Y h:i A', strtotime($feedback['submitted_at']))
        ]);
    }
    fputcsv($output, []);
    
    fputcsv($output, ['NEGATIVE FEEDBACK']);
    fputcsv($output, []);
    fputcsv($output, ['Office', 'Service', 'Comment', 'Date']);
    foreach ($negativeFeedback as $feedback) {
        fputcsv($output, [
            $feedback['office'],
            $feedback['service'],
            $feedback['suggestions'],
            date('M d, Y h:i A', strtotime($feedback['submitted_at']))
        ]);
    }
    fputcsv($output, []);
    
    fputcsv($output, ['UNCLASSIFIED FEEDBACK']);
    fputcsv($output, []);
    fputcsv($output, ['Office', 'Service', 'Comment', 'Date']);
    foreach ($unclassifiedFeedback as $feedback) {
        fputcsv($output, [
            $feedback['office'],
            $feedback['service'],
            $feedback['suggestions'],
            date('M d, Y h:i A', strtotime($feedback['submitted_at']))
        ]);
    }
    
    fputcsv($output, []);
    fputcsv($output, ['========================================']);
    fputcsv($output, ['END OF REPORT']);
    fputcsv($output, ['Generated By:', isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'System Administrator']);
    fputcsv($output, ['Generated On:', date('F d, Y h:i:s A')]);
    
    fclose($output);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Enhanced Survey Reports & Analytics - SatisTrack</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #2e7d32;
            --primary-dark: #1b5e20;
            --primary-light: #4caf50;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --dark: #1e293b;
            --light: #f8fafc;
            --border: #e2e8f0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
            color: var(--text-dark);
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

        /* Sidebar */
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
            justify-content: center;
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
            font-size: 20px;
            font-weight: 900;
            text-align: center;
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


        .main-content {
			padding: 30px;
			margin-left: 0;
			transition: margin-left 0.4s ease;
		}

        .filter-section {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.08);
        }

        .filter-controls {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .form-group label {
            font-weight: 600;
            color: var(--dark);
            font-size: 13px;
            display: block;
            margin-bottom: 8px;
        }

        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
        }

        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
        }

        .btn {
            background: linear-gradient(135deg, #388e3c 0%, #2e7d32 100%);
            color: #ffffff;
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            font-size: 14px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(46, 125, 50, 0.3);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }

        .btn-secondary:hover {
            box-shadow: 0 8px 20px rgba(245, 158, 11, 0.3);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 35px rgba(0,0,0,0.12);
        }

        .stat-value {
            font-size: 36px;
            font-weight: 900;
            color: var(--dark);
            margin-bottom: 8px;
        }

        .stat-label {
            font-size: 13px;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
        }

        .stat-trend {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 700;
            padding: 6px 12px;
            border-radius: 20px;
            margin-top: 10px;
        }

        .trend-positive {
            background: #d1fae5;
            color: #065f46;
        }

        .trend-negative {
            background: #fee2e2;
            color: #991b1b;
        }

        .section-card {
            background: white;
            border-radius: 20px;
            padding: 35px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.08);
        }

        .section-title {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary-dark);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
		
		canvas {
			width: 100%!important;
			height: 380px!important;
		}


        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
			table-layout: fixed; /* forces columns to stay inside container */
        }

        .data-table thead tr {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        }

        .data-table th {
            padding: 8px 10px;
			text-align: left;
			color: white;
			font-weight: 700;
			font-size: 12px;
			text-transform: uppercase;
			letter-spacing: 0.5px;
        }
		
		.data-table th:first child{
			border-top-left-radius: 12px;
			text-align: center;
			width: 80px;
		}
		
		.data-table th:first child{
			border-top-right-radius: 12px;
		}

        .data-table td {
             padding: 8px 10px;
			border-bottom: 1px solid var(--border);
			font-size: 14px;
        }
		
		.data-table tbody tr: {
			transition: all 0.3s ease;
			background: white;
		}

        .data-table tbody tr:hover {
           background: #f8fafc;
			transform: scale(1.01);
			box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        .feedback-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .tab-btn {
            padding: 12px 24px;
            border: 2px solid var(--border);
            background: white;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .tab-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .feedback-group {
            margin-bottom: 40px;
        }

        .feedback-group-title {
            font-size: 20px;
            font-weight: 800;
            color: var(--primary-dark);
            margin-bottom: 20px;
            padding: 15px 20px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .feedback-group-title.positive {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
        }

        .feedback-group-title.negative {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
        }

        .feedback-group-title.unclassified {
            background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%);
            color: #3730a3;
        }

        .feedback-item {
            background: #fafafa;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 12px;
            border-left: 4px solid var(--border);
            transition: all 0.3s ease;
        }

        .feedback-item:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transform: translateX(5px);
        }

        .feedback-item.positive {
            border-left-color: var(--success);
            background: #f0fdf4;
        }

        .feedback-item.negative {
            border-left-color: var(--danger);
            background: #fef2f2;
        }

        .feedback-item.minimized {
            padding: 15px 20px;
        }

        .feedback-item.minimized .feedback-text {
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 0;
        }

        .feedback-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 12px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .feedback-meta {
            font-size: 12px;
            color: #64748b;
            font-weight: 600;
        }

        .feedback-text {
            color: var(--dark);
            line-height: 1.7;
            margin-bottom: 15px;
            font-style: italic;
        }

        .sentiment-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px solid rgba(0,0,0,0.05);
            transition: opacity 0.3s ease, transform 0.3s ease;
        }

        .sentiment-btn {
            padding: 8px 20px;
            border: 2px solid transparent;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s ease;
            background: white;
        }

        .sentiment-btn.positive {
            color: #065f46;
            border-color: #10b981;
        }

        .sentiment-btn.positive:hover {
            background: #10b981;
            color: white;
        }

        .sentiment-btn.negative {
            color: #991b1b;
            border-color: #ef4444;
        }

        .sentiment-btn.negative:hover {
            background: #ef4444;
            color: white;
        }

        .sentiment-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .sentiment-badge.positive {
            background: #d1fae5;
            color: #065f46;
        }

        .sentiment-badge.negative {
            background: #fee2e2;
            color: #991b1b;
        }

        .chart-container {
            position: relative;
            height: 350px;
            margin-top: 20px;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }

        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            display: inline-block;
        }

        .badge-excellent {
            background: #d1fae5;
            color: #065f46;
        }

        .badge-good {
            background: #dbeafe;
            color: #1e40af;
        }

        .badge-average {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-poor {
            background: #fee2e2;
            color: #991b1b;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #94a3b8;
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        @media print {
            .sidebar,
            .filter-section,
            .sentiment-buttons,
            .btn,
            .no-print {
                display: none !important;
            }
            .main-content {
                margin-left: 0;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
            .charts-grid {
                grid-template-columns: 1fr;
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
            <a href="surveys.php" class="nav-link ">
                <i class="fas fa-clipboard-list"></i>
                <span>Surveys</span>
            </a>
            <a href="reports.php" class="nav-link active">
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
<main class="main-content">
    <!-- Filter Section -->
    <div class="filter-section no-print">
        <h2 style="font-size: 20px; font-weight: 800; color: var(--primary-dark); margin-bottom: 20px;">
            <i class="fas fa-filter"></i> Report Filters
        </h2>
        <form method="GET" action="">
            <div class="filter-controls">
                <div class="form-group">
                    <label>Report Type</label>
                    <select name="report_type" id="report_type" onchange="toggleFields()">
                        <option value="month" <?php echo $reportType == 'month' ? 'selected' : ''; ?>>Monthly</option>
                        <option value="semester" <?php echo $reportType == 'semester' ? 'selected' : ''; ?>>Semester</option>
                        <option value="year" <?php echo $reportType == 'year' ? 'selected' : ''; ?>>Yearly</option>
                    </select>
                </div>
                
                <div class="form-group" id="yearField">
                    <label>Year</label>
                    <select name="year" id="year">
                        <?php foreach ($availableYears as $year): ?>
                            <option value="<?php echo $year; ?>" <?php echo $year == $selectedYear ? 'selected' : ''; ?>>
                                <?php echo $year; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group" id="monthField" style="display: <?php echo $reportType == 'month' ? 'block' : 'none'; ?>;">
                    <label>Month</label>
                    <select name="month">
                        <?php for($m = 1; $m <= 12; $m++): 
                            $selected = (isset($_GET['month']) && $_GET['month'] == $m) || (!isset($_GET['month']) && $m == date('n'));
                        ?>
                            <option value="<?php echo $m; ?>" <?php echo $selected ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div class="form-group" id="semesterField" style="display: <?php echo $reportType == 'semester' ? 'block' : 'none'; ?>;">
                    <label>Semester</label>
                    <select name="semester">
                        <option value="1" <?php echo $selectedSemester == 1 ? 'selected' : ''; ?>>First</option>
                        <option value="2" <?php echo $selectedSemester == 2 ? 'selected' : ''; ?>>Second</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Office (Optional)</label>
                    <select name="office">
                        <option value="">All Offices</option>
                        <?php foreach ($availableOffices as $office): ?>
                            <option value="<?php echo htmlspecialchars($office); ?>" <?php echo $office == $selectedOffice ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($office); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </form>
    </div>

    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 30px; flex-wrap: wrap; gap: 20px;">
        <div>
            <h1 style="font-size: 36px; font-weight: 900; color: var(--primary-dark);">Survey Analytics</h1>
            <p style="color: #64748b; font-weight: 600;">
                <?php echo $reportPeriod; ?>
                <?php if ($selectedOffice): ?>
                    <span style="color: var(--primary);"> • <?php echo htmlspecialchars($selectedOffice); ?></span>
                <?php endif; ?>
            </p>
        </div>
        <div style="display: flex; gap: 12px;" class="no-print">
            <button class="btn btn-secondary" onclick="exportToPDF()">
                <i class="fas fa-file-pdf"></i> Export PDF
            </button>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'csv'])); ?>" class="btn">
                <i class="fas fa-file-csv"></i> CSV Report
            </a>
        </div>
    </div>

    <div id="reportContent">
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo number_format($currentCount); ?></div>
                <div class="stat-label">Total Responses</div>
                <div class="stat-trend <?php echo $growthPercent >= 0 ? 'trend-positive' : 'trend-negative'; ?>">
                    <i class="fas fa-<?php echo $growthPercent >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                    <?php echo abs(number_format($growthPercent, 1)); ?>% vs previous
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-value"><?php echo number_format($avgSatisfaction, 2); ?></div>
                <div class="stat-label">Avg Satisfaction Score</div>
                <div class="stat-trend <?php echo $avgSatisfaction >= $prevAvgSatisfaction ? 'trend-positive' : 'trend-negative'; ?>">
                    <i class="fas fa-star"></i>
                    Out of 5.0
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-value"><?php echo number_format($suggestionsCount); ?></div>
                <div class="stat-label">Feedback Comments</div>
                <div style="display: flex; gap: 8px; margin-top: 10px; flex-wrap: wrap;">
                    <span class="sentiment-badge positive">
                        <i class="fas fa-thumbs-up"></i> <?php echo $positiveFeedbackCount; ?>
                    </span>
                    <span class="sentiment-badge negative">
                        <i class="fas fa-thumbs-down"></i> <?php echo $negativeFeedbackCount; ?>
                    </span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-value"><?php echo number_format(count($officeSummary)); ?></div>
                <div class="stat-label">Offices Serviced</div>
                <div class="stat-trend" style="background: #e0e7ff; color: #3730a3;">
                    <i class="fas fa-building"></i>
                    Total offices
                </div>
            </div>
        </div>

        <!-- Office Performance Summary -->
        <div class="section-card">
		<h2 class="section-title"><i class="fas fa-building"></i>Office Performance Summary</h2>

    <?php if (empty($officeSummary)): ?>
        <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <p>No data available for the selected period.</p>
        </div>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Office</th>
                    <th>Responses</th>
                    <th>Performance</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($officeSummary as $office): 
                    $positive = $office['positive_count'] ?? 0;
					$neutral = $office['neutral_count'] ?? 0;
					$negative = $office['negative_count'] ?? 0;
					$total = max($positive + $neutral + $negative, 1); // avoid division by zero

					// Calculate percentages
					$positivePercent = ($positive / $total) * 100;
					$neutralPercent = ($neutral / $total) * 100;
					$negativePercent = ($negative / $total) * 100;

					// Ensure they sum to exactly 100% by adjusting the largest component
					$sum = $positivePercent + $neutralPercent + $negativePercent;
					$diff = 100 - $sum;

					// Add the difference to the largest value
					if ($positivePercent >= $neutralPercent && $positivePercent >= $negativePercent) {
						$positivePercent += $diff;
					} elseif ($neutralPercent >= $negativePercent) {
						$neutralPercent += $diff;
					} else {
						$negativePercent += $diff;
					}

					// Round for display
					$positivePercent = round($positivePercent, 1);
					$neutralPercent = round($neutralPercent, 1);
					$negativePercent = round($negativePercent, 1);

                    $rating = $office['avg_satisfaction'] ?? 0;
                ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($office['office']); ?></strong></td>
                        <td><?php echo number_format($office['total_responses']); ?></td>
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
    <?php endif; ?>
</div>


        <!-- Charts -->
        <div class="charts-grid">
            <div class="section-card">
                <h3 class="section-title" style="font-size: 18px;">
                    <i class="fas fa-chart-line"></i>
                    Response Trend
                </h3>
                <div class="chart-container">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>

            <div class="section-card">
                <h3 class="section-title" style="font-size: 18px;">
                    <i class="fas fa-star"></i>
                    Rating Distribution
                </h3>
                <div class="chart-container">
                    <canvas id="satisfactionChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Feedback & Comments Section -->
        <div class="section-card">
            <h2 class="section-title">
                <i class="fas fa-comments"></i>
                Feedback & Comments Analysis
            </h2>

            <div class="feedback-tabs no-print">
                <button class="tab-btn <?php echo $feedbackFilter == 'all' ? 'active' : ''; ?>" 
                        onclick="window.location.href='?<?php echo http_build_query(array_merge($_GET, ['feedback_filter' => 'all'])); ?>'">
                    <i class="fas fa-list"></i> All (<?php echo $suggestionsCount; ?>)
                </button>
                <button class="tab-btn <?php echo $feedbackFilter == 'positive' ? 'active' : ''; ?>" 
                        onclick="window.location.href='?<?php echo http_build_query(array_merge($_GET, ['feedback_filter' => 'positive'])); ?>'">
                    <i class="fas fa-thumbs-up"></i> Positive (<?php echo $positiveFeedbackCount; ?>)
                </button>
                <button class="tab-btn <?php echo $feedbackFilter == 'negative' ? 'active' : ''; ?>" 
                        onclick="window.location.href='?<?php echo http_build_query(array_merge($_GET, ['feedback_filter' => 'negative'])); ?>'">
                    <i class="fas fa-thumbs-down"></i> Negative (<?php echo $negativeFeedbackCount; ?>)
                </button>
                <button class="tab-btn <?php echo $feedbackFilter == 'unclassified' ? 'active' : ''; ?>" 
                        onclick="window.location.href='?<?php echo http_build_query(array_merge($_GET, ['feedback_filter' => 'unclassified'])); ?>'">
                    <i class="fas fa-question-circle"></i> Unclassified (<?php echo $unclassifiedFeedbackCount; ?>)
                </button>
            </div>

            <?php if ($feedbackFilter == 'all'): ?>
                <!-- Positive Feedback Group -->
                <?php if (!empty($positiveFeedback)): ?>
                <div class="feedback-group">
                    <div class="feedback-group-title positive">
                        <i class="fas fa-thumbs-up"></i>
                        Positive Feedback (<?php echo count($positiveFeedback); ?>)
                    </div>
                    <?php foreach ($positiveFeedback as $feedback): ?>
                        <div class="feedback-item positive minimized">
                            <div class="feedback-header">
                                <div style="flex: 1;">
                                    <strong style="color: var(--primary-dark); font-size: 14px; display: block; margin-bottom: 4px;">
                                        <i class="fas fa-building" style="color: var(--primary);"></i> 
                                        <?php echo htmlspecialchars($feedback['office']); ?>
                                    </strong>
                                    <div class="feedback-meta">
                                        <i class="fas fa-concierge-bell" style="color: var(--info);"></i> 
                                        <?php echo htmlspecialchars($feedback['service']); ?>
                                    </div>
                                </div>
                                <span class="sentiment-badge positive">
                                    <i class="fas fa-thumbs-up"></i>
                                    Positive
                                </span>
                            </div>
                            <div class="feedback-text">
                                "<?php echo htmlspecialchars($feedback['suggestions']); ?>"
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Negative Feedback Group -->
                <?php if (!empty($negativeFeedback)): ?>
                <div class="feedback-group">
                    <div class="feedback-group-title negative">
                        <i class="fas fa-thumbs-down"></i>
                        Negative Feedback (<?php echo count($negativeFeedback); ?>)
                    </div>
                    <?php foreach ($negativeFeedback as $feedback): ?>
                        <div class="feedback-item negative minimized">
                            <div class="feedback-header">
                                <div style="flex: 1;">
                                    <strong style="color: var(--primary-dark); font-size: 14px; display: block; margin-bottom: 4px;">
                                        <i class="fas fa-building" style="color: var(--primary);"></i> 
                                        <?php echo htmlspecialchars($feedback['office']); ?>
                                    </strong>
                                    <div class="feedback-meta">
                                        <i class="fas fa-concierge-bell" style="color: var(--info);"></i> 
                                        <?php echo htmlspecialchars($feedback['service']); ?>
                                    </div>
                                </div>
                                <span class="sentiment-badge negative">
                                    <i class="fas fa-thumbs-down"></i>
                                    Negative
                                </span>
                            </div>
                            <div class="feedback-text">
                                "<?php echo htmlspecialchars($feedback['suggestions']); ?>"
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Unclassified Feedback Group -->
                <?php if (!empty($unclassifiedFeedback)): ?>
                <div class="feedback-group">
                    <div class="feedback-group-title unclassified">
                        <i class="fas fa-question-circle"></i>
                        Unclassified Feedback (<?php echo count($unclassifiedFeedback); ?>)
                    </div>
                    <?php foreach ($unclassifiedFeedback as $feedback): ?>
                        <div class="feedback-item" data-feedback-id="<?php echo $feedback['id']; ?>">
                            <div class="feedback-header">
                                <div style="flex: 1;">
                                    <strong style="color: var(--primary-dark); font-size: 14px; display: block; margin-bottom: 4px;">
                                        <i class="fas fa-building" style="color: var(--primary);"></i> 
                                        <?php echo htmlspecialchars($feedback['office']); ?>
                                    </strong>
                                    <div class="feedback-meta">
                                        <i class="fas fa-concierge-bell" style="color: var(--info);"></i> 
                                        <?php echo htmlspecialchars($feedback['service']); ?>
                                    </div>
                                </div>
                            </div>
                            <div class="feedback-text">
                                "<?php echo htmlspecialchars($feedback['suggestions']); ?>"
                            </div>
                            <div class="sentiment-buttons">
                                <button class="sentiment-btn positive" 
                                        onclick="updateSentiment(<?php echo $feedback['id']; ?>, 'positive', this)">
                                    <i class="fas fa-thumbs-up"></i> Positive
                                </button>
                                <button class="sentiment-btn negative" 
                                        onclick="updateSentiment(<?php echo $feedback['id']; ?>, 'negative', this)">
                                    <i class="fas fa-thumbs-down"></i> Negative
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Filtered View -->
                <?php if (empty($feedbackList)): ?>
                    <div class="empty-state">
                        <i class="fas fa-comment-slash"></i>
                        <p>No feedback comments found for this filter.</p>
                    </div>
                <?php else: ?>
                    <div id="feedbackList">
                        <?php foreach ($feedbackList as $feedback): 
                            $sentimentClass = '';
                            if ($feedback['sentiment'] == 'positive') {
                                $sentimentClass = 'positive';
                            } elseif ($feedback['sentiment'] == 'negative') {
                                $sentimentClass = 'negative';
                            }
                            $isClassified = !empty($feedback['sentiment']);
                        ?>
                            <div class="feedback-item <?php echo $sentimentClass; ?> <?php echo $isClassified ? 'minimized' : ''; ?>" data-feedback-id="<?php echo $feedback['id']; ?>">
                                <div class="feedback-header">
                                    <div style="flex: 1;">
                                        <strong style="color: var(--primary-dark); font-size: 16px; display: block; margin-bottom: 8px;">
                                            <i class="fas fa-building" style="color: var(--primary);"></i> 
                                            <?php echo htmlspecialchars($feedback['office']); ?>
                                        </strong>
                                        <div class="feedback-meta" style="margin-bottom: 8px;">
                                            <i class="fas fa-concierge-bell" style="color: var(--info);"></i> 
                                            <strong>Service:</strong> <?php echo htmlspecialchars($feedback['service']); ?>
                                        </div>
                                        <div class="feedback-meta">
                                            <i class="fas fa-calendar" style="color: var(--warning);"></i> 
                                            <?php echo date('M d, Y h:i A', strtotime($feedback['submitted_at'])); ?>
                                        </div>
                                    </div>
                                    <?php if ($feedback['sentiment']): ?>
                                        <span class="sentiment-badge <?php echo $feedback['sentiment']; ?>">
                                            <i class="fas fa-<?php echo $feedback['sentiment'] == 'positive' ? 'thumbs-up' : 'thumbs-down'; ?>"></i>
                                            <?php echo ucfirst($feedback['sentiment']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="feedback-text">
                                    "<?php echo htmlspecialchars($feedback['suggestions']); ?>"
                                </div>
                                
                                <?php if (!$feedback['sentiment']): ?>
                                <div class="sentiment-buttons">
                                    <button class="sentiment-btn positive" 
                                            onclick="updateSentiment(<?php echo $feedback['id']; ?>, 'positive', this)">
                                        <i class="fas fa-thumbs-up"></i> Positive
                                    </button>
                                    <button class="sentiment-btn negative" 
                                            onclick="updateSentiment(<?php echo $feedback['id']; ?>, 'negative', this)">
                                        <i class="fas fa-thumbs-down"></i> Negative
                                    </button>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
    
function confirmLogout() {
    if (confirm('Are you sure you want to logout?')) {
        window.location.href = 'logout.php';
    }
}
// Sidebar Functions
const hamburger = document.getElementById('hamburger');
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('overlay');

hamburger.addEventListener('click', function() {
    sidebar.classList.toggle('active');
    overlay.classList.toggle('active');
    hamburger.classList.toggle('active');
});

overlay.addEventListener('click', function() {
    sidebar.classList.remove('active');
    overlay.classList.remove('active');
    hamburger.classList.remove('active');
});

function toggleFields() {
    const reportType = document.getElementById('report_type').value;
    document.getElementById('monthField').style.display = reportType === 'month' ? 'block' : 'none';
    document.getElementById('semesterField').style.display = reportType === 'semester' ? 'block' : 'none';
    document.getElementById('yearField').style.display = reportType !== 'month' ? 'block' : 'none';
}

function updateSentiment(responseId, sentiment, buttonElement) {
    const feedbackItem = buttonElement.closest('.feedback-item');
    const sentimentButtons = feedbackItem.querySelector('.sentiment-buttons');
    
    fetch('', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `update_sentiment=1&response_id=${responseId}&sentiment=${sentiment}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update styling
            feedbackItem.classList.remove('positive', 'negative');
            feedbackItem.classList.add(sentiment, 'minimized');
            
            // Create or update sentiment badge
            let badge = feedbackItem.querySelector('.sentiment-badge');
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'sentiment-badge';
                feedbackItem.querySelector('.feedback-header').appendChild(badge);
            }
            
            badge.className = `sentiment-badge ${sentiment}`;
            badge.innerHTML = `<i class="fas fa-${sentiment === 'positive' ? 'thumbs-up' : 'thumbs-down'}"></i> ${sentiment.charAt(0).toUpperCase() + sentiment.slice(1)}`;
            
            // Hide the sentiment buttons with smooth transition
            sentimentButtons.style.opacity = '0';
            sentimentButtons.style.transform = 'translateY(-10px)';
            
            setTimeout(() => {
                sentimentButtons.style.display = 'none';
            }, 300);
            
            // Show success message temporarily
            const successMsg = document.createElement('div');
            successMsg.style.cssText = 'padding: 10px 20px; background: #d1fae5; color: #065f46; border-radius: 8px; margin-top: 10px; font-weight: 600; text-align: center; animation: fadeIn 0.3s ease;';
            successMsg.innerHTML = '<i class="fas fa-check-circle"></i> Sentiment classified successfully!';
            feedbackItem.appendChild(successMsg);
            
            setTimeout(() => {
                successMsg.style.opacity = '0';
                successMsg.style.transition = 'opacity 0.3s ease';
                setTimeout(() => {
                    successMsg.remove();
                    // Reload to update groups
                    window.location.reload();
                }, 300);
            }, 1500);
        } else {
            alert('Failed to update sentiment. Please try again.');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    });
}

function exportToPDF() {
    const element = document.getElementById('reportContent');
    const opt = {
        margin: 0.5,
        filename: 'Survey_Report_<?php echo str_replace(' ', '_', $reportPeriod); ?>.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true },
        jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' }
    };
    
    // Show loading
    const loadingMsg = document.createElement('div');
    loadingMsg.style.cssText = 'position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px 50px; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.3); z-index: 10000; font-weight: 700; font-size: 18px;';
    loadingMsg.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating PDF...';
    document.body.appendChild(loadingMsg);
    
    html2pdf().set(opt).from(element).save().then(() => {
        loadingMsg.remove();
    });
}

// Chart.js Configuration
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = '#64748b';

const primaryColor = 'rgba(46, 125, 50, 1)';
const ratingColors = ['#ef4444', '#fb7185', '#f59e0b', '#3b82f6', '#10b981'];

// Trend Chart
const trendData = <?php echo json_encode($dailyTrend); ?>;
const trendLabels = trendData.map(d => {
    const date = new Date(d.date);
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
});
const trendCounts = trendData.map(d => parseInt(d.count));

new Chart(document.getElementById('trendChart'), {
    type: 'line',
    data: {
        labels: trendLabels,
        datasets: [{
            label: 'Responses',
            data: trendCounts,
            backgroundColor: 'rgba(46, 125, 50, 0.1)',
            borderColor: primaryColor,
            borderWidth: 3,
            pointBackgroundColor: primaryColor,
            pointRadius: 5,
            tension: 0.4,
            fill: true,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 } }
        },
        plugins: {
            legend: { display: false }
        }
    }
});

// Rating Distribution Chart
const ratingDist = <?php echo json_encode(array_reverse($ratingDist, true)); ?>;
new Chart(document.getElementById('satisfactionChart'), {
    type: 'doughnut',
    data: {
        labels: ["5 Stars", "4 Stars", "3 Stars", "2 Stars", "1 Star"],
        datasets: [{
            data: Object.values(ratingDist),
            backgroundColor: ratingColors,
            borderWidth: 3,
            borderColor: '#fff',
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'right' }
        }
    }
    
});
</script>

</body>
</html>