<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

logout_user_session();
init_session();
$_SESSION['flash_success'] = 'Anda berhasil keluar dari akun Nusantara Plate.';

header('Location: login.php');
exit;
