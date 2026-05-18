import os

base_dir = r"E:\laravel\laravel _vue\New folder\myapp\app\Http\Controllers"

for root, dirs, files in os.walk(base_dir):
    for file in files:
        if file.endswith('.php'):
            filepath = os.path.join(root, file)
            with open(filepath, 'r', encoding='utf-8') as f:
                content = f.read()
            
            if '$activitiesif (' in content:
                # Need to find the correct indent
                lines = content.split('\n')
                new_lines = []
                for line in lines:
                    if '$activitiesif (' in line:
                        indent = line[:line.find('$activitiesif')]
                        fixed_lines = f"{indent}$activities = [];\n{indent}if (" + line[line.find('$activitiesif') + 15:]
                        new_lines.append(fixed_lines)
                    else:
                        new_lines.append(line)
                
                with open(filepath, 'w', encoding='utf-8') as f:
                    f.write('\n'.join(new_lines))
                print(f"Fixed {file}")
