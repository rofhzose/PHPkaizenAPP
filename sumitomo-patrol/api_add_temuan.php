<!-- <?php
// Mengizinkan aplikasi dari luar (Android) untuk mengakses API ini
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

include 'config.php';

// Memastikan data dikirim menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Menangkap data teks dari Android
    $cat_id = intval($_POST['category_id']);
    $loc_id = intval($_POST['location_id']);
    $finding_type = mysqli_real_escape_string($conn, $_POST['finding_type']);
    $sec_id = intval($_POST['pic_section_id']);
    $problem = mysqli_real_escape_string($conn, $_POST['problem_description']);
    $due_date = mysqli_real_escape_string($conn, $_POST['due_date']);
    $patrol_pic = mysqli_real_escape_string($conn, $_POST['patrol_pic'] ?? '');
    $date = date('Y-m-d'); // Tanggal report otomatis hari ini

    // Menangkap dan menyimpan file foto dari Android
    $photo_path = "NULL";
    if (isset($_FILES["photo"]) && $_FILES["photo"]["error"] == 0) {
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        
        $filename = time() . "_android_" . basename($_FILES["photo"]["name"]);
        if (move_uploaded_file($_FILES["photo"]["tmp_name"], $target_dir . $filename)) {
            $photo_path = "'$filename'";
        }
    }

    // Memasukkan data ke Database
    $sql = "INSERT INTO patrol_findings (category_id, location_id, finding_type, pic_section_id, patrol_pic, problem_description, status, due_date, created_at, photo) 
            VALUES ($cat_id, $loc_id, '$finding_type', $sec_id, '$patrol_pic', '$problem', 'Open', '$due_date', '$date', $photo_path)";

    if (mysqli_query($conn, $sql)) {
        // Balasan jika sukses
        echo json_encode(["status" => "success", "message" => "Temuan berhasil dikirim dari Android!"]);
    } else {
        // Balasan jika gagal
        echo json_encode(["status" => "error", "message" => mysqli_error($conn)]);
    }

} else {
    echo json_encode(["status" => "error", "message" => "Hanya menerima metode POST"]);
}
?> -->