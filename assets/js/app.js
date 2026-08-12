document.addEventListener('DOMContentLoaded', function() {
    // =============================================
    // DASHBOARD SIDEBAR TOGGLE (existing)
    // =============================================
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');
    let overlay = document.querySelector('.sidebar-overlay');
    if (!overlay && sidebar) {
        overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        document.body.appendChild(overlay);
    }
    function openSidebar() {
        if (sidebar) sidebar.classList.add('open');
        if (overlay) { overlay.classList.add('active'); document.body.style.overflow = 'hidden'; }
    }
    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('open');
        if (overlay) { overlay.classList.remove('active'); document.body.style.overflow = ''; }
    }
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            if (sidebar.classList.contains('open')) { closeSidebar(); } else { openSidebar(); }
        });
        if (overlay) overlay.addEventListener('click', closeSidebar);
        document.addEventListener('click', (e) => {
            if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                closeSidebar();
            }
        });
    }

    // =============================================
    // HOMEPAGE MOBILE MENU
    // =============================================
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileNav = document.getElementById('mobileNav');
    const mobileOverlay = document.getElementById('mobileOverlay');
    const mobileMenuClose = document.getElementById('mobileMenuClose');

    function openMobileMenu() {
        if (mobileNav) mobileNav.classList.add('open');
        if (mobileMenuBtn) mobileMenuBtn.classList.add('active');
        if (mobileOverlay) mobileOverlay.classList.add('active');
        document.body.classList.add('mobile-nav-open');
    }
    function closeMobileMenu() {
        if (mobileNav) mobileNav.classList.remove('open');
        if (mobileMenuBtn) mobileMenuBtn.classList.remove('active');
        if (mobileOverlay) mobileOverlay.classList.remove('active');
        document.body.classList.remove('mobile-nav-open');
    }

    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', function() {
            if (mobileNav && mobileNav.classList.contains('open')) {
                closeMobileMenu();
            } else {
                openMobileMenu();
            }
        });
    }
    if (mobileMenuClose) mobileMenuClose.addEventListener('click', closeMobileMenu);
    if (mobileOverlay) mobileOverlay.addEventListener('click', closeMobileMenu);

    // Close mobile menu when clicking a nav link
    if (mobileNav) {
        mobileNav.querySelectorAll('a').forEach(function(link) {
            link.addEventListener('click', closeMobileMenu);
        });
    }

    // Close on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && mobileNav && mobileNav.classList.contains('open')) {
            closeMobileMenu();
        }
    });

    // =============================================
    // AUTO-DISMISS ALERTS (existing)
    // =============================================
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.3s';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });

    // =============================================
    // CSRF TOKEN FOR AJAX (existing)
    // =============================================
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    window.api = {
        post: async function(url, data = {}) {
            const formData = new FormData();
            if (csrfToken) formData.append('_csrf_token', csrfToken);
            for (const key in data) formData.append(key, data[key]);
            const response = await fetch(url, { method: 'POST', body: formData, credentials: 'same-origin' });
            return response.json();
        },
        get: async function(url) {
            const response = await fetch(url, { credentials: 'same-origin' });
            return response.json();
        }
    };

    // =============================================
    // NOTIFICATIONS DROPDOWN (existing)
    // =============================================
    const notifBtn = document.querySelector('.notification-btn');
    const notifDropdown = document.querySelector('.notif-dropdown');
    if (notifBtn && notifDropdown) {
        notifBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            notifDropdown.classList.toggle('hidden');
        });
        document.addEventListener('click', () => notifDropdown.classList.add('hidden'));
    }

    // Mark notification as read (existing)
    document.querySelectorAll('.notif-item').forEach(item => {
        item.addEventListener('click', async function() {
            const id = this.dataset.id;
            if (id) {
                await api.post('/api/notifications.php', { action: 'read', id: id });
                this.classList.remove('unread');
                const badge = document.querySelector('.notif-badge-count');
                if (badge) {
                    const count = parseInt(badge.textContent) - 1;
                    badge.textContent = count > 0 ? count : 0;
                    if (count <= 0) badge.style.display = 'none';
                }
            }
        });
    });

    // =============================================
    // TABS (existing)
    // =============================================
    document.querySelectorAll('.tabs .tab').forEach(tab => {
        tab.addEventListener('click', function() {
            const group = this.closest('.tabs');
            const target = this.dataset.tab;
            group.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            document.querySelectorAll(`.tab-content[data-group="${target}"]`).forEach(c => c.style.display = 'none');
            const content = document.getElementById(target);
            if (content) content.style.display = 'block';
        });
    });

    // =============================================
    // MODALS (existing)
    // =============================================
    document.querySelectorAll('[data-modal]').forEach(trigger => {
        trigger.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const modal = document.getElementById(this.dataset.modal);
            if (modal) modal.classList.add('active');
        });
    });
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    });
    document.querySelectorAll('.modal-close, [data-close-modal]').forEach(el => {
        el.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            this.closest('.modal-overlay').classList.remove('active');
        });
    });
    document.querySelectorAll('.modal-overlay').forEach(el => {
        el.addEventListener('click', function() {
            this.classList.remove('active');
        });
    });

    // =============================================
    // PASSWORD VISIBILITY TOGGLE (existing)
    // =============================================
    document.querySelectorAll('.toggle-password').forEach(btn => {
        btn.addEventListener('click', function() {
            const input = this.closest('.form-group').querySelector('.form-control');
            if (input.type === 'password') {
                input.type = 'text';
                this.textContent = '\uD83D\uDC41\uFE0F';
            } else {
                input.type = 'password';
                this.textContent = '\uD83D\uDC41\uFE0F\u200D\uD83D\uDCA5';
            }
        });
    });

    // =============================================
    // PTC TIMER (existing)
    // =============================================
    if (typeof ptcDuration !== 'undefined') {
        let remaining = ptcDuration;
        const timerEl = document.getElementById('ptc-timer');
        const interval = setInterval(() => {
            remaining--;
            if (timerEl) timerEl.textContent = remaining + 's';
            if (remaining <= 0) {
                clearInterval(interval);
                const captchaDiv = document.getElementById('ptc-captcha');
                if (captchaDiv) captchaDiv.style.display = 'block';
                const startBtn = document.getElementById('ptc-start');
                if (startBtn) startBtn.style.display = 'none';
            }
        }, 1000);
    }

    // =============================================
    // SPIN WHEEL (existing)
    // =============================================
    if (typeof spinRewards !== 'undefined') {
        initSpinWheel();
    }

    // =============================================
    // HOMEPAGE: SCROLL REVEAL ANIMATIONS
    // =============================================
    const revealElements = document.querySelectorAll('.reveal');
    if (revealElements.length > 0) {
        const revealObserver = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.12,
            rootMargin: '0px 0px -40px 0px'
        });
        revealElements.forEach(function(el) {
            revealObserver.observe(el);
        });
    }

    // =============================================
    // HOMEPAGE: ANIMATED COUNTERS
    // =============================================
    const counterElements = document.querySelectorAll('.stat-showcase-value[data-count]');
    if (counterElements.length > 0) {
        function animateCounter(el) {
            const target = parseInt(el.getAttribute('data-count'), 10);
            const prefix = el.getAttribute('data-prefix') || '';
            const duration = 2000;
            const startTime = performance.now();

            function update(now) {
                const elapsed = now - startTime;
                const progress = Math.min(elapsed / duration, 1);
                // Ease out cubic
                const easeOut = 1 - Math.pow(1 - progress, 3);
                const current = Math.floor(target * easeOut);

                if (prefix === '\u20A6') {
                    el.textContent = '\u20A6' + current.toLocaleString('en-NG');
                } else {
                    el.textContent = prefix + current.toLocaleString('en-NG');
                }

                if (progress < 1) {
                    requestAnimationFrame(update);
                } else {
                    if (prefix === '\u20A6') {
                        el.textContent = '\u20A6' + target.toLocaleString('en-NG');
                    } else {
                        el.textContent = prefix + target.toLocaleString('en-NG');
                    }
                }
            }
            requestAnimationFrame(update);
        }

        const counterObserver = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    animateCounter(entry.target);
                    counterObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });

        counterElements.forEach(function(el) {
            counterObserver.observe(el);
        });
    }

    // =============================================
    // HOMEPAGE: FAQ ACCORDION
    // =============================================
    document.querySelectorAll('.faq-question').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const faqItem = this.closest('.faq-item');
            const isActive = faqItem.classList.contains('active');

            // Close all other FAQ items
            document.querySelectorAll('.faq-item.active').forEach(function(item) {
                if (item !== faqItem) item.classList.remove('active');
            });

            // Toggle current
            faqItem.classList.toggle('active', !isActive);
        });
    });

    // =============================================
    // HOMEPAGE: SMOOTH SCROLL FOR ANCHOR LINKS
    // =============================================
    document.querySelectorAll('a[href^="#"]').forEach(function(link) {
        link.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href');
            if (targetId === '#') return;
            const targetEl = document.querySelector(targetId);
            if (targetEl) {
                e.preventDefault();
                closeMobileMenu();
                const headerOffset = 80;
                const elementPosition = targetEl.getBoundingClientRect().top + window.pageYOffset;
                window.scrollTo({
                    top: elementPosition - headerOffset,
                    behavior: 'smooth'
                });
            }
        });
    });

    // =============================================
    // HOMEPAGE: HEADER SCROLL EFFECT
    // =============================================
    const homeHeader = document.getElementById('homeHeader');
    if (homeHeader) {
        window.addEventListener('scroll', function() {
            const scrollY = window.pageYOffset;
            if (scrollY > 40) {
                homeHeader.classList.add('scrolled');
            } else {
                homeHeader.classList.remove('scrolled');
            }
        }, { passive: true });
    }

    // =============================================
    // HOMEPAGE: BACK TO TOP BUTTON
    // =============================================
    const backToTop = document.getElementById('backToTop');
    if (backToTop) {
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 400) {
                backToTop.classList.add('visible');
            } else {
                backToTop.classList.remove('visible');
            }
        }, { passive: true });
        backToTop.addEventListener('click', function() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }
});

// =============================================
// SPIN WHEEL FUNCTION (existing)
// =============================================
function initSpinWheel() {
    const canvas = document.getElementById('spin-canvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const size = canvas.width;
    const center = size / 2;
    const radius = center - 10;
    const rewards = spinRewards;
    const sliceAngle = (2 * Math.PI) / rewards.length;
    let currentAngle = 0;
    let spinning = false;

    function drawWheel() {
        ctx.clearRect(0, 0, size, size);
        rewards.forEach((reward, i) => {
            const startAngle = currentAngle + i * sliceAngle;
            const endAngle = startAngle + sliceAngle;
            ctx.beginPath();
            ctx.moveTo(center, center);
            ctx.arc(center, center, radius, startAngle, endAngle);
            ctx.closePath();
            ctx.fillStyle = reward.color;
            ctx.fill();
            ctx.strokeStyle = '#fff';
            ctx.lineWidth = 2;
            ctx.stroke();
            ctx.save();
            ctx.translate(center, center);
            ctx.rotate(startAngle + sliceAngle / 2);
            ctx.fillStyle = '#fff';
            ctx.font = 'bold 12px Inter, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(reward.label, radius * 0.65, 4);
            ctx.restore();
        });
    }

    drawWheel();

    window.spinWheel = function(resultIndex) {
        if (spinning) return;
        spinning = true;
        const targetAngle = (2 * Math.PI) - (resultIndex * sliceAngle + sliceAngle / 2);
        const totalRotation = 5 * 2 * Math.PI + targetAngle - currentAngle;
        const duration = 4000;
        const startTime = performance.now();
        const startAngle = currentAngle;

        function animate(now) {
            const elapsed = now - startTime;
            const progress = Math.min(elapsed / duration, 1);
            const easeOut = 1 - Math.pow(1 - progress, 4);
            currentAngle = startAngle + totalRotation * easeOut;
            drawWheel();
            if (progress < 1) {
                requestAnimationFrame(animate);
            } else {
                spinning = false;
                currentAngle = currentAngle % (2 * Math.PI);
                if (typeof onSpinComplete === 'function') onSpinComplete();
            }
        }
        requestAnimationFrame(animate);
    };
}

function formatCurrency(amount) {
    return '\u20A6' + parseFloat(amount).toLocaleString('en-NG', { minimumFractionDigits: 2 });
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        const toast = document.createElement('div');
        toast.className = 'toast';
        toast.textContent = 'Copied!';
        toast.style.cssText = 'position:fixed;bottom:20px;right:20px;background:#1E293B;color:#fff;padding:12px 24px;border-radius:8px;z-index:9999;font-size:14px;';
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 2000);
    });
}
