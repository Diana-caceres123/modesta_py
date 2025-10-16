// admin-access.js - Acceso rápido al panel de administración
// Incluir este archivo en todas las páginas de la tienda

(function() {
    'use strict';
    
    // Variables de control
    let adminAccessEnabled = true;
    let keySequence = [];
    let isAdminModalOpen = false;
    
    // Función para mostrar notificación
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem 2rem;
            border-radius: 10px;
            color: white;
            font-weight: bold;
            z-index: 10000;
            animation: slideIn 0.3s ease;
            max-width: 300px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        `;
        
        switch(type) {
            case 'success':
                notification.style.background = 'linear-gradient(45deg, #4ECDC4, #44A08D)';
                break;
            case 'error':
                notification.style.background = 'linear-gradient(45deg, #FF6B6B, #FF5252)';
                break;
            case 'warning':
                notification.style.background = 'linear-gradient(45deg, #FFD93D, #FFCD02)';
                notification.style.color = '#333';
                break;
            default:
                notification.style.background = 'linear-gradient(45deg, #00304E, #2C5F7F)';
        }
        
        notification.innerHTML = message;
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => {
                if (document.body.contains(notification)) {
                    document.body.removeChild(notification);
                }
            }, 300);
        }, 3000);
    }
    
    // Función para crear el modal de acceso rápido
    function createAdminModal() {
        const modal = document.createElement('div');
        modal.id = 'admin-access-modal';
        modal.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            opacity: 0;
            transition: all 0.3s ease;
        `;
        
        const modalContent = document.createElement('div');
        modalContent.style.cssText = `
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            max-width: 400px;
            width: 90%;
            text-align: center;
            transform: scale(0.7);
            transition: all 0.3s ease;
        `;
        
        modalContent.innerHTML = `
            <div style="font-size: 3rem; margin-bottom: 1rem;">🛍️</div>
            <h2 style="color: #00304E; margin-bottom: 1rem; font-size: 1.8rem;">Panel de Administración</h2>
            <p style="color: #666; margin-bottom: 2rem;">¿Deseas acceder al panel de administración?</p>
            
            <div style="display: flex; gap: 1rem; justify-content: center;">
                <button id="admin-access-yes" style="
                    background: #00304E;
                    color: #FFD700;
                    border: none;
                    padding: 1rem 2rem;
                    border-radius: 10px;
                    font-weight: bold;
                    cursor: pointer;
                    transition: all 0.3s ease;
                ">Sí, ir al Admin</button>
                
                <button id="admin-access-no" style="
                    background: #E9ECEF;
                    color: #666;
                    border: none;
                    padding: 1rem 2rem;
                    border-radius: 10px;
                    font-weight: bold;
                    cursor: pointer;
                    transition: all 0.3s ease;
                ">Cancelar</button>
            </div>
            
            <div style="margin-top: 1.5rem; font-size: 0.9rem; color: #999;">
                <kbd style="background: #f8f9fa; padding: 0.2rem 0.4rem; border-radius: 3px; border: 1px solid #ddd;">Ctrl</kbd> + 
                <kbd style="background: #f8f9fa; padding: 0.2rem 0.4rem; border-radius: 3px; border: 1px solid #ddd;">A</kbd> 
                para acceso rápido
            </div>
        `;
        
        modal.appendChild(modalContent);
        document.body.appendChild(modal);
        
        // Animación de entrada
        setTimeout(() => {
            modal.style.opacity = '1';
            modalContent.style.transform = 'scale(1)';
        }, 10);
        
        // Event listeners
        document.getElementById('admin-access-yes').addEventListener('click', () => {
            window.location.href = 'admin/';
        });
        
        document.getElementById('admin-access-no').addEventListener('click', closeAdminModal);
        
        // Cerrar con ESC o click fuera
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeAdminModal();
        });
        
        return modal;
    }
    
    // Función para cerrar el modal
    function closeAdminModal() {
        const modal = document.getElementById('admin-access-modal');
        if (modal) {
            modal.style.opacity = '0';
            modal.querySelector('div').style.transform = 'scale(0.7)';
            setTimeout(() => {
                if (document.body.contains(modal)) {
                    document.body.removeChild(modal);
                }
                isAdminModalOpen = false;
            }, 300);
        }
    }
    
    // Función principal para mostrar acceso admin
    function showAdminAccess() {
        if (isAdminModalOpen) return;
        
        isAdminModalOpen = true;
        createAdminModal();
    }
    
    // Event listener para combinaciones de teclas
    document.addEventListener('keydown', function(e) {
        // Ctrl + A para acceso al admin
        if (e.ctrlKey && e.key.toLowerCase() === 'a') {
            e.preventDefault();
            showAdminAccess();
            return;
        }
        
        // ESC para cerrar modal si está abierto
        if (e.key === 'Escape' && isAdminModalOpen) {
            closeAdminModal();
            return;
        }
        
        // Secuencia secreta: "admin" (opcional)
        keySequence.push(e.key.toLowerCase());
        if (keySequence.length > 5) {
            keySequence = keySequence.slice(-5);
        }
        
        if (keySequence.join('') === 'admin') {
            showNotification('🔓 Acceso admin detectado', 'success');
            setTimeout(() => {
                showAdminAccess();
            }, 500);
            keySequence = [];
        }
    });
    
    // Crear botón flotante de admin (solo visible en hover)
    function createFloatingAdminButton() {
        const button = document.createElement('button');
        button.id = 'floating-admin-btn';
        button.innerHTML = '⚙️';
        button.title = 'Acceso Admin (Ctrl+A)';
        button.style.cssText = `
            position: fixed;
            bottom: 20px;
            left: 20px;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #00304E;
            color: #FFD700;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            transition: all 0.3s ease;
            z-index: 1000;
            opacity: 0.1;
        `;
        
        // Mostrar solo en hover
        button.addEventListener('mouseenter', () => {
            button.style.opacity = '1';
            button.style.transform = 'scale(1.1)';
        });
        
        button.addEventListener('mouseleave', () => {
            button.style.opacity = '0.1';
            button.style.transform = 'scale(1)';
        });
        
        button.addEventListener('click', showAdminAccess);
        
        document.body.appendChild(button);
    }
    
    // Crear indicador visual discreto para admins
    function createAdminIndicator() {
        const indicator = document.createElement('div');
        indicator.id = 'admin-indicator';
        indicator.innerHTML = '👑';
        indicator.title = 'Modo Admin Disponible';
        indicator.style.cssText = `
            position: fixed;
            top: 10px;
            right: 10px;
            font-size: 1.2rem;
            opacity: 0.3;
            z-index: 999;
            transition: all 0.3s ease;
            cursor: pointer;
        `;
        
        indicator.addEventListener('click', showAdminAccess);
        indicator.addEventListener('mouseenter', () => {
            indicator.style.opacity = '1';
            indicator.style.transform = 'scale(1.2)';
        });
        indicator.addEventListener('mouseleave', () => {
            indicator.style.opacity = '0.3';
            indicator.style.transform = 'scale(1)';
        });
        
        document.body.appendChild(indicator);
    }
    
    // Debug y comandos de consola
    function setupConsoleCommands() {
        window.adminAccess = {
            show: showAdminAccess,
            goToAdmin: () => window.location.href = 'admin/',
            enable: () => {
                adminAccessEnabled = true;
                showNotification('🔓 Acceso admin habilitado', 'success');
            },
            disable: () => {
                adminAccessEnabled = false;
                showNotification('🔒 Acceso admin deshabilitado', 'warning');
            },
            help: () => {
                console.log(`
🛍️ MODESTA - Comandos de Admin Disponibles:
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
📋 adminAccess.show()     - Mostrar modal de acceso
🏠 adminAccess.goToAdmin() - Ir directamente al admin
🔓 adminAccess.enable()   - Habilitar acceso admin
🔒 adminAccess.disable()  - Deshabilitar acceso admin
❓ adminAccess.help()     - Mostrar esta ayuda

⌨️  Atajos de Teclado:
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
Ctrl + A    - Acceso rápido al admin
ESC         - Cerrar modal admin
Escribir "admin" - Acceso secreto

🎯 Elementos Visuales:
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
👑 Indicador superior derecho (hover)
⚙️ Botón flotante inferior izquierdo (hover)
                `);
            }
        };
        
        // Mostrar comandos disponibles en consola
        console.log('%c🛍️ MODESTA Admin Access Loaded', 'color: #00304E; font-size: 16px; font-weight: bold;');
        console.log('%cEscribe adminAccess.help() para ver comandos disponibles', 'color: #666;');
        console.log('%cCtrl + A para acceso rápido', 'color: #4ECDC4;');
    }
    
    // Detectar si estamos en página de admin
    function isAdminPage() {
        return window.location.pathname.includes('admin');
    }
    
    // Agregar estilos CSS para animaciones
    function addAnimationStyles() {
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOut {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
            @keyframes pulse {
                0%, 100% { transform: scale(1); }
                50% { transform: scale(1.05); }
            }
        `;
        document.head.appendChild(style);
    }
    
    // Inicialización cuando el DOM esté listo
    function initialize() {
        if (!adminAccessEnabled) return;
        
        // No mostrar elementos en páginas de admin
        if (isAdminPage()) return;
        
        addAnimationStyles();
        createFloatingAdminButton();
        createAdminIndicator();
        setupConsoleCommands();
        
        // Mensaje de bienvenida discreto
        setTimeout(() => {
            console.log('%c🔑 Admin access ready - Press Ctrl+A', 'color: #FFD700; background: #00304E; padding: 5px; border-radius: 3px;');
        }, 1000);
    }
    
    // Ejecutar cuando el DOM esté listo
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize);
    } else {
        initialize();
    }
    
    // Exponer función global para uso externo
    window.showAdminAccess = showAdminAccess;
    
})();