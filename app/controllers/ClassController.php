<?php
// app/controllers/ClassController.php
require_once __DIR__ . '/../../config/DataBase.php';
require_once __DIR__ . '/../models/ClassModel.php';
require_once __DIR__ . '/../models/MajorModel.php';
class ClassController {
    private $db;
    private $classModel;
    private $majorModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        // Chưa đăng nhập thì chuyển về trang đăng nhập
        if (!isset($_SESSION['user'])) {
            header("Location: index.php?action=login");
            exit();
        }
        $this->db = new DataBase();
        $this->classModel = new ClassModel($this->db);
        $this->majorModel = new MajorModel($this->db);
    }

    // Phân quyền: chỉ admin mới được thêm / sửa / xóa lớp
    private function requireAdmin() {
        if ($_SESSION['user']['role'] !== 'admin') {
            die("<h3 style='color:red; text-align:center;'>Truy cập bị từ chối: Bạn không có quyền thực hiện chức năng này!</h3>");
        }
    }

    // Hiển thị danh sách lớp (user nào đăng nhập cũng xem được)
    public function index() {
        $list    = $this->classModel->allWithCount();
        $classes = $this->classModel->all();          // dùng cho sidebar
        // Lấy thông báo (flash message) do create/edit/delete để lại, đọc xong thì xóa
        $success = isset($_SESSION['flash_success']) ? $_SESSION['flash_success'] : '';
        $error   = isset($_SESSION['flash_error'])   ? $_SESSION['flash_error']   : '';
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);
        require_once __DIR__ . '/../views/classes/index.php';
    }

    // Thêm lớp mới
    public function create() {
        $this->requireAdmin();
        $error  = '';
        $majors = $this->majorModel->all();
        $old    = ['class_code' => '', 'class_name' => '', 'major_code' => ''];   // giữ lại dữ liệu đã nhập khi có lỗi
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['class_code'] = strtoupper(trim($_POST['class_code']));
            $old['class_name'] = trim($_POST['class_name']);
            $old['major_code'] = trim($_POST['major_code']);

            if ($old['class_code'] === '' || $old['class_name'] === '' || $old['major_code'] === '') {
                $error = "Vui lòng nhập đầy đủ thông tin!";
            } elseif (!preg_match('/^[A-Z0-9]{1,15}$/', $old['class_code'])) {
                $error = "Mã lớp chỉ gồm chữ cái không dấu và chữ số, tối đa 15 ký tự!";
            } elseif (!in_array($old['major_code'], array_column($majors, 'major_code'), true)) {
                $error = "Ngành đã chọn không hợp lệ!";
            } elseif ($this->classModel->findById($old['class_code'])) {
                $error = "Mã lớp này đã tồn tại!";
            } else {
                try {
                    $this->classModel->create($old['class_code'], $old['class_name'], $old['major_code']);
                    $_SESSION['flash_success'] = "Đã thêm lớp " . $old['class_code'] . " thành công!";
                    header("Location: index.php?action=classes");
                    exit();
                } catch (PDOException $e) {
                    $error = "Thêm lớp thất bại: " . $e->getMessage();
                }
            }
        }
        require_once __DIR__ . '/../views/classes/create.php';
    }

    // Sửa lớp (id = mã lớp)
    public function edit($id) {
        $this->requireAdmin();
        $class = $this->classModel->findById($id);
        if (!$class) {
            header("Location: index.php?action=classes");
            exit();
        }
        $error  = '';
        $majors = $this->majorModel->all();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $class['class_name'] = trim($_POST['class_name']);
            $class['major_code'] = trim($_POST['major_code']);

            if ($class['class_name'] === '' || $class['major_code'] === '') {
                $error = "Vui lòng nhập đầy đủ thông tin!";
            } elseif (!in_array($class['major_code'], array_column($majors, 'major_code'), true)) {
                $error = "Ngành đã chọn không hợp lệ!";
            } else {
                try {
                    $this->classModel->update($class['class_code'], $class['class_name'], $class['major_code']);
                    $_SESSION['flash_success'] = "Đã cập nhật lớp " . $class['class_code'] . " thành công!";
                    header("Location: index.php?action=classes");
                    exit();
                } catch (PDOException $e) {
                    $error = "Cập nhật thất bại: " . $e->getMessage();
                }
            }
        }
        require_once __DIR__ . '/../views/classes/edit.php';
    }

    // Xóa lớp (id = mã lớp). Không cho xóa nếu lớp còn sinh viên.
    public function delete($id) {
        $this->requireAdmin();
        $class = $this->classModel->findById($id);
        if (!$class) {
            header("Location: index.php?action=classes");
            exit();
        }
        $count = $this->classModel->countStudents($id);
        if ($count > 0) {
            // CSDL đặt ON DELETE CASCADE: nếu cứ xóa lớp thì toàn bộ sinh viên của lớp cũng mất, nên phải chặn lại
            $_SESSION['flash_error'] = "Không thể xóa lớp " . $id . " vì lớp còn " . $count . " sinh viên. Hãy chuyển hoặc xóa các sinh viên trước!";
        } else {
            $this->classModel->delete($id);
            $_SESSION['flash_success'] = "Đã xóa lớp " . $id . " thành công!";
        }
        header("Location: index.php?action=classes");
        exit();
    }
}
