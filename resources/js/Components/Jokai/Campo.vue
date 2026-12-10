<script setup>
import { computed, ref } from 'vue';

/*
 * Campo de formulario reutilizable: etiqueta + control + ayuda + mensaje de error.
 * Uso:  <Campo v-model="form.email" label="Correo" type="email" :error="form.errors.email" requerido />
 * Para listas:  <Campo v-model="form.id" label="Municipio" type="select"> <option>…</option> </Campo>
 */
const props = defineProps({
    modelValue: { type: [String, Number, null], default: '' },
    label: { type: String, required: true },
    id: { type: String, default: '' },
    type: { type: String, default: 'text' },
    error: { type: String, default: '' },
    ayuda: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    autocomplete: { type: String, default: 'off' },
    requerido: { type: Boolean, default: false },
    deshabilitado: { type: Boolean, default: false },
    filas: { type: Number, default: 3 },
});

const emit = defineEmits(['update:modelValue']);

const valor = computed({
    get: () => props.modelValue ?? '',
    set: (v) => emit('update:modelValue', v),
});

// Identificador único para enlazar la etiqueta con el control.
const idCampo = computed(() => props.id || 'campo-' + props.label.toLowerCase().replace(/[^a-z0-9]+/g, '-'));

// Botón «Mostrar» para las contraseñas.
const verClave = ref(false);
const tipoReal = computed(() => (props.type === 'password' && verClave.value ? 'text' : props.type));
</script>

<template>
    <div class="jk-campo" :class="{ 'con-error': error }">
        <label :for="idCampo">
            {{ label }}<span v-if="requerido" class="req" aria-hidden="true"> *</span>
        </label>

        <select
            v-if="type === 'select'"
            :id="idCampo"
            v-model="valor"
            :disabled="deshabilitado"
            :aria-invalid="error ? 'true' : 'false'"
        >
            <slot />
        </select>

        <textarea
            v-else-if="type === 'textarea'"
            :id="idCampo"
            v-model="valor"
            :rows="filas"
            :placeholder="placeholder"
            :disabled="deshabilitado"
            :aria-invalid="error ? 'true' : 'false'"
        ></textarea>

        <div v-else-if="type === 'password'" style="position: relative">
            <input
                :id="idCampo"
                v-model="valor"
                :type="tipoReal"
                :placeholder="placeholder"
                :autocomplete="autocomplete"
                :disabled="deshabilitado"
                :aria-invalid="error ? 'true' : 'false'"
                style="padding-right: 84px"
            />
            <button
                type="button"
                class="jk-btn jk-btn-sm jk-btn-borde"
                style="position: absolute; right: 6px; top: 50%; transform: translateY(-50%); padding: 4px 10px"
                @click="verClave = !verClave"
            >
                {{ verClave ? 'Ocultar' : 'Mostrar' }}
            </button>
        </div>

        <input
            v-else
            :id="idCampo"
            v-model="valor"
            :type="type"
            :placeholder="placeholder"
            :autocomplete="autocomplete"
            :disabled="deshabilitado"
            :aria-invalid="error ? 'true' : 'false'"
        />

        <p v-if="ayuda && !error" class="ayuda">{{ ayuda }}</p>
        <p v-if="error" class="error" role="alert">{{ error }}</p>
    </div>
</template>