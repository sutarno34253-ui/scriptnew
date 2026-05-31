<?php
require __DIR__ . '/../app/config/mainconfig.php';
logout();
exit(header("Location: " . base_url('auth/login')));
