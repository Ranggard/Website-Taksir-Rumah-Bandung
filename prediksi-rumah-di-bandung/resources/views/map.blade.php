@extends('layouts.app')
@section('title', 'Peta Sebaran')

@push('head')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css">
<style>
    .shp-kotak { width: 64px; height: 64px; border-radius: 10px; border: 2px solid #fff; color: #fff; display: flex; flex-direction: column; align-items: center; justify-content: center; box-shadow: 0 2px 6px rgba(0,0,0,.35); font: 600 11px/1.15 'Instrument Sans', sans-serif; text-shadow: 0 1px 1px rgba(0,0,0,.35); }
    .shp-belah { width: 42px; height: 42px; margin: 8px; transform: rotate(45deg); border: 2px solid #fff; border-radius: 6px; display: grid; place-items: center; box-shadow: 0 2px 6px rgba(0,0,0,.35); }
    .shp-belah > div { transform: rotate(-45deg); display: flex; flex-direction: column; align-items: center; color: #fff; font: 600 10px/1.15 'Instrument Sans', sans-serif; text-shadow: 0 1px 1px rgba(0,0,0,.35); }
    .shp-kotak b, .shp-belah b { font-size: 14px; }
    .lg-kotak { width: 16px; height: 16px; border-radius: 4px; display: inline-block; }
    .lg-belah { width: 12px; height: 12px; transform: rotate(45deg); border-radius: 2px; display: inline-block; margin: 2px; }
</style>
@endpush

@section('content')
<div class="mx-auto max-w-6xl px-5 py-8" x-data="peta()">
    <h1 class="font-display text-3xl font-bold text-ink">Peta sebaran harga properti</h1>
    <p class="mt-1 text-sm text-slate-600">Menampilkan ringkasan data properti dari dataset pelatihan model (database), bukan hasil prediksi Anda.</p>

    {{-- Penjelasan fungsi dan cara pakai --}}
    <details open class="card mt-5 !p-4">
        <summary class="cursor-pointer font-display text-lg font-bold text-ink">Untuk apa peta ini dan cara memakainya</summary>
        <div class="mt-3 grid gap-6 text-sm md:grid-cols-2">
            <div>
                <h3 class="font-semibold text-pine">Fungsi</h3>
                <p class="mt-1">Peta ini membantu Anda membandingkan harga di suatu area dengan data nyata yang dipakai melatih model. Anda bisa melihat kecamatan mana yang harganya tinggi atau rendah, dan apakah estimasi Anda masuk akal.</p>
                <h3 class="mt-4 font-semibold text-pine">Cara memakai</h3>
                <ol class="mt-1 list-decimal space-y-1 pl-4">
                    <li>Cari nama kecamatan atau alamat di kolom pencarian, atau geser dan zoom peta.</li>
                    <li>Klik kotak (kota/kabupaten) untuk memperbesar ke wilayah itu.</li>
                    <li>Klik belah ketupat (kecamatan) untuk melihat ringkasan harga di kecamatan tersebut.</li>
                    <li>Pakai filter harga dan ketinggian untuk menyaring, atau aktifkan heatmap untuk melihat area yang mahal.</li>
                </ol>
            </div>
            <div>
                <h3 class="font-semibold text-pine">Dua tingkat tampilan</h3>
                <p class="mt-1">Bentuk di peta berganti sesuai zoom. Angka besar di dalam bentuk adalah jumlah properti, angka kecil adalah harga median.</p>
                <ul class="mt-2 space-y-2">
                    <li class="flex items-center gap-3"><span class="lg-kotak bg-pine"></span><span><b>Kotak</b> = kota/kabupaten (zoom jauh)</span></li>
                    <li class="flex items-center gap-3"><span class="lg-belah bg-pine"></span><span><b>Belah ketupat</b> = kecamatan (zoom dekat)</span></li>
                </ul>
                <p class="mt-3 text-xs text-slate-500">Dataset hanya punya satu titik koordinat per kecamatan, jadi posisi tiap rumah tidak ditampilkan. Titik kecamatan adalah posisi acuan yang dipakai model. Data juga belum mencakup Kota Cimahi dan Kabupaten Sumedang bagian barat.</p>
                <p class="mt-2 text-xs text-slate-500">Warna menunjukkan harga median: <span class="font-semibold" style="color:#2f7a5a">hijau</span> di bawah Rp 1,5 M, <span class="font-semibold" style="color:#b9770e">oranye</span> Rp 1,5–3 M, <span class="font-semibold" style="color:#b4442f">merah</span> di atas Rp 3 M.</p>
                <p class="mt-2 text-xs text-slate-500"><b>Garis putus-putus tebal</b> adalah batas luar Bandung Raya, meliputi Kota Bandung, Kabupaten Bandung, Kabupaten Bandung Barat, Kota Cimahi, dan Kabupaten Sumedang bagian barat (Jatinangor, Tanjungsari, Cimanggung, Pamulihan, Sukasari). <b>Garis putus-putus tipis</b> memisahkan kelima wilayah itu, arahkan kursor untuk melihat namanya. Area di luar batas diredupkan dan peta tidak bisa digeser keluar dari batas.</p>
            </div>
        </div>
    </details>

    {{-- Pencarian: kecamatan dari database + alamat dari Nominatim --}}
    <div class="card relative mt-4 !p-4">
        <label class="label" for="cari">Cari kecamatan atau alamat</label>
        <div class="flex gap-2">
            <input class="input" id="cari" x-model="kata" @keydown.enter.prevent="cari()" placeholder="Contoh: Padalarang, Buah Batu, Jl. Dago">
            <button type="button" class="btn btn-primary shrink-0" @click="cari()" :disabled="kata.trim().length < 2 || !batasSiap">Cari</button>
        </div>
        <p class="mt-1 text-sm text-slate-500" x-show="mencari" x-cloak>Mencari...</p>
        <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900" x-show="tidakAda" x-cloak>Tidak ditemukan. Coba nama kecamatan atau alamat lain.</p>
        <p class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" x-show="luarBatas" x-cloak>Lokasi ditemukan, tetapi di luar batas Bandung Raya, jadi tidak ditampilkan di peta ini.</p>
        <p class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" x-show="galatCari" x-cloak x-text="galatCari"></p>
        <ul class="mt-2 divide-y divide-slate-200 rounded-lg border border-slate-200" x-show="hasil.length" x-cloak>
            <template x-for="h in hasil" :key="h.tipe + h.nama + h.lat">
                <li>
                    <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-mist" @click="pilih(h)">
                        <span class="mr-2 rounded bg-mist px-1.5 py-0.5 text-xs font-semibold text-pine" x-text="h.tipe === 'kecamatan' ? 'Kecamatan' : 'Alamat'"></span>
                        <span x-text="h.nama"></span>
                        <span class="text-xs text-slate-500" x-text="h.n ? ' · ' + h.n.toLocaleString('id-ID') + ' properti' : ''"></span>
                    </button>
                </li>
            </template>
        </ul>
    </div>

    {{-- Filter --}}
    <div class="card mt-4 flex flex-wrap items-end gap-4 !p-4">
        <div><label class="label">Rentang harga</label>
            <select class="input" x-model="harga" @change="ambilData()">
                <option value="all">Semua harga</option><option value="0-1">Di bawah Rp 1 M</option>
                <option value="1-2">Rp 1 M – 2 M</option><option value="2-4">Rp 2 M – 4 M</option><option value="4-99">Di atas Rp 4 M</option>
            </select></div>
        <div><label class="label">Ketinggian</label>
            <select class="input" x-model="tinggi" @change="ambilData()">
                <option value="all">Semua</option><option value="rendah">Rendah (&lt; 800 m)</option>
                <option value="sedang">Sedang (800–1.000 m)</option><option value="tinggi">Tinggi (&gt; 1.000 m)</option>
            </select></div>
        <label class="flex items-center gap-2 pb-2 text-sm"><input type="checkbox" x-model="heat" @change="render()" class="h-4 w-4 accent-pine"> Layer heatmap</label>
        <div class="ml-auto pb-2 text-right text-sm text-slate-600">
            <p>Tampilan: <b class="text-ink" x-text="namaLevel"></b></p>
            <p x-show="!memuat"><b x-text="total.toLocaleString('id-ID')"></b> properti di <b x-text="jumlahKec"></b> kecamatan</p>
            <p x-show="memuat" x-cloak>Memuat data...</p>
        </div>
    </div>

    <p class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900" x-show="batasGagal" x-cloak>Garis batas wilayah gagal dimuat (file <code>public/data/bandung-raya.geojson</code> tidak ditemukan), jadi peta belum dibatasi dan pencarian dinonaktifkan.</p>
    <p class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" x-show="galatData" x-cloak x-text="galatData"></p>
    <div class="relative mt-4">
        <div x-ref="peta" class="h-[60vh] rounded-xl border border-slate-200"></div>
        <div x-show="total === 0 && !memuat && !galatData" x-cloak class="absolute left-1/2 top-4 z-[500] -translate-x-1/2 rounded-lg bg-white px-4 py-2 text-sm shadow">Tidak ada properti yang sesuai filter.</div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.heat/0.2.0/leaflet-heat.js"></script>
<script>
window.peta = function () {
    const URL_BATAS = "/data/bandung-raya.geojson";
    const URL_DATA = "{{ route('api.peta', [], false) }}";        // ringkasan dari tabel properti
    const URL_CARI = "{{ route('api.peta.cari', [], false) }}";   // cari kecamatan di tabel properti
    const URL_GEOCODE = "{{ route('api.geocode', [], false) }}";  // cari alamat (Nominatim)

    let cincin = []; // cincin luar poligon batas, format GeoJSON [lng, lat]

    // Uji titik di dalam poligon (ray casting)
    function dalamCincin(lat, lng, ring) {
        let masuk = false;
        for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
            const [xi, yi] = ring[i], [xj, yj] = ring[j];
            if ((yi > lat) !== (yj > lat) && lng < (xj - xi) * (lat - yi) / (yj - yi) + xi) masuk = !masuk;
        }
        return masuk;
    }

    const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmt = v => v >= 1e9 ? 'Rp ' + (v / 1e9).toFixed(2).replace('.', ',') + ' M' : 'Rp ' + Math.round(v / 1e6) + ' jt';
    const pendek = v => v >= 1e9 ? (v / 1e9).toFixed(1).replace('.', ',') + ' M' : Math.round(v / 1e6) + ' jt';
    const warna = v => v < 1.5e9 ? '#2f7a5a' : v < 3e9 ? '#b9770e' : '#b4442f';
    const angka = n => n.toLocaleString('id-ID');

    const ikonKotak = g => L.divIcon({ className: '', iconSize: [64, 64], html: `<div class="shp-kotak" style="background:${warna(g.median)}"><b>${angka(g.n)}</b><span>${pendek(g.median)}</span></div>` });
    const ikonBelah = g => L.divIcon({ className: '', iconSize: [58, 58], html: `<div class="shp-belah" style="background:${warna(g.median)}"><div><b>${angka(g.n)}</b><span>${pendek(g.median)}</span></div></div>` });
    const popupKec = k => `<b>${esc(k.nama)}</b><br>${esc(k.kota)}<br>${angka(k.n)} properti<br>Harga median <b>${fmt(k.median)}</b><br>Rentang ${fmt(k.min)} – ${fmt(k.max)}<br>Rata-rata LT ${k.lt} m² · LB ${k.lb} m²<br>MDPL ${Math.round(k.mdpl)} m`;

    async function ambilJson(url) {
        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const tipe = res.headers.get('content-type') || '';
        if (!res.ok || !tipe.includes('application/json')) throw new Error('HTTP ' + res.status);
        return res.json();
    }

    // Objek Leaflet disimpan di luar data Alpine supaya tidak dibungkus proxy
    let map = null, lapisan = null, heatLayer = null, pin = null, markerKec = {}, tokenData = 0;
    const levelDariZoom = () => map.getZoom() <= 11 ? 'wilayah' : 'kecamatan';

    return {
        harga: 'all', tinggi: 'all', heat: false, level: 'wilayah',
        data: { kecamatan: [], wilayah: [] }, total: 0, jumlahKec: 0, memuat: false, galatData: '',
        kata: '', hasil: [], mencari: false, tidakAda: false, luarBatas: false, galatCari: '',
        batasSiap: false, batasGagal: false,
        get namaLevel() { return { wilayah: 'Kota/Kabupaten (kotak)', kecamatan: 'Kecamatan (belah ketupat)' }[this.level]; },

        // Alpine memanggil init() otomatis, jadi x-init tidak dipakai
        async init() {
            map = L.map(this.$refs.peta).setView([-6.9, 107.55], 10);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
            lapisan = L.layerGroup().addTo(map);
            // Gambar ulang hanya saat tingkat tampilan berubah, supaya popup tidak tertutup saat peta digeser
            map.on('zoomend', () => { if (levelDariZoom() !== this.level) this.render(); });

            await this.muatBatas();
            await this.ambilData();
        },

        async muatBatas() {
            try {
                const res = await fetch(URL_BATAS, { cache: 'no-store' });
                if (!res.ok) throw new Error(`HTTP ${res.status}: ${res.statusText}`);
                const gj = await res.json();
                if (!Array.isArray(gj.features)) throw new Error('Format GeoJSON tidak memiliki daftar features.');

                const luar = gj.features.find(f => f.properties?.tipe === 'batas');
                const wilayah = gj.features.filter(f => f.properties?.tipe === 'wilayah');
                if (!luar?.geometry) throw new Error('Poligon batas luar Bandung Raya tidak ditemukan.');

                const polys = luar.geometry.type === 'Polygon' ? [luar.geometry.coordinates] : luar.geometry.coordinates;
                cincin = polys.map(p => p[0]);
                if (cincin.length === 0) throw new Error('Koordinat batas Bandung Raya kosong.');

                // Kunci peta di dalam batas
                const bounds = L.geoJSON(luar).getBounds();
                map.setMaxBounds(bounds.pad(0.03));
                map.options.maxBoundsViscosity = 1.0;
                map.setMinZoom(map.getBoundsZoom(bounds));
                map.fitBounds(bounds);

                // Redupkan area di luar batas
                const dunia = [[-85, -180], [-85, 180], [85, 180], [85, -180]];
                const lubang = cincin.map(r => r.map(([x, y]) => [y, x]));
                L.polygon([dunia, ...lubang], { stroke: false, fillColor: '#12262a', fillOpacity: 0.35, interactive: false }).addTo(map);

                // Garis batas antarwilayah, lalu garis batas luar
                L.geoJSON(wilayah, {
                    style: { color: '#12262a', weight: 1, opacity: 0.55, dashArray: '3 5', fill: false },
                    onEachFeature: (f, l) => l.bindTooltip(f.properties.wilayah, { sticky: true }),
                }).addTo(map);
                L.geoJSON(luar, { style: { color: '#12262a', weight: 2.5, dashArray: '8 6', fill: false }, interactive: false }).addTo(map);

                this.batasSiap = true;
            } catch (e) {
                console.error('Batas wilayah gagal dimuat:', e);
                this.batasGagal = true;
            }
        },

        dalam(lat, lng) { // titik berada di dalam Bandung Raya?
            return cincin.length > 0 && cincin.some(r => dalamCincin(lat, lng, r));
        },

        // Ambil ringkasan dari database sesuai filter
        async ambilData() {
            const t = ++tokenData;
            this.memuat = true; this.galatData = '';
            try {
                const q = new URLSearchParams({ harga: this.harga, tinggi: this.tinggi });
                const d = await ambilJson(URL_DATA + '?' + q);
                if (t !== tokenData) return; // ada permintaan yang lebih baru
                this.data = d; this.total = d.total; this.jumlahKec = d.kecamatan.length;
                this.render();
            } catch (e) {
                console.error('Data peta gagal dimuat:', e);
                if (t === tokenData) this.galatData = 'Data peta gagal dimuat. Pastikan MySQL menyala dan route /api/peta sudah ditambahkan.';
            } finally {
                if (t === tokenData) this.memuat = false;
            }
        },

        render() {
            if (!map || !lapisan) return;
            this.level = levelDariZoom();
            lapisan.clearLayers(); markerKec = {};
            const kec = this.data.kecamatan, wil = this.data.wilayah;

            if (this.level === 'wilayah') {
                wil.forEach(w => {
                    L.marker([w.lat, w.lng], { icon: ikonKotak(w) }).addTo(lapisan)
                        .bindTooltip(`${esc(w.nama)}: ${angka(w.n)} properti, median ${fmt(w.median)}. Klik untuk memperbesar.`)
                        .on('click', () => {
                            const pts = kec.filter(k => k.kota === w.nama).map(k => [k.lat, k.lng]);
                            if (pts.length) {
                                map.flyToBounds(L.latLngBounds(pts).pad(0.3), { maxZoom: 13 });
                            } else {
                                map.flyTo([w.lat, w.lng], 12);
                            }
                        });
                });
            } else {
                kec.forEach(k => {
                    markerKec[k.nama] = L.marker([k.lat, k.lng], { icon: ikonBelah(k) }).addTo(lapisan).bindPopup(popupKec(k));
                });
            }

            if (heatLayer) { map.removeLayer(heatLayer); heatLayer = null; }
            if (this.heat && kec.length) {
                heatLayer = L.heatLayer(kec.map(k => [k.lat, k.lng, Math.min(1, k.median / 5e9)]), { radius: 35, blur: 25 }).addTo(map);
            }
        },

        async cari() {
            const q = this.kata.trim();
            if (q.length < 2 || !this.batasSiap) return;
            this.hasil = []; this.tidakAda = false; this.luarBatas = false; this.galatCari = ''; this.mencari = true;
            try {
                // Kecamatan dari database dan alamat dari Nominatim dicari bersamaan
                const [db, geo] = await Promise.all([
                    ambilJson(URL_CARI + '?q=' + encodeURIComponent(q)).catch(e => { console.error(e); return null; }),
                    q.length >= 3 ? ambilJson(URL_GEOCODE + '?q=' + encodeURIComponent(q)).catch(e => { console.error(e); return null; }) : Promise.resolve(null),
                ]);
                if (!db && !geo) { this.galatCari = 'Pencarian gagal. Coba lagi sebentar lagi.'; return; }

                const kec = (db?.hasil || []).map(h => ({ ...h, tipe: 'kecamatan' }));
                const semuaGeo = geo?.sumber === 'nominatim' ? (geo.hasil || []) : []; // hasil cadangan dataset sudah tercakup di atas
                const alamat = semuaGeo.filter(h => this.dalam(h.lat, h.lng)).map(h => ({ tipe: 'alamat', nama: h.nama, lat: h.lat, lng: h.lng }));

                this.hasil = [...kec, ...alamat].slice(0, 8);
                this.tidakAda = this.hasil.length === 0 && semuaGeo.length === 0;
                this.luarBatas = this.hasil.length === 0 && semuaGeo.length > 0;
            } finally {
                this.mencari = false;
            }
        },

        pilih(h) {
            this.hasil = []; this.kata = h.nama;

            if (h.tipe === 'kecamatan') {
                // Setelah peta selesai bergerak, buka ringkasan kecamatan itu
                map.once('moveend', () => {
                    if (this.level !== 'kecamatan') this.render();
                    markerKec[h.kecamatan]?.openPopup();
                });
                map.flyTo([h.lat, h.lng], 13);
                return;
            }

            if (!this.dalam(h.lat, h.lng)) { this.luarBatas = true; return; }
            if (pin) map.removeLayer(pin);

            // Titik kecamatan terdekat (hanya acuan, karena dataset punya satu titik per kecamatan)
            const terdekat = this.data.kecamatan.reduce((a, k) => {
                const d = (k.lat - h.lat) ** 2 + (k.lng - h.lng) ** 2;
                return !a || d < a.d ? { k, d } : a;
            }, null);
            const info = terdekat ? `<br>Titik kecamatan terdekat di dataset: <b>${esc(terdekat.k.nama)}</b> (median ${fmt(terdekat.k.median)})` : '';

            pin = L.marker([h.lat, h.lng]).addTo(map).bindPopup(`<b>${esc(h.nama)}</b>${info}`).openPopup();
            map.flyTo([h.lat, h.lng], 15);
        },
    };
};
</script>
@endpush
