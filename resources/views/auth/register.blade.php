<x-layouts.app title="Crear cuenta">
    <x-auth-card title="Crea tu cuenta" subtitle="Es gratis. Sigue a tus equipos y ve sus partidos primero.">
        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <x-input name="name" label="Nombre" autocomplete="name" placeholder="Tu nombre" required autofocus />
            <x-input name="email" label="Correo" type="email" autocomplete="email" placeholder="tucorreo@ejemplo.com" required />
            <x-input name="password" label="Contraseña" type="password" autocomplete="new-password" placeholder="Mínimo 8 caracteres" required />
            <x-input name="password_confirmation" label="Repite la contraseña" type="password" autocomplete="new-password" required />
            <x-button>Crear cuenta</x-button>
        </form>
        <x-slot:footer>
            ¿Ya tienes cuenta? <a href="{{ route('login') }}" class="font-medium text-emerald-600 hover:underline dark:text-emerald-400">Ingresa</a>
        </x-slot:footer>
    </x-auth-card>
</x-layouts.app>
