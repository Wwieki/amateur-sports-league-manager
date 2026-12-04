document.addEventListener('DOMContentLoaded', () => {
    const savedScrollY = sessionStorage.getItem('preserve_scroll_y');
    if (savedScrollY !== null) {
        const y = parseInt(savedScrollY, 10);
        if (!Number.isNaN(y)) {
            window.scrollTo(0, y);
        }
        sessionStorage.removeItem('preserve_scroll_y');
    }

    const saveScroll = () => {
        sessionStorage.setItem('preserve_scroll_y', String(window.scrollY));
    };

    document.querySelectorAll('a[data-preserve-scroll]').forEach((link) => {
        link.addEventListener('click', saveScroll);
    });

    document.querySelectorAll('form[data-preserve-scroll]').forEach((form) => {
        form.addEventListener('submit', saveScroll);
    });

    document.querySelectorAll('select[data-auto-submit]').forEach((select) => {
        select.addEventListener('change', () => {
            saveScroll();
            if (select.form) {
                select.form.submit();
            }
        });
    });

    const fillButtons = document.querySelectorAll('.fill-login');
    const emailInput = document.getElementById('login_email');
    const passwordInput = document.getElementById('login_password');

    fillButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const email = button.getAttribute('data-email');
            if (email && emailInput && passwordInput) {
                emailInput.value = email;
                passwordInput.value = 'password';
                emailInput.focus();
            }
        });
    });
});
