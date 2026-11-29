<?php

return [
    'telegram_bot_token' => (string) env('TELEGRAM_BACKUP_BOT_TOKEN', ''),
    'telegram_chat_id' => (string) env('TELEGRAM_BACKUP_CHAT_ID', ''),
    'telegram_webhook_secret' => (string) env('TELEGRAM_BACKUP_WEBHOOK_SECRET', ''),
    'zip_password' => (string) env('BACKUP_ZIP_PASSWORD', ''),
    'retention_days' => max(1, (int) env('BACKUP_RETENTION_DAYS', 30)),
    'notify_errors' => (bool) env('TELEGRAM_NOTIFY_ERRORS', true),
    'storage_dir' => storage_path('app/private/backups'),
    'schedule_file' => storage_path('app/private/backup-schedule.json'),
];
