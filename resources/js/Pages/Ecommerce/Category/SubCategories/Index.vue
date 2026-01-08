<template>

    <AuthenticatedLayout>

        <a-page-header title="Sub Categories" class="mb-4" />

        <!-- Create / Update Form -->
        <a-card class="mb-5" :title="form.id ? 'Edit Sub Category' : 'Create Sub Category'">
            <a-form layout="vertical" @finish="save">

                <a-row :gutter="16">

                    <a-col :span="8">
                        <a-form-item label="Category" required>
                            <a-select v-model:value="form.category_id" placeholder="Select category">
                                <a-select-option v-for="c in categories" :key="c.id" :value="c.id">
                                    {{ c.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :span="8">
                        <a-form-item label="Name" required>
                            <a-input v-model:value="form.name" placeholder="Sub Category Name" />
                        </a-form-item>
                    </a-col>

                    <a-col :span="8">
                        <a-form-item label="Description">
                            <a-input v-model:value="form.description" placeholder="Description" />
                        </a-form-item>
                    </a-col>

                </a-row>

                <a-button type="primary" html-type="submit">
                    {{ form.id ? 'Update' : 'Create' }}
                </a-button>

                <a-button class="ml-2" @click="reset" v-if="form.id">
                    Cancel
                </a-button>
            </a-form>
        </a-card>

        <!-- Table -->
        <a-card title="Sub Category List">

            <a-table :data-source="sub_categories" rowKey="id" bordered>

                <!-- ID -->
                <a-table-column title="ID" data-index="id" key="id" />


                <a-table-column title="icon" key="icon">
                    <template #default="{ record }">

                        {{ record.icon }}
                        <div v-html="icons[record.icon]" style="width: 24px; height: 24px;"></div>
                    </template>
                </a-table-column>

                
                <!-- Category -->
                <a-table-column title="Category" key="category">
                    <template #default="{ record }">
                        <a-tag color="blue">
                            {{ record.category.name }}
                        </a-tag>
                    </template>
                </a-table-column>








                <!-- Name -->
                <a-table-column title="Name" data-index="name" key="name" />

                <!-- Slug -->
                <a-table-column title="Slug" data-index="slug" key="slug" />

                <!-- Description -->
                <a-table-column title="Description" data-index="description" key="description" />

                <!-- Actions -->
                <!-- <a-table-column title="Actions" key="actions">
                        <template #default="{ record }">
                            <a-space>
                                <a-button type="primary" @click="edit(record)">Edit</a-button>

                                <a-popconfirm title="Confirm delete?" ok-text="Yes" cancel-text="No"
                                    @confirm="remove(record.id)">
                                    <a-button danger>Delete</a-button>
                                </a-popconfirm>
                            </a-space>
                        </template>
                    </a-table-column> -->
            </a-table>
        </a-card>




    </AuthenticatedLayout>
</template>

<script setup>

    import { ecommerceIcons } from '@/Pages/Ecommerce/Product/ecommerceIcons.js'
    const icons = ecommerceIcons


    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    import { useForm } from '@inertiajs/vue3';
    import { defineProps } from "vue";
    import { message, notification } from 'ant-design-vue';

    const props = defineProps({
        categories: Array,
        sub_categories: Array,
    });

    const form = useForm({
        id: null,
        category_id: '',
        name: '',
        description: '',
    });


    function save() {
        if (form.id) {
            form.put(`/sub-categories/${form.id}`, {
                onSuccess: () => {
                    message.success("Sub Category updated successfully!");
                    reset();
                },
                onError: () => {
                    message.error("Failed to update Sub Category.");
                }
            });
        } else {
            form.post('/sub-categories', {
                onSuccess: () => {
                    message.success("Sub Category created successfully!");
                    reset();
                },
                onError: () => {
                    message.error("Failed to create Sub Category.");
                }
            });
        }
    }


    function edit(item) {
        form.id = item.id;
        form.category_id = item.category_id;
        form.name = item.name;
        form.description = item.description;
    }

    function remove(id) {
        form.delete(`/sub-categories/${id}`, {
            onSuccess: () => {
                message.success("Sub Category deleted successfully!");
            },
            onError: () => {
                message.error("Failed to delete Sub Category.");
            }
        });
    }

    function reset() {
        form.reset();
        form.id = null;
    }
</script>

<style scoped>
    .p-6 {
        padding: 24px;
    }
</style>
