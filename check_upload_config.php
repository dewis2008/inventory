<?php
// Check PHP upload settings
echo "<h2>PHP Upload Configuration:</h2>";
echo "upload_max_filesize: " . ini_get('upload_max_filesize') . "<br>";
echo "post_max_size: " . ini_get('post_max_size') . "<br>";
echo "max_file_uploads: " . ini_get('max_file_uploads') . "<br>";
echo "file_uploads: " . (ini_get('file_uploads') ? 'On' : 'Off') . "<br>";
echo "max_execution_time: " . ini_get('max_execution_time') . "<br>";
echo "memory_limit: " . ini_get('memory_limit') . "<br>";

// Check upload directory permissions
$uploadDir = __DIR__ . '/public/uploads/categories';
echo "<h2>Upload Directory Status:</h2>";
echo "Directory: " . $uploadDir . "<br>";
echo "Exists: " . (file_exists($uploadDir) ? 'Yes' : 'No') . "<br>";
echo "Writable: " . (is_writable($uploadDir) ? 'Yes' : 'No') . "<br>";
if (file_exists($uploadDir)) {
  echo "Permissions: " . substr(sprintf('%o', fileperms($uploadDir)), -4) . "<br>";
}
