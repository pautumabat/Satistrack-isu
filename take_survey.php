<?php
session_start();
include(__DIR__ . '/db_satistrack.php');

$survey_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$success = isset($_GET['success']) ? true : false;

// Check if user is authenticated via survey login
$is_authenticated = isset($_SESSION['survey_authenticated']) && $_SESSION['survey_authenticated'] === true;
$session_code = isset($_SESSION['survey_code']) ? $_SESSION['survey_code'] : '';
$client_type = isset($_SESSION['client_type']) ? $_SESSION['client_type'] : '';

// If not authenticated and trying to access a specific survey, redirect to login
if ($survey_id > 0 && !$is_authenticated && !$success) {
    header("Location: user_login.php");
    exit();
}

$code_valid = $is_authenticated;
$code = $session_code;
$code_error = '';

// Handle survey submission - STORE ALL IN ONE TABLE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$success) {
    $survey_id = isset($_POST['survey_id']) ? intval($_POST['survey_id']) : 0;

    if (!$is_authenticated) {
        die("Session expired. Please login again.");
    }

    // Collect all answers as JSON
    $all_answers = [];
    if (isset($_POST['answers']) && is_array($_POST['answers'])) {
        foreach ($_POST['answers'] as $question_id => $answer) {
            $all_answers[intval($question_id)] = is_array($answer) ? $answer : $answer;
        }
    }

    // User ID (if applicable)
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    
    // Get survey code from session
    $survey_code = isset($_SESSION['survey_code']) ? $_SESSION['survey_code'] : null;

    // Store everything in ONE row in survey_responses table
    $answers_json = json_encode($all_answers);
    
    $stmt = $conn->prepare("
        INSERT INTO survey_responses 
        (survey_id, user_id, survey_code, answers_data, submitted_at, client_type) 
        VALUES (?, ?, ?, ?, NOW(), ?)
    ");

    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("iisss", $survey_id, $user_id, $survey_code, $answers_json, $client_type);
    
    if (!$stmt->execute()) {
        die("Error submitting survey response: " . $stmt->error);
    }

    $stmt->close();
    
    // Mark the code as used in survey_codes table
    if ($survey_code) {
        $update_code = $conn->prepare("UPDATE survey_codes SET status = 'used' WHERE code = ? AND status = 'unused'");
        $update_code->bind_param("s", $survey_code);
        $update_code->execute();
        $update_code->close();
    }

    // Clear session variables
    unset($_SESSION['survey_authenticated'], $_SESSION['survey_code'], $_SESSION['client_type'], $_SESSION['survey_id']);

    // Redirect with success
    header("Location: take_survey.php?id=" . $survey_id . "&success=1");
    exit();
}

// Fetch survey details if ID is provided
$survey = null;
$questions = [];
if ($survey_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM surveys WHERE survey_id = ? AND status = 'active'");
    $stmt->bind_param("i", $survey_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $survey = $result->fetch_assoc();
    $stmt->close();

    if ($survey) {
        $q_stmt = $conn->prepare("SELECT * FROM survey_questions WHERE survey_id = ? ORDER BY question_order ASC");
        $q_stmt->bind_param("i", $survey_id);
        $q_stmt->execute();
        $q_result = $q_stmt->get_result();
        while ($row = $q_result->fetch_assoc()) {
            $questions[] = $row;
        }
        $q_stmt->close();
    }
}

// Define offices and their services
$offices_services = [
    'Resource Generation and Management Office' => [
        'External Services' => [
            'Rental of Stalls: Food Court and Ambulant',
            'Lease/Rentals of Facilities & other Equipment',
            'Issuance of ID to Incoming Freshmen Students',
            'Re-issue of ID Due to Loss and Damaged ID',
            'Rental of Cap and Gown',
            'Printing of College Diploma (Second Copy and with Correction)',
            'Printing jobs (form/s, commencement and recognition program, diploma for graduation)'
        ],
        'Internal Services' => [
            'Issuance of Agency ID (Teaching and Non-Teaching)',
            'Issuance of Transaction ID (Teaching and Non-Teaching)',
            'Re-issuance and Updating of Transaction and Agency ID',
            'Re-issue of ID Due to Loss and Damaged ID',
            'Land Rentals: Rice and Corn Scheme',
            'Request for Purchase Request Form (Initial Fund)',
            'Preparation/Processing of Voucher for payment to Supplier',
            'Preparation, Processing, Obligation of Voucher for reimbursement'
        ]
    ],
	'Cashier\'s Office' => [
        'External Services' => [
            'Payment of Tuition Fee and Miscellaneous Fee',
            'Online Payment of Tuition Fee and Miscellaneous Fee',
            'Payment of Completion Fee, Declaration of Loss, Certificate of Good Moral',
            'Disbursement of Scholarship Grants'
        ]
    ],
    'Infirmary' => [
        'External Services' => [
            'Availing of Health Services (Medical)',
            'Availing of Health Services (Dental)'
        ],
        'Internal Services' => [
            'Availing of Health Services (Medical)',
            'Availing of Health Services (Dental)'
        ]
    ],
    'Library' => [
        'External Services' => [
            'Borrowing/Loaning/Returning Books and other Materials',
            'Issuance of Borrower\'s Card',
            'Referral Service',
            'Signing of Clearance',
            'Internet Services',
            'Selection & Acquisition of Books and Other Materials'
        ]
    ],
    'Office of Student Affairs and Services' => [
        'External Services' => [
            'College Admission Test',
            'Psychological Testing for College Students – Individual Testing',
            'Psychological Testing for College Students – Group Testing',
            'Guidance and Counselling Services',
            'Issuance of Certificate of Good Moral Character',
            'Student Housing',
            'Signing of Activity Permit',
            'Signing of Student Clearances',
            'Vocational and Placement Services',
            'Scholarship Services',
            'Accreditation of Student Organization'
        ]
    ],
    'Records Office' => [
        'External Services' => [
            'Authentication of Documents',
            'Issuance of Various Documents',
            'Issuance of Data/Information',
            'Issuance of Certificate of Appearance',
            'Receiving and forwarding of incoming documents',
            'Receiving and forwarding of incoming (Emailed communications)'
        ],
        'Internal Services' => [
            'Authentication of Documents',
            'Issuance of Various Documents',
            'Issuance of Data/Information',
            'Issuance of Document Code for newly generated documents/revision',
            'Updating/revising of documented information',
            'Removing of documented information',
            'Dissemination of documents (communications, endorsement, etc.)',
            'Receiving and forwarding of incoming documents',
            'Issuance of Certificate of Appearance'
        ]
    ],
    'Registrar\'s Office' => [
        'External Services' => [
            'Registration of New Freshmen students',
            'Registration of continuing regular students',
            'Registration of irregular students',
            'Registration of incoming transferee students',
            'Adding/dropping of subjects',
            'Completion, Validation, and Substitution of Subject',
            'Application for Graduation and Evaluation of Records of Students',
            'Issuance of Requested Academic Documents/Records (for 2014 & below)',
            'Issuance of Requested Academic Documents/Records (for 2015 to present)',
            'Issuance of transfer credentials for outgoing transferee students',
            'Issuance of certification, authentication and verification (cav)'
        ]
    ],
    'Office of the President' => [
        'Internal Services' => [
            'Receiving of documents for signature/action',
            'Releasing of documents'
        ]
    ],
    'Office of the Vice Presidents' => [
        'Internal Services' => [
            'Processing of Vouchers – VP AFS',
            'Communication – VP AFS',
            'Processing of Purchase Request – VP AFS',
            'List of Due and Demandable Accounts Payable – VP AFS',
            'Memorandum of Agreement – VP AFS',
            'Communication – VP ARA',
            'Communication – VP Planning, MIS, External Linkages',
            'Communication – VP Research Development Extension and Training',
            'Approval of R&D Proposal for issuance of designation',
            'Request for Published Research Output, IPO issued Certificates',
			'Processing of Vouchers'
        ]
    ],
	'Office of the Executive Officer' => [
		'External Services' => [
			'Approval/Recommending Approval (Inter-office Communication and Transactions)',
			'Approval and Releasing of Travel Orders',
			'Approval of Leave Form',
			'Approval of Request for Transportation',
			'Approval of Request on the Utilization of Facilities',
			'Approval of College/Unit PPMP and APP',
		],
		'Internal Services' => [
			'Approval/Recommending Approval (Inter-office Communication and Transactions)'
		]
	],
	'Accounting Office' => [
		'External Services' => [
			'Signing of Clearance'
		],
		'Internal Services' => [
			'Processing of vouchers',
			'Preparation of Tax Certificates'
		]
	],
	'Budget Office' => [
		'External Services' => [
			'Allocation, obligation, and processing Disbursement Voucher'
		],
		'Internal Services' => [
			'Allocate, obligate and process Disbursement Voucher'
		]
	],
	'Human Resource Management Office' => [
		'Internal Services' => [
			'Hiring of Faculty (Permanent/Temporary/Contract of Service)',
			'Hiring of Non-Teaching (Permanent/Temporary)',
			'Receiving and checking of DTR’s/Biometric for Faculty and Non-Teaching',
			'Type of Leave to be availed of',
			'Application for Terminal Leave',
			'Issuance of Certificate of Employment (COE) for Faculty and Non-Teaching',
			'Issuance of Service Record (SR) for Faculty and Non-Teaching',
			'Issuance of Daily Time Record (DTR)/Biometric for Faculty and Non-Teaching',
			'Preparation of Contract of Service for Faculty Personnel',
			'Preparation of Contract of Service Non-Teaching and Job Order (New & Renewal)',
			'Payroll Preparation for Contract of Service Faculty employees',
			'Preparation of Payroll for Contract of Service (COS)/Job Order (JO) Non-Teaching Personnel',
			'Payroll preparation of Salary, PERA and voucher of remittances of Casual and Contractual employees',
			'Payroll Preparation for All Personnel Benefits of Permanent/Temporary Employees',
			'Preparation of Net Take Home Pay for Permanent/Temporary/Casual/Contractual Employees',
			'Preparation of Special Order (SO)',
			'Receiving, Recording and Releasing of Contracts of Faculty and Non-Teaching',
			'Remittance and Voucher preparation for GSIS',
			'Preparation of Plantilla of Casual',
			'Publication of Vacant Positions for Non-Academic Staff',
			'Availment of Staff Development Programs',
			'Preparation/Issuance of Notice of Salary Adjustment'
		]
	],
	'ICT-Infra Office' => [
		'External Services' => [
			'Issuance of WiFi Voucher to Students'
			],
		'Internal Service' => [
			'ICT services'
			]
	],
	'Internal Audit Services' => [
		'Internal Services' => [
			'Request for Audit Reports',
			'Special Audit - Assurance and Advisory'
		]
	],
	'Management Information System Office' => [
		'Internal Services' => [
			'Data & Information Management & Services (DIMS)',
			'Creative Media Services',
			'Information Technology Systems Development Services',
			'Network Management & Services (NIMS)'
		]
	],
	'Procurement Office' => [
		'Internal Services' => [
			'Pre- procurement process - with an ABC of less than 50,000.00',
			'Procurement Process'
		]
	],
	'Quality Assurance Office' => [
		'Internal Services' => [
			'Planning Process',
			'Monitoring and Assessment of Performance',
			'Management Review',
			'Client Satisfaction Measurement Survey',
			'Internal Quality Audit'
		]
	],
	'Supply Office' => [
		'External Services' => [
			'Delivery of Goods by the Supplier',
			'Acceptance of Deliveries',
			'Preparation of Agency Procurement Request from DBM'
		],
		'Internal Services' => [
			'Issuance of Supplies and Equipment',
			'Signing of Clearance for retirement, study leave and transfer'
		]
	],
	'Infrastructure Office' => [
		'Internal Services' => [
			'Issuance of Program of Work for Big Projects',
			'Issuance of Program of Work for Repair Small Value Project',
			'Issuance of Program of Work for construction of Small Value',
			'Issuance of Summary of Work Accomplished and Certificate of Inspection and Evaluation',
			'Issuance of Certificate of Inspection and Evaluation for Completed Small Value Projects',
			'Issuance of Site Inspection Certificate for Big Projects'
		]
	],
	'General Services Office' => [
		'Internal Services' => [
			'Transportation Services'
		]
	],
	'Safety and Security Office' => [
		'External Services' => [
			'Issuance and Renewal of registration of accredited tricycle'
		]
	]
];

// Question translations mapping
$question_translations = [
    // Common satisfaction questions
    'How satisfied are you with the service?' => 'Gaano ka nasiyahan sa serbisyo?',
    'How would you rate the quality?' => 'Paano mo ie-rate ang kalidad?',
    'How likely are you to recommend this service?' => 'Gaano kataas ang posibilidad na irekomenda mo ang serbisyong ito?',
    'What office did you visit?' => 'Anong opisina ang iyong binisita?',
    'What service did you avail?' => 'Anong serbisyo ang iyong kinuha?',
    'Please provide additional comments' => 'Mangyaring magbigay ng karagdagang komento',
    'Rate your overall experience' => 'I-rate ang iyong kabuuang karanasan',
    
    // Satisfaction levels
    'Very Satisfied' => 'Lubhang Nasiyahan',
    'Satisfied' => 'Nasiyahan',
    'Neutral' => 'Walang Kinikilingan',
    'Dissatisfied' => 'Hindi Nasiyahan',
    'Very Dissatisfied' => 'Lubhang Hindi Nasiyahan',
    
    // Quality ratings
    'Excellent' => 'Napakahusay',
    'Good' => 'Mabuti',
    'Fair' => 'Katamtaman',
    'Poor' => 'Hindi Maganda',
    'Very Poor' => 'Napakasama',
    
    // Likelihood
    'Very Likely' => 'Malamang',
    'Likely' => 'Posible',
    'Unlikely' => 'Hindi Malamang',
    'Very Unlikely' => 'Lubhang Hindi Malamang',
    
    // Common phrases
    'Yes' => 'Oo',
    'No' => 'Hindi',
    'Other' => 'Iba pa',
    'N/A' => 'Hindi Naaangkop'
];

// Privacy text in English
$privacy_en = <<<EOD
DATA PRIVACY NOTICE

In line with its unwavering commitment to public trust and institutional integrity, Isabela State University - Echague (ISU-E) strictly adheres to the fundamental principles of confidentiality and data privacy. This adherence is executed in full compliance with the provisions set forth in the Republic Act No. 10173 (Data Privacy Act of 2012), underscoring the University's deep respect for individual rights and the security of information. As this essential survey necessitates the collection of certain personal information, including but not limited to identification and contact details, ISU-E formally issues this disclosure to all interested parties. This serves to transparently inform you of our established policy and commitment concerning the appropriate collection, diligent use, secure storage, and responsible disclosure of all personal data received. Participation in this survey signifies an acknowledgment and understanding of these privacy terms.
EOD;

// Privacy text in Filipino
$privacy_tl = <<<EOD
PAUNAWA SA PRIVACY NG DATA

Alinsunod sa walang kapantay na pangako ng pampublikong tiwala, ang Isabela State University - Echague (ISU-E) ay mahigpit na sumusunod sa mga prinsipyo ng pagiging kumpidensyal at privacy ng datos, alinsunod sa mga probisyon ng Republic Act No. 10173 (Data Privacy Act of 2012). Dahil ang mahalagang survey na ito ay nangangailangan ng pagkolekta ng ilang personal na impormasyon, pormal na ipinapaalam ng ISU-E sa lahat ng interesadong partido ang patakaran nito tungkol sa angkop na pagkolekta, maingat na paggamit, ligtas na pag-iimbak, at responsableng pagbubunyag ng lahat ng natanggap na personal na datos.
EOD;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $survey ? htmlspecialchars($survey['title']) : 'Available Surveys'; ?> - SatisTrack</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-green: #2e7d32;
            --primary-light: #4caf50;
            --primary-dark: #1b5e20;
            --accent-green: #66bb6a;
            --accent-light: #81c784;
            --bg-gradient-start: #e8f5e9;
            --bg-gradient-end: #c8e6c9;
            --card-bg: rgba(255, 255, 255, 0.98);
            --shadow-sm: 0 4px 15px rgba(0, 0, 0, 0.08);
            --shadow-md: 0 8px 25px rgba(0, 0, 0, 0.12);
            --shadow-lg: 0 12px 40px rgba(0, 0, 0, 0.15);
            --border-radius: 20px;
            --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, var(--bg-gradient-start) 0%, var(--bg-gradient-end) 100%);
            color: var(--primary-green);
            min-height: 100vh;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(76, 175, 80, 0.05) 0%, transparent 70%);
            animation: rotate 30s linear infinite;
            pointer-events: none;
            z-index: 0;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .header {
            text-align: center;
            margin-bottom: 50px;
            animation: fadeInDown 0.8s ease-out;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logo {
            width: 140px;
            height: 140px;
            margin: 0 auto 25px;
            border-radius: 50%;
            border: 5px solid var(--primary-green);
            padding: 15px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 30px rgba(46, 125, 50, 0.25);
            transition: var(--transition);
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .logo:hover {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 15px 40px rgba(46, 125, 50, 0.35);
        }

        .logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .header h1 {
            font-size: 42px;
            font-weight: 900;
            color: var(--primary-green);
            margin-bottom: 15px;
            text-shadow: 3px 3px 6px rgba(0,0,0,0.1);
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .header p {
            font-size: 18px;
            color: #555;
            line-height: 1.8;
            font-weight: 500;
        }

        .language-switcher {
            text-align: center;
            margin-bottom: 35px;
            animation: fadeIn 1s ease-out 0.3s both;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .lang-btn {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary-green) 100%);
            color: white;
            padding: 16px 40px;
            border: none;
            border-radius: 15px;
            cursor: pointer;
            font-weight: 700;
            font-size: 16px;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 6px 20px rgba(46, 125, 50, 0.35);
            position: relative;
            overflow: hidden;
        }

        .lang-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .lang-btn:hover::before {
            width: 300px;
            height: 300px;
        }

        .lang-btn:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 30px rgba(46, 125, 50, 0.45);
        }

        .survey-card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 50px;
            box-shadow: var(--shadow-lg);
            margin-bottom: 35px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            transition: var(--transition);
            animation: fadeInUp 0.8s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .survey-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.18);
        }

        .user-info-badge {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary-green) 100%);
            color: white;
            padding: 15px 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
            box-shadow: 0 6px 20px rgba(46, 125, 50, 0.3);
        }

        .user-info-badge i {
            font-size: 20px;
        }

        .privacy-section {
            margin-bottom: 45px;
            padding: 40px;
            background: linear-gradient(135deg, #f1f8f4 0%, #e8f5e9 100%);
            border-radius: 18px;
            border: 3px solid var(--primary-light);
            transition: var(--transition);
        }

        .privacy-section:hover {
            border-color: var(--primary-green);
            box-shadow: var(--shadow-md);
        }

        .privacy-title {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary-green);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .privacy-title i {
            font-size: 28px;
        }

        .privacy-tools {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .tool-btn {
            padding: 12px 22px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(0,0,0,0.12);
        }

        .tool-btn.speak {
            background: linear-gradient(135deg, var(--accent-green) 0%, var(--primary-light) 100%);
            color: white;
        }

        .tool-btn.speak:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.35);
        }

        .tool-btn.stop {
            background: linear-gradient(135deg, #e53935 0%, #c62828 100%);
            color: white;
        }

        .tool-btn.stop:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(211, 47, 47, 0.35);
        }

        .privacy-scroll {
            border: 3px solid var(--primary-green);
            border-radius: 15px;
            padding: 30px;
            max-height: 300px;
            overflow-y: auto;
            background: white;
            margin-bottom: 30px;
            box-shadow: inset 0 4px 15px rgba(0,0,0,0.08);
            position: relative;
        }

        .privacy-scroll::-webkit-scrollbar {
            width: 14px;
        }

        .privacy-scroll::-webkit-scrollbar-track {
            background: #c8e6c9;
            border-radius: 7px;
        }

        .privacy-scroll::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-light) 100%);
            border-radius: 7px;
        }

        .privacy-scroll::after {
            content: '↓ Scroll to read all';
            position: sticky;
            bottom: 0;
            left: 0;
            width: 100%;
            background: linear-gradient(to top, white 50%, transparent);
            text-align: center;
            padding: 20px 10px 10px;
            color: var(--primary-green);
            font-weight: 700;
            font-size: 14px;
            pointer-events: none;
            opacity: 1;
            transition: opacity 0.3s;
        }

        .privacy-scroll.scrolled::after {
            opacity: 0;
        }

        .privacy-text {
            line-height: 2.0;
            color: #555;
            font-size: 14px;
            white-space: pre-wrap;
            font-weight: 500;
        }

        .privacy-consent {
            background: white;
            border: 3px solid var(--primary-light);
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.25);
            transition: var(--transition);
            opacity: 0.5;
            pointer-events: none;
        }

        .privacy-consent.enabled {
            opacity: 1;
            pointer-events: auto;
        }

        .privacy-consent:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.3);
        }

        .consent-checkbox {
            display: flex;
            align-items: start;
            gap: 18px;
        }

        .consent-checkbox input[type="checkbox"] {
            width: 28px;
            height: 28px;
            cursor: pointer;
            margin-top: 3px;
            flex-shrink: 0;
            accent-color: var(--primary-green);
        }

        .consent-checkbox input[type="checkbox"]:disabled {
            cursor: not-allowed;
            opacity: 0.5;
        }

        .consent-checkbox label {
            font-weight: 600;
            color: var(--primary-green);
            font-size: 16px;
            line-height: 1.8;
            cursor: pointer;
        }

        .section-title {
            font-size: 26px;
            font-weight: 800;
            color: var(--primary-green);
            margin-bottom: 35px;
            display: flex;
            align-items: center;
            gap: 15px;
            padding-bottom: 20px;
            border-bottom: 4px solid var(--primary-light);
        }

        .section-title i {
            font-size: 30px;
        }

        .question-card {
            background: white;
            border: 3px solid #e0e0e0;
            border-radius: 18px;
            padding: 35px;
            margin-bottom: 30px;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .question-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-light) 100%);
            transform: scaleY(0);
            transition: var(--transition);
        }

        .question-card:hover::before {
            transform: scaleY(1);
        }

        .question-card:hover {
            border-color: var(--primary-green);
            box-shadow: 0 8px 30px rgba(46, 125, 50, 0.2);
            transform: translateY(-3px);
        }

        .question-header {
            display: flex;
            align-items: start;
            gap: 18px;
            margin-bottom: 25px;
        }

        .question-number {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-light) 100%);
            color: white;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 18px;
            flex-shrink: 0;
            box-shadow: 0 4px 15px rgba(46, 125, 50, 0.3);
        }

        .question-text {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            flex: 1;
            line-height: 1.8;
        }

        .required-star {
            color: #d32f2f;
            margin-left: 5px;
            font-size: 22px;
            animation: pulse 2s ease-in-out infinite;
        }

        .answer-input {
            width: 100%;
            padding: 16px 22px;
            border: 3px solid #e0e0e0;
            border-radius: 12px;
            font-size: 16px;
            font-family: 'Poppins', sans-serif;
            transition: var(--transition);
            margin-top: 15px;
            font-weight: 500;
        }

        .answer-input:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.12);
            transform: translateY(-2px);
        }

        .answer-textarea {
            min-height: 140px;
            resize: vertical;
        }

        /* ENHANCED RADIO BUTTON DESIGN */
        .radio-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 18px;
            margin-top: 20px;
        }

        .radio-option {
            position: relative;
            display: block;
        }

        .radio-option input[type="radio"] {
            position: absolute;
            opacity: 0;
            cursor: pointer;
        }

        .radio-label {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 18px 25px;
            background: linear-gradient(135deg, #ffffff 0%, #f9f9f9 100%);
            border: 3px solid #e0e0e0;
            border-radius: 14px;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            min-height: 65px;
        }

        .radio-label::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 6px;
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-light) 100%);
            transform: scaleY(0);
            transition: var(--transition);
        }

        .radio-option:hover .radio-label::before {
            transform: scaleY(1);
        }

        .radio-label::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.05) 0%, rgba(46, 125, 50, 0.08) 100%);
            opacity: 0;
            transition: var(--transition);
        }

        .radio-option:hover .radio-label {
            border-color: var(--primary-light);
            transform: translateX(8px);
            box-shadow: 0 6px 20px rgba(46, 125, 50, 0.15);
        }

        .radio-option:hover .radio-label::after {
            opacity: 1;
        }

        .radio-option input[type="radio"]:checked + .radio-label {
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
            border-color: var(--primary-green);
            border-width: 3px;
            box-shadow: 0 8px 25px rgba(46, 125, 50, 0.25);
            transform: translateX(8px) scale(1.02);
        }

        .radio-option input[type="radio"]:checked + .radio-label::before {
            transform: scaleY(1);
            width: 8px;
        }

        .radio-custom-icon {
            width: 28px;
            height: 28px;
            border: 3px solid #bdbdbd;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: var(--transition);
            background: white;
            position: relative;
        }

        .radio-custom-icon::after {
            content: '';
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: var(--primary-green);
            transform: scale(0);
            transition: var(--transition);
        }

        .radio-option input[type="radio"]:checked + .radio-label .radio-custom-icon {
            border-color: var(--primary-green);
            border-width: 3px;
            background: white;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }

        .radio-option input[type="radio"]:checked + .radio-label .radio-custom-icon::after {
            transform: scale(1);
        }

        .radio-text {
            font-size: 16px;
            color: #424242;
            font-weight: 600;
            flex: 1;
            line-height: 1.6;
            transition: var(--transition);
            position: relative;
            z-index: 1;
        }

        .radio-option input[type="radio"]:checked + .radio-label .radio-text {
            color: var(--primary-dark);
            font-weight: 700;
        }

        .radio-check-icon {
            font-size: 22px;
            color: var(--primary-green);
            opacity: 0;
            transform: scale(0) rotate(-45deg);
            transition: var(--transition);
            position: relative;
            z-index: 1;
        }

        .radio-option input[type="radio"]:checked + .radio-label .radio-check-icon {
            opacity: 1;
            transform: scale(1) rotate(0deg);
        }

        .checkbox-group {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-top: 15px;
        }

        .checkbox-option {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 16px 22px;
            background: white;
            border: 3px solid #e0e0e0;
            border-radius: 12px;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .checkbox-option::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            width: 5px;
            height: 100%;
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-light) 100%);
            transform: scaleY(0);
            transition: var(--transition);
        }

        .checkbox-option:hover::before {
            transform: scaleY(1);
        }

        .checkbox-option:hover {
            border-color: var(--primary-green);
            background: #f1f8f4;
            transform: translateX(8px);
            box-shadow: 0 4px 15px rgba(46, 125, 50, 0.15);
        }

        .checkbox-option input[type="checkbox"] {
            width: 24px;
            height: 24px;
            cursor: pointer;
            accent-color: var(--primary-green);
        }

        .checkbox-option span {
            font-size: 16px;
            color: #333;
            font-weight: 600;
        }

        .rating-group {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 15px;
        }

        .star-rating {
            display: flex;
            gap: 12px;
            font-size: 42px;
        }

        .star {
            cursor: pointer;
            color: #ddd;
            transition: all 0.3s ease;
            filter: drop-shadow(0 3px 6px rgba(0,0,0,0.15));
        }

        .star:hover,
        .star.active {
            color: #4caf50;
            transform: scale(1.15) rotate(15deg);
        }

        .services-display {
            background: linear-gradient(135deg, #e8f5e9 0%, #f1f8f4 100%);
            border: 3px solid var(--primary-green);
            border-radius: 15px;
            padding: 25px;
            margin-top: 20px;
            display: none;
            animation: fadeInUp 0.4s ease-out;
        }

        .services-display.show {
            display: block;
        }

        .services-display h4 {
            color: var(--primary-green);
            margin-bottom: 15px;
            font-weight: 700;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .services-display h4 i {
            font-size: 18px;
        }

        .services-list-items {
            list-style: none;
            margin: 15px 0;
        }

        .service-category-title {
            font-weight: 700;
            color: white;
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-light) 100%);
            padding: 12px 16px;
            border-radius: 10px;
            margin-top: 15px;
            margin-bottom: 12px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .service-category-title:first-of-type {
            margin-top: 0;
        }

        .service-category-title i {
            font-size: 16px;
        }

        .services-list-items li {
            background: white;
            padding: 12px 16px;
            border-radius: 8px;
            border-left: 4px solid var(--primary-green);
            margin-bottom: 10px;
            color: #333;
            font-size: 14px;
            font-weight: 500;
            transition: var(--transition);
        }

        .services-list-items li:hover {
            background: #f1f8f4;
            transform: translateX(5px);
            box-shadow: 0 4px 12px rgba(46, 125, 50, 0.15);
        }

        .form-actions {
            display: flex;
            gap: 25px;
            justify-content: center;
            margin-top: 50px;
            padding-top: 40px;
            border-top: 4px solid #e0e0e0;
            flex-wrap: wrap;
        }

        .submit-btn, .preview-btn, .cancel-btn {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary-green) 100%);
            color: white;
            padding: 20px 60px;
            border: none;
            border-radius: 15px;
            cursor: pointer;
            font-weight: 800;
            font-size: 18px;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 8px 25px rgba(56, 142, 60, 0.35);
            position: relative;
            overflow: hidden;
        }

        .preview-btn {
            background: linear-gradient(135deg, #66bb6a 0%, #43a047 100%);
            box-shadow: 0 8px 25px rgba(67, 160, 71, 0.35);
        }

        .cancel-btn {
            background: linear-gradient(135deg, #e53935 0%, #c62828 100%);
            box-shadow: 0 8px 25px rgba(198, 40, 40, 0.35);
        }

        .submit-btn::before, .preview-btn::before, .cancel-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .submit-btn:hover:not(:disabled)::before,
        .preview-btn:hover::before,
        .cancel-btn:hover::before {
            width: 400px;
            height: 400px;
        }

        .submit-btn:hover:not(:disabled) {
            transform: translateY(-4px);
            box-shadow: 0 12px 35px rgba(56, 142, 60, 0.45);
        }

        .preview-btn:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 35px rgba(67, 160, 71, 0.45);
        }

        .cancel-btn:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 35px rgba(198, 40, 40, 0.45);
        }

        .submit-btn:disabled {
            background: linear-gradient(135deg, #ccc 0%, #aaa 100%);
            cursor: not-allowed;
            transform: none;
            opacity: 0.6;
        }

        /* Modal Styles */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 9998;
            animation: fadeIn 0.3s ease-out;
        }

        .modal-overlay.active {
            display: block;
        }

        .modal {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 900px;
            max-height: 85vh;
            overflow-y: auto;
            z-index: 9999;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideIn 0.3s ease-out;
        }

        .modal.active {
            display: block;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translate(-50%, -45%);
            }
            to {
                opacity: 1;
                transform: translate(-50%, -50%);
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid var(--primary-green);
        }

        .modal-header h2 {
            color: var(--primary-green);
            font-size: 28px;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .close-modal {
            background: #e74c3c;
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            font-size: 20px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-modal:hover {
            background: #c0392b;
            transform: rotate(90deg);
        }

        .modal-content {
            margin-bottom: 30px;
        }

        .summary-item {
            background: linear-gradient(135deg, #fafafa 0%, #ffffff 100%);
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            transition: var(--transition);
        }

        .summary-item:hover {
            border-color: var(--primary-green);
            box-shadow: 0 4px 15px rgba(46, 125, 50, 0.15);
        }

        .summary-question {
            font-weight: 700;
            color: var(--primary-green);
            margin-bottom: 10px;
            font-size: 16px;
        }

        .summary-answer {
            color: #555;
            font-size: 15px;
            font-weight: 500;
            padding: 10px 15px;
            background: #f1f8f4;
            border-radius: 8px;
            border-left: 4px solid var(--primary-green);
        }

        .modal-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            padding-top: 20px;
            border-top: 2px solid #e0e0e0;
        }

        .modal-btn {
            padding: 15px 40px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .modal-btn.confirm {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary-green) 100%);
            color: white;
            box-shadow: 0 6px 20px rgba(56, 142, 60, 0.35);
        }

        .modal-btn.confirm:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(56, 142, 60, 0.45);
        }

        .modal-btn.cancel {
            background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);
            color: white;
            box-shadow: 0 6px 20px rgba(127, 140, 141, 0.35);
        }

        .modal-btn.cancel:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(127, 140, 141, 0.45);
        }

        .success-message {
            text-align: center;
            padding: 80px 50px;
        }

        .success-icon {
            font-size: 100px;
            color: var(--primary-light);
            margin-bottom: 30px;
            animation: successPulse 1.5s ease-in-out;
        }

        @keyframes successPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.15); }
        }

        .success-message h2 {
            font-size: 36px;
            color: var(--primary-green);
            margin-bottom: 20px;
            font-weight: 800;
        }

        .success-message p {
            font-size: 18px;
            color: #666;
            line-height: 1.8;
            margin-bottom: 30px;
            font-weight: 500;
        }

        .error-message {
            background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%);
            border: 3px solid #d32f2f;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            text-align: center;
        }

        .error-message h3 {
            color: #d32f2f;
            margin-bottom: 15px;
            font-size: 24px;
            font-weight: 800;
        }

        @media(max-width: 768px) {
            .survey-card {
                padding: 35px 25px;
            }

            .header h1 {
                font-size: 32px;
            }

            .question-card {
                padding: 25px;
            }

            .privacy-section {
                padding: 30px 25px;
            }

            .star-rating {
                font-size: 36px;
            }

            .modal {
                max-width: 95%;
                padding: 25px;
            }

            .form-actions {
                flex-direction: column;
            }

            .submit-btn, .preview-btn, .cancel-btn {
                width: 100%;
                justify-content: center;
            }

            .radio-group {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <div class="logo">
            <img src="admin/logo/isu.png" alt="ISU Logo">
        </div>
        <h1 id="mainTitle">SatisTrack Survey System</h1>
        <p id="mainSubtitle">Your feedback helps us improve our services</p>
    </div>

<?php if ($success): ?>
    <div class="survey-card" id="successBox">
        <div class="success-message">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2 id="successTitle">Thank You!</h2>
            <p id="successMessage">Your response has been successfully submitted. We appreciate your time and feedback.</p>
        </div>
    </div>

<?php elseif (!$survey): ?>
    <div class="survey-card">
        <div class="error-message">
            <h3 id="errorTitle">Survey Not Found</h3>
            <p id="errorMessage">The survey you're looking for doesn't exist or is no longer active.</p>
            <a href="user_login.php" class="submit-btn" style="margin-top: 20px; text-decoration: none; justify-content: center;">
                <i class="fas fa-arrow-left"></i>
                <span id="backBtn">Back to Login</span>
            </a>
        </div>
    </div>

<?php else: ?>
    <div class="language-switcher">
        <button class="lang-btn" onclick="toggleLanguage()">
            <i class="fas fa-language"></i>
            <span id="langBtnText">Switch to Tagalog / Lumipat sa Tagalog</span>
        </button>
    </div>

    <div class="survey-card">
        <?php if ($is_authenticated && $client_type): ?>
        <div class="user-info-badge">
            <i class="fas fa-user-check"></i>
            <span>Logged in as: <strong><?php echo htmlspecialchars($client_type); ?></strong></span>
        </div>
        <?php endif; ?>

        <div class="header" style="text-align: left; margin-bottom: 40px;">
            <h1 style="font-size: 32px; font-weight: 800;"><?php echo htmlspecialchars($survey['title']); ?></h1>
            <?php if ($survey['description']): ?>
                <p style="margin-top: 15px; font-size: 17px; font-weight: 500;"><?php echo htmlspecialchars($survey['description']); ?></p>
            <?php endif; ?>
        </div>

        <div class="privacy-section">
            <div class="privacy-title">
                <i class="fas fa-shield-alt"></i>
                <span id="privacyTitle">Data Privacy Notice</span>
            </div>

            <div class="privacy-tools">
                <button type="button" class="tool-btn speak" onclick="readPrivacy('en')">
                    <i class="fas fa-volume-up"></i>
                    <span id="btnReadEn">Read in English</span>
                </button>
                <button type="button" class="tool-btn speak" onclick="readPrivacy('tl')">
                    <i class="fas fa-volume-up"></i>
                    <span id="btnReadTl">Basahin sa Tagalog</span>
                </button>
                <button type="button" class="tool-btn stop" onclick="stopReading()">
                    <i class="fas fa-stop"></i>
                    <span id="btnStop">Stop</span>
                </button>
            </div>

            <div class="privacy-scroll" id="privacyScroll" onscroll="checkScroll()">
                <div class="privacy-text" id="privacyText"><?php echo htmlspecialchars($privacy_en); ?></div>
            </div>

            <div class="privacy-consent" id="privacyConsent">
                <div class="consent-checkbox">
                    <input type="checkbox" id="privacyConsentCheckbox" onchange="toggleSubmit()" disabled>
                    <label for="privacyConsentCheckbox" id="consentLabel">
                        I have read, understood, and agree to the Data Privacy Notice. I consent to participate in this survey.
                    </label>
                </div>
            </div>
        </div>

        <form method="POST" id="surveyForm" style="display: none;">
            <input type="hidden" name="survey_id" value="<?php echo $survey_id; ?>">

            <div class="questions-section">
                <div class="section-title">
                    <i class="fas fa-clipboard-question"></i>
                    <span id="questionsTitle">Survey Questions</span>
                </div>

                <?php foreach ($questions as $index => $q): ?>
                    <div class="question-card" data-question-id="<?php echo $q['question_id']; ?>">
                        <?php
                        $options = $q['options'] ? json_decode($q['options'], true) : [];
                        $question_name = "answers[" . $q['question_id'] . "]";
                        ?>

                        <div class="question-header">
                            <div class="question-number"><?php echo $index + 1; ?></div>
                            <div class="question-text" 
                                 data-en="<?php echo htmlspecialchars($q['question_text']); ?>" 
                                 data-tl="<?php echo isset($question_translations[$q['question_text']]) ? htmlspecialchars($question_translations[$q['question_text']]) : htmlspecialchars($q['question_text']); ?>">
                                <?php echo htmlspecialchars($q['question_text']); ?>
                                <?php if ($q['is_required']): ?>
                                    <span class="required-star">*</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($q['question_type'] === 'text'): ?>
                            <input type="text" 
                                   name="<?php echo $question_name; ?>" 
                                   class="answer-input" 
                                   placeholder="Enter your answer"
                                   data-placeholder-en="Enter your answer"
                                   data-placeholder-tl="Ilagay ang inyong sagot"
                                   <?php echo $q['is_required'] ? 'required' : ''; ?>>

                        <?php elseif ($q['question_type'] === 'textarea'): ?>
                            <textarea name="<?php echo $question_name; ?>" 
                                      class="answer-input answer-textarea" 
                                      placeholder="Enter your detailed answer"
                                      data-placeholder-en="Enter your detailed answer"
                                      data-placeholder-tl="Ilagay ang inyong detalyadong sagot"
                                      <?php echo $q['is_required'] ? 'required' : ''; ?>></textarea>

                        <?php elseif ($q['question_type'] === 'dropdown'): 
    $isOfficeQuestion = strpos(strtolower($q['question_text']), 'office') !== false;

    // Detect service dropdown (Nature of Services) - IMPROVED DETECTION
    $lowerText = strtolower($q['question_text']);
    $isServiceQuestion = (
        (strpos($lowerText, 'service') !== false || strpos($lowerText, 'serbisyo') !== false) &&
        (strpos($lowerText, 'nature') !== false || 
         strpos($lowerText, 'kalikasan') !== false ||
         strpos($lowerText, 'avail') !== false ||
         strpos($lowerText, 'what service') !== false ||
         strpos($lowerText, 'anong serbisyo') !== false)
    );
?>
    <select name="<?php echo $question_name; ?>" 
            class="answer-input 
                   <?php echo $isOfficeQuestion ? 'office-select' : ''; ?> 
                   <?php echo $isServiceQuestion ? 'service-select' : ''; ?>"
            
            <?php echo $isOfficeQuestion ? 'onchange="displayServices(this)"' : ''; ?>
            <?php echo $q['is_required'] ? 'required' : ''; ?>
    >
        <option value="" data-en="-- Select an option --" data-tl="-- Pumili ng opsyon --">
            -- Select an option --
        </option>

        <?php foreach ($options as $option): ?>
            <option value="<?php echo htmlspecialchars($option); ?>" 
                    data-en="<?php echo htmlspecialchars($option); ?>" 
                    data-tl="<?php echo isset($question_translations[$option]) 
                                ? htmlspecialchars($question_translations[$option]) 
                                : htmlspecialchars($option); ?>">
                <?php echo htmlspecialchars($option); ?>
            </option>
        <?php endforeach; ?>
    </select>

    <?php if ($isOfficeQuestion): ?>
        <div class="services-display" id="services-<?php echo $q['question_id']; ?>">
            <h4><i class="fas fa-list-check"></i><span id="servicesLabel">Services</span></h4>
            <div id="servicesList-<?php echo $q['question_id']; ?>"></div>
        </div>
    <?php endif; ?>

                        <?php elseif ($q['question_type'] === 'radio'): ?>
                            <div class="radio-group">
                                <?php foreach ($options as $option): ?>
                                    <div class="radio-option">
                                        <input type="radio" 
                                               id="radio-<?php echo $q['question_id']; ?>-<?php echo md5($option); ?>"
                                               name="<?php echo $question_name; ?>" 
                                               value="<?php echo htmlspecialchars($option); ?>"
                                               <?php echo $q['is_required'] ? 'required' : ''; ?>>
                                        <label class="radio-label" for="radio-<?php echo $q['question_id']; ?>-<?php echo md5($option); ?>">
                                            <div class="radio-custom-icon"></div>
                                            <span class="radio-text" 
                                                  data-en="<?php echo htmlspecialchars($option); ?>" 
                                                  data-tl="<?php echo isset($question_translations[$option]) ? htmlspecialchars($question_translations[$option]) : htmlspecialchars($option); ?>">
                                                <?php echo htmlspecialchars($option); ?>
                                            </span>
                                            <i class="fas fa-check-circle radio-check-icon"></i>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                        <?php elseif ($q['question_type'] === 'checkbox'): ?>
                            <div class="checkbox-group">
                                <?php foreach ($options as $option): ?>
                                    <label class="checkbox-option">
                                        <input type="checkbox" 
                                               name="<?php echo $question_name; ?>[]" 
                                               value="<?php echo htmlspecialchars($option); ?>">
                                        <span data-en="<?php echo htmlspecialchars($option); ?>" 
                                              data-tl="<?php echo isset($question_translations[$option]) ? htmlspecialchars($question_translations[$option]) : htmlspecialchars($option); ?>">
                                            <?php echo htmlspecialchars($option); ?>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>

                        <?php elseif ($q['question_type'] === 'rating'): ?>
                            <div class="rating-group">
                                <div class="star-rating" id="rating-<?php echo $q['question_id']; ?>">
                                    <span class="star" data-value="1" onclick="setRating(<?php echo $q['question_id']; ?>, 1)">★</span>
                                    <span class="star" data-value="2" onclick="setRating(<?php echo $q['question_id']; ?>, 2)">★</span>
                                    <span class="star" data-value="3" onclick="setRating(<?php echo $q['question_id']; ?>, 3)">★</span>
                                    <span class="star" data-value="4" onclick="setRating(<?php echo $q['question_id']; ?>, 4)">★</span>
                                    <span class="star" data-value="5" onclick="setRating(<?php echo $q['question_id']; ?>, 5)">★</span>
                                </div>
                                <input type="hidden" 
                                       name="<?php echo $question_name; ?>" 
                                       id="rating-value-<?php echo $q['question_id']; ?>"
                                       <?php echo $q['is_required'] ? 'required' : ''; ?>>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="form-actions">
                <button type="button" class="cancel-btn" onclick="cancelSurvey()">
                    <i class="fas fa-times-circle"></i>
                    <span id="cancelBtnText">Cancel Survey</span>
                </button>
                <button type="button" class="preview-btn" onclick="showPreview()">
                    <i class="fas fa-eye"></i>
                    <span id="previewBtnText">Preview & Submit</span>
                </button>
            </div>
        </form>
    </div>
<?php endif; ?>
</div>

<!-- Preview Modal -->
<div class="modal-overlay" id="modalOverlay" onclick="closePreview()"></div>
<div class="modal" id="previewModal">
    <div class="modal-header">
        <h2><i class="fas fa-clipboard-list"></i> <span id="modalTitle">Review Your Answers</span></h2>
        <button class="close-modal" onclick="closePreview()">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div class="modal-content" id="previewContent"></div>
    <div class="modal-actions">
        <button type="button" class="modal-btn cancel" onclick="closePreview()">
            <i class="fas fa-edit"></i>
            <span id="editBtnText">Edit Answers</span>
        </button>
        <button type="button" class="modal-btn confirm" onclick="confirmSubmit()">
            <i class="fas fa-paper-plane"></i>
            <span id="confirmBtnText">Confirm & Submit</span>
        </button>
    </div>
</div>

<script>
let currentLanguage = 'en';
let speechSynthesis = window.speechSynthesis;
let currentUtterance = null;
let hasScrolledToBottom = false;

const privacyTextEn = <?php echo json_encode($privacy_en); ?>;
const privacyTextTl = <?php echo json_encode($privacy_tl); ?>;
const officesServices = <?php echo json_encode($offices_services); ?>;
const questionsData = <?php echo json_encode($questions); ?>;
const questionTranslations = <?php echo json_encode($question_translations); ?>;

const translations = {
    en: {
        mainTitle: 'SatisTrack Survey System',
        mainSubtitle: 'Your feedback helps us improve our services',
        successTitle: 'Thank You!',
        successMessage: 'Your response has been successfully submitted. We appreciate your time and feedback.',
        errorTitle: 'Survey Not Found',
        errorMessage: "The survey you're looking for doesn't exist or is no longer active.",
        langBtn: 'Switch to Tagalog / Lumipat sa Tagalog',
        privacyTitle: 'Data Privacy Notice',
        btnReadEn: 'Read in English',
        btnReadTl: 'Basahin sa Tagalog',
        btnStop: 'Stop',
        consentLabel: 'I have read, understood, and agree to the Data Privacy Notice. I consent to participate in this survey.',
        questionsTitle: 'Survey Questions',
        previewBtn: 'Preview & Submit',
        cancelBtn: 'Cancel Survey',
        backBtn: 'Back to Login',
        servicesLabel: 'Services',
        externalServices: 'External Services',
        internalServices: 'Internal Services',
        modalTitle: 'Review Your Answers',
        editBtn: 'Edit Answers',
        confirmBtn: 'Confirm & Submit'
    },
    tl: {
        mainTitle: 'SatisTrack Survey System',
        mainSubtitle: 'Ang inyong feedback ay tumutulong sa amin na mapabuti ang aming mga serbisyo',
        successTitle: 'Salamat!',
        successMessage: 'Matagumpay na naisumite ang inyong tugon. Pinahahalagahan namin ang inyong oras at feedback.',
        errorTitle: 'Hindi Nahanap ang Survey',
        errorMessage: 'Ang survey na inyong hinahanap ay hindi umiiral o hindi na aktibo.',
        langBtn: 'Switch to English / Lumipat sa Ingles',
        privacyTitle: 'Paunawa sa Privacy ng Data',
        btnReadEn: 'Basahin sa Ingles',
        btnReadTl: 'Basahin sa Tagalog',
        btnStop: 'Ihinto',
        consentLabel: 'Nabasa, naintindihan, at sumasang-ayon ako sa Paunawa sa Privacy ng Data. Pumapayag akong lumahok sa survey na ito.',
        questionsTitle: 'Mga Tanong sa Survey',
        previewBtn: 'Tingnan at Isumite',
        cancelBtn: 'Kanselahin ang Survey',
        backBtn: 'Bumalik sa Login',
        servicesLabel: 'Mga Serbisyo',
        externalServices: 'Panlabas na mga Serbisyo',
        internalServices: 'Pang-loob na mga Serbisyo',
        modalTitle: 'Suriin ang Inyong mga Sagot',
        editBtn: 'I-edit ang mga Sagot',
        confirmBtn: 'Kumpirmahin at Isumite'
    }
};

// Check if user has scrolled to bottom of privacy notice
function checkScroll() {
    const scrollElement = document.getElementById('privacyScroll');
    const scrolledToBottom = scrollElement.scrollHeight - scrollElement.scrollTop <= scrollElement.clientHeight + 10;
    
    if (scrolledToBottom && !hasScrolledToBottom) {
        hasScrolledToBottom = true;
        scrollElement.classList.add('scrolled');
        
        // Enable checkbox
        const checkbox = document.getElementById('privacyConsentCheckbox');
        const consentDiv = document.getElementById('privacyConsent');
        
        checkbox.disabled = false;
        consentDiv.classList.add('enabled');
    }
}

// MAIN FUNCTION - Updates service dropdown based on selected office
function updateServiceOptions(officeSelect) {
    console.log('updateServiceOptions called with office:', officeSelect.value);
    
    // Find the "nature of services" dropdown in the same form
    const form = officeSelect.closest('form');
    const allSelects = form.querySelectorAll('select.answer-input');
    
    // Find the service dropdown (look for question text containing "service" or "nature")
    let serviceDropdown = null;
    allSelects.forEach(select => {
        if (select === officeSelect) return; // Skip the office dropdown itself
        
        const questionCard = select.closest('.question-card');
        const questionText = questionCard.querySelector('.question-text');
        if (questionText) {
            const text = questionText.textContent.toLowerCase();
            if (text.includes('service') || text.includes('serbisyo') || 
                text.includes('nature') || text.includes('kalikasan') || 
                text.includes('avail') || text.includes('kinuha')) {
                serviceDropdown = select;
                console.log('Found service dropdown:', questionText.textContent);
            }
        }
    });
    
    if (!serviceDropdown) {
        console.log('Service dropdown not found!');
        return;
    }
    
    const selectedOffice = officeSelect.value;
    
    // Get the placeholder option text
    const placeholderTextEn = '-- Select a service --';
    const placeholderTextTl = '-- Pumili ng serbisyo --';
    
    // Clear all options
    serviceDropdown.innerHTML = '';
    
    // Add placeholder
    const placeholderOption = document.createElement('option');
    placeholderOption.value = '';
    placeholderOption.textContent = currentLanguage === 'en' ? placeholderTextEn : placeholderTextTl;
    placeholderOption.setAttribute('data-en', placeholderTextEn);
    placeholderOption.setAttribute('data-tl', placeholderTextTl);
    serviceDropdown.appendChild(placeholderOption);
    
    // If no office selected or office not in data, disable dropdown
    if (!selectedOffice || !officesServices[selectedOffice]) {
        console.log('No office selected or not found in data');
        serviceDropdown.value = '';
        serviceDropdown.disabled = true;
        serviceDropdown.style.opacity = '0.5';
        serviceDropdown.style.cursor = 'not-allowed';
        return;
    }
    
    console.log('Office found in data:', selectedOffice);
    console.log('Office data:', officesServices[selectedOffice]);
    
    // Enable the dropdown
    serviceDropdown.disabled = false;
    serviceDropdown.style.opacity = '1';
    serviceDropdown.style.cursor = 'pointer';
    
    // Get all services for the selected office
    const officeData = officesServices[selectedOffice];
    const allServices = [];
    
    // Collect all services from both External and Internal categories
    for (const [serviceType, services] of Object.entries(officeData)) {
        services.forEach(service => {
            allServices.push(service);
        });
    }
    
    console.log('Total services found:', allServices.length);
    
    // Add services as options
    allServices.forEach(service => {
        const option = document.createElement('option');
        option.value = service;
        option.textContent = service;
        option.setAttribute('data-en', service);
        option.setAttribute('data-tl', service);
        serviceDropdown.appendChild(option);
    });
    
    // Reset the service dropdown value
    serviceDropdown.value = '';
    
    console.log('Service dropdown updated successfully with', allServices.length, 'services');
}

// Display services in the visual list below office dropdown
function displayServices(selectElement) {
    console.log('displayServices called');
    
    const selectedOffice = selectElement.value;
    const questionCard = selectElement.closest('.question-card');
    const questionId = questionCard.getAttribute('data-question-id');
    const servicesDisplay = document.getElementById(`services-${questionId}`);
    const servicesList = document.getElementById(`servicesList-${questionId}`);

    // *** CRITICAL: Update the service dropdown options ***
    updateServiceOptions(selectElement);

    // Hide services display if no office is selected
    if (!selectedOffice) {
        if (servicesDisplay) servicesDisplay.classList.remove('show');
        if (servicesList) servicesList.innerHTML = '';
        return;
    }

    // Check if the selected office exists in our data
    if (!officesServices[selectedOffice]) {
        if (servicesDisplay) servicesDisplay.classList.remove('show');
        if (servicesList) servicesList.innerHTML = '';
        console.warn('Office not found in services data:', selectedOffice);
        return;
    }

    // Get the services for the selected office
    const officeData = officesServices[selectedOffice];
    let html = '';

    // Build HTML for each service category (External/Internal)
    for (const [serviceType, services] of Object.entries(officeData)) {
        // Determine the label based on current language
        const typeLabel = currentLanguage === 'en' 
            ? serviceType
            : (serviceType === 'External Services' ? 'Panlabas na mga Serbisyo' : 'Pang-loob na mga Serbisyo');

        // Choose icon based on service type
        const icon = serviceType === 'External Services' ? 'fa-handshake' : 'fa-users';

        // Add category title
        html += `<div class="service-category-title">
                    <i class="fas ${icon}"></i>
                    ${typeLabel}
                </div>
                <ul class="services-list-items">`;

        // Add each service in this category
        services.forEach((service) => {
            html += `<li>${service}</li>`;
        });

        html += `</ul>`;
    }

    // Update the services list and show it
    if (servicesList) servicesList.innerHTML = html;
    if (servicesDisplay) servicesDisplay.classList.add('show');
    
    console.log('Services displayed successfully');
}

function toggleLanguage() {
    currentLanguage = currentLanguage === 'en' ? 'tl' : 'en';
    const t = translations[currentLanguage];
    
    // Update static text elements
    const elements = {
        'mainTitle': t.mainTitle,
        'mainSubtitle': t.mainSubtitle,
        'successTitle': t.successTitle,
        'successMessage': t.successMessage,
        'errorTitle': t.errorTitle,
        'errorMessage': t.errorMessage,
        'langBtnText': t.langBtn,
        'privacyTitle': t.privacyTitle,
        'btnReadEn': t.btnReadEn,
        'btnReadTl': t.btnReadTl,
        'btnStop': t.btnStop,
        'consentLabel': t.consentLabel,
        'questionsTitle': t.questionsTitle,
        'previewBtnText': t.previewBtn,
        'cancelBtnText': t.cancelBtn,
        'backBtn': t.backBtn,
        'servicesLabel': t.servicesLabel,
        'modalTitle': t.modalTitle,
        'editBtnText': t.editBtn,
        'confirmBtnText': t.confirmBtn
    };
    
    for (const [id, text] of Object.entries(elements)) {
        const el = document.getElementById(id);
        if (el) el.textContent = text;
    }
    
    // Update privacy text
    const privacyText = currentLanguage === 'en' ? privacyTextEn : privacyTextTl;
    const privacyEl = document.getElementById('privacyText');
    if (privacyEl) privacyEl.textContent = privacyText;

    // Update all question texts
    document.querySelectorAll('.question-text').forEach(el => {
        const textKey = currentLanguage === 'en' ? el.getAttribute('data-en') : el.getAttribute('data-tl');
        if (textKey) {
            const requiredStar = el.querySelector('.required-star');
            el.textContent = textKey;
            if (requiredStar) el.appendChild(requiredStar);
        }
    });

    // Update all radio option texts
    document.querySelectorAll('.radio-text').forEach(el => {
        const textKey = currentLanguage === 'en' ? el.getAttribute('data-en') : el.getAttribute('data-tl');
        if (textKey) el.textContent = textKey;
    });

    // Update all checkbox option texts
    document.querySelectorAll('.checkbox-option span').forEach(el => {
        const textKey = currentLanguage === 'en' ? el.getAttribute('data-en') : el.getAttribute('data-tl');
        if (textKey) el.textContent = textKey;
    });

    // Update dropdown options
    document.querySelectorAll('select.answer-input option').forEach(el => {
        const textKey = currentLanguage === 'en' ? el.getAttribute('data-en') : el.getAttribute('data-tl');
        if (textKey) el.textContent = textKey;
    });

    // Update input placeholders
    document.querySelectorAll('.answer-input[data-placeholder-en]').forEach(el => {
        const placeholderKey = currentLanguage === 'en' ? 'data-placeholder-en' : 'data-placeholder-tl';
        const placeholder = el.getAttribute(placeholderKey);
        if (placeholder) el.placeholder = placeholder;
    });

    // Re-display services for all selected offices with updated language
    document.querySelectorAll('.office-select').forEach(select => {
        if (select.value) {
            displayServices(select);
        }
    });
}

function readPrivacy(lang) {
    if (speechSynthesis.speaking) speechSynthesis.cancel();
    
    const text = lang === 'en' ? privacyTextEn : privacyTextTl;
    currentUtterance = new SpeechSynthesisUtterance(text);
    currentUtterance.lang = lang === 'tl' ? 'fil-PH' : 'en-US';
    currentUtterance.rate = 0.85;
    currentUtterance.pitch = 1;
    currentUtterance.volume = 1;
    
    speechSynthesis.speak(currentUtterance);
    
    const btn = lang === 'en' ? document.getElementById('btnReadEn').parentElement : document.getElementById('btnReadTl').parentElement;
    btn.style.background = 'linear-gradient(135deg, #43a047 0%, #2e7d32 100%)';
    btn.style.transform = 'translateY(-2px)';
    
    currentUtterance.onend = function() {
        btn.style.background = '';
        btn.style.transform = '';
    };
}

function stopReading() {
    if (speechSynthesis.speaking) {
        speechSynthesis.cancel();
        document.querySelectorAll('.tool-btn.speak').forEach(btn => {
            btn.style.background = '';
            btn.style.transform = '';
        });
    }
}

function toggleSubmit() {
    const checkbox = document.getElementById('privacyConsentCheckbox');
    const form = document.getElementById('surveyForm');
    
    if (checkbox && form) {
        if (checkbox.checked) {
            form.style.display = 'block';
            setTimeout(() => form.scrollIntoView({ behavior: 'smooth', block: 'start' }), 100);
        } else {
            form.style.display = 'none';
        }
    }
}

function setRating(questionId, value) {
    const container = document.getElementById(`rating-${questionId}`);
    const stars = container.querySelectorAll('.star');
    const input = document.getElementById(`rating-value-${questionId}`);
    
    input.value = value;
    stars.forEach((star, index) => {
        if (index < value) {
            star.classList.add('active');
        } else {
            star.classList.remove('active');
        }
    });
}

function getAnswerValue(questionCard) {
    const questionId = questionCard.getAttribute('data-question-id');
    
    // Text input
    const textInput = questionCard.querySelector('input[type="text"]');
    if (textInput) return textInput.value;
    
    // Textarea
    const textarea = questionCard.querySelector('textarea');
    if (textarea) return textarea.value;
    
    // Dropdown/Select
    const select = questionCard.querySelector('select');
    if (select) return select.value;
    
    // Radio
    const radio = questionCard.querySelector('input[type="radio"]:checked');
    if (radio) return radio.value;
    
    // Checkbox
    const checkboxes = questionCard.querySelectorAll('input[type="checkbox"]:checked');
    if (checkboxes.length > 0) {
        return Array.from(checkboxes).map(cb => cb.value).join(', ');
    }
    
    // Rating
    const ratingInput = questionCard.querySelector('input[type="hidden"]');
    if (ratingInput && ratingInput.value) {
        return `${ratingInput.value} ${ratingInput.value == 1 ? 'star' : 'stars'}`;
    }
    
    return '';
}

function showPreview() {
    const form = document.getElementById('surveyForm');
    
    // Validate form first
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    
    // Additional validation for ratings
    const requiredRatings = document.querySelectorAll('input[type="hidden"][required]');
    for (let rating of requiredRatings) {
        if (!rating.value) {
            const msg = currentLanguage === 'en' 
                ? 'Please provide a rating for all required questions.' 
                : 'Mangyaring magbigay ng rating para sa lahat ng kinakailangang tanong.';
            alert(msg);
            rating.closest('.question-card').scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
    }
    
    // Generate preview content
    let previewHTML = '';
    const questionCards = document.querySelectorAll('.question-card');
    
    questionCards.forEach((card, index) => {
        const questionTextEl = card.querySelector('.question-text');
        const questionText = questionTextEl ? questionTextEl.textContent.replace('*', '').trim() : '';
        const answerValue = getAnswerValue(card);
        
        if (answerValue) {
            previewHTML += `
                <div class="summary-item">
                    <div class="summary-question">${index + 1}. ${questionText}</div>
                    <div class="summary-answer">${answerValue || '<em>No answer provided</em>'}</div>
                </div>
            `;
        }
    });
    
    document.getElementById('previewContent').innerHTML = previewHTML;
    document.getElementById('modalOverlay').classList.add('active');
    document.getElementById('previewModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closePreview() {
    document.getElementById('modalOverlay').classList.remove('active');
    document.getElementById('previewModal').classList.remove('active');
    document.body.style.overflow = 'auto';
}

function confirmSubmit() {
    const confirmMsg = currentLanguage === 'en' 
        ? 'Are you sure you want to submit this survey? You cannot edit your answers after submission.' 
        : 'Sigurado ka ba na nais mong isumite ang survey na ito? Hindi mo na mababago ang iyong mga sagot pagkatapos ng pagsumite.';
    
    if (confirm(confirmMsg)) {
        closePreview();
        document.getElementById('surveyForm').submit();
    }
}

function cancelSurvey() {
    const confirmMsg = currentLanguage === 'en'
        ? 'Are you sure you want to cancel this survey? All your answers will be lost.'
        : 'Sigurado ka ba na gusto mong kanselahin ang survey na ito? Mawawala ang lahat ng iyong mga sagot.';
    
    if (confirm(confirmMsg)) {
        window.location.href = 'user_login.php';
    }
}

let formModified = false;
document.getElementById('surveyForm')?.addEventListener('input', () => formModified = true);

window.addEventListener('beforeunload', function(e) {
    if (formModified && !document.getElementById('surveyForm').classList.contains('submitting')) {
        const message = currentLanguage === 'en' 
            ? 'You have unsaved changes. Are you sure you want to leave?' 
            : 'Mayroon kayong hindi nai-save na pagbabago. Sigurado ba kayong aalis?';
        e.preventDefault();
        e.returnValue = message;
        return message;
    }
});

document.querySelectorAll('.star-rating').forEach(container => {
    const stars = container.querySelectorAll('.star');
    stars.forEach((star, index) => {
        star.addEventListener('mouseenter', function() {
            stars.forEach((s, i) => {
                s.style.color = i <= index ? '#4caf50' : (s.classList.contains('active') ? '' : '#ddd');
            });
        });
    });
    container.addEventListener('mouseleave', () => stars.forEach(s => s.style.color = ''));
});

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePreview();
    }
});

// Initialize service dropdowns on page load
document.addEventListener('DOMContentLoaded', function() {
    console.log('Page loaded, initializing...');
    console.log('Offices data:', officesServices);
    
    // Find all dropdowns
    const allSelects = document.querySelectorAll('select.answer-input');
    console.log('Found', allSelects.length, 'dropdowns');
    
    allSelects.forEach(select => {
        const questionCard = select.closest('.question-card');
        const questionText = questionCard.querySelector('.question-text');
        
        if (questionText) {
            const text = questionText.textContent.toLowerCase();
            console.log('Checking dropdown with question:', text);
            
            // Check if this is a service dropdown
            if ((text.includes('service') || text.includes('serbisyo') || 
                text.includes('nature') || text.includes('kalikasan') ||
                text.includes('avail') || text.includes('kinuha')) && 
                !select.classList.contains('office-select')) {
                
                console.log('Found service dropdown!');
                
                // This is a service dropdown - disable it initially
                select.disabled = true;
                select.style.opacity = '0.5';
                select.style.cursor = 'not-allowed';
                
                // Keep only the placeholder option
                const placeholderTextEn = '-- Select an office first --';
                const placeholderTextTl = '-- Pumili muna ng opisina --';
                
                select.innerHTML = '';
                const placeholderOption = document.createElement('option');
                placeholderOption.value = '';
                placeholderOption.textContent = currentLanguage === 'en' ? placeholderTextEn : placeholderTextTl;
                placeholderOption.setAttribute('data-en', placeholderTextEn);
                placeholderOption.setAttribute('data-tl', placeholderTextTl);
                select.appendChild(placeholderOption);
            }
        }
    });
});
</script>
</body>
</html>