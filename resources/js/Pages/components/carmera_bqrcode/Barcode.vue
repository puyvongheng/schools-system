<script setup>
import { ref, watch, onMounted } from 'vue';
import JsBarcode from 'jsbarcode';
// Props
const props = defineProps({
    value: {
        type: String,
        required: true
    },
    format: { type: String, default: "CODE128" },
    width: { type: Number, default: 2 },
    height: { type: Number, default: 60 },
    fontSize: { type: Number, default: 18 }
});

// SVG element reference
const barcodeRef = ref(null);

const generateBarcode = (val) => {
    if (barcodeRef.value && val) {
        JsBarcode(barcodeRef.value, val, {
            format: props.format,
            displayValue: true,
            lineColor: "#000",
            width: props.width,
            height: props.height,
            fontSize: props.fontSize
        });
    }
};

// Generate on mount
onMounted(() => {
    generateBarcode(props.value);
});

// Watch for changes
watch(() => props.value, (newVal) => {
    generateBarcode(newVal);
});
</script>

<template>
    <div class="barcode-wrapper">
        <svg ref="barcodeRef"></svg>
    </div>
</template>






