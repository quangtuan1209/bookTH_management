<?php
require_once('config/database.php'); 
require_once('includes/functions.php');
logout();
redirect(BASE_URL . '/login.php');
