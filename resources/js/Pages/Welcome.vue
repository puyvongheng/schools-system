<template>

  <Head :title="`សាកលវិទ្យាល័យជាតិមានជ័យ`">

      <!-- General Meta -->
        <meta name="description" content="សាកលវិទ្យាល័យជាតិមានជ័យ - ការអប់រំល្អ និងសិក្សាដែលមានគុណភាព">
        <meta name="robots" content="index, follow">
        <link rel="canonical" href="https://nmu.edu.kh"> <!-- ប្ដូរ URL ផ្លូវការ -->
        <meta property="og:title" content="សាកលវិទ្យាល័យជាតិមានជ័យ">
        <meta property="og:description" content="សាកលវិទ្យាល័យជាតិមានជ័យ - ការអប់រំល្អ និងសិក្សាដែលមានគុណភាព">
        <meta property="og:image"
            content="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQEan2MdKi7N57D2ZeaZ7Y3iUauNq99Tdopcw&s">
     <!-- Twitter Card -->


     <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="សាកលវិទ្យាល័យជាតិមានជ័យ">
        <meta name="twitter:description" content="សាកលវិទ្យាល័យជាតិមានជ័យ - ការអប់រំល្អ និងសិក្សាដែលមានគុណភាព">
        <meta name="twitter:image"content="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQEan2MdKi7N57D2ZeaZ7Y3iUauNq99Tdopcw&s">



</Head>


 <Master>

      <HeroCarousel />
       <Banner />
       
        <Footer />
    </Master>

</template>

<script setup>

    import Banner from '@/Pages/Ecommerce/Product/Banner.vue'

    import { Head } from '@inertiajs/vue3'
    import HeroCarousel from './HeroCarousel.vue'

    import Master from '@/Layouts/Pub/Master.vue'
    import Footer from '@/Layouts/Footer.vue'

</script>
