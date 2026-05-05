<?php
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();
session_unset();
session_destroy();
redirect(BASE_URL . '/index.php');
