<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;



function getEmailConfig(){
    $config=\Illuminate\Support\Facades\DB::table('mailer_settings')->where('is_active',1)->first();
    if(!$config) throw new \RuntimeException('Configure email in Settings first.');
    return (array)$config;
}

function sendBorrowingApprovalEmail($borrowerEmail, $borrowerName, $books, $pickupDate, $returnDate) {
    $mail = new PHPMailer(true);

    try {
        // Get email configuration
        $config = getEmailConfig();
        
        // Server settings
        $mail->SMTPDebug = SMTP::DEBUG_OFF;                      
        $mail->isSMTP();                                           // Send using SMTP
        $mail->Host       = $config['smtp_host'];                   // Set the SMTP server to send through
        $mail->SMTPAuth   = true;                                  // Enable SMTP authentication
        $mail->Username   = $config['smtp_username'];               // SMTP username
        $mail->Password   = $config['smtp_password'];               // SMTP password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;       // Enable TLS encryption
        $mail->Port       = $config['smtp_port'];                  // TCP port to connect to

        // Recipients
        $mail->setFrom($config['sender_email'], $config['sender_name']);
        $mail->addAddress($borrowerEmail, $borrowerName);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Book/s has been Picked-Up';

        // Format dates
        $pickupDate = date('F j, Y', strtotime($pickupDate));
        $returnDate = date('F j, Y', strtotime($returnDate));

        // Create book list HTML
        $bookList = '<ul style="margin: 1em 0; padding-left: 20px;">';
        foreach ($books as $book) {
            $quantity = isset($book['quantity']) ? " ({$book['quantity']} copies)" : '';
            $bookList .= '<li style="margin: 0.5em 0;">' . htmlspecialchars($book['title']) . $quantity . '</li>';
        }
        $bookList .= '</ul>';

        // Email body with improved styling
        $body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <h2 style='color: #2E7D32; margin-bottom: 20px;'>Book/s has been Picked-Up</h2>
            
            <p style='margin: 1em 0;'>Dear " . htmlspecialchars($borrowerName) . ",</p>
            
            <p style='margin: 1em 0;'>The book/s you have borrowed has been picked-up. Here are the details:</p>
            
            <div style='background-color: #f9f9f9; padding: 15px; border-radius: 5px; margin: 1em 0;'>
                <h3 style='color: #2E7D32; margin-top: 0;'>Books Approved:</h3>
                $bookList
                
                <h3 style='color: #2E7D32;'>Important Dates:</h3>
                <p style='margin: 0.5em 0;'><strong>Pickup Date:</strong> $pickupDate</p>
                <p style='margin: 0.5em 0;'><strong>Return Date:</strong> $returnDate</p>
            </div>
            
            <p style='margin: 1em 0;'>Please pick up your books at the library on the specified pickup date. Don't forget to bring your Employee ID for verification.</p>
            
            <div style='background-color: #fff3e0; padding: 15px; border-radius: 5px; margin: 1em 0;'>
                <h3 style='color: #e65100; margin-top: 0;'>Important Reminders:</h3>
                <ul style='margin: 0.5em 0; padding-left: 20px;'>
                    <li>Books must be returned on or before the return date</li>
                    <li>Keep the books in good condition</li>
                    <li>Late returns may affect future borrowing privileges</li>
                </ul>
            </div>
            
            <p style='margin: 1em 0;'>If you have any questions, please don't hesitate to contact us.</p>
            
            <p style='margin: 1em 0; color: #666;'>Best regards,<br>Library Management System</p>
            
            <div style='border-top: 2px solid #eee; margin-top: 20px; padding-top: 20px; font-size: 0.9em; color: #666;'>
                <p style='margin: 0.5em 0;'>This is an automated message, please do not reply to this email.</p>
            </div>
        </div>";

        $mail->Body = $body;
        $mail->AltBody = strip_tags(str_replace(['<br>', '</p>'], ["\n", "\n\n"], $body));

        $result = $mail->send();
        error_log("Email sent successfully to: " . $borrowerEmail);
        return true;
    } catch (Exception $e) {
        error_log("Email sending failed. Error: " . $mail->ErrorInfo);
        error_log("Failed sending to: " . $borrowerEmail);
        throw new Exception("Failed to send email: " . $mail->ErrorInfo);
    }
}

function sendPickupReadyEmail($borrowerEmail, $borrowerName, $books, $pickupDate) {
    $mail = new PHPMailer(true);

    try {
        // Get email configuration
        $config = getEmailConfig();
        
        // Server settings
        $mail->SMTPDebug = SMTP::DEBUG_OFF;
        $mail->isSMTP();
        $mail->Host       = $config['smtp_host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $config['smtp_username'];
        $mail->Password   = $config['smtp_password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $config['smtp_port'];

        // Recipients
        $mail->setFrom($config['sender_email'], $config['sender_name']);
        $mail->addAddress($borrowerEmail, $borrowerName);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Your Books Are Ready for Pickup';

        // Format date
        $pickupDate = date('F j, Y', strtotime($pickupDate));

        // Create book list HTML
        $bookList = '<ul style="margin: 1em 0; padding-left: 20px;">';
        foreach ($books as $book) {
            $quantity = isset($book['quantity']) ? " ({$book['quantity']} copies)" : '';
            $bookList .= '<li style="margin: 0.5em 0;">' . htmlspecialchars($book['title']) . $quantity . '</li>';
        }
        $bookList .= '</ul>';

        // Email body with improved styling
        $body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <h2 style='color: #2E7D32; margin-bottom: 20px;'>Your Books Are Ready for Pickup</h2>
            
            <p style='margin: 1em 0;'>Dear " . htmlspecialchars($borrowerName) . ",</p>
            
            <p style='margin: 1em 0;'>Great news! Your requested books are now ready for pickup. Here are the details:</p>
            
            <div style='background-color: #f9f9f9; padding: 15px; border-radius: 5px; margin: 1em 0;'>
                <h3 style='color: #2E7D32; margin-top: 0;'>Books Available for Pickup:</h3>
                $bookList
                
                <h3 style='color: #2E7D32;'>Pickup Information:</h3>
                <p style='margin: 0.5em 0;'><strong>Pickup Date:</strong> $pickupDate</p>
                <p style='margin: 0.5em 0;'><strong>Location:</strong> Library Counter</p>
            </div>
            
            <div style='background-color: #fff3e0; padding: 15px; border-radius: 5px; margin: 1em 0;'>
                <h3 style='color: #e65100; margin-top: 0;'>Important Reminders:</h3>
                <ul style='margin: 0.5em 0; padding-left: 20px;'>
                    <li>Please bring your Employee ID for verification</li>
                    <li>Books must be picked up within library operating hours</li>
                    <li>If you cannot pick up on the specified date, please contact us</li>
                </ul>
            </div>
            
            <p style='margin: 1em 0;'>If you have any questions, please don't hesitate to contact us.</p>
            
            <p style='margin: 1em 0; color: #666;'>Best regards,<br>Library Management System</p>
            
            <div style='border-top: 2px solid #eee; margin-top: 20px; padding-top: 20px; font-size: 0.9em; color: #666;'>
                <p style='margin: 0.5em 0;'>This is an automated message, please do not reply to this email.</p>
            </div>
        </div>";

        $mail->Body = $body;
        $mail->AltBody = strip_tags(str_replace(['<br>', '</p>'], ["\n", "\n\n"], $body));

        $result = $mail->send();
        error_log("Pickup ready email sent successfully to: " . $borrowerEmail);
        return true;
    } catch (Exception $e) {
        error_log("Email sending failed. Error: " . $mail->ErrorInfo);
        error_log("Failed sending to: " . $borrowerEmail);
        throw new Exception("Failed to send email: " . $mail->ErrorInfo);
    }
}

function sendRejectionNotificationEmail($borrowerEmail, $borrowerName, $books, $rejectionReason = '') {
    $mail = new PHPMailer(true);

    try {
        // Get email configuration
        $config = getEmailConfig();
        
        // Server settings
        $mail->SMTPDebug = SMTP::DEBUG_OFF;
        $mail->isSMTP();
        $mail->Host       = $config['smtp_host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $config['smtp_username'];
        $mail->Password   = $config['smtp_password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $config['smtp_port'];

        // Recipients
        $mail->setFrom($config['sender_email'], $config['sender_name']);
        $mail->addAddress($borrowerEmail, $borrowerName);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Book Borrowing Request - Not Approved';

        // Create book list HTML
        $bookList = '<ul style="margin: 1em 0; padding-left: 20px;">';
        foreach ($books as $book) {
            $quantity = isset($book['quantity']) ? " ({$book['quantity']} copies)" : '';
            $bookList .= '<li style="margin: 0.5em 0;">' . htmlspecialchars($book['title']) . $quantity . '</li>';
        }
        $bookList .= '</ul>';

        // Email body with improved styling
        $body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <h2 style='color: #d32f2f; margin-bottom: 20px;'>Book Borrowing Request Not Approved</h2>
            
            <p style='margin: 1em 0;'>Dear " . htmlspecialchars($borrowerName) . ",</p>
            
            <p style='margin: 1em 0;'>We regret to inform you that your request to borrow the following book(s) has not been approved:</p>
            
            <div style='background-color: #fef2f2; padding: 15px; border-radius: 5px; margin: 1em 0; border: 1px solid #d32f2f;'>
                <h3 style='color: #d32f2f; margin-top: 0;'>Requested Books:</h3>
                $bookList
            </div>";
            
        if (!empty($rejectionReason)) {
            $body .= "
            <div style='background-color: #fff3e0; padding: 15px; border-radius: 5px; margin: 1em 0;'>
                <h3 style='color: #e65100; margin-top: 0;'>Reason for Non-Approval:</h3>
                <p style='margin: 0.5em 0;'>" . htmlspecialchars($rejectionReason) . "</p>
            </div>";
        }

        $body .= "
            <p style='margin: 1em 0;'>You may submit a new borrowing request for these or other books at any time.</p>
            
            <p style='margin: 1em 0;'>If you have any questions or need clarification, please don't hesitate to contact the library staff.</p>
            
            <p style='margin: 1em 0; color: #666;'>Best regards,<br>Library Management System</p>
            
            <div style='border-top: 2px solid #eee; margin-top: 20px; padding-top: 20px; font-size: 0.9em; color: #666;'>
                <p style='margin: 0.5em 0;'>This is an automated message, please do not reply to this email.</p>
            </div>
        </div>";

        $mail->Body = $body;
        $mail->AltBody = strip_tags(str_replace(['<br>', '</p>'], ["\n", "\n\n"], $body));

        $result = $mail->send();
        error_log("Rejection notification email sent successfully to: " . $borrowerEmail);
        return true;
    } catch (Exception $e) {
        error_log("Email sending failed. Error: " . $mail->ErrorInfo);
        error_log("Failed sending to: " . $borrowerEmail);
        throw new Exception("Failed to send email: " . $mail->ErrorInfo);
    }
}

function sendOverdueNotificationEmail($borrowerEmail, $borrowerName, $books, $returnDate, $daysOverdue) {
    $mail = new PHPMailer(true);

    try {
        // Get email configuration
        $config = getEmailConfig();
        
        // Server settings
        $mail->SMTPDebug = SMTP::DEBUG_OFF;
        $mail->isSMTP();
        $mail->Host       = $config['smtp_host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $config['smtp_username'];
        $mail->Password   = $config['smtp_password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $config['smtp_port'];

        // Recipients
        $mail->setFrom($config['sender_email'], $config['sender_name']);
        $mail->addAddress($borrowerEmail, $borrowerName);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'URGENT: Overdue Library Books Notice';

        // Format date
        $returnDate = date('F j, Y', strtotime($returnDate));

        // Create book list HTML
        $bookList = '<ul style="margin: 1em 0; padding-left: 20px;">';
        foreach ($books as $book) {
            $quantity = isset($book['quantity']) ? " ({$book['quantity']} copies)" : '';
            $bookList .= '<li style="margin: 0.5em 0;">' . htmlspecialchars($book['title']) . $quantity . '</li>';
        }
        $bookList .= '</ul>';

        // Email body with improved styling
        $body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <h2 style='color: #d32f2f; margin-bottom: 20px;'>Overdue Library Books Notice</h2>
            
            <p style='margin: 1em 0;'>Dear " . htmlspecialchars($borrowerName) . ",</p>
            
            <p style='margin: 1em 0;'>Our records indicate that you have books that are currently <strong style='color: #d32f2f;'>" . $daysOverdue . " days overdue</strong>. Please return these items as soon as possible:</p>
            
            <div style='background-color: #fef2f2; padding: 15px; border-radius: 5px; margin: 1em 0; border: 1px solid #d32f2f;'>
                <h3 style='color: #d32f2f; margin-top: 0;'>Overdue Books:</h3>
                $bookList
                
                <h3 style='color: #d32f2f;'>Return Information:</h3>
                <p style='margin: 0.5em 0;'><strong>Original Return Date:</strong> $returnDate</p>
                <p style='margin: 0.5em 0;'><strong>Days Overdue:</strong> $daysOverdue days</p>
            </div>
            
            <div style='background-color: #fff3e0; padding: 15px; border-radius: 5px; margin: 1em 0;'>
                <h3 style='color: #e65100; margin-top: 0;'>Important Notice:</h3>
                <ul style='margin: 0.5em 0; padding-left: 20px;'>
                    <li>Please return these items to the library immediately</li>
                    <li>Continued delay may result in borrowing privileges being suspended</li>
                    <li>If you have already returned these items, please contact the library</li>
                </ul>
            </div>
            
            <p style='margin: 1em 0;'>If you have any questions or need to discuss this matter, please contact the library immediately.</p>
            
            <p style='margin: 1em 0; color: #666;'>Best regards,<br>Library Management System</p>
            
            <div style='border-top: 2px solid #eee; margin-top: 20px; padding-top: 20px; font-size: 0.9em; color: #666;'>
                <p style='margin: 0.5em 0;'>This is an automated message, please do not reply to this email.</p>
            </div>
        </div>";

        $mail->Body = $body;
        $mail->AltBody = strip_tags(str_replace(['<br>', '</p>'], ["\n", "\n\n"], $body));

        $result = $mail->send();
        error_log("Overdue notification email sent successfully to: " . $borrowerEmail);
        return true;
    } catch (Exception $e) {
        error_log("Email sending failed. Error: " . $mail->ErrorInfo);
        error_log("Failed sending to: " . $borrowerEmail);
        throw new Exception("Failed to send email: " . $mail->ErrorInfo);
    }
}
?>
