<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/ActivityLog.php';

/** Activity log viewer. Administrators only (enforced by the router). */
class ActivityController
{
    private const PER_PAGE = 30;

    public function index(): void
    {
        $date = static fn(string $k): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET[$k] ?? '')) ? $_GET[$k] : '';
        $filters = [
            'username' => (string) ($_GET['username'] ?? ''),
            'q'        => trim((string) ($_GET['q'] ?? '')),
            'from'     => $date('from'),
            'to'       => $date('to'),
        ];
        $page       = max(1, (int) ($_GET['p'] ?? 1));
        $entries    = ActivityLog::search($filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        $total      = ActivityLog::count($filters);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $usernames  = ActivityLog::usernames();
        require __DIR__ . '/../views/activity/index.php';
    }
}
