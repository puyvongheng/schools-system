<template>
    <AuthenticatedLayout header-title="Item Types">

        <BreadcrumbHeader :routes="breadcrumb" />

            <!-- PAGE HEADER -->
            <BtnCreate @click="openTypeCreate" />
          
            <!-- ITEM TYPES TABLE -->
            <a-card title="Item Types" class="mb-6">
                <a-table :dataSource="itemTypes" rowKey="id" bordered>

                    <!-- ID -->
                    <a-table-column title="ID">
                        <template #default="{ record }">{{ record.id }}</template>
                    </a-table-column>

                    <!-- Name -->
                    <a-table-column title="Name">
                        <template #default="{ record }">{{ record.name }}</template>
                    </a-table-column>

                    <!-- Icon -->
                    <a-table-column title="Icon">
                        <template #default="{ record }">

                            <a-image v-if="record.icon" :src="record.icon" :width="45" :height="45"
                                style="object-fit: cover; border-radius: 6px;" />


                            <span class="text-lg">{{ record.icon }}</span>
                        </template>
                    </a-table-column>

                    <!-- Actions -->
                    <a-table-column title="Actions">
                        <template #default="{ record }">

                            <a-space>

                                <BtnEdit @click="editType(record)" />
                                <a-popconfirm title="Delete?" ok-text="Yes" cancel-text="No"
                                    @confirm="destroyType(record.id)">
                                    <BtnDelete @confirm="destroyType(record.id)" />
                                </a-popconfirm>
                            </a-space>

                        </template>
                    </a-table-column>

                </a-table>
            </a-card>


            <!-- ITEM TYPE MODAL -->
            <a-modal v-model:open="typeModal" :title="isTypeEdit ? 'Edit Item Type' : 'Create Item Type'"
                @ok="submitType" @cancel="closeTypeModal">
                <a-form layout="vertical">
                    <a-form-item label="Name">
                        <a-input v-model:value="typeForm.name" />
                    </a-form-item>

                    <a-form-item label="Icon">
                        <a-input v-model:value="typeForm.icon" />
                    </a-form-item>
                </a-form>
            </a-modal>
        
    </AuthenticatedLayout>
</template>
<script setup>
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
    import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';


    import BreadcrumbHeader from '@/Pages/components/Breadcrumb.vue'

    /* Breadcrumb data */
    const breadcrumb = [
        { breadcrumbName: "/educational/room-management/rooms/1/canvas", goBack: true  ,url: `/product/h` },
        { breadcrumbName: "Design Room", goBack: true },
        { breadcrumbName: "ItemTypes",  }
    ]

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { ref } from 'vue'
    import axios from 'axios'
    import { message, Modal } from 'ant-design-vue'

    /* Props មកពី Laravel */
    const props = defineProps({
        item_types: Array,
    })


    /* State */
    const itemTypes = ref(props.item_types || [])

    /* Modal State */
    const typeModal = ref(false)
    const isTypeEdit = ref(false)
    const editingTypeId = ref(null)
    const typeForm = ref({ name: '', icon: '' })

    /* ============================
        Open Create Modal
    ============================= */
    function openTypeCreate() {
        isTypeEdit.value = false
        editingTypeId.value = null

        // reset form
        typeForm.value = { name: '', icon: '' }

        typeModal.value = true
    }

    /* ============================
        Open Edit Modal
    ============================= */
    function editType(t) {
        isTypeEdit.value = true
        editingTypeId.value = t.id

        // populate data
        typeForm.value = { name: t.name, icon: t.icon }

        typeModal.value = true
    }

    /* Close modal */
    function closeTypeModal() {
        typeModal.value = false
    }

    /* ============================
        Save or Update Item Type
    ============================= */
    async function submitType() {
        try {
            if (isTypeEdit.value) {
                // update existing record
                await axios.put(
                    `/educational/room-management/item-types/${editingTypeId.value}`,
                    typeForm.value
                )
                message.success("បានអាប់ដេត Item Type រួចរាល់ rồi babe 😘")
            } else {
                // create new record
                await axios.post(`/educational/room-management/item-types`, typeForm.value)
                message.success("បានបន្ថែម Item Type ใหม่ rồi babe 😍")
            }

            // reload fresh data
            const res = await axios.get('/educational/room-management/item-types')
            itemTypes.value = res.data

            typeModal.value = false
        } catch (error) {
            console.error(error)
            message.error("មានបញ្ហា… បងព្យាយាមម្តងទៀតណា 😥")
        }
    }

    /* ============================
        Delete Item Type
    ============================= */
    async function destroyType(id) {
        try {
            Modal.confirm({
                title: "លុបមែនទេ babe?",
                content: "មួយនេះលុបហើយមិនអាចយកវិញបានទេ…",
                okText: "ពិតណាស់",
                cancelText: "ទេ",
                onOk: async () => {
                    await axios.delete(`/educational/room-management/item-types/${id}`)

                    const res = await axios.get('/educational/room-management/item-types')
                    itemTypes.value = res.data

                    message.success("លុបរួច rồi babe 😢✨")
                }
            })
        } catch (err) {
            console.error(err)
            message.error("លុបមិនបានទេ… 😭")
        }
    }
</script>
