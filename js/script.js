

/* =========================
   API / AUTH (portable)
   - Si abres la web desde el SSD/localhost: usa http://localhost:3310
   - Si está en airmonindustries.com: usa https://api.airmonindustries.com
   - Se puede forzar con localStorage.setItem('airmon_api', 'http://host:puerto')
========================= */
(function () {
    function detectApiBase() {
        const forced = localStorage.getItem('airmon_api');
        if (forced) return forced.replace(/\/$/, '');
        const host = location.hostname;
        if (location.protocol === 'file:' || host === 'localhost' || host === '127.0.0.1') {
            return 'http://localhost:3310';
        }
        if (host === 'airmonindustries.com' || host === 'www.airmonindustries.com') {
            return 'https://api.airmonindustries.com';
        }
        // Si la web la sirve la propia API (mismo origen), usar relativo
        return '';
    }

    const API_BASE = detectApiBase();

    function getToken() { return localStorage.getItem('airmon_token') || ''; }
    function setSession(token, user) {
        localStorage.setItem('airmon_token', token);
        localStorage.setItem('airmon_user', JSON.stringify(user || null));
    }
    function clearSession() {
        localStorage.removeItem('airmon_token');
        localStorage.removeItem('airmon_user');
    }
    function getUser() {
        try { return JSON.parse(localStorage.getItem('airmon_user') || 'null'); } catch { return null; }
    }

    async function api(path, options) {
        const opts = options || {};
        const headers = Object.assign({ 'Content-Type': 'application/json' }, opts.headers || {});
        const token = getToken();
        if (token) headers['Authorization'] = 'Bearer ' + token;
        const res = await fetch(API_BASE + path, Object.assign({}, opts, { headers }));
        const text = await res.text();
        let data;
        try { data = text ? JSON.parse(text) : {}; } catch { data = { raw: text }; }
        if (!res.ok) {
            const err = new Error((data && data.error) || ('Error HTTP ' + res.status));
            err.status = res.status;
            err.data = data;
            throw err;
        }
        return data;
    }

    // Exponer para otros scripts/páginas
    window.AirmonAPI = { base: API_BASE, api, getToken, setSession, clearSession, getUser };
})();

document.addEventListener("DOMContentLoaded", () => {
    const A = window.AirmonAPI;

    // Seleccionar elementos
    const menuButton = document.getElementById("menu-button");
    const nav = document.querySelector(".nav");
    const navLinks = document.querySelectorAll(".nav-link");

    // Comprobar que existen los elementos
    if (!menuButton || !nav) {
        return;
    }

    // Función para abrir el menú
    function openMenu() {
        nav.classList.add("is-open");
        menuButton.setAttribute("aria-expanded", "true");
        menuButton.setAttribute("aria-label", "Cerrar menú");
        menuButton.textContent = "✕";
    }

    // Función para cerrar el menú
    function closeMenu() {
        nav.classList.remove("is-open");
        menuButton.setAttribute("aria-expanded", "false");
        menuButton.setAttribute("aria-label", "Abrir menú");
        menuButton.textContent = "☰";
    }

    // Alternar menú
    menuButton.addEventListener("click", () => {

        const isOpen = nav.classList.contains("is-open");

        if (isOpen) {
            closeMenu();
        } else {
            openMenu();
        }

    });

    // Cerrar al seleccionar un enlace
    navLinks.forEach(link => {

        link.addEventListener("click", () => {
            closeMenu();
        });

    });

    // Cerrar al pulsar fuera del menú
    document.addEventListener("click", (event) => {

        const clickedInsideMenu = nav.contains(event.target);
        const clickedButton = menuButton.contains(event.target);

        if (!clickedInsideMenu && !clickedButton) {
            closeMenu();
        }

    });

    // Cerrar al cambiar a escritorio
    window.addEventListener("resize", () => {

        if (window.innerWidth > 700) {
            closeMenu();
        }

    });

    // =========================
    // ESTADO DE SESIÓN EN HEADER
    // =========================
    const accountLink = document.querySelector('a[aria-label="Mi cuenta"]');
    async function refreshAuthUI() {
        if (!accountLink) return;
        const token = A.getToken();
        if (!token) {
            accountLink.textContent = 'Login';
            accountLink.href = 'login.html';
            accountLink.title = '';
            return;
        }
        try {
            const me = await A.api('/api/me');
            const user = me.user;
            A.setSession(token, user);
            accountLink.textContent = user.username || 'Mi cuenta';
            accountLink.href = 'login.html#cuenta';
            accountLink.title = 'Sesión iniciada como ' + (user.email || user.username);
        } catch (e) {
            // token inválido/expirado
            A.clearSession();
            accountLink.textContent = 'Login';
            accountLink.href = 'login.html';
        }
    }
    refreshAuthUI();

    // =========================
    // LOGIN
    // =========================
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        const msg = document.getElementById('login-message');
        const show = (text, ok) => {
            if (!msg) return;
            msg.textContent = text;
            msg.style.color = ok ? '#6ee7a8' : '#f87171';
        };

        // Si ya hay sesión, mostrar estado y permitir logout
        (async () => {
            const token = A.getToken();
            if (!token) return;
            try {
                const me = await A.api('/api/me');
                show('Sesión iniciada como ' + me.user.email + '. ', true);
                const logoutBtn = document.getElementById('logout-button');
                if (logoutBtn) logoutBtn.style.display = 'inline-flex';
                const box = document.getElementById('logged-in-box');
                if (box) box.style.display = 'block';
            } catch { A.clearSession(); }
        })();

        const logoutBtn = document.getElementById('logout-button');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', async () => {
                try { await A.api('/api/auth/logout', { method: 'POST', body: '{}' }); } catch {}
                A.clearSession();
                show('Sesión cerrada.', true);
                logoutBtn.style.display = 'none';
                const box = document.getElementById('logged-in-box');
                if (box) box.style.display = 'none';
                refreshAuthUI();
            });
        }

        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const submit = loginForm.querySelector('button[type="submit"]');
            submit.disabled = true;
            show('Iniciando sesión...', true);
            try {
                const res = await A.api('/api/auth/login', {
                    method: 'POST',
                    body: JSON.stringify({ email, password })
                });
                A.setSession(res.token, res.user);
                show('Bienvenido, ' + (res.user.username || res.user.email) + '. Redirigiendo...', true);
                refreshAuthUI();
                setTimeout(() => { window.location.href = 'index.html'; }, 700);
            } catch (err) {
                show(err.message || 'Error al iniciar sesión', false);
            } finally {
                submit.disabled = false;
            }
        });
    }

    // =========================
    // REGISTRO
    // =========================
    const registerForm = document.getElementById('register-form');
    if (registerForm) {
        const msg = document.getElementById('register-message');
        const show = (text, ok) => {
            if (!msg) return;
            msg.textContent = text;
            msg.style.color = ok ? '#6ee7a8' : '#f87171';
        };

        registerForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const name = (document.getElementById('name') || {}).value || '';
            const email = (document.getElementById('register-email') || {}).value || '';
            const password = (document.getElementById('register-password') || {}).value || '';
            const confirm = (document.getElementById('register-password-confirm') || {}).value || '';
            const terms = document.getElementById('terms');

            if (password !== confirm) {
                show('Las contraseñas no coinciden.', false);
                return;
            }
            if (terms && !terms.checked) {
                show('Debes aceptar los términos y condiciones.', false);
                return;
            }

            // Derivar username del email (antes de @) + sufijo si hace falta; simple y válido
            let username = email.trim().toLowerCase().split('@')[0].replace(/[^a-zA-Z0-9_.-]/g, '_').slice(0, 40);
            if (username.length < 3) username = 'user_' + Math.random().toString(36).slice(2, 8);

            const submit = registerForm.querySelector('button[type="submit"]');
            submit.disabled = true;
            show('Creando cuenta...', true);
            try {
                await A.api('/api/auth/register', {
                    method: 'POST',
                    body: JSON.stringify({
                        username,
                        email: email.trim(),
                        password,
                        nombre_completo: name.trim()
                    })
                });
                // Auto-login tras registro
                const loginRes = await A.api('/api/auth/login', {
                    method: 'POST',
                    body: JSON.stringify({ email: email.trim(), password })
                });
                A.setSession(loginRes.token, loginRes.user);
                show('Cuenta creada. Bienvenido, ' + (loginRes.user.username || loginRes.user.email) + '. Redirigiendo...', true);
                setTimeout(() => { window.location.href = 'index.html'; }, 800);
            } catch (err) {
                show(err.message || 'Error al crear la cuenta', false);
            } finally {
                submit.disabled = false;
            }
        });
    }

});
