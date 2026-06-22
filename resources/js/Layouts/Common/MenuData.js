/**
 * RAW Menu Configuration
 * This file is shared between Menu.vue and AppPortal.vue
 */
export const getMenuData = (t, { isStudent, isTeacher, isAdmin, isLeader }) => [
  // --- Student Section ---
  {
    key: '/dashboard/students',
    href: '/dashboard/students',
    label: t('menu_dashboard'),
    icon: 'DashboardOutlined',
    gradient: 'bg-gradient-to-br from-blue-400 to-indigo-600',
    visible: isStudent,
  },

  {
    key: '/myTranscript',
    href: '/myTranscript',
    label: t('menu.my_transcript'),
    icon: 'TrophyOutlined',
    gradient: 'bg-gradient-to-br from-amber-400 to-orange-500',
    visible: isStudent,
  },

  // --- Teacher Section ---
  {
    key: '/dashboard/teachers',
    href: '/dashboard/teachers',
    label: t('menu_dashboard'),
    icon: 'DashboardOutlined',
    gradient: 'bg-gradient-to-br from-emerald-400 to-teal-600',
    visible: isTeacher,
  },
  // {
  //   key: '/teacher-portal/students',
  //   href: '/teacher-portal/students',
  //   label: t('menu.my_students'),
  //   icon: 'UserOutlined',
  //   gradient: 'bg-gradient-to-br from-teal-400 to-cyan-600',
  //   visible: isTeacher,
  // },
  {
    key: '/teacher-portal/students/score',
    href: '/teacher-portal/students/score',
    label: t('menu.student_scores'),
    can: ['scores.scores.input_score_own'],
    icon: 'BookOutlined',
    gradient: 'bg-gradient-to-br from-cyan-400 to-blue-600',
    visible: isTeacher,
  },

  // --- Admin Section ---
  {
    key: '/dashboard',
    href: '/dashboard',
    label: t('menu_dashboard'),
    icon: 'DashboardOutlined',
    gradient: 'bg-gradient-to-br from-violet-500 to-fuchsia-600',
    roles: ['Admin', 'Super-Admin'],
  },




  {
    key: '/students', href: '/students',
    can: ['academic.students.view'],
    label: t('menu.students'),
    icon: 'TeamOutlined',
    gradient: 'bg-gradient-to-br from-blue-400 to-blue-600'
  },



  /*
 {
   key: 'students',
   label: t('menu.students'),
   icon: 'TeamOutlined',
   gradient: 'bg-gradient-to-br from-blue-500 to-indigo-600',
   can: ['academic.students.view', 'academic.studentpayments.view'],
   children: [
     { key: '/students', href: '/students', can: ['academic.students.view'], label: t('menu.students'), icon: 'user-graduate', gradient: 'bg-gradient-to-br from-blue-400 to-blue-600' },
  
       { key: '/studentpayments', href: '/studentpayments', can: ['academic.studentpayments.view'], label: t('menu.studentpayments'), icon: 'user-graduate', gradient: 'bg-gradient-to-br from-indigo-400 to-indigo-600' },
       { key: '/studentpayments/debts', href: '/studentpayments/debts', can: ['academic.studentpayments.view'], label: `${t('menu.student_debts')} (Debts)`, icon: 'CreditCardOutlined', gradient: 'bg-gradient-to-br from-rose-400 to-rose-600' },
       { key: '/educational/billing', href: '/educational/billing', can: ['academic.studentpayments.view'], label: t('menu.registration_billing'), icon: 'file-invoice-dollar', gradient: 'bg-gradient-to-br from-emerald-400 to-emerald-600' },
 
   ],

 },
        { key: '/applicants', href: '/admin/applicants', can: ['academic.applicants.view'], label: t('menu.applicants'), icon: 'user-graduate', gradient: 'bg-gradient-to-br from-cyan-400 to-cyan-600' },
    */
  {
    key: '/teachers', href: '/teachers', can: ['academic.teachers.view'],
    label: t('menu.teacher_list'),
    icon: 'TeamOutlined',
    gradient: 'bg-gradient-to-br from-teal-400 to-teal-600'
  },

  /*
  {
    key: 'teachers-group',
    label: t('menu.teacher_list'),
    icon: 'chalkboard-user',
    gradient: 'bg-gradient-to-br from-teal-500 to-emerald-600',
    can: ['academic.teachers.view'],
    children: [
      { key: '/teachers', href: '/teachers', label: t('menu.teacher_list'), icon: 'chalkboard-user', gradient: 'bg-gradient-to-br from-teal-400 to-teal-600' },
    
       { key: '/teachers/subject', href: '/teachers/subject', label: t('menu.teacher_subject_control'), icon: 'BookOutlined', gradient: 'bg-gradient-to-br from-emerald-400 to-emerald-600' },
       { key: '/teachers/TeacherTeachingTime', href: '/teachers/TeacherTeachingTime', label: t('menu.teacher_teaching_time_control'), icon: 'ClockCircleOutlined', gradient: 'bg-gradient-to-br from-green-400 to-green-600' },
   
    ]
  },
    */
  {
    key: 'scores',
    label: t('menu.score'),
    icon: 'TrophyOutlined',
    gradient: 'bg-gradient-to-br from-amber-400 to-yellow-600',
    can: ['scores.scoressettings.view', 'scores.scores.view'],
    children: [
      { key: '/educational/score/score-types', href: '/educational/score/score-types', label: t('menu.score_types'), can: ['scores.scoressettings.view'], icon: 'TrophyOutlined', gradient: 'bg-gradient-to-br from-amber-400 to-amber-600' },

      { key: '/educational/scores/settings/Grade Settings', href: '/educational/scores/settings/Grade Settings', can: ['scores.scoressettings.view'], label: t('grade_settings'), icon: 'TrophyOutlined', gradient: 'bg-gradient-to-br from-yellow-400 to-yellow-600' },
      /*
       { key: '/educational/scores/settings/summaries', href: '/educational/scores/settings/summaries', label: 'សង្ខេបពិន្ទុ', can: ['scores.scoressettings.view'], icon: 'TableOutlined', gradient: 'bg-gradient-to-br from-amber-500 to-orange-600' },
       { key: '/educational/scores/major-total', href: '/educational/scores/major-total', label: 'ពិន្ុតាមដេប៉ាតឺម៉ង់', can: ['scores.scores.view'], icon: 'BarChartOutlined', gradient: 'bg-gradient-to-br from-orange-500 to-red-600' },
       { key: '/educational/scores/major-total/yearly', href: '/educational/scores/major-total/yearly', label: 'ពិន្ទុប្រចាំឆ្នាំ', can: ['scores.scores.view'], icon: 'LineChartOutlined', gradient: 'bg-gradient-to-br from-yellow-500 to-amber-600' },
     */
      { key: '/educational/scores', href: '/educational/scores', label: t('menu.score'), icon: 'TrophyOutlined', gradient: 'bg-gradient-to-br from-amber-400 to-yellow-600', can: ['scores.scores.view'] },
    ],
  },

  /*
  {
    key: 'timetables_group',
    label: t('menu.timetable'),
    icon: 'CalendarOutlined',
    gradient: 'bg-gradient-to-br from-blue-500 to-indigo-600',
    can: ['academic.timetables.view'],
    children: [
      { key: '/timetables', href: '/timetables', label: t('menu.timetables'), icon: 'CalendarOutlined', gradient: 'bg-gradient-to-br from-blue-400 to-blue-600' },
      { key: '/timeslots', href: '/timeslots', label: t('menu.timeslots'), icon: 'HourglassOutlined', gradient: 'bg-gradient-to-br from-purple-400 to-purple-600' },
      { key: '/timetables/room-usage', href: '/timetables/room-usage', label: 'បន្ទប់ប្រើប្រាស់ (Room Usage)', icon: 'HomeOutlined', gradient: 'bg-gradient-to-br from-cyan-400 to-cyan-600' },
    ]
  },
  */

  /*

{
  key: 'attendance_group',
  label: t('menu.attendance'),
  icon: 'CheckSquareOutlined',
  gradient: 'bg-gradient-to-br from-emerald-500 to-teal-600',
  can: ['academic.attendances.view'],
  children: [
    { key: '/educational/attendance', href: '/educational/attendance', label: t('menu.student_attendance'), icon: 'UserOutlined', gradient: 'bg-gradient-to-br from-emerald-400 to-emerald-600' },
  ]
},



  {
    key: 'ranking',
    label: t('menu.ranking'),
    icon: 'CrownOutlined',
    gradient: 'bg-gradient-to-br from-yellow-400 to-amber-600',
    roles: ['Admin', 'Super-Admin', 'Teacher'],
    children: [
      { key: '/educational/ranking/students', href: '/educational/ranking/students', label: t('top_students') || 'សិស្សឆ្នើម', icon: 'UserOutlined', gradient: 'bg-gradient-to-br from-blue-400 to-indigo-600' },
      { key: '/educational/ranking/teachers', href: '/educational/ranking/teachers', label: t('top_teachers') || 'គ្រូបង្រៀនឆ្នើម', icon: 'StarOutlined', gradient: 'bg-gradient-to-br from-emerald-400 to-teal-600' },
    ],
  },
 
  */

  {
    key: 'evaluation_menu',
    label: t('menu.evaluation') || 'ការវាយតម្លៃ (Evaluation)',
    icon: 'FormOutlined',
    gradient: 'bg-gradient-to-br from-sky-500 to-blue-700',
    can: ['evaluations.evaluations.view',
      'evaluations.evaluationreports.view'

    ],
    children: [
      { key: '/evaluation/dashboard', href: '/evaluation/dashboard', label: t('menu_dashboard') || 'ផ្ទាំងគ្រប់គ្រង', icon: 'DashboardOutlined', gradient: 'bg-gradient-to-br from-sky-400 to-sky-600', can: ['evaluations.evaluations.view'] },
      // { key: '/evaluation', href: '/evaluation', label: t('menu.evaluation_list') || 'បញ្ជីការវាយតម្លៃ', icon: 'UnorderedListOutlined', gradient: 'bg-gradient-to-br from-blue-400 to-blue-600', can: ['evaluations.evaluations.view'] },
      { key: '/evaluation/criteria', href: '/evaluation/criteria', label: t('menu.criteria_management') || 'គ្រប់គ្រងលក្ខខណ្ឌ', icon: 'SettingOutlined', gradient: 'bg-gradient-to-br from-indigo-400 to-indigo-600', can: ['evaluations.evaluationcriteria.view'] },
      { key: '/evaluation/forms', href: '/evaluation/forms', label: t('menu.form_builder') || 'បង្កើតទម្រង់', icon: 'FormOutlined', gradient: 'bg-gradient-to-br from-cyan-400 to-cyan-600', can: ['evaluations.evaluationforms.view'] },
      { key: '/evaluation/reports', href: '/evaluation/reports', label: t('menu.evaluation_reports') || 'របាយការណ៍លទ្ធផល', icon: 'PieChartOutlined', gradient: 'bg-gradient-to-br from-purple-400 to-purple-600', can: ['evaluations.evaluationreports.reports'] },
      { key: '/evaluation/reports/rankings', href: '/evaluation/reports/rankings', label: t('menu.teacher_rankings') || 'ចំណាត់ថ្នាក់គ្រូបង្រៀន', icon: 'TrophyOutlined', gradient: 'bg-gradient-to-br from-yellow-400 to-orange-500', can: ['evaluations.evaluationreports.rankings'] },
      { key: '/evaluation/reports/comparison', href: '/evaluation/reports/comparison', label: t('menu.faculty_comparison') || 'ប្រៀបធៀបមហាវិទ្យាល័យ', icon: 'BarChartOutlined', gradient: 'bg-gradient-to-br from-amber-400 to-orange-600', can: ['evaluations.evaluationreports.comparison'] },
      //  { key: '/evaluation/admin/issues', href: '/evaluation/admin/issues', label: t('menu.issues') || 'មតិយោបល់ (Issues)', icon: 'MessageOutlined', gradient: 'bg-gradient-to-br from-violet-400 to-violet-600', can: ['evaluations.evaluationreports.reports'] },
    ],
  },




  {
    key: 'academicyears',
    label: t('menu.academic_years'),
    icon: 'CalendarOutlined',
    gradient: 'bg-gradient-to-br from-slate-500 to-slate-700',
    can: ['academic.academic_years.view'],
    children: [
      {
        key: '/academic-years', href: '/academic-years',
        label: t('menu.academic_years'),
        can: ['academic.academic_years.view'],
        icon: 'CalendarOutlined', gradient: 'bg-gradient-to-br from-slate-400 to-slate-600'
      },
      {
        key: '/semesters', href: '/semesters'
        , label: t('menu.semesters'),
        can: ['academic.academic_years.view'],
        icon: 'CalendarTwoTone', gradient: 'bg-gradient-to-br from-zinc-400 to-zinc-600'
      },
      {
        key: '/study-shifts', href: '/study-shifts', label: t('menu.study_shifts'),
        can: ['timetables.studyshifts.view'],
        icon: 'ClockCircleOutlined', gradient: 'bg-gradient-to-br from-indigo-400 to-indigo-600'
      },

    ],
  },


  /*
  {
    key: 'scholarships',
    label: t('menu.scholarships'),
    icon: 'AppstoreOutlined',
    gradient: 'bg-gradient-to-br from-purple-500 to-indigo-700',
    can: ['academic.structures.view'],
    children: [
      { key: '/educational/scholarships/settings', href: '/educational/scholarships/settings', label: 'ប្រភេទអាហារូបករណ៍', icon: 'award', gradient: 'bg-gradient-to-br from-purple-400 to-purple-600' },
      { key: '/educational/scholarships/candidates', href: '/educational/scholarships/candidates', label: 'បេក្ខជនអាហារូបករណ៍ (Pre-Student)', icon: 'user-plus', gradient: 'bg-gradient-to-br from-fuchsia-400 to-fuchsia-600' },
      { key: '/educational/scholarships/claims', href: '/educational/scholarships/claims', label: 'ការស្នើសុំ និងបញ្ជាក់ (Claims)', icon: 'user-check', gradient: 'bg-gradient-to-br from-violet-400 to-violet-600' },
    ],
  },
  */
  {
    key: 'programs',
    label: t('menu.programs'),
    icon: 'AppstoreOutlined',
    gradient: 'bg-gradient-to-br from-indigo-500 to-blue-700',
    can: [
      'academic.curriculums.view',
      'academic.structures.view',
      'academic.faculties.view',
      'academic.majors.view',
      'academic.degreelevels.view',
      'academic.subjects.view'
    ],

    children: [
      {
        key: '/educational/structure/tuition-fees',
        href: '/educational/structure/tuition-fees',
        label: t('menu.tuition_fees') || t('tuition_fees') || 'តម្លៃសិក្សាគោល (Tuition Fees)',
        icon: 'DollarOutlined', gradient: 'bg-gradient-to-br from-emerald-400 to-teal-600', can: ['academic.tuitionfees.view']
      },
      {
        key: '/educational/curriculums', href: '/educational/curriculums', label: t('menu.curriculum'),
        icon: 'ProfileOutlined', gradient: 'bg-gradient-to-br from-indigo-400 to-indigo-600', can: ['academic.curriculums.view']
      },
      {
        key: '/faculties', href: '/faculties', label: t('menu.faculties'),
        icon: 'BookOutlined', gradient: 'bg-gradient-to-br from-blue-400 to-blue-600', can: ['academic.faculties.view']
      },
      {
        key: '/departments', href: '/departments', label: t('menu.departments'),
        icon: 'BookOutlined', gradient: 'bg-gradient-to-br from-cyan-400 to-cyan-600', can: ['academic.faculties.view']
      },
      {
        key: '/majors', href: '/majors', label: t('menu.majors'),
        icon: 'BookOutlined', gradient: 'bg-gradient-to-br from-sky-400 to-sky-600', can: ['academic.majors.view']
      },
      {
        key: '/major-degree-levels', href: '/major-degree-levels', label: t('menu.major_degree_level'),
        icon: 'BookOutlined', gradient: 'bg-gradient-to-br from-amber-400 to-amber-600', can: ['academic.degreelevels.view']
      },
      {
        key: '/educational/subjects', href: '/educational/subjects', label: t('menu.subjects'),
        icon: 'BookOutlined', gradient: 'bg-gradient-to-br from-teal-400 to-teal-600', can: ['academic.subjects.view']
      },
    ],
  },

  {
    key: 'cms',
    label: t('cms'),
    icon: 'bullhorn',
    gradient: 'bg-gradient-to-br from-indigo-500 to-blue-700',
    can: ['cms.banners.view', 'cms.posts.view'],
    children: [

      // { key: '/announcements', href: '/announcements', label: t('menu.announcements'), icon: 'bullhorn', gradient: 'bg-gradient-to-br from-rose-400 to-red-600', can: ['academic.announcements.view'] },

      { key: '/cms/posts', href: '/cms/posts', label: t('menu.cms_posts'), icon: 'newspaper', gradient: 'bg-gradient-to-br from-orange-400 to-rose-600', can: ['cms.posts.view'] },

      {
        key: '/Banner', href: '/Banner', label: t('menu.Banner'),
        icon: 'PictureOutlined',
        gradient: 'bg-gradient-to-br from-fuchsia-500 to-pink-600',
        can: ['system.banners.view']
      },



    ],
  },



  { key: '/payment-methods', href: '/payment-methods', label: t('payment_methods'), icon: 'CreditCardOutlined', gradient: 'bg-gradient-to-br from-emerald-500 to-teal-600', can: ['finance.methods.view'] },

  /*
  {
    key: 'demographics',
    label: t('menu.demographics') || 'User Demographics',
    icon: 'PieChartOutlined',
    gradient: 'bg-gradient-to-br from-blue-500 to-indigo-600',
    roles: ['Admin', 'Super-Admin'],
    children: [
      { key: '/system/demographics', href: '/system/demographics', label: 'Data Table', icon: 'TableOutlined', gradient: 'bg-gradient-to-br from-blue-400 to-indigo-600' },
      { key: '/system/demographics/map', href: '/system/demographics/map', label: 'Geographic Map', icon: 'EnvironmentOutlined', gradient: 'bg-gradient-to-br from-cyan-400 to-blue-500' },
    ],
  },
  */

  {
    key: 'sub1',
    label: t('menu.management_permissions'),
    icon: 'SoundOutlined',
    gradient: 'bg-gradient-to-br from-slate-600 to-slate-800',
    can: ['system.permissions.view'],
    children: [
      // { key: '/permissions', href: '/permissions', label: t('menu.permissions'), icon: 'LockOutlined', gradient: 'bg-gradient-to-br from-slate-500 to-slate-700', can: ['system.permissions.view'] },
      { key: '/roles', href: '/roles', label: t('menu.roles'), icon: 'UserOutlined', gradient: 'bg-gradient-to-br from-zinc-500 to-zinc-700', can: ['system.roles.view'] },
      { key: '/users', href: '/users', label: t('menu.users'), icon: 'TeamOutlined', gradient: 'bg-gradient-to-br from-neutral-500 to-neutral-700', can: ['system.users.view'] },
      //    { key: '/telegram-chats', href: '/telegram-chats', label: 'Telegram Chats', icon: 'MessageOutlined', gradient: 'bg-gradient-to-br from-sky-400 to-blue-600', roles: ['Admin', 'Super-Admin'] },
      // { key: '/my-sessionspage', href: '/my-sessionspage', label: t('menu.my_sessionspage'), icon: 'user-clock', gradient: 'bg-gradient-to-br from-slate-400 to-slate-600' },
      { key: '/system/control', href: '/system/control', label: t('menu.system'), icon: 'SettingOutlined', gradient: 'bg-gradient-to-br from-gray-500 to-gray-700' },
    ],
  },

];
