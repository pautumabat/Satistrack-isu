<?php
session_start();
require_once "../ADMIN/db_satistrack.php";

if (!isset($_GET['id'])) {
    header('Location: surveys.php');
    exit;
}

$survey_id = intval($_GET['id']);

// Get survey details
$stmt = $conn->prepare("
    SELECT 
        survey_id,
        title,
        description,
        data_privacy_text,
        created_at,
        updated_at,
        status
    FROM surveys 
    WHERE survey_id = ?
");

$stmt->bind_param("i", $survey_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: surveys.php?error=Survey not found');
    exit;
}

$survey = $result->fetch_assoc();

// Get survey questions
$stmt = $conn->prepare("
    SELECT 
        question_id,
        question_text,
        question_type,
        options,
        is_required,
        question_order
    FROM survey_questions 
    WHERE survey_id = ?
    ORDER BY question_order ASC, question_id ASC
");

$stmt->bind_param("i", $survey_id);
$stmt->execute();
$questions_result = $stmt->get_result();

$questions = [];
while ($question = $questions_result->fetch_assoc()) {
    if ($question['options']) {
        $question['options'] = json_decode($question['options'], true);
    } else {
        $question['options'] = [];
    }
    $questions[] = $question;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Survey - <?php echo htmlspecialchars($survey['title']); ?></title>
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
            --primary-light: #4caf50;
            --primary-dark: #1b5e20;
            --text-dark: #1e293b;
            --text-light: #64748b;
            --border: #e2e8f0;
            --bg-light: #f8fafc;
            --shadow-sm: 0 2px 8px rgba(0,0,0,0.08);
            --shadow-md: 0 4px 16px rgba(0,0,0,0.12);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
            color: var(--text-dark);
            min-height: 100vh;
            padding: 40px 20px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 24px;
            background: white;
            border: 2px solid var(--border);
            border-radius: 12px;
            color: var(--text-dark);
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            margin-bottom: 30px;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
        }

        .back-button:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            transform: translateX(-5px);
        }

        .survey-container {
            background: white;
            border-radius: 24px;
            padding: 50px;
            box-shadow: var(--shadow-md);
            position: relative;
            overflow: hidden;
        }

        .survey-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: linear-gradient(90deg, var(--primary) 0%, var(--primary-light) 100%);
        }

        .survey-header {
            text-align: center;
            padding-bottom: 40px;
            border-bottom: 3px solid var(--primary);
            margin-bottom: 40px;
        }

        .survey-title {
            font-size: 36px;
            font-weight: 900;
            color: var(--primary-dark);
            margin-bottom: 15px;
            line-height: 1.2;
        }

        .survey-description {
            font-size: 18px;
            color: var(--text-light);
            line-height: 1.7;
            max-width: 700px;
            margin: 0 auto;
        }

        .survey-meta {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--text-light);
            font-size: 14px;
        }

        .meta-item i {
            color: var(--primary);
            font-size: 16px;
        }

        .question-block {
            background: var(--bg-light);
            border-radius: 16px;
            padding: 35px;
            margin-bottom: 30px;
            border-left: 5px solid var(--primary);
            transition: all 0.3s ease;
        }

        .question-block:hover {
            box-shadow: var(--shadow-sm);
            transform: translateX(5px);
        }

        .question-header {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 25px;
        }

        .question-number {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary) 100%);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            font-size: 16px;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(46, 125, 50, 0.3);
        }

        .question-text {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-dark);
            line-height: 1.5;
            flex: 1;
        }

        .question-required {
            color: #e74c3c;
            font-size: 20px;
            margin-left: 5px;
        }

        .question-type-badge {
            display: inline-block;
            padding: 4px 12px;
            background: white;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            color: var(--primary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 8px;
        }

        .options-container {
            padding-left: 55px;
        }

        .option-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 16px 20px;
            margin-bottom: 12px;
            background: white;
            border-radius: 12px;
            border: 2px solid var(--border);
            transition: all 0.3s ease;
        }

        .option-item:hover {
            border-color: var(--primary);
            transform: translateX(8px);
            box-shadow: var(--shadow-sm);
        }

        .option-radio,
        .option-checkbox {
            width: 22px;
            height: 22px;
            flex-shrink: 0;
            cursor: not-allowed;
        }

        .option-label {
            font-size: 16px;
            color: var(--text-dark);
            font-weight: 500;
        }

        .text-input-preview {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-size: 16px;
            font-family: 'Inter', sans-serif;
            background: white;
            color: var(--text-light);
        }

        .rating-container {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .rating-option {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 14px 20px;
            background: white;
            border: 2px solid var(--border);
            border-radius: 12px;
            transition: all 0.3s ease;
            cursor: not-allowed;
        }

        .rating-option:hover {
            border-color: var(--primary);
            transform: scale(1.05);
        }

        .action-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 50px;
            padding-top: 30px;
            border-top: 2px solid var(--border);
        }

        .btn {
            padding: 16px 32px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 700;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary) 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(46, 125, 50, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(46, 125, 50, 0.4);
        }

        .btn-secondary {
            background: white;
            color: var(--text-dark);
            border: 2px solid var(--border);
        }

        .btn-secondary:hover {
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-3px);
        }

        .empty-questions {
            text-align: center;
            padding: 60px 40px;
            background: var(--bg-light);
            border-radius: 16px;
            border: 2px dashed var(--border);
        }

        .empty-questions i {
            font-size: 60px;
            color: var(--border);
            margin-bottom: 20px;
        }

        .empty-questions h3 {
            font-size: 24px;
            color: var(--text-dark);
            margin-bottom: 10px;
        }

        .empty-questions p {
            color: var(--text-light);
            font-size: 16px;
        }

        @media (max-width: 768px) {
            body {
                padding: 20px 15px;
            }

            .survey-container {
                padding: 30px 25px;
            }

            .survey-title {
                font-size: 28px;
            }

            .options-container {
                padding-left: 0;
            }

            .action-bar {
                flex-direction: column;
                gap: 15px;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <a href="surveys.php" class="back-button">
        <i class="fas fa-arrow-left"></i> Back to Surveys
    </a>

    <div class="survey-container">
        <div class="survey-header">
            <h1 class="survey-title"><?php echo htmlspecialchars($survey['title']); ?></h1>
            <?php if ($survey['description']): ?>
                <p class="survey-description"><?php echo nl2br(htmlspecialchars($survey['description'])); ?></p>
            <?php endif; ?>
            <div class="survey-meta">
                <div class="meta-item">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Created: <?php echo date('M d, Y', strtotime($survey['created_at'])); ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-edit"></i>
                    <span>Updated: <?php echo date('M d, Y', strtotime($survey['updated_at'])); ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-info-circle"></i>
                    <span>Status: <?php echo ucfirst($survey['status']); ?></span>
                </div>
            </div>
        </div>

        <?php if (count($questions) > 0): ?>
            <?php foreach ($questions as $index => $question): ?>
                <div class="question-block">
                    <div class="question-header">
                        <div class="question-number"><?php echo $index + 1; ?></div>
                        <div>
                            <div class="question-text">
                                <?php echo htmlspecialchars($question['question_text']); ?>
                                <?php if ($question['is_required'] == 1): ?>
                                    <span class="question-required">*</span>
                                <?php endif; ?>
                            </div>
                            <div class="question-type-badge"><?php echo str_replace('_', ' ', $question['question_type']); ?></div>
                        </div>
                    </div>
                    
                    <div class="options-container">
                        <?php if ($question['question_type'] === 'multiple_choice'): ?>
                            <?php foreach ($question['options'] as $option): ?>
                                <div class="option-item">
                                    <input type="radio" class="option-radio" disabled>
                                    <span class="option-label"><?php echo htmlspecialchars($option); ?></span>
                                </div>
                            <?php endforeach; ?>
                            
                        <?php elseif ($question['question_type'] === 'checkboxes'): ?>
                            <?php foreach ($question['options'] as $option): ?>
                                <div class="option-item">
                                    <input type="checkbox" class="option-checkbox" disabled>
                                    <span class="option-label"><?php echo htmlspecialchars($option); ?></span>
                                </div>
                            <?php endforeach; ?>
                            
                        <?php elseif ($question['question_type'] === 'text'): ?>
                            <input type="text" class="text-input-preview" placeholder="Text answer" disabled>
                            
                        <?php elseif ($question['question_type'] === 'textarea'): ?>
                            <textarea class="text-input-preview" rows="5" placeholder="Long text answer" disabled></textarea>
                            
                        <?php elseif ($question['question_type'] === 'rating'): ?>
                            <div class="rating-container">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <div class="rating-option">
                                        <input type="radio" class="option-radio" disabled>
                                        <span class="option-label"><?php echo $i; ?></span>
                                    </div>
                                <?php endfor; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-questions">
                <i class="fas fa-question-circle"></i>
                <h3>No Questions Yet</h3>
                <p>This survey doesn't have any questions. Click "Edit Survey" to add questions.</p>
            </div>
        <?php endif; ?>

        <div class="action-bar">
            <a href="surveys.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to List
            </a>
            <a href="edit_survey.php?id=<?php echo $survey_id; ?>" class="btn btn-primary">
                <i class="fas fa-edit"></i> Edit Survey
            </a>
        </div>
    </div>
</div>

</body>
</html>