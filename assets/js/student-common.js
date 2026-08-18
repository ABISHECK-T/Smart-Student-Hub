// Student Portal Common JavaScript - Enhanced UI/UX

// Smooth page transitions
document.addEventListener('DOMContentLoaded', function() {
    // Add fade-in animation to main content
    const mainContent = document.querySelector('.main-content');
    if (mainContent) {
        mainContent.classList.add('fade-in');
    }
    
    // Add slide-in animation to sidebar links
    const sidebarLinks = document.querySelectorAll('.sidebar .nav-link');
    sidebarLinks.forEach((link, index) => {
        setTimeout(() => {
            link.classList.add('slide-in');
        }, index * 100);
    });
});

// Enhanced form validation
function validateForm(formElement) {
    const inputs = formElement.querySelectorAll('input[required], select[required], textarea[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            showFieldError(input, 'This field is required');
            isValid = false;
        } else {
            clearFieldError(input);
        }
    });
    
    return isValid;
}

function showFieldError(input, message) {
    clearFieldError(input);
    input.classList.add('is-invalid');
    const errorDiv = document.createElement('div');
    errorDiv.className = 'invalid-feedback';
    errorDiv.textContent = message;
    input.parentNode.appendChild(errorDiv);
}

function clearFieldError(input) {
    input.classList.remove('is-invalid');
    const errorDiv = input.parentNode.querySelector('.invalid-feedback');
    if (errorDiv) {
        errorDiv.remove();
    }
}

// Loading button states
function showLoading(button, text = 'Loading...') {
    button.disabled = true;
    button.innerHTML = `<span class="loading me-2"></span>${text}`;
}

function hideLoading(button, originalText) {
    button.disabled = false;
    button.innerHTML = originalText;
}

// Notification system
function showNotification(message, type = 'success', duration = 5000) {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} notification fade-in`;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        min-width: 300px;
        border-radius: 12px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    `;
    
    notification.innerHTML = `
        <div class="d-flex align-items-center">
            <i class="fas fa-${getNotificationIcon(type)} me-2"></i>
            <div class="flex-grow-1">${message}</div>
            <button type="button" class="btn-close" onclick="this.parentElement.parentElement.remove()"></button>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, duration);
}

function getNotificationIcon(type) {
    const icons = {
        success: 'check-circle',
        danger: 'exclamation-circle',
        warning: 'exclamation-triangle',
        info: 'info-circle'
    };
    return icons[type] || 'info-circle';
}

// Mobile sidebar toggle
function initMobileSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');
    
    if (window.innerWidth <= 768) {
        // Add mobile toggle button
        const toggleBtn = document.createElement('button');
        toggleBtn.className = 'btn btn-primary mobile-toggle';
        toggleBtn.style.cssText = `
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 9998;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
        `;
        toggleBtn.innerHTML = '<i class="fas fa-bars"></i>';
        
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('show');
        });
        
        document.body.appendChild(toggleBtn);
        
        // Close sidebar when clicking outside
        document.addEventListener('click', (e) => {
            if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                sidebar.classList.remove('show');
            }
        });
    }
}

// Initialize mobile sidebar on page load and resize
window.addEventListener('load', initMobileSidebar);
window.addEventListener('resize', () => {
    const existingToggle = document.querySelector('.mobile-toggle');
    if (existingToggle) {
        existingToggle.remove();
    }
    initMobileSidebar();
});

// Enhanced file upload with preview
function initFileUpload() {
    const fileInputs = document.querySelectorAll('input[type="file"]');
    
    fileInputs.forEach(input => {
        input.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                showFilePreview(file, this);
            }
        });
    });
}

function showFilePreview(file, input) {
    const fileName = file.name;
    const fileSize = (file.size / 1024 / 1024).toFixed(2);
    const fileType = file.type;
    
    let previewContainer = input.parentNode.querySelector('.file-preview');
    if (!previewContainer) {
        previewContainer = document.createElement('div');
        previewContainer.className = 'file-preview mt-3';
        input.parentNode.appendChild(previewContainer);
    }
    
    let icon = 'fas fa-file';
    if (fileType.includes('image')) icon = 'fas fa-image';
    else if (fileType.includes('pdf')) icon = 'fas fa-file-pdf';
    
    previewContainer.innerHTML = `
        <div class="alert alert-success d-flex align-items-center fade-in">
            <i class="${icon} me-3 fs-4"></i>
            <div class="flex-grow-1">
                <strong>${fileName}</strong><br>
                <small class="text-muted">Size: ${fileSize} MB</small>
            </div>
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="clearFilePreview(this)">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
}

function clearFilePreview(button) {
    const previewContainer = button.closest('.file-preview');
    const fileInput = previewContainer.parentNode.querySelector('input[type="file"]');
    
    fileInput.value = '';
    previewContainer.innerHTML = '';
}

// Activity type selection enhancement
function initActivityTypeSelection() {
    const activityCards = document.querySelectorAll('.activity-type-card');
    const levelBadges = document.querySelectorAll('.level-badge');
    
    activityCards.forEach(card => {
        card.addEventListener('click', function() {
            // Add ripple effect
            createRipple(this, event);
            
            // Remove selected class from all cards
            activityCards.forEach(c => c.classList.remove('selected'));
            
            // Add selected class to clicked card
            this.classList.add('selected');
            
            // Show/hide relevant sections with animation
            const activityType = this.getAttribute('data-type');
            toggleActivitySections(activityType);
        });
    });
    
    levelBadges.forEach(badge => {
        badge.addEventListener('click', function() {
            createRipple(this, event);
            
            const group = this.getAttribute('data-level') ? 'data-level' : 'data-achievement';
            const relatedBadges = document.querySelectorAll(`[${group}]`);
            
            relatedBadges.forEach(b => b.classList.remove('selected'));
            this.classList.add('selected');
        });
    });
}

function createRipple(element, event) {
    const ripple = document.createElement('span');
    const rect = element.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height);
    const x = event.clientX - rect.left - size / 2;
    const y = event.clientY - rect.top - size / 2;
    
    ripple.style.cssText = `
        position: absolute;
        width: ${size}px;
        height: ${size}px;
        left: ${x}px;
        top: ${y}px;
        background: rgba(255,255,255,0.3);
        border-radius: 50%;
        transform: scale(0);
        animation: ripple 0.6s linear;
        pointer-events: none;
    `;
    
    element.style.position = 'relative';
    element.style.overflow = 'hidden';
    element.appendChild(ripple);
    
    setTimeout(() => {
        ripple.remove();
    }, 600);
}

function toggleActivitySections(activityType) {
    const eventLevelSection = document.getElementById('event_level_section');
    const achievementSection = document.getElementById('achievement_section');
    
    if (eventLevelSection && achievementSection) {
        const eventTypes = ['hackathon', 'presentation', 'international', 'national', 'state'];
        
        if (eventTypes.includes(activityType)) {
            slideDown(eventLevelSection);
            slideDown(achievementSection);
        } else {
            slideUp(eventLevelSection);
            slideUp(achievementSection);
        }
    }
}

function slideDown(element) {
    element.style.display = 'block';
    element.style.height = '0px';
    element.style.overflow = 'hidden';
    element.style.transition = 'height 0.3s ease';
    
    setTimeout(() => {
        element.style.height = element.scrollHeight + 'px';
        setTimeout(() => {
            element.style.height = 'auto';
        }, 300);
    }, 10);
}

function slideUp(element) {
    element.style.height = element.scrollHeight + 'px';
    element.style.overflow = 'hidden';
    element.style.transition = 'height 0.3s ease';
    
    setTimeout(() => {
        element.style.height = '0px';
        setTimeout(() => {
            element.style.display = 'none';
        }, 300);
    }, 10);
}

// Initialize all enhancements when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    initFileUpload();
    initActivityTypeSelection();
    
    // Add CSS for ripple animation
    if (!document.querySelector('#ripple-styles')) {
        const style = document.createElement('style');
        style.id = 'ripple-styles';
        style.textContent = `
            @keyframes ripple {
                to {
                    transform: scale(2);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    }
});

// Utility functions for smooth interactions
const StudentPortal = {
    showLoading: showLoading,
    hideLoading: hideLoading,
    showNotification: showNotification,
    validateForm: validateForm,
    createRipple: createRipple
};