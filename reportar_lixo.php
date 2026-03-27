<?php
include "config/conexao.php"; // Ajuste o caminho da sua conexão

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lat = $_POST['latitude'];
    $lng = $_POST['longitude'];
    $desc = $conn->real_escape_string($_POST['descricao']);
    $tipo = 'lixo_irregular';
    $status = 'pendente';

    // LÓGICA DE UPLOAD DAS FOTOS
    $fotos_salvas = [];
    $diretorio_destino = "uploads/";

    // Cria a pasta uploads se ela não existir
    if (!is_dir($diretorio_destino)) {
        mkdir($diretorio_destino, 0777, true);
    }

    // Verifica se arquivos foram enviados
    if (isset($_FILES['fotos'])) {
        $total_fotos = count($_FILES['fotos']['name']);
        $limite = min($total_fotos, 5); // Trava de segurança no backend para máximo de 5

        for ($i = 0; $i < $limite; $i++) {
            if ($_FILES['fotos']['error'][$i] === UPLOAD_ERR_OK) {
                $nome_temporario = $_FILES['fotos']['tmp_name'][$i];
                $extensao = pathinfo($_FILES['fotos']['name'][$i], PATHINFO_EXTENSION);

                // Gera um nome único e seguro para a imagem (ex: 64b5f1a_1.jpg)
                $novo_nome = uniqid() . "_" . $i . "." . $extensao;

                // Move o arquivo para a pasta uploads
                if (move_uploaded_file($nome_temporario, $diretorio_destino . $novo_nome)) {
                    $fotos_salvas[] = $novo_nome;
                }
            }
        }
    }

    // Transforma o array de fotos em uma string separada por vírgulas para salvar no banco
    $fotos_string = implode(",", $fotos_salvas);

    if ($lat && $lng) {
        $sql = "INSERT INTO pontos_cidade (tipo, latitude, longitude, descricao, fotos, status) 
                VALUES ('$tipo', '$lat', '$lng', '$desc', '$fotos_string', '$status')";

        if ($conn->query($sql)) {
            $sucesso = "✅ Denúncia enviada com sucesso! As fotos foram anexadas e a prefeitura foi notificada.";
        } else {
            $erro = "Erro ao registrar: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Reportar Lixo Irregular</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', sans-serif;
            background: #ecf0f1;
            color: #2c3e50;
        }

        .container {
            max-width: 800px;
            margin: 30px auto;
            padding: 0 15px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        h2 {
            margin-top: 0;
            color: #d35400;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        #mapa-reporte {
            height: 350px;
            width: 100%;
            border-radius: 8px;
            border: 2px solid #bdc3c7;
            margin-bottom: 20px;
            cursor: crosshair;
        }

        .instrucao {
            background: #fff3cd;
            color: #856404;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-weight: 500;
        }

        .alerta-sucesso {
            background: #d1e7dd;
            color: #0f5132;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-weight: bold;
        }

        .alerta-erro {
            background: #f8d7da;
            color: #842029;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-weight: bold;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #34495e;
        }

        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            resize: vertical;
            margin-bottom: 15px;
            font-family: inherit;
        }

        /* Estilos do Upload de Arquivo */
        .file-input-container {
            margin-bottom: 20px;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border: 1px dashed #ced4da;
        }

        input[type="file"] {
            display: block;
            width: 100%;
            margin-top: 5px;
        }

        .file-hint {
            font-size: 0.85rem;
            color: #7f8c8d;
            margin-top: 5px;
            display: block;
        }

        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            color: white;
            font-size: 16px;
            width: 100%;
            transition: 0.3s;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
        }

        .btn-enviar {
            background: #e67e22;
        }

        .btn-enviar:hover {
            background: #d35400;
        }

        .btn-voltar {
            background: #95a5a6;
            display: block;
            text-align: center;
            text-decoration: none;
            margin-top: 10px;
        }

        .btn-voltar:hover {
            background: #7f8c8d;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="card">
            <h2><i class="fas fa-camera"></i> Reportar Lixo Irregular</h2>

            <?php if (isset($sucesso)): ?>
                <div class="alerta-sucesso"><?= $sucesso ?></div>
            <?php endif; ?>

            <?php if (isset($erro)): ?>
                <div class="alerta-erro"><?= $erro ?></div>
            <?php endif; ?>

            <div class="instrucao"><i class="fas fa-hand-pointer"></i> Navegue no mapa e <b>clique no local exato</b>
                onde está o lixo.</div>

            <div id="mapa-reporte"></div>

            <form method="POST" enctype="multipart/form-data" onsubmit="return validarFormulario()">
                <input type="hidden" name="latitude" id="lat" required>
                <input type="hidden" name="longitude" id="lng" required>

                <label>Descreva a situação (Opcional):</label>
                <textarea name="descricao" rows="3"
                    placeholder="Ex: Entulho de obra na calçada bloqueando a passagem..."></textarea>

                <div class="file-input-container">
                    <label><i class="fas fa-images"></i> Anexar Fotos do Local</label>
                    <input type="file" name="fotos[]" id="input-fotos" multiple
                        accept="image/png, image/jpeg, image/jpg">
                    <span class="file-hint">Você pode selecionar até 5 imagens (Formatos: JPG, PNG).</span>
                </div>

                <button type="submit" class="btn btn-enviar"><i class="fas fa-paper-plane"></i> Enviar Denúncia</button>
                <a href="index.php" class="btn btn-voltar"><i class="fas fa-arrow-left"></i> Voltar ao Rastreio</a>
            </form>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script>
        var map = L.map('mapa-reporte').setView([-23.96, -46.33], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap'
        }).addTo(map);

        var marcador = null;

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function (pos) {
                map.setView([pos.coords.latitude, pos.coords.longitude], 16);
            });
        }

        map.on('click', function (e) {
            var lat = e.latlng.lat;
            var lng = e.latlng.lng;

            if (marcador) map.removeLayer(marcador);

            marcador = L.marker([lat, lng]).addTo(map)
                .bindPopup("O lixo está aqui!").openPopup();

            document.getElementById('lat').value = lat;
            document.getElementById('lng').value = lng;
        });

        // Validação Frontend antes de enviar
        function validarFormulario() {
            var lat = document.getElementById('lat').value;
            if (!lat) {
                alert("Por favor, clique no mapa para marcar a localização do lixo.");
                return false;
            }

            var inputFotos = document.getElementById('input-fotos');
            if (inputFotos.files.length > 5) {
                alert("Você selecionou " + inputFotos.files.length + " fotos. O limite máximo é de 5 fotos por denúncia.");
                return false; // Bloqueia o envio do formulário
            }

            return true;
        }
    </script>
</body>

</html>