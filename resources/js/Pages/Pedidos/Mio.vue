<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import { cantidad, claseEstado, pesos } from '../../utils/formato';

defineOptions({ layout: PublicLayout });

const props = defineProps({
    pedido: { type: Object, required: true },
    sucursal: { type: Object, required: true },
    detalles: { type: Array, required: true },
    pago: { type: Object, default: null },
    puedePagar: { type: Boolean, default: false },
    simulado: { type: Boolean, default: false },
});

const pagar = () => router.post(`/mis-pedidos/${props.pedido.id}/pagar`);
</script>

<template>
    <Head :title="`Pedido ${pedido.numero}`" />

    <div class="jk-contenedor pagina">
        <p class="jk-migas"><Link href="/mis-pedidos">Mis pedidos</Link> › {{ pedido.numero }}</p>

        <div class="cabecera">
            <div>
                <h1>Pedido {{ pedido.numero }}</h1>
                <p class="sub">Creado el {{ pedido.fecha }} · Sucursal {{ sucursal.nombre }}</p>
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
                <h2>Entrega</h2>
                <p v-if="pedido.domicilio" class="texto"><strong>Envío a domicilio:</strong> {{ pedido.direccion }}</p>
                <p v-else class="texto"><strong>Recoges en:</strong> {{ sucursal.nombre }}<span v-if="sucursal.direccion"> · {{ sucursal.direccion }}</span></p>
                <p v-if="sucursal.telefono" class="texto">Teléfono de la sucursal: {{ sucursal.telefono }}</p>
                <p v-if="pedido.observaciones" class="texto"><strong>Observaciones:</strong> {{ pedido.observaciones }}</p>

                <h2>Pago</h2>
                <p v-if="pago" class="texto">
                    <span class="jk-insignia" :class="claseEstado(pago.estado)">{{ pago.estado }}</span>
                    <template v-if="pago.estado === 'aprobado'"> con {{ pago.metodo }} el {{ pago.fecha }}</template>
                    <small class="ref">Referencia {{ pago.referencia }}</small>
                </p>
                <p v-else class="texto">Aún no has pagado este pedido.</p>

                <button v-if="puedePagar" class="jk-btn jk-btn-primario" @click="pagar">
                    {{ pago ? 'Intentar el pago de nuevo' : 'Pagar ahora' }}
                </button>
                <p v-if="puedePagar" class="nota">Pagas en la página segura de Wompi con tarjeta de crédito o débito, PSE o Nequi.<span v-if="simulado"> (Modo demostración activo.)</span></p>
            </section>

            <section class="jk-tarjeta">
                <h2>Totales</h2>
                <ul class="jk-totales">
                    <li v-if="Number(pedido.costo_domicilio) > 0"><span>Domicilio</span><span>{{ pesos(pedido.costo_domicilio) }}</span></li>
                    <li class="grande"><span>Total</span><span>{{ pesos(pedido.total) }}</span></li>
                </ul>
            </section>
        </div>
    </div>
</template>

<style scoped>
.pagina { padding-top: 24px; }
.cabecera { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
h1 { margin: 0; }
.sub { margin: 4px 0 0; color: var(--jk-gris); }
.inferior { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(260px, 1fr); gap: 18px; margin-top: 18px; align-items: start; }
.texto { margin: 0 0 12px; line-height: 1.55; }
.ref { display: block; color: var(--jk-gris); margin-top: 6px; }
.nota { color: var(--jk-gris); font-size: 14px; margin: 10px 0 0; }
@media (max-width: 800px) { .inferior { grid-template-columns: 1fr; } }
</style>
