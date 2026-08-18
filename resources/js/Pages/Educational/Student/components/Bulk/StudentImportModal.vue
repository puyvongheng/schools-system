<script setup>
import { ref, watch, computed } from 'vue'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { useI18n } from 'vue-i18n'
import { InboxOutlined, DeleteOutlined, CloudUploadOutlined, TableOutlined, CheckCircleOutlined, DownloadOutlined } from '@ant-design/icons-vue'

const props = defineProps({
    open: Boolean,
    dropdowns: {
        type: Object,
        default: () => ({})
    },
    activeFilters: {
        type: Object,
        default: () => ({})
    }
})

const emit = defineEmits(['update:open', 'success'])
const { t } = useI18n()

const loading = ref(false)
const finalLoading = ref(false)
const checking = ref(false)
const fileList = ref([])
const previewData = ref([])
const showPreview = ref(false)
const hasImported = ref(false)
const autoCreateClasses = ref(false)

const selectedRowKeys = ref([])
const rowSelection = computed(() => ({
    selectedRowKeys: selectedRowKeys.value,
    onChange: (keys) => {
        selectedRowKeys.value = keys
    }
}))

const cleanString = (str) => {
    if (str === null || str === undefined) return ''
    return String(str).replace(/[\s\u200B\u200C\u200D\uFEFF]+/g, '').toLowerCase()
}

const bulkFields = ref({
    academic_year_id: null,
    class_academic_year_id: null,
    semester_id: null,
    shift_id: null,
    degree_level_id: null,
    major_id: null,
    year_level: null,
})

watch(() => props.open, (val) => {
    if (!val) {
        fileList.value = []
        previewData.value = []
        showPreview.value = false
        hasImported.value = false
        selectedRowKeys.value = []
        bulkFields.value = {
            academic_year_id: null,
            class_academic_year_id: null,
            semester_id: null,
            shift_id: null,
            degree_level_id: null,
            major_id: null,
            year_level: null,
        }
        autoCreateClasses.value = false
    }
})

const modalWidth = computed(() => (showPreview.value && previewData.value.length > 0) ? '95%' : '600px')

const handleCancel = () => {
    emit('update:open', false)
}

const beforeUpload = (file) => {
    const isExcel = file.type === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' || file.type === 'application/vnd.ms-excel'
    if (!isExcel) {
        message.error('You can only upload Excel files!')
    }
    const isLt10M = file.size / 1024 / 1024 < 10
    if (!isLt10M) {
        message.error('File must be smaller than 10MB!')
    }
    return false // Prevent automatic upload
}

const handleChange = (info) => {
    let resFileList = [...info.fileList]
    resFileList = resFileList.slice(-1) // Keep only the last uploaded file
    fileList.value = resFileList
    if (resFileList.length > 0) {
        handlePreview()
    }
}

const handleRemove = () => {
    fileList.value = []
}

// 1. Get Preview data from Excel
const handlePreview = async () => {
    if (fileList.value.length === 0) {
        message.warning('Please select a file first.')
        return
    }

    const formData = new FormData()
    formData.append('file', fileList.value[0].originFileObj)

    loading.value = true
    try {
        const res = await axios.post('/students/import-preview', formData, {
            headers: {
                'Content-Type': 'multipart/form-data'
            }
        })

        if (res.data.success) {
            previewData.value = normalizePreviewData(res.data.data)
            showPreview.value = true
            hasImported.value = false
            message.success(`Parsed ${previewData.value.length} student records for preview! ✅`)
        } else {
            message.error(res.data.message || 'Failed to read Excel file.')
        }
    } catch (error) {
        console.error(error)
        message.error(error.response?.data?.message || 'An error occurred during file preview.')
    } finally {
        loading.value = false
    }
}// Helper to normalize and align excel values with database dropdown options
const normalizePreviewData = (data) => {
    const ays = props.dropdowns?.academic_years || []
    const ayList = Array.isArray(ays) ? ays : Object.values(ays)

    const mdls = props.dropdowns?.major_degree_levels || []
    const mdlList = Array.isArray(mdls) ? mdls : Object.values(mdls)
    const majors = mdlList.map(item => item.major).filter(Boolean)
    const degrees = mdlList.map(item => item.degree_level).filter(Boolean)
    const uniqueDegrees = []
    const degreeMap = new Map()
    for (const d of degrees) {
        if (!degreeMap.has(d.name)) {
            degreeMap.set(d.name, true)
            uniqueDegrees.push(d)
        }
    }

    const sh = props.dropdowns?.shifts || []
    const shiftList = Array.isArray(sh) ? sh : Object.values(sh)

    const sem = props.dropdowns?.semesters || []
    const semesterList = Array.isArray(sem) ? sem : Object.values(sem)

    const gens = props.dropdowns?.generations || []
    const genList = Array.isArray(gens) ? gens : Object.values(gens)

    return data.map((row, index) => {
        // Unique temp_id for row key
        row.temp_id = row.temp_id || `row_${index}_${Math.random().toString(36).substr(2, 9)}`

        // Normalize Academic Year
        if (row.academic_year_id === undefined || row.academic_year_id === null) {
            const matchedAy = ayList.find(ay => cleanString(ay.name) === cleanString(row.academic_year) || cleanString(ay.name) === cleanString(row.academic_year_name))
            row.academic_year_id = matchedAy ? matchedAy.id : null
        }

        // Normalize Study Academic Year
        if (row.class_academic_year_id === undefined || row.class_academic_year_id === null) {
            let matchedClassAy = null
            if (row.study_academic_year || row.study_academic_year_name) {
                matchedClassAy = ayList.find(ay => cleanString(ay.name) === cleanString(row.study_academic_year) || cleanString(ay.name) === cleanString(row.study_academic_year_name))
            }
            if (matchedClassAy) {
                row.class_academic_year_id = matchedClassAy.id
            } else {
                row.class_academic_year_id = getCalculatedAcademicYearId(row)
            }
        }

        // Normalize Major
        if (row.major_id === undefined || row.major_id === null) {
            const matchedMajor = majors.find(m => cleanString(m.name) === cleanString(row.major) || cleanString(m.name) === cleanString(row.major_name))
            row.major_id = matchedMajor ? matchedMajor.id : null
        }

        // Normalize Shift
        if (row.shift_id === undefined || row.shift_id === null) {
            const matchedShift = shiftList.find(s => cleanString(s.name) === cleanString(row.shift))
            row.shift_id = matchedShift ? matchedShift.id : null
        }

        // Normalize Semester
        if (row.semester_id === undefined || row.semester_id === null) {
            const matchedSem = semesterList.find(s => {
                const cleanS = cleanString(s.name)
                const cleanRow = cleanString(row.semester)
                if ((cleanRow.includes('1') || cleanRow.includes('១') || cleanRow.includes('first')) && (cleanS.includes('1') || cleanS.includes('១') || cleanS.includes('first'))) {
                    return true
                }
                if ((cleanRow.includes('2') || cleanRow.includes('២') || cleanRow.includes('second')) && (cleanS.includes('2') || cleanS.includes('២') || cleanS.includes('second'))) {
                    return true
                }
                return cleanS === cleanRow
            })
            row.semester_id = matchedSem ? matchedSem.id : null
        }

        // Normalize Degree Level
        if (row.degree_level_id === undefined || row.degree_level_id === null) {
            const matchedDl = uniqueDegrees.find(d => {
                const cleanD = cleanString(d.name)
                const cleanRow = cleanString(row.degree_level)
                if (cleanD === cleanRow) return true
                if (cleanD.includes('bachelor') && cleanRow.includes('bachelor')) return true
                if (cleanD.includes('associate') && cleanRow.includes('associate')) return true
                if (cleanD.includes('master') && cleanRow.includes('master')) return true
                if (cleanD.includes('phd') && cleanRow.includes('phd')) return true
                return false
            })
            row.degree_level_id = matchedDl ? matchedDl.id : null
        }

        // Normalize Generation
        if (row.generation_id === undefined || row.generation_id === null) {
            const matchedGen = genList.find(g => cleanString(g.generations) === cleanString(row.generation))
            row.generation_id = matchedGen ? matchedGen.id : null
        }

        return row
    })
}

// 2. Perform DB validation check on edited values
const handleCheckData = async () => {
    if (previewData.value.length === 0) return
    
    checking.value = true
    try {
        const res = await axios.post('/students/import-check', {
            students: previewData.value
        })
        if (res.data.success) {
            previewData.value = normalizePreviewData(res.data.data)
            message.success('បានផ្ទៀងផ្ទាត់ និងធ្វើបច្ចុប្បន្នភាពស្ថានភាពទិន្នន័យរួចរាល់! 🔄')
        }
    } catch (error) {
        console.error(error)
        message.error('មានបញ្ហាក្នុងការផ្ទៀងផ្ទាត់ទិន្នន័យ។')
    } finally {
        checking.value = false
    }
}

// 3. Final Submit edited rows to DB
const handleFinalImport = async () => {
    if (previewData.value.length === 0) {
        message.warning('No student records to import.')
        return
    }

    finalLoading.value = true
    try {
        const res = await axios.post('/students/import-final', {
            students: previewData.value,
            auto_create_classes: autoCreateClasses.value
        })

        if (res.data.success) {
            previewData.value = res.data.results
            hasImported.value = true
            
            const successCount = res.data.imported_count || 0
            const failedCount = res.data.failed_count || 0
            
            message.success(`នាំចូលទិន្នន័យរួចរាល់! ជោគជ័យ៖ ${successCount} នាក់, បរាជ័យ៖ ${failedCount} នាក់ 🎉`)
            emit('success')
            
            if (failedCount === 0) {
                emit('update:open', false)
            }
        } else {
            message.error(res.data.message || 'Failed to save students.')
        }
    } catch (error) {
        console.error(error)
        message.error(error.response?.data?.message || 'An error occurred during import.')
    } finally {
        finalLoading.value = false
    }
}

const removeRow = (index) => {
    previewData.value.splice(index, 1)
}

// client-side CSV downloader for failed rows
const downloadCSV = (data, filename = 'failed_students.csv') => {
    if (!data || data.length === 0) return

    const headers = [
        'Code',
        'First Name Khmer',
        'Last Name Khmer',
        'First Name Latin',
        'Last Name Latin',
        'Gender',
        'DOB',
        'Phone',
        'Email',
        'Major',
        'Degree Level',
        'Academic Year',
        'Semester',
        'Shift',
        'Year Level',
        'Database Check Status',
        'Import Error Reason'
    ]

    const csvRows = []
    csvRows.push('\uFEFF' + headers.map(h => `"${h.replace(/"/g, '""')}"`).join(','))

    for (const row of data) {
        const values = [
            row.code || '',
            row.first_name_khmer || '',
            row.last_name_khmer || '',
            row.first_name_latin || '',
            row.last_name_latin || '',
            row.gender || '',
            row.dob || '',
            row.phone || '',
            row.email || '',
            row.major || '',
            row.degree_level || '',
            row.academic_year || '',
            row.semester || '',
            row.shift || '',
            row.year_level || '',
            row.status || '',
            row.import_status || ''
        ]
        csvRows.push(values.map(v => `"${String(v).replace(/"/g, '""')}"`).join(','))
    }

    const csvString = csvRows.join('\n')
    const blob = new Blob([csvString], { type: 'text/csv;charset=utf-8;' })
    const link = document.createElement('a')
    link.href = URL.createObjectURL(blob)
    link.setAttribute('download', filename)
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
}

const downloadFailedRows = () => {
    const failedRows = previewData.value.filter(r => r.import_status_code === 'failed')
    if (failedRows.length === 0) {
        message.info('គ្មានទិន្នន័យដែលបាននាំចូលបរាជ័យនោះទេ។')
        return
    }
    downloadCSV(failedRows, 'import_failed_students.csv')
}

// Compute available options from dropdowns prop
const academicYearOptions = computed(() => {
    const ay = props.dropdowns?.academic_years || []
    return Array.isArray(ay) ? ay : Object.values(ay)
})

const getSemestersForRecord = (record) => {
    const ays = props.dropdowns?.academic_years || []
    const ayList = Array.isArray(ays) ? ays : Object.values(ays)
    
    const targetAyId = record.class_academic_year_id || record.academic_year_id
    if (targetAyId) {
        const sem = props.dropdowns?.semesters || []
        const semList = Array.isArray(sem) ? sem : Object.values(sem)
        return semList.filter(s => s.academic_year_id === targetAyId)
    }
    
    const selectedAy = ayList.find(ay => ay.name === record.academic_year)
    if (selectedAy) {
        const sem = props.dropdowns?.semesters || []
        const semList = Array.isArray(sem) ? sem : Object.values(sem)
        return semList.filter(s => s.academic_year_id === selectedAy.id)
    }
    
    const sem = props.dropdowns?.semesters || []
    return Array.isArray(sem) ? sem : Object.values(sem)
}

const majorOptions = computed(() => {
    const mdls = props.dropdowns?.major_degree_levels || []
    const list = Array.isArray(mdls) ? mdls : Object.values(mdls)
    const majors = list.map(item => item.major).filter(Boolean)
    // Take unique majors by name
    const unique = []
    const map = new Map()
    for (const m of majors) {
        if (!map.has(m.name)) {
            map.set(m.name, true)
            unique.push(m)
        }
    }
    return unique
})

const shiftOptions = computed(() => {
    const sh = props.dropdowns?.shifts || []
    return Array.isArray(sh) ? sh : Object.values(sh)
})

const degreeLevelOptions = computed(() => {
    const mdls = props.dropdowns?.major_degree_levels || []
    const list = Array.isArray(mdls) ? mdls : Object.values(mdls)
    const degrees = list.map(item => item.degree_level).filter(Boolean)
    const unique = []
    const map = new Map()
    for (const d of degrees) {
        if (!map.has(d.name)) {
            map.set(d.name, true)
            unique.push(d)
        }
    }
    return unique
})

const generationOptions = computed(() => {
    const gens = props.dropdowns?.generations || []
    return Array.isArray(gens) ? gens : Object.values(gens)
})

const bulkSemesterOptions = computed(() => {
    const sem = props.dropdowns?.semesters || []
    const semList = Array.isArray(sem) ? sem : Object.values(sem)
    if (!bulkFields.value.academic_year_id) {
        return semList
    }
    return semList.filter(s => s.academic_year_id === bulkFields.value.academic_year_id)
})

const handleAcademicYearJoinChange = (record, val) => {
    record.academic_year_id = val
    const selectedAy = academicYearOptions.value.find(ay => ay.id === val)
    if (selectedAy) {
        if (selectedAy.generations !== null && selectedAy.generations !== undefined) {
            record.generation_id = selectedAy.id
            record.generation = String(selectedAy.generations)
        } else {
            record.generation_id = null
            record.generation = ''
        }
    }
    record.class_academic_year_id = getCalculatedAcademicYearId(record)
    validateSemester(record)
}

const handleYearLevelChange = (record, val) => {
    record.year_level = val
    record.class_academic_year_id = getCalculatedAcademicYearId(record)
    validateSemester(record)
}

const handleClassAcademicYearChange = (record, val) => {
    record.class_academic_year_id = val
    validateSemester(record)
}

const validateSemester = (record) => {
    if (record.semester_id) {
        const semesters = getSemestersForRecord(record)
        const matched = semesters.find(s => s.id === record.semester_id)
        if (!matched) {
            record.semester_id = null
        }
    }
}

const getCalculatedAcademicYearId = (record) => {
    if (!record.academic_year_id) return null
    const ay = academicYearOptions.value.find(a => a.id === record.academic_year_id)
    if (!ay) return null
    
    const yearLevel = parseInt(record.year_level) || 1
    if (yearLevel <= 1) {
        return ay.id
    }
    
    const match = ay.name.match(/^(\d{4})/)
    if (match) {
        const startYear = parseInt(match[1])
        const studyStartYear = startYear + (yearLevel - 1)
        const studyEndYear = studyStartYear + 1
        const calculatedName = `${studyStartYear}-${studyEndYear}`
        const matchedAy = academicYearOptions.value.find(a => cleanString(a.name) === cleanString(calculatedName))
        if (matchedAy) {
            return matchedAy.id
        }
    }
    
    return ay.id
}

const addNewRow = () => {
    const defaultAyId = props.activeFilters?.academic_year_id ? Number(props.activeFilters.academic_year_id) : null
    const defaultSemId = props.activeFilters?.semesters_id ? Number(props.activeFilters.semesters_id) : null
    const defaultShiftId = props.activeFilters?.shifts_id ? Number(props.activeFilters.shifts_id) : null
    const defaultYearLevel = props.activeFilters?.year_level ? String(props.activeFilters.year_level) : '1'
    const defaultGenId = props.activeFilters?.generation_id ? Number(props.activeFilters.generation_id) : null

    let resolvedMajorId = null
    let resolvedDegreeLevelId = null
    if (props.activeFilters?.major_degree_level_id) {
        const mdls = props.dropdowns?.major_degree_levels || []
        const mdlList = Array.isArray(mdls) ? mdls : Object.values(mdls)
        const matchedMdl = mdlList.find(item => item.id === Number(props.activeFilters.major_degree_level_id))
        if (matchedMdl) {
            resolvedMajorId = matchedMdl.major?.id || null
            resolvedDegreeLevelId = matchedMdl.degree_level?.id || null
        }
    }

    let defaultGen = ''
    if (defaultGenId) {
        const matchedGen = generationOptions.value.find(g => g.id === defaultGenId)
        if (matchedGen) {
            defaultGen = String(matchedGen.generations)
        }
    } else if (defaultAyId) {
        const matchedAy = academicYearOptions.value.find(ay => ay.id === defaultAyId)
        if (matchedAy && matchedAy.generations) {
            defaultGen = String(matchedAy.generations)
        }
    }

    const newRow = {
        temp_id: `row_new_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`,
        code: '',
        email: '',
        first_name_khmer: '',
        last_name_khmer: '',
        first_name_latin: '',
        last_name_latin: '',
        gender: 'male',
        dob: '',
        phone: '',
        academic_year_id: defaultAyId,
        class_academic_year_id: null,
        semester_id: defaultSemId,
        shift_id: defaultShiftId,
        degree_level_id: resolvedDegreeLevelId,
        major_id: resolvedMajorId,
        year_level: defaultYearLevel,
        generation_id: defaultGenId || defaultAyId,
        generation: defaultGen,
        status: 'និស្សិតថ្មី (បន្ថែមដោយដៃ)',
        status_color: 'success',
        status_code: 'new'
    }

    newRow.class_academic_year_id = getCalculatedAcademicYearId(newRow)

    previewData.value.unshift(newRow)
    message.success('បានបន្ថែមជួរដេកថ្មី! 📝')
}

const applyBulkEdit = () => {
    if (selectedRowKeys.value.length === 0) {
        message.warning('សូមជ្រើសរើសសិស្សជាមុនសិន (Please select students first).')
        return
    }

    const targets = previewData.value.filter(row => selectedRowKeys.value.includes(row.temp_id))
    
    // Check if at least one field is selected
    const hasValues = Object.values(bulkFields.value).some(val => val !== null && val !== '')
    if (!hasValues) {
        message.warning('សូមជ្រើសរើសវាលណាមួយដើម្បីកែសម្រួល (Please select at least one field to change).')
        return
    }

    targets.forEach(row => {
        if (bulkFields.value.academic_year_id) {
            row.academic_year_id = bulkFields.value.academic_year_id
            const selectedAy = academicYearOptions.value.find(ay => ay.id === bulkFields.value.academic_year_id)
            if (selectedAy) {
                if (selectedAy.generations !== null && selectedAy.generations !== undefined) {
                    row.generation_id = selectedAy.id
                    row.generation = String(selectedAy.generations)
                } else {
                    row.generation_id = null
                    row.generation = ''
                }
            }
            if (!bulkFields.value.class_academic_year_id) {
                row.class_academic_year_id = getCalculatedAcademicYearId(row)
            }
        }
        if (bulkFields.value.class_academic_year_id) {
            row.class_academic_year_id = bulkFields.value.class_academic_year_id
        }
        if (bulkFields.value.semester_id) {
            row.semester_id = bulkFields.value.semester_id
        }
        if (bulkFields.value.shift_id) {
            row.shift_id = bulkFields.value.shift_id
        }
        if (bulkFields.value.degree_level_id) {
            row.degree_level_id = bulkFields.value.degree_level_id
        }
        if (bulkFields.value.major_id) {
            row.major_id = bulkFields.value.major_id
        }
        if (bulkFields.value.year_level) {
            row.year_level = bulkFields.value.year_level
            if (!bulkFields.value.class_academic_year_id) {
                row.class_academic_year_id = getCalculatedAcademicYearId(row)
            }
        }
    })

    // Reset bulk fields
    bulkFields.value = {
        academic_year_id: null,
        class_academic_year_id: null,
        semester_id: null,
        shift_id: null,
        degree_level_id: null,
        major_id: null,
        year_level: null,
    }

    // Clear selection
    selectedRowKeys.value = []

    message.success(`បានធ្វើបច្ចុប្បន្នភាពទិន្នន័យសិស្សចំនួន ${targets.length} នាក់ ដោយជោគជ័យ! ✨`)
}

const autoFillFromFilters = () => {
    if (!props.activeFilters || Object.keys(props.activeFilters).length === 0) {
        message.warning('គ្មានតម្រងសកម្មត្រូវបានកំណត់ទេ (No active filters found).')
        return
    }

    const { academic_year_id, semesters_id, shifts_id, year_level, generation_id, major_degree_level_id } = props.activeFilters

    // Resolve major_id and degree_level_id from major_degree_level_id
    let resolvedMajorId = null
    let resolvedDegreeLevelId = null
    if (major_degree_level_id) {
        const mdls = props.dropdowns?.major_degree_levels || []
        const mdlList = Array.isArray(mdls) ? mdls : Object.values(mdls)
        const matchedMdl = mdlList.find(item => item.id === Number(major_degree_level_id))
        if (matchedMdl) {
            resolvedMajorId = matchedMdl.major?.id || null
            resolvedDegreeLevelId = matchedMdl.degree_level?.id || null
        }
    }

    // Update only selected rows if any are checked, otherwise update ALL rows
    const targetRows = selectedRowKeys.value.length > 0 
        ? previewData.value.filter(row => selectedRowKeys.value.includes(row.temp_id))
        : previewData.value

    if (targetRows.length === 0) {
        message.warning('គ្មានទិន្នន័យសម្រាប់បំពេញទេ (No data rows found).')
        return
    }

    let updatedCount = 0
    targetRows.forEach(row => {
        if (academic_year_id) {
            row.academic_year_id = Number(academic_year_id)
            const selectedAy = academicYearOptions.value.find(ay => ay.id === Number(academic_year_id))
            if (selectedAy) {
                if (selectedAy.generations !== null && selectedAy.generations !== undefined) {
                    row.generation_id = selectedAy.id
                    row.generation = String(selectedAy.generations)
                } else {
                    row.generation_id = null
                    row.generation = ''
                }
            }
            row.class_academic_year_id = getCalculatedAcademicYearId(row)
        }
        if (semesters_id) {
            row.semester_id = Number(semesters_id)
        }
        if (shifts_id) {
            row.shift_id = Number(shifts_id)
        }
        if (year_level) {
            row.year_level = String(year_level)
            row.class_academic_year_id = getCalculatedAcademicYearId(row)
        }
        if (generation_id) {
            row.generation_id = Number(generation_id)
            const selectedGen = generationOptions.value.find(g => g.id === Number(generation_id))
            if (selectedGen) {
                row.generation = String(selectedGen.generations)
            }
        }
        if (resolvedMajorId) {
            row.major_id = resolvedMajorId
        }
        if (resolvedDegreeLevelId) {
            row.degree_level_id = resolvedDegreeLevelId
        }
        updatedCount++
    })

    // Reset selection after fill
    selectedRowKeys.value = []

    message.success(`បានបំពេញស្វ័យប្រវត្តិចំនួន ${updatedCount} នាក់ ផ្អែកលើតម្រងសកម្ម! 🎯`)
}

// Columns configuration
const columns = computed(() => {
    const list = [
        { title: 'កូដសិស្ស', key: 'code', width: 120 },
        { title: 'គោត្តនាម-នាមខ្មែរ', key: 'name_kh', width: 220 },
        { title: 'គោត្តនាម-នាមឡាតាំង', key: 'name_en', width: 220 },
        { title: 'អ៊ីម៉ែល', key: 'email', width: 180 },
        { title: 'ភេទ', key: 'gender', width: 100, align: 'center' },
        { title: 'ថ្ងៃកំណើត', key: 'dob', width: 130 },
        { title: 'ទូរស័ព្ទ', key: 'phone', width: 130 },
        { title: 'ឆ្នាំចូលរៀន(gen)', key: 'academic_year_join', width: 160 },
         { title: 'ឆ្នាំសិក្សារ', key: 'academic_year', width: 160 },
        { title: 'ឆមាស ', key: 'semester', width: 120 },
        { title: 'វេនសិក្សា ', key: 'shift', width: 120 },
        { title: 'កម្រិតសញ្ញាបត្រ', key: 'degree_level', width: 140 },
        { title: 'ជំនាញ', key: 'major', width: 180 },
        { title: 'ឆ្នាំទី', key: 'year_level', width: 110, align: 'center' },
        { title: 'ស្ថានភាព', key: 'status', width: 240 }
    ]
    
    if (hasImported.value) {
        list.push({ title: 'លទ្ធផលនាំចូល', key: 'import_status', width: 240 })
    }
    list.push({ title: 'សកម្មភាព', key: 'action', width: 70, align: 'center' })
    return list
})
</script>

<template>
    <a-modal
        :open="open"
        :title="$t('import_excel') || 'Import Students via Excel'"
        @cancel="handleCancel"
        :width="modalWidth"
        :footer="null"
        centered
    >

        <div class="mb-4 text-center">
            <p class="text-slate-500 text-sm">សូមទាញយកទម្រង់គំរូ Excel ហើយបំពេញព័ត៌មានឱ្យត្រឹមត្រូវមុនពេលនាំចូល។</p>
            <a-button type="link" href="/students/export-template" target="_blank" class="font-bold">
                 ទាញយកទម្រង់គំរូ
            </a-button>
        </div>

        <!-- Drag & Drop Uploader -->
        <div v-show="!showPreview" class="transition-all duration-300">
            <a-upload-dragger
                v-model:fileList="fileList"
                name="file"
                :multiple="false"
                :before-upload="beforeUpload"
                @change="handleChange"
                @remove="handleRemove"
                accept=".xlsx,.xls"
            >
             
                <p class="ant-upload-text font-black text-gray-700">ចុច ឬ អូសឯកសារ Excel ចូលទីនេះដើម្បីបញ្ចូល</p>
                <p class="ant-upload-hint text-xs text-gray-400">គាំទ្រតែប្រភេទឯកសារ .xlsx និង .xls ទំហំតូចជាង 10MB ប៉ុណ្ណោះ។</p>
            </a-upload-dragger>
        </div>

        <!-- Preview Toggle -->
        <div v-if="previewData.length > 0" class="flex justify-between items-center my-4 p-3 rounded-xl ">
            <div class="flex items-center gap-2">
              បង្ហាញការពិនិត្យមើលទិន្នន័យ 
            </div>
            <a-switch v-model:checked="showPreview" checked-children="បើក" un-checked-children="បិទ" />
        </div>

        <!-- Preview Table View -->
        <div v-if="showPreview && previewData.length > 0" class="mt-4 border border-slate-100 rounded-xl overflow-hidden shadow-sm transition-all duration-300">
            <div class="px-4 py-2 border-b border-slate-100 flex justify-between items-center">
             
             <div class="flex items-center gap-2">
              តារាងពិនិត្យ និងកែសម្រួលទិន្នន័យសិស្ស
             <a-tag color="processing" >សរុប៖ {{ previewData.length }} នាក់</a-tag>
             </div>
                <div class="flex gap-2">
                    <a-button 
                        type="primary" 
                        size="small" 
                        @click="addNewRow" 
                        class="rounded font-bold bg-emerald-600 border-none hover:bg-emerald-500 text-white"
                    >
                         បន្ថែមសិស្ស 
                    </a-button>
                    <a-button 
                        v-if="activeFilters && Object.keys(activeFilters).length > 0"
                        type="primary"
                        ghost
                        size="small"
                        @click="autoFillFromFilters"
                        class="rounded font-bold bg-indigo-50 border-indigo-200 text-indigo-700 hover:bg-indigo-100 hover:text-indigo-800"
                    >
                         បំពេញតាមតម្រង (Auto-fill Filters)
                    </a-button>
                    <a-button 
                        type="dashed" 
                        size="small" 
                        :loading="checking" 
                        @click="handleCheckData" 
                        class="rounded font-bold"
                    >
                         ផ្ទៀងផ្ទាត់ទិន្នន័យឡើងវិញ 
                    </a-button>
                    <a-button 
                        v-if="hasImported" 
                        type="primary" 
                        danger 
                        size="small" 
                        @click="downloadFailedRows" 
                        class="rounded font-bold"
                    >
                        <DownloadOutlined /> ទាញយកទិន្នន័យដែលបរាជ័យ
                    </a-button>
                </div>
            </div>

            <!-- Bulk Edit Panel -->
            <div v-if="selectedRowKeys.length > 0" class="bg-indigo-50 border-b border-indigo-100 p-3 flex flex-wrap gap-2 items-center justify-between transition-all duration-300">
                <div class="flex items-center gap-2">
                    <span class="text-indigo-800 font-extrabold text-xs">
                        បានជ្រើសរើស៖ {{ selectedRowKeys.length }} នាក់
                    </span>
                </div>
                
                <div class="flex flex-wrap items-center gap-2">
                    <!-- Entry Year -->
                    <a-select 
                        v-model:value="bulkFields.academic_year_id" 
                        size="small" 
                        style="width: 140px" 
                        placeholder="ប្តូរឆ្នាំចូលរៀន"
                        allow-clear
                        show-search
                        option-filter-prop="label"
                        class="rounded"
                    >
                        <a-select-option v-for="ay in academicYearOptions" :key="ay.id" :value="ay.id" :label="ay.name">
                            {{ ay.name }}
                        </a-select-option>
                    </a-select>

                    <!-- Study Year -->
                    <a-select 
                        v-model:value="bulkFields.class_academic_year_id" 
                        size="small" 
                        style="width: 140px" 
                        placeholder="ប្តូរឆ្នាំសិក្សា"
                        allow-clear
                        show-search
                        option-filter-prop="label"
                        class="rounded"
                    >
                        <a-select-option v-for="ay in academicYearOptions" :key="ay.id" :value="ay.id" :label="ay.name">
                            {{ ay.name }}
                        </a-select-option>
                    </a-select>

                    <!-- Semester -->
                    <a-select 
                        v-model:value="bulkFields.semester_id" 
                        size="small" 
                        style="width: 100px" 
                        placeholder="ប្តូរឆមាស"
                        allow-clear
                        class="rounded"
                    >
                        <a-select-option v-for="sem in bulkSemesterOptions" :key="sem.id" :value="sem.id">
                            ឆមាសទី {{ sem.name }}
                        </a-select-option>
                    </a-select>

                    <!-- Shift -->
                    <a-select 
                        v-model:value="bulkFields.shift_id" 
                        size="small" 
                        style="width: 100px" 
                        placeholder="ប្តូរវេន"
                        allow-clear
                        class="rounded"
                    >
                        <a-select-option v-for="sh in shiftOptions" :key="sh.id" :value="sh.id">
                            {{ sh.name }}
                        </a-select-option>
                    </a-select>

                    <!-- Degree Level -->
                    <a-select 
                        v-model:value="bulkFields.degree_level_id" 
                        size="small" 
                        style="width: 120px" 
                        placeholder="ប្តូរសញ្ញាបត្រ"
                        allow-clear
                        class="rounded"
                    >
                        <a-select-option v-for="d in degreeLevelOptions" :key="d.id" :value="d.id">
                            {{ d.name }}
                        </a-select-option>
                    </a-select>

                    <!-- Major -->
                    <a-select 
                        v-model:value="bulkFields.major_id" 
                        size="small" 
                        style="width: 155px" 
                        placeholder="ប្តូរជំនាញ"
                        allow-clear
                        show-search
                        option-filter-prop="label"
                        class="rounded"
                    >
                        <a-select-option v-for="m in majorOptions" :key="m.id" :value="m.id" :label="m.name">
                            {{ m.name }}
                        </a-select-option>
                    </a-select>

                    <!-- Year Level -->
                    <a-select 
                        v-model:value="bulkFields.year_level" 
                        size="small" 
                        style="width: 90px" 
                        placeholder="ប្តូរឆ្នាំទី"
                        allow-clear
                        class="rounded"
                    >
                        <a-select-option v-for="yl in [1, 2, 3, 4, 5]" :key="yl" :value="String(yl)">
                            ឆ្នាំទី {{ yl }}
                        </a-select-option>
                    </a-select>

                    <!-- Apply Button -->
                    <a-button type="primary" size="small" @click="applyBulkEdit" class="bg-indigo-600 border-none font-bold rounded">
                        កែសម្រួលទាំងអស់
                    </a-button>
                </div>
            </div>
            
            <a-table 
                :data-source="previewData" 
                :columns="columns" 
                :row-selection="rowSelection"
                row-key="temp_id" 
                :pagination="{ pageSize: 10, size: 'small' }"
                :scroll="{ x: 2200 }"
                size="small"
                bordered
            >
                <template #bodyCell="{ column, record, index }">
                    <template v-if="column.key === 'code'">
                        <a-input v-model:value="record.code" size="small" class="rounded font-mono" />
                    </template>
                    <template v-if="column.key === 'name_kh'">
                        <div class="flex gap-1">
                            <a-input v-model:value="record.first_name_khmer" size="small" placeholder="ឈ្មោះ" class="rounded font-bold" />
                            <a-input v-model:value="record.last_name_khmer" size="small" placeholder="ត្រកូល" class="rounded" />
                        </div>
                    </template>
                    <template v-if="column.key === 'name_en'">
                        <div class="flex gap-1">
                            <a-input v-model:value="record.first_name_latin" size="small" placeholder="First" class="rounded font-bold uppercase" />
                            <a-input v-model:value="record.last_name_latin" size="small" placeholder="Last" class="rounded" />
                        </div>
                    </template>
                    <template v-if="column.key === 'email'">
                        <a-input v-model:value="record.email" size="small" class="rounded" />
                    </template>
                    <template v-if="column.key === 'gender'">
                        <a-select v-model:value="record.gender" size="small" style="width: 100%" class="rounded">
                            <a-select-option value="male">ប្រុស </a-select-option>
                            <a-select-option value="female">ស្រី </a-select-option>
                        </a-select>
                    </template>
                    <template v-if="column.key === 'dob'">
                        <a-date-picker 
                            v-model:value="record.dob" 
                            size="small" 
                            value-format="YYYY-MM-DD" 
                            placeholder="YYYY-MM-DD" 
                            style="width: 100%" 
                            class="rounded" 
                        />
                    </template>
                    <template v-if="column.key === 'phone'">
                        <a-input v-model:value="record.phone" size="small" class="rounded" />
                    </template>
                    
                    <template v-if="column.key === 'academic_year_join'">
                        <a-select 
                            v-model:value="record.academic_year_id" 
                            size="small" 
                            style="width: 100%" 
                            show-search
                            placeholder="ឆ្នាំចូលរៀន"
                            class="rounded font-bold"
                            @change="(val) => handleAcademicYearJoinChange(record, val)"
                        >
                            <a-select-option v-for="ay in academicYearOptions" :key="ay.id" :value="ay.id">
                                {{ ay.name }} <span v-if="ay.generations">(Gen {{ ay.generations }})</span>
                            </a-select-option>
                        </a-select>
                    </template>

                    <template v-if="column.key === 'academic_year'">
                        <a-select 
                            v-model:value="record.class_academic_year_id" 
                            size="small" 
                            style="width: 100%" 
                            show-search
                            placeholder="ឆ្នាំសិក្សា"
                            class="rounded font-bold"
                            @change="(val) => handleClassAcademicYearChange(record, val)"
                        >
                            <a-select-option v-for="ay in academicYearOptions" :key="ay.id" :value="ay.id">
                                {{ ay.name }}
                            </a-select-option>
                        </a-select>
                    </template>

                    <template v-if="column.key === 'semester'">
                        <a-select 
                            v-model:value="record.semester_id" 
                            size="small" 
                            style="width: 100%" 
                            placeholder="ឆមាស"
                            class="rounded"
                        >
                            <a-select-option v-for="sem in getSemestersForRecord(record)" :key="sem.id" :value="sem.id">
                           
                         <!-- {{  sem.id   }}  -->
                          ឆមាសទី {{ sem.name }}
                            </a-select-option>
                        </a-select>
                    </template>

                    <template v-if="column.key === 'shift'">
                        <a-select 
                            v-model:value="record.shift_id" 
                            size="small" 
                            style="width: 100%" 
                            placeholder="វេនសិក្សា"
                            class="rounded"
                        >
                            <a-select-option v-for="sh in shiftOptions" :key="sh.id" :value="sh.id">
                                {{ sh.name }}
                            </a-select-option>
                        </a-select>
                    </template>

                    <template v-if="column.key === 'degree_level'">
                        <a-select 
                            v-model:value="record.degree_level_id" 
                            size="small" 
                            style="width: 100%" 
                            placeholder="សញ្ញាបត្រ"
                            class="rounded"
                        >
                            <a-select-option v-for="d in degreeLevelOptions" :key="d.id" :value="d.id">
                                {{ d.name }}
                            </a-select-option>
                        </a-select>
                    </template>

                    <template v-if="column.key === 'major'">
                        <a-select 
                            v-model:value="record.major_id" 
                            size="small" 
                            style="width: 100%" 
                            show-search
                            placeholder="ជ្រើសរើសជំនាញ"
                            class="rounded font-bold"
                        >
                            <a-select-option v-for="m in majorOptions" :key="m.id" :value="m.id">
                                {{ m.name }}
                            </a-select-option>
                        </a-select>
                    </template>
                    
                    <template v-if="column.key === 'year_level'">
                        <a-select 
                            v-model:value="record.year_level" 
                            size="small" 
                            style="width: 100%" 
                            placeholder="ឆ្នាំទី"
                            class="rounded"
                            @change="(val) => handleYearLevelChange(record, val)"
                        >
                            <a-select-option v-for="yl in [1, 2, 3, 4]" :key="yl" :value="String(yl)">
                                ឆ្នាំទី {{ yl }}
                            </a-select-option>
                        </a-select>
                    </template>

                    <template v-if="column.key === 'status'">
                        <a-tag :color="record.status_color || 'default'" class="m-0 font-medium text-xs break-all whitespace-normal">
                            {{ record.status || 'មិនទាន់ផ្ទៀងផ្ទាត់' }}
                        </a-tag>
                    </template>

                    <template v-if="column.key === 'import_status'">
                        
                        <a-tag :color="record.import_status_code === 'success' ? 'success' : (record.import_status_code === 'skipped' ? 'warning' : 'error')" class="m-0 font-extrabold text-xs break-all whitespace-normal">
                            {{ record.import_status || 'មិនទាន់នាំចូល' }}
                        </a-tag>
                    </template>

                    <template v-if="column.key === 'action'">
                        <a-button type="text" danger size="small" @click="removeRow(index)">
                            <DeleteOutlined />
                        </a-button>
                    </template>
                </template>
            </a-table>
        </div>

        <!-- Footer actions -->
        <div class="flex justify-between items-center mt-6">
            <div v-if="previewData.length > 0">
                <a-checkbox v-model:checked="autoCreateClasses">
                        បង្កើតថ្នាក់សិក្សាដែលខ្វះដោយស្វ័យប្រវត្តិ
                </a-checkbox>
            </div>
            <div class="flex gap-2" :class="{ 'ml-auto': previewData.length === 0 }">
                <a-button @click="handleCancel" class="rounded-lg">{{ t('cancel') }}</a-button>
                
                <!-- Button to get Preview -->
                <a-button 
                    v-if="previewData.length === 0" 
                    type="primary" 
                    :loading="loading" 
                    @click="handlePreview" 
                    class="rounded-lg bg-indigo-600 border-none hover:bg-indigo-500"
                >
                     ពិនិត្យទិន្នន័យជាមុន 
                </a-button>

                <!-- Button to Save/Import -->
                <a-button 
                    v-else 
                    type="primary" 
                    :loading="finalLoading" 
                    @click="handleFinalImport" 
                    class="rounded-lg bg-green-600 border-none hover:bg-green-500"
                >
                    <CloudUploadOutlined /> យល់ព្រមនាំចូល 
                </a-button>
            </div>
        </div>
    </a-modal>
</template>
