<template>
    <a-carousel 
        arrows 
        :autoplay="autoplay" 
        :autoplaySpeed="autoplaySpeed" 
        :effect="effect"
        :beforeChange="handleBeforeChange"
    >
        <template #prevArrow>
            <div class="custom-slick-arrow" style="left: 10px; z-index: 1">
                <left-circle-outlined />
            </div>
        </template>
        <template #nextArrow>
            <div class="custom-slick-arrow" style="right: 10px">
                <right-circle-outlined />
            </div>
        </template>
        
        <div v-for="(item, index) in items" :key="index">
            <slot  :item="item" :index="index" :isActive="activeIndex === index">

            </slot>
        </div>
    </a-carousel>
</template>

<script setup>
import { ref } from 'vue';
import { Carousel as ACarousel } from 'ant-design-vue';
import { LeftCircleOutlined, RightCircleOutlined } from '@ant-design/icons-vue';

const props = defineProps({
    items: {
        type: Array,
        required: true
    },
    autoplay: {
        type: Boolean,
        default: true
    },
    autoplaySpeed: {
        type: Number,
        default: 6000
    },
    effect: {
        type: String,
        default: 'fade'
    }
});

const activeIndex = ref(0);

const handleBeforeChange = (from, to) => {
    activeIndex.value = to;
};

defineExpose({
    activeIndex
});
</script>

<style scoped>
/* Ensure Carousel fills container height */
:deep(.ant-carousel),
:deep(.ant-carousel .slick-slider),
:deep(.ant-carousel .slick-list),
:deep(.ant-carousel .slick-track),
:deep(.ant-carousel .slick-slide > div) {
    height: 100%;
    width: 100%;
}

:deep(.ant-carousel .slick-slide) {
    overflow: hidden;
}

.ant-carousel :deep(.slick-arrow.custom-slick-arrow) {
    width: 25px;
    height: 25px;
    font-size: 25px;
    color: #fff;
    background-color: rgba(31, 45, 61, 0.11);
    transition: ease all 0.3s;
    opacity: 0.3;
    z-index: 1;
}
.ant-carousel :deep(.slick-arrow.custom-slick-arrow:before) {
    display: none;
}
.ant-carousel :deep(.slick-arrow.custom-slick-arrow:hover) {
    color: #fff;
    opacity: 0.5;
    background-color: rgba(31, 45, 61, 0.11);
}

.ant-carousel :deep(.slick-slide h3) {
    color: #fff;
}
</style>
