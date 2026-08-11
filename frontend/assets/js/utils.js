/**
 * Utilidades generales para la aplicación
 * Versión corregida - Sin redeclaraciones
 */
(function() {
    'use strict';
    
    // Verificar si ya se cargó
    if (window.UTILS_LOADED) {
        console.log('Utils ya cargado, omitiendo...');
        return;
    }
    
    window.UTILS_LOADED = true;
    
    // Usar API_BASE_URL global si existe
    const API_BASE_URL = window.API_BASE_URL || 'http://localhost/Integral/backend';
    
    // Manejo de alertas
    function mostrarAlerta(mensaje, tipo = 'info', duracion = 3000) {
        // Crear contenedor si no existe
        let alertContainer = document.getElementById('alert-container');
        if (!alertContainer) {
            alertContainer = document.createElement('div');
            alertContainer.id = 'alert-container';
            alertContainer.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 9999;
                max-width: 400px;
            `;
            document.body.appendChild(alertContainer);
        }

        // Crear alerta
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${tipo} alert-dismissible fade show`;
        alertDiv.style.cssText = 'box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-bottom: 10px;';
        
        // Iconos según tipo
        const iconos = {
            'success': 'check-circle',
            'danger': 'exclamation-triangle',
            'warning': 'exclamation-circle',
            'info': 'info-circle'
        };
        
        alertDiv.innerHTML = `
            <i class="fas fa-${iconos[tipo] || 'info-circle'} me-2"></i>
            ${mensaje}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        alertContainer.appendChild(alertDiv);
        
        // Auto-eliminar después de la duración
        setTimeout(() => {
            alertDiv.classList.remove('show');
            setTimeout(() => alertDiv.remove(), 150);
        }, duracion);
        
        // Eliminar al hacer clic
        alertDiv.querySelector('.btn-close').addEventListener('click', () => {
            alertDiv.remove();
        });
    }

    // Mostrar alerta en modal (para formularios)
    function mostrarAlertaModal(mensaje, tipo = 'warning') {
        const container = document.getElementById('reviewMessageContainer') || 
                         document.getElementById('messageContainer');
        
        if (container) {
            container.innerHTML = `
                <div class="alert alert-${tipo} alert-dismissible fade show">
                    <i class="fas fa-${tipo === 'success' ? 'check' : 'exclamation'}-circle me-2"></i>
                    ${mensaje}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
        }
    }

    // Formatear precio
    function formatearPrecio(precio) {
        return `S/. ${parseFloat(precio).toFixed(2)}`;
    }

    // Formatear fecha
    function formatearFecha(fechaString) {
        const fecha = new Date(fechaString);
        return fecha.toLocaleDateString('es-ES', {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    // Formatear fecha corta
    function formatearFechaCorta(fechaString) {
        const fecha = new Date(fechaString);
        return fecha.toLocaleDateString('es-ES');
    }

    // Validar email
    function validarEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }

    // Validar contraseña
    function validarPassword(password) {
        return password.length >= 6;
    }

    // Generar estrellas HTML
    function generarEstrellas(puntuacion, tamaño = '') {
        let estrellas = '';
        const puntuacionRedondeada = Math.round(puntuacion * 2) / 2;
        const tamañoClass = tamaño ? ` fa-${tamaño}` : '';
        
        for (let i = 1; i <= 5; i++) {
            if (i <= puntuacionRedondeada) {
                estrellas += `<i class="fas fa-star text-warning${tamañoClass}"></i>`;
            } else if (i - 0.5 === puntuacionRedondeada) {
                estrellas += `<i class="fas fa-star-half-alt text-warning${tamañoClass}"></i>`;
            } else {
                estrellas += `<i class="far fa-star text-warning${tamañoClass}"></i>`;
            }
        }
        
        return estrellas;
    }

    // Calcular distribución de valoraciones
    function calcularDistribucionValoraciones(valoraciones) {
        const distribucion = { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 };
        const total = valoraciones.length;
        
        valoraciones.forEach(v => {
            if (v.valoracion >= 1 && v.valoracion <= 5) {
                distribucion[v.valoracion]++;
            }
        });
        
        return {
            total,
            distribucion,
            porcentajes: {
                5: total > 0 ? Math.round((distribucion[5] / total) * 100) : 0,
                4: total > 0 ? Math.round((distribucion[4] / total) * 100) : 0,
                3: total > 0 ? Math.round((distribucion[3] / total) * 100) : 0,
                2: total > 0 ? Math.round((distribucion[2] / total) * 100) : 0,
                1: total > 0 ? Math.round((distribucion[1] / total) * 100) : 0
            },
            promedio: total > 0 ? 
                valoraciones.reduce((sum, v) => sum + v.valoracion, 0) / total : 0
        };
    }

    // Verificar autenticación
    function verificarAutenticacion() {
        const token = localStorage.getItem('auth_token');
        const userData = localStorage.getItem('user_data');
        
        if (token && userData) {
            try {
                return JSON.parse(userData);
            } catch (error) {
                console.error('Error parsing user data:', error);
                return null;
            }
        }
        return null;
    }

    // Verificar si es admin
    function esAdmin() {
        const usuario = verificarAutenticacion();
        return usuario && usuario.perfil === 'admin';
    }

    // Logout
    function logout() {
        localStorage.removeItem('auth_token');
        localStorage.removeItem('user_data');
        localStorage.removeItem('carrito_libreria');
        window.location.href = '../../index.html';
    }

    // Cargar componentes dinámicos
    async function cargarComponente(id, url) {
        try {
            const response = await fetch(url);
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            
            const html = await response.text();
            const container = document.getElementById(id);
            if (container) {
                container.innerHTML = html;
                
                // Inicializar componentes dinámicos
                if (id === 'navbar-container') {
                    inicializarNavbar();
                }
            }
        } catch (error) {
            console.error(`Error cargando componente ${id}:`, error);
        }
    }

    // Inicializar navbar después de cargarla
    function inicializarNavbar() {
        // Actualizar contador del carrito
        if (window.Carrito) {
            const carrito = new window.Carrito();
            if (typeof carrito.actualizarContador === 'function') {
                carrito.actualizarContador();
            }
        }
        
        // Manejar logout
        const logoutBtn = document.getElementById('logoutBtn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', logout);
        }
        
        // Actualizar nombre de usuario
        const usuario = verificarAutenticacion();
        const userMenu = document.getElementById('userMenu');
        const loginBtn = document.getElementById('loginBtn');
        
        if (usuario && userMenu) {
            const nombreCorto = usuario.nombre.split(' ')[0];
            userMenu.innerHTML = `
                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                    <i class="fas fa-user-circle me-1"></i>${nombreCorto}
                </a>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="../usuario/perfil.html">Mi Perfil</a></li>
                    <li><a class="dropdown-item" href="../pedidos/listar.html">Mis Pedidos</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="#" id="logoutBtn">Cerrar Sesión</a></li>
                </ul>
            `;
            if (loginBtn) loginBtn.style.display = 'none';
            
            // Re-asignar evento logout
            setTimeout(() => {
                const newLogoutBtn = document.getElementById('logoutBtn');
                if (newLogoutBtn) {
                    newLogoutBtn.addEventListener('click', logout);
                }
            }, 100);
        }
    }

    // Función para obtener parámetros de URL
    function obtenerParametroURL(nombre) {
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get(nombre);
    }

    // Función para actualizar parámetros de URL
    function actualizarParametroURL(parametro, valor) {
        const url = new URL(window.location);
        url.searchParams.set(parametro, valor);
        window.history.pushState({}, '', url);
    }

    // Función para crear spinner de carga
    function crearSpinner(texto = 'Cargando...') {
        return `
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">${texto}</span>
                </div>
                <p class="mt-2 text-muted">${texto}</p>
            </div>
        `;
    }

    // Función para crear mensaje vacío
    function crearMensajeVacio(icono = 'book', titulo = 'No hay elementos', mensaje = 'No se encontraron elementos para mostrar.') {
        return `
            <div class="text-center py-5">
                <i class="fas fa-${icono} fa-3x text-muted mb-3"></i>
                <h5>${titulo}</h5>
                <p class="text-muted">${mensaje}</p>
            </div>
        `;
    }

    // Función segura para fetch
    async function safeFetch(url, options = {}) {
        try {
            const response = await fetch(url, {
                ...options,
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    ...options.headers
                }
            });
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const text = await response.text();
            if (!text) {
                throw new Error('Respuesta vacía del servidor');
            }
            
            return JSON.parse(text);
            
        } catch (error) {
            console.error(`Error en safeFetch (${url}):`, error);
            throw error;
        }
    }

    // Exportar funciones para uso global
    window.mostrarAlerta = mostrarAlerta;
    window.mostrarAlertaModal = mostrarAlertaModal;
    window.formatearPrecio = formatearPrecio;
    window.formatearFecha = formatearFecha;
    window.formatearFechaCorta = formatearFechaCorta;
    window.validarEmail = validarEmail;
    window.validarPassword = validarPassword;
    window.generarEstrellas = generarEstrellas;
    window.calcularDistribucionValoraciones = calcularDistribucionValoraciones;
    window.verificarAutenticacion = verificarAutenticacion;
    window.esAdmin = esAdmin;
    window.logout = logout;
    window.cargarComponente = cargarComponente;
    window.obtenerParametroURL = obtenerParametroURL;
    window.actualizarParametroURL = actualizarParametroURL;
    window.crearSpinner = crearSpinner;
    window.crearMensajeVacio = crearMensajeVacio;
    window.safeFetch = safeFetch;
    
    console.log('Utils cargado correctamente');
    
})();