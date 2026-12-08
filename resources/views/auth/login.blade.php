<x-layouts.app title="Ingresar">
    <x-auth-card title="Bienvenido de nuevo" subtitle="Ingresa para ver tus equipos favoritos.">
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <x-input name="email" label="Correo" type="email" autocomplete="email" placeholder="tucorreo@ejemplo.com" required autofocus />
            <x-input name="password" label="Contraseña" type="password" autocomplete="current-password" required />
            <label class="flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                <input type="checkbox" name="remember" class="size-4 rounded border-zinc-300 accent-emerald-600">
                Recordarme en este dispositivo
            </label>
            <x-button>Ingresar</x-button>
        </form>
        <x-slot:footer>
            ¿No tienes cuenta? <a href="{{ route('register') }}" class="font-medium text-emerald-600 hover:underline dark:text-emerald-400">Créala gratis</a>
        </x-slot:footer>
    </x-auth-card>
</x-layouts.app>
