<script setup>
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();

// Los mensajes llegan desde Laravel: ->with('success' | 'error' | 'info', '...')
const flash = computed(() => page.props.flash ?? {});
const cerrado = ref(false);

// Cada vez que llega un mensaje nuevo, se vuelve a mostrar.
watch(flash, () => { cerrado.value = false; });

const mensajes = computed(() => {
    if (cerrado.value) return [];

    return [
        { tipo: 'ok', texto: flash.value.success },
        { tipo: 'error', texto: flash.value.error },
        { tipo: 'info', texto: flash.value.info },
    ].filter((m) => m.texto);
});
</script>

<template>
    <div v-if="mensajes.length" role="status" aria-live="polite">
        <div v-for="m in mensajes" :key="m.tipo" class="jk-alerta" :class="m.tipo">
            <span>{{ m.texto }}</span>
            <button type="button" aria-label="Cerrar mensaje" @click="cerrado = true">×</button>
        </div>
    </div>
</template>