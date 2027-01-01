<?php

/**
 * Helper Data Dashboard Dinamis (Admin, Satgas, Pelapor)
 * RuangAman — PHP Native Procedural & PDO
 *
 * Menyediakan query PDO untuk daftar laporan sesuai role, statistik ringkasan,
 * rekapitulasi kasus (Admin), tren bulanan, dan distribusi beban kerja Satgas.
 */

/**
 * Memetakan nama status laporan ke slug filter (report-list.js) dan class badge Bootstrap.
 *
 * @return array{slug: string, badge_class: string}
 */
function dashboard_status_meta(string $statusName): array
{
    $normalized = strtolower(trim($statusName));

    switch ($normalized) {
        case 'diterima':
            return ['slug' => 'accepted', 'badge_class' => 'text-bg-warning'];
        case 'diverifikasi':
            return ['slug' => 'verified', 'badge_class' => 'text-bg-info'];
        case 'diproses':
            return ['slug' => 'processing', 'badge_class' => 'text-bg-primary'];
        case 'selesai':
            return ['slug' => 'completed', 'badge_class' => 'text-bg-success'];
        default:
            return ['slug' => $normalized, 'badge_class' => 'text-bg-secondary'];
    }
}

/**
 * Mengambil daftar laporan dari database sesuai role pengguna yang sedang login.
 *
 * @return array<int, array<string, mixed>>
 */
function dashboard_fetch_reports(PDO $pdo, string $role, int $userId): array
{
    $baseSelect = '
        SELECT
            r.id_report,
            r.ticket_code,
            r.report_mode,
            r.incident_date,
            r.created_at,
            c.category_name,
            s.id_status,
            s.status_name,
            cl.level_value,
            cl.level_name
        FROM reports r
        INNER JOIN categories c ON c.id_category = r.id_category
        INNER JOIN status s ON s.id_status = r.id_status
        INNER JOIN concern_level cl ON cl.id_concern_level = r.id_concern_level
    ';

    if ($role === 'admin') {
        $stmt = $pdo->query($baseSelect . ' ORDER BY r.created_at DESC, r.id_report DESC');
        $rows = $stmt->fetchAll();
    } elseif ($role === 'satgas') {
        $stmt = $pdo->prepare(
            $baseSelect
            . ' INNER JOIN assignments a ON a.id_report = r.id_report
                WHERE a.id_assignee = :user_id
                  AND a.unassigned_at IS NULL
                ORDER BY r.created_at DESC, r.id_report DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        $rows = $stmt->fetchAll();
    } elseif ($role === 'pelapor') {
        $stmt = $pdo->prepare(
            $baseSelect
            . ' WHERE r.id_user = :user_id
                ORDER BY r.created_at DESC, r.id_report DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        $rows = $stmt->fetchAll();
    } else {
        $rows = [];
    }

    $result = [];
    foreach ($rows as $row) {
        $ticket = (string) $row['ticket_code'];
        $statusName = (string) $row['status_name'];
        $categoryName = (string) $row['category_name'];
        $statusMeta = dashboard_status_meta($statusName);

        if ($role === 'admin') {
            $actions = [
                [
                    'label' => 'Periksa',
                    'url' => '?page=detail-laporan-admin&ticket=' . urlencode($ticket),
                    'class' => 'btn-primary',
                ],
            ];
        } elseif ($role === 'satgas') {
            $actions = [
                [
                    'label' => 'Kasus',
                    'url' => '?page=detail-laporan&ticket=' . urlencode($ticket),
                    'class' => 'btn-outline-primary',
                ],
            ];
        } else {
            $actions = [
                [
                    'label' => 'Detail',
                    'url' => '?page=detail-laporan&ticket=' . urlencode($ticket),
                    'class' => 'btn-outline-primary',
                ],
            ];
        }

        $result[] = [
            'id_report' => (int) $row['id_report'],
            'ticket' => $ticket,
            'report_mode' => (string) $row['report_mode'],
            'status' => $statusMeta['slug'],
            'status_label' => $statusName,
            'status_class' => $statusMeta['badge_class'],
            'category' => strtolower(trim($categoryName)),
            'category_label' => $categoryName,
            'urgency' => (string) $row['level_value'],
            'urgency_label' => (string) $row['level_name'],
            'created_at' => (string) $row['created_at'],
            'actions' => $actions,
        ];
    }

    return $result;
}

/**
 * Menghitung kartu statistik ringkasan dari daftar laporan pengguna.
 *
 * @param array<int, array<string, mixed>> $reports
 * @return array<int, array{label: string, value: string, icon: string, color: string}>
 */
function dashboard_compute_statistics(array $reports): array
{
    $total = count($reports);
    $accepted = 0;
    $inProgress = 0;
    $completed = 0;

    foreach ($reports as $report) {
        $slug = (string) ($report['status'] ?? '');
        if ($slug === 'accepted') {
            $accepted++;
        } elseif ($slug === 'verified' || $slug === 'processing') {
            $inProgress++;
        } elseif ($slug === 'completed') {
            $completed++;
        }
    }

    return [
        ['label' => 'Total Laporan', 'value' => (string) $total, 'icon' => 'fa-file-lines', 'color' => 'primary'],
        ['label' => 'Diterima', 'value' => (string) $accepted, 'icon' => 'fa-file-circle-plus', 'color' => 'warning'],
        ['label' => 'Dalam Proses', 'value' => (string) $inProgress, 'icon' => 'fa-spinner', 'color' => 'info'],
        ['label' => 'Selesai', 'value' => (string) $completed, 'icon' => 'fa-circle-check', 'color' => 'success'],
    ];
}

/**
 * Mengambil seluruh kategori master untuk filter dashboard.
 *
 * @return array<int, string>
 */
function dashboard_fetch_categories(PDO $pdo): array
{
    $rows = $pdo->query('SELECT category_name FROM categories ORDER BY id_category ASC')->fetchAll(PDO::FETCH_COLUMN);
    return is_array($rows) ? array_map('strval', $rows) : [];
}

/**
 * @return array{where_sql: string, where_clauses: array<int, string>, params: array<string, string>}
 */
function dashboard_admin_recap_filters(string $periode, string $kategori): array
{
    $whereClauses = [];
    $params = [];
    $now = new DateTimeImmutable('now');

    if ($periode === 'bulan-ini') {
        $whereClauses[] = 'r.created_at >= :start_date';
        $params['start_date'] = $now->format('Y-m-01 00:00:00');
    } elseif ($periode === 'bulan-lalu') {
        $firstThisMonth = new DateTimeImmutable($now->format('Y-m-01 00:00:00'));
        $firstLastMonth = $firstThisMonth->modify('-1 month');
        $whereClauses[] = 'r.created_at >= :start_date AND r.created_at < :end_date';
        $params['start_date'] = $firstLastMonth->format('Y-m-d H:i:s');
        $params['end_date'] = $firstThisMonth->format('Y-m-d H:i:s');
    } elseif ($periode === '3-bulan') {
        $whereClauses[] = 'r.created_at >= :start_date';
        $params['start_date'] = $now->modify('-3 months')->format('Y-m-d 00:00:00');
    } elseif ($periode === 'tahun-ini') {
        $whereClauses[] = 'r.created_at >= :start_date';
        $params['start_date'] = $now->format('Y-01-01 00:00:00');
    }

    $normalizedCategory = strtolower(trim($kategori));
    if ($normalizedCategory !== '') {
        $whereClauses[] = 'LOWER(c.category_name) = :category_name';
        $params['category_name'] = $normalizedCategory;
    }

    return [
        'where_sql' => count($whereClauses) > 0 ? ' WHERE ' . implode(' AND ', $whereClauses) : '',
        'where_clauses' => $whereClauses,
        'params' => $params,
    ];
}

/**
 * Mengambil data rekapitulasi kasus, tren 6 bulan terakhir, dan distribusi Satgas untuk Admin.
 *
 * @return array<string, mixed>
 */
function dashboard_fetch_admin_recap(PDO $pdo, string $periode = 'semua', string $kategori = ''): array
{
    $filters = dashboard_admin_recap_filters($periode, $kategori);
    $whereSql = $filters['where_sql'];
    $params = $filters['params'];
    $now = new DateTimeImmutable('now');

    $stmt = $pdo->prepare(
        'SELECT c.category_name, s.status_name
         FROM reports r
         INNER JOIN categories c ON c.id_category = r.id_category
         INNER JOIN status s ON s.id_status = r.id_status'
        . $whereSql
    );
    $stmt->execute($params);
    $filteredRows = $stmt->fetchAll();

    $total = count($filteredRows);
    $statusCounts = [];
    $categoryCounts = [];

    foreach ($filteredRows as $row) {
        $sName = (string) $row['status_name'];
        $cName = (string) $row['category_name'];
        $statusCounts[$sName] = ($statusCounts[$sName] ?? 0) + 1;
        $categoryCounts[$cName] = ($categoryCounts[$cName] ?? 0) + 1;
    }

    $masterCategories = dashboard_fetch_categories($pdo);
    $catColors = ['bg-primary', 'bg-success', 'bg-warning', 'bg-info', 'bg-secondary'];
    $categoryDistribution = [];
    foreach ($masterCategories as $idx => $catName) {
        $count = $categoryCounts[$catName] ?? 0;
        $pct = $total > 0 ? round(($count / $total) * 100, 1) : 0;
        $categoryDistribution[] = [
            'label' => $catName,
            'count' => $count,
            'percent' => $pct,
            'bar_class' => $catColors[$idx % count($catColors)],
        ];
    }

    $masterStatuses = $pdo->query('SELECT status_name FROM status ORDER BY id_status ASC')->fetchAll(PDO::FETCH_COLUMN);
    $statusBarMap = [
        'Diterima' => 'bg-warning',
        'Diverifikasi' => 'bg-info',
        'Diproses' => 'bg-primary',
        'Selesai' => 'bg-success',
    ];
    $statusDistribution = [];
    foreach ($masterStatuses as $statusName) {
        $statusName = (string) $statusName;
        $count = $statusCounts[$statusName] ?? 0;
        $pct = $total > 0 ? round(($count / $total) * 100, 1) : 0;
        $statusDistribution[] = [
            'label' => $statusName,
            'count' => $count,
            'percent' => $pct,
            'bar_class' => $statusBarMap[$statusName] ?? 'bg-secondary',
        ];
    }

    // Tren 6 bulan terakhir dari data laporan sebenarnya.
    $monthShortNames = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $trendBuckets = [];
    $startSixMonths = new DateTimeImmutable($now->format('Y-m-01 00:00:00'));
    $startSixMonths = $startSixMonths->modify('-5 months');

    for ($i = 0; $i < 6; $i++) {
        $monthDate = $startSixMonths->modify("+{$i} months");
        $ym = $monthDate->format('Y-m');
        $trendBuckets[$ym] = [
            'label' => $monthShortNames[(int) $monthDate->format('n')],
            'count' => 0,
        ];
    }

    $trendClauses = $filters['where_clauses'];
    $trendClauses[] = 'r.created_at >= :trend_start_date';
    $trendParams = $params;
    $trendParams['trend_start_date'] = $startSixMonths->format('Y-m-d H:i:s');
    $trendStmt = $pdo->prepare(
        'SELECT r.created_at
         FROM reports r
         INNER JOIN categories c ON c.id_category = r.id_category
         WHERE ' . implode(' AND ', $trendClauses)
    );
    $trendStmt->execute($trendParams);
    foreach ($trendStmt->fetchAll(PDO::FETCH_COLUMN) as $createdAt) {
        $ym = substr((string) $createdAt, 0, 7);
        if (isset($trendBuckets[$ym])) {
            $trendBuckets[$ym]['count']++;
        }
    }

    $maxMonthly = 1;
    foreach ($trendBuckets as $bucket) {
        if ($bucket['count'] > $maxMonthly) {
            $maxMonthly = $bucket['count'];
        }
    }

    $monthlyTrend = [];
    foreach ($trendBuckets as $bucket) {
        $heightPx = $bucket['count'] > 0
            ? max(12, (int) round(($bucket['count'] / $maxMonthly) * 110))
            : 4;
        $monthlyTrend[] = [
            'label' => $bucket['label'],
            'count' => $bucket['count'],
            'height_px' => $heightPx,
        ];
    }

    // Distribusi beban kerja Satgas aktif dari tabel users + assignments.
    $satgasRows = $pdo->query(
        "SELECT
            u.id_user,
            u.name,
            COUNT(a.id_assignment) AS total_assigned,
            SUM(CASE WHEN s.status_name IN ('Diterima', 'Diverifikasi', 'Diproses') THEN 1 ELSE 0 END) AS active_cases,
            SUM(CASE WHEN s.status_name = 'Selesai' THEN 1 ELSE 0 END) AS completed_cases
         FROM users u
         INNER JOIN roles r ON r.id_role = u.id_role
         LEFT JOIN assignments a ON a.id_assignee = u.id_user AND a.unassigned_at IS NULL
         LEFT JOIN reports rep ON rep.id_report = a.id_report
         LEFT JOIN status s ON s.id_status = rep.id_status
         WHERE LOWER(r.role_name) = 'satgas'
           AND u.account_status = 'active'
         GROUP BY u.id_user, u.name
         ORDER BY total_assigned DESC, u.name ASC"
    )->fetchAll();

    $satgasDistribution = [];
    $satgasColors = ['primary', 'success', 'warning', 'info'];
    foreach ($satgasRows as $idx => $sRow) {
        $assigned = (int) ($sRow['total_assigned'] ?? 0);
        $active = (int) ($sRow['active_cases'] ?? 0);
        $completed = (int) ($sRow['completed_cases'] ?? 0);
        $completionPercent = $assigned > 0 ? (int) round(($completed / $assigned) * 100) : 0;
        $satgasDistribution[] = [
            'name' => trim((string) ($sRow['name'] ?? '')) !== '' ? (string) $sRow['name'] : 'Satgas #' . (int) $sRow['id_user'],
            'total_assigned' => $assigned,
            'active_cases' => $active,
            'completed_cases' => $completed,
            'completion_percent' => $completionPercent,
            'color' => $satgasColors[$idx % count($satgasColors)],
        ];
    }

    return [
        'total' => $total,
        'diterima' => $statusCounts['Diterima'] ?? 0,
        'diverifikasi' => $statusCounts['Diverifikasi'] ?? 0,
        'diproses' => $statusCounts['Diproses'] ?? 0,
        'selesai' => $statusCounts['Selesai'] ?? 0,
        'category_distribution' => $categoryDistribution,
        'status_distribution' => $statusDistribution,
        'monthly_trend' => $monthlyTrend,
        'satgas_distribution' => $satgasDistribution,
    ];
}

/**
 * Mengambil baris laporan Admin sesuai filter rekapitulasi yang dipilih.
 *
 * @return array<int, array<string, mixed>>
 */
function dashboard_fetch_admin_recap_reports(PDO $pdo, string $periode = 'semua', string $kategori = ''): array
{
    $filters = dashboard_admin_recap_filters($periode, $kategori);
    $stmt = $pdo->prepare(
        'SELECT
            r.ticket_code AS ticket,
            c.category_name AS category,
            s.status_name AS status,
            cl.level_value AS urgency,
            r.created_at
         FROM reports r
         INNER JOIN categories c ON c.id_category = r.id_category
         INNER JOIN status s ON s.id_status = r.id_status
         INNER JOIN concern_level cl ON cl.id_concern_level = r.id_concern_level'
        . $filters['where_sql']
        . ' ORDER BY r.created_at DESC, r.id_report DESC'
    );
    $stmt->execute($filters['params']);
    $rows = $stmt->fetchAll();

    return is_array($rows) ? $rows : [];
}
