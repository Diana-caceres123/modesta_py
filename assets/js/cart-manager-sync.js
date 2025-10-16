/**
 * CART MANAGER SINCRONIZADO - MODESTA_PY
 * Solución para el problema de actualización del carrito entre páginas
 * Adaptado específicamente para la estructura y paleta de colores de modesta_py
 */

class CartManagerModestaPy {
    constructor() {
        this.cart = {};
        this.endpoint = 'carrito.php';
        this.updateInterval = null;
        this.colors = {
            azulMarino: '#00304E',
            dorado: '#f3d739',
            blanco: '#FFFFFF',
            negro: '#000000',
            azulMarinoHover: '#004066',
            doradoClaro: '#f3d739',
            grisClaro: '#F5F5F5',
            grisMedio: '#CCCCCC',
            sombra: '0 2px 10px rgba(0, 48, 78, 0.1)',
            sombraHover: '0 4px 20px rgba(255, 215, 0, 0.3)'
        };
        this.init();
    }

    init() {
        this.loadCartFromSession();
        this.updateCartDisplay();
        this.setupEventListeners();
        this.startSyncTimer();
        this.injectStyles();
        console.log('🛒 CartManager MODESTA_PY inicializado');
    }

    // ✅ Inyectar estilos usando la paleta de colores de modesta_py
    injectStyles() {
        if (document.querySelector('#modesta-py-cart-styles')) return;
        
        const styles = document.createElement('style');
        styles.id = 'modesta-py-cart-styles';
        styles.innerHTML = `
            /* Estilos del carrito usando paleta MODESTA_PY */
            .cart-pulse {
                animation: modestaPyPulse 0.6s ease-out;
            }

            @keyframes modestaPyPulse {
                0% { 
                    transform: scale(1); 
                    background: ${this.colors.dorado}; 
                    box-shadow: 0 0 0 0 rgba(243, 215, 57, 0.7);
                }
                50% { 
                    transform: scale(1.2); 
                    background: ${this.colors.azulMarino}; 
                    box-shadow: 0 0 0 10px rgba(243, 215, 57, 0);
                }
                100% { 
                    transform: scale(1); 
                    background: ${this.colors.dorado}; 
                    box-shadow: 0 0 0 0 rgba(243, 215, 57, 0);
                }
            }

            .btn-loading {
                opacity: 0.8;
                pointer-events: none;
                background: ${this.colors.azulMarino} !important;
                color: ${this.colors.dorado} !important;
            }

            .btn-success {
                background: #27ae60 !important;
                color: white !important;
                transform: scale(1.05);
                transition: all 0.3s ease;
                box-shadow: ${this.colors.sombraHover};
            }

            .btn-error {
                background: #e74c3c !important;
                color: white !important;
                transform: scale(0.95);
                box-shadow: ${this.colors.sombra};
            }

            .loading-spinner {
                animation: modestaPySpin 1s linear infinite;
                color: ${this.colors.dorado};
            }

            @keyframes modestaPySpin {
                from { transform: rotate(0deg); }
                to { transform: rotate(360deg); }
            }

            /* Contador del carrito con estilo MODESTA_PY */
            .cart-counter,
            .cart-count,
            #cartItemCount,
            .nav-link .cart-badge {
                background: ${this.colors.dorado} !important;
                color: ${this.colors.azulMarino} !important;
                font-size: 0.7rem !important;
                font-weight: 700 !important;
                padding: 0.3rem 0.6rem !important;
                border-radius: 12px !important;
                margin-left: 0.5rem !important;
                min-width: 24px !important;
                height: 24px !important;
                text-align: center !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                box-shadow: ${this.colors.sombra};
                border: 2px solid ${this.colors.azulMarino};
                position: relative;
                top: -2px;
            }

            /* Notificaciones toast con estilo MODESTA_PY */
            .modesta-py-notification {
                position: fixed;
                top: 20px;
                right: 20px;
                background: ${this.colors.blanco};
                border-radius: 15px;
                padding: 1rem 1.5rem;
                box-shadow: ${this.colors.sombraHover};
                z-index: 9999;
                transform: translateX(100%);
                opacity: 0;
                transition: all 0.4s ease;
                font-family: Arial, sans-serif;
                font-weight: 600;
                color: ${this.colors.azulMarino};
                max-width: 350px;
                border-left: 4px solid ${this.colors.dorado};
            }

            .modesta-py-notification.show {
                transform: translateX(0);
                opacity: 1;
            }

            .modesta-py-notification.success {
                border-left-color: #27ae60;
            }

            .modesta-py-notification.error {
                border-left-color: #e74c3c;
            }

            .modesta-py-notification.warning {
                border-left-color: #f39c12;
            }

            .notification-close {
                background: none;
                border: none;
                font-size: 1.2rem;
                cursor: pointer;
                color: ${this.colors.azulMarino};
                opacity: 0.7;
                margin-left: 1rem;
                padding: 0;
                width: 20px;
                height: 20px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 50%;
                transition: all 0.3s ease;
            }

            .notification-close:hover {
                opacity: 1;
                background: #e74c3c;
                color: white;
                transform: scale(1.1);
            }

            /* Efectos para botones de productos con estilo MODESTA_PY */
            .product-btn.btn-loading {
                background: linear-gradient(45deg, ${this.colors.azulMarino}, ${this.colors.dorado}) !important;
                color: white !important;
            }

            .product-btn.btn-success {
                background: #27ae60 !important;
                box-shadow: 0 8px 25px rgba(39, 174, 96, 0.3);
                border-color: #27ae60 !important;
            }

            .product-btn.btn-error {
                background: #e74c3c !important;
                box-shadow: 0 8px 25px rgba(231, 76, 60, 0.3);
                border-color: #e74c3c !important;
            }

            /* Animación para el enlace del carrito */
            .nav-link.cart-updated {
                animation: cartLinkPulse 0.8s ease-out;
            }

            @keyframes cartLinkPulse {
                0% { color: ${this.colors.azulMarino}; }
                50% { color: ${this.colors.dorado}; transform: scale(1.1); }
                100% { color: ${this.colors.azulMarino}; }
            }
        `;
        
        document.head.appendChild(styles);
    }

    // ✅ Cargar carrito desde sesión PHP
    loadCartFromSession() {
        if (window.location.pathname.includes('carrito.php')) {
            return;
        }
        this.syncCartCount();
    }

    // ✅ Sincronizar contador del carrito
    async syncCartCount() {
        try {
            const response = await fetch(this.endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=ajax&operation=get_totals'
            });

            const text = await response.text();
            const data = JSON.parse(text);
            
            if (data.success) {
                this.updateCartCounter(data.items);
                this.cart = data.cart || {};
            }
        } catch (error) {
            console.error('Error sincronizando carrito MODESTA_PY:', error);
        }
    }

    // ✅ Actualizar contador visual con estilo MODESTA_PY
    updateCartCounter(count) {
        // Buscar el enlace del carrito en la navegación
        const cartLink = document.querySelector('a[href*="carrito.php"], a[href="carrito.php"]');
        
        if (cartLink) {
            // Buscar badge existente o crear uno nuevo
            let cartBadge = cartLink.querySelector('.cart-badge, .cart-count, .cart-counter');
            
            if (!cartBadge) {
                cartBadge = document.createElement('span');
                cartBadge.className = 'cart-badge';
                cartLink.appendChild(cartBadge);
            }
            
            if (count > 0) {
                cartBadge.textContent = count;
                cartBadge.style.display = 'inline-flex';
                cartBadge.style.opacity = '1';
                
                // Animación con colores MODESTA_PY
                cartBadge.classList.add('cart-pulse');
                cartLink.classList.add('cart-updated');
                
                setTimeout(() => {
                    cartBadge.classList.remove('cart-pulse');
                    cartLink.classList.remove('cart-updated');
                }, 800);
            } else {
                cartBadge.style.display = 'none';
            }
        }

        // También actualizar otros contadores si existen
        const otherCounters = document.querySelectorAll('#items-count, .items-count, #cartItemCount');
        otherCounters.forEach(el => {
            if (el) el.textContent = count;
        });
    }

    // ✅ Agregar al carrito con feedback visual MODESTA_PY
    async addToCart(productId, quantity = 1, buttonElement = null) {
        if (!productId || productId <= 0) {
            this.showNotification('❌ Producto inválido', 'error');
            return { success: false };
        }

        if (!quantity || quantity <= 0) {
            this.showNotification('❌ Cantidad inválida', 'error');
            return { success: false };
        }

        if (buttonElement) {
            this.animateButton(buttonElement, 'loading');
        }

        try {
            const response = await fetch(this.endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=ajax&operation=add&producto_id=${productId}&cantidad=${quantity}`
            });

            const text = await response.text();
            const data = JSON.parse(text);

            if (data.success) {
                await this.syncCartCount();
                this.showNotification(data.message || '✅ Producto agregado al carrito', 'success');
                
                if (buttonElement) {
                    this.animateButton(buttonElement, 'success');
                }

                this.dispatchCartEvent('productAdded', {
                    productId,
                    quantity,
                    totalItems: data.cart_count
                });

            } else {
                this.showNotification(data.message || '❌ Error al agregar producto', 'error');
                
                if (buttonElement) {
                    this.animateButton(buttonElement, 'error');
                }
            }

            return data;

        } catch (error) {
            console.error('Error agregando al carrito:', error);
            this.showNotification('❌ Error de conexión', 'error');
            
            if (buttonElement) {
                this.animateButton(buttonElement, 'error');
            }
            
            return { success: false, message: 'Error de conexión' };
        }
    }

    // ✅ Animaciones de botón con colores MODESTA_PY
    animateButton(button, state = 'loading') {
        if (!button) return;
        
        const originalHTML = button.dataset.originalHTML || button.innerHTML;
        button.dataset.originalHTML = originalHTML;
        
        button.classList.remove('btn-loading', 'btn-success', 'btn-error');
        
        switch (state) {
            case 'loading':
                button.classList.add('btn-loading', 'product-btn');
                button.innerHTML = '<span class="loading-spinner">⏳</span> Agregando...';
                button.disabled = true;
                break;
                
            case 'success':
                button.classList.add('btn-success', 'product-btn');
                button.innerHTML = '<span class="success-icon">✅</span> ¡Agregado!';
                button.disabled = false;
                
                setTimeout(() => {
                    button.classList.remove('btn-success', 'product-btn');
                    button.innerHTML = originalHTML;
                }, 2500);
                break;
                
            case 'error':
                button.classList.add('btn-error', 'product-btn');
                button.innerHTML = '<span class="error-icon">❌</span> Error';
                button.disabled = false;
                
                setTimeout(() => {
                    button.classList.remove('btn-error', 'product-btn');
                    button.innerHTML = originalHTML;
                }, 2500);
                break;
        }
    }

    // ✅ Sistema de notificaciones con estilo MODESTA_PY
    showNotification(message, type = 'success') {
        // Usar SweetAlert2 si está disponible
        if (typeof Swal !== 'undefined') {
            const icons = {
                success: 'success',
                error: 'error',
                warning: 'warning',
                info: 'info'
            };
            
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icons[type] || 'info',
                title: message,
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                background: this.colors.blanco,
                color: this.colors.azulMarino
            });
            return;
        }
        
        // Fallback: notificación custom con estilo MODESTA_PY
        this.showCustomNotification(message, type);
    }

    showCustomNotification(message, type) {
        // Remover notificaciones existentes
        document.querySelectorAll('.modesta-py-notification').forEach(n => n.remove());
        
        const notification = document.createElement('div');
        notification.className = `modesta-py-notification ${type}`;
        
        const icons = {
            success: '✅',
            error: '❌',
            info: 'ℹ️',
            warning: '⚠️'
        };
        
        notification.innerHTML = `
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <span style="font-size: 1.2rem;">${icons[type] || 'ℹ️'}</span>
                <span style="flex: 1;">${message}</span>
                <button class="notification-close" onclick="this.parentElement.parentElement.remove()">×</button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Animar entrada
        setTimeout(() => {
            notification.classList.add('show');
        }, 100);
        
        // Remover automáticamente
        setTimeout(() => {
            if (notification.parentElement) {
                notification.classList.remove('show');
                setTimeout(() => notification.remove(), 400);
            }
        }, 4000);
    }

    // ✅ Timer de sincronización automática
    startSyncTimer() {
        this.updateInterval = setInterval(() => {
            if (document.hasFocus()) {
                this.syncCartCount();
            }
        }, 30000);
    }

    // ✅ Event listeners mejorados
    setupEventListeners() {
        window.addEventListener('focus', () => {
            this.syncCartCount();
        });

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                this.syncCartCount();
            }
        });

        window.addEventListener('beforeunload', () => {
            if (this.updateInterval) {
                clearInterval(this.updateInterval);
            }
        });
    }

    // ✅ Sistema de eventos custom
    dispatchCartEvent(eventName, data) {
        const event = new CustomEvent(`modesta-py:cart:${eventName}`, {
            detail: data,
            bubbles: true
        });
        document.dispatchEvent(event);
    }

    // ✅ Actualizar display completo del carrito
    async updateCartDisplay() {
        const totals = await this.getCartTotals();
        
        if (totals.success) {
            this.updateCartCounter(totals.items);
            
            const totalDisplays = document.querySelectorAll('#total-display, .total-display');
            totalDisplays.forEach(el => {
                if (el) el.textContent = totals.total_formatted;
            });
        }
    }

    // Obtener totales del carrito
    async getCartTotals() {
        try {
            const response = await fetch(this.endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=ajax&operation=get_totals'
            });

            const text = await response.text();
            return JSON.parse(text);
        } catch (error) {
            console.error('Error obteniendo totales:', error);
            return { success: false, total: 0, items: 0 };
        }
    }

    // Métodos adicionales para compatibilidad con el carrito existente
    async updateQuantity(productId, quantity) {
        if (quantity <= 0) {
            return this.removeFromCart(productId);
        }

        try {
            const response = await fetch(this.endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=ajax&operation=update&producto_id=${productId}&cantidad=${quantity}`
            });

            const text = await response.text();
            const data = JSON.parse(text);

            if (data.success) {
                this.cart[productId] = quantity;
                await this.syncCartCount();
            }

            this.showNotification(data.message, data.success ? 'success' : 'error');
            return data;
        } catch (error) {
            console.error('Error actualizando cantidad:', error);
            this.showNotification('Error al actualizar cantidad', 'error');
            return { success: false };
        }
    }

    async removeFromCart(productId) {
        try {
            const response = await fetch(this.endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=ajax&operation=remove&producto_id=${productId}`
            });

            const text = await response.text();
            const data = JSON.parse(text);

            if (data.success) {
                delete this.cart[productId];
                await this.syncCartCount();
            }

            this.showNotification(data.message, data.success ? 'success' : 'error');
            return data;
        } catch (error) {
            console.error('Error removiendo producto:', error);
            this.showNotification('Error al remover producto', 'error');
            return { success: false };
        }
    }

    async clearCart() {
        try {
            const response = await fetch(this.endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=ajax&operation=clear'
            });

            const text = await response.text();
            const data = JSON.parse(text);

            if (data.success) {
                this.cart = {};
                await this.syncCartCount();
            }

            this.showNotification(data.message, data.success ? 'success' : 'error');
            return data;
        } catch (error) {
            console.error('Error vaciando carrito:', error);
            this.showNotification('Error al vaciar carrito', 'error');
            return { success: false };
        }
    }

    // Métodos de utilidad
    getTotalItems() {
        return Object.values(this.cart).reduce((total, qty) => total + qty, 0);
    }

    isInCart(productId) {
        return this.cart.hasOwnProperty(productId);
    }

    getProductQuantity(productId) {
        return this.cart[productId] || 0;
    }
}

// ✅ Funciones globales para MODESTA_PY
let cartManagerModestaPy;

// Función principal para agregar al carrito
async function agregarAlCarrito(productoId, cantidad = 1, buttonElement = null) {
    if (!cartManagerModestaPy) {
        cartManagerModestaPy = new CartManagerModestaPy();
    }
    
    if (!buttonElement && event) {
        buttonElement = event.target.closest('button');
    }
    
    return await cartManagerModestaPy.addToCart(productoId, cantidad, buttonElement);
}

// Funciones para la página del carrito
function updateQuantity(productId, change) {
    if (!cartManagerModestaPy) {
        cartManagerModestaPy = new CartManagerModestaPy();
    }
    
    const input = document.querySelector(`#product-${productId} .qty-input`);
    if (input) {
        const currentQty = parseInt(input.value);
        const newQty = Math.max(1, currentQty + change);
        
        if (newQty !== currentQty) {
            input.value = newQty;
            setQuantity(productId, newQty);
        }
    }
}

function setQuantity(productId, quantity) {
    if (!cartManagerModestaPy) {
        cartManagerModestaPy = new CartManagerModestaPy();
    }
    
    quantity = Math.max(1, parseInt(quantity));
    cartManagerModestaPy.updateQuantity(productId, quantity);
}

function removeProduct(productId) {
    if (!cartManagerModestaPy) {
        cartManagerModestaPy = new CartManagerModestaPy();
    }
    
    cartManagerModestaPy.removeFromCart(productId);
}

function clearCart() {
    if (!cartManagerModestaPy) {
        cartManagerModestaPy = new CartManagerModestaPy();
    }
    
    cartManagerModestaPy.clearCart();
}

// ✅ Inicialización automática para MODESTA_PY
document.addEventListener('DOMContentLoaded', function() {
    cartManagerModestaPy = new CartManagerModestaPy();
    
    // Event listeners para eventos de carrito
    document.addEventListener('modesta-py:cart:productAdded', function(e) {
        console.log('🛒 Producto agregado MODESTA_PY:', e.detail);
    });
    
    console.log('🛒 Sistema de carrito MODESTA_PY sincronizado iniciado');
});

// Exportar para uso en otros scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = CartManagerModestaPy;
} else {
    window.CartManagerModestaPy = CartManagerModestaPy;
    window.agregarAlCarrito = agregarAlCarrito;
}

console.log('🛒 Cart Manager MODESTA_PY cargado con paleta de colores original');