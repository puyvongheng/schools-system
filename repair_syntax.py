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
            
            # Fix 1: Duplicate `$activities = [];`
            # It might look like:
            #             $activities = [];
            #             $activities = [];
            #             if (
            content = re.sub(r"([ \t]*)\$activities = \[\];\n\1\$activities = \[\];", r"\1$activities = [];", content)
            
            # Fix 2: `$activities    = \Spatie` or `$activities     = \Spatie` inside the if block
            # Actually, `indent` in my script was `            $activities`. So it became `            $activitiesif (` which we fixed.
            # But the inside of the if block became `            $activities     = \Spatie` (because `indented_block` was `    = \Spatie`).
            # We want it to be `            $activities = \Spatie`
            content = re.sub(r"([ \t]*)\$activities[ \t]+=[ \t]*\\Spatie\\Activitylog", r"\1    $activities = \\Spatie\\Activitylog", content)
            
            # Fix 3: `$activities}` -> `}`
            content = re.sub(r"([ \t]*)\$activities\}", r"\1}", content)
            
            if content != original_content:
                with open(filepath, 'w', encoding='utf-8') as f:
                    f.write(content)
                print(f"Repaired {file}")
