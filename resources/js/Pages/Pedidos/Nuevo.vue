<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import Campo from '../../Components/Jokai/Campo.vue';
import { cantidad, pesos } from '../../utils/formato';

defineOptions({ layout: PublicLayout });

const props = defineProps({
    cotizacion: { type: Object, required: true },
    detalles: { type: Array, required: true },
    costoDomicilio: { type: Number, default: 0 },
    direccion: { type: String, default: '' },
});

const form = useForm({ entrega: 'recoger', direccion_entrega: props.direccion, observaciones: '' });

const total = computed(() => Number(props.cotizacion.total) + (form.entrega === 'domicilio' ? props.costoDomicilio : 0));

const enviar = () => form.post(`/mis-cotizaciones/${props.cotizacion.id}/pedido`);
</script>

<template>
    <Head title="Confirmar pedido" />

    <div class="jk-contenedor pagina">
        <p class="jk-migas"><Link href="/mis-cotizaciones">Mis cotizaciones</Link> › <Link :href="`/mis-cotizaciones/${cotizacion.id}`">{{ cotizacion.numero }}</Link> › Comprar</p>
        <h1>Confirmar pedido</h1>
        <p class="sub">Cotización {{ cotizacion.numero }} · Sucursal {{ cotizacion.sucursal }}</p>

        <div class="cuerpo">
            <section class="jk-tarjeta">
                <h2>Productos</h2>
                <ul class="lista">
                    <li v-for="d in detalles" :key="d.id">
                        <span>{{ cantidad(d.cantidad) }} {{ d.unidad }} · {{ d.nombre }}</span>
                        <strong>{{ pesos(d.subtotal) }}</strong>
                    </li>
                </ul>
            </section>

            <form class="jk-tarjeta" @submit.prevent="enviar">
                <h2>¿Cómo recibes tu pedido?</h2>

                <label class="opcion"><input v-model="form.entrega" type="radio" value="recoger" /> <span><strong>Recojo en la sucursal</strong><small>Sin costo</small></span></label>
                <label class="opcion"><input v-model="form.entrega" type="radio" value="domicilio" /> <span><strong>Envío a domicilio</strong><small>{{ costoDomicilio > 0 ? pesos(costoDomicilio) : 'Sin costo adicional' }}</small></span></label>

                <Campo v-if="form.entrega === 'domicilio'" v-model="form.direccion_entrega" label="Dirección de entrega" requerido :error="form.errors.direccion_entrega" />
                <Campo v-model="form.observaciones" label="Observaciones" type="textarea" :error="form.errors.observaciones" />

                <p v-if="form.errors.entrega" class="error">{{ form.errors.entrega }}</p>

                <ul class="jk-totales">
                    <li class="grande"><span>Total a pagar</span><span>{{ pesos(total) }}</span></li>
                </ul>

                <button class="jk-btn jk-btn-primario" :disabled="form.processing">Crear pedido y continuar al pago</button>
                <p class="nota">En el siguiente paso eliges tarjeta de crédito o débito, PSE o Nequi.</p>
            </form>
        </div>
    </div>
</template>

<style scoped>
.pagina { padding-top: 24px; }
h1 { margin: 0; }
.sub { margin: 4px 0 18px; color: var(--jk-gris); }
.cuerpo { display: grid; grid-template-columns: minmax(0, 1fr) minmax(280px, 1fr); gap: 18px; align-items: start; }
.lista { list-style: none; padding: 0; margin: 0; }
.lista li { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; border-bottom: 1px solid var(--jk-borde); }
.opcion { display: flex; gap: 10px; align-items: flex-start; padding: 12px; border: 1px solid var(--jk-borde); border-radius: 8px; margin-bottom: 10px; cursor: pointer; }
.opcion span { display: flex; flex-direction: column; }
.opcion small { color: var(--jk-gris); }
.error { color: #b42318; margin: 8px 0; }
.nota { color: var(--jk-gris); font-size: 14px; margin: 10px 0 0; }
@media (max-width: 800px) { .cuerpo { grid-template-columns: 1fr; } }
</style>
