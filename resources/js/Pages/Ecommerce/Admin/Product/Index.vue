<template>
    <AuthenticatedLayout>

            <a-space class="mb-4">
                <BtnCreate />
                <a-input-search v-model:value="search" placeholder="Search product..." allow-clear @search="doSearch" />
            </a-space>

        <a-card>
            
            <a-table :data-source="products" row-key="id" 
            :row-selection="rowSelection">

              <a-table-column title="Image">
                    <template #default="{ record }">

                        <a-image :src="imageSrc(record.image)"
                            style="object-fit: cover; border-radius: 8px ;width:56px;" />

                    </template>
                </a-table-column>

                <a-table-column title="ID" data-index="id"  sorter="true" />

       

                <a-table-column title="Name" data-index="name" />

                <a-table-column title="Price" >
                    <template #default="{ record }">
                        ${{ record.price }}
                    </template>
                </a-table-column>

                <a-table-column title="Actions" >
                    <template #default="{ record }">
                        <a-space>
                            <BtnEdit @click="openDetail(record.id)" />
                            <BtnDelete />
                        </a-space>
                    </template>
                </a-table-column>
                
            </a-table>

        </a-card>
    </AuthenticatedLayout>
</template>
<script setup>
    import { ref, computed } from 'vue'
    import { router } from '@inertiajs/vue3'

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

    const props = defineProps({
        products: Array,
        filters: Object,
    })

    const search = ref(props.filters?.search || '')

    const doSearch = () => {
        router.get(
            '/admin/products',
            { search: search.value },
            { preserveState: true, replace: true }
        )
    }

    const openDetail = (id) => {
        router.visit(`/admin/products/${id}`)
    }

    const imageSrc = (img) => {
        if (!img) return null
        if (img.startsWith('http')) return img
        return `/storage/${img}`
    }



    // ១. បង្កើត Variable សម្រាប់រក្សាទុក ID ដែលបាន Select
    const selectedRowKeys = ref([]);
    // ២. Function នៅពេលអ្នកប្រើ Select ឬ Deselect
    const onSelectChange = (keys) => {
        console.log('Selected IDs: ', keys);
        selectedRowKeys.value = keys;
    };

    // ៣. Configuration សម្រាប់ a-table
    const rowSelection = computed(() => ({
        selectedRowKeys: selectedRowKeys.value,
        onChange: onSelectChange,
        // បើចង់កំណត់លក្ខខណ្ឌ (ឧទាហរណ៍៖ មិនឲ្យ select សិស្សដែលបដិសេធរួច)
        // getCheckboxProps: (record) => ({
        //   disabled: record.verification_status === 'rejected',
        // }),
    }));

</script>
