<?php
require_once 'config.php';
redirect(empty($_SESSION['user']) ? 'login.php' : 'dashboard.php');
