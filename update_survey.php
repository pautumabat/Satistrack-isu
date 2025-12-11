<?php
session_start();
require_once "../ADMIN/db_satistrack.php";

header('Content-Type: application/json');

// Check if user is authenticated (add your authentication check here)
// if (!isset($_SESSION['admin_id'])) {
//     echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
//     exit;
// }

try {
    // Get POST data
    $survey_id = isset($_POST['survey_id']) ? intval($_POST['survey_id']) : 0;
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $status = isset($_POST['status']) ? trim($_POST['status']) : 'draft';
    $data_privacy_text = isset($_POST['data_privacy_text']) ? trim($_POST['data_privacy_text']) : '';
    $questions_json = isset($_POST['questions']) ? $_POST['questions'] : '[]';
    
    // Validation
    if ($survey_id <= 0) {
        throw new Exception('Invalid survey ID');
    }
    
    if (empty($title)) {
        throw new Exception('Survey title is required');
    }
    
    // Decode questions
    $questions = json_decode($questions_json, true);
    
    if ($questions === null) {
        throw new Exception('Invalid questions data');
    }
    
    if (empty($questions)) {
        throw new Exception('At least one question is required');
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    // Update survey details
    $stmt = $conn->prepare("
        UPDATE surveys 
        SET title = ?, 
            description = ?, 
            status = ?, 
            data_privacy_text = ?,
            updated_at = NOW()
        WHERE survey_id = ?
    ");
    
    $stmt->bind_param("ssssi", $title, $description, $status, $data_privacy_text, $survey_id);
    
    if (!$stmt->execute()) {
        throw new Exception('Failed to update survey details: ' . $stmt->error);
    }
    
    $stmt->close();
    
    // Delete all existing questions for this survey
    $stmt = $conn->prepare("DELETE FROM survey_questions WHERE survey_id = ?");
    $stmt->bind_param("i", $survey_id);
    
    if (!$stmt->execute()) {
        throw new Exception('Failed to delete existing questions: ' . $stmt->error);
    }
    
    $stmt->close();
    
    // Insert updated questions
    $stmt = $conn->prepare("
        INSERT INTO survey_questions 
        (survey_id, question_text, question_type, options, is_required, question_order) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    foreach ($questions as $index => $question) {
        $question_text = isset($question['question_text']) ? trim($question['question_text']) : '';
        $question_type = isset($question['question_type']) ? trim($question['question_type']) : 'text';
        $is_required = isset($question['is_required']) ? intval($question['is_required']) : 0;
        $question_order = $index + 1;
        
        // Validate question text
        if (empty($question_text)) {
            throw new Exception("Question " . ($index + 1) . " is missing question text");
        }
        
        // Handle options for multiple choice and checkboxes
        $options_json = null;

if (in_array($question_type, ['radio', 'checkbox', 'dropdown']) &&
    isset($question['options']) && is_array($question['options'])) {

    // Filter empty options
    $filtered_options = array_filter($question['options'], function($opt) {
        return !empty(trim($opt));
    });

    if (count($filtered_options) < 2) {
        throw new Exception("Question " . ($index + 1) . " must have at least 2 options");
    }

    $options_json = json_encode(array_values($filtered_options));
}
        
        $stmt->bind_param("isssii", 
            $survey_id, 
            $question_text, 
            $question_type, 
            $options_json, 
            $is_required, 
            $question_order
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Failed to insert question ' . ($index + 1) . ': ' . $stmt->error);
        }
    }
    
    $stmt->close();
    
    // Commit transaction
    $conn->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Survey updated successfully',
        'survey_id' => $survey_id
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    if (isset($conn)) {
        $conn->rollback();
    }
    
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?>