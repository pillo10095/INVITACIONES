<?php
/**
 * Panel del Cliente - 3 Módulos en Pestañas + Publicación + Check-in
 * sasinvitacion - Digital Invitations SaaS
 * 1. Editor de Invitación (con estado publicación y límite fotos)
 * 2. Gestor de Invitados y Pases (con stats pases + link check-in)
 * 3. Álbum de Fotos (aprobar/eliminar + descargar ZIP + límite)
 */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../src/Controller/AuthController.php';
require_once __DIR__ . '/../src/Controller/EventoController.php';
require_once __DIR__ . '/../src/Controller/InvitadoController.php';
require_once __DIR__ . '/../src/Controller/FotoController.php';
require_once __DIR__ . '/../src/Controller/OrdenController.php';
require_once __DIR__ . '/../src/Service/ZipService.php';

$auth = new AuthController();
$auth->requerirCliente();

$usuarioId = $_SESSION['usuario_id'];
$eventoController = new EventoController();
$invitadoController = new InvitadoController();
$fotoController = new FotoController();
$ordenController = new OrdenController();

// Obtener eventos del usuario
$misEventos = $eventoController->misEventos($usuarioId);

// Determinar evento actual
$eventoId = isset($_GET['evento_id']) ? (int)$_GET['evento_id'] : ($misEventos[0]['id'] ?? 0);
$eventoActual = null;

if ($eventoId) {
    foreach ($misEventos as $ev) {
        if ($ev['id'] == $eventoId) {
            $eventoActual = $eventoController->obtener($eventoId);
            break;
        }
    }
}

if (!$eventoActual && !empty($misEventos)) {
    header('Location: /cliente/panel.php?evento_id=' . $misEventos[0]['id']);
    exit;
}

// Manejar acciones POST
$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $eventoActual) {
    $accion = $_POST['accion'] ?? '';
    
    try {
        switch ($accion) {
            case 'guardar_evento':
                $datos = [
                    'titulo_evento' => trim($_POST['titulo_evento'] ?? ''),
                    'fecha_evento' => $_POST['fecha_evento'] ?? '',
                    'lugar_ceremonia' => trim($_POST['lugar_ceremonia'] ?? ''),
                    'link_maps_ceremonia' => trim($_POST['link_maps_ceremonia'] ?? ''),
                    'lugar_recepcion' => trim($_POST['lugar_recepcion'] ?? ''),
                    'link_maps_recepcion' => trim($_POST['link_maps_recepcion'] ?? ''),
                    'mensaje_bienvenida' => trim($_POST['mensaje_bienvenida'] ?? ''),
                    'datos_extra' => [
                        'dress_code' => trim($_POST['dress_code'] ?? ''),
                        'mesa_regalos' => trim($_POST['mesa_regalos'] ?? ''),
                        'cancion' => trim($_POST['cancion'] ?? ''),
                        'musica_url' => trim($_POST['musica_url'] ?? ''),
                        'whatsapp_url' => trim($_POST['whatsapp_url'] ?? ''),
                    ],
                    'estado_publicacion' => $_POST['estado_publicacion'] ?? 'borrador',
                    'max_fotos' => (int)($_POST['max_fotos'] ?? 150),
                ];
                $resultado = $eventoController->actualizar($eventoActual['id'], $datos);
                if ($resultado['success']) {
                    $mensaje = 'Invitación guardada correctamente';
                    $eventoActual = $eventoController->obtener($eventoActual['id']);
                } else {
                    $error = 'Error: ' . implode(', ', $resultado['errores']);
                }
                break;
                
            case 'publicar_evento':
                $estado = $_POST['estado_publicacion'] ?? 'publicado';
                $resultado = $eventoController->cambiarPublicacion($eventoActual['id'], $usuarioId, $estado);
                if ($resultado['success']) {
                    $mensaje = $estado === 'publicado' ? '¡Invitación publicada! Ya es visible para tus invitados.' : ($estado === 'pausado' ? 'Invitación pausada.' : 'Invitación guardada como borrador.');
                    $eventoActual = $eventoController->obtener($eventoActual['id']);
                } else {
                    $error = 'Error: ' . implode(', ', $resultado['errores']);
                }
                break;
                
            case 'agregar_invitado':
                $nombre = trim($_POST['nombre_familia'] ?? '');
                $pases = (int)($_POST['pases_asignados'] ?? 1);
                $resultado = $invitadoController->crear($eventoActual['id'], $nombre, $pases);
                if ($resultado['success']) {
                    $linkBase = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
                    $urlInvitado = $linkBase . '/invitacion.php?e=' . $eventoActual['slug_url'] . '&t=' . $resultado['invitado']['token_unico'];
                    $mensaje = "Invitado agregado. Link: $urlInvitado";
                } else {
                    $error = 'Error: ' . implode(', ', $resultado['errores']);
                }
                break;
                
            case 'actualizar_invitado':
                $invId = (int)($_POST['invitado_id'] ?? 0);
                $nombre = trim($_POST['nombre_familia'] ?? '');
                $pases = (int)($_POST['pases_asignados'] ?? 1);
                $resultado = $invitadoController->actualizar($invId, $usuarioId, ['nombre_familia_invitado' => $nombre, 'pases_asignados' => $pases]);
                $mensaje = $resultado['success'] ? 'Invitado actualizado' : 'Error: ' . implode(', ', $resultado['errores']);
                break;
                
            case 'eliminar_invitado':
                $invId = (int)($_POST['invitado_id'] ?? 0);
                $resultado = $invitadoController->eliminar($invId, $usuarioId);
                $mensaje = $resultado['success'] ? 'Invitado eliminado' : 'Error: ' . implode(', ', $resultado['errores']);
                break;
                
            case 'toggle_foto':
                $fotoId = (int)($_POST['foto_id'] ?? 0);
                $aprobar = isset($_POST['aprobar']);
                $resultado = $fotoController->cambiarAprobacion($fotoId, $usuarioId, $aprobar);
                $mensaje = $resultado['success'] ? ($aprobar ? 'Foto aprobada y visible en invitación' : 'Foto ocultada de invitación pública') : 'Error: ' . ($resultado['error'] ?? 'No se pudo cambiar estado');
                break;
                
            case 'eliminar_foto':
                $fotoId = (int)($_POST['foto_id'] ?? 0);
                $resultado = $fotoController->eliminar($fotoId, $usuarioId);
                $mensaje = $resultado['success'] ? 'Foto eliminada permanentemente' : 'Error: ' . ($resultado['error'] ?? 'No se pudo eliminar');
                break;
                
            case 'descargar_album':
                $zipService = new ZipService();
                $zipService->descargarAlbum($eventoActual['id'], $eventoActual['titulo_evento']);
                break;
        }
    } catch (Throwable $e) {
        $error = 'Error del servidor: ' . $e->getMessage();
    }
}

// Obtener datos para vista
$invitados = $eventoActual ? $invitadoController->listarPorEvento($eventoActual['id']) : [];
$fotos = $eventoActual ? $fotoController->listar($eventoActual['id'], $usuarioId) : [];
$stats = $eventoActual ? $invitadoController->estadisticas($eventoActual['id']) : [];

$datosExtra = $eventoActual['datos_extra'] ?? [];
$linkBase = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
$urlEvento = $linkBase . '/invitacion.php?e=' . ($eventoActual['slug_url'] ?? '');
$urlCheckin = $linkBase . '/cliente/checkin.php?evento_id=' . ($eventoActual['id'] ?? 0);

// Verificar límites
$limiteFotos = $eventoActual ? $eventoController->verificarLimiteFotos($eventoActual['id']) : ['ok' => true, 'disponibles' => 150];
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Control - SAS Invitaciones</title>
    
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
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <style>
        @keyframes fade-in { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slide-up { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-in { animation: fade-in 0.3s ease-out; }
        .animate-slide-up { animation: slide-up 0.3s ease-out; }
        html { scroll-behavior: smooth; }
        .tab-content { display: none; }
        .tab-content.active { display: block; animation: fade-in 0.3s; }
        .tab-btn { transition: all 0.2s; }
        .tab-btn.active { background: #C9A84C; color: #1A1A1A; }
        .tab-btn:not(.active):hover { background: #E8D4A8; color: #1A1A1A; }
    </style>
</head>
<body class="font-sans text-negro-carbon bg-crema min-h-screen" x-data="panelCliente()">
    
    <!-- ===== NAVBAR ===== -->
    <nav class="fixed top-0 left-0 right-0 z-50 bg-blanco-puro border-b border-dorado-suave/30 shadow-sm" role="navigation">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center gap-4">
                    <a href="/cliente/panel.php" class="flex items-center gap-2 text-negro-carbon font-editorial text-xl font-medium">
                        <svg class="w-8 h-8 text-dorado" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                        <span>Panel Cliente</span>
                    </a>
                    
                    <?php if (count($misEventos) > 1): ?>
                    <div class="relative">
                        <select @change="cambiarEvento($event.target.value)" x-model="eventoActualId" class="appearance-none bg-blanco-puro border border-dorado-suave/50 text-negro-carbon text-sm px-4 py-2 pr-10 rounded-lg focus:ring-2 focus:ring-dorado focus:border-transparent cursor-pointer">
                            <?php foreach ($misEventos as $ev): ?>
                            <option value="<?= $ev['id'] ?>" <?= $eventoActual && $eventoActual['id'] == $ev['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ev['titulo_evento']) ?> (<?= date('d/m/Y', strtotime($ev['fecha_evento'])) ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-dorado pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="flex items-center gap-4">
                    <span class="text-sm text-negro-carbon/60 hidden sm:block">
                        <?= htmlspecialchars($_SESSION['usuario_nombre'] ?? '') ?>
                    </span>
                    <a href="/public/index.php" class="px-4 py-2 border border-dorado-suave/50 text-dorado text-sm font-medium rounded-lg hover:bg-dorado/10 transition">Ver Tienda</a>
                    <a href="/public/index.php?logout=1" class="px-4 py-2 bg-negro-carbon text-blanco-puro text-sm font-medium rounded-lg hover:bg-negro-carbon/90 transition">Cerrar Sesión</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="pt-20 pb-12 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
        <?php if (!$eventoActual): ?>
        <div class="text-center py-20">
            <svg class="w-16 h-16 mx-auto mb-4 text-dorado/50" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 01-2 2H5m14 0a2 2 0 012 2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17a4 4 0 01-4-4v-2"/></svg>
            <h1 class="font-editorial text-2xl font-medium text-negro-carbon mb-2">No tienes eventos aún</h1>
            <p class="text-negro-carbon/60 mb-6">Compra una plantilla en la tienda para empezar a personalizar tu invitación</p>
            <a href="/public/index.php" class="inline-flex items-center gap-2 px-6 py-3 bg-dorado text-negro-carbon font-medium rounded-lg hover:bg-dorado-suave transition">Ir a la Tienda</a>
        </div>
        <?php else: ?>
        
        <!-- Header del evento -->
        <header class="mb-8 animate-fade-in">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                <div>
                    <span class="inline-block px-3 py-1 bg-dorado/20 text-dorado text-sm font-medium rounded-full mb-2">
                        <?= ucfirst(str_replace('_', ' ', $eventoActual['categoria'] ?? '')) ?>
                    </span>
                    <h1 class="font-editorial text-3xl font-medium text-negro-carbon"><?= htmlspecialchars($eventoActual['titulo_evento']) ?></h1>
                    <p class="text-negro-carbon/60 mt-1">
                        <?= date('d \d\e F \d\e Y', strtotime($eventoActual['fecha_evento'])) ?> · 
                        <?= date('H:i', strtotime($eventoActual['fecha_evento'])) ?> hrs
                    </p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a :href="urlEvento" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-4 py-2 border border-dorado text-dorado font-medium rounded-lg hover:bg-dorado/10 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        Ver Invitación
                    </a>
                    <a :href="urlCheckin" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 text-blanco-puro font-medium rounded-lg hover:bg-green-700 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        Check-in
                    </a>
                    <button @click="copiarUrlEvento" class="inline-flex items-center gap-2 px-4 py-2 bg-negro-carbon text-blanco-puro font-medium rounded-lg hover:bg-negro-carbon/90 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        Copiar Link
                    </button>
                </div>
            </div>
            
            <!-- Estado de publicación -->
            <div class="flex flex-wrap items-center gap-3 mb-6 p-4 bg-blanco-puro rounded-xl border border-dorado-suave/30">
                <span class="text-sm font-medium text-negro-carbon/70">Estado:</span>
                <span class="px-3 py-1 rounded-full text-xs font-medium
                    <?php 
                    $pub = $eventoActual['estado_publicacion'] ?? 'borrador';
                    echo match($pub) {
                        'publicado' => 'bg-green-100 text-green-700',
                        'pausado' => 'bg-amber-100 text-amber-700',
                        default => 'bg-dorado/20 text-dorado',
                    };
                    ?>">
                    <?= ucfirst($pub) ?>
                </span>
                
                <form method="POST" class="inline-flex items-center gap-2 ml-auto">
                    <input type="hidden" name="accion" value="publicar_evento">
                    <input type="hidden" name="evento_id" value="<?= $eventoActual['id'] ?>">
                    <select name="estado_publicacion" onchange="this.form.submit()" class="px-3 py-1.5 text-sm border border-dorado-suave/50 rounded-lg focus:ring-2 focus:ring-dorado focus:border-transparent bg-blanco-puro">
                        <option value="borrador" <?= $pub === 'borrador' ? 'selected' : '' ?>>Borrador</option>
                        <option value="publicado" <?= $pub === 'publicado' ? 'selected' : '' ?>>Publicar</option>
                        <option value="pausado" <?= $pub === 'pausado' ? 'selected' : '' ?>>Pausar</option>
                    </select>
                </form>
            </div>
            
            <!-- Stats rápidas -->
            <div class="grid sm:grid-cols-4 gap-4 mb-6">
                <div class="bg-blanco-puro rounded-xl p-4 border border-dorado-suave/30 text-center">
                    <div class="font-editorial text-2xl font-bold text-dorado"><?= $stats['total_invitados'] ?? 0 ?></div>
                    <div class="text-sm text-negro-carbon/60">Invitados</div>
                </div>
                <div class="bg-blanco-puro rounded-xl p-4 border border-dorado-suave/30 text-center">
                    <div class="font-editorial text-2xl font-bold text-dorado"><?= $stats['total_pases'] ?? 0 ?></div>
                    <div class="text-sm text-negro-carbon/60">Pases Totales</div>
                </div>
                <div class="bg-blanco-puro rounded-xl p-4 border border-dorado-suave/30 text-center">
                    <div class="font-editorial text-2xl font-bold text-green-600"><?= $stats['confirmados'] ?? 0 ?></div>
                    <div class="text-sm text-negro-carbon/60">Familias Confirmadas</div>
                </div>
                <div class="bg-blanco-puro rounded-xl p-4 border border-dorado-suave/30 text-center">
                    <div class="font-editorial text-2xl font-bold text-dorado"><?= $stats['pases_confirmados'] ?? 0 ?></div>
                    <div class="text-sm text-negro-carbon/60">Pases Usados / <?= $stats['pases_pendientes'] ?? 0 ?> Pendientes</div>
                </div>
            </div>
        </header>

        <!-- Mensajes -->
        <?php if ($mensaje): ?>
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-lg animate-slide-up flex items-center justify-between" role="alert">
            <span><?= htmlspecialchars($mensaje) ?></span>
            <button @click="$el.parentElement.remove()" class="text-green-500 hover:text-green-700">×</button>
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg animate-slide-up flex items-center justify-between" role="alert">
            <span><?= htmlspecialchars($error) ?></span>
            <button @click="$el.parentElement.remove()" class="text-red-500 hover:text-red-700">×</button>
        </div>
        <?php endif; ?>

        <!-- ===== TABS ===== -->
        <div class="bg-blanco-puro rounded-2xl border border-dorado-suave/30 overflow-hidden">
            <nav class="flex border-b border-dorado-suave/30 overflow-x-auto" role="tablist" aria-label="Módulos del panel">
                <button @click="cambiarTab('editor')" :class="tab === 'editor' ? 'active' : ''" class="tab-btn whitespace-nowrap px-6 py-4 font-medium text-sm text-negro-carbon/60" role="tab" :aria-selected="tab === 'editor'">
                    <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    Editor
                </button>
                <button @click="cambiarTab('invitados')" :class="tab === 'invitados' ? 'active' : ''" class="tab-btn whitespace-nowrap px-6 py-4 font-medium text-sm text-negro-carbon/60" role="tab" :aria-selected="tab === 'invitados'">
                    <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    Invitados (<?= count($invitados) ?>)
                </button>
                <button @click="cambiarTab('album')" :class="tab === 'album' ? 'active' : ''" class="tab-btn whitespace-nowrap px-6 py-4 font-medium text-sm text-negro-carbon/60" role="tab" :aria-selected="tab === 'album'">
                    <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    Álbum (<?= count($fotos) ?>)
                </button>
            </nav>

            <!-- ===== TAB 1: EDITOR DE INVITACIÓN ===== -->
            <div x-show="tab === 'editor'" class="tab-content active p-6 lg:p-8" role="tabpanel" id="tab-editor">
                <div class="grid lg:grid-cols-2 gap-8">
                    <!-- Formulario -->
                    <form @submit.prevent="guardarEvento" class="space-y-6" x-data="{ 
                        titulo: '<?= htmlspecialchars($eventoActual['titulo_evento'] ?? '') ?>',
                        fecha: '<?= date('Y-m-d\TH:i', strtotime($eventoActual['fecha_evento'] ?? '')) ?>',
                        lugar_ceremonia: '<?= htmlspecialchars($eventoActual['lugar_ceremonia'] ?? '') ?>',
                        link_ceremonia: '<?= htmlspecialchars($eventoActual['link_maps_ceremonia'] ?? '') ?>',
                        lugar_recepcion: '<?= htmlspecialchars($eventoActual['lugar_recepcion'] ?? '') ?>',
                        link_recepcion: '<?= htmlspecialchars($eventoActual['link_maps_recepcion'] ?? '') ?>',
                        mensaje: '<?= htmlspecialchars($eventoActual['mensaje_bienvenida'] ?? '') ?>',
                        dress_code: '<?= htmlspecialchars($datosExtra['dress_code'] ?? '') ?>',
                        mesa_regalos: '<?= htmlspecialchars($datosExtra['mesa_regalos'] ?? '') ?>',
                        cancion: '<?= htmlspecialchars($datosExtra['cancion'] ?? '') ?>',
                        musica_url: '<?= htmlspecialchars($datosExtra['musica_url'] ?? '') ?>',
                        whatsapp_url: '<?= htmlspecialchars($datosExtra['whatsapp_url'] ?? '') ?>',
                        estado_publicacion: '<?= $eventoActual['estado_publicacion'] ?? 'borrador' ?>',
                        max_fotos: <?= $eventoActual['max_fotos'] ?? 150 ?>,
                        guardando: false
                    }">
                        <h2 class="font-editorial text-xl font-medium text-negro-carbon border-b border-dorado-suave/30 pb-3">Detalles del Evento</h2>
                        
                        <div>
                            <label class="block text-sm font-medium text-negro-carbon mb-1">Título del Evento *</label>
                            <input type="text" x-model="titulo" name="titulo_evento" required class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro" placeholder="Ej: Boda de María y Carlos">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-negro-carbon mb-1">Fecha y Hora *</label>
                            <input type="datetime-local" x-model="fecha" name="fecha_evento" required class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro">
                        </div>
                        
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-negro-carbon mb-1">Lugar Ceremonia</label>
                                <textarea x-model="lugar_ceremonia" name="lugar_ceremonia" rows="2" class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro resize-none" placeholder="Nombre del lugar, dirección"></textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-negro-carbon mb-1">Google Maps Ceremonia</label>
                                <input type="url" x-model="link_ceremonia" name="link_maps_ceremonia" class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro" placeholder="https://maps.google.com/...">
                            </div>
                        </div>
                        
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-negro-carbon mb-1">Lugar Recepción</label>
                                <textarea x-model="lugar_recepcion" name="lugar_recepcion" rows="2" class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro resize-none" placeholder="Nombre del lugar, dirección"></textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-negro-carbon mb-1">Google Maps Recepción</label>
                                <input type="url" x-model="link_recepcion" name="link_maps_recepcion" class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro" placeholder="https://maps.google.com/...">
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-negro-carbon mb-1">Mensaje de Bienvenida</label>
                            <textarea x-model="mensaje" name="mensaje_bienvenida" rows="3" class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro resize-none" placeholder="Mensaje que verán tus invitados al abrir la invitación..."></textarea>
                        </div>
                        
                        <h2 class="font-editorial text-xl font-medium text-negro-carbon border-t border-dorado-suave/30 pt-6 mt-6">Personalización Extra</h2>
                        
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-negro-carbon mb-1">Código de Vestimenta</label>
                                <input type="text" x-model="dress_code" name="dress_code" class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro" placeholder="Ej: Formal / Cocktail / Blanco y Negro">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-negro-carbon mb-1">Mesa de Regalos</label>
                                <input type="text" x-model="mesa_regalos" name="mesa_regalos" class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro" placeholder="Ej: Liverpool lista #12345 / Transferencia CLABE...">
                            </div>
                        </div>
                        
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-negro-carbon mb-1">Canción Especial</label>
                                <input type="text" x-model="cancion" name="cancion" class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro" placeholder="Ej: 'Perfect - Ed Sheeran'">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-negro-carbon mb-1">URL Música (MP3/Streaming)</label>
                                <input type="url" x-model="musica_url" name="musica_url" class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro" placeholder="https://.../cancion.mp3">
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-negro-carbon mb-1">WhatsApp de Contacto</label>
                            <input type="url" x-model="whatsapp_url" name="whatsapp_url" class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro" placeholder="https://wa.me/521XXXXXXXXXX">
                        </div>
                        
                        <!-- Configuración de publicación y límite fotos -->
                        <h2 class="font-editorial text-xl font-medium text-negro-carbon border-t border-dorado-suave/30 pt-6 mt-6">Configuración de Invitación</h2>
                        
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-negro-carbon mb-1">Estado de Publicación</label>
                                <select x-model="estado_publicacion" name="estado_publicacion" class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro">
                                    <option value="borrador">Borrador (solo tú la ves)</option>
                                    <option value="publicado">Publicada (visible para invitados)</option>
                                    <option value="pausado">Pausada (oculta temporalmente)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-negro-carbon mb-1">Límite de Fotos del Álbum</label>
                                <input type="number" x-model.number="max_fotos" name="max_fotos" min="10" max="500" class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro">
                                <p class="text-xs text-negro-carbon/50 mt-1">Máx 500. Actual: <?= $limiteFotos['disponibles'] ?? $eventoActual['max_fotos'] ?> disponibles</p>
                            </div>
                        </div>
                        
                        <div class="flex gap-3 pt-4 border-t border-dorado-suave/30">
                            <button type="submit" :disabled="guardando" class="flex-1 px-6 py-3 bg-dorado text-negro-carbon font-medium rounded-xl hover:bg-dorado-suave transition disabled:opacity-50" x-text="guardando ? 'Guardando...' : 'Guardar Cambios'"></button>
                            <a :href="urlEvento" target="_blank" rel="noopener" class="flex-1 px-6 py-3 border-2 border-dorado text-dorado font-medium rounded-xl text-center hover:bg-dorado/10 transition">Ver Vista Previa</a>
                        </div>
                        
                        <input type="hidden" name="accion" value="guardar_evento">
                        <input type="hidden" name="evento_id" value="<?= $eventoActual['id'] ?>">
                    </form>

                    <!-- Vista Previa -->
                    <div class="bg-crema rounded-xl border border-dorado-suave/30 p-6 h-full overflow-y-auto" style="max-height: 70vh;">
                        <h3 class="font-editorial text-lg font-medium text-negro-carbon mb-4 flex items-center gap-2">
                            <svg class="w-5 h-5 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            Vista Previa en Vivo
                        </h3>
                        <div class="space-y-4 text-sm" x-data="{ 
                            preview: {
                                titulo: '<?= htmlspecialchars($eventoActual['titulo_evento'] ?? '') ?>',
                                fecha: '<?= date('d/m/Y H:i', strtotime($eventoActual['fecha_evento'] ?? '')) ?>',
                                lugar_ceremonia: '<?= htmlspecialchars($eventoActual['lugar_ceremonia'] ?? '') ?>',
                                link_ceremonia: '<?= htmlspecialchars($eventoActual['link_maps_ceremonia'] ?? '') ?>',
                                lugar_recepcion: '<?= htmlspecialchars($eventoActual['lugar_recepcion'] ?? '') ?>',
                                link_recepcion: '<?= htmlspecialchars($eventoActual['link_maps_recepcion'] ?? '') ?>',
                                mensaje: '<?= htmlspecialchars($eventoActual['mensaje_bienvenida'] ?? '') ?>',
                                dress_code: '<?= htmlspecialchars($datosExtra['dress_code'] ?? '') ?>',
                                mesa_regalos: '<?= htmlspecialchars($datosExtra['mesa_regalos'] ?? '') ?>',
                                cancion: '<?= htmlspecialchars($datosExtra['cancion'] ?? '') ?>',
                            }
                        }" x-init="
                            const form = document.querySelector('form[x-data]');
                            if (form) {
                                form._x_dataStack[0].$watch('titulo', v => preview.titulo = v);
                                form._x_dataStack[0].$watch('fecha', v => preview.fecha = v ? new Date(v).toLocaleString('es-MX', {day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'}) : '');
                                form._x_dataStack[0].$watch('lugar_ceremonia', v => preview.lugar_ceremonia = v);
                                form._x_dataStack[0].$watch('link_ceremonia', v => preview.link_ceremonia = v);
                                form._x_dataStack[0].$watch('lugar_recepcion', v => preview.lugar_recepcion = v);
                                form._x_dataStack[0].$watch('link_recepcion', v => preview.link_recepcion = v);
                                form._x_dataStack[0].$watch('mensaje', v => preview.mensaje = v);
                                form._x_dataStack[0].$watch('dress_code', v => preview.dress_code = v);
                                form._x_dataStack[0].$watch('mesa_regalos', v => preview.mesa_regalos = v);
                                form._x_dataStack[0].$watch('cancion', v => preview.cancion = v);
                            }
                        ">
                            <div class="bg-blanco-puro rounded-lg p-4 border border-dorado-suave/30">
                                <h4 class="font-editorial text-lg font-medium text-negro-carbon mb-2" x-text="preview.titulo || 'Título del evento'"></h4>
                                <p class="text-dorado font-medium mb-4" x-text="preview.fecha || 'Fecha del evento'"></p>
                                
                                <template x-if="preview.mensaje">
                                <blockquote class="font-editorial italic text-negro-carbon/70 border-l-4 border-dorado pl-3 mb-4" x-text="preview.mensaje"></blockquote>
                                </template>
                                
                                <div class="space-y-2 text-negro-carbon/70">
                                    <template x-if="preview.lugar_ceremonia">
                                    <div class="flex items-start gap-2">
                                        <svg class="w-4 h-4 text-dorado flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 0111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <span><strong>Ceremonia:</strong> <span x-text="preview.lugar_ceremonia"></span></span>
                                    </div>
                                    </template>
                                    
                                    <template x-if="preview.lugar_recepcion">
                                    <div class="flex items-start gap-2">
                                        <svg class="w-4 h-4 text-dorado flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                                        <span><strong>Recepción:</strong> <span x-text="preview.lugar_recepcion"></span></span>
                                    </div>
                                    </template>
                                </div>
                                
                                <template x-if="preview.dress_code || preview.mesa_regalos || preview.cancion">
                                <div class="mt-4 pt-4 border-t border-dorado-suave/30 space-y-2">
                                    <template x-if="preview.dress_code">
                                    <div class="flex items-center gap-2 text-sm"><svg class="w-4 h-4 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343"/></svg><strong>Dress Code:</strong> <span x-text="preview.dress_code"></span></div>
                                    </template>
                                    <template x-if="preview.mesa_regalos">
                                    <div class="flex items-center gap-2 text-sm"><svg class="w-4 h-4 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2"/></svg><strong>Mesa de Regalos:</strong> <span x-text="preview.mesa_regalos"></span></div>
                                    </template>
                                    <template x-if="preview.cancion">
                                    <div class="flex items-center gap-2 text-sm"><svg class="w-4 h-4 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2z"/></svg><strong>Canción:</strong> <span x-text="preview.cancion"></span></div>
                                    </template>
                                </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===== TAB 2: GESTOR DE INVITADOS Y PASES ===== -->
            <div x-show="tab === 'invitados'" class="tab-content p-6 lg:p-8" role="tabpanel" id="tab-invitados">
                <div class="mb-6">
                    <h2 class="font-editorial text-xl font-medium text-negro-carbon mb-2">Gestor de Invitados y Pases</h2>
                    <p class="text-negro-carbon/60">Agrega familias, asigna pases, genera links únicos y accede al Check-in</p>
                </div>

                <!-- Stats de pases -->
                <div class="grid sm:grid-cols-4 gap-3 mb-6">
                    <div class="bg-blanco-puro rounded-xl p-4 border border-dorado-suave/30 text-center">
                        <div class="font-editorial text-2xl font-bold text-dorado"><?= $stats['total_pases'] ?? 0 ?></div>
                        <div class="text-sm text-negro-carbon/60">Pases Totales</div>
                    </div>
                    <div class="bg-blanco-puro rounded-xl p-4 border border-dorado-suave/30 text-center">
                        <div class="font-editorial text-2xl font-bold text-green-600"><?= $stats['pases_confirmados'] ?? 0 ?></div>
                        <div class="text-sm text-negro-carbon/60">Confirmados</div>
                    </div>
                    <div class="bg-blanco-puro rounded-xl p-4 border border-dorado-suave/30 text-center">
                        <div class="font-editorial text-2xl font-bold text-orange-600"><?= $stats['pases_pendientes'] ?? 0 ?></div>
                        <div class="text-sm text-negro-carbon/60">Pendientes</div>
                    </div>
                    <div class="bg-blanco-puro rounded-xl p-4 border border-dorado-suave/30 text-center">
                        <div class="font-editorial text-2xl font-bold text-red-600"><?= $stats['declinados'] ?? 0 ?></div>
                        <div class="text-sm text-negro-carbon/60">Declinados</div>
                    </div>
                </div>

                <!-- Formulario agregar invitado -->
                <div class="bg-dorado/5 rounded-xl p-6 mb-8 border border-dorado-suave/30">
                    <form @submit.prevent="agregarInvitado" x-data="{ nombre: '', pases: 1, guardando: false }" class="grid sm:grid-cols-3 gap-4 items-end">
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-negro-carbon mb-1">Nombre de la Familia / Invitado *</label>
                            <input type="text" x-model="nombre" name="nombre_familia" required class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro" placeholder="Ej: Familia Hernández López">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-negro-carbon mb-1">Pases Asignados *</label>
                            <select x-model.number="pases" name="pases_asignados" required class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro">
                                <template x-for="i in 20" :key="i">
                                    <option :value="i" x-text="i + ' pase' + (i > 1 ? 's' : '')"></option>
                                </template>
                            </select>
                        </div>
                        <div class="sm:col-span-3 flex gap-3">
                            <button type="submit" :disabled="guardando || !nombre.trim()" class="px-6 py-3 bg-dorado text-negro-carbon font-medium rounded-xl hover:bg-dorado-suave transition disabled:opacity-50" x-text="guardando ? 'Agregando...' : 'Agregar Invitado'"></button>
                        </div>
                        <input type="hidden" name="accion" value="agregar_invitado">
                        <input type="hidden" name="evento_id" value="<?= $eventoActual['id'] ?>">
                    </form>
                </div>

                <!-- Tabla de invitados -->
                <div class="overflow-x-auto">
                    <table class="w-full" role="table">
                        <thead>
                            <tr class="bg-dorado/5 border-b border-dorado-suave/30">
                                <th class="px-4 py-3 text-left text-sm font-medium text-negro-carbon/70">Invitado / Familia</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Pases</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Estado RSVP</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Check-in</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-dorado-suave/30">
                            <?php if (empty($invitados)): ?>
                            <tr>
                                <td colspan="5" class="px-4 py-12 text-center text-negro-carbon/50">
                                    <svg class="w-12 h-12 mx-auto mb-3 text-dorado/30" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                                    <p>No hay invitados aún. Agrega el primero arriba.</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($invitados as $inv): 
                                $urlInvitado = $urlEvento . '&t=' . $inv['token_unico'];
                                $estadoClass = match($inv['estado_rsvp']) {
                                    'confirmado' => 'bg-green-100 text-green-700',
                                    'declinado' => 'bg-red-100 text-red-700',
                                    default => 'bg-dorado/20 text-dorado',
                                };
                            ?>
                            <tr class="hover:bg-dorado/5 transition-colors" x-data="{ editando: false, nombre: '<?= htmlspecialchars($inv['nombre_familia_invitado']) ?>', pases: <?= (int)$inv['pases_asignados'] ?> }">
                                <td class="px-4 py-4">
                                    <template x-if="!editando">
                                        <div class="font-medium text-negro-carbon" x-text="nombre"></div>
                                        <div class="text-sm text-negro-carbon/50">Token: <code class="text-xs"><?= substr($inv['token_unico'], 0, 12) ?>...</code></div>
                                    </template>
                                    <template x-if="editando">
                                        <input type="text" x-model="nombre" class="w-full px-3 py-2 border border-dorado-suave/50 rounded-lg text-sm focus:ring-2 focus:ring-dorado focus:border-transparent">
                                    </template>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <template x-if="!editando">
                                        <span class="font-medium text-negro-carbon" x-text="pases + ' pase' + (pases > 1 ? 's' : '')"></span>
                                    </template>
                                    <template x-if="editando">
                                        <select x-model.number="pases" class="w-24 mx-auto px-2 py-1 border border-dorado-suave/50 rounded-lg text-sm focus:ring-2 focus:ring-dorado focus:border-transparent">
                                            <template x-for="i in 20" :key="i"><option :value="i" x-text="i"></option></template>
                                        </select>
                                    </template>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <span :class="estadoClass" class="px-3 py-1 rounded-full text-sm font-medium capitalize">
                                        <?php 
                                        $labels = ['pendiente' => 'Pendiente', 'confirmado' => 'Confirmado', 'declinado' => 'Declinado'];
                                        echo $labels[$inv['estado_rsvp']] ?? 'Pendiente';
                                        ?>
                                    </span>
                                    <?php if ($inv['estado_rsvp'] === 'confirmado'): ?>
                                    <div class="text-xs text-negro-carbon/50 mt-1"><?= (int)$inv['pases_confirmados'] ?> de <?= (int)$inv['pases_asignados'] ?> pases</div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <template x-if="!editando">
                                        <div class="flex items-center justify-center gap-2">
                                            <a :href="urlCheckin" target="_blank" rel="noopener" class="px-3 py-1.5 text-xs bg-green-600 text-blanco-puro rounded-lg hover:bg-green-700 transition flex items-center gap-1" title="Check-in Evento">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                                Check-in
                                            </a>
                                            <button @click="copiarLink('<?= $urlInvitado ?>')" class="px-3 py-1.5 text-xs bg-dorado/10 text-dorado rounded-lg hover:bg-dorado/20 transition flex items-center gap-1" title="Copiar link">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                                Link
                                            </button>
                                            <a :href="'https://wa.me/?text=' + encodeURIComponent('Tu invitación personalizada: ' + '<?= $urlInvitado ?>')" target="_blank" rel="noopener" class="px-3 py-1.5 text-xs bg-green-100 text-green-700 rounded-lg hover:bg-green-200 transition flex items-center gap-1" title="Enviar por WhatsApp">
                                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.182.284-.85.284-.85l-.015-.015c0-.149-.298-.52-.477-.735a5.378 5.378 0 00-1.13-.215 10.14 10.14 0 00-1.587-.033c-.525 0-1.017.023-1.517.068-.595.053-1.105.337-1.444.803-.347.467-.51 1.333-.496 1.709.017.446.36 2.127 1.23 3.52.93 1.514 2.273 3.02 3.086 3.614.855.628 1.49.84 2.2.95.723.118 1.274.038 1.696-.249.42-.287.793-.733 1.062-1.268.264-.528.464-1.268.546-1.557.08-.297.107-.447.118-.597.01-.163-.046-.361-.124-.547l-.03-.067c-.04-.1-.163-.297-.215-.386a.684.684 0 00-.249-.192.552.552 0 00-.313.032c-.174.133-.52.574-.68 1.181-.174.639-.297 1.206-.313 1.384-.017.198-.045.394-.06.577l-.015.198a1.37 1.37 0 00.107.558c.134.313.405.88.844 1.56.438.68.834 1.18 1.13 1.418.327.264.61.374.916.41.337.047.708.03 1.062-.09.355-.118.723-.477.94-.948.208-.45.33-.977.356-1.145.02-.134.033-.298.046-.477a.64.64 0 00-.015-.284l-.005-.015c-.015-.134-.124-.33-.223-.577-.099-.249-.264-.477-.46-.627-.182-.15-.51-.33-.653-.477-.133-.133-.284-.223-.477-.223-.197 0-.395.033-.577.1l-.03.015a1.3 1.3 0 00-.223.386c-.1.223-.264.627-.386.948-.118.313-.223.68-.274.976l-.015.08a1.44 1.44 0 00.08.417c.099.36.386.88.76.96.164.047.347.015.51-.06.164-.09.374-.374.46-.577a.6.6 0 01.06-.558c.118-.374.198-.78.075-1.17-.09-.297-.284-.627-.46-.916a.72.72 0 00-.284-.223c-.163-.09-.374-.118-.56-.149-.182-.03-.395-.015-.577.015-.182.03-.348.118-.51.182-.163.064-.313.1-.49.134-.18.033-.347-.015-.53-.068-.18-.05-.347-.182-.49-.284l-.015-.015c-.107-.08-.254-.197-.386-.33-.118-.133-.254-.313-.33-.49-.075-.18-.118-.347-.134-.56-.015-.198-.015-.395-.015-.597 0-.198.015-.38.045-.597.03-.197.075-.43.15-.653a.54.54 0 01.314-.314c.149-.06.33-.075.547-.075.182 0 .363.015.53.06.18.045.36.18.49.284.117.09.208.208.313.33.107.117.223.254.284.416.06.163.09.33.09.51l-.005.08c0 .18-.015.363-.045.56-.015.118-.03.233-.06.347l-.015.08c-.03.118-.09.254-.15.386-.045.107-.107.208-.182.284-.075.075-.164.133-.284.182a.54.54 0 01-.314.06c-.134 0-.264-.015-.386-.06-.133-.03-.254-.075-.374-.118l-.005-.015c-.107-.033-.208-.09-.313-.149a.48.48 0 01-.149-.215c-.075-.107-.134-.233-.182-.374l-.015-.08c-.045-.164-.107-.33-.182-.49l-.015-.015a2.26 2.26 0 01-.15-.53c-.045-.3-.107-.547-.15-.834-.06-.284-.107-.558-.15-.834l-.015-.08a.72.72 0 01-.015-.395c0-.197.015-.395.045-.597a.64.64 0 01.107-.417c.06-.134.134-.254.223-.374.075-.118.164-.223.264-.33.134-.118.297-.208.477-.284.198-.075.395-.107.627-.107.198 0 .417.015.61.06.18.045.36.149.49.254.134.118.254.264.347.446.09.182.149.363.182.56 0 .198-.015.395-.045.597l-.015.08a1.37 1.37 0 00.123.577c.045.18.123.394.223.56.1.182.223.363.356.51.134.149.284.264.46.386.164.118.347.223.547.313.197.09.38.149.56.198.297.06.577.075.864.06.284 0 .577-.015.864-.06.313-.09.597-.223.844-.374.164-.134.33-.297.477-.49.133-.223.223-.477.264-.76.03-.284.045-.577.045-.864l.015-.08c0-.198-.03-.417-.075-.597-.045-.18-.107-.33-.182-.49l-.015-.015c-.134-.133-.348-.284-.577-.43a1.34 1.34 0 00-.43-.15c-.223 0-.46.03-.653.075-.223.045-.417.149-.577.254-.164.107-.313.233-.446.374a.76.76 0 00-.15.395c0 .198.03.417.075.597.045.18.107.33.182.49.075.163.164.313.264.46.09.149.18.297.284.43.107.133.233.254.374.374.149.118.297.208.46.284.18.075.363.118.547.134.197.015.395.015.597 0l.005.015c.18.015.363-.015.53-.06.164-.075.313-.174.46-.284.149-.118.284-.254.374-.43.075-.163.133-.33.182-.51l.015-.08c.03-.18.06-.36.075-.53.015-.18.015-.363 0-.547l-.015-.08c-.015-.18-.045-.363-.107-.547-.045-.164-.118-.313-.208-.446a.68.68 0 00-.297-.198c-.149-.045-.298-.075-.477-.075-.198 0-.395.03-.577.075-.18.045-.347.118-.49.198-.133.08-.254.164-.374.264l-.015.015c-.107.107-.208.223-.297.347-.09.118-.164.254-.233.395l-.015.015c-.075.133-.134.284-.182.446a.68.68 0 00-.015.347c0 .163.015.33.045.49.03.18.075.347.134.49.075.163.164.313.264.46.107.149.223.284.356.416.133.133.284.254.446.374.163.118.327.223.5.313.18.09.36.134.547.164.18.03.36-.015.53-.045.197-.06.374-.149.547-.254.163-.107.313-.223.46-.356l.005-.015c.107-.107.208-.223.297-.347.075-.118.149-.254.198-.395.045-.133.075-.284.09-.417.015-.149.015-.298.015-.446l-.005-.015c0-.149-.015-.298-.03-.446-.015-.133-.045-.264-.09-.395l-.005-.015c-.03-.107-.075-.208-.118-.313a.68.68 0 00-.264-.223c-.163-.09-.347-.118-.53-.134-.18-.015-.363-.015-.547 0l-.005.015c-.18.015-.347.045-.51.107-.149.06-.284.134-.416.223-.118.075-.233.164-.33.254-.107.09-.198.182-.284.284-.09.09-.164.182-.223.284-.075.09-.134.197-.182.313a.64.64 0 00-.015.33c0 .18.015.363.045.53.03.18.075.347.134.49l.015.015c.075.163.164.313.264.46.107.149.223.284.356.416.133.133.284.254.446.374.163.118.327.223.5.313.18.09.36.134.547.164.18.03.36-.015.53-.045.197-.06.374-.149.547-.254.163-.107.313-.223.46-.356l.005-.015c.107-.107.208-.223.297-.347.075-.118.149-.254.198-.395.045-.133.075-.284.09-.417.015-.149.015-.298.015-.446l-.005-.015c0-.149-.015-.298-.03-.446-.015-.133-.045-.264-.09-.395l-.005-.015c-.03-.107-.075-.208-.118-.313a.68.68 0 00-.264-.223c-.163-.09-.347-.118-.53-.134-.18-.015-.363-.015-.547 0l-.005.015c-.18.015-.347.045-.51.107-.149.06-.284.134-.416.223-.118.075-.233.164-.33.254-.107.09-.198.182-.284.284-.09.09-.164.182-.223.284-.075.09-.134.197-.182.313a.64.64 0 00-.015.33c0 .18.015.363.045.53.03.18.075.347.134.49"/></svg>
                                                WA
                                            </a>
                                            <button @click="editando = true" class="px-3 py-1.5 text-xs border border-dorado-suave/50 text-negro-carbon/70 rounded-lg hover:bg-dorado/5 transition" title="Editar">Editar</button>
                                        </div>
                                    </template>
                                    <template x-if="editando">
                                        <div class="flex items-center justify-center gap-1">
                                            <button @click="guardarCambios(<?= $inv['id'] ?>)" class="px-3 py-1.5 text-xs bg-dorado text-negro-carbon rounded-lg hover:bg-dorado-suave transition">Guardar</button>
                                            <button @click="editando = false" class="px-3 py-1.5 text-xs border border-dorado-suave/50 text-negro-carbon/70 rounded-lg hover:bg-dorado/5 transition">Cancelar</button>
                                        </div>
                                    </template>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ===== TAB 3: ÁLBUM DE FOTOS ===== -->
            <div x-show="tab === 'album'" class="tab-content p-6 lg:p-8" role="tabpanel" id="tab-album">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                    <div>
                        <h2 class="font-editorial text-xl font-medium text-negro-carbon">Álbum de Fotos del Evento</h2>
                        <p class="text-negro-carbon/60">Fotos subidas por tus invitados. Aprueba para que se vean en la invitación pública.</p>
                        <p class="text-sm text-dorado/80 mt-1">Límite: <?= $eventoActual['max_fotos'] ?? 150 ?> fotos | Disponibles: <?= $limiteFotos['disponibles'] ?? $eventoActual['max_fotos'] ?></p>
                    </div>
                    <form method="POST" class="flex gap-3">
                        <input type="hidden" name="accion" value="descargar_album">
                        <input type="hidden" name="evento_id" value="<?= $eventoActual['id'] ?>">
                        <button type="submit" class="px-5 py-2.5 bg-negro-carbon text-blanco-puro font-medium rounded-lg hover:bg-negro-carbon/90 transition flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            Descargar ZIP
                        </button>
                    </form>
                </div>

                <?php if (empty($fotos)): ?>
                <div class="text-center py-16">
                    <svg class="w-16 h-16 mx-auto mb-4 text-dorado/30" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <h3 class="font-editorial text-lg font-medium text-negro-carbon mb-2">No hay fotos aún</h3>
                    <p class="text-negro-carbon/60">Las fotos aparecerán aquí cuando tus invitados las suban desde sus invitaciones.</p>
                </div>
                <?php else: ?>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-3" role="list">
                    <?php foreach ($fotos as $foto): ?>
                    <article class="relative group aspect-square rounded-xl overflow-hidden bg-dorado-suave/20" role="listitem">
                        <form method="POST" class="absolute inset-0 z-10" style="display: none;" x-data="{ eliminando: false }">
                            <input type="hidden" name="accion" value="eliminar_foto">
                            <input type="hidden" name="foto_id" value="<?= $foto['id'] ?>">
                            <input type="hidden" name="evento_id" value="<?= $eventoActual['id'] ?>">
                            <button type="submit" @click.prevent="eliminando = true; if(confirm('¿Eliminar esta foto permanentemente?')) $el.submit(); else eliminando = false;" class="absolute top-2 right-2 w-8 h-8 bg-red-500/90 text-blanco-puro rounded-full flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity hover:bg-red-600" title="Eliminar" :disabled="eliminando">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </form>
                        
                        <img src="/<?= htmlspecialchars($foto['ruta_archivo']) ?>" alt="Foto de <?= htmlspecialchars($foto['nombre_familia_invitado'] ?? 'invitado') ?>" loading="lazy" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                        
                        <div class="absolute inset-0 bg-gradient-to-t from-negro-carbon/70 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex flex-col justify-end p-3">
                            <div class="flex items-center justify-between">
                                <span class="text-blanco-puro text-sm truncate"><?= htmlspecialchars($foto['nombre_familia_invitado'] ?? 'Invitado') ?></span>
                                <form method="POST" class="flex items-center gap-1">
                                    <input type="hidden" name="accion" value="toggle_foto">
                                    <input type="hidden" name="foto_id" value="<?= $foto['id'] ?>">
                                    <input type="hidden" name="evento_id" value="<?= $eventoActual['id'] ?>">
                                    <input type="hidden" name="aprobar" value="<?= $foto['aprobada'] ? '0' : '1' ?>">
                                    <button type="submit" class="p-2 rounded-full bg-blanco-puro/20 hover:bg-blanco-puro/30 transition text-blanco-puro" :title="<?= $foto['aprobada'] ? 'Ocultar foto de invitación pública' : 'Aprobar para invitación pública' ?>">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" :class="<?= $foto['aprobada'] ? 'text-green-400' : 'text-dorado' ?>">
                                            <?php if ($foto['aprobada']): ?>
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                            <?php else: ?>
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 001.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                                            <?php endif; ?>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </main>

    <script>
        function panelCliente() {
            return {
                tab: 'editor',
                eventoActualId: <?= $eventoActual['id'] ?? 0 ?>,
                urlEvento: '<?= $urlEvento ?>',
                urlCheckin: '<?= $urlCheckin ?>',
                
                cambiarTab(nuevoTab) {
                    this.tab = nuevoTab;
                },
                
                cambiarEvento(eventoId) {
                    window.location.href = '/cliente/panel.php?evento_id=' + eventoId;
                },
                
                async guardarEvento(form) {
                    const formData = new FormData(form);
                    const submitBtn = form.querySelector('button[type="submit"]');
                    const originalText = submitBtn.textContent;
                    
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Guardando...';
                    
                    try {
                        await fetch('/cliente/panel.php', {
                            method: 'POST',
                            body: formData
                        });
                    } catch (e) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalText;
                        alert('Error al guardar');
                    }
                },
                
                async agregarInvitado(form) {
                    const formData = new FormData(form);
                    const submitBtn = form.querySelector('button[type="submit"]');
                    const originalText = submitBtn.textContent;
                    
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Agregando...';
                    
                    try {
                        await fetch('/cliente/panel.php', {
                            method: 'POST',
                            body: formData
                        });
                    } catch (e) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalText;
                        alert('Error al agregar invitado');
                    }
                },
                
                copiarUrlEvento() {
                    navigator.clipboard.writeText(this.urlEvento).then(() => {
                        alert('¡Link copiado al portapapeles!');
                    });
                }
            }
        }
    </script>
</body>
</html>