<?php
// generate_hash.php
// Run this once in browser: http://localhost/gated_community/generate_hash.php
// DELETE THIS FILE after use!
$passwords = ['Admin@1234', 'Guard@1234', 'Owner@1234'];
foreach ($passwords as $p) {
    echo "<p><strong>$p</strong>: " . password_hash($p, PASSWORD_BCRYPT) . "</p>";
}
echo "<p style='color:red;font-weight:bold'>⚠️ Delete this file after use!</p>";
