<?php
require_once 'config.php';
header('Content-Type: application/json');

try {
    $db = getDB();
    $action = $_POST['action'] ?? '';

    if ($action === 'feedback') {

        $full_name = sanitize($_POST['fullName'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $user_type = sanitize($_POST['userType'] ?? '');
        $category = sanitize($_POST['category'] ?? '');
        $message = sanitize($_POST['message'] ?? '');

        if (!$full_name || !$email || !$user_type || !$category || !$message) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            exit;
        }

        $stmt = $db->prepare(
            "INSERT INTO feedbacks (full_name, email, user_type, concern_category, message)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$full_name, $email, $user_type, $category, $message]);

        echo json_encode(['success' => true, 'message' => 'Feedback submitted']);
        exit;
    }

    if ($action === 'rating') {

        $rating = intval($_POST['rating'] ?? 0);
        $comment = sanitize($_POST['comment'] ?? '');

        if ($rating < 1 || $rating > 5) {
            echo json_encode(['success' => false, 'message' => 'Rating must be 1–5']);
            exit;
        }

        $stmt = $db->prepare("INSERT INTO ratings (rating, comment) VALUES (?, ?)");
        $stmt->execute([$rating, $comment]);

        $row = $db->query(
            "SELECT AVG(rating) avg_rating, COUNT(*) total FROM ratings"
        )->fetch();

        echo json_encode([
            'success' => true,
            'average' => round($row['avg_rating'], 1),
            'total' => $row['total']
        ]);
        exit;
    }

    if ($action === 'get_average') {
        $row = $db->query(
            "SELECT AVG(rating) avg_rating, COUNT(*) total FROM ratings"
        )->fetch();

        echo json_encode([
            'average' => round($row['avg_rating'], 1),
            'total' => $row['total']
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>