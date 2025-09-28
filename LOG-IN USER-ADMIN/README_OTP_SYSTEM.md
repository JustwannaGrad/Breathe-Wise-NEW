# BreatheWise OTP Password Reset System

This document describes the complete OTP (One-Time Password) system implementation for password recovery in the BreatheWise application.

## Overview

The system provides secure password reset functionality for both regular users and administrators through:

1. **Email-based OTP verification**
2. **Secure token-based password reset**
3. **Database storage for OTP codes with expiration**
4. **Professional email templates**
5. **User-friendly web interface**

## Files Structure

```
├── api/
│   ├── forgot-password.php    # Send OTP to user's email
│   ├── verify-otp.php         # Verify OTP code
│   └── reset-password.php     # Reset password with token
├── database_setup.sql         # Database table creation
├── verify-otp.html           # OTP verification page
├── reset-password.html       # New password page
├── adminforgotpass.html     # Admin forgot password (updated)
└── README_OTP_SYSTEM.md     # This documentation
```

## Database Setup

### 1. Create the OTP Table

Run the SQL commands in `database_setup.sql` to create the password reset table:

```sql
-- Password Reset OTP Table
CREATE TABLE IF NOT EXISTS password_reset_otp (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    otp VARCHAR(6) NOT NULL,
    expires_at DATETIME NOT NULL,
    reset_token VARCHAR(64) NULL,
    token_expires DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_otp (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Add index for faster lookups
CREATE INDEX idx_otp_expires ON password_reset_otp(expires_at);
CREATE INDEX idx_reset_token ON password_reset_otp(reset_token);
```

### 2. Clean Up Expired OTPs

Set up a cron job to clean up expired OTPs periodically:

```bash
# Add to crontab (runs every hour)
0 * * * * mysql -u root -p'your_password' breathewise_db -e "DELETE FROM password_reset_otp WHERE expires_at < NOW() OR token_expires < NOW();"
```

## Email Configuration

### Production Setup (Recommended)

For production, use a professional email service:

1. **SendGrid** (Recommended)
   - Sign up at https://sendgrid.com
   - Get your API key
   - Replace the mail() function in `api/forgot-password.php`

2. **Mailgun**
   - Sign up at https://mailgun.com
   - Configure SMTP settings

3. **Amazon SES**
   - Configure in AWS console
   - Use SMTP credentials

### Development Setup

For development/testing, configure your local server:

1. **Windows (XAMPP/WAMP):**
   - Edit `php.ini`:
     ```
     SMTP = smtp.gmail.com
     smtp_port = 587
     sendmail_from = your-email@gmail.com
     ```

2. **Linux:**
   - Install and configure Postfix or Sendmail
   - Configure `/etc/php.ini` or use a local SMTP server

### Demo Mode

The system includes demo functionality that works without email:
- Use `admin@breathewise.com` for admin testing
- Use any registered user email for user testing
- Check browser console for OTP codes in demo mode

## API Endpoints

### 1. Send OTP (`POST /api/forgot-password.php`)

**Request:**
```json
{
  "email": "user@example.com"
}
```

**Response (Success):**
```json
{
  "success": true,
  "message": "OTP sent to your email address",
  "user_role": "admin"
}
```

**Response (Error):**
```json
{
  "success": false,
  "message": "Email address not found in our records"
}
```

### 2. Verify OTP (`POST /api/verify-otp.php`)

**Request:**
```json
{
  "email": "user@example.com",
  "otp": "123456"
}
```

**Response (Success):**
```json
{
  "success": true,
  "message": "OTP verified successfully",
  "reset_token": "generated_token_here",
  "user_role": "admin"
}
```

**Response (Error):**
```json
{
  "success": false,
  "message": "Invalid OTP. Please check and try again."
}
```

### 3. Reset Password (`POST /api/reset-password.php`)

**Request:**
```json
{
  "reset_token": "token_from_verification",
  "new_password": "new_secure_password"
}
```

**Response (Success):**
```json
{
  "success": true,
  "message": "Password reset successfully. You can now login with your new password."
}
```

**Response (Error):**
```json
{
  "success": false,
  "message": "Invalid or expired reset token"
}
```

## User Flow

### For Regular Users:

1. **Login Page** (`login.html`) → "Forgot Password?" → **Forgot Password Page**
2. **Forgot Password Page** → Enter Email → **OTP Verification Page** (`verify-otp.html`)
3. **OTP Verification Page** → Enter 6-digit code → **Reset Password Page** (`reset-password.html`)
4. **Reset Password Page** → Enter new password → **Login Page** (redirect)

### For Administrators:

1. **Admin Login Page** (`admin-login.html`) → "Forgot Password?" → **Admin Forgot Password Page** (`adminforgotpass.html`)
2. **Admin Forgot Password Page** → Enter Email → **OTP Verification Page** (`verify-otp.html?role=admin`)
3. **OTP Verification Page** → Enter 6-digit code → **Reset Password Page** (`reset-password.html?role=admin`)
4. **Reset Password Page** → Enter new password → **Admin Login Page** (redirect)

## Security Features

### 1. OTP Security
- **6-digit numeric codes** for easy entry
- **15-minute expiration** for unused codes
- **Single-use tokens** - each OTP can only be used once
- **Database encryption** - sensitive data is protected

### 2. Password Security
- **Strong password requirements**:
  - Minimum 8 characters
  - At least one uppercase letter
  - At least one lowercase letter
  - At least one number
- **Password confirmation** to prevent typos
- **Real-time validation** with visual feedback

### 3. Token Security
- **Secure random tokens** (64-character hex strings)
- **1-hour expiration** for reset tokens
- **Single-use tokens** - invalidated after password reset
- **URL parameter protection** - tokens not stored in browser history

## Testing the System

### Demo Credentials

**Admin Testing:**
- Email: `admin@breathewise.com`
- Temporary Password: `admin123`
- Role: Administrator

**Regular User Testing:**
- Use any email from your `users` table
- Register new users via `register.html`

### Test Flow

1. **Start Password Reset:**
   - Go to `admin-login.html` or `login.html`
   - Click "Forgot Password?"
   - Enter email address
   - Click "Send Reset Link"

2. **Check Email/Console:**
   - In demo mode: Check browser console for OTP
   - In production: Check email inbox
   - OTP codes: `123456`, `654321`, `111111`

3. **Verify OTP:**
   - Enter the 6-digit code
   - Click "Verify Code"
   - Should redirect to password reset page

4. **Reset Password:**
   - Enter new password meeting requirements
   - Confirm password
   - Click "Reset Password"
   - Should redirect to login page

## Troubleshooting

### Common Issues

1. **Email Not Sending:**
   - Check PHP mail configuration
   - Verify SMTP settings
   - Use demo mode for testing

2. **Database Connection Errors:**
   - Verify `api/config.php` settings
   - Ensure database exists and is accessible
   - Check user permissions

3. **OTP Not Found:**
   - Check if user exists in database
   - Verify email address matches exactly
   - Check for expired OTPs

4. **Token Expired:**
   - OTP codes expire after 15 minutes
   - Reset tokens expire after 1 hour
   - Request new password reset if expired

### Debug Mode

Enable debug logging by adding to API files:

```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## Production Deployment

### Security Checklist

- [ ] Configure proper email service (SendGrid/Mailgun/SES)
- [ ] Set up SSL certificate (HTTPS required)
- [ ] Configure proper SMTP settings
- [ ] Set up automated cleanup of expired OTPs
- [ ] Implement rate limiting for API endpoints
- [ ] Add CAPTCHA to prevent abuse
- [ ] Configure proper error logging
- [ ] Set up monitoring and alerts

### Performance Optimization

- [ ] Implement caching for email templates
- [ ] Add database query optimization
- [ ] Set up CDN for static assets
- [ ] Implement proper error handling
- [ ] Add request throttling

## Support

For issues or questions regarding the OTP system:

1. Check the troubleshooting section above
2. Verify all configuration steps are completed
3. Test with demo credentials first
4. Check browser console for error messages
5. Verify database connectivity and table structure

## Future Enhancements

Potential improvements for the OTP system:

- **SMS Integration** - Send OTP via text message
- **Email Templates** - Customizable HTML email templates
- **Audit Logging** - Track all password reset attempts
- **Multi-factor Authentication** - Add OTP to login process
- **Admin Dashboard** - View and manage password reset requests
- **Rate Limiting** - Prevent abuse with request throttling
- **Backup Codes** - Generate backup OTP codes for users

---

**Note:** This OTP system provides enterprise-level security for password recovery. Always test thoroughly in a development environment before deploying to production.
