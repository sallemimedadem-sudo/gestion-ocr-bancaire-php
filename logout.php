<?php
require_once __DIR__ . '/config/config.php';
do_logout();
redirect('login.php');
