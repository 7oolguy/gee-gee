{{--
    Signed-in person at the foot of the /painel sidebar, as on the design canvas: initial, name,
    role and a logout button. Replaces Filament's user menu (the panel has no profile page or theme
    switcher, so logout is all that menu held).
--}}
@php
    $user = filament()->auth()->user();
    $roleName = $user?->roles->first()?->name;
@endphp

@if ($user)
    <div class="gg-user-card">
        <span class="gg-user-card-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>

        <span class="gg-user-card-text">
            <strong class="gg-user-card-name">{{ $user->name }}</strong>
            @if ($roleName)
                <span class="gg-user-card-role">{{ \Illuminate\Support\Str::ucfirst(str_replace('_', ' ', $roleName)) }}</span>
            @endif
        </span>

        <form method="post" action="{{ filament()->getLogoutUrl() }}">
            @csrf
            <button type="submit" class="gg-user-card-logout" aria-label="Sair" title="Sair">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowRightStartOnRectangle" class="gg-user-card-logout-icon" />
            </button>
        </form>
    </div>
@endif
