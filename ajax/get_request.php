<?php
/**
 * AJAX Handler - Get Request Details
 */

require_once '../config.php';
require_once '../functions.php';

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    http_response_code(403);
    echo '<p>Access denied. Please login.</p>';
    exit;
}

// Get request ID
$request_id = intval($_GET['id'] ?? 0);

if (!$request_id) {
    echo '<p>Invalid request ID.</p>';
    exit;
}

// Get request details
try {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM request WHERE id = ?");
    $stmt->execute([$request_id]);
    $request = $stmt->fetch();
    
    if (!$request) {
        echo '<p>Request not found.</p>';
        exit;
    }
    
    // Get audit log
    $stmt = $db->prepare("SELECT al.*, au.full_name as admin_name 
                         FROM audit_log al 
                         LEFT JOIN admin_users au ON al.admin_id = au.id 
                         WHERE al.request_id = ? 
                         ORDER BY al.created_at DESC");
    $stmt->execute([$request_id]);
    $audit_logs = $stmt->fetchAll();
    
} catch (Exception $e) {
    echo '<p>Error loading request details.</p>';
    exit;
}
?>
<div class="detail-row">
    <div class="detail-label">Request ID:</div>
    <div class="detail-value"><strong>#<?php echo str_pad($request['id'], 6, '0', STR_PAD_LEFT); ?></strong></div>
</div>

<div class="detail-row">
    <div class="detail-label">Request Date:</div>
    <div class="detail-value"><?php echo formatDate($request['created_at'], 'F d, Y h:i A'); ?></div>
</div>

<div class="detail-row">
    <div class="detail-label">Status:</div>
    <div class="detail-value">
        <span class="badge <?php echo getStatusBadgeClass($request['status']); ?>">
            <?php echo $request['status']; ?>
        </span>
    </div>
</div>

<div class="detail-row">
    <div class="detail-label">Requester Name:</div>
    <div class="detail-value"><?php echo sanitize($request['req_name']); ?></div>
</div>

<div class="detail-row">
    <div class="detail-label">Age:</div>
    <div class="detail-value"><?php echo $request['req_age']; ?> years old</div>
</div>

<div class="detail-row">
    <div class="detail-label">Contact Info:</div>
    <div class="detail-value">
        <div>📞 <?php echo sanitize($request['req_phone']); ?></div>
        <div>✉️ <?php echo sanitize($request['req_email']); ?></div>
    </div>
</div>

<div class="detail-row">
    <div class="detail-label">Address:</div>
    <div class="detail-value"><?php echo sanitize($request['req_address']); ?></div>
</div>

<div class="detail-row">
    <div class="detail-label">Relationship:</div>
    <div class="detail-value"><?php echo sanitize($request['relation']); ?></div>
</div>

<div class="detail-row">
    <div class="detail-label">Student Name:</div>
    <div class="detail-value">
        <?php echo sanitize($request['stud_first'] . ' ' . $request['stud_middle'] . ' ' . $request['stud_last']); ?>
    </div>
</div>

<div class="detail-row">
    <div class="detail-label">LRN:</div>
    <div class="detail-value"><strong><?php echo sanitize($request['lrn']); ?></strong></div>
</div>

<div class="detail-row">
    <div class="detail-label">Grade Level:</div>
    <div class="detail-value"><?php echo sanitize($request['last_grade']); ?></div>
</div>

<div class="detail-row">
    <div class="detail-label">School Year:</div>
    <div class="detail-value"><?php echo sanitize($request['school_year']); ?></div>
</div>

<div class="detail-row">
    <div class="detail-label">Purpose:</div>
    <div class="detail-value"><?php echo sanitize($request['purpose']); ?></div>
</div>

<?php if (!empty($audit_logs)): ?>
<div class="detail-row">
    <div class="detail-label">Activity Log:</div>
    <div class="detail-value">
        <div style="max-height: 200px; overflow-y: auto; background-color: #f8f9fa; padding: 10px; border-radius: 5px;">
            <?php foreach ($audit_logs as $log): ?>
                <div style="margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #e9ecef;">
                    <div style="font-size: 0.85rem; color: #6c757d;">
                        <?php echo formatDate($log['created_at'], 'M d, Y h:i A'); ?>
                        <?php if ($log['admin_name']): ?>
                            - by <?php echo sanitize($log['admin_name']); ?>
                        <?php endif; ?>
                    </div>
                    <div style="font-weight: 500;">
                        <?php 
                        if ($log['action'] === 'status_change') {
                            echo 'Status changed from ' . $log['old_status'] . ' to ' . $log['new_status'];
                        } else {
                            echo ucfirst(str_replace('_', ' ', $log['action']));
                        }
                        ?>
                    </div>
                    <?php if ($log['notes']): ?>
                        <div style="font-size: 0.85rem; color: #6c757d; font-style: italic;">
                            <?php echo sanitize($log['notes']); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.badge {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.badge-warning { background-color: #FFF3CD; color: #856404; }
.badge-info { background-color: #D1ECF1; color: #0C5460; }
.badge-primary { background-color: #CCE5FF; color: #004085; }
.badge-success { background-color: #D4EDDA; color: #155724; }
.badge-danger { background-color: #F8D7DA; color: #721C24; }

.detail-row {
    display: flex;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid #e9ecef;
}

.detail-label {
    font-weight: 600;
    color: #6B7A2D;
    width: 150px;
    flex-shrink: 0;
}

.detail-value {
    flex: 1;
}
</style>