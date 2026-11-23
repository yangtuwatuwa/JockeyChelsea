<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../../classes/Loan.php';

$pdo = db();
$error = '';
if (!isset($_SESSION['return_tokens']) || !is_array($_SESSION['return_tokens'])) {
    $_SESSION['return_tokens'] = [];
}
foreach ($_SESSION['return_tokens'] as $token => $tokenData) {
    if (!is_array($tokenData) || ($tokenData['created_at'] ?? 0) < time() - 3600) {
        unset($_SESSION['return_tokens'][$token]);
    }
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verifyCsrf();
    try {
        $detail = postInt('detail_id', 1);
        $quantity = postInt('return_quantity', 1);
        $date = $_POST['returned_at'] ?? '';
        $dateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$dateValue || $dateValue->format('Y-m-d') !== $date) {
            throw new RuntimeException('Tanggal pengembalian tidak valid.');
        }
        $returnToken = $_POST['return_token'] ?? '';
        $tokenData = is_string($returnToken) ? ($_SESSION['return_tokens'][$returnToken] ?? null) : null;
        if (!is_array($tokenData) || (int) ($tokenData['detail_id'] ?? 0) !== $detail) {
            throw new RuntimeException('Permintaan pengembalian sudah digunakan. Muat ulang halaman.');
        }
        unset($_SESSION['return_tokens'][$returnToken]);
        (new Loan($pdo))->processReturn(
            $detail,
            $quantity,
            $date,
            $_POST['condition'] ?? '',
            postInt('extra_fine'),
            trim($_POST['note'] ?? '')
        );
        flash('success', 'Pengembalian berhasil diproses dan stok/denda diperbarui.');
        redirect('admin/returns/index.php');
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        $error = 'Database gagal memproses pengembalian. Silakan coba kembali.';
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log($exception->getMessage());
        $error = 'Pengembalian gagal diproses. Silakan coba kembali.';
    }
}

$details = (new Loan($pdo))->activeDetails();
$today = new DateTimeImmutable('today');
$pageTitle = 'Pengembalian Buku';
require __DIR__ . '/../../includes/header.php';
?>
<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
<div class="alert alert-info" role="note">
    Pilih jumlah dan kondisi buku yang dikembalikan. Buku baik menambah stok tersedia; buku rusak/hilang mengurangi stok total.
    Denda keterlambatan dihitung otomatis sebesar <?= rupiah(LATE_FINE_PER_DAY) ?> per hari per eksemplar.
</div>
<p class="required-note">* Wajib diisi. Untuk kondisi berbeda, proses jumlah setiap kondisi secara terpisah. Denda tambahan hanya untuk buku rusak/hilang, berupa total untuk jumlah yang diproses, bukan per eksemplar.</p>
<div class="card">
    <p class="table-scroll-hint return-scroll-hint">Geser tabel untuk melihat semua kolom.</p><div class="table-responsive" role="region" aria-label="Pengembalian buku" tabindex="0">
        <table class="table mb-0 return-table">
            <thead>
                <tr>
                    <th scope="col">Anggota</th>
                    <th scope="col">Buku</th>
                    <th scope="col">Dipinjam</th>
                    <th scope="col">Sudah kembali</th>
                    <th scope="col">Sisa</th>
                    <th scope="col">Tanggal pinjam</th>
                    <th scope="col">Jatuh tempo</th>
                    <th scope="col">Proses pengembalian</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($details as $detail):
                    $dueDate = new DateTimeImmutable($detail['due_at']);
                    $daysOverdue = (int) $dueDate->diff($today)->format('%r%a');
                    $remainingQuantity = (int) $detail['quantity'] - (int) $detail['returned_quantity'];
                    $returnToken = bin2hex(random_bytes(16));
                    $_SESSION['return_tokens'][$returnToken] = [
                        'detail_id' => (int) $detail['id'],
                        'created_at' => time(),
                    ];
                ?>
                    <tr>
                        <td data-label="Anggota"><?= e($detail['member_name']) ?></td>
                        <td data-label="Buku"><strong><?= e($detail['title']) ?></strong>
                            <div class="mt-1"><?= loanBadges(['status' => $detail['loan_status'], 'returned_quantity' => $detail['returned_quantity'], 'due_at' => $detail['due_at']]) ?></div>
                        </td>
                        <td data-label="Dipinjam"><?= (int) $detail['quantity'] ?></td>
                        <td data-label="Sudah kembali"><?= (int) $detail['returned_quantity'] ?></td>
                        <td data-label="Sisa"><?= $remainingQuantity ?></td>
                        <td data-label="Tanggal pinjam"><?= e(displayDate($detail['borrowed_at'])) ?></td>
                        <td data-label="Jatuh tempo">
                            <?= e(displayDate($detail['due_at'])) ?>
                            <div class="mt-1">
                                <?php if ($daysOverdue > 0): ?>
                                    <span class="badge text-bg-danger">Terlambat <?= $daysOverdue ?> hari</span>
                                <?php elseif ($daysOverdue === 0): ?>
                                    <span class="badge text-bg-warning">Jatuh tempo hari ini</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Belum jatuh tempo</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <form method="post" class="row g-2 return-form" aria-label="Pengembalian <?= e($detail['title']) ?> oleh <?= e($detail['member_name']) ?>"
                                  data-confirm="Proses pengembalian ini? Tindakan ini akan memperbarui status pinjaman, stok buku, dan denda bila berlaku.">
                                <?= csrfField() ?>
                                <input type="hidden" name="detail_id" value="<?= (int) $detail['id'] ?>">
                                <input type="hidden" name="return_token" value="<?= e($returnToken) ?>">
                                <div class="col-12 col-sm-5">
                                    <label class="form-label mb-1" for="admin-returns-index-return-quantity-<?= (int) $detail['id'] ?>">Jumlah kembali *</label>
                                    <input id="admin-returns-index-return-quantity-<?= (int) $detail['id'] ?>" type="number" name="return_quantity" class="form-control form-control-sm"
                                           min="1" max="<?= $remainingQuantity ?>" value="<?= $remainingQuantity ?>" required>
                                </div>
                                <div class="col-12 col-sm-7">
                                    <label class="form-label mb-1" for="admin-returns-index-condition-<?= (int) $detail['id'] ?>">Kondisi *</label>
                                    <select id="admin-returns-index-condition-<?= (int) $detail['id'] ?>" name="condition" class="form-select form-select-sm" required>
                                        <option value="baik">Baik</option>
                                        <option value="rusak">Rusak</option>
                                        <option value="hilang">Hilang</option>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label mb-1" for="admin-returns-index-returned-at-<?= (int) $detail['id'] ?>">Tanggal pengembalian *</label>
                                    <input id="admin-returns-index-returned-at-<?= (int) $detail['id'] ?>" type="date" name="returned_at" class="form-control form-control-sm"
                                           required max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" aria-label="Tanggal pengembalian">
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label mb-1" for="admin-returns-index-extra-fine-<?= (int) $detail['id'] ?>">Denda tambahan (Rp)</label>
                                    <input id="admin-returns-index-extra-fine-<?= (int) $detail['id'] ?>" type="number" min="0" max="10000000" name="extra_fine"
                                           class="form-control form-control-sm" value="0" aria-label="Denda tambahan" placeholder="Denda tambahan">
                                </div>
                                <div class="col-12">
                                    <label class="form-label mb-1" for="admin-returns-index-note-<?= (int) $detail['id'] ?>">Keterangan denda (opsional)</label>
                                    <input id="admin-returns-index-note-<?= (int) $detail['id'] ?>" name="note" class="form-control form-control-sm" placeholder="Keterangan denda (opsional)">
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-sm btn-primary">Simpan pengembalian</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$details): ?>
                    <tr><td colspan="8" class="empty-state">Tidak ada buku yang menunggu pengembalian.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
