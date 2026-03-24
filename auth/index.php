<?php
// Redirect auth index to login page
header('Location: ' . dirname($_SERVER['REQUEST_URI']) . '/login');
exit;