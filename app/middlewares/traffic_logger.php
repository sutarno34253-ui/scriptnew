<?php
/**
 * Traffic Logger Middleware
 * Mencatat semua request HTTP ke tabel traffic_logs
 * Auto-dipanggil dari mainconfig.php untuk semua halaman
 */
if (!defined('TRAFFIC_LOGGER_INCLUDED')) {
    define('TRAFFIC_LOGGER_INCLUDED', true);

    function tl_get_real_ip(): string {
        $keys = ['HTTP_CF_CONNECTING_IP','HTTP_X_REAL_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'];
        foreach ($keys as $k) {
            if (!empty($_SERVER[$k])) {
                $ip = trim(explode(',', $_SERVER[$k])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
            }
        }
        return '0.0.0.0';
    }

    function tl_detect_suspicious(string $uri, string $qs, string $ua, string $method): array {
        $score  = 0;
        $reason = [];

        // SQL Injection patterns
        $sql_pat = ['union select','1=1','or 1=1','drop table','insert into','exec(',
                    'benchmark(','sleep(','information_schema','load_file','outfile'];
        $haystack = strtolower($uri . $qs);
        foreach ($sql_pat as $p) {
            if (str_contains($haystack, $p)) { $score += 30; $reason[] = "SQLi:$p"; break; }
        }

        // Path traversal
        if (preg_match('/\.\.(\/|\\\\)/', $uri . $qs)) {
            $score += 40; $reason[] = 'Path Traversal';
        }

        // XSS patterns
        if (preg_match('/<script|javascript:|onerror=|onload=/i', $uri . $qs)) {
            $score += 30; $reason[] = 'XSS Attempt';
        }

        // Shell injection via query string
        if (preg_match('/(\beval\b|\bbase64_decode\b|\bsystem\b|\bexec\b|\bpassthru\b)/i', $qs)) {
            $score += 50; $reason[] = 'Shell Injection QS';
        }

        // Suspicious file extensions in URI
        if (preg_match('/\.(aspx?|jsp|cgi|pl|py|sh|bash|rb)$/i', $uri)) {
            $score += 20; $reason[] = 'Suspicious Extension';
        }

        // Suspicious User-Agent (scanner / hacking tools)
        $bad_ua = ['sqlmap','nikto','nmap','masscan','zgrab','nessus','openvas',
                   'dirbuster','gobuster','wfuzz','hydra','medusa','burpsuite',
                   'w3af','acunetix','havij','nuclei','whatweb','curl/','python-requests'];
        $ua_low = strtolower($ua);
        foreach ($bad_ua as $b) {
            if (str_contains($ua_low, $b)) { $score += 60; $reason[] = "BotUA:$b"; break; }
        }

        // Empty user-agent (bot mentah)
        if (empty(trim($ua))) { $score += 15; $reason[] = 'Empty UA'; }

        // Dangerous POST keys (potential file write / code injection)
        if ($method === 'POST' && !empty($_POST)) {
            $dangerous_keys = ['file','upload','cmd','exec','code','php','eval','shell','payload'];
            foreach (array_keys($_POST) as $pk) {
                foreach ($dangerous_keys as $dk) {
                    if (str_contains(strtolower($pk), $dk)) {
                        $score += 50; $reason[] = "DangerousPOST:$pk"; break 2;
                    }
                }
            }
        }

        // File write functions in URL
        if (preg_match('/file_(put_contents|get_contents|write)|fwrite|fopen/i', $qs)) {
            $score += 70; $reason[] = 'File Write Attempt';
        }

        // Double extension (bypass upload filter)
        if (preg_match('/\.(php|phtml|php5|phar)\.(jpg|png|gif|jpeg)/i', $uri)) {
            $score += 60; $reason[] = 'Double Extension';
        }

        return [
            'is_suspicious' => $score >= 20,
            'risk_score'    => min($score, 100),
            'reason'        => implode(', ', $reason)
        ];
    }

    /**
     * Catat satu request ke DB.
     * user_id & user_phone opsional — jika null, akan dicoba dari $_SESSION otomatis.
     */
    function log_traffic(mysqli $db, ?int $user_id = null, ?string $user_phone = null): void {
        try {
            // Auto-detect user dari session jika tidak di-pass secara eksplisit
            if ($user_id === null && isset($_SESSION['user']['id'])) {
                $user_id    = (int)$_SESSION['user']['id'];
                $user_phone = $_SESSION['user']['phone'] ?? null;
            }

            $ip        = tl_get_real_ip();
            $uri       = $_SERVER['REQUEST_URI']    ?? '';
            $method    = $_SERVER['REQUEST_METHOD'] ?? 'GET';
            $ua        = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
            $referer   = substr($_SERVER['HTTP_REFERER']    ?? '', 0, 500);
            $qs        = substr($_SERVER['QUERY_STRING']    ?? '', 0, 500);
            $sess_id   = session_id() ?: '';

            // Derive page_file dari URI
            $page_file = basename(parse_url($uri, PHP_URL_PATH) ?? '');
            if (empty($page_file)) $page_file = 'index.php';

            // POST keys saja (bukan value, demi privasi)
            $post_keys = !empty($_POST) ? implode(',', array_keys($_POST)) : null;

            // Deteksi pattern berbahaya
            $susp   = tl_detect_suspicious($uri, $qs, $ua, $method);
            $is_s   = (int)$susp['is_suspicious'];
            $risk   = (int)$susp['risk_score'];
            $reason = $susp['reason'];

            $stmt = $db->prepare(
                "INSERT INTO traffic_logs
                 (page_uri, page_file, method, ip, user_agent, referer, user_id, user_phone,
                  session_id, query_string, post_keys, is_suspicious, suspicious_reason, risk_score)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
            );
            if (!$stmt) return;

            $stmt->bind_param(
                'sssssssissssis',
                $uri, $page_file, $method, $ip, $ua, $referer,
                $user_id, $user_phone, $sess_id, $qs, $post_keys,
                $is_s, $reason, $risk
            );
            $stmt->execute();
            $stmt->close();

        } catch (Throwable $e) {
            error_log('[TrafficLogger] ' . $e->getMessage());
        }
    }

    /**
     * Auto-logger: dipanggil otomatis dari mainconfig untuk semua halaman.
     * Skip halaman admin, aset statis, dan request AJAX internal.
     */
    function tl_auto_log(mysqli $db): void {
        $uri = $_SERVER['REQUEST_URI'] ?? '';

        // Skip halaman admin (231198/) — admin punya logger sendiri jika perlu
        if (preg_match('#/' . ADMIN_PATH . '/#', $uri)) return;

        // Skip aset statis (css, js, gambar, font)
        if (preg_match('/\.(css|js|png|jpg|jpeg|gif|ico|svg|woff2?|ttf|eot|map|webp)(\?.*)?$/i', $uri)) return;

        // Skip AJAX proxy (qr_image action, dll) untuk kurangi noise
        if (str_contains($uri, 'action=qr_image')) return;

        // Skip cron jobs
        if (preg_match('#/cron/#', $uri)) return;

        log_traffic($db);
    }
}
