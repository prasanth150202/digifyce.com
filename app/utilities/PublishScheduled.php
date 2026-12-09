<?php
// Publishes blogs whose status is 'scheduled' and whose scheduled_at time has passed.
// scheduled_at is entered in the admin as India time, so compare against Asia/Kolkata
// instead of the database server clock.
// Called from the public blog pages (so no cron is needed) and from cron/publish_scheduled.php.
function publish_due_blogs(PDO $pdo): int {
    try {
        $now = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');
        $stmt = $pdo->prepare(
            "UPDATE blogs SET status = 'published', published_at = scheduled_at, updated_at = NOW()
             WHERE status = 'scheduled' AND scheduled_at IS NOT NULL AND scheduled_at <= ?"
        );
        $stmt->execute([$now]);
        return $stmt->rowCount();
    } catch (Throwable $e) {
        error_log('publish_due_blogs: ' . $e->getMessage());
        return 0;
    }
}
