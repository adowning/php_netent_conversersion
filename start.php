#!/usr/bin/env php
<?php
chdir(__DIR__);
require_once __DIR__ . '/vendor/autoload.php';
support\App::run();

require_once __DIR__ . '/app/FileMonitor.php';

// Start the FileMonitor
FileMonitor::run();
