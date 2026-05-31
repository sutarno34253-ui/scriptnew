<?php
/**
 * File Integrity Monitor
 * Cek apakah file-file kritis (terutama pay.php) dimodifikasi oleh pihak luar
 */
if (!defined('FIM_INCLUDED')) {
    define('FIM_INCLUDED', true);

    // Daftar file yang dipantau integritasnya
    define('FIM_WATCHED_FILES', [
        'user/pay.php',
        'user/deposit.php',
        'user/withdraw.php',
        'user/overview.php',
        'app/config/mainconfig.php',
        'app/config/database.php',
        'app/middlewares/check_session.php',
        'app/middlewares/is_login.php',
        '.htaccess',
    ]);

    function fim_get_root(): string {
        // Hitung root dari posisi file ini: app/middlewares/ → ../../../
        return rtrim(dirname(__DIR__, 2), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    }

    function fim_hash_file(string $absolute_path): ?string {
        if (!file_exists($absolute_path) || !is_readable($absolute_path)) return null;
        return hash_file('sha256', $absolute_path);
    }

    /**
     * Daftarkan baseline hash untuk semua file yang dipantau.
     * Dipanggil satu kali dari admin panel "Setel Baseline".
     */
    function fim_set_baseline(mysqli $db): array {
        $root    = fim_get_root();
        $results = [];

        foreach (FIM_WATCHED_FILES as $rel) {
            $abs  = $root . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            $hash = fim_hash_file($abs);
            $size = file_exists($abs) ? filesize($abs) : 0;

            if (!$hash) {
                $results[] = ['file' => $rel, 'status' => 'NOT_FOUND'];
                continue;
            }

            $stmt = $db->prepare(
                "INSERT INTO file_integrity_baseline (file_path, file_hash, file_size)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE file_hash=VALUES(file_hash), file_size=VALUES(file_size), last_updated=NOW()"
            );
            $stmt->bind_param('ssi', $rel, $hash, $size);
            $stmt->execute();
            $stmt->close();
            $results[] = ['file' => $rel, 'hash' => substr($hash,0,12).'...', 'size' => $size, 'status' => 'OK'];
        }

        return $results;
    }

    /**
     * Periksa integritas semua file yang dipantau.
     * Catat hasilnya ke file_integrity_log.
     * Return array file yang berubah.
     */
    function fim_check_integrity(mysqli $db): array {
        $root     = fim_get_root();
        $tampered = [];

        $baselines = [];
        $res = $db->query("SELECT file_path, file_hash FROM file_integrity_baseline");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $baselines[$row['file_path']] = $row['file_hash'];
            }
        }

        if (empty($baselines)) return []; // Belum ada baseline

        foreach (FIM_WATCHED_FILES as $rel) {
            $abs     = $root . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            $current = fim_hash_file($abs) ?? 'DELETED';
            $stored  = $baselines[$rel] ?? null;

            if (!$stored) continue; // Belum ada baseline untuk file ini

            $is_tampered = ($current !== $stored);
            $note = '';
            if ($current === 'DELETED') {
                $note = 'File DIHAPUS!';
            } elseif ($is_tampered) {
                $note = 'Hash berubah — kemungkinan dimodifikasi oleh pihak luar';
            }

            // Tulis ke log
            $stmt = $db->prepare(
                "INSERT INTO file_integrity_log (file_path, stored_hash, current_hash, is_tampered, tamper_note)
                 VALUES (?,?,?,?,?)"
            );
            $is_t = (int)$is_tampered;
            $stmt->bind_param('sssis', $rel, $stored, $current, $is_t, $note);
            $stmt->execute();
            $stmt->close();

            if ($is_tampered) {
                $tampered[] = [
                    'file'   => $rel,
                    'stored' => substr($stored, 0, 16) . '...',
                    'current'=> substr($current, 0, 16) . '...',
                    'note'   => $note,
                ];
            }
        }

        return $tampered;
    }

    /**
     * Cek cepat — apakah pay.php saat ini cocok dengan baseline?
     * Dipanggil dari dalam pay.php itu sendiri.
     */
    function fim_quick_check_pay(mysqli $db): bool {
        $root    = fim_get_root();
        $abs     = $root . 'user' . DIRECTORY_SEPARATOR . 'pay.php';
        $current = fim_hash_file($abs);
        if (!$current) return false;

        $res = $db->query("SELECT file_hash FROM file_integrity_baseline WHERE file_path='user/pay.php' LIMIT 1");
        if (!$res || $res->num_rows === 0) return true; // Belum ada baseline, anggap OK

        $row = $res->fetch_assoc();
        return $current === $row['file_hash'];
    }
}
