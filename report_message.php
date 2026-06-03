<?php
require 'init.php';
require 'chat_utils.php';
require_once 'src/Http/Controllers/ReportMessageController.php';

ReportMessageController::handle($pdo);
