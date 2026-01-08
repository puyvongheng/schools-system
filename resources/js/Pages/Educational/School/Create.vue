<template>
    <AuthenticatedLayout>
        <a-card title="Add New School">
            <a-form layout="vertical" @submit.prevent="submit">
                <a-row gutter="[16, 16]">

                    <!-- School Name -->
                    <a-col :xs="24" :sm="12">
                        <a-form-item label="School Name" :validate-status="errors.name ? 'error' : ''"
                            :help="errors.name">
                            <a-input v-model:value="form.name" placeholder="Enter school name" />
                        </a-form-item>
                    </a-col>

                    <!-- Address -->
                    <a-col :xs="24" :sm="12">
                        <a-form-item label="Address" :validate-status="errors.address ? 'error' : ''"
                            :help="errors.address">
                            <a-input v-model:value="form.address" placeholder="Enter address" />
                        </a-form-item>
                    </a-col>

                    <!-- Phone -->
                    <a-col :xs="24" :sm="12">
                        <a-form-item label="Phone" :validate-status="errors.phone ? 'error' : ''" :help="errors.phone">
                            <a-input v-model:value="form.phone" placeholder="Enter phone number" />
                        </a-form-item>
                    </a-col>

                    <!-- Email -->
                    <a-col :xs="24" :sm="12">
                        <a-form-item label="Email" :validate-status="errors.email ? 'error' : ''" :help="errors.email">
                            <a-input v-model:value="form.email" placeholder="Enter email address" />
                        </a-form-item>
                    </a-col>

                    <!-- Website -->
                    <a-col :xs="24" :sm="12">
                        <a-form-item label="Website" :validate-status="errors.website ? 'error' : ''"
                            :help="errors.website">
                            <a-input v-model:value="form.website" placeholder="Enter website URL" />
                        </a-form-item>
                    </a-col>

                    <!-- Description -->
                    <a-col :xs="24">
                        <a-form-item label="Description" :validate-status="errors.description ? 'error' : ''"
                            :help="errors.description">
                            <a-textarea v-model:value="form.description" rows="3"
                                placeholder="Enter school description" />
                        </a-form-item>
                    </a-col>

                </a-row>

                <!-- Buttons -->
                <div class="flex justify-end gap-3 mt-4">
                    <a-button @click="$inertia.visit('/schools')">Cancel</a-button>
                    <a-button type="primary" html-type="submit" :loading="processing">
                        Save
                    </a-button>
                </div>

            </a-form>
        </a-card>
    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { useForm } from '@inertiajs/vue3'
    import { message } from 'ant-design-vue'

    const form = useForm({
        name: '',
        address: '',
        phone: '',
        email: '',
        website: '',
        description: '',
    })

    const submit = () => {
        form.post('/schools', {
            onSuccess: () => {
                message.success('School created successfully!')
                form.reset() // Optional: clear form after success
            },
            onError: (err) => {
                message.error('Please fix the errors in the form!')
            }
        })
    }

    const { errors, processing } = form
</script>
