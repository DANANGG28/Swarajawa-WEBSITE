<header id="site-header" class="fixed top-0 left-0 right-0 z-50 bg-surface border-b-[3px] border-on-surface transition-shadow">
    <div class="max-w-[1200px] mx-auto px-4 sm:px-margin h-20 flex items-center justify-between gap-4">
        <a href="{{ url('/') }}" class="flex items-center gap-3 shrink-0">
            <div class="w-10 h-10 rounded-xl bg-primary-container flex items-center justify-center p-1.5 shadow-sm shrink-0">
                <img src="{{ route('logo.image', ['filename' => 'logo_tp.png']) }}?v={{ file_exists(storage_path('logo/logo_tp.png')) ? filemtime(storage_path('logo/logo_tp.png')) : (file_exists(storage_path('logo/Logo_TP.png')) ? filemtime(storage_path('logo/Logo_TP.png')) : time()) }}" alt="Logo SINAU APP" width="40" height="40" class="w-full h-full object-contain drop-shadow-sm">
            </div>
            <div class="flex flex-col leading-tight">
                <span class="font-headline-sm text-headline-sm text-on-surface font-extrabold">SINAU APP</span>
                <span class="font-label-sm text-label-sm text-on-surface-variant">Bahasa &amp; Budaya Jawa</span>
            </div>
        </a>

        <!-- Aksi Desktop -->
        <div class="hidden md:flex items-center gap-3">
            <a href="{{ route('sertifikat.cek') }}"
               class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded bg-surface-light text-on-surface font-label-md text-label-md font-bold sticker-btn hover:bg-primary-tint">
                <svg class="w-4 h-4 text-primary shrink-0" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    <path d="m9 12 2 2 4-4"></path>
                </svg>
                <span>Verifikasi Sertifikat</span>
            </a>
            <a href="{{ route('masuk') }}"
               class="inline-flex items-center justify-center px-6 py-2.5 rounded bg-primary-container text-on-primary font-label-lg text-label-lg font-bold sticker-btn hover:bg-primary">
                Mulai Belajar
            </a>
        </div>

        <!-- Tombol Hamburger Mobile -->
        <button type="button"
                id="mobile-menu-btn"
                aria-expanded="false"
                aria-controls="mobile-menu"
                aria-label="Buka menu navigasi"
                class="md:hidden inline-flex items-center justify-center w-11 h-11 rounded bg-surface-light text-on-surface sticker-sm hover:bg-primary-tint cursor-pointer">
            <svg id="icon-hamburger" class="w-6 h-6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                <line x1="4" y1="6" x2="20" y2="6"></line>
                <line x1="4" y1="12" x2="20" y2="12"></line>
                <line x1="4" y1="18" x2="20" y2="18"></line>
            </svg>
            <svg id="icon-close" class="w-6 h-6 hidden" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
    </div>

    <!-- Panel Menu Hamburger Mobile -->
    <div id="mobile-menu" class="hidden md:hidden bg-surface border-t-2 border-on-surface px-4 py-4 animate-fadeIn">
        <div class="flex flex-col gap-3">
            <a href="{{ route('sertifikat.cek') }}"
               class="mobile-nav-link inline-flex items-center justify-center gap-2 w-full min-h-[44px] px-5 py-2.5 rounded bg-surface-light text-on-surface font-label-lg text-label-lg font-bold sticker-btn hover:bg-primary-tint">
                <svg class="w-4 h-4 text-primary shrink-0" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    <path d="m9 12 2 2 4-4"></path>
                </svg>
                <span>Verifikasi Sertifikat</span>
            </a>
            <a href="{{ route('masuk') }}"
               class="mobile-nav-link inline-flex items-center justify-center w-full min-h-[44px] px-6 py-2.5 rounded bg-primary-container text-on-primary font-label-lg text-label-lg font-bold sticker-btn hover:bg-primary">
                Mulai Belajar
            </a>
        </div>
    </div>
</header>

<script>
    (function () {
        const header = document.getElementById("site-header");
        let headerTicking = false;
        if (header) {
            window.addEventListener("scroll", function () {
                if (headerTicking) return;
                headerTicking = true;
                requestAnimationFrame(function () {
                    header.classList.toggle("header-scrolled", window.scrollY > 8);
                    headerTicking = false;
                });
            }, { passive: true });
        }

        const btn = document.getElementById("mobile-menu-btn");
        const menu = document.getElementById("mobile-menu");
        const iconOpen = document.getElementById("icon-hamburger");
        const iconClose = document.getElementById("icon-close");
        if (!btn || !menu) return;

        function setMenuOpen(open) {
            menu.classList.toggle("hidden", !open);
            btn.setAttribute("aria-expanded", open ? "true" : "false");
            btn.setAttribute("aria-label", open ? "Tutup menu navigasi" : "Buka menu navigasi");
            if (iconOpen) iconOpen.classList.toggle("hidden", open);
            if (iconClose) iconClose.classList.toggle("hidden", !open);
        }

        btn.addEventListener("click", function () {
            const isOpen = btn.getAttribute("aria-expanded") === "true";
            setMenuOpen(!isOpen);
        });

        menu.querySelectorAll(".mobile-nav-link").forEach(function (el) {
            el.addEventListener("click", function () { setMenuOpen(false); });
        });

        document.addEventListener("keydown", function (e) {
            if (e.key === "Escape" && btn.getAttribute("aria-expanded") === "true") {
                setMenuOpen(false);
                btn.focus();
            }
        });
    })();
</script>
