import os
import re

base_dir = r"E:\laravel\laravel _vue\New folder\myapp\app\Http\Controllers"

for root, dirs, files in os.walk(base_dir):
    for file in files:
        if file.endswith('.php'):
            filepath = os.path.join(root, file)
            with open(filepath, 'r', encoding='utf-8') as f:
                content = f.read()
            
            original_content = content
            
            # Find the activity log query and replace take(20) with take(10)
            # A more precise regex to ensure we only replace take(20) for Activity queries:
            # We can find blocks starting with Activity::where and replace take(20) within that block.
            
            def replacer(match):
                block = match.group(0)
                return block.replace('->take(20)', '->take(10)')
            
            content = re.sub(r"\\Spatie\\Activitylog\\Models\\Activity.*?\]\);", replacer, content, flags=re.DOTALL)
            
            # As a fallback, if we miss any, we can also just find `->latest()\s*->take(20)` 
            # and `\Spatie\Activitylog` in the file.
            if '\\Spatie\\Activitylog' in content and '->take(20)' in content:
                 content = re.sub(r"->latest\(\)\s*->take\(20\)", "->latest()\n                ->take(10)", content)
            
            if content != original_content:
                with open(filepath, 'w', encoding='utf-8') as f:
                    f.write(content)
                print(f"Updated take(10) in {file}")
