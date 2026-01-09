<script setup>
    import { ref, computed, h } from 'vue'; // 'h' is used to render the Input inside Modal
    import { router, Link } from '@inertiajs/vue3';
    import { Modal, message, Input } from 'ant-design-vue'; // Import Input for the text area
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import {
        CheckCircleOutlined,
        CloseCircleOutlined,
        ExclamationCircleOutlined,
        ArrowLeftOutlined,
        MessageOutlined
    } from '@ant-design/icons-vue';
    import dayjs from 'dayjs';

    const props = defineProps({
        applicant: Object
    });

    const activeTab = ref('personal');

    // 1. Color Logic
    const statusColor = computed(() => {
        const s = props.applicant.status;
        if (s === 'verified' || s === 'admitted') return 'success';
        if (s === 'rejected') return 'error';
        if (s === 'pending') return 'warning';
        return 'processing';
    });

    // 2. Format Date
    const formatDate = (date) => date ? dayjs(date).format('DD-MMM-YYYY') : 'N/A';

    // 3. Handle Status Update with Reason Input
    const handleUpdateStatus = (newStatus) => {
        let noteValue = ''; // Variable to hold the input text
        let title = 'Confirm Action';
        let okType = 'primary';
        const requiresNote = ['rejected', 'pending'].includes(newStatus);

        // Configure Modal Text & Color
        if (newStatus === 'rejected') {
            title = 'Reject Application';
            okType = 'danger';

        } else if (newStatus === 'pending') {
            title = 'Request Changes';
            okType = 'default'; // Orange-ish usually handled by class, default is fine
        } else {
            title = 'Verify Application';
            okType = 'primary';
        }

        // Create Content (Simple text OR Text + Input)
        const modalContent = requiresNote
            ? h('div', {}, [
                h('p', { class: 'mb-3 text-gray-600' },
                    newStatus === 'rejected'
                        ? 'Please provide a reason for rejecting this application:'
                        : 'Please specify what information needs to be corrected:'),
                h(Input.TextArea, {
                    rows: 3,
                    placeholder: 'Enter reason or instructions here...',
                    onChange: (e) => { noteValue = e.target.value; } // Capture input
                })
            ])
            : `Are you sure you want to mark this applicant as ${newStatus}?`;


        // Show Modal
        Modal.confirm({
            title: title,
            icon: h(ExclamationCircleOutlined),
            content: modalContent,
            okText: 'Confirm',
            okType: okType,
            cancelText: 'Cancel',
            onOk() {
                // Validation: Must have note if rejected/action_required
                if (requiresNote && !noteValue.trim()) {
                    message.error('Please provide a reason/note!');
                    return Promise.reject(); // Keep modal open
                }

                // Submit to Backend
                router.post(route('admin.applicants.update-status', props.applicant.id), {
                    status: newStatus,
                    note: noteValue // Send the note
                }, {
                    onSuccess: () => message.success(`Status updated to ${newStatus}`),
                    onError: () => message.error('Failed to update status')
                });
            }
        });


    };
    const getImageUrl = (path) => {
        // ប្រសិនបើ path already starts with http / https, return directly
        if (!path) return ''
        if (path.startsWith('http://') || path.startsWith('https://')) {
            return path
        }

        // បើមិនមែន, assume stored in /storage
        return `/storage/${path}`
    }





    const handleDeleteApplicant = () => {

        Modal.confirm({
            title: 'Delete Rejected Applicant',
            icon: h(ExclamationCircleOutlined),
            content: 'This action will permanently delete this applicant and all related data. This cannot be undone.',
            okText: 'Delete',
            okType: 'danger',
            cancelText: 'Cancel',
            onOk() {
                router.delete(
                    route('admin.applicants.destroy', props.applicant.id),
                    {
                        onSuccess: () => {
                            message.success('Applicant deleted successfully');
                            router.visit(route('admin.applicants.index'));
                        },
                        onError: () => {
                            message.error('Failed to delete applicant');
                        }
                    }
                );
            }
        });

    };

</script>

<template>
    <AuthenticatedLayout>

            <div class="mb-6 flex items-center justify-between">


           <a-space :size="16" align="start">
                <Link :href="route('admin.applicants.index')">
                    <a-button shape="circle" size="large">
                        <template #icon>
                            <ArrowLeftOutlined />
                        </template>
                    </a-button>
                </Link>

                <a-space direction="vertical" :size="0">
                    <a-space align="center" :size="12">
                        <a-typography-title :level="2" style="margin: 0">
                            ពាក្យសុំចូលរៀនលំអិត
                        </a-typography-title>

                        <a-tag :color="statusColor" class="rounded-full font-bold px-4 py-1 text-sm uppercase">
                            {{ applicant.status?.replace('_', ' ') }}
                        </a-tag>
                    </a-space>

                    <a-typography-text type="secondary">
                        Application No: <span class="font-medium text-gray-700">{{ applicant.app_no }}</span>
                    </a-typography-text>
                </a-space>
            </a-space>
            

          
            </div>

            <a-row :gutter="24">

                <a-col :xs="24" :lg="7">
                    <a-card hoverable class="text-center shadow-sm mb-6 rounded-xl">

                        <div class="mb-4 flex justify-center">
                            <a-image :width="140"
                                class="rounded-full object-cover border-4 border-white shadow-md"
                                :src="applicant.photo ? `/storage/${applicant.photo}` : 'https://ui-avatars.com/api/?name=' + applicant.full_name_en"
                                fallback="/images/placeholder-user.png" />

                        </div>


                        <a-space direction="vertical" :size="0">
                                <a-typography-title :level="4" style="margin: 0">
                                    {{ applicant.full_name_en }}
                                </a-typography-title>

                                <a-typography-text type="secondary">
                                    {{ applicant.full_name_kh }}
                                </a-typography-text>

                                <div class="mt-2">
                                    <a-typography-text strong style="color: #2563eb">
                                        {{ applicant.major_degree_level?.name_en }}
                                    </a-typography-text>
                                </div>
                            </a-space>

                        <div v-if="applicant.note"
                            class="bg-yellow-50 border border-yellow-200 p-3 rounded text-left mb-4 text-sm text-yellow-800">
                            <div class="font-bold flex items-center gap-1 mb-1">
                                <MessageOutlined /> Admin Note:
                            </div>
                            {{ applicant.note }}
                        </div>

                        <a-divider dashed />

                            <a-flex wrap="wrap" gap="small" align="center">

                            <a-button type="primary" size="small"
                                @click="handleUpdateStatus('verified')">
                                <template #icon>
                                    <CheckCircleOutlined />
                                </template>
                                Verify / Approve
                            </a-button>

                            <a-button size="small"
                
                                @click="handleUpdateStatus('pending')">
                                <template #icon>
                                    <ExclamationCircleOutlined />
                                </template>
                                Request Changes
                            </a-button>

                            <a-button type="primary" danger ghost size="small" @click="handleUpdateStatus('rejected')">
                                <template #icon>
                                    <CloseCircleOutlined />
                                </template>
                                Reject Application
                            </a-button>
                        <a-button v-if="applicant.status === 'rejected'" danger size="small"
                            @click="handleDeleteApplicant">
                            <template #icon>
                                <CloseCircleOutlined />
                            </template>
                            Delete Applicant
                        </a-button>
                            </a-flex>



                    </a-card>

                    <a-card title="ព័ត៌មានទំនាក់ទំនង" size="small" :bordered="false" class="shadow-sm rounded-xl">
                        <a-descriptions :column="1" size="small">
                            <a-descriptions-item label="ទូរសព្ទ">
                                {{ applicant.phone || 'N/A' }}
                                {{ applicant.details?.emergency_phone || applicant.phone || 'N/A' }}
                            </a-descriptions-item>
                            <a-descriptions-item label="អ៊ីមែល">
                                {{ applicant.user?.email || applicant.email || 'N/A' }}
                            </a-descriptions-item>
                
                        </a-descriptions>
                    </a-card>
                </a-col>

                <a-col :xs="24" :lg="17">
                    <a-card :bordered="false" class="shadow-sm rounded-xl" :tab-list="[
                        { key: 'personal', tab: 'ព័ត៌មានផ្ទាល់ខ្លួន' },
                        { key: 'family', tab: 'អាណាព្យាបាល' },
                        { key: 'address', tab: 'អាសយដ្ឋាន' },
                        { key: 'documents', tab: 'ឯកសារ' },
                        { key: 'program', tab: 'កម្រិតការអប់រំ' },
                        { key: 'payment', tab: 'កាបង់ប្រាក់' }
                    ]" :active-tab-key="activeTab" @tabChange="key => activeTab = key">

                        <div v-if="activeTab === 'personal'">
                            <a-descriptions bordered :column="{ xs: 1, sm: 2 }">
                           <a-descriptions-item label="app_no">

                                {{ applicant.app_no
                                }}

                            </a-descriptions-item>


                            <a-descriptions-item label="ឈ្មោះ">

                                {{ applicant.first_name
                                }}- {{ applicant.last_name
                                }}


                            </a-descriptions-item>


                            <a-descriptions-item label="ឈ្មោះ latin">
                                {{ applicant.latin_first_name
                                }}-
                                {{ applicant.latin_last_name
                                }}


                            </a-descriptions-item>
                                <a-descriptions-item label="ភេទ">{{ applicant.gender }}</a-descriptions-item>
                           <a-descriptions-item label="job">{{ applicant.job }}</a-descriptions-item>
                                <a-descriptions-item label="ថ្ងៃកំណើត">{{ formatDate(applicant.dob)
                                    }}</a-descriptions-item>
                                <a-descriptions-item label="វិទ្យាល័យ   ">{{ applicant.details?.high_school_name || 'N/A'
                                    }}</a-descriptions-item>
                                <a-descriptions-item label="បាខុបឆ្នាំ">{{ applicant.details?.high_school_year ||
                                    'N/A'
                                    }}</a-descriptions-item>
                                <a-descriptions-item label="និទ្ទេស បាក់ឌុប">
                                    <a-tag color="blue">{{ applicant.details?.diploma_grade || 'N/A' }}</a-tag>
                                </a-descriptions-item>
                           <a-descriptions-item label="phone">
                                {{ applicant.phone || 'N/A' }}
                            </a-descriptions-item>
                            </a-descriptions>
                        </div>

                        <div v-else-if="activeTab === 'family'">
                            <a-divider orientation="left">ពុក </a-divider>
                            <a-descriptions size="small" :column="2">
                           <a-descriptions-item label="ឈ្មោះ">

                                {{ applicant.details?.father_first_name || 'N/A'
                                }}-
                                {{ applicant.details?.father_last_name || 'N/A'
                                }}

                            </a-descriptions-item>
                                <a-descriptions-item label="មុខរបរ">{{ applicant.details?.father_job || 'N/A'
                                    }}</a-descriptions-item>
                                <a-descriptions-item label="ទូរសព្ទ">{{ applicant.details?.father_phone || 'N/A'
                                    }}</a-descriptions-item>
                            </a-descriptions>

                            <a-divider orientation="left">ម្តាយ</a-divider>
                            <a-descriptions size="small" :column="2">
                           <a-descriptions-item label="ឈ្មោះ">
                                {{ applicant.details?.mother_first_name || 'N/A'
                                }}
                                {{ applicant.details?.mother_last_name || 'N/A'
                                }}

                            </a-descriptions-item>
                                <a-descriptions-item label="មុខរបរ">{{ applicant.details?.mother_job || 'N/A'
                                    }}</a-descriptions-item>
                                <a-descriptions-item label="ទូរសព្ទ">{{ applicant.details?.mother_phone || 'N/A'
                                    }}</a-descriptions-item>
                            </a-descriptions>
                        </div>

                        <div v-else-if="activeTab === 'address'">
                            <a-descriptions title="ទីកន្លែងកើត" bordered size="small" :column="1" class="mb-6">
                           <a-descriptions-item label="pob_village">
                                {{ applicant.details?.pob_village }}
                            </a-descriptions-item>
                            <a-descriptions-item label="pob_commune">
                                {{ applicant.details?.pob_commune }}
                            </a-descriptions-item> <a-descriptions-item label="pob_district">
                                {{ applicant.details?.pob_district }}
                            </a-descriptions-item> <a-descriptions-item label="pob_province">
                                {{ applicant.details?.pob_province }}
                            </a-descriptions-item>

                                <a-descriptions-item label="Detail">{{ applicant.details?.pob_address_detail || 'N/A'
                                    }}</a-descriptions-item>
                            </a-descriptions>

                            <a-descriptions title="ទីកន្លែងបច្ចុបន្ន" bordered size="small" :column="1">
                           <a-descriptions-item label="current_village">

                                {{ applicant.details?.current_village }}
                            </a-descriptions-item>
                            <a-descriptions-item label="current_commune">
                                {{ applicant.details?.current_commune }}

                            </a-descriptions-item>
                            <a-descriptions-item label="current_district">

                                {{ applicant.details?.current_district }}
                            </a-descriptions-item>
                            <a-descriptions-item label="current_province">
                                {{ applicant.details?.current_province }}
                            </a-descriptions-item>
                                <a-descriptions-item label="Detail">{{ applicant.details?.current_address_detail ||
                                    'N/A'
                                    }}</a-descriptions-item>
                            </a-descriptions>
                        </div>

                        <div v-else-if="activeTab === 'documents'">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                               <a-card size="small" title="សញ្ញាប័ណ្ណ" class="text-center">
                                    <div v-if="applicant.details?.high_school_diploma_image">
                                        <a-image :src="getImageUrl(applicant.details.high_school_diploma_image)"
                                            class="rounded-lg max-h-48 object-contain" />
                                    </div>
                                    <a-empty v-else description="គ្មាន" />
                                </a-card>

                                <a-card size="small" title="អតញាញប័ណ្ណ" class="text-center">
                                    <div v-if="applicant.details?.identity_card_photo">
                                        <a-image :src="getImageUrl(applicant.details.identity_card_photo)"
                                            class="rounded-lg max-h-48 object-contain" />
                                    </div>
                                    <a-empty v-else description="គ្មាន" />
                                </a-card>
                            </div>
                        </div>
                       <div v-else-if="activeTab === 'program'">
                            <a-descriptions bordered :column="1">

                                <a-descriptions-item label="Shift">
                                    {{ applicant.shift?.name_en || applicant.shift?.name_kh || 'N/A' }}
                                </a-descriptions-item>
                                <a-descriptions-item label="Major & Degree Level">
                                    {{ applicant?.major_degree_level?.major?.name || 'N/A' }} -
                                    {{ applicant?.major_degree_level?.degree_level?.name || 'N/A' }}
                                </a-descriptions-item>

                            </a-descriptions>
                        </div>

                        <div v-else-if="activeTab === 'payment'">
                            <div v-if="applicant.payment">
                                <a-alert message="Payment Submitted" type="success" show-icon class="mb-4" />
                                <a-descriptions bordered :column="1">
                                    <a-descriptions-item label="Amount">
                                        <span class="text-green-600 font-bold">${{ applicant.payment.amount }}</span>
                                    </a-descriptions-item>
                                    <a-descriptions-item label="Transaction ID">{{ applicant.payment.transaction_id
                                        }}</a-descriptions-item>
                                    <a-descriptions-item label="Method">{{ applicant.payment.payment_method || 'Bank   Transfer'
                                        }}</a-descriptions-item>
                                    <a-descriptions-item label="Receipt">
                                        <a-image width="150" :src="`/storage/${applicant.payment.receipt_image}`"
                                            class="rounded border" />
                                    </a-descriptions-item>
                                </a-descriptions>
                            </div>
                            <a-empty v-else description="No Payment Found" />
                        </div>

                    </a-card>
                </a-col>
            </a-row>

    </AuthenticatedLayout>
</template>