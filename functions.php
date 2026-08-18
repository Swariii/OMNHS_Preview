<?php
/**
 * OMNHS Form 137 System Helper Functions
 * Contains utility functions for the application
 */

require_once 'config.php';

/**
 * Send notifications to admin and requester
 * @param int $request_id
 * @param array $form_data
 * @return bool
 */
function sendNotifications($request_id, $form_data) {
    return true;
    try {
        $db = getDB();
        
        // Get admin notification settings
        $stmt = $db->prepare("SELECT * FROM notification_settings WHERE admin_id = 1");
        $stmt->execute();
        $notification_settings = $stmt->fetch();
        
        if (!$notification_settings) {
            return false;
        }
        
        $request_id_padded = str_pad($request_id, 6, '0', STR_PAD_LEFT);
        
        // Send WhatsApp notification to admin
        if ($notification_settings['enable_whatsapp'] && $notification_settings['whatsapp_number']) {
            sendWhatsAppNotification($notification_settings['whatsapp_number'], $request_id_padded, $form_data);
        }
        
        // Send email notifications
        if ($notification_settings['enable_email'] && $notification_settings['email_address']) {
            sendEmailNotification($notification_settings['email_address'], $request_id_padded, $form_data, 'admin');
        }
        
        // Send confirmation email to requester
        if (!empty($form_data['req_email'])) {
            sendEmailNotification($form_data['req_email'], $request_id_padded, $form_data, 'requester');
        }
        
        return true;
        
    } catch (Exception $e) {
        error_log("Notification error: " . $e->getMessage());
        return false;
    }
}

/**
 * Send WhatsApp notification
 * @param string $phone_number
 * @param string $request_id
 * @param array $form_data
 */
function sendWhatsAppNotification($phone_number, $request_id, $form_data) {
    try {
        // Clean phone number
        $phone = preg_replace('/[^0-9]/', '', $phone_number);
        if (substr($phone, 0, 1) === '0') {
            $phone = '63' . substr($phone, 1);
        }
        
        // Prepare message
        $message = "🏫 *NEW FORM 137 REQUEST* 🏫\n\n";
        $message .= "*Request ID:* #$request_id\n";
        $message .= "*Requester:* " . sanitize($form_data['req_name']) . "\n";
        $message .= "*Student:* " . sanitize($form_data['stud_first']) . " " . sanitize($form_data['stud_last']) . "\n";
        $message .= "*LRN:* " . sanitize($form_data['lrn']) . "\n";
        $message .= "*Grade Level:* " . sanitize($form_data['last_grade']) . "\n";
        $message .= "*School Year:* " . sanitize($form_data['school_year']) . "\n";
        $message .= "*Purpose:* " . sanitize($form_data['purpose']) . "\n";
        $message .= "*Contact:* " . sanitize($form_data['req_phone']) . "\n";
        $message .= "*Email:* " . sanitize($form_data['req_email']) . "\n\n";
        $message .= "📋 Status: *Pending*\n";
        $message .= "🕐 Received: " . date('M d, Y h:i A') . "\n\n";
        $message .= "Please check the admin dashboard for details.";
        
        // WhatsApp URL (this will open WhatsApp with pre-filled message)
        $whatsapp_url = "https://wa.me/" . $phone . "?text=" . urlencode($message);
        
        // In a real implementation, you would use a WhatsApp API service
        // For now, we'll log the URL for testing
        error_log("WhatsApp notification URL: " . $whatsapp_url);
        
        // You can also use a service like:
        // - Twilio API for WhatsApp
        // - WhatsApp Business API
        // - CallME Bot API
        // - Or redirect to WhatsApp Web
        
    } catch (Exception $e) {
        error_log("WhatsApp notification error: " . $e->getMessage());
    }
}

/**
 * Send email notification
 * @param string $email
 * @param string $request_id
 * @param array $form_data
 * @param string $type (admin|requester)
 */
function sendEmailNotification($email, $request_id, $form_data, $type = 'admin') {
    try {
        $subject = '';
        $message = '';
        $headers = '';
        
        if ($type === 'admin') {
            $subject = "[OMNHS] New Form 137 Request - #$request_id";
            $message = "
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                        .header { background-color: #8B9A46; color: white; padding: 20px; text-align: center; }
                        .content { padding: 20px; }
                        .info-box { background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0; }
                        .label { font-weight: bold; color: #6B7A2D; }
                        .footer { background-color: #6B7A2D; color: white; padding: 15px; text-align: center; margin-top: 20px; }
                        table { width: 100%; border-collapse: collapse; }
                        td { padding: 8px 0; border-bottom: 1px solid #eee; }
                    </style>
                </head>
                <body>
                    <div class='header'>
                        <h2>🎓 NEW FORM 137 REQUEST</h2>
                        <p>Oriental Mindoro National High School</p>
                    </div>
                    <div class='content'>
                        <h3>Request Details</h3>
                        <div class='info-box'>
                            <table>
                                <tr><td class='label'>Request ID:</td><td>#$request_id</td></tr>
                                <tr><td class='label'>Requester:</td><td>" . sanitize($form_data['req_name']) . "</td></tr>
                                <tr><td class='label'>Age:</td><td>" . sanitize($form_data['req_age']) . "</td></tr>
                                <tr><td class='label'>Contact:</td><td>" . sanitize($form_data['req_phone']) . "</td></tr>
                                <tr><td class='label'>Email:</td><td>" . sanitize($form_data['req_email']) . "</td></tr>
                                <tr><td class='label'>Address:</td><td>" . sanitize($form_data['req_address']) . "</td></tr>
                                <tr><td class='label'>Relationship:</td><td>" . sanitize($form_data['relation']) . "</td></tr>
                            </table>
                        </div>
                        
                        <h3>Student Information</h3>
                        <div class='info-box'>
                            <table>
                                <tr><td class='label'>Student Name:</td><td>" . sanitize($form_data['stud_first']) . " " . sanitize($form_data['stud_middle']) . " " . sanitize($form_data['stud_last']) . "</td></tr>
                                <tr><td class='label'>LRN:</td><td>" . sanitize($form_data['lrn']) . "</td></tr>
                                <tr><td class='label'>Last Grade Level:</td><td>" . sanitize($form_data['last_grade']) . "</td></tr>
                                <tr><td class='label'>School Year:</td><td>" . sanitize($form_data['school_year']) . "</td></tr>
                                <tr><td class='label'>Purpose:</td><td>" . sanitize($form_data['purpose']) . "</td></tr>
                            </table>
                        </div>
                        
                        <p><strong>Status:</strong> Pending</p>
                        <p><strong>Received:</strong> " . date('F d, Y h:i A') . "</p>
                        
                        <p>Please log in to the admin dashboard to process this request.</p>
                    </div>
                    <div class='footer'>
                        <p>OMNHS Form 137 Request System</p>
                        <p>This is an automated notification. Please do not reply to this email.</p>
                    </div>
                </body>
                </html>
            ";
        } else {
            // Requester confirmation email
            $subject = "[OMNHS] Form 137 Request Confirmation - #$request_id";
            $message = "
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                        .header { background-color: #8B9A46; color: white; padding: 20px; text-align: center; }
                        .content { padding: 20px; }
                        .info-box { background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0; }
                        .label { font-weight: bold; color: #6B7A2D; }
                        .footer { background-color: #6B7A2D; color: white; padding: 15px; text-align: center; margin-top: 20px; }
                        .important { color: #D4AF37; font-weight: bold; }
                    </style>
                </head>
                <body>
                    <div class='header'>
                        <h2>✅ FORM 137 REQUEST RECEIVED</h2>
                        <p>Oriental Mindoro National High School</p>
                    </div>
                    <div class='content'>
                        <p>Dear " . sanitize($form_data['req_name']) . ",</p>
                        
                        <p>Thank you for submitting your Form 137 request. We have received your application and it is now being processed.</p>
                        
                        <div class='info-box'>
                            <h3 class='important'>Your Request Details</h3>
                            <table>
                                <tr><td class='label'>Request ID:</td><td class='important'>#$request_id</td></tr>
                                <tr><td class='label'>Student:</td><td>" . sanitize($form_data['stud_first']) . " " . sanitize($form_data['stud_last']) . "</td></tr>
                                <tr><td class='label'>LRN:</td><td>" . sanitize($form_data['lrn']) . "</td></tr>
                                <tr><td class='label'>Grade Level:</td><td>" . sanitize($form_data['last_grade']) . "</td></tr>
                                <tr><td class='label'>School Year:</td><td>" . sanitize($form_data['school_year']) . "</td></tr>
                                <tr><td class='label'>Purpose:</td><td>" . sanitize($form_data['purpose']) . "</td></tr>
                            </table>
                        </div>
                        
                        <div class='info-box'>
                            <h3>What happens next?</h3>
                            <ol>
                                <li>Your request will be reviewed by our registrar's office.</li>
                                <li>Processing typically takes 3-5 working days.</li>
                                <li>You will receive updates via email and SMS.</li>
                                <li>You will be notified when your Form 137 is ready for pickup.</li>
                            </ol>
                        </div>
                        
                        <p><strong>Important:</strong> Please keep your Request ID (#$request_id) for reference. You will need this when following up on your request or when picking up your document.</p>
                        
                        <p>If you have any questions, please contact the school's registrar's office.</p>
                        
                        <p>Thank you for choosing Oriental Mindoro National High School.</p>
                    </div>
                    <div class='footer'>
                        <p>OMNHS Form 137 Request System</p>
                        <p>This is an automated confirmation email. Please do not reply to this email.</p>
                    </div>
                </body>
                </html>
            ";
        }
        
        // Email headers
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: " . SCHOOL_NAME . " <" . EMAIL_FROM . ">" . "\r\n";
        
        // In production, use a proper email library like PHPMailer
        // For now, we'll use PHP's mail() function
        @mail($email, $subject, $message, $headers);
        
    } catch (Exception $e) {
        error_log("Email notification error: " . $e->getMessage());
    }
}

/**
 * Get request by ID
 * @param int $id
 * @return array|false
 */
function getRequestById($id) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM request WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (Exception $e) {
        error_log("Get request error: " . $e->getMessage());
        return false;
    }
}

/**
 * Update request status
 * @param int $id
 * @param string $status
 * @param int $admin_id
 * @return bool
 */
function updateRequestStatus($id, $status, $admin_id) {
    try {
        $db = getDB();
        
        // Get current status
        $current_request = getRequestById($id);
        if (!$current_request) {
            return false;
        }
        
        $old_status = $current_request['status'];
        
        // Update request status
        $stmt = $db->prepare("UPDATE request SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$status, $id]);
        
        // Log the action
        $stmt = $db->prepare("INSERT INTO audit_log (request_id, admin_id, action, old_status, new_status) VALUES (?, ?, 'status_change', ?, ?)");
        $stmt->execute([$id, $admin_id, $old_status, $status]);
        
        // Send status update notification
        sendStatusUpdateNotification($id, $status, $current_request);
        
        return true;
        
    } catch (Exception $e) {
        error_log("Update status error: " . $e->getMessage());
        return false;
    }
}

/**
 * Send status update notification
 * @param int $request_id
 * @param string $status
 * @param array $request_data
 */
function sendStatusUpdateNotification($request_id, $status, $request_data) {
    return;
    try {
        $request_id_padded = str_pad($request_id, 6, '0', STR_PAD_LEFT);
        
        // Status messages
        $status_messages = [
            'In Progress' => 'Your Form 137 request is now being processed.',
            'Ready for Pickup' => 'Your Form 137 is ready for pickup! Please bring a valid ID and your request reference number.',
            'Completed' => 'Your Form 137 request has been completed. Thank you for choosing OMNHS!',
            'Cancelled' => 'Your Form 137 request has been cancelled. Please contact the school for more information.'
        ];
        
        $message = $status_messages[$status] ?? 'Your Form 137 request status has been updated.';
        
        // Send email notification to requester
        if (!empty($request_data['req_email'])) {
            $subject = "[OMNHS] Form 137 Status Update - #$request_id_padded";
            $email_message = "
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                        .header { background-color: #8B9A46; color: white; padding: 20px; text-align: center; }
                        .content { padding: 20px; }
                        .status-box { background-color: #f8f9fa; padding: 20px; border-radius: 5px; margin: 20px 0; text-align: center; }
                        .status { font-size: 24px; font-weight: bold; color: #8B9A46; }
                        .footer { background-color: #6B7A2D; color: white; padding: 15px; text-align: center; margin-top: 20px; }
                    </style>
                </head>
                <body>
                    <div class='header'>
                        <h2>📋 FORM 137 STATUS UPDATE</h2>
                        <p>Oriental Mindoro National High School</p>
                    </div>
                    <div class='content'>
                        <p>Dear " . sanitize($request_data['req_name']) . ",</p>
                        
                        <div class='status-box'>
                            <h3>Current Status</h3>
                            <div class='status'>" . $status . "</div>
                            <p>" . $message . "</p>
                        </div>
                        
                        <p><strong>Request ID:</strong> #$request_id_padded</p>
                        <p><strong>Student:</strong> " . sanitize($request_data['stud_first']) . " " . sanitize($request_data['stud_last']) . "</p>
                        
                        <p>If you have any questions, please contact the school's registrar's office.</p>
                    </div>
                    <div class='footer'>
                        <p>OMNHS Form 137 Request System</p>
                        <p>This is an automated notification email.</p>
                    </div>
                </body>
                </html>
            ";
            
            $headers = "MIME-Version: 1.0" . "\r\n";
            $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
            $headers .= "From: " . SCHOOL_NAME . " <" . EMAIL_FROM . ">" . "\r\n";
            
            @mail($request_data['req_email'], $subject, $email_message, $headers);
        }
        
        // Send SMS notification (if implemented)
        // This would require an SMS API service
        
    } catch (Exception $e) {
        error_log("Status update notification error: " . $e->getMessage());
    }
}

/**
 * Get all requests with optional filtering
 * @param array $filters
 * @param int $limit
 * @param int $offset
 * @return array
 */
function getAllRequests($filters = [], $limit = 50, $offset = 0) {
    try {
        $db = getDB();
        
        $query = "SELECT * FROM request WHERE 1=1";
        $params = [];
        
        // Apply filters
        if (!empty($filters['status'])) {
            $query .= " AND status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['search'])) {
            $query .= " AND (req_name LIKE ? OR stud_first LIKE ? OR stud_last LIKE ? OR lrn LIKE ?)";
            $search_term = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
        }
        
        if (!empty($filters['date_from'])) {
            $query .= " AND DATE(created_at) >= ?";
            $params[] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $query .= " AND DATE(created_at) <= ?";
            $params[] = $filters['date_to'];
        }
        
        // Add ordering
        $query .= " ORDER BY created_at DESC";
        
        // Add pagination
        $query .= " LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
        
    } catch (Exception $e) {
        error_log("Get all requests error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get request statistics
 * @return array
 */
function getRequestStatistics() {
    try {
        $db = getDB();
        
        $stats = [];
        
        // Total requests
        $stmt = $db->query("SELECT COUNT(*) as total FROM request");
        $stats['total'] = $stmt->fetchColumn();
        
        // Status counts
        $statuses = ['Pending', 'In Progress', 'Ready for Pickup', 'Completed', 'Cancelled'];
        foreach ($statuses as $status) {
            $stmt = $db->prepare("SELECT COUNT(*) FROM request WHERE status = ?");
            $stmt->execute([$status]);
            $stats[strtolower(str_replace(' ', '_', $status))] = $stmt->fetchColumn();
        }
        
        // Today's requests
        $stmt = $db->query("SELECT COUNT(*) FROM request WHERE DATE(created_at) = CURDATE()");
        $stats['today'] = $stmt->fetchColumn();
        
        // This month's requests
        $stmt = $db->query("SELECT COUNT(*) FROM request WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
        $stats['this_month'] = $stmt->fetchColumn();
        
        return $stats;
        
    } catch (Exception $e) {
        error_log("Get statistics error: " . $e->getMessage());
        return [];
    }
}

/**
 * Authenticate admin user
 * @param string $username
 * @param string $password
 * @return array|false
 */
function authenticateAdmin($username, $password) {
    try {
        $db = getDB();
        
        $stmt = $db->prepare("SELECT * FROM admin_users WHERE username = ? AND is_active = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Update last login
            $stmt = $db->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            return $user;
        }
        
        return false;
        
    } catch (Exception $e) {
        error_log("Authentication error: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if admin is logged in
 * @return bool
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_username']);
}

/**
 * Require admin authentication
 */
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        redirect('login.php');
    }
}

/**
 * Log admin action
 * @param int $admin_id
 * @param string $action
 * @param string $details
 */
function logAdminAction($admin_id, $action, $details = '') {
    try {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO audit_log (request_id, admin_id, action, notes) VALUES (NULL, ?, ?, ?)");
        $stmt->execute([$admin_id, $action, $details]);
    } catch (Exception $e) {
        error_log("Log admin action error: " . $e->getMessage());
    }
}

/**
 * Generate random string
 * @param int $length
 * @return string
 */
function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Format date for display
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate($date, $format = 'M d, Y h:i A') {
    return date($format, strtotime($date));
}

/**
 * Get status badge class
 * @param string $status
 * @return string
 */
function getStatusBadgeClass($status) {
    $classes = [
        'Pending' => 'badge-warning',
        'In Progress' => 'badge-info',
        'Ready for Pickup' => 'badge-primary',
        'Completed' => 'badge-success',
        'Cancelled' => 'badge-danger'
    ];
    
    return $classes[$status] ?? 'badge-secondary';
}

/**
 * Export requests to CSV
 * @param array $requests
 * @param string $filename
 */
function exportToCSV($requests, $filename = 'form137_requests.csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    
    $output = fopen('php://output', 'w');
    
    // CSV headers
    $headers = [
        'Request ID',
        'Request Date',
        'Requester Name',
        'Requester Age',
        'Requester Email',
        'Requester Phone',
        'Relationship',
        'Student Name',
        'LRN',
        'Last Grade Level',
        'School Year',
        'Purpose',
        'Status',
        'Last Updated'
    ];
    
    fputcsv($output, $headers);
    
    // CSV data
    foreach ($requests as $request) {
        $row = [
            $request['id'],
            formatDate($request['created_at'], 'Y-m-d H:i:s'),
            $request['req_name'],
            $request['req_age'],
            $request['req_email'],
            $request['req_phone'],
            $request['relation'],
            $request['stud_first'] . ' ' . $request['stud_last'],
            $request['lrn'],
            $request['last_grade'],
            $request['school_year'],
            $request['purpose'],
            $request['status'],
            formatDate($request['updated_at'], 'Y-m-d H:i:s')
        ];
        
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}
?>