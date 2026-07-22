<?php
use App\Models\User;
use Illuminate\Support\Str;
use App\Notifications\NewNotification;

if (! function_exists('app_name')) {
    function app_name()
    {
        return config('app.name');
    }
}

if (! function_exists('user')) {
    function user()
    {
        return auth()->user();
    }
}

if (! function_exists('active_class')) {
    function active_class($route)
    {
        return request()->routeIs($route) ? 'active' : '';
    }
}

if (! function_exists('is_active')) {
    function is_active($route)
    {
        return request()->routeIs($route);
    }
}

if (! function_exists('image')) {
    function image($path)
    {
        return asset('assets/images/'.$path);
    }
}

if (! function_exists('setting')) {
    function setting($key, $default = null)
    {
        return config($key, $default);
    }
}

if (! function_exists('format_date')) {
    function format_date($date, $format = 'd M, Y')
    {
        return \Carbon\Carbon::parse($date)->format($format);
    }
}

if (! function_exists('alert_class')) {
    function alert_class($type)
    {
        return match ($type) {
            'success' => 'alert-success',
            'error'   => 'alert-danger',
            'warning' => 'alert-warning',
            'info'    => 'alert-info',
            default   => 'alert-secondary',
        };
    }
}

if (!function_exists('cleanUsername')) {

    function cleanUsername($username)
    {
        return strtolower(trim(preg_replace('/[^A-Za-z0-9]/', '', $username)));
    }
}

if (!function_exists('generateUniqueSlug')) {

    function generateUniqueSlug($modelClass, $text, $column = 'slug')
    {
        $baseSlug = Str::slug($text);

        if (empty($baseSlug)) {
            $baseSlug = Str::random(6);
        }

        if ($modelClass === User::class) {

            $allSlugs = $modelClass::where($column, 'LIKE', "{$baseSlug}%")
                ->pluck($column)
                ->toArray();

            if (!in_array($baseSlug, $allSlugs)) {
                return $baseSlug;
            }

            $i = 1;
            while (in_array("{$baseSlug}-{$i}", $allSlugs)) {
                $i++;
            }

            return "{$baseSlug}-{$i}";
        }

        $random = Str::random(6);
        $slug = $baseSlug . '-' . $random;

        $allSlugs = $modelClass::where($column, 'LIKE', "{$slug}%")
            ->pluck($column)
            ->toArray();

        if (!in_array($slug, $allSlugs)) {
            return $slug;
        }

        $i = 1;
        while (in_array("{$slug}-{$i}", $allSlugs)) {
            $i++;
        }

        return "{$slug}-{$i}";
    }
}


if (! function_exists('notifyAdmins')) {

    function notifyAdmins(array $data): void
    {
        $admins = User::whereIn('role', ['super_admin', 'admin'])->get();

        foreach ($admins as $admin) {
            $admin->notify(new NewNotification($data));
        }
    }
}