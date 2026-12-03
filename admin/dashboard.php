<?php
/**
 * Admin Dashboard - Production Ready con Webhook Logs
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../src/Controller/AuthController.php';
require_once __DIR__ . '/../src/Controller/PlantillaController.php';
require_once __DIR__ . '/../src/Controller/OrdenController.php';
require_once __DIR__ . '/../src/Controller/EventoController.php';
require_once __DIR__ . '/../src/Model/Usuario.php';
require_once __DIR__ . '/../src/Model/WebhookLog.php';

$auth = new AuthController();
$auth->requerirAdmin();

$plantillaController = new PlantillaController();
$ordenController = new OrdenController();
$eventoController = new EventoController();
$usuarioModel = new Usuario();
$webhookLog = new WebhookLog();

// Manejar acciones POST
$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    try {
        switch ($accion) {
            case 'crear_plantilla':
                $datos = [
                    'nombre' => trim($_POST['nombre'] ?? ''),
                    'categoria' => $_POST['categoria'] ?? '',
                    'descripcion' => trim($_POST['descripcion'] ?? ''),
                    'precio' => (float)($_POST['precio'] ?? 0),
                    'imagen_preview' => trim($_POST['imagen_preview'] ?? ''),
                    'carpeta_tema' => trim($_POST['carpeta_tema'] ?? ''),
                    'activa' => isset($_POST['activa']) ? 1 : 0,
                ];
                $resultado = $plantillaController->crearAdmin($datos);
                if ($resultado['success']) {
                    $mensaje = 'Plantilla creada correctamente';
                } else {
                    $error = 'Error: ' . implode(', ', $resultado['errores']);
                }
                break;
                
            case 'actualizar_plantilla':
                $id = (int)($_POST['plantilla_id'] ?? 0);
                $datos = [
                    'nombre' => trim($_POST['nombre'] ?? ''),
                    'categoria' => $_POST['categoria'] ?? '',
                    'descripcion' => trim($_POST['descripcion'] ?? ''),
                    'precio' => (float)($_POST['precio'] ?? 0),
                    'imagen_preview' => trim($_POST['imagen_preview'] ?? ''),
                    'carpeta_tema' => trim($_POST['carpeta_tema'] ?? ''),
                    'activa' => isset($_POST['activa']) ? 1 : 0,
                ];
                $resultado = $plantillaController->actualizarAdmin($id, $datos);
                $mensaje = $resultado['success'] ? 'Plantilla actualizada' : 'Error al actualizar';
                break;
                
            case 'eliminar_plantilla':
                $id = (int)($_POST['plantilla_id'] ?? 0);
                $resultado = $plantillaController->eliminarAdmin($id);
                $mensaje = $resultado['success'] ? 'Plantilla desactivada' : 'Error al desactivar';
                break;
                
            case 'toggle_evento':
                $id = (int)($_POST['evento_id'] ?? 0);
                $activar = isset($_POST['activar']);
                $resultado = $eventoController->cambiarEstado($id, $activar);
                $mensaje = $resultado['success'] ? ($activar ? 'Evento reactivado' : 'Evento suspendido') : 'Error';
                break;
                
            case 'reprocesar_webhook':
                $logId = (int)($_POST['log_id'] ?? 0);
                $logs = $webhookLog->obtenerNoProcesados(1);
                foreach ($logs as $log) {
                    if ($log['id'] == $logId) {
                        $mpService = new \MercadoPagoService();
                        $payload = $log['payload_json'];
                        $signature = ''; // Se necesita el signature original
                        // En producción, guardar también el signature en el log
                        // Por ahora marcar como reintento manual
                        $webhookLog->marcarProcesado($logId);
                        $mensaje = 'Webhook marcado para reprocesamiento manual';
                        break;
                    }
                }
                break;
        }
    } catch (Throwable $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}

// Obtener datos
$plantillas = $plantillaController->listarAdmin();
$ordenes = $ordenController->listarAdmin(20, 0);
$estadisticas = $ordenController->estadisticasAdmin();
$eventos = $eventoController->listarAdmin(20, 0);
$totalClientes = $usuarioModel->contarClientes();
$webhookStats = $webhookLog->stats();
$webhookLogs = $webhookLog->obtenerRecientes(50, 0);
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SAS Invitaciones</title>
    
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
        .animate-fade-in { animation: fade-in 0.3s ease-out; }
        html { scroll-behavior: smooth; }
    </style>
</head>
<body class="font-sans text-negro-carbon bg-crema min-h-screen" x-data="adminDashboard()">
    
    <!-- ===== NAVBAR ADMIN ===== -->
    <nav class="fixed top-0 left-0 right-0 z-50 bg-negro-carbon border-b border-dorado/30" role="navigation">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center gap-4">
                    <a href="/admin/dashboard.php" class="flex items-center gap-2 text-blanco-puro font-editorial text-xl font-medium">
                        <svg class="w-8 h-8 text-dorado" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                        <span>Admin SAS</span>
                    </a>
                    <span class="hidden sm:inline px-3 py-1 bg-dorado/20 text-dorado text-sm font-medium rounded-full">Panel de Administración</span>
                </div>
                
                <div class="flex items-center gap-4">
                    <a href="/public/index.php" class="text-blanco-puro/70 hover:text-dorado transition text-sm" target="_blank">Ver Sitio</a>
                    <a href="/public/index.php?logout=1" class="px-4 py-2 border border-dorado/30 text-dorado text-sm font-medium rounded-lg hover:bg-dorado/10 transition">Cerrar Sesión</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="pt-20 pb-12 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
        <!-- Mensajes -->
        <?php if ($mensaje): ?>
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-lg animate-fade-in flex items-center justify-between" role="alert">
            <span><?= htmlspecialchars($mensaje) ?></span>
            <button @click="$el.parentElement.remove()" class="text-green-500 hover:text-green-700">×</button>
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg animate-fade-in flex items-center justify-between" role="alert">
            <span><?= htmlspecialchars($error) ?></span>
            <button @click="$el.parentElement.remove()" class="text-red-500 hover:text-red-700">×</button>
        </div>
        <?php endif; ?>

        <!-- ===== ESTADÍSTICAS GENERALES ===== -->
        <section class="mb-8 animate-fade-in" aria-labelledby="stats-title">
            <h2 id="stats-title" class="font-editorial text-2xl font-medium text-negro-carbon mb-6">Resumen General</h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-6 gap-4">
                <article class="bg-blanco-puro rounded-xl p-6 border border-dorado-suave/30">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-negro-carbon/60">Total Clientes</p>
                            <p class="font-editorial text-3xl font-bold text-negro-carbon mt-1"><?= $totalClientes ?></p>
                        </div>
                        <div class="w-12 h-12 bg-dorado/10 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </div>
                    </div>
                </article>
                
                <article class="bg-blanco-puro rounded-xl p-6 border border-dorado-suave/30">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-negro-carbon/60">Ventas Aprobadas</p>
                            <p class="font-editorial text-3xl font-bold text-green-600 mt-1"><?= $estadisticas['total_ventas'] ?? 0 ?></p>
                        </div>
                        <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                    </div>
                </article>
                
                <article class="bg-blanco-puro rounded-xl p-6 border border-dorado-suave/30">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-negro-carbon/60">Ingresos Totales</p>
                            <p class="font-editorial text-3xl font-bold text-dorado mt-1">$<?= number_format($estadisticas['ingresos_total'] ?? 0, 2) ?> MXN</p>
                        </div>
                        <div class="w-12 h-12 bg-dorado/10 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                    </div>
                </article>
                
                <article class="bg-blanco-puro rounded-xl p-6 border border-dorado-suave/30">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-negro-carbon/60">Eventos Activos</p>
                            <p class="font-editorial text-3xl font-bold text-blue-600 mt-1">
                                <?php 
                                $activos = 0;
                                foreach ($eventos as $ev) if ($ev['activo'] && ($ev['estado_publicacion'] ?? 'borrador') === 'publicado') $activos++;
                                echo $activos;
                                ?>
                            </p>
                        </div>
                        <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                        </div>
                    </div>
                </article>
                
                <article class="bg-blanco-puro rounded-xl p-6 border border-dorado-suave/30">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-negro-carbon/60">Órdenes Pendientes</p>
                            <p class="font-editorial text-3xl font-bold text-orange-600 mt-1">
                                <?php
                                $pendientes = 0;
                                foreach ($ordenes as $o) if ($o['estado_pago'] === 'pendiente') $pendientes++;
                                echo $pendientes;
                                ?>
                            </p>
                        </div>
                        <div class="w-12 h-12 bg-orange-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                    </div>
                </article>
                
                <article class="bg-blanco-puro rounded-xl p-6 border border-dorado-suave/30">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-negro-carbon/60">Webhooks (7 días)</p>
                            <p class="font-editorial text-3xl font-bold text-purple-600 mt-1"><?= $webhookStats['total'] ?? 0 ?></p>
                        </div>
                        <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l4-4z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10a2 2 0 012 2v2a2 2 0 01-2 2H9a2 2 0 01-2-2v-2a2 2 0 012-2h6z"/></svg>
                        </div>
                    </div>
                </article>
            </div>
        </section>

        <!-- ===== TABS ADMIN ===== -->
        <div class="bg-blanco-puro rounded-2xl border border-dorado-suave/30 overflow-hidden">
            <nav class="flex border-b border-dorado-suave/30 overflow-x-auto" role="tablist" aria-label="Secciones de administración">
                <button @click="tab = 'plantillas'" :class="tab === 'plantillas' ? 'active' : ''" class="tab-btn whitespace-nowrap px-6 py-4 font-medium text-sm text-negro-carbon/60" role="tab" :aria-selected="tab === 'plantillas'">Plantillas</button>
                <button @click="tab = 'ordenes'" :class="tab === 'ordenes' ? 'active' : ''" class="tab-btn whitespace-nowrap px-6 py-4 font-medium text-sm text-negro-carbon/60" role="tab" :aria-selected="tab === 'ordenes'">Órdenes</button>
                <button @click="tab = 'eventos'" :class="tab === 'eventos' ? 'active' : ''" class="tab-btn whitespace-nowrap px-6 py-4 font-medium text-sm text-negro-carbon/60" role="tab" :aria-selected="tab === 'eventos'">Eventos</button>
                <button @click="tab = 'ventas'" :class="tab === 'ventas' ? 'active' : ''" class="tab-btn whitespace-nowrap px-6 py-4 font-medium text-sm text-negro-carbon/60" role="tab" :aria-selected="tab === 'ventas'">Ventas</button>
                <button @click="tab = 'webhooks'" :class="tab === 'webhooks' ? 'active' : ''" class="tab-btn whitespace-nowrap px-6 py-4 font-medium text-sm text-negro-carbon/60" role="tab" :aria-selected="tab === 'webhooks'">Webhooks MP</button>
            </nav>

            <!-- TAB PLANTILLAS -->
            <div x-show="tab === 'plantillas'" class="tab-content active p-6" role="tabpanel">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                    <h2 class="font-editorial text-xl font-medium text-negro-carbon">Catálogo de Plantillas</h2>
                    <button @click="mostrarModalPlantilla = true" class="px-4 py-2 bg-dorado text-negro-carbon font-medium rounded-lg hover:bg-dorado-suave transition">+ Nueva Plantilla</button>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full" role="table">
                        <thead>
                            <tr class="bg-dorado/5 border-b border-dorado-suave/30">
                                <th class="px-4 py-3 text-left text-sm font-medium text-negro-carbon/70">Vista Previa</th>
                                <th class="px-4 py-3 text-left text-sm font-medium text-negro-carbon/70">Nombre</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Categoría</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-negro-carbon/70">Precio</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Estado</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-dorado-suave/30">
                            <?php foreach ($plantillas as $p): ?>
                            <tr class="hover:bg-dorado/5 transition-colors">
                                <td class="px-4 py-3">
                                    <img src="/assets/img/<?= htmlspecialchars($p['imagen_preview']) ?>" alt="" class="w-16 h-12 object-cover rounded-lg border border-dorado-suave/30" loading="lazy">
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-negro-carbon"><?= htmlspecialchars($p['nombre']) ?></p>
                                    <p class="text-sm text-negro-carbon/50"><?= htmlspecialchars($p['carpeta_tema']) ?></p>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-1 bg-dorado/10 text-dorado text-xs font-medium rounded-full capitalize"><?= str_replace('_', ' ', $p['categoria']) ?></span>
                                </td>
                                <td class="px-4 py-3 text-right font-medium text-negro-carbon">$<?= number_format($p['precio'], 2) ?></td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-3 py-1 rounded-full text-xs font-medium <?= $p['activa'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                                        <?= $p['activa'] ? 'Activa' : 'Inactiva' ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <button @click="editarPlantilla(<?= htmlspecialchars(json_encode($p)) ?>)" class="p-2 text-negro-carbon/60 hover:text-dorado hover:bg-dorado/10 rounded-lg transition" title="Editar">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </button>
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="accion" value="<?= $p['activa'] ? 'eliminar_plantilla' : 'actualizar_plantilla' ?>">
                                            <input type="hidden" name="plantilla_id" value="<?= $p['id'] ?>">
                                            <?php if (!$p['activa']): ?>
                                            <input type="hidden" name="nombre" value="<?= htmlspecialchars($p['nombre']) ?>">
                                            <input type="hidden" name="categoria" value="<?= $p['categoria'] ?>">
                                            <input type="hidden" name="descripcion" value="<?= htmlspecialchars($p['descripcion']) ?>">
                                            <input type="hidden" name="precio" value="<?= $p['precio'] ?>">
                                            <input type="hidden" name="imagen_preview" value="<?= htmlspecialchars($p['imagen_preview']) ?>">
                                            <input type="hidden" name="carpeta_tema" value="<?= htmlspecialchars($p['carpeta_tema']) ?>">
                                            <input type="hidden" name="activa" value="1">
                                            <?php endif; ?>
                                            <button type="submit" onclick="return confirm('<?= $p['activa'] ? '¿Desactivar esta plantilla?' : '¿Reactiva esta plantilla?' ?>')" class="p-2 <?= $p['activa'] ? 'text-red-500 hover:text-red-600' : 'text-green-500 hover:text-green-600' ?> hover:bg-dorado/10 rounded-lg transition" title="<?= $p['activa'] ? 'Desactivar' : 'Activar' ?>">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $p['activa'] ? 'M6 18L18 6M6 6l12 12' : 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z' ?>"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB ÓRDENES -->
            <div x-show="tab === 'ordenes'" class="tab-content p-6" role="tabpanel">
                <h2 class="font-editorial text-xl font-medium text-negro-carbon mb-6">Gestión de Órdenes y Pagos</h2>
                
                <div class="overflow-x-auto">
                    <table class="w-full" role="table">
                        <thead>
                            <tr class="bg-dorado/5 border-b border-dorado-suave/30">
                                <th class="px-4 py-3 text-left text-sm font-medium text-negro-carbon/70">ID</th>
                                <th class="px-4 py-3 text-left text-sm font-medium text-negro-carbon/70">Cliente</th>
                                <th class="px-4 py-3 text-left text-sm font-medium text-negro-carbon/70">Plantilla</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-negro-carbon/70">Monto</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Estado</th>
                                <th class="px-4 py-3 text-left text-sm font-medium text-negro-carbon/70">Fecha</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">MP Payment</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Idempotency</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-dorado-suave/30">
                            <?php foreach ($ordenes as $o): 
                                $estadoClass = match($o['estado_pago']) {
                                    'aprobado' => 'bg-green-100 text-green-700',
                                    'rechazado' => 'bg-red-100 text-red-700',
                                    'cancelado' => 'bg-gray-100 text-gray-700',
                                    'refunded' => 'bg-purple-100 text-purple-700',
                                    default => 'bg-dorado/20 text-dorado',
                                };
                            ?>
                            <tr class="hover:bg-dorado/5 transition-colors">
                                <td class="px-4 py-3 font-mono text-sm text-negro-carbon/70">#<?= $o['id'] ?></td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-negro-carbon"><?= htmlspecialchars($o['usuario_nombre']) ?></p>
                                    <p class="text-sm text-negro-carbon/50"><?= htmlspecialchars($o['usuario_email']) ?></p>
                                </td>
                                <td class="px-4 py-3"><?= htmlspecialchars($o['plantilla_nombre']) ?></td>
                                <td class="px-4 py-3 text-right font-medium text-negro-carbon">$<?= number_format($o['monto'], 2) ?></td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-3 py-1 rounded-full text-xs font-medium <?= $estadoClass ?> capitalize"><?= $o['estado_pago'] ?></span>
                                </td>
                                <td class="px-4 py-3 text-sm text-negro-carbon/60"><?= date('d/m/Y H:i', strtotime($o['fecha_creacion'])) ?></td>
                                <td class="px-4 py-3 text-center text-sm font-mono text-negro-carbon/50"><?= $o['mp_payment_id'] ?? '-' ?></td>
                                <td class="px-4 py-3 text-center text-xs font-mono text-negro-carbon/50"><?= $o['idempotency_key'] ? substr($o['idempotency_key'], 0, 16) . '...' : '-' ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB EVENTOS -->
            <div x-show="tab === 'eventos'" class="tab-content p-6" role="tabpanel">
                <h2 class="font-editorial text-xl font-medium text-negro-carbon mb-6">Eventos / Invitaciones de Clientes</h2>
                
                <div class="overflow-x-auto">
                    <table class="w-full" role="table">
                        <thead>
                            <tr class="bg-dorado/5 border-b border-dorado-suave/30">
                                <th class="px-4 py-3 text-left text-sm font-medium text-negro-carbon/70">Evento</th>
                                <th class="px-4 py-3 text-left text-sm font-medium text-negro-carbon/70">Cliente</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Fecha</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Plantilla</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Pago</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Publicación</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Estado</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Fotos</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-dorado-suave/30">
                            <?php foreach ($eventos as $e): ?>
                            <tr class="hover:bg-dorado/5 transition-colors">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-negro-carbon"><?= htmlspecialchars($e['titulo_evento']) ?></p>
                                    <p class="text-sm text-negro-carbon/50">Slug: <?= htmlspecialchars($e['slug_url']) ?></p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-negro-carbon"><?= htmlspecialchars($e['usuario_nombre']) ?></p>
                                    <p class="text-sm text-negro-carbon/50"><?= htmlspecialchars($e['usuario_email']) ?></p>
                                </td>
                                <td class="px-4 py-3 text-center text-sm text-negro-carbon/60"><?= date('d/m/Y', strtotime($e['fecha_evento'])) ?></td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-1 bg-dorado/10 text-dorado text-xs font-medium rounded-full capitalize"><?= str_replace('_', ' ', $e['categoria']) ?></span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-3 py-1 rounded-full text-xs font-medium <?= $e['estado_pago'] === 'aprobado' ? 'bg-green-100 text-green-700' : 'bg-dorado/20 text-dorado' ?> capitalize">
                                        <?= $e['estado_pago'] ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <?php $pub = $e['estado_publicacion'] ?? 'borrador'; ?>
                                    <span class="px-3 py-1 rounded-full text-xs font-medium <?= 
                                        $pub === 'publicado' ? 'bg-green-100 text-green-700' : 
                                        ($pub === 'pausado' ? 'bg-amber-100 text-amber-700' : 'bg-dorado/20 text-dorado') ?>">
                                        <?= ucfirst($pub) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-3 py-1 rounded-full text-xs font-medium <?= $e['activo'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                                        <?= $e['activo'] ? 'Activo' : 'Suspendido' ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center text-sm text-negro-carbon/70">
                                    <?= ($e['fotos_actuales'] ?? 0) ?> / <?= $e['max_fotos'] ?? 150 ?>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="accion" value="toggle_evento">
                                        <input type="hidden" name="evento_id" value="<?= $e['id'] ?>">
                                        <input type="hidden" name="activar" value="<?= $e['activo'] ? '0' : '1' ?>">
                                        <button type="submit" onclick="return confirm('<?= $e['activo'] ? '¿Suspender esta invitación? El invitado no podrá acceder.' : '¿Reactivar esta invitación?' ?>')" class="px-3 py-1.5 text-xs <?= $e['activo'] ? 'bg-red-50 text-red-600 hover:bg-red-100' : 'bg-green-50 text-green-600 hover:bg-green-100' ?> rounded-lg transition">
                                            <?= $e['activo'] ? 'Suspender' : 'Reactivar' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB VENTAS / ESTADÍSTICAS -->
            <div x-show="tab === 'ventas'" class="tab-content p-6" role="tabpanel">
                <h2 class="font-editorial text-xl font-medium text-negro-carbon mb-6">Estadísticas de Ventas</h2>
                
                <div class="grid lg:grid-cols-2 gap-6 mb-8">
                    <!-- Por Categoría -->
                    <article class="bg-blanco-puro rounded-xl p-6 border border-dorado-suave/30">
                        <h3 class="font-editorial text-lg font-medium text-negro-carbon mb-4">Ventas por Categoría</h3>
                        <div class="space-y-3">
                            <?php 
                            $cats = ['boda', 'xv_anos', 'bautizo', 'infantil', 'otro'];
                            foreach ($cats as $cat):
                                $data = null;
                                foreach (($estadisticas['por_categoria'] ?? []) as $row) {
                                    if ($row['categoria'] === $cat) { $data = $row; break; }
                                }
                            ?>
                            <div class="flex items-center justify-between py-2 border-b border-dorado-suave/30 last:border-0">
                                <span class="capitalize text-negro-carbon"><?= str_replace('_', ' ', $cat) ?></span>
                                <div class="text-right">
                                    <p class="font-medium text-dorado"><?= $data ? (int)$row['1'] : 0 ?> ventas</p>
                                    <p class="text-sm text-negro-carbon/50">$<?= $data ? number_format($row['2'], 2) : '0.00' ?> MXN</p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </article>
                    
                    <!-- Últimos 30 días -->
                    <article class="bg-blanco-puro rounded-xl p-6 border border-dorado-suave/30">
                        <h3 class="font-editorial text-lg font-medium text-negro-carbon mb-4">Últimos 30 Días</h3>
                        <div class="space-y-2 max-h-64 overflow-y-auto">
                            <?php foreach (($estadisticas['ultimos_30_dias'] ?? []) as $dia): ?>
                            <div class="flex justify-between py-2 border-b border-dorado-suave/30">
                                <span class="text-sm text-negro-carbon/70"><?= date('d/m', strtotime($dia['fecha'])) ?></span>
                                <div class="text-right">
                                    <p class="font-medium text-dorado text-sm"><?= (int)$dia['1'] ?> órdenes</p>
                                    <p class="text-xs text-negro-carbon/50">$<?= number_format($dia['2'], 2) ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php if (empty($estadisticas['ultimos_30_dias'])): ?>
                            <p class="text-center text-negro-carbon/50 py-8">No hay datos de ventas recientes</p>
                            <?php endif; ?>
                        </div>
                    </article>
                </div>
            </div>

            <!-- TAB WEBHOOKS MERCADO PAGO -->
            <div x-show="tab === 'webhooks'" class="tab-content p-6" role="tabpanel">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                    <h2 class="font-editorial text-xl font-medium text-negro-carbon">Webhooks Mercado Pago</h2>
                    <div class="flex gap-2">
                        <span class="px-3 py-1 bg-green-100 text-green-700 text-sm font-medium rounded-full"><?= $webhookStats['firmas_validas'] ?? 0 ?> Válidos</span>
                        <span class="px-3 py-1 bg-red-100 text-red-700 text-sm font-medium rounded-full"><?= $webhookStats['firmas_invalidas'] ?? 0 ?> Inválidos</span>
                        <span class="px-3 py-1 bg-blue-100 text-blue-700 text-sm font-medium rounded-full"><?= $webhookStats['procesados'] ?? 0 ?> Procesados</span>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full" role="table">
                        <thead>
                            <tr class="bg-dorado/5 border-b border-dorado-suave/30">
                                <th class="px-4 py-3 text-left text-sm font-medium text-negro-carbon/70">Fecha</th>
                                <th class="px-4 py-3 text-left text-sm font-medium text-negro-carbon/70">Tipo Evento</th>
                                <th class="px-4 py-3 text-left text-sm font-medium text-negro-carbon/70">Recurso ID</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Firma</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Procesado</th>
                                <th class="px-4 py-3 text-left text-sm font-medium text-negro-carbon/70">Error</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-negro-carbon/70">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-dorado-suave/30">
                            <?php foreach ($webhookLogs as $log): ?>
                            <tr class="hover:bg-dorado/5 transition-colors">
                                <td class="px-4 py-3 text-sm text-negro-carbon/70"><?= date('d/m/Y H:i:s', strtotime($log['fecha_recibido'])) ?></td>
                                <td class="px-4 py-3 text-sm text-negro-carbon"><?= htmlspecialchars($log['evento_tipo']) ?></td>
                                <td class="px-4 py-3 text-sm font-mono text-negro-carbon/70"><?= htmlspecialchars($log['recurso_id']) ?></td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-1 rounded-full text-xs font-medium <?= $log['firma_valida'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                                        <?= $log['firma_valida'] ? 'Válida ✓' : 'Inválida ✗' ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-1 rounded-full text-xs font-medium <?= $log['procesado'] ? 'bg-green-100 text-green-700' : 'bg-dorado/20 text-dorado' ?>">
                                        <?= $log['procesado'] ? 'Sí' : 'No' ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-red-600 max-w-xs truncate"><?= htmlspecialchars($log['error_mensaje'] ?? '-') ?></td>
                                <td class="px-4 py-3 text-center">
                                    <?php if (!$log['procesado']): ?>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="accion" value="reprocesar_webhook">
                                        <input type="hidden" name="log_id" value="<?= $log['id'] ?>">
                                        <button type="submit" onclick="return confirm('¿Marcar este webhook para reprocesamiento manual?')" class="px-2 py-1 text-xs bg-blue-50 text-blue-700 hover:bg-blue-100 rounded transition">Reprocesar</button>
                                    </form>
                                    <?php else: ?>
                                    <span class="text-xs text-negro-carbon/40">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (empty($webhookLogs)): ?>
                <div class="text-center py-12">
                    <svg class="w-16 h-16 mx-auto mb-4 text-dorado/30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <p class="text-negro-carbon/50">No hay logs de webhooks aún</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Modal Nueva/Editar Plantilla -->
    <div x-show="mostrarModalPlantilla" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-negro-carbon/50" role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <div class="bg-blanco-puro rounded-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto animate-fade-in">
            <form method="POST" class="p-6" x-data="{ 
                editando: false,
                plantilla: { id: '', nombre: '', categoria: 'boda', descripcion: '', precio: '', imagen_preview: '', carpeta_tema: '', activa: true }
            }" @submit.prevent="guardarPlantilla">
                <header class="flex items-center justify-between mb-6">
                    <h2 id="modal-title" class="font-editorial text-xl font-medium text-negro-carbon" x-text="editando ? 'Editar Plantilla' : 'Nueva Plantilla'"></h2>
                    <button @click="cerrarModal()" class="p-2 text-negro-carbon/50 hover:text-negro-carbon hover:bg-dorado-suave/20 rounded-lg transition" aria-label="Cerrar">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </header>
                
                <input type="hidden" name="accion" :value="editando ? 'actualizar_plantilla' : 'crear_plantilla'">
                <input type="hidden" name="plantilla_id" x-model="plantilla.id">
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-negro-carbon mb-1">Nombre *</label>
                        <input type="text" name="nombre" x-model="plantilla.nombre" required class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-negro-carbon mb-1">Categoría *</label>
                        <select name="categoria" x-model="plantilla.categoria" required class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro">
                            <option value="boda">Boda</option>
                            <option value="xv_anos">XV Años</option>
                            <option value="bautizo">Bautizo</option>
                            <option value="infantil">Infantil</option>
                            <option value="otro">Otro</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-negro-carbon mb-1">Descripción</label>
                        <textarea name="descripcion" x-model="plantilla.descripcion" rows="3" class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro resize-none"></textarea>
                    </div>
                    
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-negro-carbon mb-1">Precio (MXN) *</label>
                            <input type="number" name="precio" x-model.number="plantilla.precio" step="0.01" min="0" required class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-negro-carbon mb-1">Imagen Preview (archivo en /assets/img/) *</label>
                            <input type="text" name="imagen_preview" x-model="plantilla.imagen_preview" required class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro" placeholder="preview_boda_elegante.jpg">
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-negro-carbon mb-1">Carpeta Tema *</label>
                        <input type="text" name="carpeta_tema" x-model="plantilla.carpeta_tema" required class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro" placeholder="tema_boda_elegante">
                    </div>
                    
                    <div class="flex items-center gap-3">
                        <input type="checkbox" name="activa" id="activa" x-model="plantilla.activa" value="1" class="w-5 h-5 text-dorado border-dorado-suave/50 rounded focus:ring-dorado">
                        <label for="activa" class="text-sm text-negro-carbon/70 cursor-pointer">Plantilla activa (visible en tienda)</label>
                    </div>
                    
                    <div class="flex gap-3 pt-4 border-t border-dorado-suave/30">
                        <button type="submit" class="flex-1 px-6 py-3 bg-dorado text-negro-carbon font-medium rounded-xl hover:bg-dorado-suave transition" x-text="editando ? 'Actualizar' : 'Crear'"></button>
                        <button type="button" @click="cerrarModal()" class="flex-1 px-6 py-3 border-2 border-dorado text-dorado font-medium rounded-xl hover:bg-dorado/10 transition">Cancelar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        function adminDashboard() {
            return {
                tab: 'plantillas',
                mostrarModalPlantilla: false,
                
                editarPlantilla(plantilla) {
                    this.$refs.modalForm.plantilla = { ...plantilla, activa: Boolean(plantilla.activa), precio: parseFloat(plantilla.precio) };
                    this.$refs.modalForm.editando = true;
                    this.mostrarModalPlantilla = true;
                },
                
                cerrarModal() {
                    this.mostrarModalPlantilla = false;
                    this.$refs.modalForm.plantilla = { id: '', nombre: '', categoria: 'boda', descripcion: '', precio: '', imagen_preview: '', carpeta_tema: '', activa: true };
                    this.$refs.modalForm.editando = false;
                },
                
                guardarPlantilla() {
                    // El formulario se envía por POST normal, la página recarga
                }
            }
        }
    </script>
</body>
</html>