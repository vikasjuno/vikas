<?php
// Database connection functions
function getDB() {
    global $conn;
    return $conn;
}

function query($sql) {
    global $conn;
    return $conn->query($sql);
}

function fetchAll($sql) {
    $result = query($sql);
    $data = [];
    while($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    return $data;
}
?>