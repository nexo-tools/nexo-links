{{-- The one header of Nexo Links (chrome v2, CONTRATO-F3 §5.1): every layout
     includes this partial, so the header with a session is the same on the
     panel, the landing, help, legal, the 404 and «sesión cerrada»
     (HeaderEverywhereTest compares them). With a session it carries the
     app's own nav — Links · Estadísticas · Diseño — which the canonical
     header shows in the bar on a computer and inside the sheet on a phone. --}}
@auth
    <x-nexo-header>
        <x-slot:nav>
            @foreach ([['dashboard', __('Links')], ['analytics', __('Analytics')], ['design.edit', __('Design')]] as [$route, $label])
                <a href="{{ route($route) }}" class="nexo-header__link"
                   @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </x-slot:nav>
    </x-nexo-header>
@else
    <x-nexo-header />
@endauth
