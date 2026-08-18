# Admin Password Update Guide - omnhs-form137

## How to Execute the Password Update Script

### Method 1: Using Command Line (Recommended)

1. **Open Command Prompt or PowerShell**

   - Press `Win + R`, type `cmd` or `powershell`, then press Enter

2. **Navigate to the omnhs-form137 directory**

   ```bash
   cd "c:\xampp\htdocs\omnhs-form137"
   ```

3. **Run the script using PHP**
   ```bash
   "C:\xampp\php\php.exe" update_password_script.php"
   ```

### Method 2: Using Web Browser (Alternative)

1. **Start XAMPP Apache server**

   - Open XAMPP Control Panel
   - Start Apache service

2. **Access the script via browser**
   - Open your web browser
   - Go to: `http://localhost/omnhs-form137/update_password_script.php`

## How to Configure a New Password

### Step 1: Edit the Script

1. Open `update_password_script.php` in a text editor
2. Find this line (around line 9):
   ```php
   $new_password = 'admin123';  // Set your desired password here
   ```
3. Change `'admin123'` to your desired password:
   ```php
   $new_password = 'YourNewPassword123!';
   ```

### Step 2: Execute the Script

- Follow either Method 1 or Method 2 above

### Step 3: Clean Up

- **IMPORTANT**: Delete the script after use for security:
  ```bash
  del update_password_script.php
  ```

## Password Security Best Practices

### Strong Password Requirements:

- At least 8 characters long
- Include uppercase letters (A-Z)
- Include lowercase letters (a-z)
- Include numbers (0-9)
- Include special characters (!@#$%^&\*)

### Example Strong Passwords:

- `Admin@2024!`
- `SecurePass123#`
- `OMNHS_Admin2024$`

## Troubleshooting

### Common Issues:

1. **"PHP not recognized" error**

   - Make sure XAMPP is installed
   - Use full path: `"C:\xampp\php\php.exe"`

2. **"Database connection failed" error**

   - Check XAMPP MySQL service is running
   - Verify database credentials in `config.php`

3. **"Admin user not found" error**
   - Make sure the admin_users table exists
   - Check if the username is correct (default is 'admin')

### Manual Database Check:

If you need to verify the admin user exists, run this SQL:

```sql
USE omnhs;
SELECT * FROM admin_users WHERE username = 'admin';
```

## Security Reminders

1. **Always delete the script after use**
2. **Use strong, unique passwords**
3. **Change passwords regularly**
4. **Never share passwords via email or text**
5. **Keep database backups secure**

## Quick Setup Commands

### For Windows Command Prompt:

```cmd
cd "c:\xampp\htdocs\omnhs-form137"
"C:\xampp\php\php.exe" update_password_script.php
del update_password_script.php
```

### For PowerShell:

```powershell
cd "c:\xampp\htdocs\omnhs-form137"
& "C:\xampp\php\php.exe" update_password_script.php
Remove-Item update_password_script.php
```

## Login After Password Update

After running the script:

1. Go to: `http://localhost/omnhs-form137/login.php`
2. Enter username: `admin`
3. Enter your new password
4. Click "Login"

---

**IMPORTANT**: This script should only be used by authorized administrators. Unauthorized access to admin accounts is prohibited.
