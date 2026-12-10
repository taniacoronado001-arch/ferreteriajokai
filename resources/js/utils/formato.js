// Funciones de formato compartidas por todas las páginas.

const moneda = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 });
const numero = new Intl.NumberFormat('es-CO', { maximumFractionDigits: 2 });

/** 33000 → «$ 33.000» */
export const pesos = (valor) => moneda.format(Number(valor ?? 0));

/** 12.5 → «12,5»; 8 → «8» */
export const cantidad = (valor) => numero.format(Number(valor ?? 0));

/** Color de la insignia según el estado de la cotización. */
export const claseEstado = (estado) =>
    ({
        Pendiente: 'amarillo',
        'En revisión': 'azul',
        Cotizada: 'azul',
        Aceptada: 'ok',
        Rechazada: 'rojo',
        Vencida: 'gris',
        // Pedidos y pagos (Parte 4)
        Confirmado: 'ok',
        'En preparación': 'azul',
        Despachado: 'azul',
        'En camino': 'azul',
        Entregado: 'ok',
        Cancelado: 'rojo',
        aprobado: 'ok',
        pendiente: 'amarillo',
        rechazado: 'rojo',
    })[estado] ?? 'gris';

/** Color de la insignia de disponibilidad. */
export const claseDisponibilidad = (texto) =>
    ({ Disponible: 'ok', 'Pocas unidades': 'amarillo', Agotado: 'rojo' })[texto] ?? 'gris';

/** Enlace de WhatsApp. El número debe venir con indicativo (573001234567). */
export const enlaceWhatsapp = (numero, texto) =>
    `https://wa.me/${numero}?text=${encodeURIComponent(texto)}`;
