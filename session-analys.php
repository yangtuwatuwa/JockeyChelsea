<?php
session_start();

$_SESSION['test'] = ($_SESSION['test'] ?? 0) + 1;

echo "Session ID: " . session_id() . "<br>";
echo "Session counter: " . $_SESSION['test'];