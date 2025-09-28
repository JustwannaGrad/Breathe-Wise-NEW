<?php
include 'config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$data = json_decode(file_get_contents('php://input'), true);
$email = $conn->real_escape_string($data['email']);

// Check if user exists
$sql = "SELECT id, first_name, role FROM users WHERE email = '$email'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();

    // Generate 6-digit OTP
    $otp = str_pad(mt_rand(100000, 999999), 6, '0', STR_PAD_LEFT);

    // Store OTP in database with expiration (15 minutes)
    $expires_at = date('Y-m-d H:i:s', strtotime('+15 minutes'));
    $sql = "INSERT INTO password_reset_otp (user_id, otp, expires_at)
            VALUES ('{$user['id']}', '$otp', '$expires_at')
            ON DUPLICATE KEY UPDATE otp = '$otp', expires_at = '$expires_at'";

    if ($conn->query($sql) === TRUE) {
        // Send email with OTP
        $subject = "BreatheWise - Password Reset OTP";
        $message = "
        <html>
        <head>
            <title>Password Reset</title>
        </head>
        <body>
            <h2>BreatheWise Password Reset</h2>
            <p>Hello {$user['first_name']},</p>
            <p>You have requested to reset your password for your BreatheWise account.</p>
            <p><strong>Your OTP is: {$otp}</strong></p>
            <p>This OTP will expire in 15 minutes.</p>
            <p>If you didn't request this password reset, please ignore this email.</p>
            <br>
            <p>Best regards,<br>BreatheWise Team</p>
        </body>
        </html>
        ";

        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: BreatheWise <noreply@breathewise.com>" . "\r\n";

        // In production, use a proper email service like SendGrid, Mailgun, etc.
        // For demo purposes, we'll use PHP mail() - configure your server accordingly
        if (mail($email, $subject, $message, $headers)) {
            echo json_encode([
                'success' => true,
                'message' => 'OTP sent to your email address',
                'user_role' => $user['role']
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to send email. Please try again later.'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to generate OTP. Please try again.'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Email address not found in our records'
    ]);
}

$conn->close();
?>
