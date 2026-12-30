document.addEventListener('DOMContentLoaded', () => {
    console.log('DOM loaded, checking mobile search button...');
    
    // --- Mobile Search Bar Toggle ---
    const mobileSearchBtn = document.getElementById('mobile-search-btn');
    const searchBar = document.querySelector('.header .search-bar');

    console.log('Mobile search button found:', !!mobileSearchBtn);
    console.log('Search bar found:', !!searchBar);

    if (mobileSearchBtn) {
        console.log('Adding click listener to mobile search button');
        mobileSearchBtn.onclick = function(e) {
            console.log('Mobile search button clicked!');
            e.preventDefault();
            e.stopPropagation();
            if (searchBar) {
                searchBar.classList.toggle('active');
                console.log('Search bar toggled, active:', searchBar.classList.contains('active'));
            }
        };
    } else {
        console.log('Mobile search button not found!');
    }

     // --- Back to Top Button ---
     const backToTopBtn = document.getElementById('back-to-top-btn');
    
     if (backToTopBtn) {
         window.addEventListener('scroll', () => {
             if (window.pageYOffset > 300) { // Show after 300px of scrolling
                 backToTopBtn.classList.add('active');
             } else {
                 backToTopBtn.classList.remove('active');
             }
         });
 
         backToTopBtn.addEventListener('click', (e) => {
             e.preventDefault();
             window.scrollTo({ top: 0, behavior: 'smooth' });
         });
     }
    // --- Inject Upload link into profile dropdown for mobile ---
    const dropdownMenu = document.getElementById('dropdown-menu');
    const uploadBtn = document.querySelector('.upload-btn');
    if (dropdownMenu && uploadBtn) {
        const uploadHref = uploadBtn.getAttribute('href');
        const uploadLink = document.createElement('a');
        uploadLink.href = uploadHref;
        uploadLink.className = 'dropdown-item mobile-upload-link';
        uploadLink.innerHTML = '<i class="fas fa-upload"></i> Upload';
        dropdownMenu.insertBefore(uploadLink, dropdownMenu.querySelector('.dropdown-divider'));
    }

    // --- Theme Toggler ---
    const themeToggleBtn = document.getElementById('theme-toggle');

    // Function to apply the theme and update the icon
    const applyTheme = (theme) => {
        document.body.setAttribute('data-theme', theme);
        if (themeToggleBtn) {
            const themeIcon = themeToggleBtn.querySelector('i');
            if (theme === 'dark') {
                themeIcon.classList.remove('fa-moon');
                themeIcon.classList.add('fa-sun');
            } else {
                themeIcon.classList.remove('fa-sun');
                themeIcon.classList.add('fa-moon');
            }
        }
    };
    
    // Check for saved theme in localStorage on page load
    const savedTheme = localStorage.getItem('theme') || 'light';
    applyTheme(savedTheme);

    // Add event listener to the toggle button if it exists
    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', () => {
            const currentTheme = document.body.getAttribute('data-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            localStorage.setItem('theme', newTheme);
            applyTheme(newTheme);
        });
    }


    // --- Mobile Sidebar Logic ---
    const hamburgerMenu = document.getElementById('hamburger-menu');
    const pageOverlay = document.querySelector('.page-overlay');
    const body = document.body;

    // Toggle sidebar visibility when hamburger is clicked
    if (hamburgerMenu) {
        hamburgerMenu.addEventListener('click', (e) => {
            e.stopPropagation(); // Prevent click from closing sidebar immediately
            body.classList.toggle('sidebar-open');
        });
    }

    // Close sidebar when the overlay is clicked
    if (pageOverlay) {
        pageOverlay.addEventListener('click', () => {
             body.classList.remove('sidebar-open');
        });
    }
    
    // Close sidebar when clicking anywhere on the main content (but not the sidebar itself)
    document.querySelector('.main-content').addEventListener('click', () => {
        if (body.classList.contains('sidebar-open')) {
            body.classList.remove('sidebar-open');
        }
    });
    // --- Feature: Profile Dropdown ---
    const profileDropdown = document.querySelector('.profile-dropdown');
    
    if (profileDropdown) {
        const avatarBtn = document.getElementById('profile-avatar-btn');
        const dropdownMenu = document.getElementById('dropdown-menu');
        
        if (avatarBtn && dropdownMenu) {
            avatarBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                const isOpen = profileDropdown.classList.contains('open');
        
                // Close all other dropdowns
                document.querySelectorAll('.dropdown-container').forEach(container => {
                    container.classList.remove('open');
                });
        
                if (!isOpen) {
                    profileDropdown.classList.add('open');
                }
            });
            // The window listener has been removed from here.
        }
    }
});

// --- Global Helper Functions (No changes needed here) ---

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;
    document.body.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('show');
    }, 100);

    setTimeout(() => {
        toast.classList.remove('show');
        toast.addEventListener('transitionend', () => toast.remove());
    }, 3000);
}


function toggleLoader(show) {
    const loader = document.getElementById('loader-wrapper');
    if (loader) {
        if (show) {
            loader.classList.add('show');
        } else {
            loader.classList.remove('show');
        }
    }
}