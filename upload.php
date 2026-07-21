<?php
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = trim($_POST['title']);
    $desc = trim($_POST['desc']);
    $sourceType = $_POST['sourceType'];
    
    $targetDir = "uploads/";
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $imageName = "";

    // JIKA UPLOAD DARI FAIL
    if ($sourceType === 'file' && isset($_FILES['fileInput']) && $_FILES['fileInput']['error'] == 0) {
        $ext = pathinfo($_FILES['fileInput']['name'], PATHINFO_EXTENSION);
        $imageName = time() . '_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['fileInput']['tmp_name'], $targetDir . $imageName);
    } 
    // JIKA TANGKAP DARI KAMERA (BASE64)
    elseif ($sourceType === 'camera' && !empty($_POST['cameraData'])) {
        $imgData = $_POST['cameraData'];
        $imgData = str_replace('data:image/png;base64,', '', $imgData);
        $imgData = str_replace(' ', '+', $imgData);
        $data = base64_decode($imgData);

        $imageName = time() . '_' . uniqid() . '.png';
        file_put_contents($targetDir . $imageName, $data);
    }

    // SIMPAN KE DATABASE
    if (!empty($imageName)) {
        $stmt = $conn->prepare("INSERT INTO photos (title, description, image_path) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $title, $desc, $imageName);
        
        if ($stmt->execute()) {
            header("Location: index.php?status=success");
            exit();
        } else {
            echo "Ralat Database: " . $conn->error;
        }
        $stmt->close();
    } else {
        header("Location: index.php?status=error");
        exit();
    }
}
?>