<?php

header('Content-Type: application/json; charset=utf-8');

// ---------------------------------------------------------
// Configuración
// ---------------------------------------------------------

define('ID_PROYECTO', 'mi-mobil-3f6a4'); // Tomado de credenciales/mi-clave.json
define('IDIOMAS', ['es-ES']);            // Ajusta o agrega idiomas: 'en-US', 'es-419', etc.
define('MODELO', 'long');                // 'long' funciona bien para audios cortos y largos
define('TAMANO_MAXIMO_MB', 10);          // recognize() síncrono soporta audio de hasta ~10MB / 60s

// En Render, la variable GOOGLE_APPLICATION_CREDENTIALS ya viene definida
// apuntando al Secret File (/etc/secrets/mi-clave.json). En XAMPP local,
// como esa variable no existe, se usa la ruta normal dentro del proyecto.
$rutaCredenciales = getenv('GOOGLE_APPLICATION_CREDENTIALS');
if (!$rutaCredenciales) {
    $rutaCredenciales = __DIR__ . '/credenciales/mi-clave.json';
}
putenv('GOOGLE_APPLICATION_CREDENTIALS=' . $rutaCredenciales);

require __DIR__ . '/vendor/autoload.php';

use Google\Cloud\Speech\V2\Client\SpeechClient;
use Google\Cloud\Speech\V2\AutoDetectDecodingConfig;
use Google\Cloud\Speech\V2\RecognitionConfig;
use Google\Cloud\Speech\V2\RecognizeRequest;
use Google\ApiCore\ApiException;

function responder(bool $exito, array $datos = []): void {
    echo json_encode(array_merge(['success' => $exito], $datos));
    exit;
}

// ---------------------------------------------------------
// Validaciones de la subida
// ---------------------------------------------------------

if (!isset($_FILES['audio']) || $_FILES['audio']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    responder(false, ['error' => 'No llegó ningún archivo de audio válido.']);
}

$archivoTemporal = $_FILES['audio']['tmp_name'];
$tamanoBytes = $_FILES['audio']['size'];

if ($tamanoBytes === 0) {
    http_response_code(400);
    responder(false, ['error' => 'El archivo de audio está vacío.']);
}

if ($tamanoBytes > TAMANO_MAXIMO_MB * 1024 * 1024) {
    http_response_code(400);
    responder(false, ['error' => 'El audio supera el tamaño máximo permitido (' . TAMANO_MAXIMO_MB . 'MB). Usa audios más cortos.']);
}

$contenido = file_get_contents($archivoTemporal);

if ($contenido === false) {
    http_response_code(500);
    responder(false, ['error' => 'No se pudo leer el archivo de audio en el servidor.']);
}

// ---------------------------------------------------------
// Llamada a Google Cloud Speech-to-Text V2
// ---------------------------------------------------------

try {
    $speech = new SpeechClient();

    $config = new RecognitionConfig([
        'auto_decoding_config' => new AutoDetectDecodingConfig(),
        'language_codes'       => IDIOMAS,
        'model'                => MODELO,
    ]);

    $request = new RecognizeRequest([
        'recognizer' => sprintf('projects/%s/locations/global/recognizers/_', ID_PROYECTO),
        'config'     => $config,
        'content'    => $contenido,
    ]);

    $respuesta = $speech->recognize($request);

    $transcripcion = '';
    foreach ($respuesta->getResults() as $resultado) {
        $alternativas = $resultado->getAlternatives();
        if (count($alternativas) > 0) {
            $transcripcion .= $alternativas[0]->getTranscript() . ' ';
        }
    }

    $speech->close();

    responder(true, ['transcript' => trim($transcripcion)]);

} catch (ApiException $e) {
    // Errores propios de la API de Google (credenciales, cuota, proyecto, etc.)
    http_response_code(502);
    responder(false, ['error' => 'Error de Google Cloud: ' . $e->getMessage()]);

} catch (\Throwable $e) {
    http_response_code(500);
    responder(false, ['error' => 'Error interno: ' . $e->getMessage()]);
}
