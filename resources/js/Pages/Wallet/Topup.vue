<template>
    <a-card :bordered="false" class="shadow-sm rounded-2xl">
        <a-row justify="center" :gutter="[24, 24]">

            <a-col :xs="24" :lg="12">
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-700 mb-4">{{ $t('select_amount') }}</h3>

                    <a-row :gutter="[12, 12]">
                        <a-col :span="8" v-for="v in quickAmounts" :key="v">
                            <a-button block size="large" :type="amount === v ? 'primary' : 'default'"
                                class="rounded-lg font-medium" @click="selectAmount(v)">
                                ${{ v }}
                            </a-button>
                        </a-col>
                    </a-row>

                    <div class="mt-6">
                        <label class="text-gray-500 text-sm mb-1 block">{{ $t('custom_amount') }}</label>
                        <a-input-number v-model:value="amount" :min="0.1" step="0.1" size="large" style="width: 100%;"
                            prefix="$" :placeholder="$t('ph_enter_amount')" />
                    </div>

                    <a-button type="primary" block size="large"
                        class="mt-6 h-12 text-lg rounded-xl shadow-lg shadow-blue-500/30" :loading="topup.loading"
                        @click="openDepositModal">
                        {{ $t('top_up_wallet') }}
                    </a-button>
                </div>
            </a-col>

            <a-col :xs="24" :lg="12">
                <div class="h-full border-l-0 lg:border-l border-gray-100 lg:pl-6">
                    <Transactions />
                </div>
            </a-col>
        </a-row>
    </a-card>

    <a-drawer v-model:open="topup.modal" :footer="null" :closable="false" :maskClosable="false" centered
     width="min(100vw, 500px)"
        destroyOnClose>
        <div class="p-4 text-center">

            <div v-if="topup.loading" class="py-10">
                <a-spin size="large" />
                <p class="mt-4 text-gray-500">{{ $t('msg_creating_payment') }}</p>
            </div>

            <template v-else>
                <h3 class="text-lg font-bold mb-4">{{ $t('scan_to_pay') }}</h3>

                <div class="flex justify-center mb-6">
                    <KhqrQrBox :value="topup.qr.string" :amount="amount" currency="USD"
                        :statusRender="customStatusRender" :onRefresh="refreshQr" />
                </div>

                <transition name="fade">
                    <div v-if="topup.qr.paid" class="mb-4">
                        <a-alert :message="$t('msg_payment_success')" type="success" show-icon class="rounded-lg" />
                    </div>
                </transition>

                <transition name="fade">
                    <div v-if="topup.qr.status === 'expired'" class="mb-4">
                        <a-alert :message="$t('msg_qr_expired')" type="error" show-icon class="rounded-lg" />
                    </div>
                </transition>

                <div v-if="topup.qr.deadline && topup.qr.status !== 'expired' && !topup.qr.paid" class="mb-4">
                    <a-statistic-countdown :title="$t('expires_in')" :value="topup.qr.deadline" format="mm:ss"
                        @finish="onCountdownFinish"
                        valueStyle="font-size: 1.2rem; font-weight: bold; color: #ef4444;" />
                </div>

                <div class="flex flex-col gap-3 mt-6">
                    <a-button v-if="topup.qr.status !== 'expired' && !topup.qr.paid" type="primary" ghost block
                        size="large" @click="startCheckStatus">
                        {{ $t('check_payment_status') }}
                    </a-button>

                    <a-button block size="large" danger type="text" @click="cancelTopup">
                        {{ topup.qr.paid ? $t('close') : $t('cancel_transaction') }}
                    </a-button>
                </div>

                <p class="text-xs text-gray-400 mt-4 select-all">{{ $t('reference') }}: {{ topup.qr.md5 }}</p>
            </template>
        </div>
    </a-drawer>
</template>

<script setup>
    import { ref, reactive, h, onUnmounted } from "vue"
    import { useI18n } from "vue-i18n"
    const { t } = useI18n()
    import axios from "axios"
    import { message } from "ant-design-vue" // 🔥 Use Ant Message for better UX
    import KhqrQrBox from "@/Pages/components/khqr/KhqrQrBox.vue"
    import Transactions from "./showMyTransactions.vue"

    const emit = defineEmits(["success"])

    /* =========================
       STATE MANAGEMENT
    ========================= */
    const quickAmounts = [1, 2, 5, 10, 20, 50]
    const amount = ref(1)
    let intervalId = null

    const topup = reactive({
        modal: false,
        loading: false,
        qr: {
            string: null,
            md5: null,
            status: "active", // active | expired | success
            paid: false,
            deadline: null
        }
    })

    /* =========================
       CORE FUNCTIONS
    ========================= */
    function selectAmount(val) {
        amount.value = val
    }

    async function openDepositModal() {
        stopChecking()
        resetTopupState()

        topup.modal = true
        topup.loading = true

        try {
            const { data } = await axios.get("/wallet/topup", {
                params: { amount: amount.value }
            })

            // 1. Sync Amount from Server (In case cached QR returned)
            if (data.amount) {
                amount.value = parseFloat(data.amount)
            }

            // 2. Setup QR Data
            topup.qr.string = data.qr_string || data.qr?.qr_string
            topup.qr.md5 = data.md5 || data.qr?.md5_signature

            // 3. Smart Deadline Calculation
            const serverExpiresAt = data.expires_at || data.qr?.expires_at
            let deadlineTime = serverExpiresAt
                ? new Date(serverExpiresAt).getTime()
                : Date.now() + (5 * 60 * 1000) // Default 5 mins

            // Check if already expired based on server time
            if (deadlineTime <= Date.now()) {
                topup.qr.status = "expired"
                topup.qr.deadline = null
            } else {
                topup.qr.deadline = deadlineTime
                // Only start checking if NOT expired
                startCheckStatus()
            }

        } catch (e) {
            console.error(e)
            message.error(e.response?.data?.message || t('msg_op_failed'))
            topup.modal = false
        } finally {
            topup.loading = false
        }
    }

    function refreshQr() {
        openDepositModal()
    }

    /* =========================
       POLLING & STATUS
    ========================= */
    function startCheckStatus() {
        if (!topup.qr.md5 || topup.qr.status === 'expired') return
        stopChecking()

        intervalId = setInterval(async () => {
            try {
                const { data } = await axios.get(`/wallet/topup/check/${topup.qr.md5}`)

                if (data.status === "success") {
                    handleSuccess()
                } else if (data.status === "expired") {
                    topup.qr.status = "expired"
                    stopChecking()
                }
            } catch (error) {
                console.warn("Check status failed silently")
            }
        }, 2500)
    }

    function handleSuccess() {
        topup.qr.paid = true
        topup.qr.status = "success"
        topup.qr.deadline = null
        stopChecking()

        emit("success", amount.value)
        message.success(t('msg_wallet_updated'))

        // Auto close after 1.5 seconds
        setTimeout(() => {
            topup.modal = false
        }, 1500)
    }

    function onCountdownFinish() {
        if (!topup.qr.paid) {
            topup.qr.status = "expired"
            stopChecking()
        }
    }

    /* =========================
       CLEANUP & CANCEL
    ========================= */
    async function cancelTopup() {
        stopChecking()

        // If user closes a PAID modal, just close it
        if (topup.qr.paid) {
            topup.modal = false
            return
        }

        try {
            if (topup.qr.md5) {
                // Optional: Call backend to invalidate cache immediately
                await axios.post('/wallet/topup/cancel', { md5: topup.qr.md5 })
            }
        } catch (e) {
            // Ignore cancel errors
        } finally {
            topup.modal = false
            resetTopupState()
        }
    }

    function stopChecking() {
        if (intervalId) {
            clearInterval(intervalId)
            intervalId = null
        }
    }

    function resetTopupState() {
        topup.qr.string = null
        topup.qr.md5 = null
        topup.qr.status = "active"
        topup.qr.paid = false
        topup.qr.deadline = null
    }

    const customStatusRender = (info) => {
        if (info.status === "expired") {
            return h("div", [
                h("p", { class: "text-red-500 mb-2" }, t('msg_qr_has_expired')),
                h("a", { class: "text-blue-500 underline cursor-pointer", onClick: refreshQr }, t('click_to_refresh'))
            ])
        }
        return h("p", { class: "text-gray-400 animate-pulse" }, t('msg_waiting_payment'))
    }

    onUnmounted(() => {
        stopChecking()
    })
</script>

<style scoped>

    /* Optional: Transitions for smoother UI */
    .fade-enter-active,
    .fade-leave-active {
        transition: opacity 0.3s ease;
    }

    .fade-enter-from,
    .fade-leave-to {
        opacity: 0;
    }
</style>





