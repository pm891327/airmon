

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

    // Menu (solo si existe en la página)
    if (menuButton && nav) {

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
    } // fin menu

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
                const saldo = (me.user.saldo_eur != null) ? (' | Saldo: ' + me.user.saldo_eur + ' €') : '';
                show('Sesión iniciada como ' + me.user.email + ' (' + me.user.username + ')' + saldo + '. ', true);
                const logoutBtn = document.getElementById('logout-button');
                if (logoutBtn) logoutBtn.style.display = 'inline-flex';
                const box = document.getElementById('logged-in-box');
                if (box) box.style.display = 'block';
                // Si ya está logueado y entra a login, mandarlo a inicio
                if (!location.hash.includes('cuenta')) {
                    setTimeout(() => { window.location.href = 'index.html'; }, 600);
                }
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

    // =========================
        });
    }

    // CARRITO (localStorage)
    // =========================
    function getCart() { try { return JSON.parse(localStorage.getItem('airmon_cart') || '[]'); } catch { return []; } }
    function saveCart(cart) { localStorage.setItem('airmon_cart', JSON.stringify(cart)); updateCartCount(); }
    function addToCart(item) {
        const cart = getCart();
        const found = cart.find(x => x.product_id === item.product_id);
        if (found) found.quantity += (item.quantity || 1);
        else cart.push({ product_id: item.product_id, name: item.name, price_cents: item.price_cents, quantity: item.quantity || 1, image: item.image || '' });
        saveCart(cart);
    }
    function cartTotalCents() { return getCart().reduce((s, i) => s + (i.price_cents * i.quantity), 0); }
    function updateCartCount() {
        const n = getCart().reduce((s, i) => s + i.quantity, 0);
        document.querySelectorAll('.cart-button__count').forEach(el => { el.textContent = String(n); });
    }
    updateCartCount();

    // Botones "Añadir al carrito" en páginas con data-product-id estático (index demo)
    document.querySelectorAll('.button-card--add[data-product-id]').forEach(btn => {
        btn.addEventListener('click', () => {
            const card = btn.closest('.product-card');
            const name = (card && card.querySelector('.product-card--title')) ? card.querySelector('.product-card--title').textContent.trim() : 'Producto';
            const priceText = (card && card.querySelector('.product-card--price')) ? card.querySelector('.product-card--price').textContent : '0';
            const priceCents = Math.round(parseFloat(priceText.replace(',', '.').replace(/[^0-9.]/g, '')) * 100) || 0;
            const id = btn.getAttribute('data-product-id');
            addToCart({ product_id: 'local-' + id, name, price_cents: priceCents, quantity: 1 });
            btn.textContent = '✓';
            setTimeout(() => { btn.textContent = '+'; }, 900);
        });
    });

    // =========================
    // CATÁLOGO (productos.html)
    // =========================
    const productsList = document.getElementById('products-list');
    const classesList = document.getElementById('classes-list');
    const catalogStatus = document.getElementById('catalog-status');

    async function loadCatalog() {
        if (!productsList && !classesList) return;
        const showStatus = (t, ok) => { if (catalogStatus) { catalogStatus.textContent = t; catalogStatus.style.color = ok ? '#6ee7a8' : '#f87171'; } };
        try {
            showStatus('Cargando catálogo...', true);
            const [pRes, cRes] = await Promise.all([A.api('/api/products'), A.api('/api/classes')]);
            if (productsList) {
                productsList.innerHTML = '';
                (pRes.products || []).forEach(p => {
                    const el = document.createElement('article');
                    el.className = 'product-card';
                    el.innerHTML = `
                        <div class="product-card-image">
                            <img src="${p.image || 'img/hero.webp'}" alt="${p.name}" loading="lazy" onerror="this.style.display='none'">
                        </div>
                        <div class="product-card--content">
                            <span class="product-card--category">${p.category || ''}</span>
                            <h3 class="product-card--title">${p.name}</h3>
                            <p style="font-size:0.9rem;opacity:.85;margin:6px 0;">${p.brief || p.description || ''}</p>
                            <div class="product-card--bottom">
                                <span class="product-card--price">${(p.price_cents/100).toFixed(2)} €</span>
                                <button type="button" class="button-card--add" data-real-product="${p.id}" data-name="${p.name.replace(/"/g,'&quot;')}" data-price="${p.price_cents}" data-image="${p.image||''}">+</button>
                            </div>
                        </div>`;
                    productsList.appendChild(el);
                });
                productsList.querySelectorAll('[data-real-product]').forEach(btn => {
                    btn.addEventListener('click', () => {
                        addToCart({ product_id: btn.dataset.realProduct, name: btn.dataset.name, price_cents: Number(btn.dataset.price), quantity: 1, image: btn.dataset.image });
                        btn.textContent = '✓'; setTimeout(() => btn.textContent = '+', 900);
                    });
                });
            }
            if (classesList) {
                classesList.innerHTML = '';
                (cRes.classes || []).forEach(c => {
                    const el = document.createElement('article');
                    el.className = 'product-card';
                    el.innerHTML = `
                        <div class="product-card-image">
                            <img src="${c.image || 'img/hero.webp'}" alt="${c.title}" loading="lazy" onerror="this.style.display='none'">
                        </div>
                        <div class="product-card--content">
                            <span class="product-card--category">Clase · ${c.level || ''}</span>
                            <h3 class="product-card--title">${c.title}</h3>
                            <p style="font-size:0.9rem;opacity:.85;margin:6px 0;">${c.description || ''}</p>
                            <p style="font-size:0.85rem;opacity:.8;">Instructor: ${c.instructor || '-'}</p>
                            <div class="product-card--bottom">
                                <span class="product-card--price">${(c.price_cents/100).toFixed(2)} €</span>
                                <button type="button" class="hero-button-primary enroll-btn" data-class="${c.id}" style="padding:8px 12px;font-size:0.9rem;">Inscribirme</button>
                            </div>
                        </div>`;
                    classesList.appendChild(el);
                });
                classesList.querySelectorAll('.enroll-btn').forEach(btn => {
                    btn.addEventListener('click', async () => {
                        if (!A.getToken()) { window.location.href = 'login.html'; return; }
                        btn.disabled = true;
                        try {
                            const r = await A.api('/api/classes/' + btn.dataset.class + '/enroll', { method: 'POST', body: '{}' });
                            showStatus('Inscrito correctamente. Saldo restante: ' + (r.saldo_eur) + ' €', true);
                            btn.textContent = 'Inscrito ✓';
                        } catch (e) { showStatus(e.message || 'Error al inscribirte', false); btn.disabled = false; }
                    });
                });
            }
            showStatus('Catálogo cargado desde la API.', true);
        } catch (e) {
            showStatus('No se pudo cargar el catálogo. ¿Está arrancada la API? (' + (e.message || e) + ')', false);
            console.error(e);
        }
    }
    loadCatalog();

    // =========================
    // NEWSLETTER (demo)
    // =========================
    const newsletterForm = document.getElementById('newsletter-form');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const input = document.getElementById('newsletter-email');
            const email = input ? input.value.trim() : '';
            if (input) input.value = '';
            alert('Gracias. Te avisaremos en: ' + email);
        });
    }

    // =========================
    // INVENTARIO (inventario.html)
    // =========================
    const invProducts = document.getElementById('inventory-products');
    const invClasses = document.getElementById('inventory-classes');
    const invStatus = document.getElementById('inventory-status');

    async function loadInventory() {
        if (!invProducts && !invClasses) return;
        const show = (t, ok) => { if (invStatus) { invStatus.textContent = t; invStatus.style.color = ok ? '#6ee7a8' : '#f87171'; } };
        if (!A.getToken()) {
            show('Debes iniciar sesión para ver tu inventario.', false);
            if (invProducts) invProducts.innerHTML = '<p><a class="login-link" href="login.html">Inicia sesión</a> para ver tus compras.</p>';
            return;
        }
        try {
            show('Cargando inventario...', true);
            const r = await A.api('/api/my/inventory');
            const items = (r.inventory && r.inventory.products) || [];
            const classes = (r.inventory && r.inventory.classes) || [];

            if (invProducts) {
                if (!items.length) invProducts.innerHTML = '<p>No has comprado herramientas todavía. <a class="login-link" href="productos.html">Ir a la tienda</a></p>';
                else {
                    invProducts.innerHTML = items.map(it => `
                        <article class="product-card">
                            <div class="product-card-image">
                                <img src="${it.image || 'img/hero.webp'}" alt="${it.name}" loading="lazy" onerror="this.style.display='none'">
                            </div>
                            <div class="product-card--content">
                                <span class="product-card--category">${it.category || 'Herramienta'}</span>
                                <h3 class="product-card--title">${it.name}</h3>
                                <p style="font-size:0.9rem;opacity:.85;margin:6px 0;">${it.brief || it.description || ''}</p>
                                <p style="font-size:0.8rem;opacity:.75;">Comprado: ${it.purchased_at || ''} · Cantidad: ${it.quantity}</p>
                                <div class="product-card--bottom">
                                    <span class="product-card--price">${((it.unit_price_cents||0)/100).toFixed(2)} €</span>
                                    <a class="hero-button-secondary" href="productos.html" style="padding:8px 12px;font-size:0.85rem;">Ver tienda</a>
                                </div>
                            </div>
                        </article>`).join('');
                }
            }

            if (invClasses) {
                if (!classes.length) invClasses.innerHTML = '<p>No has comprado clases todavía. <a class="login-link" href="productos.html">Ver clases</a></p>';
                else {
                    invClasses.innerHTML = classes.map(c => {
                        const kindLabel = c.kind === 'zoom' ? 'Online (Zoom)' : 'Clase';
                        const access = c.can_access_content
                            ? '<span style="color:#6ee7a8;">Acceso desbloqueado</span>'
                            : '<span style="color:#fbbf24;">Bloqueada: necesitas tener la tool y esta clase</span>';
                        return `
                        <article class="product-card">
                            <div class="product-card-image">
                                <img src="${c.image || 'img/hero.webp'}" alt="${c.title}" loading="lazy" onerror="this.style.display='none'">
                            </div>
                            <div class="product-card--content">
                                <span class="product-card--category">${kindLabel} · ${c.level || ''}</span>
                                <h3 class="product-card--title">${c.title}</h3>
                                <p style="font-size:0.9rem;opacity:.85;margin:6px 0;">${c.description || ''}</p>
                                <p style="font-size:0.82rem;margin:6px 0;">${access}</p>
                                <div class="product-card--bottom">
                                    <span class="product-card--price">${((c.paid_cents||0)/100).toFixed(2)} €</span>
                                    <a class="hero-button-primary" href="clase.html?slug=${encodeURIComponent(c.slug)}" style="padding:8px 12px;font-size:0.85rem;">Abrir clase</a>
                                </div>
                            </div>
                        </article>`;
                    }).join('');
                }
            }
            show('Inventario cargado.', true);
        } catch (e) {
            show('No se pudo cargar el inventario: ' + (e.message || e), false);
        }
    }
    loadInventory();

    // =========================
    // DETALLE DE CLASE (clase.html)
    // =========================
    const classTitle = document.getElementById('class-title');
    const classDesc = document.getElementById('class-desc');
    const classMeta = document.getElementById('class-meta');
    const classAccess = document.getElementById('class-access');
    const classContentBox = document.getElementById('class-content-box');
    const classContent = document.getElementById('class-content');
    const classZoomBox = document.getElementById('class-zoom-box');
    const classZoom = document.getElementById('class-zoom');
    const classBuyBox = document.getElementById('class-buy-box');
    const classPrice = document.getElementById('class-price');
    const classBuyBtn = document.getElementById('class-buy-btn');
    const classBuyMsg = document.getElementById('class-buy-msg');

    async function loadClassDetail() {
        if (!classTitle) return;
        const params = new URLSearchParams(location.search);
        const slug = params.get('slug') || params.get('id');
        if (!slug) { classTitle.textContent = 'Clase no encontrada'; return; }
        try {
            const r = await A.api('/api/classes/' + encodeURIComponent(slug));
            const c = r.class;
            classTitle.textContent = c.title;
            if (classMeta) classMeta.textContent = `${c.kind === 'zoom' ? 'Clase online (Zoom)' : 'Clase'} · Nivel ${c.level || ''} · Instructor: ${c.instructor || 'Airmon Academy'}`;
            if (classDesc) classDesc.textContent = c.description || '';

            if (c.has_access) {
                if (classAccess) { classAccess.textContent = 'Tienes acceso a esta clase.'; classAccess.style.color = '#6ee7a8'; }
                if (c.content) { classContentBox.style.display = 'block'; classContent.textContent = c.content; }
                if (c.zoom_info) { classZoomBox.style.display = 'block'; classZoom.textContent = c.zoom_info; }
            } else {
                let reason = 'No tienes acceso al contenido de esta clase.';
                if (!A.getToken()) reason = 'Inicia sesión para ver si tienes acceso a esta clase.';
                else if (!c.has_class && c.requires_tool) reason = 'Para ver el contenido debes comprar esta clase y tener la herramienta relacionada en tu inventario.';
                else if (!c.has_class) reason = 'Para ver el contenido debes comprar esta clase.';
                else if (c.has_class && !c.owns_tool) reason = 'Tienes la clase, pero necesitas tener la herramienta relacionada en tu inventario para ver el contenido.';
                if (classAccess) { classAccess.textContent = reason; classAccess.style.color = '#fbbf24'; }
                if (classBuyBox) {
                    classBuyBox.style.display = 'block';
                    if (classPrice) classPrice.textContent = 'Precio: ' + (c.price_eur != null ? c.price_eur.toFixed(2) : (c.price_cents/100).toFixed(2)) + ' €';
                    if (c.has_class) {
                        classBuyBtn.style.display = 'none';
                        if (classBuyMsg) { classBuyMsg.textContent = 'Ya compraste esta clase. Compra la herramienta relacionada para desbloquear el contenido.'; classBuyMsg.style.color = '#fbbf24'; }
                    } else {
                        classBuyBtn.addEventListener('click', async () => {
                            if (!A.getToken()) { window.location.href = 'login.html'; return; }
                            classBuyBtn.disabled = true;
                            if (classBuyMsg) { classBuyMsg.textContent = 'Comprando...'; classBuyMsg.style.color = '#e5e7eb'; }
                            try {
                                const res = await A.api('/api/classes/' + encodeURIComponent(c.slug || c.id) + '/enroll', { method:'POST', body:'{}' });
                                if (classBuyMsg) { classBuyMsg.textContent = 'Clase comprada. Saldo restante: ' + res.saldo_eur + ' €. Recarga la página para ver el contenido (si también tienes la tool).'; classBuyMsg.style.color = '#6ee7a8'; }
                                setTimeout(() => location.reload(), 800);
                            } catch (e) {
                                if (classBuyMsg) { classBuyMsg.textContent = e.message || 'Error al comprar'; classBuyMsg.style.color = '#f87171'; }
                                classBuyBtn.disabled = false;
                            }
                        }, { once: true });
                    }
                }
            }
        } catch (e) {
            classTitle.textContent = 'No se pudo cargar la clase';
            if (classAccess) { classAccess.textContent = e.message || String(e); classAccess.style.color = '#f87171'; }
        }
    }
    loadClassDetail();

    // =========================
    // CARRITO (carrito.html)
    // =========================
    const cartItems = document.getElementById('cart-items');
    const cartTotal = document.getElementById('cart-total');
    const cartCheckout = document.getElementById('cart-checkout');
    const cartClear = document.getElementById('cart-clear');
    const cartMessage = document.getElementById('cart-message');

    function renderCart() {
        if (!cartItems) return;
        const cart = getCart();
        if (cart.length === 0) {
            cartItems.innerHTML = '<p>Tu carrito está vacío.</p>';
        } else {
            cartItems.innerHTML = cart.map((it, idx) => `
                <div style="display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid rgba(255,255,255,0.08);">
                    <div><strong>${it.name}</strong><div style="opacity:.8;font-size:.9rem;">${(it.price_cents/100).toFixed(2)} € x ${it.quantity}</div></div>
                    <button type="button" data-rm="${idx}" class="header-button" style="padding:6px 10px;">Quitar</button>
                </div>`).join('');
            cartItems.querySelectorAll('[data-rm]').forEach(b => b.addEventListener('click', () => {
                const c = getCart(); c.splice(Number(b.dataset.rm), 1); saveCart(c); renderCart();
            }));
        }
        if (cartTotal) cartTotal.textContent = 'Total: ' + (cartTotalCents()/100).toFixed(2) + ' €';
    }
    renderCart();

    if (cartClear) cartClear.addEventListener('click', () => { saveCart([]); renderCart(); });
    if (cartCheckout) cartCheckout.addEventListener('click', async () => {
        const cart = getCart().filter(i => !String(i.product_id).startsWith('local-'));
        if (cart.length === 0) { if (cartMessage) { cartMessage.textContent = 'El carrito está vacío o solo tiene productos de demo. Añade productos desde la Tienda.'; cartMessage.style.color = '#f87171'; } return; }
        if (!A.getToken()) { window.location.href = 'login.html'; return; }
        cartCheckout.disabled = true;
        if (cartMessage) { cartMessage.textContent = 'Procesando compra...'; cartMessage.style.color = '#e5e7eb'; }
        try {
            const res = await A.api('/api/orders', {
                method: 'POST',
                body: JSON.stringify({ items: cart.map(i => ({ product_id: i.product_id, quantity: i.quantity })) })
            });
            saveCart([]);
            renderCart();
            if (cartMessage) { cartMessage.textContent = 'Compra realizada. Total: ' + res.total_eur + ' €. Saldo restante: ' + res.saldo_eur + ' €'; cartMessage.style.color = '#6ee7a8'; }
        } catch (e) {
            if (cartMessage) { cartMessage.textContent = e.message || 'Error al comprar'; cartMessage.style.color = '#f87171'; }
        } finally { cartCheckout.disabled = false; }
    });

});
