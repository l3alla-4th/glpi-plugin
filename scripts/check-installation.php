<?php
// Plugin Installation Checker
// Place this file in your GLPI root directory and run it via browser

echo "<h2>🔍 GLPI IT Statistics Plugin Installation Checker</h2>";

// Check GLPI root
$glpi_root = __DIR__;
echo "<p><strong>GLPI Root:</strong> $glpi_root</p>";

// Check plugins directory
$plugins_dir = $glpi_root . '/plugins';
echo "<p><strong>Plugins Directory:</strong> $plugins_dir</p>";

if (!is_dir($plugins_dir)) {
    echo "<p style='color: red;'>❌ Plugins directory does not exist!</p>";
    exit;
}

// Check itstats plugin directory
$plugin_dir = $plugins_dir . '/itstats';
echo "<p><strong>Plugin Directory:</strong> $plugin_dir</p>";

if (!is_dir($plugin_dir)) {
    echo "<p style='color: red;'>❌ Plugin directory 'itstats' does not exist!</p>";
    echo "<p><strong>Solution:</strong> Create the directory and copy plugin files</p>";
    exit;
}

// Check required files
$required_files = [
    'setup.php',
    'hook.php',
    'plugin.xml',
    'inc/stats.class.php',
    'inc/menu.class.php',
    'inc/profile.class.php',
    'front/stats.php'
];

echo "<h3>📁 File Check:</h3>";
$missing_files = [];

foreach ($required_files as $file) {
    $file_path = $plugin_dir . '/' . $file;
    if (file_exists($file_path)) {
        $readable = is_readable($file_path) ? '✅' : '❌ (not readable)';
        echo "<p>$readable $file</p>";
        if (!is_readable($file_path)) {
            $missing_files[] = $file . ' (not readable)';
        }
    } else {
        echo "<p style='color: red;'>❌ $file (missing)</p>";
        $missing_files[] = $file . ' (missing)';
    }
}

if (empty($missing_files)) {
    echo "<p style='color: green;'><strong>✅ All required files are present and readable!</strong></p>";
} else {
    echo "<p style='color: red;'><strong>❌ Missing or unreadable files:</strong></p>";
    foreach ($missing_files as $file) {
        echo "<p style='color: red;'>- $file</p>";
    }
}

// Check file permissions
echo "<h3>🔐 Permission Check:</h3>";
$permissions = substr(sprintf('%o', fileperms($plugin_dir)), -4);
echo "<p>Plugin directory permissions: $permissions</p>";

if ($permissions >= '0755') {
    echo "<p style='color: green;'>✅ Directory permissions are OK</p>";
} else {
    echo "<p style='color: red;'>❌ Directory permissions may be too restrictive</p>";
    echo "<p><strong>Run:</strong> <code>chmod -R 755 $plugin_dir</code></p>";
}

// Check setup.php content
if (file_exists($plugin_dir . '/setup.php')) {
    echo "<h3>📄 Setup.php Check:</h3>";
    $setup_content = file_get_contents($plugin_dir . '/setup.php');
    
    if (strpos($setup_content, 'plugin_init_itstats') !== false) {
        echo "<p style='color: green;'>✅ plugin_init_itstats function found</p>";
    } else {
        echo "<p style='color: red;'>❌ plugin_init_itstats function not found</p>";
    }
    
    if (strpos($setup_content, 'plugin_version_itstats') !== false) {
        echo "<p style='color: green;'>✅ plugin_version_itstats function found</p>";
    } else {
        echo "<p style='color: red;'>❌ plugin_version_itstats function not found</p>";
    }
}

echo "<h3>🔧 Next Steps:</h3>";
if (empty($missing_files)) {
    echo "<p>1. Go to GLPI admin interface</p>";
    echo "<p>2. Navigate to <strong>Setup → Plugins</strong></p>";
    echo "<p>3. Look for 'IT Team Statistics' in the list</p>";
    echo "<p>4. If not found, check GLPI error logs</p>";
} else {
    echo "<p>1. Fix the missing/unreadable files listed above</p>";
    echo "<p>2. Set proper permissions: <code>chmod -R 755 $plugin_dir</code></p>";
    echo "<p>3. Refresh this page to check again</p>";
}
?>
