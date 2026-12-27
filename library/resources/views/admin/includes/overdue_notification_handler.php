<?php
require_once resource_path('views/admin/includes/mailer.php');

function send_overdue_notifications($pdo) {
    $separator=\App\AdminDatabase::separator();
    try {
        // Get overdue books with borrower details and calculate days overdue
        $overdue_query = "
            SELECT 
                b.id,
                b.borrower_name,
                b.borrower_email,
                b.return_date,
                DATEDIFF(CURDATE(), b.return_date) as days_overdue,
                GROUP_CONCAT(bk.title {$separator} ', ') as book_titles,
                GROUP_CONCAT(JSON_OBJECT(
                    'title', bk.title,
                    'quantity', bb.quantity
                )) as books_json
            FROM borrowings b
            JOIN borrowed_books bb ON b.id = bb.borrowing_id
            JOIN books bk ON bb.book_id = bk.id
            WHERE b.return_date < CURDATE()
            AND b.status = 'approved' AND bb.returned = 0
            AND NOT EXISTS (
                SELECT 1 FROM notification_log nl 
                WHERE nl.borrowing_id = b.id 
                AND nl.notification_type = 'overdue'
                AND nl.sent_date = CURDATE()
            )
            GROUP BY b.id
            ORDER BY b.return_date ASC
        ";

        $stmt = $pdo->query($overdue_query);
        $overdue_borrowings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        

        $sent = 0;
        foreach ($overdue_borrowings as $borrowing) {
            try {
                // Parse books JSON string into array
                $books = json_decode('['.$borrowing['books_json'].']',true);

                // Send overdue notification email
                sendOverdueNotificationEmail(
                    $borrowing['borrower_email'],
                    $borrowing['borrower_name'],
                    $books,
                    $borrowing['return_date'],
                    $borrowing['days_overdue']
                );

                // Log the notification
                $log_stmt = $pdo->prepare("
                    INSERT INTO notification_log 
                    (borrowing_id, notification_type, sent_date) 
                    VALUES (?, 'overdue', CURDATE())
                ");
                $log_stmt->execute([$borrowing['id']]);

                $sent++;

            } catch (Exception $e) {
                error_log("Failed to send overdue notification for borrowing ID {$borrowing['id']}: " . $e->getMessage());
                continue; // Continue with next borrowing even if one fails
            }
        }

        return $sent;
    } catch (PDOException $e) {
        error_log('Error in send_overdue_notifications: ' . $e->getMessage());
        throw $e;
    }
}