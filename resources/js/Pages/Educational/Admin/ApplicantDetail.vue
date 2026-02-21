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
                    <!-- Back button -->
                    <Link :href="route('admin.applicants.index')">
                        <a-button shape="circle" size="large">
                            <template #icon>
                                <ArrowLeftOutlined />
                            </template>
                        </a-button>
                    </Link>

                    <!-- Title + Status -->
                    <a-space direction="vertical" :size="4">
                        <a-space align="center" :size="12">
                            <a-typography-title :level="2" style="margin: 0">
                                ពាក្យសុំចូលរៀនលម្អិត
                            </a-typography-title>

                            <a-tag :color="statusColor">
                                {{ applicant.status?.replace('_', ' ') }}
                            </a-tag>
                        </a-space>

                        <a-typography-text type="secondary">
                            ព័ត៌មានលម្អិតអំពីការដាក់ពាក្យរបស់សិស្ស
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


                

                        <a-alert v-if="applicant.note" type="warning"  class="mb-4">
                                <template #message>
                                    កំណត់ចំណាំពីអ្នកគ្រប់គ្រង
                                </template>

                                <template #description>
                                    <p style="margin: 0; line-height: 1.6;">
                                        {{ applicant.note }}
                                    </p>
                                </template>
                            </a-alert>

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

                
                    </a-col>

                    <a-col :xs="24" :lg="17">
                        <a-card :bordered="false" class="shadow-sm rounded-xl" :tab-list="[
                            { key: 'personal', tab: 'ព័ត៌មានផ្ទាល់ខ្លួន' },
                            { key: 'documents', tab: 'ឯកសារ' },
                            { key: 'program', tab: 'កម្រិតការអប់រំ' },
                            { key: 'payment', tab: 'កាបង់ប្រាក់' }
                        ]" :active-tab-key="activeTab" @tabChange="key => activeTab = key">

                    <div v-if="activeTab === 'personal'">
                            <a-card bordered>
                                    <!-- App No -->


                                        <a-typography>

                                            <p><b>លេខពាក្យសុំ :</b> <a-typography-text :copyable="{ tooltip: true }">                                                    {{ applicant.app_no || '................' }}
                                        </a-typography-text></p>

                                        <p><b>ឈ្មោះជាខ្មែរ :</b> <a-typography-text >                                                 
                                            {{ applicant.first_name || '................' }} {{ applicant.last_name || '................' }}
                                        </a-typography-text></p>

                                        <p><b>ឈ្មោះជាអង់គ្លេស :</b> <a-typography-text >        
                                            {{ applicant.first_name_en || '................' }} {{ applicant.last_name_en || '................' }}
                                        </a-typography-text></p>

                                        <p><b>ភេទ :</b> <a-typography-text >       
                                            {{ applicant.gender || '................' }}
                                        </a-typography-text></p>

                                        <p><b>ថ្ងៃខែឆ្នាំកំណើត :</b> <a-typography-text >       
                                            
                                            {{ applicant.dob || '................' }}
                                        </a-typography-text></p>

                                        <p><b>មុខរបរ :</b> <a-typography-text >         {{ applicant.occupation || '................' }}
                                        </a-typography-text></p>
                                        <p><b>ទូរសព្ទ :</b> <a-typography-text :copyable="{ tooltip: true }">         {{ applicant.phone || '................' }}
                                        </a-typography-text></p>
                                        <p><b>អ៊ីមែល :</b> <a-typography-text >                                       {{ applicant.user?.email || applicant.email || '................' }}

                                        </a-typography-text></p>

                                        <p><b>វិទ្យាល័យដែលបានបញ្ចប់ :</b> <a-typography-text >                                               {{ applicant.details?.high_school_name || '................' }}

                                        </a-typography-text></p>

                                        <p><b>ឆ្នាំប្រឡងបាក់ឌុប :</b> <a-typography-text >        
                                            {{ applicant.details?.high_school_year || '................' }}
                                        </a-typography-text></p>

                                        <p><b>និទ្ទេសបាក់ឌុប :</b> <a-typography-text >         
                                            {{ applicant.details?.diploma_grade || '................' }}
                                        </a-typography-text></p>



                                        <a-typography>  
                                            <p><b>ទីលំនៅបច្ចុប្បន្ន :</b> <a-typography-text >                              
                        {{ applicant.details?.current_address_detail || '................' }}
                                            </a-typography-text></p>
                                        </a-typography>


                                        <a-typography>  
                                            <p><b>ទីកន្លែងកំណើត :</b> <a-typography-text >                              
                {{ applicant.details?.pob_address_detail || '................' }}
                                            </a-typography-text></p>
                                        </a-typography>






                                

                                    </a-typography>

                                    </a-card>


                              
                                        <a-row>
                                            <a-col :xs="24" :lg="12">
                                                     
      <a-card bordered size="small" title="ឪពុក">
                                        

                                                                                    
                                    <a-typography>  
                                        <p><b>ឈ្មោះឪពុក :</b> <a-typography-text >                              
                                        {{ applicant.details?.father_first_name || '................' }}
                                        {{ applicant.details?.father_last_name || '................' }}
                                        <p><b>អាសយដ្ឋាន :</b> <a-typography-text >                              
                                        {{ applicant.details?.address || '................' }}
                                        </a-typography-text></p>
                                        <p><b>ទូរសព្ទ :</b> <a-typography-text >                              
                                        {{ applicant.details?.phone || '................' }}
                                        </a-typography-text></p>
                                        <p><b>អ៊ីមែល :</b> <a-typography-text >                              
                                        {{ applicant.details?.email || '................' }}
                                        </a-typography-text></p>
                                            
                                        </a-typography-text></p>
                                        <p><b>ឪពុកធ្វើការនៅ :</b> <a-typography-text >                              
                                        {{ applicant.details?.father_workplace || '................' }}
                                        </a-typography-text></p>



                                    
                        
                                    </a-typography>
                                                                        </a-card>

                                    
                                            </a-col>
                                            <a-col :xs="24" :lg="12">

                                                
      <a-card bordered size="small" title="ម្តាយ">


                                        <a-typography>  
                                

                                        <p><b>ឈ្មោះម្ដាយ :</b> <a-typography-text >                              
                                        {{ applicant.details?.mother_name || '................' }}
                                        {{ applicant.details?.mother_last_name || '................' }}
                                        </a-typography-text></p>
                                        <p><b>ម្ដាយធ្វើការនៅ :</b> <a-typography-text >                              
                                        {{ applicant.details?.mother_workplace || '................' }}
                                        </a-typography-text></p>
                                        <p><b>អាសយដ្ឋាន :</b> <a-typography-text >                              
                                        {{ applicant.details?.address || '................' }}
                                        </a-typography-text></p>
                                        <p><b>ទូរសព្ទ :</b> <a-typography-text >                              
                                        {{ applicant.details?.phone || '................' }}
                                        </a-typography-text></p>
                                        <p><b>អ៊ីមែល :</b> <a-typography-text >                              
                                        {{ applicant.details?.email || '................' }}
                                        </a-typography-text></p>
                                

                                


                                    </a-typography>
                                    </a-card>

                                            

                                            </a-col>
                                        </a-row>




                        











                        </div>
            

        
                    <div v-else-if="activeTab === 'documents'">
                            <a-row :gutter="[16, 16]">
                                <!-- High School Diploma -->
                                <a-col :xs="24" :md="12">
                                    <a-card size="small" title="សញ្ញាបត្របាក់ឌុប" class="text-center">
                                        <template v-if="applicant.details?.high_school_diploma_image">
                                            <a-image :src="getImageUrl(applicant.details.high_school_diploma_image)"
                                                style="max-height: 200px; object-fit: contain;" />
                                        </template>

                                        <a-empty v-else description="មិនមានឯកសារ" />
                                    </a-card>
                                </a-col>

                                <!-- Identity Card -->
                                <a-col :xs="24" :md="12">
                                    <a-card size="small" title="អត្តសញ្ញាណប័ណ្ណ" class="text-center">
                                        <template v-if="applicant.details?.identity_card_photo">
                                            <a-image :src="getImageUrl(applicant.details.identity_card_photo)"
                                                style="max-height: 200px; object-fit: contain;" />
                                        </template>

                                        <a-empty v-else description="មិនមានឯកសារ" />
                                    </a-card>
                                </a-col>
                            </a-row>
                        </div>


                    <div v-else-if="activeTab === 'program'">
                            <a-card size="small">
                                <a-row :gutter="[16, 12]">
                                    <!-- Shift -->
                                    <a-col :xs="24">
                                        <a-typography-text type="secondary">
                                            វេនសិក្សា
                                        </a-typography-text>
                                        <br />
                                        <a-typography-text strong>
                                            {{ applicant.shift?.name_kh || applicant.shift?.name_en || '................' }}
                                        </a-typography-text>
                                    </a-col>

                                    <!-- Major & Degree -->
                                    <a-col :xs="24">
                                        <a-typography-text type="secondary">
                                            ជំនាញ និងកម្រិតសិក្សា
                                        </a-typography-text>
                                        <br />
                                        <a-typography-text>
                                            {{ applicant?.major_degree_level?.major?.name || 'មិនមានព័ត៌មាន' }}
                                            <span v-if="applicant?.major_degree_level?.degree_level?.name">
                                                —
                                                {{ applicant.major_degree_level.degree_level.name }}
                                            </span>
                                        </a-typography-text>
                                    </a-col>
                                </a-row>
                            </a-card>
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