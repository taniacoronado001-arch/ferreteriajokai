<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Campo from '../../Components/Jokai/Campo.vue';
import Modal from '../../Components/Jokai/Modal.vue';
import Paginacion from '../../Components/Jokai/Paginacion.vue';
import { cantidad as num } from '../../utils/formato';

defineOptions({ layout: AdminLayout });

const props = defineProps({
    filas: { type: Object, required: true },
    movimientos: { type: Array, default: () => [] },
    sucursales: { type: Array, required: true },
    filtros: { type: Object, required: true },
});

// ---------- filtros ----------
const f = reactive({
    sucursal: props.filtros.sucursal ?? '',
    buscar: props.filtros.buscar,
    bajos: props.filtros.bajos,
});

let espera;
watch(f, () => {
    clearTimeout(espera);
    espera = setTimeout(() => {
        router.get(
            '/panel/inventario',
            { sucursal: f.sucursal, buscar: f.buscar, bajos: f.bajos ? 1 : undefined },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    }, 350);
});

// ---------- movimiento de stock ----------
const abierto = ref(false);
const producto = ref(null);

const form = useForm({
    id_sucursal: '',
    id_producto: '',
    tipo_movimiento: 'ENTRADA',
    cantidad: '',
    observacion: '',
});

const etiquetaCantidad = computed(() =>
    form.tipo_movimiento === 'AJUSTE' ? 'Stock real contado' : form.tipo_movimiento === 'ENTRADA' ? 'Cantidad que entra' : 'Cantidad que sale'
);

const abrir = (fila) => {
    producto.value = fila;
    form.reset();
    form.clearErrors();
    form.id_sucursal = f.sucursal;
    form.id_producto = fila.id_producto;
    abierto.value = true;
};

const cerrar = () => (abierto.value = false);

const guardar = () => form.post('/panel/inventario/movimiento', { preserveScroll: true, onSuccess: cerrar });

// ---------- stock mínimo ----------
const editandoMinimo = ref(null);
const formMinimo = useForm({ id_sucursal: '', id_producto: '', stock_minimo: '' });

const abrirMinimo = (fila) => {
    editandoMinimo.value = fila;
    formMinimo.clearErrors();
    formMinimo.id_sucursal = f.sucursal;
    formMinimo.id_producto = fila.id_producto;
    formMinimo.stock_minimo = fila.minimo;
};

const guardarMinimo = () =>
    formMinimo.put('/panel/inventario/minimo', { preserveScroll: true, onSuccess: () => (editandoMinimo.value = null) });
</script>

<template>
    <Head title="Inventario" />

    <p v-if="!sucursales.length" class="jk-vacio">No hay sucursales activas. Crea una en «Sucursales».</p>

    <template v-else>
        <div class="jk-filtros">
            <Campo v-if="sucursales.length > 1" v-model="f.sucursal" label="Sucursal" type="select">
                <option v-for="s in sucursales" :key="s.id_sucursal" :value="s.id_sucursal">{{ s.nombre_sucursal }}</option>
            </Campo>
            <Campo v-model="f.buscar" label="Buscar" placeholder="Nombre o código" />
            <label class="jk-check" style="margin: 0 0 8px">
                <input v-model="f.bajos" type="checkbox" />
                <span>Solo stock bajo</span>
            </label>
        </div>

        <div class="jk-tabla-caja">
            <table class="jk-tabla">
                <thead><tr><th>Producto</th><th class="der">Stock</th><th class="der">Mínimo</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="fila in filas.data" :key="fila.id_producto">
                        <td><strong>{{ fila.nombre }}</strong><span class="sub">{{ fila.codigo }}</span></td>
                        <td class="der"><strong>{{ num(fila.stock) }}</strong> <span class="sub" style="display: inline">{{ fila.unidad }}</span></td>
                        <td class="der">
                            <template v-if="editandoMinimo?.id_producto === fila.id_producto">
                                <form class="minimo" novalidate @submit.prevent="guardarMinimo">
                                    <input v-model="formMinimo.stock_minimo" class="jk-cantidad" type="number" min="0" step="0.01" aria-label="Stock mínimo" />
                                    <button class="jk-btn jk-btn-sm jk-btn-primario" type="submit" :disabled="formMinimo.processing">OK</button>
                                    <button class="jk-btn jk-btn-sm jk-btn-borde" type="button" @click="editandoMinimo = null">✕</button>
                                </form>
                                <span v-if="formMinimo.errors.stock_minimo" class="sub" style="color: var(--jk-error)">{{ formMinimo.errors.stock_minimo }}</span>
                            </template>
                            <button v-else class="enlace-min" type="button" title="Cambiar el stock mínimo" @click="abrirMinimo(fila)">{{ num(fila.minimo) }} ✎</button>
                        </td>
                        <td>
                            <span class="jk-insignia" :class="fila.stock <= 0 ? 'rojo' : fila.bajo ? 'amarillo' : 'ok'">
                                {{ fila.stock <= 0 ? 'Agotado' : fila.bajo ? 'Stock bajo' : 'Normal' }}
                            </span>
                        </td>
                        <td class="der"><button class="jk-btn jk-btn-sm jk-btn-borde" type="button" @click="abrir(fila)">Registrar movimiento</button></td>
                    </tr>
                    <tr v-if="!filas.data.length"><td colspan="5" class="jk-vacio">Sin productos para mostrar.</td></tr>
                </tbody>
            </table>
        </div>

        <Paginacion :pagina="filas" />

        <section class="jk-tarjeta" style="margin-top: 22px">
            <h2>Últimos movimientos de esta sucursal</h2>
            <p v-if="!movimientos.length" class="jk-vacio">Todavía no hay movimientos.</p>
            <div v-else class="jk-tabla-caja">
                <table class="jk-tabla">
                    <thead><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th class="der">Cantidad</th><th class="der">Stock</th><th>Persona</th></tr></thead>
                    <tbody>
                        <tr v-for="(m, i) in movimientos" :key="i">
                            <td>{{ m.fecha }}</td>
                            <td>{{ m.producto }}<span v-if="m.observacion" class="sub">{{ m.observacion }}</span></td>
                            <td><span class="jk-insignia" :class="m.tipo === 'ENTRADA' ? 'ok' : m.tipo === 'SALIDA' ? 'rojo' : 'azul'">{{ m.tipo }}</span></td>
                            <td class="der">{{ num(m.cantidad) }}</td>
                            <td class="der">{{ num(m.anterior) }} → {{ num(m.nuevo) }}</td>
                            <td>{{ m.persona }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </template>

    <Modal :abierto="abierto" :titulo="`Movimiento: ${producto?.nombre ?? ''}`" @cerrar="cerrar">
        <form novalidate @submit.prevent="guardar">
            <div class="jk-modal-cuerpo">
                <p style="margin-top: 0">Stock actual: <strong>{{ num(producto?.stock) }} {{ producto?.unidad }}</strong></p>
                <Campo v-model="form.tipo_movimiento" label="Tipo de movimiento" type="select" :error="form.errors.tipo_movimiento" requerido>
                    <option value="ENTRADA">Entrada (llegó mercancía)</option>
                    <option value="SALIDA">Salida (venta, daño, pérdida)</option>
                    <option value="AJUSTE">Ajuste (conteo físico)</option>
                </Campo>
                <Campo v-model="form.cantidad" :label="etiquetaCantidad" type="number" :error="form.errors.cantidad" requerido />
                <Campo
                    v-model="form.observacion"
                    label="Motivo u observación"
                    :error="form.errors.observacion"
                    :requerido="form.tipo_movimiento === 'AJUSTE'"
                    placeholder="Ej.: factura de compra 1234"
                />
            </div>
            <div class="jk-modal-pie">
                <button class="jk-btn jk-btn-borde" type="button" @click="cerrar">Cancelar</button>
                <button class="jk-btn jk-btn-primario" type="submit" :disabled="form.processing">Guardar movimiento</button>
            </div>
        </form>
    </Modal>
</template>

<style scoped>
.minimo { display: inline-flex; gap: 6px; align-items: center; justify-content: flex-end; }
.minimo .jk-cantidad { width: 80px; padding: 5px 8px; }
.enlace-min { background: none; border: 0; padding: 0; font: inherit; color: inherit; cursor: pointer; }
.enlace-min:hover { text-decoration: underline; }
</style>