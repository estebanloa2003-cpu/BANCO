<?php
require_once 'db_config.php';
require_once 'funciones.php';

$tables = getTables($pdo);
$current_table = $_GET['table'] ?? null;
if ($current_table && !in_array($current_table, $tables)) {
    $current_table = null;
}

$action = $_GET['action'] ?? 'listar';
$id = $_GET['id'] ?? null;
$mensaje = '';
$mensaje_tipo = 'exito'; // exito o error

if ($current_table) {
    $columns = getTableColumns($pdo, $current_table);
    $pk = getPrimaryKey($columns);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $post_data = $_POST;
        unset($post_data['submit']);
        
        try {
            if ($action === 'crear') {
                if (insertRow($pdo, $current_table, $post_data)) {
                    $mensaje = "Registro creado exitosamente.";
                    $action = 'listar';
                } else {
                    $mensaje = "Error al crear el registro.";
                    $mensaje_tipo = 'error';
                }
            } elseif ($action === 'editar') {
                if (updateRow($pdo, $current_table, $id, $pk, $post_data)) {
                    $mensaje = "Registro actualizado exitosamente.";
                    $action = 'listar';
                } else {
                    $mensaje = "Error al actualizar el registro.";
                    $mensaje_tipo = 'error';
                }
            }
        } catch (PDOException $e) {
            $mensaje_tipo = 'error';
            if ($e->getCode() == 23000) {
                 $mensaje = "Error de integridad (posible duplicado o clave foránea no válida): " . $e->getMessage();
            } else {
                 $mensaje = "Error de base de datos: " . $e->getMessage();
            }
        }
    } elseif ($action === 'eliminar' && $id) {
        try {
            if (deleteRow($pdo, $current_table, $id, $pk)) {
                $mensaje = "Registro eliminado exitosamente.";
            } else {
                $mensaje = "Error al eliminar el registro.";
                $mensaje_tipo = 'error';
            }
        } catch (PDOException $e) {
            $mensaje_tipo = 'error';
            if ($e->getCode() == 23000) {
                 $mensaje = "No se puede eliminar el registro porque está siendo referenciado por otras tablas.";
            } else {
                 $mensaje = "Error al eliminar: " . $e->getMessage();
            }
        }
        $action = 'listar';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Banco de Sangre - Panel de Control</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans flex flex-col min-h-screen">

<header class="bg-red-700 text-white shadow-md">
    <div class="container mx-auto px-6 py-4 flex justify-between items-center">
        <h1 class="text-2xl font-bold tracking-tight flex items-center gap-2">
            <span class="text-3xl">🩸</span> Banco de Sangre HA
        </h1>
        <span class="text-sm bg-red-800 px-3 py-1 rounded-full border border-red-600 font-medium">Panel Administrativo</span>
    </div>
</header>

<div class="flex flex-1 container mx-auto px-6 py-8 gap-8 items-start">
    <!-- Sidebar -->
    <aside class="w-64 bg-white shadow-sm rounded-lg border border-gray-200 p-4 sticky top-6">
        <h2 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-4 border-b pb-2">Tablas Detectadas</h2>
        <nav class="space-y-1 max-h-[70vh] overflow-y-auto pr-2">
            <?php foreach ($tables as $t): ?>
                <a href="?table=<?= urlencode($t) ?>" 
                   class="block px-3 py-2 rounded-md text-sm font-medium transition-colors
                   <?= $current_table === $t ? 'bg-red-50 text-red-700 font-semibold' : 'text-gray-600 hover:bg-gray-100' ?>">
                   <?= htmlspecialchars($t) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <!-- Contenido Principal -->
    <main class="flex-1 bg-white shadow-sm rounded-lg border border-gray-200 p-6">
        <?php if ($mensaje): ?>
            <div class="mb-6 <?= $mensaje_tipo === 'exito' ? 'bg-green-50 border-green-200 text-green-700' : 'bg-red-50 border-red-200 text-red-700' ?> px-4 py-3 rounded-md border" role="alert">
                <span class="block sm:inline font-medium"><?= htmlspecialchars($mensaje) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$current_table): ?>
            <div class="text-center py-20 flex flex-col items-center justify-center">
                <svg class="w-16 h-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"></path></svg>
                <h2 class="text-xl font-medium text-gray-600">Sistema Introspectivo de Base de Datos</h2>
                <p class="text-gray-400 mt-2 max-w-md">Seleccione una tabla del menú lateral izquierdo para comenzar a administrar la información dinámicamente.</p>
            </div>
        <?php else: ?>
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                <h2 class="text-2xl font-bold text-gray-800 capitalize tracking-tight flex items-center gap-2">
                    <svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                    <?= htmlspecialchars($current_table) ?>
                </h2>
                <?php if ($action === 'listar'): ?>
                    <a href="?table=<?= urlencode($current_table) ?>&action=crear" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-md text-sm font-medium transition shadow-sm flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Nuevo Registro
                    </a>
                <?php else: ?>
                    <a href="?table=<?= urlencode($current_table) ?>" class="text-gray-600 hover:bg-gray-100 hover:text-gray-900 border border-gray-300 px-4 py-2 rounded-md text-sm font-medium transition flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                        Volver a la lista
                    </a>
                <?php endif; ?>
            </div>

            <?php if ($action === 'listar'): ?>
                <div class="overflow-x-auto rounded-lg border border-gray-200 shadow-sm">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <?php foreach ($columns as $col): ?>
                                    <th class="px-6 py-3 text-left font-semibold text-gray-600 uppercase tracking-wider text-xs">
                                        <?= htmlspecialchars($col['name']) ?>
                                        <?= $col['is_primary'] ? '<span class="text-[10px] text-red-500 bg-red-50 border border-red-200 px-1 rounded ml-1">PK</span>' : '' ?>
                                    </th>
                                <?php endforeach; ?>
                                <th class="px-6 py-3 text-right font-semibold text-gray-600 uppercase tracking-wider text-xs">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php 
                            $data = getTableData($pdo, $current_table);
                            if (empty($data)): ?>
                                <tr>
                                    <td colspan="<?= count($columns) + 1 ?>" class="px-6 py-8 text-center text-gray-500 italic">
                                        No hay registros en esta tabla.
                                    </td>
                                </tr>
                            <?php else: 
                                foreach ($data as $row): ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <?php foreach ($columns as $col): ?>
                                            <td class="px-6 py-4 whitespace-nowrap text-gray-700">
                                                <?= htmlspecialchars((string)($row[$col['name']] ?? '')) ?>
                                            </td>
                                        <?php endforeach; ?>
                                        <td class="px-6 py-4 whitespace-nowrap text-right font-medium text-sm">
                                            <a href="?table=<?= urlencode($current_table) ?>&action=editar&id=<?= urlencode($row[$pk]) ?>" class="text-indigo-600 hover:text-indigo-900 mr-3 px-2 py-1 bg-indigo-50 rounded hover:bg-indigo-100 transition">Editar</a>
                                            <a href="?table=<?= urlencode($current_table) ?>&action=eliminar&id=<?= urlencode($row[$pk]) ?>" onclick="return confirm('¿Está seguro de eliminar este registro? Esta acción no se puede deshacer.')" class="text-red-600 hover:text-red-900 px-2 py-1 bg-red-50 rounded hover:bg-red-100 transition">Eliminar</a>
                                        </td>
                                    </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($action === 'crear' || $action === 'editar'): ?>
                <?php 
                $row = [];
                if ($action === 'editar' && $id) {
                    $row = getRow($pdo, $current_table, $id, $pk);
                }
                ?>
                <form method="POST" class="max-w-3xl bg-white border border-gray-100 p-8 rounded-xl shadow-sm">
                    <div class="grid grid-cols-1 gap-y-6 gap-x-6 sm:grid-cols-2">
                        <?php foreach ($columns as $col): 
                            $val = $row[$col['name']] ?? '';
                            $is_pk_edit = ($action === 'editar' && $col['is_primary']);
                            $readonly = $is_pk_edit ? 'readonly tabindex="-1"' : '';
                            $span_class = ($col['type_html'] === 'text' && stripos($col['name'], 'desc') !== false) ? 'sm:col-span-2' : 'sm:col-span-1';
                            $input_classes = "mt-1 block w-full rounded-md shadow-sm sm:text-sm p-2.5 border transition " . 
                                             ($is_pk_edit ? "bg-gray-100 border-gray-200 text-gray-500 cursor-not-allowed" : "bg-white border-gray-300 focus:border-red-500 focus:ring-1 focus:ring-red-500 focus:outline-none");
                        ?>
                            <div class="<?= $span_class ?>">
                                <label for="field_<?= $col['name'] ?>" class="block text-sm font-semibold text-gray-700 mb-1">
                                    <?= htmlspecialchars($col['name']) ?>
                                    <?= $col['required'] && !$col['is_primary'] ? '<span class="text-red-500">*</span>' : '' ?>
                                </label>
                                <input type="<?= $col['type_html'] ?>" 
                                       name="<?= htmlspecialchars($col['name']) ?>" 
                                       id="field_<?= $col['name'] ?>"
                                       value="<?= htmlspecialchars((string)$val) ?>"
                                       <?= $readonly ?>
                                       class="<?= $input_classes ?>"
                                       <?= $col['is_primary'] && $action === 'crear' && strpos(strtolower($col['type_html']), 'number') !== false ? 'placeholder="Auto (vacío si es serial/autoincrement)"' : '' ?>
                                       <?= $col['required'] && !$col['is_primary'] ? 'required' : '' ?>>
                                <?php if($is_pk_edit): ?>
                                    <p class="text-[11px] text-gray-400 mt-1">La clave primaria no se puede modificar.</p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="mt-8 pt-5 border-t border-gray-100 flex justify-end gap-3">
                        <a href="?table=<?= urlencode($current_table) ?>" class="bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 font-medium py-2 px-4 rounded-md shadow-sm transition">
                            Cancelar
                        </a>
                        <button type="submit" name="submit" class="bg-red-600 hover:bg-red-700 text-white font-medium py-2 px-6 rounded-md shadow-sm transition flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            <?= $action === 'crear' ? 'Guardar Nuevo Registro' : 'Actualizar Registro' ?>
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</div>

<footer class="bg-gray-900 text-gray-400 py-6 mt-auto border-t border-gray-800">
    <div class="container mx-auto px-6 flex flex-col md:flex-row justify-between items-center text-sm gap-4">
        <p>&copy; <?= date('Y') ?> <span class="text-gray-300">Banco de Sangre</span> - Arquitectura de Alta Disponibilidad.</p>
        
        <div class="flex items-center gap-3 bg-gray-800 border border-gray-700 px-4 py-2 rounded-lg shadow-inner">
            <div class="relative flex h-3 w-3">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
              <span class="relative inline-flex rounded-full h-3 w-3 bg-green-500"></span>
            </div>
            <span>Nodo atendiendo petición:</span>
            <strong class="text-white font-mono bg-gray-900 px-2 py-0.5 rounded border border-gray-700 tracking-wider">
                <?= htmlspecialchars(gethostname()) ?>
            </strong>
        </div>
    </div>
</footer>

</body>
</html>
