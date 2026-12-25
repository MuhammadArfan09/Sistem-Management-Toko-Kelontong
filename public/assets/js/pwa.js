
(() => {
    if (!('serviceWorker' in navigator)) return;

    window.addEventListener('load', async () => {
        try {
            await navigator.serviceWorker.register('/sw.js', {
                scope: '/'
            });

            console.log('Toko Fanfin PWA aktif');
        } catch (error) {
            console.error('PWA registration gagal:', error);
        }
    });
})();
