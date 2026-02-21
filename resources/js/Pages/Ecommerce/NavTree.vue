<!-- NavTree.vue -->
<template>
    <li class="nav-tree-item">
        <!-- Parent Item (ដូចជា Accessories ឬ Gaming) -->
        <Link :href="`/category/${item.slug}`" class="item-link-header" @click="$emit('select', item)">
            <img v-if="item.icon" :src="`/storage/${item.icon}`" class="tree-icon" />
            <span v-else class="tree-dot">•</span>
            <span class="tree-name">{{ item.name }}</span>
        </Link>

        <!-- Children Container: ប្តូរមកជា Grid Row សម្រាប់កូនៗបន្តទៀត -->
        <ul v-if="item.children?.length" class="tree-grid-row">
            <NavTree v-for="child in item.children" :key="child.id" :item="child" @select="$emit('select', $event)" />
        </ul>
    </li>
</template>

<script setup>
    import { Link } from '@inertiajs/vue3';
    import { RightOutlined } from '@ant-design/icons-vue';
    defineProps(['item']);
</script>

<style scoped>
    .nav-tree-item {
        list-style: none;
        margin-bottom: 15px;
        /* ចន្លោះរវាងក្រុមនីមួយៗ */
    }

    /* រចនាប័ទ្មចំណងជើងក្រុម (Level 3 Header) */
    .item-link-header {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 5px 0;
        text-decoration: none;
        color: #1677ff;
        /* ពណ៌ចម្បងសម្រាប់ក្បាលជួរ */
        font-weight: 700;
        font-size: 13px;
        transition: 0.2s;
        border-bottom: 1px solid #f0f0f0;
        margin-bottom: 8px;
    }

    .item-link-header:hover {
        color: #4096ff;
    }

    /* ប្តូរការរចនាទៅជា Grid Row */
    .tree-grid-row {
        display: grid;
        /* បែងចែកជា ២ ជួរឈរ (Columns) ស្មើគ្នា */
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
        padding: 0;
        margin: 0;
    }

    /* រចនាប័ទ្មកូនៗដែលនៅក្នុង Grid (Level 4+) */
    :deep(.item-link-header) {
        border-bottom: none;
        margin-bottom: 0;
        color: #595959;
        font-weight: 500;
        font-size: 12px;
        padding: 4px 6px;
        border-radius: 4px;
    }

    :deep(.item-link-header:hover) {
        background: #e6f4ff;
        color: #1677ff;
    }

    .tree-icon {
        width: 18px;
        height: 18px;
        object-fit: cover;
        border-radius: 3px;
    }

    .tree-dot {
        color: #bfbfbf;
        font-size: 10px;
    }

    .tree-name {
        flex: 1;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* ប្រសិនបើមានជាន់បន្តទៀត (Level 5+) ឱ្យវាធ្លាក់មកក្រោមធម្មតាវិញដើម្បីកុំឱ្យតូចពេក */
    .tree-grid-row .tree-grid-row {
        grid-template-columns: 1fr;
        grid-column: span 2;
        padding-left: 10px;
    }
</style>
