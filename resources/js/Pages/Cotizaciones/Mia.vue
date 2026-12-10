<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import { cantidad, claseEstado, enlaceWhatsapp, pesos } from '../../utils/formato';

defineOptions({ layout: PublicLayout });

const props = defineProps({
    cotizacion: { type: Object, required: true },
    sucursal: { type: Object, required: true },
    detalles: { type: Array, required: true },
});

const usuario = computed(() => usePage().props.auth.usuario);

// Mensaje listo para enviar a la sucursal, con el resumen de la cotización.
const mensaje = computed(() => {
    const lineas = props.detalles.map((d) => `• ${cantidad(d.cantidad)} ${d.unidad} de ${d.nombre}`).join('\n');

    return (
        `Hola, soy ${usuario.value.nombre_usuario}. Acabo de solicitar la cotización ${props.cotizacion.numero} ` +
        `en la página de Ferretería Jokai:\n${lineas}\nTotal estimado: ${pesos(props.cotizacion.total)}. ¿Me pueden confirmar disponibilidad y precio?`
    );
});

const urlWhatsapp = computed(() => (props.sucursal.whatsapp ? enlaceWhatsapp(props.sucursal.whatsapp, mensaje.value) : null));
</script>

<template>
    <Head :title="`Cotización ${cotizacion.numero}`" />

    <div class="jk-contenedor pagina">
        <p class="jk-migas"><Link href="/mis-cotizaciones">Mis cotizaciones</Link> › {{ cotizacion.numero }}</p>

        <div class="cabecera">
            <div>
                <h1>Cotización {{ cotizacion.numero }}</h1>
                <p class="sub">Solicitada el {{ cotizacion.fecha }} · Sucursal {{ sucursal.nombre }}</p>
            </div>
            <span class="jk-insignia" :class="claseEstado(cotizacion.estado)">{{ cotizacion.estado }}</span>
        </div>

        <div class="jk-tabla-caja">
            <table class="jk-tabla">
                <thead><tr><th>Producto</th><th class="der">Cantidad</th><th class="der">Precio</th><th class="der">Subtotal</th></tr></thead>
                <tbody>
                    <tr v-for="d in detalles" :key="d.id">
                        <td><strong>{{ d.nombre }}</strong><span class="sub">Código {{ d.codigo }}</span></td>
                        <td class="der">{{ cantidad(d.cantidad) }} {{ d.unidad }}</td>
                        <td class="der">{{ pesos(d.precio) }}</td>
                        <td class="der">{{ pesos(d.subtotal) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="inferior">
            <section class="jk-tarjeta">
                <h2>Seguimiento</h2>
                <p v-if="cotizacion.observaciones_cliente" class="texto"><strong>Tus observaciones:</strong> {{ cotizacion.observaciones_cliente }}</p>
                <p v-if="cotizacion.respuesta" class="texto"><strong>Respuesta de la sucursal:</strong> {{ cotizacion.respuesta }}</p>
                <p v-if="cotizacion.vencimiento" class="texto"><strong>Precios válidos hasta:</strong> {{ cotizacion.vencimiento }}</p>
                <p v-if="!cotizacion.respuesta" class="texto">La sucursal revisará tu solicitud y te responderá con la disponibilidad y el precio final.</p>

                <div v-if="cotizacion.pedido_id || cotizacion.puede_comprar" class="comprar">
                    <Link v-if="cotizacion.pedido_id" :href="`/mis-pedidos/${cotizacion.pedido_id}`" class="jk-btn jk-btn-primario">Ver mi pedido</Link>
                    <Link v-else :href="`/mis-cotizaciones/${cotizacion.id}/pedido`" class="jk-btn jk-btn-primario">Aceptar y pagar</Link>
                </div>

                <a v-if="urlWhatsapp" :href="urlWhatsapp" target="_blank" rel="noopener noreferrer" class="jk-btn jk-btn-oscuro">
                    Enviar por WhatsApp a la sucursal
                </a>
                <p v-else class="texto">Llama a la sucursal: {{ sucursal.telefono }}</p>
            </section>

            <section class="jk-tarjeta">
                <h2>Totales</h2>
                <ul class="jk-totales">
                    <li><span>Subtotal</span><span>{{ pesos(cotizacion.subtotal) }}</span></li>
                    <li v-if="Number(cotizacion.descuento) > 0"><span>Descuento</span><span>− {{ pesos(cotizacion.descuento) }}</span></li>
                    <li class="grande"><span>Total</span><span>{{ pesos(cotizacion.total) }}</span></li>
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
.comprar { margin: 4px 0 14px; }
@media (max-width: 800px) { .inferior { grid-template-columns: 1fr; } }
</style>
