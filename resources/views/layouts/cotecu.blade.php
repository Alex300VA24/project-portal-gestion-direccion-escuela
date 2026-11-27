@php($navigation = require app_path('Modules/Cotecu/navigation.php'))

<x-app.module code="COT" :navigation="$navigation"
    :title="$__env->yieldContent('title', 'COTECU')" :page="$__env->yieldContent('page-label')">
    @yield('content')
</x-app.module>
