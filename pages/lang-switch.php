<?php
/**
 * Language Switcher - DISABLED
 *
 * Language switching feature has been removed.
 * Site is now Indonesian only for better user experience.
 *
 * This file is kept for backward compatibility but does nothing.
 */

// Just redirect back to previous page
$redirect = $_SERVER['HTTP_REFERER'] ?? '/index.php';
header("Location: " . $redirect);
exit();
