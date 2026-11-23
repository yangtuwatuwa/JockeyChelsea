<?php
require_once __DIR__ . '/../config/settings.php';
function e(?string $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function url(string $path=''): string { return rtrim(BASE_URL,'/') . '/' . ltrim($path,'/'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function flash(string $type,string $message): void { $_SESSION['flash']=['type'=>$type,'message'=>$message]; }
function takeFlash(): ?array { $message=$_SESSION['flash']??null; unset($_SESSION['flash']); return $message; }
function rupiah(int|float $amount): string { return 'Rp' . number_format((float)$amount,0,',','.'); }
function postInt(string $key,int $min=0): int { $value=filter_input(INPUT_POST,$key,FILTER_VALIDATE_INT); return $value!==false&&$value!==null&&$value>=$min?$value:-1; }

function displayDate(?string $value, bool $withTime = false): string
{
    if (!$value) return '—';
    try {
        $date = new DateTimeImmutable($value);
    } catch (Exception $exception) {
        return '—';
    }
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return $date->format('d') . ' ' . $months[(int) $date->format('n') - 1] . ' ' . $date->format('Y') . ($withTime ? ' · ' . $date->format('H:i') : '');
}

function statusBadge(string $status): string
{
    $statuses = [
        'aktif' => ['success', 'Aktif'], 'nonaktif' => ['secondary', 'Nonaktif'],
        'dipinjam' => ['primary', 'Dipinjam'], 'selesai' => ['success', 'Dikembalikan'],
        'sebagian' => ['warning', 'Sebagian dikembalikan'], 'terlambat' => ['danger', 'Terlambat'],
        'belum_dibayar' => ['warning', 'Belum dibayar'], 'sudah_dibayar' => ['success', 'Sudah dibayar'],
        'baik' => ['success', 'Baik'], 'rusak' => ['warning', 'Rusak'], 'hilang' => ['danger', 'Hilang'],
        'tersedia' => ['success', 'Tersedia'], 'habis' => ['secondary', 'Stok habis'],
    ];
    [$color, $label] = $statuses[$status] ?? ['secondary', ucfirst(str_replace('_', ' ', $status))];
    return '<span class="badge text-bg-' . $color . '">' . e($label) . '</span>';
}

function loanBadges(array $loan): string
{
    if ($loan['status'] === 'selesai') return statusBadge('selesai');
    $partial = $loan['status'] === 'sebagian' || (int) ($loan['returned_quantity'] ?? 0) > 0;
    $late = $loan['due_at'] < date('Y-m-d');
    return '<div class="status-stack">' . statusBadge($partial ? 'sebagian' : ($late ? 'terlambat' : 'dipinjam'))
        . ($partial && $late ? statusBadge('terlambat') : '') . '</div>';
}

function loanBooks(array $loan): string
{
    if (empty($loan['items'])) return e($loan['books'] ?? '—');
    $html = '<ul class="loan-books">';
    foreach ($loan['items'] as $item) {
        $borrowed = (int) $item['quantity'];
        $returned = (int) $item['returned_quantity'];
        $html .= '<li><span>' . e($item['title']) . '</span><div class="small text-secondary">Dipinjam: ' . $borrowed
            . ' · Kembali: ' . $returned . ' · Sisa: ' . ($borrowed - $returned) . '</div></li>';
    }
    return $html . '</ul>';
}
