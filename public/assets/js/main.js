/** Menü, klavye erişimi ve ölçüye göre gezinme. */
document.addEventListener('DOMContentLoaded', function () {
    const button = document.getElementById('mobileMenuToggle');
    const nav = document.getElementById('mainNav');
    if (!button || !nav) return;
    function closeMenu(returnFocus) {
        nav.classList.remove('mobile-active');
        button.setAttribute('aria-expanded', 'false');
        if (returnFocus) button.focus();
    }
    button.addEventListener('click', function () {
        const opened = nav.classList.toggle('mobile-active');
        button.setAttribute('aria-expanded', String(opened));
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && nav.classList.contains('mobile-active')) closeMenu(true);
    });
    document.addEventListener('click', function (event) {
        if (!nav.contains(event.target) && !button.contains(event.target)) closeMenu(false);
    });
    nav.addEventListener('click', function (event) {
        if (event.target.closest('a')) closeMenu(false);
    });
    window.matchMedia('(max-width: 1200px)').addEventListener('change', () => closeMenu(false));
});
