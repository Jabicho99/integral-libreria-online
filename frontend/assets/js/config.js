(function() {
    'use strict';
    
    console.log('🔧 Cargando configuración...');
    
    if (window.API_BASE_URL && window.API_BASE_URL.includes('Integral')) {
        console.log(' API_BASE_URL ya configurada:', window.API_BASE_URL);
        return; // Salir si ya está configurado
    }
    
    // Si existe pero es incorrecta, eliminarla
    if (window.API_BASE_URL && window.API_BASE_URL.includes('libreria-online')) {
        console.warn(' URL incorrecta detectada, corrigiendo...');
        delete window.API_BASE_URL;
    }
    
    // DEFINIR SOLO UNA VEZ
    Object.defineProperty(window, 'API_BASE_URL', {
        value: 'http://localhost/Integral/backend',
        writable: false,
        configurable: false,
        enumerable: true
    });
    
    // Otras constantes - SOLO SI NO EXISTEN
    if (!window.CART_KEY) {
        window.CART_KEY = 'carrito_libreria';
    }
    
    if (!window.APP_CONFIG) {
        window.APP_CONFIG = {
            version: '1.0.0',
            timeout: 10000,
            debug: true
        };
    }
    
    console.log('Configuración lista:', {
        api: window.API_BASE_URL,
        cartKey: window.CART_KEY
    });
    
})();