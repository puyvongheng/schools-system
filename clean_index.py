import re

filepath = r"E:\laravel\laravel _vue\New folder\myapp\resources\js\Pages\Educational\Structure\Subject\Index.vue"
with open(filepath, 'r', encoding='utf-8') as f:
    content = f.read()

# 1. Teachers column template
content = re.sub(r"[ \t]*<template v-if=\"column\.key === 'teachers'\">.*?</template>\s*", "", content, flags=re.DOTALL)

# 2. Assign teacher button
content = re.sub(r"[ \t]*<a-tooltip :title=\"t\('assign_teachers'\)\".*?</a-tooltip>\s*", "", content, flags=re.DOTALL)

# 3. Assign teacher modal
content = re.sub(r"[ \t]*<!-- Teacher Assignment Modal -->.*?</a-modal>\s*", "", content, flags=re.DOTALL)

# 4. teachers prop
content = re.sub(r"[ \t]*teachers:\s*Array,\n", "", content)

# 5. teachers column definition
content = re.sub(r"[ \t]*\{\s*title:\s*t\('teachers'\),\s*key:\s*'teachers',\s*\},?\s*", "", content)

# 6. selectedTeacher and currentTeacherName
content = re.sub(r"[ \t]*const selectedTeacher = ref\(props\.filters\?\.teacher_id \|\| null\)\n.*?\n[ \t]*\}\)\n", "", content, flags=re.DOTALL)

# 7. assignModalOpen and selectedSubjectId
content = re.sub(r"[ \t]*// Assign Modal state.*?const selectedSubjectId = ref\(null\)\n", "", content, flags=re.DOTALL)

# 8. assignForm
content = re.sub(r"[ \t]*const assignForm = useForm\(\{\s*teacher_ids:\s*\[\],\s*\}\)\n", "", content)

# 9. openAssign and submitAssign functions
content = re.sub(r"[ \t]*// ---------------- Teacher Assignment ----------------.*?(?=</script>)", "", content, flags=re.DOTALL)

with open(filepath, 'w', encoding='utf-8') as f:
    f.write(content)
