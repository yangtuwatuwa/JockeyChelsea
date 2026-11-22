<?php
class User {
 public function __construct(private PDO $pdo) {}
 public function login(string $identity,string $password): bool { $s=$this->pdo->prepare('SELECT id,name,username,email,password,role,status FROM users WHERE username=? OR email=? LIMIT 1');$s->execute([$identity,$identity]);$u=$s->fetch();if(!$u||$u['status']!=='aktif'||!password_verify($password,$u['password']))return false;unset($u['password']);session_regenerate_id(true);$_SESSION['user']=$u;return true; }
 public function members(string $search=''): array { $s=$this->pdo->prepare("SELECT id,name,nis,email,username,class_name,phone,status,created_at FROM users WHERE role='anggota' AND (name LIKE ? OR nis LIKE ? OR username LIKE ?) ORDER BY id DESC");$like='%'.$search.'%';$s->execute([$like,$like,$like]);return $s->fetchAll(); }
}
