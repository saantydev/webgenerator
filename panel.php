<?php
// Asegúrate de tener credenciales.php y que la extensión ZipArchive esté habilitada en PHP.
require_once 'credenciales.php';

// Si el usuario no está logueado, redirigir al login
if (!isset($_SESSION['idUsuario'])) {
    header('Location: login.php');
    exit();
}

// --- Variables de Sesión y Usuario ---
$idUsuario = $_SESSION['idUsuario'];
$emailUsuario = $_SESSION['email'];
$es_admin = ($emailUsuario === 'admin@server.com');
$error = '';
$success = '';


// ------------------------------------------------------------------
// --- INICIO: MANEJADOR DE ACCIONES (ELIMINAR Y DESCARGAR) ---
// ------------------------------------------------------------------
if (isset($_GET['accion'])) {

    // --- ACCIÓN: DESCARGAR WEB ---
    if ($_GET['accion'] == 'descargar' && isset($_GET['dominio'])) {
        $dominio = $_GET['dominio'];

        if (!preg_match('/^[a-zA-Z0-9]+$/', $dominio)) { die("Nombre de dominio inválido."); }

        if (!$es_admin) {
            $stmt = $conn->prepare("SELECT idWeb FROM webs WHERE dominio = ? AND idUsuario = ?");
            $stmt->bind_param("si", $dominio, $idUsuario);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows === 0) { die("Acceso denegado."); }
            $stmt->close();
        }

        $zip_file = $dominio . '.zip';
        $dir_path = './' . $dominio . '/';

        if (!is_dir($dir_path)) { die("El directorio de la web no existe."); }
        
        $zip = new ZipArchive();
        if ($zip->open($zip_file, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            // RecursiveIteratorIterator y RecursiveDirectoryIterator son clases nativas, no necesitan require_once
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir_path), RecursiveIteratorIterator::LEAVES_ONLY);
            foreach ($files as $name => $file) {
                if (!$file->isDir()) {
                    $filePath = $file->getRealPath();
                    $relativePath = substr($filePath, strlen($dir_path));
                    $zip->addFile($filePath, $relativePath);
                }
            }
            $zip->close();
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . basename($zip_file) . '"');
            header('Content-Length: ' . filesize($zip_file));
            readfile($zip_file);
            unlink($zip_file);
            exit();
        } else {
            die("No se pudo crear el archivo ZIP.");
        }
    }

    // --- ACCIÓN: ELIMINAR WEB ---
    if ($_GET['accion'] == 'eliminar' && isset($_GET['id']) && isset($_GET['dominio'])) {
        $idWeb = $_GET['id'];
        $dominio = $_GET['dominio'];

        if (!preg_match('/^[a-zA-Z0-9]+$/', $dominio)) { die("Nombre de dominio inválido."); }

        if ($es_admin) {
            $stmt = $conn->prepare("DELETE FROM webs WHERE idWeb = ?");
            $stmt->bind_param("i", $idWeb);
        } else {
            $stmt = $conn->prepare("DELETE FROM webs WHERE idWeb = ? AND idUsuario = ?");
            $stmt->bind_param("ii", $idWeb, $idUsuario);
        }

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $dir_path = './' . $dominio;
            // Usar shell_exec para rm -rf es más robusto para eliminar directorios
            if (is_dir($dir_path)) {
                 shell_exec('rm -rf ' . escapeshellarg($dir_path));
            }
        }
        $stmt->close();
        // Redirigir para limpiar la URL
        header('Location: panel.php');
        exit();
    }
}
// ------------------------------------------------------------------
// --- FIN: MANEJADOR DE ACCIONES ---
// ------------------------------------------------------------------


// ------------------------------------------------------------------
// --- INICIO: LÓGICA PARA CREAR NUEVA WEB ---
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['nombre_web'])) {
    $nombre_web = trim($_POST['nombre_web']);
    if (!empty($nombre_web) && preg_match('/^[a-zA-Z0-9]+$/', $nombre_web)) {
        $dominio = $nombre_web . $idUsuario;

        $stmt_check = $conn->prepare("SELECT idWeb FROM webs WHERE dominio = ?");
        $stmt_check->bind_param("s", $dominio);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $error = "El nombre de la web ya está en uso, por favor elige otro.";
        } else {
            $fecha_creacion = date('Y-m-d H:i:s');
            $stmt_insert = $conn->prepare("INSERT INTO webs (idUsuario, dominio, fechaCreacion) VALUES (?, ?, ?)");
            $stmt_insert->bind_param("iss", $idUsuario, $dominio, $fecha_creacion);

            if ($stmt_insert->execute()) {
                // --- Llamada al script wix.sh no interactivo ---
                // escapeshellarg es VITAL para la seguridad
                $comando = './wix.sh ' . escapeshellarg($dominio);
                shell_exec($comando);
                $success = "¡Web '$dominio' creada exitosamente!";
                // --- Fin de la llamada al script ---
            } else {
                $error = "Error al crear la web en la base de datos.";
            }
            $stmt_insert->close();
        }
        $stmt_check->close();
    } else {
        $error = "El nombre de la web solo puede contener letras y números, sin espacios.";
    }
}
// ------------------------------------------------------------------
// --- FIN: LÓGICA PARA CREAR NUEVA WEB ---
// ------------------------------------------------------------------


// --- Lógica para obtener el listado de webs ---
$webs_usuario = [];
if ($es_admin) {
    $sql = "SELECT idWeb, idUsuario, dominio FROM webs ORDER BY fechaCreacion DESC";
    $stmt = $conn->prepare($sql);
} else {
    $sql = "SELECT idWeb, dominio FROM webs WHERE idUsuario = ? ORDER BY fechaCreacion DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $idUsuario);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $webs_usuario[] = $row;
}
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Project Name - Webgenerator</title>
</head>
<body class="bg-gray-100 font-sans p-4 sm:p-8">
    <div class="max-w-4xl mx-auto bg-white p-6 rounded-lg shadow-md">
        <div class="flex justify-between items-center mb-6 border-b pb-4">
            <h1 class="text-3xl font-bold text-gray-800">Bienvenido a Project Name</h1>
            <a href="logout.php" class="bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded text-sm">
                Cerrar sesión de <?php echo htmlspecialchars($idUsuario, ENT_QUOTES, 'UTF-8'); ?>
            </a>
        </div>

        <?php if (!empty($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <span><?php echo $error; ?></span>
            </div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                <span><?php echo $success; ?></span>
            </div>
        <?php endif; ?>

        <!-- Formulario para crear web -->
        <div class="bg-gray-50 p-4 rounded-lg mb-8">
            <h2 class="text-xl font-semibold text-gray-700 mb-3">Generar Web</h2>
            <form action="panel.php" method="POST" class="flex flex-col sm:flex-row gap-3">
                <label for="nombre_web" class="font-bold my-auto">Generar Web de:</label>
                <input type="text" name="nombre_web" id="nombre_web" placeholder="ejemplo: miportafolio" class="flex-grow shadow appearance-none border rounded py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required>
                <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    Crear web
                </button>
            </form>
        </div>

        <!-- Listado de webs -->
        <div>
            <h2 class="text-xl font-semibold text-gray-700 mb-4"><?php echo $es_admin ? 'Listado de todas las webs' : 'Mis Webs'; ?></h2>
            <div class="space-y-3">
                <?php if (empty($webs_usuario)): ?>
                    <p class="text-gray-500">Aún no has creado ninguna web.</p>
                <?php else: ?>
                    <?php foreach ($webs_usuario as $web): ?>
                        <div class="bg-white p-4 border rounded-lg flex flex-col sm:flex-row items-center justify-between gap-3">
                            <div class="font-mono text-lg text-indigo-600">
                                <?php if ($es_admin) echo "<span class='text-xs text-gray-500'>[Usuario: ".htmlspecialchars($web['idUsuario'], ENT_QUOTES, 'UTF-8')."]</span> "; ?>
                                <!-- CORRECCIÓN DE ENLACE: Ruta relativa (./) y archivo explícito (index.php) -->
                                <a href="./<?php echo htmlspecialchars($web['dominio'], ENT_QUOTES, 'UTF-8'); ?>/index.php" target="_blank" class="hover:underline">
                                    <?php echo htmlspecialchars($web['dominio'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            </div>
                            <div class="flex gap-3 text-sm">
                                <a href="panel.php?accion=descargar&dominio=<?php echo urlencode($web['dominio']); ?>" class="text-green-600 hover:text-green-800 font-semibold">Descargar web</a>
                                <a href="panel.php?accion=eliminar&id=<?php echo $web['idWeb']; ?>&dominio=<?php echo urlencode($web['dominio']); ?>" onclick="return confirm('¿Estás seguro de que quieres eliminar esta web? Esta acción no se puede deshacer.');" class="text-red-600 hover:text-red-800 font-semibold">Eliminar</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
