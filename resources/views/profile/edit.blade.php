<x-portal.workspace title="Cuenta">
    <x-page-header title="Mi cuenta" description="Administra tu contraseña y los datos de tu cuenta." />

    <div class="institution-account-page">
        <div class="institution-panel">@include('profile.partials.update-profile-information-form')</div>
        <div class="institution-panel">@include('profile.partials.update-password-form')</div>
        <div class="institution-panel">@include('profile.partials.delete-user-form')</div>
    </div>
</x-portal.workspace>
