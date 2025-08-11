<?php
// Installation Guide for IT Statistics Plugin
?>
<!DOCTYPE html>
<html>
<head>
    <title>GLPI IT Statistics Plugin - Installation Guide</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .step { background: #f8f9fa; padding: 15px; margin: 10px 0; border-left: 4px solid #007bff; }
        .location { background: #d4edda; padding: 10px; border-radius: 4px; }
        .warning { background: #fff3cd; padding: 10px; border-radius: 4px; }
        .success { background: #d1ecf1; padding: 10px; border-radius: 4px; }
        code { background: #f8f9fa; padding: 2px 4px; border-radius: 3px; }
    </style>
</head>
<body>
    <h1>🔍 Where to Find Your IT Statistics Plugin</h1>
    
    <div class="step">
        <h2>Step 1: Install Plugin Files</h2>
        <p>Copy plugin files to: <code>/path/to/glpi/plugins/itstats/</code></p>
    </div>
    
    <div class="step">
        <h2>Step 2: Find Plugin in GLPI</h2>
        <div class="location">
            <strong>Location:</strong> Setup → Plugins<br>
            <strong>Look for:</strong> "IT Team Statistics"<br>
            <strong>Status:</strong> "Not installed"
        </div>
    </div>
    
    <div class="step">
        <h2>Step 3: Install Plugin</h2>
        <p>Click the <strong>"Install"</strong> button next to "IT Team Statistics"</p>
        <div class="warning">
            <strong>Note:</strong> You need administrator privileges to install plugins
        </div>
    </div>
    
    <div class="step">
        <h2>Step 4: Activate Plugin</h2>
        <p>After installation, click the <strong>"Activate"</strong> button</p>
    </div>
    
    <div class="step">
        <h2>Step 5: Access Plugin</h2>
        <div class="success">
            <strong>Menu Location:</strong> Tools → IT Statistics<br>
            <strong>Direct URL:</strong> <code>http://your-glpi-url/plugins/itstats/front/stats.php</code>
        </div>
    </div>
    
    <div class="step">
        <h2>Step 6: Set Permissions</h2>
        <div class="location">
            <strong>Location:</strong> Setup → Profiles<br>
            <strong>Action:</strong> Edit profile → IT Statistics tab → Check permissions
        </div>
    </div>
    
    <h2>🚨 Troubleshooting</h2>
    
    <div class="warning">
        <h3>Plugin Not Showing in Setup → Plugins?</h3>
        <ul>
            <li>Check file permissions: <code>chmod -R 755 /plugins/itstats/</code></li>
            <li>Verify all files are present (especially setup.php)</li>
            <li>Check GLPI error logs</li>
        </ul>
    </div>
    
    <div class="warning">
        <h3>Menu Not Appearing After Activation?</h3>
        <ul>
            <li>Check user permissions in Setup → Profiles</li>
            <li>Clear browser cache</li>
            <li>Logout and login again</li>
        </ul>
    </div>
    
    <div class="warning">
        <h3>Permission Denied Error?</h3>
        <ul>
            <li>Go to Setup → Profiles</li>
            <li>Edit your profile</li>
            <li>Find "IT Statistics" tab</li>
            <li>Enable "Access IT Statistics" permission</li>
        </ul>
    </div>
    
</body>
</html>
