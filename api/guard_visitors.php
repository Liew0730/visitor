<?php
// api/guard_visitors.php
require_once __DIR__ . '/../includes/auth.php';
require_login();
include __DIR__ . '/guard_visitors_partial.php';
