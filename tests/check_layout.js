// Tarayıcı geliştirici konsolunda çalıştırın. Cihaz araçlarından genişliği değiştirin.
(() => {
    const viewport = document.documentElement.clientWidth;
    const scrollWidth = document.documentElement.scrollWidth;
    const overflowing = [...document.querySelectorAll('main *, .site-header *, .site-footer *')]
        .filter(element => {
            const bounds = element.getBoundingClientRect();
            return bounds.width > 0 && (bounds.right > viewport + 1 || bounds.left < -1);
        })
        .map(element => element.tagName + '.' + element.getAttribute('class'));
    const result = { viewport, scrollWidth, overflowing };
    if (scrollWidth > viewport || overflowing.length) {
        console.error('Yatay taşma bulundu', result);
    } else {
        console.info('Yatay taşma yok', result);
    }
    return result;
})();
