<?php
session_start(); 

// 1. Koneksi Database
$db_host = "localhost"; $db_user = "root"; $db_pass = ""; $db_name = "purewave_db"; $db_port = 8111;
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);
if ($conn->connect_error) { die("Koneksi gagal: " . $conn->connect_error); }

// [ROBUSTNESS FIX]
$conn->set_charset("utf8mb4");

// ============================================================
// FITUR BARU: AMBIL DAFTAR KECAMATAN DARI DATABASE (DINAMIS)
// ============================================================
$list_kecamatan = [];
$query_alamat = "SELECT alamat FROM locations";
$res_alamat = $conn->query($query_alamat);

if ($res_alamat->num_rows > 0) {
    while ($row = $res_alamat->fetch_assoc()) {
        $alamat = $row['alamat'];
        
        // Logika: Cari kata setelah "Kec." atau "Kecamatan"
        // Regex ini mencari kata "Kec." lalu mengambil kata depannya sampai ketemu koma/spasi
        if (preg_match('/Kec\.?\s+([a-zA-Z0-9\s]+?)(,|$)/i', $alamat, $matches)) {
            $kec_bersih = trim($matches[1]); // Dapat nama kecamatannya
            
            // Masukkan ke array jika belum ada (biar gak dobel)
            if (!in_array($kec_bersih, $list_kecamatan)) {
                $list_kecamatan[] = $kec_bersih;
            }
        }
    }
    sort($list_kecamatan); // Urutkan abjad (A-Z)
}
// ============================================================

// 2. Siapkan Filter
$raw_search = isset($_GET['search']) ? trim($_GET['search']) : '';
$raw_kecamatan = isset($_GET['kecamatan']) ? trim($_GET['kecamatan']) : '';
$raw_grade = isset($_GET['grade']) ? trim($_GET['grade']) : '';
$raw_kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';

// Sanitasi untuk tampilan HTML
$search_display = htmlspecialchars($raw_search);
$kecamatan_display = htmlspecialchars($raw_kecamatan);
$grade_display = htmlspecialchars($raw_grade);
$kategori_display = htmlspecialchars($raw_kategori);

// 3. Query Utama
$sql = "SELECT l.id, l.nama_lokasi, l.alamat, l.kategori, l.grade, l.foto_url, AVG(r.rating) AS avg_rating
        FROM locations l LEFT JOIN reviews r ON l.id = r.location_id WHERE 1=1";

$params = []; $types = "";

// Filter Keyword
if (!empty($raw_search)) {
    $sql .= " AND (LOWER(l.nama_lokasi) LIKE ? OR LOWER(l.alamat) LIKE ?)";
    $search_param = "%" . strtolower($raw_search) . "%";
    $params[] = $search_param; $params[] = $search_param; $types .= "ss";
}
// Filter Kecamatan
if (!empty($raw_kecamatan)) {
    $sql .= " AND LOWER(l.alamat) LIKE ?";
    $kecamatan_param = "%" . strtolower($raw_kecamatan) . "%";
    $params[] = $kecamatan_param; $types .= "s";
}
// Filter Kategori
if (!empty($raw_kategori)) {
    $sql .= " AND l.kategori = ?";
    $params[] = $raw_kategori; $types .= "s";
}
// Filter Grade
if (!empty($raw_grade)) {
    $sql .= " AND l.grade = ?";
    $params[] = $raw_grade; $types .= "s";
}

$sql .= " GROUP BY l.id, l.nama_lokasi, l.alamat, l.kategori, l.grade, l.foto_url LIMIT 6"; 

$stmt = $conn->prepare($sql);
if (!empty($params)) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$result = $stmt->get_result();
$placeholder_image = "https://i.imgur.com/sC3d3g1.jpg"; 
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PureWave - Temukan Sumber Air Bersih</title>
    <link rel="stylesheet" href="style.css?v=4.5"> <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <?php $is_homepage = true; include 'navbar.php'; ?>

    <section class="hero-section" id="beranda">
        <div class="hero-content">
            <h1>Temukan Sumber Air Bersih Terdekat</h1>
            <p>Akses mudah ke informasi lokasi sumber air bersih di seluruh Indonesia.</p>
            
            <form class="search-form-hero" action="index.php" method="GET">
                <div class="search-input-wrapper" style="flex-grow: 1; max-width: 300px;">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Cari lokasi..." value="<?php echo $search_display; ?>">
                </div>
                
                <div class="search-input-wrapper" style="width: 180px;">
                    <i class="fas fa-map-pin"></i>
                    <select name="kecamatan">
                        <option value="">Semua Kecamatan</option>
                        <?php 
                        // Loop array kecamatan yang sudah kita ambil di atas
                        foreach ($list_kecamatan as $kec) {
                            $selected = ($kecamatan_display == $kec) ? 'selected' : '';
                            echo "<option value=\"$kec\" $selected>$kec</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="search-input-wrapper" style="width: 180px;">
                    <i class="fas fa-tint"></i>
                    <select name="kategori">
                        <option value="">Semua Kategori</option>
                        <option value="Mata Air" <?php if($kategori_display == 'Mata Air') echo 'selected'; ?>>Mata Air</option>
                        <option value="Sumur" <?php if($kategori_display == 'Sumur') echo 'selected'; ?>>Sumur</option>
                        <option value="PDAM" <?php if($kategori_display == 'PDAM') echo 'selected'; ?>>PDAM</option>
                        <option value="Water Station" <?php if($kategori_display == 'Water Station') echo 'selected'; ?>>Water Station</option>
                    </select>
                </div>

                <div class="search-input-wrapper" style="width: 150px;">
                    <i class="fas fa-star"></i>
                    <select name="grade">
                        <option value="">Semua Grade</option>
                        <option value="A" <?php if($grade_display == 'A') echo 'selected'; ?>>Grade A</option>
                        <option value="B" <?php if($grade_display == 'B') echo 'selected'; ?>>Grade B</option>
                        <option value="C" <?php if($grade_display == 'C') echo 'selected'; ?>>Grade C</option>
                    </select>
                </div>

                <button type="submit" class="btn-cari">Cari</button>
            </form>
        </div>
    </section>

    <main class="container-beranda">
        <section class="location-list" id="lokasi">
            <h2>
                <?php echo (!empty($raw_search) || !empty($raw_kecamatan) || !empty($raw_grade) || !empty($raw_kategori)) ? "Hasil Filter Lokasi" : "Semua Lokasi Air Bersih"; ?>
            </h2>
            <p class="subtitle">Temukan sumber air bersih berkualitas di sekitar Anda</p>
            
            <div class="location-grid">
                <?php if ($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <a href="lokasi-detail.php?id=<?php echo $row['id']; ?>" class="location-card">
                            <img src="<?php echo !empty($row['foto_url']) ? htmlspecialchars($row['foto_url']) : $placeholder_image; ?>" alt="<?php echo htmlspecialchars($row['nama_lokasi']); ?>">
                            <div class="location-content">
                                <div class="location-title">
                                    <h3><?php echo htmlspecialchars($row['nama_lokasi']); ?></h3>
                                    <span class="rating">
                                        <i class="fas fa-star"></i> 
                                        <?php echo ($row['avg_rating']) ? number_format($row['avg_rating'], 1) : '?'; ?>
                                    </span>
                                </div>
                                <p class="location-area"><?php echo htmlspecialchars($row['alamat']); ?></p>
                                <div class="location-tags">
                                    <span>
                                        <?php 
                                        $icon_class = 'fa-tint';
                                        if ($row['kategori'] == 'Sumur') $icon_class = 'fa-arrow-down';
                                        if ($row['kategori'] == 'PDAM') $icon_class = 'fa-building';
                                        if ($row['kategori'] == 'Water Station') $icon_class = 'fa-faucet';
                                        ?>
                                        <i class="fas <?php echo $icon_class; ?>"></i> <?php echo htmlspecialchars($row['kategori']); ?>
                                    </span>
                                    <span><i class="fas fa-road"></i> ? km</span> 
                                </div>
                                <?php 
                                    $grade_cls = 'grey'; 
                                    if($row['grade'] == 'A') $grade_cls = 'green';
                                    if($row['grade'] == 'B') $grade_cls = 'blue';
                                ?>
                                <span class="tag-highlight <?php echo $grade_cls; ?>">Grade <?php echo htmlspecialchars($row['grade']); ?></span>
                            </div>
                        </a>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="text-align:center; grid-column:1/-1; padding:3rem;">
                        <p>Maaf, tidak ada lokasi ditemukan.</p>
                        <a href="index.php" style="color:#0d6efd; font-weight:bold;">Reset Pencarian</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <div style="text-align: center; margin-top: 3rem;">
                <a href="semua-lokasi.php" class="btn-lihat-semua">Lihat Semua Lokasi <i class="fas fa-arrow-right"></i></a>
            </div>
        </section>
        
        <section class="cta-section" id="kontak">
            <div class="cta-wrapper"> 
                <div class="cta-card">
                    <h3>Hubungi Kami</h3>
                    <p>Tim kami siap membantu Anda 24/7.</p>
                    <div class="kontak-info">
                        <span><i class="fas fa-phone"></i> +62 813-8154-4216</span>
                        <span><i class="fas fa-envelope"></i> purewave@gmail.com</span>
                    </div>
                    <a href="https://api.whatsapp.com/send/?phone=6282152287490&text=Hi%2C+aku+ingin+bertanya+terkait+air+bersih.&type=phone_number&app_absent=0" class="btn-hubungi">Hubungi Sekarang</a>
                </div>
                <div class="cta-card light">
                    <h3>Laporkan Masalah</h3>
                    <p>Temukan masalah dengan kualitas air?</p>
                    <div class="lapor-links">
                        <a href="#"><i class="fas fa-plus-circle"></i> Laporkan Kualitas Air</a>
                        <a href="#"><i class="fas fa-plus-circle"></i> Tambah Lokasi Baru</a>
                    </div>
                    <a href="https://forms.gle/rwj5TFNjov9sQXxt9" class="btn-lapor">Buat Laporan</a>
                </div>
            </div> 
        </section>
    </main>

    <?php include 'footer.php'; ?>

    <script>
        const navbar = document.querySelector('.navbar-beranda');
        const navLinks = document.querySelectorAll(".nav-links-beranda a");
        const sections = document.querySelectorAll("section[id]");

        window.addEventListener('scroll', () => {
            if (window.scrollY > 50) navbar.classList.add('scrolled'); 
            else navbar.classList.remove('scrolled');

            let current = "";
            sections.forEach((section) => {
                const sectionTop = section.offsetTop;
                if (pageYOffset >= (sectionTop - 150)) current = section.getAttribute("id");
            });

            navLinks.forEach((link) => {
                link.classList.remove("active");
                if (link.getAttribute("href").includes("#" + current)) link.classList.add("active");
            });
        });
    </script>
</body>
</html>
<?php $stmt->close(); $conn->close(); ?>