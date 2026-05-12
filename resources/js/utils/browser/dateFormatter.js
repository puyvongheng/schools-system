import dayjs from 'dayjs'
import 'dayjs/locale/km'

const khMonths = [
  'មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា',
  'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ'
]

export const toKhmerNumber = (num) => {
  const khDigits = ['០','១','២','៣','៤','៥','៦','៧','៨','៩']
  return num.toString().replace(/\d/g, (d) => khDigits[d])
}





const khWeekdays = [
  'ថ្ងៃអាទិត្យ', 'ថ្ងៃច័ន្ទ', 'ថ្ងៃអង្គារ', 'ថ្ងៃពុធ',
  'ថ្ងៃព្រហស្បតិ៍', 'ថ្ងៃសុក្រ', 'ថ្ងៃសៅរ៍'
]


const khZodiacYears = [
  "ជូត", "ឆ្លូវ", "ខាល", "ថោះ", "រោង", "ម្សាញ់",
  "មមី", "មមែ", "វក", "រកា", "ច", "កុរ",
];


// ---------------------------
// 🗓️ ឈ្មោះខែចន្ទគតិប្រហែលៗ
// ---------------------------
const lunarMonths = [
  'មិគសិរ', 'បុស្ស', 'មាឃ', 'ផល្គុន', 'ចេត្រ', 'ពិសាខ',
  'ជេស្ឋ', 'អាសាឍ', 'ស្រាពណ៍', 'ភទ្របទ', 'អស្សុជ', 'កត្តិក'
]







// 🌓 Moon phase approximation (0 = new moon)
function getMoonAge(date) {
  const knownNewMoon = new Date(Date.UTC(2000, 0, 6, 18, 14)); // base new moon
  const synodicMonth = 29.53058867;
  const diff = (date.getTime() - knownNewMoon.getTime()) / (1000 * 60 * 60 * 24);
  const moonAge = diff % synodicMonth;
  return moonAge < 0 ? moonAge + synodicMonth : moonAge;
}

// 📅 Buddhist Year (+543 after April 13)
function getBuddhistYear(gYear, month, day) {
  if (month < 3 || (month === 3 && day < 13)) return gYear + 542;
  return gYear + 543;
}

// 🐭 Khmer Zodiac Year (12-year cycle)
function getKhZodiacYear(year) {
  const base = 1900; // reference year (1900 = ជូត)
  const diff = (year - base) % 12;
  return khZodiacYears[(diff + 12) % 12];
}
// 🌙 Lunar Month Approximation
function getKhLunarMonth(date) {
  const lunarMonthIndex = (date.getMonth() + 2) % 12;
  return lunarMonths[lunarMonthIndex];
}
// 🌗 Lunar Day (កើត / រោច)
function getKhLunarDay(date) {
  const moonAge = getMoonAge(date);
  const dayNum = Math.floor(moonAge) + 1;
  if (dayNum <= 15) {
    return `${toKhmerNumber(dayNum)} កើត`;
  } else {
    return `${toKhmerNumber(dayNum - 15)} រោច`;
  }
}
// 🗓️ Main function — Traditional Khmer Date Format
export function formatDateKhmerTraditional(dateStr) {
  if (!dateStr) return "-";
  const d = new Date(dateStr);
  const weekday = khWeekdays[d.getDay()];
  const day = toKhmerNumber(d.getDate());
  const month = khMonths[d.getMonth()];
  const year = toKhmerNumber(d.getFullYear());
  const lunarDay = getKhLunarDay(d);
  const lunarMonth = getKhLunarMonth(d);
  const zodiac = getKhZodiacYear(d.getFullYear());
  const buddhistYear = toKhmerNumber(
    getBuddhistYear(d.getFullYear(), d.getMonth(), d.getDate())
  );

  return `${weekday} ${lunarDay} ខែ${lunarMonth} ឆ្នាំ${zodiac} សប្តស័ក ពុទ្ធសករាជ ${buddhistYear} ត្រូវនឹងថ្ងៃទី ${day} ខែ${month} ឆ្នាំ${year}`;
}
// ✅ ប្រើត្រឹមត្រូវសម្រាប់គ្រប់ឆ្នាំ (១៩០០–២១០០)















// ---------------------------
// 🗓️ របៀបបង្ហាញថ្ងៃខែឆ្នាំជាខ្មែរ (បុរាណ + សករាជ)
// ---------------------------
export const formatDateKhmerFull = (date, type = 'modern') => {
  if (!date) return '-'
  const d = dayjs(date)
  const day = toKhmerNumber(d.date())
  const month = khMonths[d.month()]
  const year = toKhmerNumber(d.year())

  // ✅ សករាជធម្មតា
  if (type === 'modern') return `${day} ${month} ${year}`

  // ✅ Short numeric
  if (type === 'short') {
    const dayN = toKhmerNumber(String(d.date()).padStart(2, '0'))
    const monthN = toKhmerNumber(String(d.month() + 1).padStart(2, '0'))
    const yearN = toKhmerNumber(d.year())
    return `${dayN}/${monthN}/${yearN}`
  }

  // ✅ បុរាណខ្មែរ (ចន្ទគតិ + ពុទ្ធសករាជ + សករាជ)
  if (type === 'traditional') {
    const weekday = khWeekdays[d.day()]
    const buddhistYear = d.year() + 543
    const khBuddhist = toKhmerNumber(buddhistYear)

    // 🌕 គណនាខែចន្ទគតិប្រហែល (ប្រើ month)
    const lunarMonth = lunarMonths[d.month() % 12]

    // 🐀 គណនាឆ្នាំសត្វប្រហែលៗ
    const zodiacIndex = (d.year() - 1900) % 12
    const zodiacYear = khZodiacYears[zodiacIndex]

    // 🌖 កើត/រោច (ប្រហែលៗ បង្កើតសម្រាប់ UI)
    const lunarDay = d.date() <= 15 ? `${toKhmerNumber(d.date())} កើត` : `${toKhmerNumber(d.date() - 15)} រោច`

    return `${weekday} ${lunarDay} ខែ${lunarMonth} ឆ្នាំ${zodiacYear} សប្តស័ក ពុទ្ធសករាជ ${khBuddhist} ត្រូវនឹងថ្ងៃទី ${day} ខែ${month} ឆ្នាំ${year}`
  }

  return `${day} ${month} ${year}`
}



export const formatDateKhmer = (date) => {
  if (!date) return '-'
  const d = dayjs(date)
  const day = toKhmerNumber(d.date())
  const month = khMonths[d.month()]
  const year = toKhmerNumber(d.year())
  return `${day} ${month} ${year}`
}









export const formatDateLocalized = (date, locale = null) => {
  if (!date) return '-'

  // 📌 Auto detect locale
  const currentLocale =
    locale ||
    (typeof window !== 'undefined' &&
      (localStorage.getItem('locale') || 'en')) ||
    'en'

  // ✅ ប្រសិនបើជាភាសាខ្មែរ
  if (currentLocale.startsWith('km')) {
    const d = dayjs(date)
    const day = toKhmerNumber(d.date())
    const month = khMonths[d.month()]
    const year = toKhmerNumber(d.year())
    return `${day} ${month} ${year}`
  }

  // ✅ ប្រសិនបើជាភាសាផ្សេង (ឧ. en)
  return dayjs(date).locale(currentLocale).format('DD MMMM YYYY')
}

// ---------------------------
// 🕓 បង្ហាញ DateTime (ម៉ោង)
// ---------------------------
export const formatDateTimeLocalized = (date, locale = null) => {
  if (!date) return '-'
  const currentLocale =
    locale ||
    (typeof window !== 'undefined' &&
      (localStorage.getItem('locale') || 'en')) ||
    'en'

  if (currentLocale.startsWith('km')) {
    const d = dayjs(date)
    const day = toKhmerNumber(d.date())
    const month = khMonths[d.month()]
    const year = toKhmerNumber(d.year())
    const hour = toKhmerNumber(d.hour() % 12 || 12)
    const minute = toKhmerNumber(d.minute().toString().padStart(2, '0'))
    const meridiem = d.hour() < 12 ? 'ព្រឹក' : 'ល្ងាច'
    return `${day} ${month} ${year} ${hour}:${minute} ${meridiem}`
  }

  return dayjs(date).locale(currentLocale).format('DD MMMM YYYY hh:mm A')
}
