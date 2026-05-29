<?php
// config/layout.php
 
function renderHead(string $title = 'Halcon OMS'): void {
    $base = rootUrl('assets/css/style.css');
    echo "<!DOCTYPE html>\n";
    echo "<html lang=\"es\">\n";
    echo "<head>\n";
    echo "  <meta charset=\"UTF-8\">\n";
    echo "  <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n";
    echo "  <title>{$title} — Halcon OMS</title>\n";
    echo "  <link rel=\"stylesheet\" href=\"{$base}\">\n";
    echo "</head>\n";
    echo "<body>\n";
}
 
function renderSidebar(array $user, array $navItems): void {
    $rolLabel  = rolLabel($user['rol']);
    $nombre    = htmlspecialchars($user['nombre']);
    $logoutUrl = rootUrl('auth/logout.php');
 
    echo "<div class=\"app\">\n";
    echo "<nav class=\"sidebar\">\n";
    echo "  <div class=\"sidebar-brand\">\n";
    echo "    <div class=\"logo\">Halcon <span>OMS</span></div>\n";
    echo "    <div class=\"role-badge\">{$rolLabel}</div>\n";
    echo "  </div>\n";
    echo "  <div class=\"sidebar-nav\">\n";
 
    foreach ($navItems as $item) {
        if (isset($item['section'])) {
            echo "    <div class=\"nav-section\">{$item['section']}</div>\n";
        } else {
            $href   = rootUrl($item['href']);
            $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
            $active = (basename($script) === basename($item['href'])) ? ' active' : '';
            $icon   = $item['icon'];
            $label  = $item['label'];
            echo "    <a href=\"{$href}\" class=\"{$active}\">{$icon} {$label}</a>\n";
        }
    }
 
    echo "  </div>\n";
    echo "  <div class=\"sidebar-footer\">\n";
    echo "    <div class=\"user-name\">{$nombre}</div>\n";
    echo "    <div class=\"user-info\">{$rolLabel}</div>\n";
    echo "    <a href=\"{$logoutUrl}\" class=\"btn btn-outline btn-sm\" style=\"width:100%;margin-top:8px;justify-content:center;\">Cerrar sesión</a>\n";
    echo "  </div>\n";
    echo "</nav>\n";
    echo "<div class=\"main\">\n";
}
 
function renderTopbar(string $title, string $subtitle = ''): void {
    $sub = $subtitle ? "<div class=\"topbar-sub\">{$subtitle}</div>" : '';
    echo "<div class=\"topbar\">\n";
    echo "  <div>\n";
    echo "    <div class=\"topbar-title\">{$title}</div>\n";
    echo "    {$sub}\n";
    echo "  </div>\n";
    echo "</div>\n";
}
 
function renderFooter(): void {
    echo "</div></div></body></html>\n";
}
 
function icon(string $name): string {
    $icons = [
        'dashboard' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>',
        'orders'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>',
        'products'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/></svg>',
        'users'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>',
        'invoice'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>',
        'truck'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>',
        'upload'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>',
        'check'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>',
        'eye'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>',
        'plus'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>',
    ];
    return $icons[$name] ?? '';
}