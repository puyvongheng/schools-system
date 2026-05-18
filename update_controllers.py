import os
import re

dir_path = r"E:\laravel\laravel _vue\New folder\myapp\app\Http\Controllers\Educational\Evaluation"

replacements = [
    (r"AcademicYear::orderBy\('generations', 'desc'\)->get\(\)", r"AcademicYear::getCachedList()"),
    (r"Semester::where\('academic_year_id', \$academicYearId\)->orderBy\('name'\)->get\(\)", r"Semester::getCachedList($academicYearId)"),
    (r"Faculty::orderBy\('name'\)->get\(\)", r"Faculty::getCachedList()"),
    (r"\\App\\Models\\Educational\\Structure\\Subject::orderBy\('name'\)->get\(\['id', 'name'\]\)", r"\\App\\Models\\Educational\\Structure\\Subject::getCachedList()"),
    (r"EvaluationCategory::where\('is_active', true\)->orderBy\('sort_order'\)->get\(\)", r"EvaluationCategory::getCachedList()"),
    (r"\\App\\Models\\Educational\\Evaluation\\EvaluationCategory::with\('criteria'\)\s*->where\('is_active', true\)\s*->orderBy\('sort_order'\)\s*->get\(\)", r"\\App\\Models\\Educational\\Evaluation\\EvaluationCategory::getCachedList()"),
    (r"EvaluationCriteria::where\('is_active', true\)->orderBy\('code'\)->get\(\)", r"EvaluationCriteria::getCachedList()"),
]

for root, dirs, files in os.walk(dir_path):
    for file in files:
        if file.endswith(".php"):
            filepath = os.path.join(root, file)
            with open(filepath, 'r', encoding='utf-8') as f:
                content = f.read()
            
            original = content
            for old, new in replacements:
                content = re.sub(old, new, content, flags=re.MULTILINE)
                
            if content != original:
                with open(filepath, 'w', encoding='utf-8') as f:
                    f.write(content)
                print(f"Updated {file}")
