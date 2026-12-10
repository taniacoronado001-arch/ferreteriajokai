<script setup>
import { Link } from '@inertiajs/vue3';

// Recibe el paginador que Laravel envía con ->paginate(): ver Usuarios.vue
defineProps({
    pagina: { type: Object, required: true },
});
</script>

<template>
    <div v-if="pagina.total > 0" class="jk-pager">
        <span>
            Mostrando {{ pagina.from }}–{{ pagina.to }} de {{ pagina.total }}
        </span>

        <div v-if="pagina.last_page > 1" class="botones">
            <Link
                v-if="pagina.prev_page_url"
                :href="pagina.prev_page_url"
                class="jk-btn jk-btn-sm jk-btn-borde"
                preserve-scroll
            >
                ← Anterior
            </Link>

            <span style="align-self: center">Página {{ pagina.current_page }} de {{ pagina.last_page }}</span>

            <Link
                v-if="pagina.next_page_url"
                :href="pagina.next_page_url"
                class="jk-btn jk-btn-sm jk-btn-borde"
                preserve-scroll
            >
                Siguiente →
            </Link>
        </div>
    </div>
</template>