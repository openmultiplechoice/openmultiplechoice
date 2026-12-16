{{--
    Shows a deck's location as `/ subject / module`; the module links to the
    new session view with that module selected. Same markup and truncation
    rule as `resources/js/DeckModulePath.svelte`, plus a bottom margin for
    use above a page title. Renders nothing if the deck has no module.
--}}
@if ($deck->module)
    @php
        $subjectName = $deck->module->subject?->name ?? '';
        $moduleName = $deck->module->name;
        $keepSubject = mb_strlen($subjectName) <= mb_strlen($moduleName) && mb_strlen($subjectName) <= 20;
        $keepModule = !$keepSubject && mb_strlen($moduleName) <= 20;
    @endphp
    <div class="d-flex small lh-sm text-body-secondary mb-2">
        <span class="flex-shrink-0 opacity-50 me-1">/</span>
        @if ($deck->module->subject)
            <span @class(['text-truncate', 'flex-shrink-0' => $keepSubject])>{{ $subjectName }}</span>
            <span class="flex-shrink-0 opacity-50 mx-1">/</span>
        @endif
        <a href="{{ url('sessions/create') }}?module={{ $deck->module->id }}"
            @class(['text-truncate link-secondary link-underline-opacity-0 link-underline-opacity-100-hover', 'flex-shrink-0' => $keepModule])
            title="Show decks of module {{ $moduleName }}">{{ $moduleName }}</a>
    </div>
@endif
