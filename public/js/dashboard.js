document.addEventListener('DOMContentLoaded', () => {
    // 1. Script Slideshow Background
    const heroBackground = document.getElementById('hero-background');
    if (heroBackground && heroBackground.dataset.images) {
        try {
            const images = JSON.parse(heroBackground.dataset.images);
            let currentIndex = 0;

            if (Array.isArray(images) && images.length > 0) {
                setInterval(() => {
                    currentIndex = (currentIndex + 1) % images.length;
                    heroBackground.style.backgroundImage = `url('${images[currentIndex]}')`;
                }, 5000);
            }
        } catch (error) {
            console.error('Error parsing background images data:', error);
        }
    }

    // 2. Efek Header Scroll
    const header = document.querySelector('header');
    if (header) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 5) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });
    }

    // 3. Toggle Mobile Drawer Sidebar
    const hamburgerBtn = document.getElementById('mobile-menu-button');
    const closeDrawerBtn = document.getElementById('drawerCloseBtn');
    const mobileDrawer = document.getElementById('mobileDrawer');

    // Fungsi untuk membuka sidebar
    function openDrawer() {
        if (!mobileDrawer) return;
        mobileDrawer.classList.add('active');
        document.body.style.overflow = 'hidden';

        if (hamburgerBtn) {
            hamburgerBtn.classList.add('active');
            const icon = hamburgerBtn.querySelector('i');
            if (icon) {
                icon.classList.remove('fa-bars');
                icon.classList.add('fa-xmark');
            }
        }
    }

    // Fungsi untuk menutup sidebar
    function closeDrawer() {
        if (!mobileDrawer) return;
        mobileDrawer.classList.remove('active');
        document.body.style.overflow = '';

        if (hamburgerBtn) {
            hamburgerBtn.classList.remove('active');
            const icon = hamburgerBtn.querySelector('i');
            if (icon) {
                icon.classList.remove('fa-xmark');
                icon.classList.add('fa-bars');
            }
        }
    }

    // Event click tombol hamburger di header
    if (hamburgerBtn) {
        hamburgerBtn.addEventListener('click', () => {
            if (mobileDrawer && mobileDrawer.classList.contains('active')) {
                closeDrawer();
            } else {
                openDrawer();
            }
        });
    }

    // Event click tombol X di dalam sidebar
    if (closeDrawerBtn) {
        closeDrawerBtn.addEventListener('click', closeDrawer);
    }

    // 4. Toggle Accordion Submenu di Dalam Sidebar Mobile
    const drawerBtns = document.querySelectorAll('.drawer-item-btn');
    drawerBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const parent = btn.parentElement;

            // Tutup accordion lain jika terbuka
            document.querySelectorAll('.drawer-item-group').forEach(group => {
                if (group !== parent) {
                    group.classList.remove('open');
                }
            });

            // Buka / tutup accordion yang diklik
            if (parent) {
                parent.classList.toggle('open');
            }
        });
    });

    // 5. Panel pencarian header (tombol kaca pembesar)
    const searchToggle = document.getElementById('headerSearchToggle');
    const searchPanel = document.getElementById('headerSearchPanel');
    const searchClose = searchPanel ? searchPanel.querySelector('.header-search-close') : null;
    const searchInput = searchPanel ? searchPanel.querySelector('input[name="q"]') : null;

    function openHeaderSearch() {
        if (!searchPanel) return;
        searchPanel.classList.add('is-open');
        searchPanel.setAttribute('aria-hidden', 'false');
        if (searchToggle) {
            searchToggle.setAttribute('aria-expanded', 'true');
            searchToggle.classList.add('active');
        }
        closeDrawer();
        if (searchInput) searchInput.focus();
    }

    function closeHeaderSearch() {
        if (!searchPanel) return;
        searchPanel.classList.remove('is-open');
        searchPanel.setAttribute('aria-hidden', 'true');
        if (searchToggle) {
            searchToggle.setAttribute('aria-expanded', 'false');
            searchToggle.classList.remove('active');
        }
    }

    if (searchToggle) {
        searchToggle.addEventListener('click', (event) => {
            event.stopPropagation();
            if (!searchPanel.classList.contains('is-open')) {
                openHeaderSearch();
            } else {
                closeHeaderSearch();
            }
        });
    }

    if (searchClose) {
        searchClose.addEventListener('click', closeHeaderSearch);
    }

    // Klik di luar panel menutup panel
    document.addEventListener('click', (event) => {
        if (!searchPanel || !searchPanel.classList.contains('is-open')) return;
        if (searchPanel.contains(event.target) || (searchToggle && searchToggle.contains(event.target))) return;
        closeHeaderSearch();
    });

    // Tombol Escape menutup panel
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && searchPanel && searchPanel.classList.contains('is-open')) {
            closeHeaderSearch();
            if (searchToggle) searchToggle.focus();
        }
    });
});