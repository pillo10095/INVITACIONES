<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SAS Invitaciones - Invitaciones digitales interactivas para bodas, XV años, bautizos y más. Pases personalizados, mapa GPS, confirmación por WhatsApp y álbum colaborativo.">
    <title>SAS Invitaciones - Invitaciones Digitales Interactivas</title>
    
    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        marfil: '#FAF7F2',
                        carbon: '#1C1917',
                        dorado: '#B8860B',
                        'dorado-suave': '#D4A843',
                        'dorado-claro': '#E8C56D',
                        'gris-suave': '#E8E4DD',
                        'blanco': '#FFFFFF',
                    },
                    fontFamily: {
                        editorial: ['Playfair Display', 'Georgia', 'serif'],
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    },
                    boxShadow: {
                        'suave': '0 4px 20px -2px rgba(28, 25, 23, 0.08)',
                        'tarjeta': '0 2px 12px -2px rgba(28, 25, 23, 0.06)',
                        'tarjeta-hover': '0 12px 40px -6px rgba(28, 25, 23, 0.12)',
                        'modal': '0 25px 80px -12px rgba(28, 25, 23, 0.25)',
                    },
                    transitionDuration: {
                        'suave': '300ms',
                        'rapido': '150ms',
                    },
                }
            }
        }
    </script>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Illustrations Canvas (Generative Art) -->
    <script defer src="/assets/js/illustrations.js"></script>
    
    <style>
        /* Animaciones */
        @keyframes fade-in-up {
            from { opacity: 0; transform: translateY(24px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-12px); }
        }
        @keyframes pulse-ring {
            0% { transform: scale(1); opacity: 0.4; }
            100% { transform: scale(1.6); opacity: 0; }
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        @keyframes slide-in {
            from { opacity: 0; transform: translateX(-16px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        .animate-fade-in-up { animation: fade-in-up 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        .animate-float { animation: float 4s ease-in-out infinite; }
        .animate-pulse-ring::before { 
            content: ''; 
            position: absolute; 
            inset: -8px; 
            border: 2px solid currentColor; 
            border-radius: 50%; 
            animation: pulse-ring 2.5s ease-out infinite; 
        }
        .animate-spin { animation: spin 1s linear infinite; }
        .animate-slide-in { animation: slide-in 0.4s ease-out forwards; }
        
        /* Scrollbar */
        ::-webkit-scrollbar { width: 10px; height: 10px; }
        ::-webkit-scrollbar-track { background: #FAF7F2; }
        ::-webkit-scrollbar-thumb { background: #B8860B; border-radius: 6px; border: 2px solid #FAF7F2; }
        ::-webkit-scrollbar-thumb:hover { background: #9a7209; }
        
        /* Focus */
        *:focus-visible { outline: 2px solid #B8860B; outline-offset: 3px; }
        
        /* Scroll suave */
        html { scroll-behavior: smooth; }
        
        /* Botones base */
        .btn {
            @apply inline-flex items-center justify-center gap-2 font-medium rounded-xl transition-all duration-300 focus:ring-2 focus:ring-dorado focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed;
        }
        .btn-primary {
            @apply btn px-7 py-3.5 bg-carbon text-marfil hover:bg-carbon/90 shadow-suave hover:shadow-tarjeta;
        }
        .btn-secondary {
            @apply btn px-7 py-3.5 border-2 border-dorado text-dorado bg-transparent hover:bg-dorado/5;
        }
        .btn-ghost {
            @apply btn px-5 py-2.5 text-carbon/70 hover:text-dorado hover:bg-gris-suave rounded-lg;
        }
        .btn-filter {
            @apply px-5 py-2.5 rounded-full text-sm font-medium border transition-all duration-300 focus:ring-2 focus:ring-dorado focus:ring-offset-2;
        }
        .btn-filter-active {
            @apply bg-carbon text-marfil border-carbon;
        }
        .btn-filter-inactive {
            @apply bg-marfil text-carbon/70 border-dorado-suave hover:border-dorado hover:bg-dorado/5;
        }
        
        /* Tarjetas */
        .template-card {
            @apply bg-marfil rounded-2xl overflow-hidden border border-gris-suave shadow-tarjeta hover:shadow-tarjeta-hover transition-all duration-500;
        }
        .template-card:focus-within { @apply ring-2 ring-dorado ring-offset-2; }
        
        /* Modal */
        .modal-overlay {
            @apply fixed inset-0 bg-carbon/40 backdrop-blur-sm z-50 flex items-center justify-center p-4;
        }
        .modal-content {
            @apply bg-marfil rounded-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto animate-fade-in-up shadow-modal;
        }
        
        /* Demo phone */
        .demo-btn {
            @apply flex-1 py-3 rounded-xl font-medium text-sm transition-all duration-300 focus:ring-2 focus:ring-dorado focus:ring-offset-2;
        }
        
        /* Previews con ilustraciones por tema */
        .preview-wrapper {
            @apply aspect-[4/5] relative overflow-hidden bg-gradient-to-br from-marfil via-blanco to-marfil;
        }
        
        /* Toast */
        .toast {
            @apply fixed bottom-6 right-6 z-50 px-6 py-4 rounded-xl shadow-lg text-sm font-medium animate-fade-in-up flex items-center gap-3 max-w-sm;
        }
        .toast-success { @apply bg-emerald-600 text-white; }
        .toast-error { @apply bg-rose-600 text-white; }
        .toast-info { @apply bg-dorado text-carbon; }
        
        /* Animaciones de entrada escalonadas */
        .stagger-1 { animation-delay: 80ms; }
        .stagger-2 { animation-delay: 160ms; }
        .stagger-3 { animation-delay: 240ms; }
        .stagger-4 { animation-delay: 320ms; }
        .stagger-5 { animation-delay: 400ms; }
        .stagger-6 { animation-delay: 480ms; }
        
        /* Scrollbar */
        ::-webkit-scrollbar { width: 10px; height: 10px; }
        ::-webkit-scrollbar-track { background: #FAF7F2; }
        ::-webkit-scrollbar-thumb { background: #B8860B; border-radius: 6px; border: 2px solid #FAF7F2; }
        ::-webkit-scrollbar-thumb:hover { background: #9a7209; }
        
        /* Print */
        @media print { .no-print { display: none !important; } }

        /* ============================================
           CATÁLOGO REDESIGNADO — Estilos Nuevos
           ============================================ */
        .catalogo-section {
            padding: 80px 20px;
            background-color: #FAF7F2; /* marfil */
            position: relative;
            clear: both;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        .catalogo-header {
            text-align: center;
            max-width: 650px;
            margin: 0 auto 48px;
        }
        .filtros-catalogo {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 24px;
        }
        .filtro-btn {
            padding: 8px 18px;
            border-radius: 999px;
            border: 1px solid #D4A843; /* dorado-suave */
            background: transparent;
            color: #1C1917; /* carbon */
            cursor: pointer;
            font-weight: 500;
            transition: all 0.2s;
            font-size: 0.875rem;
        }
        .filtro-btn.active, .filtro-btn:hover {
            background: #B8860B; /* dorado */
            color: #FAF7F2; /* marfil */
            border-color: #B8860B;
        }
        .filtro-btn:focus-visible {
            outline: 2px solid #B8860B;
            outline-offset: 2px;
        }

        /* Grid Responsivo */
        .plantillas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 32px;
            max-width: 1140px;
            margin: 0 auto;
        }

        /* Tarjeta Base */
        .plantilla-card {
            background: #FFFFFF; /* blanco-puro */
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(28, 25, 23, 0.06);
            border: 1px solid rgba(28, 25, 23, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
        }
        .plantilla-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 16px 40px rgba(28, 25, 23, 0.12);
        }
        .plantilla-card.hidden {
            display: none !important;
        }

        /* Vista Previa Tipo Celular */
        .mockup-preview {
            position: relative;
            padding: 28px 20px;
            min-height: 320px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .precio-badge {
            position: absolute;
            top: 14px;
            right: 14px;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(4px);
            color: #1C1917;
            font-weight: 700;
            font-size: 0.875rem;
            padding: 6px 12px;
            border-radius: 999px;
            box-shadow: 0 4px 10px rgba(28,25,23,0.08);
            z-index: 2;
        }
        .preview-full-badge {
            position: absolute;
            bottom: 14px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(250, 247, 242, 0.94);
            backdrop-filter: blur(4px);
            color: #A6833B;
            font-weight: 600;
            font-size: 0.7rem;
            letter-spacing: 0.02em;
            padding: 4px 10px;
            border-radius: 999px;
            border: 1px solid rgba(166, 131, 59, 0.35);
            box-shadow: 0 4px 10px rgba(28,25,23,0.08);
            pointer-events: none;
            white-space: nowrap;
            z-index: 2;
        }
        .mockup-contenido {
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(6px);
            border-radius: 16px;
            padding: 24px 18px;
            width: 100%;
            max-width: 240px;
            text-align: center;
            box-shadow: 0 8px 20px rgba(28,25,23,0.06);
            border: 1px solid rgba(255,255,255,0.6);
        }

        /* Temas por Categoría (reemplaza las cajas grises) */
        .tema-boda {
            background: linear-gradient(135deg, #F5EFE6 0%, #E8DCC4 100%);
        }
        .tema-boda .mockup-contenido {
            border: 1px solid #D4A843; /* dorado-suave */
        }

        .tema-xv_anos {
            background: linear-gradient(135deg, #FCE7F3 0%, #FBCFE8 100%);
        }
        .tema-xv_anos .mockup-contenido {
            border: 1px solid #F472B6; /* rosa pastel */
        }

        .tema-bautizo {
            background: linear-gradient(135deg, #E0F2FE 0%, #BAE6FD 100%);
        }
        .tema-bautizo .mockup-contenido {
            border: 1px solid #38BDF8; /* celeste */
        }

        .tema-infantil {
            background: linear-gradient(135deg, #ECFDF5 0%, #D1FAE5 100%);
        }
        .tema-infantil .mockup-contenido {
            border: 1px solid #6EE7B7; /* verde menta */
        }

        .tema-otro {
            background: linear-gradient(135deg, #FAF7F2 0%, #E8E4DD 100%);
        }
        .tema-otro .mockup-contenido {
            border: 1px solid #D4A843;
        }

        /* Tipografía dentro del mockup */
        .etiqueta-evento {
            font-size: 0.7rem;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #6B7280;
            display: block;
            margin-bottom: 6px;
        }

        .titulo-invitacion {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.5rem;
            color: #111827;
            margin: 4px 0;
            line-height: 1.3;
        }

        .ornamento {
            font-size: 1.4rem;
            margin: 8px 0;
            line-height: 1;
        }

        .fecha-invitacion {
            font-size: 0.8rem;
            font-weight: 600;
            color: #374151;
            margin: 6px 0 2px;
        }

        .lugar-invitacion {
            font-size: 0.75rem;
            color: #6B7280;
            margin-bottom: 14px;
        }

        .btn-simulado {
            display: inline-block;
            font-size: 0.75rem;
            padding: 6px 14px;
            border-radius: 999px;
            background: #1C1917;
            color: #FAF7F2;
        }

        /* Pie de la tarjeta */
        .card-info {
            padding: 20px 24px;
            text-align: left;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .card-info h3 {
            margin: 0 0 4px;
            font-size: 1.125rem;
            color: #111827;
        }

        .card-info p {
            margin: 0 0 18px;
            font-size: 0.875rem;
            color: #6B7280;
        }

        .card-acciones {
            display: flex;
            gap: 10px;
        }

        .btn-outline, .btn-primary {
            flex: 1;
            text-align: center;
            padding: 10px 16px;
            border-radius: 10px;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
        }

        .btn-outline {
            border: 1px solid #D1D5DB;
            color: #374151;
            background: transparent;
        }

        .btn-outline:hover {
            background: #F3F4F6;
        }

        .btn-primary {
            background: #B8860B; /* dorado */
            color: #FAF7F2; /* marfil */
        }

        .btn-primary:hover {
            background: #9A7209;
        }

        .btn-outline:focus-visible,
        .btn-primary:focus-visible {
            outline: 2px solid #B8860B;
            outline-offset: 2px;
        }

        /* Separación limpia del botón final */
        .catalogo-footer {
            text-align: center;
            margin-top: 56px;
            position: relative;
            z-index: 1;
        }

        .btn-ver-todas {
            display: inline-block;
            padding: 14px 32px;
            background: #1C1917; /* carbon */
            color: #FAF7F2; /* marfil */
            border-radius: 999px;
            text-decoration: none;
            font-weight: 600;
            transition: background 0.2s;
            font-size: 1rem;
        }

        .btn-ver-todas:hover {
            background: #374151;
        }

        /* Responsive adjustments */
        @media (max-width: 640px) {
            .catalogo-section { padding: 60px 16px; }
            .plantillas-grid { grid-template-columns: 1fr; gap: 24px; }
            .mockup-preview { min-height: 280px; padding: 20px 16px; }
            .mockup-contenido { max-width: 200px; padding: 20px 14px; }
            .card-info { padding: 16px 20px; }
            .card-acciones { flex-direction: column; }
            .btn-ver-todas { width: 100%; }
        }

        @media (prefers-reduced-motion: reduce) {
            .plantilla-card,
            .filtro-btn,
            .btn-outline,
            .btn-primary,
            .btn-ver-todas {
                transition: none !important;
            }
        }
    </style>
</head>
<body class="font-sans text-carbon bg-marfil antialiased" x-data="landingApp()" x-init="init()">
    
    <!-- Toast Container -->
    <div id="toast-container" class="fixed bottom-6 right-6 z-50 flex flex-col gap-2" aria-live="polite"></div>

    <!-- ===== NAVBAR ===== -->
    <nav class="fixed top-0 left-0 right-0 z-50 bg-marfil/95 backdrop-blur-md border-b border-gris-suave" role="navigation" aria-label="Navegación principal">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-18 lg:h-20">
                <!-- Logo -->
                <a href="/" class="flex items-center gap-2.5 text-carbon font-editorial text-xl lg:text-2xl font-medium" aria-label="SAS Invitaciones - Inicio" data-action="scroll" data-target="home">
                    <svg class="w-9 h-9 text-dorado" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    <span>SAS Invitaciones</span>
                </a>

                <!-- Menú Desktop -->
                <div class="hidden lg:flex items-center gap-10">
                    <a href="#catalogo" class="btn-ghost text-sm" data-action="scroll" data-target="catalogo">Catálogo</a>
                    <a href="#como-funciona" class="btn-ghost text-sm" data-action="scroll" data-target="como-funciona">Cómo Funciona</a>
                    <a href="#beneficios" class="btn-ghost text-sm" data-action="scroll" data-target="beneficios">Beneficios</a>
                    <a href="#precios" class="btn-ghost text-sm" data-action="scroll" data-target="precios">Precios</a>
                    <div class="flex items-center gap-3">
                        <a href="/?login=required" class="btn-ghost text-sm">Iniciar Sesión</a>
                        <a href="/?login=required" class="btn-primary text-sm">Mi Panel</a>
                    </div>
                </div>

                <!-- Mobile Menu Button -->
                <button @click="toggleMenu" class="lg:hidden p-2 text-carbon btn-ghost" aria-label="Abrir menú" aria-expanded="false" aria-controls="mobile-menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="menuOpen ? 'M6 18L18 6M6 6l12 12' : 'M4 6h16M4 12h16M4 18h16'"/>
                    </svg>
                </button>
            </div>

            <!-- Mobile Menu Drawer -->
            <div id="mobile-menu" x-show="menuOpen" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 -translate-x-full" x-transition:enter-end="opacity-100 translate-x-0" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-x-0" x-transition:leave-end="opacity-0 -translate-x-full" class="lg:hidden fixed inset-y-0 right-0 z-50 w-full max-w-sm bg-marfil shadow-xl transform" role="navigation" aria-label="Menú móvil">
                <div class="flex flex-col h-full p-6">
                    <div class="flex items-center justify-between mb-8">
                        <a href="/" class="flex items-center gap-2 text-carbon font-editorial text-xl font-medium" data-action="scroll" data-target="home">
                            <svg class="w-9 h-9 text-dorado" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>
                            <span>SAS Invitaciones</span>
                        </a>
                        <button @click="closeMenu" class="p-2 text-carbon/50 hover:text-carbon hover:bg-gris-suave rounded-lg transition" aria-label="Cerrar menú">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <nav class="flex flex-col gap-3 flex-1">
                        <a href="#catalogo" @click="closeMenu" class="btn-ghost text-base w-full text-left" data-action="scroll" data-target="catalogo">Catálogo</a>
                        <a href="#como-funciona" @click="closeMenu" class="btn-ghost text-base w-full text-left" data-action="scroll" data-target="como-funciona">Cómo Funciona</a>
                        <a href="#beneficios" @click="closeMenu" class="btn-ghost text-base w-full text-left" data-action="scroll" data-target="beneficios">Beneficios</a>
                        <a href="#precios" @click="closeMenu" class="btn-ghost text-base w-full text-left" data-action="scroll" data-target="precios">Precios</a>
                        <div class="pt-4 border-t border-gris-suave flex flex-col gap-2">
                            <a href="/?login=required" @click="closeMenu" class="btn-ghost text-base w-full text-center">Iniciar Sesión</a>
                            <a href="/?login=required" @click="closeMenu" class="btn-primary text-base w-full text-center">Mi Panel</a>
                        </div>
                    </nav>
                </div>
            </div>
        </div>
    </nav>

    <main>
        <!-- ===== HERO SECTION ===== -->
        <section class="relative min-h-screen flex items-center justify-center pt-20 lg:pt-24 overflow-hidden" aria-labelledby="hero-title">
            <!-- Fondo decorativo -->
            <div class="absolute inset-0" aria-hidden="true">
                <div class="absolute top-24 left-12 w-80 h-80 bg-dorado-suave/15 rounded-full blur-3xl animate-float"></div>
                <div class="absolute bottom-24 right-12 w-96 h-96 bg-dorado/10 rounded-full blur-3xl animate-float" style="animation-delay: 1.5s;"></div>
            </div>

            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-24 lg:py-40">
                <div class="grid lg:grid-cols-2 gap-14 lg:gap-24 items-center">
                    <!-- Contenido textual -->
                    <div class="text-center lg:text-left animate-fade-in-up">
                        <span class="inline-block px-4 py-1.5 bg-dorado-suave/20 text-dorado text-sm font-medium rounded-full mb-6">Nuevo: Álbum colaborativo en vivo</span>
                        
                        <h1 id="hero-title" class="font-editorial text-4xl sm:text-5xl lg:text-6xl xl:text-7xl font-medium leading-tight text-carbon mb-6">
                            Invitaciones digitales que <span class="text-dorado">cautivan</span> y <span class="text-dorado">conectan</span>
                        </h1>
                        
                        <p class="text-lg lg:text-xl text-carbon/60 mb-10 max-w-xl mx-auto lg:mx-0 leading-relaxed">
                            Diseña, personaliza y comparte invitaciones interactivas con pases por familia, mapa GPS, confirmación por WhatsApp y álbum de fotos colaborativo. Todo en una sola plataforma.
                        </p>
                        
                        <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start">
                            <a href="#catalogo" class="btn-primary" data-action="scroll" data-target="catalogo">
                                Ver Catálogo de Plantillas
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                                </svg>
                            </a>
                            <a href="#como-funciona" class="btn-secondary" data-action="scroll" data-target="como-funciona">
                                Cómo Funciona
                            </a>
                        </div>

                        <!-- Trust signals -->
                        <div class="mt-14 flex flex-wrap items-center justify-center lg:justify-start gap-7 text-sm text-carbon/50">
                            <span class="flex items-center gap-1.5">
                                <svg class="w-4.5 h-4.5 text-dorado" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                Pago seguro con Mercado Pago
                            </span>
                            <span class="flex items-center gap-1.5">
                                <svg class="w-4.5 h-4.5 text-dorado" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                Sin comisiones ocultas
                            </span>
                            <span class="flex items-center gap-1.5">
                                <svg class="w-4.5 h-4.5 text-dorado" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                Soporte en México
                            </span>
                        </div>
                    </div>

                    <!-- Mockup teléfono interactivo — Canvas Generativo -->
                    <div class="relative animate-fade-in-up" style="animation-delay: 200ms;" aria-hidden="true">
                        <div class="max-w-sm mx-auto">
                            <!-- Marco del teléfono -->
                            <div class="relative bg-carbon rounded-[44px] p-2 shadow-[0_30px_80px_-12px_rgba(28,25,23,0.35)]">
                                <div class="bg-marfil rounded-[42px] overflow-hidden aspect-[9/19.5] relative">
                                    <!-- Pantalla de la invitación demo — Canvas Boda -->
                                    <div class="h-full relative overflow-hidden" 
                                         data-illustration="boda" 
                                         data-animate="true" 
                                         data-width="360" 
                                         data-height="640"
                                         style="position: absolute; inset: 0;">
                                    </div>
                                    <!-- Header invitación (overlay) -->
                                    <div class="absolute top-0 left-0 right-0 h-14 bg-gradient-to-r from-dorado to-dorado-suave" aria-hidden="true"></div>
                                        
                                        <!-- Contenido invitación -->
                                        <div class="p-7 pt-20 space-y-5 text-center">
                                            <div class="font-editorial text-2xl text-carbon">Sofía & Mateo</div>
                                            <div class="text-dorado font-medium">15 de Marzo, 2025 · 16:00 hrs</div>
                                            
                                            <!-- Cuenta regresiva demo funcional -->
                                            <div class="flex justify-center gap-2.5 mt-2" role="timer" aria-label="Cuenta regresiva">
                                                <div class="bg-carbon text-marfil px-4 py-3 rounded-xl min-w-[64px]">
                                                    <div class="font-mono text-2xl font-bold" id="demo-dias">42</div>
                                                    <div class="text-xs text-dorado uppercase tracking-wide">Días</div>
                                                </div>
                                                <div class="bg-carbon text-marfil px-4 py-3 rounded-xl min-w-[64px]">
                                                    <div class="font-mono text-2xl font-bold" id="demo-horas">18</div>
                                                    <div class="text-xs text-dorado uppercase tracking-wide">Horas</div>
                                                </div>
                                                <div class="bg-carbon text-marfil px-4 py-3 rounded-xl min-w-[64px]">
                                                    <div class="font-mono text-2xl font-bold" id="demo-mins">30</div>
                                                    <div class="text-xs text-dorado uppercase tracking-wide">Min</div>
                                                </div>
                                            </div>

                                            <!-- Pase VIP -->
                                            <div class="mt-8 p-5 bg-gradient-to-r from-dorado to-dorado-suave rounded-2xl text-carbon">
                                                <div class="flex items-center justify-center gap-2 mb-3">
                                                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M18 10c0 3.866-3.582 7-8 7a8.841 8.841 0 01-4.083-.98L2 17l1.338-3.123C2.493 12.767 2 11.434 2 10c0-3.866 3.582-7 8-7s8 3.134 8 7zM7 9H5v2h2V9zm8 0h-2v2h2V9zM9 9h2v2H9V9z" clip-rule="evenodd"/></svg>
                                                    <span class="font-medium text-lg">Pase VIP</span>
                                                </div>
                                                <div class="text-base">Válido para <span class="font-bold text-lg">4 personas</span></div>
                                                <div class="text-sm mt-1 opacity-90">Familia Hernández López</div>
                                            </div>

                                            <!-- Botones acción FUNCIONALES -->
                                            <div class="flex gap-3 mt-8">
                                                <button 
                                                    class="demo-btn bg-dorado text-carbon hover:bg-dorado-suave hover:shadow-lg" 
                                                    @click="openDemoModal('rsvp')"
                                                    aria-label="Confirmar asistencia (demo)">
                                                    <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    Confirmar Asistencia
                                                </button>
                                                <button 
                                                    class="demo-btn bg-carbon text-marfil hover:bg-carbon/90 hover:shadow-lg" 
                                                    @click="openDemoModal('map')"
                                                    aria-label="Abrir en Google Maps (demo)">
                                                    <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 0111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                                    Ubicación
                                                </button>
                                            </div>

                                            <!-- Álbum fotos mini -->
                                            <div class="mt-8 pt-5 border-t border-gris-suave">
                                                <div class="text-xs text-carbon/50 mb-3">Álbum colaborativo en vivo</div>
                                                <div class="flex justify-center gap-1.5">
                                                    <div class="w-12 h-12 bg-dorado-suave/30 rounded-xl relative overflow-hidden">
                                                        <div class="absolute inset-0 bg-gradient-to-br from-dorado to-dorado-suave/50 rounded-xl opacity-60"></div>
                                                    </div>
                                                    <div class="w-12 h-12 bg-dorado-suave/30 rounded-xl relative overflow-hidden">
                                                        <div class="absolute inset-0 bg-gradient-to-br from-dorado-suave to-dorado/50 rounded-xl opacity-60"></div>
                                                    </div>
                                                    <div class="w-12 h-12 bg-dorado-suave/30 rounded-xl relative overflow-hidden">
                                                        <div class="absolute inset-0 bg-gradient-to-br from-dorado/50 to-dorado-suave rounded-xl opacity-60"></div>
                                                    </div>
                                                    <div class="w-12 h-12 bg-gris-suave rounded-xl flex items-center justify-center">
                                                        <span class="text-carbon/40 text-xs">+12</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Indicador "Demo interactiva" -->
                            <p class="text-center text-sm text-carbon/50 mt-5">Demo interactiva · Haz clic en los botones</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Scroll indicator -->
            <div class="absolute bottom-10 left-1/2 -translate-x-1/2 animate-bounce" aria-hidden="true">
                <svg class="w-7 h-7 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                </svg>
            </div>
        </section>

        <!-- ===== CÓMO FUNCIONA ===== -->
        <section id="como-funciona" class="py-24 lg:py-40 bg-blanco" aria-labelledby="como-title">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <header class="text-center mb-20 animate-fade-in-up">
                    <h2 id="como-title" class="font-editorial text-3xl sm:text-4xl lg:text-5xl xl:text-6xl font-medium text-carbon mb-5">
                        En <span class="text-dorado">3 pasos</span> tu invitación lista
                    </h2>
                    <p class="text-lg lg:text-xl text-carbon/60 max-w-2xl mx-auto leading-relaxed">
                        Simplificamos todo el proceso para que te enfoques en disfrutar tu evento
                    </p>
                </header>

                <div class="grid md:grid-cols-3 gap-8">
                    <article class="text-center p-10 bg-marfil rounded-3xl border border-gris-suave hover:border-dorado/50 transition-all duration-500 animate-fade-in-up stagger-1">
                        <div class="w-20 h-20 mx-auto mb-7 bg-dorado-suave/20 rounded-2xl flex items-center justify-center">
                            <svg class="w-10 h-10 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9l11 11"/>
                            </svg>
                        </div>
                        <h3 class="font-editorial text-xl font-medium text-carbon mb-4">1. Elige tu diseño</h3>
                        <p class="text-carbon/60 leading-relaxed">
                            Explora nuestro catálogo por categoría: Bodas, XV Años, Bautizos, Infantiles. 
                            Ver demo en vivo antes de decidir.
                        </p>
                    </article>

                    <article class="text-center p-10 bg-marfil rounded-3xl border border-gris-suave hover:border-dorado/50 transition-all duration-500 animate-fade-in-up stagger-2">
                        <div class="w-20 h-20 mx-auto mb-7 bg-dorado-suave/20 rounded-2xl flex items-center justify-center">
                            <svg class="w-10 h-10 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                        </div>
                        <h3 class="font-editorial text-xl font-medium text-carbon mb-4">2. Personaliza y envía</h3>
                        <p class="text-carbon/60 leading-relaxed">
                            Edita textos, fecha, ubicaciones con Google Maps, colores, música y mesa de regalos. 
                            Genera links únicos por familia y envía por WhatsApp.
                        </p>
                    </article>

                    <article class="text-center p-10 bg-marfil rounded-3xl border border-gris-suave hover:border-dorado/50 transition-all duration-500 animate-fade-in-up stagger-3">
                        <div class="w-20 h-20 mx-auto mb-7 bg-dorado-suave/20 rounded-2xl flex items-center justify-center">
                            <svg class="w-10 h-10 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <h3 class="font-editorial text-xl font-medium text-carbon mb-4">3. Recibe confirmaciones</h3>
                        <p class="text-carbon/60 leading-relaxed">
                            Tus invitados confirman cuántos pases usan y dejan mensajes. 
                            Fotos del evento subidas directo al álbum privado. Todo en tiempo real.
                        </p>
                    </article>
                </div>
            </div>
        </section>

        <!-- ===== CATÁLOGO DE PLANTILLAS (REDISEÑADO) ===== -->
        <section id="catalogo" class="catalogo-section" aria-labelledby="catalogo-title">
            <div class="container">
                <div class="catalogo-header animate-fade-in-up">
                    <h2 id="catalogo-title" class="font-editorial text-3xl sm:text-4xl lg:text-5xl xl:text-6xl font-medium text-carbon mb-5">
                        Catálogo de <span class="text-dorado">Plantillas</span>
                    </h2>
                    <p class="text-lg lg:text-xl text-carbon/60 max-w-2xl mx-auto mb-10 leading-relaxed">
                        Diseños elegantes para cada ocasión. Filtra por categoría y prueba el demo en vivo.
                    </p>

                    <!-- Filtros de categoría -->
                    <div class="filtros-catalogo" role="tablist" aria-label="Filtrar plantillas por categoría">
                        <template x-for="cat in categories" :key="cat.value">
                            <button 
                                @click="filterTemplates(cat.value)"
                                :class="[activeCategory === cat.value ? 'filtro-btn active' : 'filtro-btn', 'btn-filter']"
                                role="tab" 
                                :aria-selected="activeCategory === cat.value"
                                :aria-controls="cat.value"
                                :id="'tab-' + cat.value"
                                type="button">
                                <span x-text="cat.label"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Cuadrícula de Plantillas -->
                <div class="plantillas-grid" role="list" id="templates-grid">
                    <template x-for="template in filteredTemplates" :key="template.id">
                        <article 
                            class="plantilla-card animate-fade-in-up" 
                            role="listitem"
                            :data-id="template.id"
                            :data-category="template.category"
                            :class="template.visible ? '' : 'hidden'">
                            
                            <!-- Vista Previa Tipo Celular con Tema — Canvas Generativo -->
                            <div class="mockup-preview" 
                                 :class="['tema-' + template.category]" 
                                 :data-illustration="template.category"
                                 data-animate="true"
                                 data-width="360"
                                 data-height="640"
                                 style="position: relative; overflow: hidden;">
                                <span class="precio-badge" x-text="formatPrice(template.price)"></span>
                                <template x-if="template.previewUrl">
                                    <span class="preview-full-badge pointer-events-none">Vista completa ↗</span>
                                </template>
                                <div class="mockup-contenido">
                                    <span class="etiqueta-evento" x-text="getCategoryLabelUpper(template.category)"></span>
                                    <h4 class="titulo-invitacion" x-text="getDemoHostNames(template.category)"></h4>
                                    <div class="ornamento" x-html="getThemeOrnament(template.category)"></div>
                                    <p class="fecha-invitacion" x-text="getDemoDate(template.category)"></p>
                                    <p class="lugar-invitacion" x-text="getDemoLocation(template.category)"></p>
                                    <span class="btn-simulado" x-text="getDemoCTA(template.category)"></span>
                                </div>
                            </div>
                            
                            <!-- Pie de la tarjeta -->
                            <div class="card-info">
                                <h3 class="font-editorial text-lg font-medium text-carbon mb-1.5" x-text="template.name"></h3>
                                <p class="text-sm text-carbon/50 mb-4" x-text="template.description"></p>
                                <div class="card-acciones">
                                    <button 
                                        class="btn-outline flex-1 px-4 py-2.5 rounded-xl font-medium text-sm transition-all duration-300 focus:ring-2 focus:ring-dorado focus:ring-offset-2"
                                        @click="openDemo(template.id)"
                                        type="button"
                                        :aria-label="'Ver demo de ' + template.name">
                                        <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        Ver Demo
                                    </button>
                                    <button 
                                        class="btn-primary flex-1 px-4 py-2.5 rounded-xl font-medium text-sm transition-all duration-300 focus:ring-2 focus:ring-carbon focus:ring-offset-2"
                                        @click="startPurchase(template.id)"
                                        type="button"
                                        :aria-label="'Comprar ' + template.name + ' por ' + formatPrice(template.price)">
                                        <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                                        Seleccionar
                                    </button>
                                </div>
                            </div>
                        </article>
                    </template>
                </div>

                <!-- Empty state -->
                <div id="empty-state" class="hidden text-center py-20 animate-fade-in-up" role="status" aria-live="polite">
                    <svg class="w-20 h-20 mx-auto mb-5 text-dorado/30" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <p class="text-carbon/50" x-text="emptyMessage"></p>
                </div>

                <!-- Botón inferior bien separado para evitar encimamientos -->
                <div class="catalogo-footer animate-fade-in-up">
                    <a href="/?login=required" class="btn-ver-todas" data-action="scroll" data-target="login">
                        Ver Todas las Plantillas →
                    </a>
                </div>
            </div>
        </section>

        <!-- ===== BENEFICIOS ===== -->
        <section id="beneficios" class="py-24 lg:py-40 bg-blanco" aria-labelledby="beneficios-title">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <header class="text-center mb-20 animate-fade-in-up">
                    <h2 id="beneficios-title" class="font-editorial text-3xl sm:text-4xl lg:text-5xl xl:text-6xl font-medium text-carbon mb-5">
                        Todo lo que necesitas en <span class="text-dorado">una sola plataforma</span>
                    </h2>
                    <p class="text-lg lg:text-xl text-carbon/60 max-w-2xl mx-auto leading-relaxed">
                        Características diseñadas para que tu evento sea inolvidable y sin estrés
                    </p>
                </header>

                <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-7">
                    <template x-for="(benefit, index) in benefits" :key="benefit.title">
                        <article class="p-8 bg-marfil rounded-3xl border border-gris-suave text-center animate-fade-in-up" :style="'animation-delay: ' + (index * 80) + 'ms'">
                            <div class="w-18 h-18 mx-auto mb-6 bg-dorado-suave/20 rounded-2xl flex items-center justify-center">
                                <svg class="w-9 h-9 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true" x-html="benefit.icon"></svg>
                            </div>
                            <h3 class="font-editorial text-lg font-medium text-carbon mb-3" x-text="benefit.title"></h3>
                            <p class="text-sm text-carbon/60 leading-relaxed" x-text="benefit.description"></p>
                        </article>
                    </template>
                </div>
            </div>
        </section>

        <!-- ===== PRECIOS / CTA FINAL ===== -->
        <section id="precios" class="py-24 lg:py-40 bg-carbon text-marfil" aria-labelledby="precios-title">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <header class="text-center mb-20 animate-fade-in-up">
                    <h2 id="precios-title" class="font-editorial text-3xl sm:text-4xl lg:text-5xl xl:text-6xl font-medium mb-5">
                        Precios transparentes, <span class="text-dorado">sin sorpresas</span>
                    </h2>
                    <p class="text-lg lg:text-xl text-marfil/60 max-w-2xl mx-auto leading-relaxed">
                        Pagas solo por la plantilla que elijas. Sin suscripciones, sin comisiones por invitado.
                    </p>
                </header>

                <div class="grid md:grid-cols-3 gap-8 max-w-5xl mx-auto">
                    <template x-for="(plan, index) in pricingPlans" :key="plan.title">
                        <article class="p-9 rounded-3xl text-center animate-fade-in-up" :style="'animation-delay: ' + (index * 100) + 'ms'" :class="plan.popular ? 'bg-marfil/5 border-2 border-dorado relative' : 'bg-marfil/5 border border-gris-suave'">
                            <template x-if="plan.popular">
                                <div class="absolute -top-4 left-1/2 -translate-x-1/2 bg-dorado text-carbon text-xs font-medium px-4 py-1.5 rounded-full">Más Popular</div>
                            </template>
                            <h3 class="font-editorial text-xl font-medium text-marfil mb-3" x-text="plan.title"></h3>
                            <p class="text-marfil/50 text-sm mb-7" x-text="plan.price"></p>
                            <ul class="space-y-3.5 text-left text-marfil/80 text-sm mb-10">
                                <template x-for="feature in plan.features" :key="feature">
                                    <li class="flex items-center gap-2.5">
                                        <svg class="w-5 h-5 text-dorado flex-shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        <span x-text="feature"></span>
                                    </li>
                                </template>
                            </ul>
                            <a :href="plan.cta.href" class="inline-block w-full px-7 py-3.5 font-medium rounded-xl transition-all duration-300" :class="plan.cta.variant === 'primary' ? 'bg-dorado text-carbon hover:bg-dorado-suave hover:shadow-lg' : 'border-2 border-dorado text-dorado hover:bg-dorado/5'" x-text="plan.cta.text"></a>
                        </article>
                    </template>
                </div>

                <div class="text-center mt-20 animate-fade-in-up">
                    <p class="text-marfil/50 mb-5">¿Tienes dudas? Escríbenos por WhatsApp</p>
                    <a href="https://wa.me/521XXXXXXXXXX" target="_blank" rel="noopener" class="inline-flex items-center gap-2.5 px-7 py-3.5 bg-emerald-600 text-white font-medium rounded-xl hover:bg-emerald-700 hover:shadow-lg transition-all duration-300">
                        <svg class="w-5.5 h-5.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.182.284-.85.284-.85l-.015-.015c0-.149-.298-.52-.477-.735a5.378 5.378 0 00-1.13-.215 10.14 10.14 0 00-1.587-.033c-.525 0-1.017.023-1.517.068-.595.053-1.105.337-1.444.803-.347.467-.51 1.333-.496 1.709.017.446.36 2.127 1.23 3.52.93 1.514 2.273 3.02 3.086 3.614.855.628 1.49.84 2.2.95.723.118 1.274.038 1.696-.249.42-.287.793-.733 1.062-1.268.264-.528.464-1.268.546-1.557.08-.297.107-.447.118-.597.01-.163-.046-.361-.124-.547l-.03-.067c-.04-.1-.163-.297-.215-.386a.684.684 0 00-.249-.192.552.552 0 00-.313.032c-.174.133-.52.574-.68 1.181-.174.639-.297 1.206-.313 1.384-.017.198-.045.394-.06.577l-.015.198a1.37 1.37 0 00.107.558c.134.313.405.88.844 1.56.438.68.834 1.18 1.13 1.418.327.264.61.374.916.41.337.047.708.03 1.062-.09.355-.118.723-.477.94-.948.208-.45.33-.977.356-1.145.02-.134.033-.298.046-.477a.64.64 0 00-.015-.284l-.005-.015c-.015-.134-.124-.33-.223-.577-.099-.249-.264-.477-.46-.627-.182-.15-.51-.33-.653-.477-.133-.133-.284-.223-.477-.223-.197 0-.395.033-.577.1l-.03.015a1.3 1.3 0 00-.223.386c-.1.223-.264.627-.386.948-.118.313-.223.68-.274.976l-.015.08a1.44 1.44 0 00.08.417c.099.36.386.88.76.96.164.047.347.015.51-.06.164-.09.374-.374.46-.577a.6.6 0 01.06-.558c.118-.374.198-.78.075-1.17-.09-.297-.284-.627-.46-.916a.72.72 0 00-.284-.223c-.163-.09-.374-.118-.56-.149-.182-.03-.395-.015-.577.015-.182.03-.348.118-.51.182-.163.064-.313.1-.49.134-.18.033-.347-.015-.53-.068-.18-.05-.347-.182-.49-.284l-.015-.015c-.107-.08-.254-.197-.386-.33-.118-.133-.254-.313-.33-.49-.075-.18-.118-.347-.134-.56-.015-.198-.015-.395-.015-.597 0-.198.015-.38.045-.597.03-.197.075-.43.15-.653a.54.54 0 01.314-.314c.149-.06.33-.075.547-.075.182 0 .363.015.53.06.18.045.36.18.49.284.117.09.208.208.313.33.107.117.223.254.284.416.06.163.09.33.09.51l-.005.08c0 .18-.015.363-.045.56-.015.118-.03.233-.06.347l-.015.08c-.03.118-.09.254-.15.386-.045.107-.107.208-.182.284-.075.075-.164.133-.284.182a.54.54 0 01-.314.06c-.134 0-.264-.015-.386-.06-.133-.03-.254-.075-.374-.118l-.005-.015c-.107-.033-.208-.09-.313-.149a.48.48 0 01-.149-.215c-.075-.107-.134-.233-.182-.374l-.015-.08c-.045-.164-.107-.33-.182-.49l-.015-.015a2.26 2.26 0 01-.15-.53c-.045-.3-.107-.547-.15-.834-.06-.284-.107-.558-.15-.834l-.015-.08a.72.72 0 01-.015-.395c0-.197.015-.395.045-.597a.64.64 0 01.107-.417c.06-.134.134-.254.223-.374.075-.118.164-.223.264-.33.134-.118.297-.208.477-.284.198-.075.395-.107.627-.107.198 0 .417.015.61.06.18.045.36.149.49.254.134.118.254.264.347.446.09.182.149.363.182.56 0 .198-.015.395-.045.597l-.015.08a1.37 1.37 0 00.123.577c.045.18.123.394.223.56.1.182.223.363.356.51.134.149.284.264.46.386.164.118.347.223.547.313.197.09.38.149.56.198.297.06.577.075.864.06.284 0 .577-.015.864-.06.313-.09.597-.223.844-.374.164-.134.33-.297.477-.49.133-.223.223-.477.264-.76.03-.284.045-.577.045-.864l.015-.08c0-.198-.03-.417-.075-.597-.045-.18-.107-.33-.182-.49l-.015-.015c-.134-.133-.348-.284-.577-.43a1.34 1.34 0 00-.43-.15c-.223 0-.46.03-.653.075-.223.045-.417.149-.577.254-.164.107-.313.233-.446.374a.76.76 0 00-.15.395c0 .198.03.417.075.597.045.18.107.33.182.49.075.163.164.313.264.46.09.149.18.297.284.43.107.133.233.254.374.374.149.118.297.208.46.284.18.075.363.118.547.134.197.015.395.015.597 0l.005.015c.18.015.363-.015.53-.06.164-.075.313-.174.46-.284.149-.118.284-.254.374-.43.075-.163.133-.33.182-.51l.015-.08c.03-.18.06-.36.075-.53.015-.18.015-.363 0-.547l-.015-.08c-.015-.18-.045-.363-.107-.547-.045-.164-.118-.313-.208-.446a.68.68 0 00-.297-.198c-.149-.045-.298-.075-.477-.075-.198 0-.395.03-.577.075-.18.045-.347.118-.49.198-.133.08-.254.164-.374.264l-.015.015c-.107.107-.208.223-.297.347-.09.118-.164.254-.233.395l-.015.015c-.075.133-.134.284-.182.446a.68.68 0 00-.015.347c0 .163.015.33.045.49.03.18.075.347.134.49.075.163.164.313.264.46.107.149.223.284.356.416.133.133.284.254.446.374.163.118.327.223.5.313.18.09.36.134.547.164.18.03.36-.015.53-.045.197-.06.374-.149.547-.254.163-.107.313-.223.46-.356l.005-.015c.107-.107.208-.223.297-.347.075-.118.149-.254.198-.395.045-.133.075-.284.09-.417.015-.149.015-.298.015-.446l-.005-.015c0-.149-.015-.298-.03-.446-.015-.133-.045-.264-.09-.395l-.005-.015c-.03-.107-.075-.208-.118-.313a.68.68 0 00-.264-.223c-.163-.09-.347-.118-.53-.134-.18-.015-.363-.015-.547 0l-.005.015c-.18.015-.347.045-.51.107-.149.06-.284.134-.416.223-.118.075-.233.164-.33.254-.107.09-.198.182-.284.284-.09.09-.164.182-.223.284-.075.09-.134.197-.182.313a.64.64 0 00-.015.33c0 .18.015.363.045.53.03.18.075.347.134.49l.015.015c.075.163.164.313.264.46.107.149.223.284.356.416.133.133.284.254.446.374.163.118.327.223.5.313.18.09.36.134.547.164.18.03.36-.015.53-.045.197-.06.374-.149.547-.254.163-.107.313-.223.46-.356l.005-.015c.107-.107.208-.223.297-.347.075-.118.149-.254.198-.395.045-.133.075-.284.09-.417.015-.149.015-.298.015-.446l-.005-.015c0-.149-.015-.298-.03-.446-.015-.133-.045-.264-.09-.395l-.005-.015c-.03-.107-.075-.208-.118-.313a.68.68 0 00-.264-.223c-.163-.09-.347-.118-.53-.134-.18-.015-.363-.015-.547 0l-.005.015c-.18.015-.347.045-.51.107-.149.06-.284.134-.416.223-.118.075-.233.164-.33.254-.107.09-.198.182-.284.284-.09.09-.164.182-.223.284-.075.09-.134.197-.182.313a.64.64 0 00-.015.33c0 .18.015.363.045.53.03.18.075.347.134.49l.015.015c.075.163.164.313.264.46.107.149.223.284.356.416.133.133.284.254.446.374.163.118.327.223.5.313.18.09.36.134.547.164.18.03.36-.015.53-.045.197-.06.374-.149.547-.254.163-.107.313-.223.46-.356l.005-.015c.107-.107.208-.223.297-.347.075-.118.149-.254.198-.395.045-.133.075-.284.09-.417.015-.149.015-.298.015-.446l-.005-.015c0-.149-.015-.298-.03-.446-.015-.133-.045-.264-.09-.395l-.005-.015c-.03-.107-.075-.208-.118-.313a.68.68 0 00-.264-.223c-.163-.09-.347-.118-.53-.134-.18-.015-.363-.015-.547 0l-.005.015c-.18.015-.347.045-.51.107-.149.06-.284.134-.416.223-.118.075-.233.164-.33.254-.107.09-.198.182-.284.284-.09.09-.164.182-.223.284-.075.09-.134.197-.182.313a.64.64 0 00-.015.33c0 .18.015.363.045.53.03.18.075.347.134.49"/></svg>
                        WhatsApp: +52 1 XXXX XXXX XX
                    </a>
                </div>
            </div>
        </section>
    </main>

    <!-- ===== FOOTER ===== -->
    <footer class="bg-carbon text-marfil/70 py-14 lg:py-20" role="contentinfo">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid md:grid-cols-4 gap-10 mb-14">
                <div class="md:col-span-2">
                    <a href="/" class="flex items-center gap-2 text-marfil font-editorial text-xl font-medium mb-5" aria-label="SAS Invitaciones - Inicio">
                        <svg class="w-9 h-9 text-dorado" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                        <span>SAS Invitaciones</span>
                    </a>
                    <p class="text-marfil/50 text-sm max-w-xs leading-relaxed">
                        Invitaciones digitales interactivas para eventos inolvidables en México. 
                        Pases personalizados, mapa GPS, confirmaciones y álbum colaborativo.
                    </p>
                </div>
                <nav aria-label="Enlaces rápidos">
                    <h4 class="font-medium text-marfil mb-5">Enlaces</h4>
                    <ul class="space-y-3 text-sm">
                        <li><a href="#catalogo" class="hover:text-dorado transition-colors" data-action="scroll" data-target="catalogo">Catálogo</a></li>
                        <li><a href="#como-funciona" class="hover:text-dorado transition-colors" data-action="scroll" data-target="como-funciona">Cómo Funciona</a></li>
                        <li><a href="#beneficios" class="hover:text-dorado transition-colors" data-action="scroll" data-target="beneficios">Beneficios</a></li>
                        <li><a href="#precios" class="hover:text-dorado transition-colors" data-action="scroll" data-target="precios">Precios</a></li>
                    </ul>
                </nav>
                <nav aria-label="Legal">
                    <h4 class="font-medium text-marfil mb-5">Legal</h4>
                    <ul class="space-y-3 text-sm">
                        <li><a href="#" class="hover:text-dorado transition-colors" data-action="modal" data-target="terminos">Términos y Condiciones</a></li>
                        <li><a href="#" class="hover:text-dorado transition-colors" data-action="modal" data-target="privacidad">Política de Privacidad</a></li>
                        <li><a href="#" class="hover:text-dorado transition-colors" data-action="modal" data-target="cookies">Política de Cookies</a></li>
                    </ul>
                </nav>
            </div>
            <div class="border-t border-marfil/10 pt-10 flex flex-col md:flex-row justify-between items-center gap-5">
                <p class="text-sm text-marfil/40">© 2025 SAS Invitaciones. Todos los derechos reservados.</p>
                <div class="flex gap-7">
                    <a href="#" class="text-marfil/50 hover:text-dorado transition-colors" aria-label="Instagram">
                        <svg class="w-5.5 h-5.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-3.584-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.79 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                    </a>
                    <a href="#" class="text-marfil/50 hover:text-dorado transition-colors" aria-label="Facebook">
                        <svg class="w-5.5 h-5.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path fill-rule="evenodd" d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" clip-rule="evenodd"/></svg>
                    </a>
                    <a href="#" class="text-marfil/50 hover:text-dorado transition-colors" aria-label="Twitter">
                        <svg class="w-5.5 h-5.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M23 3a10.9 10.9 0 01-3.14 1.53 4.48 4.48 0 00-7.86 3v1A10.66 10.66 0 013 4s-4 9 5 13a11.64 11.64 0 01-7 2c9 5 20 0 20-11.5a4.5 4.5 0 00-.08-.83A7.72 7.72 0 0023 3z"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </footer>

    <!-- ===== MODAL DEMO ===== -->
    <div x-show="demoModalOpen" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-carbon/40 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="demo-modal-title" @click.outside="closeDemoModal" @keydown.escape.window="closeDemoModal">
        <div class="modal-content">
            <header class="flex items-center justify-between p-6 border-b border-gris-suave">
                <h2 id="demo-modal-title" class="font-editorial text-xl font-medium text-carbon" x-text="demoModalTitle"></h2>
                <button @click="closeDemoModal" class="p-2.5 text-carbon/50 hover:text-carbon hover:bg-gris-suave rounded-xl transition" aria-label="Cerrar">
                    <svg class="w-5.5 h-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </header>
            
            <div class="p-6" x-html="demoModalContent"></div>
        </div>
    </div>

    <!-- ===== MODAL PURCHASE ===== -->
    <div x-show="purchaseModalOpen" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-carbon/40 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="purchase-modal-title" @click.outside="closePurchaseModal" @keydown.escape.window="closePurchaseModal">
        <div class="modal-content max-w-md">
            <header class="flex items-center justify-between p-6 border-b border-gris-suave">
                <h2 id="purchase-modal-title" class="font-editorial text-xl font-medium text-carbon">Comprar Plantilla</h2>
                <button @click="closePurchaseModal" class="p-2.5 text-carbon/50 hover:text-carbon hover:bg-gris-suave rounded-xl transition" aria-label="Cerrar">
                    <svg class="w-5.5 h-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </header>
            
            <div class="p-6" x-data="purchaseModal()">
                <template x-if="!processing">
                    <div class="text-center mb-7">
                        <svg class="w-18 h-18 mx-auto mb-5 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <h3 class="font-editorial text-lg font-medium text-carbon mb-2.5" x-text="selectedTemplate.name"></h3>
                        <p class="text-2xl font-bold text-dorado" x-text="formatPrice(selectedTemplate.price)"></p>
                    </div>
                    
                    <form @submit.prevent="submitPurchase" class="space-y-5">
                        <div>
                            <label class="block text-sm font-medium text-carbon mb-1.5">Email</label>
                            <input type="email" x-model="email" required autocomplete="email" class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="tu@email.com">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-carbon mb-1.5">Nombre completo</label>
                            <input type="text" x-model="name" required class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="María González">
                        </div>
                        <button type="submit" :disabled="submitting" class="w-full py-3.5 bg-dorado text-carbon font-medium rounded-xl hover:bg-dorado-suave hover:shadow-lg transition disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                            <template x-if="submitting">
                                <svg class="spinner"></svg>
                                Procesando...
                            </template>
                            <template x-if="!submitting">
                                Pagar con Mercado Pago
                                <svg class="w-5.5 h-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                            </template>
                        </button>
                    </form>
                </template>
                
                <template x-if="processing">
                    <div class="text-center py-10">
                        <svg class="spinner w-14 h-14 mx-auto mb-5 text-dorado"></svg>
                        <p class="text-carbon/60">Redirigiendo a Mercado Pago...</p>
                    </div>
                </template>
                
                <template x-if="error">
                    <div class="p-4 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-sm" role="alert" x-text="error"></div>
                </template>
            </div>
        </div>
    </div>

    <!-- ===== MODAL LEGALES ===== -->
    <div x-show="legalModalOpen" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-carbon/40 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="legal-modal-title" @click.outside="closeLegalModal" @keydown.escape.window="closeLegalModal">
        <div class="modal-content max-w-3xl">
            <header class="flex items-center justify-between p-6 border-b border-gris-suave">
                <h2 id="legal-modal-title" class="font-editorial text-xl font-medium text-carbon" x-text="legalModalTitle"></h2>
                <button @click="closeLegalModal" class="p-2.5 text-carbon/50 hover:text-carbon hover:bg-gris-suave rounded-xl transition" aria-label="Cerrar">
                    <svg class="w-5.5 h-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </header>
            
            <div class="p-6 max-h-[70vh] overflow-y-auto prose prose-carbon max-w-none" x-html="legalModalContent"></div>
        </div>
    </div>

    <!-- ===== MODAL LOGIN / REGISTRO ===== -->
    <div x-show="authModalOpen" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-carbon/40 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="auth-modal-title" @click.outside="closeAuthModal" @keydown.escape.window="closeAuthModal">
        <div class="modal-content max-w-md">
            <header class="flex items-center justify-between p-6 border-b border-gris-suave">
                <h2 id="auth-modal-title" class="font-editorial text-xl font-medium text-carbon" x-text="authModalTitle"></h2>
                <button @click="closeAuthModal" class="p-2.5 text-carbon/50 hover:text-carbon hover:bg-gris-suave rounded-xl transition" aria-label="Cerrar">
                    <svg class="w-5.5 h-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </header>
            
            <div class="p-6" x-data="authModal()">
                <!-- Pestañas Login / Registro -->
                <div class="flex mb-6 border-b border-gris-suave" role="tablist">
                    <button @click="authTab = 'login'" :class="authTab === 'login' ? 'border-dorado text-dorado' : 'border-transparent text-carbon/50'" class="flex-1 py-3 px-4 border-b-2 font-medium text-sm transition-colors" role="tab" :aria-selected="authTab === 'login'">Iniciar Sesión</button>
                    <button @click="authTab = 'register'" :class="authTab === 'register' ? 'border-dorado text-dorado' : 'border-transparent text-carbon/50'" class="flex-1 py-3 px-4 border-b-2 font-medium text-sm transition-colors" role="tab" :aria-selected="authTab === 'register'">Crear Cuenta</button>
                </div>

                <!-- Formulario LOGIN -->
                <template x-if="authTab === 'login'">
                    <form @submit.prevent="handleLogin" class="space-y-5" x-data="{ email: '', password: '', remember: false, loading: false, error: '' }">
                        <div x-show="error" x-transition class="p-3 bg-rose-50 border border-rose-200 text-rose-700 rounded-lg text-sm" x-text="error"></div>
                        
                        <div>
                            <label for="login-email" class="block text-sm font-medium text-carbon mb-1.5">Email</label>
                            <input type="email" id="login-email" x-model="email" required autocomplete="email" class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="tu@email.com">
                        </div>
                        
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="login-password" class="block text-sm font-medium text-carbon">Contraseña</label>
                                <a href="/public/recuperar_password.php" class="text-sm text-dorado hover:underline">¿Olvidaste tu contraseña?</a>
                            </div>
                            <input type="password" id="login-password" x-model="password" required autocomplete="current-password" class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="••••••••">
                        </div>
                        
                        <div class="flex items-center gap-2">
                            <input type="checkbox" id="login-remember" x-model="remember" class="w-4 h-4 text-dorado border-gris-suave rounded focus:ring-dorado">
                            <label for="login-remember" class="text-sm text-carbon/70 cursor-pointer">Recordarme</label>
                        </div>
                        
                        <button type="submit" :disabled="loading" class="w-full py-3.5 bg-dorado text-carbon font-medium rounded-xl hover:bg-dorado-suave hover:shadow-lg transition disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                            <template x-if="loading">
                                <svg class="spinner w-5 h-5"></svg>
                                Iniciando sesión...
                            </template>
                            <template x-if="!loading">
                                Iniciar Sesión
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14"/></svg>
                            </template>
                        </button>
                    </form>
                </template>

                <!-- Formulario REGISTRO -->
                <template x-if="authTab === 'register'">
                    <form @submit.prevent="handleRegister" class="space-y-5" x-data="{ nombre: '', email: '', password: '', password_confirm: '', telefono: '', loading: false, error: '', success: '' }">
                        <div x-show="error" x-transition class="p-3 bg-rose-50 border border-rose-200 text-rose-700 rounded-lg text-sm" x-text="error"></div>
                        <div x-show="success" x-transition class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-lg text-sm" x-text="success"></div>
                        
                        <div>
                            <label for="reg-nombre" class="block text-sm font-medium text-carbon mb-1.5">Nombre completo</label>
                            <input type="text" id="reg-nombre" x-model="nombre" required autocomplete="name" class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="María González">
                        </div>
                        
                        <div>
                            <label for="reg-email" class="block text-sm font-medium text-carbon mb-1.5">Email</label>
                            <input type="email" id="reg-email" x-model="email" required autocomplete="email" class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="tu@email.com">
                        </div>
                        
                        <div>
                            <label for="reg-telefono" class="block text-sm font-medium text-carbon mb-1.5">Teléfono (opcional)</label>
                            <input type="tel" id="reg-telefono" x-model="telefono" autocomplete="tel" class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="+52 1 55 1234 5678">
                        </div>
                        
                        <div>
                            <label for="reg-password" class="block text-sm font-medium text-carbon mb-1.5">Contraseña</label>
                            <input type="password" id="reg-password" x-model="password" required autocomplete="new-password" minlength="8" class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="Mínimo 8 caracteres">
                        </div>
                        
                        <div>
                            <label for="reg-password_confirm" class="block text-sm font-medium text-carbon mb-1.5">Confirmar contraseña</label>
                            <input type="password" id="reg-password_confirm" x-model="password_confirm" required autocomplete="new-password" minlength="8" class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="Repite la contraseña">
                        </div>
                        
                        <button type="submit" :disabled="loading" class="w-full py-3.5 bg-dorado text-carbon font-medium rounded-xl hover:bg-dorado-suave hover:shadow-lg transition disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                            <template x-if="loading">
                                <svg class="spinner w-5 h-5"></svg>
                                Creando cuenta...
                            </template>
                            <template x-if="!loading">
                                Crear mi cuenta
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                            </template>
                        </button>
                        
                        <p class="text-center text-xs text-carbon/50">Al crear tu cuenta aceptas nuestros <a href="#" @click.prevent="openLegalModal('terminos')" class="text-dorado hover:underline">Términos</a> y <a href="#" @click.prevent="openLegalModal('privacidad')" class="text-dorado hover:underline">Política de Privacidad</a></p>
                    </form>
                </template>

                <div class="mt-6 text-center text-sm text-carbon/50">
                    <template x-if="authTab === 'login'">
                        ¿No tienes cuenta? <button @click="authTab = 'register'" class="text-dorado font-medium hover:underline">Crear una</button>
                    </template>
                    <template x-if="authTab === 'register'">
                        ¿Ya tienes cuenta? <button @click="authTab = 'login'" class="text-dorado font-medium hover:underline">Iniciar sesión</button>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== ALPINE.JS COMPONENT ===== -->
    <script>
        // ============================================
        // DATOS DE PLANTILLAS CON ILUSTRACIONES SVG ÚNICAS
        // ============================================
        const TEMPLATES_DATA = [
            {
                id: 'boda-clasica',
                name: 'Elegancia Clásica',
                category: 'boda',
                price: 1299,
                description: 'Bodas · Tipografía serif, detalles dorados',
                illustration: `
                    <svg viewBox="0 0 400 500" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="bg1" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#FAF7F2"/>
                                <stop offset="100%" stop-color="#E8E4DD"/>
                            </linearGradient>
                            <linearGradient id="gold1" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#B8860B"/>
                                <stop offset="100%" stop-color="#D4A843"/>
                            </linearGradient>
                        </defs>
                        <rect width="400" height="500" fill="url(#bg1)"/>
                        <rect x="24" y="24" width="352" height="452" fill="none" stroke="url(#gold1)" stroke-width="2.5" rx="16"/>
                        <rect x="36" y="36" width="328" height="428" fill="none" stroke="url(#gold1)" stroke-width="1.5" rx="10" stroke-dasharray="14,8"/>
                        <text x="200" y="160" text-anchor="middle" font-family="Georgia, serif" font-size="30" font-weight="600" fill="#1C1917">Elegancia Clásica</text>
                        <text x="200" y="200" text-anchor="middle" font-family="Georgia, serif" font-size="17" fill="#B8860B">Invitación de Boda</text>
                        <line x1="140" y1="225" x2="260" y2="225" stroke="url(#gold1)" stroke-width="2.5"/>
                        <circle cx="200" cy="300" r="55" fill="none" stroke="url(#gold1)" stroke-width="2.5"/>
                        <text x="200" y="308" text-anchor="middle" font-size="32" fill="#B8860B">💍</text>
                        <text x="200" y="385" text-anchor="middle" font-family="Georgia, serif" font-size="20" fill="#1C1917">15 de Marzo, 2025</text>
                        <text x="200" y="415" text-anchor="middle" font-family="Georgia, serif" font-size="15" fill="#666">16:00 hrs • Hacienda Los Laureles</text>
                    </svg>
                `
            },
            {
                id: 'boda-editorial',
                name: 'Invitación Clásica',
                category: 'boda',
                price: 1599,
                description: 'Bodas · Editorial clásica, monograma y RSVP interactivo',
                previewUrl: 'plantilla-clasica.html',
                illustration: `
                    <svg viewBox="0 0 400 500" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="bg7" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#FAF7F2"/>
                                <stop offset="100%" stop-color="#E8E4DD"/>
                            </linearGradient>
                            <linearGradient id="gold7" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#A6833B"/>
                                <stop offset="100%" stop-color="#B8860B"/>
                            </linearGradient>
                        </defs>
                        <rect width="400" height="500" fill="url(#bg7)"/>
                        <rect x="24" y="24" width="352" height="452" fill="none" stroke="url(#gold7)" stroke-width="1.5" rx="8"/>
                        <rect x="32" y="32" width="336" height="436" fill="none" stroke="url(#gold7)" stroke-width="0.75" rx="5"/>
                        <circle cx="200" cy="105" r="34" fill="none" stroke="url(#gold7)" stroke-width="1.5"/>
                        <text x="200" y="113" text-anchor="middle" font-family="Georgia, serif" font-style="italic" font-size="20" fill="#A6833B">S &amp; M</text>
                        <text x="200" y="195" text-anchor="middle" font-family="Georgia, serif" font-size="30" font-weight="600" fill="#1C1917">Invitación Clásica</text>
                        <text x="200" y="232" text-anchor="middle" font-family="Georgia, serif" font-size="15" letter-spacing="3" fill="#B8860B">EDITORIAL</text>
                        <line x1="150" y1="262" x2="250" y2="262" stroke="url(#gold7)" stroke-width="1"/>
                        <circle cx="200" cy="262" r="3" fill="#B8860B"/>
                        <text x="200" y="345" text-anchor="middle" font-family="Georgia, serif" font-size="26" fill="#1C1917">13 · Nov · 2027</text>
                        <text x="200" y="385" text-anchor="middle" font-family="Georgia, serif" font-size="15" fill="#666">17:00 hrs • Jardín Real</text>
                        <text x="200" y="435" text-anchor="middle" font-family="Georgia, serif" font-style="italic" font-size="14" fill="#A6833B">Será honor contar contigo</text>
                    </svg>
                `
            },
            {
                id: 'boda-floral',
                name: 'Flores de Primavera',
                category: 'boda',
                price: 1199,
                description: 'Bodas · Ilustraciones botánicas en acuarela',
                illustration: `
                    <svg viewBox="0 0 400 500" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="bg2" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#FAF7F2"/>
                                <stop offset="100%" stop-color="#F5E6E6"/>
                            </linearGradient>
                            <linearGradient id="rose1" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#C47A7A"/>
                                <stop offset="100%" stop-color="#E8A8A8"/>
                            </linearGradient>
                        </defs>
                        <rect width="400" height="500" fill="url(#bg2)"/>
                        <rect x="24" y="24" width="352" height="452" fill="none" stroke="url(#rose1)" stroke-width="2.5" rx="16"/>
                        <g fill="url(#rose1)" opacity="0.25">
                            <ellipse cx="80" cy="80" rx="35" ry="22"/>
                            <ellipse cx="320" cy="80" rx="35" ry="22"/>
                            <ellipse cx="80" cy="420" rx="35" ry="22"/>
                            <ellipse cx="320" cy="420" rx="35" ry="22"/>
                        </g>
                        <circle cx="200" cy="270" r="65" fill="none" stroke="url(#rose1)" stroke-width="2.5"/>
                        <text x="200" y="278" text-anchor="middle" font-size="38">🌸</text>
                        <text x="200" y="165" text-anchor="middle" font-family="Georgia, serif" font-size="30" font-weight="600" fill="#1C1917">Flores de Primavera</text>
                        <text x="200" y="205" text-anchor="middle" font-family="Georgia, serif" font-size="17" fill="#C47A7A">Invitación de Boda</text>
                        <text x="200" y="370" text-anchor="middle" font-family="Georgia, serif" font-size="20" fill="#1C1917">20 de Abril, 2025</text>
                        <text x="200" y="398" text-anchor="middle" font-family="Georgia, serif" font-size="15" fill="#666">17:00 hrs • Jardín Botánico</text>
                    </svg>
                `
            },
            {
                id: 'xv-brillo',
                name: 'XV Años Brillo',
                category: 'xv_anos',
                price: 1499,
                description: 'XV Años · Efectos de luz, cuenta regresiva',
                illustration: `
                    <svg viewBox="0 0 400 500" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="bg3" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#1C1917"/>
                                <stop offset="100%" stop-color="#2D2A27"/>
                            </linearGradient>
                            <linearGradient id="gold3" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#B8860B"/>
                                <stop offset="100%" stop-color="#FFD700"/>
                            </linearGradient>
                            <radialGradient id="glow1" cx="50%" cy="50%" r="50%">
                                <stop offset="0%" stop-color="#FFD700" stop-opacity="0.35"/>
                                <stop offset="100%" stop-color="#B8860B" stop-opacity="0"/>
                            </radialGradient>
                        </defs>
                        <rect width="400" height="500" fill="url(#bg3)"/>
                        <circle cx="200" cy="200" r="200" fill="url(#glow1)"/>
                        <rect x="24" y="24" width="352" height="452" fill="none" stroke="url(#gold3)" stroke-width="2.5" rx="16"/>
                        <text x="200" y="165" text-anchor="middle" font-family="Georgia, serif" font-size="34" font-weight="700" fill="#FFD700">XV Años</text>
                        <text x="200" y="205" text-anchor="middle" font-family="Georgia, serif" font-size="19" fill="#D4A843">Quinceañera</text>
                        <text x="200" y="305" text-anchor="middle" font-family="Georgia, serif" font-size="90" font-weight="700" fill="url(#gold3)">15</text>
                        <rect x="120" y="345" width="160" height="65" rx="14" fill="#1C1917" stroke="url(#gold3)" stroke-width="2.5"/>
                        <text x="200" y="385" text-anchor="middle" font-family="monospace" font-size="28" fill="#FFD700">42:18:30</text>
                        <text x="200" y="410" text-anchor="middle" font-family="Georgia, serif" font-size="15" fill="#D4A843">Días  Horas  Min</text>
                        <text x="200" y="455" text-anchor="middle" font-family="Georgia, serif" font-size="18" fill="#D4A843">12 de Agosto, 2025 · 19:00 hrs</text>
                    </svg>
                `
            },
            {
                id: 'xv-clasica',
                name: 'XV Años Clásica',
                category: 'xv_anos',
                price: 1599,
                description: 'XV Años · Editorial luminosa, monograma y RSVP interactivo',
                previewUrl: 'plantilla-xv.html',
                illustration: `
                    <svg viewBox="0 0 400 500" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="bg8" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#FBF1F1"/>
                                <stop offset="100%" stop-color="#FAF7F2"/>
                            </linearGradient>
                            <linearGradient id="gold8" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#A6833B"/>
                                <stop offset="100%" stop-color="#B8860B"/>
                            </linearGradient>
                        </defs>
                        <rect width="400" height="500" fill="url(#bg8)"/>
                        <rect x="24" y="24" width="352" height="452" fill="none" stroke="url(#gold8)" stroke-width="1.5" rx="8"/>
                        <rect x="32" y="32" width="336" height="436" fill="none" stroke="url(#gold8)" stroke-width="0.75" rx="5"/>
                        <circle cx="200" cy="105" r="34" fill="none" stroke="url(#gold8)" stroke-width="1.5"/>
                        <text x="200" y="113" text-anchor="middle" font-family="Georgia, serif" font-style="italic" font-size="22" fill="#A6833B">XV</text>
                        <text x="200" y="195" text-anchor="middle" font-family="Georgia, serif" font-size="30" font-weight="600" fill="#1C1917">XV Años Clásica</text>
                        <text x="200" y="232" text-anchor="middle" font-family="Georgia, serif" font-size="15" letter-spacing="3" fill="#B8860B">QUINCE AÑOS</text>
                        <line x1="150" y1="262" x2="250" y2="262" stroke="url(#gold8)" stroke-width="1"/>
                        <circle cx="200" cy="262" r="3.5" fill="#B76E79"/>
                        <text x="200" y="345" text-anchor="middle" font-family="Georgia, serif" font-size="26" fill="#1C1917">20 · Feb · 2027</text>
                        <text x="200" y="385" text-anchor="middle" font-family="Georgia, serif" font-size="15" fill="#666">19:00 hrs · Salón Cristal</text>
                        <text x="200" y="435" text-anchor="middle" font-family="Georgia, serif" font-style="italic" font-size="14" fill="#A6833B">Te esperamos para celebrar</text>
                    </svg>
                `
            },
            {
                id: 'xv-princesa',
                name: 'Dulce Princesa',
                category: 'xv_anos',
                price: 1399,
                description: 'XV Años · Tonos pastel, coronas, animaciones',
                illustration: `
                    <svg viewBox="0 0 400 500" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="bg4" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#FAF7F2"/>
                                <stop offset="100%" stop-color="#F5E8F0"/>
                            </linearGradient>
                            <linearGradient id="pink1" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#D498B8"/>
                                <stop offset="100%" stop-color="#E8B4D0"/>
                            </linearGradient>
                        </defs>
                        <rect width="400" height="500" fill="url(#bg4)"/>
                        <rect x="24" y="24" width="352" height="452" fill="none" stroke="url(#pink1)" stroke-width="2.5" rx="24"/>
                        <path d="M200,75 L183,110 L172,93 L161,110 L150,93 L138,110 L126,93 L114,110 L102,93 L89,110 L77,93 L65,110 L58,93 L50,110 L42,93 L40,110 L40,130 L360,130 L360,110 L350,93 L338,110 L326,93 L314,110 L302,93 L290,110 L278,93 L266,110 L254,93 L242,110 L230,93 L218,110 L212,93 L202,110 Z" fill="url(#pink1)" stroke="#D498B8" stroke-width="1.5"/>
                        <text x="200" y="175" text-anchor="middle" font-family="Georgia, serif" font-size="30" font-weight="600" fill="#1C1917">Dulce Princesa</text>
                        <text x="200" y="215" text-anchor="middle" font-family="Georgia, serif" font-size="17" fill="#D498B8">XV Años</text>
                        <circle cx="200" cy="305" r="65" fill="none" stroke="url(#pink1)" stroke-width="2.5" stroke-dasharray="14,8"/>
                        <text x="200" y="312" text-anchor="middle" font-size="44">👑</text>
                        <text x="200" y="400" text-anchor="middle" font-family="Georgia, serif" font-size="20" fill="#1C1A1A">Isabela</text>
                        <text x="200" y="435" text-anchor="middle" font-family="Georgia, serif" font-size="15" fill="#666">15 de Junio, 2025 · 18:00 hrs</text>
                        <text x="200" y="455" text-anchor="middle" font-family="Georgia, serif" font-size="14" fill="#999">Salón Real · Dress Code: Pastel</text>
                    </svg>
                `
            },
            {
                id: 'bautizo-angel',
                name: 'Ángel Guardián',
                category: 'bautizo',
                price: 999,
                description: 'Bautizo · Diseño celestial, paleta celeste',
                illustration: `
                    <svg viewBox="0 0 400 500" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="bg5" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#F0F8FF"/>
                                <stop offset="100%" stop-color="#C0E0F5"/>
                            </linearGradient>
                            <linearGradient id="blue1" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#7AB8E8"/>
                                <stop offset="100%" stop-color="#C0E0F5"/>
                            </linearGradient>
                        </defs>
                        <rect width="400" height="500" fill="url(#bg5)"/>
                        <g fill="white" opacity="0.85">
                            <ellipse cx="70" cy="70" rx="42" ry="22"/>
                            <ellipse cx="105" cy="60" rx="32" ry="16"/>
                            <ellipse cx="330" cy="90" rx="38" ry="20"/>
                            <ellipse cx="360" cy="80" rx="28" ry="14"/>
                        </g>
                        <rect x="24" y="24" width="352" height="452" fill="none" stroke="url(#blue1)" stroke-width="2.5" rx="16"/>
                        <circle cx="200" cy="170" r="55" fill="url(#blue1)" opacity="0.25"/>
                        <text x="200" y="178" text-anchor="middle" font-size="68">👼</text>
                        <text x="200" y="255" text-anchor="middle" font-family="Georgia, serif" font-size="30" font-weight="600" fill="#1C1A1A">Ángel Guardián</text>
                        <text x="200" y="295" text-anchor="middle" font-family="Georgia, serif" font-size="17" fill="#7AB8E8">Bautizo</text>
                        <line x1="140" y1="320" x2="260" y2="320" stroke="url(#blue1)" stroke-width="2.5"/>
                        <text x="200" y="350" text-anchor="middle" font-family="Georgia, serif" font-size="20" fill="#1C1A1A">Santiago</text>
                        <text x="200" y="380" text-anchor="middle" font-family="Georgia, serif" font-size="15" fill="#666">25 de Diciembre, 2025 · 11:00 hrs</text>
                        <text x="200" y="405" text-anchor="middle" font-family="Georgia, serif" font-size="14" fill="#999">Parroquia San Miguel Arcángel</text>
                    </svg>
                `
            },
            {
                id: 'infantil-safari',
                name: 'Safari Infantil',
                category: 'infantil',
                price: 899,
                description: 'Infantil · Animales divertidos, colores vibrantes',
                illustration: `
                    <svg viewBox="0 0 400 500" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="bg6" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#FAF7F2"/>
                                <stop offset="100%" stop-color="#D8F0DC"/>
                            </linearGradient>
                            <linearGradient id="green1" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#7FC48C"/>
                                <stop offset="100%" stop-color="#B8E8C8"/>
                            </linearGradient>
                        </defs>
                        <rect width="400" height="500" fill="url(#bg6)"/>
                        <g font-size="48">
                            <text x="50" y="85" text-anchor="middle">🦁</text>
                            <text x="350" y="105" text-anchor="middle">🐘</text>
                            <text x="60" y="435" text-anchor="middle">🦒</text>
                            <text x="340" y="425" text-anchor="middle">🐒</text>
                            <text x="200" y="65" text-anchor="middle">🌿</text>
                            <text x="200" y="465" text-anchor="middle">🌿</text>
                        </g>
                        <rect x="24" y="24" width="352" height="452" fill="none" stroke="url(#green1)" stroke-width="2.5" rx="16"/>
                        <text x="200" y="165" text-anchor="middle" font-family="Georgia, serif" font-size="30" font-weight="600" fill="#1C1A1A">Safari Infantil</text>
                        <text x="200" y="205" text-anchor="middle" font-family="Georgia, serif" font-size="17" fill="#7FC48C">Cumpleaños Infantil</text>
                        <text x="200" y="305" text-anchor="middle" font-size="88">🦁🐘🦒</text>
                        <text x="200" y="385" text-anchor="middle" font-family="Georgia, serif" font-size="20" fill="#1C1A1A">Mateo cumple 5 años</text>
                        <text x="200" y="415" text-anchor="middle" font-family="Georgia, serif" font-size="15" fill="#666">20 de Octubre, 2025 · 15:00 hrs</text>
                        <text x="200" y="435" text-anchor="middle" font-family="Georgia, serif" font-size="14" fill="#999">Parque Aventura · Temática Selva</text>
                    </svg>
                `
            }
        ];

        const CATEGORIES = [
            { value: 'todas', label: 'Todas' },
            { value: 'boda', label: 'Bodas' },
            { value: 'xv_anos', label: 'XV Años' },
            { value: 'bautizo', label: 'Bautizos' },
            { value: 'infantil', label: 'Infantil' }
        ];

        const BENEFITS = [
            {
                title: 'Pases por Familia',
                description: 'Asigna pases personalizados por familia o grupo. Cada invitación muestra: "Pase válido para X personas".',
                icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>'
            },
            {
                title: 'Mapa GPS Integrado',
                description: 'Links directos a Google Maps para ceremonia y recepción. Tus invitados llegan sin perderse.',
                icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 0111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>'
            },
            {
                title: 'Confirmación por WhatsApp',
                description: 'Envía links únicos por WhatsApp. Invitados confirman cuántos pases usan y dejan mensaje.',
                icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>'
            },
            {
                title: 'Álbum Colaborativo',
                description: 'Invitados suben fotos desde su celular al álbum privado. Tú moderas y descargas todo en ZIP.',
                icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>'
            },
            {
                title: 'Cuenta Regresiva',
                description: 'Cuenta regresiva automática en tiempo real hasta el día del evento. Genera expectativa.',
                icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>'
            },
            {
                title: 'Música de Fondo',
                description: 'Agrega la canción especial de tu evento. Se reproduce automáticamente al abrir la invitación.',
                icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"/>'
            },
            {
                title: 'Personalización Total',
                description: 'Colores, tipografías, textos, dress code, mesa de regalos. Todo editable desde tu panel.',
                icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>'
            },
            {
                title: 'Sin App, Solo Web',
                description: 'Tus invitados acceden directo desde el navegador. Sin descargas, sin registros, sin fricción.',
                icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>'
            }
        ];

        const PRICING_PLANS = [
            {
                title: 'Bodas',
                price: 'Desde $1,299 MXN',
                features: ['Plantilla premium', 'Invitados ilimitados', 'Álbum de fotos', 'Cuenta regresiva'],
                cta: { text: 'Ver plantillas de boda', href: '#catalogo', variant: 'primary' },
                popular: false
            },
            {
                title: 'XV Años',
                price: 'Desde $1,499 MXN',
                features: ['Efectos de luz', 'Cuenta regresiva interactiva', 'Invitados ilimitados', 'Álbum + música'],
                cta: { text: 'Ver plantillas XV años', href: '#catalogo', variant: 'primary' },
                popular: true
            },
            {
                title: 'Bautizos & Infantil',
                price: 'Desde $999 MXN',
                features: ['Diseños temáticos', 'Invitados ilimitados', 'Álbum de fotos', 'Mapa GPS'],
                cta: { text: 'Ver plantillas', href: '#catalogo', variant: 'secondary' },
                popular: false
            }
        ];

        // ============================================
        // COMPONENTE PRINCIPAL
        // ============================================
        function landingApp() {
            return {
                // Estado
                menuOpen: false,
                activeCategory: 'todas',
                categories: CATEGORIES,
                templates: TEMPLATES_DATA,
                filteredTemplates: TEMPLATES_DATA,
                benefits: BENEFITS,
                pricingPlans: PRICING_PLANS,
                emptyMessage: '',
                
                // Modals
                demoModalOpen: false,
                demoModalTitle: '',
                demoModalContent: '',
                purchaseModalOpen: false,
                legalModalOpen: false,
                legalModalTitle: '',
                legalModalContent: '',
                selectedTemplate: null,
                
                // Auth Modal
                authModalOpen: false,
                authTab: 'login',
                authModalTitle: 'Iniciar Sesión',
                
                // Demo countdown
                demoCountdown: { dias: 42, horas: 18, mins: 30 },
                
                // ============================================
                // INICIALIZACIÓN
                // ============================================
                init() {
                    this.updateFilteredTemplates();
                    this.startDemoCountdown();
                    this.initSmoothScroll();
                    this.bindGlobalEvents();
                    
                    // Verificar parámetro ?login=required al cargar
                    this.checkAuthRequired();
                    
                    console.log('✅ SAS Invitaciones - Landing page inicializada');
                },

                // ============================================
                // AUTENTICACIÓN - Modal Login/Registro
                // ============================================
                
                // Verificar si la URL tiene ?login=required
                checkAuthRequired() {
                    const urlParams = new URLSearchParams(window.location.search);
                    if (urlParams.get('login') === 'required') {
                        // Limpiar la URL sin recargar
                        const cleanUrl = window.location.pathname;
                        window.history.replaceState({}, document.title, cleanUrl);
                        
                        // Abrir modal de login
                        this.openAuthModal('login');
                    }
                },

                openAuthModal(tab = 'login') {
                    this.authModalOpen = true;
                    this.authTab = tab;
                    this.authModalTitle = tab === 'login' ? 'Iniciar Sesión' : 'Crear Cuenta';
                    document.body.style.overflow = 'hidden';
                    
                    // Focus en el primer input tras la animación
                    this.$nextTick(() => {
                        const firstInput = document.querySelector('#login-email, #reg-nombre');
                        if (firstInput) firstInput.focus();
                    });
                },

                closeAuthModal() {
                    this.authModalOpen = false;
                    this.authTab = 'login';
                    document.body.style.overflow = '';
                },

                // Manejar login vía AJAX
                async handleLogin(formData) {
                    // Este método se llama desde el formulario inline
                    // La lógica real está en el componente authModal()
                },

                // Manejar registro vía AJAX
                async handleRegister(formData) {
                    // Este método se llama desde el formulario inline
                    // La lógica real está en el componente authModal()
                },

                // ============================================
                // EVENTOS GLOBALES
                // ============================================
                bindGlobalEvents() {
                    // Delegación de eventos para navegación y acciones
                    document.addEventListener('click', (e) => {
                        const trigger = e.target.closest('[data-action]');
                        if (!trigger) return;
                        
                        const action = trigger.dataset.action;
                        const target = trigger.dataset.target;
                        
                        switch (action) {
                            case 'scroll':
                                e.preventDefault();
                                this.smoothScrollTo(target);
                                this.closeMenu();
                                break;
                            case 'navigate':
                                this.closeMenu();
                                break;
                            case 'modal':
                                e.preventDefault();
                                this.openLegalModal(target);
                                break;
                        }
                    });

                    // Escape para cerrar modales
                    document.addEventListener('keydown', (e) => {
                        if (e.key === 'Escape') {
                            this.closeDemoModal();
                            this.closePurchaseModal();
                            this.closeLegalModal();
                            this.closeAuthModal();
                        }
                    });
                },

                // ============================================
                // NAVEGACIÓN
                // ============================================
                toggleMenu() {
                    this.menuOpen = !this.menuOpen;
                    document.body.style.overflow = this.menuOpen ? 'hidden' : '';
                },

                closeMenu() {
                    this.menuOpen = false;
                    document.body.style.overflow = '';
                },

                smoothScrollTo(targetId) {
                    const target = document.getElementById(targetId);
                    if (!target) {
                        this.showToast('error', `Sección "${targetId}" no encontrada`);
                        return;
                    }
                    
                    const headerOffset = 88;
                    const elementPosition = target.getBoundingClientRect().top + window.pageYOffset;
                    const offsetPosition = elementPosition - headerOffset;

                    window.scrollTo({
                        top: offsetPosition,
                        behavior: 'smooth'
                    });

                    history.pushState(null, null, `#${targetId}`);
                    
                    setTimeout(() => {
                        target.focus({ preventScroll: true });
                    }, 500);
                },

                // ============================================
                // CATEGORÍAS / FILTROS
                // ============================================
                filterTemplates(category) {
                    this.activeCategory = category;
                    this.updateFilteredTemplates();
                    this.trackEvent('filter_templates', { category });
                },

                updateFilteredTemplates() {
                    if (this.activeCategory === 'todas') {
                        this.filteredTemplates = this.templates.map(t => ({ ...t, visible: true }));
                        this.emptyMessage = '';
                    } else {
                        this.filteredTemplates = this.templates.map(t => ({
                            ...t,
                            visible: t.category === this.activeCategory
                        }));
                        
                        const hasVisible = this.filteredTemplates.some(t => t.visible);
                        this.emptyMessage = hasVisible 
                            ? '' 
                            : `No hay plantillas en la categoría "${this.getCategoryLabel(this.activeCategory)}"`;
                    }
                    
                    this.$nextTick(() => {
                        this.initTemplateCards();
                    });
                },

                getCategoryLabel(value) {
                    const cat = this.categories.find(c => c.value === value);
                    return cat ? cat.label : value;
                },

                initTemplateCards() {
                    document.querySelectorAll('[data-id]').forEach(card => {
                        const isVisible = card.style.display !== 'none';
                        card.setAttribute('aria-hidden', !isVisible);
                    });
                },

                // ============================================
                // ACCIONES DE PLANTILLAS
                // ============================================
                openDemo(templateId) {
                    const template = this.templates.find(t => t.id === templateId);
                    if (!template) {
                        this.showToast('error', 'Plantilla no encontrada');
                        return;
                    }

                    // Plantillas con página premium propia: nueva pestaña en lugar de modal
                    if (template.previewUrl) {
                        window.open(template.previewUrl, '_blank', 'noopener');
                        this.trackEvent('open_demo', { templateId, fullPage: true });
                        return;
                    }

                    this.demoModalTitle = `Demo: ${template.name}`;
                    this.demoModalContent = this.getDemoContent(template);
                    this.demoModalOpen = true;
                    
                    this.trackEvent('open_demo', { templateId });
                    
                    this.$nextTick(() => {
                        const focusable = document.querySelector('.modal-content button, .modal-content a, .modal-content [href], .modal-content input, .modal-content select, .modal-content textarea, .modal-content [tabindex]:not([tabindex="-1"])');
                        if (focusable) focusable.focus();
                    });
                },

                startPurchase(templateId) {
                    const template = this.templates.find(t => t.id === templateId);
                    if (!template) {
                        this.showToast('error', 'Plantilla no encontrada');
                        return;
                    }

                    this.selectedTemplate = template;
                    this.purchaseModalOpen = true;
                    this.trackEvent('start_purchase', { templateId });
                },

                getDemoContent(template) {
                    return `
                        <div class="space-y-7">
                            <div class="text-center">
                                <div class="inline-block w-28 h-28 bg-dorado-suave/30 rounded-2xl flex items-center justify-center mx-auto mb-5">
                                    <svg class="w-12 h-12 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">${template.icon}</svg>
                                </div>
                                <h3 class="font-editorial text-xl font-medium text-carbon">${template.name}</h3>
                                <p class="text-dorado font-medium mt-1">${this.formatPrice(template.price)}</p>
                                <p class="text-sm text-carbon/50 mt-2">${template.description}</p>
                            </div>
                            
                            <div class="grid sm:grid-cols-2 gap-3">
                                <button 
                                    @click="closeDemoModal(); openDemoModal('rsvp')"
                                    class="btn-primary w-full py-3.5">
                                    <svg class="w-5.5 h-5.5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    Probar RSVP
                                </button>
                                <button 
                                    @click="closeDemoModal(); openDemoModal('map')"
                                    class="btn-secondary w-full py-3.5">
                                    <svg class="w-5.5 h-5.5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 0111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    Ver Mapa
                                </button>
                            </div>
                            
                            <div class="pt-5 border-t border-gris-suave">
                                <button 
                                    @click="closeDemoModal(); startPurchase('${template.id}')"
                                    class="w-full btn-primary py-3.5">
                                    <svg class="w-5.5 h-5.5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                                    Comprar esta plantilla
                                </button>
                            </div>
                        </div>
                    `;
                },

                openDemoModal(type) {
                    const content = type === 'rsvp' ? this.getRSVPModalContent() : 
                                   type === 'map' ? this.getMapModalContent() : '';
                    this.demoModalTitle = type === 'rsvp' ? 'Confirmar Asistencia (Demo)' : 'Ubicación (Demo)';
                    this.demoModalContent = content;
                    this.demoModalOpen = true;
                },

                getRSVPModalContent() {
                    return `
                        <div class="space-y-6">
                            <p class="text-carbon/60 text-center">Simulación de confirmación de asistencia</p>
                            
                            <div>
                                <label class="block text-sm font-medium text-carbon mb-1.5">¿Cuántos de tus 4 pases usarás?</label>
                                <select class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil">
                                    <option value="1">1 persona</option>
                                    <option value="2">2 personas</option>
                                    <option value="3">3 personas</option>
                                    <option value="4" selected>4 personas</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-carbon mb-1.5">Nombres de acompañantes (opcional)</label>
                                <textarea rows="2" class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil resize-none" placeholder="Juan Pérez, Ana López..."></textarea>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-carbon mb-1.5">Mensaje para los anfitriones</label>
                                <textarea rows="3" class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil resize-none" placeholder="¡Felicidades! Estaremos ahí..."></textarea>
                            </div>
                            
                            <div class="flex gap-3 pt-2">
                                <button class="flex-1 btn-primary py-3.5" @click="showToast('success', '¡Confirmación enviada! (Demo)'); closeDemoModal();">Confirmar Asistencia</button>
                                <button class="flex-1 btn-secondary py-3.5" @click="closeDemoModal()">No podré asistir</button>
                            </div>
                        </div>
                    `;
                },

                getMapModalContent() {
                    return `
                        <div class="space-y-6 text-center">
                            <svg class="w-18 h-18 mx-auto text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 0111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <h3 class="font-editorial text-lg font-medium text-carbon">Ubicación del Evento</h3>
                            <p class="text-carbon/60">Demo: En la versión real se abre Google Maps con la ubicación exacta</p>
                            
                            <div class="grid sm:grid-cols-2 gap-3">
                                <button class="btn-primary py-3.5" @click="showToast('info', 'Abriendo Google Maps... (Demo)')">
                                    <svg class="w-5.5 h-5.5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 0111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    Ceremonia
                                </button>
                                <button class="btn-secondary py-3.5" @click="showToast('info', 'Abriendo Google Maps... (Demo)')">
                                    <svg class="w-5.5 h-5.5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 0111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    Recepción
                                </button>
                            </div>
                            
                            <button class="w-full btn-ghost py-2.5 mt-2" @click="closeDemoModal()">Cerrar</button>
                        </div>
                    `;
                },

                closeDemoModal() {
                    this.demoModalOpen = false;
                    this.demoModalContent = '';
                },

                closePurchaseModal() {
                    this.purchaseModalOpen = false;
                    this.selectedTemplate = null;
                },

                closeLegalModal() {
                    this.legalModalOpen = false;
                    this.legalModalContent = '';
                },

                // ============================================
                // COMPRA
                // ============================================
                formatPrice(price) {
                    return new Intl.NumberFormat('es-MX', {
                        style: 'currency',
                        currency: 'MXN',
                        minimumFractionDigits: 0
                    }).format(price);
                },

                // ============================================
                // DEMO COUNTDOWN
                // ============================================
                startDemoCountdown() {
                    this.updateDemoCountdown();
                    setInterval(() => this.updateDemoCountdown(), 1000);
                },

                updateDemoCountdown() {
                    const eventDate = new Date('2025-03-15T16:00:00').getTime();
                    const now = new Date().getTime();
                    const diff = eventDate - now;
                    
                    if (diff > 0) {
                        this.demoCountdown.dias = Math.floor(diff / (1000 * 60 * 60 * 24));
                        this.demoCountdown.horas = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60)).toString().padStart(2, '0');
                        this.demoCountdown.mins = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60)).toString().padStart(2, '0');
                    } else {
                        this.demoCountdown.dias = 0;
                        this.demoCountdown.horas = '00';
                        this.demoCountdown.mins = '00';
                    }
                },

                // ============================================
                // TOAST NOTIFICATIONS
                // ============================================
                showToast(type, message) {
                    const container = document.getElementById('toast-container');
                    if (!container) return;

                    const toast = document.createElement('div');
                    toast.className = `toast toast-${type}`;
                    toast.setAttribute('role', 'alert');
                    toast.setAttribute('aria-live', 'polite');
                    
                    const icons = {
                        success: '<svg class="w-5.5 h-5.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>',
                        error: '<svg class="w-5.5 h-5.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>',
                        info: '<svg class="w-5.5 h-5.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>'
                    };

                    toast.innerHTML = `${icons[type] || icons.info}<span>${message}</span>`;
                    container.appendChild(toast);

                    setTimeout(() => {
                        toast.style.animation = 'fade-in-up 0.3s ease-out reverse';
                        setTimeout(() => toast.remove(), 300);
                    }, 4500);
                },

                // ============================================
                // MODALES LEGALES
                // ============================================
                openLegalModal(type) {
                    const contents = {
                        terminos: {
                            title: 'Términos y Condiciones',
                            content: `
                                <h3 class="font-editorial text-lg font-medium text-carbon mb-3">1. Aceptación de los Términos</h3>
                                <p class="text-carbon/60 mb-4">Al acceder y utilizar SAS Invitaciones, aceptas cumplir con estos términos y condiciones. Si no estás de acuerdo, no debes usar el servicio.</p>
                                
                                <h3 class="font-editorial text-lg font-medium text-carbon mb-3">2. Uso del Servicio</h3>
                                <p class="text-carbon/60 mb-4">El servicio permite crear invitaciones digitales personalizadas para eventos. El usuario es responsable de la exactitud de la información proporcionada.</p>
                                
                                <h3 class="font-editorial text-lg font-medium text-carbon mb-3">3. Pagos y Reembolsos</h3>
                                <p class="text-carbon/60 mb-4">Los pagos se procesan a través de Mercado Pago. Los reembolsos se gestionan según la política de Mercado Pago y nuestras condiciones comerciales.</p>
                                
                                <h3 class="font-editorial text-lg font-medium text-carbon mb-3">4. Propiedad Intelectual</h3>
                                <p class="text-carbon/60 mb-4">Todos los diseños, plantillas y contenido son propiedad de SAS Invitaciones. El usuario obtiene una licencia de uso para su evento personal.</p>
                                
                                <h3 class="font-editorial text-lg font-medium text-carbon mb-3">5. Limitación de Responsabilidad</h3>
                                <p class="text-carbon/60">SAS Invitaciones no se hace responsable por errores en la información proporcionada por el usuario, fallos técnicos de terceros (Mercado Pago, proveedores de email, etc.) o uso indebido del servicio.</p>
                            `
                        },
                        privacidad: {
                            title: 'Política de Privacidad',
                            content: `
                                <h3 class="font-editorial text-lg font-medium text-carbon mb-3">1. Datos que Recopilamos</h3>
                                <p class="text-carbon/60 mb-4">Recopilamos: nombre, email, teléfono, datos del evento, lista de invitados, fotos subidas al álbum. No almacenamos datos de tarjetas de crédito (procesados por Mercado Pago).</p>
                                
                                <h3 class="font-editorial text-lg font-medium text-carbon mb-3">2. Uso de los Datos</h3>
                                <p class="text-carbon/60 mb-4">Usamos tus datos para: procesar tu pedido, crear la invitación, enviar confirmaciones, generar el álbum, mejorar el servicio. No vendemos tus datos a terceros.</p>
                                
                                <h3 class="font-editorial text-lg font-medium text-carbon mb-3">3. Compartir Datos</h3>
                                <p class="text-carbon/60 mb-4">Compartimos datos con: Mercado Pago (pagos), proveedores de email/SMS (notificaciones), Google Maps (ubicaciones). Solo lo necesario para el servicio.</p>
                                
                                <h3 class="font-editorial text-lg font-medium text-carbon mb-3">4. Tus Derechos</h3>
                                <p class="text-carbon/60 mb-4">Puedes acceder, rectificar, cancelar u oponerte al tratamiento de tus datos. Contacta a privacidad@sasinvitacion.com</p>
                                
                                <h3 class="font-editorial text-lg font-medium text-carbon mb-3">5. Seguridad</h3>
                                <p class="text-carbon/60">Implementamos medidas técnicas y organizativas para proteger tus datos: HTTPS, encriptación, acceso restringido, auditorías periódicas.</p>
                            `
                        },
                        cookies: {
                            title: 'Política de Cookies',
                            content: `
                                <h3 class="font-editorial text-lg font-medium text-carbon mb-3">¿Qué son las Cookies?</h3>
                                <p class="text-carbon/60 mb-4">Son pequeños archivos de texto que se almacenan en tu dispositivo para mejorar la experiencia de navegación.</p>
                                
                                <h3 class="font-editorial text-lg font-medium text-carbon mb-3">Tipos que Usamos</h3>
                                <ul class="list-disc list-inside space-y-2 text-carbon/60 mb-4">
                                    <li><strong>Esenciales:</strong> Necesarias para el funcionamiento (sesión, carrito, seguridad). No se pueden desactivar.</li>
                                    <li><strong>Analíticas:</strong> Nos ayudan a entender el uso del sitio (Google Analytics). Anónimas.</li>
                                    <li><strong>Preferencias:</strong> Recordar tu idioma, región, filtros.</li>
                                    <li><strong>Marketing:</strong> Para mostrar anuncios relevantes (si das consentimiento).</li>
                                </ul>
                                
                                <h3 class="font-editorial text-lg font-medium text-carbon mb-3">Control de Cookies</h3>
                                <p class="text-carbon/60 mb-4">Puedes aceptar, rechazar o configurar cookies en el banner de consentimiento. También puedes eliminarlas desde tu navegador.</p>
                            `
                        }
                    };
                    
                    const legal = contents[type];
                    if (legal) {
                        this.legalModalTitle = legal.title;
                        this.legalModalContent = legal.content;
                        this.legalModalOpen = true;
                    }
                },

                closeLegalModal() {
                    this.legalModalOpen = false;
                    this.legalModalContent = '';
                },

                // ============================================
                // COMPRA
                // ============================================
                formatPrice(price) {
                    return new Intl.NumberFormat('es-MX', {
                        style: 'currency',
                        currency: 'MXN',
                        minimumFractionDigits: 0
                    }).format(price);
                },

                // ============================================
                // DEMO COUNTDOWN
                // ============================================
                startDemoCountdown() {
                    this.updateDemoCountdown();
                    setInterval(() => this.updateDemoCountdown(), 1000);
                },

                updateDemoCountdown() {
                    const eventDate = new Date('2025-03-15T16:00:00').getTime();
                    const now = new Date().getTime();
                    const diff = eventDate - now;
                    
                    if (diff > 0) {
                        this.demoCountdown.dias = Math.floor(diff / (1000 * 60 * 60 * 24));
                        this.demoCountdown.horas = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60)).toString().padStart(2, '0');
                        this.demoCountdown.mins = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60)).toString().padStart(2, '0');
                    } else {
                        this.demoCountdown.dias = 0;
                        this.demoCountdown.horas = '00';
                        this.demoCountdown.mins = '00';
                    }
                },

                // ============================================
                // TOAST NOTIFICATIONS
                // ============================================
                showToast(type, message) {
                    const container = document.getElementById('toast-container');
                    if (!container) return;

                    const toast = document.createElement('div');
                    toast.className = `toast toast-${type}`;
                    toast.setAttribute('role', 'alert');
                    toast.setAttribute('aria-live', 'polite');
                    
                    const icons = {
                        success: '<svg class="w-5.5 h-5.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>',
                        error: '<svg class="w-5.5 h-5.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>',
                        info: '<svg class="w-5.5 h-5.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>'
                    };

                    toast.innerHTML = `${icons[type] || icons.info}<span>${message}</span>`;
                    container.appendChild(toast);

                    setTimeout(() => {
                        toast.style.animation = 'fade-in-up 0.3s ease-out reverse';
                        setTimeout(() => toast.remove(), 300);
                    }, 5000);
                },

                // ============================================
                // TRACKING / ANALYTICS
                // ============================================
                trackEvent(eventName, data = {}) {
                    console.log(`📊 Event: ${eventName}`, data);
                    if (window.dataLayer) {
                        window.dataLayer.push({ event: eventName, ...data });
                    }
                },

                // ============================================
                // SMOOTH SCROLL FALLBACK
                // ============================================
                initSmoothScroll() {
                    if (!('scrollBehavior' in document.documentElement.style)) {
                        const script = document.createElement('script');
                        script.src = 'https://cdn.jsdelivr.net/npm/smoothscroll-polyfill@0.4.4/dist/smoothscroll.min.js';
                        document.head.appendChild(script);
                    }
                },

                // ============================================
                // HELPERS PARA CATÁLOGO REDESIGNADO
                // ============================================
                
                // Etiqueta de categoría en mayúsculas para el mockup
                getCategoryLabelUpper(category) {
                    const labels = {
                        'boda': 'INVITACIÓN DE BODA',
                        'xv_anos': 'MIS XV AÑOS',
                        'bautizo': 'MI BAUTIZO',
                        'infantil': 'CUMPLEAÑOS INFANTIL',
                        'otro': 'EVENTO ESPECIAL'
                    };
                    return labels[category] || 'INVITACIÓN';
                },

                // Ornamento (emoji/SVG) por tema para el mockup
                getThemeOrnament(category) {
                    const ornaments = {
                        'boda': '💍',
                        'xv_anos': '👑',
                        'bautizo': '🕊️',
                        'infantil': '🦁',
                        'otro': '✨'
                    };
                    return ornaments[category] || '✨';
                },

                // Nombres anfitriones demo por categoría (para el mockup)
                getDemoHostNames(category) {
                    const hosts = {
                        'boda': 'Sofía & Mateo',
                        'xv_anos': 'Valentina',
                        'bautizo': 'Emiliano',
                        'infantil': 'Emma',
                        'otro': 'Nuestro Evento'
                    };
                    return hosts[category] || 'Nuestro Evento';
                },

                // Fecha demo con formato editorial compacto (ej. 13 · Nov · 2027)
                getDemoDate(category) {
                    const dates = {
                        'boda': '13 · Nov · 2027',
                        'xv_anos': '20 · Feb · 2027',
                        'bautizo': '08 · Mar · 2027',
                        'infantil': '30 · May · 2027',
                        'otro': 'Próximamente'
                    };
                    return dates[category] || 'Próximamente';
                },

                // Ubicación demo por categoría
                getDemoLocation(category) {
                    const locations = {
                        'boda': 'Hacienda Los Laureles',
                        'xv_anos': 'Salón Real · Dress Code: Pastel',
                        'bautizo': 'Parroquia San Miguel Arcángel',
                        'infantil': 'Parque Aventura · Temática Selva',
                        'otro': 'Lugar por definir'
                    };
                    return locations[category] || 'Lugar del evento';
                },

                // CTA del botón simulado en el mockup
                getDemoCTA(category) {
                    const ctas = {
                        'boda': 'Confirmar Asistencia',
                        'xv_anos': 'Ver Pase VIP',
                        'bautizo': 'Ubicación GPS',
                        'infantil': 'Confirmar Asistencia',
                        'otro': 'Ver Detalles'
                    };
                    return ctas[category] || 'Ver Detalles';
                },

                // Fondo SVG temático para el mockup (reemplaza las cajas grises)
                getThemedBackground(category) {
                    const backgrounds = {
                        'boda': `
                            <svg viewBox="0 0 360 640" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <defs>
                                    <linearGradient id="bgBoda" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#FAF7F2"/>
                                        <stop offset="50%" stop-color="#F5F0E8"/>
                                        <stop offset="100%" stop-color="#E8E4DD"/>
                                    </linearGradient>
                                    <linearGradient id="goldBoda" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%" stop-color="#B8860B"/>
                                        <stop offset="100%" stop-color="#D4A843"/>
                                    </linearGradient>
                                </defs>
                                <rect width="360" height="640" fill="url(#bgBoda)"/>
                                <rect x="16" y="16" width="328" height="608" fill="none" stroke="url(#goldBoda)" stroke-width="1.5" rx="20"/>
                                <rect x="28" y="28" width="304" height="584" fill="none" stroke="url(#goldBoda)" stroke-width="0.75" rx="16" stroke-dasharray="10,6"/>
                                <g stroke="url(#goldBoda)" stroke-width="1.5">
                                    <path d="M48,48 L48,88 M48,48 L88,48"/>
                                    <path d="M312,48 L312,88 M312,48 L272,48"/>
                                    <path d="M48,592 L48,552 M48,592 L88,592"/>
                                    <path d="M312,592 L312,552 M312,592 L272,592"/>
                                </g>
                                <circle cx="180" cy="320" r="50" fill="none" stroke="url(#goldBoda)" stroke-width="2" opacity="0.6"/>
                                <circle cx="180" cy="320" r="35" fill="none" stroke="url(#goldBoda)" stroke-width="1.5" opacity="0.4"/>
                                <text x="180" y="326" text-anchor="middle" font-size="28" fill="url(#goldBoda)">💍</text>
                            </svg>
                        `,
                        'xv_anos': `
                            <svg viewBox="0 0 360 640" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <defs>
                                    <linearGradient id="bgXV" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#1C1917"/>
                                        <stop offset="50%" stop-color="#2D2A27"/>
                                        <stop offset="100%" stop-color="#1C1917"/>
                                    </linearGradient>
                                    <linearGradient id="goldXV" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%" stop-color="#B8860B"/>
                                        <stop offset="50%" stop-color="#FFD700"/>
                                        <stop offset="100%" stop-color="#B8860B"/>
                                    </linearGradient>
                                    <radialGradient id="glowXV" cx="50%" cy="40%" r="60%">
                                        <stop offset="0%" stop-color="#FFD700" stop-opacity="0.15"/>
                                        <stop offset="100%" stop-color="#B8860B" stop-opacity="0"/>
                                    </radialGradient>
                                </defs>
                                <rect width="360" height="640" fill="url(#bgXV)"/>
                                <ellipse cx="180" cy="200" rx="280" ry="180" fill="url(#glowXV)"/>
                                <rect x="16" y="16" width="328" height="608" fill="none" stroke="url(#goldXV)" stroke-width="1.5" rx="20"/>
                                <text x="180" y="300" text-anchor="middle" font-family="Georgia, serif" font-size="120" font-weight="700" fill="url(#goldXV)" opacity="0.9">15</text>
                                <text x="180" y="380" text-anchor="middle" font-family="Georgia, serif" font-size="20" fill="#D4A843">QUINCEAÑERA</text>
                                <rect x="100" y="430" width="160" height="55" rx="12" fill="#1C1917" stroke="url(#goldXV)" stroke-width="2"/>
                                <text x="180" y="468" text-anchor="middle" font-family="monospace" font-size="22" fill="#FFD700">85:12:45</text>
                            </svg>
                        `,
                        'bautizo': `
                            <svg viewBox="0 0 360 640" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <defs>
                                    <linearGradient id="bgBautizo" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#F0F8FF"/>
                                        <stop offset="50%" stop-color="#E8F4FD"/>
                                        <stop offset="100%" stop-color="#DCEBF8"/>
                                    </linearGradient>
                                    <linearGradient id="blueBautizo" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%" stop-color="#7AB8E8"/>
                                        <stop offset="100%" stop-color="#C0E0F5"/>
                                    </linearGradient>
                                </defs>
                                <rect width="360" height="640" fill="url(#bgBautizo)"/>
                                <rect x="16" y="16" width="328" height="608" fill="none" stroke="url(#blueBautizo)" stroke-width="1.5" rx="24"/>
                                <g fill="url(#blueBautizo)" opacity="0.15">
                                    <ellipse cx="60" cy="80" rx="40" ry="25"/>
                                    <ellipse cx="300" cy="80" rx="40" ry="25"/>
                                    <ellipse cx="60" cy="560" rx="35" ry="22"/>
                                    <ellipse cx="300" cy="560" rx="35" ry="22"/>
                                </g>
                                <circle cx="180" cy="300" r="55" fill="none" stroke="url(#blueBautizo)" stroke-width="2"/>
                                <text x="180" y="308" text-anchor="middle" font-size="40">👼</text>
                                <text x="180" y="380" text-anchor="middle" font-family="Georgia, serif" font-size="22" fill="#1A2A3A">Ángel Guardián</text>
                                <text x="180" y="410" text-anchor="middle" font-family="Georgia, serif" font-size="16" fill="#7AB8E8">Bautizo de Lucas</text>
                            </svg>
                        `,
                        'infantil': `
                            <svg viewBox="0 0 360 640" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <defs>
                                    <linearGradient id="bgInfantil" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#F5FFF5"/>
                                        <stop offset="50%" stop-color="#ECF8EC"/>
                                        <stop offset="100%" stop-color="#E0F0E0"/>
                                    </linearGradient>
                                    <linearGradient id="greenInfantil" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%" stop-color="#8FD49C"/>
                                        <stop offset="100%" stop-color="#A8E8C0"/>
                                    </linearGradient>
                                </defs>
                                <rect width="360" height="640" fill="url(#bgInfantil)"/>
                                <rect x="16" y="16" width="328" height="608" fill="none" stroke="url(#greenInfantil)" stroke-width="2" rx="28"/>
                                <g font-size="36">
                                    <text x="60" y="100" text-anchor="middle" opacity="0.3">🦁</text>
                                    <text x="300" y="100" text-anchor="middle" opacity="0.3">🐘</text>
                                    <text x="60" y="540" text-anchor="middle" opacity="0.3">🦒</text>
                                    <text x="300" y="540" text-anchor="middle" opacity="0.3">🐒</text>
                                </g>
                                <circle cx="180" cy="300" r="60" fill="none" stroke="url(#greenInfantil)" stroke-width="2" stroke-dasharray="12,6"/>
                                <text x="180" y="310" text-anchor="middle" font-size="48">🦁</text>
                                <text x="180" y="385" text-anchor="middle" font-family="Georgia, serif" font-size="24" fill="#1A2A1A">Safari Infantil</text>
                                <text x="180" y="415" text-anchor="middle" font-family="Georgia, serif" font-size="16" fill="#8FD49C">Cumple de Emma · 5 años</text>
                            </svg>
                        `,
                        'otro': `
                            <svg viewBox="0 0 360 640" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <defs>
                                    <linearGradient id="bgOtro" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#FAF7F2"/>
                                        <stop offset="100%" stop-color="#E8E4DD"/>
                                    </linearGradient>
                                    <linearGradient id="goldOtro" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%" stop-color="#B8860B"/>
                                        <stop offset="100%" stop-color="#D4A843"/>
                                    </linearGradient>
                                </defs>
                                <rect width="360" height="640" fill="url(#bgOtro)"/>
                                <rect x="16" y="16" width="328" height="608" fill="none" stroke="url(#goldOtro)" stroke-width="1.5" rx="20"/>
                                <circle cx="180" cy="300" r="50" fill="none" stroke="url(#goldOtro)" stroke-width="2" opacity="0.5"/>
                                <text x="180" y="308" text-anchor="middle" font-size="36">✨</text>
                            </svg>
                        `
                    };
                    return backgrounds[category] || backgrounds['otro'];
                },

                // Label de categoría para mensajes vacíos
                getCategoryLabel(value) {
                    const cat = this.categories.find(c => c.value === value);
                    return cat ? cat.label : value;
                }
            }
        }

        // ============================================
        // COMPONENTE MODAL AUTENTICACIÓN (Login/Registro)
        // ============================================
        function authModal() {
            return {
                tab: 'login',
                loading: false,
                error: '',
                success: '',
                
                init() {
                    // Escuchar cambios de tab del padre
                    this.$watch('$parent.authTab', (val) => {
                        this.tab = val;
                        this.error = '';
                        this.success = '';
                    });
                },
                
                async handleLogin(event) {
                    event.preventDefault();
                    this.loading = true;
                    this.error = '';
                    
                    const formData = new FormData(event.target);
                    const data = {
                        email: formData.get('email'),
                        password: formData.get('password')
                    };
                    
                    try {
                        const response = await fetch('/public/login.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(data)
                        });
                        
                        const result = await response.json();
                        
                        if (result.success) {
                            this.success = '¡Bienvenido! Redirigiendo...';
                            setTimeout(() => {
                                window.location.href = result.redirect;
                            }, 800);
                        } else {
                            this.error = result.errores?.general || result.error || 'Error al iniciar sesión';
                        }
                    } catch (err) {
                        this.error = 'Error de conexión. Intenta de nuevo.';
                        console.error('Login error:', err);
                    } finally {
                        this.loading = false;
                    }
                },
                
                async handleRegister(event) {
                    event.preventDefault();
                    this.loading = true;
                    this.error = '';
                    
                    const formData = new FormData(event.target);
                    const data = {
                        nombre: formData.get('nombre'),
                        email: formData.get('email'),
                        password: formData.get('password'),
                        password_confirm: formData.get('password_confirm'),
                        telefono: formData.get('telefono') || ''
                    };
                    
                    try {
                        const response = await fetch('/public/registro.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(data)
                        });
                        
                        const result = await response.json();
                        
                        if (result.success) {
                            this.success = '¡Cuenta creada! Redirigiendo...';
                            setTimeout(() => {
                                window.location.href = result.redirect;
                            }, 800);
                        } else {
                            this.error = result.errores?.general || Object.values(result.errores || {})[0] || 'Error al registrarse';
                        }
                    } catch (err) {
                        this.error = 'Error de conexión. Intenta de nuevo.';
                        console.error('Register error:', err);
                    } finally {
                        this.loading = false;
                    }
                }
            }
        }

        // ============================================
        // COMPONENTE MODAL DE COMPRA
        // ============================================
        function purchaseModal() {
            return {
                selectedTemplate: null,
                email: '',
                name: '',
                submitting: false,
                processing: false,
                error: '',
                
                init() {
                    this.$watch('$parent.selectedTemplate', (val) => {
                        this.selectedTemplate = val;
                        this.resetForm();
                    });
                },
                
                resetForm() {
                    this.email = '';
                    this.name = '';
                    this.submitting = false;
                    this.processing = false;
                    this.error = '';
                },
                
                formatPrice(price) {
                    return new Intl.NumberFormat('es-MX', {
                        style: 'currency',
                        currency: 'MXN',
                        minimumFractionDigits: 0
                    }).format(price);
                },
                
                async submitPurchase() {
                    if (!this.email || !this.name || !this.selectedTemplate) {
                        this.error = 'Completa todos los campos';
                        return;
                    }
                    
                    this.submitting = true;
                    this.error = '';
                    
                    try {
                        await new Promise(resolve => setTimeout(resolve, 1200));
                        
                        const response = await fetch('/public/crear_preferencia.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                plantilla_id: this.getTemplateId(this.selectedTemplate.name)
                            })
                        });
                        
                        const data = await response.json();
                        
                        if (data.success && data.checkout_url) {
                            this.processing = true;
                            this.submitting = false;
                            setTimeout(() => {
                                window.location.href = data.checkout_url;
                            }, 800);
                        } else {
                            throw new Error(data.error || 'Error al crear preferencia');
                        }
                        
                    } catch (err) {
                        this.submitting = false;
                        this.error = err.message || 'Error al procesar la compra. Intenta de nuevo.';
                        console.error('Purchase error:', err);
                    }
                },
                
                getTemplateId(name) {
                    const map = {
                        'Elegancia Clásica': 1,
                        'Flores de Primavera': 2,
                        'XV Años Brillo': 3,
                        'Dulce Princesa': 4,
                        'Ángel Guardián': 5,
                        'Safari Infantil': 6
                    };
                    return map[name] || 1;
                }
            }
        }
    </script>
</body>
</html>