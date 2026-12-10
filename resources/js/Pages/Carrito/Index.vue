<script setup>
import { reactive, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import Campo from '../../Components/Jokai/Campo.vue';
import { cantidad as num, pesos } from '../../utils/formato';

defineOptions({ layout: PublicLayout });

const props = defineProps({
    items: { type: Array, default: () => [] },
    total: { type: Number, default: 0 },
    sucursales: { type: Array, default: () => [] },
    cliente: { type: Object, required: true },
});

// Cantidad que se está escribiendo en cada renglón (id del renglón → valor).
const cantidades = reactive({});
watch(
    () => props.items,
    (items) => items.forEach((i) => (cantidades[i.id] = i.cantidad)),
    { immediate: true }
);

const actualizar = (item) =>
    router.patch(`/carrito/items/${item.id}`, { cantidad: cantidades[item.id] }, { preserveScroll: true });

const quitar = (item) => router.delete(`/carrito/items/${item.id}`, { preserveScroll: true });

// Datos para pedir la cotización.
const form = useForm({
    id_sucursal: props.sucursales.length === 1 ? props.sucursales[0].id_sucursal : '',
    observaciones_cliente: '',
});

const cotizar = () => form.post('/cotizar');

const hayActivos = () => props.items.some((i) => i.activo);
const errores = () => usePage().props.errors ?? {};
</script>

<template>
    <Head title="Mi carrito" />

    <div class="jk-contenedor pagina">
        <h1>Mi carrito</h1>

        <div v-if="!items.length" class="jk-tarjeta vacio">
            <p>Tu carrito está vacío.</p>
            <Link href="/productos" class="jk-btn jk-btn-primario">Ver el catálogo</Link>
        </div>

        <div v-else class="cuerpo">
            <section>
                <div class="jk-tabla-caja">
                    <table class="jk-tabla">
                        <thead><tr><th>Producto</th><th class="der">Precio</th><th>Cantidad</th><th class="der">Subtotal</th><th></th></tr></thead>
                        <tbody>
                            <tr v-for="i in items" :key="i.id">
                                <td>
                                    <Link :href="`/productos/${i.id_producto}`"><strong>{{ i.nombre }}</strong></Link>
                                    <span class="sub">Código {{ i.codigo }}</span>
                                    <span v-if="!i.activo" class="jk-insignia rojo">Ya no disponible: quítalo</span>
                                </td>
                                <td class="der">{{ pesos(i.precio) }} <span class="sub">/ {{ i.unidad }}</span></td>
                                <td>
                                    <div class="cant">
                                        <input
                                            v-model="cantidades[i.id]"
                                            class="jk-cantidad"
                                            type="number"
                                            :min="i.permite_decimales ? 0.01 : 1"
                                            :step="i.permite_decimales ? 0.01 : 1"
                                            :disabled="!i.activo"
                                            :aria-label="`Cantidad de ${i.nombre}`"
                                        />
                                        <button
                                            v-if="Number(cantidades[i.id]) !== i.cantidad"
                                            class="jk-btn jk-btn-sm jk-btn-borde"
                                            type="button"
                                            @click="actualizar(i)"
                                        >Actualizar</button>
                                    </div>
                                </td>
                                <td class="der"><strong>{{ i.activo ? pesos(i.subtotal) : '—' }}</strong></td>
                                <td class="der">
                                    <button class="jk-btn jk-btn-sm jk-btn-borde" type="button" @click="quitar(i)">Quitar</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-if="errores().cantidad" class="error">{{ errores().cantidad }}</p>
                <p class="nota">Los precios son los del catálogo de hoy. La sucursal confirmará disponibilidad y precio final en su respuesta.</p>
            </section>

            <aside class="jk-tarjeta resumen">
                <h2>Solicitar cotización</h2>
                <ul class="jk-totales">
                    <li><span>Productos</span><span>{{ items.filter((i) => i.activo).length }}</span></li>
                    <li class="grande"><span>Total estimado</span><span>{{ pesos(total) }}</span></li>
                </ul>

                <form novalidate @submit.prevent="cotizar">
                    <Campo v-model="form.id_sucursal" label="Sucursal que te atenderá" type="select" :error="form.errors.id_sucursal" requerido>
                        <option value="" disabled>Selecciona…</option>
                        <option v-for="s in sucursales" :key="s.id_sucursal" :value="s.id_sucursal">
                            {{ s.nombre_sucursal }} · {{ s.nombre_municipio }}
                        </option>
                    </Campo>
                    <Campo
                        v-model="form.observaciones_cliente"
                        label="Observaciones"
                        type="textarea"
                        :error="form.errors.observaciones_cliente"
                        placeholder="Ej.: necesito entrega en obra, factura a nombre de la empresa…"
                    />
                    <p class="contacto">
                        Te contactaremos a <strong>{{ cliente.telefono }}</strong> o a <strong>{{ cliente.email }}</strong>.
                        Puedes cambiar estos datos en <Link href="/mi-cuenta">Mi cuenta</Link>.
                    </p>
                    <button class="jk-btn jk-btn-primario jk-btn-bloque" type="submit" :disabled="form.processing || !hayActivos()">
                        Enviar solicitud de cotización
                    </button>
                </form>
            </aside>
        </div>
    </div>
</template>

<style scoped>
.pagina { padding-top: 28px; }
h1 { margin: 0 0 16px; }
.vacio { text-align: center; padding: 40px 20px; }
.vacio p { margin: 0 0 16px; color: var(--jk-gris); }
.cuerpo { display: grid; grid-template-columns: minmax(0, 1.8fr) minmax(280px, 1fr); gap: 22px; align-items: start; }
.cant { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
.error { margin: 10px 0 0; color: var(--jk-error); font-weight: 600; }
.nota { margin: 10px 0 0; font-size: 13.5px; color: var(--jk-gris); }
.contacto { margin: 0 0 14px; font-size: 13.5px; color: var(--jk-gris); }
.resumen { position: sticky; top: 90px; }
@media (max-width: 900px) { .cuerpo { grid-template-columns: 1fr; } .resumen { position: static; } }
</style>