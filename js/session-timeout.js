/* =============================================================
   SESSION TIMEOUT WARNING SYSTEM
   ============================================================= */

class SessionManager {
    constructor(options = {}) {
        // Configuration
        this.checkInterval = options.checkInterval || 30000; // Check every 30 seconds
        this.warningThreshold = options.warningThreshold || 300; // 5 minutes
        this.sessionLifetime = options.sessionLifetime || 1200; // 20 minutes
        this.checkUrl = options.checkUrl || '../api/session/check_session.php';
        this.extendUrl = options.extendUrl || '../api/session/extend_session.php';
        this.logoutUrl = options.logoutUrl || '../logout.php';
        this.loginUrl = options.loginUrl || '../index.php';
        
        // State
        this.warningShown = false;
        this.countdownInterval = null;
        this.checkIntervalId = null;
        
        // Initialize
        this.init();
    }
    
    init() {
        // Create modal HTML
        this.createModal();
        
        // Start checking session
        this.startSessionCheck();
        
        // Check immediately
        this.checkSession();
        
        // Reset timer on user activity
        this.setupActivityListeners();
        
        console.log('🔐 Session Manager initialized');
    }
    
    createModal() {
        // Remove existing modal if any
        const existingModal = document.getElementById('sessionTimeoutModal');
        if (existingModal) {
            existingModal.remove();
        }
        
        const modalHTML = `
        <div class="modal fade" id="sessionTimeoutModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content session-timeout-modal">
                    <div class="modal-header session-timeout-header">
                        <div class="session-timeout-icon">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <h5 class="modal-title">Session Expiring Soon</h5>
                    </div>
                    <div class="modal-body text-center">
                        <div class="session-timeout-timer">
                            <div class="timer-circle">
                                <svg viewBox="0 0 100 100">
                                    <circle class="timer-bg" cx="50" cy="50" r="45"></circle>
                                    <circle class="timer-progress" id="timerProgress" cx="50" cy="50" r="45"></circle>
                                </svg>
                                <div class="timer-text">
                                    <span id="timeRemaining">5:00</span>
                                </div>
                            </div>
                        </div>
                        <p class="session-timeout-message">
                            Your session is about to expire due to inactivity.<br>
                            Would you like to stay logged in?
                        </p>
                    </div>
                    <div class="modal-footer session-timeout-footer">
                        <button type="button" class="btn btn-outline-secondary" id="logoutNowBtn">
                            <i class="bi bi-box-arrow-right me-2"></i>Logout Now
                        </button>
                        <button type="button" class="btn btn-primary session-extend-btn" id="extendSessionBtn">
                            <i class="bi bi-arrow-clockwise me-2"></i>Stay Logged In
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <style>
        /* Session Timeout Modal Styles */
        .session-timeout-modal {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        
        .session-timeout-header {
            background: linear-gradient(135deg, #A50000 0%, #8B0000 100%);
            color: white;
            border: none;
            padding: 20px;
            flex-direction: column;
            align-items: center;
        }
        
        .session-timeout-icon {
            width: 60px;
            height: 60px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
        }
        
        .session-timeout-icon i {
            font-size: 28px;
            animation: pulse 1.5s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.1); opacity: 0.8; }
        }
        
        .session-timeout-timer {
            padding: 20px 0;
        }
        
        .timer-circle {
            position: relative;
            width: 120px;
            height: 120px;
            margin: 0 auto;
        }
        
        .timer-circle svg {
            transform: rotate(-90deg);
            width: 100%;
            height: 100%;
        }
        
        .timer-bg {
            fill: none;
            stroke: #e9ecef;
            stroke-width: 8;
        }
        
        .timer-progress {
            fill: none;
            stroke: #A50000;
            stroke-width: 8;
            stroke-linecap: round;
            stroke-dasharray: 283;
            stroke-dashoffset: 0;
            transition: stroke-dashoffset 1s linear;
        }
        
        .timer-progress.warning {
            stroke: #ffc107;
        }
        
        .timer-progress.danger {
            stroke: #dc3545;
            animation: blink 0.5s infinite;
        }
        
        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        .timer-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 28px;
            font-weight: bold;
            color: #A50000;
        }
        
        .session-timeout-message {
            color: #666;
            font-size: 14px;
            margin: 15px 0 0 0;
        }
        
        .session-timeout-footer {
            border: none;
            padding: 15px 20px 20px;
            justify-content: center;
            gap: 10px;
        }
        
        .session-extend-btn {
            background: linear-gradient(135deg, #A50000 0%, #8B0000 100%);
            border: none;
            padding: 10px 25px;
        }
        
        .session-extend-btn:hover {
            background: linear-gradient(135deg, #8B0000 0%, #6B0000 100%);
        }
        
        /* Session Expired Overlay */
        .session-expired-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }
        
        .session-expired-content {
            background: white;
            padding: 40px;
            border-radius: 15px;
            text-align: center;
            max-width: 400px;
        }
        
        .session-expired-icon {
            width: 80px;
            height: 80px;
            background: #f8d7da;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        
        .session-expired-icon i {
            font-size: 40px;
            color: #dc3545;
        }
        </style>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modalHTML);
        
        // Setup event listeners
        document.getElementById('extendSessionBtn').addEventListener('click', () => this.extendSession());
        document.getElementById('logoutNowBtn').addEventListener('click', () => this.logout());
    }
    
    startSessionCheck() {
        this.checkIntervalId = setInterval(() => this.checkSession(), this.checkInterval);
    }
    
    stopSessionCheck() {
        if (this.checkIntervalId) {
            clearInterval(this.checkIntervalId);
        }
    }
    
    async checkSession() {
        try {
            const response = await fetch(this.checkUrl, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const data = await response.json();
            
            if (data.expired) {
                this.handleSessionExpired();
                return;
            }
            
            if (data.show_warning && !this.warningShown) {
                this.showWarning(data.remaining);
            } else if (!data.show_warning && this.warningShown) {
                this.hideWarning();
            }
            
        } catch (error) {
            console.error('Session check failed:', error);
        }
    }
    
    showWarning(remainingSeconds) {
        this.warningShown = true;
        this.remainingTime = remainingSeconds;
        
        const modal = new bootstrap.Modal(document.getElementById('sessionTimeoutModal'), {
            backdrop: 'static',
            keyboard: false
        });
        modal.show();
        
        this.startCountdown(remainingSeconds);
    }
    
    hideWarning() {
        this.warningShown = false;
        
        if (this.countdownInterval) {
            clearInterval(this.countdownInterval);
        }
        
        const modalEl = document.getElementById('sessionTimeoutModal');
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) {
            modal.hide();
        }
    }
    
    startCountdown(seconds) {
        const timerText = document.getElementById('timeRemaining');
        const timerProgress = document.getElementById('timerProgress');
        const totalSeconds = seconds;
        let remaining = seconds;
        
        const circumference = 2 * Math.PI * 45; // r=45
        
        const updateTimer = () => {
            const minutes = Math.floor(remaining / 60);
            const secs = remaining % 60;
            timerText.textContent = `${minutes}:${secs.toString().padStart(2, '0')}`;
            
            // Update progress circle
            const progress = remaining / totalSeconds;
            const offset = circumference * (1 - progress);
            timerProgress.style.strokeDashoffset = offset;
            
            // Change color based on time
            timerProgress.classList.remove('warning', 'danger');
            if (remaining <= 60) {
                timerProgress.classList.add('danger');
            } else if (remaining <= 120) {
                timerProgress.classList.add('warning');
            }
            
            if (remaining <= 0) {
                clearInterval(this.countdownInterval);
                this.handleSessionExpired();
            }
            
            remaining--;
        };
        
        updateTimer();
        this.countdownInterval = setInterval(updateTimer, 1000);
    }
    
    async extendSession() {
        try {
            // Show loading state
            const btn = document.getElementById('extendSessionBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Extending...';
            btn.disabled = true;
            
            const response = await fetch(this.extendUrl, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.hideWarning();
                
                // Show success toast
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Session Extended',
                        text: 'Your session has been extended for another 20 minutes.',
                        timer: 2000,
                        showConfirmButton: false,
                        toast: true,
                        position: 'top-end'
                    });
                }
            } else {
                this.handleSessionExpired();
            }
            
            btn.innerHTML = originalText;
            btn.disabled = false;
            
        } catch (error) {
            console.error('Failed to extend session:', error);
            this.handleSessionExpired();
        }
    }
    
    handleSessionExpired() {
        this.stopSessionCheck();
        
        if (this.countdownInterval) {
            clearInterval(this.countdownInterval);
        }
        
        // Hide warning modal if shown
        const modalEl = document.getElementById('sessionTimeoutModal');
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) {
            modal.hide();
        }
        
        // Show expired overlay
        const expiredHTML = `
        <div class="session-expired-overlay" id="sessionExpiredOverlay">
            <div class="session-expired-content">
                <div class="session-expired-icon">
                    <i class="bi bi-shield-lock"></i>
                </div>
                <h4>Session Expired</h4>
                <p class="text-muted mb-4">Your session has expired due to inactivity. Please log in again to continue.</p>
                <button class="btn btn-primary" onclick="window.location.href='${this.loginUrl}'">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Login Again
                </button>
            </div>
        </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', expiredHTML);
    }
    
    logout() {
        window.location.href = this.logoutUrl;
    }
    
    setupActivityListeners() {
        // These activities will naturally extend session via page requests
        // But we can also track for UX purposes
        const events = ['mousedown', 'keydown', 'scroll', 'touchstart'];
        
        let lastActivity = Date.now();
        
        events.forEach(event => {
            document.addEventListener(event, () => {
                const now = Date.now();
                // Only log activity if 1 minute has passed since last activity
                if (now - lastActivity > 60000) {
                    lastActivity = now;
                    console.log('🔐 User activity detected');
                }
            }, { passive: true });
        });
    }
}

// Auto-initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Determine the correct paths based on current location
    const pathDepth = (window.location.pathname.match(/\//g) || []).length;
    let basePath = '';
    
    if (window.location.pathname.includes('/admin/') || 
        window.location.pathname.includes('/student/') || 
        window.location.pathname.includes('/teacher/')) {
        basePath = '../';
    }
    
    window.sessionManager = new SessionManager({
        checkUrl: basePath + 'api/session/check_session.php',
        extendUrl: basePath + 'api/session/extend_session.php',
        logoutUrl: basePath + 'logout.php',
        loginUrl: basePath + 'index.php'
    });
});