<?php
class Category { public function __construct(private PDO $pdo) {} public function all(): array { return $this->pdo->query('SELECT c.*,(SELECT COUNT(*) FROM books b WHERE b.category_id=c.id) book_count FROM categories c ORDER BY c.name')->fetchAll(); } }
