<template>
    <AuthenticatedLayout :header-title="$t('menu.brands')">
        <!-- Header -->
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
            <BtnCreate @click="openModal" />
            <div class="d-flex gap-2 align-items-center">
                <!-- Search Input -->
                <a-input-search v-model:value="searchText" placeholder="ស្វែងរកម៉ាក (ឧទាហរណ៍: Apple)" allow-clear
                    style="width: 240px" />
            </div>
        </div>

        <!-- Table View -->
        <a-table :dataSource="filteredBrands" rowKey="id" bordered :pagination="{ pageSize: 10 }">
            <a-table-column title="#" key="index">
                <template #default="{ index }">
                    {{ index + 1 }}
                </template>
            </a-table-column>

            <a-table-column title="Logo">
                <template #default="{ record }">
                    <a-avatar :src="record.logo ? `/storage/${record.logo}` : fallbackLogo" size="large"
                        shape="square" />
                </template>
            </a-table-column>

            <a-table-column title="Name" dataIndex="name" />
            <a-table-column title="Slug" dataIndex="slug" />

            <a-table-column title="Actions">
                <template #default="{ record }">
                    <a-space>
                        <BtnEdit @click="editBrand(record)" />
                        <a-popconfirm title="Are you sure you want to delete this brand?" ok-text="Yes" cancel-text="No"
                            @confirm="deleteBrand(record.id)">
                            <BtnDelete />
                        </a-popconfirm>
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

        <!-- Modal -->
        <a-modal :title="form.id ? 'កែប្រែម៉ាក' : 'បន្ថែមម៉ាកថ្មី'" :open="isModalVisible" @ok="submitForm"
            @cancel="closeModal" okText="រក្សាទុក" cancelText="បោះបង់" :confirmLoading="loading">

            <a-form layout="vertical">
                <InputField label="ឈ្មោះម៉ាក" v-model="form.name" placeholder="ឧទាហរណ៍: Apple" :error="errors.name"
                    @input="generateSlug" />

                <InputField label="Slug" v-model="form.slug" placeholder="apple" :error="errors.slug" />

                <!-- Assuming ImageUploader handles file selection correctly -->
                <ImageUploader v-model="form.logo" label="Logo" name-prefix="brand_logo" :max-width="1000"
                    :max-height="1000" :quality="0.8" :preview="form.logo_preview"
                    @optimized="(file) => (form.logo = file)" style="width: 100%;" />
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
    import { reactive, ref, computed } from 'vue'
    import { router } from '@inertiajs/vue3'
    import { message } from 'ant-design-vue'

    // Components
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import ImageUploader from '@/Pages/ImageUploader.vue'
    import InputField from '@/Pages/components/form/InputField.vue'

    const props = defineProps({ brands: Array })

    const fallbackLogo = '/images/placeholder.png' // Update to your local placeholder

    // State
    const isModalVisible = ref(false)
    const loading = ref(false)
    const errors = reactive({})

    // Filters
    const searchText = ref('')

    // Form
    const form = reactive({
        id: null,
        name: '',
        slug: '',
        logo: null,
        logo_preview: ''
    })

    // Filter Logic
    const filteredBrands = computed(() => {
        if (!searchText.value) return props.brands

        return props.brands.filter((b) => {
            return b.name.toLowerCase().includes(searchText.value.toLowerCase()) ||
                b.slug.toLowerCase().includes(searchText.value.toLowerCase())
        })
    })

    // Helper: Auto-generate slug when Name changes (only if adding new)
    const generateSlug = () => {
        if (!form.id) {
            form.slug = form.name.toLowerCase().replace(/ /g, '-').replace(/[^\w-]+/g, '')
        }
    }

    // Modal controls
    const openModal = () => {
        resetForm()
        isModalVisible.value = true
    }

    const closeModal = () => {
        isModalVisible.value = false
        resetForm()
    }

    const resetForm = () => {
        Object.assign(form, { id: null, name: '', slug: '', logo: null, logo_preview: '' })
        Object.keys(errors).forEach((k) => (errors[k] = ''))
    }

    // Submit
    const submitForm = () => {
        loading.value = true
        Object.keys(errors).forEach((k) => (errors[k] = '')) // Clear previous errors

        const data = new FormData()
        data.append('name', form.name)
        data.append('slug', form.slug)
        if (form.logo instanceof File) {
            data.append('logo', form.logo)
        }

        const options = {
            onSuccess: () => {
                message.success(form.id ? 'Brand updated successfully' : 'Brand added successfully')
                closeModal()
            },
            onError: (err) => Object.assign(errors, err),
            onFinish: () => (loading.value = false)
        }

        if (form.id) {
            // Important: For file uploads with PUT, use POST + _method=PUT
            data.append('_method', 'PUT')
            router.post(route('brands.update', form.id), data, options)
        } else {
            router.post(route('brands.store'), data, options)
        }
    }

    // Edit
    const editBrand = (record) => {
        resetForm()
        Object.assign(form, {
            id: record.id,
            name: record.name,
            slug: record.slug,
            logo_preview: record.logo ? `/storage/${record.logo}` : null
        })
        // Note: form.logo remains null until user picks a NEW file
        isModalVisible.value = true
    }

    // Delete
    const deleteBrand = (id) => {
        router.delete(route('brands.destroy', id), {
            onSuccess: () => message.success('Brand deleted successfully'),
            onError: () => message.error('Failed to delete brand')
        })
    }
</script>