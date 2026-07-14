import { ref, reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import { Modal, message } from 'ant-design-vue'

// Singleton so every component shares the same state
let _props = null

export function setProps(p) { _props = p }
export function getProps() { return _props }

/* ─── Filters ─────────────────────────────────────────────── */
export const loadingTable = ref(false)
export const majorSearch = ref('')
export const selectedRowKeys = ref([])

export const filterForm = reactive({
    faculty_id: null,
    department_id: null,
    major_degree_level_id: null,
    academic_year_id: null,
    semester_id: null,
    year_level: null,
    shift_id: null,
    generation_id: null,
    subjects_show_details: 0,
    tuition_fees_show_details: 0,
    enrollment_show_details: 0,
    scholarship_show_details: 0,
    timetable_show_details: 0,
    page: 1,
    per_page: 20,
})

export function initFilters(filters, selectedMajorId, academicYears) {
    filterForm.faculty_id = filters?.faculty_id ? parseInt(filters.faculty_id) : null
    filterForm.department_id = filters?.department_id ? parseInt(filters.department_id) : null
    filterForm.major_degree_level_id = filters?.major_degree_level_id ? parseInt(filters.major_degree_level_id) : null
    filterForm.academic_year_id = filters?.academic_year_id ? parseInt(filters.academic_year_id) : null
    filterForm.semester_id = filters?.semester_id ? parseInt(filters.semester_id) : null
    filterForm.year_level = filters?.year_level ? parseInt(filters.year_level) : null
    filterForm.shift_id = filters?.shift_id ? parseInt(filters.shift_id) : null
    filterForm.generation_id = filters?.generation_id ? parseInt(filters.generation_id) : null
    filterForm.subjects_show_details = filters?.subjects_show_details ? Number(filters.subjects_show_details) : 0
    filterForm.tuition_fees_show_details = filters?.tuition_fees_show_details ? Number(filters.tuition_fees_show_details) : 0
    filterForm.enrollment_show_details = filters?.enrollment_show_details ? Number(filters.enrollment_show_details) : 0
    filterForm.scholarship_show_details = filters?.scholarship_show_details ? Number(filters.scholarship_show_details) : 0
    filterForm.timetable_show_details = filters?.timetable_show_details ? Number(filters.timetable_show_details) : 0
    filterForm.page = filters?.page ? parseInt(filters.page) : 1
    filterForm.per_page = filters?.per_page ? parseInt(filters.per_page) : 20
}

export function applyFilters() {
    loadingTable.value = true
    router.get(route('educational.curriculums.index'), {
        major_id: _props.selectedMajorId,
        ...filterForm,
    }, {
        preserveState: true,
        onFinish: () => { loadingTable.value = false },
    })
}

export function resetFilters() {
    filterForm.faculty_id = null
    filterForm.department_id = null
    filterForm.major_degree_level_id = null
    filterForm.academic_year_id = null
    filterForm.year_level = null
    filterForm.semester_id = null
    filterForm.shift_id = null
    filterForm.generation_id = null
    filterForm.subjects_show_details = 0
    filterForm.tuition_fees_show_details = 0
    filterForm.enrollment_show_details = 0
    filterForm.scholarship_show_details = 0
    filterForm.timetable_show_details = 0
    filterForm.page = 1
    filterForm.per_page = 20
    applyFilters()
}

export function selectMajor(id) {
    loadingTable.value = true
    router.get(route('educational.curriculums.index'), {
        major_id: id,
        ...filterForm,
        page: 1,
    }, { onFinish: () => { loadingTable.value = false } })
}

export function toggleCurriculumStatus(record) {
    router.put(route('educational.curriculums.update', record.id), {
        is_active: !record.is_active,
        year_level: record.year_level,
    }, {
        onSuccess: () => message.success('Status updated.'),
        onError: () => message.error('Failed to update status.'),
    })
}

/* ─── Curriculum CRUD Modal ───────────────────────────────── */
export const curriculumModal = reactive({
    visible: false,
    isEdit: false,
    editId: null,
    form: {
        major_degree_level_id: null,
        academic_year_id: null,
        shift_id: null,
        year_level: 1,
        semester_id: null,
        generation_id: null,
        name: '',
        max_students: null,
        group: '',
    },
})

export function showCurriculumModal(cur = null) {
    curriculumModal.isEdit = !!cur
    curriculumModal.editId = cur?.id || null
    if (cur) {
        curriculumModal.form = {
            academic_year_id: cur.academic_year_id,
            shift_id: cur.shift_id,
            year_level: cur.year_level,
            semester_id: cur.semester_id,
            generation_id: cur.generation_id,
            name: cur.name,
            max_students: cur.max_students,
            group: cur.group,
        }
    } else {
        curriculumModal.form = {
            major_degree_level_id: Number(_props.filters?.major_degree_level_id) || null,
            academic_year_id: Number(_props.filters?.academic_year_id) || null,
            semester_id: Number(_props.filters?.semester_id) || null,
            shift_id: Number(_props.filters?.shift_id) || null,
            generation_id: Number(_props.filters?.generation_id) || null,
            year_level: Number(_props.filters?.year_level) || 1,
            name: '',
            max_students: null,
            group: '',
        }
    }
    curriculumModal.visible = true
}

export function handleCurriculumSubmit() {
    const data = { ...curriculumModal.form, major_id: _props.selectedMajorId }
    if (curriculumModal.isEdit) {
        router.put(route('educational.curriculums.update', curriculumModal.editId), data, {
            onSuccess: () => { curriculumModal.visible = false; message.success('បានកែប្រែជោគជ័យ') },
            onError: (errors) => {
                console.error("Update Errors:", errors)
                if (typeof errors === 'object' && errors !== null) {
                    Object.values(errors).forEach(err => message.error(err))
                } else {
                    message.error('មានបញ្ហាក្នុងការកែប្រែ')
                }
            },
        })
    } else {
        router.post(route('educational.curriculums.store'), data, {
            onSuccess: () => { curriculumModal.visible = false; message.success('បានបង្កើតជោគជ័យ') },
            onError: (errors) => {
                console.error("Store Errors:", errors)
                if (typeof errors === 'object' && errors !== null) {
                    Object.values(errors).forEach(err => message.error(err))
                } else {
                    message.error('មានបញ្ហាក្នុងការបង្កើត')
                }
            },
        })
    }
}

export function handleDeleteCurriculum(cur) {
    Modal.confirm({
        title: 'តើអ្នកពិតជាចង់លុបប្លុកនេះមែនទេ?',
        content: `ប្លុក: ${cur.name}`,
        okText: 'លុប', okType: 'danger',
        onOk() {
            router.delete(route('educational.curriculums.destroy', cur.id), {
                onSuccess: () => message.success('បានលុបប្លុកជោគជ័យ'),
                onError: () => message.error('មានបញ្ហាក្នុងការលុប'),
            })
        },
    })
}

export function deleteMultiple() {
    if (selectedRowKeys.value.length === 0) return

    router.post(route('educational.curriculums.batch-destroy'), {
        ids: selectedRowKeys.value
    }, {
        onSuccess: () => {
            message.success('បានលុបជោគជ័យ')
            selectedRowKeys.value = []
        },
        onError: () => message.error('បរាជ័យក្នុងការលុប')
    })
}

/* ─── Remove Subject from table row ──────────────────────── */
export function handleRemoveSubject(cur, sub) {
    Modal.confirm({
        title: 'ដកមុខវិជ្ជាចេញ?',
        content: `ដកមុខវិជ្ជា "${sub.name}" ចេញពីប្លុក "${cur.name}" មែនទេ?`,
        okText: 'ដកចេញ', okType: 'danger',
        onOk() {
            router.delete(route('educational.curriculums.remove-subject', [cur.id, sub.id]), {
                onSuccess: () => message.success('បានដកមុខវិជ្ជាចេញជោគជ័យ'),
                onError: () => message.error('មានបញ្ហាក្នុងការដកមុខវិជ្ជាចេញ'),
            })
        },
    })
}

/* ─── Multi-Select Add Subjects Modal ────────────────────── */
export const addSubjectModal = reactive({
    visible: false, loading: false,
    curriculum: null,
    search: '',
    selected: [],   // [{ id, name, code, credit, is_required }]
})

export function handleOpenAddSubject(_sub = null, cur = null) {
    addSubjectModal.curriculum = cur
    addSubjectModal.search = ''
    addSubjectModal.selected = []
    addSubjectModal.visible = true
}

// Plain functions — addSubjectModal is reactive so templates re-render automatically
export function getAlreadyInCurriculum() {
    return addSubjectModal.curriculum?.subjects?.map(s => s.id) ?? []
}
export const isAlreadyInCurriculum = (id) => getAlreadyInCurriculum().includes(id)
export const isChecked = (id) => addSubjectModal.selected.some(s => s.id === id)
export const getSelected = (id) => addSubjectModal.selected.find(s => s.id === id)

export function toggleSubject(sub) {
    const idx = addSubjectModal.selected.findIndex(s => s.id === sub.id)
    if (idx >= 0) addSubjectModal.selected.splice(idx, 1)
    else addSubjectModal.selected.push({
        id: sub.id,
        name: sub.name,
        code: sub.code,
        credit: sub.credit || 0,
        hours: sub.hours || 0,
        sessions: sub.sessions || 0,
        teacher_id: null,
        is_required: true
    })
}

export function toggleRequired(id) {
    const sel = getSelected(id)
    if (sel) sel.is_required = !sel.is_required
}

export function updateSubjectPivot(curId, subId, data) {
    router.put(route('educational.curriculums.update-subject', [curId, subId]), data, {
        onSuccess: () => message.success('Updated successfully'),
        onError: () => message.error('Failed to update'),
    })
}

export function isGroupAllSelected(group) {
    return group.subjects.every(s => isChecked(s.id) || isAlreadyInCurriculum(s.id))
}

export function toggleGroup(group) {
    const allSel = isGroupAllSelected(group)
    for (const sub of group.subjects) {
        if (isAlreadyInCurriculum(sub.id)) continue
        const idx = addSubjectModal.selected.findIndex(s => s.id === sub.id)
        if (allSel && idx >= 0) addSubjectModal.selected.splice(idx, 1)
        else if (!allSel && idx < 0) addSubjectModal.selected.push({ id: sub.id, name: sub.name, code: sub.code, credit: sub.credit, is_required: true })
    }
}

export function handleAddSubjectSubmit() {
    if (!addSubjectModal.curriculum) return message.error('មិនបានជ្រើសប្លុក')
    if (!addSubjectModal.selected.length) return message.error('សូមជ្រើសរើសមុខវិជ្ជាយ៉ាងហោចណាស់មួយ')
    addSubjectModal.loading = true
    router.post(
        route('educational.curriculums.add-subject', addSubjectModal.curriculum.id),
        { subjects: addSubjectModal.selected },
        {
            onSuccess: () => {
                addSubjectModal.visible = false
                addSubjectModal.loading = false
                message.success(`បានបន្ថែមមុខវិជ្ជា ${addSubjectModal.selected.length} មុខជោគជ័យ`)
            },
            onError: (errors) => {
                addSubjectModal.loading = false
                console.error("Add Subject Errors:", errors)
                if (typeof errors === 'object' && errors !== null) {
                    Object.values(errors).forEach(err => message.error(err))
                } else {
                    message.error('មានបញ្ហាក្នុងការបន្ថែមមុខវិជ្ជា')
                }
            },
        }
    )
}

/* ─── Clone Modal ─────────────────────────────────────────── */
export const cloneModal = reactive({
    visible: false, loading: false,
    source: null,
    form: { year_level: 1, academic_year_id: null, semester_id: null, shift_id: null, generation_id: null, name: '', copy_subjects: true, max_students: null, group: '' },
})

export function openCloneModal(cur) {
    cloneModal.source = cur
    cloneModal.form = {
        year_level: cur.year_level,
        academic_year_id: cur.academic_year_id,
        semester_id: cur.semester_id,
        shift_id: cur.shift_id,
        generation_id: cur.generation_id,
        name: cur.name + ' (Copy)',
        copy_subjects: true,
        max_students: cur.max_students,
        group: cur.group,
    }
    cloneModal.visible = true
}

export function handleCloneSubmit() {
    if (!cloneModal.source) return
    cloneModal.loading = true
    router.post(route('educational.curriculums.clone', cloneModal.source.id), cloneModal.form, {
        onSuccess: () => {
            cloneModal.visible = false
            cloneModal.loading = false
            message.success(`Clone ប្លុក "${cloneModal.form.name}" រួចរាល់!`)
        },
        onError: (errors) => {
            cloneModal.loading = false
            console.error("Clone Errors:", errors)
            if (typeof errors === 'object' && errors !== null) {
                Object.values(errors).forEach(err => message.error(err))
            } else {
                message.error('មានបញ្ហាក្នុងការ Clone')
            }
        },
    })
}

/* ─── Bulk Insert Modal ───────────────────────────────────── */
const newBulkRow = () => ({ year_level: 1, semester_id: null, name: '', max_students: null, group: '' })

export const bulkModal = reactive({
    visible: false, loading: false,
    shared: { academic_year_id: null, shift_id: null, major_degree_level_id: null, generation_id: null },
    rows: [newBulkRow()],
})

export function openBulkModal() {
    bulkModal.shared.academic_year_id = Number(_props.filters?.academic_year_id) || null
    bulkModal.shared.shift_id = Number(_props.filters?.shift_id) || null
    bulkModal.shared.major_degree_level_id = Number(_props.filters?.major_degree_level_id) || null
    bulkModal.shared.generation_id = Number(_props.filters?.generation_id) || null
    bulkModal.rows = [newBulkRow()]
    bulkModal.visible = true
}

export const addBulkRow = () => bulkModal.rows.push(newBulkRow())

export function handleBulkSubmit() {
    if (!bulkModal.rows.length) return message.error('សូមបន្ថែមជួរយ៉ាងហោចណាស់មួយ')
    const items = bulkModal.rows.map(row => ({
        ...row,
        ...bulkModal.shared,
    }))
    bulkModal.loading = true
    router.post(route('educational.curriculums.bulk'), { major_id: _props.selectedMajorId, items }, {
        onSuccess: () => { bulkModal.visible = false; bulkModal.loading = false; message.success('Bulk Insert រួចរាល់!') },
        onError: (errors) => {
            bulkModal.loading = false;
            console.error("Bulk Insert Errors:", errors);
            if (typeof errors === 'object' && errors !== null) {
                Object.values(errors).forEach(err => message.error(err))
            } else {
                message.error('មានបញ្ហាក្នុងការ Bulk Insert')
            }
        },
    })
}
