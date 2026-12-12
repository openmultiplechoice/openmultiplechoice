<script>
    // Shows a deck's location as `/ subject / module`; the module links to
    // the new session view with that module selected. Expects `deck.module`
    // (and optionally `deck.module.subject`) to be loaded; renders nothing
    // if the deck has no module.
    //
    // Both names truncate with an ellipsis on their own. If one of them is
    // short, it doesn't shrink, so it stays readable next to a long one.
    let { deck } = $props();

    const SHORT_NAME_LENGTH = 20;

    let subjectName = $derived(deck.module?.subject?.name ?? "");
    let moduleName = $derived(deck.module?.name ?? "");
    let keepSubject = $derived(
        subjectName.length <= moduleName.length && subjectName.length <= SHORT_NAME_LENGTH
    );
    let keepModule = $derived(!keepSubject && moduleName.length <= SHORT_NAME_LENGTH);
</script>

{#if deck.module}
    <div class="d-flex small lh-sm text-body-secondary">
        {#if deck.module.subject}
            <span class="flex-shrink-0 opacity-50 me-1">/</span>
            <span class="text-truncate" class:flex-shrink-0={keepSubject}>{subjectName}</span>
            <span class="flex-shrink-0 opacity-50 mx-1">/</span>
        {:else}
            <span class="flex-shrink-0 opacity-50 me-1">/</span>
        {/if}
        <a href="/sessions/create?module={deck.module.id}"
            class="text-truncate link-secondary link-underline-opacity-0 link-underline-opacity-100-hover"
            class:flex-shrink-0={keepModule}
            title="Show decks of module {moduleName}">{moduleName}</a>
    </div>
{/if}
