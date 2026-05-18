import os
import re

filepath = r"E:\laravel\laravel _vue\New folder\myapp\app\Http\Controllers\Educational\structure\SubjectController.php"

with open(filepath, 'r', encoding='utf-8') as f:
    content = f.read()

# Remove the assignTeachers method
start_idx = content.find('public function assignTeachers')
if start_idx != -1:
    end_idx = content.find('public function store', start_idx)
    if end_idx != -1:
        content = content[:start_idx] + content[end_idx:]

with open(filepath, 'w', encoding='utf-8') as f:
    f.write(content)
