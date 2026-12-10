<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Campo from '../../Components/Jokai/Campo.vue';
import { cantidad, claseEstado, enlaceWhatsapp, pesos } from '../../utils/formato';

defineOptions({ layout: AdminLayout });

const props = defineProps({
    cotizacion: { type: Object, required: true },
    cliente: { type: Object, required: true },
    detalles: { type: Array, required: true },
    estados: { type: Array, required: true },
});

// Precio de cada renglón (id del renglón → precio) para poder ajustarlo.
const precios = {};
props.detalles.forEach((d) => (precios[d.id] = d.precio));

const form = useForm({
    id_estado_cotizacion: props.cotizacion.id_estado,
    fecha_vencimiento: props.cotizacion.vencimiento ?? '',
    valor_descuento: props.cotizacion.descuento ?? 0,
    observaciones_administrador: props.cotizacion.observaciones_administrador ?? '',
    precios,
});

// Totales en vivo mientras se editan los precios.
const subtotal = computed(() =>
    props.detalles.reduce((suma, d) => suma + Number(form.precios[d.id] || 0) * Number(d.cantidad), 0)
);
const descuento = computed(() => Math.min(Number(form.valor_descuento || 0), subtotal.value));
const total = computed(() => subtotal.value - descuento.value);

const guardar = () => form.put(`/panel/cotizaciones/${props.cotizacion.id}`, { preserveScroll: true });

// WhatsApp del cliente: celular colombiano de 10 dígitos → 57 + número.
const whatsappCliente = computed(() => {
    const digitos = String(props.cliente.telefono ?? '').replace(/\D/g, '');
    if (digitos.length !== 10) return null;

    return enlaceWhatsapp(
        `57${digitos}`,
        `Hola ${props.cliente.nombre}, te escribimos de Ferretería Jokai sobre tu cotización ${props.cotizacion.numero}.`
    );
});
</script>

<template>
    <Head :title="`Cotización ${cotizacion.numero}`" />

    <p class="jk-migas"><Link href="/panel/cotizaciones">Cotizaciones</Link> › {{ cotizacion.numero }}</p>

    <div class="arriba">
        <section class="jk-tarjeta">
            <h2>Cliente</h2>
            <p class="dato"><strong>{{ cliente.razon_social || cliente.nombre }}</strong></p>
            <p v-if="cliente.razon_social" class="dato">Contacto: {{ cliente.nombre }}</p>
            <p v-if="cliente.documento" class="dato">Documento: {{ cliente.documento }}</p>
            <p class="dato">{{ cliente.email }} · {{ cliente.telefono }}</p>
            <p v-if="cliente.direccion" class="dato">{{ cliente.direccion }}</p>
            <a v-if="whatsappCliente" :href="whatsappCliente" target="_blank" rel="noopener noreferrer" class="jk-btn jk-btn-sm jk-btn-oscuro">Escribir por WhatsApp</a>
        </section>

        <section class="jk-tarjeta">
            <h2>Solicitud</h2>
            <p class="dato">Sucursal: <strong>{{ cotizacion.sucursal }}</strong></p>
            <p class="dato">Solicitada: {{ cotizacion.fecha }}</p>
            <p v-if="cotizacion.respuesta_fecha" class="dato">Respondida: {{ cotizacion.respuesta_fecha }}</p>
            <p v-if="cotizacion.responsable" class="dato">Atiende: {{ cotizacion.responsable }}</p>
            <p class="dato">Estado actual: <span class="jk-insignia" :class="claseEstado(cotizacion.estado)">{{ cotizacion.estado }}</span></p>
            <p v-if="cotizacion.observaciones_cliente" class="dato"><strong>Observaciones del cliente:</strong> {{ cotizacion.observaciones_cliente }}</p>
        </section>
    </div>

    <form novalidate @submit.prevent="guardar">
        <div class="jk-tabla-caja">
            <table class="jk-tabla">
                <thead><tr><th>Producto</th><th class="der">Cantidad</th><th class="der">Precio de lista hoy</th><th class="der">Precio cotizado</th><th class="der">Subtotal</th></tr></thead>
                <tbody>
                    <tr v-for="d in detalles" :key="d.id">
                        <td><strong>{{ d.nombre }}</strong><span class="sub">{{ d.codigo }}</span></td>
                        <td class="der">{{ cantidad(d.cantidad) }} {{ d.unidad }}</td>
                        <td class="der">{{ pesos(d.precio_actual) }}</td>
                        <td class="der">
                            <input
                                v-if="cotizacion.editable"
                                v-model="form.precios[d.id]"
                                class="jk-cantidad"
                                type="number"
                                min="0"
                                step="1"
                                :aria-label="`Precio de ${d.nombre}`"
                            />
                            <template v-else>{{ pesos(d.precio) }}</template>
                        </td>
                        <td class="der">{{ pesos(Number(form.precios[d.id] || 0) * Number(d.cantidad)) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="abajo">
            <section class="jk-tarjeta">
                <h2>Respuesta al cliente</h2>
                <Campo v-model="form.id_estado_cotizacion" label="Estado" type="select" :error="form.errors.id_estado_cotizacion" requerido>
                    <option v-for="e in estados" :key="e.id_estado_cotizacion" :value="e.id_estado_cotizacion">{{ e.nombre_estado_cotizacion }}</option>
                </Campo>
                <div class="jk-fila">
                    <Campo v-model="form.fecha_vencimiento" label="Precios válidos hasta" type="date" :error="form.errors.fecha_vencimiento" />
                    <Campo
                        v-model="form.valor_descuento"
                        label="Descuento ($)"
                        type="number"
                        :deshabilitado="!cotizacion.editable"
                        :error="form.errors.valor_descuento"
                    />
                </div>
                <Campo
                    v-model="form.observaciones_administrador"
                    label="Mensaje para el cliente"
                    type="textarea"
                    :error="form.errors.observaciones_administrador"
                    placeholder="Disponibilidad, tiempo de entrega, forma de pago…"
                />
                <p v-if="!cotizacion.editable" class="aviso">Esta cotización ya está cerrada: los precios no se pueden cambiar.</p>
                <p v-if="form.errors.precios" class="error">{{ form.errors.precios }}</p>
                <button class="jk-btn jk-btn-primario" type="submit" :disabled="form.processing">Guardar cambios</button>
            </section>

            <section class="jk-tarjeta">
                <h2>Totales</h2>
                <ul class="jk-totales">
                    <li><span>Subtotal</span><span>{{ pesos(subtotal) }}</span></li>
                    <li v-if="descuento > 0"><span>Descuento</span><span>− {{ pesos(descuento) }}</span></li>
                    <li class="grande"><span>Total</span><span>{{ pesos(total) }}</span></li>
                </ul>
            </section>
        </div>
    </form>
</template>

<style scoped>
.arriba { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 18px; margin-bottom: 18px; }
.dato { margin: 0 0 8px; }
.abajo { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(260px, 1fr); gap: 18px; margin-top: 18px; align-items: start; }
.aviso { color: var(--jk-gris); font-size: 14px; }
.error { color: var(--jk-error); font-weight: 600; }
@media (max-width: 800px) { .abajo { grid-template-columns: 1fr; } }
</style>