<aside class="w-[226px] flex-shrink-0">
    <div class="login-box">
        <div class="login-header"><h3 class="login-headerTitle">{{ __('Entrar') }}</h3></div>
        <div class="login-body">
            <div class="login-content">
                @auth
                    <p class="login-loggedText"><span class="login-loggedLabel">{{ __('Logado como') }}</span> <span class="login-username">{{ auth()->user()->name }}</span></p>
                    <a href="{{ route('account') }}" class="login-btnPrimary">{{ __('Minha Conta') }}</a>
                    @can('admin.access')
                        <a href="{{ route('admin.dashboard') }}" class="login-btnSecondary">{{ __('Painel da Equipe') }}</a>
                    @endcan
                    <form method="POST" action="{{ route('logout') }}" class="contents">
                        @csrf
                        <button type="submit" class="login-btnDanger"><x-icon name="log-out" class="w-3 h-3" />{{ __('Sair') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="login-btnPrimary">{{ __('Entrar') }}</a>
                    <a href="{{ route('register') }}" class="login-btnSecondary">{{ __('Criar Conta') }}</a>
                @endauth
            </div>
        </div>
    </div>

    <a href="{{ config('ot.links.download') }}"
       class="sb-download">
        <x-icon name="download" class="w-3.5 h-3.5" />Download
    </a>

    @include('partials.menu')
</aside>
