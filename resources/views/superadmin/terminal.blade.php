@extends('layouts.app')
@section('title', 'Terminal — Super Admin')
@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1">🖥️ Web Terminal</h3>
        <p class="text-muted small mb-0">
            PHP {{ $phpVersion }} &middot; user: <code>{{ $serverUser }}</code> &middot;
            root project: <code>{{ $basePath }}</code>
        </p>
    </div>
    <span class="badge bg-danger fs-6 px-3 py-2"><i class="bi bi-shield-lock"></i> Super Admin Only</span>
</div>

<div class="alert alert-warning d-flex align-items-start gap-2">
    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
    <div class="small">
        <strong>Gunakan dengan hati-hati.</strong> Terminal ini menjalankan perintah langsung di server
        (pengganti akses SSH cPanel). Perintah interaktif tidak didukung — gunakan opsi
        <code>--no-interaction</code>. Perintah berbahaya (rm root, shutdown, dll) otomatis diblokir
        dan <strong>semua aktivitas tercatat di Activity Log</strong>.
    </div>
</div>

<!-- Quick Commands -->
<div class="card card-stat p-3 mb-3">
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <span class="fw-semibold small text-muted me-1"><i class="bi bi-lightning-charge"></i> Cepat:</span>
        <button class="btn btn-sm btn-outline-primary js-quick" data-cmd="php artisan --version">artisan --version</button>
        <button class="btn btn-sm btn-outline-primary js-quick" data-cmd="php artisan migrate --force">migrate --force</button>
        <button class="btn btn-sm btn-outline-primary js-quick" data-cmd="php artisan migrate:status">migrate:status</button>
        <button class="btn btn-sm btn-outline-secondary js-quick" data-cmd="php artisan optimize:clear">optimize:clear</button>
        <button class="btn btn-sm btn-outline-secondary js-quick" data-cmd="php artisan config:clear && php artisan cache:clear && php artisan route:clear && php artisan view:clear">clear all cache</button>
        <button class="btn btn-sm btn-outline-secondary js-quick" data-cmd="php artisan route:list">route:list</button>
        <button class="btn btn-sm btn-outline-secondary js-quick" data-cmd="php artisan storage:link">storage:link</button>
        <button class="btn btn-sm btn-outline-info js-quick" data-cmd="composer dump-autoload">composer dump-autoload</button>
        <button class="btn btn-sm btn-outline-dark js-quick" data-cmd="ls -la">ls -la</button>
        <button class="btn btn-sm btn-outline-danger js-quick" data-cmd="tail -n 100 storage/logs/laravel.log">tail log</button>
        <button class="btn btn-sm btn-outline-warning js-quick" data-cmd="df -h && free -m 2>/dev/null || true">disk &amp; memory</button>
    </div>
</div>

<!-- Terminal Window -->
<div class="terminal-window">
    <div class="terminal-head">
        <span class="dot bg-danger"></span>
        <span class="dot bg-warning"></span>
        <span class="dot bg-success"></span>
        <span class="terminal-title"><i class="bi bi-terminal"></i> bash — {{ $serverUser }}@server</span>
        <button type="button" class="btn btn-sm btn-outline-light ms-auto py-0 px-2" id="btnClear" title="Bersihkan layar (Ctrl+L)">
            <i class="bi bi-trash3"></i> Clear
        </button>
    </div>
    <div class="terminal-body" id="termBody">
        <div class="term-line term-sys">InvoiceFlow Web Terminal — akses Super Admin</div>
        <div class="term-line term-sys">Ketik perintah lalu tekan Enter. Gunakan ↑/↓ untuk riwayat. "clear" untuk bersihkan layar.</div>
        <div class="term-line term-sys">&nbsp;</div>
    </div>
    <div class="terminal-input-row">
        <span class="term-prompt" id="termPrompt">{{ $serverUser }}@server:{{ \Illuminate\Support\Str::after($cwd, '/public_html') !== $cwd ? '~'.\Illuminate\Support\Str::after($cwd, '/public_html') : $cwd }}$</span>
        <input type="text" id="termInput" class="term-input" autocomplete="off" spellcheck="false"
               placeholder="php artisan …" autofocus>
        <button type="button" class="btn btn-sm btn-success px-3" id="btnRun">
            <span id="runIcon"><i class="bi bi-play-fill"></i></span>
            <span id="runSpinner" class="spinner-border spinner-border-sm d-none"></span>
        </button>
    </div>
</div>

@endsection

@push('styles')
<style>
    .terminal-window {
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #30363d;
        box-shadow: 0 12px 40px rgba(0,0,0,.35);
        background: #0d1117;
    }
    .terminal-head {
        display: flex; align-items: center; gap: 7px;
        background: #161b22; padding: 10px 14px;
        border-bottom: 1px solid #30363d;
    }
    .terminal-head .dot { width: 12px; height: 12px; border-radius: 50%; display: inline-block; }
    .terminal-title { color: #8b949e; font-size: 12.5px; margin-left: 8px; font-family: ui-monospace, Menlo, Consolas, monospace; }
    .terminal-body {
        height: 55vh; min-height: 380px; overflow-y: auto;
        padding: 14px 16px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
        font-size: 13px; line-height: 1.55; color: #c9d1d9;
        white-space: pre-wrap; word-break: break-word;
    }
    .term-line { white-space: pre-wrap; word-break: break-word; }
    .term-cmd  { color: #79c0ff; }
    .term-cmd::before { content: "$ "; color: #3fb950; }
    .term-err  { color: #f85149; }
    .term-sys  { color: #8b949e; }
    .term-meta { color: #d2a8ff; font-size: 12px; }
    .terminal-input-row {
        display: flex; align-items: center; gap: 8px;
        background: #161b22; border-top: 1px solid #30363d; padding: 10px 14px;
    }
    .term-prompt {
        color: #3fb950; font-size: 13px; white-space: nowrap;
        font-family: ui-monospace, Menlo, Consolas, monospace;
    }
    .term-input {
        flex: 1; background: transparent; border: none; outline: none;
        color: #c9d1d9; font-size: 13px; caret-color: #3fb950;
        font-family: ui-monospace, Menlo, Consolas, monospace;
    }
    .terminal-body::-webkit-scrollbar { width: 9px; }
    .terminal-body::-webkit-scrollbar-thumb { background: #30363d; border-radius: 8px; }
    .terminal-body::-webkit-scrollbar-track { background: transparent; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const body    = document.getElementById('termBody');
    const input   = document.getElementById('termInput');
    const prompt  = document.getElementById('termPrompt');
    const btnRun  = document.getElementById('btnRun');
    const icon    = document.getElementById('runIcon');
    const spinner = document.getElementById('runSpinner');
    const csrf    = document.querySelector('meta[name="csrf-token"]')?.content;
    // Fallback url() — tetap jalan walau route cache server basi
    const runUrl   = '{{ \Illuminate\Support\Facades\Route::has('superadmin.terminal.run') ? route('superadmin.terminal.run') : url('superadmin/terminal/run') }}';

    const HISTORY_KEY = 'terminal_history';
    let history = JSON.parse(localStorage.getItem(HISTORY_KEY) || '[]');
    let histIdx = history.length;
    let running = false;

    function esc(s) {
        const d = document.createElement('div');
        d.textContent = s ?? '';
        return d.innerHTML;
    }

    function print(text, cls) {
        const div = document.createElement('div');
        div.className = 'term-line ' + (cls || '');
        div.innerHTML = text;
        body.appendChild(div);
        body.scrollTop = body.scrollHeight;
    }

    function setPrompt(cwd) {
        const home = cwd.split('/public_html')[0] + '/public_html';
        let short = cwd.startsWith(home) ? '~' + cwd.slice(home.length) : cwd;
        prompt.textContent = '{{ $serverUser }}@server:' + short + '$';
    }
    setPrompt('{{ addslashes($cwd) }}');

    function clearScreen() {
        body.innerHTML = '';
    }

    async function runCommand(cmd) {
        if (running || !cmd.trim()) return;
        running = true;
        input.disabled = true;
        btnRun.disabled = true;
        icon.classList.add('d-none');
        spinner.classList.remove('d-none');

        print(esc(cmd), 'term-cmd');

        try {
            const res = await fetch(runUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ command: cmd }),
            });

            const data = await res.json();

            if (!res.ok) {
                // Validasi Laravel / throttle / 403
                const msg = data.message || ('HTTP ' + res.status);
                print(esc(msg), 'term-err');
            } else {
                if (data.output) print(esc(data.output), data.exit_code === 0 ? '' : 'term-err');
                if (data.cwd) setPrompt(data.cwd);
                print('↳ exit ' + data.exit_code + ' · ' + (data.duration ?? 0) + 's', 'term-meta');
            }
        } catch (e) {
            print('Gagal terhubung ke server: ' + e.message, 'term-err');
        } finally {
            running = false;
            input.disabled = false;
            btnRun.disabled = false;
            icon.classList.remove('d-none');
            spinner.classList.add('d-none');
            input.focus();
            body.scrollTop = body.scrollHeight;
        }
    }

    function submit() {
        const cmd = input.value.trim();
        if (!cmd) return;

        // Riwayat lokal (maks 100)
        if (history[history.length - 1] !== cmd) {
            history.push(cmd);
            if (history.length > 100) history = history.slice(-100);
            localStorage.setItem(HISTORY_KEY, JSON.stringify(history));
        }
        histIdx = history.length;

        input.value = '';

        if (cmd === 'clear' || cmd === 'cls') { clearScreen(); return; }
        runCommand(cmd);
    }

    btnRun.addEventListener('click', submit);
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); submit(); }
        else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (histIdx > 0) { histIdx--; input.value = history[histIdx] ?? ''; }
        }
        else if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (histIdx < history.length - 1) { histIdx++; input.value = history[histIdx] ?? ''; }
            else { histIdx = history.length; input.value = ''; }
        }
        else if (e.key === 'l' && e.ctrlKey) { e.preventDefault(); clearScreen(); }
    });

    // Tombol perintah cepat
    document.querySelectorAll('.js-quick').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (running) return;
            input.value = btn.dataset.cmd;
            submit();
        });
    });

    document.getElementById('btnClear').addEventListener('click', clearScreen);
})();
</script>
@endpush
