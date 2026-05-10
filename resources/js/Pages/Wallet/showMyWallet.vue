<template>
    <!-- WALLET BALANCE CARD -->
    <div class="wallet-card ">
        <div class="card-backdrop"></div>
        <div class="card-content">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <p class="text-sm font-medium text-blue-200 tracking-wider uppercase">
                        {{ $t('wallet_balance') }}
                    </p>
                    <h2 class="balance-text">
                      $
                        {{ balance }}
                    </h2>
                </div>

                <!-- TOPUP BUTTON -->
                <a-button type="primary" size="large" class="rounded-xl" @click="openTopup">
                    + {{ $t('top_up') }}
                </a-button>


            </div>
            <div class="flex items-center justify-between">
                <span class="text-blue-100 text-sm">{{ $t('currency_usd') }}</span>
            </div>
        </div>
    </div>
   <br>
    <!-- TOP-UP COMPONENT -->
     <!-- <a-model>

    
    <Topup v-if="showTopup"  @success="refreshBalance" />
   </a-model> -->

   <a-drawer v-model:open="isTopupVisible" :footer="null" title="Top Up Wallet" width="min(100vw, 900px)" destroyOnClose>
        <Topup v-if="showTopup" @success="handleTopupSuccess" />
    </a-drawer>
    

</template>

<script setup>

    import { ref, onMounted } from "vue"
    import axios from "axios"
    import Topup from "./Topup.vue"

    const balance = ref("0.00")
    const isTopupVisible = ref(false) // 🔥 ថែមថ្មីសម្រាប់បើក/បិទ Modal
    // ✅ 1. Define Emits
    const emit = defineEmits(['loaded']);

    const props = defineProps({
        
        showTopup: {
            type: Boolean,
            default: true
        }

    })
    // 🔥 Function សម្រាប់បើក Modal (ដែលបងភ្លេច)
    function openTopup() {
        isTopupVisible.value = true;
    }

    // 🔥 Function ពេល Topup ជោគជ័យ
    function handleTopupSuccess() {
        isTopupVisible.value = false; // បិទ Modal
        refreshBalance(); // Load លុយឡើងវិញ
    }


    
    async function loadBalance() {
        try {
            const { data } = await axios.get("/wallet")
            const newBalance = parseFloat(data.wallet.balance).toFixed(2)
            // ✅ 2. បោះតម្លៃ Balance ទៅឱ្យ Parent ពេលបានទិន្នន័យ
            // ឧទាហរណ៍: res.data.balance គឺជាចំនួនលុយ

            animateValue(balance.value, newBalance)

            emit('loaded', parseFloat(data.wallet.balance).toFixed(2))

        } catch (err) {
            console.error("Failed to load wallet balance:", err)
        }
    }

    function refreshBalance() {
        loadBalance()
    }

    // Smooth number animation when balance updates
    function animateValue(start, end, duration = 800) {
        start = parseFloat(start)
        end = parseFloat(end)

        const range = end - start
        const startTime = performance.now()

        function update(time) {
            const progress = Math.min((time - startTime) / duration, 1)
            balance.value = (start + range * progress).toFixed(2)

            if (progress < 1) {
                requestAnimationFrame(update)
            }
        }
        requestAnimationFrame(update)
    }

    function easeOutExpo(x) {
        return x === 1 ? 1 : 1 - Math.pow(2, -10 * x)
    }

    onMounted(() => {
        loadBalance()
    })
</script>

<style scoped>
    .wallet-card {
        position: relative;
        border-radius: 24px;
        margin: 0px;
        overflow: hidden;
       border: 1px solid #1e40af;
   
    }

    .card-backdrop {
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg,
                #1e40af 0%,
                #3b82f6 30%,
                #60a5fa 60%,
                #93c5fd 100%);
        opacity: 0.5;
    }

    .card-backdrop::before {
        content: '';
        position: absolute;
        inset: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><defs><pattern id="grain" x="0" y="0" width="200" height="200" patternUnits="userSpaceOnUse"><circle cx="100" cy="100" r="1" fill="%23ffffff" opacity="0.07"/></pattern></defs><rect width="100%" height="100%" fill="url(%23grain)"/></svg>');
        mix-blend-mode: overlay;
    }

    .card-content {
        position: relative;
        padding: 32px;
        color: white;
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(12px);
        min-height: 180px;
        border-radius: 24px;
    }

    .balance-text {
        font-size: 3.5rem;
        font-weight: 800;
        line-height: 1;
        margin-top: 8px;
        background: linear-gradient(90deg, #ffffff 0%, #e0f2fe 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        letter-spacing: -2px;
    }

    .icon-bg {
        width: 70px;
        height: 70px;
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(10px);
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(255, 255, 255, 0.3);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
    }

    .chip {
        background: rgba(34, 197, 94, 0.3);
        color: #86efac;
        padding: 6px 14px;
        border-radius: 50px;
        font-size: 0.875rem;
        font-weight: 600;
        border: 1px solid rgba(34, 197, 94, 0.5);
        backdrop-filter: blur(10px);
    }

 

    /* Responsive */
    @media (max-width: 640px) {
        .card-content {
            padding: 24px;
        }

        .balance-text {
            font-size: 2.8rem;
        }
    }
</style>





