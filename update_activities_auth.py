import os
import re

base_dir = r"E:\laravel\laravel _vue\New folder\myapp\app\Http\Controllers\Educational\structure"

for root, dirs, files in os.walk(base_dir):
    for file in files:
        if file.endswith('.php') and file != 'MajorController.php':
            filepath = os.path.join(root, file)
            with open(filepath, 'r', encoding='utf-8') as f:
                content = f.read()
            
            # Match the  block
            pattern = re.compile(r"([ \t]*)(\\s*=\s*\\Spatie\\Activitylog\\Models\\Activity::.*?\]\);)", re.DOTALL)
            
            def repl(match):
                indent = match.group(1)
                code = match.group(2)
                
                # Quick check if it's already wrapped or handled
                start_idx = max(0, match.start() - 100)
                preceding_text = content[start_idx:match.start()]
                
                if 'system.activitylogs.view' in preceding_text or 'system.activitylogs.view' in code:
                    return match.group(0)
                
                indented_code = code.replace('\n', '\n    ')
                wrapped = (
                    f"{indent} = [];\n"
                    f"{indent}if (\\Illuminate\\Support\\Facades\\Auth::user()?->can('system.activitylogs.view')) {{\n"
                    f"{indent}    {indented_code}\n"
                    f"{indent}}}"
                )
                return wrapped
            
            new_content = pattern.sub(repl, content)
            
            if new_content != content:
                with open(filepath, 'w', encoding='utf-8') as f:
                    f.write(new_content)
                print(f"Updated {filepath}")
