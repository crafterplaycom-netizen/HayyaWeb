<?php
require_once '../init.php';
session_destroy();
header("Location: " . BASE_PATH . "/home?msg=logged_out");
exit;
