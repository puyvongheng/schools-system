<template>
    <div class="avatar-table-wrapper">
        <a-badge 
            :dot="isOnline" 
            :status="isOnline ? 'processing' : 'default'" 
            :offset="badgeOffset"
            :count="!isOnline && lastSeenAt ? formattedTime : 0"
            :number-style="{ 
                backgroundColor: '#f5f5f5', 
                color: '#8c8c8c', 
                fontSize: '9px',
                padding: '0 4px',
                height: '16px',
                lineHeight: '16px',
                borderRadius: '8px',
                boxShadow: '0 0 0 1px #d9d9d9 inset',
                fontWeight: '600'
            }"
        >
            <a-image v-if="avatar" 
                :src="avatar.startsWith('http') ? avatar : `/storage/${avatar}`"
                fallback="/img/Load_failed.webp"
                :preview="{
                    src: avatar.startsWith('http') ? avatar : `/storage/${avatar}`
                }" 
                :width="size" :height="size" 
                :style="{ 
                    borderRadius: computedBorderRadius, 
                    objectFit: 'cover', 
                    aspectRatio: '1/1',
                    border: borderStyle,
                    padding: paddingStyle
                }"
            >
                <template #placeholder>
                    <a-avatar :size="size" :shape="shape" :style="fallbackStyle">
                        <template #icon>
                            {{ name?.charAt(0).toUpperCase() || fallbackChar }}
                        </template>
                    </a-avatar>
                </template>
            </a-image>

            <a-avatar v-else 
                :size="size" 
                :shape="shape"
                :style="[fallbackStyle, { border: borderStyle }]"
            >
                <template #icon>
                    {{ name?.charAt(0).toUpperCase() || fallbackChar }}
                </template>
            </a-avatar>
        </a-badge>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { theme } from 'ant-design-vue';
import dayjs from 'dayjs';
import relativeTime from 'dayjs/plugin/relativeTime';
import updateLocale from 'dayjs/plugin/updateLocale';

dayjs.extend(relativeTime);
dayjs.extend(updateLocale);

// Customizing relative time for short format
dayjs.updateLocale('en', {
    relativeTime: {
        future: "in %s",
        past: "%s",
        s: '1s',
        m: "1m",
        mm: "%dm",
        h: "1h",
        hh: "%dh",
        d: "1d",
        dd: "%dd",
        M: "1mo",
        MM: "%dmo",
        y: "1y",
        yy: "%dy"
    }
});

const props = defineProps({
    avatar: {
        type: String,
        default: null
    },
    name: {
        type: String,
        default: ''
    },
    firstName: {
        type: String,
        default: ''
    },
    size: {
        type: Number,
        default: 46
    },
    shape: {
        type: String,
        default: 'square'
    },
    borderRadius: {
        type: String,
        default: ''
    },
    fallbackChar: {
        type: String,
        default: 'U'
    },
    isOnline: {
        type: Boolean,
        default: false
    },
    onlineColor: {
        type: String,
        default: '#52c41a'
    },
    badgeOffset: {
        type: Array,
        default: () => [-5, 35]
    },
    lastSeenAt: {
        type: [String, Date],
        default: null
    }
})

const { useToken } = theme;
const { token } = useToken();

const computedBorderRadius = computed(() => {
    if (props.borderRadius) return props.borderRadius;
    if (props.shape === 'circle') return '50%';
    return `${token.value.borderRadius}px`;
});

const isRecent = computed(() => {
    if (!props.lastSeenAt || props.isOnline) return false;
    const diffInMinutes = dayjs().diff(dayjs(props.lastSeenAt), 'minute');
    return diffInMinutes < 60;
});

const borderStyle = computed(() => {
    if (props.isOnline) return `2px solid ${props.onlineColor}`;
    if (isRecent.value) return `2px solid #ff4d4f`;
    return 'none';
});

const paddingStyle = computed(() => {
    return (props.isOnline || isRecent.value) ? '2px' : '0';
});

const formattedTime = computed(() => {
    if (!props.lastSeenAt) return '';
    return dayjs(props.lastSeenAt).fromNow();
});

const fallbackStyle = computed(() => ({
    backgroundColor: props.name || props.firstName ? '#1890ff' : '#d9d9d9',
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'center',
    borderRadius: computedBorderRadius.value
}));
</script>

<style scoped>
.avatar-table-wrapper {
    display: flex;
    align-items: center;
    justify-content: center;
}
</style>
