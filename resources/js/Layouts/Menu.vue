<script setup>
  import { ref, watch, computed } from 'vue'
  import CanPermission from '@/Pages/Permissions/CanPermission.vue'
  import { Link } from "@inertiajs/vue3";
  import { UserOutlined, LockOutlined, TeamOutlined ,DashboardOutlined } from '@ant-design/icons-vue'

  import { isDarkMode } from '../theme/store/theme'
  import { useI18n } from 'vue-i18n'
  const { t } = useI18n()
  const collapsed = ref(false) 
  const openKeys = ref(JSON.parse(localStorage.getItem("openKeys")) || [])
  watch(openKeys, (val) => {
    localStorage.setItem("openKeys", JSON.stringify(val))
  }, { deep: true })

    function getCurrentKey() {
        const path = window.location.pathname
        return path
    }
    const selectedKeys = ref([getCurrentKey()])
    const handleOpenChange = (keys) => {
        const latestOpenKey = keys.find(key => !openKeys.value.includes(key));
        const rootSubmenuKeys = ['sub1', 'sub-students','sub-shop'];
        if (rootSubmenuKeys.includes(latestOpenKey)) {
            openKeys.value = latestOpenKey ? [latestOpenKey] : [];
        } else {
            openKeys.value = keys;
        }
    }





    // 📦 Example icon sources
    const icons = {

        
        shop: `<svg width="20px" height="20px" viewBox="0 0 1024 1024" class="icon"  version="1.1" xmlns="http://www.w3.org/2000/svg"><path d="M907.9 914.5H116.6c-7 0-12.6-5.7-12.6-12.6V234.1c0-7 5.7-12.6 12.6-12.6h791.3c7 0 12.6 5.7 12.6 12.6v667.7c0.1 7-5.6 12.7-12.6 12.7z m-778.6-25.3h766V246.7h-766v642.5z" fill="#10457E" /><path d="M212.2 272.9h600.1v468.7H212.2z" fill="#9ED5E4" /><path d="M62.2 179.6v125.2c0 91 67.5 165.5 150 165.5s150-74.5 150-165.5V179.6h-300z" fill="#FAFCFC" /><path d="M212.2 482.9c-89.7 0-162.7-79.9-162.7-178.2V179.6c0-7 5.7-12.6 12.6-12.6h300c7 0 12.6 5.7 12.6 12.6v125.2c0.2 98.2-72.8 178.1-162.5 178.1zM74.9 192.2v112.5c0 40.9 14.5 79.4 40.8 108.4 26 28.7 60.3 44.5 96.6 44.5s70.6-15.8 96.6-44.5c26.3-29 40.8-67.5 40.8-108.4V192.2H74.9z" fill="#154B8B" /><path d="M362.3 179.6v125.2c0 91 67.5 165.5 150 165.5s150-74.5 150-165.5V179.6h-300z" fill="#FAFCFC" /><path d="M512.3 482.9c-89.7 0-162.7-79.9-162.7-178.2V179.6c0-7 5.7-12.6 12.6-12.6h300c7 0 12.6 5.7 12.6 12.6v125.2c0.1 98.2-72.8 178.1-162.5 178.1zM374.9 192.2v112.5c0 40.9 14.5 79.4 40.8 108.4 26 28.7 60.3 44.5 96.6 44.5s70.6-15.8 96.6-44.5c26.3-29 40.8-67.5 40.8-108.4V192.2H374.9z" fill="#154B8B" /><path d="M662.3 179.6v125.2c0 91 67.5 165.5 150 165.5s150-74.5 150-165.5V179.6h-300z" fill="#FAFCFC" /><path d="M812.3 482.9c-89.7 0-162.7-79.9-162.7-178.2V179.6c0-7 5.7-12.6 12.6-12.6h300c7 0 12.6 5.7 12.6 12.6v125.2C975 403 902 482.9 812.3 482.9zM674.9 192.2v112.5c0 40.9 14.5 79.4 40.8 108.4 26 28.7 60.3 44.5 96.6 44.5s70.6-15.8 96.6-44.5c26.3-29 40.8-67.5 40.8-108.4V192.2H674.9z" fill="#154B8B" /><path d="M962.3 179.6H62.2L198.5 116h627.6z" fill="#98C9D6" /><path d="M962.3 192.2H62.2c-5.9 0-11.1-4.1-12.3-9.9-1.3-5.8 1.6-11.7 7-14.2l136.3-63.6c1.7-0.8 3.5-1.2 5.3-1.2h627.6c1.8 0 3.7 0.4 5.3 1.2l136.3 63.6c5.4 2.5 8.3 8.4 7 14.2-1.3 5.8-6.4 9.9-12.4 9.9z m-843.1-25.3h786.1l-82.1-38.3h-622l-82 38.3z" fill="#154B8B" /></svg>
`,

 dashboard: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24">
  <defs>
    <!-- Modern gradient -->
    <linearGradient id="modernGrad" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#667EEA" />
      <stop offset="50%" stop-color="#764BA2" />
      <stop offset="100%" stop-color="#F093FB" />
    </linearGradient>

    <!-- Neon glow -->
    <filter id="neonGlow">
      <feGaussianBlur stdDeviation="1.5" result="blur"/>
      <feFlood flood-color="#667EEA" flood-opacity="0.5"/>
      <feComposite in2="blur" operator="in"/>
      <feComposite in="SourceGraphic" operator="over"/>
    </filter>

    <!-- Glass morphism -->
    <filter id="glassEffect" x="-20%" y="-20%" width="140%" height="140%">
      <feGaussianBlur in="SourceAlpha" stdDeviation="2" result="blur"/>
      <feOffset in="blur" dx="0" dy="2" result="offsetBlur"/>
      <feSpecularLighting in="blur" surfaceScale="5" specularConstant=".75" specularExponent="20" lighting-color="#ffffff" result="specOut">
        <fePointLight x="-5000" y="-10000" z="20000"/>
      </feSpecularLighting>
      <feComposite in="specOut" in2="SourceAlpha" operator="in" result="specOut"/>
      <feComposite in="SourceGraphic" in2="specOut" operator="arithmetic" k1="0" k2="1" k3="1" k4="0" result="litPaint"/>
      <feMerge>
        <feMergeNode in="offsetBlur"/>
        <feMergeNode in="litPaint"/>
      </feMerge>
    </filter>
  </defs>

  <!-- Glass-morphism dashboard -->
  <g transform="translate(3 3)">
    
    <!-- Glass background -->
    <rect x="0" y="0" width="18" height="18" rx="3" fill="rgba(255,255,255,0.1)" filter="url(#glassEffect)"/>
    
    <!-- Dashboard segments with glass effect -->
    <g>
      <!-- Segment 1 -->
      <rect x="1" y="1" width="7" height="7" rx="1.5" fill="url(#modernGrad)" opacity="0.9">
        <animate attributeName="opacity" values="0.9;1;0.9" dur="3s" repeatCount="indefinite"/>
      </rect>
      
      <!-- Segment 2 -->
      <rect x="10" y="1" width="7" height="7" rx="1.5" fill="url(#modernGrad)" opacity="0.8">
        <animate attributeName="opacity" values="0.8;1;0.8" dur="3s" repeatCount="indefinite" begin="0.5s"/>
      </rect>
      
      <!-- Segment 3 -->
      <rect x="1" y="10" width="7" height="7" rx="1.5" fill="url(#modernGrad)" opacity="0.7">
        <animate attributeName="opacity" values="0.7;0.9;0.7" dur="3s" repeatCount="indefinite" begin="1s"/>
      </rect>
      
      <!-- Segment 4 -->
      <rect x="10" y="10" width="7" height="7" rx="1.5" fill="url(#modernGrad)" opacity="0.6">
        <animate attributeName="opacity" values="0.6;0.8;0.6" dur="3s" repeatCount="indefinite" begin="1.5s"/>
      </rect>
    </g>

    <!-- Grid overlay -->
    <g stroke="rgba(255,255,255,0.3)" stroke-width="0.5">
      <line x1="9" y1="0" x2="9" y2="18"/>
      <line x1="0" y1="9" x2="18" y2="9"/>
    </g>

    <!-- Subtle highlights -->
    <g fill="rgba(255,255,255,0.4)">
      <circle cx="3" cy="3" r="0.5"/>
      <circle cx="15" cy="3" r="0.5"/>
      <circle cx="3" cy="15" r="0.5"/>
      <circle cx="15" cy="15" r="0.5"/>
    </g>

    <!-- Center point -->
    <circle cx="9" cy="9" r="0.8" fill="white" filter="url(#neonGlow)">
      <animate attributeName="r" values="0.8;1.2;0.8" dur="2s" repeatCount="indefinite"/>
    </circle>

  </g>
</svg>

`,


        brands: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18">
  <defs>
    <linearGradient id="gradBrandActive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#8B5CF6" />
      <stop offset="100%" stop-color="#EC4899" />
    </linearGradient>
    <linearGradient id="gradBrandInactive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#9CA3AF" />
      <stop offset="100%" stop-color="#6B7280" />
    </linearGradient>
  </defs>
  <path 
    fill="url(#gradBrandActive)"
    d="M6 3h6a5 5 0 0 1 0 10H6V3zm0 12h7a5 5 0 0 1 0 10H6v-10z"
  />
</svg>
`,





        school: `
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" id="Layer_1" x="0px" y="0px" viewBox="0 0 502 502" style="enable-background:new 0 0 502 502;" xml:space="preserve" width="20" height="20">
<g>
	<g>
		<polygon style="fill:#4D93E8;" points="471,209 446,155 338.262,155 284.262,155 338.262,209   "/>
		<polygon style="fill:#4D93E8;" points="217.738,155 163.738,155 56,155 31,209 163.738,209   "/>
		<polygon style="fill:#CCD7EB;" points="338.262,209 284.262,155 251,121.738 217.738,155 163.738,209 31,209 31,399 471,399     471,209   "/>
	</g>
	<rect x="10" y="399" style="fill:#4D93E8;" width="482" height="36"/>
	<rect x="68" y="324" style="fill:#4D93E8;" width="38" height="38"/>
	<rect x="68" y="246" style="fill:#4D93E8;" width="38" height="38"/>
	<rect x="144" y="324" style="fill:#4D93E8;" width="38" height="38"/>
	<rect x="144" y="246" style="fill:#4D93E8;" width="38" height="38"/>
	<rect x="322" y="324" style="fill:#4D93E8;" width="38" height="38"/>
	<rect x="322" y="246" style="fill:#4D93E8;" width="38" height="38"/>
	<rect x="398" y="324" style="fill:#4D93E8;" width="38" height="38"/>
	<rect x="398" y="246" style="fill:#4D93E8;" width="38" height="38"/>
	<path style="fill:#4D93E8;" d="M274,399h-46v-47c0-12.703,10.297-23,23-23h0c12.703,0,23,10.297,23,23V399z"/>
	<circle style="fill:#4D93E8;" cx="251" cy="220" r="31"/>
	<rect x="250" y="67" style="fill:#4D93E8;" width="52" height="32"/>
	<g>
		<path d="M240,118.596L213.596,145H56c-3.896,0-7.438,2.263-9.074,5.799l-25,54c-0.594,1.282-0.883,2.653-0.907,4.023    C21.014,208.881,21,208.94,21,209v180H10c-5.522,0-10,4.477-10,10v36c0,5.523,4.478,10,10,10h482c5.522,0,10-4.477,10-10v-36    c0-5.523-4.478-10-10-10h-11V209c0-0.063-0.014-0.125-0.018-0.188c-0.026-1.367-0.315-2.734-0.907-4.013l-25-54    C453.438,147.263,449.896,145,446,145H288.404L260,116.596V109h42c5.522,0,10-4.477,10-10V67c0-5.523-4.478-10-10-10h-52    c-5.522,0-10,4.477-10,10V118.596z M264,389h-26v-37c0-7.168,5.832-13,13-13s13,5.832,13,13V389z M439.61,165l15.74,34H342.404    l-34-34H439.61z M292,89h-32V77h32V89z M62.39,165h131.206l-34,34H46.649L62.39,165z M41,219h110.773h11.966    c2.652,0,5.195-1.054,7.071-2.929L251,135.88l80.19,80.191c1.876,1.875,4.419,2.929,7.071,2.929h8.181H461v170H284v-37    c0-18.196-14.804-33-33-33s-33,14.804-33,33v37H41V219z M482,425H20v-16h462V425z"/>
		<path d="M106,314H68c-5.522,0-10,4.477-10,10v38c0,5.523,4.478,10,10,10h38c5.522,0,10-4.477,10-10v-38    C116,318.477,111.522,314,106,314z M96,352H78v-18h18V352z"/>
		<path d="M106,236H68c-5.522,0-10,4.477-10,10v38c0,5.523,4.478,10,10,10h38c5.522,0,10-4.477,10-10v-38    C116,240.477,111.522,236,106,236z M96,274H78v-18h18V274z"/>
		<path d="M182,314h-38c-5.522,0-10,4.477-10,10v38c0,5.523,4.478,10,10,10h38c5.522,0,10-4.477,10-10v-38    C192,318.477,187.522,314,182,314z M172,352h-18v-18h18V352z"/>
		<path d="M182,236h-38c-5.522,0-10,4.477-10,10v38c0,5.523,4.478,10,10,10h38c5.522,0,10-4.477,10-10v-38    C192,240.477,187.522,236,182,236z M172,274h-18v-18h18V274z"/>
		<path d="M322,372h38c5.522,0,10-4.477,10-10v-38c0-5.523-4.478-10-10-10h-38c-5.522,0-10,4.477-10,10v38    C312,367.523,316.478,372,322,372z M332,334h18v18h-18V334z"/>
		<path d="M322,294h38c5.522,0,10-4.477,10-10v-38c0-5.523-4.478-10-10-10h-38c-5.522,0-10,4.477-10,10v38    C312,289.523,316.478,294,322,294z M332,256h18v18h-18V256z"/>
		<path d="M398,372h38c5.522,0,10-4.477,10-10v-38c0-5.523-4.478-10-10-10h-38c-5.522,0-10,4.477-10,10v38    C388,367.523,392.478,372,398,372z M408,334h18v18h-18V334z"/>
		<path d="M398,294h38c5.522,0,10-4.477,10-10v-38c0-5.523-4.478-10-10-10h-38c-5.522,0-10,4.477-10,10v38    C388,289.523,392.478,294,398,294z M408,256h18v18h-18V256z"/>
		<path d="M251,261c22.607,0,41-18.393,41-41s-18.393-41-41-41s-41,18.393-41,41S228.393,261,251,261z M251,199    c11.579,0,21,9.42,21,21s-9.421,21-21,21s-21-9.42-21-21S239.421,199,251,199z"/>
		<path d="M269,286h-36c-5.522,0-10,4.477-10,10s4.478,10,10,10h36c5.522,0,10-4.477,10-10S274.522,286,269,286z"/>
		<path d="M128,174h-1c-5.522,0-10,4.477-10,10s4.478,10,10,10h1c5.522,0,10-4.477,10-10S133.522,174,128,174z"/>
		<path d="M98,174H75c-5.522,0-10,4.477-10,10s4.478,10,10,10h23c5.522,0,10-4.477,10-10S103.522,174,98,174z"/>
	</g>
</g>

`
        ,

        // ⚙️ SETTINGS
        settings: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18">
  <defs>
    <linearGradient id="gradSettingsActive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#8B5CF6"/>
      <stop offset="100%" stop-color="#EC4899"/>
    </linearGradient>
    <linearGradient id="gradSettingsInactive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#9CA3AF"/>
      <stop offset="100%" stop-color="#6B7280"/>
    </linearGradient>
  </defs>
  <path fill="url(#gradSettingsActive)" d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zm10 4c0-.7-.06-1.38-.18-2.05l2.11-1.65-2-3.46-2.49 1a9.93 9.93 0 0 0-3.54-2.05L15 2h-6l-.9 2.79a9.93 9.93 0 0 0-3.54 2.05l-2.49-1-2 3.46L2.18 9.95A10.4 10.4 0 0 0 2 12c0 .7.06 1.38.18 2.05l-2.11 1.65 2 3.46 2.49-1a9.93 9.93 0 0 0 3.54 2.05L9 22h6l.9-2.79a9.93 9.93 0 0 0 3.54-2.05l2.49 1 2-3.46-2.11-1.65A10.4 10.4 0 0 0 22 12z"/>
</svg>
`,

        // 🎨 THEME UI (custom theme)
        themeui: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18">
  <defs>
    <linearGradient id="gradThemeActive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#22C55E"/>
      <stop offset="100%" stop-color="#10B981"/>
    </linearGradient>
    <linearGradient id="gradThemeInactive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#9CA3AF"/>
      <stop offset="100%" stop-color="#6B7280"/>
    </linearGradient>
  </defs>
  <circle cx="12" cy="12" r="9" fill="url(#gradThemeActive)"/>
  <path fill="#fff" d="M12 3v18a9 9 0 0 0 0-18z"/>
</svg>
`,

        // 🛡️ PERMISSION / PROMOTION
        promotion: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18">
  <defs>
    <linearGradient id="gradPromotionActive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#F59E0B"/>
      <stop offset="100%" stop-color="#F97316"/>
    </linearGradient>
    <linearGradient id="gradPromotionInactive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#9CA3AF"/>
      <stop offset="100%" stop-color="#6B7280"/>
    </linearGradient>
  </defs>
  <path fill="url(#gradPromotionActive)" d="M12 2l8 4v6c0 5-3.33 9.74-8 10-4.67-.26-8-5-8-10V6l8-4z"/>
  <path fill="#fff" d="M12 8l-2 4h4l-2 4"/>
</svg>
`
,


 user: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18"><path fill="currentColor" d="M12 12a5 5 0 100-10 5 5 0 000 10zm0 2c-4.33 0-8 2.17-8 4v2h16v-2c0-1.83-3.67-4-8-4z"/></svg>`
 ,
   

   reports: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18">
  <defs>
    <linearGradient id="gradThemeActive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#22C55E"/>
      <stop offset="100%" stop-color="#10B981"/>
    </linearGradient>
    <linearGradient id="gradThemeInactive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#9CA3AF"/>
      <stop offset="100%" stop-color="#6B7280"/>
    </linearGradient>
  </defs>

  <!-- Outer circle (background) -->
  <circle cx="12" cy="12" r="10" fill="url(#gradThemeActive)" opacity="0.15" />

  <!-- Bar chart style -->
  <rect x="6" y="13" width="2" height="5" rx="1" fill="url(#gradThemeActive)" />
  <rect x="11" y="10" width="2" height="8" rx="1" fill="url(#gradThemeActive)" />
  <rect x="16" y="7" width="2" height="11" rx="1" fill="url(#gradThemeActive)" />

  <!-- Line spark above bars -->
  <path d="M5 10 L9 8 L13 12 L17 6" fill="none" stroke="url(#gradThemeActive)" stroke-width="1.5" stroke-linecap="round" />
</svg>
` ,payment: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
  <defs>
    <!-- Gradient for modern blue card -->
    <linearGradient id="cardGradient" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#4361ee" />
      <stop offset="50%" stop-color="#3a56d4" />
      <stop offset="100%" stop-color="#7209b7" />
    </linearGradient>

    <!-- Gradient for 3D effect -->
    <linearGradient id="cardShine" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="rgba(255,255,255,0.3)" />
      <stop offset="50%" stop-color="rgba(255,255,255,0.1)" />
      <stop offset="100%" stop-color="rgba(255,255,255,0)" />
    </linearGradient>

    <!-- Glossy shine effect -->
    <linearGradient id="glossyShine" x1="0%" y1="0%" x2="100%" y2="0%">
      <stop offset="0%" stop-color="rgba(255,255,255,0)" />
      <stop offset="40%" stop-color="rgba(255,255,255,0.15)" />
      <stop offset="60%" stop-color="rgba(255,255,255,0.15)" />
      <stop offset="100%" stop-color="rgba(255,255,255,0)" />
    </linearGradient>


    <!-- Chip gradient -->
    <linearGradient id="chipGradient" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#ffd166" />
      <stop offset="100%" stop-color="#ffb347" />
    </linearGradient>

    <!-- Contactless wave -->
    <linearGradient id="waveGradient" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#4cc9f0" />
      <stop offset="100%" stop-color="#4361ee" />
    </linearGradient>

    <!-- Subtle inner shadow -->
    <filter id="innerShadow" x="-50%" y="-50%" width="200%" height="200%">
      <feDropShadow dx="0" dy="1" stdDeviation="1" flood-color="#000" flood-opacity="0.2" />
    </filter>
  </defs>

  <!-- Card with 3D perspective -->
  <g transform="translate(2 3) rotate(-2)">

    <!-- Main card body with depth -->
    <rect
      x="3"
      y="5"
      width="16"
      height="11"
      rx="2.5"
      fill="url(#cardGradient)"
      filter="url(#cardShadow)"
    />

    <!-- 3D edge highlight (top/left) -->
    <path
      d="M3,5 L19,5 L19,5.5 C19,5.5 18.5,6 18.5,6 L4.5,6 C4.5,6 4,5.5 4,5.5 L3,5 Z"
      fill="rgba(255,255,255,0.2)"
    />
    
    <!-- 3D edge shadow (bottom/right) -->
    <path
      d="M19,5 L19,16 L18.5,16 C18.5,16 18,15.5 18,15.5 L18,6 L19,5 Z"
      fill="rgba(0,0,0,0.15)"
    />
    <path
      d="M3,16 L19,16 L19,15.5 C19,15.5 18.5,15 18.5,15 L4.5,15 C4.5,15 4,15.5 4,15.5 L3,16 Z"
      fill="rgba(0,0,0,0.2)"
    />

    <!-- Glossy shine overlay -->
    <rect
      x="3"
      y="5"
      width="16"
      height="11"
      rx="2.5"
      fill="url(#glossyShine)"
      opacity="0.6"
    />

    <!-- Magnetic stripe (3D effect) -->
    <rect
      x="5"
      y="8"
      width="12"
      height="1.5"
      rx="0.75"
      fill="rgba(0,0,0,0.7)"
    />
    <rect
      x="5"
      y="8"
      width="12"
      height="0.5"
      rx="0.25"
      fill="rgba(255,255,255,0.3)"
    />

    <!-- Contactless payment symbol -->
    <g transform="translate(5.5 10.5)">
      <circle cx="0" cy="0" r="1.2" fill="url(#waveGradient)" />
      <path d="M0,0 a1,1 0 0,1 0,-2" fill="none" stroke="white" stroke-width="0.2" />
      <path d="M0,0 a0.7,0.7 0 0,1 0,-1.4" fill="none" stroke="white" stroke-width="0.2" />
      <path d="M0,0 a0.4,0.4 0 0,1 0,-0.8" fill="none" stroke="white" stroke-width="0.2" />
    </g>

    <!-- Smart chip (3D) -->
    <g transform="translate(12 10.5)">
      <!-- Chip base -->
      <rect
        x="-1.2"
        y="-0.8"
        width="2.4"
        height="1.6"
        rx="0.3"
        fill="url(#chipGradient)"
        filter="url(#innerShadow)"
      />
      
      <!-- Chip top shine -->
      <rect
        x="-1.2"
        y="-0.8"
        width="2.4"
        height="0.4"
        rx="0.3"
        fill="rgba(255,255,255,0.3)"
      />
      
      <!-- Chip contacts -->
      <rect x="-0.8" y="0.2" width="0.4" height="0.3" rx="0.1" fill="rgba(0,0,0,0.5)" />
      <rect x="0.4" y="0.2" width="0.4" height="0.3" rx="0.1" fill="rgba(0,0,0,0.5)" />
      <rect x="-0.2" y="0.2" width="0.4" height="0.3" rx="0.1" fill="rgba(0,0,0,0.5)" />
    </g>

    <!-- Card number (subtle) -->
    <g fill="rgba(255,255,255,0.9)">
      <rect x="7" y="12.5" width="1" height="0.8" rx="0.2" />
      <rect x="9" y="12.5" width="1" height="0.8" rx="0.2" />
      <rect x="11" y="12.5" width="1" height="0.8" rx="0.2" />
      <rect x="13" y="12.5" width="1" height="0.8" rx="0.2" />
      <circle cx="7.5" cy="13" r="0.3" />
      <circle cx="9.5" cy="13" r="0.3" />
      <circle cx="11.5" cy="13" r="0.3" />
      <circle cx="13.5" cy="13" r="0.3" />
    </g>

    <!-- Card issuer logo (Visa/Mastercard style) -->
    <g transform="translate(5 14)">
      <circle cx="0.8" cy="0.8" r="0.8" fill="#ff595e" />
      <circle cx="1.6" cy="0.8" r="0.8" fill="#ffca3a" opacity="0.8" />
    </g>

    <!-- Highlight dots (modern aesthetic) -->
    <g opacity="0.4">
      <circle cx="15" cy="7" r="0.2" fill="white" />
      <circle cx="16" cy="7.5" r="0.15" fill="white" />
      <circle cx="17" cy="8" r="0.25" fill="white" />
    </g>

  </g>
</svg>
`,

        teacher: `
  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
    <defs>
      <linearGradient id="gradTeacher" x1="0" y1="0" x2="1" y2="1">
        <stop offset="0%" stop-color="#22C55E"/>
        <stop offset="100%" stop-color="#10B981"/>
      </linearGradient>
    </defs>
    <circle cx="12" cy="8" r="3" fill="url(#gradTeacher)" opacity="0.9"/>
    <path fill="url(#gradTeacher)" d="M4 19c0-3 3-5 8-5s8 2 8 5v1H4z"/>
  </svg>
  `,

        major: `
  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
    <defs>
      <linearGradient id="gradMajor" x1="0" y1="0" x2="1" y2="1">
        <stop offset="0%" stop-color="#22C55E"/>
        <stop offset="100%" stop-color="#10B981"/>
      </linearGradient>
    </defs>
    <path fill="url(#gradMajor)" d="M12 2 1 7l11 5 9-4v9h2V7l-11-5z"/>
    <path fill="url(#gradMajor)" opacity="0.4" d="M12 12 3 8v8l9 4 9-4v-2l-9 4z"/>
  </svg>
  `,
        manage_school: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18">
  <defs>
    <linearGradient id="gradSchool" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#22C55E"/>
      <stop offset="100%" stop-color="#10B981"/>
    </linearGradient>
  </defs>

  <!-- Base building -->
  <rect x="4" y="9" width="16" height="10" rx="1.5" fill="url(#gradSchool)" opacity="0.15"/>
  
  <!-- Roof -->
  <path d="M3 9L12 4l9 5" fill="none" stroke="url(#gradSchool)" stroke-width="1.8" stroke-linejoin="round"/>

  <!-- Door -->
  <rect x="10.5" y="13" width="3" height="6" rx="0.5" fill="url(#gradSchool)"/>

  <!-- Windows -->
  <rect x="6.5" y="12" width="2" height="2" rx="0.3" fill="url(#gradSchool)"/>
  <rect x="15.5" y="12" width="2" height="2" rx="0.3" fill="url(#gradSchool)"/>

  <!-- Flag pole -->
  <path d="M12 4v-1.5" stroke="url(#gradSchool)" stroke-width="1.5" stroke-linecap="round"/>
  <path d="M12 2.5h3v2h-3z" fill="url(#gradSchool)"/>
</svg>
`
,
        score: `<svg width="20px" height="20px" viewBox="0 0 1024 1024" class="icon"  version="1.1" xmlns="http://www.w3.org/2000/svg"><path d="M512 32C248 32 32 248 32 512s216 480 480 480 480-216 480-480S776 32 512 32z" fill="#FFFFFF" /><path d="M512 0C228.8 0 0 228.8 0 512s228.8 512 512 512 512-228.8 512-512S795.2 0 512 0z m0 992C248 992 32 776 32 512S248 32 512 32s480 216 480 480-216 480-480 480z" fill="" /><path d="M512 512m-392 0a392 392 0 1 0 784 0 392 392 0 1 0-784 0Z" fill="#FAD97F" /><path d="M283.2 340.8h134.4c27.2 0 46.4 1.6 59.2 3.2 12.8 1.6 24 6.4 35.2 14.4 9.6 6.4 19.2 16 25.6 28.8s9.6 24 9.6 38.4c0 16-4.8 30.4-12.8 43.2-8 12.8-19.2 22.4-33.6 28.8 20.8 6.4 36.8 16 46.4 30.4 11.2 14.4 16 30.4 16 51.2 0 16-3.2 30.4-11.2 44.8-6.4 14.4-16 25.6-28.8 35.2s-27.2 14.4-44.8 16c-11.2 1.6-38.4 1.6-81.6 1.6h-113.6v-336z m67.2 56v76.8h44.8c25.6 0 43.2 0 49.6-1.6 11.2-1.6 20.8-4.8 27.2-12.8 6.4-6.4 9.6-16 9.6-25.6s-3.2-19.2-8-25.6c-6.4-6.4-14.4-9.6-25.6-11.2-6.4 0-25.6-1.6-57.6-1.6l-40 1.6z m0 132.8v89.6h62.4c24 0 40 0 46.4-1.6 9.6-1.6 17.6-6.4 24-12.8 6.4-6.4 9.6-16 9.6-28.8 0-9.6-3.2-19.2-8-25.6-4.8-6.4-11.2-12.8-20.8-16s-28.8-4.8-59.2-4.8h-54.4zM660.8 516.8v-67.2H592v-46.4h68.8V336h44.8v67.2h68.8v46.4h-68.8v67.2h-44.8z" fill="" /></svg>
` ,
   timetable: `
<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gradTimetable" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#3B82F6"/>
      <stop offset="100%" stop-color="#2563EB"/>
    </linearGradient>
  </defs>

  <!-- Calendar body -->
  <rect x="3" y="5" width="18" height="16" rx="2" fill="url(#gradTimetable)" opacity="0.15"/>
  
  <!-- Top bar -->
  <rect x="3" y="5" width="18" height="4" rx="1" fill="url(#gradTimetable)" />

  <!-- Date squares -->
  <rect x="6" y="11" width="3" height="3" rx="0.5" fill="url(#gradTimetable)" />
  <rect x="11" y="11" width="3" height="3" rx="0.5" fill="url(#gradTimetable)" />
  <rect x="16" y="11" width="3" height="3" rx="0.5" fill="url(#gradTimetable)" />

  <rect x="6" y="16" width="3" height="3" rx="0.5" fill="url(#gradTimetable)" />
  <rect x="11" y="16" width="3" height="3" rx="0.5" fill="url(#gradTimetable)" />
  <rect x="16" y="16" width="3" height="3" rx="0.5" fill="url(#gradTimetable)" />
</svg>
`,
        RoomManagement: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gradRoom" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#8B5CF6"/>
      <stop offset="100%" stop-color="#6D28D9"/>
    </linearGradient>
  </defs>

  <!-- Room outline -->
  <rect x="4" y="6" width="16" height="12" rx="2" fill="url(#gradRoom)" opacity="0.15"/>
  <rect x="4" y="6" width="16" height="12" rx="2" fill="none" stroke="url(#gradRoom)" stroke-width="2"/>

  <!-- Door -->
  <rect x="10" y="12" width="4" height="6" rx="1" fill="url(#gradRoom)"/>
</svg>
`,
        myProducts: `

        <!-- my-products_page (outline) 18x18 -->
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
  <defs>
    <linearGradient id="gMyProductsO" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#6366F1"/>
      <stop offset="100%" stop-color="#8B5CF6"/>
    </linearGradient>
  </defs>
  <rect x="5" y="6" width="14" height="12" rx="2" fill="none" stroke="url(#gMyProductsO)" stroke-width="1.3"/>
  <path d="M9 6a3 3 0 0 1 6 0" fill="none" stroke="url(#gMyProductsO)" stroke-width="1.2" stroke-linecap="round"/>
  <rect x="15.2" y="3.6" width="3" height="3" rx="0.8" fill="url(#gMyProductsO)" opacity="0.12"/>
  <path d="M16 4.6l1 1" stroke="url(#gMyProductsO)" stroke-width="1" stroke-linecap="round"/>
</svg>

        `,

        students: `<svg width="20px" height="20px" viewBox="0 0 36 36" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" aria-hidden="true" role="img" class="iconify iconify--twemoji" preserveAspectRatio="xMidYMid meet"><path fill="#292F33" d="M26 28H10a6 6 0 0 0-6 6v2h28v-2c0-3.314-2.685-6-6-6z"></path><path fill="#66757F" d="M8.083 33.341c.251 0 .401 2.659.401 2.659h-.956s.193-2.659.555-2.659m3 0c.251 0 .401 2.659.401 2.659h-.957c.001 0 .194-2.659.556-2.659m13.846 0c-.251 0-.401 2.659-.401 2.659h.956c-.001 0-.194-2.659-.555-2.659m3 0c-.251 0-.401 2.659-.401 2.659h.956c-.001 0-.194-2.659-.555-2.659"></path><path fill="#FA743E" d="M12.38 28s.24.838.77 1.971c.827 1.766 2.366 4.254 4.85 5.441c2.485-1.187 4.024-3.675 4.85-5.441c.53-1.133.77-1.971.77-1.971H12.38z"></path><path fill="#DD551F" d="M18 32c2.329 0 3.882-1.02 4.85-2.029c.53-1.133.77-1.971.77-1.971H12.38s.24.838.77 1.971C14.118 30.98 15.671 32 18 32z"></path><path fill="#FFDC5D" d="M13.64 28.106c0 .894 2.36 1.993 4.36 1.993s4.359-1.099 4.359-1.992V24.29h-8.72v3.816z"></path><path fill="#F9CA55" d="M13.632 25.973c1.216 1.374 2.724 1.746 4.364 1.746c1.639 0 3.146-.373 4.363-1.746v-3.491h-8.728v3.491z"></path><path fill="#FFAC33" d="M21.152 3.3c-1.925-.623-5.876-.46-7.008 1.012c-2.944.057-6.083 2.932-6.536 6.443c-.448 3.475.235 4.874.591 7.486c.403 2.96 2.067 3.907 3.397 4.303c1.914 2.529 3.949 2.421 7.366 2.421c6.672 0 9.271-4.458 9.552-12.04c.169-4.585-2.522-8.059-7.362-9.625z"></path><path fill="#FFDC5D" d="M25.547 13.244c-.646-.894-1.472-1.614-3.284-1.868c.68.311 1.331 1.387 1.416 1.982c.085.595.17 1.076-.368.481c-2.155-2.382-4.502-1.444-6.827-2.899c-1.624-1.016-2.119-2.141-2.119-2.141s-.198 1.5-2.661 3.029c-.714.443-1.566 1.43-2.038 2.888c-.34 1.048-.234 1.982-.234 3.578c0 4.66 3.841 8.578 8.578 8.578s8.578-3.953 8.578-8.578c-.002-2.899-.305-4.031-1.041-5.05z"></path><path fill="#C1694F" d="M18.961 20.677h-1.906a.477.477 0 1 1 0-.954h1.906a.477.477 0 1 1 0 .954z"></path><path fill="#662113" d="M14.195 17.341a.953.953 0 0 1-.953-.953v-.953a.953.953 0 0 1 1.906 0v.953a.953.953 0 0 1-.953.953zm7.626 0a.953.953 0 0 1-.953-.953v-.953a.953.953 0 0 1 1.906 0v.953a.953.953 0 0 1-.953.953z"></path><path fill="#C1694F" d="M18.134 24.657c-2.754 0-3.6-.705-3.741-.848a.655.655 0 0 1 .902-.95c.052.037.721.487 2.839.487c2.2 0 2.836-.485 2.842-.49a.638.638 0 0 1 .913.015a.67.67 0 0 1-.014.939c-.142.142-.987.847-3.741.847"></path><path fill="#292F33" d="M32.104 3.511l-14-3a.491.491 0 0 0-.209 0l-14 3a.5.5 0 0 0-.032.97l4.944 1.413C8.615 6.489 8.5 7.176 8.5 8c0 2.29 3.285 3.5 9.5 3.5s9.5-1.21 9.5-3.5c0-.824-.115-1.511-.307-2.106l4.945-1.413a.5.5 0 0 0-.034-.97z"></path><path fill="#66757F" d="M32.48 3.863a.502.502 0 0 0-.618-.344L18 7.48L4.137 3.519a.5.5 0 1 0-.274.962l14 4a.49.49 0 0 0 .273 0l14-4a.498.498 0 0 0 .344-.618z"></path><path fill="#FFCC4D" d="M17.958 3.502l-12 1c-.026.002-.458.057-.458.498v6.095c-.299.186-.5.74-.5 2.405c0 2.485.448 4.5 1 4.5s1-2.015 1-4.5c0-1.665-.201-2.219-.5-2.405V5.46l11.542-.962a.5.5 0 0 0-.084-.996z"></path></svg>
`,

        teachers: `
<svg width="20px" height="20px" viewBox="0 0 36 36" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" aria-hidden="true" role="img" class="iconify iconify--twemoji" preserveAspectRatio="xMidYMid meet"><path fill="#D99E82" d="M30 26a4 4 0 0 1-4 4H4a4 4 0 0 1-4-4V4a4 4 0 0 1 4-4h22a4 4 0 0 1 4 4v22z"></path><path fill="#5C913B" d="M28 26a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h22a2 2 0 0 1 2 2v22z"></path><path fill="#FFF" d="M7.515 8.898c-.08.096-.184.24-.184.408c0 .368.272.528.624.528h2.67c.304 0 .576-.16.576-.528s-.271-.528-.624-.528H9.114c.679-.855 1.919-1.958 1.919-3.07c0-1.015-.792-1.663-1.775-1.663s-1.879.807-1.879 1.815c0 .311.2.583.584.583c.768 0 .328-1.295 1.247-1.295c.328 0 .576.288.576.616c0 .288-.136.536-.28.744c-.608.879-1.327 1.599-1.991 2.39zm-1.307 5.433H5.049v-1.16c0-.288-.184-.479-.48-.479c-.295 0-.479.192-.479.479v1.16H2.931c-.296 0-.48.192-.48.479c0 .288.184.48.48.48H4.09v1.159c0 .288.184.479.479.479c.296 0 .48-.191.48-.479V15.29h1.159c.296 0 .48-.192.48-.48c0-.287-.184-.479-.48-.479zm4.369 1.447H9.113c.68-.855 1.919-1.958 1.919-3.07c0-1.015-.792-1.663-1.775-1.663s-1.879.808-1.879 1.815c0 .311.2.583.583.583c.768 0 .328-1.295 1.248-1.295c.328 0 .576.288.576.616c0 .288-.136.536-.28.744c-.608.879-1.327 1.599-1.991 2.391c-.08.096-.184.24-.184.408c0 .368.272.528.624.528h2.67c.304 0 .576-.16.576-.528c0-.369-.271-.529-.623-.529zm.84 3.192H3.083a.5.5 0 0 1 0-1h8.333a.5.5 0 0 1 .001 1z"></path><path fill="#CCD6DD" d="M36 36v-2a6 6 0 0 0-6-6H14a6 6 0 0 0-6 6v2h28z"></path><path fill="#99AAB5" d="M22.073 30.805s3.297.891 4.545 1.307c.16.053-.951-2.108-.951-2.108h-7.453s-.679 1.542-1.071 2.197c1.96-.624 4.798-1.485 4.798-1.485"></path><path fill="#FFDC5D" d="M17.64 28.101c.774.562 1.206 1.644 2.3 1.911c.326.702.746 1.635 1.122 2.476c.355.795 1.486.783 1.825-.02c.355-.84.755-1.767 1.074-2.456c1.105-.446 1.611-1.339 2.399-1.911V24.29h-8.72v3.811z"></path><path fill="#F9CA55" d="M17.632 25.973c1.216 1.374 2.724 1.746 4.364 1.746c1.639 0 3.146-.373 4.363-1.746v-3.491h-8.728v3.491z"></path><path fill="#FFAC33" d="M25.731 3.323c-1.925-.623-6.455-.453-7.588 1.019c-2.944.057-6.398 2.718-6.851 6.228c-.448 3.475.551 5.088.906 7.701c.403 2.96 2.067 3.907 3.397 4.303c1.914 2.529 3.949 2.421 7.366 2.421c6.672 0 9.85-4.464 10.131-12.047c.17-4.585-2.521-8.059-7.361-9.625z"></path><path fill="#FFDC5D" d="M29.547 13.273c-.646-.894-1.472-1.614-3.284-1.868c.68.311 1.331 1.387 1.416 1.982c.085.595.17 1.076-.368.481c-2.155-2.382-4.502-1.444-6.827-2.899c-1.624-1.016-2.119-2.141-2.119-2.141s-.198 1.5-2.661 3.029c-.714.443-1.566 1.43-2.038 2.888c-.34 1.048-.234 1.982-.234 3.578c0 4.66 3.841 8.578 8.578 8.578s8.578-3.953 8.578-8.578c-.002-2.898-.305-4.031-1.041-5.05z"></path><path fill="#C1694F" d="M22.961 20.707h-1.906a.477.477 0 1 1 0-.954h1.906a.477.477 0 1 1 0 .954z"></path><path fill="#662113" d="M18.195 17.37a.953.953 0 0 1-.953-.953v-.953a.953.953 0 0 1 1.906 0v.953a.952.952 0 0 1-.953.953zm7.626 0a.953.953 0 0 1-.953-.953v-.953a.953.953 0 0 1 1.906 0v.953a.953.953 0 0 1-.953.953z"></path><path fill="#C1694F" d="M22.134 24.686c-2.754 0-3.6-.705-3.741-.848a.655.655 0 0 1 .902-.95c.052.037.721.487 2.839.487c2.2 0 2.836-.485 2.842-.49a.638.638 0 0 1 .913.015a.669.669 0 0 1-.014.938c-.142.143-.987.848-3.741.848"></path><path fill="#F5F8FA" d="M17.229 26.629c.565.566 2.71 3.383 2.71 3.383s-1.188.695-2.608 2.004c-.516.476-1.35.055-1.287-.644c.121-1.349.249-2.909.225-3.534c-.011-.303.69-1.481.96-1.209m9.433 0c-.565.566-2.71 3.383-2.71 3.383s1.188.695 2.608 2.004c.516.476 1.35.055 1.287-.644c-.121-1.349-.249-2.909-.225-3.534c.012-.303-.689-1.481-.96-1.209"></path></svg>
`,

        academic: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gAcademic" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#10B981"/>
      <stop offset="100%" stop-color="#059669"/>
    </linearGradient>
  </defs>
  <path d="M12 3l9 5-9 5-9-5 9-5z" fill="url(#gAcademic)"/>
  <path d="M3 13v5a2 2 0 0 0 2 2h14" fill="none" stroke="url(#gAcademic)" stroke-width="1.2" stroke-linecap="round"/>
</svg>
`,

        education_levels: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gEduLevels" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#8B5CF6"/>
      <stop offset="100%" stop-color="#06B6D4"/>
    </linearGradient>
  </defs>
  <rect x="3" y="6" width="18" height="12" rx="2" fill="url(#gEduLevels)" opacity="0.12"/>
  <path d="M4 10h16M4 14h10" stroke="url(#gEduLevels)" stroke-width="1.4" stroke-linecap="round"/>
</svg>
`,

        academic_years: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gAcadYears" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#F97316"/>
      <stop offset="100%" stop-color="#F43F5E"/>
    </linearGradient>
  </defs>
  <rect x="3" y="4" width="18" height="16" rx="2" fill="url(#gAcadYears)" opacity="0.14"/>
  <path d="M8 2v4M16 2v4" stroke="url(#gAcadYears)" stroke-width="1.4" stroke-linecap="round"/>
  <text x="12" y="13" font-size="8" text-anchor="middle" fill="url(#gAcadYears)">AY</text>
</svg>
`,

        semesters: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gSemesters" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#06B6D4"/>
      <stop offset="100%" stop-color="#3B82F6"/>
    </linearGradient>
  </defs>
  <circle cx="6.5" cy="12" r="2.5" fill="url(#gSemesters)"/>
  <circle cx="12" cy="12" r="2.5" fill="url(#gSemesters)" opacity="0.85"/>
  <circle cx="17.5" cy="12" r="2.5" fill="url(#gSemesters)" opacity="0.6"/>
</svg>
`,

        programs: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gPrograms" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#06B6D4"/>
      <stop offset="100%" stop-color="#10B981"/>
    </linearGradient>
  </defs>
  <path d="M4 7h16v10H4z" fill="url(#gPrograms)" opacity="0.12"/>
  <path d="M7 10h10M7 13h6" stroke="url(#gPrograms)" stroke-width="1.4" stroke-linecap="round"/>
</svg>
`,

        MajorPricingList: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gMajorPricing" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#F59E0B"/>
      <stop offset="100%" stop-color="#F97316"/>
    </linearGradient>
  </defs>
  <rect x="3" y="5" width="6" height="14" rx="1" fill="url(#gMajorPricing)"/>
  <rect x="10.5" y="9" width="6" height="10" rx="1" fill="url(#gMajorPricing)" opacity="0.85"/>
  <rect x="18" y="12" width="3" height="7" rx="1" fill="url(#gMajorPricing)" opacity="0.7"/>
</svg>
`,

        MajorDegreeLevel: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gDegreeLevel" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#8B5CF6"/>
      <stop offset="100%" stop-color="#6366F1"/>
    </linearGradient>
  </defs>
  <path d="M12 3l8 4-8 4-8-4 8-4z" fill="url(#gDegreeLevel)"/>
  <path d="M6 12v6a2 2 0 0 0 2 2h8" stroke="url(#gDegreeLevel)" stroke-width="1.2" stroke-linecap="round" fill="none"/>
</svg>
`,

        faculties: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gFaculties" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#22C55E"/>
      <stop offset="100%" stop-color="#10B981"/>
    </linearGradient>
  </defs>
  <path d="M12 2l7 4v6c0 3-3 6-7 6s-7-3-7-6V6l7-4z" fill="url(#gFaculties)"/>
  <path d="M8 18h8" stroke="white" stroke-opacity="0.3" stroke-width="1.2" stroke-linecap="round"/>
</svg>
`,

        departments: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gDepartments" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#06B6D4"/>
      <stop offset="100%" stop-color="#3B82F6"/>
    </linearGradient>
  </defs>
  <rect x="3" y="5" width="18" height="4" rx="1.2" fill="url(#gDepartments)"/>
  <rect x="3" y="11" width="10" height="8" rx="1.2" fill="url(#gDepartments)" opacity="0.9"/>
  <rect x="13" y="11" width="8" height="8" rx="1.2" fill="url(#gDepartments)" opacity="0.6"/>
</svg>
`,

        majors: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gMajors" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#EC4899"/>
      <stop offset="100%" stop-color="#8B5CF6"/>
    </linearGradient>
  </defs>
  <path d="M4 7h16v10H4z" fill="url(#gMajors)" opacity="0.12"/>
  <path d="M6 10h12M6 13h8" stroke="url(#gMajors)" stroke-width="1.2" stroke-linecap="round"/>
  <circle cx="18" cy="9" r="1.2" fill="url(#gMajors)"/>
</svg>
`
      ,
      cash: `
<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
  <defs>
    <linearGradient id="gCash" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#10B981"/>
      <stop offset="100%" stop-color="#06B6D4"/>
    </linearGradient>
  </defs>
  <rect x="2" y="6" width="20" height="12" rx="2" fill="url(#gCash)" opacity="0.12"/>
  <rect x="4" y="8" width="16" height="8" rx="1.2" stroke="url(#gCash)" stroke-width="1.2" fill="none"/>
  <circle cx="12" cy="12" r="2.2" fill="url(#gCash)"/>
</svg>
`,




announcement: `<svg width="20px" height="20px" viewBox="0 0 500 500" enable-background="new 0 0 500 500" id="Layer_1" version="1.1" xml:space="preserve" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">

<g>

<path d="M452.404,199.986c-3.587-33.215-5.847-96.378-52.378-92.218c-50.254,6.56-99.327,21.08-148.671,32.478   c-65.471,19.345-136.195,29.097-196.506,60.748c-10.99,17.695-12.642,63.937,10.905,71.628   c22.08,2.786,41.766,13.081,63.027,19.085c3.819,1.25,3.808,1.248,3.44,5.309c-1.52,16.797-0.626,33.539,0.905,50.291   c-0.707,26.663,96.96,39.522,119.694,44.628c9.66,1.528,13.257-0.225,17.33-9.197c6.518-14.356,12.467-28.962,18.461-43.544   c33.048,3.838,69.311,17.497,103.337,24.728C449.5,376.96,454.911,237.947,452.404,199.986z M160.213,303.236   c-0.072-1.55,0.345-1.646,1.688-1.232c29.23,9.114,58.516,18.062,88.165,25.733c4.754,0.139-2.035,19.472-2.126,23.348   c-1.413,5.584-3.393,7.849-9.367,7.569c-25.627-3.807-51.938-8.875-75.64-19.68C156.279,334.805,162.025,311.648,160.213,303.236z" fill="#58454D"/>

<path d="M135.377,293.063c0,0-1.614,57.864,5.038,64.626s109.274,31.792,119.524,29.707   c10.25-2.085,27.622-52.987,27.622-52.987l-31.555-7.644c0,0-6.08,34.544-13.787,36.483c-7.707,1.938-79.073-16.75-83.91-23.412   c-4.837-6.662-0.521-41.041-0.521-41.041L135.377,293.063z" fill="#99BCD8"/>

<path d="M57.084,200.998c-9.869,13.46-10.248,56.2,6.951,68.608c-0.002,0,24.667,3.073,24.667,3.073   c-15.789-24.911-23.872-46.408-9.147-77.49L57.084,200.998z" fill="#F5AB4E"/>

<path d="M49.383,229.305c-0.456,0.925,16.709,12.57,17.852,12.074c0.793,7.006,7.01,24.242,14.148,29.794   l-20.1-2.327C57.302,263.218,48.867,237.596,49.383,229.305z" fill="#F29335"/>

<path d="M57.084,200.998l19.596-5.066c-3.66,2.566-7.826,30.443-7.444,33.022c0,0-0.918,0.178-7.52,1.336   c-6.602,1.158-10.539-1.336-10.539-1.336L57.084,200.998z" fill="#F8C06E"/>

<path d="M83.375,191.159c10.013-10.601,288.834-72.797,278.987-72.683c-40.642,62.197-39.845,167.232-7.568,231.916   c0,0-255.22-70.34-255.22-70.34c-20.47-11.658-30.237-42.992-27.2-65.282C73.646,209.095,83.375,191.159,83.375,191.159z" fill="#EF7F5F"/>

<path d="M362.362,118.476l47.155-7.826c-43.411,41.059-52,203.624-10.736,250.513l-43.988-10.771   C321.617,287.207,323.989,179.375,362.362,118.476z" fill="#F6B052"/>

<path d="M388.67,341.011c0,0,7.47,17.75,16.157,17.648c8.686-0.102,26.233-22.339,31.444-42.143   s11.466-63.063,10.771-88.774s2.78-59.414-9.381-83.389c-16.286-38.447-29.907-36.337-41.934-12.72   C434.647,171.27,419.007,300.319,388.67,341.011z" fill="#F29335"/>

<path d="M335.3,281.749c3.401,22.982,10.014,45.635,19.489,66.536c-66.617-15.454-133.393-32.797-199.07-52.174   c-33.033-10.143-75.685-12.177-83.694-53.326C159.484,254.577,247.839,269.516,335.3,281.749z" fill="#E85E40"/>

<path d="M76.62,206.857c2.692-8.255,8.231-15.7,16.969-17.846c87.018-26.023,176.546-44.203,264.86-65.556   c-5.164,11.529-11.301,23.531-15.227,35.914c-88.059,17.125-176.578,34.869-265.226,48.56   C77.338,207.943,76.324,208.176,76.62,206.857z" fill="#F2977B"/>

<path d="M388.573,337.544c-20.007-57.336-14.86-144.866,7.987-200.939   C433.733,181.921,417.843,286.464,388.573,337.544z" fill="#E85E40"/>

<path d="M70.751,231.524c86.278,3.028,172.556,7.44,258.859,9.815c3.854,0.138,0.944-5.049,2.206-7.292   c0.012,4.035,0.024,8.068,0.036,12.102c-56.611-1.977-113.861-4.501-170.519-7.581c56.192,4.309,112.358,9.291,168.51,14.201   c1.439,0.143,1.346-1.249,2.137-1.708c0.604,6.159,0.811,12.375,1.326,18.559c-86.581-10.672-174.475-20.321-261.224-30.056   C71.337,236.933,70.841,234.262,70.751,231.524z" fill="#E85E40"/>

<path d="M370.083,287.698c3.342,24.526,6.575,50.099,20.981,71.033c-11.486-2.914-22.382-5.559-33.811-8.294   c-12.263-19.72-17.373-45.307-21.21-68.4C346.945,282.145,359.325,284.819,370.083,287.698z" fill="#F29335"/>

<path d="M344.991,158.386c4.04-13.203,9.844-25.943,17.522-37.449c12.404-5.46,27.149-6.727,40.805-8.35   c-6.572,7.009-11.186,15.388-15.033,24.113c-2.768,3.916-3.67,15.483-8.187,16.24C368.476,154.233,356.34,158.398,344.991,158.386z   " fill="#F8C06F"/>

<path d="M332.633,226.304c0.013,3.72,0.029,7.441,0.039,11.161c0.007,2.358,0.005,2.419,2.443,2.349   c10.376-0.267,20.756,0.877,31.11,0.024c2.149,0.046,0.643-2.379,1.505-3.51c-0.06,12.405,0.119,24.8,0.747,37.191   c-11.344-0.226-22.938-3.405-34.417-3.869c-0.997-5.738-1.057-11.588-1.374-17.399c10.655-0.156,22.041,1.434,32.815,2.689   c2.458,0.247,0.827-3.701,1.318-5.184c0.07-1.341-0.559-1.93-1.803-2.113c-9.935-1.34-19.984-1.536-29.972-2.318   c-3.369-0.163-0.498,3.996-2.422,5.549C332.142,242.753,332.263,234.432,332.633,226.304z" fill="#F29435"/>

<path d="M444.021,242.632c-1.482,1.898-4.259,1.98-5.519,3.921c-1.91,4.183-5.729,4.592-8.866,1.352   c-4.441-5.564-6.072-1.63-9.795-5.337c0.465-8.669,0.882-17.331,0.811-26.021c9.827-3.178,6.144-1.135,14.936,1.995   c1.252,0.778,1.691,0.567,2.036-0.882c0.725-3.15,0.853-7.174,4.357-8.549C447.648,206.202,443.531,238.381,444.021,242.632z" fill="#F8C070"/>

<path d="M417.928,188.473c2.647-1.352,2.489,3.009,5.085,2.858c0.546,0.062,1.011,0.832,1.527,1.292   c0.054-2.789,3.333-4.611,4.716-1.413c0.793,2.224,0.974,4.587,1.504,7.258c0.899-2.66,1.379-17.012,4.73-8.246   c0.043,0.723,0.565,0.889,1.122,1.044c0.778,0.217,0.775-0.455,0.933-0.864c0.927-2.919,3.758-0.561,5.682-1.643   c-0.122,7.603,5.119,22.67-8.195,16.264c-1.134-0.522-2.152-0.673-2.75,1.007c-1.428,3.78-6.526-1.088-8.045,3.306   C417.292,217.246,419.293,191.936,417.928,188.473z" fill="#F8C070"/>

<path d="M156.108,342.459c-11.522-3.795,1.569-33.895-12.665-34.963c-4.534,0.003-4.534,0.003-4.737,4.409   c-0.966-23.087-4.717-18.58,16.479-12.598c0.966,0.298,1.365,0.526,1.036,1.747C154.396,314.165,153.231,329.808,156.108,342.459z" fill="#79A2C8"/>

<path d="M340.854,170.384c12.42-1.564,24.757-3.971,37.129-5.759c4.591-0.561,0.233,6.87,0.103,9.318   c-13.106,1.96-26.27,3.471-39.422,5.076C339.016,176.044,339.815,173.184,340.854,170.384z" fill="#F8C06F"/>

<path d="M279.341,334.004c-3.288,0.641-3.002,6.314-4.533,8.926c-1.485,4.149-11.083-1.033-20.295,6.781   C261.366,324.736,253.398,327.581,279.341,334.004z" fill="#79A2C8"/>

<path d="M331.07,172.926c-85.265,13.042-170.395,26.356-255.765,38.399c-0.904,1.351-1.629,5.095,1.074,4.47   c86.864-13.729,174.118-24.422,261.389-36.803c0.586-2.406,1.172-4.812,1.758-7.217C336.707,172.15,333.863,172.402,331.07,172.926   z" fill="#F2967A"/>

<path d="M452.404,199.986c-3.587-33.215-5.847-96.378-52.378-92.218c-50.254,6.56-99.327,21.08-148.671,32.478   c-65.471,19.345-136.195,29.097-196.506,60.748c-10.99,17.695-12.642,63.937,10.905,71.628   c22.08,2.786,41.766,13.081,63.027,19.085c3.819,1.25,3.808,1.248,3.44,5.309c-1.52,16.797-0.626,33.539,0.905,50.291   c-0.707,26.663,96.96,39.522,119.694,44.628c9.66,1.528,13.257-0.225,17.33-9.197c6.518-14.356,12.467-28.962,18.461-43.544   c33.048,3.838,69.311,17.497,103.337,24.728C449.5,376.96,454.911,237.947,452.404,199.986z M75.456,260.831   c-4.231-6.277-6.623-13.285-8.047-20.653c-0.488-8.643-1.637-4.99-1.403,0.861l0,0c1.573,9.941,4.558,19.353,10.674,27.699   c-28.774,4.797-33.788-70.19-4.548-68.942c-9.803,21.886-4.326,48.617,9.25,68.021C79.124,265.725,77.171,263.375,75.456,260.831z    M279.926,338.436c-5.799,13.506-10.462,27.455-16.064,41.035c-2.575,6.244-2.818,6.248-9.467,5.242   c-20.917-5.318-113.469-15.87-114.095-38.684c-0.463-11.958-0.833-24.025-1.625-35.891c-0.697-20.863-3.078-15.392,15.468-10.509   c0.893,0.275,1.261,0.487,0.957,1.615c-2.175,10.453-1.062,21.312-1.629,31.93c-1.539,13.442,14.375,15.543,24.009,18.734   c14.558,4.325,29.163,8.458,44.162,11.018c30.593,8.044,32.292-3.059,38.11-29.793c0.642-2.711,0.638-2.71,3.408-1.992   c4.963,1.288,9.925,2.565,14.888,3.852C281.654,335.732,281.146,335.594,279.926,338.436z M160.213,303.236   c-0.072-1.55,0.345-1.646,1.688-1.232c29.23,9.114,58.516,18.062,88.165,25.733c4.754,0.139-2.035,19.472-2.126,23.348   c-1.413,5.584-3.393,7.849-9.367,7.569c-25.627-3.807-51.938-8.875-75.64-19.68C156.279,334.805,162.025,311.648,160.213,303.236z    M350.492,344.346c-64.224-14.88-128.857-31.699-192.359-50.415c-31.923-9.802-73.131-11.767-80.873-51.529c0,0,0,0,0,0   c0,0,0,0-0.001,0c-2.081-9.167-3.533-18.89-1.467-28.186c0,0,0,0,0,0c0.086-0.968,0.129-1.909,0.752-2.701h0l0,0   c2.005-9.626,7.93-19.528,18.034-22.009c85.83-25.667,174.135-43.599,261.244-64.661c-5.081,11.369-11.156,23.212-15.02,35.423   c0,0,0,0,0,0c-1.918,6.419-3.917,12.813-5.378,19.355c0,0,0,0,0,0c-3.859,18.115-6.161,36.524-6.573,55.047   c0-0.001,0-0.002,0.001-0.003c0.011,3.916,0.023,7.83,0.035,11.745c0,0,0,0-0.001,0c0,0,0.001,0,0.001,0   c0.207,7.606,0.939,15.174,1.409,22.778l0,0h0c0.455,3.62,0.909,7.241,1.364,10.861l0,0   C334.945,302.259,341.338,324.149,350.492,344.346z M379.716,351.86c-7.79-1.909-15.579-3.825-23.382-5.679   c-1.042-0.248-1.471-0.87-1.86-1.733c-12.845-28.428-19.857-59.404-21.108-90.516l0,0h0c-1.151-25.077,0.628-50.584,6.802-74.998   l0,0c4.412-19.064,10.999-38.088,21.885-54.502c11.423-5.028,25.004-6.196,37.581-7.69c-9.503,10.135-14.562,23.253-19.219,36.099   c0,0,0,0,0,0c-1.419,4.872-2.838,9.743-4.257,14.614c0,0,0,0,0,0c-0.355,2.413-1.105,4.729-1.749,7.07h0   c-4.423,21.14-6.78,42.605-7.533,64.18c0,0,0,0,0,0c-0.057,11.862,0.114,23.715,0.715,35.564c0,0,0,0,0,0c0,0,0,0,0,0   c0.382,3.954,0.324,7.979,1.017,11.888c0,0,0,0,0,0l0,0c3.197,23.464,6.29,47.93,20.072,67.957   C385.447,353.3,382.585,352.563,379.716,351.86z M388.351,335.32c-19.648-56.555-14.612-141.964,7.841-197.272   C432.687,182.538,417.087,285.173,388.351,335.32z M442.917,241.43c2.87,20.098-21.606,155.907-51.604,98.246   c17.771-29.692,25.481-64.24,29.222-98.305h0c0.43-8.024,0.816-16.042,0.751-24.085h0c-2.22-28.032-3.417-60.304-21.842-83.027   c-2.036-2.867,6.445-11.123,8.91-13.196c24.639-14.499,32.56,54.193,33.802,69.323c0,0.001-0.001,0.001-0.001,0.001   c0,0,0.001,0,0.001,0c0.568,3.878,0.354,7.808,0.746,11.698c0,0,0,0,0,0c0.352,2.894,0.439,5.798,0.354,8.709c0,0,0,0,0,0   C443.852,221.013,443.527,231.223,442.917,241.43z" fill="#58454D"/>

<path d="M138.911,311.294c0.079,0.157,0.137,0.316,0.19,0.476C139.069,311.608,139.015,311.448,138.911,311.294z" fill="#58454D"/>

</g>

</svg>
`,
banner: `
<svg version="1.1" id="Layer_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" 
	 width="20px" height="20px" viewBox="0 0 36 32" enable-background="new 0 0 36 32" xml:space="preserve">
<g>
	<path fill="#808184" d="M10,1.5v29c0,0.827,0.673,1.5,1.5,1.5h13c0.827,0,1.5-0.673,1.5-1.5v-29C26,0.673,25.327,0,24.5,0h-13
		C10.673,0,10,0.673,10,1.5z M25,1.5v29c0,0.275-0.224,0.5-0.5,0.5h-13c-0.276,0-0.5-0.225-0.5-0.5v-29C11,1.225,11.224,1,11.5,1h13
		C24.776,1,25,1.225,25,1.5z"/>
	<path fill="#808184" d="M7.5,27.5C7.5,27.224,7.276,27,7,27H1.5C1.224,27,1,26.775,1,26.5v-20C1,6.225,1.224,6,1.5,6H7
		c0.276,0,0.5-0.224,0.5-0.5S7.276,5,7,5H1.5C0.673,5,0,5.673,0,6.5v20C0,27.327,0.673,28,1.5,28H7C7.276,28,7.5,27.776,7.5,27.5z"
		/>
	<path fill="#808184" d="M34.5,5H28c-0.276,0-0.5,0.224-0.5,0.5S27.724,6,28,6h6.5C34.776,6,35,6.225,35,6.5v20
		c0,0.275-0.224,0.5-0.5,0.5H28c-0.276,0-0.5,0.224-0.5,0.5S27.724,28,28,28h6.5c0.827,0,1.5-0.673,1.5-1.5v-20
		C36,5.673,35.327,5,34.5,5z"/>
	<path fill="#808184" d="M7.127,12.425l-2.823,2.923c-0.187,0.194-0.187,0.501,0,0.695l2.823,2.923
		c0.098,0.102,0.229,0.152,0.36,0.152c0.125,0,0.25-0.047,0.347-0.141c0.199-0.191,0.204-0.508,0.013-0.707l-2.488-2.575
		l2.488-2.575c0.191-0.199,0.186-0.516-0.013-0.707C7.636,12.222,7.319,12.227,7.127,12.425z"/>
	<path fill="#808184" d="M28.166,18.978c0.097,0.094,0.222,0.141,0.347,0.141c0.131,0,0.262-0.051,0.36-0.152l2.823-2.923
		c0.187-0.194,0.187-0.501,0-0.695l-2.823-2.923c-0.191-0.198-0.509-0.203-0.707-0.012c-0.199,0.191-0.204,0.508-0.013,0.707
		l2.488,2.575l-2.488,2.575C27.962,18.47,27.967,18.786,28.166,18.978z"/>
</g>
</svg>
`,

orders:`
<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="5" y="4" width="14" height="17" rx="2" fill="#2a4157" fill-opacity=".24" stroke="#222" stroke-width="1.2"/><path d="M9 9h6m-6 4h6m-6 4h4" stroke="#222" stroke-width="1.2" stroke-linecap="round"/></svg>`
,
address:`
<svg width="20" height="20" viewBox="0 0 24 24"  xmlns="http://www.w3.org/2000/svg"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z" fill="#2a4157" fill-opacity=".4" stroke="#222"
   stroke-width="1.2"/></svg>`
,
cart:`

<svg width="20" height="20" viewBox="0 0 96 96" xmlns="http://www.w3.org/2000/svg"><defs><clipPath id="a"><path d="M0 0h96v96H0z"/></clipPath></defs><g clip-path="url(#a)"><g data-name="Group 154" fill="none" stroke="#58595b" stroke-linecap="round" stroke-linejoin="round" stroke-width="4" transform="translate(0 -116)"><path data-name="Path 188" d="M92 132h-7.381a8.36 8.36 0 0 0-7.956 5.47l-12.951 37.06a8.36 8.36 0 0 1-7.957 5.47H21.321a8.4 8.4 0 0 1-7.773-4.994l-8.925-21C2.387 148.746 6.445 143 12.4 143H57"/><circle data-name="Ellipse 335" cx="4.5" cy="4.5" r="4.5" transform="translate(20 187)"/><circle data-name="Ellipse 336" cx="4.5" cy="4.5" r="4.5" transform="translate(49 187)"/></g></g></svg>`
,
category:`

<svg width="20" height="20" viewBox="0 0 1024 1024" xmlns="http://www.w3.org/2000/svg"><path d="M393.236 279.846c-6.051-12-15.966-21.915-27.965-27.966-77.229-38.955-152.35 36.165-113.386 113.4 6.049 11.997 15.962 21.907 27.965 27.951 77.227 38.964 152.348-36.153 113.386-113.386zM258.917 434.764c-20.89-10.519-38.026-27.651-48.559-48.539-59.17-117.288 58.575-235.031 175.857-175.872 20.885 10.531 38.016 27.661 48.548 48.546 59.169 117.289-58.58 235.03-175.846 175.864zm512.341-30.749c6.428 0 11.636-5.208 11.636-11.636V252.743c0-6.428-5.208-11.636-11.636-11.636H631.622c-6.428 0-11.636 5.208-11.636 11.636v139.636c0 6.428 5.208 11.636 11.636 11.636zm0 46.545H631.622c-32.135 0-58.182-26.047-58.182-58.182V252.742c0-32.135 26.047-58.182 58.182-58.182h139.636c32.135 0 58.182 26.047 58.182 58.182v139.636c0 32.135-26.047 58.182-58.182 58.182m51.303 328.49c9.216 9.228 9.166 24.141-.112 33.307s-24.27 9.117-33.487-.112L600.799 623.829c-9.216-9.228-9.166-24.141.112-33.307s24.27-9.117 33.487.112z"/><path d="M789.29 590.559c9.228-9.216 24.141-9.166 33.307.112s9.117 24.27-.112 33.487L634.069 812.321c-9.228 9.216-24.141 9.166-33.307-.112s-9.117-24.27.112-33.487zM446.871 794.517c10.952 21.724-3.673 45.163-28.15 45.163H226.398c-24.476 0-39.101-23.44-28.149-45.164l97.435-193.257c11.816-23.439 41.934-23.439 53.751 0zM322.56 654.576l-69.283 137.418h138.566z"/><path d="M881.116 976.372c52.61 0 95.256-42.646 95.256-95.256V142.883c0-52.603-42.65-95.256-95.256-95.256H142.883c-52.606 0-95.256 42.653-95.256 95.256v738.233c0 52.61 42.646 95.256 95.256 95.256zm0 47.628H142.883C63.969 1024-.001 960.031-.001 881.116V142.883C-.001 63.977 63.972-.001 142.883-.001h738.233C960.027-.001 1024 63.977 1024 142.883v738.233C1024 960.03 960.031 1024 881.116 1024"/></svg>`
,

coupon:`

<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 248.774 248.774" xml:space="preserve"><path d="M219.179 51.502H29.6C13.277 51.502 0 63.539 0 78.335v92.104c0 14.796 13.277 26.833 29.6 26.833h189.577c16.318 0 29.597-12.037 29.597-26.833V78.335c0-14.796-13.279-26.833-29.595-26.833m14.378 118.937c0 6.404-6.455 11.616-14.38 11.616H29.6c-7.931 0-14.383-5.212-14.383-11.616V78.335c0-6.404 6.452-11.616 14.383-11.616h189.577c7.926 0 14.38 5.212 14.38 11.616z"/><path d="M67.622 104.742h15.217v13.097H67.622zm0 52.385h15.217v13.097H67.622zm0-78.579h15.217v13.097H67.622zm0 52.388h15.217v13.094H67.622zm84.404-27.429c0-11.874-9.858-21.611-21.616-21.611-11.874 0-21.613 9.62-21.613 21.611 0 12.115 9.741 21.613 21.613 21.613 11.758 0 21.616-9.617 21.616-21.613m-30.997 0c0-5.225 4.276-9.379 9.379-9.379s9.379 4.157 9.379 9.379c0 5.227-4.276 9.381-9.379 9.381s-9.379-4.157-9.379-9.381m65.16 20.903c-11.874-.043-21.651 9.544-21.697 21.537-.041 12.11 9.665 21.649 21.542 21.695 11.76.043 21.646-9.546 21.692-21.537.041-11.878-9.779-21.655-21.537-21.695m-.081 30.997c-5.103 0-9.376-4.162-9.376-9.384 0-5.227 4.276-9.381 9.376-9.381 5.108 0 9.381 4.157 9.381 9.381.003 5.225-4.273 9.384-9.381 9.384m-57.862 9.352 45.88-86.258 13.434 7.146-45.88 86.258z"/></svg>
    `
    ,
    product:`

<svg width="20" height="20" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><title/><g fill="none" fill-rule="evenodd"><path fill="#fff" fill-opacity=".01" fill-rule="nonzero" d="M24 0H0v24h24z"/><path stroke="#212121" stroke-linejoin="round" stroke-width="1.5" d="M22 7 12 2 2 7v10l10 5 10-5z"/><path stroke="#212121" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m2 7 10 5m0 10V12m10-5-10 5m5-7.5-10 5"/></g></svg>
    `,
    



}

  const props = defineProps({
    menuMode: {
      type: String,
      default: 'column',
      validator: (val) => ['row', 'column'].includes(val)
    }
  })

  const antMode = computed(() =>
    props.menuMode === 'row' ? 'horizontal' : 'inline'
  )


  import { usePage } from '@inertiajs/vue3'

const page = usePage()

const user = computed(() => page.props.auth.user)
  const isStudent = computed(() => user.value?.student !== null)
import Menuicon from './MenuItem.vue'; // Import the new component


</script>



<style scoped>
  .ant-menu a {
    text-decoration: none !important;
  }






.ant-menu-item-selected .menu-icon,
.ant-menu-submenu-selected .menu-icon {




}





</style>

<template>

  <a-menu  

:mode="antMode" :multiple="false" :overflowed-indicator="'⋯'" :theme="'light'"
    :inline-collapsed="collapsed" :selected-keys="selectedKeys" :open-keys="openKeys" @openChange="handleOpenChange">


<!--  for student  -->

  <a-menu-item v-if="isStudent" key="/dashboard/students">
       <template #icon>
              <span class="menu-icon" style="background: white; ">
            <span v-html="icons.dashboard" style="width:18px;height:18px;display:inline-block"></span>
          </span>
        </template>
      <Link href="/dashboard/students">
        home
      </Link>

    </a-menu-item>

    <a-menu-item v-if="isStudent" key="/my_register">
      <template #icon>
        <span class="menu-icon">
          <span v-html="icons.majors" style="width:18px;height:18px;display:inline-block"></span>
        </span>
      </template>
      <Link href="/my_register">{{ $t('menu.my_register') }}</Link>
    </a-menu-item>

    <a-menu-item v-if="isStudent" key="/profile">
      <template #icon>
        <span class="menu-icon">
          <span v-html="icons.cash" style="width:18px;height:18px;display:inline-block"></span>
        </span>
      </template>
      <Link href="/profile">{{ $t('menu.Top Up') }}</Link>
    </a-menu-item>

    




    <!-- for admin  -->

 <CanPermission :role="['Admin', 'Super-Admin']" > 
      <a-menu-item key="/dashboard">
        <template #icon>



              <span class="menu-icon">
            <span v-html="icons.dashboard" style="width:18px;height:18px;display:inline-block"></span>
          </span>

          
        </template>
        <Link href="/dashboard">{{ t('dashboard') }}</Link>
      </a-menu-item>
 </CanPermission> 



 



      <a-sub-menu :title="$t('menu.manage_school')" key="sub-school">
        <template #icon>
          <span class="menu-icon">
            <span v-html="icons.school" style="width:18px;height:18px;display:inline-block"></span>
          </span>
        </template>
 

 

        <a-sub-menu key="students" :title="$t('menu.students')">
          <template #icon>
            <span class="menu-icon">
              <span v-html="icons.students" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <a-menu-item key="/students">
            <template #icon>
              <span class="menu-icon">
                <span v-html="icons.students" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/students">{{ $t('menu.students') }}</Link>
          </a-menu-item>
          <a-menu-item key="/students_explorer">
            <template #icon>
              <span class="menu-icon">
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.students" style="width:18px;height:18px;display:inline-block"></span>
              </span>
              </span>
            </template>
            <Link href="/students_explorer">{{ $t('menu.students_explorer') }}</Link>
          </a-menu-item>
          <a-menu-item key="/admin/applicants">
            <template #icon>
              <span class="menu-icon">
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.students" style="width:18px;height:18px;display:inline-block"></span>
              </span>
              </span>
            </template>
            <Link href="/admin/applicants">{{ $t('សិស្សដាក់ពាក្យ') }}</Link>
          </a-menu-item>


          <!-- 🧾 Student Payment Report -->
          <a-menu-item key="/studentpayments">
            <template #icon>
              <span class="menu-icon">
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.payment" style="width:18px;height:18px;display:inline-block"></span>
              </span>
              </span>
            </template>
            <Link href="/studentpayments">{{ $t('សិស្សបង់ប្រាក់') }}</Link>
          </a-menu-item>
        </a-sub-menu>




        <a-menu-item key="/teachers">
          <template #icon>
            <span class="menu-icon">
            <span style="display: inline-flex; align-items: center; gap: 4px;">
              <span v-html="icons.teachers" style="width:18px;height:18px;display:inline-block"></span>
            </span>
            </span>
          </template>
          <Link href="/teachers">{{ $t('menu.teacher_list') }}</Link>
        </a-menu-item>
        



        <a-menu-item key="/educational/room-management/buildings">
          <template #icon>
            <span class="menu-icon">
            <span style="display: inline-flex; align-items: center; gap: 4px;">
              <span v-html="icons.RoomManagement" style="width:18px;height:18px;display:inline-block"></span>
            </span>
            </span>
          </template>
          <Link href="/educational/room-management/buildings">{{ $t('menu.room_management') }}</Link>
        </a-menu-item>

        <a-menu-item key="/educational/dms">
          <template #icon>
            <span class="menu-icon">
            <span style="display: inline-flex; align-items: center; gap: 4px;">
              <span v-html="icons.school" style="width:18px;height:18px;display:inline-block"></span>
            </span>
            </span>
          </template>
          <Link href="/educational/dms">{{ $t('អន្តេវាសិកដ្ឋាន (DMS)') }}</Link>
        </a-menu-item>


        <a-sub-menu key="Score" :title="$t('menu.score')">
          <template #icon>
            <span class="menu-icon">
            <span style="display: inline-flex; align-items: center; gap: 4px;">
              <span v-html="icons.score" style="width:18px;height:18px;display:inline-block"></span>
            </span>
            </span>
          </template>
          <a-menu-item key="/educational/scores">
            <template #icon>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.score" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/educational/scores">{{ $t('menu.score') }}</Link>
          </a-menu-item>

          <a-menu-item key="/educational/score/score-types">
            <template #icon>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.score" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/educational/score/score-types">{{ $t('menu.score-types') }}</Link>
          </a-menu-item>
        </a-sub-menu>


   

        <a-sub-menu key="timetable" :title="$t('menu.timetable')">
          <template #icon>
            <span class="menu-icon">
            <span style="display: inline-flex; align-items: center; gap: 4px;">
              <span v-html="icons.timetable" style="width:18px;height:18px;display:inline-block"></span>
            </span>
            </span>
          </template>

          <a-menu-item key="/timetables">
            <template #icon>
              <span class="menu-icon">
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.timetable" style="width:18px;height:18px;display:inline-block"></span>
              </span>
              </span>
            </template>
            <Link href="/timetables" preserve-scroll>{{ $t('menu.timetables') }}</Link>
          </a-menu-item>

          <a-menu-item key="/timeslots">
            <template #icon>
              <span class="menu-icon">
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.timetable" style="width:18px;height:18px;display:inline-block"></span>
              </span>
              </span>
            </template>
            <Link href="/timeslots" preserve-scroll>{{ $t('menu.timeslots') }}</Link>
          </a-menu-item>


        </a-sub-menu>










        <a-sub-menu key="academic" :title="$t('menu.academic_section')">

          <template #icon>
            <span class="menu-icon">
            <span style="display: inline-flex; align-items: center; gap: 4px;">
              <span v-html="icons.academic" style="width:18px;height:18px;display:inline-block"></span>
            </span>
            </span>
          </template>


          <a-menu-item key="/academic-years">
            <template #icon>
              <span class="menu-icon">
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.academic_years" style="width:18px;height:18px;display:inline-block"></span>
              </span>
              </span>
           </template>
            <Link href="/academic-years" preserve-scroll>{{ $t('menu.academic_years') }}</Link>
          </a-menu-item>

          <a-menu-item key="/semesters">
            <template #icon>
              <span class="menu-icon">
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.academic_years" style="width:18px;height:18px;display:inline-block"></span>
              </span>
              </span>
            </template>
            <Link href="/semesters" preserve-scroll>{{ $t('menu.semesters') }}</Link>
          </a-menu-item>

        </a-sub-menu>

        <a-sub-menu key="programs" :title="$t('menu.programs')">
          <template #icon>
            <span class="menu-icon">
            <span style="display: inline-flex; align-items: center; gap: 4px;">
              <span v-html="icons.programs" style="width:18px;height:18px;display:inline-block"></span>
            </span>
            </span>
          </template>

        <a-menu-item key="/major-pricings">
            <template #icon>
              <span class="menu-icon">
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.MajorPricingList" style="width:18px;height:18px;display:inline-block"></span>
              </span>
              </span>
           </template>
            <Link href="/major-pricings ">{{ $t('menu.major-pricings') }}</Link>
          </a-menu-item>



          <a-menu-item key="/faculties">
            <template #icon>
              <span class="menu-icon">
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <span v-html="icons.faculties" style="width:18px;height:18px;display:inline-block"></span>
              </span>
              </span>
            </template>
            <Link href="/faculties">{{ $t('menu.faculties') }}</Link>
          </a-menu-item>

          <a-menu-item key="/departments">
            <template #icon>
              <span class="menu-icon">
                <span v-html="icons.departments" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/departments">{{ $t('menu.departments') }}</Link>
          </a-menu-item>

          <a-menu-item key="/majors">
            <template #icon>
              <span class="menu-icon">
                <span v-html="icons.majors" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/majors">{{ $t('menu.majors') }}</Link>
          </a-menu-item>
          
         <a-menu-item key="/major-degree-levels">
            <template #icon>
              <span class="menu-icon">
                <span v-html="icons.MajorDegreeLevel" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/major-degree-levels">{{ $t('menu.major_degree_level') }}</Link>
          </a-menu-item>


          <a-menu-item key="/educational/subjects">
            <template #icon>
              <span class="menu-icon">
                <span v-html="icons.majors" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
           <Link href="/educational/subjects">{{ $t('menu.subjects') }}</Link>
          </a-menu-item>

          <a-menu-item key="/educational/curriculums">
            <template #icon>
              <span class="menu-icon">
                <span v-html="icons.programs" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/educational/curriculums">កម្មវិធីសិក្សា (Curriculum)</Link>
          </a-menu-item>

          <a-menu-item key="/educational/attendance">
            <template #icon>
              <span class="menu-icon">
                <span v-html="icons.user" style="width:18px;height:18px;display:inline-block"></span>
              </span>
            </template>
            <Link href="/educational/attendance">វត្តមានសិស្ស (Attendance)</Link>
          </a-menu-item>


        </a-sub-menu>








      </a-sub-menu>



    <CanPermission :can="['manage_shop']">


      <a-sub-menu :title="$t('menu.shop')" key="sub-shop">
        <template #icon>
          <span class="menu-icon">
            <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
        </span>
        </template>

        <a-menu-item key="/product">
          <template #icon>
            <span class="menu-icon">
              <span v-html="icons.product" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/product">{{ $t('menu.Home') }}</Link>
        </a-menu-item>



        <a-menu-item key="/user/Myorders">
          <template #icon>
            <span class="menu-icon">
              <span v-html="icons.orders" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/user/Myorders">{{ $t('menu.Myorders') }}</Link>
        </a-menu-item>


        <a-menu-item key="/ShippingAddress">
          <template #icon>
            <span class="menu-icon">
              <span v-html="icons.address" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/ShippingAddress">{{ $t('menu.ShippingAddress') }}</Link>
        </a-menu-item>


        <a-menu-item key="/myCart">
          <template #icon>
            <span class="menu-icon">
              <span v-html="icons.cart" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/myCart">{{ $t('menu.myCart') }}</Link>
        </a-menu-item>


        <a-menu-item key="/admin/products">
          <template #icon>
            <span class="menu-icon">
              <span v-html="icons.product" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/admin/products">{{ $t('menu.myproduct') }}</Link>
        </a-menu-item>

 
        



    <a-menu-item key="/categoriespage">
          <template #icon>
            <span class="menu-icon">
              <span v-html="icons.category" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
         <Link href="/categoriespage">{{ $t('menu.categories') }}</Link>
        </a-menu-item>



        <a-menu-item key="/my-products_page">
          <template #icon>
            <span class="menu-icon">
              <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/my-products_page">{{ $t('menu.my_products_page') }}</Link>
        </a-menu-item>






        <a-menu-item key="/admin/orders">
          <template #icon>
            <span class="menu-icon">
              <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/admin/orders">{{ $t('menu.admin_orders') }}</Link>
        </a-menu-item>




        <a-menu-item key="/Withdraw">
          <template #icon>
            <span class="menu-icon">
              <span v-html="icons.shop" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>
          <Link href="/Withdraw">{{ $t('menu.withdraw') }}</Link>
        </a-menu-item>


        <a-menu-item key="/Coupons/Promotions">
          <template #icon>
            <span class="menu-icon">
              <span v-html="icons.coupon" style="width:18px;height:18px;display:inline-block"></span>
            </span>
          </template>

          <Link href="/Coupons/Promotions">{{ $t('menu.coupons_promotions') }}</Link>
        </a-menu-item>





      </a-sub-menu>
    </CanPermission>

    <CanPermission :can="['view_permissions']">


    <a-sub-menu :title="$t('menu.management_permissions')" key="sub1">
      <template #icon>
        <span  class="menu-icon" >
          <span v-html="icons.promotion" style="width:18px;height:18px;display:inline-block"></span>
        </span>
      </template>

      <CanPermission :can="['view_permissions']">
        <a-menu-item key="/permissions">
          <template #icon>
              <!-- <span class="menu-icon">

            <LockOutlined />
            </span> -->

             <LockOutlined />


          </template>
          <Link href="/permissions">{{ $t('menu.permissions') }}</Link>
        </a-menu-item>
      </CanPermission>

      <CanPermission :can="['view_roles']">
        <a-menu-item key="/roles">
          <template #icon>  
            <span class="menu-icon">
            <UserOutlined />
            </span>
          </template>
          <Link href="/roles">{{ $t('menu.roles') }}</Link>
        </a-menu-item>
      </CanPermission>

      <CanPermission :can="['view_user']">
        <a-menu-item key="/users">
          <template #icon>
            <span class="menu-icon">
            <TeamOutlined />
            </span>
          </template>
          <Link href="/users">{{ $t('menu.users') }}</Link>
        </a-menu-item>


        <a-menu-item key="/sessionspage">
          <template #icon>
            <span class="menu-icon">
            <TeamOutlined />
            </span>
          </template>
          <Link href="/sessionspage">{{ $t('menu.sessionspage') }}</Link>
        </a-menu-item>

      </CanPermission>


      <a-menu-item key="/my-sessionspage">
        <template #icon>
          <span class="menu-icon">
          <TeamOutlined />
          </span>
        </template>
        <Link href="/my-sessionspage">{{ $t('menu.my_sessionspage') }}</Link>
      </a-menu-item>
    </a-sub-menu>
    </CanPermission>




    <!-- <CanPermission :can="['manage_systemsettings']"> -->



      <CanPermission :can="['view_announcements']">
          <a-menu-item key="/announcements">
              <template #icon>
                <span class="menu-icon">
                  <span v-html="icons.announcement" style="width:18px;height:18px;display:inline-block"></span>
                </span>
              </template>
              <Link href="/announcements">{{ $t('ដំណឹងថ្មីៗ') }}</Link>
          </a-menu-item>

                <a-menu-item key="/cms/posts">
              <template #icon>
                <span class="menu-icon">
                  <span v-html="icons.announcement" style="width:18px;height:18px;display:inline-block"></span>
                </span>
              </template>
              <Link href="/cms/posts">{{ $t('មិត្តកីឡាន់') }}</Link>
          </a-menu-item>

          <a-sub-menu key="lms_menu">
              <template #icon>
                <span class="menu-icon">
                  <span v-html="icons.product" style="width:18px;height:18px;display:inline-block"></span>
                </span>
              </template>
              <template #title>{{ $t('បណ្ណាល័យ') }}</template>
              <a-menu-item key="/lms/library">
                  <Link href="/lms/library">{{ $t('ស្វែងរកសៀវភៅ') }}</Link>
              </a-menu-item>
              <a-menu-item key="/lms/books">
                  <Link href="/lms/books">{{ $t('គ្រប់គ្រងសៀវភៅ') }}</Link>
              </a-menu-item>
              <a-menu-item key="/lms/categories">
                  <Link href="/lms/categories">{{ $t('ប្រភេទសៀវភៅ') }}</Link>
              </a-menu-item>
              <a-menu-item key="/lms/locations">
                  <Link href="/lms/locations">{{ $t('ទីតាំងទុកដាក់') }}</Link>
              </a-menu-item>
              <a-menu-item key="/lms/borrows/create">
                  <Link href="/lms/borrows/create">{{ $t('បញ្ចេញសៀវភៅ') }}</Link>
              </a-menu-item>
              <a-menu-item key="/lms/borrows">
                  <Link href="/lms/borrows">{{ $t('ប្រវត្តិខ្ចីសៀវភៅ') }}</Link>
              </a-menu-item>
          </a-sub-menu>

          <a-menu-item key="/ms/chat">
              <template #icon>
                <span class="menu-icon">
                  <span v-html="icons.communication" style="width:18px;height:18px;display:inline-block"></span>
                </span>
              </template>
              <Link href="/ms/chat">{{ $t('សារ') }}</Link>
          </a-menu-item>




          
      </CanPermission>
      
 <CanPermission :role="['Admin', 'Super-Admin']" > 
 

     
        <a-menu-item key="/Banner">
          <template #icon>
            <span class="menu-icon">
              <span v-html="icons.banner" />
            </span>
          </template>
          <Link href="/Banner">{{ $t('menu.Banner') }}</Link>
        </a-menu-item>


      <a-menu-item key="/payment-methods">
        <template #icon>
              <span class="menu-icon">
            <span v-html="icons.payment" style="width:18px;height:18px;display:inline-block"></span>
          </span>
        </template>
        <Link href="/payment-methods">{{ t('payment_methods') }}</Link>
      </a-menu-item>



<!-- 
      <a-menu-item key="/admin/system-settings">

        <template #icon>
          <span class="menu-icon">
            <span v-html="icons.settings" style="width:18px;height:18px;display:inline-block"></span>
          </span>
        </template>

        <Link href="/admin/system-settings">{{ t('site_settings') }}</Link>
      </a-menu-item>
       -->
    </CanPermission>






        <a-menu-item key="/theme/custom">
      <template #icon>
        <span class="menu-icon">
          <span v-html="icons.themeui" style="width:18px;height:18px;display:inline-block"></span>
        </span>
      </template>
      <Link href="/theme/custom">{{ $t('menu.custom_theme') }}</Link>
    </a-menu-item>

    

  </a-menu>
</template>

<style scoped>

.icon-box {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 14px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.gradient-blue { background: linear-gradient(135deg, #3b82f6, #2563eb); }
.gradient-purple { background: linear-gradient(135deg, #a855f7, #7c3aed); }
.gradient-orange { background: linear-gradient(135deg, #f97316, #ea580c); }
.gradient-green { background: linear-gradient(135deg, #22c55e, #16a34a); }


</style>



