// ---------------------------------------------------------
// Grabación de audio en el navegador + envío a transcribir.php
// ---------------------------------------------------------

const btnGrabar = document.getElementById("btnGrabar");
const btnDetener = document.getElementById("btnDetener");
const btnTranscribir = document.getElementById("btnTranscribir");
const panelGrabacion = document.getElementById("panelGrabacion");
const estadoEl = document.getElementById("estado");
const cronometroEl = document.getElementById("cronometro");
const reproductor = document.getElementById("reproductor");
const resultadoEl = document.getElementById("resultado");

let mediaRecorder = null;
let chunks = [];
let audioBlob = null;
let cronoInterval = null;
let segundos = 0;

function formatoTiempo(totalSegundos) {
    const m = String(Math.floor(totalSegundos / 60)).padStart(2, "0");
    const s = String(totalSegundos % 60).padStart(2, "0");
    return `${m}:${s}`;
}

function iniciarCronometro() {
    segundos = 0;
    cronometroEl.textContent = "00:00";
    cronoInterval = setInterval(() => {
        segundos++;
        cronometroEl.textContent = formatoTiempo(segundos);
    }, 1000);
}

function detenerCronometro() {
    clearInterval(cronoInterval);
}

function mostrarEstado(mensaje, esError = false) {
    estadoEl.textContent = mensaje;
    estadoEl.classList.toggle("error", esError);
}

async function iniciarGrabacion() {
    resultadoEl.textContent = "Aquí aparecerá el texto transcrito…";
    btnTranscribir.disabled = true;
    audioBlob = null;
    reproductor.style.display = "none";

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        mostrarEstado("Tu navegador no soporta grabación de audio.", true);
        return;
    }

    try {
        const stream = await navigator.mediaDevices.getUserMedia({ audio: true });

        // Elegimos un formato soportado por el navegador.
        const mimeCandidatos = [
            "audio/webm;codecs=opus",
            "audio/webm",
            "audio/ogg;codecs=opus",
            "audio/mp4"
        ];
        const mimeType = mimeCandidatos.find(
            (tipo) => window.MediaRecorder && MediaRecorder.isTypeSupported(tipo)
        );

        mediaRecorder = mimeType ? new MediaRecorder(stream, { mimeType }) : new MediaRecorder(stream);
        chunks = [];

        mediaRecorder.addEventListener("dataavailable", (evento) => {
            if (evento.data && evento.data.size > 0) {
                chunks.push(evento.data);
            }
        });

        mediaRecorder.addEventListener("stop", () => {
            // Detenemos todas las pistas del micrófono (apaga el indicador del navegador)
            stream.getTracks().forEach((track) => track.stop());

            audioBlob = new Blob(chunks, { type: mediaRecorder.mimeType || "audio/webm" });
            reproductor.src = URL.createObjectURL(audioBlob);
            reproductor.style.display = "block";
            btnTranscribir.disabled = false;
            mostrarEstado("Grabación lista. Puedes escucharla o transcribirla.");
        });

        mediaRecorder.start();
        panelGrabacion.classList.remove("no-grabando");
        panelGrabacion.classList.add("grabando");
        mostrarEstado("Grabando…");
        iniciarCronometro();
    } catch (error) {
        console.error(error);
        if (error.name === "NotAllowedError" || error.name === "PermissionDeniedError") {
            mostrarEstado("Permiso de micrófono denegado. Habilítalo en tu navegador para continuar.", true);
        } else if (error.name === "NotFoundError") {
            mostrarEstado("No se encontró ningún micrófono conectado.", true);
        } else {
            mostrarEstado(`Error al acceder al micrófono: ${error.message}`, true);
        }
    }
}

function detenerGrabacion() {
    if (mediaRecorder && mediaRecorder.state !== "inactive") {
        mediaRecorder.stop();
    }
    detenerCronometro();
    panelGrabacion.classList.remove("grabando");
    panelGrabacion.classList.add("no-grabando");
}

async function transcribirAudio() {
    if (!audioBlob) {
        mostrarEstado("No hay ninguna grabación para transcribir.", true);
        return;
    }

    btnTranscribir.disabled = true;
    btnGrabar.disabled = true;
    resultadoEl.textContent = "Transcribiendo…";
    mostrarEstado("Enviando audio a Google Cloud…");

    const formData = new FormData();
    // La extensión no importa para el backend, pero ayuda a identificar el archivo.
    formData.append("audio", audioBlob, "grabacion.webm");

    try {
        const respuesta = await fetch("transcribir.php", {
            method: "POST",
            body: formData
        });

        // El backend siempre responde JSON, incluso en caso de error.
        const datos = await respuesta.json();

        if (!respuesta.ok || !datos.success) {
            const mensaje = (datos && datos.error) ? datos.error : `Error HTTP ${respuesta.status}`;
            throw new Error(mensaje);
        }

        resultadoEl.textContent = datos.transcript && datos.transcript.trim().length > 0
            ? datos.transcript
            : "(No se detectó voz en el audio)";
        mostrarEstado("Transcripción completada.");
    } catch (error) {
        console.error(error);
        resultadoEl.textContent = "";
        mostrarEstado(`Error al transcribir: ${error.message}`, true);
    } finally {
        btnTranscribir.disabled = false;
        btnGrabar.disabled = false;
    }
}

btnGrabar.addEventListener("click", iniciarGrabacion);
btnDetener.addEventListener("click", detenerGrabacion);
btnTranscribir.addEventListener("click", transcribirAudio);
