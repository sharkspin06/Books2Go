<?php



// Check if admin is logged in
if (!isset($identity['admin']) || $identity['admin'] !== true) {
    $reply->header('Content-Type','application/json');
    $reply->setStatusCode(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    return;
}

// Handle GET request to fetch current settings
if (request()->method() === 'GET' && isset($get['type']) && $get['type'] === 'mailer') {
    $reply->header('Content-Type','application/json');
    try {
        $stmt = $pdo->query("SELECT app_name, smtp_host, smtp_port, smtp_username, sender_name, sender_email FROM mailer_settings WHERE is_active = 1 LIMIT 1");
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($settings) {
            echo json_encode(['success' => true, 'settings' => $settings]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No mailer settings found']);
        }
    } catch (PDOException $e) {
        error_log('Error fetching mailer settings: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    return;
}

// Handle POST request to update settings
if (request()->method() === 'POST' && isset($post['type']) && $post['type'] === 'mailer') {
    $reply->header('Content-Type','application/json');
    try {
        // Start transaction
        
        // Validate required fields
        $required_fields = ['app_name', 'smtp_username', 'smtp_password', 'sender_name', 'sender_email'];
        foreach ($required_fields as $field) {
            if (!isset($post[$field]) || empty($post[$field])) {
                echo json_encode(['success' => false, 'message' => 'Required fields cannot be empty']);
                return;
            }
        }

        // Validate email format
        if (!filter_var($post['sender_email'], FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Invalid sender email format']);
            return;
        }

        // Set default values for optional fields
        $smtp_host = isset($post['smtp_host']) && !empty($post['smtp_host']) ? $post['smtp_host'] : 'smtp.gmail.com';
        $smtp_port = isset($post['smtp_port']) && !empty($post['smtp_port']) ? (int)$post['smtp_port'] : 587;

        // Test SMTP connection before updating

        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        try {
            // Disable debug output for JSON response
            $mail->SMTPDebug = 0;
            $mail->isSMTP();
            $mail->Host = $smtp_host;
            $mail->Port = $smtp_port;
            $mail->SMTPAuth = true;
            $mail->Username = $post['smtp_username'];
            $mail->Password = $post['smtp_password'];
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            
            // Set timeout
            $mail->Timeout = 10;
            
            // Test connection
            $result = $mail->smtpConnect();
            
            if (!$result) {
                
                throw new Exception('Failed to connect to SMTP server. Please check your credentials and server settings.');
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'SMTP connection failed: ' . $e->getMessage()]);
            return;
        }

        $pdo->beginTransaction();
        $checkStmt = $pdo->query("SELECT COUNT(*) FROM mailer_settings WHERE is_active = 1");
        $activeExists = $checkStmt->fetchColumn() > 0;

        if ($activeExists) {
            // Update existing settings
            $stmt = $pdo->prepare("UPDATE mailer_settings SET app_name = ?, smtp_host = ?, smtp_port = ?, smtp_username = ?, smtp_password = ?, sender_name = ?, sender_email = ? WHERE is_active = 1");
        } else {
            // Insert new settings
            $stmt = $pdo->prepare("INSERT INTO mailer_settings (app_name, smtp_host, smtp_port, smtp_username, smtp_password, sender_name, sender_email, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
        }

        $result = $stmt->execute([
            $post['app_name'],
            $post['smtp_host'],
            (int)$post['smtp_port'],
            $post['smtp_username'],
            $post['smtp_password'],
            $post['sender_name'],
            $post['sender_email']
        ]);

        if ($result) {
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Mailer successfully changed']);
        } else {
            if($pdo->inTransaction()) $pdo->rollBack();
            error_log('Failed to update mailer settings: ' . json_encode($stmt->errorInfo()));
            echo json_encode(['success' => false, 'message' => 'Failed to update mailer settings. Please check the error logs.']);
        }
    } catch (PDOException $e) {
        if($pdo->inTransaction()) $pdo->rollBack();
        error_log('Error updating mailer settings: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    } catch (Exception $e) {
        if($pdo->inTransaction()) $pdo->rollBack();
        error_log('SMTP connection error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'SMTP connection error: ' . $e->getMessage()]);
    }
    return;
}