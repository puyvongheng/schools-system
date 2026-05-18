import os

base_paths = [
    r"E:\laravel\laravel _vue\New folder\myapp\app\Http\Controllers\Educational\Room\RoomController.php",
    r"E:\laravel\laravel _vue\New folder\myapp\app\Http\Controllers\Educational\Calendar",
    r"E:\laravel\laravel _vue\New folder\myapp\app\Http\Controllers\Educational\timetable\TimeSlotController.php",
    r"E:\laravel\laravel _vue\New folder\myapp\app\Http\Controllers\Educational\timetable\StudyShiftController.php",
    r"E:\laravel\laravel _vue\New folder\myapp\app\Http\Controllers\Finance\PaymentMethodController.php"
]

files_to_update = []

for path in base_paths:
    if os.path.isfile(path):
        files_to_update.append(path)
    elif os.path.isdir(path):
        for root, _, files in os.walk(path):
            for file in files:
                if file.endswith('.php'):
                    files_to_update.append(os.path.join(root, file))

for filepath in files_to_update:
    if not os.path.exists(filepath):
        continue
        
    with open(filepath, 'r', encoding='utf-8') as f:
        content = f.read()

    # Find the start of the activity block
    start_str = r"\Spatie\Activitylog\Models\Activity::where"
    start_idx = content.find(start_str)
    if start_idx == -1:
        continue
        
    # Walk backwards to find the  = 
    act_assign = " ="
    act_idx = content.rfind(act_assign, 0, start_idx)
    
    if act_idx == -1:
        continue
        
    # Find the end of the map block ]);
    end_str = "]);"
    end_idx = content.find(end_str, start_idx)
    if end_idx == -1:
        continue
        
    end_idx += len(end_str)
    
    # Check if already wrapped
    if 'system.activitylogs.view' in content[max(0, act_idx - 150):act_idx]:
        print(f"Already wrapped in {filepath}")
        continue

    # Extract the block
    block = content[act_idx:end_idx]
    
    # Calculate indentation
    nl_idx = content.rfind('\n', 0, act_idx)
    indent = ""
    if nl_idx != -1:
        indent = content[nl_idx+1:act_idx]
        
    # Create replacement
    block_lines = block.split('\n')
    indented_block = block_lines[0] + '\n' + '\n'.join('    ' + line if line.strip() else line for line in block_lines[1:])
    
    replacement = f" = [];\n{indent}if (\\Illuminate\\Support\\Facades\\Auth::user()?->can('system.activitylogs.view')) {{\n{indent}    {indented_block}\n{indent}}}"
    
    new_content = content[:act_idx] + replacement + content[end_idx:]
    
    with open(filepath, 'w', encoding='utf-8') as f:
        f.write(new_content)
        
    print(f"Updated {os.path.basename(filepath)}")
