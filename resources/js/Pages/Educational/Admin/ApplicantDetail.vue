<script setup>
        import { ref, computed, h } from 'vue'; // 'h' is used to render the Input inside Modal
        import { useI18n } from 'vue-i18n';
        const { t } = useI18n();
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
            let title = t('confirm_action');
            let okType = 'primary';
            const requiresNote = ['rejected', 'pending'].includes(newStatus);

            // Configure Modal Text & Color
            if (newStatus === 'rejected') {
                title = t('reject_application');
                okType = 'danger';

            } else if (newStatus === 'pending') {
                title = t('request_changes');
                okType = 'default'; // Orange-ish usually handled by class, default is fine
            } else {
                title = t('verify_approve');
                okType = 'primary';
            }

            // Create Content (Simple text OR Text + Input)
            const modalContent = requiresNote
                ? h('div', {}, [
                    h('p', { class: 'mb-3 text-gray-600' },
                        newStatus === 'rejected'
                            ? t('msg_reject_reason')
                            : t('msg_pending_reason')),
                    h(Input.TextArea, {
                        rows: 3,
                        placeholder: t('ph_reason_placeholder'),
                        onChange: (e) => { noteValue = e.target.value; } // Capture input
                    })
                ])
                : t('confirm_delete'); // Or a generic confirm message


            // Show Modal
            Modal.confirm({
                title: title,
                icon: h(ExclamationCircleOutlined),
                content: modalContent,
                okText: t('ok'),
                okType: okType,
                cancelText: t('cancel'),
                onOk() {
                    // Validation: Must have note if rejected/action_required
                    if (requiresNote && !noteValue.trim()) {
                        message.error(t('msg_provide_reason'));
                        return Promise.reject(); // Keep modal open
                    }

                    // Submit to Backend
                    router.post(route('admin.applicants.update-status', props.applicant.id), {
                        status: newStatus,
                        note: noteValue // Send the note
                    }, {
                        onSuccess: () => message.success(t('msg_status_updated')),
                        onError: () => message.error(t('msg_status_failed'))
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
                title: t('delete_applicant'),
                icon: h(ExclamationCircleOutlined),
                content: t('delete_permanent_msg'),
                okText: t('delete_permanent'),
                okType: 'danger',
                cancelText: t('cancel'),
                onOk() {
                    router.delete(
                        route('admin.applicants.destroy', props.applicant.id),
                        {
                            onSuccess: () => {
                                message.success(t('msg_delete_success'));
                                router.visit(route('admin.applicants.index'));
                            },
                            onError: () => {
                                message.error(t('msg_op_failed'));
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
                                {{ $t('applicant_detail_title') }}
                            </a-typography-title>

                            <a-tag :color="statusColor">
                                {{ applicant.status?.replace('_', ' ') }}
                            </a-tag>
                        </a-space>

                        <a-typography-text type="secondary">
                            {{ $t('applicant_detail_subtitle') }}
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
                                    {{ $t('admin_note') }}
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
                                    {{ $t('verify_approve') }}
                                </a-button>

                                <a-button size="small"
                    
                                    @click="handleUpdateStatus('pending')">
                                    <template #icon>
                                        <ExclamationCircleOutlined />
                                    </template>
                                    {{ $t('request_changes') }}
                                </a-button>

                                <a-button type="primary" danger ghost size="small" @click="handleUpdateStatus('rejected')">
                                    <template #icon>
                                        <CloseCircleOutlined />
                                    </template>
                                    {{ $t('reject_application') }}
                                </a-button>
                            <a-button v-if="applicant.status === 'rejected'" danger size="small"
                                @click="handleDeleteApplicant">
                                <template #icon>
                                    <CloseCircleOutlined />
                                </template>
                                {{ $t('delete_applicant') }}
                            </a-button>
                                </a-flex>



                        </a-card>

                
                    </a-col>

                    <a-col :xs="24" :lg="17">
                        <a-card :bordered="false" class="shadow-sm rounded-xl" :tab-list="[
                            { key: 'personal', tab: $t('personal_info') },
                            { key: 'documents', tab: $t('student_documents') },
                            { key: 'program', tab: $t('education_info') },
                            { key: 'payment', tab: $t('payments') }
                        ]" :active-tab-key="activeTab" @tabChange="key => activeTab = key">

                    <div v-if="activeTab === 'personal'">
                            <a-card bordered>
                                    <!-- App No -->


                                        <a-typography>

                                            <p><b>{{ $t('app_no') }} :</b> <a-typography-text :copyable="{ tooltip: true }">                                                    {{ applicant.app_no || '................' }}
                                        </a-typography-text></p>

                                        <p><b>{{ $t('name_kh') }} :</b> <a-typography-text >                                                 
                                            {{ applicant.first_name || '................' }} {{ applicant.last_name || '................' }}
                                        </a-typography-text></p>

                                        <p><b>{{ $t('name_en') }} :</b> <a-typography-text >        
                                            {{ applicant.first_name_en || '................' }} {{ applicant.last_name_en || '................' }}
                                        </a-typography-text></p>

                                        <p><b>{{ $t('gender') }} :</b> <a-typography-text >       
                                            {{ applicant.gender || '................' }}
                                        </a-typography-text></p>

                                        <p><b>{{ $t('dob') }} :</b> <a-typography-text >       
                                            
                                            {{ applicant.dob || '................' }}
                                        </a-typography-text></p>

                                        <p><b>{{ $t('occupation') }} :</b> <a-typography-text >         {{ applicant.occupation || '................' }}
                                        </a-typography-text></p>
                                        <p><b>{{ $t('phone') }} :</b> <a-typography-text :copyable="{ tooltip: true }">         {{ applicant.phone || '................' }}
                                        </a-typography-text></p>
                                        <p><b>{{ $t('email') }} :</b> <a-typography-text >                                       {{ applicant.user?.email || applicant.email || '................' }}

                                        </a-typography-text></p>

                                        <p><b>{{ $t('high_school_finished') }} :</b> <a-typography-text >                                               {{ applicant.details?.high_school_name || '................' }}

                                        </a-typography-text></p>

                                        <p><b>{{ $t('high_school_year') }} :</b> <a-typography-text >        
                                            {{ applicant.details?.high_school_year || '................' }}
                                        </a-typography-text></p>

                                        <p><b>{{ $t('high_school_grade') }} :</b> <a-typography-text >         
                                            {{ applicant.details?.diploma_grade || '................' }}
                                        </a-typography-text></p>



                                        <a-typography>  
                                            <p><b>{{ $t('current_address') }} :</b> <a-typography-text >                              
                        {{ applicant.details?.current_address_detail || '................' }}
                                            </a-typography-text></p>
                                        </a-typography>


                                        <a-typography>  
                                            <p><b>{{ $t('place_of_birth') }} :</b> <a-typography-text >                              
                {{ applicant.details?.pob_address_detail || '................' }}
                                            </a-typography-text></p>
                                        </a-typography>






                                

                                    </a-typography>

                                    </a-card>


                              
                                        <a-row>
                                            <a-col :xs="24" :lg="12">
                                                     
      <a-card bordered size="small" :title="$t('father')">
                                        

                                                                                    
                                    <a-typography>  
                                        <p><b>{{ $t('father_name') }} :</b> <a-typography-text >                              
                                        {{ applicant.details?.father_first_name || '................' }}
                                        {{ applicant.details?.father_last_name || '................' }}
                                        <p><b>{{ $t('address') }} :</b> <a-typography-text >                              
                                        {{ applicant.details?.address || '................' }}
                                        </a-typography-text></p>
                                        <p><b>{{ $t('phone') }} :</b> <a-typography-text >                              
                                        {{ applicant.details?.phone || '................' }}
                                        </a-typography-text></p>
                                        <p><b>{{ $t('email') }} :</b> <a-typography-text >                              
                                        {{ applicant.details?.email || '................' }}
                                        </a-typography-text></p>
                                            
                                        </a-typography-text></p>
                                        <p><b>{{ $t('father_workplace') }} :</b> <a-typography-text >                              
                                        {{ applicant.details?.father_workplace || '................' }}
                                        </a-typography-text></p>



                                    
                        
                                    </a-typography>
                                                                        </a-card>

                                    
                                            </a-col>
                                            <a-col :xs="24" :lg="12">

                                                
      <a-card bordered size="small" :title="$t('mother')">


                                        <a-typography>  
                                

                                        <p><b>{{ $t('mother_name') }} :</b> <a-typography-text >                              
                                        {{ applicant.details?.mother_name || '................' }}
                                        {{ applicant.details?.mother_last_name || '................' }}
                                        </a-typography-text></p>
                                        <p><b>{{ $t('mother_workplace') }} :</b> <a-typography-text >                              
                                        {{ applicant.details?.mother_workplace || '................' }}
                                        </a-typography-text></p>
                                        <p><b>{{ $t('address') }} :</b> <a-typography-text >                              
                                        {{ applicant.details?.address || '................' }}
                                        </a-typography-text></p>
                                        <p><b>{{ $t('phone') }} :</b> <a-typography-text >                              
                                        {{ applicant.details?.phone || '................' }}
                                        </a-typography-text></p>
                                        <p><b>{{ $t('email') }} :</b> <a-typography-text >                              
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
                                    <a-card size="small" :title="$t('high_school_diploma')" class="text-center">
                                        <template v-if="applicant.details?.high_school_diploma_image">
                                            <a-image :src="getImageUrl(applicant.details.high_school_diploma_image)"
                                                style="max-height: 200px; object-fit: contain;" />
                                        </template>

                                        <a-empty v-else :description="$t('no_document')" />
                                    </a-card>
                                </a-col>

                                <!-- Identity Card -->
                                <a-col :xs="24" :md="12">
                                    <a-card size="small" :title="$t('id_card')" class="text-center">
                                        <template v-if="applicant.details?.identity_card_photo">
                                            <a-image :src="getImageUrl(applicant.details.identity_card_photo)"
                                                style="max-height: 200px; object-fit: contain;" />
                                        </template>

                                        <a-empty v-else :description="$t('no_document')" />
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
                                            {{ $t('shift') }}
                                        </a-typography-text>
                                        <br />
                                        <a-typography-text strong>
                                            {{ applicant.shift?.name_kh || applicant.shift?.name_en || '................' }}
                                        </a-typography-text>
                                    </a-col>

                                    <!-- Major & Degree -->
                                    <a-col :xs="24">
                                        <a-typography-text type="secondary">
                                            {{ $t('major_and_degree') }}
                                        </a-typography-text>
                                        <br />
                                        <a-typography-text>
                                            {{ applicant?.major_degree_level?.major?.name || $t('no_information') }}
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