// Gerak halaman: reveal saat masuk viewport + header memadat. ~40 baris.
(function () {
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var targets = document.querySelectorAll('.reveal, .reveal-stagger');

    if (!reduce && 'IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    io.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -40px 0px', threshold: 0.01 });

        targets.forEach(function (el) { io.observe(el); });
    } else {
        targets.forEach(function (el) { el.classList.add('is-in'); });
    }

    var header = document.querySelector('.site-header');
    if (header) {
        var onScroll = function () {
            header.classList.toggle('is-scrolled', window.scrollY > 8);
        };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    var navToggle = document.querySelector('.nav-toggle');
    var mobileMenu = document.getElementById('mobile-menu');
    if (navToggle && mobileMenu) {
        var navLabel = navToggle.querySelector('.nav-toggle-label');
        var setMenuOpen = function (open) {
            mobileMenu.hidden = !open;
            mobileMenu.classList.toggle('is-open', open);
            navToggle.classList.toggle('is-open', open);
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            navToggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
            if (navLabel) {
                navLabel.textContent = open ? 'Tutup' : 'Menu';
            }
        };

        navToggle.addEventListener('click', function () {
            setMenuOpen(mobileMenu.hidden);
        });

        mobileMenu.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                setMenuOpen(false);
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !mobileMenu.hidden) {
                setMenuOpen(false);
                navToggle.focus();
            }
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth > 980 && !mobileMenu.hidden) {
                setMenuOpen(false);
            }
        });
    }

    // Keadaan "sedang mengirim" pada formulir: tombol terkunci dan berganti label,
    // supaya pengguna tahu kiriman sedang diproses dan tidak mengirim dua kali.
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (event.defaultPrevented) { return; }        // dibatalkan dialog konfirmasi
            if (!form.checkValidity()) { return; }         // serahkan ke validasi bawaan
            if (form.dataset.submitting === '1') {
                event.preventDefault();
                return;
            }
            form.dataset.submitting = '1';
            var tombol = event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
            if (!tombol || tombol.disabled) { return; }
            tombol.dataset.label = tombol.textContent;
            tombol.textContent = 'Mengirim...';
            // Tunda disabled agar name & value tombol yang diklik tetap ikut terkirim di payload form.
            setTimeout(function () {
                form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (btn) {
                    btn.disabled = true;
                });
            }, 0);
        });
    });
})();
