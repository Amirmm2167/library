<?php
require_once __DIR__ . '/src/core/config.php';
require_once __DIR__ . '/src/core/Database.php';
require_once __DIR__ . '/src/core/Auth.php';
require_once __DIR__ . '/src/helpers/functions.php';
require_once __DIR__ . '/src/models/User.php';
require_once __DIR__ . '/src/models/Book.php';
require_once __DIR__ . '/src/models/Loan.php';
require_once __DIR__ . '/src/models/Reservation.php';
require_once __DIR__ . '/src/models/Wallet.php';

Auth::start();
