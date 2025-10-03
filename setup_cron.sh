#!/bin/bash

# Get absolute path to PHP and cron.php
PHP_PATH=$(which php)
CRON_FILE=$(pwd)/cron.php
LOG_FILE="/tmp/xkcd_cron.log"

# Set CRON job to run every 24 hours at 9:00 AM
CRON_JOB="0 9 * * * $PHP_PATH $CRON_FILE >> $LOG_FILE 2>&1"

# Register the CRON job (removes old identical one if exists)
(crontab -l 2>/dev/null | grep -v -F "$CRON_FILE"; echo "$CRON_JOB") | crontab -

echo "✅ CRON job has been set to run cron.php every day at 9:00 AM"