/* ============================================================
   PROJETO NÓS DOIS — Global JS
   ============================================================ */

'use strict';

// ===== MODAL MANAGER =====
const Modal = {
    open(id) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.add('open');
            document.body.style.overflow = 'hidden';
            el.addEventListener('click', e => {
                if (e.target === el) Modal.close(id);
            }, { once: false });
        }
    },
    close(id) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.remove('open');
            document.body.style.overflow = '';
        }
    }
};

// Fechar modal com ESC
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay.open').forEach(m => {
            m.classList.remove('open');
            document.body.style.overflow = '';
        });
    }
});

// ===== FLASH MESSAGES AUTOCLOSE =====
function initFlashMessages() {
    document.querySelectorAll('.flash').forEach(el => {
        el.style.cursor = 'pointer';
        el.title = 'Clique para fechar';
        el.addEventListener('click', () => dismissFlash(el));
        setTimeout(() => dismissFlash(el), 6000);
    });
}

function dismissFlash(el) {
    el.style.transition = 'opacity 0.4s, transform 0.4s';
    el.style.opacity = '0';
    el.style.transform = 'translateY(-4px)';
    setTimeout(() => el.remove(), 400);
}

// ===== CONFIRM DELETE =====
function confirmAction(message = 'Tem certeza?') {
    return window.confirm(message);
}

// ===== FORMAT DATE COUNTDOWN =====
function countdown(targetDateStr, elementId) {
    const el = document.getElementById(elementId);
    if (!el) return;

    const target = new Date(targetDateStr).getTime();

    function update() {
        const now = Date.now();
        const diff = target - now;

        if (diff <= 0) {
            el.textContent = '🎉 Chegou a hora!';
            return;
        }

        const days    = Math.floor(diff / 86400000);
        const hours   = Math.floor((diff % 86400000) / 3600000);
        const minutes = Math.floor((diff % 3600000) / 60000);
        const seconds = Math.floor((diff % 60000) / 1000);

        el.textContent = `${days}d ${hours}h ${minutes}m ${seconds}s`;
    }

    update();
    setInterval(update, 1000);
}

// ===== SMOOTH SCROLL =====
document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
        const target = document.querySelector(a.getAttribute('href'));
        if (target) {
            e.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
});

// ===== LAZY LOAD IMAGES =====
function initLazyLoad() {
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                        img.removeAttribute('data-src');
                    }
                    observer.unobserve(img);
                }
            });
        }, { rootMargin: '100px' });

        document.querySelectorAll('img[data-src]').forEach(img => observer.observe(img));
    }
}

// ===== COPY TO CLIPBOARD =====
function copyToClipboard(text, btn) {
    navigator.clipboard.writeText(text).then(() => {
        const orig = btn.textContent;
        btn.textContent = '✓ Copiado!';
        btn.disabled = true;
        setTimeout(() => {
            btn.textContent = orig;
            btn.disabled = false;
        }, 2000);
    });
}

// ===== CHARACTER COUNTER =====
function initCharCounters() {
    document.querySelectorAll('[data-maxlength]').forEach(el => {
        const max = parseInt(el.dataset.maxlength);
        const counter = document.createElement('small');
        counter.style.cssText = 'display:block;text-align:right;color:var(--color-text-muted);margin-top:3px;font-size:.72rem;';
        el.parentNode.appendChild(counter);

        const update = () => {
            const left = max - el.value.length;
            counter.textContent = `${el.value.length} / ${max}`;
            counter.style.color = left < 20 ? '#e74c3c' : 'var(--color-text-muted)';
        };

        el.addEventListener('input', update);
        update();
    });
}

// ===== PREVENT DOUBLE SUBMIT =====
function initFormProtection() {
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function () {
            const btn = form.querySelector('[type="submit"]');
            if (btn) {
                setTimeout(() => {
                    btn.disabled = true;
                    btn.dataset.origText = btn.textContent;
                    btn.innerHTML = '<span class="spinner" style="width:14px;height:14px;border-width:2px;vertical-align:middle;margin-right:6px;"></span>Aguarde...';
                }, 0);
            }
        });
    });
}

// ===== FEATHER ICONS REPLACE =====
function initIcons() {
    if (typeof feather !== 'undefined') {
        feather.replace({ 'stroke-width': 1.8 });
    }
}

// ===== ACTIVE NAV HIGHLIGHT =====
function initActiveNav() {
    const currentPath = window.location.pathname;
    document.querySelectorAll('.nav-link').forEach(link => {
        const href = link.getAttribute('href');
        if (href && currentPath.endsWith(href.split('/').pop())) {
            link.classList.add('active');
        }
    });
}

// ===== TOAST NOTIFICATION =====
function showToast(message, type = 'success', duration = 3500) {
    const existing = document.getElementById('global-toast');
    if (existing) existing.remove();

    const toast = document.createElement('div');
    toast.id = 'global-toast';
    const icons = { success: '✓', error: '✕', info: 'ℹ' };
    const colors = {
        success: 'background:#e8f5e9;color:#2e7d32;border:1px solid #c8e6c9;',
        error:   'background:#fdecea;color:#c62828;border:1px solid #ffcdd2;',
        info:    'background:#e3f2fd;color:#1565c0;border:1px solid #bbdefb;',
    };
    toast.style.cssText = `position:fixed;bottom:24px;right:24px;z-index:999;
        padding:12px 18px;border-radius:10px;font-size:.88rem;font-weight:600;
        display:flex;align-items:center;gap:10px;
        box-shadow:0 8px 24px rgba(0,0,0,.12);
        animation:slideInRight .3s ease;
        ${colors[type] || colors.info}`;
    toast.innerHTML = `<span>${icons[type] || 'ℹ'}</span><span>${message}</span>`;

    const style = document.createElement('style');
    style.textContent = '@keyframes slideInRight{from{transform:translateX(20px);opacity:0;}to{transform:translateX(0);opacity:1;}}';
    document.head.appendChild(style);

    document.body.appendChild(toast);
    setTimeout(() => {
        toast.style.transition = 'opacity .3s, transform .3s';
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(10px)';
        setTimeout(() => toast.remove(), 300);
    }, duration);
}

// ===== IMAGE PREVIEW ON FILE SELECT =====
function initImagePreview() {
    document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
        input.addEventListener('change', function () {
            const previewId = this.dataset.preview;
            const preview = document.getElementById(previewId);
            if (!preview || !this.files[0]) return;

            const reader = new FileReader();
            reader.onload = e => {
                preview.src = e.target.result;
                preview.style.display = 'block';
            };
            reader.readAsDataURL(this.files[0]);
        });
    });
}

// ===== DAYS COUNTER =====
function initDaysCounter() {
    const el = document.getElementById('days-counter');
    if (!el || !el.dataset.since) return;

    const since = new Date(el.dataset.since);
    const now = new Date();
    const days = Math.floor((now - since) / 86400000);
    el.textContent = days.toLocaleString('pt-BR');
}

// ===== INIT ALL =====
document.addEventListener('DOMContentLoaded', () => {
    initIcons();
    initFlashMessages();
    initLazyLoad();
    initCharCounters();
    initFormProtection();
    initActiveNav();
    initImagePreview();
    initDaysCounter();
});
