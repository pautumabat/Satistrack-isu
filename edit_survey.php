<?php
session_start();
require_once "../Admin/db_satistrack.php";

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
    <title>Edit Survey - <?php echo htmlspecialchars($survey['title']); ?></title>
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
            --danger: #e74c3c;
            --info: #3498db;
            --text-dark: #1e293b;
            --text-light: #64748b;
            --border: #e2e8f0;
            --bg-light: #f8fafc;
            --shadow-sm: 0 2px 8px rgba(0,0,0,0.08);
            --shadow-md: 0 4px 16px rgba(0,0,0,0.12);
            --shadow-lg: 0 8px 32px rgba(0,0,0,0.16);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
            color: var(--text-dark);
            min-height: 100vh;
            padding: 40px 20px;
        }

        .container {
            max-width: 1200px;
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

        .edit-container {
            background: white;
            border-radius: 24px;
            padding: 50px;
            box-shadow: var(--shadow-md);
            position: relative;
            overflow: hidden;
        }

        .edit-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: linear-gradient(90deg, var(--primary) 0%, var(--primary-light) 100%);
        }

        .page-header {
            text-align: center;
            padding-bottom: 40px;
            border-bottom: 3px solid var(--primary);
            margin-bottom: 40px;
        }

        .page-title {
            font-size: 36px;
            font-weight: 900;
            color: var(--primary-dark);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }

        .page-subtitle {
            font-size: 16px;
            color: var(--text-light);
        }

        .form-section {
            margin-bottom: 40px;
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

        .form-group {
            margin-bottom: 25px;
        }

        .form-label {
            display: block;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 10px;
            font-size: 15px;
        }

        .form-control {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: var(--bg-light);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.1);
            background: white;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }

        .question-editor-block {
            background: var(--bg-light);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 25px;
            border-left: 5px solid var(--primary);
            transition: all 0.3s ease;
        }

        .question-editor-block:hover {
            box-shadow: var(--shadow-sm);
        }

        .question-editor-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid white;
        }

        .question-editor-title {
            font-size: 18px;
            font-weight: 800;
            color: var(--primary-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .delete-question-btn {
            background: linear-gradient(135deg, #ef5350 0%, var(--danger) 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 700;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .delete-question-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.4);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .options-editor {
            margin-top: 20px;
        }

        .option-editor-item {
            display: flex;
            gap: 12px;
            margin-bottom: 12px;
            align-items: center;
        }

        .option-editor-item input {
            flex: 1;
        }

        .remove-option-btn {
            background: var(--danger);
            color: white;
            border: none;
            width: 42px;
            height: 42px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s ease;
            flex-shrink: 0;
        }

        .remove-option-btn:hover {
            background: #c62828;
            transform: scale(1.1);
        }

        .add-option-btn {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
            padding: 12px 24px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            margin-top: 10px;
        }

        .add-option-btn:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }

        .add-question-btn {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary) 100%);
            color: white;
            border: none;
            padding: 16px 32px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            transition: all 0.3s ease;
            width: 100%;
            box-shadow: 0 4px 15px rgba(46, 125, 50, 0.3);
        }

        .add-question-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(46, 125, 50, 0.4);
        }

        .action-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 50px;
            padding-top: 30px;
            border-top: 2px solid var(--border);
            gap: 15px;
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

        .btn-cancel {
            background: white;
            color: var(--text-dark);
            border: 2px solid var(--border);
        }

        .btn-cancel:hover {
            border-color: var(--danger);
            color: var(--danger);
            transform: translateY(-3px);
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

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(8px);
            z-index: 1000;
            padding: 20px;
            align-items: center;
            justify-content: center;
            overflow-y: auto;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 24px;
            width: 100%;
            max-width: 700px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            max-height: 90vh;
            overflow-y: auto;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modal-header {
            padding: 30px 35px;
            border-bottom: 2px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, rgba(46, 125, 50, 0.05) 0%, rgba(76, 175, 80, 0.05) 100%);
        }

        .modal-title {
            font-size: 24px;
            font-weight: 900;
            color: var(--primary-dark);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .modal-close {
            background: var(--bg-light);
            color: var(--text-light);
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 20px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-close:hover {
            background: var(--danger);
            color: white;
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 35px;
        }

        .modal-actions {
            padding: 25px 35px;
            border-top: 2px solid var(--border);
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            background: var(--bg-light);
            border-radius: 0 0 24px 24px;
        }

        .info-box {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-left: 4px solid var(--info);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .info-box strong {
            color: #1565c0;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .info-box p {
            color: #0d47a1;
            line-height: 1.6;
            font-size: 14px;
        }

        @media (max-width: 768px) {
            body {
                padding: 20px 15px;
            }

            .edit-container {
                padding: 30px 25px;
            }

            .page-title {
                font-size: 28px;
                flex-direction: column;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .action-bar {
                flex-direction: column-reverse;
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
        <i class="fas fa-arrow-left"></i> Back to Survey Management
    </a>

    <div class="edit-container">
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-edit"></i>
                Edit Survey
            </h1>
            <p class="page-subtitle">Modify survey details and questions</p>
        </div>

        <form id="editForm" onsubmit="return handleSubmit(event)">
            <input type="hidden" name="survey_id" value="<?php echo $survey_id; ?>">
            
            <!-- Survey Details Section -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-info-circle"></i>
                    Survey Details
                </h2>
                
                <div class="form-group">
                    <label class="form-label">Survey Title *</label>
                    <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($survey['title']); ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description" rows="4"><?php echo htmlspecialchars($survey['description']); ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Status *</label>
                        <select class="form-control" name="status" required>
                            <option value="active" <?php echo $survey['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $survey['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="draft" <?php echo $survey['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Total Questions</label>
                        <input type="text" class="form-control" value="<?php echo count($questions); ?> questions" disabled>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Data Privacy Text</label>
                    <textarea class="form-control" name="data_privacy_text" rows="3"><?php echo htmlspecialchars($survey['data_privacy_text']); ?></textarea>
                </div>
            </div>

            <!-- Questions Section -->
            <div class="form-section">
                <h2 class="section-title">
                    <i class="fas fa-list-ol"></i>
                    Survey Questions
                </h2>
                
                <div id="questionsContainer"></div>
                
                <button type="button" class="add-question-btn" onclick="openAddQuestionModal()">
                    <i class="fas fa-plus-circle"></i> Add New Question
                </button>
            </div>

            <!-- Action Bar -->
            <div class="action-bar">
                <a href="surveys.php" class="btn btn-cancel">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Add Question Modal -->
<div class="modal" id="addQuestionModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">
                <i class="fas fa-plus-circle"></i>
                Add New Question
            </h2>
            <button class="modal-close" onclick="closeAddQuestionModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="info-box">
                <strong>
                    <i class="fas fa-info-circle"></i>
                    Choose Insert Position
                </strong>
                <p>Select where you want to insert this new question in your survey.</p>
            </div>

            <div class="form-group">
                <label class="form-label">Insert Position *</label>
                <select class="form-control" id="insertPosition" required>
                    <option value="">-- Select Position --</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Question Text *</label>
                <input type="text" class="form-control" id="newQuestionText" placeholder="Enter your question" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Question Type *</label>
					<select class="form-control" onchange="updateQuestionType(${index}, this.value)">
						<option value="text" ${question.question_type === 'text' ? 'selected' : ''}>Short Text</option>
						<option value="textarea" ${question.question_type === 'textarea' ? 'selected' : ''}>Long Text</option>
						<option value="radio" ${question.question_type === 'radio' ? 'selected' : ''}>Radio Buttons</option>
						<option value="checkbox" ${question.question_type === 'checkbox' ? 'selected' : ''}>Checkboxes</option>
						<option value="dropdown" ${question.question_type === 'dropdown' ? 'selected' : ''}>Dropdown</option>
						<option value="rating" ${question.question_type === 'rating' ? 'selected' : ''}>Rating (1-5 Stars)</option>
					</select>
                </div>

                <div class="form-group">
                    <label class="form-label">Required?</label>
                    <select class="form-control" id="newQuestionRequired">
                        <option value="1">Yes</option>
                        <option value="0">No</option>
                    </select>
                </div>
            </div>

            <div class="form-group" id="newQuestionOptionsGroup">
                <label class="form-label">Options</label>
                <div class="options-editor" id="newQuestionOptionsContainer">
                    <div class="option-editor-item">
                        <input type="text" class="form-control new-option-input" placeholder="Option 1" value="Option 1">
                        <button type="button" class="remove-option-btn" onclick="removeNewOption(this)">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="option-editor-item">
                        <input type="text" class="form-control new-option-input" placeholder="Option 2" value="Option 2">
                        <button type="button" class="remove-option-btn" onclick="removeNewOption(this)">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <button type="button" class="add-option-btn" onclick="addNewOption()">
                    <i class="fas fa-plus"></i> Add Option
                </button>
            </div>
        </div>
        <div class="modal-actions">
            <button class="btn btn-cancel" onclick="closeAddQuestionModal()">
                <i class="fas fa-times"></i> Cancel
            </button>
            <button class="btn btn-primary" onclick="confirmAddQuestion()">
                <i class="fas fa-check"></i> Add Question
            </button>
        </div>
    </div>
</div>

<script>
let editingQuestions = <?php echo json_encode($questions); ?>;

// Render questions on page load
document.addEventListener('DOMContentLoaded', function() {
    renderEditQuestions();
});

function renderEditQuestions() {
    const container = document.getElementById('questionsContainer');
    container.innerHTML = '';
    
    editingQuestions.forEach((question, index) => {
        const questionBlock = createQuestionEditor(question, index);
        container.appendChild(questionBlock);
    });
}

function createQuestionEditor(question, index) {
    const div = document.createElement('div');
    div.className = 'question-editor-block';
    div.setAttribute('data-question-index', index);
    
    let optionsHTML = '';
if (question.question_type === 'radio' || question.question_type === 'checkbox' || question.question_type === 'dropdown') {
    optionsHTML = '<div class="options-editor">';
    optionsHTML += '<label class="form-label">Options:</label>';
    if (question.options && question.options.length > 0) {
        question.options.forEach((option, optIndex) => {
            optionsHTML += `
                <div class="option-editor-item">
                    <input type="text" class="form-control" value="${option}" 
                           onchange="updateQuestionOption(${index}, ${optIndex}, this.value)">
                    <button type="button" class="remove-option-btn" onclick="removeOption(${index}, ${optIndex})">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
        });
    }
    optionsHTML += `
        <button type="button" class="add-option-btn" onclick="addOption(${index})">
            <i class="fas fa-plus"></i> Add Option
        </button>
    </div>`;
}
    
    div.innerHTML = `
        <div class="question-editor-header">
            <span class="question-editor-title">
                <i class="fas fa-grip-vertical"></i> Question ${index + 1}
            </span>
            <button type="button" class="delete-question-btn" onclick="deleteQuestion(${index})">
                <i class="fas fa-trash"></i> Delete
            </button>
        </div>
        
        <div class="form-group">
            <label class="form-label">Question Text *</label>
            <input type="text" class="form-control" value="${question.question_text || ''}" 
                   onchange="updateQuestionText(${index}, this.value)" required>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Question Type *</label>
                 <select class="form-control" onchange="updateQuestionType(${index}, this.value)">
					<option value="text" ${question.question_type === 'text' ? 'selected' : ''}>Short Text</option>
					<option value="textarea" ${question.question_type === 'textarea' ? 'selected' : ''}>Long Text</option>
					<option value="radio" ${question.question_type === 'radio' ? 'selected' : ''}>Radio Buttons</option>
					<option value="checkbox" ${question.question_type === 'checkbox' ? 'selected' : ''}>Checkboxes</option>
					<option value="dropdown" ${question.question_type === 'dropdown' ? 'selected' : ''}>Dropdown</option>
					<option value="rating" ${question.question_type === 'rating' ? 'selected' : ''}>Rating (1-5 Stars)</option>
				</select>
            </div>
            
            <div class="form-group">
                <label class="form-label">Required?</label>
                <select class="form-control" onchange="updateQuestionRequired(${index}, this.value)">
                    <option value="1" ${question.is_required == 1 ? 'selected' : ''}>Yes</option>
                    <option value="0" ${question.is_required == 0 ? 'selected' : ''}>No</option>
                </select>
            </div>
        </div>
        
        ${optionsHTML}
    `;
    
    return div;
}

function updateQuestionText(index, value) {
    editingQuestions[index].question_text = value;
}

function updateQuestionType(index, value) {
    editingQuestions[index].question_type = value;
    if (value === 'radio' || value === 'checkbox' || value === 'dropdown') {
        if (!editingQuestions[index].options || editingQuestions[index].options.length === 0) {
            editingQuestions[index].options = ['Option 1', 'Option 2'];
        }
    }
    renderEditQuestions();
}

function updateQuestionRequired(index, value) {
    editingQuestions[index].is_required = parseInt(value);
}

function updateQuestionOption(questionIndex, optionIndex, value) {
    editingQuestions[questionIndex].options[optionIndex] = value;
}

function addOption(questionIndex) {
    if (!editingQuestions[questionIndex].options) {
        editingQuestions[questionIndex].options = [];
    }
    editingQuestions[questionIndex].options.push('New Option');
    renderEditQuestions();
}

function removeOption(questionIndex, optionIndex) {
    if (editingQuestions[questionIndex].options.length <= 2) {
        showNotification('❌ You must have at least 2 options', 'error');
        return;
    }
    editingQuestions[questionIndex].options.splice(optionIndex, 1);
    renderEditQuestions();
}

function deleteQuestion(index) {
    if (confirm('Are you sure you want to delete this question?')) {
        editingQuestions.splice(index, 1);
        renderEditQuestions();
        showNotification('✅ Question deleted', 'success');
    }
}

// Add Question Modal Functions
function openAddQuestionModal() {
    populateInsertPositions();
    document.getElementById('addQuestionModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeAddQuestionModal() {
    document.getElementById('addQuestionModal').classList.remove('active');
    document.body.style.overflow = '';
    resetAddQuestionForm();
}

function populateInsertPositions() {
    const select = document.getElementById('insertPosition');
    select.innerHTML = '<option value="">-- Select Position --</option>';
    
    // Add "At the beginning" option
    select.innerHTML += '<option value="0">📍 At the beginning</option>';
    
    // Add options for after each existing question
    editingQuestions.forEach((question, index) => {
        const questionPreview = question.question_text.length > 50 
            ? question.question_text.substring(0, 50) + '...' 
            : question.question_text;
        select.innerHTML += `<option value="${index + 1}">📝 After: Q${index + 1} - ${questionPreview}</option>`;
    });
    
    // Add "At the end" option
    select.innerHTML += `<option value="${editingQuestions.length}">📍 At the end</option>`;
}

function toggleNewQuestionOptions() {
    const type = document.getElementById('newQuestionType').value;
    const optionsGroup = document.getElementById('newQuestionOptionsGroup');
    
    if (type === 'radio' || type === 'checkbox' || type === 'dropdown') {
        optionsGroup.style.display = 'block';
    } else {
        optionsGroup.style.display = 'none';
    }
}

function addNewOption() {
    const container = document.getElementById('newQuestionOptionsContainer');
    const optionCount = container.querySelectorAll('.option-editor-item').length + 1;
    
    const optionItem = document.createElement('div');
    optionItem.className = 'option-editor-item';
    optionItem.innerHTML = `
        <input type="text" class="form-control new-option-input" placeholder="Option ${optionCount}" value="Option ${optionCount}">
        <button type="button" class="remove-option-btn" onclick="removeNewOption(this)">
            <i class="fas fa-times"></i>
        </button>
    `;
    container.appendChild(optionItem);
}

function removeNewOption(button) {
    const container = document.getElementById('newQuestionOptionsContainer');
    const items = container.querySelectorAll('.option-editor-item');
    
    if (items.length <= 2) {
        showNotification('❌ You must have at least 2 options', 'error');
        return;
    }
    
    button.parentElement.remove();
}

function resetAddQuestionForm() {
    document.getElementById('insertPosition').value = '';
    document.getElementById('newQuestionText').value = '';
    document.getElementById('newQuestionType').value = 'multiple_choice';
    document.getElementById('newQuestionRequired').value = '1';
    
    // Reset options
    const container = document.getElementById('newQuestionOptionsContainer');
    container.innerHTML = `
        <div class="option-editor-item">
            <input type="text" class="form-control new-option-input" placeholder="Option 1" value="Option 1">
            <button type="button" class="remove-option-btn" onclick="removeNewOption(this)">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="option-editor-item">
            <input type="text" class="form-control new-option-input" placeholder="Option 2" value="Option 2">
            <button type="button" class="remove-option-btn" onclick="removeNewOption(this)">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    toggleNewQuestionOptions();
}

function confirmAddQuestion() {
    const position = document.getElementById('insertPosition').value;
    const questionText = document.getElementById('newQuestionText').value.trim();
    const questionType = document.getElementById('newQuestionType').value;
    const isRequired = parseInt(document.getElementById('newQuestionRequired').value);
    
    // Validation
    if (!position && position !== '0') {
        showNotification('⚠️ Please select an insert position', 'error');
        return;
    }
    
    if (!questionText) {
        showNotification('⚠️ Please enter a question text', 'error');
        return;
    }
    
    // Prepare new question
    const newQuestion = {
        question_text: questionText,
        question_type: questionType,
        is_required: isRequired,
        options: []
    };
    
    // Get options if applicable
    if (questionType === 'radio' || questionType === 'checkbox' || questionType === 'dropdown') {
        const optionInputs = document.querySelectorAll('.new-option-input');
        optionInputs.forEach(input => {
            const value = input.value.trim();
            if (value) {
                newQuestion.options.push(value);
            }
        });
        
        if (newQuestion.options.length < 2) {
            showNotification('⚠️ Please add at least 2 options', 'error');
            return;
        }
    }
    
    // Insert question at specified position
    const insertIndex = parseInt(position);
    editingQuestions.splice(insertIndex, 0, newQuestion);
    
    // Re-render questions
    renderEditQuestions();
    
    // Close modal
    closeAddQuestionModal();
    
    // Show success notification
    showNotification('✅ Question added successfully!', 'success');
    
    // Scroll to the new question
    setTimeout(() => {
        const questionBlocks = document.querySelectorAll('.question-editor-block');
        if (questionBlocks[insertIndex]) {
            questionBlocks[insertIndex].scrollIntoView({ behavior: 'smooth', block: 'center' });
            questionBlocks[insertIndex].style.animation = 'highlight 1s ease';
        }
    }, 100);
}

function handleSubmit(event) {
    event.preventDefault();
    
    // Validation
    if (editingQuestions.length === 0) {
        showNotification('⚠️ Please add at least one question', 'error');
        return false;
    }
    
    // Check if all questions have text
    for (let i = 0; i < editingQuestions.length; i++) {
        if (!editingQuestions[i].question_text || editingQuestions[i].question_text.trim() === '') {
            showNotification(`⚠️ Question ${i + 1} is missing question text`, 'error');
            return false;
        }
    }
    
    const formData = new FormData(event.target);
    formData.append('questions', JSON.stringify(editingQuestions));
    
    const submitBtn = event.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    submitBtn.disabled = true;
    
    fetch('update_survey.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('✅ Survey updated successfully!', 'success');
            setTimeout(() => {
                window.location.href = 'surveys.php?updated=1';
            }, 1500);
        } else {
            showNotification('❌ Error: ' + data.message, 'error');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('❌ An error occurred while updating the survey.', 'error');
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
    
    return false;
}

// Notification System
function showNotification(message, type) {
    const notification = document.createElement('div');
    let bgColor;
    
    if (type === 'success') {
        bgColor = 'linear-gradient(135deg, #27ae60 0%, #2ecc71 100%)';
    } else {
        bgColor = 'linear-gradient(135deg, #e74c3c 0%, #c0392b 100%)';
    }
    
    notification.style.cssText = `
        position: fixed;
        top: 30px;
        right: 30px;
        padding: 20px 30px;
        background: ${bgColor};
        color: white;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        z-index: 10000;
        font-weight: 700;
        font-size: 15px;
        animation: slideInRight 0.4s ease;
        max-width: 400px;
    `;
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.4s ease';
        setTimeout(() => notification.remove(), 400);
    }, 3000);
}

// Close modal on Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeAddQuestionModal();
    }
});

// Initialize modal options toggle
document.addEventListener('DOMContentLoaded', function() {
    toggleNewQuestionOptions();
});

const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from { opacity: 0; transform: translateX(100px); }
        to { opacity: 1; transform: translateX(0); }
    }
    @keyframes slideOutRight {
        from { opacity: 1; transform: translateX(0); }
        to { opacity: 0; transform: translateX(100px); }
    }
    @keyframes highlight {
        0%, 100% { background: var(--bg-light); }
        50% { background: rgba(76, 175, 80, 0.2); }
    }
`;
document.head.appendChild(style);

console.log('✅ Enhanced Edit Survey Page Loaded');
console.log('📊 Total Questions:', editingQuestions.length);
</script>

</body>
</html>