<!-- Security Blackout Overlay (Anti-Screenshot Deterrent: Ctrl+Shift+S & PrintScreen) -->
<div id="screenCaptureShield" class="screen-capture-shield hidden d-none" aria-hidden="true" role="alertdialog" aria-modal="true" style="display: none;">
    <div class="screen-shield-backdrop"></div>
    <div class="screen-shield-container">
        <div class="screen-shield-card">
            <!-- Warning Icon -->
            <div class="screen-shield-icon-wrapper">
                <span class="screen-shield-icon" aria-hidden="true">⚠️</span>
                <div class="screen-shield-pulse-ring"></div>
            </div>

            <!-- Clear Arabic Headline -->
            <h2 class="screen-shield-title">تحذير أمني! تم رصد محاولة تصوير للشاشة</h2>

            <!-- Informational Message -->
            <p class="screen-shield-message">
                يُمنع منعاً باتاً تصوير أو تسجيل الشاشة أو استخدام أدوات التقاط المحتوى حمايةً لحقوق الملكية الفكرية للمحاضر والمنصة التعليمية.
            </p>

            <div class="screen-shield-alert-notice">
                <i class="fas fa-shield-alt me-2"></i>
                <span>تم رصد هذه المحاولة وإيقاف العرض فوراً.</span>
            </div>

            @if(auth()->check())
            <div class="screen-shield-meta">
                <div class="screen-shield-meta-pill">
                    <i class="fas fa-user-shield"></i>
                    <span>{{ auth()->user()->name }}</span>
                </div>
                <div class="screen-shield-meta-pill">
                    <i class="fas fa-id-card"></i>
                    <span>ID: #{{ auth()->id() }}</span>
                </div>
                <div class="screen-shield-meta-pill">
                    <i class="fas fa-clock"></i>
                    <span id="screenShieldTime"></span>
                </div>
            </div>
            @endif

            <!-- Dismiss / Resume Action Button -->
            <div class="screen-shield-actions">
                <button type="button" id="screenShieldResumeBtn" class="screen-shield-btn">
                    <i class="fas fa-arrow-rotate-right me-2"></i>
                    العودة للمحتوى
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* ==========================================================================
   Screen Capture Deterrent Blackout Overlay (Centered Perfectly)
   ========================================================================== */
.screen-capture-shield {
    position: fixed !important;
    inset: 0 !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
    width: 100vw !important;
    height: 100vh !important;
    background-color: #000000 !important;
    background: #000000 !important;
    z-index: 2147483647 !important;
    margin: 0 !important;
    padding: 24px !important;
    box-sizing: border-box !important;
    direction: rtl !important;
    font-family: 'Cairo', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif !important;
    user-select: none !important;
    -webkit-user-select: none !important;
    overflow-y: auto !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
}

.screen-capture-shield.hidden,
.screen-capture-shield.d-none {
    display: none !important;
}

.screen-shield-backdrop {
    position: fixed !important;
    inset: 0 !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
    width: 100% !important;
    height: 100% !important;
    background-color: #000000 !important;
    background: #000000 !important;
    z-index: 1 !important;
    pointer-events: none !important;
}

.screen-shield-container {
    position: relative !important;
    z-index: 2 !important;
    width: 100% !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    margin: auto !important;
}

.screen-shield-card {
    position: relative !important;
    background: #090d16 !important;
    border: 1px solid rgba(239, 68, 68, 0.45) !important;
    border-radius: 24px !important;
    padding: 44px 32px 36px 32px !important;
    max-width: 560px !important;
    width: 100% !important;
    margin: auto !important;
    text-align: center !important;
    box-shadow: 0 0 60px rgba(239, 68, 68, 0.22), 0 25px 50px -12px rgba(0, 0, 0, 0.95) !important;
    animation: screenShieldEntry 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
}

@keyframes screenShieldEntry {
    0% {
        opacity: 0;
        transform: scale(0.92) translateY(10px);
    }
    100% {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

.screen-shield-icon-wrapper {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 90px;
    height: 90px;
    margin: 0 auto 20px auto;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(239, 68, 68, 0.25) 0%, rgba(9, 13, 22, 0) 70%);
}

.screen-shield-icon {
    font-size: 3.5rem;
    line-height: 1;
    display: inline-block;
    filter: drop-shadow(0 0 16px rgba(245, 158, 11, 0.65));
    animation: screenShieldPulse 2s infinite ease-in-out;
}

.screen-shield-pulse-ring {
    position: absolute;
    inset: -5px;
    border: 2px solid rgba(239, 68, 68, 0.4);
    border-radius: 50%;
    animation: screenShieldRingPulse 2s infinite cubic-bezier(0.4, 0, 0.6, 1);
}

@keyframes screenShieldPulse {
    0%, 100% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.08);
    }
}

@keyframes screenShieldRingPulse {
    0% {
        transform: scale(0.85);
        opacity: 0.8;
    }
    50% {
        transform: scale(1.2);
        opacity: 0.2;
    }
    100% {
        transform: scale(1.35);
        opacity: 0;
    }
}

.screen-shield-title {
    font-size: 1.6rem;
    font-weight: 800;
    color: #f87171;
    margin: 0 0 16px 0;
    line-height: 1.4;
    letter-spacing: -0.02em;
}

.screen-shield-message {
    font-size: 1rem;
    color: #e2e8f0;
    line-height: 1.8;
    margin: 0 0 20px 0;
    font-weight: 400;
}

.screen-shield-alert-notice {
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(239, 68, 68, 0.12);
    border: 1px solid rgba(239, 68, 68, 0.35);
    border-radius: 12px;
    padding: 12px 18px;
    color: #fca5a5;
    font-size: 0.92rem;
    font-weight: 600;
    line-height: 1.5;
    margin-bottom: 24px;
}

.screen-shield-meta {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 30px;
    direction: ltr;
}

.screen-shield-meta-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: #94a3b8;
    padding: 6px 14px;
    border-radius: 9999px;
    font-size: 0.85rem;
    font-weight: 500;
}

.screen-shield-meta-pill i {
    color: #64748b;
    font-size: 0.85rem;
}

.screen-shield-actions {
    display: flex;
    justify-content: center;
}

.screen-shield-btn {
    background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
    color: #ffffff !important;
    border: 1px solid rgba(255, 255, 255, 0.15);
    outline: none;
    font-size: 1.05rem;
    font-weight: 700;
    padding: 13px 40px;
    border-radius: 14px;
    cursor: pointer;
    box-shadow: 0 4px 18px rgba(99, 102, 241, 0.45);
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.screen-shield-btn:hover {
    background: linear-gradient(135deg, #4338ca 0%, #4f46e5 100%);
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(99, 102, 241, 0.65);
    color: #ffffff !important;
}

.screen-shield-btn:active {
    transform: translateY(0);
}

@media (max-width: 576px) {
    .screen-shield-card {
        padding: 32px 20px 28px 20px;
        border-radius: 18px;
    }
    .screen-shield-title {
        font-size: 1.35rem;
    }
    .screen-shield-message {
        font-size: 0.92rem;
    }
    .screen-shield-icon-wrapper {
        width: 80px;
        height: 80px;
        margin-bottom: 18px;
    }
    .screen-shield-icon {
        font-size: 3rem;
    }
    .screen-shield-btn {
        width: 100%;
        padding: 12px 24px;
    }
}
</style>

<script>
/**
 * ScreenCaptureGuard - Precision Hotkey Detection
 * Activates ONLY upon user pressing:
 * 1) Ctrl + Shift + S (or Cmd + Shift + S) - handles both direct events and Edge Web Capture focus-steal
 * 2) PrintScreen (PrtScn) / Alt + PrintScreen
 *
 * Switching tabs, visiting another page, or clicking outside DOES NOT trigger any alert.
 */
(function() {
    class ScreenCaptureGuard {
        constructor(config = {}) {
            this.overlayId = config.overlayId || 'screenCaptureShield';
            this.resumeBtnId = config.resumeBtnId || 'screenShieldResumeBtn';
            this.timeId = config.timeId || 'screenShieldTime';
            this.overlay = null;
            this.resumeBtn = null;
            this.timeElem = null;
            this.lastCtrlShiftTime = 0;
            this.isTriggered = false;

            this.init();
        }

        init() {
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', () => this.bind());
            } else {
                this.bind();
            }
        }

        bind() {
            this.overlay = document.getElementById(this.overlayId);
            this.resumeBtn = document.getElementById(this.resumeBtnId);
            this.timeElem = document.getElementById(this.timeId);

            if (!this.overlay) {
                return;
            }

            if (this.resumeBtn) {
                this.resumeBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    this.dismissBlackout();
                });
            }

            this.registerKeyListeners();
        }

        registerKeyListeners() {
            const captureOptions = { capture: true, passive: false };

            // Listen to keydown and keyup on capturing phase
            window.addEventListener('keydown', (e) => this.handleKeyDown(e), captureOptions);
            document.addEventListener('keydown', (e) => this.handleKeyDown(e), captureOptions);

            window.addEventListener('keyup', (e) => this.handleKeyUp(e), captureOptions);
            document.addEventListener('keyup', (e) => this.handleKeyUp(e), captureOptions);

            // Handle Edge Web Capture blur: ONLY triggers if Ctrl+Shift was pressed immediately before!
            window.addEventListener('blur', () => this.handleWindowBlur());

            // Focused check ONLY when Ctrl+Shift has been pressed recently
            setInterval(() => {
                if (this.lastCtrlShiftTime > 0 && (Date.now() - this.lastCtrlShiftTime < 1800)) {
                    if (!document.hasFocus() && !this.isTriggered) {
                        this.lastCtrlShiftTime = 0;
                        this.activateBlackout();
                    }
                }
            }, 80);
        }

        isPrintScreen(e) {
            const key = (e.key || '').toLowerCase();
            const code = e.code || '';
            const keyCode = e.keyCode || e.which;

            return key === 'printscreen' || code === 'PrintScreen' || keyCode === 44;
        }

        isCtrlShiftS(e) {
            const hasCtrlOrMeta = e.ctrlKey || e.metaKey;
            const hasShift = e.shiftKey;

            if (!hasCtrlOrMeta || !hasShift) {
                return false;
            }

            const key = (e.key || '').toLowerCase();
            const code = e.code || '';
            const keyCode = e.keyCode || e.which;

            // 's' in English or 'س' in Arabic keyboard, or KeyS / keyCode 83
            return key === 's' || key === 'س' || code === 'KeyS' || keyCode === 83;
        }

        handleKeyDown(e) {
            // Track when Ctrl+Shift are pressed
            if ((e.ctrlKey || e.metaKey) && (e.shiftKey || e.key === 'Shift')) {
                // If user pressed Tab (cycling tabs) or R (refresh), ignore
                if (e.key === 'Tab' || e.code === 'Tab' || e.key === 'r' || e.code === 'KeyR') {
                    this.lastCtrlShiftTime = 0;
                } else {
                    this.lastCtrlShiftTime = Date.now();
                }
            }

            // 1. Direct detection (Chrome, Firefox, or Edge when S is passed)
            if (this.isCtrlShiftS(e) || this.isPrintScreen(e)) {
                try {
                    e.preventDefault();
                    e.stopPropagation();
                } catch (err) {}

                this.lastCtrlShiftTime = 0;
                this.flushClipboard();
                this.activateBlackout();
                return false;
            }
        }

        handleKeyUp(e) {
            // Flush clipboard upon PrintScreen release
            if (this.isPrintScreen(e)) {
                this.flushClipboard();
                this.activateBlackout();
            }
        }

        handleWindowBlur() {
            // ONLY trigger if Ctrl+Shift was pressed within the last 1800ms
            // (When Edge intercepts Ctrl+Shift+S, it opens Web Capture and steals focus)
            // If the user simply clicks another tab or page with the mouse, lastCtrlShiftTime is 0, so nothing happens!
            if (this.lastCtrlShiftTime > 0 && (Date.now() - this.lastCtrlShiftTime < 1800)) {
                this.lastCtrlShiftTime = 0;
                this.activateBlackout();
            }
        }

        activateBlackout() {
            this.isTriggered = true;

            // 1. Pause all active video and audio elements
            this.pauseAllMedia();

            // 2. Exit full-screen mode so overlay displays properly
            this.exitFullscreen();

            // 3. Flush system clipboard
            this.flushClipboard();

            // 4. Update timestamp
            this.refreshTimestamp();

            // 5. Show Pitch-black full-screen overlay
            if (this.overlay) {
                this.overlay.classList.remove('hidden', 'd-none');
                this.overlay.style.display = 'flex';
                this.overlay.setAttribute('aria-hidden', 'false');
            }
        }

        dismissBlackout() {
            this.isTriggered = false;
            this.lastCtrlShiftTime = 0;

            if (this.overlay) {
                this.overlay.classList.add('hidden', 'd-none');
                this.overlay.style.display = 'none';
                this.overlay.setAttribute('aria-hidden', 'true');
            }
        }

        pauseAllMedia() {
            try {
                const mediaNodes = document.querySelectorAll('video, audio');
                mediaNodes.forEach(media => {
                    if (media && typeof media.pause === 'function' && !media.paused) {
                        media.pause();
                    }
                });
            } catch (err) {
                console.error('[ScreenCaptureGuard] Error pausing media:', err);
            }
        }

        exitFullscreen() {
            try {
                const fsElem = document.fullscreenElement ||
                    document.webkitFullscreenElement ||
                    document.mozFullScreenElement ||
                    document.msFullscreenElement;

                if (fsElem) {
                    if (document.exitFullscreen) {
                        document.exitFullscreen().catch(() => {});
                    } else if (document.webkitExitFullscreen) {
                        document.webkitExitFullscreen();
                    } else if (document.mozCancelFullScreen) {
                        document.mozCancelFullScreen();
                    } else if (document.msExitFullscreen) {
                        document.msExitFullscreen();
                    }
                }
            } catch (err) {}
        }

        flushClipboard() {
            try {
                if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                    navigator.clipboard.writeText('').catch(() => {});
                }
            } catch (err) {}
        }

        refreshTimestamp() {
            if (this.timeElem) {
                try {
                    const now = new Date();
                    this.timeElem.textContent = now.toLocaleTimeString('ar-EG', {
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit'
                    });
                } catch (e) {
                    this.timeElem.textContent = new Date().toLocaleTimeString();
                }
            }
        }
    }

    // Expose instance globally
    window.screenCaptureGuard = new ScreenCaptureGuard();
})();
</script>
