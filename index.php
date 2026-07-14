<?php
require 'vendor/autoload.php';

use Aws\S3\S3Client;
use Aws\S3\Exception\S3Exception;

// 1. Konfigurasi Koneksi ke MinIO (S3 Emulator Lokal)
$s3Client = new S3Client([
    'version'     => 'latest',
    'region'      => 'us-east-1', // MinIO bebas region, kita gunakan default S3
    'endpoint'    => 'http://localhost:9000', // Port API MinIO
    'use_path_style_endpoint' => true,        // Wajib diset true untuk emulator lokal
    'credentials' => [
        'key'    => 'minioadmin',
        'secret' => 'minioadmin',
    ],
]);

$bucketName = 'tugas-bucket-s3'; // Nama bucket yang kita buat di MinIO Console

$message = '';
$status = '';

// Pastikan Bucket S3 Sudah Terbuat
try {
    if (!$s3Client->doesBucketExist($bucketName)) {
        $s3Client->createBucket(['Bucket' => $bucketName]);
    }
} catch (S3Exception $e) {
    $message = "Koneksi ke S3 Gagal: " . $e->getMessage();
    $status = "danger";
}

// 2. PROSES UPLOAD FILE (Push Object ke S3)
if (isset($_POST['upload'])) {
    if (isset($_FILES['file_upload']) && $_FILES['file_upload']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['file_upload'];
        $keyName = basename($file['name']);
        $tempFilePath = $file['tmp_name'];

        try {
            $s3Client->putObject([
                'Bucket'     => $bucketName,
                'Key'        => $keyName,
                'SourceFile' => $tempFilePath,
            ]);
            $message = "Berhasil mengunggah file: <strong>" . htmlspecialchars($keyName) . "</strong> ke S3 Bucket!";
            $status = "success";
        } catch (S3Exception $e) {
            $message = "Gagal mengunggah ke S3: " . $e->getMessage();
            $status = "danger";
        }
    } else {
        $message = "Silakan pilih file terlebih dahulu!";
        $status = "warning";
    }
}

// 3. PROSES HAPUS FILE (Delete Object dari S3)
if (isset($_GET['delete'])) {
    $keyName = $_GET['delete'];
    try {
        $s3Client->deleteObject([
            'Bucket' => $bucketName,
            'Key'    => $keyName,
        ]);
        $message = "Berhasil menghapus file: <strong>" . htmlspecialchars($keyName) . "</strong> dari S3!";
        $status = "success";
        header("Location: index.php?msg=" . urlencode($message) . "&status=" . $status);
        exit;
    } catch (S3Exception $e) {
        $message = "Gagal menghapus file: " . $e->getMessage();
        $status = "danger";
    }
}

if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
    $status = $_GET['status'];
}

// 4. AMBIL DAFTAR FILE (Listing Objects)
$objects = [];
try {
    $results = $s3Client->listObjectsV2([
        'Bucket' => $bucketName
    ]);
    if (isset($results['Contents'])) {
        $objects = $results['Contents'];
    }
} catch (S3Exception $e) {
    // Abaikan jika bucket masih kosong
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>S3 SkyDrive Workspace - Admin Panel</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col justify-between">

    <!-- Header Navbar -->
    <header class="bg-blue-600 text-white shadow-md">
        <div class="container mx-auto px-6 py-4 flex justify-between items-center">
            <div class="flex items-center space-x-3">
                <i class="fa-solid fa-cloud-arrow-up text-2xl"></i>
                <h1 class="text-xl font-bold tracking-wide">S3 SkyDrive Workspace v1.0</h1>
            </div>
            <div class="text-xs md:text-sm bg-blue-700 px-4 py-2 rounded-lg font-semibold">
                <i class="fa-solid fa-circle text-green-400 animate-pulse mr-1"></i> Connected to S3 Local (MinIO)
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container mx-auto px-6 py-8 flex-grow">
        
        <!-- Alerts -->
        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg shadow flex items-center space-x-3 <?php 
                echo $status === 'success' ? 'bg-green-100 text-green-800 border border-green-200' : 
                    ($status === 'warning' ? 'bg-yellow-100 text-yellow-800 border border-yellow-200' : 'bg-red-100 text-red-800 border border-red-200'); 
            ?>">
                <i class="fa-solid <?php echo $status === 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation'; ?> text-lg"></i>
                <p><?php echo $message; ?></p>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Panel Kiri: Upload Form -->
            <div class="bg-white p-6 rounded-xl shadow-md border border-slate-200 h-fit">
                <h2 class="text-lg font-bold text-slate-700 mb-4 flex items-center">
                    <i class="fa-solid fa-cloud-arrow-up mr-2 text-blue-500"></i> Upload Object Baru
                </h2>
                <hr class="mb-5 border-slate-200">
                
                <form action="index.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <div class="border-2 border-dashed border-slate-300 rounded-lg p-6 text-center hover:border-blue-500 transition cursor-pointer relative">
                        <input type="file" name="file_upload" id="file_upload" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" required onchange="updateFileName()">
                        <div class="space-y-2">
                            <i class="fa-solid fa-file-invoice text-4xl text-slate-400" id="file_icon"></i>
                            <p class="text-sm text-slate-600 font-medium" id="file_name_text">Tarik file ke sini atau klik untuk mencari</p>
                            <p class="text-xs text-slate-400">Mendukung format file gambar, PDF, dokumen, dll.</p>
                        </div>
                    </div>
                    
                    <button type="submit" name="upload" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 px-4 rounded-lg transition duration-200 flex items-center justify-center space-x-2">
                        <i class="fa-solid fa-upload"></i>
                        <span>Push Object ke S3</span>
                    </button>
                </form>
            </div>

            <!-- Panel Kanan: File Grid List -->
            <div class="bg-white p-6 rounded-xl shadow-md border border-slate-200 lg:col-span-2">
                <h2 class="text-lg font-bold text-slate-700 mb-4 flex items-center justify-between">
                    <span><i class="fa-solid fa-table-list mr-2 text-blue-500"></i> Object Listing Grid</span>
                    <span class="text-xs bg-slate-100 text-slate-600 px-3 py-1 rounded-full font-medium">
                        Total: <?php echo count($objects); ?> File
                    </span>
                </h2>
                <hr class="mb-5 border-slate-200">

                <?php if (empty($objects)): ?>
                    <div class="text-center py-12 text-slate-400">
                        <i class="fa-regular fa-folder-open text-5xl mb-3"></i>
                        <p class="text-lg font-semibold">S3 Bucket Masih Kosong</p>
                        <p class="text-sm">Silakan unggah file pertama Anda melalui panel sebelah kiri.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200 text-slate-500 text-sm font-semibold">
                                    <th class="py-3 px-4">Nama Objek</th>
                                    <th class="py-3 px-4">Ukuran</th>
                                    <th class="py-3 px-4">Terakhir Diubah</th>
                                    <th class="py-3 px-4 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">
                                <?php foreach ($objects as $object): 
                                    $key = $object['Key'];
                                    // Membuat Pre-signed URL aman untuk mendownload langsung dari S3/MinIO
                                    $cmd = $s3Client->getCommand('GetObject', [
                                        'Bucket' => $bucketName,
                                        'Key'    => $key
                                    ]);
                                    $request = $s3Client->createPresignedRequest($cmd, '+20 minutes');
                                    $downloadUrl = (string)$request->getUri();
                                ?>
                                    <tr class="hover:bg-slate-50 transition">
                                        <td class="py-3 px-4 font-medium text-slate-700 flex items-center space-x-2">
                                            <i class="fa-solid fa-file text-blue-400"></i>
                                            <span class="truncate max-w-[180px] md:max-w-xs" title="<?php echo htmlspecialchars($key); ?>">
                                                <?php echo htmlspecialchars($key); ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-slate-500">
                                            <?php echo round($object['Size'] / 1024, 2); ?> KB
                                        </td>
                                        <td class="py-3 px-4 text-slate-500">
                                            <?php echo date('d M Y, H:i', strtotime($object['LastModified'])); ?> WIB
                                        </td>
                                        <td class="py-3 px-4 text-center space-x-2">
                                            <a href="<?php echo $downloadUrl; ?>" target="_blank" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 transition" title="Download">
                                                <i class="fa-solid fa-download"></i>
                                            </a>
                                            <a href="index.php?delete=<?php echo urlencode($key); ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus file ini dari S3?')" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 transition" title="Hapus">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-6">
        <div class="container mx-auto px-6 text-center text-slate-500 text-xs md:text-sm">
            <p>&copy; <?php echo date('Y'); ?> S3 SkyDrive Workspace. Dibuat oleh <strong>Tsabit Imadul Bilad (32602400026)</strong> untuk Tugas Cloud Computing.</p>
        </div>
    </footer>

    <script>
        function updateFileName() {
            const input = document.getElementById('file_upload');
            const label = document.getElementById('file_name_text');
            const icon = document.getElementById('file_icon');
            
            if (input.files.length > 0) {
                label.innerHTML = "File terpilih: <span class='text-blue-600 font-bold'>" + input.files[0].name + "</span>";
                icon.className = "fa-solid fa-file-circle-check text-4xl text-green-500";
            }
        }
    </script>
</body>
</html>