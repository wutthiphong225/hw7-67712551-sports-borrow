<?php
declare(strict_types=1);

function renderLayoutStart(string $title, string $active, array $user): void
{
    $displayName = htmlspecialchars((string) ($user['name'] ?? $user['username'] ?? 'User'), ENT_QUOTES, 'UTF-8');
    $role = htmlspecialchars((string) ($user['role'] ?? 'user'), ENT_QUOTES, 'UTF-8');
    $pageTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');

    $links = [
        'dashboard' => ['/dashboard.php', 'แดชบอร์ด', 'DS'],
        'equipments' => ['/equipments.php', 'อุปกรณ์กีฬา', 'EQ'],
        'borrow' => ['/borrow.php', 'ยืม-คืน', 'BR'],
        'users' => ['/users.php', 'ผู้ใช้งาน', 'US'],
        'reports' => ['/reports.php', 'รายงาน', 'RP'],
    ];

    echo '<!DOCTYPE html>';
    echo '<html lang="th"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo "<title>{$pageTitle}</title>";
    echo '<script src="https://cdn.tailwindcss.com"></script>';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">';
    echo '<style>
        :root {
            --bg-1: #08111f;
            --bg-2: #0e1d32;
            --card: rgba(12, 20, 36, 0.78);
            --card-border: rgba(148, 163, 184, 0.18);
            --text-main: #e2e8f0;
            --text-sub: #94a3b8;
            --accent: #14b8a6;
            --accent-2: #38bdf8;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            color: var(--text-main);
            font-family: "Sarabun", sans-serif;
            background:
                radial-gradient(900px 500px at -10% -5%, rgba(20, 184, 166, .28), transparent 55%),
                radial-gradient(900px 500px at 110% 0%, rgba(56, 189, 248, .2), transparent 50%),
                linear-gradient(135deg, var(--bg-1), var(--bg-2));
            min-height: 100vh;
        }
        .app-shell { min-height: 100vh; }
        .glass-card {
            background: var(--card);
            border: 1px solid var(--card-border);
            border-radius: 18px;
            backdrop-filter: blur(10px);
            box-shadow: 0 20px 50px rgba(2, 6, 23, 0.35);
        }
        .soft-border { border: 1px solid var(--card-border); }
        .chip {
            border-radius: 999px;
            padding: 2px 10px;
            font-size: 12px;
            color: #67e8f9;
            border: 1px solid rgba(103, 232, 249, 0.35);
            background: rgba(8, 47, 73, 0.35);
        }
        .nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #cbd5e1;
            border-radius: 12px;
            padding: 10px 12px;
            transition: 180ms ease;
        }
        .nav-item:hover { background: rgba(30, 41, 59, 0.62); color: #f8fafc; }
        .nav-item.active {
            color: #99f6e4;
            background: linear-gradient(90deg, rgba(20, 184, 166, 0.22), rgba(56, 189, 248, 0.12));
            border: 1px solid rgba(45, 212, 191, 0.35);
        }
        .nav-badge {
            width: 28px;
            height: 28px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
            background: rgba(15, 23, 42, .8);
            border: 1px solid rgba(148, 163, 184, .25);
        }
        .field, select.field {
            width: 100%;
            border-radius: 12px;
            border: 1px solid rgba(148, 163, 184, .28);
            background: rgba(15, 23, 42, .65);
            color: #e2e8f0;
            padding: 10px 12px;
            outline: none;
        }
        .field:focus, select.field:focus { border-color: rgba(34, 211, 238, .65); }
        .btn-primary {
            border: none;
            border-radius: 12px;
            background: linear-gradient(90deg, #0d9488, #0284c7);
            color: #fff;
            font-weight: 600;
            padding: 10px 14px;
            cursor: pointer;
        }
        .btn-primary:hover { filter: brightness(1.08); }
        .btn-danger {
            border: 1px solid rgba(244, 63, 94, .4);
            border-radius: 10px;
            background: rgba(190, 24, 93, .2);
            color: #fecdd3;
            padding: 7px 12px;
            cursor: pointer;
        }
        .table-wrap { overflow-x: auto; border-radius: 14px; }
        table.app-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .app-table thead tr { background: rgba(15, 23, 42, .75); color: #cbd5e1; }
        .app-table th, .app-table td { padding: 11px 10px; border-bottom: 1px solid rgba(30, 41, 59, .72); }
        .app-table tbody tr:hover { background: rgba(30, 41, 59, .35); }
    </style>';
    echo '</head><body>';
    echo '<div class="app-shell lg:grid lg:grid-cols-[280px_1fr]">';
    echo '<aside class="hidden lg:flex flex-col gap-6 p-6 border-r border-slate-800/70 bg-slate-950/55 backdrop-blur">';
    echo '<div class="glass-card p-4">';
    echo '<h1 class="text-xl font-semibold tracking-wide">Sports Borrow</h1>';
    echo '<p class="text-slate-400 text-sm mt-1">ระบบจัดการอุปกรณ์กีฬา</p>';
    echo '<div class="mt-3"><span class="chip">Online</span></div>';
    echo '</div>';
    echo '<nav class="glass-card p-3 space-y-2">';
    foreach ($links as $key => $meta) {
        [$href, $label, $badge] = $meta;
        $isActive = $active === $key;
        echo '<a class="nav-item ' . ($isActive ? 'active' : '') . '" href="' . $href . '">';
        echo '<span class="nav-badge">' . $badge . '</span><span>' . $label . '</span></a>';
    }
    echo '</nav>';
    echo '<div class="glass-card p-4 mt-auto">';
    echo '<p class="font-medium">' . $displayName . '</p>';
    echo '<p class="text-slate-400 text-sm mb-3">' . $role . '</p>';
    echo '<a href="/logout.php" class="inline-flex items-center rounded-lg px-3 py-2 bg-rose-500/20 border border-rose-400/35 text-rose-200 hover:bg-rose-500/30">ออกจากระบบ</a>';
    echo '</div></aside>';

    echo '<main class="p-4 md:p-6 lg:p-8">';
    echo '<div class="lg:hidden glass-card p-3 mb-4">';
    echo '<div class="flex items-center justify-between gap-3 mb-2">';
    echo '<p class="font-semibold">Sports Borrow</p><span class="chip">' . $displayName . '</span></div>';
    echo '<div class="flex gap-2 overflow-x-auto pb-1">';
    foreach ($links as $key => $meta) {
        [$href, $label] = $meta;
        $classes = $active === $key
            ? 'whitespace-nowrap px-3 py-2 rounded-lg text-sm bg-cyan-500/20 border border-cyan-400/40 text-cyan-200'
            : 'whitespace-nowrap px-3 py-2 rounded-lg text-sm bg-slate-800/60 border border-slate-700/60 text-slate-300';
        echo '<a class="' . $classes . '" href="' . $href . '">' . $label . '</a>';
    }
    echo '</div></div>';

    echo '<div class="flex flex-wrap items-center justify-between gap-3 mb-5">';
    echo '<h2 class="text-2xl md:text-3xl font-semibold tracking-tight">' . $pageTitle . '</h2>';
    echo '<span class="chip">Smart Sports Lab</span>';
    echo '</div>';
}

function renderLayoutEnd(): void
{
    echo '</main></div></body></html>';
}

