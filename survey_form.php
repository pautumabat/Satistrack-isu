<?php
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "survey_db";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="stylesheet" href="css/style.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Client Satisfaction Survey</title>

<style>
  body {
    font-family: "Inter", "Segoe UI", Arial, sans-serif;
    margin: 0;
    padding: 0;
    background: url('admin/logo/bg.png') no-repeat center center fixed;
    background-size: cover;
  }
  .container {
    width: 100%;
    max-width: 700px;
    margin: 40px auto;
    padding: 40px 35px;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.75), rgba(240, 248, 255, 0.5));
    backdrop-filter: blur(12px);
    border-radius: 16px;
    border: 1px solid rgba(255, 255, 255, 0.35);
    box-shadow: 0px 8px 25px rgba(0, 0, 0, 0.18);
    text-align: center;
  }
  h2, h3 { color: #2c662d; margin-bottom: 15px; }
  .logo img { max-width: 130px; border-radius: 8px; }
  label { display: block; margin: 15px auto 5px auto; font-weight: 600; color: #333; text-align: center; }
  input, select, textarea {
    display: block; width: 40%; padding: 12px; margin: 8px auto;
    border: 1px solid #c8c8c8; border-radius: 6px; font-size: 15px; text-align: center;
  }
  input[type="submit"], .navigation-buttons button {
    background: #5cb85c; color: #fff; border: none; cursor: pointer;
    margin: 20px auto; padding: 12px; font-size: 16px; font-weight: 600;
    border-radius: 6px; width: 30%; display: block;
  }
  input[type="submit"]:hover, .navigation-buttons button:hover { background: #4cae4c; }
  .form-section { display: none; }
  .form-section.active { display: block; }
  .warning { color: red; font-size: 14px; margin-top: 8px; }
</style>
</head>
<body>
<div class="container">
  <div class="logo">
    <img src="admin/logo/isu.png" alt="ISU Logo">
  </div>

  <h2>Client Satisfaction Survey</h2>

  <form id="surveyForm" action="submit.php" method="post">

    <!-- Step 1 -->
    <div class="form-section active">
      <h3>Disclosure Agreement</h3>
      <p>As commitment to public trust, Isabela State University - Echague (ISU-E) ...</p>
      <p>(Click to read more: <a href="https://isu.edu.ph/privacy-policy" target="_blank">Privacy Notice</a>)</p>
      <input type="checkbox" name="agree" value="yes" required>
      <b>I agree to the collection and use of information in accordance with this policy.</b>
      <div class="warning" id="warning-0"></div>
      <div class="navigation-buttons">
        <button type="button" onclick="nextSection()">Next</button>
      </div>
    </div>

    <!-- Step 2 -->
    <div class="form-section">
      <h3>Information About You</h3>
      <label>Name:</label>
      <input type="text" name="name" required>
      <label>Email Address:</label>
      <input type="email" name="email" required>
      <label>Phone (Optional):</label>
      <input type="text" name="phone">
      <label>Age Group:</label>
      <select name="age_group" required>
        <option value="">Select Age Group</option>
        <option>19 years old and below</option>
        <option>20-34 years old</option>
        <option>35-49 years old</option>
        <option>50-64 years old</option>
        <option>65 years old and above</option>
      </select>
      <label>Sex:</label>
      <select name="sex" required>
        <option value="">Select Sex</option>
        <option>Female</option>
        <option>Male</option>
      </select>
      <label>Client Type:</label>
      <select name="client_type" required>
        <option value="">Select Type</option>
        <option>Student</option>
        <option>Faculty</option>
        <option>Staff</option>
        <option>Alumni</option>
        <option>Parent</option>
        <option>Guest</option>
      </select>
      <label> Munipacipality: </label>
      <select name="municipality" id="municipality">
  <option value="">Select Municipality/City</option>
  <option>Alicia</option>
  <option>Angadanan</option>
  <option>Aurora</option>
  <option>Benito Soliven</option>
  <option>Burgos</option>
  <option>Cabarroguis</option>
  <option>Cabarroguis Norte</option>
  <option>Cabarroguis Sur</option>
  <option>Cauayan City</option>
  <option>Cordon</option>
  <option>Delfin Albano</option>
  <option>Dinapigue</option>
  <option>Divilacan</option>
  <option>Echague</option>
  <option>Gamu</option>
  <option>Ilagan City</option>
  <option>Jones</option>
  <option>Luna</option>
  <option>Maconacon</option>
  <option>Malig</option>
  <option>Naguilian</option>
  <option>Palanan</option>
  <option>Quezon</option>
  <option>Quirino</option>
  <option>Ramon</option>
  <option>Reina Mercedes</option>
  <option>Roxas</option>
  <option>San Agustin</option>
  <option>San Guillermo</option>
  <option>San Isidro</option>
  <option>San Manuel</option>
  <option>San Mariano</option>
  <option>San Mateo</option>
  <option>San Pablo</option>
  <option>Santiago City</option>
  <option>Santa Maria</option>
  <option>Sto. Tomas</option>
  <option>Tumauini</option>
</select>

      </select>
      <div class="warning" id="warning-1"></div>
      <div class="navigation-buttons">
       <button type="button" onclick="nextSection()">Next</button>
      <button type="button" onclick="prevSection()">Previous</button>
      </div>
    </div>


    <div class="form-section">
      <h3>Transaction Details</h3>
      <label>Date of Transaction:</label>
      <input type="date" name="date_of_transaction" required>
      <label>Time of Transaction:</label>
      <input type="time" name="time_of_transaction" required>
      <label>Office/College Providing the Service:</label>
      <select name="office" required>
        <option value="">Select Office</option>
        <option value="CCSICT">College of Computing Studies, ICT</option>
        <option value="Engineering">College of Engineering</option>
        <option value="Business">College of Business and Management</option>
        <option value="Arts">College of Arts and Sciences</option>
        <option value="Other">Other</option>
      </select>
      <label for="service">Nature of Service:</label>
      <select name="service" id="service" required>
        <option value="">Select a Service</option>
        <option value="Enrollment">Enrollment</option>
        <option value="Records Request">Records Request</option>
        <option value="Document Processing">Document Processing</option>
      </select>
      <div class="warning" id="warning-2"></div>
      <div class="navigation-buttons">
           <button type="button" onclick="nextSection()">Next</button>
      <button type="button" onclick="prevSection()">Previous</button>
      </div>
    </div>

 
    <div class="form-section">
      <h3>Your Awareness of the Citizen's Charter</h3>
      <label>Which best describes your awareness of a CC?</label>
      <select name="awareness_cc" required>
        <option value="">Select Option</option>
        <option>I know what a CC is and I saw this posted...</option>
        <option>I know what a CC is but did NOT see this posted...</option>
        <option>I learned of the CC only when I saw this posted...</option>
        <option>I don’t know what a CC is...</option>
      </select>
      <label>If aware, would you say that the CC was...?</label>
      <select name="visibility_cc" required>
        <option value="">Select Option</option>
        <option>Easy to see</option>
        <option>Somewhat easy to see</option>
        <option>Difficult to see</option>
        <option>Not visible at all</option>
        <option>N/A</option>
      </select>
      <label>If aware, how much did the CC help you?</label>
      <select name="help_cc" required>
        <option value="">Select Option</option>
        <option>Helped very much</option>
        <option>Somewhat helped</option>
        <option>Did not help</option>
        <option>N/A</option>
      </select>
      <div class="warning" id="warning-3"></div>
      <div class="navigation-buttons">
          <button type="button" onclick="nextSection()">Next</button>
      <button type="button" onclick="prevSection()">Previous</button>
      </div>
    </div>


    <div class="form-section">
      <h3>Your Satisfaction in Our Service</h3>
      <label>I am satisfied with the service...</label>
      <select name="responsiveness" required>
        <option value="">Select Option</option>
        <option>Strongly Agree</option>
        <option>Agree</option>
        <option>Neutral</option>
        <option>Disagree</option>
        <option>Strongly Disagree</option>
        <option>N/A</option>
      </select>
      <label>Suggestions:</label>
      <textarea name="suggestions"></textarea>
      <div class="warning" id="warning-4"></div>
      <div class="navigation-buttons">
      <input type="submit" value="Submit">     
      <button type="button" onclick="prevSection()">Previous</button>
        
      </div>
    </div>
  </form>
</div>

<script>
let currentSection = 0;

function showSection(index) {
  const sections = document.querySelectorAll(".form-section");
  sections.forEach((section, i) => {
    section.classList.toggle("active", i === index);
  });
}

function validateSection(index) {
  const section = document.querySelectorAll(".form-section")[index];
  const inputs = section.querySelectorAll("input[required], select[required], textarea[required]");
  let valid = true;
  inputs.forEach(input => {
    if (!input.value || (input.type === "checkbox" && !input.checked)) {
      valid = false;
    }
  });
  const warning = document.getElementById("warning-" + index);
  if (warning) {
    warning.textContent = valid ? "" : "⚠ Please complete all required fields before proceeding.";
  }
  return valid;
}

function nextSection() {
  if (!validateSection(currentSection)) return;
  const sections = document.querySelectorAll(".form-section");
  if (currentSection < sections.length - 1) {
    currentSection++;
    showSection(currentSection);
  }
}

function prevSection() {
  if (currentSection > 0) {
    currentSection--;
    showSection(currentSection);
  }
}

document.addEventListener("DOMContentLoaded", () => { showSection(currentSection); });
</script>
</body>
</html>
