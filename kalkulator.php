<?php
/**
 * ==========================================================
 * KALKULATOR SEDERHANA (PHP MURNI) - SIAP JALAN DI XAMPP
 * ==========================================================
 * Nama   : Raka Sabari Pratama
 * Sekolah: SMKN 2 Ciliwung Bandung
 * Kelas  : X PPLG 1
 *
 * Catatan untuk siswa:
 * - File ini cukup ditaruh di folder htdocs (XAMPP), contoh:
 *   C:\xampp\htdocs\Tugas php\kalkulator.php
 * - Jalankan lewat browser:
 *   http://localhost/Tugas%20php/kalkulator.php
 *
 * Prinsip kerja:
 * - Tombol kalkulator membentuk "ekspresi" (contoh: 12.5+3*2).
 * - Saat tombol Enter (=) ditekan, ekspresi dikirim (POST) ke PHP.
 * - PHP menghitung hasil dengan parser sederhana (tanpa eval) agar aman.
 */
session_start();

/**
 * Mengecek apakah sebuah string adalah angka (float) yang valid.
 */
function is_valid_number_string(string $s): bool
{
    return (bool)preg_match('/^\d+(\.\d+)?$/', $s);
}

/**
 * Tokenizer: memecah ekspresi menjadi token angka dan operator.
 * Operator yang didukung: + - * / ( ) %
 *
 * Catatan:
 * - '%' di sini dianggap "persen" seperti di kalkulator HP:
 *   contoh: 50% = 0.5
 * - Kita tidak menggunakan "modulo".
 */
function tokenize_expression(string $expr): array
{
    $tokens = [];
    $len = strlen($expr);
    $i = 0;

    while ($i < $len) {
        $ch = $expr[$i];

        // Lewati spasi (seharusnya tidak ada, tapi jaga-jaga)
        if ($ch === ' ') {
            $i++;
            continue;
        }

        // Angka (boleh desimal)
        if (ctype_digit($ch) || $ch === '.') {
            $num = '';
            $dotCount = 0;

            while ($i < $len && (ctype_digit($expr[$i]) || $expr[$i] === '.')) {
                if ($expr[$i] === '.') {
                    $dotCount++;
                    if ($dotCount > 1) {
                        throw new Exception('Format desimal tidak valid (titik lebih dari satu).');
                    }
                }
                $num .= $expr[$i];
                $i++;
            }

            // "." saja itu tidak valid
            if ($num === '.' || $num === '') {
                throw new Exception('Format angka tidak valid.');
            }

            $tokens[] = $num;
            continue;
        }

        // Operator / tanda kurung
        if (strpos('+-*/()%',$ch) !== false) {
            $tokens[] = $ch;
            $i++;
            continue;
        }

        // Jika ada karakter lain, tolak
        throw new Exception('Karakter tidak diizinkan pada ekspresi.');
    }

    return $tokens;
}

/**
 * Mengubah token menjadi RPN (Reverse Polish Notation) memakai algoritma Shunting-yard.
 * RPN memudahkan evaluasi tanpa perlu eval().
 *
 * Prioritas operator:
 * - % (persen postfix) paling tinggi
 * - * dan / lebih tinggi dari + dan -
 */
function to_rpn(array $tokens): array
{
    $output = [];
    $stack = [];

    $precedence = [
        '+' => 1,
        '-' => 1,
        '*' => 2,
        '/' => 2,
        '%' => 3, // persen postfix
    ];

    $isOperator = function ($t) use ($precedence) {
        return isset($precedence[$t]);
    };

    for ($i = 0; $i < count($tokens); $i++) {
        $t = $tokens[$i];

        // Angka
        if (is_valid_number_string($t)) {
            $output[] = $t;
            continue;
        }

        // Kurung buka
        if ($t === '(') {
            $stack[] = $t;
            continue;
        }

        // Kurung tutup
        if ($t === ')') {
            while (!empty($stack) && end($stack) !== '(') {
                $output[] = array_pop($stack);
            }
            if (empty($stack) || end($stack) !== '(') {
                throw new Exception('Kurung tidak seimbang.');
            }
            array_pop($stack); // buang '('
            continue;
        }

        // Operator
        if ($isOperator($t)) {
            // Catatan: '%' adalah operator postfix, jadi:
            // - Ia harus muncul setelah angka atau ')' (contoh: (10+5)%)
            // - Kita tetap masukkan ke stack dengan prioritas tinggi.
            while (!empty($stack)) {
                $top = end($stack);
                if ($top === '(') {
                    break;
                }
                if ($isOperator($top) && $precedence[$top] >= $precedence[$t]) {
                    $output[] = array_pop($stack);
                    continue;
                }
                break;
            }
            $stack[] = $t;
            continue;
        }

        throw new Exception('Token tidak dikenal.');
    }

    while (!empty($stack)) {
        $top = array_pop($stack);
        if ($top === '(' || $top === ')') {
            throw new Exception('Kurung tidak seimbang.');
        }
        $output[] = $top;
    }

    return $output;
}

/**
 * Evaluasi RPN menjadi angka.
 * Validasi penting:
 * - Tidak boleh bagi 0
 * - Format token harus benar
 */
function eval_rpn(array $rpn): float
{
    $stack = [];

    foreach ($rpn as $t) {
        if (is_valid_number_string($t)) {
            $stack[] = (float)$t;
            continue;
        }

        // Persen postfix: hanya butuh 1 operand
        if ($t === '%') {
            if (count($stack) < 1) {
                throw new Exception('Operator persen membutuhkan 1 angka.');
            }
            $a = array_pop($stack);
            $stack[] = $a / 100.0;
            continue;
        }

        // Operator biasa: butuh 2 operand
        if (count($stack) < 2) {
            throw new Exception('Format ekspresi tidak valid.');
        }

        $b = array_pop($stack);
        $a = array_pop($stack);

        switch ($t) {
            case '+':
                $stack[] = $a + $b;
                break;
            case '-':
                $stack[] = $a - $b;
                break;
            case '*':
                $stack[] = $a * $b;
                break;
            case '/':
                if (abs($b) < 1e-12) {
                    throw new Exception('Tidak bisa membagi dengan nol.');
                }
                $stack[] = $a / $b;
                break;
            default:
                throw new Exception('Operator tidak dikenal.');
        }
    }

    if (count($stack) !== 1) {
        throw new Exception('Ekspresi tidak selesai dengan benar.');
    }

    return $stack[0];
}

/**
 * Fungsi utama untuk menghitung ekspresi dari input.
 * Di sini kita lakukan validasi sederhana sesuai ketentuan.
 */
function calculate_expression(string $expr): float
{
    $expr = trim($expr);
    if ($expr === '') {
        throw new Exception('Ekspresi tidak boleh kosong.');
    }

    // Hanya izinkan karakter tertentu (angka, operator, titik, spasi, kurung)
    // Penting: karena delimiter regex memakai '/', maka karakter '/' harus di-escape menjadi '\/'
    if (!preg_match('/^[0-9+\-*\/().%\s]+$/', $expr)) {
        throw new Exception('Ekspresi mengandung karakter yang tidak diizinkan.');
    }

    // Batasi panjang agar tidak berlebihan
    if (strlen($expr) > 200) {
        throw new Exception('Ekspresi terlalu panjang.');
    }

    // Hilangkan spasi
    $expr = preg_replace('/\s+/', '', $expr);

    // Validasi awal: tidak boleh mulai dengan * / )
    if (preg_match('/^[*\/)]/', $expr)) {
        throw new Exception('Ekspresi tidak valid (awal ekspresi).');
    }

    // Tokenize -> RPN -> Evaluasi
    $tokens = tokenize_expression($expr);

    // Tambahan validasi sederhana:
    // - Operator + - * / tidak boleh berurutan (contoh: 1++2)
    // - Tetapi kita izinkan "(-" lewat tombol (misal: (0-5))
    for ($i = 0; $i < count($tokens) - 1; $i++) {
        $a = $tokens[$i];
        $b = $tokens[$i + 1];
        if (preg_match('/^[+\-*\/]$/', $a) && preg_match('/^[+\-*\/]$/', $b)) {
            throw new Exception('Operator tidak boleh berurutan.');
        }
    }

    $rpn = to_rpn($tokens);
    return eval_rpn($rpn);
}

$expression = '';
$result = null;
$error = '';

// History disimpan di session agar tidak hilang saat refresh
if (!isset($_SESSION['calc_history']) || !is_array($_SESSION['calc_history'])) {
    $_SESSION['calc_history'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'clear_history') {
        $_SESSION['calc_history'] = [];
    } else {
        $expression = (string)($_POST['expression'] ?? '');

        try {
            $value = calculate_expression($expression);

            // Rapikan tampilan angka: hilangkan .0 jika bilangan bulat
            if (abs($value - round($value)) < 1e-12) {
                $formatted = (string)(int)round($value);
            } else {
                // batasi jumlah digit desimal supaya rapi
                $formatted = rtrim(rtrim(number_format($value, 10, '.', ''), '0'), '.');
            }

            $result = $formatted;
            $_SESSION['calc_history'][] = $expression . ' = ' . $formatted;
            if (count($_SESSION['calc_history']) > 10) {
                $_SESSION['calc_history'] = array_slice($_SESSION['calc_history'], -10);
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Kalkulator PHP - Tema Ungu</title>
    <style>
        :root{
            --bg: #0f0a1a;
            --card: rgba(255,255,255,0.08);
            --card2: rgba(255,255,255,0.06);
            --border: rgba(255,255,255,0.16);
            --text: rgba(255,255,255,0.92);
            --muted: rgba(255,255,255,0.65);
            --accent: #a855f7;     /* ungu */
            --accent2:#7c3aed;     /* ungu gelap */
            --danger:#fb7185;
            --shadow: 0 18px 50px rgba(0,0,0,0.45);
        }

        *{ box-sizing: border-box; }
        body{
            margin:0;
            min-height:100vh;
            display:flex;
            align-items:center;
            justify-content:center;
            padding:24px;
            color:var(--text);
            font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial, "Noto Sans", "Liberation Sans", sans-serif;
            background:
                radial-gradient(1000px 600px at 20% 10%, rgba(168,85,247,0.25), transparent 60%),
                radial-gradient(900px 600px at 80% 20%, rgba(124,58,237,0.18), transparent 60%),
                radial-gradient(900px 650px at 50% 100%, rgba(251,113,133,0.10), transparent 60%),
                var(--bg);
        }

        .wrap{
            width:min(1000px, 100%);
            display:grid;
            grid-template-columns: 360px 1fr;
            gap:18px;
        }

        @media (max-width: 900px){
            .wrap{ grid-template-columns: 1fr; }
        }

        .calc{
            border:1px solid var(--border);
            background: linear-gradient(180deg, rgba(255,255,255,0.10), rgba(255,255,255,0.06));
            border-radius: 18px;
            padding:16px;
            box-shadow: var(--shadow);
            backdrop-filter: blur(10px);
        }

        .brand{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:12px;
            margin-bottom:10px;
        }
        .brand .title{
            font-weight:700;
            letter-spacing: .2px;
        }
        .brand .hint{
            font-size:12px;
            color:var(--muted);
        }

        .screen{
            width:100%;
            border-radius: 14px;
            padding:12px;
            border:1px solid var(--border);
            background: rgba(0,0,0,0.25);
            margin-bottom:12px;
        }
        .screen input{
            width:100%;
            border:none;
            outline:none;
            background: transparent;
            color:var(--text);
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
        }
        .screen .expr{
            font-size:13px;
            color:var(--muted);
            padding:2px 0 6px 0;
        }
        .screen .res{
            font-size:32px;
            font-weight:700;
            text-align:right;
            padding:2px 0;
        }

        .msg{
            margin:10px 0 0 0;
            padding:10px 12px;
            border-radius: 12px;
            border:1px solid rgba(251,113,133,0.35);
            background: rgba(251,113,133,0.10);
            color: rgba(255,255,255,0.92);
            font-size:13px;
        }

        .keys{
            display:grid;
            grid-template-columns: repeat(4, 1fr);
            gap:10px;
            margin-top:12px;
        }

        button.key{
            height:54px;
            border-radius: 14px;
            border:1px solid var(--border);
            background: rgba(255,255,255,0.07);
            color: var(--text);
            font-size:16px;
            font-weight:700;
            cursor:pointer;
            transition: transform .06s ease, background .15s ease, border-color .15s ease;
            user-select:none;
        }
        button.key:hover{ background: rgba(255,255,255,0.10); }
        button.key:active{ transform: translateY(1px) scale(0.99); }

        .op{ background: rgba(168,85,247,0.18); border-color: rgba(168,85,247,0.35); }
        .op:hover{ background: rgba(168,85,247,0.24); }

        .danger{ background: rgba(251,113,133,0.14); border-color: rgba(251,113,133,0.35); }
        .danger:hover{ background: rgba(251,113,133,0.18); }

        .enter{
            grid-column: span 2;
            background: linear-gradient(180deg, rgba(168,85,247,0.90), rgba(124,58,237,0.90));
            border-color: rgba(255,255,255,0.20);
        }
        .enter:hover{ filter: brightness(1.03); }

        .zero{ grid-column: span 2; text-align:left; padding-left:22px; }

        .side{
            border:1px solid var(--border);
            border-radius: 18px;
            padding:16px;
            background: linear-gradient(180deg, rgba(255,255,255,0.08), rgba(255,255,255,0.04));
            box-shadow: var(--shadow);
            backdrop-filter: blur(10px);
        }
        .side h3{
            margin:0 0 10px 0;
            font-size:15px;
        }
        .side p{
            margin:0 0 10px 0;
            color:var(--muted);
            font-size:13px;
            line-height:1.5;
        }
        .history{
            margin-top:12px;
            padding-top:12px;
            border-top: 1px solid rgba(255,255,255,0.12);
        }
        ul{
            margin:10px 0 0 0;
            padding:0 0 0 18px;
            color: rgba(255,255,255,0.85);
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
            font-size:13px;
        }
        li{ margin:6px 0; }
        .small-actions{
            display:flex;
            gap:10px;
            flex-wrap:wrap;
            margin-top:10px;
        }
        .small-actions button{
            border-radius: 12px;
            padding:10px 12px;
            border:1px solid var(--border);
            background: rgba(255,255,255,0.06);
            color: var(--text);
            cursor:pointer;
            font-weight:700;
            font-size:13px;
        }
        .small-actions button:hover{ background: rgba(255,255,255,0.10); }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="calc">
            <div class="brand">
                <div class="title">Kalkulator PHP</div>
                <div class="hint">Raka X PPLG 1 • SMKN 2 BDG</div>
            </div>

            <form method="post" id="calcForm" autocomplete="off">
                <!-- expression adalah teks yang akan dihitung oleh PHP -->
                <input type="hidden" name="expression" id="expression" value="<?php echo htmlspecialchars($expression); ?>" />

                <div class="screen">
                    <!-- exprDisplay hanya untuk tampilan (readonly) -->
                    <input class="expr" id="expressionDisplay" type="text" readonly value="<?php echo htmlspecialchars($expression); ?>" />
                    <input class="res" id="result" type="text" readonly value="<?php
                        if ($error !== '') { echo 'Error'; }
                        else if ($result !== null) { echo htmlspecialchars((string)$result); }
                        else { echo '0'; }
                    ?>" />
                </div>

                <?php if ($error !== ''): ?>
                    <div class="msg"><strong>Pesan:</strong> <?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <div class="keys" aria-label="Tombol kalkulator">
                    <!-- Baris 1 -->
                    <button class="key danger" type="button" data-action="ac">AC</button>
                    <button class="key" type="button" data-action="del">⌫</button>
                    <button class="key op" type="button" data-value="%">%</button>
                    <button class="key op" type="button" data-value="/">÷</button>

                    <!-- Baris 2 -->
                    <button class="key" type="button" data-value="7">7</button>
                    <button class="key" type="button" data-value="8">8</button>
                    <button class="key" type="button" data-value="9">9</button>
                    <button class="key op" type="button" data-value="*">×</button>

                    <!-- Baris 3 -->
                    <button class="key" type="button" data-value="4">4</button>
                    <button class="key" type="button" data-value="5">5</button>
                    <button class="key" type="button" data-value="6">6</button>
                    <button class="key op" type="button" data-value="-">−</button>

                    <!-- Baris 4 -->
                    <button class="key" type="button" data-value="1">1</button>
                    <button class="key" type="button" data-value="2">2</button>
                    <button class="key" type="button" data-value="3">3</button>
                    <button class="key op" type="button" data-value="+">+</button>

                    <!-- Baris 5 -->
                    <button class="key zero" type="button" data-value="0">0</button>
                    <button class="key" type="button" data-value=".">.</button>
                    <button class="key enter" type="submit">Enter (=)</button>
                </div>
            </form>
        </div>

        <div class="side">
            <h3>Petunjuk singkat</h3>
            <p>
                Gunakan tombol angka dan operasi seperti kalkulator HP.
                Saat menekan <strong>Enter (=)</strong>, perhitungan dilakukan oleh <strong>PHP</strong>
                dan hasilnya tampil di layar yang sama.
            </p>
            <p>
                Validasi yang diterapkan: ekspresi tidak boleh kosong, karakter harus aman,
                kurung harus seimbang, dan pembagian dengan nol akan ditolak.
            </p>

            <div class="history">
                <h3>Riwayat (maks 10)</h3>
                <?php if (empty($_SESSION['calc_history'])): ?>
                    <p>Belum ada riwayat.</p>
                <?php else: ?>
                    <ul id="history-list">
                        <?php foreach (array_reverse($_SESSION['calc_history']) as $item): ?>
                            <li><?php echo htmlspecialchars($item); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <div class="small-actions">
                    <form method="post">
                        <input type="hidden" name="action" value="clear_history" />
                        <button type="submit">Hapus riwayat</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // =========================================================
        // Bagian JavaScript: hanya untuk UI tombol (membangun ekspresi)
        // Perhitungan tetap dilakukan oleh PHP saat submit.
        // =========================================================

        const display = document.getElementById('result');
        const expressionHidden = document.getElementById('expression');
        const expressionDisplay = document.getElementById('expressionDisplay');
        const form = document.getElementById('calcForm');

        // Ekspresi awal dari PHP (kalau user sebelumnya submit)
        let currentExpression = expressionHidden.value || '';

        function syncDisplays() {
            expressionHidden.value = currentExpression;
            expressionDisplay.value = currentExpression;
            if (currentExpression === '') {
                // Jika kosong, tampilkan 0 seperti kalkulator HP
                if (display.value !== 'Error') display.value = '0';
            }
        }

        function isOperator(ch) {
            return ['+','-','*','/'].includes(ch);
        }

        function appendValue(val) {
            // Jika sebelumnya error, mulai ulang
            if (display.value === 'Error') {
                currentExpression = '';
                display.value = '0';
            }

            const last = currentExpression.slice(-1);

            // Aturan sederhana:
            // - jangan mulai dengan * atau /
            if ((val === '*' || val === '/') && currentExpression === '') return;

            // - jangan dua operator berurutan (ganti operator terakhir)
            if (isOperator(val) && isOperator(last)) {
                currentExpression = currentExpression.slice(0, -1) + val;
                syncDisplays();
                return;
            }

            // - '.' tidak boleh dobel dalam satu angka (cek sampai operator terakhir)
            if (val === '.') {
                const parts = currentExpression.split(/[\+\-\*\/\(\)]/);
                const lastNumber = parts[parts.length - 1] || '';
                if (lastNumber.includes('.')) return;
                // '.' tidak boleh langsung setelah '%'
                if (last === '%') return;
            }

            // - '%' (persen) hanya boleh setelah angka atau ')'
            if (val === '%') {
                if (currentExpression === '') return;
                if (!( /\d|\)/.test(last) )) return;
                // jangan dobel %%
                if (last === '%') return;
            }

            // - jika terakhir adalah ')', maka tidak boleh langsung angka tanpa operator
            if (/\d/.test(val) && last === ')') return;

            currentExpression += val;
            syncDisplays();
        }

        function clearAll() {
            currentExpression = '';
            display.value = '0';
            syncDisplays();
        }

        function backspace() {
            currentExpression = currentExpression.slice(0, -1);
            syncDisplays();
        }

        // Event tombol
        document.querySelectorAll('button.key').forEach(btn => {
            const value = btn.getAttribute('data-value');
            const action = btn.getAttribute('data-action');

            if (value) {
                btn.addEventListener('click', () => appendValue(value));
            }
            if (action === 'ac') {
                btn.addEventListener('click', clearAll);
            }
            if (action === 'del') {
                btn.addEventListener('click', backspace);
            }
        });

        // Agar ketika submit, hidden input sudah terbaru
        form.addEventListener('submit', (e) => {
            syncDisplays();
            if (currentExpression.trim() === '') {
                // validasi sederhana di sisi client (server tetap validasi)
                e.preventDefault();
                display.value = 'Error';
            }
        });

        // Shortcut keyboard (opsional, membantu)
        document.addEventListener('keydown', (e) => {
            const k = e.key;
            if ((k >= '0' && k <= '9') || ['+','-','*','/','.','%','(',')'].includes(k)) {
                appendValue(k);
                return;
            }
            if (k === 'Backspace') {
                backspace();
                return;
            }
            if (k === 'Escape') {
                clearAll();
                return;
            }
            if (k === 'Enter' || k === '=') {
                // Submit form (perhitungan oleh PHP)
                form.requestSubmit();
            }
        });

        // Inisialisasi layar
        syncDisplays();
    </script>
</body>
</html>


