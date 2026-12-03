<?php
/**
 * Restablecer Contraseña - Formulario con token de un solo uso
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../src/Model/Usuario.php';

$token = $_GET['token'] ?? '';
$mensaje = '';
$error = '';
$tokenValido = false;

if (!empty($token)) {
    $tokenHash = hash('sha256', $token);
    $stmt = db()->prepare(
        "SELECT id FROM usuarios WHERE reset_token_hash = ? AND reset_token_expires > NOW()"
    );
    $stmt->execute([$tokenHash]);
    $usuario = $stmt->fetch();
    $tokenValido = (bool)$usuario;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenValido) {
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    
    if (strlen($password) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Las contraseñas no coinciden';
    } else {
        $usuarioModel = new Usuario();
        $ok = $usuarioModel->cambiarPassword($usuario['id'], $password);
        
        if ($ok) {
            // Invalidar token
            $stmt = db()->prepare(
                "UPDATE usuarios SET reset_token_hash = NULL, reset_token_expires = NULL WHERE id = ?"
            );
            $stmt->execute([$usuario['id']]);
            
            $mensaje = 'Contraseña actualizada correctamente. Ya puedes iniciar sesión.';
            $tokenValido = false; // Ocultar formulario
        } else {
            $error = 'Error al actualizar contraseña';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Contraseña - SAS Invitaciones</title>
    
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
    
    <style>
        @keyframes fade-in-up { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-in-up { animation: fade-in-up 0.6s ease-out forwards; }
    </style>
</head>
<body class="font-sans text-negro-carbon bg-crema min-h-screen flex items-center justify-center px-4 py-12">
    
    <div class="w-full max-w-md animate-fade-in-up">
        <div class="text-center mb-8">
            <a href="/" class="inline-flex items-center gap-2 text-negro-carbon font-editorial text-2xl font-medium">
                <svg class="w-10 h-10 text-dorado" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/>
                    <circle cx="12" cy="10" r="3"/>
                </svg>
                <span>SAS Invitaciones</span>
            </a>
        </div>

        <div class="bg-blanco-puro rounded-2xl p-8 border border-dorado-suave/30 shadow-sm">
            <h1 class="font-editorial text-2xl font-medium text-negro-carbon text-center mb-2">Nueva Contraseña</h1>
            <p class="text-negro-carbon/60 text-center mb-6">Tu enlace es válido por 1 hora. Ingresa tu nueva contraseña.</p>

            <?php if (!$tokenValido && !$mensaje): ?>
            <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm" role="alert">
                <strong>Enlace inválido o expirado</strong>
                <p class="mt-1">Este enlace de restablecimiento ya no es válido. <a href="/public/recuperar_password.php" class="underline">Solicita uno nuevo</a>.</p>
            </div>
            <?php endif; ?>

            <?php if ($mensaje): ?>
            <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-lg text-sm" role="alert">
                <?= htmlspecialchars($mensaje) ?>
            </div>
            
            <div class="text-center">
                <a href="/public/index.php?login=required" class="inline-flex items-center gap-2 px-6 py-3 bg-dorado text-negro-carbon font-medium rounded-xl hover:bg-dorado-suave transition">
                    Iniciar Sesión
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14"/></svg>
                </a>
            </div>
            <?php endif; ?>

            <?php if ($tokenValido): ?>
            <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm" role="alert">
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                
                <div>
                    <label for="password" class="block text-sm font-medium text-negro-carbon mb-1">Nueva Contraseña</label>
                    <input type="password" id="password" name="password" required autocomplete="new-password" minlength="8"
                           class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro"
                           placeholder="Mínimo 8 caracteres">
                </div>

                <div>
                    <label for="password_confirm" class="block text-sm font-medium text-negro-carbon mb-1">Confirmar Contraseña</label>
                    <input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password" minlength="8"
                           class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro"
                           placeholder="Repite la contraseña">
                </div>

                <button type="submit" class="w-full py-3 bg-dorado text-negro-carbon font-medium rounded-xl hover:bg-dorado-suave transition">
                    Guardar Nueva Contraseña
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>