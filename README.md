# 🎓 ប្រព័ន្ធគ្រប់គ្រង

<p align="center">
  <img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="300" alt="Laravel Logo">
</p>

<p align="center">
  <strong>ប្រព័ន្ធគ្រប់គ្រងសិក្សា និងពាណិជ្ជកម្មអេឡិចត្រូនិកទំនើប</strong>
</p>

## 📋 អំពីគម្រោង

ប្រព័ន្ធគ្រប់គ្រង គឺជាកម្មវិធីគ្រប់គ្រងដ៏ទូលំទូលាយមួយដែលរួមបញ្ចូលគ្នានូវ:

- 🎓 **ប្រព័ន្ធគ្រប់គ្រងសិក្សា** (Educational Management System)
- 🛒 **ប្រព័ន្ធពាណិជ្ជកម្មអេឡិចត្រូនិក** (E-commerce Platform)
- 💼 **ប្រព័ន្ធ POS** (Point of Sale System)

កម្មវិធីនេះត្រូវបានបង្កើតឡើងដោយប្រើ **Laravel** សម្រាប់ Backend និង **Vue.js** ជាមួយ **Inertia.js** សម្រាប់ Frontend ដើម្បីផ្តល់នូវបទពិសោធន៍អ្នកប្រើប្រាស់ដ៏ទំនើប និងរហ័ស។

## ✨ លក្ខណៈពិសេស

### 🎓 ម៉ូឌុលសិក្សា (Educational Module)

- **គ្រប់គ្រងសិស្ស**: ប្រព័ន្ធរុករកសិស្ស ការស្វែងរក តម្រៀបតាមថ្នាក់រៀន និងកម្រងឯកសារ
- **គ្រប់គ្រងពិន្ទុ**: តាមដានពិន្ទុសិស្ស និងលទ្ធផលសិក្សា
- **ការចូលរៀន**: ប្រព័ន្ធតាមដានការចូលរៀនរបស់សិស្ស
- **របាយការណ៍**: បង្កើតរបាយការណ៍សិក្សា និងវិញ្ញាបនប័ត្រ
- **កាលវិភាគ**: បង្កើត និងទាញយក PDF កាលវិភាគ
- **ព័ត៌មានសាធារណៈ**: ទំព័រមហាវិទ្យាល័យ មុខវិជ្ជា និងគ្រូបង្រៀន
- **អំពីយើង**: ទំព័រព័ត៌មានស្ថាប័ន

### 🛒 ម៉ូឌុលពាណិជ្ជកម្មអេឡិចត្រូនិក (E-commerce Module)

- **គ្រប់គ្រងផលិតផល**: បន្ថែម កែប្រែ និងលុបផលិតផល
- **ប្រព័ន្ធពិនិត្យមើល**: អតិថិជនអាចផ្តល់ការពិនិត្យមើល និងរូបភាព
- **បាណឺរ Flash Sale**: បង្ហាញផលិតផលកំពុងបញ្ចុះតម្លៃ
- **ប្រព័ន្ធកម្មង់**: គ្រប់គ្រងកម្មង់ និងស្ថានភាពកម្មង់
- **ការជូនដំណឹង Telegram**: ផ្ញើការជូនដំណឹងកម្មង់តាម Telegram
- **បង្កើតរូបភាព AI**: ប្រើ Google Gemini និង Imagen 3 ដើម្បីបង្កើតរូបភាពប្រភេទ
- **Markdown Support**: ការពិពណ៌នាផលិតផលជា Markdown format

### 💼 ម៉ូឌុល POS (Point of Sale Module)

- **ចំណុចលក់**: ចំណុចប្រព័ន្ធលក់ទំនើប
- **គ្រប់គ្រងស្តុក**: តាមដានស្តុកផលិតផល
- **របាយការណ៍ការលក់**: វិភាគការលក់ប្រចាំថ្ងៃ ខែ និងឆ្នាំ

## 🚀 បច្ចេកវិទ្យាដែលប្រើ

- **Backend**: Laravel 10.x
- **Frontend**: Vue.js 3 + Inertia.js
- **UI Framework**: Bootstrap 5, Ant Design Vue
- **Database**: MySQL / PostgreSQL
- **AI Integration**: Google Gemini API, Imagen 3
- **Notifications**: Telegram Bot API
- **File Storage**: Laravel Storage
- **Authentication**: Laravel Sanctum

## 📦 ការដំឡើង

### តម្រូវការប្រព័ន្ធ

- PHP >= 8.1
- Composer
- Node.js >= 18.x
- NPM / Yarn
- MySQL >= 8.0 ឬ PostgreSQL >= 13

### ជំហានការដំឡើង

1. **ចម្លង Repository**

```bash
git clone <repository-url>
cd myapp
```

1. **ដំឡើង Dependencies**

```bash
# Backend dependencies
composer install

# Frontend dependencies
npm install
```

1. **កំណត់រចនាសម្ព័ន្ធបរិស្ថាន**

```bash
# ចម្លង .env file
cp .env.example .env

# បង្កើត Application Key
php artisan key:generate
```

1. **កំណត់រចនាសម្ព័ន្ធមូលដ្ឋានទិន្នន័យ**

កែប្រែ `.env` file ជាមួយព័ត៌មានមូលដ្ឋានទិន្នន័យរបស់អ្នក:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kis_management
DB_USERNAME=root
DB_PASSWORD=
```

1. **ដំណើរការ Migration**

```bash
php artisan migrate
```

1. **ដំណើរការ Seeders (ប្រសិនបើមាន)**

```bash
php artisan db:seed
```

1. **បង្កើត Storage Link**

```bash
php artisan storage:link
```

1. **Build Assets**

```bash
# សម្រាប់ការអភិវឌ្ឍ
npm run dev

# សម្រាប់ការផលិត
npm run build
```

## 🔧 ការកំណត់រចនាសម្ព័ន្ធ

### Telegram Bot (សម្រាប់ការជូនដំណឹងកម្មង់)

បន្ថែមព័ត៌មានទាំងនេះក្នុង `.env`:

```env
TELEGRAM_BOT_TOKEN=your_bot_token
TELEGRAM_CHAT_ID=your_chat_id
```

### Google Gemini API (សម្រាប់បង្កើតរូបភាព AI)

បន្ថែម API key របស់អ្នកក្នុង `.env`:

```env
GEMINI_API_KEY=your_gemini_api_key
```

## 🏃 ដំណើរការកម្មវិធី

1. **ចាប់ផ្តើម Development Server**

```bash
# Laravel server
php artisan serve

# Vite dev server (នៅក្នុង terminal ផ្សេង)
npm run dev
```

1. **ចូលប្រើកម្មវិធី**

បើក browser របស់អ្នក ហើយចូលទៅកាន់: `http://localhost:8000`

## 📱 មុខងារសំខាន់ៗ

### ការរុករកសិស្ស (Student Explorer)

- ស្វែងរកសិស្សតាមឈ្មោះ អត្តលេខ ឬថ្នាក់
- តម្រៀបសិស្សតាមថ្នាក់រៀន និងកម្រងឯកសារ
- មើលព័ត៌មានលម្អិតសិស្ស ពិន្ទុ និងការចូលរៀន
- បង្កើត និងទាញយកកាលវិភាគ PDF
- បញ្ជូនរបាយការណ៍ និងវិញ្ញាបនប័ត្រ

### ទំព័រផលិតផល (Product Pages)

- បង្ហាញផលិតផលជា grid responsive
- ការពិនិត្យមើលផលិតផលជាមួយរូបភាព
- ប្រព័ន្ធពិន្ទុផ្កាយ និងមតិយោបល់
- Flash sale banners និងបញ្ចុះតម្លៃ
- ការពិពណ៌នាផលិតផលជា Markdown

### ប្រព័ន្ធកម្មង់ (Order System)

- តាមដានស្ថានភាពកម្មង់
- ការជូនដំណឹងតាម Telegram ស្វ័យប្រវត្តិ
- តំណតាមដានកម្មង់
- របាយការណ៍ការលក់

## 🎨 ការរចនា UI/UX

កម្មវិធីនេះប្រើការរចនាទំនើប និងទាក់ទាញ:

- **Dark Mode Support**: ទាំងមុខងារសិក្សា និងពាណិជ្ជកម្ម
- **Responsive Design**: ដំណើរការល្អលើគ្រប់ឧបករណ៍
- **Modern Animations**: Micro-animations សម្រាប់បទពិសោធន៍ល្អប្រសើរ
- **Premium Aesthetics**: ពណ៌ស័ក្តិសម gradients ទន់ និង typography ទំនើប

## 📚 ឯកសារយោង

- [Laravel Documentation](https://laravel.com/docs)
- [Vue.js Documentation](https://vuejs.org/guide/introduction.html)
- [Inertia.js Documentation](https://inertiajs.com)
- [Ant Design Vue](https://antdv.com/components/overview)
- [Bootstrap 5 Documentation](https://getbootstrap.com/docs/5.3/)

## 🤝 ការចូលរួមចំណែក

យើងសូមស្វាគមន៍ការចូលរួមចំណែករបស់អ្នក! សូមមើល guidelines ការចូលរួមចំណែក។

## 🔒 សុវត្ថិភាព

ប្រសិនបើអ្នករកឃើញបញ្ហាសុវត្ថិភាព សូមទាក់ទងយើងភ្លាមៗ។

## 📄 អាជ្ញាប័ណ្ណ

គម្រោងនេះត្រូវបានផ្តល់អាជ្ញាប័ណ្ណក្រោម [MIT license](https://opensource.org/licenses/MIT).

---

<p align="center">
  បង្កើតដោយ ❤️ ដើម្បីការអប់រំ និងពាណិជ្ជកម្មទំនើប
</p>
