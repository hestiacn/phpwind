<?php
// 开启调试模式
// 调试模式 - 显示所有错误
// =====================================================
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
// =====================================================

require './src/wekit.php';
Wekit::run('phpwind');