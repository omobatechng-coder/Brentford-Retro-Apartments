<?php
declare(strict_types=1);

class Logger
{
    public static function activity(
        string $action,
        ?string $entityType = null,
        string|int|null $entityId = null,
        ?string $details = null,
        ?int $adminId = null
    ): void {
        try {
            $aid = $adminId ?? (Auth::id() ?: null);
            Database::insert('activity_logs', [
                'admin_id'    => $aid,
                'action'      => $action,
                'entity_type' => $entityType,
                'entity_id'   => $entityId !== null ? (string)$entityId : null,
                'details'     => $details,
                'ip_address'  => client_ip(),
                'user_agent'  => substr($_SERVER['HTTP_USER_AGENT'] ?? 'CLI', 0, 250),
            ]);
        } catch (Throwable $e) {
            self::error('Failed to write activity log: ' . $e->getMessage());
        }
    }

    public static function error(string $message, array $context = []): void
    {
        $logDir = BASE_PATH . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0750, true);
        }
        $line = sprintf(
            "[%s] %s %s\n",
            date('Y-m-d H:i:s'),
            $message,
            $context ? json_encode($context, JSON_UNESCAPED_SLASHES) : ''
        );
        @file_put_contents($logDir . '/app.log', $line, FILE_APPEND | LOCK_EX);
    }

    public static function recentErrors(int $lines = 60): array
    {
        $file = BASE_PATH . '/storage/logs/app.log';
        if (!is_file($file)) {
            return [];
        }
        $all = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        return array_reverse(array_slice($all, -$lines));
    }
}
