<script setup>
import { Head, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import { 
    Button, 
    Typography, 
    Card, 
    Form, 
    Input, 
    Upload, 
    message, 
    Divider,
    Tag,
    Alert
} from 'ant-design-vue';
import { 
    ShopOutlined, 
    PlusOutlined, 
    UploadOutlined, 
    SaveOutlined,
    EditOutlined,
    GlobalOutlined,
    CheckCircleFilled,
    SafetyCertificateOutlined
} from '@ant-design/icons-vue';
import { ref, onMounted } from 'vue';

const { Title, Text, Paragraph } = Typography;

const props = defineProps({
    store: Object
});

const form = useForm({
    name: props.store?.name || '',
    description: props.store?.description || '',
    brand_color: props.store?.brand_color || '#4f46e5',
    logo_file: null,
    banner_file: null
});

const logoPreview = ref(props.store?.logo_url || null);
const bannerPreview = ref(props.store?.banner_url || null);

const handleLogoChange = (info) => {
    const file = info.fileList[0]?.originFileObj;
    if (file) {
        form.logo_file = file;
        logoPreview.value = URL.createObjectURL(file);
    }
};

const handleBannerChange = (info) => {
    const file = info.fileList[0]?.originFileObj;
    if (file) {
        form.banner_file = file;
        bannerPreview.value = URL.createObjectURL(file);
    }
};

const submit = () => {
    const routeName = props.store ? 'digital-marketplace.store.update' : 'digital-marketplace.store.setup';
    form.post(route(routeName), {
        forceFormData: true,
        onSuccess: () => {
            message.success(props.store ? 'Store updated successfully!' : 'Store created! Welcome seller.');
        }
    });
};
</script>

<template>
    <AuthenticatedLayout header-title="Store Management">
        <PageHeader title="🏪 Store Management">
            <template #subTitle>Customize your digital storefront and brand identity.</template>
            <template #extra>
                <Link v-if="store" :href="route('digital-marketplace.store.public', store.slug)" target="_blank">
                    <Button type="link" class="d-flex align-items-center gap-2">
                        <GlobalOutlined /> View Public Store
                    </Button>
                </Link>
            </template>
        </PageHeader>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="row g-4">
                    <!-- Left: Form -->
                    <div class="col-12 col-lg-7">
                        <Card class="border-0 shadow-sm rounded-4">
                            <Title :level="4" class="mb-4">{{ store ? 'Update Store Profile' : 'Setup Your Store' }}</Title>
                            
                            <Form layout="vertical">
                                <Form.Item label="Store Name" required :help="form.errors.name" :validate-status="form.errors.name ? 'error' : ''">
                                    <Input v-model:value="form.name" size="large" placeholder="e.g. Khmer Digital Hub" class="rounded-3" />
                                </Form.Item>

                                <Form.Item label="Store Description" :help="form.errors.description" :validate-status="form.errors.description ? 'error' : ''">
                                    <Input.TextArea v-model:value="form.description" :rows="4" placeholder="Describe what you sell..." class="rounded-3" />
                                </Form.Item>

                                <Form.Item label="Brand Color (Primary Accent)" :help="form.errors.brand_color">
                                    <div class="d-flex gap-3 align-items-center">
                                        <Input v-model:value="form.brand_color" type="color" class="p-1 h-10 w-20 border-0 rounded-3 cursor-pointer" />
                                        <Text type="secondary" class="small">This color will be used for your store's branding and badges.</Text>
                                    </div>
                                </Form.Item>

                                <Divider />

                                <div class="row">
                                    <div class="col-md-6">
                                        <Form.Item label="Store Logo (1:1)" :help="form.errors.logo_file">
                                            <Upload 
                                                :before-upload="() => false" 
                                                @change="handleLogoChange" 
                                                :max-count="1"
                                                accept="image/*"
                                            >
                                                <Button block class="rounded-3 h-auto py-3 border-dashed">
                                                    <UploadOutlined /> Upload Logo
                                                </Button>
                                            </Upload>
                                        </Form.Item>
                                    </div>
                                    <div class="col-md-6">
                                        <Form.Item label="Store Banner (16:9)" :help="form.errors.banner_file">
                                            <Upload 
                                                :before-upload="() => false" 
                                                @change="handleBannerChange" 
                                                :max-count="1"
                                                accept="image/*"
                                            >
                                                <Button block class="rounded-3 h-auto py-3 border-dashed">
                                                    <UploadOutlined /> Upload Banner
                                                </Button>
                                            </Upload>
                                        </Form.Item>
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <Button 
                                        type="primary" 
                                        size="large" 
                                        block 
                                        class="rounded-pill py-4 h-auto fw-bold shadow-sm"
                                        style="background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%); border: none;"
                                        @click="submit"
                                        :loading="form.processing"
                                    >
                                        <template #icon><SaveOutlined /></template>
                                        {{ store ? 'Update Store Settings' : 'Create My Store' }}
                                    </Button>
                                </div>
                            </Form>
                        </Card>

                        <div v-if="!store" class="mt-4">
                            <Alert 
                                type="info" 
                                show-icon 
                                message="Seller Requirements"
                                description="By creating a store, you agree to our seller policies. All digital content must be original or you must hold the rights to resell it."
                                class="rounded-4 border-0"
                            />
                        </div>
                    </div>

                    <!-- Right: Live Preview -->
                    <div class="col-12 col-lg-5">
                        <Title :level="5" class="text-muted mb-3 ps-2">LIVE PREVIEW</Title>
                        <Card class="preview-store-card border-0 shadow-lg overflow-hidden rounded-4">
                            <div class="preview-banner" :style="{ backgroundColor: form.brand_color }">
                                <img v-if="bannerPreview" :src="bannerPreview" class="banner-img" />
                                <div v-else class="banner-placeholder d-flex align-items-center justify-content-center">
                                    <ShopOutlined class="text-white op-2 fs-1" />
                                </div>
                            </div>
                            
                            <div class="preview-content px-4 pb-5 text-center">
                                <div class="preview-logo-wrapper">
                                    <img :src="logoPreview || '/placeholder-store.png'" class="preview-logo shadow-md" />
                                    <div v-if="store?.is_official" class="official-check">
                                        <SafetyCertificateOutlined />
                                    </div>
                                </div>
                                
                                <Title :level="3" class="mt-3 mb-1">{{ form.name || 'Store Name' }}</Title>
                                <div class="mb-3">
                                    <Tag :color="form.brand_color" class="rounded-pill px-3 border-0">Official Store</Tag>
                                </div>
                                <Paragraph class="text-muted small px-3 line-clamp-3">
                                    {{ form.description || 'Your store description will appear here...' }}
                                </Paragraph>
                                
                                <Divider class="my-4" />
                                
                                <div class="d-grid gap-2">
                                    <Button disabled class="rounded-pill border-dashed">Manage Products</Button>
                                    <Button disabled ghost type="primary" class="rounded-pill">Visit Store</Button>
                                </div>
                            </div>
                        </Card>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.preview-store-card {
    position: sticky;
    top: 2rem;
}

.preview-banner {
    height: 120px;
    position: relative;
    overflow: hidden;
}

.banner-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.banner-placeholder {
    height: 100%;
    opacity: 0.3;
}

.preview-logo-wrapper {
    position: relative;
    width: 100px;
    height: 100px;
    margin: -50px auto 0;
}

.preview-logo {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: white;
    padding: 5px;
    object-fit: cover;
}

.official-check {
    position: absolute;
    bottom: 0;
    right: 0;
    background: #4f46e5;
    color: white;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.9rem;
    border: 3px solid white;
}

.line-clamp-3 {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.cursor-pointer { cursor: pointer; }
.op-2 { opacity: 0.2; }
</style>






