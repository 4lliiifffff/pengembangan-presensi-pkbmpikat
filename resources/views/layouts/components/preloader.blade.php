{{-- Minimalist & Clean Preloader (Konsisten & Responsif Mobile, Terinspirasi dari suksesmetalabadi) --}}
<div id="app-preloader" class="app-preloader" aria-hidden="true">
    <div class="preloader-content">
        {{-- Brand Logo & Title --}}
        <div class="preloader-brand">
            <img src="{{ $logo ?? ($brandLogoUrl ?? asset('assets/img/Logo.jpeg')) }}" alt="{{ $title ?? ($brandShortName ?? 'PKBM Pikat') }}" class="preloader-logo" />
            <div class="preloader-text-group">
                <span class="preloader-title">{{ $title ?? 'PKBM PIKAT' }}</span>
                <span class="preloader-subtitle">{{ $subtitle ?? 'Presensi & Akademik' }}</span>
            </div>
        </div>

        {{-- Minimalist Thin Animated Loading Bar --}}
        <div class="preloader-bar-wrap" style="width: 140px; height: 4px; border-radius: 9999px; overflow: hidden; position: relative;">
            <div class="preloader-bar-indicator" style="position: absolute; top: 0; left: 0; bottom: 0; height: 100%; width: 100%; border-radius: 9999px;"></div>
        </div>
    </div>
</div>

<script>
    (function () {
        function dismissPreloader() {
            var el = document.getElementById('app-preloader');
            if (el && !el.classList.contains('preloader-hidden')) {
                el.classList.add('preloader-hidden');
                setTimeout(function () {
                    if (el && el.parentNode) {
                        el.parentNode.removeChild(el);
                    }
                }, 180);
            }
        }

        // Jalankan seketika saat DOM selesai di-parse tanpa menunggu unduhan aset luar (non-blocking)
        if (document.readyState === 'interactive' || document.readyState === 'complete') {
            dismissPreloader();
        } else {
            document.addEventListener('DOMContentLoaded', dismissPreloader);
            // Fallback timeout maksimal 300ms agar sama sekali tidak menahan navigasi pengguna
            setTimeout(dismissPreloader, 300);
        }

        // Antisipasi cache navigasi browser (bfcache)
        window.addEventListener('pageshow', function (e) {
            var el = document.getElementById('app-preloader');
            if (el && el.parentNode) {
                el.parentNode.removeChild(el);
            }
        });
    })();
</script>
