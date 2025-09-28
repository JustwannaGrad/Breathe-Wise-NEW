<?php
include 'config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$data = json_decode(file_get_contents('php://input'), true);
$email = $conn->real_escape_string($data['email']);
$otp = $conn->real_escape_string($data['otp']);

// Get user and verify OTP
$sql = "SELECT u.id, u.first_name, u.role, o.otp, o.expires_at
        FROM users u
        LEFT JOIN password_reset_otp o ON u.id = o.user_id
        WHERE u.email = '$email'";

$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();

    // Check if OTP exists and is valid
    if ($user['otp'] && $user['expires_at']) {
        $current_time = date('Y-m-d H:i:s');

        if ($current_time > $user['expires_at']) {
            echo json_encode([
                'success' => false,
                'message' => 'OTP has expired. Please request a new one.'
            ]);
        } elseif ($user['otp'] === $otp) {
            // Generate reset token
            $reset_token = bin2hex(random_bytes(32));
            $token_expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Store reset token
            $sql = "UPDATE password_reset_otp
                    SET reset_token = '$reset_token', token_expires = '$token_expires'
                    WHERE user_id = '{$user['id']}'";

            if ($conn->query($sql) === TRUE) {
                echo json_encode([
                    'success' => true,
                    'message' => 'OTP verified successfully',
                    'reset_token' => $reset_token,
                    'user_role' => $user['role']
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to generate reset token'
                ]);
            }
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid OTP. Please check and try again.'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'No OTP found. Please request a new one.'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'User not found'
    ]);
}

$conn->close();
?>
