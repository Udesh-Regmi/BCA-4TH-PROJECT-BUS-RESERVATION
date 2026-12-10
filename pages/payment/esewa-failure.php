<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';

error_log('eSewa Failure callback received.');

clearPendingReservation();

setAlert('Payment failed or was cancelled. Please try again.', 'danger');
redirect(BASE_URL . '/pages/public/viewbus.php');
