import os
import shutil
import re

base_dir = r"E:\laravel\laravel _vue\New folder\myapp"

# Move Controllers
src_ctrl = os.path.join(base_dir, r"app\Http\Controllers\Educational\dms")
dst_ctrl = os.path.join(base_dir, r"app\Http\Controllers\Dms")
if os.path.exists(src_ctrl):
    shutil.move(src_ctrl, dst_ctrl)
    print(f"Moved {src_ctrl} to {dst_ctrl}")

# Move Models
src_model = os.path.join(base_dir, r"app\Models\Educational\dms")
dst_model = os.path.join(base_dir, r"app\Models\Dms")
if os.path.exists(src_model):
    shutil.move(src_model, dst_model)
    print(f"Moved {src_model} to {dst_model}")

# Move Vue Pages
src_vue = os.path.join(base_dir, r"resources\js\Pages\Educational\Dms")
dst_vue = os.path.join(base_dir, r"resources\js\Pages\Dms")
if os.path.exists(src_vue):
    shutil.move(src_vue, dst_vue)
    print(f"Moved {src_vue} to {dst_vue}")

# Move Routes
src_route = os.path.join(base_dir, r"routes\Educational\Portal\Dms.php")
dst_route = os.path.join(base_dir, r"routes\Dms.php")
if os.path.exists(src_route):
    shutil.move(src_route, dst_route)
    print(f"Moved {src_route} to {dst_route}")
    
# Replace Namespaces and Imports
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

# Update Controllers
replace_in_files(dst_ctrl, [
    ('App\Http\Controllers\Educational\dms', 'App\Http\Controllers\Dms'),
    ('App\\Http\\Controllers\\Educational\\dms', 'App\\Http\\Controllers\\Dms'),
    ('Educational/Dms', 'Dms') # Inertia::render
], '.php')

# Update Models
replace_in_files(dst_model, [
    ('App\Models\Educational\dms', 'App\Models\Dms'),
    ('App\\Models\\Educational\\dms', 'App\\Models\\Dms')
], '.php')

# Update Route file
if os.path.exists(dst_route):
    with open(dst_route, 'r', encoding='utf-8') as f:
        content = f.read()
    content = content.replace('App\\Http\\Controllers\\Educational\\dms', 'App\\Http\\Controllers\\Dms')
    content = content.replace('educational/dms', 'dms') # prefix
    content = content.replace('educational.dms.', 'dms.') # name prefix
    with open(dst_route, 'w', encoding='utf-8') as f:
        f.write(content)
    print(f"Updated {dst_route}")

# Update Vue Files (imports, route names if used)
replace_in_files(dst_vue, [
    ('educational.dms.', 'dms.'),
    ('/educational/dms/', '/dms/')
], '.vue')

