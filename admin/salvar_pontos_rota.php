<?php

include "../config/conexao.php";

$data = json_decode(file_get_contents("php://input"), true);

$rota = $data['rota'];
$pontos = $data['pontos'];

// 1. LIMPEZA: Apaga os pontos antigos dessa rota do banco de dados
// Garanto que $rota seja tratado como número (int) por segurança
$rota_id = (int) $rota;
$conn->query("DELETE FROM rota_pontos WHERE rota_id = '$rota_id'");

// 2. INSERÇÃO: Adiciona os pontos atualizados na ordem certa
$ordem = 1;

foreach ($pontos as $p) {

    $lat = $p[0];
    $lng = $p[1];

    $sql = "INSERT INTO rota_pontos (rota_id, latitude, longitude, ordem) 
            VALUES ('$rota_id', '$lat', '$lng', '$ordem')";

    $conn->query($sql);

    $ordem++;
}

echo "ok";
