<script setup>
import { reactive, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Campo from '../../Components/Jokai/Campo.vue';
import Paginacion from '../../Components/Jokai/Paginacion.vue';
import { claseEstado, pesos } from '../../utils/formato';

defineOptions({ layout: AdminLayout });

const props = defineProps({
    pedidos: { type: Object, required: true },
    estados: { type: Array, required: true },
    filtros: { type: Object, required: true },
});

const f = reactive({ buscar: props.filtros.buscar, estado: props.filtros.estado });

let espera;
watch(f, () => {
    clearTimeout(espera);
    espera = setTimeout(() => {
        router.get('/panel/pedidos', { ...f }, { preserveState: true, preserveScroll: true, replace: true });
    }, 350);
});
</script>

<template>
    <Head title="Pedidos" />

    <div class="jk-filtros">
        <Campo v-model="f.buscar" label="Buscar" placeholder="Número o cliente" />
        <Campo v-model="f.estado" label="Estado" type="select">
            <option value="">Todos</option>
            <option v-for="e in estados" :key="e.id_estado_pedido" :value="e.id_estado_pedido">{{ e.nombre_estado_pedido }}</option>
        </Campo>
    </div>

    <div class="jk-tabla-caja">
        <table class="jk-tabla">
            <thead><tr><th>Número</th><th>Cliente</th><th>Sucursal</th><th>Entrega</th><th>Fecha</th><th>Estado</th><th class="der">Total</th><th></th></tr></thead>
            <tbody>
                <tr v-for="p in pedidos.data" :key="p.id">
                    <td><strong>{{ p.numero }}</strong></td>
                    <td>{{ p.cliente }}</td>
                    <td>{{ p.sucursal }}</td>
                    <td>{{ p.entrega }}</td>
                    <td>{{ p.fecha }}</td>
                    <td><span class="jk-insignia" :class="claseEstado(p.estado)">{{ p.estado }}</span></td>
                    <td class="der">{{ pesos(p.total) }}</td>
                    <td class="der"><Link :href="`/panel/pedidos/${p.id}`" class="jk-btn jk-btn-sm jk-btn-borde">Abrir</Link></td>
                </tr>
                <tr v-if="!pedidos.data.length"><td colspan="8" class="jk-vacio">No hay pedidos con ese filtro.</td></tr>
            </tbody>
        </table>
    </div>

    <Paginacion :pagina="pedidos" />
</template>
