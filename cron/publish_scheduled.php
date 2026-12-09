<?php
// Optional backstop: run every 15 minutes from the Hostinger cron jobs page.
//   php /home/USER/public_html/cron/publish_scheduled.php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/utilities/PublishScheduled.php';
echo 'Published ' . publish_due_blogs(Database::getInstance()) . " scheduled blog(s)\n";
