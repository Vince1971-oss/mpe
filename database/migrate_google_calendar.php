<?php

if (!defined('ROOT')) {
    require dirname(__DIR__) . '/app/bootstrap.php';
}

$hasDeletedAt = Database::value(
    "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tasks' AND COLUMN_NAME = 'deleted_at'"
);
if (!$hasDeletedAt) {
    Database::pdo()->exec('ALTER TABLE tasks ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL, ADD INDEX idx_tasks_deleted (deleted_at)');
    echo "Added tasks.deleted_at\n";
}

$hasUpdatedAt = Database::value(
    "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tasks' AND COLUMN_NAME = 'updated_at'"
);
if (!$hasUpdatedAt) {
    Database::pdo()->exec('ALTER TABLE tasks ADD COLUMN updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP AFTER created_at');
    echo "Added tasks.updated_at\n";
}

// Retain orphaned links as tombstones so purged tasks do not return from Google.
Database::pdo()->exec("CREATE TABLE IF NOT EXISTS google_calendar_task_links (
    task_id INT UNSIGNED PRIMARY KEY,
    calendar_id VARCHAR(255) NOT NULL,
    google_event_id VARCHAR(255) NOT NULL,
    last_task_hash CHAR(64) NOT NULL,
    last_google_hash CHAR(64) NOT NULL,
    google_etag VARCHAR(255) NULL,
    google_updated_at DATETIME NULL,
    event_deleted BOOLEAN NOT NULL DEFAULT FALSE,
    UNIQUE KEY uq_google_calendar_event (calendar_id, google_event_id)
) ENGINE=InnoDB");
if (!Database::value(
    "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'google_calendar_task_links' AND COLUMN_NAME = 'event_deleted'"
)) {
    Database::pdo()->exec('ALTER TABLE google_calendar_task_links ADD COLUMN event_deleted BOOLEAN NOT NULL DEFAULT FALSE AFTER google_updated_at');
}
echo "google_calendar_task_links: ok\n";
