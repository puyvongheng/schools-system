<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { Card, TypographyTitle, TypographyText, Row, Col, Avatar, Button, Tag } from 'ant-design-vue'
import { UserOutlined, BookOutlined } from '@ant-design/icons-vue'

defineProps({
    user: Object,
    children: Array
})
</script>

<template>
    <Head title="ពុកមម្តាយ Dashboard" />

    <AuthenticatedLayout header-title="ពុកមម្តាយ Dashboard">
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                
                <!-- Welcome Section -->
                <Card :bordered="false" class="shadow-sm rounded-lg mb-6">
                    <Row align="middle" :gutter="16">
                        <Col>
                            <Avatar :size="64" :style="{ backgroundColor: '#1890ff' }">
                                <template #icon><UserOutlined /></template>
                            </Avatar>
                        </Col>
                        <Col>
                            <TypographyTitle :level="3" style="margin-bottom: 0;">ស្វាគមន៍មកកាន់ពុកមម្តាយ Dashboard</TypographyTitle>
                            <TypographyText type="secondary">សូមស្វាគមន៍ {{ user?.name }} មកកាន់ផ្ទាំងគ្រប់គ្រងសម្រាប់មាតាបិតា។ នៅទីនេះអ្នកអាចតាមដានព័ត៌មាននិងការសិក្សារបស់កូនៗអ្នកបាន។</TypographyText>
                        </Col>
                    </Row>
                </Card>

                <TypographyTitle :level="4" class="mb-4">បញ្ជីឈ្មោះកូនៗរបស់អ្នក ({{ children?.length || 0 }})</TypographyTitle>

                <!-- Children Section -->
                <Row :gutter="[16, 16]">
                    <Col v-if="!children || children.length === 0" :span="24">
                        <Card :bordered="false" class="shadow-sm text-center py-8">
                            <TypographyText type="secondary">មិនទាន់មានទិន្នន័យកូនណាមួយភ្ជាប់មកកាន់គណនីរបស់អ្នកទេ...</TypographyText>
                        </Card>
                    </Col>
                    
                    <Col v-for="child in children" :key="child.id" :xs="24" :md="12" :lg="8">
                        <Card :bordered="false" class="shadow-sm hover:shadow-md transition-shadow">
                            <div class="flex items-center gap-4 mb-4">
                                <Avatar 
                                    :size="56" 
                                    :src="child.avatar ? `/storage/${child.avatar}` : '/images/default-avatar.png'" 
                                />
                                <div>
                                    <h4 class="text-lg font-bold mb-0">{{ child.name }} <span v-if="child.latin_name">({{ child.latin_name }})</span></h4>
                                    <div class="text-gray-500 text-sm">អត្តលេខ៖ {{ child.code }}</div>
                                </div>
                            </div>
                            
                            <div class="space-y-2 mb-4">
                                <div class="flex justify-between">
                                    <span class="text-gray-500">ឆ្នាំសិក្សា៖</span>
                                    <span class="font-medium">{{ child.academic_year || 'N/A' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500">ជំនាញ/មុខវិជ្ជា៖</span>
                                    <span class="font-medium">{{ child.major || '----------' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500">វេនសិក្សា៖</span>
                                    <span class="font-medium">{{ child.shift || '----------' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500">ស្ថានភាព៖</span>
                                    <Tag :color="child.status === 'active' ? 'success' : 'default'">
                                        {{ child.status === 'active' ? 'កំពុងសិក្សា' : child.status }}
                                    </Tag>
                                </div>
                            </div>

                        </Card>
                    </Col>
                </Row>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

