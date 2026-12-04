@auth('admin')
<div id="admin-push-config"
     data-enabled="{{ config('services.onesignal.app_id') && config('services.onesignal.rest_api_key') ? '1' : '0' }}"
     data-app-id="{{ config('services.onesignal.app_id') }}"
     data-config-url="{{ route('admin.push.config') }}"
     data-subscribe-url="{{ route('admin.push.subscribe') }}"
     data-unsubscribe-url="{{ route('admin.push.unsubscribe') }}"
     data-csrf="{{ csrf_token() }}"
     hidden></div>

<script>
(() => {
    const cfg = document.getElementById('admin-push-config');
    if (!cfg) return;

    const enabled = cfg.dataset.enabled === '1';
    const appId = cfg.dataset.appId;
    const csrf = cfg.dataset.csrf;

    const postJson = async (url, payload) => {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload),
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json().catch(() => ({}));
    };

    window.DlhPush = window.DlhPush || {
        enabled,
        appId,
        configUrl: cfg.dataset.configUrl,
        subscribeUrl: cfg.dataset.subscribeUrl,
        unsubscribeUrl: cfg.dataset.unsubscribeUrl,
        _ready: null,
        async init() {
            if (this._ready) return this._ready;
            this._ready = (async () => {
                if (!enabled || !appId) return { enabled: false, reason: 'not-configured' };
                if (!window.isSecureContext) return { enabled: false, reason: 'insecure' };
                if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                    return { enabled: false, reason: 'unsupported' };
                }

                window.OneSignalDeferred = window.OneSignalDeferred || [];
                await new Promise((resolve, reject) => {
                    const existing = document.querySelector('script[data-onesignal-sdk="1"]');
                    if (existing) return resolve();
                    const s = document.createElement('script');
                    s.src = 'https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js';
                    s.defer = true;
                    s.async = true;
                    s.dataset.onesignalSdk = '1';
                    s.onload = resolve;
                    s.onerror = () => reject(new Error('Gagal memuat OneSignal SDK'));
                    document.head.appendChild(s);
                });

                await new Promise((resolve) => {
                    window.OneSignalDeferred.push(async function (OneSignal) {
                        try {
                            if (!OneSignal.__dlhInitialized) {
                                await OneSignal.init({
                                    appId,
                                    allowLocalhostAsSecureOrigin: true,
                                    serviceWorkerPath: '/OneSignalSDKWorker.js',
                                    serviceWorkerParam: { scope: '/' },
                                });
                                OneSignal.__dlhInitialized = true;
                            }

                            const sync = async () => {
                                try {
                                    const id = OneSignal.User?.PushSubscription?.id;
                                    const optedIn = OneSignal.User?.PushSubscription?.optedIn;
                                    if (optedIn && id) {
                                        await postJson(cfg.dataset.subscribeUrl, { subscription_id: id });
                                    }
                                } catch (_) {}
                            };

                            OneSignal.User.PushSubscription.addEventListener('change', sync);
                            await sync();
                        } finally {
                            resolve();
                        }
                    });
                });

                return { enabled: true };
            })();
            return this._ready;
        },
        async status() {
            const init = await this.init();
            if (!init.enabled) return init;
            return await new Promise((resolve) => {
                window.OneSignalDeferred.push(async function (OneSignal) {
                    const permission = OneSignal.Notifications.permission;
                    const optedIn = !!OneSignal.User?.PushSubscription?.optedIn;
                    const id = OneSignal.User?.PushSubscription?.id || null;
                    resolve({ enabled: true, permission, optedIn, id });
                });
            });
        },
        async subscribe() {
            const init = await this.init();
            if (!init.enabled) return init;
            return await new Promise((resolve, reject) => {
                window.OneSignalDeferred.push(async function (OneSignal) {
                    try {
                        await OneSignal.Notifications.requestPermission();
                        await OneSignal.User.PushSubscription.optIn();
                        const id = OneSignal.User?.PushSubscription?.id;
                        if (id) await postJson(cfg.dataset.subscribeUrl, { subscription_id: id });
                        resolve(await window.DlhPush.status());
                    } catch (e) { reject(e); }
                });
            });
        },
        async unsubscribe() {
            const init = await this.init();
            if (!init.enabled) return init;
            return await new Promise((resolve, reject) => {
                window.OneSignalDeferred.push(async function (OneSignal) {
                    try {
                        const id = OneSignal.User?.PushSubscription?.id;
                        await OneSignal.User.PushSubscription.optOut();
                        if (id) await postJson(cfg.dataset.unsubscribeUrl, { subscription_id: id });
                        resolve(await window.DlhPush.status());
                    } catch (e) { reject(e); }
                });
            });
        },
    };

    // Inisialisasi pasif: hanya memuat jika SDK sudah pernah dipakai/diizinkan.
    // Tombol di Akun Saya yang memicu prompt izin.
    if (enabled && window.isSecureContext) {
        window.DlhPush.init().catch(() => {});
    }
})();
</script>
@endauth
