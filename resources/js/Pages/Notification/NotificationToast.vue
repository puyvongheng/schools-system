<template>
    <div class="toast" v-if="show">
        <strong>{{ toast.title }}</strong>
        <p>{{ toast.message }}</p>
    </div>
</template>

<script setup>
    import { ref, onMounted } from "vue";

    const show = ref(false);
    const toast = ref({});

    onMounted(() => {
        window.addEventListener("showToast", (e) => {
            toast.value = e.detail;
            show.value = true;

            setTimeout(() => (show.value = false), 5000);
        });
    });
</script>

<style scoped>
    .toast {
        position: fixed;
        top: 20px;
        right: 20px;
        background: white;
        padding: 15px 20px;
        border-radius: 10px;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
        animation: fadeIn 0.2s ease;
    }
</style>






