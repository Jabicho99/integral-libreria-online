/**
 * Manejo del carrito de compras
 * Versión corregida - Sin redeclaraciones
 */
(function() {
    'use strict';
    
    // Verificar si ya se cargó
    if (window.CART_LOADED) {
        console.log('Carrito ya cargado, omitiendo...');
        return;
    }
    
    window.CART_LOADED = true;
    
    // Usar API_BASE_URL global si existe
    const API_BASE_URL = window.API_BASE_URL || 'http://localhost/Integral/backend';
    const CART_KEY = window.CART_KEY || 'carrito_libreria';
    
    class Carrito {
        constructor() {
            this.items = this.cargarCarrito();
            this.subtotal = 0;
            this.total = 0;
            this.calcularTotales();
        }

        // Cargar carrito desde localStorage o API
        cargarCarrito() {
            // Primero intentar desde localStorage
            const carritoLocal = localStorage.getItem(CART_KEY);
            
            if (carritoLocal) {
                try {
                    return JSON.parse(carritoLocal);
                } catch (error) {
                    console.error('Error parseando carrito local:', error);
                    return [];
                }
            }
            
            return [];
        }

        // Guardar carrito
        guardarCarrito() {
            try {
                localStorage.setItem(CART_KEY, JSON.stringify(this.items));
                return true;
            } catch (error) {
                console.error('Error guardando carrito:', error);
                return false;
            }
        }

        // Sincronizar con backend (si hay usuario autenticado)
        async sincronizar() {
            const token = localStorage.getItem('auth_token');
            if (!token) {
                return { success: true, message: 'No hay usuario autenticado' };
            }

            try {
                const response = await fetch(`${API_BASE_URL}/api/carrito/sincronizar`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`
                    },
                    body: JSON.stringify({ items: this.items })
                });

                const data = await response.json();
                return data;
            } catch (error) {
                console.error('Error sincronizando carrito:', error);
                return { success: false, error: 'Error de conexión' };
            }
        }

        // Agregar producto
        agregar(producto, cantidad = 1) {
            const productoId = typeof producto === 'object' ? producto.id : producto;
            
            // Verificar si ya existe en el carrito
            const itemExistente = this.items.find(item => item.id === productoId);
            
            if (itemExistente) {
                itemExistente.cantidad += cantidad;
            } else {
                const nuevoItem = {
                    id: productoId,
                    cantidad: cantidad,
                    producto: typeof producto === 'object' ? producto : null,
                    fecha: new Date().toISOString()
                };
                this.items.push(nuevoItem);
            }
            
            this.guardarCarrito();
            this.calcularTotales();
            this.actualizarContador();
            
            return true;
        }

        // Eliminar producto
        eliminar(productoId) {
            const indice = this.items.findIndex(item => item.id === productoId);
            
            if (indice !== -1) {
                this.items.splice(indice, 1);
                this.guardarCarrito();
                this.calcularTotales();
                this.actualizarContador();
                return true;
            }
            
            return false;
        }

        // Actualizar cantidad
        actualizarCantidad(productoId, nuevaCantidad) {
            const item = this.items.find(item => item.id === productoId);
            
            if (item) {
                if (nuevaCantidad <= 0) {
                    return this.eliminar(productoId);
                }
                
                item.cantidad = nuevaCantidad;
                this.guardarCarrito();
                this.calcularTotales();
                this.actualizarContador();
                return true;
            }
            
            return false;
        }

        // Vaciar carrito
        vaciar() {
            this.items = [];
            this.guardarCarrito();
            this.calcularTotales();
            this.actualizarContador();
            return true;
        }

        // Calcular subtotal y total
        calcularTotales() {
            this.subtotal = 0;
            
            // Si tenemos datos de productos, calcular con precios reales
            this.items.forEach(item => {
                if (item.producto && item.producto.precio) {
                    this.subtotal += item.producto.precio * item.cantidad;
                } else {
                    // Si no tenemos precio, usar un valor por defecto
                    this.subtotal += 10 * item.cantidad;
                }
            });
            
            // Calcular impuestos (18% IGV)
            const impuesto = this.subtotal * 0.18;
            this.total = this.subtotal + impuesto;
            
            return {
                subtotal: this.subtotal,
                impuesto: impuesto,
                total: this.total
            };
        }

        // Obtener número de items
        getNumeroItems() {
            return this.items.reduce((total, item) => total + item.cantidad, 0);
        }

        // Actualizar contador en la UI
        actualizarContador() {
            const contador = document.getElementById('cartCounter');
            if (contador) {
                const numeroItems = this.getNumeroItems();
                contador.textContent = numeroItems;
                contador.style.display = numeroItems > 0 ? 'block' : 'none';
            }
        }

        // Renderizar carrito en la página
        async renderizar(containerId) {
            const container = document.getElementById(containerId);
            if (!container) return;

            // Mostrar spinner
            container.innerHTML = window.crearSpinner ? 
                window.crearSpinner('Cargando carrito...') : 
                '<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>';

            try {
                // Cargar detalles de los productos si no los tenemos
                await this.cargarDetallesProductos();

                if (this.items.length === 0) {
                    container.innerHTML = window.crearMensajeVacio ? 
                        window.crearMensajeVacio('shopping-cart', 'Carrito vacío', 'No hay productos en tu carrito.') :
                        '<div class="text-center py-5"><i class="fas fa-shopping-cart fa-3x text-muted"></i><p class="mt-3">Carrito vacío</p></div>';
                    return;
                }

                // Calcular totales
                const totales = this.calcularTotales();

                // Renderizar items
                container.innerHTML = `
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th class="text-center">Cantidad</th>
                                    <th class="text-end">Precio</th>
                                    <th class="text-end">Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                ${this.items.map(item => `
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="me-3">
                                                    <i class="fas fa-book fa-2x text-muted"></i>
                                                </div>
                                                <div>
                                                    <h6 class="mb-1">${item.producto?.titulo || 'Producto ' + item.id}</h6>
                                                    <small class="text-muted">${item.producto?.autor || 'Autor desconocido'}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="input-group input-group-sm" style="width: 120px;">
                                                <button class="btn btn-outline-secondary" type="button" onclick="carrito.actualizarCantidad(${item.id}, ${item.cantidad - 1})">-</button>
                                                <input type="number" class="form-control text-center" value="${item.cantidad}" min="1" 
                                                       onchange="carrito.actualizarCantidad(${item.id}, this.value)">
                                                <button class="btn btn-outline-secondary" type="button" onclick="carrito.actualizarCantidad(${item.id}, ${item.cantidad + 1})">+</button>
                                            </div>
                                        </td>
                                        <td class="text-end">
                                            ${window.formatearPrecio ? 
                                                window.formatearPrecio(item.producto?.precio || 10) : 
                                                `S/. ${(item.producto?.precio || 10).toFixed(2)}`}
                                        </td>
                                        <td class="text-end">
                                            ${window.formatearPrecio ? 
                                                window.formatearPrecio((item.producto?.precio || 10) * item.cantidad) : 
                                                `S/. ${((item.producto?.precio || 10) * item.cantidad).toFixed(2)}`}
                                        </td>
                                        <td class="text-center">
                                            <button class="btn btn-sm btn-outline-danger" onclick="carrito.eliminar(${item.id})">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                `).join('')}
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-end"><strong>Subtotal:</strong></td>
                                    <td class="text-end"><strong>${window.formatearPrecio ? window.formatearPrecio(totales.subtotal) : `S/. ${totales.subtotal.toFixed(2)}`}</strong></td>
                                    <td></td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="text-end">IGV (18%):</td>
                                    <td class="text-end">${window.formatearPrecio ? window.formatearPrecio(totales.impuesto) : `S/. ${totales.impuesto.toFixed(2)}`}</td>
                                    <td></td>
                                </tr>
                                <tr class="table-active">
                                    <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                    <td class="text-end"><strong class="text-primary">${window.formatearPrecio ? window.formatearPrecio(totales.total) : `S/. ${totales.total.toFixed(2)}`}</strong></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    
                    <div class="d-flex justify-content-between mt-4">
                        <a href="../productos/listar.html" class="btn btn-outline-primary">
                            <i class="fas fa-arrow-left me-2"></i>Seguir comprando
                        </a>
                        <button class="btn btn-primary" onclick="carrito.procederCheckout()">
                            Proceder al pago <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </div>
                `;

            } catch (error) {
                console.error('Error renderizando carrito:', error);
                container.innerHTML = '<div class="alert alert-danger">Error cargando el carrito</div>';
            }
        }

        // Cargar detalles de productos
        async cargarDetallesProductos() {
            const productosSinDetalles = this.items.filter(item => !item.producto);
            
            if (productosSinDetalles.length === 0) return;
            
            try {
                // Intentar cargar todos los productos de una vez
                const response = await fetch(`${API_BASE_URL}/api/productos?limite=100`);
                const data = await response.json();
                
                if (data.success && data.data) {
                    this.items.forEach(item => {
                        if (!item.producto) {
                            const productoCompleto = data.data.find(p => p.id === item.id);
                            if (productoCompleto) {
                                item.producto = productoCompleto;
                            }
                        }
                    });
                    
                    this.guardarCarrito();
                }
            } catch (error) {
                console.error('Error cargando detalles de productos:', error);
            }
        }

        // Proceder al checkout
        procederCheckout() {
            if (this.items.length === 0) {
                if (window.mostrarAlerta) {
                    window.mostrarAlerta('El carrito está vacío', 'warning');
                }
                return;
            }

            // Verificar autenticación
            const userData = localStorage.getItem('user_data');
            if (!userData) {
                if (window.mostrarAlerta) {
                    window.mostrarAlerta('Debes iniciar sesión para continuar', 'warning');
                }
                setTimeout(() => {
                    window.location.href = '../auth/login.html?redirect=carrito';
                }, 1500);
                return;
            }

            // Redirigir a checkout
            window.location.href = 'checkout.html';
        }

        // Crear pedido
        async crearPedido(direccionEnvio, metodoPago) {
            try {
                const token = localStorage.getItem('auth_token');
                if (!token) {
                    return { success: false, error: 'No autenticado' };
                }

                const response = await fetch(`${API_BASE_URL}/api/pedidos`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`
                    },
                    body: JSON.stringify({
                        items: this.items,
                        direccion: direccionEnvio,
                        metodo_pago: metodoPago,
                        total: this.total
                    })
                });

                const data = await response.json();
                
                if (data.success) {
                    // Vaciar carrito después de crear pedido
                    this.vaciar();
                    return { success: true, pedido: data.pedido };
                } else {
                    return { success: false, error: data.error };
                }
            } catch (error) {
                console.error('Error creando pedido:', error);
                return { success: false, error: 'Error de conexión' };
            }
        }
    }

    // Inicialización automática
    document.addEventListener('DOMContentLoaded', function() {
        initializeCart();
    });

    function initializeCart() {
        // Crear instancia global
        if (!window.carrito) {
            window.carrito = new Carrito();
            
            // Actualizar contador inicial
            setTimeout(() => {
                window.carrito.actualizarContador();
            }, 500);
        }

        // Inicializar página del carrito
        if (document.getElementById('cartPage')) {
            window.carrito.renderizar('cartPage');
        }

        // Inicializar página de checkout
        if (document.getElementById('checkoutPage')) {
            initializeCheckout();
        }
    }

    function initializeCheckout() {
        const checkoutForm = document.getElementById('checkoutForm');
        if (checkoutForm) {
            checkoutForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const direccion = document.getElementById('direccion').value.trim();
                const metodoPago = document.getElementById('metodoPago').value;
                
                if (!direccion) {
                    if (window.mostrarAlerta) {
                        window.mostrarAlerta('Por favor ingresa la dirección de envío', 'warning');
                    }
                    return;
                }
                
                const result = await window.carrito.crearPedido(direccion, metodoPago);
                
                if (result.success) {
                    if (window.mostrarAlerta) {
                        window.mostrarAlerta('¡Pedido creado exitosamente!', 'success');
                    }
                    
                    // Redirigir a confirmación
                    setTimeout(() => {
                        window.location.href = `../pedidos/listar.html?pedido=${result.pedido.id}`;
                    }, 2000);
                } else {
                    if (window.mostrarAlerta) {
                        window.mostrarAlerta(result.error || 'Error creando pedido', 'danger');
                    }
                }
            });
        }
    }

    // Exportar Carrito
    window.Carrito = Carrito;
    
    console.log('Carrito cargado correctamente');
    
})();                    