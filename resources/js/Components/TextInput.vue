<script setup>
import { onMounted, ref } from 'vue';

const model = defineModel({
    type: String,
    required: true,
});

const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        class="rounded-lg border border-white/25 bg-[#151F2B] px-3 py-2.5 text-white shadow-sm placeholder:text-[#8a9ab5] focus:border-[#e2cbae] focus:ring-[#e2cbae]"
        v-model="model"
        ref="input"
    />
</template>
