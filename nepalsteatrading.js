// Add custom animations to the style
const style = document.createElement('style');
style.textContent = `
    @keyframes float {
        0%, 100% {
            transform: translateY(0px) rotate(0deg);
            opacity: 0.2;
        }
        50% {
            transform: translateY(-30px) rotate(15deg);
            opacity: 0.4;
        }
    }

    @keyframes bounceSlide {
        0%, 100% {
            transform: translateY(0);
        }
        50% {
            transform: translateY(-10px);
        }
    }

    .animate-float {
        animation: float 6s ease-in-out infinite;
    }

    .animate-bounce {
        animation: bounceSlide 2s ease-in-out infinite;
    }

    /* Tea garden theme enhancement */
    .tea-leaf {
        filter: drop-shadow(0 0 8px rgba(15, 203, 158, 0.4));
    }

    /* Smooth transitions */
    * {
        transition: background-color 0.3s ease;
    }

    /* Glow effect for buttons on hover */
    button, a {
        position: relative;
    }

    button:not(:disabled):hover, a:hover {
        transform: translateY(-2px);
    }
`;
document.head.insertAdjacentElement('beforeend', style);

// Toggle dark mode
function toggleDarkMode() {
    const body = document.body;
    const isDarkMode = localStorage.getItem('darkMode') === 'true';
    
    if (isDarkMode) {
        body.classList.remove('dark');
        localStorage.setItem('darkMode', 'false');
    } else {
        body.classList.add('dark');
        localStorage.setItem('darkMode', 'true');
    }
}

// Apply saved dark mode on page load
document.addEventListener('DOMContentLoaded', () => {
    const isDarkMode = localStorage.getItem('darkMode') === 'true';
    if (isDarkMode) {
        document.body.classList.add('dark');
    }

    // Mobile menu toggle
    const menuToggle = document.getElementById('menu-toggle');
    const menuOverlay = document.getElementById('menu-overlay');
    const mobileMenu = document.getElementById('mobile-menu');
    const menuClose = document.getElementById('menu-close');
    const mobileLinks = mobileMenu ? mobileMenu.querySelectorAll('a[href], button') : [];
    
    if (menuToggle && menuOverlay && mobileMenu && menuClose) {
        const openMenu = () => {
            menuOverlay.classList.remove('hidden');
            mobileMenu.classList.remove('translate-x-full');
            document.body.classList.add('overflow-hidden');
        };

        const closeMenu = () => {
            menuOverlay.classList.add('hidden');
            mobileMenu.classList.add('translate-x-full');
            document.body.classList.remove('overflow-hidden');
        };

        menuToggle.addEventListener('click', openMenu);
        menuClose.addEventListener('click', closeMenu);
        menuOverlay.addEventListener('click', closeMenu);

        mobileLinks.forEach((link) => {
            link.addEventListener('click', closeMenu);
        });
    }

    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const href = this.getAttribute('href');
            if (href === '#') return;
            
            e.preventDefault();
            const target = document.querySelector(href);
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
});
