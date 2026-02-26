<?php
function getTables($pdo) {
    $stmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
    $tables = [];
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        if ($row[0] !== 'sys_sessions') {
            $tables[] = $row[0];
        }
    }
    return $tables;
}

function getTableColumns($pdo, $table) {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $stmt = $pdo->query("DESCRIBE `$table`");
    $columns = [];
    $has_pk = false;
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $type = 'text';
        $db_type = strtolower($row['Type']);
        
        if (strpos($db_type, 'int') !== false || strpos($db_type, 'decimal') !== false || strpos($db_type, 'float') !== false) {
            $type = 'number';
        }
        if (strpos($db_type, 'date') !== false) {
            $type = 'date';
        }
        
        $is_pk = ($row['Key'] === 'PRI');
        if ($is_pk) $has_pk = true;
        
        $columns[] = [
            'name' => $row['Field'],
            'type_html' => $type,
            'is_primary' => $is_pk,
            'required' => ($row['Null'] === 'NO' && $row['Default'] === null && strpos(strtolower($row['Extra'] ?? ''), 'auto_increment') === false)
        ];
    }
    
    if (!$has_pk && count($columns) > 0) {
        $columns[0]['is_primary'] = true;
    }

    return $columns;
}

function getTableData($pdo, $table) {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $stmt = $pdo->query("SELECT * FROM `$table` LIMIT 1000");
    return $stmt->fetchAll();
}

function getPrimaryKey($columns) {
    foreach($columns as $c) {
        if ($c['is_primary']) return $c['name'];
    }
    return $columns[0]['name'] ?? 'id';
}

function insertRow($pdo, $table, $data) {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $fields = [];
    $values = [];
    foreach ($data as $key => $val) {
        if ($val === '') continue; // Ignorar campos vacíos (auto increments o nulls previenen constraint errors)
        $fields[] = "`" . preg_replace('/[^a-zA-Z0-9_]/', '', $key) . "`";
        $values[] = $val;
    }
    
    $placeholders = implode(', ', array_fill(0, count($fields), '?'));
    $sql = "INSERT INTO `$table` (" . implode(', ', $fields) . ") VALUES ($placeholders)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($values);
}

function updateRow($pdo, $table, $id, $pk, $data) {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $pk = preg_replace('/[^a-zA-Z0-9_]/', '', $pk);
    
    $set = [];
    $values = [];
    foreach ($data as $key => $val) {
        if ($key === $pk) continue;
        $set[] = "`" . preg_replace('/[^a-zA-Z0-9_]/', '', $key) . "` = ?";
        $values[] = ($val === '') ? null : $val;  
    }
    
    $sql = "UPDATE `$table` SET " . implode(', ', $set) . " WHERE `$pk` = ?";
    $stmt = $pdo->prepare($sql);
    $values[] = $id;
    return $stmt->execute($values);
}

function deleteRow($pdo, $table, $id, $pk) {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $pk = preg_replace('/[^a-zA-Z0-9_]/', '', $pk);
    
    $sql = "DELETE FROM `$table` WHERE `$pk` = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$id]);
}

function getRow($pdo, $table, $id, $pk) {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $pk = preg_replace('/[^a-zA-Z0-9_]/', '', $pk);
    
    $sql = "SELECT * FROM `$table` WHERE `$pk` = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    return $stmt->fetch();
}
?>
