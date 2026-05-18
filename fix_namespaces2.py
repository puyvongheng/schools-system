import os

def replace_in_files(directory, replacements, ext=None):
    if not os.path.exists(directory): return
    for root, dirs, files in os.walk(directory):
        for file in files:
            if ext and not file.endswith(ext): continue
            filepath = os.path.join(root, file)
            with open(filepath, 'r', encoding='utf-8') as f:
                content = f.read()
            new_content = content
            for old, new in replacements:
                new_content = new_content.replace(old, new)
            if new_content != content:
                with open(filepath, 'w', encoding='utf-8') as f:
                    f.write(new_content)
                print(f"Updated {filepath}")

base_dir = r"E:\laravel\laravel _vue\New folder\myapp"
for sub_dir in ['app', 'routes']:
    dir_path = os.path.join(base_dir, sub_dir)
    replace_in_files(dir_path, [
        ('App\Models\Educational\dms', 'App\Models\Dms'),
        ('App\\Models\\Educational\\dms', 'App\\Models\\Dms')
    ], '.php')
