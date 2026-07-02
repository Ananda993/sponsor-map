<?php
/**
 * SponsorMap - Add Sponsor Page
 * Form for adding a new sponsor
 */

// Set page title
$page_title = 'Tambah Sponsor';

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

$tier_options = ['Bronze', 'Silver', 'Gold', 'Platinum', 'Menyusul'];

// Define jenis pemberian options
$jenis_pemberian_options = ['Uang', 'Barang', 'Voucher', 'Jasa', 'Lainnya'];

// Function to escape output
function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Handle form submission
$errors = [];
$old_data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
    
    // Jenis pemberian validation
    $jenis_pemberian = $_POST['jenis_pemberian'] ?? '';
    
    if (empty($jenis_pemberian)) {
        $errors['jenis_pemberian'] = 'Jenis pemberian harus dipilih';
    } else {
        $old_data['jenis_pemberian'] = $jenis_pemberian;
        
        // If Uang, nominal is required
        if ($jenis_pemberian === 'Uang') {
            if (empty($_POST['nilai_pemberian'])) {
                $errors['nilai_pemberian'] = 'Nominal harus diisi jika jenis pemberian adalah Uang';
            } elseif (!is_numeric($_POST['nilai_pemberian']) || $_POST['nilai_pemberian'] < 0) {
                $errors['nilai_pemberian'] = 'Nominal harus berupa angka positif';
            } else {
                $old_data['nilai_pemberian'] = $_POST['nilai_pemberian'];
            }
        } else {
            $old_data['nilai_pemberian'] = $_POST['nilai_pemberian'] ?? '';
        }
        
        // If Lainnya, keterangan is required
        if ($jenis_pemberian === 'Lainnya') {
            if (empty($_POST['jenis_pemberian_lainnya'])) {
                $errors['jenis_pemberian_lainnya'] = 'Keterangan harus diisi jika jenis pemberian adalah Lainnya';
            } else {
                $old_data['jenis_pemberian_lainnya'] = $_POST['jenis_pemberian_lainnya'];
            }
        } else {
            $old_data['jenis_pemberian_lainnya'] = $_POST['jenis_pemberian_lainnya'] ?? '';
        }
    }
    
    // Optional fields
    $old_data['nomor_whatsapp'] = $_POST['nomor_whatsapp'] ?? '';
    $old_data['email'] = $_POST['email'] ?? '';
    $old_data['tier'] = $_POST['tier'] ?? 'Bronze';
    $old_data['status'] = $_POST['status'] ?? 'Belum Dihubungi';
    $old_data['catatan'] = $_POST['catatan'] ?? '';
    $old_data['tanggal_followup_terakhir'] = $_POST['tanggal_followup_terakhir'] ?? '';
    $old_data['tanggal_followup_berikutnya'] = $_POST['tanggal_followup_berikutnya'] ?? '';
    
    // If no errors, insert into database
    if (empty($errors)) {
        try {
            $sql = "INSERT INTO sponsors 
                    (nama_perusahaan, alamat, latitude, longitude, nama_kontak, 
                     nomor_whatsapp, email, tier, status, jenis_pemberian, 
                     nilai_pemberian, jenis_pemberian_lainnya, catatan, 
                     tanggal_followup_terakhir, tanggal_followup_berikutnya)
                    VALUES 
                    (:nama_perusahaan, :alamat, :latitude, :longitude, :nama_kontak,
                     :nomor_whatsapp, :email, :tier, :status, :jenis_pemberian,
                     :nilai_pemberian, :jenis_pemberian_lainnya, :catatan,
                     :tanggal_followup_terakhir, :tanggal_followup_berikutnya)";
            
            $params = [
                ':nama_perusahaan' => $_POST['nama_perusahaan'],
                ':alamat' => $_POST['alamat'],
                ':latitude' => $_POST['latitude'],
                ':longitude' => $_POST['longitude'],
                ':nama_kontak' => $_POST['nama_kontak'],
                ':nomor_whatsapp' => $_POST['nomor_whatsapp'] ?? null,
                ':email' => $_POST['email'] ?? null,
                ':tier' => $_POST['tier'],
                ':status' => $_POST['status'],
                ':jenis_pemberian' => $_POST['jenis_pemberian'] ?? null,
                ':nilai_pemberian' => !empty($_POST['nilai_pemberian']) ? $_POST['nilai_pemberian'] : null,
                ':jenis_pemberian_lainnya' => $_POST['jenis_pemberian_lainnya'] ?? null,
                ':catatan' => $_POST['catatan'] ?? null,
                ':tanggal_followup_terakhir' => !empty($_POST['tanggal_followup_terakhir']) ? $_POST['tanggal_followup_terakhir'] : null,
                ':tanggal_followup_berikutnya' => !empty($_POST['tanggal_followup_berikutnya']) ? $_POST['tanggal_followup_berikutnya'] : null
            ];
            
            execute($sql, $params);
            
            // Redirect to sponsors list with success message
            header('Location: sponsors.php?success=' . urlencode('Sponsor berhasil ditambahkan'));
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
            <h1><i class="bi bi-plus-circle me-2"></i> Tambah Sponsor</h1>
            <p class="text-muted mb-0">Formulir penambahan sponsor baru</p>
        </div>

        <!-- Display error if any -->
        <?php if (isset($errors['database'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?php echo e($errors['database']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Form Card -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">
                    <i class="bi bi-person-plus me-2"></i> Data Sponsor
                </h3>
            </div>
            <div class="card-body">
                <form method="POST" action="sponsor_add.php" novalidate>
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
                                   value="<?php echo e($old_data['nama_perusahaan'] ?? ''); ?>" required>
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
                                        <?php echo (($old_data['tier'] ?? '') === $tier) ? 'selected' : ''; ?>>
                                        <?php echo e($tier); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-12">
                            <label for="alamat" class="form-label">Alamat <span class="text-danger">*</span></label>
                            <textarea class="form-control <?php echo isset($errors['alamat']) ? 'is-invalid' : ''; ?>" 
                                      id="alamat" name="alamat" rows="3" required><?php echo e($old_data['alamat'] ?? ''); ?></textarea>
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
                                       value="<?php echo e($old_data['latitude'] ?? '-8.6500'); ?>"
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
                                       value="<?php echo e($old_data['longitude'] ?? '115.2167'); ?>"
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
                                   value="<?php echo e($old_data['nama_kontak'] ?? ''); ?>" required>
                            <?php if (isset($errors['nama_kontak'])): ?>
                                <div class="invalid-feedback"><?php echo e($errors['nama_kontak']); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="nomor_whatsapp" class="form-label">Nomor WhatsApp</label>
                            <input type="tel" class="form-control" id="nomor_whatsapp" name="nomor_whatsapp"
                                   value="<?php echo e($old_data['nomor_whatsapp'] ?? ''); ?>"
                                   placeholder="Misal: 081234567890">
                            <small class="text-muted">Contoh: 081234567890</small>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?php echo e($old_data['email'] ?? ''); ?>"
                                   placeholder="Misal: info@perusahaan.com">
                        </div>
                        
                        <div class="col-md-6">
                            <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="">Pilih Status...</option>
                                <?php foreach ($status_options as $status): ?>
                                    <option value="<?php echo e($status); ?>" 
                                        <?php echo (($old_data['status'] ?? '') === $status) ? 'selected' : ''; ?>>
                                        <?php echo e($status); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Sponsorship Information Section -->
                    <div class="section-header mt-4 mb-4">
                        <h4><i class="bi bi-currency-exchange me-2"></i> Informasi Sponsorship</h4>
                        <hr>
                    </div>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="jenis_pemberian" class="form-label">Jenis Pemberian <span class="text-danger">*</span></label>
                            <select class="form-select <?php echo isset($errors['jenis_pemberian']) ? 'is-invalid' : ''; ?>" 
                                    id="jenis_pemberian" name="jenis_pemberian" required>
                                <option value="">Pilih Jenis Pemberian...</option>
                                <?php foreach ($jenis_pemberian_options as $jp): ?>
                                    <option value="<?php echo e($jp); ?>"
                                        <?php echo (($old_data['jenis_pemberian'] ?? '') === $jp) ? 'selected' : ''; ?>>
                                        <?php echo e($jp); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['jenis_pemberian'])): ?>
                                <div class="invalid-feedback"><?php echo e($errors['jenis_pemberian']); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="nilai_pemberian" class="form-label">Nilai Pemberian (Rp)</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp.</span>
                                <input type="number" class="form-control <?php echo isset($errors['nilai_pemberian']) ? 'is-invalid' : ''; ?>"
                                       id="nilai_pemberian" name="nilai_pemberian" step="0.01" min="0"
                                       value="<?php echo e($old_data['nilai_pemberian'] ?? ''); ?>"
                                       placeholder="0">
                            </div>
                            <?php if (isset($errors['nilai_pemberian'])): ?>
                                <div class="invalid-feedback"><?php echo e($errors['nilai_pemberian']); ?></div>
                            <?php endif; ?>
                            <small class="text-muted">Wajib diisi jika jenis pemberian = Uang</small>
                        </div>
                        
                        <div class="col-12" id="lainnya_container" style="display: none;">
                            <label for="jenis_pemberian_lainnya" class="form-label">Keterangan Lainnya <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?php echo isset($errors['jenis_pemberian_lainnya']) ? 'is-invalid' : ''; ?>"
                                   id="jenis_pemberian_lainnya" name="jenis_pemberian_lainnya"
                                   value="<?php echo e($old_data['jenis_pemberian_lainnya'] ?? ''); ?>"
                                   placeholder="Jelaskan jenis pemberian lainnya...">
                            <?php if (isset($errors['jenis_pemberian_lainnya'])): ?>
                                <div class="invalid-feedback"><?php echo e($errors['jenis_pemberian_lainnya']); ?></div>
                            <?php endif; ?>
                            <small class="text-muted">Wajib diisi jika jenis pemberian = Lainnya</small>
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
                                      placeholder="Catatan tambahan mengenai sponsor..."><?php echo e($old_data['catatan'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="tanggal_followup_terakhir" class="form-label">Tanggal Follow Up Terakhir</label>
                            <input type="date" class="form-control" id="tanggal_followup_terakhir" 
                                   name="tanggal_followup_terakhir"
                                   value="<?php echo e($old_data['tanggal_followup_terakhir'] ?? ''); ?>">
                        </div>
                        
                        <div class="col-md-6">
                            <label for="tanggal_followup_berikutnya" class="form-label">Tanggal Follow Up Berikutnya</label>
                            <input type="date" class="form-control" id="tanggal_followup_berikutnya" 
                                   name="tanggal_followup_berikutnya"
                                   value="<?php echo e($old_data['tanggal_followup_berikutnya'] ?? ''); ?>">
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-1"></i> Simpan Sponsor
                                </button>
                                <a href="sponsors.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-circle me-1"></i> Batal
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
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
            
            // Initialize jenis pemberian toggle
            initJenisPemberianToggle();
        });
        
        // Toggle visibility based on jenis pemberian
        function initJenisPemberianToggle() {
            const jenisPemberianSelect = document.getElementById('jenis_pemberian');
            const nilaiPemberianInput = document.getElementById('nilai_pemberian');
            const lainnyaContainer = document.getElementById('lainnya_container');
            
            // Set initial state based on saved value
            const currentJenis = jenisPemberianSelect.value;
            updateFieldVisibility(currentJenis, nilaiPemberianInput, lainnyaContainer);
            
            // Add event listener for changes
            jenisPemberianSelect.addEventListener('change', function() {
                updateFieldVisibility(this.value, nilaiPemberianInput, lainnyaContainer);
            });
        }
        
        function updateFieldVisibility(jenis, nilaiInput, lainnyaContainer) {
            // Hide all optional fields first
            nilaiInput.required = false;
            lainnyaContainer.style.display = 'none';
            document.getElementById('jenis_pemberian_lainnya').required = false;
            
            // Show based on selection
            if (jenis === 'Uang') {
                nilaiInput.required = true;
            } else if (jenis === 'Lainnya') {
                lainnyaContainer.style.display = 'block';
                document.getElementById('jenis_pemberian_lainnya').required = true;
            }
        }
    </script>

<?php
// Include footer
include '../includes/footer.php';
?>
