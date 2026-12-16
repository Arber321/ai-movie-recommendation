<?php
// ====================================================================
// logout.php  —  DALJA NGA LLOGARIA
// ====================================================================
// Nuk ka HTML këtu: shkatërron sesionin dhe të çon te ballina.
require_once __DIR__ . '/includes/functions.php';

$_SESSION = [];          // fshin të gjitha të dhënat e sesionit
session_destroy();       // shkatërron vetë sesionin

session_start();         // e nisim një sesion të ri vetëm për mesazhin
set_flash('success', 'U ç\'kyçe me sukses.');
redirect('index.php');
