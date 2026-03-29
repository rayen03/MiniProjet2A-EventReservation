<?php
/**
 * Cleanup script: Removes React frontend and related files
 * Run: php cleanup_react.php
 * 
 * This script should be run AFTER:
 * 1. Running setup_dirs.php to create Twig templates
 * 2. Verifying the Twig frontend works correctly
 */

$baseDir = __DIR__;

// Files and directories to remove
$toRemove = [
    'frontend',                    // React source
    'public/app',                  // React build output
    'create_dirs.bat',             // Old helper script
    'create_all_dirs.bat',         // Old helper script
];

echo "=== React Frontend Cleanup ===\n\n";

foreach ($toRemove as $path) {
    $fullPath = $baseDir . '/' . $path;
    
    if (is_dir($fullPath)) {
        echo "Removing directory: $path\n";
        deleteDirectory($fullPath);
        echo "  ✓ Removed\n";
    } elseif (is_file($fullPath)) {
        echo "Removing file: $path\n";
        unlink($fullPath);
        echo "  ✓ Removed\n";
    } else {
        echo "Skipping (not found): $path\n";
    }
}

echo "\n✓ Cleanup complete!\n";
echo "\nThe project now uses Twig templates only.\n";
echo "Access the application at https://localhost/\n";

/**
 * Recursively delete a directory
 */
function deleteDirectory(string $dir): bool {
    if (!is_dir($dir)) {
        return false;
    }
    
    $items = scandir($dir);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        
        $path = $dir . '/' . $item;
        
        if (is_dir($path)) {
            deleteDirectory($path);
        } else {
            unlink($path);
        }
    }
    
    return rmdir($dir);
}
