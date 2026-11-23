<?php
class Loan
{
    public function __construct(private PDO $pdo) {}

    public function createLoan(int $userId, array $cart): int
    {
        if (!$cart) throw new RuntimeException('Daftar peminjaman masih kosong.');
        $this->pdo->beginTransaction();
        try {
            $member = $this->pdo->prepare("SELECT status FROM users WHERE id=? AND role='anggota' FOR UPDATE");
            $member->execute([$userId]);
            if ($member->fetchColumn() !== 'aktif') throw new RuntimeException('Akun anggota tidak aktif.');
            $active = $this->pdo->prepare("SELECT COALESCE(SUM(ld.quantity-ld.returned_quantity),0) FROM loan_details ld JOIN loans l ON l.id=ld.loan_id WHERE l.user_id=? AND l.status='aktif'");
            $active->execute([$userId]);
            $requested = array_sum($cart);
            if ((int)$active->fetchColumn() + $requested > MAX_BORROW_ITEMS) throw new RuntimeException('Batas pinjaman aktif maksimal ' . MAX_BORROW_ITEMS . ' buku.');
            $create = $this->pdo->prepare("INSERT INTO loans(user_id,borrowed_at,due_at,status) VALUES(?,CURDATE(),DATE_ADD(CURDATE(), INTERVAL " . (int)LOAN_DAYS . " DAY),'aktif')");
            $create->execute([$userId]);
            $loanId = (int)$this->pdo->lastInsertId();
            $lock = $this->pdo->prepare('SELECT available_stock,title FROM books WHERE id=? FOR UPDATE');
            $detail = $this->pdo->prepare('INSERT INTO loan_details(loan_id,book_id,quantity) VALUES(?,?,?)');
            $update = $this->pdo->prepare('UPDATE books SET available_stock=available_stock-? WHERE id=? AND available_stock>=?');
            foreach ($cart as $bookId => $quantity) {
                $bookId = (int)$bookId; $quantity = (int)$quantity;
                if ($bookId < 1 || $quantity < 1) throw new RuntimeException('Jumlah buku tidak valid.');
                $lock->execute([$bookId]); $book = $lock->fetch();
                if (!$book || $book['available_stock'] < $quantity) throw new RuntimeException('Stok buku "' . ($book['title'] ?? '') . '" tidak mencukupi.');
                $detail->execute([$loanId, $bookId, $quantity]);
                $update->execute([$quantity, $bookId, $quantity]);
                if (!$update->rowCount()) throw new RuntimeException('Stok berubah. Silakan coba kembali.');
            }
            $this->pdo->commit(); return $loanId;
        } catch (Throwable $error) { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); throw $error; }
    }

    public function activeDetails(): array
    {
        return $this->pdo->query("SELECT ld.*,l.user_id,l.borrowed_at,l.due_at,l.status loan_status,u.name member_name,b.title FROM loan_details ld JOIN loans l ON l.id=ld.loan_id JOIN users u ON u.id=l.user_id JOIN books b ON b.id=ld.book_id WHERE ld.returned_quantity<ld.quantity ORDER BY l.due_at,l.id")->fetchAll();
    }

    public function processReturn(int $detailId, int $returnQuantity, string $returnDate, string $condition, int $extraFine, string $note): void
    {
        if ($returnQuantity < 1) throw new RuntimeException('Jumlah buku yang dikembalikan harus lebih dari nol.');
        if (!in_array($condition, ['baik','rusak','hilang'], true)) throw new RuntimeException('Kondisi buku tidak valid.');
        if ($extraFine < 0 || $extraFine > 10000000) throw new RuntimeException('Nominal denda tambahan tidak valid.');
        if ($condition === 'baik' && $extraFine > 0) throw new RuntimeException('Denda tambahan hanya dapat diberikan untuk buku rusak atau hilang.');
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT ld.*,l.id loan_id,l.borrowed_at,l.due_at,l.status loan_status,b.id book_id,b.title FROM loan_details ld JOIN loans l ON l.id=ld.loan_id JOIN books b ON b.id=ld.book_id WHERE ld.id=? FOR UPDATE');
            $stmt->execute([$detailId]); $row = $stmt->fetch();
            if (!$row || $row['loan_status'] !== 'aktif' || (int)$row['returned_quantity'] >= (int)$row['quantity']) throw new RuntimeException('Peminjaman ini sudah dikembalikan atau tidak ditemukan.');
            if ($returnDate < $row['borrowed_at'] || $returnDate > date('Y-m-d')) throw new RuntimeException('Tanggal pengembalian harus berada setelah tanggal pinjam dan tidak boleh di masa depan.');
            $remainingQuantity = (int)$row['quantity'] - (int)$row['returned_quantity'];
            if ($returnQuantity > $remainingQuantity) throw new RuntimeException('Jumlah pengembalian melebihi sisa buku yang dipinjam.');
            $bookLock = $this->pdo->prepare('SELECT total_stock,available_stock FROM books WHERE id=? FOR UPDATE'); $bookLock->execute([$row['book_id']]); $stock=$bookLock->fetch();
            if ($condition === 'baik') { $u=$this->pdo->prepare('UPDATE books SET available_stock=available_stock+? WHERE id=?'); $u->execute([$returnQuantity,$row['book_id']]); }
            else { if ($stock['total_stock'] < $returnQuantity) throw new RuntimeException('Stok total buku tidak konsisten.'); $u=$this->pdo->prepare('UPDATE books SET total_stock=total_stock-? WHERE id=?');$u->execute([$returnQuantity,$row['book_id']]); }
            $up=$this->pdo->prepare('UPDATE loan_details SET returned_quantity=returned_quantity+?,returned_at=?,book_condition=? WHERE id=? AND returned_quantity=? AND returned_quantity+?<=quantity');
            $up->execute([$returnQuantity,$returnDate,$condition,$detailId,(int)$row['returned_quantity'],$returnQuantity]);
            if(!$up->rowCount())throw new RuntimeException('Pengembalian sudah diproses.');
            $due = new DateTimeImmutable($row['due_at']); $returned = new DateTimeImmutable($returnDate); $lateDays = max(0, (int)$due->diff($returned)->format('%r%a'));
            if ($lateDays > 0) { $f=$this->pdo->prepare("INSERT INTO fines(loan_detail_id,type,amount,description) VALUES(?,'terlambat',?,?)");$f->execute([$detailId,$lateDays*LATE_FINE_PER_DAY*$returnQuantity,"Terlambat $lateDays hari × $returnQuantity buku"]); }
            if ($condition !== 'baik' && $extraFine > 0) { $f=$this->pdo->prepare('INSERT INTO fines(loan_detail_id,type,amount,description) VALUES(?,?,?,?)');$f->execute([$detailId,$condition,$extraFine,$note ?: 'Denda kondisi buku']); }
            $remaining=$this->pdo->prepare('SELECT COUNT(*) FROM loan_details WHERE loan_id=? AND returned_quantity<quantity');$remaining->execute([$row['loan_id']]);
            if (!(int)$remaining->fetchColumn()) { $done=$this->pdo->prepare("UPDATE loans SET status='selesai',returned_at=? WHERE id=?");$done->execute([$returnDate,$row['loan_id']]); }
            $this->pdo->commit();
        } catch(Throwable $error) { if($this->pdo->inTransaction())$this->pdo->rollBack();throw $error; }
    }

    public function history(?int $userId=null): array
    {
        $sql = "SELECT l.*,u.name member_name,(SELECT GROUP_CONCAT(CONCAT(b.title,' × ',ld.quantity) ORDER BY b.title SEPARATOR ', ') FROM loan_details ld JOIN books b ON b.id=ld.book_id WHERE ld.loan_id=l.id) books,COALESCE((SELECT SUM(f.amount) FROM fines f JOIN loan_details x ON x.id=f.loan_detail_id WHERE x.loan_id=l.id),0) total_fine FROM loans l JOIN users u ON u.id=l.user_id";
        $params=[]; if($userId){$sql.=' WHERE l.user_id=?';$params[]=$userId;}$sql.=' ORDER BY l.id DESC';$stmt=$this->pdo->prepare($sql);$stmt->execute($params);$loans=$stmt->fetchAll();
        if (!$loans) return $loans;
        $placeholders = implode(',', array_fill(0, count($loans), '?'));
        $details = $this->pdo->prepare("SELECT ld.loan_id,ld.quantity,ld.returned_quantity,b.title FROM loan_details ld JOIN books b ON b.id=ld.book_id WHERE ld.loan_id IN ($placeholders) ORDER BY b.title,ld.id");
        $details->execute(array_column($loans, 'id'));
        $itemsByLoan = [];
        foreach ($details->fetchAll() as $item) $itemsByLoan[$item['loan_id']][] = $item;
        foreach ($loans as &$loan) {
            $loan['items'] = $itemsByLoan[$loan['id']] ?? [];
            $loan['returned_quantity'] = array_sum(array_column($loan['items'], 'returned_quantity'));
        }
        unset($loan);
        return $loans;
    }
}
