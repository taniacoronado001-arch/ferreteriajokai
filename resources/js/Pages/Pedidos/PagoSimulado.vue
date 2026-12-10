<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import Campo from '../../Components/Jokai/Campo.vue';
import { pesos } from '../../utils/formato';

defineOptions({ layout: PublicLayout });

const props = defineProps({
    pago: { type: Object, required: true },
    pedido: { type: Object, required: true },
});

const form = useForm({ metodo: 'CREDIT', resultado: 'APPROVED' });

const enviar = () => form.post(`/pagos/${props.pago.id}/simulado`);
</script>

<template>
    <Head title="Pago de demostración" />

    <div class="jk-contenedor pagina">
        <form class="jk-tarjeta caja" @submit.prevent="enviar">
            <p class="aviso">MODO DEMOSTRACIÓN: esta pantalla reemplaza a Wompi y no mueve dinero.</p>
            <h1>Pagar pedido {{ pedido.numero }}</h1>
            <p class="valor">{{ pesos(pago.valor) }}</p>

            <Campo v-model="form.metodo" label="Medio de pago" type="select">
                <option value="CREDIT">Tarjeta de crédito</option>
                <option value="DEBIT">Tarjeta débito</option>
                <option value="PSE">PSE</option>
                <option value="NEQUI">Nequi</option>
            </Campo>
            <Campo v-model="form.resultado" label="Resultado que quieres simular" type="select">
                <option value="APPROVED">Pago aprobado</option>
                <option value="DECLINED">Pago rechazado</option>
            </Campo>

            <button class="jk-btn jk-btn-primario" :disabled="form.processing">Continuar</button>
        </form>
    </div>
</template>

<style scoped>
.pagina { padding-top: 32px; }
.caja { max-width: 440px; margin: 0 auto; }
.aviso { background: #fff3cd; border: 1px solid #f5c542; padding: 8px 10px; border-radius: 6px; font-size: 14px; }
.valor { font-size: 28px; font-weight: 800; margin: 4px 0 16px; }
h1 { margin: 12px 0 0; font-size: 22px; }
</style>
