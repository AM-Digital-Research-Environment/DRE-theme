<?php
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/ThemeView.php';
$view = new ThemeTestView();
$site = new class($argv[1] ?? 'amira') {
    public function __construct(private string $slug) {}
    public function slug(): string { return $this->slug; }
    public function url(): string { return $this->slug === 'amira' ? '/amira/' : '/'; }
    public function title(): string { return 'Africa Multiple Interactive Research Atlas (AMIRA)'; }
};
if ($site->slug() === 'icdl') {
    $view->themeSettings = [
        'footer_title' => 'ICDL Bibliographic Database',
        'footer_site_info' => '<p>Browse the bibliography by author, editor or subject.</p>',
        'footer_links_heading' => 'Browse',
        'footer_links' => "Bibliography | bibliography\nAuthors and editors | people\nSubjects | subjects",
        'footer_show_institutions' => '0',
        'social_cluster_accounts' => '0',
    ];
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>Footer fixture</title></head>
<body><?php echo $view->render('common/footer', ['site' => $site]); ?></body></html>
