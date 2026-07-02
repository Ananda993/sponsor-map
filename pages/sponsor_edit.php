<?php
/**
 * SponsorMap - Edit Sponsor Page
 * Form for editing an existing sponsor
 */

// Set page title
$page_title = 'Edit Sponsor';

// Include configuration
require_once '../config/database.php';

// Include header
include '../includes/header.php';
// Include navbar
include '../includes/navbar.php';

// Define status and tier options
$status_options = [
    'Belum Dihubungi',
    'Sudah Dihubungi', 
    'Menunggu Respon',
    'Tertarik',
    'Ditolak',
    'Deal'
];

$tier_options = ['Bronze', 'Silver', 'Gold', 'Platinum'];

// Function to escape output
function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Get sponsor data
$sponsor = null;
$errors = [];
$old_data = [];

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    try {
        $sponsor = querySingle("SELECT * FROM sponsors WHERE id = ?", [$id]);
        
        if (!$sponsor) {
            header('Location: sponsors.php?error=' . urlencode('Sponsor tidak ditemukan'));
            exit();
        }
        
        // Set old data from sponsor
        $old_data = $sponsor;
        
    } catch (PDOException $e) {
        $errors['database'] = "Error loading sponsor: " . $e->getMessage();
    }
} else {
    header('Location: sponsors.php?error=' . urlencode('ID sponsor tidak ditemukan'));
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    
    // Validate required fields
    if (empty($_POST['nama_perusahaan'])) {
        $errors['nama_perusahaan'] = 'Nama perusahaan harus diisi';
    } else {
        $old_data['nama_perusahaan'] = $_POST['nama_perusahaan'];
    }
    
    if (empty($_POST['alamat'])) {
        $errors['alamat'] = 'Alamat harus diisi';
    } else {
        $old_data['alamat'] = $_POST['alamat'];
    }
    
    if (empty($_POST['latitude'])) {
        $errors['latitude'] = 'Latitude harus diisi';
    } elseif (!is_numeric($_POST['latitude'])) {
        $errors['latitude'] = 'Latitude harus berupa angka';
    } else {
        $old_data['latitude'] = $_POST['latitude'];
    }
    
    if (empty($_POST['longitude'])) {
        $errors['longitude'] = 'Longitude harus diisi';
    } elseif (!is_numeric($_POST['longitude'])) {
        $errors['longitude'] = 'Longitude harus berupa angka';
    } else {
        $old_data['longitude'] = $_POST['longitude'];
    }
    
    if (empty($_POST['nama_kontak'])) {
        $errors['nama_kontak'] = 'Nama kontak harus diisi';
    } else {
        $old_data['nama_kontak'] = $_POST['nama_kontak'];
    }
    
    // Optional fields
    $old_data['nomor_whatsapp'] = $_POST['nomor_whatsapp'] ?? '';
    $old_data['email'] = $_POST['email'] ?? '';
    $old_data['tier'] = $_POST['tier'] ?? 'Bronze';
    $old_data['status'] = $_POST['status'] ?? 'Belum Dihubungi';
    $old_data['catatan'] = $_POST['catatan'] ?? '';
    $old_data['tanggal_followup_terakhir'] = $_POST['tanggal_followup_terakhir'] ?? '';
    $old_data['tanggal_followup_berikutnya'] = $_POST['tanggal_followup_berikutnya'] ?? '';
    
    // If no errors, update database
    if (empty($errors)) {
        try {
            $sql = "UPDATE sponsors SET 
                    nama_perusahaan = :nama_perusahaan,
                    alamat = :alamat,
                    latitude = :latitude,
                    longitude = :longitude,
                    nama_kontak = :nama_kontak,
                    nomor_whatsapp = :nomor_whatsapp,
                    email = :email,
                    tier = :tier,
                    status = :status,
                    catatan = :catatan,
                    tanggal_followup_terakhir = :tanggal_followup_terakhir,
                    tanggal_followup_berikutnya = :tanggal_followup_berikutnya
                    WHERE id = :id";
            
            $params = [
                ':id' => $id,
                ':nama_perusahaan' => $_POST['nama_perusahaan'],
                ':alamat' => $_POST['alamat'],
                ':latitude' => $_POST['latitude'],
                ':longitude' => $_POST['longitude'],
                ':nama_kontak' => $_POST['nama_kontak'],
                ':nomor_whatsapp' => $_POST['nomor_whatsapp'] ?? null,
                ':email' => $_POST['email'] ?? null,
                ':tier' => $_POST['tier'],
                ':status' => $_POST['status'],
                ':catatan' => $_POST['catatan'] ?? null,
                ':tanggal_followup_terakhir' => !empty($_POST['tanggal_followup_terakhir']) ? $_POST['tanggal_followup_terakhir'] : null,
                ':tanggal_followup_berikutnya' => !empty($_POST['tanggal_followup_berikutnya']) ? $_POST['tanggal_followup_berikutnya'] : null
            ];
            
            execute($sql, $params);
            
            // Redirect to sponsors list with success message
            header('Location: sponsors.php?success=' . urlencode('Sponsor berhasil diperbarui'));
            exit();
            
        } catch (PDOException $e) {
            $errors['database'] = "Error: " . $e->getMessage();
        }
    }
}
?>

    <div class="container-fluid main-container">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="bi bi-pencil me-2"></i> Edit Sponsor</h1>
            <p class="text-muted mb-0">Formulir pengeditan data sponsor</p>
        </div>

        <!-- Display error if any -->
        <?php if (isset($errors['database'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?php echo e($errors['database']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!$sponsor): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                Sponsor tidak ditemukan
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php else: ?>

        <!-- Form Card -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">
                    <i class="bi bi-person me-2"></i> Edit Data Sponsor: <?php echo e($sponsor['nama_perusahaan']); ?>
                </h3>
            </div>
            <div class="card-body">
                <form method="POST" action="sponsor_edit.php" novalidate>
                    <input type="hidden" name="id" value="<?php echo e($sponsor['id']); ?>">
                    
                    <!-- Company Information Section -->
                    <div class="section-header mb-4">
                        <h4><i class="bi bi-building me-2"></i> Informasi Perusahaan</h4>
                        <hr>
                    </div>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nama_perusahaan" class="form-label">Nama Perusahaan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?php echo isset($errors['nama_perusahaan']) ? 'is-invalid' : ''; ?>"
                                   id="nama_perusahaan" name="nama_perusahaan"
                                   value="<?php echo e($old_data['nama_perusahaan'] ?? $sponsor['nama_perusahaan']); ?>" required>
                            <?php if (isset($errors['nama_perusahaan'])): ?>
                                <div class="invalid-feedback"><?php echo e($errors['nama_perusahaan']); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="tier" class="form-label">Tier <span class="text-danger">*</span></label>
                            <select class="form-select" id="tier" name="tier" required>
                                <option value="">Pilih Tier...</option>
                                <?php foreach ($tier_options as $tier): ?>
                                    <option value="<?php echo e($tier); ?>" 
                                        <?php echo (($old_data['tier'] ?? $sponsor['tier']) === $tier) ? 'selected' : ''; ?>>
                                        <?php echo e($tier); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-12">
                            <label for="alamat" class="form-label">Alamat <span class="text-danger">*</span></label>
                            <textarea class="form-control <?php echo isset($errors['alamat']) ? 'is-invalid' : ''; ?>" 
                                      id="alamat" name="alamat" rows="3" required><?php echo e($old_data['alamat'] ?? $sponsor['alamat']); ?></textarea>
                            <?php if (isset($errors['alamat'])): ?>
                                <div class="invalid-feedback"><?php echo e($errors['alamat']); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Location Section -->
                    <div class="section-header mt-4 mb-4">
                        <h4><i class="bi bi-geo-alt me-2"></i> Lokasi</h4>
                        <hr>
                    </div>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="latitude" class="form-label">Latitude <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" class="form-control <?php echo isset($errors['latitude']) ? 'is-invalid' : ''; ?>"
                                       id="latitude" name="latitude"
                                       value="<?php echo e($old_data['latitude'] ?? $sponsor['latitude']); ?>"
                                       placeholder="Misal: -8.6500" required>
                                <button class="btn btn-outline-primary" type="button" onclick="getCurrentLocation()">
                                    <i class="bi bi-crosshair"></i> Lokasi Saya
                                </button>
                            </div>
                            <?php if (isset($errors['latitude'])): ?>
                                <div class="invalid-feedback"><?php echo e($errors['latitude']); ?></div>
                            <?php endif; ?>
                            <small class="text-muted">Koordinat lintang (negative untuk wilayah selatan)</small>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="longitude" class="form-label">Longitude <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" class="form-control <?php echo isset($errors['longitude']) ? 'is-invalid' : ''; ?>"
                                       id="longitude" name="longitude"
                                       value="<?php echo e($old_data['longitude'] ?? $sponsor['longitude']); ?>"
                                       placeholder="Misal: 115.2167" required>
                                <button class="btn btn-outline-primary" type="button" onclick="getCurrentLocation()">
                                    <i class="bi bi-crosshair"></i> Lokasi Saya
                                </button>
                            </div>
                            <?php if (isset($errors['longitude'])): ?>
                                <div class="invalid-feedback"><?php echo e($errors['longitude']); ?></div>
                            <?php endif; ?>
                            <small class="text-muted">Koordinat bujur (positive untuk wilayah timur)</small>
                        </div>
                    </div>
                    
                    <!-- Map Preview -->
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="card card-body">
                                <h5 class="mb-3"><i class="bi bi-map me-2"></i> Preview Lokasi</h5>
                                <div class="map-container" id="previewMap" style="height: 300px;"></div>
                                <small class="text-muted mt-2 d-block">
                                    Peta akan menampilkan lokasi berdasarkan latitude dan longitude yang dimasukkan.
                                </small>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Information Section -->
                    <div class="section-header mt-4 mb-4">
                        <h4><i class="bi bi-person me-2"></i> Informasi Kontak</h4>
                        <hr>
                    </div>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nama_kontak" class="form-label">Nama Kontak <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?php echo isset($errors['nama_kontak']) ? 'is-invalid' : ''; ?>"
                                   id="nama_kontak" name="nama_kontak"
                                   value="<?php echo e($old_data['nama_kontak'] ?? $sponsor['nama_kontak']); ?>" required>
                            <?php if (isset($errors['nama_kontak'])): ?>
                                <div class="invalid-feedback"><?php echo e($errors['nama_kontak']); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="nomor_whatsapp" class="form-label">Nomor WhatsApp</label>
                            <input type="tel" class="form-control" id="nomor_whatsapp" name="nomor_whatsapp"
                                   value="<?php echo e($old_data['nomor_whatsapp'] ?? $sponsor['nomor_whatsapp']); ?>"
                                   placeholder="Misal: 081234567890">
                            <small class="text-muted">Contoh: 081234567890</small>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?php echo e($old_data['email'] ?? $sponsor['email']); ?>"
                                   placeholder="Misal: info@perusahaan.com">
                        </div>
                        
                        <div class="col-md-6">
                            <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="">Pilih Status...</option>
                                <?php foreach ($status_options as $status): ?>
                                    <option value="<?php echo e($status); ?>" 
                                        <?php echo (($old_data['status'] ?? $sponsor['status']) === $status) ? 'selected' : ''; ?>>
                                        <?php echo e($status); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Additional Information Section -->
                    <div class="section-header mt-4 mb-4">
                        <h4><i class="bi bi-sticky me-2"></i> Informasi Tambahan</h4>
                        <hr>
                    </div>
                    
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="catatan" class="form-label">Catatan</label>
                            <textarea class="form-control" id="catatan" name="catatan" rows="4"
                                      placeholder="Catatan tambahan mengenai sponsor..."><?php echo e($old_data['catatan'] ?? $sponsor['catatan']); ?></textarea>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="tanggal_followup_terakhir" class="form-label">Tanggal Follow Up Terakhir</label>
                            <input type="date" class="form-control" id="tanggal_followup_terakhir" 
                                   name="tanggal_followup_terakhir"
                                   value="<?php echo e($old_data['tanggal_followup_terakhir'] ?? $sponsor['tanggal_followup_terakhir']); ?>">
                        </div>
                        
                        <div class="col-md-6">
                            <label for="tanggal_followup_berikutnya" class="form-label">Tanggal Follow Up Berikutnya</label>
                            <input type="date" class="form-control" id="tanggal_followup_berikutnya" 
                                   name="tanggal_followup_berikutnya"
                                   value="<?php echo e($old_data['tanggal_followup_berikutnya'] ?? $sponsor['tanggal_followup_berikutnya']); ?>">
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-1"></i> Perbarui Sponsor
                                </button>
                                <a href="sponsor_detail.php?id=<?php echo e($sponsor['id']); ?>" class="btn btn-outline-info">
                                    <i class="bi bi-eye me-1"></i> Lihat Detail
                                </a>
                                <a href="sponsors.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-circle me-1"></i> Batal
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <?php endif; ?>
    </div>

    <!-- Map Preview Script -->
    <script>
        // Initialize preview map
        function initPreviewMap() {
            const latitude = parseFloat(document.getElementById('latitude').value) || -8.6500;
            const longitude = parseFloat(document.getElementById('longitude').value) || 115.2167;
            
            const previewMap = L.map('previewMap').setView([latitude, longitude], 15);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                maxZoom: 18
            }).addTo(previewMap);
            
            // Add marker
            const marker = L.marker([latitude, longitude]).addTo(previewMap);
            
            // Update marker when coordinates change
            document.getElementById('latitude').addEventListener('change', function() {
                const lat = parseFloat(this.value);
                const lng = parseFloat(document.getElementById('longitude').value);
                if (!isNaN(lat) && !isNaN(lng)) {
                    marker.setLatLng([lat, lng]);
                    previewMap.setView([lat, lng], 15);
                }
            });
            
            document.getElementById('longitude').addEventListener('change', function() {
                const lat = parseFloat(document.getElementById('latitude').value);
                const lng = parseFloat(this.value);
                if (!isNaN(lat) && !isNaN(lng)) {
                    marker.setLatLng([lat, lng]);
                    previewMap.setView([lat, lng], 15);
                }
            });
            
            return previewMap;
        }
        
        // Get current location
        function getCurrentLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const lat = position.coords.latitude.toFixed(6);
                        const lng = position.coords.longitude.toFixed(6);
                        
                        document.getElementById('latitude').value = lat;
                        document.getElementById('longitude').value = lng;
                        
                        // Update preview map
                        if (window.previewMap) {
                            window.previewMap.setView([lat, lng], 15);
                        }
                        
                        alert('Lokasi Anda: Latitude ' + lat + ', Longitude ' + lng);
                    },
                    function(error) {
                        alert('Tidak dapat mendapatkan lokasi: ' + error.message);
                    }
                );
            } else {
                alert('Geolocation tidak tersedia di browser Anda');
            }
        }
        
        // Initialize map when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof L !== 'undefined') {
                window.previewMap = initPreviewMap();
            }
        });
    </script>

<?php
// Include footer
include '../includes/footer.php';
?>
