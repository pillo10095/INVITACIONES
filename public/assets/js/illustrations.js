/**
 * Illustrations Canvas — Generative Art for Invitation Templates
 * sasinvitacion - Digital Invitations SaaS
 * 
 * Cada categoría tiene su propio "motor visual" que dibuja arte generativo
 * hermoso, performante y temáticamente coherente.
 */

(function() {
    'use strict';

    // ============================================
    // CONFIGURACIÓN GLOBAL
    // ============================================
    const CONFIG = {
        // Dimensiones del canvas (aspect ratio 9:16 para móvil)
        width: 360,
        height: 640,
        // DPR para pantallas retina
        dpr: window.devicePixelRatio || 1,
        // FPS objetivo
        targetFPS: 30,
        // Reducir movimiento
        prefersReducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches
    };

    // Paletas por categoría (coherentes con el diseño)
    const PALETTES = {
        boda: {
            bg: ['#FAF7F2', '#F5F0E8', '#E8E4DD'],
            primary: '#B8860B',
            primaryLight: '#D4A843',
            accent: '#E8C56D',
            text: '#1C1917',
            secondary: '#6B7280'
        },
        xv_anos: {
            bg: ['#1C1917', '#2D2A27', '#1C1917'],
            primary: '#B8860B',
            primaryLight: '#FFD700',
            accent: '#FFD700',
            text: '#FAF7F2',
            secondary: '#D4A843'
        },
        bautizo: {
            bg: ['#F0F8FF', '#E8F4FD', '#DCEBF8'],
            primary: '#7AB8E8',
            primaryLight: '#C0E0F5',
            accent: '#A8D0F0',
            text: '#1A2A3A',
            secondary: '#38BDF8'
        },
        infantil: {
            bg: ['#F5FFF5', '#ECF8EC', '#E0F0E0'],
            primary: '#8FD49C',
            primaryLight: '#A8E8C0',
            accent: '#B8E8C8',
            text: '#1A2A1A',
            secondary: '#6EE7B7'
        },
        otro: {
            bg: ['#FAF7F2', '#E8E4DD'],
            primary: '#B8860B',
            primaryLight: '#D4A843',
            accent: '#E8C56D',
            text: '#1C1917',
            secondary: '#6B7280'
        }
    };

    // ============================================
    // UTILIDADES CANVAS
    // ============================================
    const Utils = {
        // Interpolación lineal
        lerp(a, b, t) { return a + (b - a) * t; },
        
        // Interpolación de color hex
        lerpColor(c1, c2, t) {
            const rgb1 = this.hexToRgb(c1);
            const rgb2 = this.hexToRgb(c2);
            if (!rgb1 || !rgb2) return c1;
            const r = Math.round(this.lerp(rgb1.r, rgb2.r, t));
            const g = Math.round(this.lerp(rgb1.g, rgb2.g, t));
            const b = Math.round(this.lerp(rgb1.b, rgb2.b, t));
            return `rgb(${r},${g},${b})`;
        },
        
        hexToRgb(hex) {
            const m = hex.match(/^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i);
            return m ? { r: parseInt(m[1], 16), g: parseInt(m[2], 16), b: parseInt(m[3], 16) } : null;
        },
        
        // Gradiente vertical
        createVerticalGradient(ctx, colors, width, height) {
            const grad = ctx.createLinearGradient(0, 0, 0, height);
            colors.forEach((c, i) => grad.addColorStop(i / (colors.length - 1), c));
            return grad;
        },
        
        // Gradiente radial
        createRadialGradient(ctx, x, y, r, colors) {
            const grad = ctx.createRadialGradient(x, y, 0, x, y, r);
            colors.forEach((c, i) => grad.addColorStop(i / (colors.length - 1), c));
            return grad;
        },
        
        // Dibujar rectángulo redondeado
        roundRect(ctx, x, y, w, h, r) {
            const radius = Math.min(r, w / 2, h / 2);
            ctx.beginPath();
            ctx.moveTo(x + radius, y);
            ctx.lineTo(x + w - radius, y);
            ctx.quadraticCurveTo(x + w, y, x + w, y + radius);
            ctx.lineTo(x + w, y + h - radius);
            ctx.quadraticCurveTo(x + w, y + h, x + w - radius, y + h);
            ctx.lineTo(x + radius, y + h);
            ctx.quadraticCurveTo(x, y + h, x, y + h - radius);
            ctx.lineTo(x, y + radius);
            ctx.quadraticCurveTo(x, y, x + radius, y);
            ctx.closePath();
            return ctx;
        },
        
        // Ruido Perlin simple (para texturas orgánicas)
        noise2D(x, y, seed = 0) {
            const n = Math.sin(x * 12.9898 + y * 78.233 + seed) * 43758.5453;
            return n - Math.floor(n);
        },
        
        // Valor de ruido suavizado
        smoothNoise(x, y, scale = 1, seed = 0) {
            const xs = x / scale;
            const ys = y / scale;
            const xi = Math.floor(xs);
            const yi = Math.floor(ys);
            const xf = xs - xi;
            const yf = ys - yi;
            
            const n00 = this.noise2D(xi, yi, seed);
            const n10 = this.noise2D(xi + 1, yi, seed);
            const n01 = this.noise2D(xi, yi + 1, seed);
            const n11 = this.noise2D(xi + 1, yi + 1, seed);
            
            const u = xf * xf * (3 - 2 * xf);
            const v = yf * yf * (3 - 2 * yf);
            
            return this.lerp(this.lerp(n00, n10, u), this.lerp(n01, n11, u), v);
        },
        
        // FBM (Fractal Brownian Motion) para texturas ricas
        fbm(x, y, octaves = 4, scale = 100, seed = 0) {
            let value = 0;
            let amplitude = 1;
            let frequency = 1;
            let maxValue = 0;
            
            for (let i = 0; i < octaves; i++) {
                value += amplitude * this.smoothNoise(x * frequency, y * frequency, scale, seed + i * 100);
                maxValue += amplitude;
                amplitude *= 0.5;
                frequency *= 2;
            }
            
            return value / maxValue;
        }
    };

    // ============================================
    // SISTEMA DE PARTÍCULAS BASE
    // ============================================
    class ParticleSystem {
        constructor(canvas, palette, options = {}) {
            this.canvas = canvas;
            this.ctx = canvas.getContext('2d');
            this.palette = palette;
            this.particles = [];
            this.time = 0;
            this.options = {
                count: options.count || 30,
                speed: options.speed || 0.3,
                sizeRange: options.sizeRange || [1, 3],
                opacityRange: options.opacityRange || [0.1, 0.4],
                ...options
            };
            this.init();
        }
        
        init() {
            this.particles = [];
            for (let i = 0; i < this.options.count; i++) {
                this.particles.push(this.createParticle());
            }
        }
        
        createParticle() {
            return {
                x: Math.random() * this.canvas.width,
                y: Math.random() * this.canvas.height,
                vx: (Math.random() - 0.5) * this.options.speed,
                vy: (Math.random() - 0.5) * this.options.speed,
                size: Utils.lerp(this.options.sizeRange[0], this.options.sizeRange[1], Math.random()),
                opacity: Utils.lerp(this.options.opacityRange[0], this.options.opacityRange[1], Math.random()),
                phase: Math.random() * Math.PI * 2,
                color: this.palette.primary
            };
        }
        
        update(dt) {
            this.time += dt;
            
            this.particles.forEach(p => {
                // Movimiento base
                p.x += p.vx * dt * 60;
                p.y += p.vy * dt * 60;
                
                // Ondulación suave
                p.x += Math.sin(this.time * 0.5 + p.phase) * 0.1;
                p.y += Math.cos(this.time * 0.3 + p.phase) * 0.1;
                
                // Wrap around
                if (p.x < -10) p.x = this.canvas.width + 10;
                if (p.x > this.canvas.width + 10) p.x = -10;
                if (p.y < -10) p.y = this.canvas.height + 10;
                if (p.y > this.canvas.height + 10) p.y = -10;
            });
        }
        
        render() {
            this.particles.forEach(p => {
                this.ctx.save();
                this.ctx.globalAlpha = p.opacity;
                this.ctx.fillStyle = p.color;
                this.ctx.beginPath();
                this.ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2);
                this.ctx.fill();
                this.ctx.restore();
            });
        }
    }

    // ============================================
    // MOTORES VISUALES POR CATEGORÍA
    // ============================================

    // --- BODAS: Elegancia, oro, geometría suave ---
    class BodaEngine {
        constructor(canvas, palette) {
            this.canvas = canvas;
            this.ctx = canvas.getContext('2d');
            this.palette = palette;
            this.time = 0;
            this.rings = this.createRings();
            this.sparkles = this.createSparkles();
            this.grainTexture = this.createGrainTexture();
        }
        
        createRings() {
            const rings = [];
            const centerX = this.canvas.width / 2;
            const centerY = this.canvas.height * 0.45;
            
            for (let i = 0; i < 5; i++) {
                rings.push({
                    baseRadius: 30 + i * 25,
                    radius: 30 + i * 25,
                    phase: i * 0.8,
                    speed: 0.15 + i * 0.03,
                    opacity: 0.15 - i * 0.02,
                    lineWidth: 1.5 - i * 0.2,
                    color: this.palette.primaryLight
                });
            }
            return rings;
        }
        
        createSparkles() {
            const sparkles = [];
            for (let i = 0; i < 20; i++) {
                sparkles.push({
                    x: Math.random() * this.canvas.width,
                    y: Math.random() * this.canvas.height * 0.6,
                    size: Math.random() * 1.5 + 0.5,
                    opacity: Math.random() * 0.5 + 0.2,
                    twinklePhase: Math.random() * Math.PI * 2,
                    twinkleSpeed: Math.random() * 2 + 1,
                    color: Math.random() > 0.5 ? this.palette.primary : this.palette.primaryLight
                });
            }
            return sparkles;
        }
        
        createGrainTexture() {
            // Textura de grano sutil para fondo
            const size = 200;
            const canvas = document.createElement('canvas');
            canvas.width = size;
            canvas.height = size;
            const ctx = canvas.getContext('2d');
            const imgData = ctx.createImageData(size, size);
            const data = imgData.data;
            
            for (let i = 0; i < data.length; i += 4) {
                const noise = (Math.random() - 0.5) * 20;
                data[i] = data[i + 1] = data[i + 2] = 128 + noise;
                data[i + 3] = 8; // Muy sutil
            }
            ctx.putImageData(imgData, 0, 0);
            return canvas;
        }
        
        update(dt) {
            this.time += dt;
            
            // Actualizar anillos pulsantes
            this.rings.forEach(ring => {
                ring.radius = ring.baseRadius + Math.sin(this.time * ring.speed + ring.phase) * 4;
            });
            
            // Actualizar destellos
            this.sparkles.forEach(s => {
                s.opacity = 0.2 + Math.sin(this.time * s.twinkleSpeed + s.twinklePhase) * 0.3;
            });
        }
        
        render() {
            const { ctx, canvas, palette, time } = this;
            const w = canvas.width;
            const h = canvas.height;
            const cx = w / 2;
            const cy = h * 0.45;
            
            // 1. Fondo con gradiente elegante
            const bgGrad = Utils.createVerticalGradient(ctx, palette.bg, w, h);
            ctx.fillStyle = bgGrad;
            ctx.fillRect(0, 0, w, h);
            
            // 2. Textura de grano sutil (overlay)
            if (!CONFIG.prefersReducedMotion) {
                ctx.save();
                ctx.globalAlpha = 0.03;
                const pattern = ctx.createPattern(this.grainTexture, 'repeat');
                ctx.fillStyle = pattern;
                ctx.fillRect(0, 0, w, h);
                ctx.restore();
            }
            
            // 3. Glow central radial suave
            const glowGrad = Utils.createRadialGradient(ctx, cx, cy, 200, [
                Utils.lerpColor(palette.bg[0], palette.primary, 0.08),
                Utils.lerpColor(palette.bg[0], palette.primary, 0.02),
                palette.bg[0]
            ]);
            ctx.fillStyle = glowGrad;
            ctx.fillRect(0, 0, w, h);
            
            // 4. Anillos concéntricos animados (símbolo de alianza)
            this.rings.forEach(ring => {
                ctx.save();
                ctx.strokeStyle = ring.color;
                ctx.lineWidth = ring.lineWidth;
                ctx.globalAlpha = ring.opacity;
                ctx.setLineDash([8, 4]);
                ctx.lineDashOffset = -time * 10;
                ctx.beginPath();
                ctx.arc(cx, cy, ring.radius, 0, Math.PI * 2);
                ctx.stroke();
                ctx.restore();
            });
            
            // 5. Anillo principal dorado (más visible)
            ctx.save();
            ctx.strokeStyle = palette.primary;
            ctx.lineWidth = 2;
            ctx.globalAlpha = 0.6;
            ctx.beginPath();
            ctx.arc(cx, cy, 50, 0, Math.PI * 2);
            ctx.stroke();
            ctx.restore();
            
            // 6. Anillo secundario punteado
            ctx.save();
            ctx.strokeStyle = palette.primaryLight;
            ctx.lineWidth = 1;
            ctx.globalAlpha = 0.4;
            ctx.setLineDash([4, 6]);
            ctx.lineDashOffset = time * 5;
            ctx.beginPath();
            ctx.arc(cx, cy, 65, 0, Math.PI * 2);
            ctx.stroke();
            ctx.restore();
            
            // 7. Elemento central: anillo de boda
            ctx.save();
            ctx.font = 'bold 48px Georgia, serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = palette.primary;
            ctx.shadowColor = palette.primary;
            ctx.shadowBlur = 15;
            ctx.fillText('💍', cx, cy);
            ctx.restore();
            
            // 8. Texto decorativo superior
            ctx.save();
            ctx.font = '500 28px Georgia, serif';
            ctx.textAlign = 'center';
            ctx.fillStyle = palette.text;
            ctx.fillText('Elegancia Clásica', cx, 120);
            ctx.font = '16px Georgia, serif';
            ctx.fillStyle = palette.primary;
            ctx.fillText('Invitación de Boda', cx, 155);
            ctx.restore();
            
            // 9. Línea divisoria dorada
            ctx.save();
            ctx.strokeStyle = palette.primaryLight;
            ctx.lineWidth = 2;
            ctx.globalAlpha = 0.7;
            ctx.beginPath();
            ctx.moveTo(cx - 80, 180);
            ctx.lineTo(cx + 80, 180);
            ctx.stroke();
            ctx.restore();
            
            // 10. Detalle inferior: fecha y lugar
            ctx.save();
            ctx.font = '600 20px Georgia, serif';
            ctx.textAlign = 'center';
            ctx.fillStyle = palette.text;
            ctx.fillText('15 de Marzo, 2025', cx, 395);
            ctx.font = '15px Georgia, serif';
            ctx.fillStyle = palette.secondary;
            ctx.fillText('16:00 hrs • Hacienda Los Laureles', cx, 425);
            ctx.restore();
            
            // 11. Destellos flotantes
            this.sparkles.forEach(s => {
                ctx.save();
                ctx.globalAlpha = s.opacity;
                ctx.fillStyle = s.color;
                ctx.beginPath();
                ctx.arc(s.x, s.y, s.size, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();
            });
            
            // 12. Marco decorativo esquinas
            this.drawCornerOrnaments(ctx, palette);
        }
        
        drawCornerOrnaments(ctx, palette) {
            const w = this.canvas.width;
            const h = this.canvas.height;
            const margin = 24;
            const size = 40;
            
            ctx.save();
            ctx.strokeStyle = palette.primaryLight;
            ctx.lineWidth = 1.5;
            ctx.globalAlpha = 0.5;
            
            // 4 esquinas
            const corners = [
                { x: margin, y: margin },
                { x: w - margin, y: margin },
                { x: margin, y: h - margin },
                { x: w - margin, y: h - margin }
            ];
            
            corners.forEach(c => {
                ctx.beginPath();
                // L horizontal
                ctx.moveTo(c.x, c.y);
                ctx.lineTo(c.x + size, c.y);
                // L vertical
                ctx.moveTo(c.x, c.y);
                ctx.lineTo(c.x, c.y + size);
                ctx.stroke();
            });
            
            // Esquinas internas (doble marco)
            ctx.lineWidth = 1;
            ctx.globalAlpha = 0.3;
            const innerMargin = 36;
            const innerSize = 30;
            
            corners.forEach(c => {
                const x = c.x > w/2 ? c.x - (size - innerSize) : c.x + (size - innerSize);
                const y = c.y > h/2 ? c.y - (size - innerSize) : c.y + (size - innerSize);
                
                ctx.beginPath();
                ctx.moveTo(x, y);
                ctx.lineTo(x + (c.x > w/2 ? -innerSize : innerSize), y);
                ctx.moveTo(x, y);
                ctx.lineTo(x, y + (c.y > h/2 ? -innerSize : innerSize));
                ctx.stroke();
            });
            
            ctx.restore();
        }
    }

    // --- XV AÑOS: Brillo, neón dorado, energía ---
    class XVEngine {
        constructor(canvas, palette) {
            this.canvas = canvas;
            this.ctx = canvas.getContext('2d');
            this.palette = palette;
            this.time = 0;
            this.particles = this.createParticles();
            this.glowRings = this.createGlowRings();
            this.textGlowPhase = 0;
        }
        
        createParticles() {
            const particles = [];
            for (let i = 0; i < 50; i++) {
                particles.push({
                    x: Math.random() * this.canvas.width,
                    y: Math.random() * this.canvas.height,
                    vx: (Math.random() - 0.5) * 0.3,
                    vy: (Math.random() - 0.5) * 0.3 - 0.1, // Ligera deriva hacia arriba
                    size: Math.random() * 2 + 0.5,
                    opacity: Math.random() * 0.4 + 0.1,
                    color: Math.random() > 0.6 ? palette.primaryLight : 
                           (Math.random() > 0.3 ? palette.primary : '#FFD700'),
                    twinkle: Math.random() * Math.PI * 2,
                    life: Math.random() * 100 + 50
                });
            }
            return particles;
        }
        
        createGlowRings() {
            const rings = [];
            const cx = this.canvas.width / 2;
            const cy = this.canvas.height * 0.35;
            
            for (let i = 0; i < 4; i++) {
                rings.push({
                    radius: 80 + i * 30,
                    phase: i * 1.2,
                    speed: 0.08 + i * 0.02,
                    opacity: 0.08 - i * 0.015,
                    color: i % 2 === 0 ? palette.primary : palette.primaryLight
                });
            }
            return rings;
        }
        
        update(dt) {
            this.time += dt;
            this.textGlowPhase += dt * 2;
            
            // Actualizar partículas
            this.particles.forEach(p => {
                p.x += p.vx * dt * 60;
                p.y += p.vy * dt * 60;
                p.twinkle += dt * 3;
                
                // Respawn si sale de pantalla
                if (p.y < -10 || p.x < -10 || p.x > this.canvas.width + 10) {
                    p.x = Math.random() * this.canvas.width;
                    p.y = this.canvas.height + 10;
                    p.life = Math.random() * 100 + 50;
                }
            });
            
            // Actualizar anillos de brillo
            this.glowRings.forEach(r => {
                r.radius += Math.sin(this.time * r.speed + r.phase) * 0.5;
            });
        }
        
        render() {
            const { ctx, canvas, palette, time, particles, glowRings } = this;
            const w = canvas.width;
            const h = canvas.height;
            const cx = w / 2;
            const cy = h * 0.35;
            
            // 1. Fondo oscuro con gradiente
            const bgGrad = Utils.createVerticalGradient(ctx, palette.bg, w, h);
            ctx.fillStyle = bgGrad;
            ctx.fillRect(0, 0, w, h);
            
            // 2. Glow radial central principal (el "sol" dorado)
            const mainGlow = Utils.createRadialGradient(ctx, cx, cy, 300, [
                Utils.lerpColor(palette.bg[0], palette.primary, 0.15),
                Utils.lerpColor(palette.bg[0], palette.primary, 0.05),
                palette.bg[0]
            ]);
            ctx.fillStyle = mainGlow;
            ctx.fillRect(0, 0, w, h);
            
            // 3. Glow secundario más pequeño para el número 15
            const numberGlow = Utils.createRadialGradient(ctx, cx, cy, 150, [
                Utils.lerpColor(palette.bg[0], palette.primaryLight, 0.25),
                palette.bg[0]
            ]);
            ctx.fillStyle = numberGlow;
            ctx.beginPath();
            ctx.arc(cx, cy, 150, 0, Math.PI * 2);
            ctx.fill();
            
            // 4. Anillos de energía pulsantes
            glowRings.forEach(r => {
                ctx.save();
                ctx.strokeStyle = r.color;
                ctx.lineWidth = 1.5;
                ctx.globalAlpha = r.opacity;
                ctx.setLineDash([10, 6]);
                ctx.lineDashOffset = -time * 20;
                ctx.beginPath();
                ctx.arc(cx, cy, r.radius, 0, Math.PI * 2);
                ctx.stroke();
                ctx.restore();
            });
            
            // 5. Marco decorativo con gradiente dorado
            ctx.save();
            ctx.strokeStyle = palette.primaryLight;
            ctx.lineWidth = 2.5;
            ctx.globalAlpha = 0.8;
            Utils.roundRect(ctx, 20, 20, w - 40, h - 40, 24);
            ctx.stroke();
            
            // Marco interno punteado
            ctx.strokeStyle = palette.primary;
            ctx.lineWidth = 1;
            ctx.globalAlpha = 0.4;
            ctx.setLineDash([8, 6]);
            ctx.lineDashOffset = time * 8;
            Utils.roundRect(ctx, 32, 32, w - 64, h - 64, 18);
            ctx.stroke();
            ctx.restore();
            
            // 6. Partículas flotantes (destellos mágicos)
            particles.forEach(p => {
                ctx.save();
                ctx.globalAlpha = p.opacity * (0.5 + Math.sin(p.twinkle) * 0.5);
                ctx.fillStyle = p.color;
                ctx.shadowColor = p.color;
                ctx.shadowBlur = p.size * 3;
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();
            });
            
            // 7. Número 15 GRANDE y brillante (el protagonista)
            ctx.save();
            ctx.font = 'bold 140px Georgia, serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            
            // Múltiples capas para efecto neón
            // Capa 1: Glow exterior
            ctx.shadowColor = palette.primaryLight;
            ctx.shadowBlur = 40;
            ctx.fillStyle = palette.primaryLight;
            ctx.fillText('15', cx, cy - 10);
            
            // Capa 2: Color principal
            ctx.shadowBlur = 20;
            ctx.fillStyle = palette.primary;
            ctx.fillText('15', cx, cy - 10);
            
            // Capa 3: Highlight central
            ctx.shadowBlur = 0;
            ctx.fillStyle = '#FFF8E7';
            ctx.font = 'bold 138px Georgia, serif';
            ctx.fillText('15', cx, cy - 12);
            ctx.restore();
            
            // 8. Texto "QUINCEAÑERA" con animación de brillo
            ctx.save();
            ctx.font = '600 24px Georgia, serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            
            const textGlow = (Math.sin(this.textGlowPhase) + 1) * 0.5;
            ctx.shadowColor = palette.primaryLight;
            ctx.shadowBlur = 10 + textGlow * 10;
            ctx.fillStyle = palette.primaryLight;
            ctx.fillText('QUINCEAÑERA', cx, cy + 90);
            ctx.restore();
            
            // 9. Contador regresivo elegante
            ctx.save();
            ctx.fillStyle = palette.bg[0];
            ctx.strokeStyle = palette.primaryLight;
            ctx.lineWidth = 2;
            Utils.roundRect(ctx, cx - 100, cy + 130, 200, 55, 14);
            ctx.fill();
            ctx.stroke();
            
            ctx.font = '24px monospace';
            ctx.textAlign = 'center';
            ctx.fillStyle = palette.primaryLight;
            ctx.fillText('85:12:45', cx, cy + 165);
            
            ctx.font = '14px Georgia, serif';
            ctx.fillStyle = palette.primary;
            ctx.fillText('Días  Horas  Min', cx, cy + 190);
            ctx.restore();
            
            // 10. Texto inferior
            ctx.save();
            ctx.font = '600 20px Georgia, serif';
            ctx.textAlign = 'center';
            ctx.fillStyle = palette.text;
            ctx.fillText('12 de Agosto, 2025 · 19:00 hrs', cx, h - 60);
            ctx.restore();
            
            // 11. Destellos en esquinas (estilo "brillo")
            this.drawCornerGlow(ctx, palette);
        }
        
        drawCornerGlow(ctx, palette) {
            const w = this.canvas.width;
            const h = this.canvas.height;
            const margin = 28;
            
            ctx.save();
            const corners = [
                { x: margin, y: margin, rot: 0 },
                { x: w - margin, y: margin, rot: Math.PI / 2 },
                { x: margin, y: h - margin, rot: -Math.PI / 2 },
                { x: w - margin, y: h - margin, rot: Math.PI }
            ];
            
            corners.forEach(c => {
                ctx.translate(c.x, c.y);
                ctx.rotate(c.rot);
                
                // Gradiente en la esquina
                const grad = ctx.createLinearGradient(0, 0, 50, 50);
                grad.addColorStop(0, palette.primaryLight);
                grad.addColorStop(1, 'transparent');
                
                ctx.strokeStyle = grad;
                ctx.lineWidth = 2;
                ctx.globalAlpha = 0.7;
                ctx.beginPath();
                ctx.moveTo(0, 0);
                ctx.lineTo(50, 0);
                ctx.moveTo(0, 0);
                ctx.lineTo(0, 50);
                ctx.stroke();
                
                // Punto final brillante
                ctx.fillStyle = palette.primaryLight;
                ctx.globalAlpha = 0.9;
                ctx.beginPath();
                ctx.arc(50, 0, 3, 0, Math.PI * 2);
                ctx.fill();
                ctx.beginPath();
                ctx.arc(0, 50, 3, 0, Math.PI * 2);
                ctx.fill();
                
                ctx.setTransform(1, 0, 0, 1, 0, 0);
            });
            ctx.restore();
        }
    }

    // --- BAUTIZOS: Sereno, celeste, angelical, nubes ---
    class BautizoEngine {
        constructor(canvas, palette) {
            this.canvas = canvas;
            this.ctx = canvas.getContext('2d');
            this.palette = palette;
            this.time = 0;
            this.clouds = this.createClouds();
            this.stars = this.createStars();
            this.angelBob = 0;
        }
        
        createClouds() {
            const clouds = [];
            for (let i = 0; i < 6; i++) {
                clouds.push({
                    x: Math.random() * this.canvas.width,
                    y: 50 + Math.random() * this.canvas.height * 0.5,
                    width: 80 + Math.random() * 60,
                    height: 30 + Math.random() * 20,
                    speed: 0.05 + Math.random() * 0.08,
                    opacity: 0.15 + Math.random() * 0.15,
                    puffs: this.generatePuffs()
                });
            }
            return clouds;
        }
        
        generatePuffs() {
            const puffs = [];
            const count = 4 + Math.floor(Math.random() * 4);
            for (let i = 0; i < count; i++) {
                puffs.push({
                    x: Math.random() * 100,
                    y: Math.random() * 30 - 10,
                    r: 15 + Math.random() * 25
                });
            }
            return puffs;
        }
        
        createStars() {
            const stars = [];
            for (let i = 0; i < 25; i++) {
                stars.push({
                    x: Math.random() * this.canvas.width,
                    y: Math.random() * this.canvas.height * 0.4,
                    size: Math.random() * 1.5 + 0.5,
                    opacity: Math.random() * 0.5 + 0.2,
                    twinklePhase: Math.random() * Math.PI * 2,
                    twinkleSpeed: Math.random() * 1.5 + 0.5,
                    color: this.palette.primaryLight
                });
            }
            return stars;
        }
        
        update(dt) {
            this.time += dt;
            this.angelBob = Math.sin(this.time * 0.8) * 6;
            
            // Mover nubes
            this.clouds.forEach(cloud => {
                cloud.x += cloud.speed * dt * 60;
                if (cloud.x > this.canvas.width + cloud.width) {
                    cloud.x = -cloud.width;
                    cloud.y = 50 + Math.random() * this.canvas.height * 0.5;
                    cloud.puffs = this.generatePuffs();
                }
            });
            
            // Destellar estrellas
            this.stars.forEach(s => {
                s.opacity = 0.15 + Math.sin(this.time * s.twinkleSpeed + s.twinklePhase) * 0.35;
            });
        }
        
        render() {
            const { ctx, canvas, palette, time, clouds, stars, angelBob } = this;
            const w = canvas.width;
            const h = canvas.height;
            const cx = w / 2;
            const cy = h * 0.32;
            
            // 1. Fondo celeste suave
            const bgGrad = Utils.createVerticalGradient(ctx, palette.bg, w, h);
            ctx.fillStyle = bgGrad;
            ctx.fillRect(0, 0, w, h);
            
            // 2. Glow superior (luz divina)
            const divineGlow = Utils.createRadialGradient(ctx, cx, 80, 250, [
                Utils.lerpColor(palette.bg[0], palette.primary, 0.12),
                palette.bg[0]
            ]);
            ctx.fillStyle = divineGlow;
            ctx.fillRect(0, 0, w, h);
            
            // 3. Estrellas sutiles
            stars.forEach(s => {
                ctx.save();
                ctx.globalAlpha = s.opacity;
                ctx.fillStyle = s.color;
                ctx.shadowColor = s.color;
                ctx.shadowBlur = s.size * 4;
                ctx.beginPath();
                ctx.arc(s.x, s.y, s.size, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();
            });
            
            // 4. Nubes animadas
            clouds.forEach(cloud => {
                ctx.save();
                ctx.globalAlpha = cloud.opacity;
                ctx.fillStyle = '#FFFFFF';
                ctx.shadowColor = palette.primary;
                ctx.shadowBlur = 10;
                
                cloud.puffs.forEach(puff => {
                    ctx.beginPath();
                    ctx.arc(cloud.x + puff.x, cloud.y + puff.y, puff.r, 0, Math.PI * 2);
                    ctx.fill();
                });
                ctx.restore();
            });
            
            // 5. Marco suave
            ctx.save();
            ctx.strokeStyle = palette.primaryLight;
            ctx.lineWidth = 1.5;
            ctx.globalAlpha = 0.6;
            Utils.roundRect(ctx, 20, 20, w - 40, h - 40, 28);
            ctx.stroke();
            
            ctx.strokeStyle = palette.primary;
            ctx.lineWidth = 1;
            ctx.globalAlpha = 0.3;
            ctx.setLineDash([6, 8]);
            ctx.lineDashOffset = -time * 5;
            Utils.roundRect(ctx, 32, 32, w - 64, h - 64, 22);
            ctx.stroke();
            ctx.restore();
            
            // 6. ÁNGEL GUARDIÁN (centro) - animado con bob suave
            ctx.save();
            ctx.font = '80px Arial';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = palette.primary;
            ctx.shadowColor = palette.primary;
            ctx.shadowBlur = 20;
            ctx.fillText('👼', cx, cy + angelBob);
            ctx.restore();
            
            // 7. Halo suave detrás del ángel
            ctx.save();
            const haloGrad = Utils.createRadialGradient(ctx, cx, cy + angelBob, 70, [
                Utils.lerpColor(palette.bg[0], palette.primary, 0.1),
                'transparent'
            ]);
            ctx.fillStyle = haloGrad;
            ctx.beginPath();
            ctx.arc(cx, cy + angelBob, 70, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
            
            // 8. Texto superior
            ctx.save();
            ctx.font = '500 28px Georgia, serif';
            ctx.textAlign = 'center';
            ctx.fillStyle = palette.text;
            ctx.fillText('Ángel Guardián', cx, 130);
            ctx.font = '17px Georgia, serif';
            ctx.fillStyle = palette.primary;
            ctx.fillText('Bautizo', cx, 165);
            ctx.restore();
            
            // 9. Línea divisoria celeste
            ctx.save();
            ctx.strokeStyle = palette.primaryLight;
            ctx.lineWidth = 2.5;
            ctx.globalAlpha = 0.7;
            ctx.beginPath();
            ctx.moveTo(cx - 70, 190);
            ctx.lineTo(cx + 70, 190);
            ctx.stroke();
            ctx.restore();
            
            // 10. Nombre del bautizado
            ctx.save();
            ctx.font = '600 24px Georgia, serif';
            ctx.textAlign = 'center';
            ctx.fillStyle = palette.text;
            ctx.fillText('Santiago', cx, 370);
            ctx.restore();
            
            // 11. Detalles inferiores
            ctx.save();
            ctx.font = '16px Georgia, serif';
            ctx.textAlign = 'center';
            ctx.fillStyle = palette.secondary;
            ctx.fillText('25 de Diciembre, 2025 · 11:00 hrs', cx, 420);
            ctx.fillText('Parroquia San Miguel Arcángel', cx, 445);
            ctx.restore();
            
            // 12. Detalles decorativos: estrellas en esquinas
            this.drawCornerStars(ctx, palette);
            
            // 13. Rayos de luz sutiles desde arriba
            this.drawLightRays(ctx, palette);
        }
        
        drawCornerStars(ctx, palette) {
            const w = this.canvas.width;
            const h = this.canvas.height;
            const margin = 30;
            
            const positions = [
                { x: margin, y: margin },
                { x: w - margin, y: margin },
                { x: margin, y: h - margin },
                { x: w - margin, y: h - margin }
            ];
            
            positions.forEach((pos, i) => {
                const phase = this.time * 1.5 + i * 1.5;
                const alpha = 0.3 + Math.sin(phase) * 0.2;
                
                ctx.save();
                ctx.translate(pos.x, pos.y);
                ctx.rotate((Math.PI / 2) * i);
                ctx.globalAlpha = alpha;
                ctx.fillStyle = palette.primaryLight;
                
                // Estrella de 5 puntas simple
                ctx.beginPath();
                for (let j = 0; j < 5; j++) {
                    const angle = (j * 2 * Math.PI / 5) - Math.PI / 2;
                    const r = j % 2 === 0 ? 12 : 5;
                    const x = Math.cos(angle) * r;
                    const y = Math.sin(angle) * r;
                    if (j === 0) ctx.moveTo(x, y);
                    else ctx.lineTo(x, y);
                }
                ctx.closePath();
                ctx.fill();
                ctx.restore();
            });
        }
        
        drawLightRays(ctx, palette) {
            const w = this.canvas.width;
            const cx = w / 2;
            
            ctx.save();
            ctx.globalAlpha = 0.03;
            ctx.strokeStyle = palette.primary;
            ctx.lineWidth = 2;
            
            for (let i = -3; i <= 3; i++) {
                const x = cx + i * 60;
                ctx.beginPath();
                ctx.moveTo(x, 0);
                ctx.lineTo(x + Math.sin(this.time + i) * 20, 200);
                ctx.stroke();
            }
            ctx.restore();
        }
    }

    // --- INFANTIL: Divertido, safari, orgánico, vibrante ---
    class InfantilEngine {
        constructor(canvas, palette) {
            this.canvas = canvas;
            this.ctx = canvas.getContext('2d');
            this.palette = palette;
            this.time = 0;
            this.animals = this.createAnimals();
            this.leaves = this.createLeaves();
            this.sunPulse = 0;
        }
        
        createAnimals() {
            const animals = ['🦁', '🐘', '🦒', '🐒', '🦓', '🦛'];
            const items = [];
            
            animals.forEach((emoji, i) => {
                items.push({
                    emoji,
                    baseX: 40 + (i % 3) * 100,
                    baseY: 80 + Math.floor(i / 3) * 200,
                    x: 40 + (i % 3) * 100,
                    y: 80 + Math.floor(i / 3) * 200,
                    floatPhase: Math.random() * Math.PI * 2,
                    floatSpeed: 0.5 + Math.random() * 0.5,
                    floatAmplitude: 8 + Math.random() * 8,
                    rotatePhase: Math.random() * Math.PI * 2,
                    rotateAmplitude: 0.1,
                    scale: 1 + Math.random() * 0.2,
                    color: this.getAnimalColor(emoji)
                });
            });
            
            // Añadir elementos de flora
            for (let i = 0; i < 4; i++) {
                items.push({
                    emoji: i % 2 === 0 ? '🌿' : '🌺',
                    baseX: 280 + (i % 2) * 50,
                    baseY: 120 + Math.floor(i / 2) * 220,
                    x: 280 + (i % 2) * 50,
                    y: 120 + Math.floor(i / 2) * 220,
                    floatPhase: Math.random() * Math.PI * 2,
                    floatSpeed: 0.3 + Math.random() * 0.4,
                    floatAmplitude: 5,
                    scale: 0.8 + Math.random() * 0.3
                });
            }
            
            return items;
        }
        
        getAnimalColor(emoji) {
            const colors = {
                '🦁': '#FFB84D',
                '🐘': '#A8D0E8',
                '🦒': '#FFE066',
                '🐒': '#D4A574',
                '🦓': '#FFFFFF',
                '🦛': '#E8B8D8'
            };
            return colors[emoji] || this.palette.primary;
        }
        
        createLeaves() {
            const leaves = [];
            for (let i = 0; i < 30; i++) {
                leaves.push({
                    x: Math.random() * this.canvas.width,
                    y: -20 - Math.random() * this.canvas.height,
                    baseX: Math.random() * this.canvas.width,
                    size: Math.random() * 12 + 8,
                    speed: 0.5 + Math.random() * 1,
                    sway: Math.random() * Math.PI * 2,
                    swayAmp: 10 + Math.random() * 20,
                    rotation: Math.random() * Math.PI * 2,
                    rotSpeed: (Math.random() - 0.5) * 0.5,
                    color: this.palette.primary,
                    opacity: 0.3 + Math.random() * 0.4,
                    type: Math.random() > 0.5 ? 'leaf' : 'flower'
                });
            }
            return leaves;
        }
        
        update(dt) {
            this.time += dt;
            this.sunPulse = Math.sin(this.time * 1.2) * 0.15 + 1;
            
            // Animar animales/flora
            this.animals.forEach(a => {
                a.floatPhase += dt * a.floatSpeed;
                a.x = a.baseX + Math.sin(a.floatPhase) * 5;
                a.y = a.baseY + Math.sin(a.floatPhase * 0.7) * a.floatAmplitude;
                a.rotatePhase += dt * 0.3;
            });
            
            // Animar hojas cayendo
            this.leaves.forEach(l => {
                l.y += l.speed * dt * 60;
                l.sway += dt * 1.5;
                l.x = l.baseX + Math.sin(l.sway) * l.swayAmp;
                l.rotation += l.rotSpeed * dt;
                
                // Respawn
                if (l.y > this.canvas.height + 50) {
                    l.y = -50;
                    l.baseX = Math.random() * this.canvas.width;
                    l.x = l.baseX;
                }
            });
        }
        
        render() {
            const { ctx, canvas, palette, time, animals, leaves, sunPulse } = this;
            const w = canvas.width;
            const h = canvas.height;
            const cx = w / 2;
            const cy = h * 0.32;
            
            // 1. Fondo verde suave
            const bgGrad = Utils.createVerticalGradient(ctx, palette.bg, w, h);
            ctx.fillStyle = bgGrad;
            ctx.fillRect(0, 0, w, h);
            
            // 2. Sol pulsante en esquina
            ctx.save();
            const sunGrad = Utils.createRadialGradient(ctx, w - 80, 80, 120 * sunPulse, [
                Utils.lerpColor(palette.bg[0], palette.primaryLight, 0.2 * sunPulse),
                'transparent'
            ]);
            ctx.fillStyle = sunGrad;
            ctx.beginPath();
            ctx.arc(w - 80, 80, 120 * sunPulse, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
            
            // 3. Hojas/flores cayendo
            leaves.forEach(l => {
                ctx.save();
                ctx.translate(l.x, l.y);
                ctx.rotate(l.rotation);
                ctx.globalAlpha = l.opacity;
                ctx.fillStyle = l.color;
                
                if (l.type === 'leaf') {
                    // Hoja simple
                    ctx.beginPath();
                    ctx.ellipse(0, 0, l.size, l.size * 0.5, 0, 0, Math.PI * 2);
                    ctx.fill();
                    // Nervio central
                    ctx.strokeStyle = Utils.lerpColor(l.color, '#2D5A2D', 0.3);
                    ctx.lineWidth = 1;
                    ctx.beginPath();
                    ctx.moveTo(0, -l.size);
                    ctx.lineTo(0, l.size);
                    ctx.stroke();
                } else {
                    // Flor simple
                    for (let p = 0; p < 5; p++) {
                        const angle = (p * 2 * Math.PI / 5);
                        ctx.beginPath();
                        ctx.ellipse(Math.cos(angle) * l.size * 0.4, Math.sin(angle) * l.size * 0.4, l.size * 0.35, l.size * 0.35, angle, 0, Math.PI * 2);
                        ctx.fill();
                    }
                    // Centro
                    ctx.fillStyle = palette.primaryLight;
                    ctx.beginPath();
                    ctx.arc(0, 0, l.size * 0.25, 0, Math.PI * 2);
                    ctx.fill();
                }
                ctx.restore();
            });
            
            // 4. Marco orgánico (bordes muy redondeados)
            ctx.save();
            ctx.strokeStyle = palette.primary;
            ctx.lineWidth = 2;
            ctx.globalAlpha = 0.7;
            Utils.roundRect(ctx, 20, 20, w - 40, h - 40, 32);
            ctx.stroke();
            
            ctx.strokeStyle = palette.primaryLight;
            ctx.lineWidth = 1.5;
            ctx.globalAlpha = 0.4;
            ctx.setLineDash([10, 6]);
            ctx.lineDashOffset = -time * 8;
            Utils.roundRect(ctx, 34, 34, w - 68, h - 68, 26);
            ctx.stroke();
            ctx.restore();
            
            // 5. Animales y flora flotando
            animals.forEach(a => {
                ctx.save();
                ctx.translate(a.x, a.y);
                ctx.scale(a.scale, a.scale);
                ctx.font = '48px Arial';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                
                // Sombra suave
                ctx.shadowColor = 'rgba(0,0,0,0.15)';
                ctx.shadowBlur = 8;
                ctx.shadowOffsetY = 4;
                
                ctx.fillText(a.emoji, 0, 0);
                ctx.restore();
            });
            
            // 6. León central GRANDE (protagonista)
            ctx.save();
            ctx.font = 'bold 100px Arial';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            
            // Efecto de "resplandor" detrás del león
            ctx.shadowColor = palette.primary;
            ctx.shadowBlur = 30;
            ctx.fillText('🦁', cx, cy);
            
            // Capa superior sin sombra para nitidez
            ctx.shadowBlur = 0;
            ctx.fillText('🦁', cx, cy);
            ctx.restore();
            
            // 7. Título "SAFARI INFANTIL"
            ctx.save();
            ctx.font = '600 28px Georgia, serif';
            ctx.textAlign = 'center';
            ctx.fillStyle = palette.text;
            ctx.fillText('Safari Infantil', cx, 130);
            ctx.font = '17px Georgia, serif';
            ctx.fillStyle = palette.primary;
            ctx.fillText('Cumpleaños Infantil', cx, 165);
            ctx.restore();
            
            // 8. Línea decorativa con puntos
            ctx.save();
            ctx.strokeStyle = palette.primary;
            ctx.lineWidth = 2;
            ctx.globalAlpha = 0.6;
            ctx.setLineDash([0, 12]);
            ctx.lineDashOffset = -time * 15;
            ctx.beginPath();
            ctx.moveTo(cx - 80, 190);
            ctx.lineTo(cx + 80, 190);
            ctx.stroke();
            ctx.restore();
            
            // 9. Nombre y edad
            ctx.save();
            ctx.font = '600 26px Georgia, serif';
            ctx.textAlign = 'center';
            ctx.fillStyle = palette.text;
            ctx.fillText('Mateo cumple 5 años', cx, 390);
            ctx.restore();
            
            // 10. Detalles
            ctx.save();
            ctx.font = '16px Georgia, serif';
            ctx.textAlign = 'center';
            ctx.fillStyle = palette.secondary;
            ctx.fillText('20 de Octubre, 2025 · 15:00 hrs', cx, 430);
            ctx.fillText('Parque Aventura · Temática Selva', cx, 455);
            ctx.restore();
            
            // 11. Huellas de patas en esquinas
            this.drawPawPrints(ctx, palette);
        }
        
        drawPawPrints(ctx, palette) {
            const w = this.canvas.width;
            const h = this.canvas.height;
            const margin = 25;
            
            const positions = [
                { x: margin, y: margin },
                { x: w - margin, y: margin },
                { x: margin, y: h - margin },
                { x: w - margin, y: h - margin }
            ];
            
            positions.forEach((pos, i) => {
                ctx.save();
                ctx.translate(pos.x, pos.y);
                ctx.rotate((Math.PI / 2) * i);
                ctx.fillStyle = palette.primary;
                ctx.globalAlpha = 0.4;
                
                // Huella: 4 almohadillas + palma
                const pads = [
                    { x: 8, y: -8, r: 4 },
                    { x: 20, y: -4, r: 5 },
                    { x: 20, y: 10, r: 5 },
                    { x: 8, y: 14, r: 4 }
                ];
                
                pads.forEach(pad => {
                    ctx.beginPath();
                    ctx.arc(pad.x, pad.y, pad.r, 0, Math.PI * 2);
                    ctx.fill();
                });
                
                // Palma central
                ctx.beginPath();
                ctx.ellipse(14, 3, 10, 12, 0, 0, Math.PI * 2);
                ctx.fill();
                
                ctx.restore();
            });
        }
    }

    // ============================================
    // FACTORY Y REGISTRO
    // ============================================
    const ENGINES = {
        boda: BodaEngine,
        xv_anos: XVEngine,
        bautizo: BautizoEngine,
        infantil: InfantilEngine,
        otro: BodaEngine // Fallback
    };

    // ============================================
    // CONTROLADOR PRINCIPAL
    // ============================================
    class IllustrationManager {
        constructor() {
            this.instances = new Map();
            this.rafId = null;
            this.lastTime = 0;
            this.isRunning = false;
        }
        
        // Crear o actualizar ilustración en un contenedor
        render(category, container, options = {}) {
            const { width = 360, height = 640, animate = true } = options;
            
            // Limpiar contenedor
            container.innerHTML = '';
            
            // Crear canvas
            const canvas = document.createElement('canvas');
            canvas.width = width * CONFIG.dpr;
            canvas.height = height * CONFIG.dpr;
            canvas.style.width = `${width}px`;
            canvas.style.height = `${height}px`;
            canvas.style.display = 'block';
            canvas.style.borderRadius = 'inherit';
            canvas.setAttribute('aria-hidden', 'true');
            canvas.setAttribute('role', 'img');
            canvas.setAttribute('aria-label', `Ilustración decorativa: ${this.getCategoryLabel(category)}`);
            
            // Escalar contexto para DPR
            const ctx = canvas.getContext('2d');
            ctx.scale(CONFIG.dpr, CONFIG.dpr);
            
            container.appendChild(canvas);
            
            // Obtener paleta
            const palette = PALETTES[category] || PALETTES.otro;
            
            // Crear motor
            const EngineClass = ENGINES[category] || ENGINES.otro;
            const engine = new EngineClass(canvas, palette);
            
            // Guardar referencia
            const key = `${category}_${container.dataset.id || 'default'}`;
            this.instances.set(key, { engine, canvas, animate, category });
            
            // Render inicial
            engine.render();
            
            // Iniciar loop si hay animaciones
            if (animate && !CONFIG.prefersReducedMotion) {
                this.startLoop();
            }
            
            return canvas;
        }
        
        // Render estático (sin loop) - para SSR o impresión
        renderStatic(category, container, options = {}) {
            return this.render(category, container, { ...options, animate: false });
        }
        
        // Loop de animación principal
        startLoop() {
            if (this.isRunning) return;
            this.isRunning = true;
            this.lastTime = performance.now();
            this.tick();
        }
        
        stopLoop() {
            this.isRunning = false;
            if (this.rafId) {
                cancelAnimationFrame(this.rafId);
                this.rafId = null;
            }
        }
        
        tick(currentTime = performance.now()) {
            if (!this.isRunning) return;
            
            const dt = Math.min((currentTime - this.lastTime) / 1000, 1/15); // Cap a 15fps mínimo
            this.lastTime = currentTime;
            
            // Actualizar y renderizar todas las instancias animadas
            this.instances.forEach(({ engine, canvas, animate }) => {
                if (animate && engine.update && engine.render) {
                    engine.update(dt);
                    engine.render();
                }
            });
            
            this.rafId = requestAnimationFrame((t) => this.tick(t));
        }
        
        // Limpiar instancia específica
        destroy(category, containerId = 'default') {
            const key = `${category}_${containerId}`;
            this.instances.delete(key);
            
            if (this.instances.size === 0) {
                this.stopLoop();
            }
        }
        
        // Limpiar todo
        destroyAll() {
            this.instances.clear();
            this.stopLoop();
        }
        
        getCategoryLabel(cat) {
            const labels = {
                boda: 'Boda',
                xv_anos: 'XV Años',
                bautizo: 'Bautizo',
                infantil: 'Infantil',
                otro: 'Otro'
            };
            return labels[cat] || cat;
        }
        
        // Pausar/Reanudar (para visibilidad de página)
        pause() { this.stopLoop(); }
        resume() { 
            if (this.instances.size > 0 && !CONFIG.prefersReducedMotion) {
                this.startLoop();
            }
        }
    }

    // ============================================
    // INICIALIZACIÓN AUTOMÁTICA
    // ============================================
    const illustrationManager = new IllustrationManager();
    
    // Exponer globalmente
    window.Illustrations = {
        manager: illustrationManager,
        render: (category, container, options) => illustrationManager.render(category, container, options),
        renderStatic: (category, container, options) => illustrationManager.renderStatic(category, container, options),
        destroy: (category, containerId) => illustrationManager.destroy(category, containerId),
        pause: () => illustrationManager.pause(),
        resume: () => illustrationManager.resume()
    };
    
    // Auto-inicializar elementos con data-illustration
    function autoInit() {
        document.querySelectorAll('[data-illustration]').forEach(el => {
            const category = el.dataset.illustration;
            const animate = el.dataset.animate !== 'false';
            const width = parseInt(el.dataset.width) || 360;
            const height = parseInt(el.dataset.height) || 640;
            
            // Asegurar que el contenedor tenga posición relative
            const style = getComputedStyle(el);
            if (style.position === 'static') {
                el.style.position = 'relative';
            }
            
            illustrationManager.render(category, el, { width, height, animate });
        });
    }
    
    // Iniciar cuando el DOM esté listo
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', autoInit);
    } else {
        autoInit();
    }
    
    // Pausar/Reanudar con visibilidad de página (ahorro de batería)
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            illustrationManager.pause();
        } else {
            illustrationManager.resume();
        }
    });
    
    // Re-inicializar en navegación SPA (si aplica)
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) {
            illustrationManager.resume();
        }
    });

})();