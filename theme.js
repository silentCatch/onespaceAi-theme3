document.addEventListener("DOMContentLoaded", () => {

    const toggleBtn = document.getElementById("themeToggle");
    const hamburger = document.getElementById("hamburger");
    const mobileMenu = document.querySelector(".nav-menu");
    const menuLinks = document.querySelectorAll(".nav-menu a");
    const searchIcon = document.getElementById("searchIcon");
    const searchWrap = document.getElementById("searchWrap");
    const searchInput = document.getElementById("searchInput");
    const heroSlider = document.getElementById("heroSlider");
    const bannerSlider = document.getElementById("bannerSlider");

    toggleBtn.addEventListener("click", () => {
        document.body.classList.toggle("dark-mode");

        if (document.body.classList.contains("dark-mode")) {
            toggleBtn.src = themeData.url + "/assets/images/light-bulb.png";
        } else {
            toggleBtn.src = themeData.url + "/assets/images/dark-bulb.png";
        }
    });

    hamburger.addEventListener("click", (e) => {
        e.stopPropagation(); 
        const isOpen = hamburger.classList.toggle("active");
        mobileMenu.classList.toggle("show");
        hamburger.setAttribute("aria-expanded", isOpen ? "true" : "false");
    });

    // ===== Search expand =====
    function closeSearch() {
        searchWrap.classList.remove("active");
        searchIcon.setAttribute("aria-expanded", "false");
        searchWrap.setAttribute("aria-hidden", "true");
    }

    function openSearch() {
        searchWrap.classList.add("active");
        searchIcon.setAttribute("aria-expanded", "true");
        searchWrap.setAttribute("aria-hidden", "false");
        setTimeout(() => searchInput.focus(), 50);
    }

    searchIcon.addEventListener("click", (e) => {
        e.stopPropagation();
        const isMobile = window.innerWidth <= 768;
        const headerEl = document.querySelector('header.navbar');

        if (searchWrap.classList.contains("active")) {
            // closing
            closeSearch();
            if (isMobile) headerEl.classList.remove('search-open');
        } else {
            // opening
            openSearch();
            if (isMobile) {
                headerEl.classList.add('search-open');
                // ensure mobile menu is closed while searching
                hamburger.classList.remove('active');
                mobileMenu.classList.remove('show');
                hamburger.setAttribute('aria-expanded', 'false');
            }
        }
    });

    // Enter key toggle when icon focused
    searchIcon.addEventListener("keydown", (e) => {
        if (e.key === "Enter" || e.key === " ") {
            e.preventDefault();
            searchIcon.click();
        }
    });

    // ✅ Close menu when clicking outside
    document.addEventListener("click", (e) => {
        if (!mobileMenu.contains(e.target) && !hamburger.contains(e.target)) {
            hamburger.classList.remove("active");
            mobileMenu.classList.remove("show");
            hamburger.setAttribute("aria-expanded", "false");
        }

        // close search when clicking outside
        if (!searchWrap.contains(e.target) && !searchIcon.contains(e.target)) {
            const headerEl = document.querySelector('header.navbar');
            headerEl.classList.remove('search-open');
            closeSearch();
        }
    });

    // ✅ Close menu when a link is clicked (better UX on mobile)
    menuLinks.forEach((link) => {
        link.addEventListener("click", () => {
            hamburger.classList.remove("active");
            mobileMenu.classList.remove("show");
            hamburger.setAttribute("aria-expanded", "false");
            const headerEl = document.querySelector('header.navbar');
            headerEl.classList.remove('search-open');
            closeSearch();
        });
    });

    // ✅ Ensure correct state on resize (prevent stuck open when switching to desktop)
    window.addEventListener("resize", () => {
        if (window.innerWidth >= 769) {
            hamburger.classList.remove("active");
            mobileMenu.classList.remove("show");
            hamburger.setAttribute("aria-expanded", "false");
            const headerEl = document.querySelector('header.navbar');
            headerEl.classList.remove('search-open');
            closeSearch();
        }
    });

    // ESC key closes search
    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape") {
            const headerEl = document.querySelector('header.navbar');
            headerEl.classList.remove('search-open');
            closeSearch();
        }
    });

    // ===== Tiny side hero slider =====
    if (heroSlider) {
        const slides = heroSlider.querySelectorAll('.slide');
        const prev = document.querySelector('.hero-nav .prev');
        const next = document.querySelector('.hero-nav .next');
        let idx = 0;
        function update() {
            slides.forEach((s,i)=>{
                s.style.display = (i===idx)?'block':'none';
            });
        }
        update();
        if (prev) prev.addEventListener('click', ()=>{ idx = (idx-1+slides.length)%slides.length; update(); });
        if (next) next.addEventListener('click', ()=>{ idx = (idx+1)%slides.length; update(); });
    }

    // ===== Banner slider (full-width with text panel) =====
    if (bannerSlider) {
        const slides = bannerSlider.querySelectorAll('.banner-slide');
        const prev = document.querySelector('.banner .banner-arrow.prev');
        const next = document.querySelector('.banner .banner-arrow.next');
        const bannerSection = document.querySelector('.banner');
        
        // Get settings from data attributes
        const animation = bannerSection.getAttribute('data-animation') || 'slide-left';
        const autoSlide = bannerSection.getAttribute('data-auto-slide') === 'true';
        const interval = parseInt(bannerSection.getAttribute('data-interval')) || 5000;
        
        let idx = 0;
        let timer = null;
        
        function show(i){
            slides.forEach((s,n)=> {
                if (n === i) {
                    s.classList.add('active');
                } else {
                    s.classList.remove('active');
                }
            });
        }
        
        function step(dir){
            // Apply animation direction
            const currentSlide = slides[idx];
            
            if (animation === 'slide-left' || animation === 'slide-right') {
                // Add exit animation class
                currentSlide.style.transition = 'opacity 0.5s, transform 0.5s';
                if (animation === 'slide-left') {
                    currentSlide.style.transform = dir > 0 ? 'translateX(-30px)' : 'translateX(30px)';
                } else {
                    currentSlide.style.transform = dir > 0 ? 'translateX(30px)' : 'translateX(-30px)';
                }
                
                setTimeout(() => {
                    currentSlide.style.transform = '';
                }, 500);
            }
            
            idx = (idx + dir + slides.length) % slides.length;
            show(idx);
        }
        
        show(idx);
        
        if (prev) prev.addEventListener('click', ()=> {
            step(-1);
            resetTimer();
        });
        
        if (next) next.addEventListener('click', ()=> {
            step(1);
            resetTimer();
        });
        
        function resetTimer() {
            if (autoSlide) {
                clearInterval(timer);
                timer = setInterval(()=> step(1), interval);
            }
        }
        
        // Auto slide functionality
        if (autoSlide) {
            timer = setInterval(()=> step(1), interval);
            bannerSlider.addEventListener('mouseenter', ()=> clearInterval(timer));
            bannerSlider.addEventListener('mouseleave', ()=> {
                if (autoSlide) {
                    timer = setInterval(()=> step(1), interval);
                }
            });
        }
    }
});
