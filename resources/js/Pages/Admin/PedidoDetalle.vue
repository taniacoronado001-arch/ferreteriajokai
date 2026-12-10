<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import { cantidad, claseEstado, pesos } from '../../utils/formato';

defineOptions({ layout: AdminLayout });

const props = defineProps({
    pedido: { type: Object, required: true },
    cliente: { type: Object, required: true },
    detalles: { type: Array, required: true },
    pagos: { type: Array, default: () => [] },
    siguientes: { type: Array, default: () => [] },
});

const cambiar = (estado) => {
    const aviso = estado === 'Cancelado' ? '¿Cancelar este pedido? Si ya estaba pagado, se devolverán las existencias.' : `¿Pasar el pedido a «${estado}»?`;

    if (window.confirm(aviso)) {
        router.put(`/panel/pedidos/${props.pedido.id}`, { estado }, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="`Pedido ${pedido.numero}`" />

    <p class="jk-migas"><Link href="/panel/pedidos">Pedidos</Link> › {{ pedido.numero }}</p>

    <div class="cabecera">
        <div>
            <h1>Pedido {{ pedido.numero }}</h1>
            <p class="sub">{{ pedido.fecha }} · Sucursal {{ pedido.sucursal }}</p>
        </div>
        <span class="jk-insignia" :class="claseEstado(pedido.estado)">{{ pedido.estado }}</span>
    </div>

    <div class="jk-tabla-caja">
        <table class="jk-tabla">
            <thead><tr><th>Producto</th><th class="der">Cantidad</th><th class="der">Precio</th><th class="der">Subtotal</th></tr></thead>
            <tbody>
                <tr v-for="d in detalles" :key="d.id">
                    <td><strong>{{ d.nombre }}</strong></td>
                    <td class="der">{{ cantidad(d.cantidad) }} {{ d.unidad }}</td>
                    <td class="der">{{ pesos(d.precio) }}</td>
                    <td class="der">{{ pesos(d.subtotal) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="inferior">
        <section class="jk-tarjeta">
            <h2>Cliente y entrega</h2>
            <p class="texto"><strong>{{ cliente.nombre }}</strong><br />{{ cliente.telefono }} · {{ cliente.email }}</p>
            <p v-if="pedido.domicilio" class="texto"><strong>Domicilio:</strong> {{ pedido.direccion }}</p>
            <p v-else class="texto"><strong>Recoge en la sucursal.</strong></p>
            <p v-if="pedido.observaciones" class="texto"><strong>Observaciones:</strong> {{ pedido.observaciones }}</p>

            <h2>Pagos</h2>
            <p v-if="!pagos.length" class="texto">El cliente aún no ha intentado pagar.</p>
            <ul v-else class="pagos">
                <li v-for="p in pagos" :key="p.id">
                    <span class="jk-insignia" :class="claseEstado(p.estado)">{{ p.estado }}</span>
                    {{ pesos(p.valor) }}<template v-if="p.estado === 'aprobado'"> · {{ p.metodo }} · {{ p.fecha }}</template>
                    <small>Ref. {{ p.referencia }}</small>
                </li>
            </ul>
        </section>

        <section class="jk-tarjeta">
            <h2>Totales</h2>
            <ul class="jk-totales">
                <li v-if="Number(pedido.costo_domicilio) > 0"><span>Domicilio</span><span>{{ pesos(pedido.costo_domicilio) }}</span></li>
                <li class="grande"><span>Total</span><span>{{ pesos(pedido.total) }}</span></li>
            </ul>

            <h2>Cambiar estado</h2>
            <p v-if="!siguientes.length" class="texto">Este pedido no admite más cambios.</p>
            <div v-else class="botones">
                <button v-for="s in siguientes" :key="s" class="jk-btn" :class="s === 'Cancelado' ? 'jk-btn-borde' : 'jk-btn-primario'" @click="cambiar(s)">
                    {{ s === 'Cancelado' ? 'Cancelar pedido' : `Pasar a ${s}` }}
                </button>
            </div>
            <p v-if="pedido.estado === 'Pendiente'" class="texto nota">Pendiente: esperando el pago del cliente.</p>
        </section>
    </div>
</template>

<style scoped>
.cabecera { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
h1 { margin: 0; }
.sub { margin: 4px 0 0; color: var(--jk-gris); }
.inferior { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(260px, 1fr); gap: 18px; margin-top: 18px; align-items: start; }
.texto { margin: 0 0 12px; line-height: 1.55; }
.nota { color: var(--jk-gris); font-size: 14px; }
.pagos { list-style: none; padding: 0; margin: 0; }
.pagos li { padding: 8px 0; border-bottom: 1px solid var(--jk-borde); }
.pagos small { display: block; color: var(--jk-gris); }
.botones { display: flex; flex-direction: column; gap: 8px; }
@media (max-width: 800px) { .inferior { grid-template-columns: 1fr; } }
</style>
