
<x-layout title="Buat Lembaga Baru" area="platform">
    <div class="card">
        <h1>Buat Lembaga &amp; Admin Awal</h1>

        <form method="POST" action="{{ route('platform.tenants.store') }}">
            @csrf

            <div class="grid grid-2">

                {{-- NAMA LEMBAGA --}}
                <div class="field">
                    <label for="name">Nama Lembaga</label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        maxlength="150"
                        required
                    >

                    @error('name')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- SLUG --}}
                <div class="field">
                    <label for="slug">
                        Slug URL (huruf kecil, angka, tanda hubung)
                    </label>

                    <input
                        type="text"
                        id="slug"
                        name="slug"
                        value="{{ old('slug') }}"
                        placeholder="smk-contoh"
                        minlength="2"
                        maxlength="50"
                        required
                    >

                    @error('slug')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- PROVINSI --}}
                <div class="field">
                    <label for="province_code">
                        Provinsi
                    </label>

                    <select
                        id="province_code"
                        name="province_code"
                        required
                    >
                        <option value="">-- Pilih Provinsi --</option>

                        @foreach ($provinces as $province)
                            <option
                                value="{{ $province['code'] }}"
                                @selected(old('province_code') === $province['code'])
                            >
                                {{ $province['name'] }}
                            </option>
                        @endforeach
                    </select>

                    @error('province_code')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- KABUPATEN / KOTA --}}
                <div class="field">
                    <label for="regency_code">
                        Kabupaten / Kota
                    </label>

                    <select
                        id="regency_code"
                        name="regency_code"
                        required
                        disabled
                    >
                        <option value="">
                            -- Pilih Provinsi Terlebih Dahulu --
                        </option>
                    </select>

                    @error('regency_code')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- ZONA WAKTU --}}
                <div class="field">
                    <label for="timezone_display">
                        Zona Waktu Otomatis
                    </label>

                    <input
                        type="text"
                        id="timezone_display"
                        value="Pilih provinsi terlebih dahulu"
                        readonly
                        style="background:#f1f5f9; cursor:not-allowed;"
                    >

                    <input
                        type="hidden"
                        id="timezone"
                        name="timezone"
                        value=""
                    >

                    <small class="hint">
                        Zona waktu mengikuti provinsi yang dipilih.
                    </small>
                </div>

                <div></div>

                {{-- USERNAME ADMIN --}}
                <div class="field">
                    <label for="admin_username">
                        Username Admin Awal
                    </label>

                    <input
                        type="text"
                        id="admin_username"
                        name="admin_username"
                        value="{{ old('admin_username', 'admin') }}"
                        maxlength="50"
                        required
                    >

                    @error('admin_username')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- NAMA ADMIN --}}
                <div class="field">
                    <label for="admin_name">
                        Nama Tampilan Admin Awal
                    </label>

                    <input
                        type="text"
                        id="admin_name"
                        name="admin_name"
                        value="{{ old('admin_name') }}"
                        maxlength="150"
                        required
                    >

                    @error('admin_name')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </div>

            </div>

            <p class="hint">
                Sandi sementara acak (berlaku 24 jam, wajib diganti saat
                login pertama) akan ditampilkan sekali setelah pembuatan.
            </p>

            <div class="actions" style="margin-top:14px;">
                <button type="submit" class="btn btn-primary">
                    Simpan Lembaga
                </button>

                <a
                    href="{{ route('platform.tenants.index') }}"
                    class="btn btn-secondary"
                >
                    Batal
                </a>
            </div>
        </form>
    </div>

    {{-- JAVASCRIPT WILAYAH INDONESIA --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const provinceSelect = document.getElementById('province_code');
            const regencySelect = document.getElementById('regency_code');
            const timezoneInput = document.getElementById('timezone');
            const timezoneDisplay = document.getElementById('timezone_display');

            const oldRegency = @json(old('regency_code'));

            const regencyBaseUrl = @json(asset('data/indonesia/regencies'));

            const timezoneMap = {
                '11': ['Asia/Jakarta', 'WIB'],
                '12': ['Asia/Jakarta', 'WIB'],
                '13': ['Asia/Jakarta', 'WIB'],
                '14': ['Asia/Jakarta', 'WIB'],
                '15': ['Asia/Jakarta', 'WIB'],
                '16': ['Asia/Jakarta', 'WIB'],
                '17': ['Asia/Jakarta', 'WIB'],
                '18': ['Asia/Jakarta', 'WIB'],
                '19': ['Asia/Jakarta', 'WIB'],
                '21': ['Asia/Jakarta', 'WIB'],
                '31': ['Asia/Jakarta', 'WIB'],
                '32': ['Asia/Jakarta', 'WIB'],
                '33': ['Asia/Jakarta', 'WIB'],
                '34': ['Asia/Jakarta', 'WIB'],
                '35': ['Asia/Jakarta', 'WIB'],
                '36': ['Asia/Jakarta', 'WIB'],
                '61': ['Asia/Jakarta', 'WIB'],
                '62': ['Asia/Jakarta', 'WIB'],

                '51': ['Asia/Makassar', 'WITA'],
                '52': ['Asia/Makassar', 'WITA'],
                '53': ['Asia/Makassar', 'WITA'],
                '63': ['Asia/Makassar', 'WITA'],
                '64': ['Asia/Makassar', 'WITA'],
                '65': ['Asia/Makassar', 'WITA'],
                '71': ['Asia/Makassar', 'WITA'],
                '72': ['Asia/Makassar', 'WITA'],
                '73': ['Asia/Makassar', 'WITA'],
                '74': ['Asia/Makassar', 'WITA'],
                '75': ['Asia/Makassar', 'WITA'],
                '76': ['Asia/Makassar', 'WITA'],

                '81': ['Asia/Jayapura', 'WIT'],
                '82': ['Asia/Jayapura', 'WIT'],
                '91': ['Asia/Jayapura', 'WIT'],
                '92': ['Asia/Jayapura', 'WIT'],
                '93': ['Asia/Jayapura', 'WIT'],
                '94': ['Asia/Jayapura', 'WIT'],
                '95': ['Asia/Jayapura', 'WIT'],
                '96': ['Asia/Jayapura', 'WIT']
            };

            function updateTimezone(provinceCode) {

                const timezone = timezoneMap[provinceCode];

                if (!timezone) {
                    timezoneInput.value = '';
                    timezoneDisplay.value = 'Zona waktu tidak ditemukan';
                    return;
                }

                timezoneInput.value = timezone[0];

                timezoneDisplay.value =
                    timezone[1] + ' (' + timezone[0] + ')';
            }

            async function loadRegencies(provinceCode, selectedRegency = '') {

                regencySelect.innerHTML = '';

                regencySelect.disabled = true;

                const loadingOption = document.createElement('option');

                loadingOption.value = '';
                loadingOption.textContent = 'Memuat kabupaten/kota...';

                regencySelect.appendChild(loadingOption);

                if (!provinceCode) {

                    regencySelect.innerHTML =
                        '<option value="">-- Pilih Provinsi Terlebih Dahulu --</option>';

                    timezoneInput.value = '';
                    timezoneDisplay.value = 'Pilih provinsi terlebih dahulu';

                    return;
                }

                updateTimezone(provinceCode);

                try {

                    const response = await fetch(
                        regencyBaseUrl + '/' + provinceCode + '.json'
                    );

                    if (!response.ok) {
                        throw new Error('Data wilayah gagal dimuat.');
                    }

                    const result = await response.json();

                    regencySelect.innerHTML = '';

                    const defaultOption = document.createElement('option');

                    defaultOption.value = '';
                    defaultOption.textContent = '-- Pilih Kabupaten/Kota --';

                    regencySelect.appendChild(defaultOption);

                    result.data.forEach(function (regency) {

                        const option = document.createElement('option');

                        option.value = regency.code;
                        option.textContent = regency.name;

                        if (regency.code === selectedRegency) {
                            option.selected = true;
                        }

                        regencySelect.appendChild(option);
                    });

                    regencySelect.disabled = false;

                } catch (error) {

                    console.error(error);

                    regencySelect.innerHTML =
                        '<option value="">Gagal memuat data wilayah</option>';

                    timezoneInput.value = '';
                    timezoneDisplay.value = 'Data wilayah gagal dimuat';

                    alert(
                        'Data kabupaten/kota gagal dimuat. Silakan pilih kembali provinsi.'
                    );
                }
            }

            provinceSelect.addEventListener('change', function () {

                loadRegencies(this.value);

            });

            // Memulihkan pilihan ketika halaman kembali karena validasi gagal.
            const initialProvince = provinceSelect.value;

            if (initialProvince) {
                loadRegencies(initialProvince, oldRegency);
            }

        });
    </script>
</x-layout>
