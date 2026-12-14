{{--
    Onglets « invités de… » : chacun des mariés envoie à ses propres invités,
    tout comme les autres personnes qui invitent (la sœur du marié...).
    $route : la page à garder ; $params : ses autres paramètres (filtre, groupe...).
--}}
@php
    use App\Enums\GuestSide;
    use App\Models\Guest;

    $tabs = [
        null => ['Toute la liste', $sideCounts['tous']],
        GuestSide::Groom->value => ['Invités de '.GuestSide::Groom->label($wedding), $sideCounts[GuestSide::Groom->value]],
        GuestSide::Bride->value => ['Invités de '.GuestSide::Bride->label($wedding), $sideCounts[GuestSide::Bride->value]],
    ];
    foreach ($wedding->hosts as $host) {
        $tabs[$host->id] = ['Invités de '.$host->name, $sideCounts[$host->id] ?? 0];
    }
    // « À répartir » : le tri que fait l'admin, jamais montré au couple ni à l'organisateur.
    if (auth()->user()->isAdmin() && ($sideCounts[Guest::UNASSIGNED_SIDE] > 0 || $side === Guest::UNASSIGNED_SIDE)) {
        $tabs[Guest::UNASSIGNED_SIDE] = ['À répartir', $sideCounts[Guest::UNASSIGNED_SIDE]];
    }
@endphp
<nav class="mb-5 grid grid-cols-2 gap-1 rounded-2xl bg-ivory-100 p-1 sm:inline-grid sm:auto-cols-fr sm:grid-flow-col" aria-label="Invités de chacun">
    @foreach ($tabs as $key => [$label, $count])
        <a href="{{ route($route, array_filter($params + ['cote' => $key ?: null])) }}"
           @class([
               'rounded-xl px-4 py-2.5 text-center text-sm font-semibold transition',
               'bg-white text-ink-900 shadow-soft' => ($side ?? '') === (string) $key,
               'text-ink-500 hover:text-ink-900' => ($side ?? '') !== (string) $key,
               'text-amber-700' => $key === Guest::UNASSIGNED_SIDE && $side !== $key,
           ])>
            {{ $label }} <span class="opacity-60">{{ $count }}</span>
        </a>
    @endforeach
</nav>
