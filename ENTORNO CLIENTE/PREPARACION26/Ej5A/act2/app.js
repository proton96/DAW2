
const formulario = document.querySelector("#pedido");

// Obtenemos la referencia de los tres campos

const campoUnidades = formulario.elements.unidades;
const campoUrgente = formulario.elements.urgente;
const campoPago = formulario.elements.metodoPago;

// 2. Extraer las unidades como numero nativo y sumarle 2

const totalUnidades = campoUnidades.valueAsNumber + 2;

//3. Guardar en una variable booleana si el checkbox esta marcado

const esUrgente = campoUrgente.checked;

//4. Obtener el metodo de pago seleccionado 

const metodoPago = campoPago.value;

//5. Mostrar por consola el mensaje formateado

console.log(`Total unidades: ${totalUnidades}| Urgente: ${esUrgente} | Pago: ${metodoPago}`);
