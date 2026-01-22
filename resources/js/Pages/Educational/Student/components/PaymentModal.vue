<template>
    <a-modal :open="open" :title="null" width="950px"   :confirm-loading="submitting"
    @ok="submitPayment"
     centered destroyOnClose
        class="modern-payment-modal" @cancel="$emit('update:open', false)">


        <a-spin :spinning="loading">
            <a-row :gutter="[32, 32]">
                <a-col :xs="24" :md="9">
                    <div  v-if="registerInfo">                
                    <a-space direction="vertical" size="small">
                            <a-space justify="space-between" style="width: 100%">
                                <a-typography-text type="secondary" >តម្លៃសរុប</a-typography-text>
                                <a-typography-text>
                                {{ formatCurrency(registerInfo.total_due) }}
                                </a-typography-text>
                            </a-space>

                            <a-space justify="space-between" style="width: 100%">
                                <a-typography-text type="secondary">ប្រាក់បានបង់</a-typography-text>
                                <a-typography-text>
                                {{ formatCurrency(registerInfo.total_paid) }}
                                </a-typography-text>
                            </a-space>

                            <a-space justify="space-between" style="width: 100%">
                                <a-typography-text type="secondary">នៅសល់សរុប</a-typography-text>
                                <a-typography-text strong>
                                {{ formatCurrency(registerInfo.remaining_balance) }}
                                </a-typography-text>
                            </a-space>
                        </a-space>

                        <br>


                            <a-space direction="vertical" size="small">
                                    <a-typography-text type="secondary">
                                        Outstanding Balance
                                    </a-typography-text>

                                    <a-typography-title :level="4" style="margin: 0">
                                        {{ formatCurrency(registerInfo.remaining_balance) }}
                                    </a-typography-title>

                                    <a-tag
                                        :color="registerInfo.remaining_balance > 0 ? 'error' : 'success'"
                                    >
                                        <template v-if="registerInfo.remaining_balance > 0">
                                        Unpaid
                                        </template>
                                        <template v-else>
                                        Fully Paid
                                        </template>
                                    </a-tag>

                            </a-space>

                      

                        <div class="circle-decoration"></div>
                    </div>
                </a-col>

                <a-col :xs="24" :md="15">
                    <a-form layout="vertical" class="payment-form">

                        <a-form-item label="Enter Amount to Pay" required>
                            <a-input-number v-model:value="form.amount_paid" class="amount-input" 
                              :min="minPaymentAmount"
                            :max="registerInfo?.remaining_balance"
                                :formatter="v => `$ ${v}`.replace(/\B(?=(\d{3})+(?!\d))/g, ',')"
                                :parser="v => v.replace(/\$\s?|(,*)/g, '')">
                                <template #prefix>
                                    <dollar-circle-outlined style="color: #bfbfbf" />
                                </template>
                            </a-input-number>





                            <div v-if="minPaymentAmount > 0.01" class="text-orange-500 text-xs mt-1">
                                <exclamation-circle-outlined />
                                ត្រូវបង់យ៉ាងតិច 50% ({{ formatCurrency(minPaymentAmount) }})
                            </div>
                        </a-form-item>


                        <a-form-item label="Select Payment Method" required>
                            
                            <div class="payment-methods-grid">
                                <div v-for="pm in paymentMethods" :key="pm.id" class="method-card"
                                    :class="{ 'active': form.payment_method === pm.slug }"
                                    @click="handleMethodChange(pm.slug, pm.id)">
                                    <div class="method-icon-wrapper">
                                        <img v-if="pm.icon" :src="pm.icon" class="method-icon" />
                                        <bank-outlined v-else class="default-icon" />
                                    </div>
                                    <span class="method-name">{{ pm.name }}</span>
                                    <div class="check-badge" v-if="form.payment_method === pm.slug">
                                        <check-outlined />
                                    </div>
                                </div>
                            </div>
                        </a-form-item>



                        <transition name="fade" mode="out-in">

                            <div v-if="form.payment_method === 'wallet'" key="wallet">
                            

                                <a-divider style="margin: 12px 0" />

                                <a-row :gutter="16">
                                    <a-col :span="12">
                                        <a-statistic title="Current Balance" :value="walletBalance" :precision="2">
                                            <template #prefix>$</template>
                                        </a-statistic>
                                    </a-col>
                                    <a-col :span="12" style="text-align: right">
                                        <a-statistic title="Remaining After Pay"
                                            :value="walletBalance - form.amount_paid" :precision="2"
                                            :valueStyle="{ color: (walletBalance - form.amount_paid) < 0 ? '#cf1322' : '#3f8600' }">
                                            <template #prefix>$</template>
                                        </a-statistic>
                                    </a-col>
                                </a-row>

                                <a-alert v-if="walletBalance < form.amount_paid" message="Insufficient Funds"
                                    description="Your wallet balance is not enough to pay this amount." type="error"
                                    show-icon class="mt-3" />




                                <ShowMyWallet :show-topup="false" @loaded="handleWalletLoaded" />
                            </div>

                            <div v-else-if="isBankOrQR" class="payment-details-box" key="qr">

                                <a-alert :message="`Scan ${getPaymentMethodName} QR to Pay`" type="info" show-icon
                                    class="mb-3" />

                              <a-row :gutter="[24, 24]" align="middle">

                                    <!-- QR CODE -->
                                    <a-col :xs="24" :md="12">

                                      <div class="d-flex justify-content-center align-items-center w-100">
                                            <div class="text-center">
                                                <img src="https://www.masskh.com/wp-content/uploads/2023/11/photo1700496472-568x800.jpeg"
                                                    alt="QR Code" class="img-fluid rounded" style="max-width: 260px;" />
                                            </div>
                                        </div>

                                    </a-col>

                                    <!-- UPLOAD RECEIPT -->
                                    <a-col :xs="24" :md="12">
                                       <div
                                            class="upload-section d-flex justify-content-center justify-content-md-start w-100">
                                            <div class="text-center text-md-start">

                                                <div class="label mb-2 fw-semibold">
                                                    Upload Transaction Receipt
                                                    <span class="text-danger">*</span>
                                                </div>

                                                <div
                                                    class="mb-2 d-flex justify-content-center justify-content-md-start">
                                                    <ImageUploader v-model="form.receipt_image" style="width: 200px;" />
                                                </div>

                                                <span class="text-muted small">
                                                    Supports: JPG, PNG
                                                </span>

                                            </div>
                                        </div>
                                    </a-col>

                                </a-row>

                                


                            </div>

                       
                            <div v-else-if="form.payment_method === 'cash'" class="payment-details-box text-center"
                                key="cash">
                                <div class="cash-icon-circle">
                                    <dollar-outlined />
                                </div>
                                <h3>Cash Collection</h3>
                                <p class="text-secondary">Please collect exactly <strong>{{
                                    formatCurrency(form.amount_paid) }}</strong> from
                                    the student.</p>
                            </div>


                        </transition>


                  
                        
                    </a-form>


                </a-col>
            </a-row>
        </a-spin>
    </a-modal>
</template>

<script setup>

    import ShowMyWallet from '@/Pages/Wallet/showMyWallet.vue'
    import { ref, reactive, computed, watch } from 'vue'
    import axios from 'axios'
    import { message } from 'ant-design-vue'
    import {
        WalletFilled,
        DollarCircleOutlined,
        BankOutlined,
        CheckOutlined,
        DollarOutlined
    } from '@ant-design/icons-vue'
    import ImageUploader from '@/Pages/ImageUploader.vue'

    // ✅ សូមបងដាក់រូប QR របស់បងនៅទីនេះ (ដាក់ក្នុង folder public/images/)
    const qrImages = {
        'bakong_khqr': '/images/bakong-qr.png',   // រូប Bakong
        'aba_pay': '/images/aba-qr.png',         // រូប ABA
        'acleda_qr': '/images/acleda-qr.png',    // រូប Acleda
        'default': 'https://upload.wikimedia.org/wikipedia/commons/d/d0/QR_code_for_mobile_English_Wikipedia.svg' // រូបបម្រុងទុក
    }

    const props = defineProps(['open', 'registerId'])
    const emit = defineEmits(['update:open', 'success'])

    // ✅ រក្សាទុក Balance របស់ Wallet នៅទីនេះ
    const walletBalance = ref(0)
    // Function ទទួលតម្លៃពី ShowMyWallet
    const handleWalletLoaded = (balance) => {
        walletBalance.value = Number(balance) || 0;
        console.log("Wallet Balance Loaded:", walletBalance.value);
    }

    const loading = ref(false)
    const submitting = ref(false)
    const registerInfo = ref(null)
    const paymentMethods = ref([])
    const form = reactive({
        amount_paid: 0,
        payment_method: '',

        receipt_image: null,
        payment_method_id:null,
    })

    const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val || 0)

    const isBankOrQR = computed(() => ['bakong-khqr', 'aba_pay', 'acleda_qr', 'bank_transfer'] .includes(form.payment_method))

    // ✅ Logic ដើម្បីចាប់យករូប QR តាម Method
    const getCurrentQRImage = computed(() => {
        return qrImages[form.payment_method] || qrImages['default']
    })

    const getPaymentMethodName = computed(() => {
        const method = paymentMethods.value.find(m => m.slug === form.payment_method)
        return method ? method.name : 'Bank'
    })

    const handleMethodChange = (slug,id) => {
        form.payment_method = slug,
        form.payment_method_id = id;
        if (!isBankOrQR.value) form.receipt_image = null
    }

    watch(() => props.open, async (newVal) => {
        if (newVal && props.registerId) {
            loading.value = true
            try {

                const [regRes, pmRes] = await Promise.all([
                    axios.get(`/students/register/${props.registerId}`),
                    axios.get('/api/payment-methods')
                ])

                registerInfo.value = regRes.data.data
                form.amount_paid = registerInfo.value.remaining_balance
                paymentMethods.value = pmRes.data

                // Auto select first method
                // Auto select first method properly
                if (paymentMethods.value.length) {
                    const firstMethod = paymentMethods.value[0];
                    form.payment_method = firstMethod.slug;
                    form.payment_method_id = firstMethod.id; // ✅ ដាក់ ID ដែរ
                }

            } catch (e) {
                console.error(e)
                message.error('Failed to load details')
            } finally {
                loading.value = false
            }
        }
    })

    // ... (Imports នៅដដែល)

    // ✅ បន្ថែម Logic គណនា 50%
    const minPaymentAmount = computed(() => {
        if (!registerInfo.value) return 0;

        const totalDue = parseFloat(registerInfo.value.total_due);
        const totalPaid = parseFloat(registerInfo.value.total_paid);
        const fiftyPercent = totalDue * 0.50; // ៥០% នៃតម្លៃសរុប

        // ករណី ១: បើសិនជាបង់រួចរាល់ហើយ តិចជាង ៥០%
        if (totalPaid < fiftyPercent) {
            // ត្រូវបង់បន្ថែមប៉ុន្មានទៀត ទើបគ្រប់ ៥០%?
            // ឧទាហរណ៍: តម្លៃ ១០០, បង់ហើយ ១០ (នៅខ្វះ ៤០ ទៀតទើបបាន ៥០%)
            const amountToReach50 = fiftyPercent - totalPaid;

            // ប្រសិនបើទឹកប្រាក់ដែលនៅសល់ (Remaining) តិចជាង ៥០% (ករណីកម្រ) យក Remaining
            return Math.min(amountToReach50, parseFloat(registerInfo.value.remaining_balance));
        }

        // ករណី ២: បើបង់លើស ៥០% ហើយ អនុញ្ញាតឱ្យបង់ចាប់ពី 0.01
        return 0.01;
    });


    const submitPayment = async () => {
        if (!props.registerId) return message.error("Register ID is missing")

        if (!form.payment_method_id) return message.error("payment_method_idis missing")

        
        if (form.amount_paid <= 0) return message.warning('Amount > 0 required')

        // ✅ Validation សម្រាប់ Wallet
        if (form.payment_method === 'wallet') {
            if (walletBalance.value < form.amount_paid) {
                return message.error('Insufficient wallet balance!');
            }
        }

        // ✅ ត្រួតពិនិត្យថាបាន Upload រូបវិក្កយបត្រឬនៅ
        if (isBankOrQR.value && !form.receipt_image) return message.warning('Please upload the payment receipt!')
        submitting.value = true

        try {
            const formData = new FormData()
            formData.append('student_register_id', props.registerId)
            formData.append('amount_paid', form.amount_paid)
            formData.append('payment_method', form.payment_method)
            formData.append('payment_method_id', form.payment_method_id)



            if (form.receipt_image) {
                formData.append('receipt_image', form.receipt_image)
            }


            const res = await axios.post('/students/pay', formData)

            if (res.data.success) {
                message.success('Payment Successful!')
                emit('success')
                emit('update:open', false)
            }

        } catch (e) {
            if (e.response?.data?.errors) {
                const firstError = Object.values(e.response.data.errors)[0][0]
                message.error(firstError)
            } else {
                message.error(e.response?.data?.message || 'Payment failed')
            }
        } finally {
            submitting.value = false
        }
    }

</script>

<style scoped>

    /* Variables */
    .modern-payment-modal {
        --primary-color: #1890ff;
        --bg-gradient: linear-gradient(135deg, #1890ff 0%, #0050b3 100%);
    }

    .modal-header {
        display: flex;
        align-items: center;
        gap: 16px;
        margin-bottom: 24px;
    }

    .modal-header .header-icon {
        width: 48px;
        height: 48px;
        background: #e6f7ff;
        color: var(--primary-color, #1890ff);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }

    .modal-header h2 {
        font-weight: 700;
        font-size: 20px;
    }


    /* Summary Card */
    .summary-card {
        background: linear-gradient(135deg, #1890ff 0%, #0050b3 100%);
        border-radius: 1px;
        padding: 24px;
        position: relative;
        overflow: hidden;
        height: 100%;
        min-height: 350px;
        box-shadow: 0 10px 20px rgba(24, 144, 255, 0.2);
    }

    .summary-card .invoice-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1px;
        opacity: 0.8;
    }

    .summary-card .info-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 12px;
        font-size: 15px;
    }

    .summary-card .info-row .value {
        font-weight: 600;
        font-family: 'Roboto Mono', monospace;
    }

    .summary-card .balance-section {
        margin-top: 24px;
    }

    .summary-card .balance-section .label {
        display: block;
        font-size: 13px;
        opacity: 0.8;
    }

    .summary-card .balance-section .balance-amount {
        font-size: 32px;
        font-weight: 800;
        line-height: 1.2;
    }

    .summary-card .circle-decoration {
        position: absolute;
        bottom: -50px;
        right: -50px;
        width: 200px;
        height: 200px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
    }

    /* Form Styles */
    .amount-input {
        width: 100%;
        border-radius: 8px;
        font-size: 18px;
        font-weight: 600;
    }

    .amount-input :deep(.ant-input-number-input) {
        height: 48px;
        line-height: 48px;
        font-size: large;
    }

    .payment-methods-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
        gap: 12px;
    }

    .method-card {
        border: 1px solid #f0f0f0;
        border-radius: 12px;
        padding: 16px;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
    }

    .method-card:hover {
        border-color: #1890ff;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    }

    .method-card.active {
        border-color: #1890ff;
        background: #f0f5ff;
    }

    .method-card.active .method-name {
        color: #1890ff;
        font-weight: 600;
    }

    .method-card .method-icon-wrapper {
        height: 32px;
        margin-bottom: 8px;
    }

    .method-card .method-icon-wrapper img,
    .method-card .method-icon-wrapper .default-icon {
        height: 100%;
        object-fit: contain;
    }

 
    .method-card .method-name {
        font-size: 12px;
        text-align: center;
    }

    .method-card .check-badge {
        position: absolute;
        top: 8px;
        right: 8px;
        color: #1890ff;
        font-size: 14px;
    }

    /* Payment Details Box */
    .payment-details-box {
        border-radius: 12px;
        padding: 20px;
        border: 1px dashed #d9d9d9;
        margin-top: 16px;
    }

    .qr-section {
        display: flex;
        gap: 24px;
        align-items: flex-start;
    }

    .qr-section .qr-frame {
        width: 140px;
        padding: 10px;
        background: white;
        border-radius: 8px;
        border: 1px solid #eee;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        flex-shrink: 0;
    }

    .qr-section .qr-frame img {
        width: 100%;
        height: auto;
        display: block;
    }

    .qr-section .upload-section {
        flex: 1;
    }

    .text-muted {
        font-size: 12px;
    }

    .cash-icon-circle {
        width: 64px;
        height: 64px;
        color: #52c41a;
        border-radius: 50%;
        margin: 0 auto 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 32px;
    }




    /* Mobile responsive adjustments */
    @media (max-width: 576px) {
        .qr-section {
            flex-direction: column;
            align-items: center;
        }

        .qr-section .qr-frame {
            width: 180px;
            margin-bottom: 16px;
        }

        .qr-section .upload-section {
            width: 100%;
        }
    }
</style>