<?php
require_once 'includes/functions.php';
redirect(empty($_SESSION['user_id']) ? 'login.php' : 'dashboard.php');
