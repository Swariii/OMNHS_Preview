<?php
/**
 * OMNHS Form 137 Request Portal
 * Public-facing form for requesting Form 137
 */
require_once 'config.php';
require_once 'functions.php';

$errors = [];
$form_data = [];
$show_confirmation = false;
$success = false;

/* SUCCESS MESSAGE */
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success = true;
}

/* HELPER FUNCTION */
function getFormData() {
    return [
        'req_name' => trim($_POST['req_name'] ?? ''),
        'req_age' => trim($_POST['req_age'] ?? ''),
        'req_address' => trim($_POST['req_address'] ?? ''),
        'req_email' => trim($_POST['req_email'] ?? ''),
        'req_phone' => trim($_POST['req_phone'] ?? ''),
        'relation' => $_POST['relation'] ?? '',
        'stud_last' => trim($_POST['stud_last'] ?? ''),
        'stud_first' => trim($_POST['stud_first'] ?? ''),
        'stud_middle' => trim($_POST['stud_middle'] ?? ''),
        'lrn' => trim($_POST['lrn'] ?? ''),
        'last_grade' => trim($_POST['last_grade'] ?? ''),
        'school_year' => trim($_POST['school_year'] ?? ''),
        'purpose' => trim($_POST['purpose'] ?? ''),
        'data_privacy' => isset($_POST['data_privacy'])
    ];
}

/* FORM SUBMISSION */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = "Invalid session token. Please refresh and try again.";
    } else {

        $action = $_POST['action'] ?? 'submit';
        $form_data = getFormData();

        /* EDIT ACTION */
        if ($action === 'edit') {
            $show_confirmation = false;
        }

        /* SUBMIT ACTION -> VALIDATE */
        elseif ($action === 'submit') {

            $required = [
                'req_name','req_age','req_address','req_email','req_phone',
                'relation','stud_last','stud_first','lrn','last_grade',
                'school_year','purpose'
            ];

            foreach ($required as $field) {
                if (empty($form_data[$field])) {
                    $errors[] = ucfirst(str_replace('_',' ',$field)) . " is required.";
                }
            }

            if (!isValidEmail($form_data['req_email'])) {
                $errors[] = "Invalid email address.";
            }

            if (!isValidPhone($form_data['req_phone'])) {
                $errors[] = "Phone must be Philippine format (09XXXXXXXXX).";
            }

            if (!isValidLRN($form_data['lrn'])) {
                $errors[] = "LRN must contain exactly 12 digits.";
            }

            if (!$form_data['data_privacy']) {
                $errors[] = "Data Privacy consent is required.";
            }

            if (empty($errors)) {
                $show_confirmation = true;
            }
        }

        /* CONFIRM ACTION -> SAVE */
        elseif ($action === 'confirm') {

            try {

                $db = getDB();

                $check = $db->prepare("
                    SELECT id FROM request
                    WHERE req_email=? AND lrn=? 
                    AND status IN ('Pending','In Progress')
                ");

                $check->execute([
                    $form_data['req_email'],
                    $form_data['lrn']
                ]);

                if ($check->rowCount() > 0) {
                    $errors[] = "A request for this student already exists.";
                }

                if (empty($errors)) {

                    $stmt = $db->prepare("
                        INSERT INTO request(
                            req_name,req_age,req_address,req_email,req_phone,relation,
                            stud_last,stud_first,stud_middle,lrn,last_grade,school_year,purpose
                            )
                            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
                        ");

                    $stmt->execute([
                        $form_data['req_name'],
                        $form_data['req_age'],
                        $form_data['req_address'],
                        $form_data['req_email'],
                        $form_data['req_phone'],
                        $form_data['relation'],
                        $form_data['stud_last'],
                        $form_data['stud_first'],
                        $form_data['stud_middle'],
                        $form_data['lrn'],
                        $form_data['last_grade'],
                        $form_data['school_year'],
                        $form_data['purpose']
                    ]);

                    $request_id = $db->lastInsertId();

                    sendNotifications($request_id,$form_data);

                    $_SESSION['success'] =
                        "Your request was submitted successfully. Request ID: #" .
                        str_pad($request_id,6,'0',STR_PAD_LEFT);

                    generateNewCSRFToken();

                    header("Location:index.php?success=1");
                    exit;
                }

            } catch(Exception $e) {
                error_log($e->getMessage());
                $errors[] = "System error occurred while saving request.";
            }
        }
    }
}

$data_privacy_text = getSetting(
    'data_privacy_text',
    'I consent to the processing of my personal data under RA 10173.'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SCHOOL_NAME; ?> - Form 137 Request Portal</title>
    <link rel="icon" href="assets/images/favicon.ico" type="image/x-icon">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="style.css">
    
    <style>
        :root {
            --primary-color: #228B22;      /* Yellowish-green (growth, school's colors) */
            --secondary-color: #D4AF37;     /* Golden yellow (accent) */
            --dark-green: #6B7A2D;         /* Darker green for text */
            --light-green: #A8B86A;        /* Lighter green for backgrounds */
            --white: #FFFFFF;
            --light-gray: #F8F9FA;
            --medium-gray: #E9ECEF;
            --dark-gray: #495057;
            --danger: #DC3545;
            --success: #28A745;
            --warning: #FFC107;
            --info: #17A2B8;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.15);
            --border-radius: 12px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--light-gray);
            color: var(--dark-gray);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header Styles */
        .header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--dark-green) 100%);
            color: var(--white);
            padding: 20px 0;
            box-shadow: var(--shadow);
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }

        .logo-section {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .school-logo {
            width: 60px;
            height: 60px;
            background-color: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: var(--primary-color);
            font-weight: bold;
        }

        .school-info h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .school-info p {
            font-size: 0.85rem;
            opacity: 0.9;
        }

        .header-actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border: none;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: var(--transition);
            white-space: nowrap;
        }

        .btn-outline {
            background-color: transparent;
            color: var(--white);
            border: 2px solid var(--white);
        }

        .btn-outline:hover {
            background-color: var(--white);
            color: var(--primary-color);
        }

        /* Main Content */
        .main-content {
            padding: 40px 0;
        }

        .form-container {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
        }

        .form-header {
            background-color: #fff;
            border-bottom: 4px dashed green;
            color: var(--white);
            padding: 30px;
            text-align: center;
        }

        .form-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-header p {
            opacity: 0.9;
            color: gray;
            font-size: 0.95rem;
        }

        .form-body {
            padding: 30px;
        }

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background-color: #D4EDDA;
            color: #155724;
            border: 1px solid #C3E6CB;
        }

        .alert-danger {
            background-color: #F8D7DA;
            color: #721C24;
            border: 1px solid #F5C6CB;
        }

        .alert i {
            font-size: 1.2rem;
        }

        /* Form Sections */
        .form-section {
            margin-bottom: 35px;
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark-green);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-label {
            font-weight: 500;
            color: var(--dark-gray);
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .form-label .required {
            color: var(--danger);
            margin-left: 2px;
        }

        .form-input,
        .form-select,
        .form-textarea {
            padding: 12px 15px;
            border: 2px solid var(--medium-gray);
            border-radius: var(--border-radius);
            font-size: 0.95rem;
            font-family: 'Inter', sans-serif;
            transition: var(--transition);
            background-color: var(--white);
        }

        .form-input:focus,
        .form-select:focus,
        .form-textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(139, 154, 70, 0.1);
        }

        .form-input.error,
        .form-select.error,
        .form-textarea.error {
            border-color: var(--danger);
        }

        .form-textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-select {
            cursor: pointer;
        }

        /* Data Privacy Section */
        .privacy-section {
            background-color: var(--light-gray);
            padding: 25px;
            border-radius: var(--border-radius);
            border: 1px solid var(--medium-gray);
            margin-bottom: 30px;
        }

        .privacy-checkbox {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 15px;
        }

        .privacy-checkbox input[type="checkbox"] {
            margin-top: 5px;
            transform: scale(1.2);
            accent-color: var(--primary-color);
        }

        .privacy-text {
            font-size: 0.9rem;
            color: var(--dark-gray);
            line-height: 1.5;
        }

        .privacy-text strong {
            color: var(--dark-green);
        }

        /* Submit Button */
        .submit-section {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid var(--medium-gray);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--dark-green) 100%);
            color: var(--white);
            padding: 15px 40px;
            font-size: 1rem;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-primary:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        /* Footer */
        .footer {
            background-color: #228B22;
            color: var(--white);
            text-align: center;
            padding: 25px 0;
            margin-top: 50px;
        }

        .footer p {
            font-size: 0.85rem;
            opacity: 0.9;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                padding: 0 15px;
            }

            .header-content {
                flex-direction: column;
                text-align: center;
            }

            .logo-section {
                flex-direction: column;
            }

            .school-logo {
                width: 50px;
                height: 50px;
                font-size: 20px;
            }

            .school-info h1 {
                font-size: 1.2rem;
            }

            .form-header {
                padding: 20px;
            }

            .form-header h2 {
                font-size: 1.4rem;
            }

            .form-body {
                padding: 20px;
            }

            .form-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .section-title {
                font-size: 1.1rem;
            }

            .btn-primary {
                width: 100%;
                padding: 12px 20px;
            }
        }

        /* Animation */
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

        .form-container {
            animation: fadeInUp 0.6s ease-out;
        }

        /* Loading State */
        .loading {
            display: none;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }

        .spinner {
            width: 20px;
            height: 20px;
            border: 3px solid var(--medium-gray);
            border-top: 3px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <nav class="navbar">
        <!-- Top Header -->
        <div class="header-top">
            <div class="nav-left">
                <img src="omnhs logo.jpg" alt="OMNHS Logo" class="logo">
                <div class="school-title">
                    <h1>Oriental Mindoro National High School</h1>
                    <p>OMNHS - San Vicente East, Calapan City, Oriental Mindoro</p>
                </div>
            </div>

        </div>

        <!-- Centered Navigation Links -->
        <div class="nav-links-container">
            <div class="nav-links">
                <a href="HomePage.html"><i class="fas fa-home"></i> Home</a>
                <div class="dropdown">
                    <a href="#" class="dropdown-toggle"><i class="fas fa-newspaper"></i> News <i class="fas fa-caret-down"></i></a>
                    <ul class="dropdown-menu">
                        <li><a href="balitang-orminians.html"><i class="fas fa-book-open"></i> Balitang Orminians</a></li>
                        <li><a href="announcements.html"><i class="fas fa-bullhorn"></i> Announcements</a></li>
                    </ul>
                </div>
                <a href="Specializations.html"><i class="fas fa-graduation-cap"></i> Specializations</a>
                <a href="index.php"><i class="fas fa-file-alt"></i>Request Form 137</a>
                <a href="HomePage.html#virtual-card"><i class="fas fa-file-alt"></i> Virtual Report Card</a>
                <a href="HomePage.html#enrollment"><i class="fas fa-edit"></i> E-enrollment</a>
            </div>

        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <div class="form-container">
                <div class="form-header">
                    <h2><i class="fas fa-file-alt"></i> Request for Form 137</h2>
                    <p>Complete the form below to request your permanent record (Form 137)</p>
                </div>

                <div class="form-body">
                    <?php if ($success && isset($_SESSION['success'])): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <?php 
                                echo $_SESSION['success']; 
                                unset($_SESSION['success']);
                            ?>
                        </div>
                    <?php elseif ($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            Your Form 137 request has been submitted successfully! You will receive a confirmation email shortly.
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div>
                                <?php foreach ($errors as $error): ?>
                                    <div><?php echo sanitize($error); ?></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($show_confirmation && !empty($form_data)): ?>
                        <!-- Confirmation Section -->
                        <div class="confirmation-section">
                            <h3 class="section-title">
                                <i class="fas fa-check-double"></i>
                                Please Review Your Information
                            </h3>
                            <div class="confirmation-message">
                                <p><strong>Please review all the information below before submitting your request.</strong> Make sure all details are correct before proceeding.</p>
                            </div>
                            
                            <div class="confirmation-grid">
                                <!-- Requester's Information -->
                                <div class="confirmation-block">
                                    <h4><i class="fas fa-user"></i> Requester's Information</h4>
                                    <div class="info-grid">
                                        <div class="info-item">
                                            <strong>Full Name:</strong> <?php echo sanitize($form_data['req_name']); ?>
                                        </div>
                                        <div class="info-item">
                                            <strong>Age:</strong> <?php echo sanitize($form_data['req_age']); ?>
                                        </div>
                                        <div class="info-item">
                                            <strong>Mobile Number:</strong> <?php echo sanitize($form_data['req_phone']); ?>
                                        </div>
                                        <div class="info-item">
                                            <strong>Email Address:</strong> <?php echo sanitize($form_data['req_email']); ?>
                                        </div>
                                        <div class="info-item">
                                            <strong>Relationship:</strong> <?php echo sanitize($form_data['relation']); ?>
                                        </div>
                                        <div class="info-item full-width">
                                            <strong>Complete Address:</strong> <?php echo sanitize($form_data['req_address']); ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Student's Information -->
                                <div class="confirmation-block">
                                    <h4><i class="fas fa-graduation-cap"></i> Student's Academic Information</h4>
                                    <div class="info-grid">
                                        <div class="info-item">
                                            <strong>Student's Last Name:</strong> <?php echo sanitize($form_data['stud_last']); ?>
                                        </div>
                                        <div class="info-item">
                                            <strong>Student's First Name:</strong> <?php echo sanitize($form_data['stud_first']); ?>
                                        </div>
                                        <div class="info-item">
                                            <strong>Student's Middle Name:</strong> <?php echo sanitize($form_data['stud_middle']); ?>
                                        </div>
                                        <div class="info-item">
                                            <strong>LRN:</strong> <?php echo sanitize($form_data['lrn']); ?>
                                        </div>
                                        <div class="info-item">
                                            <strong>Last Grade Level:</strong> Grade <?php echo sanitize($form_data['last_grade']); ?>
                                        </div>
                                        <div class="info-item">
                                            <strong>School Year:</strong> <?php echo sanitize($form_data['school_year']); ?>
                                        </div>
                                        <div class="info-item full-width">
                                            <strong>Purpose of Request:</strong> <?php echo sanitize($form_data['purpose']); ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Data Privacy Consent -->
                                <div class="confirmation-block">
                                    <h4><i class="fas fa-shield-alt"></i> Data Privacy Consent</h4>
                                    <div class="info-item">
                                        <strong>Consent Given:</strong> 
                                        <?php echo $form_data['data_privacy'] ? '<span style="color: var(--success);">✓ Yes</span>' : '<span style="color: var(--danger);">✗ No</span>'; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="confirmation-actions">
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    <input type="hidden" name="action" value="confirm">
                                    <?php foreach ($form_data as $key => $value): ?>
                                        <input type="hidden" name="<?php echo $key; ?>" value="<?php echo sanitize($value); ?>">
                                    <?php endforeach; ?>
                                    <button type="submit" class="btn btn-primary" style="margin-right: 10px;">
                                        <i class="fas fa-check"></i> Confirm & Submit
                                    </button>
                                </form>
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    <input type="hidden" name="action" value="edit">
                                    <?php foreach ($form_data as $key => $value): ?>
                                        <input type="hidden" name="<?php echo $key; ?>" value="<?php echo sanitize($value); ?>">
                                    <?php endforeach; ?>
                                    <button type="submit" class="btn btn-outline">
                                        <i class="fas fa-edit"></i> Edit Information
                                    </button>
                                </form>
                            </div>
                        </div>

                        <style>
                        .confirmation-section {
                            background: var(--light-gray);
                            padding: 30px;
                            border-radius: var(--border-radius);
                            border: 2px solid var(--primary-color);
                            margin-bottom: 30px;
                        }

                        .confirmation-message {
                            background: var(--white);
                            padding: 20px;
                            border-radius: var(--border-radius);
                            margin-bottom: 25px;
                            border-left: 4px solid var(--primary-color);
                        }

                        .confirmation-grid {
                            display: grid;
                            gap: 25px;
                        }

                        .confirmation-block {
                            background: var(--white);
                            padding: 20px;
                            border-radius: var(--border-radius);
                            box-shadow: var(--shadow);
                        }

                        .confirmation-block h4 {
                            color: var(--dark-green);
                            margin-bottom: 15px;
                            font-size: 1.1rem;
                            display: flex;
                            align-items: center;
                            gap: 8px;
                        }

                        .info-grid {
                            display: grid;
                            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                            gap: 12px;
                        }

                        .info-item {
                            padding: 8px 0;
                            border-bottom: 1px solid var(--medium-gray);
                        }

                        .info-item.full-width {
                            grid-column: 1 / -1;
                        }

                        .info-item strong {
                            color: var(--dark-green);
                            display: inline-block;
                            min-width: 140px;
                        }

                        .confirmation-actions {
                            text-align: center;
                            margin-top: 25px;
                            padding-top: 20px;
                            border-top: 2px solid var(--medium-gray);
                        }

                        .btn-outline {
                            background-color: transparent;
                                    color: var(--primary-color);
                                    border: 2px solid var(--primary-color);
                                    padding: 12px 25px;
                                    font-size: 1rem;
                                    font-weight: 500;
                                    text-decoration: none;
                                    cursor: pointer;
                                    transition: var(--transition);
                                    border-radius: var(--border-radius);
                                    display: inline-flex;
                                    align-items: center;
                                    gap: 8px;
                                }

                                .btn-outline:hover {
                                    background-color: var(--primary-color);
                                    color: var(--white);
                                }
                        </style>
                    <?php endif; ?>

                    <?php if (!$success && !$show_confirmation): ?>
                        <form method="POST" action="" id="requestForm">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                            <!-- Requester's Information -->
                            <div class="form-section">
                                <h3 class="section-title">
                                    <i class="fas fa-user"></i>
                                    Requester's Information
                                </h3>
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label class="form-label" for="req_name">Full Name <span class="required">*</span></label>
                                        <input type="text" class="form-input" id="req_name" name="req_name" 
                                               value="<?php echo isset($form_data['req_name']) ? sanitize($form_data['req_name']) : ''; ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label" for="req_age">Age <span class="required">*</span></label>
                                        <input type="number" class="form-input" id="req_age" name="req_age" min="1" max="120"
                                               value="<?php echo isset($form_data['req_age']) ? sanitize($form_data['req_age']) : ''; ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label" for="req_phone">Mobile Number <span class="required">*</span></label>
                                        <input type="tel" class="form-input" id="req_phone" name="req_phone" 
                                               placeholder="09XXXXXXXXX"
                                               value="<?php echo isset($form_data['req_phone']) ? sanitize($form_data['req_phone']) : ''; ?>" required>
                                        <small style="color: var(--dark-gray); font-size: 0.8rem;">Format: 09XXXXXXXXX (11 digits)</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label" for="req_email">Email Address <span class="required">*</span></label>
                                        <input type="email" class="form-input" id="req_email" name="req_email"
                                               value="<?php echo isset($form_data['req_email']) ? sanitize($form_data['req_email']) : ''; ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label" for="relation">Relationship to Student <span class="required">*</span></label>
                                        <select class="form-select" id="relation" name="relation" required>
                                            <option value="">Select Relationship</option>
                                            <option value="Self" <?php echo (isset($form_data['relation']) && $form_data['relation'] === 'Self') ? 'selected' : ''; ?>>Self</option>
                                            <option value="Parent" <?php echo (isset($form_data['relation']) && $form_data['relation'] === 'Parent') ? 'selected' : ''; ?>>Parent</option>
                                            <option value="Guardian" <?php echo (isset($form_data['relation']) && $form_data['relation'] === 'Guardian') ? 'selected' : ''; ?>>Guardian</option>
                                            <option value="Sibling" <?php echo (isset($form_data['relation']) && $form_data['relation'] === 'Sibling') ? 'selected' : ''; ?>>Sibling</option>
                                            <option value="Authorized Representative" <?php echo (isset($form_data['relation']) && $form_data['relation'] === 'Authorized Representative') ? 'selected' : ''; ?>>Authorized Representative</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group full-width">
                                        <label class="form-label" for="req_address">Complete Home Address <span class="required">*</span></label>
                                        <input type="text" class="form-input" id="req_address" name="req_address"
                                               placeholder="House Number, Street, Barangay, Municipality/City, Province"
                                               value="<?php echo isset($form_data['req_address']) ? sanitize($form_data['req_address']) : ''; ?>" required>
                                    </div>
                                </div>
                            </div>

                            <!-- Student's Information -->
                            <div class="form-section">
                                <h3 class="section-title">
                                    <i class="fas fa-graduation-cap"></i>
                                    Student's Academic Information
                                </h3>
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label class="form-label" for="stud_last">Last Name <span class="required">*</span></label>
                                        <input type="text" class="form-input" id="stud_last" name="stud_last"
                                               value="<?php echo isset($form_data['stud_last']) ? sanitize($form_data['stud_last']) : ''; ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label" for="stud_first">First Name <span class="required">*</span></label>
                                        <input type="text" class="form-input" id="stud_first" name="stud_first"
                                               value="<?php echo isset($form_data['stud_first']) ? sanitize($form_data['stud_first']) : ''; ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label" for="stud_middle">Middle Name</label>
                                        <input type="text" class="form-input" id="stud_middle" name="stud_middle"
                                               value="<?php echo isset($form_data['stud_middle']) ? sanitize($form_data['stud_middle']) : ''; ?>">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label" for="lrn">Learner Reference Number (LRN) <span class="required">*</span></label>
                                        <input type="text" class="form-input" id="lrn" name="lrn" maxlength="12"
                                               placeholder="12-digit LRN"
                                               value="<?php echo isset($form_data['lrn']) ? sanitize($form_data['lrn']) : ''; ?>" required>
                                        <small style="color: var(--dark-gray); font-size: 0.8rem;">Exactly 12 digits</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label" for="last_grade">Last Grade Level <span class="required">*</span></label>
                                        <select id="last_grade" name="last_grade" class="form-input">
    <option value="">Select Grade Level</option>
    <?php
    // Optional: populate initially if form was submitted
    if (!empty($form_data['school_year'])) {
        $startYear = (int) explode('-', $form_data['school_year'])[0];
        $grades = ($startYear >= 2014) ? [7,8,9,10,11,12] : [7,8,9,10];
        foreach ($grades as $grade) {
            $sel = (isset($form_data['last_grade']) && $form_data['last_grade'] == $grade) ? 'selected' : '';
            echo "<option value=\"$grade\" $sel>Grade $grade</option>";
        }
    }
    ?>
</select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label" for="school_year">School Year <span class="required">*</span></label>
                                        <select id="school_year" name="school_year" class="form-input">
    <option value="">Select School Year</option>
    <?php
    for ($y = 2025; $y >= 1899; $y--) {
        $sy = $y . '-' . ($y + 1);
        $selected = (isset($form_data['school_year']) && $form_data['school_year'] === $sy) ? 'selected' : '';
        echo "<option value=\"$sy\" $selected>$sy</option>";
    }
    ?>
    </select>
                                    </div>
                                    
                                    <div class="form-group full-width">
                                        <label class="form-label" for="purpose">Purpose of Request <span class="required">*</span></label>
                                        <select class="form-select" id="purpose" name="purpose" required>
                                            <option value="">Select Purpose</option>
                                            <option value="Transferring School" <?php echo (isset($form_data['purpose']) && $form_data['purpose'] === '1899-1900') ? 'selected' : ''; ?>>Transferring School</option>
                                            <option value="Employment Verification" <?php echo (isset($form_data['purpose']) && $form_data['purpose'] === '1900-1901') ? 'selected' : ''; ?>>Employment Verification</option>
                                            <option value="Migration" <?php echo (isset($form_data['purpose']) && $form_data['purpose'] === '1901-1902') ? 'selected' : ''; ?>>Migration</option>
                                            <option value="Graduation Requirements" <?php echo (isset($form_data['purpose']) && $form_data['purpose'] === '1902-1903') ? 'selected' : ''; ?>>Graduation Requirements</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Data Privacy Consent -->
                            <div class="privacy-section">
                                <div class="privacy-checkbox">
                                    <input type="checkbox" id="data_privacy" name="data_privacy" value="1" 
                                           <?php echo (isset($form_data['data_privacy']) && $form_data['data_privacy']) ? 'checked' : ''; ?> required>
                                    <label for="data_privacy" class="privacy-text">
                                        <strong>Data Privacy Consent:</strong> <?php echo $data_privacy_text; ?>
                                    </label>
                                </div>
                            </div>

                            <!-- Submit Button -->
                            <div class="submit-section">
                                <button type="submit" name="action" value="submit" class="btn btn-primary" id="submitBtn">
                                    <i class="fas fa-paper-plane"></i>
                                    Submit Request
                                </button>
                                <div class="loading" id="loadingIndicator">
                                    <div class="spinner"></div>
                                    <span>Processing your request...</span>
                                </div>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer>
        <div class="footer-container">
            <div class="footer-section">
                <h4>Services</h4>
                <a href="HomePage.html#virtual-card">Virtual Report Card</a>
                <a href="HomePage.html#enrollment">E-enrollment</a>
                <a href="index.php">Form 137 Request</a>
            </div>
            <div class="footer-section">
                <h4>About</h4>
                <a href="about-website.html#about-us">About Us</a>
                <a href="about-website.html#mission">Our Mission</a>
                <a href="about-website.html#team">Our Team</a>
                <a href="about-website.html#history">History</a>
            </div>
            <div class="footer-section">
                <h4>Support</h4>
                <a href="Supports.php">FAQs</a>
                <a href="Supports.php#contact-section">Contact</a>
                <a href="Supports.php#support-header">Help Center</a>
                <a href="Supports.php#privacy-policy">Privacy Policy</a>
                <a href="Supports.php#terms-of-use">Terms of Use</a>
            </div>
            <div class="footer-section">
                <h4>Social Media</h4>
                <a href="https://www.facebook.com/omnhsofficialpage"><i class="fab fa-facebook"></i> Facebook</a>
            </div>
        </div>
        <p>&copy; 2026 Oriental Mindoro National High School. All rights reserved.</p>
    </footer>
    <script src="form137-antisticky.js"></script>

    <script>


        // Form validation and submission
        document.getElementById('requestForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const loadingIndicator = document.getElementById('loadingIndicator');
            
            // Show loading state
            submitBtn.disabled = true;
            loadingIndicator.style.display = 'flex';
            
            // Basic validation
            let isValid = true;
            const requiredFields = document.querySelectorAll('[required]');
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('error');
                    isValid = false;
                } else {
                    field.classList.remove('error');
                }
            });
            
            // LRN validation (12 digits)
            const lrnField = document.getElementById('lrn');
            const lrnValue = lrnField.value.trim();
            if (lrnValue && !/^\d{12}$/.test(lrnValue)) {
                lrnField.classList.add('error');
                isValid = false;
            }
            
            // Phone validation (Philippine format)
            const phoneField = document.getElementById('req_phone');
            const phoneValue = phoneField.value.trim().replace(/[^0-9]/g, '');
            if (phoneValue && !/^09\d{9}$/.test(phoneValue)) {
                phoneField.classList.add('error');
                isValid = false;
            }
            
            // Email validation
            const emailField = document.getElementById('req_email');
            const emailValue = emailField.value.trim();
            if (emailValue && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailValue)) {
                emailField.classList.add('error');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                submitBtn.disabled = false;
                loadingIndicator.style.display = 'none';
            }
        });

        // Real-time validation
        document.getElementById('lrn').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value.length > 12) {
                this.value = this.value.slice(0, 12);
            }
        });

        document.getElementById('req_phone').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value.length > 11) {
                this.value = this.value.slice(0, 11);
            }
        });

        document.getElementById('req_age').addEventListener('input', function(e) {
            if (this.value < 1) this.value = 1;
            if (this.value > 120) this.value = 120;
        });

        // Remove error class on input
        document.querySelectorAll('.form-input, .form-select, .form-textarea').forEach(field => {
            field.addEventListener('input', function() {
                this.classList.remove('error');
            });
        });

        // Auto-format school year
        document.getElementById('school_year').addEventListener('input', function(e) {
            let value = this.value.replace(/[^0-9-]/g, '');
            if (value.length === 4 && !value.includes('-')) {
                value += '-';
            }
            this.value = value;
        });
    </script>
    <script>
document.getElementById('school_year').addEventListener('change', function() {
    const year = parseInt(this.value.split('-')[0]); // get starting year
    const gradeSelect = document.getElementById('last_grade');
    
    // clear previous options
    gradeSelect.innerHTML = '<option value="">Select Grade Level</option>';

    // determine grades
    let grades = (year >= 2016) ? [7,8,9,10,11,12] : [7,8,9,10];

    // add options
    grades.forEach(function(g) {
        const option = document.createElement('option');
        option.value = g;
        option.textContent = 'Grade ' + g;
        gradeSelect.appendChild(option);
    });
});
</script>
</body>
</html>