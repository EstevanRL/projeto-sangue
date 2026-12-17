(() => {
    const base = document.querySelector('meta[name="app-base-url"]')?.content || '';

    window.appUrl = (path = '') => {
        const cleanPath = String(path).replace(/^\/+/, '');
        return cleanPath ? `${base}/${cleanPath}` : `${base}/`;
    };
})();
