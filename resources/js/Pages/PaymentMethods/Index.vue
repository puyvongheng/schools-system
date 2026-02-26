<template>
    <AuthenticatedLayout header-title="Payment Methods">
        <div class="mb-3">
        </div>


                       
              <a-page-header
        title="Payment Methods"
        sub-title="Manage your Payment Methods"
        style="padding: 0 0 24px 0;"
      >
        <template #extra>
          <a-space>
            <BtnCreate @click="openCreate" />

          </a-space>
        </template>
      </a-page-header>


        <!-- TABLE -->
        <a-table :data-source="methods" row-key="id" bordered size="small">
            <!-- ICON -->

            <a-table-column title="Icon" align="center" >
                <template #default="{ record }">
                    <a-image v-if="record.icon" :src="record.icon" :width="46" :height="46"
                        style="border-radius: 30%; object-fit: cover; aspect-ratio: 1/1;" />
                    <a-avatar v-else :size="46" shape="square">
                        {{ record.name?.charAt(0) }}
                    </a-avatar>
                </template>
            </a-table-column>

            <!-- NAME -->
            <a-table-column title="Name" data-index="name" />


            <!-- SLUG -->
            <a-table-column title="Slug" data-index="slug" />

            <!-- STATUS -->
            <a-table-column title="Status" align="center">
                <template #default="{ record }">
                    <a-switch :checked="record.status" :loading="form.processing"
                       :disabled="form.processing"
                        @change="(checked) => toggleStatus(record, checked)" />

                    
                </template>
            </a-table-column>



            <!-- ACTIONS -->
            <a-table-column title="Actions" align="center"s>
                <template #default="{ record }">
                    <a-space>
                        <BtnEdit @click="openEdit(record)" />

                        <a-popconfirm title="Delete this payment method?"
                            @confirm="deleteItem(record.id)">
                            <BtnDelete />
                        </a-popconfirm>
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

        <!-- MODAL -->
        <a-modal :title="isEdit ? 'Edit Payment Method' : 'Create Payment Method'" v-model:open="modalOpen"
            @ok="handleSubmit" :confirmLoading="form.processing">
            <a-form layout="vertical">
                <a-row>
                    <a-col  :lg="24">
                <a-form-item label="Name" required :help="form.errors.name"
                    :validate-status="form.errors.name ? 'error' : ''">
                    <a-input v-model:value="form.name" @input="generateSlug" placeholder="e.g. ABA Pay" />
                </a-form-item>
                </a-col>

                            <a-col :lg="24">

            
                <a-form-item label="Description">
                    <a-textarea rows="3" v-model:value="form.description" />
                </a-form-item>
</a-col>


                
                 <a-col :lg="24">


                <a-form-item label="Icon (URL or File)" :help="form.errors.icon">
                    <a-row>

            <a-col :lg="12">

        
                        <ImageUploader v-model="form.icon_file" :preview="iconPreview" style="width:120px"
                            @optimized="(file) => (form.icon_file = file)" />
                                </a-col>
                            <a-col :lg="12">
                        <div class="text-gray-400">OR</div>

                        <a-input v-model:value="form.icon_url" placeholder="https://example.com/icon.png" />
                         </a-col>

                     </a-row>
                    
                    </a-form-item>
                </a-col>

                
           
                                    <a-col :lg="12">

                <a-form-item label="Slug" required :help="form.errors.slug"
                    :validate-status="form.errors.slug ? 'error' : ''">
                    <a-input v-model:value="form.slug" placeholder="e.g. aba-pay" />
                </a-form-item>
                </a-col>


         <a-col :lg="12">
                <a-form-item label="Status">
               
<!-- 
                             <a-switch  v-model:checked="form.status === 'active'"
                       /> -->
                      
                                      
                    <a-switch v-model:checked="form.status" checked-children="ប្រើ"
                           class="square-switch"    un-checked-children="ផុត" />



                </a-form-item>
                </a-col>
                </a-row>


            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>
<style scoped>
/* ធ្វើឱ្យតួ Switch ខាងក្រៅទៅជាការ៉េ */
:deep(.ant-switch) {
    border-radius: 0px !important; /* ដូរទៅ 0px បើចង់បានការ៉េកែង ៩០ ដឺក្រេ */
}

/* ធ្វើឱ្យកូនប៊ូតុងពណ៌សខាងក្នុងទៅជាការ៉េដូចគ្នា */
:deep(.ant-switch .ant-switch-handle::before) {
    border-radius: 0px !important;
    
}
</style>

<script setup>
    import { ref } from 'vue'
    import { useForm, router } from '@inertiajs/vue3'
    import { message } from 'ant-design-vue'

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import ImageUploader from '@/Pages/ImageUploader.vue'

    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'

    const props = defineProps({
        methods: Array,
    })

    const modalOpen = ref(false)
    const isEdit = ref(false)
    const editId = ref(null)
    const iconPreview = ref(null)

    const form = useForm({
        name: '',
        slug: '',
        icon_url: '',
        icon_file: null,
        status: true,
        description: '',
    })

    const generateSlug = () => {
        if (!isEdit.value) {
            form.slug = form.name
                .toLowerCase()
                .replace(/ /g, '-')
                .replace(/[^\w-]+/g, '')
        }
    }

    const toggleStatus = (record, checked) => {
        router.patch(
            route('payment-methods.update-status', record.id),
            { status: checked },
            {
                preserveScroll: true,
                onSuccess: () => message.success('Status updated'),
                onError: () => message.error('Failed to update status'),
            }
        )
    }


    const openCreate = () => {
        isEdit.value = false
        editId.value = null
        form.reset()
        form.clearErrors()
        modalOpen.value = true
    }

    const openEdit = (item) => {
        isEdit.value = true
        editId.value = item.id
        form.clearErrors()

        form.name = item.name
        form.slug = item.slug
        form.icon_url = item.icon
        form.icon_file = null
        iconPreview.value = item.icon

        modalOpen.value = true
    }

    const handleSubmit = () => {
        const url = isEdit.value
            ? route('payment-methods.update', editId.value)
            : route('payment-methods.store')

        if (isEdit.value) {
            form.transform(data => ({
                ...data,
                _method: 'PUT',
            })).post(url, {
                onSuccess: () => {
                    modalOpen.value = false
                    message.success('Updated successfully')
                },
            })
        } else {
            form.post(url, {
                onSuccess: () => {
                    modalOpen.value = false
                    message.success('Created successfully')
                    form.reset()
                },
            })
        }
    }

    const deleteItem = (id) => {
        router.delete(route('payment-methods.destroy', id), {
            onSuccess: () => message.success('Deleted successfully'),
        })
    }
</script>
