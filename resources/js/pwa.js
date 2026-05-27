import { h } from 'vue';
import Antd, { notification } from 'ant-design-vue';
import { registerSW } from 'virtual:pwa-register';

// Register Service Worker for VitePWA
const updateSW = registerSW({
    onNeedRefresh() {
        notification.info({
            message: 'App Update',
            description: 'New content is available. Please click here to update.',
            placement: 'bottomRight',
            btn: () => h(Antd.Button, { type: 'primary', size: 'small', onClick: () => updateSW(true) }, 'Update Now'),
            duration: null,
        });
    },
});

// Handle 'Add to Home Screen' Prompt
let deferredPrompt;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;

    // Ask user to install to Home Screen
    if (!localStorage.getItem('pwa_install_dismissed')) {
        notification.success({
            key: 'pwa-install',
            message: 'Install NMU App',
            description: 'Add to your Home Screen for a 100% full-screen app experience!',
            placement: 'top',
            duration: 0,
            onClose: () => {
                localStorage.setItem('pwa_install_dismissed', 'true');
            },
            btn: () => h('div', { style: 'display: flex; gap: 8px;' }, [
                h(Antd.Button, {
                    type: 'primary',
                    size: 'small',
                    onClick: () => {
                        notification.close('pwa-install');
                        deferredPrompt.prompt();
                        deferredPrompt.userChoice.then((choiceResult) => {
                            if (choiceResult.outcome === 'accepted') {
                                console.log('User accepted the A2HS prompt');
                            }
                            deferredPrompt = null;
                        });
                    }
                }, 'Install Now'),
                h(Antd.Button, {
                    size: 'small',
                    onClick: () => {
                        notification.close('pwa-install');
                        localStorage.setItem('pwa_install_dismissed', 'true');
                    }
                }, 'Maybe Later')
            ])
        });
    }
});
