<?php

declare(strict_types=1);

/*
 * Menunggu PostgreSQL siap menerima koneksi.
 *
 * Docker Compose hanya menjamin urutan penyalaan kontainer, bukan kesiapan
 * layanan di dalamnya. PostgreSQL menerima koneksi beberapa saat setelah
 * prosesnya hidup, sehingga migrasi yang langsung dijalankan bisa gagal.
 *
 * Pemeriksaan dilakukan dengan PDO, yaitu jalur yang sama persis dengan yang
 * dipakai Laravel nanti. Menguji lewat jalur lain hanya membuktikan porta
 * terbuka, bukan membuktikan aplikasi benar-benar dapat masuk.
 *
 * Argumen kedua bersifat opsional: nama tabel yang harus sudah ada. Pekerja
 * antrean memakainya untuk menunggu sampai kontainer aplikasi selesai
 * menjalankan migrasi.
 *
 * Penggunaan:
 *   php wait-for-db.php [detik-tenggat] [nama-tabel]
 */

$deadlineSeconds = (int) ($argv[1] ?? 60);
$requiredTable = $argv[2] ?? null;

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '5432';
$database = getenv('DB_DATABASE') ?: 'technical_test_iqbal';
$username = getenv('DB_USERNAME') ?: 'postgres';
$password = getenv('DB_PASSWORD') ?: '';

$dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $database);
$startedAt = time();
$lastError = 'belum ada percobaan';

while (time() - $startedAt < $deadlineSeconds) {
    try {
        $connection = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 3,
        ]);

        if ($requiredTable === null) {
            fwrite(STDOUT, "PostgreSQL siap pada {$host}:{$port}.\n");

            exit(0);
        }

        $statement = $connection->prepare('SELECT to_regclass(:table) IS NOT NULL');
        $statement->execute(['table' => $requiredTable]);

        if ((bool) $statement->fetchColumn()) {
            fwrite(STDOUT, "Tabel {$requiredTable} sudah tersedia.\n");

            exit(0);
        }

        $lastError = "tabel {$requiredTable} belum dibuat";
    } catch (PDOException $exception) {
        $lastError = $exception->getMessage();
    }

    sleep(2);
}

fwrite(STDERR, "Basis data tidak siap dalam {$deadlineSeconds} detik. Penyebab terakhir: {$lastError}\n");

exit(1);
