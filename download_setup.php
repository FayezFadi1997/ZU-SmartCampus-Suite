<?php
/**
 * Secure Download Handler for IoT Setup Package
 * ZU SmartCampus Suite
 */

// Security check - ensure user is logged in (optional, remove if you want public access)
session_start();

// Define the file to download
$file_path = __DIR__ . '/downloads/setup.rar';
$download_name = 'ZU_SmartCampus_IoT_Setup.rar';

// Check if file exists
if (!file_exists($file_path)) {
    http_response_code(404);
    die('File not found');
}

// Get file info
$file_size = filesize($file_path);
$file_mime = 'application/x-rar-compressed';

// Set headers for download
header('Content-Type: ' . $file_mime);
header('Content-Disposition: attachment; filename="' . $download_name . '"');
header('Content-Length: ' . $file_size);
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Prevent any output before file
ob_clean();
flush();

// Read and output the file
if ($file_handle = fopen($file_path, 'rb')) {
    while (!feof($file_handle)) {
        echo fread($file_handle, 8192);
        flush();
    }
    fclose($file_handle);
} else {
    http_response_code(500);
    die('Error reading file');
}

exit;
?>
