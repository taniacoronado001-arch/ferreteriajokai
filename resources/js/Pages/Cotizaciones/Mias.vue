<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import Paginacion from '../../Components/Jokai/Paginacion.vue';
import { claseEstado, pesos } from '../../utils/formato';

defineOptions({ layout: PublicLayout });

defineProps({
    cotizaciones: { type: Object, required: true },
});
</script>

<template>
    <Head title="Mis cotizaciones" />

    <div class="jk-contenedor pagina">
        <h1>Mis cotizaciones</h1>

        <div v-if="!cotizaciones.data.length" class="jk-tarjeta vacio">
            <p>Aún no has solicitado cotizaciones.</p>
            <Link href="/productos" class="jk-btn jk-btn-primario">Ver el catálogo</Link>
        </div>

        <template v-else>
            <div class="jk-tabla-caja">
                <table class="jk-tabla">
                    <thead><tr><th>Número</th><th>Fecha</th><th>Sucursal</th><th>Estado</th><th class="der">Total</th><th></th></tr></thead>
                    <tbody>
                        <tr v-for="c in cotizaciones.data" :key="c.id">
                            <td><strong>{{ c.numero }}</strong></td>
                            <td>{{ c.fecha }}</td>
                            <td>{{ c.sucursal }}</td>
                            <td><span class="jk-insignia" :class="claseEstado(c.estado)">{{ c.estado }}</span></td>
                            <td class="der">{{ pesos(c.total) }}</td>
                            <td class="der"><Link :href="`/mis-cotizaciones/${c.id}`" class="jk-btn jk-btn-sm jk-btn-borde">Ver</Link></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Paginacion :pagina="cotizaciones" />
        </template>
    </div>
</template>

<style scoped>
.pagina { padding-top: 28px; }
h1 { margin: 0 0 16px; }
.vacio { text-align: center; padding: 40px 20px; }
.vacio p { margin: 0 0 16px; color: var(--jk-gris); }
</style>