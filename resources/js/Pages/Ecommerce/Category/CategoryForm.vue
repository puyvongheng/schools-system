<template>
    <a-card title="Create New Category" class="mb-4">

        <a-form layout="vertical" @submit.prevent>

            <!-- NAME -->
            <a-form-item label="Category Name" :validate-status="errors.name ? 'error' : ''">
                <a-input v-model:value="form.name" placeholder="Category name" />
                <div v-if="errors.name" class="text-red-500 text-sm">{{ errors.name }}</div>
            </a-form-item>

            <!-- DESCRIPTION -->
            <a-form-item label="Description">
                <a-input-textarea v-model:value="form.description" rows="3" />
            </a-form-item>

            <!-- PARENT CATEGORY -->
            <a-form-item label="Parent Category">
                <a-select v-model:value="form.parent_id" placeholder="Select parent category (optional)" allow-clear>
                    <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">
                        {{ cat.name }}
                    </a-select-option>
                </a-select>
            </a-form-item>

            <!-- SORT ORDER -->
            <a-form-item label="Sort Order">
                <a-input-number v-model:value="form.sort_order" :min="0" />
            </a-form-item>

            <!-- STATUS -->
            <a-form-item label="Status">
                <a-select v-model:value="form.status">
                    <a-select-option value="active">Active</a-select-option>
                    <a-select-option value="inactive">Inactive</a-select-option>
                </a-select>
            </a-form-item>

            <!-- ICON UPLOAD -->
            <a-form-item label="Category Icon">

                <div v-if="iconPreview" class="mb-2">
                    <img :src="iconPreview" class="w-20 h-20 object-cover rounded" />
                </div>

                <input type="file" @change="handleFile" />

                <div v-if="errors.icon" class="text-red-500 text-sm">{{ errors.icon }}</div>
            </a-form-item>

            <!-- SUBMIT BUTTON -->
            <a-form-item>
                <a-button type="primary" :loading="processing" @click="submit">
                    Save Category
                </a-button>
            </a-form-item>

        </a-form>

    </a-card>
</template>

<script setup>
    import { useForm } from "@inertiajs/vue3";
    import { ref } from "vue";

    const props = defineProps({
        categories: Array
    });

    const iconPreview = ref(null);

    const form = useForm({
        name: "",
        description: "",
        parent_id: null,
        sort_order: 0,
        status: "active",
        icon: null,
    });

    const handleFile = (e) => {
        form.icon = e.target.files[0];
        iconPreview.value = URL.createObjectURL(form.icon);
    };

    const submit = () => {
        form.post(route("categories.store"), {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    const errors = form.errors;
    const processing = form.processing;
</script>
