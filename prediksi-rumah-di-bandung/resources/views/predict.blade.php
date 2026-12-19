@extends('layouts.app')
@section('title', 'Prediksi Harga')

@push('head')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css">
@endpush

@section('content')
<div class="mx-auto max-w-6xl px-5 py-10" x-data="predictForm()">
    <h1 class="font-display text-3xl font-bold text-ink">Prediksi harga rumah</h1>
    <p class="mt-1 text-sm text-slate-600">Kolom bertanda * wajib diisi.</p>
    @if ($errors->any())
    <div class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">
        <ul class="list-disc pl-5">
            @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
@endif

    <form method="POST" action="{{ route('predict.store') }}" class="mt-6 grid gap-6 lg:grid-cols-2"
          @submit.prevent="processing = true; setTimeout(() => $el.submit(), 1500)">
        @csrf
        <div class="space-y-6">
            <section class="card space-y-4">
                <h2 class="font-display text-lg font-bold text-ink">Data rumah</h2>
                <div class="grid grid-cols-2 gap-4">
                    <div><label class="label">Luas tanah (m²) *</label><input class="input" type="number" min="1" name="tanah" x-model="f.tanah"></div>
                    <div><label class="label">Luas bangunan (m²) *</label><input class="input" type="number" min="1" name="bangunan" x-model="f.bangunan"></div>
                    <div><label class="label">Kamar tidur *</label><input class="input" type="number" min="1" name="kt" x-model="f.kt"></div>
                    <div><label class="label">Kamar mandi *</label><input class="input" type="number" min="1" name="km" x-model="f.km"></div>
                    <div><label class="label">Garasi (boleh 0) *</label><input class="input" type="number" min="0" name="garasi" x-model="f.garasi"></div>
                </div>
            </section>

            <section class="card space-y-4">
                <div>
                    <h2 class="font-display text-lg font-bold text-ink">Detail tambahan (opsional)</h2>
                    <p class="text-xs text-slate-500">Hanya dipakai untuk analisis insight, tidak memengaruhi angka harga.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div><label class="label">Sertifikat</label>
                        <select class="input" name="sertifikat"><option value="">Tidak diisi</option>
                            @foreach (['SHM', 'HGB', 'Girik', 'Lainnya'] as $o)<option>{{ $o }}</option>@endforeach</select></div>
                    <div><label class="label">Daya listrik (VA)</label>
                        <select class="input" name="listrik"><option value="">Tidak diisi</option>
                            @foreach ([900, 1300, 2200, 3500, 4400, 5500] as $o)<option>{{ $o }}</option>@endforeach</select></div>
                    <div><label class="label">Furnishing</label>
                        <select class="input" name="furnishing"><option value="">Tidak diisi</option>
                            @foreach (['Tanpa furnitur', 'Semi furnished', 'Fully furnished'] as $o)<option>{{ $o }}</option>@endforeach</select></div>
                </div>
                <div>
                    <div class="flex items-center justify-between">
                        <label class="label !mb-0" for="deskripsi">Deskripsi rumah</label>
                        <button type="button" class="text-xs font-semibold text-pine hover:underline" @click="f.deskripsi = contoh">Pakai contoh teks</button>
                    </div>
                    <textarea class="input mt-1" id="deskripsi" name="deskripsi" rows="5" maxlength="1000" x-model="f.deskripsi"
                              placeholder="Contoh: Rumah 2 lantai dalam cluster one gate system. Ada taman depan dan belakang, carport 2 mobil, dapur terpisah, dan kolam ikan kecil. Dekat sekolah, minimarket, dan akses tol. Bebas banjir dan kondisi bangunan terawat."></textarea>
                    <p class="mt-1 flex justify-between text-xs text-slate-500">
                        <span>Tulis fasilitas, kondisi bangunan, dan lingkungan sekitar.</span>
                        <span x-text="f.deskripsi.length + '/1000'"></span>
                    </p>
                </div>
            </section>
        </div>

        <section class="card space-y-4">
            <h2 class="font-display text-lg font-bold text-ink">Lokasi</h2>
            <div>
                <label class="label" for="alamat">Alamat lengkap *</label>
                <div class="flex gap-2">
                    <input class="input" id="alamat" x-model="alamat" @input="reset()" @keydown.enter.prevent="cariLokasi()" placeholder="Contoh: Padalarang, Dago, Jl. Soekarno-Hatta">
                    <button type="button" class="btn btn-ghost shrink-0" @click="cariLokasi()" :disabled="alamat.trim().length < 3 || !batasSiap">Cari Lokasi</button>
                </div>
                <p class="mt-1 text-xs text-slate-500">Tulis nama jalan, daerah, atau kecamatan, lalu klik Cari Lokasi dan pilih salah satu saran.</p>
            </div>

            <p class="text-sm text-slate-500" x-show="mencari" x-cloak>Mencari lokasi...</p>
            <p class="text-sm text-slate-500" x-show="cariAlamat" x-cloak>Mengambil alamat dari titik peta...</p>
            <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900" x-show="kosong" x-cloak x-text="pesanKosong"></p>
            <p class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" x-show="galat" x-cloak x-text="galat"></p>

            <ul class="divide-y divide-slate-200 rounded-lg border border-slate-200" x-show="saran.length" x-cloak>
                <template x-for="s in saran" :key="s.nama + s.lat">
                    <li>
                        <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-mist disabled:opacity-50"
                                @click="pilihSaran(s)" :disabled="!batasSiap" x-text="s.nama"></button>
                    </li>
                </template>
            </ul>

            <p class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" x-show="luar" x-cloak>Lokasi di luar Bandung Raya. Pilih lokasi lain.</p>

            {{-- Status memuat batas wilayah --}}
            <p class="rounded-lg bg-blue-50 px-3 py-2 text-sm text-blue-800" x-show="!batasSiap && !batasGagal" x-cloak>Sedang memuat batas wilayah Bandung Raya...</p>
            <p class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" x-show="batasGagal" x-cloak>Batas wilayah gagal dimuat. Silakan muat ulang halaman.</p>

            <div x-ref="peta" class="h-72 rounded-lg border border-slate-200"></div>
            <p class="text-xs text-slate-500">Geser pin atau klik peta untuk menentukan lokasi. Alamat, koordinat, dan MDPL ikut berubah.</p>
            <p class="text-xs text-slate-400">Alamat: © OpenStreetMap contributors (Nominatim). Ketinggian: Open-Meteo, data Copernicus DEM.</p>

            <div class="grid grid-cols-3 gap-3">
                <div><label class="label">Latitude</label><input class="input bg-slate-50" name="lat" :value="lat" readonly></div>
                <div><label class="label">Longitude</label><input class="input bg-slate-50" name="lng" :value="lng" readonly></div>
                <div><label class="label">MDPL (m)</label>
                    <input class="input bg-slate-50" name="mdpl" :value="loadMdpl ? 'Memuat...' : mdpl" readonly></div>
            </div>
            <input type="hidden" name="alamat" :value="alamatDipilih">

            <button class="btn btn-primary w-full" :disabled="!bisaKirim">
                <svg x-show="processing" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M12 3a9 9 0 1 0 9 9" /></svg>
                <span x-text="processing ? 'Sedang memproses...' : 'Prediksi'"></span>
            </button>
            <p class="text-xs text-slate-500" x-show="!bisaKirim && !processing">Tombol aktif setelah semua kolom wajib terisi dan lokasi dipilih.</p>
        </section>
    </form>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script>
<script>
function predictForm() {
    const URL_GEOCODE = "{{ route('api.geocode', [], false) }}";
    const URL_REVERSE = "{{ route('api.reverse', [], false) }}";
    const URL_ELEVATION = "{{ route('api.elevation', [], false) }}";
    const URL_BATAS = "/data/bandung-raya.geojson";
    const PUSAT = [-6.9147, 107.6098];

    const ambil = async (url, params) => {
        const res = await fetch(url + '?' + new URLSearchParams(params), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
    };

    let cincin = []; // cincin luar poligon batas Bandung Raya, format GeoJSON [lng, lat]

    function dalamCincin(lat, lng, ring) {
        let masuk = false;
        for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
            const [xi, yi] = ring[i], [xj, yj] = ring[j];
            if ((yi > lat) !== (yj > lat) && lng < (xj - xi) * (lat - yi) / (yj - yi) + xi) masuk = !masuk;
        }
        return masuk;
    }
    const dalamBandung = (lat, lng) => {
        const la = Number(lat), ln = Number(lng);
        return cincin.length > 0 && cincin.some(r => dalamCincin(la, ln, r));
    };

    // Objek Leaflet disimpan di luar data Alpine supaya tidak dibungkus proxy
    let map = null, marker = null, tokenMdpl = 0, tokenAlamat = 0;

    return {
        f: { tanah: '', bangunan: '', kt: '', km: '', garasi: '', deskripsi: '' },
        contoh: 'Rumah 2 lantai dalam cluster one gate system. Ada taman depan dan belakang, carport untuk 2 mobil, dapur terpisah, dan kolam ikan kecil. Dekat sekolah, minimarket, dan akses tol (sekitar 10 menit). Bebas banjir, air PDAM dan sumur bor, kondisi bangunan terawat.',
        alamat: '', alamatDipilih: '', saran: [], mencari: false, cariAlamat: false, kosong: false, pesanKosong: '', galat: '', luar: false,
        lat: '', lng: '', mdpl: '', loadMdpl: false, processing: false,
        batasSiap: false, batasGagal: false,

        async muatBatas() {
            try {
                const res = await fetch(URL_BATAS, { cache: 'no-store' });
                if (!res.ok) throw new Error('Gagal mengambil batas wilayah');
                const gj = await res.json();
                if (!Array.isArray(gj.features)) throw new Error('Format GeoJSON tidak valid');

                const luar = gj.features.find(f => f.properties?.tipe === 'batas');
                if (!luar?.geometry) throw new Error('Batas luar Bandung Raya tidak ditemukan');

                const polys = luar.geometry.type === 'Polygon' ? [luar.geometry.coordinates] : luar.geometry.coordinates;
                cincin = polys.map(p => p[0]);
                if (cincin.length === 0) throw new Error('Koordinat batas wilayah kosong');

                const layerBatas = L.geoJSON(luar, {
                    style: { color: '#16a34a', weight: 2, fillColor: '#16a34a', fillOpacity: 0.08 }
                }).addTo(map);
                const bounds = layerBatas.getBounds();

                map.setMaxBounds(bounds.pad(0.03));
                map.options.maxBoundsViscosity = 1.0;
                map.setMinZoom(map.getBoundsZoom(bounds));
                map.fitBounds(bounds);

                this.batasSiap = true;
            } catch (error) {
                console.error('Gagal memuat batas Bandung Raya:', error);
                this.batasGagal = true;
            }
        },

        // Alpine memanggil init() otomatis
        async init() {
            map = L.map(this.$refs.peta).setView(PUSAT, 12);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
            marker = L.marker(PUSAT, { draggable: true }).addTo(map);

            await this.muatBatas(); // tunggu batas wilayah selesai dimuat
            if (!this.batasSiap) return; // jika gagal, jangan izinkan pemilihan lokasi

            marker.on('dragend', () => { const p = marker.getLatLng(); this.setTitik(p.lat, p.lng, true); });
            map.on('click', e => { marker.setLatLng(e.latlng); this.setTitik(e.latlng.lat, e.latlng.lng, true); });
        },

        get bisaKirim() {
            const ok = ['tanah', 'bangunan', 'kt', 'km'].every(k => Number(this.f[k]) > 0) && this.f.garasi !== '' && Number(this.f.garasi) >= 0;
            return ok && this.batasSiap && !this.batasGagal && this.alamatDipilih && this.lat !== '' && this.mdpl !== ''
                && !this.loadMdpl && !this.cariAlamat && !this.luar && !this.processing;
        },

        reset() { // alamat diketik ulang: kosongkan koordinat dan MDPL (pin tetap di peta)
            tokenMdpl++; tokenAlamat++;
            this.lat = this.lng = this.mdpl = this.alamatDipilih = '';
            this.saran = []; this.kosong = false; this.galat = ''; this.luar = false; this.loadMdpl = false; this.cariAlamat = false;
        },

        async cariLokasi() {
            const q = this.alamat.trim();
            if (q.length < 3 || !this.batasSiap) return;
            this.reset(); this.mencari = true;
            try {
                const res = await fetch(URL_GEOCODE + '?q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const tipe = res.headers.get('content-type') || '';
                if (!res.ok || !tipe.includes('application/json')) throw new Error('HTTP ' + res.status);
                const data = await res.json();

                const semua = data.hasil || [];
                this.saran = semua.filter(h => dalamBandung(h.lat, h.lng)).slice(0, 5); // hanya yang di dalam Bandung Raya
                this.kosong = this.saran.length === 0;
                this.pesanKosong = semua.length
                    ? 'Lokasi ditemukan, tetapi berada di luar Bandung Raya.'
                    : 'Alamat tidak ditemukan. Perbaiki alamat lalu cari lagi, atau geser pin di peta.';
            } catch (e) {
                console.error('Pencarian lokasi gagal:', e);
                this.galat = 'Pencarian lokasi gagal. Coba lagi sebentar lagi.';
            } finally {
                this.mencari = false;
            }
        },

        pilihSaran(s) {
            this.saran = [];
            this.alamat = this.alamatDipilih = s.nama; // pakai alamat dari API, bukan teks yang diketik
            marker.setLatLng([s.lat, s.lng]);
            map.setView([s.lat, s.lng], 16);
            this.setTitik(s.lat, s.lng, false);
        },

        // Dipanggil saat pin digeser / peta diklik (cariAlamat = true) atau saat saran dipilih (false)
        setTitik(lat, lng, cariAlamat) {
            this.lat = lat.toFixed(6); this.lng = lng.toFixed(6);
            this.saran = []; this.kosong = false; this.galat = '';
            this.luar = !dalamBandung(lat, lng);
            this.mdpl = ''; this.loadMdpl = false;
            if (this.luar) { if (cariAlamat) this.alamatDipilih = ''; return; }

            const t1 = ++tokenMdpl; this.loadMdpl = true;
            ambil(URL_ELEVATION, { lat: this.lat, lng: this.lng })
                .then(d => { if (t1 === tokenMdpl) this.mdpl = d.mdpl; })
                .catch(e => {
                    console.error('MDPL gagal:', e);
                    if (t1 === tokenMdpl) this.galat = 'MDPL gagal diambil. Klik atau geser pin sekali lagi.';
                })
                .finally(() => { if (t1 === tokenMdpl) this.loadMdpl = false; });

            if (cariAlamat) {
                const t2 = ++tokenAlamat; this.cariAlamat = true; this.alamatDipilih = '';
                ambil(URL_REVERSE, { lat: this.lat, lng: this.lng })
                    .then(d => { if (t2 === tokenAlamat) this.alamat = this.alamatDipilih = d.nama; })
                    .catch(e => {
                        console.error('Alamat gagal:', e);
                        if (t2 === tokenAlamat) this.galat = 'Alamat titik ini gagal diambil. Geser pin sedikit lalu coba lagi.';
                    })
                    .finally(() => { if (t2 === tokenAlamat) this.cariAlamat = false; });
            }
        },
    };
}
</script>
@endpush