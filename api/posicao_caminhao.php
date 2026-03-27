<?php
// 1. Avisa ao navegador que a resposta é um JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

try {
    include "../config/conexao.php";

    // Pega o dia da semana atual (0 = Domingo, 1 = Segunda, ..., 6 = Sábado)
    $dia_hoje = date('w');

    // 2. Recebe a localização do usuário
    $user_lat = isset($_GET['lat']) ? floatval($_GET['lat']) : null;
    $user_lng = isset($_GET['lng']) ? floatval($_GET['lng']) : null;

    if ($user_lat && $user_lng) {

        // MÁGICA AQUI: 
        // - LOWER(c.status) garante que acha tanto 'Ativo' quanto 'ativo'
        // - IFNULL garante que se a coluna de dias estiver vazia, ele assume que roda todos os dias
        // - Retiramos o bloqueio de Raio. Ele apenas pega o caminhão ativo mais próximo e traça a rota!
        $sql = "
            SELECT 
                c.id, c.nome, c.lat_base, c.lng_base,
                (SELECT latitude FROM gps_caminhao WHERE caminhao_id = c.id ORDER BY id DESC LIMIT 1) AS gps_lat,
                (SELECT longitude FROM gps_caminhao WHERE caminhao_id = c.id ORDER BY id DESC LIMIT 1) AS gps_lng,
                (6371 * acos(
                    cos(radians($user_lat)) * cos(radians(c.lat_base)) * cos(radians(c.lng_base) - radians($user_lng)) + 
                    sin(radians($user_lat)) * sin(radians(c.lat_base))
                )) AS distancia_km
            FROM caminhoes c
            WHERE LOWER(c.status) = 'ativo' 
            AND FIND_IN_SET('$dia_hoje', IFNULL(NULLIF(c.dias_funcionamento, ''), '0,1,2,3,4,5,6')) > 0
            ORDER BY distancia_km ASC
            LIMIT 1
        ";

        $res = $conn->query($sql);

        if ($res && $res->num_rows > 0) {
            $caminhao = $res->fetch_assoc();

            $lat_final = !empty($caminhao['gps_lat']) ? $caminhao['gps_lat'] : $caminhao['lat_base'];
            $lng_final = !empty($caminhao['gps_lng']) ? $caminhao['gps_lng'] : $caminhao['lng_base'];

            echo json_encode([
                "encontrado" => true,
                "veiculo" => $caminhao['nome'],
                "latitude" => (float) $lat_final,
                "longitude" => (float) $lng_final
            ]);
            exit;
        } else {
            echo json_encode(["encontrado" => false, "mensagem" => "Nenhum caminhão operando hoje."]);
            exit;
        }
    }

    // 4. FALLBACK: Usuário abriu a tela mas não ativou GPS ainda.
    $sql_fallback = "
        SELECT 
            c.nome, c.lat_base, c.lng_base,
            (SELECT latitude FROM gps_caminhao WHERE caminhao_id = c.id ORDER BY id DESC LIMIT 1) AS gps_lat,
            (SELECT longitude FROM gps_caminhao WHERE caminhao_id = c.id ORDER BY id DESC LIMIT 1) AS gps_lng
        FROM caminhoes c
        WHERE LOWER(c.status) = 'ativo'
        AND FIND_IN_SET('$dia_hoje', IFNULL(NULLIF(c.dias_funcionamento, ''), '0,1,2,3,4,5,6')) > 0
        LIMIT 1
    ";

    $res_fall = $conn->query($sql_fallback);

    if ($res_fall && $res_fall->num_rows > 0) {
        $caminhao = $res_fall->fetch_assoc();

        $lat_final = !empty($caminhao['gps_lat']) ? $caminhao['gps_lat'] : $caminhao['lat_base'];
        $lng_final = !empty($caminhao['gps_lng']) ? $caminhao['gps_lng'] : $caminhao['lng_base'];

        echo json_encode([
            "encontrado" => true,
            "veiculo" => $caminhao['nome'],
            "latitude" => (float) $lat_final,
            "longitude" => (float) $lng_final
        ]);
    } else {
        echo json_encode(["encontrado" => false]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["erro" => "Sistema indisponível"]);
}
