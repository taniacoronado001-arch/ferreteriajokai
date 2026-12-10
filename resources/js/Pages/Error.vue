<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import PublicLayout from '../Layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });

// «status» lo envía bootstrap/app.php cuando ocurre un error fuera del entorno local.
const props = defineProps({ status: { type: Number, required: true } });

const mensajes = {
    403: ['Sin permiso', 'Tu cuenta no tiene acceso a esta sección.'],
    404: ['Página no encontrada', 'La dirección que buscas no existe o fue movida.'],
    500: ['Algo salió mal', 'Tuvimos un problema en el servidor. Inténtalo de nuevo en unos minutos.'],
    503: ['En mantenimiento', 'Estamos haciendo mejoras. Vuelve en unos minutos.'],
};

const texto = computed(() => mensajes[props.status] ?? ['Ocurrió un error', 'Inténtalo de nuevo.']);
</script>

<template>
    <section class="jk-contenedor" style="text-align: center; padding: 64px 0">
        <p style="margin: 0; font-size: 72px; font-weight: 800; color: var(--jk-amarillo); text-shadow: 2px 2px 0 var(--jk-negro)">
            {{ status }}
        </p>
        <h1 style="margin: 8px 0">{{ texto[0] }}</h1>
        <p style="color: var(--jk-gris)">{{ texto[1] }}</p>
        <Link href="/" class="jk-btn jk-btn-primario">Volver al inicio</Link>
    </section>
</template>