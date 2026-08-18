<?php
/**
 * OMNHS Form 137 System - Admin Dashboard
 */

require_once 'config.php';
require_once 'functions.php';

// Require admin login
requireAdminLogin();

// Process actions
$action = '';
$request_id = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $request_id = intval($_POST['id'] ?? 0);
} else {
    $action = $_GET['action'] ?? '';
    $request_id = intval($_GET['id'] ?? 0);
}

if ($action && $request_id) {
    switch ($action) {
        case 'update_status':
            if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
                showError('Invalid session token. Please refresh the page and try again.');
                break;
            }
            $new_status = $_POST['status'] ?? '';
            if ($new_status && in_array($new_status, ['Pending', 'In Progress', 'Ready for Pickup', 'Completed', 'Cancelled'])) {
                if (updateRequestStatus($request_id, $new_status, $_SESSION['admin_id'])) {
                    showSuccess('Request status updated successfully.');
                } else {
                    showError('Failed to update request status.');
                }
            }
            break;
            
        case 'delete':
            // Soft delete (update status to Cancelled)
            if (updateRequestStatus($request_id, 'Cancelled', $_SESSION['admin_id'])) {
                showSuccess('Request has been cancelled.');
            } else {
                showError('Failed to cancel request.');
            }
            break;
    }
    
    redirect('admin.php');
}

// Get filter parameters
$filters = [];
$filters['status'] = $_GET['status'] ?? '';
$filters['search'] = $_GET['search'] ?? '';
$filters['date_from'] = $_GET['date_from'] ?? '';
$filters['date_to'] = $_GET['date_to'] ?? '';

// Get statistics
$stats = getRequestStatistics();

// Get requests
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;
$requests = getAllRequests($filters, $limit, $offset);

// Get total count for pagination
$total_requests = 0;
try {
    $db = getDB();
    $query = "SELECT COUNT(*) FROM request WHERE 1=1";
    $params = [];
    
    if ($filters['status']) {
        $query .= " AND status = ?";
        $params[] = $filters['status'];
    }
    
    if ($filters['search']) {
        $query .= " AND (req_name LIKE ? OR stud_first LIKE ? OR stud_last LIKE ? OR lrn LIKE ?)";
        $search_term = '%' . $filters['search'] . '%';
        $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
    }
    
    if ($filters['date_from']) {
        $query .= " AND DATE(created_at) >= ?";
        $params[] = $filters['date_from'];
    }
    
    if ($filters['date_to']) {
        $query .= " AND DATE(created_at) <= ?";
        $params[] = $filters['date_to'];
    }
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $total_requests = $stmt->fetchColumn();
    
} catch (Exception $e) {
    error_log("Count requests error: " . $e->getMessage());
}

$total_pages = ceil($total_requests / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SCHOOL_NAME; ?></title>
    <link rel="icon" href="assets/images/favicon.ico" type="image/x-icon">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #8B9A46;
            --secondary-color: #D4AF37;
            --dark-green: #6B7A2D;
            --light-green: #A8B86A;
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
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--dark-green) 100%);
            color: var(--white);
            padding: 15px 0;
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 1000;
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

        .logo {
            width: 40px;
            height: 40px;
            background-color: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: var(--primary-color);
            font-weight: bold;
        }

        .header-info h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .header-info p {
            font-size: 0.8rem;
            opacity: 0.9;
        }

        .user-section {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-info {
            text-align: right;
        }

        .user-info .name {
            font-weight: 500;
            font-size: 0.9rem;
        }

        .user-info .role {
            font-size: 0.8rem;
            opacity: 0.9;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border: none;
            border-radius: var(--border-radius);
            font-size: 0.85rem;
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
            padding: 30px 0;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background-color: var(--white);
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: var(--white);
        }

        .stat-icon.pending { background-color: var(--warning); }
        .stat-icon.in-progress { background-color: var(--info); }
        .stat-icon.ready { background-color: var(--primary-color); }
        .stat-icon.completed { background-color: var(--success); }
        .stat-icon.total { background-color: var(--dark-green); }

        .stat-info h3 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-green);
            margin-bottom: 5px;
        }

        .stat-info p {
            font-size: 0.9rem;
            color: var(--dark-gray);
        }

        /* Filters */
        .filters-card {
            background-color: var(--white);
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-label {
            font-weight: 500;
            color: var(--dark-gray);
            margin-bottom: 8px;
            font-size: 0.85rem;
        }

        .form-input,
        .form-select {
            padding: 10px 12px;
            border: 2px solid var(--medium-gray);
            border-radius: var(--border-radius);
            font-size: 0.85rem;
            font-family: 'Inter', sans-serif;
            transition: var(--transition);
        }

        .form-input:focus,
        .form-select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(139, 154, 70, 0.1);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--dark-green) 100%);
            color: var(--white);
            padding: 10px 20px;
            border: none;
            cursor: pointer;
        }

        .btn-secondary {
            background-color: var(--medium-gray);
            color: var(--dark-gray);
            padding: 10px 20px;
            border: none;
            cursor: pointer;
        }

        .btn-secondary:hover {
            background-color: var(--dark-gray);
            color: var(--white);
        }

        /* Table */
        .table-card {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .table-header {
            padding: 20px 25px;
            border-bottom: 1px solid var(--medium-gray);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }

        .table-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark-green);
        }

        .table-actions {
            display: flex;
            gap: 10px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th,
        .table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--medium-gray);
        }

        .table th {
            background-color: var(--light-gray);
            font-weight: 600;
            color: var(--dark-green);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table tbody tr:hover {
            background-color: #f8f9fa;
        }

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

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 0.75rem;
        }

        .btn-view { background-color: var(--info); color: var(--white); }
        .btn-edit { background-color: var(--warning); color: var(--white); }
        .btn-delete { background-color: var(--danger); color: var(--white); }

        /* Pagination */
        .pagination {
            padding: 20px 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-top: 1px solid var(--medium-gray);
        }

        .pagination-info {
            font-size: 0.85rem;
            color: var(--dark-gray);
        }

        .pagination-buttons {
            display: flex;
            gap: 5px;
        }

        .pagination-btn {
            padding: 8px 12px;
            border: 1px solid var(--medium-gray);
            background-color: var(--white);
            color: var(--dark-gray);
            text-decoration: none;
            border-radius: 4px;
            font-size: 0.85rem;
            transition: var(--transition);
        }

        .pagination-btn:hover {
            background-color: var(--primary-color);
            color: var(--white);
            border-color: var(--primary-color);
        }

        .pagination-btn.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background-color: var(--white);
            border-radius: var(--border-radius);
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 20px 25px;
            border-bottom: 1px solid var(--medium-gray);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .modal-header h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark-green);
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--dark-gray);
        }

        .modal-body {
            padding: 25px;
        }

        .detail-row {
            display: flex;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        .detail-label {
            font-weight: 600;
            color: var(--dark-green);
            width: 150px;
            flex-shrink: 0;
        }

        .detail-value {
            flex: 1;
        }

        .modal-footer {
            padding: 20px 25px;
            border-top: 1px solid var(--medium-gray);
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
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

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }

            .filters-grid {
                grid-template-columns: 1fr;
            }

            .table-header {
                flex-direction: column;
                align-items: stretch;
            }

            .table-actions {
                justify-content: center;
            }

            .pagination {
                flex-direction: column;
                gap: 15px;
            }

            .action-buttons {
                flex-direction: column;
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

        .stat-card {
            animation: fadeInUp 0.6s ease-out;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo-section">
                    <div class="logo">OM</div>
                    <div class="header-info">
                        <h1>Admin Dashboard</h1>
                        <p><?php echo SCHOOL_NAME; ?></p>
                    </div>
                </div>
                <div class="user-section">
                    <div class="user-info">
                        <div class="name"><?php echo sanitize($_SESSION['admin_fullname']); ?></div>
                        <div class="role"><?php echo sanitize($_SESSION['admin_role']); ?></div>
                    </div>
                    <a href="logout.php" class="btn btn-outline">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon total">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total'] ?? 0; ?></h3>
                        <p>Total Requests</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon pending">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['pending'] ?? 0; ?></h3>
                        <p>Pending</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon in-progress">
                        <i class="fas fa-spinner"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['in_progress'] ?? 0; ?></h3>
                        <p>In Progress</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon ready">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['ready_for_pickup'] ?? 0; ?></h3>
                        <p>Ready for Pickup</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon completed">
                        <i class="fas fa-check-double"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['completed'] ?? 0; ?></h3>
                        <p>Completed</p>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters-card">
                <form method="GET" action="">
                    <div class="filters-grid">
                        <div class="form-group">
                            <label class="form-label" for="status">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Status</option>
                                <option value="Pending" <?php echo $filters['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="In Progress" <?php echo $filters['status'] === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                <option value="Ready for Pickup" <?php echo $filters['status'] === 'Ready for Pickup' ? 'selected' : ''; ?>>Ready for Pickup</option>
                                <option value="Completed" <?php echo $filters['status'] === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="Cancelled" <?php echo $filters['status'] === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="search">Search</label>
                            <input type="text" class="form-input" id="search" name="search" 
                                   placeholder="Name, LRN..." 
                                   value="<?php echo sanitize($filters['search']); ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="date_from">Date From</label>
                            <input type="date" class="form-input" id="date_from" name="date_from" 
                                   value="<?php echo sanitize($filters['date_from']); ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="date_to">Date To</label>
                            <input type="date" class="form-input" id="date_to" name="date_to" 
                                   value="<?php echo sanitize($filters['date_to']); ?>">
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i>
                                Filter
                            </button>
                        </div>

                        <div class="form-group">
                            <a href="admin.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i>
                                Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Requests Table -->
            <div class="table-card">
                <div class="table-header">
                    <h2>Form 137 Requests</h2>
                    <div class="table-actions">
                        
                    </div>
                </div>

                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Request ID</th>
                                <th>Date</th>
                                <th>Requester</th>
                                <th>Student</th>
                                <th>LRN</th>
                                <th>Grade Level</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($requests)): ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 40px; color: var(--dark-gray);">
                                        <i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 10px; display: block;"></i>
                                        No requests found.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($requests as $request): ?>
                                    <tr>
                                        <td><strong>#<?php echo str_pad($request['id'], 6, '0', STR_PAD_LEFT); ?></strong></td>
                                        <td><?php echo formatDate($request['created_at'], 'M d, Y'); ?></td>
                                        <td>
                                            <div><?php echo sanitize($request['req_name']); ?></div>
                                            <small style="color: var(--dark-gray);"><?php echo sanitize($request['req_phone']); ?></small>
                                        </td>
                                        <td>
                                            <div><?php echo sanitize($request['stud_first'] . ' ' . $request['stud_last']); ?></div>
                                        </td>
                                        <td><?php echo sanitize($request['lrn']); ?></td>
                                        <td><?php echo sanitize($request['last_grade']); ?></td>
                                        <td>
                                            <span class="badge <?php echo getStatusBadgeClass($request['status']); ?>">
                                                <?php echo $request['status']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn btn-sm btn-view" onclick="viewRequest(<?php echo $request['id']; ?>)" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-edit" onclick="updateStatus(<?php echo $request['id']; ?>)" title="Update Status">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <?php if ($request['status'] !== 'Completed' && $request['status'] !== 'Cancelled'): ?>
                                                    <button class="btn btn-sm btn-delete" onclick="confirmDelete(<?php echo $request['id']; ?>)" title="Cancel Request">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <div class="pagination-info">
                            Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total_requests); ?> of <?php echo $total_requests; ?> requests
                        </div>
                        <div class="pagination-buttons">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query($filters); ?>" class="pagination-btn">
                                    <i class="fas fa-chevron-left"></i>
                                    Previous
                                </a>
                            <?php else: ?>
                                <span class="pagination-btn disabled">
                                    <i class="fas fa-chevron-left"></i>
                                    Previous
                                </span>
                            <?php endif; ?>

                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <?php if ($i === $page): ?>
                                    <span class="pagination-btn" style="background-color: var(--primary-color); color: var(--white);">
                                        <?php echo $i; ?>
                                    </span>
                                <?php else: ?>
                                    <a href="?page=<?php echo $i; ?>&<?php echo http_build_query($filters); ?>" class="pagination-btn">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <a href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query($filters); ?>" class="pagination-btn">
                                    Next
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php else: ?>
                                <span class="pagination-btn disabled">
                                    Next
                                    <i class="fas fa-chevron-right"></i>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Request Details Modal -->
    <div class="modal" id="requestModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Request Details</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body" id="modalBody">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal()">Close</button>
            </div>
        </div>
    </div>

    <!-- Status Update Modal -->
    <div class="modal" id="statusModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Update Status</h3>
                <button class="modal-close" onclick="closeStatusModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST" action="" id="statusForm">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="id" id="statusRequestId">
                    
                    <div class="form-group">
                        <label class="form-label" for="status">New Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="Pending">Pending</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Ready for Pickup">Ready for Pickup</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeStatusModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // View request details
        function viewRequest(id) {
            fetch('ajax/get_request.php?id=' + id)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('modalBody').innerHTML = html;
                    document.getElementById('requestModal').classList.add('show');
                })
                .catch(error => {
                    document.getElementById('modalBody').innerHTML = '<p>Error loading request details.</p>';
                    document.getElementById('requestModal').classList.add('show');
                });
        }

        // Update status
        function updateStatus(id) {
            document.getElementById('statusRequestId').value = id;
            document.getElementById('statusModal').classList.add('show');
        }

        // Confirm delete/cancel
        function confirmDelete(id) {
            if (confirm('Are you sure you want to cancel this request?')) {
                window.location.href = 'admin.php?action=delete&id=' + id;
            }
        }

        // Close modals
        function closeModal() {
            document.getElementById('requestModal').classList.remove('show');
        }

        function closeStatusModal() {
            document.getElementById('statusModal').classList.remove('show');
        }

        // Close modals on outside click
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.classList.remove('show');
            }
        });
    </script>
</body>
</html>