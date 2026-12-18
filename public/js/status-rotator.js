(() => {
    const rotator = document.querySelector('[data-status-rotator]');
    if (!rotator) return;

    const messages = [...rotator.querySelectorAll('[data-status-item]')];
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const statusBar = rotator.closest('.border-b');
    let current = 0;
    let timer;

    function stop() {
        window.clearInterval(timer);
        timer = undefined;
    }

    function start() {
        if (timer || reducedMotion.matches || document.hidden || messages.length < 2) return;
        timer = window.setInterval(() => {
            if (statusBar?.matches(':hover, :focus-within')) return;
            messages[current].hidden = true;
            current = (current + 1) % messages.length;
            messages[current].hidden = false;
        }, 5000);
    }

    reducedMotion.addEventListener('change', () => {
        stop();
        start();
    });
    document.addEventListener('visibilitychange', () => {
        stop();
        start();
    });
    start();
})();
