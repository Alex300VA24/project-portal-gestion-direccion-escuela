@php($navigation = require app_path('Modules/InvestigacionFormativa/navigation.php'))

<x-app.module code="INV" :navigation="$navigation"
    :title="$__env->yieldContent('title', 'Investigación Formativa')" :page="$__env->yieldContent('page-label')" class="if-body">
    <div class="if-page">
        @yield('content')
    </div>
</x-app.module>
