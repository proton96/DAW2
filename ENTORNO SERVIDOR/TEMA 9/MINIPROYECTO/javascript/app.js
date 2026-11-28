/*
 * Pequeñas ayudas en JavaScript para mejorar la experiencia sin depender de ellas en el servidor:
 * - Vista previa al elegir una foto en los formularios.
 * - Ventana de confirmación antes de cancelar/borrar una cita futura.
 * - Aviso en la zona de contacto de la portada para recordar que es informativa.
 */

document.addEventListener('DOMContentLoaded', () => {
    // Cuando el usuario elige una imagen en el input file, la leo con FileReader y la enseño debajo
    document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
        input.addEventListener('change', () => {
            const idDestino = input.getAttribute('data-preview');
            const imgDestino = idDestino ? document.getElementById(idDestino) : null;
            if (!imgDestino || !input.files || !input.files[0]) {
                return;
            }
            const lector = new FileReader();
            lector.onload = (ev) => {
                imgDestino.src = ev.target.result;
                imgDestino.classList.remove('oculto');
            };
            lector.readAsDataURL(input.files[0]);
        });
    });

    // Pido confirmación antes de mandar el formulario de cancelación de cita para evitar clics por error
    document.querySelectorAll('form[data-confirmar]').forEach((form) => {
        form.addEventListener('submit', (ev) => {
            const mensaje = form.getAttribute('data-confirmar') || '¿Confirmas esta acción?';
            if (!window.confirm(mensaje)) {
                ev.preventDefault();
            }
        });
    });

    // En la portada, la zona de contacto no tiene envío en PHP, así que muestro un aviso útil al pulsar
    const botonContacto = document.querySelector('[data-contacto-info]');
    const avisoContacto = document.getElementById('contacto-aviso');
    if (botonContacto && avisoContacto) {
        botonContacto.addEventListener('click', () => {
            avisoContacto.textContent = 'Esta zona de contacto es únicamente informativa; acércate a recepción o llama al 954 123 456.';
            avisoContacto.style.color = '#1b6b4a';
            avisoContacto.style.fontWeight = '600';
        });
    }
});
