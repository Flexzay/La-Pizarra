@props(['leagues', 'selected' => null, 'name' => 'liga'])
<select name="{{ $name }}" onchange="this.form.submit()"
        {{ $attributes->class('h-9 rounded-lg border border-zinc-200 bg-white px-3 text-sm text-zinc-700 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200') }}>
    <option value="">Todas las ligas</option>
    @foreach($leagues as $league)
        <option value="{{ $league->id }}" @selected((int) $selected === $league->id)>
            {{ $league->name }} {{ $league->season }}/{{ substr($league->season + 1, -2) }}
        </option>
    @endforeach
</select>
