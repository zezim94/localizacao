<?php
// Conecta ao banco de dados para buscar os Ecopontos
include "config/conexao.php"; 

$ecopontos = [];
$sql = "SELECT latitude, longitude, descricao FROM pontos_cidade WHERE tipo = 'reciclagem'";
$res = $conn->query($sql);

if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $ecopontos[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Ecopontos | Coleta Inteligente</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <style>
        :root {
            --primary: #2ecc71;
            --dark: #2c3e50;
            --light: #ecf0f1;
        }

        body { font-family: 'Segoe UI', sans-serif; margin: 0; background: var(--light); color: var(--dark); }
        .container { max-width: 900px; margin: 20px auto; padding: 0 15px; }
        header { text-align: center; margin-bottom: 20px; }
        header h2 { color: var(--primary); margin-bottom: 5px; }
        
        .instrucao { background: #d1e7dd; color: #0f5132; padding: 12px; border-radius: 8px; margin-bottom: 15px; font-weight: 500; text-align: center; border: 1px solid #badbcc; }

        #map { height: 500px; width: 100%; border-radius: 15px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); z-index: 1; border: 3px solid white; }

        .info-panel { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 20px; }
        .info-card { background: white; padding: 20px; border-radius: 12px; text-align: center; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); border-bottom: 4px solid var(--primary); }
        .info-card i { font-size: 1.5rem; color: var(--primary); margin-bottom: 10px; }
        .info-card span { display: block; font-size: 1.3rem; font-weight: bold; color: var(--dark); }
        .info-card label { font-size: 0.8rem; color: #7f8c8d; text-transform: uppercase; }

        .btn-voltar { display: block; text-align: center; background: var(--dark); color: white; padding: 15px; text-decoration: none; border-radius: 8px; font-weight: bold; margin-top: 20px; transition: 0.3s; }
        .btn-voltar:hover { background: #1a252f; }

        .custom-icon { background: none; border: none; text-align: center; }
    </style>
</head>

<body>

    <div class="container">
        <header>
            <h2><i class="fas fa-recycle"></i> Ecopontos Oficiais</h2>
            <p>Encontre o local de descarte correto mais próximo de você</p>
        </header>

        <div class="instrucao">
            <i class="fas fa-hand-pointer"></i> <b>Toque em um Ecoponto no mapa</b> para traçar a rota até ele!
        </div>

        <div id="map"></div>

        <div class="info-panel">
            <div class="info-card">
                <i class="fas fa-route"></i>
                <label>Distância até o Ecoponto</label>
                <span id="txt-distancia">-- km</span>
            </div>
            <div class="info-card">
                <i class="fas fa-stopwatch"></i>
                <label>Tempo de Viagem</label>
                <span id="txt-tempo">-- min</span>
            </div>
        </div>

        <a href="index.php" class="btn-voltar"><i class="fas fa-arrow-left"></i> Voltar para o Rastreio do Caminhão</a>
    </div>

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script>
        var map = L.map("map").setView([-23.96, -46.33], 13);
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", { attribution: "© OpenStreetMap" }).addTo(map);

        var iconReciclagem = L.divIcon({
            className: 'custom-icon',
            html: '<i class="fas fa-map-marker-alt" style="color: #2ecc71; font-size: 35px; text-shadow: 2px 2px 4px rgba(0,0,0,0.4);"></i>',
            iconSize: [35, 35], iconAnchor: [17, 35]
        });

        var usuarioLat = null;
        var usuarioLng = null;
        var usuarioMarker = null;
        var rotaLinha = null;

        // 1. Tenta pegar a localização do usuário assim que abre a página
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(pos) {
                usuarioLat = pos.coords.latitude;
                usuarioLng = pos.coords.longitude;

                // Marca o usuário no mapa (Pino Azul Padrão)
                usuarioMarker = L.marker([usuarioLat, usuarioLng]).addTo(map)
                    .bindPopup("📍 Você está aqui!").openPopup();
                
                map.setView([usuarioLat, usuarioLng], 14);
            }, function() {
                alert("Ative o GPS do celular para podermos traçar a rota até o Ecoponto.");
            });
        }

        // 2. Carrega os Ecopontos do Banco de Dados
        var ecopontos = <?= json_encode($ecopontos) ?>;

        ecopontos.forEach(function(ponto) {
            var lat = parseFloat(ponto.latitude);
            var lng = parseFloat(ponto.longitude);
            var descricao = ponto.descricao ? ponto.descricao : 'Ecoponto Oficial';

            var marker = L.marker([lat, lng], { icon: iconReciclagem }).addTo(map);
            
            // Pop-up com botão integrado para caso o clique direto falhe
            marker.bindPopup(`<b style='color:#2ecc71'>♻️ ${descricao}</b><br><small>Toque no ícone para traçar a rota.</small>`);

            // 3. Evento MÁGICO: Ao clicar no Ecoponto, traça a rota!
            marker.on('click', function() {
                if (!usuarioLat || !usuarioLng) {
                    alert("Aguarde o sistema encontrar sua localização via GPS para traçar a rota.");
                    return;
                }

                // Chama a API de Rotas (OSRM)
                var url = `https://router.project-osrm.org/route/v1/driving/${usuarioLng},${usuarioLat};${lng},${lat}?overview=full&geometries=geojson`;
                
                fetch(url).then(res => res.json()).then(data => {
                    if (!data || !data.routes || data.routes.length === 0) {
                        alert("Não foi possível traçar uma rota até este local.");
                        return;
                    }

                    var rota = data.routes[0];
                    var coords = rota.geometry.coordinates;
                    
                    // Atualiza os painéis de Distância e Tempo
                    document.getElementById("txt-distancia").innerText = (rota.distance / 1000).toFixed(2) + " km";
                    document.getElementById("txt-tempo").innerText = Math.ceil(rota.duration / 60) + " min";

                    var pontosTrilha = coords.map(c => [c[1], c[0]]);
                    
                    // Apaga a rota anterior, se houver
                    if (rotaLinha) map.removeLayer(rotaLinha);
                    
                    // Desenha a linha verde na rua
                    rotaLinha = L.polyline(pontosTrilha, {
                        color: "#2ecc71",
                        weight: 6,
                        opacity: 0.8,
                        lineJoin: "round",
                    }).addTo(map);

                    // Ajusta o zoom do mapa para mostrar o Usuário e o Ecoponto na mesma tela
                    map.fitBounds(rotaLinha.getBounds(), { padding: [50, 50] });

                }).catch(erro => {
                    console.error(erro);
                    alert("Erro ao calcular a rota. Verifique sua conexão.");
                });
            });
        });
    </script>
</body>
</html>