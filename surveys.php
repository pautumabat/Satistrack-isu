<?php
session_start();
require_once "../ADMIN/db_satistrack.php";

// Prepare and execute
$stmt = $conn->prepare("
    SELECT 
        s.survey_id,
        s.title,
        s.description,
        s.data_privacy_text,
        s.created_at,
        s.updated_at,
        s.status,
        s.form_file,
        COUNT(DISTINCT sq.question_id) AS question_count,
        COUNT(DISTINCT sr.id) AS response_count
    FROM surveys s
    LEFT JOIN survey_questions sq ON s.survey_id = sq.survey_id
    LEFT JOIN survey_responses sr ON s.survey_id = sr.survey_id
    GROUP BY s.survey_id
    ORDER BY s.created_at DESC
");

if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    die("❌ Failed to prepare statement: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Survey Management - SatisTrack</title>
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
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
            --info: #3498db;
            --white: #ffffff;
            --bg-light: #f8fafc;
            --text-dark: #1e293b;
            --text-light: #64748b;
            --border: #e2e8f0;
            --shadow-sm: 0 2px 8px rgba(0,0,0,0.08);
            --shadow-md: 0 4px 16px rgba(0,0,0,0.12);
            --shadow-lg: 0 8px 32px rgba(0,0,0,0.16);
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

        /* Main Content */
        .main-content {
            padding: 30px;
            margin-left: 0;
        }

        /* Enhanced Topbar */
        .topbar {
            background: white;
            border-radius: 24px;
            padding: 35px 40px;
            margin-bottom: 30px;
            margin-left: 80px;
            box-shadow: var(--shadow-md);
            position: relative;
            overflow: hidden;
        }

        .topbar::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--primary) 0%, var(--primary-light) 50%, var(--primary) 100%);
        }

        .topbar-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .topbar-left h1 {
            font-size: 32px;
            font-weight: 900;
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .topbar-left h1 i {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary) 100%);
            -webkit-background-clip: unset;
            -webkit-text-fill-color: unset;
            background-clip: unset;
            color: white;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            box-shadow: var(--shadow-sm);
        }

        .topbar-left p {
            color: var(--text-light);
            margin-top: 8px;
            font-size: 15px;
        }

        .topbar-stats {
            display: flex;
            gap: 25px;
        }

        .stat-box {
            text-align: center;
            padding: 15px 25px;
            background: linear-gradient(135deg, rgba(46, 125, 50, 0.1) 0%, rgba(76, 175, 80, 0.1) 100%);
            border-radius: 16px;
            border: 2px solid var(--primary-light);
            box-shadow: var(--shadow-sm);
        }

        .stat-box .stat-number {
            font-size: 32px;
            font-weight: 900;
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: block;
        }

        .stat-box .stat-label {
            font-size: 12px;
            color: var(--primary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 5px;
            font-weight: 700;
        }

        /* Enhanced Action Bar */
        .action-bar {
            background: white;
            border-radius: 20px;
            padding: 25px 30px;
            margin-bottom: 30px;
            margin-left: 80px;
            box-shadow: var(--shadow-md);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            border: 2px solid rgba(76, 175, 80, 0.2);
        }

        .search-box-wrapper {
            position: relative;
            flex: 1;
            max-width: 500px;
        }

        .search-box {
            width: 100%;
            padding: 14px 20px 14px 50px;
            border: 2px solid var(--border);
            border-radius: 14px;
            font-size: 15px;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
            background: var(--bg-light);
        }

        .search-box:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.1);
            background: white;
        }

        .search-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            font-size: 18px;
        }

        .filter-buttons {
            display: flex;
            gap: 12px;
        }

        .filter-btn {
            padding: 12px 20px;
            border: 2px solid var(--border);
            background: white;
            border-radius: 12px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 700;
            transition: all 0.3s ease;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-2px);
            box-shadow: var(--shadow-sm);
        }

        .filter-btn.active {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary) 100%);
            border-color: var(--primary);
            color: white;
            box-shadow: 0 4px 15px rgba(46, 125, 50, 0.3);
        }

        /* Enhanced Surveys Grid */
        .surveys-container {
            margin-left: 80px;
        }

        .surveys-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 30px;
        }

        .survey-card {
            background: white;
            border-radius: 24px;
            padding: 35px;
            box-shadow: var(--shadow-sm);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .survey-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--primary) 0%, var(--primary-light) 100%);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.4s ease;
        }

        .survey-card::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 150px;
            height: 150px;
            background: radial-gradient(circle, rgba(76, 175, 80, 0.15) 0%, transparent 70%);
            border-radius: 50%;
            transform: translate(50%, -50%);
            transition: all 0.4s ease;
        }

        .survey-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(46, 125, 50, 0.2);
            border-color: var(--primary);
        }

        .survey-card:hover::before {
            transform: scaleX(1);
        }

        .survey-card:hover::after {
            width: 200px;
            height: 200px;
        }

        .survey-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 18px;
            gap: 15px;
            position: relative;
            z-index: 1;
        }

        .survey-title {
            font-size: 22px;
            font-weight: 900;
            color: var(--primary-dark);
            line-height: 1.3;
            margin-bottom: 10px;
        }

        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            flex-shrink: 0;
            letter-spacing: 0.5px;
        }

        .status-badge.active {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
            box-shadow: 0 2px 8px rgba(21, 87, 36, 0.2);
        }

        .status-badge.inactive {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
            box-shadow: 0 2px 8px rgba(114, 28, 36, 0.2);
        }

        .status-badge.draft {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%);
            color: #856404;
            box-shadow: 0 2px 8px rgba(133, 100, 4, 0.2);
        }

        .survey-description {
            color: var(--text-light);
            font-size: 15px;
            line-height: 1.7;
            margin-bottom: 25px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            position: relative;
            z-index: 1;
        }

        .survey-stats {
            display: flex;
            gap: 25px;
            padding: 20px 0;
            border-top: 2px solid var(--bg-light);
            border-bottom: 2px solid var(--bg-light);
            margin-bottom: 25px;
            position: relative;
            z-index: 1;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            color: var(--text-light);
        }

        .stat-item i {
            color: var(--primary);
            font-size: 20px;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(76, 175, 80, 0.1);
            border-radius: 10px;
        }

        .stat-value {
            font-weight: 900;
            color: var(--primary-dark);
            font-size: 18px;
        }

        .survey-actions {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 12px;
            position: relative;
            z-index: 1;
        }

        .action-btn {
            padding: 14px 20px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .action-btn.view {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            color: #1565c0;
            border: 2px solid #bbdefb;
        }

        .action-btn.view:hover {
            background: linear-gradient(135deg, #1565c0 0%, #0d47a1 100%);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(21, 101, 192, 0.3);
        }

        .action-btn.edit {
            background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%);
            color: #e65100;
            border: 2px solid #ffe0b2;
        }

        .action-btn.edit:hover {
            background: linear-gradient(135deg, #e65100 0%, #bf360c 100%);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(230, 81, 0, 0.3);
        }

        .action-btn.delete {
            background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%);
            color: #c62828;
            border: 2px solid #ffcdd2;
        }

        .action-btn.delete:hover {
            background: linear-gradient(135deg, #c62828 0%, #b71c1c 100%);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(198, 40, 40, 0.3);
        }

        .survey-date {
            font-size: 13px;
            color: var(--text-light);
            margin-top: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
            padding-top: 15px;
            border-top: 1px solid var(--bg-light);
            position: relative;
            z-index: 1;
        }

        .survey-date i {
            color: var(--primary);
        }

        /* Edit Modal - Enhanced */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(8px);
            z-index: 1001;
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
            max-width: 800px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-content.large {
            max-width: 1000px;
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

        .modal-title.danger {
            color: var(--danger);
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

        .form-group {
            margin-bottom: 25px;
        }

        .form-label {
            display: block;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 10px;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-input,
        .form-select,
        .form-textarea {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: var(--bg-light);
        }

        .form-input:focus,
        .form-select:focus,
        .form-textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.1);
            background: white;
        }

        .form-textarea {
            resize: vertical;
            min-height: 120px;
        }

        .options-container {
            margin-top: 15px;
            padding: 20px;
            background: var(--bg-light);
            border-radius: 12px;
            border: 2px dashed var(--border);
        }

        .option-item {
            display: flex;
            gap: 10px;
            margin-bottom: 12px;
            align-items: center;
        }

        .option-item input {
            flex: 1;
        }

        .option-remove {
            padding: 10px 15px;
            background: var(--danger);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 700;
            transition: all 0.3s ease;
        }

        .option-remove:hover {
            background: #b71c1c;
            transform: scale(1.05);
        }

        .add-option-btn {
            margin-top: 10px;
            padding: 12px 20px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .add-option-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(46, 125, 50, 0.3);
        }

        .warning-box {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%);
            border-left: 4px solid #f39c12;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .warning-box strong {
            color: #856404;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .warning-box p {
            color: #856404;
            line-height: 1.6;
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

        .btn {
            padding: 14px 30px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 700;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-cancel {
            background: #e0e0e0;
            color: var(--text-dark);
        }

        .btn-cancel:hover {
            background: #bdbdbd;
            transform: translateY(-2px);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary) 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(46, 125, 50, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(46, 125, 50, 0.4);
        }

        .btn-danger {
            background: linear-gradient(135deg, #ef5350 0%, #c62828 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(198, 40, 40, 0.3);
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(198, 40, 40, 0.4);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 100px 40px;
            grid-column: 1 / -1;
            background: white;
            border-radius: 24px;
            box-shadow: var(--shadow-sm);
            border: 2px dashed var(--border);
        }

        .empty-state i {
            font-size: 100px;
            color: var(--primary-light);
            margin-bottom: 25px;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 28px;
            color: var(--primary-dark);
            margin-bottom: 12px;
            font-weight: 900;
        }

        .empty-state p {
            color: var(--text-light);
            font-size: 16px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .topbar,
            .action-bar,
            .surveys-container {
                margin-left: 0;
            }

            .hamburger {
                top: 15px;
                left: 15px;
            }

            .topbar {
                margin-top: 75px;
                padding: 25px;
            }

            .topbar-left h1 {
                font-size: 24px;
            }

            .topbar-stats {
                width: 100%;
                justify-content: space-around;
            }

            .surveys-grid {
                grid-template-columns: 1fr;
            }

            .survey-actions {
                grid-template-columns: 1fr;
            }

            .filter-buttons {
                width: 100%;
                overflow-x: auto;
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
            <a href="surveys.php" class="nav-link active">
                <i class="fas fa-clipboard-list"></i>
                <span>Surveys</span>
            </a>
            <a href="reports.php" class="nav-link">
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

<!-- Main Content -->
<div class="main-content">
    <!-- Enhanced Topbar -->
    <div class="topbar">
        <div class="topbar-content">
            <div class="topbar-left">
                <h1>
                    <i class="fas fa-clipboard-list"></i>
                    Survey Management
                </h1>
                <p>Create, manage, and monitor all your surveys in one place</p>
            </div>
            <div class="topbar-stats">
                <div class="stat-box">
                    <span class="stat-number"><?php echo $result->num_rows; ?></span>
                    <span class="stat-label">Total Surveys</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Enhanced Action Bar -->
    <div class="action-bar">
     
        <div class="filter-buttons">
            <button class="filter-btn active" onclick="filterSurveys('all')">
                <i class="fas fa-list"></i> All
            </button>
            <button class="filter-btn" onclick="filterSurveys('active')">
                <i class="fas fa-check-circle"></i> Active
            </button>
            <button class="filter-btn" onclick="filterSurveys('inactive')">
                <i class="fas fa-times-circle"></i> Inactive
            </button>
            <button class="filter-btn" onclick="filterSurveys('draft')">
                <i class="fas fa-file-alt"></i> Draft
            </button>
        </div>
    </div>

    <!-- Enhanced Surveys Grid -->
    <div class="surveys-container">
        <div class="surveys-grid" id="surveysGrid">
            <?php
            if ($result->num_rows > 0) {
                while($survey = $result->fetch_assoc()) {
                    $statusClass = strtolower($survey['status']);
                    $statusText = ucfirst($survey['status']);
                    
                    echo "<div class='survey-card' data-status='{$statusClass}' data-title='" . htmlspecialchars($survey['title']) . "'>";
                    echo "<div class='survey-header'>";
                    echo "<div>";
                    echo "<h3 class='survey-title'>" . htmlspecialchars($survey['title']) . "</h3>";
                    echo "</div>";
                    echo "<span class='status-badge {$statusClass}'>{$statusText}</span>";
                    echo "</div>";
                    
                    if ($survey['description']) {
                        echo "<p class='survey-description'>" . htmlspecialchars($survey['description']) . "</p>";
                    }
                    
                    echo "<div class='survey-stats'>";
                    echo "<div class='stat-item'>";
                    echo "<i class='fas fa-question-circle'></i>";
                    echo "<span><span class='stat-value'>" . $survey['question_count'] . "</span> Questions</span>";
                    echo "</div>";
                    echo "<div class='stat-item'>";
                    echo "<i class='fas fa-users'></i>";
                    echo "<span><span class='stat-value'>" . $survey['response_count'] . "</span> Responses</span>";
                    echo "</div>";
                    echo "</div>";
                   echo "<div class='survey-actions'>";

echo "<a href='view_survey.php?id={$survey['survey_id']}' class='action-btn view'>
        <i class='fas fa-eye'></i> View
      </a>";

echo "<a href='edit_survey.php?id={$survey['survey_id']}' class='action-btn edit'>
        <i class='fas fa-edit'></i> Edit
      </a>";

echo "<a href='delete_survey.php?id={$survey['survey_id']}' 
        class='action-btn delete' 
        onclick=\"return confirm('Are you sure you want to delete the survey: " . htmlspecialchars($survey['title'], ENT_QUOTES) . "?');\">
        <i class='fas fa-trash-alt'></i> Delete
      </a>";

echo "</div>";

                    echo "<div class='survey-date'>";
                    echo "<i class='fas fa-clock'></i> Updated: " . date('M d, Y', strtotime($survey['updated_at']));
                    echo "</div>";
                    
                    echo "</div>";
                }
            } else {
                echo "<div class='empty-state'>";
                echo "<i class='fas fa-clipboard'></i>";
                echo "<h3>No Surveys Yet</h3>";
                echo "<p>Create your first survey to get started!</p>";
                echo "</div>";
            }
            ?>
        </div>
    </div>
</div>

<!-- Edit Survey Modal -->
<div class="modal" id="editModal">
    <div class="modal-content large">
        <div class="modal-header">
            <h2 class="modal-title">
                <i class="fas fa-edit"></i>
                Edit Survey
            </h2>
            <button class="modal-close" onclick="closeModal('editModal')">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <form id="editSurveyForm">
                <input type="hidden" id="editSurveyId" name="survey_id">
                
                <div class="form-group">
                    <label class="form-label">Survey Title</label>
                    <input type="text" class="form-input" id="editSurveyTitle" name="title" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea class="form-textarea" id="editSurveyDescription" name="description"></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select class="form-select" id="editSurveyStatus" name="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="draft">Draft</option>
                    </select>
                </div>

                <hr style="margin: 30px 0; border: none; border-top: 2px solid var(--border);">

                <h3 style="font-size: 20px; font-weight: 900; color: var(--primary-dark); margin-bottom: 20px;">
                    <i class="fas fa-plus-circle"></i> Add New Question
                </h3>

                <div class="form-group">
                    <label class="form-label">Insert Position</label>
                    <select class="form-select" id="insertPosition" name="insert_position">
                        <option value="">Select position...</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Question Text</label>
                    <input type="text" class="form-input" id="newQuestionText" name="question_text" placeholder="Enter your question">
                </div>

                <div class="form-group">
                    <label class="form-label">Question Type</label>
                    <select class="form-select" id="newQuestionType" name="question_type" onchange="toggleOptionsContainer()">
                        <option value="">Select type...</option>
                        <option value="text">Text Input</option>
                        <option value="textarea">Text Area</option>
                        <option value="radio">Multiple Choice (Single Select)</option>
                        <option value="checkbox">Multiple Choice (Multi Select)</option>
                        <option value="dropdown">Dropdown</option>
                        <option value="rating">Rating Scale</option>
                    </select>
                </div>

                <div class="form-group" id="optionsGroup" style="display: none;">
                    <label class="form-label">Answer Options</label>
                    <div class="options-container" id="optionsContainer">
                        <div class="option-item">
                            <input type="text" class="form-input" placeholder="Option 1">
                            <button type="button" class="option-remove" onclick="removeOption(this)">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <button type="button" class="add-option-btn" onclick="addOption()">
                        <i class="fas fa-plus"></i> Add Option
                    </button>
                </div>

                <div class="form-group">
                    <label class="form-label">Required Question?</label>
                    <select class="form-select" id="newQuestionRequired" name="is_required">
                        <option value="1">Yes</option>
                        <option value="0">No</option>
                    </select>
                </div>
            </form>
        </div>
        <div class="modal-actions">
            <button class="btn btn-cancel" onclick="closeModal('editModal')">
                <i class="fas fa-times"></i> Cancel
            </button>
            <button class="btn btn-primary" onclick="saveEditedSurvey()">
                <i class="fas fa-save"></i> Save Changes
            </button>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal" id="deleteModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title danger">
                <i class="fas fa-exclamation-triangle"></i>
                Delete Survey
            </h2>
            <button class="modal-close" onclick="closeModal('deleteModal')">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="warning-box">
                <strong>
                    <i class="fas fa-exclamation-triangle"></i>
                    Warning: This action cannot be undone!
                </strong>
                <p>You are about to permanently delete this survey and all associated data.</p>
            </div>
            
            <div style="background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%); padding: 20px; border-radius: 12px; border-left: 4px solid var(--danger);">
                <div style="font-size: 13px; color: var(--text-light); margin-bottom: 8px; font-weight: 600;">Survey to Delete:</div>
                <div style="font-size: 18px; font-weight: 900; color: var(--danger);" id="deleteSurveyTitle"></div>
            </div>

            <p style="margin-top: 25px; color: var(--text-light); font-size: 15px; line-height: 1.6;">
                All questions, responses, and statistics associated with this survey will be permanently removed from the system.
            </p>
        </div>
        <div class="modal-actions">
            <button class="btn btn-cancel" onclick="closeModal('deleteModal')">
                <i class="fas fa-times"></i> Cancel
            </button>
            <button class="btn btn-danger" onclick="deleteSurvey()" id="deleteConfirmBtn">
                <i class="fas fa-trash-alt"></i> Delete Survey
            </button>
        </div>
    </div>
</div>

<script>
let deleteSurveyId = null;
let currentFilter = 'all';
let editSurveyId = null;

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

// Modal Functions
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    modal.classList.remove('active');
    document.body.style.overflow = '';
}

// Edit Survey Modal
function openEditModal(surveyId, surveyTitle) {
    editSurveyId = surveyId;
    document.getElementById('editSurveyId').value = surveyId;
    
    // Fetch survey details
    fetch(`get_survey_details.php?id=${surveyId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('editSurveyTitle').value = data.survey.title;
                document.getElementById('editSurveyDescription').value = data.survey.description || '';
                document.getElementById('editSurveyStatus').value = data.survey.status;
                
                // Populate insert position dropdown
                const insertPosition = document.getElementById('insertPosition');
                insertPosition.innerHTML = '<option value="">Select position...</option>';
                insertPosition.innerHTML += '<option value="0">At the beginning</option>';
                
                if (data.questions && data.questions.length > 0) {
                    data.questions.forEach((question, index) => {
                        insertPosition.innerHTML += `<option value="${index + 1}">After: ${question.question_text}</option>`;
                    });
                }
                insertPosition.innerHTML += `<option value="${data.questions.length}">At the end</option>`;
                
                openModal('editModal');
            } else {
                showNotification('❌ Error loading survey details', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('❌ Error loading survey details', 'error');
        });
}

// Toggle Options Container based on question type
function toggleOptionsContainer() {
    const questionType = document.getElementById('newQuestionType').value;
    const optionsGroup = document.getElementById('optionsGroup');
    
    if (['radio', 'checkbox', 'dropdown'].includes(questionType)) {
        optionsGroup.style.display = 'block';
    } else {
        optionsGroup.style.display = 'none';
    }
}

// Add Option
function addOption() {
    const container = document.getElementById('optionsContainer');
    const optionCount = container.children.length + 1;
    
    const optionItem = document.createElement('div');
    optionItem.className = 'option-item';
    optionItem.innerHTML = `
        <input type="text" class="form-input" placeholder="Option ${optionCount}">
        <button type="button" class="option-remove" onclick="removeOption(this)">
            <i class="fas fa-times"></i>
        </button>
    `;
    container.appendChild(optionItem);
}

// Remove Option
function removeOption(button) {
    const container = document.getElementById('optionsContainer');
    if (container.children.length > 1) {
        button.parentElement.remove();
    } else {
        showNotification('⚠️ At least one option is required', 'error');
    }
}

// Save Edited Survey
function saveEditedSurvey() {
    const formData = new FormData(document.getElementById('editSurveyForm'));
    
    // Add new question data if provided
    const questionText = document.getElementById('newQuestionText').value;
    if (questionText) {
        const questionType = document.getElementById('newQuestionType').value;
        const insertPosition = document.getElementById('insertPosition').value;
        const isRequired = document.getElementById('newQuestionRequired').value;
        
        if (!questionType) {
            showNotification('⚠️ Please select a question type', 'error');
            return;
        }
        
        if (!insertPosition) {
            showNotification('⚠️ Please select where to insert the question', 'error');
            return;
        }
        
        formData.append('new_question_text', questionText);
        formData.append('new_question_type', questionType);
        formData.append('new_question_position', insertPosition);
        formData.append('new_question_required', isRequired);
        
        // Get options if applicable
        if (['radio', 'checkbox', 'dropdown'].includes(questionType)) {
            const optionInputs = document.querySelectorAll('#optionsContainer input');
            const options = [];
            optionInputs.forEach(input => {
                if (input.value.trim()) {
                    options.push(input.value.trim());
                }
            });
            
            if (options.length === 0) {
                showNotification('⚠️ Please add at least one option', 'error');
                return;
            }
            
            formData.append('new_question_options', JSON.stringify(options));
        }
    }
    
    // Send update request
    fetch('update_survey.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeModal('editModal');
            showNotification('✅ Survey updated successfully!', 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            showNotification('❌ Error: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('❌ An error occurred while updating the survey', 'error');
    });
}

// Delete Survey
function confirmDelete(surveyId, surveyTitle) {
    deleteSurveyId = surveyId;
    document.getElementById('deleteSurveyTitle').textContent = surveyTitle;
    openModal('deleteModal');
}

function deleteSurvey() {
    if (!deleteSurveyId) return;
    
    const confirmBtn = document.getElementById('deleteConfirmBtn');
    const originalText = confirmBtn.innerHTML;
    
    confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
    confirmBtn.disabled = true;
    
    fetch('delete_survey.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'survey_id=' + deleteSurveyId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeModal('deleteModal');
            showNotification('✅ Survey deleted successfully!', 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            showNotification('❌ Error: ' + data.message, 'error');
            confirmBtn.innerHTML = originalText;
            confirmBtn.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('❌ An error occurred while deleting the survey', 'error');
        confirmBtn.innerHTML = originalText;
        confirmBtn.disabled = false;
    });
}

// Search Functionality
document.getElementById('searchInput').addEventListener('input', function() {
    const searchValue = this.value.toLowerCase();
    const cards = document.querySelectorAll('.survey-card');
    
    cards.forEach(card => {
        const title = card.getAttribute('data-title').toLowerCase();
        const matchesSearch = title.includes(searchValue);
        const matchesFilter = currentFilter === 'all' || card.getAttribute('data-status') === currentFilter;
        
        if (matchesSearch && matchesFilter) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
});

// Filter Functionality
function filterSurveys(status) {
    currentFilter = status;
    const cards = document.querySelectorAll('.survey-card');
    const filterBtns = document.querySelectorAll('.filter-btn');
    
    // Update active button
    filterBtns.forEach(btn => btn.classList.remove('active'));
    event.target.closest('.filter-btn').classList.add('active');
    
    // Filter cards
    const searchValue = document.getElementById('searchInput').value.toLowerCase();
    
    cards.forEach(card => {
        const cardStatus = card.getAttribute('data-status');
        const title = card.getAttribute('data-title').toLowerCase();
        const matchesFilter = status === 'all' || cardStatus === status;
        const matchesSearch = title.includes(searchValue);
        
        if (matchesFilter && matchesSearch) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
}

// Notification System
function showNotification(message, type) {
    const notification = document.createElement('div');
    let bgColor;
    
    if (type === 'success') {
        bgColor = 'linear-gradient(135deg, #27ae60 0%, #2ecc71 100%)';
    } else if (type === 'info') {
        bgColor = 'linear-gradient(135deg, #3498db 0%, #2980b9 100%)';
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

// Logout Confirmation
function confirmLogout() {
    if (confirm('Are you sure you want to logout?')) {
        window.location.href = 'admin_logout.php';
    }
}

// Close modals with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeModal('deleteModal');
        closeModal('editModal');
    }
});

// Animation CSS
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from {
            opacity: 0;
            transform: translateX(100px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
    
    @keyframes slideOutRight {
        from {
            opacity: 1;
            transform: translateX(0);
        }
        to {
            opacity: 0;
            transform: translateX(100px);
        }
    }
`;
document.head.appendChild(style);

console.log('✅ Enhanced Survey Management System Loaded');
</script>

</body>
</html>