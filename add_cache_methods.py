import os
import re

def insert_methods(filepath, methods):
    with open(filepath, 'r', encoding='utf-8') as f:
        content = f.read()
    
    # insert after use ...; at the top of the class
    class_def_idx = content.find('class ')
    if class_def_idx == -1: return
    
    # find the first opening brace
    brace_idx = content.find('{', class_def_idx)
    
    # find the end of 'use' statements if any
    use_end_idx = brace_idx + 1
    while True:
        match = re.search(r'\s*use\s+[a-zA-Z0-9_\\]+;', content[use_end_idx:])
        if match and match.start() == 0:
            use_end_idx += match.end()
        else:
            break
            
    new_content = content[:use_end_idx] + "\n" + methods + content[use_end_idx:]
    
    with open(filepath, 'w', encoding='utf-8') as f:
        f.write(new_content)

cat_methods = '''
    protected static function booted()
    {
        static::saved(fn() => \Illuminate\Support\Facades\Cache::forget('evaluation_categories_list'));
        static::deleted(fn() => \Illuminate\Support\Facades\Cache::forget('evaluation_categories_list'));
    }

    public static function getCachedList()
    {
        return \Illuminate\Support\Facades\Cache::remember('evaluation_categories_list', 86400, function () {
            return self::with('criteria')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();
        });
    }
'''

crit_methods = '''
    protected static function booted()
    {
        static::saved(fn() => \Illuminate\Support\Facades\Cache::forget('evaluation_criteria_list'));
        static::deleted(fn() => \Illuminate\Support\Facades\Cache::forget('evaluation_criteria_list'));
    }

    public static function getCachedList()
    {
        return \Illuminate\Support\Facades\Cache::remember('evaluation_criteria_list', 86400, function () {
            return self::where('is_active', true)->orderBy('code')->get();
        });
    }
'''

insert_methods(r"E:\laravel\laravel _vue\New folder\myapp\app\Models\Educational\Evaluation\EvaluationCategory.php", cat_methods)
insert_methods(r"E:\laravel\laravel _vue\New folder\myapp\app\Models\Educational\Evaluation\EvaluationCriteria.php", crit_methods)
