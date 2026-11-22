<?php
class Fine { public function __construct(private PDO $pdo) {} public function all(): array { return $this->pdo->query('SELECT f.*,u.name member_name,b.title book_title FROM fines f JOIN loan_details ld ON ld.id=f.loan_detail_id JOIN loans l ON l.id=ld.loan_id JOIN users u ON u.id=l.user_id JOIN books b ON b.id=ld.book_id ORDER BY f.id DESC')->fetchAll(); } }
