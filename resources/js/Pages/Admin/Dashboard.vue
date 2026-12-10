<script setup>
import AdminLayout from '../../Layouts/AdminLayout.vue';

defineOptions({ layout: AdminLayout });

defineProps({
    resumen: { type: Object, required: true },
    cotizacionesPorEstado: { type: Array, default: () => [] },
    stockBajo: { type: Array, default: () => [] },
    productosRecientes: { type: Array, default: () => [] },
    alcance: { type: String, default: '' },
});

const precio = (v) =>
    new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 }).format(v);

const tarjetas = [
    ['productos', 'Productos activos'],
    ['categorias', 'Categorías'],
    ['sucursales', 'Sucursales'],
    ['clientes', 'Clientes'],
];
</script>

<template>
    <p style="margin: 0 0 16px; color: var(--jk-gris)">Alcance: <strong>{{ alcance }}</strong></p>

    <div class="resumen">
        <div v-for="[clave, nombre] in tarjetas" :key="clave" class="jk-tarjeta cifra">
            <strong>{{ resumen[clave] }}</strong>
            <span>{{ nombre }}</span>
        </div>
    </div>

    <div class="dos">
        <section class="jk-tarjeta">
            <h2>Cotizaciones por estado</h2>
            <p v-if="!cotizacionesPorEstado.length" class="jk-vacio">Sin estados registrados.</p>
            <ul v-else class="lista">
                <li v-for="c in cotizacionesPorEstado" :key="c.estado">
                    <span>{{ c.estado }}</span><strong>{{ c.total }}</strong>
                </li>
            </ul>
        </section>

        <section class="jk-tarjeta">
            <h2>Stock bajo</h2>
            <p v-if="!stockBajo.length" class="jk-vacio">Ningún producto por debajo del mínimo.</p>
            <ul v-else class="lista">
                <li v-for="(s, i) in stockBajo" :key="i">
                    <span>{{ s.producto }}<small class="sub">{{ s.sucursal }}</small></span>
                    <strong>{{ s.stock }} {{ s.unidad }} <small>(mín. {{ s.minimo }})</small></strong>
                </li>
            </ul>
        </section>
    </div>

    <section class="jk-tarjeta" style="margin-top: 16px">
        <h2>Productos recientes</h2>
        <p v-if="!productosRecientes.length" class="jk-vacio">Aún no hay productos.</p>
        <div v-else class="jk-tabla-caja">
            <table class="jk-tabla">
                <thead><tr><th>Código</th><th>Producto</th><th>Categoría</th><th class="der">Precio</th></tr></thead>
                <tbody>
                    <tr v-for="p in productosRecientes" :key="p.codigo">
                        <td>{{ p.codigo }}</td>
                        <td>{{ p.nombre }}</td>
                        <td>{{ p.categoria }}</td>
                        <td class="der">{{ precio(p.precio) }} / {{ p.unidad }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>

<style scoped>
.resumen { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 14px; margin-bottom: 16px; }
.cifra { border-top: 4px solid var(--jk-amarillo); display: flex; flex-direction: column; }
.cifra strong { font-size: 32px; line-height: 1.1; }
.cifra span { color: var(--jk-gris); font-size: 14px; }
.dos { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 16px; }
.lista { list-style: none; margin: 0; padding: 0; }
.lista li { display: flex; justify-content: space-between; gap: 12px; padding: 9px 0; border-top: 1px solid var(--jk-borde); }
.lista li:first-child { border-top: 0; }
.sub { display: block; color: var(--jk-gris); }
</style>