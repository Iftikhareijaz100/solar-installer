<?php
// Public, read-only: the small notice bar the owner can switch on from the admin.
require __DIR__ . '/_db.php';
header('Content-Type: application/json');
header('Cache-Control: public, max-age=60');
header('X-Content-Type-Options: nosniff');
$out = ['n' => null];
try {
    if (sr_db() && sr_setting('notice_on', '0') === '1' && sr_setting('notice_text', '') !== '') {
        $out['n'] = ['t' => sr_setting('notice_text'), 'l' => sr_setting('notice_link', ''), 'k' => sr_setting('notice_link_label', '')];
    }
} catch (Throwable $e) { /* serve "no notice" */ }
echo json_encode($out);
