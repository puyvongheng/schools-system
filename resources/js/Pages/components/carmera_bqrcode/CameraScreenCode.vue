    <script setup>
        import { ref, watch, onMounted, onUnmounted, nextTick } from "vue";
        import { message, Modal } from "ant-design-vue";
        import { Html5Qrcode, Html5QrcodeSupportedFormats } from "html5-qrcode";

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
        <a-modal v-model:open="isOpen" :footer="null" width="400px" centered>
            <div class="flex flex-col items-center">
                <div :id="scannerId" class="w-full rounded-lg border border-gray-300" style="height: 300px;"></div>
            </div>
        </a-modal>
    </template>

    <style scoped>
        #qr-scanner {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
    </style>
