<?php
class Book {
 public function __construct(private PDO $pdo) {}
 public function all(string $search='',int $category=0): array { $sql='SELECT b.*,c.name category_name FROM books b JOIN categories c ON c.id=b.category_id WHERE (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)';$p=array_fill(0,3,'%'.$search.'%');if($category>0){$sql.=' AND b.category_id=?';$p[]=$category;}$sql.=' ORDER BY b.created_at DESC';$s=$this->pdo->prepare($sql);$s->execute($p);return $s->fetchAll(); }
 public function get(int $id): ?array { $s=$this->pdo->prepare('SELECT b.*,c.name category_name FROM books b JOIN categories c ON c.id=b.category_id WHERE b.id=?');$s->execute([$id]);return $s->fetch()?:null; }
}
