/* ===========================================
   SISTEMA DE CARREGAMENTO ÚNICO DO PROJETO
   =========================================== */

class UnifiedLoadingScreen {
    constructor() {
        this.isVisible = false;
        this.loadingElement = null;
        this.messageElement = null;
    }


    // Mostrar tela de carregamento
    show(message = 'Carregando...') {
        if (this.isVisible) return;
        
        this.loadingElement = document.getElementById('loadingScreen');
        this.messageElement = document.getElementById('loadingMessage');
        
        if (this.loadingElement) {
            this.loadingElement.classList.remove('fade-out');
            this.loadingElement.style.display = 'flex';
            this.loadingElement.style.opacity = '1';
            this.loadingElement.style.visibility = 'visible';
            this.isVisible = true;
            
            if (this.messageElement && message) {
                this.messageElement.textContent = message;
            }
        }
    }

    // Esconder tela de carregamento
    hide() {
        if (!this.isVisible) return;
        
        this.loadingElement = document.getElementById('loadingScreen');
        
        if (this.loadingElement) {
            this.loadingElement.classList.add('fade-out');
            
            setTimeout(() => {
                this.loadingElement.style.display = 'none';
                this.isVisible = false;
            }, 500);
        }
    }

    // Atualizar mensagem
    updateMessage(message) {
        if (this.messageElement) {
            this.messageElement.textContent = message;
        }
    }



}

// Make sure loading screen is hidden by default
document.addEventListener('DOMContentLoaded', function() {
    const loadingScreen = document.getElementById('loadingScreen');
    if (loadingScreen) {
        loadingScreen.style.display = 'none';
    }
});
