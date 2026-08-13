<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Speech To Text</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 560px;
            margin: 40px auto;
            padding: 0 20px;
            color: #222;
        }
        h2 { margin-bottom: 4px; }
        p.subtitle { color: #666; margin-top: 0; }

        .panel {
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }

        button {
            font-size: 16px;
            padding: 10px 18px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            margin-right: 8px;
        }
        #btnGrabar { background: #d9363e; color: #fff; }
        #btnDetener { background: #555; color: #fff; }
        #btnTranscribir { background: #1a73e8; color: #fff; }
        button:disabled { opacity: 0.5; cursor: not-allowed; }

        #estado {
            margin-top: 12px;
            font-weight: bold;
        }
        #cronometro {
            font-family: monospace;
            font-size: 20px;
        }

        #resultado {
            white-space: pre-wrap;
            background: #f7f7f7;
            border-radius: 6px;
            padding: 12px;
            margin-top: 12px;
            min-height: 24px;
        }

        audio { width: 100%; margin-top: 10px; }

        .error { color: #d9363e; }
        .grabando #btnGrabar { display: none; }
        .no-grabando #btnDetener { display: none; }
    </style>
</head>
<body>

<h2>Transcribir Audio con Google Cloud</h2>
<p class="subtitle">Graba tu voz desde el navegador y transcríbela automáticamente.</p>

<div class="panel no-grabando" id="panelGrabacion">
    <button id="btnGrabar" type="button">🎙️ Grabar</button>
    <button id="btnDetener" type="button">⏹️ Detener</button>
    <span id="cronometro">00:00</span>

    <div id="estado"></div>

    <audio id="reproductor" controls style="display:none;"></audio>

    <br><br>
    <button id="btnTranscribir" type="button" disabled>Transcribir Audio</button>
</div>

<div class="panel">
    <h3>Resultado</h3>
    <div id="resultado">Aquí aparecerá el texto transcrito…</div>
</div>

<script src="script.js"></script>
</body>
</html>
