<script>
    // One deck entry in the home page stats lists: start button, then the
    // deck's subject/module path stacked above its name (sharing one left
    // edge), then the question and session counts.
    import { preventDefault } from 'svelte/legacy';

    import { createSession } from "./NewSessionHelper.js";
    import DeckModulePath from "./DeckModulePath.svelte";

    let { deck, showSessionsCount = false, variant = "light" } = $props();
</script>

<div class="alert alert-{variant} mx-1 my-2 p-2 d-flex align-items-center gap-2" role="alert">
    <button onclick={preventDefault(() => createSession(deck.id))}
        type="button" class="btn btn-sm btn-primary flex-shrink-0"
        title="Start session">
        <i class="bi bi-rocket-takeoff"></i>
    </button>
    <div class="flex-grow-1 overflow-hidden py-1">
        <DeckModulePath {deck} />
        <a href="/decks/{deck.id}" class="alert-link text-decoration-none d-block text-truncate">{deck.name}</a>
    </div>
    <div class="flex-shrink-0 small">
        {#if deck.questions.length > 0}
            <span class="badge text-body font-monospace" title="Number of questions"><i class="bi bi-collection"></i> {@html deck.questions.length.toString().padEnd(3, ' ').replace(/ /g, '&nbsp;')}</span>
        {/if}
        {#if showSessionsCount && deck.sessions_count}
            <span class="badge text-body font-monospace" title="Number of sessions"><i class="bi bi-rocket"></i> {@html deck.sessions_count.toString().padEnd(3, ' ').replace(/ /g, '&nbsp;')}</span>
        {/if}
    </div>
</div>
