<?php
function csrfToken(): string { if(empty($_SESSION['csrf_token']))$_SESSION['csrf_token']=bin2hex(random_bytes(32));return $_SESSION['csrf_token']; }
function verifyCsrf(): void { $sessionToken=$_SESSION['csrf_token']??null;$submittedToken=$_POST['csrf_token']??null;if(($_SERVER['REQUEST_METHOD'] ?? 'GET')==='POST'&&(!is_string($sessionToken)||!is_string($submittedToken)||!hash_equals($sessionToken,$submittedToken))){http_response_code(419);exit('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');} }
function csrfField(): string { return '<input type="hidden" name="csrf_token" value="'.htmlspecialchars(csrfToken(),ENT_QUOTES,'UTF-8').'">'; }
