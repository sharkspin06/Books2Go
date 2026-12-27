<?php



require_once resource_path('views/admin/includes/mailer.php');

$reply->header('Content-Type','application/json');

// Check if admin is logged in
if (!isset($identity['admin']) || $identity['admin'] !== true) {
    $reply->setStatusCode(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    return;
}

// Get POST data
$borrowing_id = $post['borrowing_id'] ?? null;
$borrower_email = $post['borrower_email'] ?? null;
$borrower_name = $post['borrower_name'] ?? null;

if (!$borrowing_id || !$borrower_email || !$borrower_name) {
    $reply->setStatusCode(400);
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    return;
}

try {
    // Get borrowing details including books and return date
    $query = "SELECT b.return_date,b.borrower_name,b.borrower_email, 
             GROUP_CONCAT(JSON_OBJECT(
                 'title', bk.title,
                 'quantity', bb.quantity
             )) as books_json,
             DATEDIFF(CURDATE(), b.return_date) as days_overdue
             FROM borrowings b
             JOIN borrowed_books bb ON b.id = bb.borrowing_id
             JOIN books bk ON bb.book_id = bk.id
             WHERE b.id = :borrowing_id
             AND bb.returned = 0
             GROUP BY b.id";

    $stmt = $pdo->prepare($query);
    $stmt->execute(['borrowing_id' => $borrowing_id]);
    $borrowing = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$borrowing) {
        throw new Exception('Borrowing not found or all books already returned');
    }

    // Parse books JSON
    $books = json_decode('[' . $borrowing['books_json'] . ']', true);

    // Send notification email
    sendOverdueNotificationEmail(
        $borrowing['borrower_email'],
        $borrowing['borrower_name'],
        $books,
        $borrowing['return_date'],
        $borrowing['days_overdue']
    );

    // Log the notification
    $log_query = "INSERT INTO notification_log (borrowing_id, notification_type, sent_date) 
                  VALUES (:borrowing_id, 'overdue', CURDATE())";
    $stmt = $pdo->prepare($log_query);
    $stmt->execute(['borrowing_id' => $borrowing_id]);

    ob_clean();
    echo json_encode(['success' => true]);
    return;

} catch (Exception $e) {
    error_log('Error sending overdue notification: ' . $e->getMessage());
    $reply->setStatusCode(500);
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Failed to send notification: ' . $e->getMessage()]);
    return;
}