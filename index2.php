<?php
/**
 * OMNHS Form 137 Request Portal
 * Public-facing form for requesting Form 137
 */

require_once 'config.php';
require_once 'functions.php';

// Initialize variables
$errors = [];
$success = false;
$form_data = [];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid session token. Please refresh the page and try again.';
    } else {
        // Get and validate form data
        $form_data = [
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
            'data_privacy' => isset($_POST['data_privacy']) ? true : false
        ];
        
        // Validate required fields
        $required_fields = ['req_name', 'req_age', 'req_address', 'req_email', 'req_phone', 
                           'relation', 'stud_last', 'stud_first', 'lrn', 'last_grade', 
                           'school_year', 'purpose'];
        
        foreach ($required_fields as $field) {
            if (empty($form_data[$field])) {
                $errors[] = str_replace('_', ' ', ucfirst($field)) . ' is required.';
            }
        }
        
        // Validate specific fields
        if (!empty($form_data['req_email']) && !isValidEmail($form_data['req_email'])) {
            $errors[] = 'Please enter a valid email address.';
        }
        
        if (!empty($form_data['req_phone']) && !isValidPhone($form_data['req_phone'])) {
            $errors[] = 'Please enter a valid Philippine mobile number (09XXXXXXXXX format).';
        }
        
        if (!empty($form_data['lrn']) && !isValidLRN($form_data['lrn'])) {
            $errors[] = 'LRN must be exactly 12 digits.';
        }
        
        if (!$form_data['data_privacy']) {
            $errors[] = 'You must agree to the Data Privacy Consent to proceed.';
        }
        
        // Check if request already exists
        if (empty($errors)) {
            try {
                $db = getDB();
                $stmt = $db->prepare("SELECT id FROM request WHERE req_email = ? AND lrn = ? AND status IN ('Pending', 'In Progress')");
                $stmt->execute([$form_data['req_email'], $form_data['lrn']]);
                
                if ($stmt->rowCount() > 0) {
                    $errors[] = 'A request for this student is already being processed. Please check your email for updates.';
                }
            } catch (Exception $e) {
                $errors[] = 'An error occurred while checking for existing requests. Please try again.';
            }
        }
        
        // Save to database if no errors
        if (empty($errors)) {
            try {
                $db = getDB();
                $stmt = $db->prepare("
                    INSERT INTO request (
                        req_name, req_age, req_address, req_email, req_phone, relation,
                        stud_last, stud_first, stud_middle, lrn, last_grade, school_year, purpose
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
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
                
                // Send notifications
                sendNotifications($request_id, $form_data);
                
                $success = true;
                showSuccess('Your Form 137 request has been submitted successfully! You will receive a confirmation email shortly. Request ID: #' . str_pad($request_id, 6, '0', STR_PAD_LEFT));
                
                // Clear form data
                $form_data = [];
                
            } catch (Exception $e) {
                $errors[] = 'An error occurred while saving your request. Please try again or contact the school directly.';
                error_log("Database error: " . $e->getMessage());
            }
        }
    }
}

// Get system settings
$data_privacy_text = getSetting('data_privacy_text', 'I consent to the collection, use, and processing of my personal information in accordance with the Data Privacy Act of 2012 (Republic Act No. 10173).');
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
    
    <style>
        :root {
            --primary-color: #8B9A46;      /* Yellowish-green (growth, school's colors) */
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
            background: linear-gradient(135deg, var(--secondary-color) 0%, #B8941F 100%);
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
            background-color: var(--dark-green);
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
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo-section">
                    <div class="school-logo">OM</div>
                    <div class="school-info">
                        <h1><?php echo SCHOOL_NAME; ?></h1>
                        <p>Form 137 Request Portal</p>
                    </div>
                </div>
                <div class="header-actions">
                    <a href="admin.php" class="btn btn-outline">
                        <i class="fas fa-lock"></i>
                        Admin Login
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <div class="form-container">
                <div class="form-header">
                    <h2><i class="fas fa-file-alt"></i> Request for Form 137</h2>
                    <p>Complete the form below to request your permanent record (Form 137)</p>
                </div>

                <div class="form-body">
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <?php 
                                echo $_SESSION['success']; 
                                unset($_SESSION['success']);
                            ?>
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

                    <?php if (!$success): ?>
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
                                        <select class="form-select" id="last_grade" name="last_grade" required>
                                            <option value="">Select Grade Level</option>
                                            <option value="Grade 7" <?php echo (isset($form_data['last_grade']) && $form_data['last_grade'] === 'Grade 7') ? 'selected' : ''; ?>>Grade 7</option>
                                            <option value="Grade 8" <?php echo (isset($form_data['last_grade']) && $form_data['last_grade'] === 'Grade 8') ? 'selected' : ''; ?>>Grade 8</option>
                                            <option value="Grade 9" <?php echo (isset($form_data['last_grade']) && $form_data['last_grade'] === 'Grade 9') ? 'selected' : ''; ?>>Grade 9</option>
                                            <option value="Grade 10" <?php echo (isset($form_data['last_grade']) && $form_data['last_grade'] === 'Grade 10') ? 'selected' : ''; ?>>Grade 10</option>
                                            <option value="Grade 11" <?php echo (isset($form_data['last_grade']) && $form_data['last_grade'] === 'Grade 11') ? 'selected' : ''; ?>>Grade 11</option>
                                            <option value="Grade 12" <?php echo (isset($form_data['last_grade']) && $form_data['last_grade'] === 'Grade 12') ? 'selected' : ''; ?>>Grade 12</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label" for="school_year">School Year <span class="required">*</span></label>
                                        <select class="form-select" id="school_year" name="school_year" required>
                                            <option value="">Select Grade Level</option>
                                            <option value="1899-1900" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1899-1900') ? 'selected' : ''; ?>>1899-1900</option>
                                            <option value="1900-1901" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1900-1901') ? 'selected' : ''; ?>>1900-1901</option>
                                            <option value="1901-1902" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1901-1902') ? 'selected' : ''; ?>>1901-1902</option>
                                            <option value="1902-1903" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1902-1903') ? 'selected' : ''; ?>>1902-1903</option>
                                            <option value="1903-1904" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1903-1904') ? 'selected' : ''; ?>>1903-1904</option>
                                            <option value="1904-1905" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1904-1905') ? 'selected' : ''; ?>>1904-1905</option>
                                            <option value="1905-1906" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1905-1906') ? 'selected' : ''; ?>>1905-1906</option>
                                            <option value="1906-1907" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1906-1907') ? 'selected' : ''; ?>>1906-1907</option>
                                            <option value="1907-1908" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1907-1908') ? 'selected' : ''; ?>>1907-1908</option>
                                            <option value="1908-1909" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1908-1909') ? 'selected' : ''; ?>>1908-1909</option>
                                            <option value="1909-1910" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1909-1910') ? 'selected' : ''; ?>>1909-1910</option>
                                            <option value="1910-1911" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1910-1911') ? 'selected' : ''; ?>>1910-1911</option>
                                            <option value="1911-1912" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1911-1912') ? 'selected' : ''; ?>>1911-1912</option>
                                            <option value="1912-1913" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1912-1913') ? 'selected' : ''; ?>>1912-1913</option>
                                            <option value="1913-1914" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1913-1914') ? 'selected' : ''; ?>>1913-1914</option>
                                            <option value="1914-1915" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1914-1915') ? 'selected' : ''; ?>>1914-1915</option>
                                            <option value="1915-1916" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1915-1916') ? 'selected' : ''; ?>>1915-1916</option>
                                            <option value="1916-1917" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1916-1917') ? 'selected' : ''; ?>>1916-1917</option>
                                            <option value="1917-1918" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1917-1918') ? 'selected' : ''; ?>>1917-1918</option>
                                            <option value="1918-1919" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1918-1919') ? 'selected' : ''; ?>>1918-1919</option>
                                            <option value="1919-1920" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1919-1920') ? 'selected' : ''; ?>>1919-1920</option>
                                            <option value="1920-1921" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1920-1921') ? 'selected' : ''; ?>>1920-1921</option>
                                            <option value="1921-1922" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1921-1922') ? 'selected' : ''; ?>>1921-1922</option>
                                            <option value="1921-1922" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1921-1922') ? 'selected' : ''; ?>>1921-1922</option>
                                            <option value="1921-1922" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1921-1922') ? 'selected' : ''; ?>>1921-1922</option>
                                            <option value="1921-1922" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1921-1922') ? 'selected' : ''; ?>>1921-1922</option>
                                            <option value="1921-1922" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1921-1922') ? 'selected' : ''; ?>>1921-1922</option>
                                            <option value="1921-1922" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1921-1922') ? 'selected' : ''; ?>>1921-1922</option>
                                            <option value="1922-1923" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1922-1923') ? 'selected' : ''; ?>>1922-1923</option>
                                            <option value="1923-1924" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1923-1924') ? 'selected' : ''; ?>>1923-1924</option>
                                            <option value="1924-1925" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1924-1925') ? 'selected' : ''; ?>>1924-1925</option>
                                            <option value="1925-1926" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1925-1926') ? 'selected' : ''; ?>>1925-1926</option>
                                            <option value="1926-1927" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1926-1927') ? 'selected' : ''; ?>>1926-1927</option>
                                            <option value="1927-1928" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1927-1928') ? 'selected' : ''; ?>>1927-1928</option>
                                            <option value="1928-1929" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1928-1929') ? 'selected' : ''; ?>>1928-1929</option>
                                            <option value="1929-1930" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1929-1930') ? 'selected' : ''; ?>>1929-1930</option>
                                            <option value="1930-1931" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1930-1931') ? 'selected' : ''; ?>>1930-1931</option>
                                            <option value="1931-1932" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1931-1932') ? 'selected' : ''; ?>>1931-1932</option>
                                            <option value="1932-1933" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1932-1933') ? 'selected' : ''; ?>>1932-1933</option>
                                            <option value="1933-1934" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1933-1934') ? 'selected' : ''; ?>>1933-1934</option>
                                            <option value="1934-1935" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1934-1935') ? 'selected' : ''; ?>>1934-1935</option>
                                            <option value="1935-1936" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1935-1936') ? 'selected' : ''; ?>>1935-1936</option>
                                            <option value="1936-1937" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1936-1937') ? 'selected' : ''; ?>>1936-1937</option>
                                            <option value="1937-1938" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1937-1938') ? 'selected' : ''; ?>>1937-1938</option>
                                            <option value="1937-1938" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1937-1938') ? 'selected' : ''; ?>>1937-1938</option>
                                            <option value="1938-1939" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1938-1939') ? 'selected' : ''; ?>>1938-1939</option>
                                            <option value="1939-1940" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1939-1940') ? 'selected' : ''; ?>>1939-1940</option>
                                            <option value="1940-1941" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1940-1941') ? 'selected' : ''; ?>>1940-1941</option>
                                            <option value="1941-1942" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1941-1942') ? 'selected' : ''; ?>>1941-1942</option>
                                            <option value="1942-1943" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1942-1943') ? 'selected' : ''; ?>>1942-1943</option>
                                            <option value="1943-1944" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1943-1944') ? 'selected' : ''; ?>>1943-1944</option>
                                            <option value="1944-1945" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1944-1945') ? 'selected' : ''; ?>>1944-1945</option>
                                            <option value="1945-1946" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1945-1946') ? 'selected' : ''; ?>>1945-1946</option>
                                            <option value="1946-1947" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1946-1947') ? 'selected' : ''; ?>>1946-1947</option>
                                            <option value="1947-1948" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1947-1948') ? 'selected' : ''; ?>>1947-1948</option>
                                            <option value="1948-1949" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1948-1949') ? 'selected' : ''; ?>>1948-1949</option>
                                            <option value="1949-1950" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1949-1950') ? 'selected' : ''; ?>>1949-1950</option>
                                            <option value="1950-1951" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1950-1951') ? 'selected' : ''; ?>>1950-1951</option>
                                            <option value="1951-1952" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1951-1952') ? 'selected' : ''; ?>>1951-1952</option>
                                            <option value="1952-1953" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1952-1953') ? 'selected' : ''; ?>>1952-1953</option>
                                            <option value="1953-1954" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1953-1954') ? 'selected' : ''; ?>>1953-1954</option>
                                            <option value="1954-1955" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1954-1955') ? 'selected' : ''; ?>>1954-1955</option>
                                            <option value="1955-1956" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1955-1956') ? 'selected' : ''; ?>>1955-1956</option>
                                            <option value="1956-1957" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1956-1957') ? 'selected' : ''; ?>>1956-1957</option>
                                            <option value="1957-1958" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1957-1958') ? 'selected' : ''; ?>>1957-1958</option>
                                            <option value="1958-1959" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1958-1959') ? 'selected' : ''; ?>>1958-1959</option>
                                            <option value="1959-1960" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1959-1960') ? 'selected' : ''; ?>>1959-1960</option>
                                            <option value="1960-1961" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1960-1961') ? 'selected' : ''; ?>>1960-1961</option>
                                            <option value="1961-1962" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1961-1962') ? 'selected' : ''; ?>>1961-1962</option>
                                            <option value="1962-1963" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1962-1963') ? 'selected' : ''; ?>>1962-1963</option>
                                            <option value="1963-1964" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1963-1964') ? 'selected' : ''; ?>>1963-1964</option>
                                            <option value="1964-1965" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1964-1965') ? 'selected' : ''; ?>>1964-1965</option>
                                            <option value="1965-1966" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1965-1966') ? 'selected' : ''; ?>>1965-1966</option>
                                            <option value="1966-1967" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1966-1967') ? 'selected' : ''; ?>>1966-1967</option>
                                            <option value="1967-1968" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1967-1968') ? 'selected' : ''; ?>>1967-1968</option>
                                            <option value="1968-1969" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1968-1969') ? 'selected' : ''; ?>>1968-1969</option>
                                            <option value="1969-1970" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1969-1970') ? 'selected' : ''; ?>>1969-1970</option>
                                            <option value="1970-1971" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1970-1971') ? 'selected' : ''; ?>>1970-1971</option>
                                            <option value="1971-1972" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1971-1972') ? 'selected' : ''; ?>>1971-1972</option>
                                            <option value="1972-1973" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1972-1973') ? 'selected' : ''; ?>>1972-1973</option>
                                            <option value="1973-1974" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1973-1974') ? 'selected' : ''; ?>>1973-1974</option>
                                            <option value="1974-1975" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1974-1975') ? 'selected' : ''; ?>>1974-1975</option>
                                            <option value="1975-1976" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1975-1976') ? 'selected' : ''; ?>>1975-1976</option>
                                            <option value="1976-1977" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1976-1977') ? 'selected' : ''; ?>>1976-1977</option>
                                            <option value="1977-1978" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1977-1978') ? 'selected' : ''; ?>>1977-1978</option>
                                            <option value="1978-1979" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1978-1979') ? 'selected' : ''; ?>>1978-1979</option>
                                            <option value="1979-1980" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1979-1980') ? 'selected' : ''; ?>>1979-1980</option>
                                            <option value="1980-1981" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1980-1981') ? 'selected' : ''; ?>>1980-1981</option>
                                            <option value="1981-1982" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1981-1982') ? 'selected' : ''; ?>>1981-1982</option>
                                            <option value="1982-1983" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1982-1983') ? 'selected' : ''; ?>>1982-1983</option>
                                            <option value="1983-1984" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1983-1984') ? 'selected' : ''; ?>>1983-1984</option>
                                            <option value="1984-1985" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1984-1985') ? 'selected' : ''; ?>>1984-1985</option>
                                            <option value="1985-1986" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1985-1986') ? 'selected' : ''; ?>>1985-1986</option>
                                            <option value="1986-1987" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1986-1987') ? 'selected' : ''; ?>>1986-1987</option>
                                            <option value="1987-1988" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1987-1988') ? 'selected' : ''; ?>>1987-1988</option>
                                            <option value="1988-1989" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1988-1989') ? 'selected' : ''; ?>>1988-1989</option>
                                            <option value="1989-1990" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1989-1990') ? 'selected' : ''; ?>>1989-1990</option>
                                            <option value="1990-1991" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1990-1991') ? 'selected' : ''; ?>>1990-1991</option>
                                            <option value="1991-1992" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1991-1992') ? 'selected' : ''; ?>>1991-1992</option>
                                            <option value="1992-1993" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1992-1993') ? 'selected' : ''; ?>>1992-1993</option>
                                            <option value="1993-1994" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1993-1994') ? 'selected' : ''; ?>>1993-1994</option>
                                            <option value="1994-1995" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1994-1995') ? 'selected' : ''; ?>>1994-1995</option>
                                            <option value="1995-1996" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1995-1996') ? 'selected' : ''; ?>>1995-1996</option>
                                            <option value="1996-1997" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1996-1997') ? 'selected' : ''; ?>>1996-1997</option>
                                            <option value="1997-1998" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1997-1998') ? 'selected' : ''; ?>>1997-1998</option>
                                            <option value="1998-1999" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1998-1999') ? 'selected' : ''; ?>>1998-1999</option>
                                            <option value="1999-2000" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '1999-2000') ? 'selected' : ''; ?>>1999-2000</option>
                                            <option value="2000-2001" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2000-2001') ? 'selected' : ''; ?>>2000-2001</option>
                                            <option value="2001-2002" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2001-2002') ? 'selected' : ''; ?>>2001-2002</option>
                                            <option value="2002-2003" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2002-2003') ? 'selected' : ''; ?>>2002-2003</option>
                                            <option value="2003-2004" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2003-2004') ? 'selected' : ''; ?>>2003-2004</option>
                                            <option value="2004-2005" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2004-2005') ? 'selected' : ''; ?>>2004-2005</option>
                                            <option value="2005-2006" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2005-2006') ? 'selected' : ''; ?>>2005-2006</option>
                                            <option value="2006-2007" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2006-2007') ? 'selected' : ''; ?>>2006-2007</option>
                                            <option value="2007-2008" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2007-2008') ? 'selected' : ''; ?>>2007-2008</option>
                                            <option value="2008-2009" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2008-2009') ? 'selected' : ''; ?>>2008-2009</option>
                                            <option value="2009-2010" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2009-2010') ? 'selected' : ''; ?>>2009-2010</option>
                                            <option value="2010-2011" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2010-2011') ? 'selected' : ''; ?>>2010-2011</option>
                                            <option value="2011-2012" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2011-2012') ? 'selected' : ''; ?>>2011-2012</option>
                                            <option value="2012-2013" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2012-2013') ? 'selected' : ''; ?>>2012-2013</option>
                                            <option value="2013-2014" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2013-2014') ? 'selected' : ''; ?>>2013-2014</option>
                                            <option value="2014-2015" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2014-2015') ? 'selected' : ''; ?>>2014-2015</option>
                                            <option value="2015-2016" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2015-2016') ? 'selected' : ''; ?>>2015-2016</option>
                                            <option value="2016-2017" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2016-2017') ? 'selected' : ''; ?>>2016-2017</option>
                                            <option value="2017-2018" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2017-2018') ? 'selected' : ''; ?>>2017-2018</option>
                                            <option value="2018-2019" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2018-2019') ? 'selected' : ''; ?>>2018-2019</option>
                                            <option value="2019-2020" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2019-2020') ? 'selected' : ''; ?>>2019-2020</option>
                                            <option value="2020-2021" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2020-2021') ? 'selected' : ''; ?>>2020-2021</option>
                                            <option value="2021-2022" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2021-2022') ? 'selected' : ''; ?>>2021-2022</option>
                                            <option value="2022-2023" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2022-2023') ? 'selected' : ''; ?>>2022-2023</option>
                                            <option value="2023-2024" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2023-2024') ? 'selected' : ''; ?>>2023-2024</option>
                                            <option value="2024-2025" <?php echo (isset($form_data['school_year']) && $form_data['school_year'] === '2024-2025') ? 'selected' : ''; ?>>2024-2025</option>



                                        </select>
                                    </div>
                                    
                                    <div class="form-group full-width">
                                        <label class="form-label" for="purpose">Purpose of Request <span class="required">*</span></label>
                                        <textarea class="form-textarea" id="purpose" name="purpose" 
                                                  placeholder="Please specify the purpose (e.g., Transfer, Employment, Further Studies, etc.)"
                                                  required><?php echo isset($form_data['purpose']) ? sanitize($form_data['purpose']) : ''; ?></textarea>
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
                                <button type="submit" class="btn btn-primary" id="submitBtn">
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
    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SCHOOL_NAME; ?>. All rights reserved. | Form 137 Request System v<?php echo VERSION; ?></p>
        </div>
    </footer>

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
</body>
</html>