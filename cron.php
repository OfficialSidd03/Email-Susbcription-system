<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

file_put_contents(__DIR__ . '/last_cron_run.log', date("Y-m-d H:i:s") . "\n", FILE_APPEND);
error_log("🚀 cron.php started at " . date("Y-m-d H:i:s") . "\n", 3, "/tmp/xkcd_cron.log");

$functionsPath = __DIR__ . '/functions.php';
if (!file_exists($functionsPath)) {
    error_log("❌ Missing functions.php file\n", 3, "/tmp/xkcd_cron.log");
    exit(1); 
}


require_once $functionsPath;

error_log("📬 About to send comics to subscribers\n", 3, "/tmp/xkcd_cron.log");

sendXKCDUpdatesToSubscribers();

error_log("✅ Finished sending comics\n", 3, "/tmp/xkcd_cron.log");