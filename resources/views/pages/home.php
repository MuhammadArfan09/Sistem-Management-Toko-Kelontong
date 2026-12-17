<section class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold">Persiapan Proyek</h1>
        <p class="mt-1 text-sm text-slate-600">
            Pastikan frontend, backend PHP, dan Google Sheets sudah terhubung sebelum melanjutkan ke tahap berikutnya.
        </p>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="font-medium">Uji koneksi Google Sheets</h2>

        <div class="mt-4 flex flex-col gap-3 sm:flex-row">
            <button id="btn-ping" type="button"
                class="rounded-lg bg-brand-600 px-4 py-3 text-sm font-medium text-white hover:bg-brand-700 disabled:opacity-50">
                1. Uji baca
            </button>
            <button id="btn-write" type="button"
                class="rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm font-medium hover:bg-slate-50 disabled:opacity-50">
                2. Uji tulis
            </button>
        </div>

        <div id="result" class="mt-4 hidden rounded-lg border p-4 text-sm" role="status" aria-live="polite"></div>
    </div>

    <p class="text-xs text-slate-500">
        Halaman uji ini hanya aktif saat <code>APP_ENV=local</code> dan akan diganti login pada Tahap 4.
    </p>
</section>
