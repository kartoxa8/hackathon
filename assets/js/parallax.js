// Параллакс эффект с движущимися точками

class ParallaxDots {
    constructor(canvasId) {
        this.canvas = document.getElementById(canvasId);
        if (!this.canvas) return;
        
        this.ctx = this.canvas.getContext('2d');
        this.dots = [];
        this.mouse = { x: 0, y: 0 };
        this.dotCount = 100;
        this.time = 0;
        
        this.init();
        this.animate();
        this.addEventListeners();
    }
    
    init() {
        this.resize();
        this.createDots();
    }
    
    resize() {
        this.canvas.width = window.innerWidth;
        this.canvas.height = window.innerHeight;
    }
    
    createDots() {
        this.dots = [];
        for (let i = 0; i < this.dotCount; i++) {
            const x = Math.random() * this.canvas.width;
            const y = Math.random() * this.canvas.height;
            this.dots.push({
                x: x,
                y: y,
                size: Math.random() * 3 + 1,
                baseX: x,
                baseY: y,
                density: (Math.random() * 30) + 10,
                opacity: Math.random() * 0.5 + 0.3,
                // Параметры для автоматического движения
                speedX: (Math.random() - 0.5) * 0.3,
                speedY: (Math.random() - 0.5) * 0.3,
                waveSpeed: Math.random() * 0.02 + 0.01,
                waveAmplitude: Math.random() * 30 + 20,
                phase: Math.random() * Math.PI * 2,
                layer: Math.random() // глубина для параллакс эффекта
            });
        }
    }
    
    addEventListeners() {
        window.addEventListener('resize', () => {
            this.resize();
            this.createDots();
        });
        
        window.addEventListener('mousemove', (e) => {
            this.mouse.x = e.clientX;
            this.mouse.y = e.clientY;
        });
    }
    
    drawDots() {
        this.dots.forEach(dot => {
            // 1. Автоматическое волновое движение
            const waveX = Math.sin(this.time * dot.waveSpeed + dot.phase) * dot.waveAmplitude;
            const waveY = Math.cos(this.time * dot.waveSpeed + dot.phase) * dot.waveAmplitude;
            
            // 2. Постоянный дрейф
            dot.baseX += dot.speedX;
            dot.baseY += dot.speedY;
            
            // Отражение от границ
            if (dot.baseX < 0 || dot.baseX > this.canvas.width) dot.speedX *= -1;
            if (dot.baseY < 0 || dot.baseY > this.canvas.height) dot.speedY *= -1;
            
            // 3. Целевая позиция с волнами
            let targetX = dot.baseX + waveX;
            let targetY = dot.baseY + waveY;
            
            // 4. Взаимодействие с курсором (параллакс эффект)
            const dx = this.mouse.x - dot.x;
            const dy = this.mouse.y - dot.y;
            const distance = Math.sqrt(dx * dx + dy * dy);
            const maxDistance = 200;
            
            if (distance < maxDistance) {
                const force = (maxDistance - distance) / maxDistance;
                const angle = Math.atan2(dy, dx);
                // Точки разных слоев двигаются с разной силой
                const layerMultiplier = dot.layer * 0.5 + 0.5;
                const moveX = Math.cos(angle) * force * dot.density * -1 * layerMultiplier;
                const moveY = Math.sin(angle) * force * dot.density * -1 * layerMultiplier;
                
                targetX += moveX * 0.5;
                targetY += moveY * 0.5;
            }
            
            // 5. Плавное движение к целевой позиции
            const smoothness = 0.08;
            dot.x += (targetX - dot.x) * smoothness;
            dot.y += (targetY - dot.y) * smoothness;
            
            // 6. Пульсация размера и прозрачности
            const pulse = Math.sin(this.time * 0.02 + dot.phase) * 0.2 + 0.8;
            const currentSize = dot.size * pulse;
            const currentOpacity = dot.opacity * pulse;
            
            // Рисуем точку с эффектом свечения
            this.ctx.beginPath();
            this.ctx.arc(dot.x, dot.y, currentSize, 0, Math.PI * 2);
            
            // Градиентное свечение
            const gradient = this.ctx.createRadialGradient(dot.x, dot.y, 0, dot.x, dot.y, currentSize * 2);
            gradient.addColorStop(0, `rgba(16, 185, 129, ${currentOpacity * 0.8})`);
            gradient.addColorStop(0.5, `rgba(255, 255, 255, ${currentOpacity * 0.5})`);
            gradient.addColorStop(1, `rgba(16, 185, 129, 0)`);
            
            this.ctx.fillStyle = gradient;
            this.ctx.fill();
            
            // Основная точка
            this.ctx.beginPath();
            this.ctx.arc(dot.x, dot.y, currentSize, 0, Math.PI * 2);
            this.ctx.fillStyle = `rgba(255, 255, 255, ${currentOpacity})`;
            this.ctx.fill();
        });
    }
    
    connectDots() {
        for (let i = 0; i < this.dots.length; i++) {
            for (let j = i + 1; j < this.dots.length; j++) {
                const dx = this.dots[i].x - this.dots[j].x;
                const dy = this.dots[i].y - this.dots[j].y;
                const distance = Math.sqrt(dx * dx + dy * dy);
                const maxConnectionDistance = 150;
                
                if (distance < maxConnectionDistance) {
                    // Пульсирующие линии
                    const pulse = Math.sin(this.time * 0.03) * 0.5 + 0.5;
                    const baseOpacity = (1 - distance / maxConnectionDistance) * 0.2;
                    const opacity = baseOpacity * (0.5 + pulse * 0.5);
                    
                    // Градиент для линии
                    const gradient = this.ctx.createLinearGradient(
                        this.dots[i].x, this.dots[i].y,
                        this.dots[j].x, this.dots[j].y
                    );
                    gradient.addColorStop(0, `rgba(16, 185, 129, ${opacity * this.dots[i].opacity})`);
                    gradient.addColorStop(0.5, `rgba(59, 130, 246, ${opacity})`);
                    gradient.addColorStop(1, `rgba(16, 185, 129, ${opacity * this.dots[j].opacity})`);
                    
                    this.ctx.beginPath();
                    this.ctx.strokeStyle = gradient;
                    this.ctx.lineWidth = 1.5;
                    this.ctx.moveTo(this.dots[i].x, this.dots[i].y);
                    this.ctx.lineTo(this.dots[j].x, this.dots[j].y);
                    this.ctx.stroke();
                }
            }
        }
    }
    
    animate() {
        this.time += 1; // Увеличиваем счётчик времени для анимации
        
        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
        this.drawDots();
        this.connectDots();
        requestAnimationFrame(() => this.animate());
    }
}

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', () => {
    new ParallaxDots('parallax-canvas');
});
