# SMTP Email System Setup Guide
## ZU SmartCampus Suite - Password Reset & OTP System

### 🚀 Quick Setup

The password reset system with OTP verification is now **FULLY ENABLED** and integrated with SMTP email functionality.

### 📋 System Components

1. **Password Reset Flow:**
   - `reset_password.php` - Password reset form
   - `reset_password_apply.php` - Applies the new password after OTP verification
   - `verify_otp.php` - OTP verification page
   - `models/Otp.php` - OTP generation and verification
   - `models/EmailService.php` - SMTP email sending

2. **Database Tables:**
   - `otps` - Stores OTP codes
   - `email_settings` - SMTP configuration
   - `email_logs` - Email sending logs

### 🔧 Setup Instructions

#### Step 1: Database Setup
```sql
-- Run the SQL file to create necessary tables
SOURCE email_system_tables.sql;
```

#### Step 2: SMTP Configuration
Update the email settings in the database or through the EmailService class:

```sql
-- Gmail SMTP Example
UPDATE email_settings SET setting_value = 'smtp.gmail.com' WHERE setting_key = 'smtp_host';
UPDATE email_settings SET setting_value = '587' WHERE setting_key = 'smtp_port';
UPDATE email_settings SET setting_value = 'tls' WHERE setting_key = 'smtp_encryption';
UPDATE email_settings SET setting_value = 'your-email@gmail.com' WHERE setting_key = 'smtp_username';
UPDATE email_settings SET setting_value = 'your-app-password' WHERE setting_key = 'smtp_password';
UPDATE email_settings SET setting_value = 'noreply@zu.edu.jo' WHERE setting_key = 'from_email';
UPDATE email_settings SET setting_value = 'ZU SmartCampus Suite' WHERE setting_key = 'from_name';
```

#### Step 3: Gmail App Password Setup (Recommended)
1. Enable 2-Factor Authentication on your Gmail account
2. Go to Google Account Settings > Security > App Passwords
3. Generate an app password for "Mail"
4. Use this app password in the `smtp_password` setting

#### Step 4: Alternative SMTP Providers

**Outlook/Hotmail:**
```sql
UPDATE email_settings SET setting_value = 'smtp-mail.outlook.com' WHERE setting_key = 'smtp_host';
UPDATE email_settings SET setting_value = '587' WHERE setting_key = 'smtp_port';
UPDATE email_settings SET setting_value = 'tls' WHERE setting_key = 'smtp_encryption';
```

**Yahoo Mail:**
```sql
UPDATE email_settings SET setting_value = 'smtp.mail.yahoo.com' WHERE setting_key = 'smtp_host';
UPDATE email_settings SET setting_value = '587' WHERE setting_key = 'smtp_port';
UPDATE email_settings SET setting_value = 'tls' WHERE setting_key = 'smtp_encryption';
```

### 🔄 How the System Works

1. **Password Reset Request:**
   - User clicks "Forgot Password" in login form
   - Redirected to `reset_password.php`
   - User enters email and new password
   - System generates OTP and sends via email
   - User redirected to OTP verification

2. **OTP Verification:**
   - User enters 6-digit OTP code
   - System verifies code against database
   - If valid, password is updated
   - User redirected to success page

3. **Email Templates:**
   - Professional HTML email templates
   - Responsive design with ZU branding
   - Security notes and instructions
   - Auto-expiring OTP codes (10 minutes)

### 🛡️ Security Features

- **Rate Limiting:** 2-minute cooldown between OTP requests
- **Attempt Limiting:** Maximum 5 attempts per OTP
- **Time Expiration:** OTPs expire after 10 minutes
- **IP Tracking:** Logs IP addresses for security
- **Secure Hashing:** Passwords properly hashed
- **Session Management:** Secure session handling

### 📧 Email Features

- **HTML Templates:** Beautiful, responsive email design
- **Multiple Purposes:** Registration, reset, login verification
- **Delivery Tracking:** Email logs with status tracking
- **Error Handling:** Comprehensive error logging
- **Fallback Support:** Works even if email fails

### 🔗 Integration Points

- **Login Forms:** "Forgot Password" links added to auth.php
- **User Models:** Doctor.php and Student.php have updatePassword methods
- **OTP System:** Fully integrated with existing OTP infrastructure
- **Theme Support:** Matches the dual palette theme system

### 🧪 Testing the System

1. **Test Password Reset:**
   ```
   1. Go to auth.php (login page)
   2. Click "Forgot your password?"
   3. Enter email and new password
   4. Check email for OTP code
   5. Enter OTP code
   6. Verify password was updated
   ```

2. **Check Email Logs:**
   ```sql
   SELECT * FROM email_logs ORDER BY created_at DESC LIMIT 10;
   ```

3. **Monitor OTP Usage:**
   ```sql
   SELECT * FROM otps WHERE purpose = 'reset' ORDER BY created_at DESC LIMIT 10;
   ```

### 🚨 Troubleshooting

**Email Not Sending:**
- Check SMTP credentials in email_settings table
- Verify firewall/antivirus isn't blocking SMTP
- Check email_logs table for error messages
- Ensure PHP mail() function is enabled

**OTP Not Working:**
- Check otps table for generated codes
- Verify time synchronization (OTPs are time-sensitive)
- Check for typos in email address
- Ensure OTP hasn't expired (10-minute limit)

**Database Errors:**
- Run email_system_tables.sql to create missing tables
- Check database connection in config/database.php
- Verify user permissions for database operations

### 📝 Customization

**Email Templates:**
- Edit `models/EmailService.php` method `getEmailTemplate()`
- Customize colors, branding, and content
- Add additional email types as needed

**OTP Settings:**
- Modify TTL (time-to-live) in Otp.php generateCode method
- Adjust max attempts in OTP generation
- Change OTP code length (currently 6 digits)

**SMTP Settings:**
- Add new settings to email_settings table
- Update EmailService.php to use new settings
- Implement advanced SMTP features as needed

### ✅ System Status

- ✅ Password reset form created
- ✅ OTP integration completed  
- ✅ Email service implemented
- ✅ SMTP configuration ready
- ✅ Database tables created
- ✅ Security measures implemented
- ✅ Error handling added
- ✅ Login form links updated
- ✅ Success/failure pages created
- ✅ Email templates designed

**The password reset system with OTP and SMTP is now fully operational!**
