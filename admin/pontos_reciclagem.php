<?php
session_start();
include "../config/conexao.php";

// Proteção ADM
// if (!isset($_SESSION['nivel']) || $_SESSION['nivel'] !== 'adm') {
//     header("Location: ../login.php?erro=acesso_negado");
//     exit();
// }

// 1. Cadastrar novo Ecoponto (Reciclagem)
if (isset($_POST['add_ecoponto'])) {
    $lat = $_POST['latitude'];
    $lng = $_POST['longitude'];
    $desc = trim($_POST['descricao']);

    if ($lat && $lng && $desc) {
        $conn->query("INSERT INTO pontos_cidade (tipo, latitude, longitude, descricao, status) VALUES ('reciclagem', '$lat', '$lng', '$desc', 'ativo')");
        $msg_sucesso = "♻️ Ecoponto cadastrado com sucesso!";
    }
}

// 2. Atualizar Status da Denúncia (Pendente -> Resolvido)
if (isset($_POST['resolver_denuncia'])) {
    $id_ponto = (int) $_POST['id_ponto'];
    $conn->query("UPDATE pontos_cidade SET status = 'resolvido' WHERE id = $id_ponto");
    $msg_sucesso = "✅ Denúncia marcada como resolvida!";
}

// 3. Excluir Ponto (Qualquer um)
if (isset($_POST['excluir_ponto'])) {
    $id_ponto = (int) $_POST['id_ponto'];
    $conn->query("DELETE FROM pontos_cidade WHERE id = $id_ponto");
    $msg_sucesso = "🗑️ Ponto removido do sistema.";
}

// Busca todos os pontos para exibir no mapa e nas tabelas
$sql = "SELECT * FROM pontos_cidade ORDER BY data_registro DESC";
$res = $conn->query($sql);
$todos_pontos = [];
$lixos = [];
$ecopontos = [];

while ($row = $res->fetch_assoc()) {
    $todos_pontos[] = $row;
    if ($row['tipo'] == 'lixo_irregular') {
        $lixos[] = $row;
    } else {
        $ecopontos[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Limpeza e Ecopontos</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f0f2f5;
            color: #333;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .header h2 {
            margin: 0;
            color: #2c3e50;
        }

        .alerta-sucesso {
            background: #d1e7dd;
            color: #0f5132;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #badbcc;
            font-weight: 500;
        }

        .top-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .card-title {
            margin-top: 0;
            border-bottom: 2px solid #f0f2f5;
            padding-bottom: 10px;
            color: #444;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        #mapa-geral {
            height: 400px;
            width: 100%;
            border-radius: 8px;
            z-index: 1;
            border: 1px solid #ddd;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            font-size: 14px;
        }

        input[type="text"],
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            outline: none;
        }

        input[type="text"]:focus,
        textarea:focus {
            border-color: #2ecc71;
        }

        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }

        .btn-success {
            background: #2ecc71;
            color: white;
            width: 100%;
            justify-content: center;
        }

        .btn-success:hover {
            background: #27ae60;
        }

        .btn-warning {
            background: #f39c12;
            color: white;
        }

        .btn-warning:hover {
            background: #d68910;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .bottom-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        th {
            background: #f8f9fa;
            color: #555;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }

        .badge-pendente {
            background: #ffeeba;
            color: #856404;
        }

        .badge-resolvido {
            background: #d1e7dd;
            color: #0f5132;
        }

        .custom-icon {
            background: none;
            border: none;
            text-align: center;
        }

        /* Estilos das Miniaturas de Fotos */
        .thumb-container {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .thumb {
            width: 40px;
            height: 40px;
            border-radius: 4px;
            object-fit: cover;
            border: 1px solid #ccc;
            transition: 0.2s;
        }

        .thumb:hover {
            transform: scale(1.2);
            border-color: #3498db;
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="header">
            <h2><i class="fas fa-city"></i> Gestão de Limpeza e Ecopontos</h2>
            <a href="index.php" class="btn btn-secondary">⬅ Voltar ao Painel</a>
        </div>

        <?php if (isset($msg_sucesso)): ?>
            <div class="alerta-sucesso"><?= $msg_sucesso ?></div>
        <?php endif; ?>

        <div class="top-grid">
            <div class="card" style="padding: 10px;">
                <div id="mapa-geral"></div>
            </div>

            <div class="card">
                <h3 class="card-title" style="color: #2ecc71;"><i class="fas fa-recycle"></i> Cadastrar Ecoponto</h3>
                <p style="font-size: 13px; color: #666; margin-bottom: 20px;">
                    Clique no mapa ao lado para definir o local exato do novo ponto de coleta seletiva ou descarte.
                </p>

                <form method="POST">
                    <div class="form-group">
                        <label>Latitude</label>
                        <input type="text" name="latitude" id="lat_input" readonly placeholder="Clique no mapa..."
                            required>
                    </div>
                    <div class="form-group">
                        <label>Longitude</label>
                        <input type="text" name="longitude" id="lng_input" readonly placeholder="Clique no mapa..."
                            required>
                    </div>
                    <div class="form-group">
                        <label>Descrição do Local</label>
                        <textarea name="descricao" rows="3"
                            placeholder="Ex: Ponto de coleta de Pilhas, Baterias e Eletrônicos." required></textarea>
                    </div>
                    <button type="submit" name="add_ecoponto" class="btn btn-success"><i class="fas fa-save"></i> Salvar
                        Ecoponto</button>
                </form>
            </div>
        </div>

        <div class="bottom-grid">
            <div class="card">
                <h3 class="card-title" style="color: #e74c3c;"><i class="fas fa-exclamation-triangle"></i> Denúncias de
                    Lixo</h3>
                <div style="overflow-x: auto; max-height: 400px;">
                    <table>
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Descrição</th>
                                <th>Fotos</th>
                                <th>Status</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lixos as $l): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($l['data_registro'])) ?></td>
                                    <td><?= htmlspecialchars($l['descricao'] ?: 'Sem descrição') ?></td>

                                    <td>
                                        <?php if (!empty($l['fotos'])): ?>
                                            <div class="thumb-container">
                                                <?php
                                                $fotos_array = explode(',', $l['fotos']);
                                                foreach ($fotos_array as $foto): ?>
                                                    <a href="../uploads/<?= htmlspecialchars($foto) ?>" target="_blank"
                                                        title="Clique para ampliar">
                                                        <img src="../uploads/<?= htmlspecialchars($foto) ?>" class="thumb">
                                                    </a>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="color:#999; font-size:12px;">Sem fotos</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <span
                                            class="badge <?= $l['status'] == 'pendente' ? 'badge-pendente' : 'badge-resolvido' ?>">
                                            <?= strtoupper($l['status']) ?>
                                        </span>
                                    </td>
                                    <td style="display: flex; gap: 5px;">
                                        <?php if ($l['status'] == 'pendente'): ?>
                                            <form method="POST" style="margin:0;">
                                                <input type="hidden" name="id_ponto" value="<?= $l['id'] ?>">
                                                <button type="submit" name="resolver_denuncia" class="btn btn-warning"
                                                    title="Marcar como Limpo"
                                                    onclick="return confirm('Confirmar que o local foi limpo?')"><i
                                                        class="fas fa-broom"></i></button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST" style="margin:0;">
                                            <input type="hidden" name="id_ponto" value="<?= $l['id'] ?>">
                                            <button type="submit" name="excluir_ponto" class="btn btn-danger"
                                                title="Excluir"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <h3 class="card-title" style="color: #2ecc71;"><i class="fas fa-recycle"></i> Ecopontos Ativos</h3>
                <div style="overflow-x: auto; max-height: 400px;">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Descrição / Tipo de Coleta</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ecopontos as $e): ?>
                                <tr>
                                    <td>#<?= $e['id'] ?></td>
                                    <td><?= htmlspecialchars($e['descricao']) ?></td>
                                    <td>
                                        <form method="POST" style="margin:0;">
                                            <input type="hidden" name="id_ponto" value="<?= $e['id'] ?>">
                                            <button type="submit" name="excluir_ponto" class="btn btn-danger"
                                                title="Remover Ecoponto"
                                                onclick="return confirm('Deseja excluir este Ecoponto?')"><i
                                                    class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script>
        var map = L.map('mapa-geral').setView([-23.96, -46.33], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap'
        }).addTo(map);

        var iconLixoPendente = L.divIcon({ className: 'custom-icon', html: '<i class="fas fa-trash" style="color: #e74c3c; font-size: 24px; text-shadow: 1px 1px 2px rgba(0,0,0,0.5);"></i>', iconSize: [24, 24], iconAnchor: [12, 24] });
        var iconLixoResolvido = L.divIcon({ className: 'custom-icon', html: '<i class="fas fa-check-circle" style="color: #95a5a6; font-size: 24px; text-shadow: 1px 1px 2px rgba(0,0,0,0.3);"></i>', iconSize: [24, 24], iconAnchor: [12, 24] });
        var iconReciclagem = L.divIcon({ className: 'custom-icon', html: '<i class="fas fa-recycle" style="color: #2ecc71; font-size: 28px; text-shadow: 1px 1px 2px rgba(0,0,0,0.5);"></i>', iconSize: [28, 28], iconAnchor: [14, 28] });

        var pontos = <?= json_encode($todos_pontos) ?>;

        pontos.forEach(function (p) {
            var lat = parseFloat(p.latitude);
            var lng = parseFloat(p.longitude);
            var iconeUsado;
            var tituloPopup;

            // NOVIDADE: GERAR AS FOTOS NO BALÃO DO MAPA
            var fotosHtml = '';
            if (p.fotos && p.fotos.trim() !== '') {
                var arrFotos = p.fotos.split(',');
                fotosHtml = `<div style='margin-top:8px; display:flex; gap:5px; flex-wrap:wrap;'>`;
                arrFotos.forEach(function (f) {
                    fotosHtml += `<a href='../uploads/${f}' target='_blank'><img src='../uploads/${f}' style='width:45px; height:45px; object-fit:cover; border-radius:4px; border:1px solid #ccc;'></a>`;
                });
                fotosHtml += `</div>`;
            }

            if (p.tipo === 'reciclagem') {
                iconeUsado = iconReciclagem;
                tituloPopup = `<b style='color:#2ecc71'>♻️ Ecoponto</b><br>${p.descricao}`;
            } else {
                if (p.status === 'pendente') {
                    iconeUsado = iconLixoPendente;
                    tituloPopup = `<b style='color:#e74c3c'>🚨 Denúncia Pendente</b><br>${p.descricao} ${fotosHtml}`;
                } else {
                    iconeUsado = iconLixoResolvido;
                    tituloPopup = `<b style='color:#7f8c8d'>✅ Limpeza Realizada</b><br>${p.descricao} ${fotosHtml}`;
                }
            }

            L.marker([lat, lng], { icon: iconeUsado }).addTo(map).bindPopup(tituloPopup);
        });

        var novoMarcador = null;
        map.on('click', function (e) {
            var lat = e.latlng.lat.toFixed(8);
            var lng = e.latlng.lng.toFixed(8);

            document.getElementById('lat_input').value = lat;
            document.getElementById('lng_input').value = lng;

            if (novoMarcador) map.removeLayer(novoMarcador);
            novoMarcador = L.marker([lat, lng], {
                icon: iconReciclagem,
                opacity: 0.7
            }).addTo(map)
                .bindPopup("Novo Ecoponto será aqui!").openPopup();
        });
    </script>
</body>

</html>