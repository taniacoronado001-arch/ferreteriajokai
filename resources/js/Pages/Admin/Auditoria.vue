<script setup>
import { reactive, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Campo from '../../Components/Jokai/Campo.vue';
import Paginacion from '../../Components/Jokai/Paginacion.vue';

defineOptions({ layout: AdminLayout });

const props = defineProps({
    registros: { type: Object, required: true },
    filtros: { type: Object, required: true },
    modulos: { type: Array, default: () => [] },
});

const f = reactive({ buscar: props.filtros.buscar, modulo: props.filtros.modulo });

// Espera 350 ms después de la última tecla antes de consultar al servidor.
let espera;
watch(f, () => {
    clearTimeout(espera);
    espera = setTimeout(() => {
        router.get('/panel/auditoria', { ...f }, { preserveState: true, preserveScroll: true, replace: true });
    }, 350);
});
</script>

<template>
    <div class="jk-filtros">
        <Campo v-model="f.buscar" label="Buscar" placeholder="Acción, persona o detalle" />
        <Campo v-model="f.modulo" label="Módulo" type="select">
            <option value="">Todos</option>
            <option v-for="m in modulos" :key="m" :value="m">{{ m }}</option>
        </Campo>
    </div>

    <div class="jk-tabla-caja">
        <table class="jk-tabla">
            <thead><tr><th>Fecha</th><th>Persona</th><th>Módulo</th><th>Acción</th><th>Detalle</th><th>IP</th></tr></thead>
            <tbody>
                <tr v-for="r in registros.data" :key="r.id">
                    <td>{{ r.fecha }}</td>
                    <td>{{ r.usuario }}</td>
                    <td><span class="jk-insignia amarillo">{{ r.modulo }}</span></td>
                    <td>{{ r.accion }}</td>
                    <td>{{ r.descripcion }}</td>
                    <td>{{ r.ip }}</td>
                </tr>
                <tr v-if="!registros.data.length"><td colspan="6" class="jk-vacio">Sin registros.</td></tr>
            </tbody>
        </table>
    </div>

    <Paginacion :pagina="registros" />
</template>