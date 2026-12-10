<script setup>
import { onBeforeUnmount, onMounted } from 'vue';

/*
 * Ventana emergente. Se muestra cuando abierto = true y avisa con «cerrar»
 * al pulsar la X, la tecla Esc o el fondo oscuro.
 */
const props = defineProps({
    abierto: { type: Boolean, default: false },
    titulo: { type: String, default: '' },
});

const emit = defineEmits(['cerrar']);

const alPulsarTecla = (e) => {
    if (e.key === 'Escape' && props.abierto) emit('cerrar');
};

onMounted(() => window.addEventListener('keydown', alPulsarTecla));
onBeforeUnmount(() => window.removeEventListener('keydown', alPulsarTecla));
</script>

<template>
    <div v-if="abierto" class="jk-modal-fondo" @mousedown.self="emit('cerrar')">
        <div class="jk-modal" role="dialog" aria-modal="true" :aria-label="titulo">
            <div class="jk-modal-cab">
                <h2>{{ titulo }}</h2>
                <button type="button" aria-label="Cerrar" @click="emit('cerrar')">×</button>
            </div>
            <slot />
        </div>
    </div>
</template>