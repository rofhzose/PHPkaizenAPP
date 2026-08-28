// Install Service Worker
self.addEventListener('install', (event) => {
    console.log('Service Worker Genba Patrol: Berhasil Diinstal');
});

// Fetch (Membiarkan koneksi berjalan normal ke server XAMPP)
self.addEventListener('fetch', (event) => {
    // Untuk tahap awal, kita bypass saja agar mengambil data langsung dari server (real-time)
});