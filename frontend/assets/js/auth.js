/**
 * Manejo de autenticación
 * Versión corregida - Sin redeclaraciones
 */
(function() {
    'use strict';
    
    // Verificar si ya se cargó
    if (window.AUTH_LOADED) {
        console.log('Auth ya cargado, omitiendo...');
        return;
    }
    
    window.AUTH_LOADED = true;
    
    // Usar API_BASE_URL global si existe
    const API_BASE_URL = window.API_BASE_URL || 'http://localhost/Integral/backend';
    
    class AuthManager {
        constructor() {
            this.isAuthenticated = this.checkAuth();
            this.user = this.getUserData();
        }

        // Verificar autenticación
        checkAuth() {
            const token = localStorage.getItem('auth_token');
            const userData = localStorage.getItem('user_data');
            return !!(token && userData);
        }

        // Obtener datos del usuario
        getUserData() {
            const userData = localStorage.getItem('user_data');
            if (userData) {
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
        isAdmin() {
            return this.user && this.user.perfil === 'admin';
        }

        // Login
        async login(email, password) {
            try {
                const response = await fetch(`${API_BASE_URL}/api/auth/login`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ email, password })
                });

                const data = await response.json();

                if (data.success && data.token) {
                    // Guardar token y datos de usuario
                    localStorage.setItem('auth_token', data.token);
                    localStorage.setItem('user_data', JSON.stringify(data.usuario));
                    
                    this.isAuthenticated = true;
                    this.user = data.usuario;
                    
                    return { success: true, usuario: data.usuario };
                } else {
                    return { success: false, error: data.error || 'Error en autenticación' };
                }
            } catch (error) {
                console.error('Error en login:', error);
                return { success: false, error: 'Error de conexión' };
            }
        }

        // Registro
        async register(nombre, email, password, telefono = '', direccion = '') {
            try {
                const response = await fetch(`${API_BASE_URL}/api/auth/register`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        nombre,
                        email,
                        password,
                        telefono,
                        direccion,
                        perfil: 'usuario' // Por defecto
                    })
                });

                const data = await response.json();

                if (data.success) {
                    return { success: true, message: data.message };
                } else {
                    return { success: false, error: data.error || 'Error en registro' };
                }
            } catch (error) {
                console.error('Error en registro:', error);
                return { success: false, error: 'Error de conexión' };
            }
        }

        // Cerrar sesión
        logout() {
            localStorage.removeItem('auth_token');
            localStorage.removeItem('user_data');
            this.isAuthenticated = false;
            this.user = null;
            
            // Redirigir al inicio
            window.location.href = '../../index.html';
        }

        // Verificar token con el servidor
        async verifyToken() {
            const token = localStorage.getItem('auth_token');
            if (!token) {
                return { success: false, error: 'No hay token' };
            }

            try {
                const response = await fetch(`${API_BASE_URL}/api/auth/verify`, {
                    headers: {
                        'Authorization': `Bearer ${token}`
                    }
                });

                const data = await response.json();
                return data;
            } catch (error) {
                console.error('Error verificando token:', error);
                return { success: false, error: 'Error de conexión' };
            }
        }

        // Cambiar contraseña
        async changePassword(currentPassword, newPassword) {
            try {
                const token = localStorage.getItem('auth_token');
                if (!token) {
                    return { success: false, error: 'No autenticado' };
                }

                const response = await fetch(`${API_BASE_URL}/api/usuario/cambiar-password`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`
                    },
                    body: JSON.stringify({
                        currentPassword,
                        newPassword
                    })
                });

                const data = await response.json();
                return data;
            } catch (error) {
                console.error('Error cambiando contraseña:', error);
                return { success: false, error: 'Error de conexión' };
            }
        }

        // Recuperar contraseña
        async forgotPassword(email) {
            try {
                const response = await fetch(`${API_BASE_URL}/api/auth/forgot-password`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ email })
                });

                const data = await response.json();
                return data;
            } catch (error) {
                console.error('Error en recuperación:', error);
                return { success: false, error: 'Error de conexión' };
            }
        }
    }

    // Inicialización automática para formularios
    document.addEventListener('DOMContentLoaded', function() {
        initializeAuthForms();
    });

    function initializeAuthForms() {
        // Formulario de login
        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const email = document.getElementById('email').value.trim();
                const password = document.getElementById('password').value;
                
                if (!email || !password) {
                    if (window.mostrarAlerta) {
                        window.mostrarAlerta('Por favor completa todos los campos', 'warning');
                    }
                    return;
                }
                
                const auth = new AuthManager();
                const result = await auth.login(email, password);
                
                if (result.success) {
                    if (window.mostrarAlerta) {
                        window.mostrarAlerta('¡Inicio de sesión exitoso!', 'success');
                    }
                    
                    // Redirigir después de 1 segundo
                    setTimeout(() => {
                        window.location.href = '../../index.html';
                    }, 1000);
                } else {
                    if (window.mostrarAlerta) {
                        window.mostrarAlerta(result.error || 'Error en autenticación', 'danger');
                    }
                }
            });
        }

        // Formulario de registro
        const registerForm = document.getElementById('registerForm');
        if (registerForm) {
            registerForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const nombre = document.getElementById('nombre').value.trim();
                const email = document.getElementById('email').value.trim();
                const password = document.getElementById('password').value;
                const confirmPassword = document.getElementById('confirmPassword').value;
                
                // Validaciones
                if (!nombre || !email || !password || !confirmPassword) {
                    if (window.mostrarAlerta) {
                        window.mostrarAlerta('Por favor completa todos los campos', 'warning');
                    }
                    return;
                }
                
                if (password !== confirmPassword) {
                    if (window.mostrarAlerta) {
                        window.mostrarAlerta('Las contraseñas no coinciden', 'warning');
                    }
                    return;
                }
                
                if (password.length < 6) {
                    if (window.mostrarAlerta) {
                        window.mostrarAlerta('La contraseña debe tener al menos 6 caracteres', 'warning');
                    }
                    return;
                }
                
                const auth = new AuthManager();
                const result = await auth.register(nombre, email, password);
                
                if (result.success) {
                    if (window.mostrarAlerta) {
                        window.mostrarAlerta('¡Registro exitoso! Ahora puedes iniciar sesión', 'success');
                    }
                    
                    // Redirigir al login después de 2 segundos
                    setTimeout(() => {
                        window.location.href = 'login.html';
                    }, 2000);
                } else {
                    if (window.mostrarAlerta) {
                        window.mostrarAlerta(result.error || 'Error en registro', 'danger');
                    }
                }
            });
        }

        // Formulario de recuperación
        const forgotForm = document.getElementById('forgotPasswordForm');
        if (forgotForm) {
            forgotForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const email = document.getElementById('email').value.trim();
                
                if (!email) {
                    if (window.mostrarAlerta) {
                        window.mostrarAlerta('Por favor ingresa tu email', 'warning');
                    }
                    return;
                }
                
                const auth = new AuthManager();
                const result = await auth.forgotPassword(email);
                
                if (result.success) {
                    if (window.mostrarAlerta) {
                        window.mostrarAlerta('Se ha enviado un email para recuperar tu contraseña', 'success');
                    }
                } else {
                    if (window.mostrarAlerta) {
                        window.mostrarAlerta(result.error || 'Error al enviar email', 'danger');
                    }
                }
            });
        }
    }

    // Exportar AuthManager
    window.AuthManager = AuthManager;
    
    // Crear instancia global por conveniencia
    if (!window.authManager) {
        window.authManager = new AuthManager();
    }
    
    console.log('AuthManager cargado correctamente');
    
})();