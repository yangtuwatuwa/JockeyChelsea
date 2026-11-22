<?php
require_once __DIR__ . '/../config/settings.php';
function e(?string $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function url(string $path=''): string { return rtrim(BASE_URL,'/') . '/' . ltrim($path,'/'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function flash(string $type,string $message): void { $_SESSION['flash']=['type'=>$type,'message'=>$message]; }
function takeFlash(): ?array { $message=$_SESSION['flash']??null; unset($_SESSION['flash']); return $message; }
function rupiah(int|float $amount): string { return 'Rp' . number_format((float)$amount,0,',','.'); }
function postInt(string $key,int $min=0): int { $value=filter_input(INPUT_POST,$key,FILTER_VALIDATE_INT); return $value!==false&&$value!==null&&$value>=$min?$value:-1; }
