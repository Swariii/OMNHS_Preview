<?php
/**
 * Admin Password Update Script
 * This script allows you to update the admin password in the database
 */

require_once 'config.php';
require_once 'functions.php';

// Configuration - Change these values
$new_password = 'admin';  // Set your desired password here
$username = 'admin';         // Username to update (usually 'admin')

try {
    echo "=== Admin Password Update Script ===\n\n";
    echo "Warning: This script will update the admin password to '123'.\n";
    echo "Please change this to a secure password before using in production.\n";
    echo "This script will be deleted after execution for security reasons.\n\n";
    
    // Connect to database
    $db = getDB();
    echo "✓ Database connection successful\n";
    
    // Check if admin user exists
    $stmt = $db->prepare("SELECT id, username, full_name FROM admin_users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo "✗ Error: Admin user '$username' not found in database\n";
        echo "Please check the username or create the admin user first.\n";
        exit(1);
    }
    
    echo "✓ Found admin user: {$user['username']} ({$user['full_name']})\n";
    
    // Hash the new password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    echo "✓ Password hashed successfully\n";
    
    // Update the password in database
    $stmt = $db->prepare("UPDATE admin_users SET password = ? WHERE username = ?");
    $result = $stmt->execute([$hashed_password, $username]);
    
    if ($result) {
        echo "✓ Password updated successfully!\n\n";
        echo "Login Details:\n";
        echo "----------------\n";
        echo "Username: $username\n";
        echo "Password: $new_password\n\n";
        echo "IMPORTANT SECURITY NOTES:\n";
        echo "1. Delete this script after use (delete_password_script.php)\n";
        echo "2. Use a strong password in production\n";
        echo "3. Change passwords regularly\n";
        echo "4. Keep your database credentials secure\n";
    } else {
        echo "✗ Error: Failed to update password\n";
        exit(1);
    }
    
} catch (Exception $e) {
    echo "✗ Database Error: " . $e->getMessage() . "\n";
    echo "Please check your database configuration in config.php\n";
    exit(1);
}

echo "\n=== Script Complete ===\n";
?>
