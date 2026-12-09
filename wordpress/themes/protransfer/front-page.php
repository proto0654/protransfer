<?php
/**
 * Homepage and legal documents, rendered by PHP.
 *
 * The landing used to be a static Vite HTML file patched by regex. Templates
 * now own the markup so crawlers and AI agents receive the full content
 * without executing JavaScript.
 */
if (!defined('ABSPATH')) {
    exit;
}

$is_lab = isset($_GET['pt_calc_debug']);
if ($is_lab && !current_user_can('manage_options')) {
    wp_die('Недостаточно прав для просмотра отладки калькулятора.', '', ['response' => 403]);
}
if ($is_lab) {
    nocache_headers();
}
$is_legal = !$is_lab && isset($_GET['pt_legal']);

if (!function_exists('pt_site_payload')) {
    get_header();
    ?>
    <main class="site-content">
      <p style="letter-spacing:.12em;text-transform:uppercase;font-size:.75rem;opacity:.6;margin-bottom:.5rem">Про Трансфер</p>
      <h1 style="font-size:2rem;line-height:1.2;margin:0 0 1rem">Стейджинг WordPress</h1>
      <p style="margin:0 0 1.5rem;opacity:.8">Плагин <code>pt-core</code> не активирован — лендинг недоступен.</p>
      <p><a href="<?php echo esc_url(admin_url()); ?>">Админка</a></p>
    </main>
    <?php
    get_footer();
    return;
}

require_once __DIR__ . '/landing/helpers.php';
$data = pt_site_payload();

status_header(200);
header('Content-Type: text/html; charset=utf-8');

ob_start();
if ($is_legal) {
    require __DIR__ . '/landing/legal.php';
} else {
    require __DIR__ . '/landing/home.php';
}
$html = (string) ob_get_clean();

if ($is_lab) {
    $lab = __DIR__ . '/calculator-lab.php';
    if (!is_readable($lab)) {
        wp_die('Страница проверки калькулятора недоступна.', '', ['response' => 503]);
    }
    ob_start();
    require $lab;
    $diagnostics = (string) ob_get_clean();
    $html = str_replace('</main>', $diagnostics . '</main>', $html);
    $html = preg_replace('~<body\b~', '<body class="pt-calculator-lab"', $html, 1);
    $html = str_replace('</head>', '<script>window.ptCalculatorLab = true;</script><style>body.pt-calculator-lab>header,body.pt-calculator-lab>footer,body.pt-calculator-lab #wpadminbar,body.pt-calculator-lab main>section:not(#calculator){display:none!important}body.pt-calculator-lab #calculator{margin:0!important;padding:20px 0}body.pt-calculator-lab{background:#f4f5f7}</style></head>', $html);
}

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates escape their own output
echo $html;
