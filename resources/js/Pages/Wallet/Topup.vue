<template>
    <a-card>
        <!-- QUICK AMOUNTS -->
        <a-button v-for="v in quickAmounts" :key="v" style="width: 200px;" block size="large" class="m-4 amount-card"
            @click="selectAmount(v)" :style="amount == v
                ? selectedStyle
                : defaultStyle">
            ${{ v }}
        </a-button>

        <!-- CUSTOM AMOUNT -->
        <div class="m-4">
            <a-input-number v-model:value="amount" :min="0.1" step="0.1" size="large"
                placeholder="Enter custom amount" />
        </div>

        <!-- TOP-UP BUTTON -->
        <a-button type="primary" block size="large" @click="openDepositModal">
{{ $t('top_up_wallet') }}
        </a-button>
    </a-card>

    <!-- QR MODAL -->
    <a-modal v-model:open="depositModal" :footer="false" :closeIcon="false" :maskClosable="false" :keyboard="false"
        class="wallet-topup-modal" width="450px" centered>
        <div v-if="loadingQr" class="text-center p-4">
            <a-spin size="large" />
            <p class="mt-3">Generating QR...</p>
        </div>

        <template v-else>
            <div class="text-center">

                <!-- QR BOX -->
                <KhqrQrBox :value="qrString" :loading="loadingQr" :amount="amount" currency="USD" status="active"
                    :statusRender="customStatusRender" :onRefresh="refreshQr" />

                <!-- STATUS SUCCESS -->
                <a-alert v-if="status === 'PAID'" message="🎉 Payment Successful!" type="success" show-icon
                    class="mt-4" />

                <!-- EXPIRED -->
                <a-alert v-if="qrStatus === 'expired'" message="❌ QR Code Expired" type="error" show-icon
                    class="mt-4" />

                <!-- MD5 DEBUG -->
                <div class="mt-2 text-gray-600 text-sm">
                    <strong>MD5:</strong> {{ md5 }}
                </div>

                <!-- COUNTDOWN -->
                <a-statistic-countdown v-if="deadline" title="QR Expires In" :value="deadline" format="mm:ss"
                    @finish="onCountdownFinish" class="mt-3" />

                <!-- MANUAL CHECK BUTTON -->
                <a-button v-if="qrStatus !== 'expired'" type="primary" block class="mt-3"
                    @click="startCheckStatus(md5)">
                    Check Payment
                </a-button>
            </div>
        </template>
    </a-modal>

    <Transactions/>
</template>

<script setup>
    import Transactions from "./showMyTransactions.vue"


    import { ref, h, onUnmounted } from "vue"
    import axios from "axios"
    import KhqrQrBox from "@/Pages/components/khqr/KhqrQrBox.vue"

    const emit = defineEmits(["success"])
    const selectedStyle = {
        backgroundColor: "#2563EB",
        color: "white",
        borderColor: "#2563EB"
    }
    const defaultStyle = {
        backgroundColor: "#ffffff",
        color: "#333",
        borderColor: "#d1d5db"
    }

    /* =====================================================
       STATES
    ===================================================== */
    const quickAmounts = [0.1, 1, 2, 5, 10, 20]
    const amount = ref(1)

    const depositModal = ref(false)
    const qrString = ref(null)
    const md5 = ref(null)
    const status = ref(null)

    const loadingQr = ref(false)
    const qrStatus = ref("active")

    const deadline = ref(null)
    let intervalId = null


    function selectAmount(v) {
        amount.value = v
    }


    async function openDepositModal() {
        stopChecking()
        depositModal.value = true
        loadingQr.value = true
        qrStatus.value = "active"
        status.value = null
        try {
            const { data } = await axios.get("/wallet/topup", {
                params: { amount: amount.value }
            })
            qrString.value = data.qr?.qr_string || data.qr_string
            md5.value = data.md5 || data.qr?.md5_signature
            if (data.expires_at) {
                const expiresAt = new Date(data.expires_at).getTime()
                const now = Date.now()
                const remainingMs = expiresAt - now
                deadline.value = remainingMs > 0
                    ? Date.now() + remainingMs
                    : Date.now() + 1
            } else {
                deadline.value = Date.now() + 60000
            }

            loadingQr.value = false
            startCheckStatus(md5.value)

        } catch (err) {
            loadingQr.value = false
            alert("Failed to generate QR")
            console.error(err)
        }
    }

    /* =====================================================
       QR REFRESH
    ===================================================== */
    function refreshQr() {
        openDepositModal()
    }

    
    function startCheckStatus(md5Signature) {
        if (!md5Signature) return
        stopChecking()
        qrStatus.value = "active"
        intervalId = setInterval(async () => {
            if (qrStatus.value === "expired") return stopChecking()
            const { data } = await axios.get(`/wallet/topup/check/${md5Signature}`)
            qrStatus.value = data.status
            status.value = data.status === "success" ? "PAID" : data.status
            // Paid case
            if (status.value === "PAID") {
                deadline.value = null
                stopChecking()
                emit("success", amount.value)
                setTimeout(() => depositModal.value = false, 1000)
            }

        }, 2500)
    }

    /* =====================================================
       EXPIRE HANDLER
    ===================================================== */
    function onCountdownFinish() {
        if (status.value !== "PAID") {
            qrStatus.value = "expired"
            stopChecking()
        }
    }

    /* =====================================================
       STOP CHECKING
    ===================================================== */
    function stopChecking() {
        if (intervalId) {
            clearInterval(intervalId)
            intervalId = null
        }
    }

    onUnmounted(stopChecking)

    /* =====================================================
       CUSTOM STATUS RENDER
    ===================================================== */
    const customStatusRender = info => {
        if (info.status === "expired") {
            return h("div", [
                h("p", "QR expired"),
                h("a-button", { type: "link", onClick: info.onRefresh }, "Refresh")
            ])
        }

        if (info.status === "scanned") {
            return h("p", "Payment scanned…")
        }

        return h("p", "Waiting for payment…")
    }
</script>

<style scoped>

    .amount-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
    }
</style>
