    <script setup>
        import { ref, watch, onMounted, onUnmounted, nextTick } from "vue";
        import { message, Modal } from "ant-design-vue";
        import { Html5Qrcode, Html5QrcodeSupportedFormats } from "html5-qrcode";
        import { useI18n } from "vue-i18n";
        import Btn from "../buttons/Btn.vue";

        const { t } = useI18n();

        // Props
        const props = defineProps({
            visible: Boolean,
        });

        // Emits
        const emit = defineEmits(['close', 'scanned']);

        // Local state
        const isOpen = ref(props.visible);
        const scanner = ref(null);
        const scannerId = "qr-scanner";

        // Watch parent prop to open/close modal
        watch(() => props.visible, (val) => {
            isOpen.value = val;
            if (val) nextTick(startScanner);
        });

        // Watch local modal close to notify parent
        watch(isOpen, (val) => {
            if (!val) stopScanner().then(() => emit("close"));
        });

        // Start QR/barcode scanner
        const startScanner = async () => {
            try {
                if (scanner.value) return;

                scanner.value = new Html5Qrcode(scannerId);


                await scanner.value.start(
                    { facingMode: "environment" },
                    {
                        fps: 10,    // frames per second
                        qrbox: { width: 300, height: 150 }, // for barcode

                        // formatsToSupport: [
                        //     Html5QrcodeSupportedFormats.QR_CODE,        // QR code
                        //     Html5QrcodeSupportedFormats.CODE_128,       // Barcode type
                        //     Html5QrcodeSupportedFormats.EAN_13,         // Barcode type
                        //     Html5QrcodeSupportedFormats.UPC_A,          // Barcode type
                        //     // Add more if needed
                        // ],
                    },
                    (decodedText) => {
                        stopScanner();
                        message.success("Scanned: " + decodedText);

                        emit("scanned", decodedText); // send scanned value to parent

                        isOpen.value = false;
                    },
                    (errorMessage) => {
                        // optional: handle scan failure per frame
                    }
                );


          



            } catch (err) {
                message.error("Cannot access camera: " + (err?.message || err));
            }
        };

        // Stop scanner
        const stopScanner = async () => {
            if (scanner.value) {
                try {
                    await scanner.value.stop();
                    await scanner.value.clear();
                    scanner.value = null;
                } catch (err) {
                    console.warn("Failed to stop scanner:", err);
                }
            }
        };

        // Stop scanner when unmounting
        onUnmounted(() => stopScanner());
    </script>

    <template>
        <a-modal 
            v-model:open="isOpen" 
            :footer="null" 
            width="450px" 
            centered
            :title="t('scan_qr_barcode')"
            class="modern-scanner-modal"
        >
            <div class="flex flex-col items-center gap-6 py-4">
                <!-- Scanner Container -->
                <div class="relative w-full aspect-[4/3] rounded-2xl overflow-hidden border-4 border-slate-100 dark:border-slate-800 shadow-xl bg-antdark">
                    <div :id="scannerId" class="w-full h-full"></div>
                    
                    <!-- Scanner Animation Overlay -->
                    <div class="absolute inset-x-0 top-0 h-1 bg-indigo-500 shadow-[0_0_15px_rgba(99,102,241,0.8)] animate-scan-line z-10"></div>
                    
                    <!-- Corner Brackets -->
                    <div class="absolute inset-8 pointer-events-none border-2 border-indigo-500/30 rounded-xl">
                        <div class="absolute -top-1 -left-1 w-6 h-6 border-t-4 border-l-4 border-indigo-500 rounded-tl-lg"></div>
                        <div class="absolute -top-1 -right-1 w-6 h-6 border-t-4 border-r-4 border-indigo-500 rounded-tr-lg"></div>
                        <div class="absolute -bottom-1 -left-1 w-6 h-6 border-b-4 border-l-4 border-indigo-500 rounded-bl-lg"></div>
                        <div class="absolute -bottom-1 -right-1 w-6 h-6 border-b-4 border-r-4 border-indigo-500 rounded-br-lg"></div>
                    </div>
                </div>

                <p class="text-slate-500 text-sm font-medium">{{ t('align_code_within_frame') }}</p>

                <!-- Footer Actions -->
                <div class="w-full flex justify-end pt-4 border-t border-slate-100 dark:border-slate-800">
                    <Btn @click="isOpen = false" :text="t('cancel')" ghost />
                </div>
            </div>
        </a-modal>
    </template>

    <style scoped>
        :deep(#qr-scanner) {
            width: 100% !important;
            height: 100% !important;
            border: none !important;
        }
        :deep(#qr-scanner video) {
            object-fit: cover !important;
            width: 100% !important;
            height: 100% !important;
        }
        
        @keyframes scan-line {
            0% { top: 0; }
            100% { top: 100%; }
        }
        .animate-scan-line {
            animation: scan-line 2s linear infinite;
        }
    </style>






