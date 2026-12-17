<x-app-layout>
    <x-slot name="title">Profil Saya</x-slot>
    <x-slot name="header">
        <x-page-header title="Profil Saya" />
    </x-slot>

    <div class="grid max-w-5xl grid-cols-1 gap-6 lg:grid-cols-2" data-stagger="90">
        <div class="rounded-2xl bg-slate-50 p-6 sm:p-8">
            @include('profile.partials.update-profile-information-form')
        </div>
        <div class="rounded-2xl bg-slate-50 p-6 sm:p-8">
            @include('profile.partials.update-password-form')
        </div>
    </div>
</x-app-layout>
