<?php

error_reporting(E_ALL);
ini_set('display_errors', 'on');
session_start();

require 'connect.php';
require_once 'functions.php';

$url = $_SERVER['REQUEST_URI'];
$file_path = __DIR__ . $url;

if (is_file($file_path)) {
    return false;
}

$page = resolveRoute($url, $link);


echo renderLayout($page);
