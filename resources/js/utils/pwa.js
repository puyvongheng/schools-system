// resources/js/utils/pwa.js

// ============================
// PWA Install Prompt Handling
// ============================

let deferredPrompt

export const setupPWA = () => {
    // Capture beforeinstallprompt event
    window.addEventListener('beforeinstallprompt', e => {
        e.preventDefault()
        deferredPrompt = e
    })

    // Function to trigger install manually
    window.installPWA = async () => {
        if (!deferredPrompt) return
        deferredPrompt.prompt()
        await deferredPrompt.userChoice
        deferredPrompt = null
    }

    // ============================
    // Service Worker Registration
    // ============================
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js')
                .then(reg => console.log('Service Worker registered:', reg))
                .catch(err => console.error('SW registration failed:', err))
        })
    }
}
