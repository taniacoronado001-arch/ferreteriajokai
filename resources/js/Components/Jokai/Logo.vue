<script setup>
// El logo está en public/images, por eso se escribe como texto y NO con import.
defineProps({
    ancho: { type: Number, default: 180 },
});
</script>

<template>
    <img
        src="/images/logo-jokai-transparente.png"
        alt="Ferretería Jokai"
        :width="ancho"
        class="jk-logo"
        style="height: auto; display: block;"
    />
</template>