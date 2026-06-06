// Tourister Main JavaScript

// Mobile Menu Toggle
document.addEventListener('DOMContentLoaded', function() {
    const menuBtn = document.querySelector('.menu-btn');
    const drawer = document.querySelector('.drawer');
    const overlay = document.querySelector('.overlay');
    const drawerClose = document.querySelector('.drawer-close');

    if (menuBtn) {
        menuBtn.addEventListener('click', function() {
            drawer.classList.add('active');
            overlay.classList.add('active');
        });
    }

    if (drawerClose) {
        drawerClose.addEventListener('click', function() {
            drawer.classList.remove('active');
            overlay.classList.remove('active');
        });
    }

    if (overlay) {
        overlay.addEventListener('click', function() {
            drawer.classList.remove('active');
            overlay.classList.remove('active');
        });
    }

    // Close drawer on link click
    const drawerLinks = document.querySelectorAll('.drawer-menu-link');
    drawerLinks.forEach(link => {
        link.addEventListener('click', function() {
            drawer.classList.remove('active');
            overlay.classList.remove('active');
        });
    });

    // Bottom navigation active state
    const navItems = document.querySelectorAll('.nav-item');
    const currentPage = window.location.pathname.split('/').pop() || 'index.php';
    
    navItems.forEach(item => {
        const href = item.getAttribute('href');
        if (href && currentPage.includes(href.replace('pages/', '').replace('.php', ''))) {
            item.classList.add('active');
        }
    });

    // Search functionality
    const searchForm = document.getElementById('searchForm');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            const query = document.getElementById('searchInput').value.trim();
            if (query.length < 2) {
                e.preventDefault();
                alert('Please enter at least 2 characters');
            }
        });
    }

    // Add to favorites
    const favBtn = document.getElementById('favBtn');
    if (favBtn) {
        favBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const destId = this.getAttribute('data-dest-id');
            toggleFavorite(destId);
        });
    }

    // Profile image upload single-button UX
    const uploadPhotoBtn = document.getElementById('uploadPhotoBtn');
    const profileImageInput = document.getElementById('profileImageInput');
    const profileImageForm = document.getElementById('profileImageForm');

    if (uploadPhotoBtn && profileImageInput && profileImageForm) {
        uploadPhotoBtn.addEventListener('click', function() {
            profileImageInput.click();
        });

        profileImageInput.addEventListener('change', function() {
            if (profileImageInput.files.length === 0) return;
            // show simple loading state
            uploadPhotoBtn.disabled = true;
            uploadPhotoBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';
            profileImageForm.submit();
        });
    }

    // Rating input
    const ratingInputs = document.querySelectorAll('.rating-input');
    ratingInputs.forEach((input, index) => {
        input.addEventListener('click', function() {
            const ratingValue = index + 1;
            document.getElementById('ratingValue').value = ratingValue;
            
            // Visual feedback
            ratingInputs.forEach((input, i) => {
                if (i < ratingValue) {
                    input.classList.add('active');
                } else {
                    input.classList.remove('active');
                }
            });
        });
    });

    // Form validation
    const forms = document.querySelectorAll('form:not([data-no-validate])');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]:not([type="hidden"])'); // Skip hidden inputs
            let isValid = true;

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = 'var(--danger-color)';
                } else {
                    field.style.borderColor = '';
                }
            });

            if (!isValid) {
                e.preventDefault();
                showNotification('Please fill in all required fields', 'danger');
            }
        });

        // Remove error styling on input
        const inputs = form.querySelectorAll('input, textarea');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.style.borderColor = '';
            });
        });
    });

    // Notification system
    const notifications = document.querySelectorAll('.alert');
    notifications.forEach(notif => {
        setTimeout(() => {
            notif.style.opacity = '0';
            notif.style.transition = 'opacity 0.3s ease';
            setTimeout(() => {
                notif.style.display = 'none';
            }, 300);
        }, 4000);
    });
});

// Toggle favorite
function toggleFavorite(destId) {
    // Adjust path when called from pages/ folder
    const apiPath = window.location.pathname.indexOf('/pages/') !== -1 ? '../php/api/favorite.php' : 'php/api/favorite.php';

    fetch(apiPath, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: 'action=toggle&dest_id=' + destId
    })
    .then(response => response.json())
    .then(data => {
        const favBtn = document.getElementById('favBtn');
        if (!favBtn) return;
        if (data.success) {
            if (data.is_favorite) {
                favBtn.classList.add('active');
                favBtn.textContent = '♥';
            } else {
                favBtn.classList.remove('active');
                favBtn.textContent = '♡';
            }
            showNotification(data.message, 'success');
        } else {
            showNotification(data.message || 'Please login to add favorites', 'danger');
        }
    })
    .catch(error => {
        console.error('Favorite toggle error:', error);
        showNotification('Error processing request', 'danger');
    });
}

// Show notification
function showNotification(message, type = 'info') {
    const notifContainer = document.createElement('div');
    notifContainer.className = `alert alert-${type}`;
    notifContainer.textContent = message;
    notifContainer.style.position = 'fixed';
    notifContainer.style.top = '70px';
    notifContainer.style.left = '0';
    notifContainer.style.right = '0';
    notifContainer.style.margin = '16px';
    notifContainer.style.zIndex = '999';
    notifContainer.style.marginLeft = 'auto';
    notifContainer.style.marginRight = 'auto';
    notifContainer.style.maxWidth = '400px';
    
    document.body.appendChild(notifContainer);
    
    setTimeout(() => {
        notifContainer.style.opacity = '0';
        notifContainer.style.transition = 'opacity 0.3s ease';
        setTimeout(() => {
            notifContainer.remove();
        }, 300);
    }, 3000);
}

// Logout confirmation
function confirmLogout() {
    if (confirm('Are you sure you want to logout?')) {
        window.location.href = 'php/logout.php';
    }
}

// Delete confirmation
function confirmDelete(message = 'Are you sure you want to delete this item?') {
    return confirm(message);
}

// Image preview
function previewImage(input, previewId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById(previewId).src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Lazy loading for images
function lazyLoadImages() {
    const images = document.querySelectorAll('img[data-src]');
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.getAttribute('data-src');
                img.removeAttribute('data-src');
                observer.unobserve(img);
            }
        });
    });

    images.forEach(img => imageObserver.observe(img));
}

// Debounce function for search
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Live search
const liveSearchInput = document.getElementById('searchInput');
if (liveSearchInput) {
    liveSearchInput.addEventListener('keyup', debounce(function() {
        const query = this.value.trim();
        if (query.length >= 2) {
            performSearch(query);
        }
    }, 300));
}

function performSearch(query) {
    const resultsContainer = document.getElementById('searchResults');
    if (!resultsContainer) return;

    fetch('php/api/search.php?q=' + encodeURIComponent(query))
        .then(response => response.json())
        .then(data => {
            if (data.success && data.results.length > 0) {
                let html = '<div class="grid grid-2">';
                data.results.forEach(dest => {
                    html += `
                        <div class="card destination-card">
                            <img src="assets/images/${dest.featured_image}" alt="${dest.name}" class="destination-image">
                            <div class="destination-info">
                                <div class="destination-name">${dest.name}</div>
                                <div class="destination-category">${dest.category_name}</div>
                                <div class="destination-location">${dest.location}</div>
                                <!-- Destination ticket price removed; guides contain pricing -->
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
                resultsContainer.innerHTML = html;
            } else {
                resultsContainer.innerHTML = '<p class="text-center text-muted">No destinations found</p>';
            }
        })
        .catch(error => console.error('Search error:', error));
}

// Initialize lazy loading on page load
window.addEventListener('load', lazyLoadImages);
