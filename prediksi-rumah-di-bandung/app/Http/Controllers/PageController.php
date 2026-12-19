<?php

namespace App\Http\Controllers;

use App\Models\Riwayat;
use App\Models\User;
use App\Services\GeminiInsightService;
use App\Services\ModelApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Pagination\LengthAwarePaginator;

class PageController extends Controller
{
    private const DEMO_EMAIL = 'demo@gmail.com';
    private const DEMO_PASS = 'password123';

    // ================= Beranda =================
    public function home()
    {
        return view('home');
    }

    // ================= Auth (DUMMY) =================
    public function loginForm()
    {
        return view('auth.login');
    }

    public function loginStore(Request $r)
    {
        $email = strtolower(trim((string) $r->input('email')));
        $password = (string) $r->input('password');

        $user = User::where('email', $email)->first();
        if ($user && Hash::check($password, $user->password)) {
            $r->session()->regenerate();
            session(['user' => ['name' => $user->name, 'email' => $user->email]]);
            return redirect()->route('home');
        }

        if ($email === self::DEMO_EMAIL && $password === self::DEMO_PASS) {
            $r->session()->regenerate();
            session(['user' => ['name' => 'Demo Pengguna', 'email' => self::DEMO_EMAIL]]);
            return redirect()->route('home');
        }

        // Pesan sengaja tidak menyebut mana yang salah
        return back()->withInput($r->only('email'))->withErrors(['login' => 'Email atau password salah.']);
    }

    public function registerForm()
    {
        return view('auth.register');
    }

    public function registerStore(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'regex:/@gmail\.com$/i'],
            'password' => 'required|min:8|confirmed',
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.regex' => 'Email harus berakhiran @gmail.com.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $email = strtolower(trim($data['email']));
        if ($email === self::DEMO_EMAIL || User::where('email', $email)->exists()) {
            return back()->withInput($r->only('name', 'email'))->withErrors(['email' => 'Email sudah terdaftar.']);
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $email,
            'password' => Hash::make($data['password']),
        ]);

        $r->session()->regenerate();
        session(['user' => ['name' => $user->name, 'email' => $user->email]]);
        return redirect()->route('home')->with('success', 'Pendaftaran berhasil.');
    }

    public function forgotForm()
    {
        return view('auth.forgot');
    }

    public function forgotDone(Request $r)
    {
        $r->validate(['password' => 'required|min:8|confirmed']);
        return redirect()->route('login')->with('success', 'Password berhasil diubah.');
    }

    public function logout(Request $r)
    {
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('home');
    }

    // ================= Prediksi =================
    public function predictForm()
    {
        return view('predict');
    }

    public function predictStore(Request $r, ModelApiService $modelApi)
    {
        $d = $r->validate([
            'tanah' => 'required|integer|min:1|max:100000',
            'bangunan' => 'required|integer|min:1|max:100000',
            'kt' => 'required|integer|min:1|max:50',
            'km' => 'required|integer|min:1|max:50',
            'garasi' => 'required|integer|min:0|max:20',
            'sertifikat' => 'nullable|in:SHM,HGB,Girik,Lainnya',
            'listrik' => 'nullable|in:900,1300,2200,3500,4400,5500',
            'furnishing' => 'nullable|in:Tanpa furnitur,Semi furnished,Fully furnished',
            'deskripsi' => 'nullable|string|max:1000',
            'alamat' => 'required|string|max:500',
            'lat' => 'required|numeric|between:-7.25,-6.70',
            'lng' => 'required|numeric|between:107.40,107.90',
            'mdpl' => 'required|numeric|between:300,2500',
        ], [
            'lat.between' => 'Lokasi di luar Bandung Raya.',
            'lng.between' => 'Lokasi di luar Bandung Raya.',
        ]);

        try {
            $harga = (int) round($modelApi->predict($d));
        } catch (\RuntimeException $e) {
            return redirect()->route('predict')->withInput()->withErrors(['prediksi' => $e->getMessage()]);
        }

        $riwayat = Riwayat::create([
            'user_email' => $this->emailUser(),
            'alamat' => $d['alamat'],
            'lat' => $d['lat'],
            'lng' => $d['lng'],
            'mdpl' => (int) round($d['mdpl']),
            'tanah' => $d['tanah'],
            'bangunan' => $d['bangunan'],
            'kt' => $d['kt'],
            'km' => $d['km'],
            'garasi' => $d['garasi'],
            'sertifikat' => $d['sertifikat'] ?? null,
            'listrik' => $d['listrik'] ?? null,
            'furnishing' => $d['furnishing'] ?? null,
            'deskripsi' => $d['deskripsi'] ?? null,
            'harga' => $harga,
            'insight' => app(GeminiInsightService::class)->generate($d, $harga),
        ]);

        return redirect()->route('result', $riwayat->id);
    }

    public function result(Request $r, $id)
    {
        // Hanya riwayat milik user yang sedang login; kalau bukan miliknya, 404
        $row = Riwayat::where('user_email', $this->emailUser())->findOrFail((int) $id);
        $item = $this->keArray($row);

        if ($r->query('insight') === 'gagal') {
            $item['insight'] = null; // untuk menguji tampilan "Insight belum tersedia"
        }
        return view('result', compact('item'));
    }

    // ================= Riwayat =================
    public function history(Request $r)
    {
        $semua = Riwayat::where('user_email', $this->emailUser())
            ->latest()
            ->get()
            ->map(fn ($m) => $this->keArray($m))
            ->all();
        $total = count($semua);

        // Parameter dari form pencarian/filter (GET)
        $q = mb_strtolower(trim((string) $r->query('q')));
        $harga = (string) $r->query('harga', 'all');      // all | 0-1 | 1-2 | 2-4 | 4-99 (miliar rupiah)
        $kt = (int) $r->query('kt', 0);                    // minimal kamar tidur
        $insight = (string) $r->query('insight', 'all');   // all | ada | belum
        $dari = (string) $r->query('dari');                // Y-m-d
        $sampai = (string) $r->query('sampai');            // Y-m-d
        $sort = (string) $r->query('sort', 'terbaru');
        $per = in_array((int) $r->query('per'), [5, 10, 20], true) ? (int) $r->query('per') : 5;

        $hasil = collect($semua)->filter(function ($it) use ($q, $harga, $kt, $insight, $dari, $sampai) {
            if ($q !== '') {
                $teks = mb_strtolower(implode(' ', [$it['alamat'], $it['deskripsi'] ?? '', $it['sertifikat'] ?? '', $it['furnishing'] ?? '']));
                if (!str_contains($teks, $q)) return false;
            }
            if (preg_match('/^(\d+)-(\d+)$/', $harga, $m)) {
                if ($it['harga'] < $m[1] * 1e9 || $it['harga'] >= $m[2] * 1e9) return false;
            }
            if ($kt > 0 && $it['kt'] < $kt) return false;
            if ($insight === 'ada' && !$it['insight']) return false;
            if ($insight === 'belum' && $it['insight']) return false;
            if ($dari !== '' && $it['ts'] < strtotime($dari . ' 00:00:00')) return false;
            if ($sampai !== '' && $it['ts'] > strtotime($sampai . ' 23:59:59')) return false;
            return true;
        });

        $hasil = match ($sort) {
            'terlama' => $hasil->sortBy('ts'),
            'harga_tinggi' => $hasil->sortByDesc('harga'),
            'harga_rendah' => $hasil->sortBy('harga'),
            'tanah_besar' => $hasil->sortByDesc('tanah'),
            'alamat' => $hasil->sortBy('alamat'),
            default => $hasil->sortByDesc('ts'),
        };
        $hasil = $hasil->values();

        $page = max(1, (int) $r->query('page', 1));
        $items = (new LengthAwarePaginator(
            $hasil->slice(($page - 1) * $per, $per)->values()->all(), $hasil->count(), $per, $page, ['path' => $r->url()]
        ))->withQueryString();

        $aktif = collect($r->only(['q', 'harga', 'kt', 'insight', 'dari', 'sampai']))
            ->filter(fn($v) => $v !== null && $v !== '' && $v !== 'all' && $v !== '0')->isNotEmpty();

        return view('history', compact('items', 'total', 'aktif'));
    }

    public function historyDestroy($id)
    {
        Riwayat::where('user_email', $this->emailUser())->where('id', (int) $id)->delete();
        return redirect()->route('history')->with('success', 'Riwayat dihapus.');
    }

    // ================= Peta & Profil =================
    public function map()
    {
        return view('map');
    }

    public function profile()
    {
        return view('profile');
    }

    public function profileUpdate(Request $r)
    {
        // Satu form: data akun + (opsional) ganti password
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'regex:/@gmail\.com$/i'],
            'password_lama' => 'nullable|required_with:password_baru',
            'password_baru' => 'nullable|min:8|confirmed|required_with:password_lama',
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.regex' => 'Email harus berakhiran @gmail.com.',
            'password_lama.required_with' => 'Password lama wajib diisi untuk mengubah password.',
            'password_baru.required_with' => 'Password baru wajib diisi.',
            'password_baru.min' => 'Password baru minimal 8 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $oldEmail = strtolower($this->emailUser());
        $newEmail = strtolower(trim($d['email']));
        $user = User::where('email', $oldEmail)->first();

        if (filled($d['password_lama'] ?? null)) {
            $validOld = $user
                ? Hash::check($d['password_lama'], $user->password)
                : ($oldEmail === self::DEMO_EMAIL && $d['password_lama'] === self::DEMO_PASS);

            if (!$validOld) {
                return back()->withInput($r->only('name', 'email'))->withErrors(['password_lama' => 'Password lama salah.']);
            }
        }

        if ($user) {
            if ($newEmail !== $oldEmail && User::where('email', $newEmail)->exists()) {
                return back()->withInput($r->only('name', 'email'))->withErrors(['email' => 'Email sudah terdaftar.']);
            }

            $user->name = $d['name'];
            $user->email = $newEmail;
            if (filled($d['password_baru'] ?? null)) {
                $user->password = Hash::make($d['password_baru']);
            }
            $user->save();

            if ($newEmail !== $oldEmail) {
                Riwayat::where('user_email', $oldEmail)->update(['user_email' => $newEmail]);
            }
        }

        session(['user' => ['name' => $d['name'], 'email' => $newEmail]]);
        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function profileDestroy(Request $r)
    {
        $email = strtolower($this->emailUser());
        $r->validate([
            'confirm_email' => ['required', 'email'],
            'confirm_delete' => ['required', 'string'],
        ], [
            'confirm_email.required' => 'Email konfirmasi wajib diisi.',
            'confirm_delete.required' => 'Ketik DELETE untuk konfirmasi.',
        ]);

        if (strtolower(trim((string) $r->input('confirm_email'))) !== $email) {
            return back()->withErrors(['delete_account' => 'Email konfirmasi tidak sesuai dengan akun Anda.']);
        }

        if (strtoupper(trim((string) $r->input('confirm_delete'))) !== 'DELETE') {
            return back()->withErrors(['delete_account' => 'Ketik kata DELETE dengan benar untuk menghapus akun.']);
        }

        Riwayat::where('user_email', $email)->delete();
        User::where('email', $email)->delete();

        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Akun dan seluruh riwayat Anda telah dihapus.');
    }

    // ================= Pembantu =================
    private function emailUser(): string
    {
        return (string) session('user.email', '');
    }

    /** Ubah satu baris tabel riwayat menjadi array yang dipakai halaman hasil dan riwayat. */
    private function keArray(Riwayat $m): array
    {
        return [
            'id' => $m->id,
            'tanggal' => $m->created_at->format('d/m/Y H:i'),
            'ts' => $m->created_at->timestamp,
            'alamat' => $m->alamat,
            'lat' => $m->lat,
            'lng' => $m->lng,
            'mdpl' => $m->mdpl,
            'tanah' => $m->tanah,
            'bangunan' => $m->bangunan,
            'kt' => $m->kt,
            'km' => $m->km,
            'garasi' => $m->garasi,
            'sertifikat' => $m->sertifikat,
            'listrik' => $m->listrik,
            'furnishing' => $m->furnishing,
            'deskripsi' => $m->deskripsi,
            'harga' => $m->harga,
            'harga_fmt' => $this->rp($m->harga),
            'harga_ringkas' => $this->ringkas($m->harga),
            'insight' => $m->insight,
        ];
    }

    private function insight(array $in, int $harga): array
    {
        $area = trim(explode(',', $in['alamat'])[0]);
        return [
            'kelebihan' => [
                "Lokasi di {$area} berada di ketinggian {$in['mdpl']} mdpl, dengan udara relatif sejuk.",
                "Luas tanah {$in['tanah']} m² memberi ruang untuk renovasi atau penambahan bangunan.",
            ],
            'kekurangan' => [
                'Akses jalan dan kepadatan lalu lintas perlu dicek langsung saat jam sibuk.',
                'Harga bisa berbeda jauh antar gang di area yang sama.',
            ],
            'saran' => [
                'Bandingkan dengan 3 properti serupa di sekitar lokasi sebelum menawar.',
                'Pastikan legalitas sertifikat dan IMB sudah sesuai sebelum transaksi.',
            ],
            'proyeksi' => "Jika tren kawasan stabil, nilai properti ini bisa naik sekitar 5–8% per tahun. "
                . "Dalam 5 tahun, estimasi kasarnya berada di kisaran " . $this->ringkas((int) ($harga * 1.3)) . " (dummy).",
        ];
    }

    private function rp(int $v): string
    {
        return 'Rp ' . number_format($v, 0, ',', '.');
    }

    private function ringkas(int $v): string
    {
        return $v >= 1_000_000_000
            ? 'Rp ' . number_format($v / 1_000_000_000, 2, ',', '.') . ' M'
            : 'Rp ' . number_format($v / 1_000_000, 0, ',', '.') . ' jt';
    }
}