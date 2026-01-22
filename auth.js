document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('loginForm');
    const usernameInput = document.getElementById('username');
    const passwordInput = document.getElementById('password');
    const togglePassword = document.getElementById('togglePassword');
    const errorMessage = document.getElementById('errorMessage');
    const loginBtn = document.querySelector('.login-btn');
    const btnText = document.getElementById('btnText');
    const btnIcon = document.getElementById('btnIcon');

    // If already logged in, go to dashboard
    if (localStorage.getItem('isLoggedIn') === 'true') {
        window.location.href = 'dashboard.html';
        return;
    }

    // Toggle password visibility
    if (togglePassword) {
        togglePassword.addEventListener('click', () => {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            const icon = togglePassword.querySelector('i');
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        });
    }

    // Login Form Submit
    if (loginForm) {
        loginForm.addEventListener('submit', (e) => {
            e.preventDefault();

            const username = usernameInput.value;
            const password = passwordInput.value;

            errorMessage.classList.remove('show');
            loginForm.classList.remove('shake');

            loginBtn.disabled = true;
            btnText.textContent = 'Authenticating...';
            btnIcon.className = 'fas fa-circle-notch fa-spin';

            setTimeout(() => {
                if (username === 'admin' && password === 'admin99') {
                    localStorage.setItem('isLoggedIn', 'true');
                    loginBtn.style.background = '#10b981';
                    btnText.textContent = 'Access Granted';
                    btnIcon.className = 'fas fa-check';

                    setTimeout(() => {
                        window.location.href = 'dashboard.html';
                    }, 800);
                } else {
                    loginBtn.disabled = false;
                    btnText.textContent = 'Login';
                    btnIcon.className = 'fas fa-arrow-right';
                    errorMessage.classList.add('show');
                    loginForm.classList.add('shake');
                    passwordInput.value = '';
                    passwordInput.focus();
                }
            }, 1000);
        });
    }
});
