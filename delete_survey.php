<?php
session_start();
include "../ADMIN/satistrack_db.php";

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['survey_id'])) {
    $survey_id = intval($_POST['survey_id']);
    
    // Check if survey exists
    $check_stmt = $conn->prepare("SELECT id, title FROM surveys WHERE id = ?");
    $check_stmt->bind_param("i", $survey_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Survey not found']);
        exit();
    }
    
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        // Delete survey (cascade will handle questions and responses)
        $delete_stmt = $conn->prepare("DELETE FROM surveys WHERE id = ?");
        $delete_stmt->bind_param("i", $survey_id);
        
        if ($delete_stmt->execute()) {
            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Survey deleted successfully']);
        } else {
            throw new Exception('Failed to delete survey');
        }
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}

$conn->close();
?>

<?php
// ============================================
// FILE: get_survey_data.php (for AJAX requests)
// ============================================
?>
<?php
session_start();
include "../satistrack_db.php";

header('Content-Type: application/json');

if (isset($_GET['id'])) {
    $survey_id = intval($_GET['id']);
    
    // Fetch survey
    $stmt = $conn->prepare("SELECT * FROM surveys WHERE id = ?");
    $stmt->bind_param("i", $survey_id);
    $stmt->execute();
    $survey = $stmt->get_result()->fetch_assoc();
    
    if (!$survey) {
        echo json_encode(['error' => 'Survey not found']);
        exit();
    }
    
    // Fetch questions
    $q_stmt = $conn->prepare("SELECT * FROM survey_questions WHERE survey_id = ? ORDER BY question_order ASC");
    $q_stmt->bind_param("i", $survey_id);
    $q_stmt->execute();
    $questions = $q_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $survey['questions'] = $questions;
    
    echo json_encode($survey);
} else {
    echo json_encode(['error' => 'No survey ID provided']);
}

$conn->close();
?>