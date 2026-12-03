<?php
/**
 * Check-in Panel - Pases Digitales con QR y Control de Acceso (Prompt 6)
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../src/Controller/AuthController.php';
require_once __DIR__ . '/../src/Controller/ConfirmacionController.php';
require_once __DIR__ . '/../src/Controller/EventoController.php';

$auth = new AuthController();
$auth->requerirCliente();

$usuarioId = $_SESSION['usuario_id'];
$eventoId = isset($_GET['evento_id']) ? (int)$_GET['evento_id'] : 0;

if (!$eventoId) {
    header('Location: /cliente/panel.php');
    exit;
}

$confirmacionController = new ConfirmacionController();
$eventoController = new EventoController();

// Verificar ownership del evento
$evento = $eventoController->obtener($eventoId);
if (!$evento || $evento['usuario_id'] != $usuarioId) {
    header('Location: /cliente/panel.php');
    exit;
}

// Manejar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    switch ($accion) {
        case 'marcar_asistencia':
            $confirmacionId = (int)($_POST['confirmacion_id'] ?? 0);
            $resultado = $confirmacionController->marcarAsistencia($confirmacionId, $eventoId, $usuarioId);
            echo json_encode($resultado);
            exit;
            
        case 'desmarcar_asistencia':
            $confirmacionId = (int)($_POST['confirmacion_id'] ?? 0);
            $resultado = $confirmacionController->desmarcarAsistencia($confirmacionId, $eventoId, $usuarioId);
            echo json_encode($resultado);
            exit;
            
        case 'buscar':
            $termino = trim($_POST['termino'] ?? '');
            $resultado = $confirmacionController->buscarCheckin($eventoId, $usuarioId, $termino);
            echo json_encode($resultado);
            exit;
    }
}

// Cargar datos para vista inicial
$data = $confirmacionController->listarParaCheckin($eventoId, $usuarioId);
$acompanantes = $data['acompanantes'] ?? [];
$stats = $data['stats'] ?? [];
$eventoData = $data['evento'] ?? $evento;

$linkBase = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#C9A84C">
    <title>Check-in - <?= htmlspecialchars($eventoData['titulo_evento']) ?></title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        crema: '#FDF8F3',
                        dorado: '#C9A84C',
                        'dorado-suave': '#E8D4A8',
                        'negro-carbon': '#1A1A1A',
                        'blanco-puro': '#FFFFFF',
                    },
                    fontFamily: {
                        editorial: ['Playfair Display', 'Georgia', 'serif'],
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    
    <!-- qrcode.js para generar QR en cliente si necesario -->
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    
    <style>
        @keyframes slide-up { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .animate-slide-up { animation: slide-up 0.3s ease-out; }
        .checkin-card.ingresado { background: #f0fdf4; border-color: #86efac; }
        .checkin-card.ingresado .badge { background: #dcfce7; color: #166534; }
        .search-highlight { background: #fef3c7; }
        html { -webkit-tap-highlight-color: transparent; }
    </style>
</head>
<body class="font-sans text-negro-carbon bg-crema min-h-screen" x-data="checkinApp()" x-init="inicializar()">
    
    <!-- Header fijo -->
    <header class="sticky top-0 z-40 bg-blanco-puro border-b border-dorado-suave/30 shadow-sm">
        <div class="max-w-2xl mx-auto px-4 py-4">
            <div class="flex items-center justify-between gap-4">
                <a href="/cliente/panel.php?evento_id=<?= $eventoId ?>" class="p-2 text-negro-carbon/60 hover:text-dorado transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </a>
                <div class="flex-1 text-center">
                    <h1 class="font-editorial text-lg font-medium text-negro-carbon truncate"><?= htmlspecialchars($eventoData['titulo_evento']) ?></h1>
                    <p class="text-xs text-negro-carbon/50">Control de Acceso</p>
                </div>
                <div class="w-10"></div>
            </div>
            
            <!-- Stats bar -->
            <div class="grid grid-cols-3 gap-2 mt-4 pt-4 border-t border-dorado-suave/30 text-center">
                <div>
                    <p class="font-editorial text-2xl font-bold text-dorado"><?= $stats['total_confirmados'] ?? 0 ?></p>
                    <p class="text-xs text-negro-carbon/50">Confirmados</p>
                </div>
                <div>
                    <p class="font-editorial text-2xl font-bold text-green-600"><?= $stats['total_ingresados'] ?? 0 ?></p>
                    <p class="text-xs text-negro-carbon/50">Ingresados</p>
                </div>
                <div>
                    <p class="font-editorial text-2xl font-bold text-orange-600"><?= $stats['pendientes_ingreso'] ?? 0 ?></p>
                    <p class="text-xs text-negro-carbon/50">Pendientes</p>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-2xl mx-auto px-4 pb-24 pt-4">
        <!-- Search -->
        <div class="mb-4 animate-slide-up">
            <div class="relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-negro-carbon/40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" 
                       x-model="terminoBusqueda" 
                       @input.debounce.300ms="buscar()" 
                       placeholder="Buscar por nombre o familia..." 
                       class="w-full pl-10 pr-4 py-3 bg-blanco-puro border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition text-base"
                       autocapitalize="words"
                       autocorrect="off">
                <template x-if="terminoBusqueda">
                    <button @click="limpiarBusqueda" class="absolute right-3 top-1/2 -translate-y-1/2 text-negro-carbon/40 hover:text-dorado">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </template>
            </div>
        </div>

        <!-- Lista de acompañantes -->
        <div x-show="cargando" class="text-center py-8 text-negro-carbon/50">
            <svg class="animate-spin w-8 h-8 mx-auto text-dorado mb-2" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
            <p>Cargando lista...</p>
        </div>

        <template x-if="!cargando">
            <template x-if="acompanantesFiltrados.length === 0">
                <div class="text-center py-12 animate-slide-up">
                    <svg class="w-16 h-16 mx-auto mb-4 text-dorado/30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <p class="text-negro-carbon/50" x-text="terminoBusqueda ? 'No se encontraron coincidencias' : 'No hay acompañantes confirmados aún'"></p>
                </div>
            </template>

            <template x-if="acompanantesFiltrados.length > 0">
                <div class="space-y-3" role="list" aria-label="Lista de acompañantes">
                    <template x-for="acompanante in acompanantesFiltrados" :key="acompanante.id">
                        <article class="checkin-card bg-blanco-puro rounded-xl p-4 border border-dorado-suave/30 shadow-sm animate-slide-up flex items-center gap-4 relative group"
                                 :class="{ 'ingresado': acompanante.asistio == 1 }"
                                 role="listitem">
                            
                            <!-- Checkbox grande para touch -->
                            <button @click="toggleAsistencia(acompanante)" 
                                    class="w-12 h-12 flex-shrink-0 rounded-xl border-3 flex items-center justify-center transition-all duration-200 touch-target"
                                    :class="acompanante.asistio == 1 
                                        ? 'bg-green-500 border-green-500 text-blanco-puro' 
                                        : 'border-dorado-suave/50 text-dorado hover:border-dorado hover:bg-dorado/5'"
                                    :aria-label="acompanante.asistio == 1 ? 'Marcar como no ingresado' : 'Marcar como ingresado'"
                                    :aria-pressed="acompanante.asistio == 1">
                                <template x-if="acompanante.asistio == 1">
                                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                </template>
                                <template x-if="acompanante.asistio == 0">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                </template>
                            </button>

                            <!-- Info acompañante -->
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <p class="font-medium text-negro-carbon truncate" x-text="acompanante.nombre_asistente"></p>
                                    <span class="badge px-2 py-0.5 text-xs font-medium rounded-full"
                                          :class="acompanante.asistio == 1 ? 'bg-green-100 text-green-700' : 'bg-dorado/20 text-dorado'">
                                        <span x-text="acompanante.asistio == 1 ? 'Ingresado' : 'Pendiente'"></span>
                                    </span>
                                </div>
                                <p class="text-sm text-negro-carbon/50 mt-0.5 flex items-center gap-2">
                                    <span class="flex items-center gap-1">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857"/></svg>
                                        <span x-text="acompanante.nombre_familia_invitado"></span>
                                    </span>
                                    <template x-if="acompanante.restriccion_alimenticia">
                                        <span class="flex items-center gap-1 text-dorado/80">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                            <span class="text-xs" x-text="acompanante.restriccion_alimenticia"></span>
                                        </span>
                                    </template>
                                </p>
                                <template x-if="acompanante.fecha_checkin">
                                    <p class="text-xs text-negro-carbon/40 mt-1">Ingresado: <span x-text="formatearFecha(acompanante.fecha_checkin)"></span></p>
                                </template>
                            </div>
                        </article>
                    </template>
                </div>
            </template>
        </template>

        <!-- Empty state para búsqueda -->
        <template x-if="!cargando && terminoBusqueda && acompanantesFiltrados.length === 0">
            <div class="text-center py-12 animate-slide-up">
                <svg class="w-16 h-16 mx-auto mb-4 text-dorado/30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <p class="text-negro-carbon/50">No se encontró "<span class="font-medium" x-text="terminoBusqueda"></span>"</p>
            </div>
        </template>
    </main>

    <!-- FAB para volver arriba (opcional) -->
    <button @click="scrollToTop" class="fixed bottom-6 right-4 w-12 h-12 bg-dorado text-negro-carbon rounded-full shadow-lg opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 z-20" aria-label="Volver arriba">
        <svg class="w-6 h-6 mx-auto my-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
    </button>

    <script>
        function checkinApp() {
            return {
                acompanantes: <?= json_encode($acompanantes) ?>,
                acompanantesFiltrados: [],
                terminoBusqueda: '',
                cargando: true,
                stats: <?= json_encode($stats) ?>,
                
                inicializar() {
                    this.acompanantesFiltrados = [...this.acompanantes];
                    this.cargando = false;
                },
                
                buscar() {
                    if (!this.terminoBusqueda.trim()) {
                        this.acompanantesFiltrados = [...this.acompanantes];
                        return;
                    }
                    
                    this.cargando = true;
                    const formData = new FormData();
                    formData.append('accion', 'buscar');
                    formData.append('termino', this.terminoBusqueda);
                    formData.append('evento_id', <?= $eventoId ?>);
                    
                    fetch('/cliente/checkin.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            this.acompanantesFiltrados = data.resultados;
                        }
                        this.cargando = false;
                    })
                    .catch(() => {
                        this.cargando = false;
                    });
                },
                
                limpiarBusqueda() {
                    this.terminoBusqueda = '';
                    this.acompanantesFiltrados = [...this.acompanantes];
                },
                
                async toggleAsistencia(acompanante) {
                    const accion = acompanante.asistio == 1 ? 'desmarcar_asistencia' : 'marcar_asistencia';
                    const nuevoEstado = acompanante.asistio == 1 ? 0 : 1;
                    
                    // Optimistic UI
                    acompanante.asistio = nuevoEstado;
                    this.actualizarStats(nuevoEstado);
                    
                    const formData = new FormData();
                    formData.append('accion', accion);
                    formData.append('confirmacion_id', acompanante.id);
                    formData.append('evento_id', <?= $eventoId ?>);
                    
                    try {
                        const resp = await fetch('/cliente/checkin.php', {
                            method: 'POST',
                            body: formData
                        });
                        const data = await resp.json();
                        if (!data.success) {
                            // Revertir en error
                            acompanante.asistio = 1 - nuevoEstado;
                            this.actualizarStats(1 - nuevoEstado);
                            alert('Error: ' + (data.error || 'No se pudo actualizar'));
                        }
                    } catch (e) {
                        acompanante.asistio = 1 - nuevoEstado;
                        this.actualizarStats(1 - nuevoEstado);
                        alert('Error de conexión');
                    }
                },
                
                actualizarStats(nuevoIngresado) {
                    if (nuevoIngresado === 1) {
                        this.stats.total_ingresados = (this.stats.total_ingresados || 0) + 1;
                        this.stats.pendientes_ingreso = Math.max(0, (this.stats.pendientes_ingreso || 0) - 1);
                    } else {
                        this.stats.total_ingresados = Math.max(0, (this.stats.total_ingresados || 0) - 1);
                        this.stats.pendientes_ingreso = (this.stats.pendientes_ingreso || 0) + 1;
                    }
                },
                
                formatearFecha(fecha) {
                    const d = new Date(fecha);
                    return d.toLocaleString('es-MX', { 
                        day: '2-digit', month: '2-digit', year: 'numeric',
                        hour: '2-digit', minute: '2-digit'
                    });
                },
                
                scrollToTop() {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            }
        }
    </script>
</body>
</html>