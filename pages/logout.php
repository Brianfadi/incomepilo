<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::logout();
redirect(site_url('/pages/login.php'));
