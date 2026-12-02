// Obtener los elementos del formulario
const cantidad = document.getElementById("cantidad");
const importeTotal = document.getElementById("importe-total");

// Obtener el precio por ración
const precio = Number(cantidad.dataset.precio);

// Actualizar el importe cuando cambia la cantidad
cantidad.addEventListener("input", function () {

    const raciones = Number(cantidad.value);

    // Comprobar que la cantidad es válida
    if (!cantidad.checkValidity()) {
        importeTotal.textContent = "—";
        return;
    }

    // Calcular el importe total
    const total = precio * raciones;

    // Mostrar el importe en euros
    importeTotal.textContent = total.toLocaleString("es-ES", {
        style: "currency",
        currency: "EUR"
    });
});