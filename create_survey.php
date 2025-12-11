<?php
session_start();
include "../ADMIN/db_satistrack.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $data_privacy = $_POST['data_privacy'];
    $status = 'active'; // Default to active after creation
    
    $stmt = $conn->prepare("INSERT INTO surveys (title, description, data_privacy_text, status, created_by, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    $created_by = $_SESSION['user_id'] ?? 1;
    $stmt->bind_param("ssssi", $title, $description, $data_privacy, $status, $created_by);
    
    if ($stmt->execute()) {
        $survey_id = $conn->insert_id;
        
        // Insert questions
        if (isset($_POST['questions'])) {
            $order = 1;
            foreach ($_POST['questions'] as $question) {
                if (!empty($question['text'])) {
                    $q_stmt = $conn->prepare("INSERT INTO survey_questions (survey_id, question_text, question_type, options, is_required, question_order) VALUES (?, ?, ?, ?, ?, ?)");
                    $options_json = !empty($question['options']) ? json_encode($question['options']) : null;
                    $is_required = isset($question['required']) ? 1 : 0;
                    $q_stmt->bind_param("isssii", $survey_id, $question['text'], $question['type'], $options_json, $is_required, $order);
                    $q_stmt->execute();
                    $order++;
                }
            }
        }
        
        // Redirect with survey ID to show the public link
        header("Location: surveys.php?created=1&survey_id=" . $survey_id);
        exit();
    }
}

$default_privacy = "DATA PRIVACY NOTICE

In compliance with the Data Privacy Act of 2012 (Republic Act No. 10173), we inform you that:

1. PURPOSE OF COLLECTION
The information collected through this survey will be used solely for research, analysis, and service improvement purposes. Your responses help us better understand your needs and enhance our services.

2. DATA COLLECTED
Your responses will be recorded and may include personal information you voluntarily choose to provide such as name, email address, demographic information, and opinions about our services.

3. DATA USAGE
Your data will be processed confidentially and used exclusively for:
   • Statistical analysis and reporting
   • Service quality improvement
   • Research and development purposes
   • Internal performance evaluation

4. DATA SHARING
Your information will NOT be shared with third parties without your explicit written consent, except when required by law. All data is anonymized for reporting purposes.

5. DATA SECURITY
We implement appropriate technical and organizational security measures to protect your information from unauthorized access, alteration, disclosure, or destruction. Data is stored in secure servers with restricted access.

6. DATA RETENTION
Your survey responses will be retained for a period necessary to fulfill the purposes outlined above, after which they will be securely disposed of or anonymized.

7. YOUR RIGHTS
Under the Data Privacy Act, you have the right to:
   • Access your personal data
   • Correct inaccurate or incomplete data
   • Request deletion of your data
   • Object to data processing
   • Data portability
   • Lodge complaints with the National Privacy Commission

8. CONSENT
By checking the box below and proceeding with this survey, you expressly consent to the collection, processing, and storage of your data as described in this notice. Participation in this survey is voluntary and you may withdraw at any time.

9. CONTACT INFORMATION
For questions, concerns, or requests regarding data privacy and your personal information, please contact our Data Protection Officer at:
Email: dpo@institution.edu.ph
Phone: (000) 000-0000

This privacy notice was last updated on " . date('F d, Y') . ".";

$default_privacy_tl = "PAUNAWA SA PRIVACY NG DATA

Alinsunod sa Data Privacy Act ng 2012 (Batas Republika Blg. 10173), ipinapaalam namin sa inyo na:

1. LAYUNIN NG PAGKOLEKTA
Ang impormasyong nakolekta sa pamamagitan ng survey na ito ay gagamitin lamang para sa pananaliksik, pagsusuri, at pagpapabuti ng serbisyo. Ang inyong mga tugon ay tumutulong sa amin na maunawaan ang inyong pangangailangan at mapahusay ang aming mga serbisyo.

2. NAKOLEKTANG DATA
Ang inyong mga tugon ay irerekord at maaaring magsama ng personal na impormasyon na kusang ibinibigay ninyo tulad ng pangalan, email address, demographic na impormasyon, at opinyon tungkol sa aming mga serbisyo.

3. PAGGAMIT NG DATA
Ang inyong data ay ipoproseso nang kumpidensiyal at gagamitin lamang para sa:
   • Statistical analysis at pag-uulat
   • Pagpapabuti ng kalidad ng serbisyo
   • Mga layunin ng pananaliksik at development
   • Panloob na pagsusuri ng performance

4. PAGBABAHAGI NG DATA
Ang inyong impormasyon ay HINDI ibabahagi sa ibang partido nang walang inyong malinaw na nakasulat na pahintulot, maliban kung kinakailangan ng batas. Lahat ng data ay ginagawang anonymous para sa mga layunin ng pag-uulat.

5. SEGURIDAD NG DATA
Nagsasagawa kami ng angkop na teknikal at organisasyonal na hakbang sa seguridad upang protektahan ang inyong impormasyon mula sa hindi awtorisadong pag-access, pagbabago, pagbubunyag, o pagwasak. Ang data ay nakaimbak sa secure na mga server na may limitadong access.

6. PAG-IINGAT NG DATA
Ang inyong mga tugon sa survey ay iingatan para sa panahong kinakailangan upang matupad ang mga layuning nabanggit sa itaas, pagkatapos nito ay ligtas na itatapon o gagawing anonymous.

7. INYONG MGA KARAPATAN
Sa ilalim ng Data Privacy Act, mayroon kayong karapatang:
   • I-access ang inyong personal na data
   • Itama ang hindi tumpak o hindi kumpletong data
   • Hilingin ang pagtanggal ng inyong data
   • Tumutol sa pagproseso ng data
   • Data portability
   • Maghain ng reklamo sa National Privacy Commission

8. PAHINTULOT
Sa pamamagitan ng pagcheck sa kahon sa ibaba at pagpapatuloy sa survey na ito, malinaw kayong pumapayag sa pagkolekta, pagproseso, at pag-iimbak ng inyong data gaya ng inilarawan sa paunawang ito. Ang pakikilahok sa survey na ito ay boluntaryo at maaari kayong umatras anumang oras.

9. IMPORMASYON SA PAKIKIPAG-UGNAYAN
Para sa mga katanungan, alalahanin, o kahilingan tungkol sa data privacy at inyong personal na impormasyon, mangyaring makipag-ugnayan sa aming Data Protection Officer sa:
Email: dpo@institution.edu.ph
Telepono: (000) 000-0000

Ang paunawa sa privacy na ito ay huling na-update noong " . date('F d, Y') . ".";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Survey - SatisTrack</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
body {
   font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #e8f5e8 0%, #c8e6c9 100%);
    color: #2e7d32;
    min-height: 100vh;
    overflow-x: hidden;
}

.mobile-toggle {
    display: none;
    position: fixed;
    top: 20px;
    left: 20px;
    z-index: 1002;
    background: var(--primary-color);
    color: white;
    border: none;
    padding: 12px;
    border-radius: var(--radius);
    cursor: pointer;
    font-size: 18px;
    box-shadow: var(--shadow-lg);
    transition: all 0.3s ease;
}

.mobile-toggle:hover {
    background: var(--primary-dark);
    transform: translateY(-1px);
}

.sidebar {
    width: 280px;
    background: linear-gradient(135deg, #388e3c 0%, #2e7d32 100%);
    color: #ffffff;
    height: 100vh;
    padding: 0;
    position: fixed;
    box-shadow: 4px 0 20px rgba(0, 0, 0, 0.15);
    transition: all 0.3s ease;
    overflow-y: auto;
    z-index: 1000;
}

.sidebar::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(45deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.05) 100%);
    pointer-events: none;
}

.sidebar .logo-container {
    padding: 30px 20px;
    text-align: center;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    background: rgba(255,255,255,0.05);
    margin-bottom: 20px;
    position: relative;
}

.sidebar .logo-container img {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    border: 3px solid rgba(255,255,255,0.3);
    padding: 8px;
    background: rgba(255,255,255,0.1);
    transition: all 0.3s ease;
    filter: brightness(1.1);
}

.sidebar .nav-menu {
    padding: 0 15px;
}

.sidebar a {
    display: flex;
    align-items: center;
    padding: 16px 20px;
    color: rgba(255,255,255,0.9);
    font-size: 15px;
    font-weight: 500;
    text-decoration: none;
    margin-bottom: 8px;
    border-radius: 12px;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    cursor: pointer;
}

.sidebar a::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, rgba(255,255,255,0.1), rgba(255,255,255,0.2), rgba(255,255,255,0.1));
    transition: left 0.5s ease;
}

.sidebar a:hover::before {
    left: 100%;
}

.sidebar a i {
    font-size: 18px;
    margin-right: 15px;
    width: 20px;
    text-align: center;
    opacity: 0.9;
}

.sidebar a:hover {
    background: rgba(255,255,255,0.15);
    color: #ffffff;
    transform: translateX(8px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.sidebar a.active {
    background: rgba(255,255,255,0.2);
    color: #ffffff;
    font-weight: 600;
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
    border-left: 4px solid #ffffff;
}

.sidebar .menu-section {
    margin: 30px 0 15px 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    color: rgba(255,255,255,0.6);
    letter-spacing: 1px;
}

.sidebar .dropdown {
    position: relative;
}

.sidebar .dropdown-content {
    display: none;
    padding-left: 15px;
    background: rgba(0, 0, 0, 0.1);
    border-radius: 0 0 12px 12px;
    margin-bottom: 8px;
}

.sidebar .dropdown-content a {
    padding: 12px 20px 12px 35px;
    font-size: 14px;
    background: transparent;
    margin-bottom: 0;
}

.dropdown-icon {
    transition: transform 0.3s ease;
}

.dropdown-toggle.open .dropdown-icon {
    transform: rotate(180deg);
}
        .main {
            margin-left: 280px;
            padding: 40px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
        }

        .topbar h1 {
            font-size: 28px;
            font-weight: 800;
            color: #2e7d32;
        }

        .topbar-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .language-toggle {
            background: #fff3e0;
            color: #f57c00;
            padding: 10px 20px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-size: 13px;
        }

        .language-toggle:hover {
            background: #f57c00;
            color: white;
        }

        .back-btn {
            background: #f5f5f5;
            color: #666;
            padding: 10px 20px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background: #e0e0e0;
        }

        .form-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 16px;
            padding: 35px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            max-width: 1000px;
            margin: 0 auto;
        }

        .form-section {
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: #2e7d32;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-weight: 600;
            color: #2e7d32;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-input,
        .form-textarea,
        .form-select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
        }

        .form-input:focus,
        .form-textarea:focus,
        .form-select:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }

        .form-textarea {
            resize: vertical;
            min-height: 100px;
        }

        .privacy-scroll-container {
            border: 2px solid #ff9800;
            border-radius: 10px;
            padding: 20px;
            max-height: 400px;
            overflow-y: auto;
            background: #fff3e0;
            margin-bottom: 15px;
            box-shadow: inset 0 2px 8px rgba(0,0,0,0.05);
        }

        .privacy-scroll-container::-webkit-scrollbar {
            width: 10px;
        }

        .privacy-scroll-container::-webkit-scrollbar-track {
            background: #ffe0b2;
            border-radius: 5px;
        }

        .privacy-scroll-container::-webkit-scrollbar-thumb {
            background: #ff9800;
            border-radius: 5px;
        }

        .privacy-scroll-container::-webkit-scrollbar-thumb:hover {
            background: #f57c00;
        }

        .privacy-text {
            line-height: 1.8;
            color: #555;
            font-size: 13px;
            white-space: pre-wrap;
        }

        .privacy-accept-section {
            background: white;
            border: 2px solid #4caf50;
            border-radius: 10px;
            padding: 20px;
            margin-top: 15px;
        }

        .privacy-checkbox-group {
            display: flex;
            align-items: start;
            gap: 12px;
        }

        .privacy-checkbox-group input[type="checkbox"] {
            width: 24px;
            height: 24px;
            cursor: pointer;
            margin-top: 2px;
            flex-shrink: 0;
        }

        .privacy-checkbox-group label {
            font-weight: 600;
            color: #2e7d32;
            font-size: 14px;
            line-height: 1.6;
            cursor: pointer;
        }

        .privacy-tools {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }

        .tool-btn {
            padding: 8px 15px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
        }

        .tool-btn.speak {
            background: #e3f2fd;
            color: #1976d2;
        }

        .tool-btn.speak:hover {
            background: #1976d2;
            color: white;
        }

        .tool-btn.stop {
            background: #ffebee;
            color: #d32f2f;
        }

        .tool-btn.stop:hover {
            background: #d32f2f;
            color: white;
        }

        .questions-container {
            border: 2px dashed #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            min-height: 100px;
        }

        .question-item {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            position: relative;
        }

        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .question-number {
            font-weight: 700;
            color: #2e7d32;
            font-size: 16px;
        }

        .delete-question {
            background: #ffebee;
            color: #d32f2f;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
        }

        .delete-question:hover {
            background: #d32f2f;
            color: white;
        }

        .options-container {
            margin-top: 15px;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 8px;
        }

        .option-item {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
        }

        .option-input {
            flex: 1;
            padding: 8px 12px;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            font-size: 13px;
        }

        .remove-option {
            background: #ffebee;
            color: #d32f2f;
            border: none;
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }

        .add-option {
            background: #e8f5e9;
            color: #2e7d32;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            margin-top: 10px;
        }

        .add-question-btn {
            background: linear-gradient(135deg, #388e3c 0%, #2e7d32 100%);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 20px auto;
            transition: all 0.3s ease;
        }

        .add-question-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(56, 142, 60, 0.4);
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #e0e0e0;
        }

        .submit-btn {
            background: linear-gradient(135deg, #388e3c 0%, #2e7d32 100%);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            font-size: 15px;
            transition: all 0.3s ease;
        }

        .submit-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(56, 142, 60, 0.4);
        }

        .submit-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        .cancel-btn {
            background: #f5f5f5;
            color: #666;
            padding: 14px 30px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            font-size: 15px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .current-language-badge {
            display: inline-block;
            background: #e8f5e9;
            color: #2e7d32;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 10px;
        }

        @media(max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .main {
                margin-left: 0;
                padding: 20px;
            }

            .topbar {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .topbar-actions {
                width: 100%;
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>

<button class="mobile-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

<aside class="sidebar" id="sidebar">
    <div class="logo-container">
        <img src="logo/isu.png" alt="ISU Logo">
    </div>
    <div class="nav-menu">
        <div class="menu-section">Main</div>
        <a href="admin_dashboard.php" >
            <i class="fas fa-chart-line"></i> 
            <span>Dashboard</span>
        </a>
        <a href="admin_generate_code.php">
            <i class="fas fa-key"></i> 
            <span>Generate Code</span>
        </a>
        
        <div class="menu-section">Management</div>
        <div class="dropdown">
            <a href="#" onclick="toggleDropdown(event, 'surveyDropdown')" class="dropdown-toggle">
                <i class="fas fa-clipboard-list"></i> 
                <span>Surveys</span>
                <i class="fas fa-caret-down dropdown-icon" style="margin-left: auto;"></i>
            </a>
            <div class="dropdown-content" id="surveyDropdown">
                <a href="create_survey.php"class="active"><i class="fas fa-plus-circle"></i> Create Survey</a>
                <a href="edit_surveys_list.php"><i class="fas fa-edit"></i> Edit Survey</a>
                <a href="delete_surveys_list.php"><i class="fas fa-trash-alt"></i> Delete Survey</a>
                <a href="surveys.php"><i class="fas fa-list-alt"></i> View Survey</a>
            </div>
        </div>
       <a href="manage_users.php">
            <i class="fas fa-users-cog"></i> 
            <span>Clients</span>
        </a>
        <a href="reports.php">
            <i class="fas fa-chart-bar"></i> 
            <span>Reports</span>
        </a>
        
        <div class="menu-section">System</div>
        <a href="settings.php">
            <i class="fas fa-cog"></i> 
            <span>Settings</span>
        </a>
    </div>
</aside>

<div class="main">
    <div class="topbar">
        <h1>
            <i class="fas fa-plus-circle"></i> 
            <span id="pageTitle">Create New Survey</span>
            <span class="current-language-badge" id="currentLangBadge">English</span>
        </h1>
        <div class="topbar-actions">
            <button class="language-toggle" onclick="toggleLanguage()">
                <i class="fas fa-language"></i>
                <span id="langToggleText">Switch to Tagalog</span>
            </button>
            <button class="back-btn" onclick="window.location.href='surveys.php'">
                <i class="fas fa-arrow-left"></i> <span id="backBtnText">Back to Surveys</span>
            </button>
        </div>
    </div>

    <form method="POST" class="form-container" id="surveyForm">
        <div class="form-section">
            <div class="section-title">
                <i class="fas fa-info-circle"></i>
                <span id="sectionBasicTitle">Basic Information</span>
            </div>
            
            <div class="form-group">
                <label class="form-label" id="labelTitle">Survey Title *</label>
                <input type="text" name="title" class="form-input" required placeholder="Enter survey title" id="inputTitle">
            </div>
            
            <div class="form-group">
                <label class="form-label" id="labelDesc">Description</label>
                <textarea name="description" class="form-textarea" placeholder="Brief description of the survey purpose" id="inputDesc"></textarea>
            </div>
        </div>

        <div class="form-section">
            <div class="section-title">
                <i class="fas fa-shield-alt"></i>
                <span id="sectionPrivacyTitle">Data Privacy Notice</span>
            </div>
            
            <div class="privacy-tools">
                <button type="button" class="tool-btn speak" onclick="readPrivacyNotice('en')">
                    <i class="fas fa-volume-up"></i> <span id="btnReadEn">Read in English</span>
                </button>
                <button type="button" class="tool-btn speak" onclick="readPrivacyNotice('tl')">
                    <i class="fas fa-volume-up"></i> <span id="btnReadTl">Basahin sa Tagalog</span>
                </button>
                <button type="button" class="tool-btn stop" onclick="stopReading()">
                    <i class="fas fa-stop"></i> <span id="btnStop">Stop Reading</span>
                </button>
            </div>
            
           <div class="form-group">
    <label class="form-label" id="labelPrivacy">Data Privacy Notice *</label>
    <textarea name="data_privacy" id="privacyText" class="form-textarea privacy-scroll-container" required><?php echo htmlspecialchars($default_privacy); ?></textarea>
</div>

            
            <div class="privacy-accept-section">
                <div class="privacy-checkbox-group">
                    <input type="checkbox" id="privacyAccept" onchange="toggleSubmitButton()">
                    <label for="privacyAccept" id="acceptLabel">
                        I have read and understood the Data Privacy Notice above, and I agree to proceed with creating this survey.
                    </label>
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="section-title">
                <i class="fas fa-question-circle"></i>
                <span id="sectionQuestionsTitle">Survey Questions</span>
            </div>
            
            <div class="questions-container" id="questionsContainer">
                <!-- Questions will be added dynamically -->
            </div>
            
            <button type="button" class="add-question-btn" onclick="addQuestion()">
                <i class="fas fa-plus"></i> <span id="btnAddQuestion">Add Question</span>
            </button>
        </div>

        <div class="form-actions">
            <button type="button" class="cancel-btn" onclick="window.location.href='surveys.php'">
                <span id="btnCancel">Cancel</span>
            </button>
            <button type="submit" class="submit-btn" id="submitBtn" disabled>
                <i class="fas fa-save"></i> <span id="btnSubmit">Create Survey</span>
            </button>
        </div>
    </form>
</div>

<script>
let questionCount = 0;
let currentLanguage = 'en';
let speechSynthesis = window.speechSynthesis;
let currentUtterance = null;

const privacyTextEn = <?php echo json_encode($default_privacy); ?>;
const privacyTextTl = <?php echo json_encode($default_privacy_tl); ?>;

const translations = {
    en: {
        pageTitle: 'Create New Survey',
        langToggle: 'Switch to Tagalog',
        langBadge: 'English',
        backBtn: 'Back to Surveys',
        sectionBasic: 'Basic Information',
        labelTitle: 'Survey Title *',
        labelDesc: 'Description',
        sectionPrivacy: 'Data Privacy Notice',
        btnReadEn: 'Read in English',
        btnReadTl: 'Basahin sa Tagalog',
        btnStop: 'Stop Reading',
        acceptLabel: 'I have read and understood the Data Privacy Notice above, and I agree to proceed with creating this survey.',
        sectionQuestions: 'Survey Questions',
        btnAddQuestion: 'Add Question',
        btnCancel: 'Cancel',
        btnSubmit: 'Create Survey',
        questionLabel: 'Question',
        questionTextLabel: 'Question Text *',
        questionTypeLabel: 'Question Type *',
        typeText: 'Short Text',
        typeTextarea: 'Long Text',
        typeDropdown: 'Dropdown',
        typeRadio: 'Radio Buttons',
        typeCheckbox: 'Checkboxes',
        typeRating: 'Rating (1-5 Stars)',
        optionsLabel: 'Options',
        addOption: 'Add Option',
        requiredLabel: 'Required Question',
        removeBtn: 'Remove'
    },
    tl: {
        pageTitle: 'Lumikha ng Bagong Survey',
        langToggle: 'Lumipat sa English',
        langBadge: 'Tagalog',
        backBtn: 'Bumalik sa mga Survey',
        sectionBasic: 'Pangunahing Impormasyon',
        labelTitle: 'Pamagat ng Survey *',
        labelDesc: 'Paglalarawan',
        sectionPrivacy: 'Paunawa sa Privacy ng Data',
        btnReadEn: 'Basahin sa Ingles',
        btnReadTl: 'Basahin sa Tagalog',
        btnStop: 'Ihinto ang Pagbasa',
        acceptLabel: 'Nabasa at naintindihan ko ang Paunawa sa Privacy ng Data sa itaas, at sumasang-ayon akong magpatuloy sa paglikha ng survey na ito.',
        sectionQuestions: 'Mga Tanong sa Survey',
        btnAddQuestion: 'Magdagdag ng Tanong',
        btnCancel: 'Kanselahin',
        btnSubmit: 'Lumikha ng Survey',
        questionLabel: 'Tanong',
        questionTextLabel: 'Teksto ng Tanong *',
        questionTypeLabel: 'Uri ng Tanong *',
        typeText: 'Maikling Teksto',
        typeTextarea: 'Mahabang Teksto',
        typeDropdown: 'Dropdown',
        typeRadio: 'Radio Buttons',
        typeCheckbox: 'Checkboxes',
        typeRating: 'Rating (1-5 Bituin)',
        optionsLabel: 'Mga Pagpipilian',
        addOption: 'Magdagdag ng Pagpipilian',
        requiredLabel: 'Kinakailangang Tanong',
        removeBtn: 'Alisin'
    }
};

function toggleLanguage() {
    currentLanguage = currentLanguage === 'en' ? 'tl' : 'en';
    const t = translations[currentLanguage];
    
    document.getElementById('pageTitle').textContent = t.pageTitle;
    document.getElementById('langToggleText').textContent = t.langToggle;
    document.getElementById('currentLangBadge').textContent = t.langBadge;
    document.getElementById('backBtnText').textContent = t.backBtn;
    document.getElementById('sectionBasicTitle').textContent = t.sectionBasic;
    document.getElementById('labelTitle').textContent = t.labelTitle;
    document.getElementById('labelDesc').textContent = t.labelDesc;
    document.getElementById('sectionPrivacyTitle').textContent = t.sectionPrivacy;
    document.getElementById('btnReadEn').textContent = currentLanguage === 'en' ? 'Read in English' : 'Basahin sa Ingles';
    document.getElementById('btnReadTl').textContent = currentLanguage === 'en' ? 'Basahin sa Tagalog' : 'Read in Tagalog';
    document.getElementById('btnStop').textContent = t.btnStop;
    document.getElementById('acceptLabel').textContent = t.acceptLabel;
    document.getElementById('sectionQuestionsTitle').textContent = t.sectionQuestions;
    document.getElementById('btnAddQuestion').textContent = t.btnAddQuestion;
    document.getElementById('btnCancel').textContent = t.btnCancel;
    document.getElementById('btnSubmit').textContent = t.btnSubmit;
    
    document.getElementById('privacyText').textContent = currentLanguage === 'en' ? privacyTextEn : privacyTextTl;
    document.getElementById('dataPrivacyInput').value = currentLanguage === 'en' ? privacyTextEn : privacyTextTl;
    
    updateQuestionLabels();
}

function updateQuestionLabels() {
    const t = translations[currentLanguage];
    document.querySelectorAll('.question-item').forEach((item, index) => {
        const labels = item.querySelectorAll('.form-label');
        if (labels[0]) labels[0].textContent = t.questionTextLabel;
        if (labels[1]) labels[1].textContent = t.questionTypeLabel;
        
        const deleteBtn = item.querySelector('.delete-question');
        if (deleteBtn) {
            deleteBtn.innerHTML = `<i class="fas fa-trash"></i> ${t.removeBtn}`;
        }
        
        const requiredLabel = item.querySelector('.checkbox-group label');
        if (requiredLabel) requiredLabel.textContent = t.requiredLabel;
    });
}

function readPrivacyNotice(lang) {
    if (speechSynthesis.speaking) {
        speechSynthesis.cancel();
    }
    
    const text = lang === 'en' ? privacyTextEn : privacyTextTl;
    
    currentUtterance = new SpeechSynthesisUtterance(text);
    currentUtterance.lang = lang === 'tl' ? 'fil-PH' : 'en-US';
    currentUtterance.rate = 0.85;
    currentUtterance.pitch = 1;
    currentUtterance.volume = 1;
    
    speechSynthesis.speak(currentUtterance);
}

function stopReading() {
    if (speechSynthesis.speaking) {
        speechSynthesis.cancel();
    }
}

function toggleSubmitButton() {
    const checkbox = document.getElementById('privacyAccept');
    const submitBtn = document.getElementById('submitBtn');
    submitBtn.disabled = !checkbox.checked;
}

function addQuestion() {
    questionCount++;
    const container = document.getElementById('questionsContainer');
    const t = translations[currentLanguage];
    
    const questionDiv = document.createElement('div');
    questionDiv.className = 'question-item';
    questionDiv.id = `question-${questionCount}`;
    
    questionDiv.innerHTML = `
        <div class="question-header">
            <span class="question-number">${t.questionLabel} ${questionCount}</span>
            <button type="button" class="delete-question" onclick="removeQuestion(${questionCount})">
                <i class="fas fa-trash"></i> ${t.removeBtn}
            </button>
        </div>
        
        <div class="form-group">
            <label class="form-label">${t.questionTextLabel}</label>
            <input type="text" name="questions[${questionCount}][text]" class="form-input" required>
        </div>
        
        <div class="form-group">
            <label class="form-label">${t.questionTypeLabel}</label>
            <select name="questions[${questionCount}][type]" class="form-select" onchange="handleTypeChange(${questionCount}, this.value)" required>
                <option value="text">${t.typeText}</option>
                <option value="textarea">${t.typeTextarea}</option>
                <option value="dropdown">${t.typeDropdown}</option>
                <option value="radio">${t.typeRadio}</option>
                <option value="checkbox">${t.typeCheckbox}</option>
                <option value="rating">${t.typeRating}</option>
            </select>
        </div>
        
        <div class="options-container" id="options-${questionCount}" style="display: none;">
            <label class="form-label">${t.optionsLabel}</label>
            <div id="options-list-${questionCount}"></div>
            <button type="button" class="add-option" onclick="addOption(${questionCount})">
                <i class="fas fa-plus"></i> ${t.addOption}
            </button>
        </div>
        
        <div class="checkbox-group">
            <input type="checkbox" name="questions[${questionCount}][required]" id="required-${questionCount}" checked>
            <label for="required-${questionCount}">${t.requiredLabel}</label>
        </div>
    `;
    
    container.appendChild(questionDiv);
}

function removeQuestion(id) {
    const question = document.getElementById(`question-${id}`);
    const t = translations[currentLanguage];
    const confirmMsg = currentLanguage === 'en' 
        ? 'Are you sure you want to remove this question?' 
        : 'Sigurado ka bang gusto mong alisin ang tanong na ito?';
    
    if (question && confirm(confirmMsg)) {
        question.remove();
    }
}

function handleTypeChange(questionId, type) {
    const optionsContainer = document.getElementById(`options-${questionId}`);
    
    if (type === 'dropdown' || type === 'radio' || type === 'checkbox') {
        optionsContainer.style.display = 'block';
        const optionsList = document.getElementById(`options-list-${questionId}`);
        if (optionsList.children.length === 0) {
            addOption(questionId);
            addOption(questionId);
        }
    } else {
        optionsContainer.style.display = 'none';
    }
}

let optionCounters = {};

function addOption(questionId) {
    if (!optionCounters[questionId]) {
        optionCounters[questionId] = 0;
    }
    optionCounters[questionId]++;
    
    const optionsList = document.getElementById(`options-list-${questionId}`);
    const optionDiv = document.createElement('div');
    optionDiv.className = 'option-item';
    optionDiv.id = `option-${questionId}-${optionCounters[questionId]}`;
    
    const placeholder = currentLanguage === 'en' 
        ? `Option ${optionCounters[questionId]}` 
        : `Pagpipilian ${optionCounters[questionId]}`;
    
    optionDiv.innerHTML = `
        <input type="text" name="questions[${questionId}][options][]" class="option-input" placeholder="${placeholder}" required>
        <button type="button" class="remove-option" onclick="removeOption(${questionId}, ${optionCounters[questionId]})">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    optionsList.appendChild(optionDiv);
}

function removeOption(questionId, optionId) {
    const option = document.getElementById(`option-${questionId}-${optionId}`);
    if (option) {
        option.remove();
    }
}

window.addEventListener('DOMContentLoaded', function() {
    addQuestion();
});

document.getElementById('surveyForm').addEventListener('submit', function(e) {
    const questions = document.querySelectorAll('.question-item');
    if (questions.length === 0) {
        e.preventDefault();
        const msg = currentLanguage === 'en' 
            ? 'Please add at least one question to the survey.' 
            : 'Mangyaring magdagdag ng kahit isang tanong sa survey.';
        alert(msg);
        return false;
    }
});
  
document.addEventListener('click', function(e) {
    const sidebar = document.getElementById('sidebar');
    const toggle = document.querySelector('.mobile-toggle');
    
    if (window.innerWidth <= 768) {
        if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
            sidebar.classList.remove('mobile-open');
        }
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && window.innerWidth <= 768) {
        document.getElementById('sidebar').classList.remove('mobile-open');
    }
});
    
</script>

</body>
</html>