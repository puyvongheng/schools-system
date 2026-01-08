<template>
    <div class="chat-input">
        <div v-if="activeChannel" class="chat-input-box">

            <!-- LEFT TOOL ICONS -->
            <div class="chat-tools">
                <a-upload :show-upload-list="false" accept="image/*" @change="onImage">
                    <PictureOutlined class="tool-icon" />
                </a-upload>

                <a-upload :show-upload-list="false" accept="video/*" @change="onVideo">
                    <VideoCameraOutlined class="tool-icon" />
                </a-upload>

                <SmileOutlined class="tool-icon" @click="$emit('openSticker')" />
            </div>

            <!-- IMAGE PREVIEW -->
            <div v-if="imagePreview" class="media-preview image-preview-box">
                <img :src="imageURL" class="preview-image" />

                <div class="preview-controls">
                    <a-button danger shape="circle" class="preview-btn" @click="cancelImage">✖</a-button>
                    <a-button type="primary" shape="circle" class="preview-btn" @click="sendImageFinal">➤</a-button>
                </div>
            </div>

            <!-- AUDIO PREVIEW UI -->
            <div v-else-if="audioPreview" class="media-preview audio-preview">
                <a-button type="text" shape="circle" class="preview-btn" @click="togglePlay">
                    {{ isPlaying ? "❚❚" : "▶" }}
                </a-button>

                <span class="preview-time">{{ previewTime }}</span>

                <a-button type="default" shape="circle" class="preview-btn" @click="continueRecording">⏺</a-button>
                <a-button danger shape="circle" type="primary" class="preview-btn" @click="cancelAudio">✖</a-button>
                <a-button type="primary" shape="circle" class="preview-btn" @click="sendAudioFinal">➤</a-button>
            </div>

            <!-- TEXT INPUT (shown only if not previewing media) -->
            <a-input v-else v-model:value="text" placeholder="Write a message..." size="large" class="flex-grow-1"
                @pressEnter="sendText" />

            <!-- RECORD / STOP BUTTON (only when not previewing media) -->
            <div v-if="!imagePreview && !audioPreview" class="voice-wrapper">
                <div v-if="isRecording" class="recording-box">● {{ recordTimer }}</div>

                <a-button v-if="!isRecording" shape="circle" size="large" @mousedown="startRecording"
                    @mouseup="stopRecording" @mouseleave="stopRecording">
                    <AudioOutlined class="voice-icon" />
                </a-button>

                <a-button v-if="isRecording" shape="circle" size="large" danger @click="stopRecording">
                    <StopOutlined class="stop-icon" />
                </a-button>
            </div>

            <!-- SEND TEXT -->
            <a-button v-if="!imagePreview && !audioPreview" type="primary" size="large" @click="sendText">
                <SendOutlined />
            </a-button>
        </div>

        <div v-else class="text-center text-muted small py-2">Select a chat to start messaging</div>
    </div>
</template>

<script setup>
    import { ref } from "vue";

    import {
        PictureOutlined,
        VideoCameraOutlined,
        SmileOutlined,
        AudioOutlined,
        StopOutlined,
        SendOutlined,
    } from "@ant-design/icons-vue";

    defineProps({
        activeChannel: Boolean,
    });

    const emit = defineEmits(["sendText", "sendImage", "sendVideo", "sendAudio", "openSticker"]);

    /* --------------------------
       TEXT MESSAGE
    --------------------------- */
    const text = ref("");

    function sendText() {
        if (!text.value.trim()) return;
        emit("sendText", text.value);
        text.value = "";
    }

    /* ----------------------------
       IMAGE / VIDEO UPLOAD + PREVIEW
    ----------------------------- */
    const imagePreview = ref(null); // File
    const imageURL = ref("");

    function onImage(info) {
        const f = info.file?.originFileObj ?? info.file;
        if (!f) return;

        // If user selects multiple times, revoke old URL
        if (imageURL.value) {
            try { URL.revokeObjectURL(imageURL.value); } catch (e) { }
            imageURL.value = "";
        }

        imagePreview.value = f;
        imageURL.value = URL.createObjectURL(f);
    }

    function cancelImage() {
        imagePreview.value = null;
        if (imageURL.value) {
            try { URL.revokeObjectURL(imageURL.value); } catch (e) { }
            imageURL.value = "";
        }
    }

    function sendImageFinal() {
        if (!imagePreview.value) return;
        emit("sendImage", imagePreview.value);
        // cleanup preview
        cancelImage();
    }

    /* VIDEO (no preview, just emit file) */
    function onVideo(info) {
        const f = info.file?.originFileObj ?? info.file;
        if (!f) return;
        emit("sendVideo", f);
    }

    /* ----------------------------
       AUDIO RECORDING LOGIC (continue + preview + merge)
    ----------------------------- */
    let recorder;
    let audioChunks = [];

    const isRecording = ref(false);
    const recordTimer = ref("00:00");

    const audioPreview = ref(null); // Blob
    const previewTime = ref("00:00");
    const isPlaying = ref(false);

    let allChunks = []; // store parts
    let timerInterval = null;
    let elapsedSeconds = 0;

    let audioURL = null;
    let audioPlayer = null;

    /* TIMER */
    function startTimer() {
        stopTimer();
        timerInterval = setInterval(() => {
            elapsedSeconds++;
            const m = String(Math.floor(elapsedSeconds / 60)).padStart(2, "0");
            const s = String(elapsedSeconds % 60).padStart(2, "0");
            recordTimer.value = `${m}:${s}`;
        }, 1000);
    }

    function stopTimer() {
        if (timerInterval) {
            clearInterval(timerInterval);
            timerInterval = null;
        }
    }

    /* START RECORDING: isContinue = true to resume */
    function startRecording(isContinue = false) {
        if (!isContinue) {
            allChunks = [];
            elapsedSeconds = 0;
            recordTimer.value = "00:00";
        }

        isRecording.value = true;
        audioChunks = [];

        startTimer();

        navigator.mediaDevices.getUserMedia({ audio: true })
            .then((stream) => {
                recorder = new MediaRecorder(stream);
                recorder.ondataavailable = (e) => {
                    if (e.data && e.data.size > 0) audioChunks.push(e.data);
                };
                recorder.start();
            })
            .catch((err) => {
                console.error("Microphone permission error:", err);
                isRecording.value = false;
                stopTimer();
            });
    }

    /* STOP RECORDING (save part, merge for preview) */
    function stopRecording() {
        if (!isRecording.value) return;

        isRecording.value = false;
        stopTimer();

        if (!recorder) {
            mergeChunks(); // fallback
            return;
        }

        recorder.onstop = () => {
            if (audioChunks.length > 0) {
                const part = new Blob(audioChunks, { type: "audio/webm" });
                allChunks.push(part);
            }
            audioChunks = [];
            mergeChunks();
        };

        try {
            recorder.stop();
        } catch (e) {
            // some browsers may throw
            audioChunks = [];
            mergeChunks();
        }
    }

    /* CONTINUE RECORDING (resume, do not reset existing parts) */
    function continueRecording() {
        // hide preview UI
        audioPreview.value = null;
        isPlaying.value = false;

        startRecording(true);
    }

    /* MERGE parts -> final blob + previewTime */
    function mergeChunks() {
        if (!allChunks.length) {
            audioPreview.value = null;
            previewTime.value = "00:00";
            return;
        }

        const finalBlob = new Blob(allChunks, { type: "audio/webm" });

        if (audioURL) {
            try { URL.revokeObjectURL(audioURL); } catch (e) { }
            audioURL = null;
        }

        audioURL = URL.createObjectURL(finalBlob);
        if (audioPlayer) {
            audioPlayer.pause();
            audioPlayer = null;
        }

        audioPlayer = new Audio(audioURL);
        audioPlayer.onloadedmetadata = () => {
            let dur = audioPlayer.duration;
            if (isNaN(dur) || dur === Infinity) dur = elapsedSeconds;
            previewTime.value = formatTime(Math.floor(dur));
        };

        audioPreview.value = finalBlob;
    }

    /* PLAY / PAUSE preview */
    function togglePlay() {
        if (!audioPlayer) return;
        if (!isPlaying.value) {
            audioPlayer.play();
            isPlaying.value = true;
            audioPlayer.onended = () => (isPlaying.value = false);
        } else {
            audioPlayer.pause();
            isPlaying.value = false;
        }
    }

    /* CANCEL audio preview (clear parts) */
    function cancelAudio() {
        audioPreview.value = null;
        isPlaying.value = false;
        allChunks = [];
        audioChunks = [];
        elapsedSeconds = 0;
        stopTimer();

        if (audioURL) {
            try { URL.revokeObjectURL(audioURL); } catch (e) { }
            audioURL = null;
        }
    }

    /* SEND audio blob to parent */
    function sendAudioFinal() {
        if (!audioPreview.value) return;
        emit("sendAudio", audioPreview.value);

        audioPreview.value = null;
        isPlaying.value = false;
        allChunks = [];
        elapsedSeconds = 0;

        if (audioURL) {
            try { URL.revokeObjectURL(audioURL); } catch (e) { }
            audioURL = null;
        }
    }

    /* FORMAT TIME */
    function formatTime(sec) {
        sec = Math.floor(sec);
        const m = String(Math.floor(sec / 60)).padStart(2, "0");
        const s = String(sec % 60).padStart(2, "0");
        return `${m}:${s}`;
    }
</script>

<style scoped>
    .chat-input {
        padding: 10px;
        border-top: 1px solid #eee;
    }

    .chat-input-box {
        display: flex;
        gap: 10px;
        align-items: center;
    }

    .chat-tools {
        display: flex;
        gap: 10px;
    }

    .tool-icon {
        font-size: 22px;
        cursor: pointer;
        color: #555;
    }

    .tool-icon:hover {
        color: #1677ff;
        transform: scale(1.1);
    }

    /* IMAGE PREVIEW */
    .media-preview {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px;
        border-radius: 10px;
    }

    .image-preview-box {
        padding: 6px 10px;
    }

    .preview-image {
        width: 64px;
        height: 64px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #ddd;
    }

    .preview-controls {
        display: flex;
        gap: 8px;
        align-items: center;
    }

    /* AUDIO PREVIEW */
    .audio-preview {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .preview-btn {
        width: 34px;
        height: 34px;
        font-size: 18px;
    }

    .preview-time {
        font-size: 14px;
        font-weight: bold;
    }

    /* RECORD TIMER */
    .recording-box {
        font-size: 14px;
        color: red;
        font-weight: bold;
        margin-right: 8px;
    }

    /* RECORD BUTTONS */
    .voice-wrapper {
        display: flex;
        align-items: center;
    }

    .voice-icon {
        font-size: 22px;
    }

    .stop-icon {
        font-size: 20px;
    }

    /* responsive adjustments */
    @media (max-width: 576px) {
        .preview-image {
            width: 48px;
            height: 48px;
        }
    }
</style>
