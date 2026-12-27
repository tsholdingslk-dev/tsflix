<!-- PWA Multi-Platform Install System (Android & iOS) -->
<div id="pwa-install-banner" class="pwa-banner" style="display: none;">
    <div class="pwa-banner-content">
        <div class="pwa-logo"><i class="fas fa-film"></i></div>
        <div class="pwa-text">
            <h6>Install TSFlix App</h6>
            <p id="pwa-desc">Get the ultimate Sri Lanka Tamil OTT experience</p>
        </div>
        <div class="pwa-btn-group" id="android-actions">
            <button class="btn btn-sm btn-primary" onclick="triggerAndroidInstall()">Install</button>
            <button class="btn btn-sm btn-outline" onclick="dismissPWA()">Later</button>
        </div>
    </div>
</div>

<!-- iOS Instruction Modal -->
<div id="ios-install-modal" class="ios-modal" style="display: none;">
    <div class="ios-content">
        <div class="ios-header">
            <h3>Add to Home Screen</h3>
            <button class="close-ios" onclick="closeIOSModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="ios-body">
            <p>Install the <strong>TSFlix App</strong> to your iPhone for a faster, smoother experience.</p>
            <div class="ios-step">
                <span class="step-num">1</span>
                <span>Tap the <strong>'Share'</strong> icon <img src="https://raw.githubusercontent.com/tsflix/assets/main/ios-share.png" height="20" style="vertical-align: middle;"> below.</span>
            </div>
            <div class="ios-step">
                <span class="step-num">2</span>
                <span>Scroll down and tap <strong>'Add to Home Screen'</strong> <i class="fas fa-plus-square"></i>.</span>
            </div>
        </div>
    </div>
</div>

<style>
.pwa-banner {
    position: fixed; bottom: 20px; left: 20px; right: 20px; background: #1a1a1f; 
    border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; z-index: 10000;
    box-shadow: 0 10px 40px rgba(0,0,0,0.8); backdrop-filter: blur(10px);
}
.pwa-banner-content { display: flex; align-items: center; padding: 12px 20px; gap: 15px; }
.pwa-logo { width: 45px; height: 45px; background: var(--red, #e50914); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; color: white; }
.pwa-text h6 { margin: 0; color: white; font-weight: 700; font-size: 1.1rem; }
.pwa-text p { margin: 0; color: #aaa; font-size: 0.9rem; }
.pwa-btn-group { margin-left: auto; display: flex; gap: 8px; }
.btn-outline { color: #aaa; border: 1px solid #444; border-radius: 5px; padding: 6px 15px; background: transparent; cursor: pointer; }

/* iOS Modal Styling */
.ios-modal { position: fixed; inset: 0; background: rgba(0,0,0,0.8); z-index: 10001; display: flex; align-items: flex-end; padding: 15px; }
.ios-content { width: 100%; background: #1a1a1f; border-radius: 20px 20px 0 0; padding: 30px; border: 1px solid rgba(255,255,255,0.1); animation: slideUpModal 0.4s cubic-bezier(0.165, 0.84, 0.44, 1); }
.ios-header { display: flex; justify-content: space-between; margin-bottom: 20px; color: white; }
.close-ios { background: none; border: none; color: #888; font-size: 1.2rem; cursor: pointer; }
.ios-step { display: flex; gap: 15px; align-items: flex-start; margin-bottom: 20px; color: #ddd; font-size: 1rem; }
.step-num { width: 28px; height: 28px; background: var(--red, #e50914); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 800; font-size: 14px; flex-shrink: 0; }

@keyframes slideUpModal { from { transform: translateY(100%); } to { transform: translateY(0); } }
</style>

<script>
let deferredInstallPrompt;
const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredInstallPrompt = e;
    // Don't show if already installed or dismissed this session
    if (!isStandalone && !sessionStorage.getItem('pwaDismissed')) {
        document.getElementById('pwa-install-banner').style.display = 'block';
    }
});

// Detect iOS and show modal if needed
window.addEventListener('DOMContentLoaded', () => {
    if (isIOS && !isStandalone && !sessionStorage.getItem('pwaDismissed')) {
        setTimeout(() => {
            document.getElementById('ios-install-modal').style.display = 'flex';
        }, 3000); // Wait 3s before prompting iOS
    }
});

function triggerAndroidInstall() {
    if (deferredInstallPrompt) {
        deferredInstallPrompt.prompt();
        deferredInstallPrompt.userChoice.then((choice) => {
            if (choice.outcome === 'accepted') {
                console.log('TSFlix Installed');
            }
            dismissPWA();
        });
    }
}

function dismissPWA() {
    document.getElementById('pwa-install-banner').style.display = 'none';
    sessionStorage.setItem('pwaDismissed', 'true');
}

function closeIOSModal() {
    document.getElementById('ios-install-modal').style.display = 'none';
    sessionStorage.setItem('pwaDismissed', 'true');
}
</script>
