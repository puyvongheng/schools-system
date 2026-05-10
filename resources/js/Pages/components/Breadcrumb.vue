<script setup>
    import { h } from "vue"
    import { router } from "@inertiajs/vue3"

    /* Props we expect from parent */
    const props = defineProps({
        routes: {
            type: Array,
            required: true
        }
    })

    /* Back to previous page */
    function goBack() {
        window.history.back()
    }

    /* 
       RENDER FUNCTION សម្រាប់ breadcrumb item
       - click → router.visit(url)
    */
    const breadcrumbRender = ({ route }) =>
        h(
            "a",
            {
                style: "cursor:pointer;",
                onClick: (e) => {
                    e.preventDefault()

                            // 👉 Priority: goBack
                    if (route.goBack === true) {
                        goBack()
                        return
                    }

                    if (route.url) {
                        router.visit(route.url)
                    }
                }
            },
            route.breadcrumbName
        )
</script>

<template>
    <a-page-header :breadcrumb="{
        routes: routes,
        itemRender: breadcrumbRender
    }"  />
</template>






