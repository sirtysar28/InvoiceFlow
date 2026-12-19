<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/**
 * Web Terminal — pengganti akses SSH cPanel.
 * HANYA Super Admin. Semua perintah dicatat ke Activity Log.
 */
class TerminalController extends Controller
{
    /** Maksimal durasi eksekusi satu perintah (detik). */
    private const TIMEOUT = 120;

    /** Maksimal karakter output yang dikirim ke browser. */
    private const MAX_OUTPUT = 100_000;

    public function index()
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403, 'Hanya Super Admin yang bisa mengakses Terminal.');

        return view('superadmin.terminal', [
            'cwd' => session('terminal.cwd', base_path()),
            'phpVersion' => PHP_VERSION,
            'serverUser' => get_current_user(),
            'basePath' => base_path(),
        ]);
    }

    public function run(Request $request)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Hanya Super Admin yang bisa mengakses Terminal.');

        $request->validate([
            'command' => 'required|string|max:2000',
        ]);

        $command = trim($request->input('command'));

        // ===== Guard: perintah berbahaya ditolak =====
        if ($reason = $this->isBlocked($command)) {
            ActivityLogger::log('terminal.blocked', 'Terminal', 'Perintah DIBLOKIR: ' . mb_substr($command, 0, 200) . " ({$reason})");

            return response()->json([
                'output' => "⛔ Perintah DITOLAK: {$reason}.\nPerintah ini berpotensi merusak server dan diblokir oleh sistem keamanan.",
                'exit_code' => 126,
                'cwd' => session('terminal.cwd', base_path()),
                'duration' => 0,
            ]);
        }

        // ===== Working directory (persist antar perintah, dikunci di dalam project) =====
        $cwd = session('terminal.cwd', base_path());
        if (!is_string($cwd) || !str_starts_with((string) realpath($cwd), base_path())) {
            $cwd = base_path();
        }

        // ===== Bungkus perintah: simpan exit code + PWD baru (agar `cd` bekerja) =====
        $wrapped = 'cd ' . $this->shellEscape($cwd) . '; ' . $command . "\n"
            . '__rc=$?; echo "__TERMINAL_PWD__:$(pwd)"; echo "__TERMINAL_RC__$__rc"';

        $start = microtime(true);

        $process = Process::fromShellCommandline(
            $wrapped,
            $cwd,
            [
                'TERM' => 'dumb',
                'COMPOSER_NO_INTERACTION' => '1',
                'COMPOSER_ALLOW_SUPERUSER' => '1',
            ],
            null,
            self::TIMEOUT,
        );

        try {
            $process->run();
            $output = $process->getOutput() . $process->getErrorOutput();
            $exitCode = $process->getExitCode() ?? 0;
            $timedOut = false;
        } catch (ProcessTimedOutException $e) {
            $output = $e->getProcess()->getOutput() . $e->getProcess()->getErrorOutput();
            $output .= "\n⏱️ Eksekusi dihentikan: perintah melebihi batas waktu " . self::TIMEOUT . " detik. (Perintah interaktif tidak didukung — gunakan opsi --no-interaction)";
            $exitCode = 124;
            $timedOut = true;
        } catch (\RuntimeException $e) {
            // Hosting mematikan proc_open/exec → Symfony Process tidak bisa jalan
            ActivityLogger::log('terminal.error', 'Terminal', 'Gagal start proses: ' . mb_substr($e->getMessage(), 0, 200));

            return response()->json([
                'output' => "⛔ Server tidak bisa menjalankan proses shell: {$e->getMessage()}\n\n"
                    . "Kemungkinan fungsi proc_open/exec diblokir oleh hosting.\n"
                    . "Cara mengaktifkan: cPanel → Select PHP Version → Options → Disable Functions →\n"
                    . "hapus proc_open, putenv, exec, escapeshellarg dari daftar → Save.",
                'exit_code' => 127,
                'cwd' => $cwd,
                'duration' => 0,
            ]);
        }

        $duration = round(microtime(true) - $start, 2);

        // ===== Parse marker PWD =====
        $pwd = null;
        if (preg_match('/__TERMINAL_PWD__:(.*)$/m', $output, $m)) {
            $pwd = trim($m[1]);
        }
        $output = preg_replace('/__TERMINAL_PWD__:.*\n?/m', '', $output);

        // ===== Parse marker exit code =====
        if (preg_match('/__TERMINAL_RC__(\d*)\s*$/m', $output, $m)) {
            $exitCode = $m[1] !== '' ? (int) $m[1] : 0;
        }
        $output = preg_replace('/__TERMINAL_RC__\d*\n?/m', '', $output);

        // ===== Update cwd hanya jika masih di dalam folder project =====
        if ($pwd && is_dir($pwd) && str_starts_with((string) realpath($pwd), base_path())) {
            session(['terminal.cwd' => realpath($pwd)]);
        }

        ActivityLogger::log('terminal.run', 'Terminal', 'Jalankan: ' . mb_substr($command, 0, 200) . " (exit {$exitCode}, {$duration}s)");

        return response()->json([
            'output' => mb_substr($output, -self::MAX_OUTPUT),
            'exit_code' => $exitCode,
            'cwd' => session('terminal.cwd', base_path()),
            'duration' => $duration,
            'timed_out' => $timedOut,
        ]);
    }

    /**
     * Escape argumen shell dengan aman.
     * escapeshellarg() sering DIBLOKIR shared hosting (disable_functions) → fallback manual.
     */
    private function shellEscape(string $value): string
    {
        if (function_exists('escapeshellarg')) {
            return escapeshellarg($value);
        }

        // Fallback POSIX: bungkus single-quote + escape quote di dalamnya
        return "'" . str_replace(["'", "\0"], ["'\\''", ''], $value) . "'";
    }

    /**
     * Daftar pola perintang berbahaya yang DITOLAK.
     * Super Admin tetap bebas menjalankan perintah lain (artisan, composer, git, dll).
     */
    private function isBlocked(string $command): ?string
    {
        $cmd = strtolower(preg_replace('/\s+/', ' ', $command));

        $patterns = [
            '/\brm\s+(-[a-z]+\s+)*\/( |$)/' => 'menghapus direktori root (rm /)',
            '/\bmkfs\b/' => 'memformat filesystem (mkfs)',
            '/\bdd\b[^|;&]*of=\/dev\//' => 'menimpa device mentah (dd of=/dev/...)',
            '/\b(shutdown|reboot|halt|poweroff)\b/' => 'mematikan/me-restart server',
            '/\binit\s+(0|6)\b/' => 'mengubah runlevel server',
            '/:\s*\(\s*\).*;.*:/' => 'fork bomb',
            '/chmod\s+-r\s+777\s+\/( |$)/' => 'chmod 777 pada root direktori',
            '/\bchattr\b/' => 'mengubah atribut file sistem (chattr)',
            '/\b(sh|bash|zsh)\s+-c\s*["\']?\s*rm\s/' => 'menyamarkan perintah rm',
        ];

        foreach ($patterns as $pattern => $reason) {
            if (preg_match($pattern, $cmd)) {
                return $reason;
            }
        }

        return null;
    }
}
