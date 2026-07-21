<?php
// 1. MESTI ada session_start() di baris PERTAMA sekali!
session_start(); 
include 'db.php';

// 2. Jika belum login, barulah tendang ke login.php
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 3. Kod untuk SIMPAN GAMBAR (Hanya jalan bila borang dihantar/tekan button save)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_photo'])) {
    $title       = trim($_POST['title']);
    $description = trim($_POST['description']);
    $filename    = '';

    // Semak jika fail dimuat naik melalui pilihan File Upload
    if (!empty($_FILES['photo_file']['name'])) {
        $filename = time() . '_' . $_FILES['photo_file']['name'];
        move_uploaded_file($_FILES['photo_file']['tmp_name'], 'uploads/' . $filename);
    } 
    // Semak jika fail diambil melalui Webcam
    else if (!empty($_POST['webcam_image'])) {
        $imgData  = $_POST['webcam_image'];
        $imgData  = str_replace('data:image/jpeg;base64,', '', $imgData);
        $imgData  = str_replace(' ', '+', $imgData);
        $data     = base64_decode($imgData);
        $filename = time() . '_webcam.jpg';
        file_put_contents('uploads/' . $filename, $data);
    }

    // Simpan ke database jika gambar wujud
    if (!empty($filename)) {
        $stmt = $conn->prepare("INSERT INTO photos (user_id, title, description, image_path) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $user_id, $title, $description, $filename);
        $stmt->execute();
        $stmt->close();

        header("Location: index.php");
        exit();
    }
}

// 4. Ambil gambar yang dipunya oleh user yang login sahaja
$result = $conn->query("SELECT * FROM photos WHERE user_id = '$user_id' ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Photo Gallery Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="style.css">

    <!-- Link PWA Manifest -->
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#ffc107">
</head>
<body>

<div class="container my-5">
    
    <!-- ========================================== -->
    <!-- HEADER BAR (📸 GALERI SAYA & LOGOUT)       -->
    <!-- ========================================== -->
    <div class="d-flex justify-content-between align-items-center mb-4 p-3 rounded-4 shadow-sm" style="background: rgba(255, 255, 255, 0.08); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.1);">
        <h3 class="fw-bold mb-0 text-warning">📸 Galeri Saya</h3>
        
        <div class="d-flex align-items-center gap-3">
            <!-- Pilihan: Papar Nama User kalau nak -->
            <span class="text-white d-none d-md-inline">Hai, <strong class="text-warning"><?php echo htmlspecialchars($_SESSION['username']); ?></strong>! 👋</span>
            <a href="logout.php" class="btn btn-outline-danger btn-sm px-3 rounded-pill fw-bold">Logout</a>
        </div>
    </div>
        
    <?php if (isset($_GET['status']) && $_GET['status'] == 'success'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            Gambar berjaya disimpan ke database (˶˃ ᵕ ˂˶)!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        
        <!-- BAHAGIAN KIRI: FORM & KAMERA REAL-TIME -->
        <div class="col-lg-5 mb-4">
            <div class="form-box p-4 rounded-4 shadow">
                <h3 class="mb-4 fw-bold text-primary">Tambah Gambar</h3>
                
                <form action="upload.php" method="POST" enctype="multipart/form-data" id="uploadForm">
                    <input type="hidden" name="sourceType" id="sourceTypeInput" value="file">
                    <input type="hidden" name="cameraData" id="cameraDataInput">

                    <!-- Tajuk Gambar -->
                    <div class="mb-3">
                        <label class="form-label text-light fw-semibold">Tajuk Gambar</label>
                        <input type="text" name="title" class="form-control custom-input" placeholder="Cth: Percutian Pantai" required>
                    </div>

                    <!-- Penerangan -->
                    <div class="mb-3">
                        <label class="form-label text-light fw-semibold">Kategori / Penerangan</label>
                        <textarea name="desc" class="form-control custom-input" rows="2" placeholder="Cth: Gambar kenangan di Langkawi"></textarea>
                    </div>

                    <!-- Mod Upload -->
                    <div class="mb-3">
                        <label class="form-label text-light fw-semibold">Sumber Gambar</label>
                        <div class="btn-group w-100 mb-3" role="group">
                            <input type="radio" class="btn-check" name="sourceToggle" id="fileOption" checked>
                            <label class="btn btn-outline-primary" for="fileOption"><i class="fa-solid fa-upload me-1"></i> Upload Fail</label>

                            <input type="radio" class="btn-check" name="sourceToggle" id="cameraOption">
                            <label class="btn btn-outline-primary" for="cameraOption"><i class="fa-solid fa-camera me-1"></i> Tangkap Gambar</label>
                        </div>
                    </div>

                    <!-- SECTION 1: UPLOAD FAIL -->
                    <div id="fileSection" class="mb-4">
                        <label class="form-label text-light fw-semibold">Pilih Fail</label>
                        <input type="file" name="fileInput" id="fileInput" class="form-control custom-input" accept="image/*">
                    </div>

                    <!-- SECTION 2: KAMERA REALTIME -->
                    <div id="cameraSection" class="mb-4 d-none">
                        <div class="camera-container text-center mb-2">
                            <video id="webcam" autoplay playsinline class="rounded w-100 border border-secondary" style="max-height: 200px; object-fit: cover;"></video>
                            <canvas id="canvas" class="d-none"></canvas>
                        </div>
                        <button type="button" id="snapBtn" class="btn btn-warning w-100 fw-bold mb-2">
                            <i class="fa-solid fa-circle-dot me-1"></i> Ambil Gambar
                        </button>
                        <div id="snapPreviewContainer" class="d-none text-center">
                            <small class="text-success d-block mb-1">✓ Gambar sedia untuk disimpan!</small>
                            <img id="snapPreview" class="img-thumbnail" style="max-height: 120px;" alt="Snap Preview">
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-primary w-100 fw-bold py-2 mt-2">Simpan Gambar</button>
                </form>
            </div>
        </div>

        <!-- BAHAGIAN KANAN: GALERI GAMBAR -->
        <div class="col-lg-7">
            <div class="gallery-box p-4 rounded-4 shadow">
                <h3 class="mb-4 fw-bold text-warning">Galeri Gambar</h3>
                
                <?php if (isset($_GET['status']) && $_GET['status'] == 'deleted'): ?>
                    <div id="autoAlert" class="alert alert-danger alert-dismissible fade show" role="alert">
                        Gambar berjaya dipadam(╥﹏╥)!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row g-3">
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <div class="col-md-6">
                                <div class="card bg-dark text-white border-secondary h-100 shadow-sm photo-card">
                                    
                                    <!-- GAMBAR BOLEH DITEKAN (Trigger Modal) -->
                                    <img src="uploads/<?php echo htmlspecialchars($row['image_path']); ?>" 
                                         class="card-img-top photo-img clickable-img" 
                                         alt="Photo"
                                         data-bs-toggle="modal" 
                                         data-bs-target="#imageModal"
                                         onclick="showLargeImage('uploads/<?php echo htmlspecialchars($row['image_path']); ?>', '<?php echo htmlspecialchars(addslashes($row['title'])); ?>')">
                                    
                                    <div class="card-body p-3 d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="fw-bold text-warning mb-1"><?php echo htmlspecialchars($row['title']); ?></h6>
                                            <p class="text-info small mb-0"><?php echo htmlspecialchars($row['description']); ?></p>
                                        </div>
                                        
                                        <!-- BUTANG DELETE -->
                                        <a href="delete.php?id=<?php echo $row['id']; ?>" 
                                           class="btn btn-outline-danger btn-sm border-0 ms-2" 
                                           onclick="return confirm('Adakah anda pasti nak padam gambar ini?');" 
                                           title="Padam Gambar">
                                            <i class="fa-solid fa-trash-can fa-lg"></i>
                                        </a>
                                    </div>

                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5 text-muted">
                            <i class="fa-solid fa-image fa-3x mb-3"></i>
                            <p>Tiada gambar dalam galeri lagi.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- MODAL POP-UP UNTUK GAMBAR BESAR -->
<div class="modal fade" id="imageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-warning" id="modalTitle">Gambar</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-0">
                <img id="modalImage" src="" class="img-fluid w-100" style="max-height: 80vh; object-fit: contain;" alt="Large Preview">
            </div>
        </div>
    </div>
</div>

<!-- SCRIPT JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showLargeImage(imageSrc, title) {
    document.getElementById('modalImage').src = imageSrc;
    document.getElementById('modalTitle').innerText = title;
}

const fileOption = document.getElementById('fileOption');
const cameraOption = document.getElementById('cameraOption');
const fileSection = document.getElementById('fileSection');
const cameraSection = document.getElementById('cameraSection');
const sourceTypeInput = document.getElementById('sourceTypeInput');
const cameraDataInput = document.getElementById('cameraDataInput');

const webcam = document.getElementById('webcam');
const canvas = document.getElementById('canvas');
const snapBtn = document.getElementById('snapBtn');
const snapPreview = document.getElementById('snapPreview');
const snapPreviewContainer = document.getElementById('snapPreviewContainer');

let cameraStream = null;

fileOption.addEventListener('change', () => {
    fileSection.classList.remove('d-none');
    cameraSection.classList.add('d-none');
    sourceTypeInput.value = 'file';
    stopCamera();
});

cameraOption.addEventListener('change', () => {
    fileSection.classList.add('d-none');
    cameraSection.classList.remove('d-none');
    sourceTypeInput.value = 'camera';
    startCamera();
});

async function startCamera() {
    try {
        cameraStream = await navigator.mediaDevices.getUserMedia({ video: true });
        webcam.srcObject = cameraStream;
    } catch (err) {
        alert("Ralat akses kamera: " + err);
    }
}

function stopCamera() {
    if (cameraStream) {
        cameraStream.getTracks().forEach(track => track.stop());
    }
}

snapBtn.addEventListener('click', () => {
    const context = canvas.getContext('2d');
    canvas.width = webcam.videoWidth;
    canvas.height = webcam.videoHeight;
    context.drawImage(webcam, 0, 0, canvas.width, canvas.height);
    
    const dataUrl = canvas.toDataURL('image/png');
    cameraDataInput.value = dataUrl;
    
    snapPreview.src = dataUrl;
    snapPreviewContainer.classList.remove('d-none');
});

const autoAlert = document.getElementById('autoAlert');

if (autoAlert) {
    setTimeout(() => {
        const bsAlert = new bootstrap.Alert(autoAlert);
        bsAlert.close();
    }, 3000); 
}

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('service-worker.js')
      .then(reg => console.log('Service Worker Berjaya Didaftarkan!', reg))
      .catch(err => console.log('Gagal daftar Service Worker:', err));
}
</script>

</body>
</html>