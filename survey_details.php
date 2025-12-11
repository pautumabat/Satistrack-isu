<?php
session_start();
include "../ADMIN/satistrack_db.php";

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    exit("❌ Invalid request.");
}

$id = intval($_GET['id']);
$stmt = $conn->prepare("
    SELECT id, name, email, age_group, sex, client_type, Region, office, service,
           awareness_cc, visibility_cc, help_cc,
           q_service_satisfaction, q_time_reasonable, q_follow_steps, q_steps_simple,
           q_info_access, q_fees_reasonable, q_fairness, q_staff_courtesy,
           q_request_fulfillment, suggestions, submitted_at
    FROM survey_responses WHERE id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    exit("❌ Survey response not found.");
}

$row = $result->fetch_assoc();
?>

<h2>Survey Details</h2>
<p><strong>Name:</strong> <?= htmlspecialchars($row['name']); ?></p>
<p><strong>Email:</strong> <?= htmlspecialchars($row['email']); ?></p>
<p><strong>Age Group:</strong> <?= htmlspecialchars($row['age_group']); ?></p>
<p><strong>Sex:</strong> <?= htmlspecialchars($row['sex']); ?></p>
<p><strong>Client Type:</strong> <?= htmlspecialchars($row['client_type']); ?></p>
<p><strong>Region:</strong> <?= htmlspecialchars($row['Region']); ?></p>
<p><strong>Office:</strong> <?= htmlspecialchars($row['office']); ?></p>
<p><strong>Service:</strong> <?= htmlspecialchars($row['service']); ?></p>
<hr>
<p><strong>Citizen Charter Awareness:</strong> 
   <?= $row['awareness_cc'] . " / " . $row['visibility_cc'] . " / " . $row['help_cc']; ?>
</p>
<hr>
<p><strong>Satisfaction Ratings:</strong></p>
<ul>
  <li>Service Satisfaction: <?= $row['q_service_satisfaction']; ?></li>
  <li>Reasonable Time: <?= $row['q_time_reasonable']; ?></li>
  <li>Follow Steps: <?= $row['q_follow_steps']; ?></li>
  <li>Simplicity of Steps: <?= $row['q_steps_simple']; ?></li>
  <li>Info Access: <?= $row['q_info_access']; ?></li>
  <li>Fees Reasonable: <?= $row['q_fees_reasonable']; ?></li>
  <li>Fairness: <?= $row['q_fairness']; ?></li>
  <li>Staff Courtesy: <?= $row['q_staff_courtesy']; ?></li>
  <li>Request Fulfillment: <?= $row['q_request_fulfillment']; ?></li>
</ul>
<hr>
<p><strong>Suggestions:</strong><br><?= nl2br(htmlspecialchars($row['suggestions'])); ?></p>
<p><small>Submitted at: <?= $row['submitted_at']; ?></small></p>
