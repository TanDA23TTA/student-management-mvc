<?php
// app/models/ClassModel.php
require_once __DIR__ . '/../../config/DataBase.php';
class ClassModel {
    public $class_code;
    public $class_name;
    public $major_code;
    private $db;
    public function __construct(DataBase $db) {
        $this->db = $db;
    }

    // ===== Phần có sẵn (giữ nguyên) =====
    public function all() {
        $pdo = $this->db->getConnection();
        $sql = "SELECT c.*, m.major_name 
                FROM classes c 
                JOIN majors m ON c.major_code = m.major_code 
                ORDER BY c.class_code ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    public function findById($class_code) {
        $pdo = $this->db->getConnection();
        $stmt = $pdo->prepare("SELECT * FROM classes WHERE class_code = :code LIMIT 1");
        $stmt->bindValue(':code', $class_code, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch();
    }

    // ===== Phần MỚI cho chức năng Quản lý lớp =====

    // Danh sách lớp kèm tên ngành và SỐ SINH VIÊN của từng lớp
    public function allWithCount() {
        $pdo = $this->db->getConnection();
        $sql = "SELECT c.*, m.major_name,
                       (SELECT COUNT(*) FROM students s WHERE s.class_code = c.class_code) AS student_count
                FROM classes c
                JOIN majors m ON c.major_code = m.major_code
                ORDER BY c.class_code ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Đếm số sinh viên đang thuộc một lớp (dùng để chặn xóa lớp còn sinh viên)
    public function countStudents($class_code) {
        $pdo = $this->db->getConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE class_code = :code");
        $stmt->bindValue(':code', $class_code, PDO::PARAM_STR);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    // Thêm lớp mới
    public function create($class_code, $class_name, $major_code) {
        $pdo = $this->db->getConnection();
        $sql = "INSERT INTO classes (class_code, class_name, major_code) VALUES (:code, :name, :major)";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':code',  $class_code,  PDO::PARAM_STR);
        $stmt->bindValue(':name',  $class_name,  PDO::PARAM_STR);
        $stmt->bindValue(':major', $major_code,  PDO::PARAM_STR);
        return $stmt->execute();
    }

    // Cập nhật tên lớp và ngành (mã lớp là khóa chính nên không cho sửa)
    public function update($class_code, $class_name, $major_code) {
        $pdo = $this->db->getConnection();
        $sql = "UPDATE classes SET class_name = :name, major_code = :major WHERE class_code = :code";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':code',  $class_code,  PDO::PARAM_STR);
        $stmt->bindValue(':name',  $class_name,  PDO::PARAM_STR);
        $stmt->bindValue(':major', $major_code,  PDO::PARAM_STR);
        return $stmt->execute();
    }

    // Xóa lớp
    public function delete($class_code) {
        $pdo = $this->db->getConnection();
        $stmt = $pdo->prepare("DELETE FROM classes WHERE class_code = :code");
        $stmt->bindValue(':code', $class_code, PDO::PARAM_STR);
        return $stmt->execute();
    }
}
