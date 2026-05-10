<template>
    <AuthenticatedLayout header-title="Patients">
        <PageHeader title="🧑‍🤝‍🧑 Patients">
            <template #extra>
                <BtnCreate @click="openCreate">Register Patient</BtnCreate>
            </template>
        </PageHeader>


            <a-input-search v-model:value="search" placeholder="Search patient..." style="max-width:280px" class="mb-4" allow-clear />

            <a-table :data-source="filtered" row-key="id" :pagination="{ pageSize: 15 }">
                <a-table-column title="Name" data-index="full_name" sorter />
                <a-table-column title="Gender" data-index="gender">
                    <template #default="{ text }">
                        <a-tag :color="text === 'male' ? 'blue' : text === 'female' ? 'pink' : 'default'">{{ text }}</a-tag>
                    </template>
                </a-table-column>
                <a-table-column title="Phone" data-index="phone"><template #default="{ text }">{{ text ?? '—' }}</template></a-table-column>
                <a-table-column title="DOB" data-index="dob"><template #default="{ text }">{{ text ?? '—' }}</template></a-table-column>
                <a-table-column title="Appts" data-index="appointments_count" />
                <a-table-column title="Actions" :width="140">
                    <template #default="{ record }">
                        <a-space>
                            <Link :href="route('clinic.patients.show', record.id)">
                                <a-button size="small"><eye-outlined /></a-button>
                            </Link>
                            <BtnEdit size="small" @click="edit(record)" />
                            <a-popconfirm title="Delete patient?" ok-type="danger" @confirm="del(record.id)">
                                <BtnDelete size="small" />
                            </a-popconfirm>
                        </a-space>
                    </template>
                </a-table-column>
            </a-table>

        <a-modal v-model:open="showModal" :title="form.id ? 'Edit Patient' : 'Register Patient'" @ok="submit" :confirm-loading="processing">
            <a-form layout="vertical" class="mt-3">
                <a-form-item label="Full Name" required>
                    <a-input v-model:value="form.full_name" />
                </a-form-item>
                <div class="row g-3">
                    <div class="col-md-6">
                        <a-form-item label="Gender" required>
                            <a-select v-model:value="form.gender" style="width:100%">
                                <a-select-option value="male">Male</a-select-option>
                                <a-select-option value="female">Female</a-select-option>
                                <a-select-option value="other">Other</a-select-option>
                            </a-select>
                        </a-form-item>
                    </div>
                    <div class="col-md-6">
                        <a-form-item label="Phone">
                            <a-input v-model:value="form.phone" />
                        </a-form-item>
                    </div>
                </div>
                <a-form-item label="Date of Birth">
                    <a-input type="date" v-model:value="form.dob" />
                </a-form-item>
                <a-form-item label="Address">
                    <a-textarea v-model:value="form.address" :rows="2" />
                </a-form-item>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import { PlusOutlined, EyeOutlined, EditOutlined, DeleteOutlined } from '@ant-design/icons-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';

const props = defineProps(['patients']);
const search    = ref('');
const showModal = ref(false);
const processing = ref(false);
const form = reactive({ id: null, full_name: '', gender: 'male', phone: '', dob: '', address: '' });

const filtered  = computed(() => search.value ? props.patients.filter(p => p.full_name.toLowerCase().includes(search.value.toLowerCase())) : props.patients);
const resetForm = () => Object.assign(form, { id: null, full_name: '', gender: 'male', phone: '', dob: '', address: '' });
const openCreate= () => { resetForm(); showModal.value = true; };
const edit = (p) => { Object.assign(form, { id: p.id, full_name: p.full_name, gender: p.gender, phone: p.phone ?? '', dob: p.dob ?? '', address: p.address ?? '' }); showModal.value = true; };

const submit = () => {
    processing.value = true;
    const url    = form.id ? route('clinic.patients.update', form.id) : route('clinic.patients.store');
    const method = form.id ? 'put' : 'post';
    router[method](url, form, { onFinish: () => { processing.value = false; showModal.value = false; resetForm(); } });
};
const del = (id) => router.delete(route('clinic.patients.destroy', id));
</script>






