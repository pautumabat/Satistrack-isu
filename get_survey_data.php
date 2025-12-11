<?php
session_start();
include "../ADMIN/satistrack_db.php";


header('Content-Type: application/json');

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode(['error' => 'No survey ID provided']);
    exit;
}

$id = intval($_GET['id']);


$stmt = $conn->prepare("
    SELECT 
        id, name, email, age_group, sex, client_type, Region, office, service,
        awareness_cc, visibility_cc, help_cc,
        q_service_satisfaction, q_time_reasonable, q_follow_steps,
        q_steps_simple, q_info_access, q_fees_reasonable,
        q_fairness, q_staff_courtesy, q_request_fulfillment,
        suggestions, submitted_at
    FROM survey_responses 
    WHERE id = ?
");

if (!$stmt) {
    echo json_encode(['error' => 'Database error: ' . $conn->error]);
    exit;
}

$stmt->bind_param("i", $id);

if (!$stmt->execute()) {
    echo json_encode(['error' => 'Failed to execute query: ' . $stmt->error]);
    exit;
}

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['error' => 'Survey not found']);
    exit;
}

$survey_data = $result->fetch_assoc();


foreach ($survey_data as $key => $value) {
    if ($value === null) {
        $survey_data[$key] = '';
    } else {
        $survey_data[$key] = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}


echo json_encode($survey_data);

$stmt->close();
$conn->close();
?>