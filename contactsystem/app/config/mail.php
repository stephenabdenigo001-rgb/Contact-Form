<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../vendor/autoload.php';

class MailService {

    public static function send($data){
        $mail = new PHPMailer(true);

        try {
            // Server settings (Mailtrap)
            $mail->isSMTP();
            $mail->Host       = 'sandbox.smtp.mailtrap.io';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'd99dbe02072f66';
            $mail->Password   = '80652ab2d77ac7';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // Modern way to write 'tls'
            $mail->Port       = 2525;

            // Sender & Recipient Settings
            // 1. CHANGED: Put a valid-looking email here. Mailtrap will catch it regardless!
            $mail->setFrom('stephenabdenigo001@gmail.com', 'Contact Form System');
            
            // 2. FIXED: Replace this with your actual destination email address
            $mail->addAddress('stephenabde1505@gmail.com', 'Admin Team');

            // 3. ADDED: This lets you reply directly to the person who submitted the form
            if (!empty($data['email'])) {
                $mail->addReplyTo($data['email'], $data['name'] ?? '');
            }

            // Content
            $mail->isHTML(true);
            // Added null-coalescing (??) just in case a field is missing to prevent PHP notices
            $mail->Subject = "New Contact: " . ($data['subject'] ?? 'No Subject');
            
            // Cleaned up the body layout to strip out accidental indentation spaces in the email
            $mail->Body = "
                <h3>New Message Received</h3>
                <p><b>Name:</b> " . htmlspecialchars($data['name'] ?? 'N/A') . "</p>
                <p><b>Email:</b> " . htmlspecialchars($data['email'] ?? 'N/A') . "</p>
                <p><b>Phone:</b> " . htmlspecialchars($data['phone'] ?? 'N/A') . "</p>
                <p><b>Message:</b><br>" . nl2br(htmlspecialchars($data['message'] ?? '')) . "</p>
            ";

            return $mail->send(); // Returns true on success

        } catch (Exception $e) {
            // Pro-tip: If it's failing, you can log the error here during testing:
            // error_log("PHPMailer Error: " . $mail->ErrorInfo);
            return false;
        }
    }
}