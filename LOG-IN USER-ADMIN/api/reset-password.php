<?php
include 'config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$data = json_decode(file_get_contents('php://input'), true);
$reset_token = $conn->real_escape_string($data['reset_token']);
$new_password = $conn->real_escape_string($data['new_password']);

// Verify reset token
$sql = "SELECT user_id, token_expires FROM password_reset_otp WHERE reset_token = '$reset_token'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $token_data = $result->fetch_assoc();
    $current_time = date('Y-m-d H:i:s');

    if ($current_time > $token_data['token_expires']) {
        echo json_encode([
            'success' => false,
            'message' => 'Reset token has expired. Please request a new password reset.'
        ]);
    } else {
        // Hash the new password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        // Update user's password
        $sql = "UPDATE users SET password = '$hashed_password' WHERE id = '{$token_data['user_id']}'";

        if ($conn->query($sql) === TRUE) {
            // Clear the reset token
            $sql = "UPDATE password_reset_otp SET reset_token = NULL, token_expires = NULL WHERE user_id = '{$token_data['user_id']}'";
            $conn->query($sql);

            echo json_encode([
                'success' => true,
                'message' => 'Password reset successfully. You can now login with your new password.'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to update password. Please try again.'
            ]);
        }
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid or expired reset token'
    ]);
}

$conn->close();
?>
