<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import Paginacion from '../../Components/Jokai/Paginacion.vue';
import { claseEstado, pesos } from '../../utils/formato';

defineOptions({ layout: PublicLayout });

defineProps({ pedidos: { type: Object, required: true } });
</script>

<template>
    <Head title="Mis pedidos" />

    <div class="jk-contenedor pagina">
        <h1>Mis pedidos</h1>

        <div v-if="pedidos.data.length" class="jk-tabla-caja">
            <table class="jk-tabla">
                <thead><tr><th>Número</th><th>Fecha</th><th>Sucursal</th><th>Estado</th><th class="der">Total</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="p in pedidos.data" :key="p.id">
                        <td><strong>{{ p.numero }}</strong></td>
                        <td>{{ p.fecha }}</td>
                        <td>{{ p.sucursal }}</td>
                        <td><span class="jk-insignia" :class="claseEstado(p.estado)">{{ p.estado }}</span></td>
                        <td class="der">{{ pesos(p.total) }}</td>
                        <td class="der"><Link :href="`/mis-pedidos/${p.id}`" class="jk-btn jk-btn-sm jk-btn-borde">Ver</Link></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-else class="jk-tarjeta vacio">
            <p>Aún no tienes pedidos. Cuando una cotización esté lista, podrás aceptarla y pagarla desde <Link href="/mis-cotizaciones">Mis cotizaciones</Link>.</p>
        </div>

        <Paginacion :pagina="pedidos" />
    </div>
</template>

<style scoped>
.pagina { padding-top: 24px; }
.vacio { text-align: center; padding: 28px; }
</style>
